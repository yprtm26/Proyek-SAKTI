<?php

namespace App\Support;

/**
 * B-17: Normalisasi spasi berulang menjadi satu spasi tunggal.
 *
 * Dipakai saat data pengajuan disimpan, baik dari form pengajuan final
 * maupun dari penyimpanan draf, sehingga konsisten di database.
 */
class TextNormalizer
{
    /**
     * Ubah seluruh whitespace berurutan (spasi, tab, newline) menjadi satu spasi.
     */
    public static function collapse(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Samakan non-breaking space ke spasi biasa sebelum dipadatkan.
        $value = str_replace(["\u{00A0}", "\u{202F}"], ' ', $value);

        $collapsed = preg_replace('/\s+/u', ' ', $value);

        return trim($collapsed ?? $value);
    }

    /**
     * Normalisasi nilai scalar/array secara rekursif.
     *
     * @param  mixed  $value
     * @return mixed
     */
    public static function normalizeValue($value)
    {
        if (is_string($value)) {
            return self::collapse($value);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::normalizeValue($item);
            }
        }

        return $value;
    }

    /**
     * Normalisasi seluruh nilai teks pada data pengajuan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeData(array $data): array
    {
        return self::normalizeValue($data);
    }
}
