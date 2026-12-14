<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisSurat extends Model
{
    public const MANUAL_TEMPLATE_SLUGS = [
        'pernyataan-cuti-akademik',
        'form-ujian-susulan',
        'pengunduran-diri',
    ];

    protected $table = 'jenis_surat';

    protected $casts = [
        'alur' => 'array',
        'fields' => 'array',
        'ttd_qr_type' => 'string',
    ];

    protected $fillable = [
        'nama',
        'slug',
        'kode',
        'indeks_kegiatan',
        'target_user',
        'scope_nomor',
        'fields',
        'alur',
        'aktif',
        'perlu_dekan',
        'ttd_qr_type',
    ];

    /**
     * Hanya template yang boleh dipakai untuk pengajuan.
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /**
     * Filter template berdasarkan role pengusul (mahasiswa/dosen).
     */
    public function scopeUntukPengguna($query, string $targetUser)
    {
        return $query->where('target_user', $targetUser);
    }

    /**
     * Pencarian nama template (opsional).
     */
    public function scopeCari($query, ?string $search)
    {
        return $query->when(
            filled($search),
            fn ($q) => $q->where('nama', 'like', '%' . $search . '%')
        );
    }

    public function suratPengajuan()
    {
        return $this->hasMany(SuratPengajuan::class, 'jenis_surat_id');
    }

    public function isManualTemplate(): bool
    {
        return in_array((string) $this->slug, self::MANUAL_TEMPLATE_SLUGS, true);
    }
}
