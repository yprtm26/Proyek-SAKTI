<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * B-24 A: Riwayat validasi dan perubahan nomor surat sebelum finalisasi.
 */
class NomorSuratLog extends Model
{
    protected $table = 'nomor_surat_logs';

    protected $fillable = [
        'surat_pengajuan_id',
        'user_id',
        'nomor_lama',
        'nomor_baru',
        'status_validasi',
        'pesan',
    ];

    public function suratPengajuan()
    {
        return $this->belongsTo(SuratPengajuan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
