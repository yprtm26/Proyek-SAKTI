<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B-30: counter penomoran surat keluar per jenis, tahun, dan scope.
     * Baris dikunci dengan SELECT ... FOR UPDATE saat nomor diambil agar
     * dua finalisasi bersamaan tidak pernah mendapat nomor yang sama.
     */
    public function up(): void
    {
        Schema::create('nomor_surat_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_surat_id')->constrained('jenis_surat')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            // '' dipakai untuk scope fakultas/FTI supaya UNIQUE tetap berlaku
            // pada MySQL (beberapa NULL dianggap berbeda).
            $table->string('scope', 50)->default('');
            $table->unsignedInteger('counter')->default(0);
            $table->timestamps();

            $table->unique(['jenis_surat_id', 'tahun', 'scope'], 'nomor_surat_counters_unique');
        });

        $this->backfillDariDataLama();
    }

    public function down(): void
    {
        Schema::dropIfExists('nomor_surat_counters');
    }

    /**
     * Data lama belum punya counter. Ambil nomor urut terbesar yang sudah
     * terbit supaya penomoran tidak mundur setelah migrasi dijalankan.
     */
    private function backfillDariDataLama(): void
    {
        $rows = DB::table('surat_pengajuan')
            ->join('jenis_surat', 'jenis_surat.id', '=', 'surat_pengajuan.jenis_surat_id')
            ->join('users', 'users.id', '=', 'surat_pengajuan.user_id')
            ->whereNotNull('surat_pengajuan.nomor_surat')
            ->select([
                'surat_pengajuan.jenis_surat_id',
                'surat_pengajuan.nomor_surat',
                'surat_pengajuan.tanggal_disetujui_final',
                'jenis_surat.scope_nomor',
                'jenis_surat.target_user',
                'users.prodi',
            ])
            ->get();

        $counters = [];

        foreach ($rows as $row) {
            $nomor = (string) $row->nomor_surat;

            if (! preg_match('/(\d{4})/', $nomor, $m)) {
                continue;
            }

            if (preg_match('/\/(\d{4})$/', $nomor, $tahunMatch)) {
                $tahun = (int) $tahunMatch[1];
            } elseif ($row->tanggal_disetujui_final) {
                $tahun = (int) Carbon::parse($row->tanggal_disetujui_final)->year;
            } else {
                continue;
            }

            $scope = '';
            if ($row->scope_nomor === 'PRODI' && $row->target_user === 'mahasiswa') {
                $scope = (string) ($row->prodi ?: 'PRODI');
            }

            $key = $row->jenis_surat_id . '|' . $tahun . '|' . $scope;
            $nilai = (int) $m[1];

            if (! isset($counters[$key]) || $nilai > $counters[$key]['counter']) {
                $counters[$key] = [
                    'jenis_surat_id' => (int) $row->jenis_surat_id,
                    'tahun' => $tahun,
                    'scope' => $scope,
                    'counter' => $nilai,
                ];
            }
        }

        foreach (array_values($counters) as $counter) {
            DB::table('nomor_surat_counters')->insert([
                'jenis_surat_id' => $counter['jenis_surat_id'],
                'tahun' => $counter['tahun'],
                'scope' => $counter['scope'],
                'counter' => $counter['counter'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
