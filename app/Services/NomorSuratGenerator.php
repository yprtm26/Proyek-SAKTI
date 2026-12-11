<?php

namespace App\Services;

use App\Models\NomorSuratCounter;
use App\Models\SuratPengajuan;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * B-30: generator nomor surat keluar otomatis dengan reset tahunan dan
 * reservasi nomor yang aman terhadap race condition.
 *
 * Counter disimpan per (jenis_surat, tahun, scope). Saat mengambil nomor,
 * baris counter dikunci dengan SELECT ... FOR UPDATE di dalam transaksi.
 * MySQL mengunci baris tersebut; SQLite tidak mengenal FOR UPDATE, sehingga
 * kenaikan memakai compare-and-swap (UPDATE ... WHERE counter = nilai lama)
 * yang tetap atomik untuk dua koneksi/request bersamaan.
 */
class NomorSuratGenerator
{
    private const MAX_RETRY = 5;
    private const MAX_CAS_RETRY = 25;

    public function generate(SuratPengajuan $surat, ?CarbonInterface $waktu = null): ?string
    {
        $jenis = $surat->jenisSurat;

        if (! $jenis || blank($jenis->kode)) {
            return null;
        }

        $waktu ??= now();
        $prodi = $this->prodiScope($surat);
        $urutan = $this->reserve((int) $jenis->id, (int) $waktu->year, $prodi ?? '');

        return $this->format($urutan, $jenis, $prodi, $waktu);
    }

    /**
     * Pratinjau nomor untuk form: tidak menulis counter sama sekali.
     */
    public function preview(SuratPengajuan $surat, ?CarbonInterface $waktu = null): ?string
    {
        $jenis = $surat->jenisSurat;

        if (! $jenis || blank($jenis->kode)) {
            return null;
        }

        $waktu ??= now();
        $prodi = $this->prodiScope($surat);
        $urutan = (int) (NomorSuratCounter::query()
            ->where('jenis_surat_id', $jenis->id)
            ->where('tahun', (int) $waktu->year)
            ->where('scope', $prodi ?? '')
            ->value('counter') ?? 0) + 1;

        return $this->format($urutan, $jenis, $prodi, $waktu);
    }

    private function format(int $urutan, $jenis, ?string $prodi, CarbonInterface $waktu): string
    {
        $nomor = str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
        $bulanRomawi = bulanRomawi((int) $waktu->month);
        $kode = (string) preg_replace('/\s+/u', '', trim((string) $jenis->kode));
        $tahun = (int) $waktu->year;

        if ($prodi !== null) {
            return "No.{$nomor}/{$prodi}/{$kode}/{$bulanRomawi}/{$tahun}";
        }

        return "{$nomor}/FTI/{$kode}/{$bulanRomawi}/{$tahun}";
    }

    /**
     * B-24 A memakai nomor input admin. Counter ikut diselaraskan supaya
     * nomor otomatis berikutnya tidak mundur atau menabrak nomor manual.
     */
    public function syncNomor(SuratPengajuan $surat, ?string $nomor, ?CarbonInterface $waktu = null): void
    {
        if ($nomor === null || ! preg_match('/(\d{4})/', $nomor, $m)) {
            return;
        }

        $jenis = $surat->jenisSurat;
        if (! $jenis) {
            return;
        }

        $waktu ??= now();
        $tahun = preg_match('/\/(\d{4})$/', (string) $nomor, $tahunMatch)
            ? (int) $tahunMatch[1]
            : (int) $waktu->year;

        $this->withCounter($jenis->id, $tahun, $this->prodiScope($surat) ?? '', function (int $id) use ($m) {
            $this->setCounterAtLeast($id, (int) $m[1]);
        });
    }

    /**
     * Scope PRODI hanya dipakai oleh pengajuan mahasiswa. Jenis surat lain
     * (FTI, scope null, atau dosen) memakai satu counter fakultas.
     */
    private function prodiScope(SuratPengajuan $surat): ?string
    {
        if ($surat->jenisSurat->scope_nomor !== 'PRODI') {
            return null;
        }

        if ($surat->user?->role !== 'mahasiswa') {
            return null;
        }

        return (string) ($surat->user->prodi ?: 'PRODI');
    }

    /**
     * Ambil satu nomor urut baru dalam transaksi berkunci. Retry dipakai saat
     * dua request bersamaan membuat baris counter yang sama (unique violation).
     */
    private function reserve(int $jenisId, int $tahun, string $scope): int
    {
        $result = null;

        $this->withCounter($jenisId, $tahun, $scope, function (int $id) use (&$result) {
            $result = $this->incrementAtomic($id);
        });

        return (int) $result;
    }

    /**
     * @param  callable(int): mixed  $callback
     */
    private function withCounter(int $jenisId, int $tahun, string $scope, callable $callback): mixed
    {
        for ($attempt = 1; $attempt <= self::MAX_RETRY; $attempt++) {
            try {
                return DB::transaction(function () use ($jenisId, $tahun, $scope, $callback) {
                    $counter = NomorSuratCounter::query()
                        ->where('jenis_surat_id', $jenisId)
                        ->where('tahun', $tahun)
                        ->where('scope', $scope)
                        ->lockForUpdate()
                        ->first();

                    if (! $counter) {
                        $counter = NomorSuratCounter::create([
                            'jenis_surat_id' => $jenisId,
                            'tahun' => $tahun,
                            'scope' => $scope,
                            'counter' => 0,
                        ]);

                        // Baris hasil INSERT ikut dikunci supaya request lain
                        // menunggu sampai transaksi ini selesai (MySQL).
                        $counter = NomorSuratCounter::query()
                            ->whereKey($counter->id)
                            ->lockForUpdate()
                            ->firstOrFail();
                    }

                    return $callback((int) $counter->id);
                }, 3);
            } catch (QueryException $exception) {
                if ($attempt === self::MAX_RETRY || ! $this->isUniqueViolation($exception)) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Gagal mereservasi counter nomor surat.');
    }

    /**
     * Compare-and-swap counter. Hanya satu request yang berhasil menulis
     * untuk nilai lama tertentu; yang lain membaca ulang dan mencoba lagi.
     */
    private function incrementAtomic(int $id): int
    {
        for ($attempt = 1; $attempt <= self::MAX_CAS_RETRY; $attempt++) {
            $current = (int) DB::table('nomor_surat_counters')
                ->where('id', $id)
                ->value('counter');

            $next = $current + 1;
            $updated = $this->cas($id, $current, $next);

            if ($updated === 1) {
                return $next;
            }
        }

        throw new RuntimeException("Gagal menaikkan counter nomor surat (id={$id}).");
    }

    private function setCounterAtLeast(int $id, int $nilai): void
    {
        for ($attempt = 1; $attempt <= self::MAX_CAS_RETRY; $attempt++) {
            $current = (int) DB::table('nomor_surat_counters')
                ->where('id', $id)
                ->value('counter');

            if ($current >= $nilai || $this->cas($id, $current, $nilai) === 1) {
                return;
            }
        }

        throw new RuntimeException("Gagal menyelaraskan counter nomor surat (id={$id}).");
    }

    private function cas(int $id, int $dari, int $ke): int
    {
        return DB::table('nomor_surat_counters')
            ->where('id', $id)
            ->where('counter', $dari)
            ->update([
                'counter' => $ke,
                'updated_at' => now(),
            ]);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return $exception->getCode() === '23000'
            || str_contains($message, 'duplicate entry')
            || str_contains($message, 'unique constraint failed');
    }
}
