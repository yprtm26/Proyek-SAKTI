<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\NomorSuratLog;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ValidasiNomorSuratB24ATest extends TestCase
{
    use RefreshDatabase;

    private function createActors(): array
    {
        $admin = User::create([
            'name' => 'Admin TU Uji',
            'username' => 'admin.b24a',
            'email' => 'admin.b24a@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $dosen = User::create([
            'name' => 'Dosen Uji B24A',
            'username' => 'dosen.b24a',
            'email' => 'dosen.b24a@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'dosen',
            'prodi' => 'TI',
            'nidn' => '531141195123',
        ]);

        $jenis = JenisSurat::create([
            'nama' => 'Surat Tugas Validasi Nomor',
            'slug' => 'surat-tugas-validasi-nomor',
            'kode' => 'ST',
            'scope_nomor' => 'FTI',
            'target_user' => 'dosen',
            'alur' => ['admin', 'kaprodi', 'dekan'],
            'fields' => ['nama_tempat', 'kota'],
            'aktif' => true,
        ]);

        return [$admin, $dosen, $jenis];
    }

    public function test_validasi_dan_finalisasi_berhasil_untuk_nomor_resmi_unik_dan_mencatat_riwayat(): void
    {
        Storage::fake('local');
        [$admin, $dosen, $jenis] = $this->createActors();

        $surat = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => ['nama_tempat' => 'Aula FTI', 'kota' => 'Jakarta'],
            'nama_tempat' => 'Aula FTI',
            'kota' => 'Jakarta',
            'status' => 'menunggu_admin_final',
        ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$surat->id}/validasi-nomor", [
                'nomor_surat' => '0001/FTI/ST/XII/2026',
            ])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'status' => 'valid',
                'nomor_surat' => '0001/FTI/ST/XII/2026',
            ]);

        $this->actingAs($admin)
            ->post("/admin/surat/{$surat->id}/finalisasi", [
                'nomor_surat' => '0001/FTI/ST/XII/2026',
                'tanggal_ttd' => '2026-12-07',
            ])
            ->assertRedirect('/admin/dashboard');

        $surat->refresh();
        $this->assertSame('disetujui_final', $surat->status);
        $this->assertSame('0001/FTI/ST/XII/2026', $surat->nomor_surat);
        $this->assertGreaterThanOrEqual(2, NomorSuratLog::where('surat_pengajuan_id', $surat->id)->count());

        // Halaman detail Admin TU menampilkan riwayat validasi nomor surat.
        $this->actingAs($admin)
            ->get("/admin/surat/{$surat->id}")
            ->assertOk()
            ->assertSee('Riwayat Validasi')
            ->assertSee('0001/FTI/ST/XII/2026');
    }

    public function test_endpoint_validasi_dan_finalisasi_menolak_format_nomor_salah_dengan_422(): void
    {
        [$admin, $dosen, $jenis] = $this->createActors();

        $surat = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'menunggu_admin_final',
        ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$surat->id}/validasi-nomor", [
                'nomor_surat' => 'FORMAT-ASAL-123',
            ])
            ->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'status' => 'format_tidak_valid',
            ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$surat->id}/finalisasi", [
                'nomor_surat' => 'FORMAT-ASAL-123',
                'tanggal_ttd' => '2026-12-07',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nomor_surat']);

        $this->assertSame('menunggu_admin_final', $surat->fresh()->status);
        $this->assertDatabaseHas('nomor_surat_logs', [
            'surat_pengajuan_id' => $surat->id,
            'nomor_baru' => 'FORMAT-ASAL-123',
            'status_validasi' => 'format_tidak_valid',
        ]);
    }

    public function test_endpoint_validasi_dan_finalisasi_menolak_nomor_duplikat_dengan_422(): void
    {
        [$admin, $dosen, $jenis] = $this->createActors();

        SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'disetujui_final',
            'nomor_surat' => '0010/FTI/ST/XII/2026',
            'tanggal_disetujui_final' => now(),
        ]);

        $suratBaru = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'menunggu_admin_final',
        ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$suratBaru->id}/validasi-nomor", [
                'nomor_surat' => '0010/FTI/ST/XII/2026',
            ])
            ->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'status' => 'duplikat',
            ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$suratBaru->id}/finalisasi", [
                'nomor_surat' => '0010/FTI/ST/XII/2026',
                'tanggal_ttd' => '2026-12-07',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nomor_surat']);

        $this->assertSame('menunggu_admin_final', $suratBaru->fresh()->status);
        $this->assertDatabaseHas('nomor_surat_logs', [
            'surat_pengajuan_id' => $suratBaru->id,
            'nomor_baru' => '0010/FTI/ST/XII/2026',
            'status_validasi' => 'duplikat',
        ]);
    }
}
