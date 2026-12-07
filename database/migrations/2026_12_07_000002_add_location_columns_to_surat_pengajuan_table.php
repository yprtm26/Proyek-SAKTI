<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B-17: simpan nama tempat/gedung dan kota/kabupaten terpisah
     * di samping data dinamis JSON untuk kompatibilitas.
     */
    public function up(): void
    {
        Schema::table('surat_pengajuan', function (Blueprint $table) {
            $table->string('nama_tempat')->nullable()->after('data');
            $table->string('kota')->nullable()->after('nama_tempat');
        });
    }

    public function down(): void
    {
        Schema::table('surat_pengajuan', function (Blueprint $table) {
            $table->dropColumn(['nama_tempat', 'kota']);
        });
    }
};
