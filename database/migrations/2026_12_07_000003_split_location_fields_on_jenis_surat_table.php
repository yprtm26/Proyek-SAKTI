<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * B-17: pecah field lokasi gabungan lama (`tempat` / `tempat_lomba`)
     * menjadi `nama_tempat` dan `kota` pada template surat yang sudah ada.
     */
    public function up(): void
    {
        $legacy = ['tempat', 'tempat_lomba'];

        DB::table('jenis_surat')->orderBy('id')->get()->each(function ($row) use ($legacy) {
            $fields = json_decode((string) $row->fields, true);

            if (! is_array($fields)) {
                return;
            }

            $baru = [];
            $berubah = false;

            foreach ($fields as $field) {
                if (in_array($field, $legacy, true)) {
                    $berubah = true;

                    foreach (['nama_tempat', 'kota'] as $pengganti) {
                        if (! in_array($pengganti, $baru, true) && ! in_array($pengganti, $fields, true)) {
                            $baru[] = $pengganti;
                        }
                    }

                    continue;
                }

                if (! in_array($field, $baru, true)) {
                    $baru[] = $field;
                }
            }

            if ($berubah) {
                DB::table('jenis_surat')
                    ->where('id', $row->id)
                    ->update(['fields' => json_encode(array_values($baru))]);
            }
        });
    }

    public function down(): void
    {
        // Pemecahan field tidak dibalik agar data lokasi terpisah tetap aman.
    }
};
