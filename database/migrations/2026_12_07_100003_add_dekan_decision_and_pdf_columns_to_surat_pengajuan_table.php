<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_pengajuan', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_pengajuan', 'diputuskan_dekan_at')) {
                $table->timestamp('diputuskan_dekan_at')->nullable()->after('diverifikasi_tu_at');
            }
            if (! Schema::hasColumn('surat_pengajuan', 'diputuskan_dekan_oleh')) {
                $table->foreignId('diputuskan_dekan_oleh')->nullable()->after('diputuskan_dekan_at')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('surat_pengajuan', 'keputusan_dekan')) {
                $table->string('keputusan_dekan', 30)->nullable()->after('diputuskan_dekan_oleh');
            }
            if (! Schema::hasColumn('surat_pengajuan', 'pdf_path')) {
                $table->string('pdf_path')->nullable()->after('penandatangan');
            }
            if (! Schema::hasColumn('surat_pengajuan', 'pdf_generated_at')) {
                $table->timestamp('pdf_generated_at')->nullable()->after('pdf_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_pengajuan', function (Blueprint $table) {
            if (Schema::hasColumn('surat_pengajuan', 'diputuskan_dekan_oleh')) {
                $table->dropConstrainedForeignId('diputuskan_dekan_oleh');
            }
            foreach (['diputuskan_dekan_at', 'keputusan_dekan', 'pdf_path', 'pdf_generated_at'] as $col) {
                if (Schema::hasColumn('surat_pengajuan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
