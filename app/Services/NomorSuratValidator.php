<?php

namespace App\Services;

use App\Models\NomorSuratLog;
use App\Models\SuratPengajuan;
use App\Support\TextNormalizer;

/**
 * B-24 A: Validasi format resmi fakultas dan keunikan nomor surat sebelum finalisasi,
 * beserta pencatatan riwayat validasi/perubahan nomor surat.
 */
class NomorSuratValidator
{
    /**
     * Pola resmi fakultas (FTI): 0001/FTI/ST/XII/2026 (3-4 digit urut, kode, bulan Romawi, tahun 4 digit).
     */
    public const REGEX_FTI = '/^\d{3,4}\/FTI\/[A-Za-z0-9.\-]+\/(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII)\/\d{4}$/';

    /**
     * Pola resmi tingkat prodi (mahasiswa): No.0001/TI/SK/XII/2026.
     */
    public const REGEX_PRODI = '/^No\.\d{3,4}\/[A-Za-z0-9.\-]+\/[A-Za-z0-9.\-]+\/(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII)\/\d{4}$/';

    public function normalize(?string $nomor): string
    {
        $collapsed = trim((string) TextNormalizer::collapse((string) $nomor));

        // Kode jenis surat boleh mengandung spasi (mis. "ST PN.10"), tetapi
        // pola nomor resmi tidak memperbolehkan spasi. Buang spasi supaya
        // nomor hasil generate maupun input admin tetap konsisten.
        return (string) preg_replace('/\s+/u', '', $collapsed);
    }

    public function isValidFormat(?string $nomor): bool
    {
        $clean = $this->normalize($nomor);
        if ($clean === '' || strlen($clean) > 100) {
            return false;
        }

        return preg_match(self::REGEX_FTI, $clean) === 1
            || preg_match(self::REGEX_PRODI, $clean) === 1;
    }

    public function isDuplicate(string $nomor, ?int $ignoreSuratId = null): bool
    {
        $clean = $this->normalize($nomor);
        if ($clean === '') {
            return false;
        }

        $query = SuratPengajuan::query()->where('nomor_surat', $clean);
        if ($ignoreSuratId !== null) {
            $query->where('id', '<>', $ignoreSuratId);
        }

        return $query->exists();
    }

    /**
     * Validasi format resmi dan keunikan nomor surat untuk surat tertentu.
     *
     * @return array{valid: bool, status: string, message: string, normalized: string}
     */
    public function validateForSurat(
        SuratPengajuan $surat,
        ?string $nomorBaru,
        ?int $actorId = null,
        bool $recordLog = true
    ): array {
        $normalized = $this->normalize($nomorBaru);

        if (! $this->isValidFormat($normalized)) {
            $result = [
                'valid' => false,
                'status' => 'format_tidak_valid',
                'message' => 'Format nomor surat tidak sesuai pola resmi fakultas (contoh: 0001/FTI/KODE/XII/2026 atau No.0001/TI/KODE/XII/2026).',
                'normalized' => $normalized,
            ];
        } elseif ($this->isDuplicate($normalized, (int) $surat->id)) {
            $result = [
                'valid' => false,
                'status' => 'duplikat',
                'message' => "Nomor surat \"{$normalized}\" sudah digunakan pada surat lain.",
                'normalized' => $normalized,
            ];
        } else {
            $result = [
                'valid' => true,
                'status' => 'valid',
                'message' => 'Format nomor surat sesuai pola resmi fakultas dan unik.',
                'normalized' => $normalized,
            ];
        }

        if ($recordLog && $normalized !== '') {
            NomorSuratLog::create([
                'surat_pengajuan_id' => $surat->id,
                'user_id' => $actorId,
                'nomor_lama' => $surat->nomor_surat,
                'nomor_baru' => $normalized,
                'status_validasi' => $result['status'],
                'pesan' => $result['message'],
            ]);
        }

        return $result;
    }
}
