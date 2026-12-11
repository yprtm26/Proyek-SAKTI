<?php

use App\Models\SuratPengajuan;
use App\Services\NomorSuratGenerator;
use Carbon\CarbonInterface;

if (!function_exists('generateNomorSurat')) {
    /**
     * B-30: hasilkan nomor surat otomatis. Reservasi counter dilakukan oleh
     * NomorSuratGenerator (transaksi + lock) agar aman saat finalisasi bersamaan.
     *
     * @param  SuratPengajuan  $surat
     * @param  CarbonInterface|null  $waktu  Waktu finalisasi; default now().
     */
    function generateNomorSurat($surat, ?CarbonInterface $waktu = null)
    {
        return app(NomorSuratGenerator::class)->generate($surat, $waktu);
    }
}

if (!function_exists('previewNomorSurat')) {
    /**
     * Pratinjau nomor di form finalisasi. Tidak mereservasi/menaikkan counter.
     */
    function previewNomorSurat($surat, ?CarbonInterface $waktu = null)
    {
        return app(NomorSuratGenerator::class)->preview($surat, $waktu);
    }
}
