<?php

namespace Tests\Feature;

use App\Models\RoleAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenRoleB04Test extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeUser(string $role, array $attributes = []): User
    {
        $this->counter++;

        return User::create(array_merge([
            'name' => ucfirst($role) . ' B04 ' . $this->counter,
            'username' => $role . '_b04_' . $this->counter,
            'email' => $role . $this->counter . '@example.test',
            'password' => 'password',
            'role' => $role,
            'prodi' => in_array($role, ['mahasiswa', 'dosen', 'kaprodi'], true) ? 'TI' : null,
            'npm' => $role === 'mahasiswa' ? '221040' . $this->counter : null,
            'nidn' => $role === 'dosen' ? '04204' . $this->counter : null,
        ], $attributes));
    }

    public function test_super_admin_dapat_mengubah_role_pengguna_lain_dan_mencatat_audit(): void
    {
        $admin = $this->makeUser('administrator');
        $target = $this->makeUser('mahasiswa');

        $response = $this->actingAs($admin)
            ->post('/administrator/ubah-role/' . $target->id, [
                'role' => 'admin',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame('admin', $target->fresh()->role);

        $this->assertDatabaseHas('role_audit_logs', [
            'actor_id' => $admin->id,
            'target_user_id' => $target->id,
            'role_lama' => 'mahasiswa',
            'role_baru' => 'admin',
        ]);

        $this->assertSame(1, RoleAuditLog::query()->count());
    }

    public function test_super_admin_dapat_mengubah_role_kaprodi_dengan_prodi(): void
    {
        $admin = $this->makeUser('administrator');
        $target = $this->makeUser('dosen');

        $this->actingAs($admin)
            ->post('/administrator/ubah-role/' . $target->id, [
                'role' => 'kaprodi',
                'prodi' => 'PdSI',
            ])
            ->assertRedirect();

        $target->refresh();
        $this->assertSame('kaprodi', $target->role);
        $this->assertSame('PdSI', $target->prodi);
    }

    public function test_super_admin_tidak_boleh_menurunkan_role_akun_sendiri(): void
    {
        $admin = $this->makeUser('administrator');

        $this->actingAs($admin)
            ->post('/administrator/ubah-role/' . $admin->id, [
                'role' => 'admin',
            ])
            ->assertStatus(403);

        $this->assertSame('administrator', $admin->fresh()->role);
        $this->assertSame(0, RoleAuditLog::query()->count());
    }

    public function test_pengguna_selain_super_admin_ditolak_403(): void
    {
        $adminTu = $this->makeUser('admin');
        $target = $this->makeUser('mahasiswa');

        $this->actingAs($adminTu)
            ->post('/administrator/ubah-role/' . $target->id, [
                'role' => 'dekan',
            ])
            ->assertStatus(403);

        $this->assertSame('mahasiswa', $target->fresh()->role);
    }

    public function test_role_di_luar_whitelist_ditolak_422(): void
    {
        $admin = $this->makeUser('administrator');
        $target = $this->makeUser('mahasiswa');

        $this->actingAs($admin)
            ->post('/administrator/ubah-role/' . $target->id, [
                'role' => 'sekfak',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('mahasiswa', $target->fresh()->role);
    }

    public function test_dashboard_menampilkan_seluruh_akun_dan_kontrol_role_aksesibel(): void
    {
        $admin = $this->makeUser('administrator');
        $mahasiswa = $this->makeUser('mahasiswa', ['name' => 'Mahasiswa Terdaftar']);

        $response = $this->actingAs($admin)->get('/administrator/dashboard');

        $response->assertOk()
            ->assertSee('Mahasiswa Terdaftar')
            ->assertSee($mahasiswa->username)
            ->assertSee('Seluruh Akun')
            ->assertSee('Riwayat Perubahan Role')
            // Fokus keyboard terlihat (ring kontras) pada kontrol ubah role.
            ->assertSee('focus:ring-2', false)
            ->assertSee('value="administrator"', false)
            ->assertSee('value="mahasiswa"', false)
            ->assertSee('value="dosen"', false);
    }
}
