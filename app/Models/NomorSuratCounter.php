<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NomorSuratCounter extends Model
{
    protected $table = 'nomor_surat_counters';

    protected $fillable = [
        'jenis_surat_id',
        'tahun',
        'scope',
        'counter',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'counter' => 'integer',
    ];

    public function jenisSurat()
    {
        return $this->belongsTo(JenisSurat::class);
    }
}
