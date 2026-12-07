<?php

namespace App\Services;

use App\Models\SuratPengajuan;
use App\Support\TextNormalizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * B-24 B: Pembuatan dan penyimpanan dokumen PDF final ke storage server
 * dengan guard status persetujuan dan nomor surat tervalidasi.
 */
class SuratPdfService
{
    public const DISK = 'local';

    public function __construct(private NomorSuratValidator $nomorValidator)
    {
    }

    /**
     * Periksa apakah surat memenuhi syarat untuk dibuatkan dokumen PDF final.
     *
     * @return array{ok: bool, reason: ?string}
     */
    public function checkEligibility(SuratPengajuan $surat): array
    {
        if ($surat->status !== 'disetujui_final') {
            return [
                'ok' => false,
                'reason' => 'PDF final hanya dapat dibuat untuk surat yang sudah disetujui akhir (Selesai).',
            ];
        }

        if (empty($surat->nomor_surat) || ! $this->nomorValidator->isValidFormat($surat->nomor_surat)) {
            return [
                'ok' => false,
                'reason' => 'PDF final ditolak karena surat belum memiliki nomor surat yang tervalidasi sesuai format resmi.',
            ];
        }

        return ['ok' => true, 'reason' => null];
    }

    /**
     * Tentukan view Blade PDF untuk surat (mendukung template khusus maupun template dinamis).
     */
    public function resolveView(SuratPengajuan $surat, bool $allowGenericFallback = true): ?string
    {
        $surat->loadMissing(['user', 'jenisSurat']);
        $slug = (string) ($surat->jenisSurat?->slug ?? '');

        if ($surat->user?->role === 'dosen') {
            $candidate = 'pdf.dosen.' . $slug;
        } elseif ($slug === 'surat-permohonan-magang' && ! empty($surat->data['tipe_magang'])) {
            $candidate = 'pdf.magang.' . $surat->data['tipe_magang'];
        } else {
            $candidate = 'pdf.' . $slug;
        }

        if ($slug !== '' && view()->exists($candidate)) {
            return $candidate;
        }

        return $allowGenericFallback ? 'pdf.generic-surat' : null;
    }

    /**
     * Render dokumen PDF final (A4 portrait) dan simpan ke storage server.
     *
     * @throws HttpException 400 jika surat belum memenuhi syarat finalisasi PDF.
     */
    public function generateAndStore(SuratPengajuan $surat, bool $allowGenericFallback = true): string
    {
        $surat->loadMissing(['user', 'jenisSurat', 'personel']);

        $eligibility = $this->checkEligibility($surat);
        if (! $eligibility['ok']) {
            throw new HttpException(400, (string) $eligibility['reason']);
        }

        $view = $this->resolveView($surat, $allowGenericFallback);
        if ($view === null) {
            throw new HttpException(404, 'Template PDF belum tersedia.');
        }

        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data='
            . urlencode(url('/surat/validasi/' . ($surat->qr_token ?? '')));

        $normalizedData = TextNormalizer::normalizeData(is_array($surat->data) ? $surat->data : []);
        $namaTempat = $surat->nama_tempat ?? ($normalizedData['nama_tempat'] ?? null);
        $kota = $surat->kota ?? ($normalizedData['kota'] ?? null);
        $lokasiGabungan = trim(implode(', ', array_filter([
            TextNormalizer::collapse($namaTempat !== null ? (string) $namaTempat : null),
            TextNormalizer::collapse($kota !== null ? (string) $kota : null),
        ])));

        $pdf = Pdf::loadView($view, [
            'surat' => $surat,
            'qrUrl' => $qrUrl,
            'normalizedData' => $normalizedData,
            'lokasiGabungan' => $lokasiGabungan,
        ])->setPaper('A4', 'portrait');

        $binary = $pdf->output();
        $tahun = ($surat->tanggal_disetujui_final ?? now())->format('Y');
        $path = "surat-final/{$tahun}/surat-{$surat->id}.pdf";

        Storage::disk(self::DISK)->put($path, $binary);

        $surat->forceFill([
            'pdf_path' => $path,
            'pdf_generated_at' => now(),
        ])->save();

        return $path;
    }

    /**
     * Ambil konten biner PDF final (memakai berkas tersimpan bila ada, atau generate jika belum).
     */
    public function getOrGenerateBytes(SuratPengajuan $surat, bool $allowGenericFallback = true): string
    {
        if (! empty($surat->pdf_path) && Storage::disk(self::DISK)->exists($surat->pdf_path)) {
            return (string) Storage::disk(self::DISK)->get($surat->pdf_path);
        }

        $path = $this->generateAndStore($surat, $allowGenericFallback);

        return (string) Storage::disk(self::DISK)->get($path);
    }

    public function downloadFilename(SuratPengajuan $surat): string
    {
        $surat->loadMissing(['user', 'jenisSurat']);
        $nama = Str::slug((string) ($surat->jenisSurat?->nama ?? 'surat-resmi'), '-');
        $identitas = $surat->user?->npm
            ?? $surat->user?->nidn
            ?? (string) $surat->id;

        return "{$nama}-{$identitas}.pdf";
    }
}
