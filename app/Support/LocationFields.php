<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * B-17: Aturan field lokasi terpisah (nama tempat/gedung dan kota/kabupaten).
 *
 * Template lama masih memakai field gabungan `tempat` / `tempat_lomba`.
 * Form baru menampilkan dua input terpisah, tetapi endpoint tetap menerima
 * kontrak lama agar data dan pengujian lama tidak rusak.
 */
class LocationFields
{
    /** @var array<int, string> */
    public const LEGACY_FIELDS = ['tempat', 'tempat_lomba'];

    /**
     * Apakah template memakai field lokasi terpisah.
     *
     * @param  array<int, string>  $fields
     */
    public static function usesSeparateFields(array $fields, ?Request $request = null): bool
    {
        if (in_array('nama_tempat', $fields, true) || in_array('kota', $fields, true)) {
            return true;
        }

        return $request !== null
            && ($request->has('nama_tempat') || $request->has('kota'));
    }

    /**
     * Aturan validasi lokasi yang harus ditambahkan ke validator dinamis.
     *
     * @param  array<int, string>  $fields
     * @return array<string, string>
     */
    public static function rules(array $fields, Request $request): array
    {
        $legacyFields = array_values(array_intersect($fields, self::LEGACY_FIELDS));
        $usesSeparate = self::usesSeparateFields($fields, $request);

        if ($usesSeparate) {
            // Form yang mewajibkan lokasi wajib lengkap pada kedua kolom.
            return [
                'nama_tempat' => 'required|string|max:255',
                'kota' => 'required|string|max:255',
            ];
        }

        if ($legacyFields !== []) {
            // Kontrak lama: endpoint masih menerima satu field lokasi gabungan.
            $rules = [];
            foreach ($legacyFields as $field) {
                $rules[$field] = 'required|string|max:255';
            }

            return $rules;
        }

        return [];
    }

    /**
     * Lengkapi data tervalidasi agar selalu memiliki kunci lokasi terpisah.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, string>  $fields
     * @return array<string, mixed>
     */
    public static function finalize(array $validated, array $fields): array
    {
        $hasSeparate = array_key_exists('nama_tempat', $validated)
            || array_key_exists('kota', $validated);

        if ($hasSeparate) {
            $nama = TextNormalizer::collapse((string) ($validated['nama_tempat'] ?? '')) ?? '';
            $kota = TextNormalizer::collapse((string) ($validated['kota'] ?? '')) ?? '';

            $validated['nama_tempat'] = $nama;
            $validated['kota'] = $kota;

            // Pertahankan field gabungan lama untuk preview/PDF lama.
            $gabungan = trim(implode(', ', array_filter([$nama, $kota])));

            foreach (self::LEGACY_FIELDS as $legacy) {
                if (in_array($legacy, $fields, true)) {
                    $validated[$legacy] = $gabungan;
                }
            }

            return $validated;
        }

        $legacyValue = null;
        foreach (self::LEGACY_FIELDS as $legacy) {
            if (array_key_exists($legacy, $validated)) {
                $legacyValue = TextNormalizer::collapse((string) $validated[$legacy]);
                break;
            }
        }

        if ($legacyValue !== null) {
            $validated['nama_tempat'] = $legacyValue;
        }

        return $validated;
    }

    /**
     * Ambil pasangan nama tempat dan kota dari data surat.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: ?string}
     */
    public static function extract(array $data): array
    {
        $nama = $data['nama_tempat']
            ?? $data['tempat']
            ?? $data['tempat_lomba']
            ?? null;

        $kota = $data['kota'] ?? null;

        return [
            $nama !== null ? (string) $nama : null,
            $kota !== null ? (string) $kota : null,
        ];
    }

    /**
     * Kolom database untuk menyimpan lokasi terpisah.
     *
     * @param  array<string, mixed>  $data
     * @return array{nama_tempat: ?string, kota: ?string}
     */
    public static function columns(array $data): array
    {
        [$nama, $kota] = self::extract($data);

        return [
            'nama_tempat' => $nama,
            'kota' => $kota,
        ];
    }
}
