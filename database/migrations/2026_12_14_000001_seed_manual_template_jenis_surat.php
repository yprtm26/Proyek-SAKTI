<?php

use App\Models\JenisSurat;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $templates = [
            [
                'slug' => 'pernyataan-cuti-akademik',
                'nama' => 'Pernyataan Cuti Akademik',
            ],
            [
                'slug' => 'form-ujian-susulan',
                'nama' => 'Form Ujian Susulan',
            ],
            [
                'slug' => 'pengunduran-diri',
                'nama' => 'Pengunduran Diri',
            ],
        ];

        foreach ($templates as $template) {
            JenisSurat::updateOrCreate(
                ['slug' => $template['slug']],
                [
                    'nama' => $template['nama'],
                    'kode' => null,
                    'target_user' => 'mahasiswa',
                    'scope_nomor' => null,
                    'alur' => [],
                    'fields' => [],
                    'perlu_dekan' => false,
                    'aktif' => true,
                ]
            );
        }
    }

    public function down(): void
    {
        JenisSurat::whereIn('slug', JenisSurat::MANUAL_TEMPLATE_SLUGS)->delete();
    }
};
