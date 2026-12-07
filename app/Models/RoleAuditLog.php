<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * B-04: catatan perubahan role akun oleh Super Admin.
 */
class RoleAuditLog extends Model
{
    protected $table = 'role_audit_logs';

    protected $fillable = [
        'actor_id',
        'target_user_id',
        'role_lama',
        'role_baru',
        'ip_address',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
