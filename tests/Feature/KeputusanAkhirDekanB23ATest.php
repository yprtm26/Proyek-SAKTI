<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeputusanAkhirDekanB23ATest extends TestCase
{
    use RefreshDatabase;

    private function createUsers(): array
    {
        $dekan = User::create([
            'name' => 'Dr. Dekan FTI',
            'username' => 'dekan.b23a',
            'email' => 'dekan.b23a@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'dekan',
        ]);

        $kaprodi = User::create([
            'name' => 'Kaprodi TI',
            'username' => 'kaprodi.b23a',
            'email' => 'kaprodi.b23a@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'kaprodi',
            'prodi' => 'TI',
        ]);

        $mahasiswa = User::create([
            'name' => 'Mahasiswa Uji B23A',
            'username' => 'mhs.b23a',
            'email' => 'mhs.b23a@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'mahasiswa',
            'prodi' => 'TI',
            'npm' => '1402024501',
        ]);

        $dosen = User::create([
            'name' => 'Dosen Uji B23A',
            'username' => 'dosen.b23a',
            'email' => 'dosen.b23a@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'dosen',
            'prodi' => 'TI',
            'nidn' => '531141195501',
        ]);

        return [$dekan, $kaprodi, $mahasiswa, $dosen];
    }

    private function createJenis(string $target = 'mahasiswa'): JenisSurat
    {
        return JenisSurat::create([
            'nama' => 'Surat Pengantar Dekan ' . ucfirst($target),
            'slug' => 'surat-pengantar-dekan-' . $target,
            'kode' => 'SP',
            'scope_nomor' => $target === 'mahasiswa' ? 'PRODI' : 'FTI',
            'target_user' => $target,
            'alur' => ['admin', 'dekan'],
            'fields' => [],
            'aktif' => true,
        ]);
    }

    public function test_dekan_dapat_menyetujui_surat_mahasiswa_beserta_timestamp_nomor_dan_pdf_final(): void
    {
        Storage::fake('local');
        [$dekan, , $mahasiswa] = $this->createUsers();
        $jenis = $this->createJenis('mahasiswa');

        $surat = SuratPengajuan::create([
            'user_id' => $mahasiswa->id,
            'jenis_surat_id' => $jenis->id,
            'data' => ['keperluan' => 'Pengajuan resmi'],
            'status' => 'menunggu_dekan',
        ]);

        $this->actingAs($dekan)
            ->post("/dekan/surat/{$surat->id}/setujui")
            ->assertRedirect('/dekan/dashboard');

        $surat->refresh();
        $this->assertSame('disetujui_final', $surat->status);
        $this->assertSame('disetujui', $surat->keputusan_dekan);
        $this->assertSame($dekan->id, $surat->diputuskan_dekan_oleh);
        $this->assertNotNull($surat->diputuskan_dekan_at);
        $this->assertNotNull($surat->nomor_surat);
        $this->assertNotNull($surat->pdf_path);
        Storage::disk('local')->assertExists($surat->pdf_path);
    }

    public function test_halaman_detail_dekan_menampilkan_modal_konfirmasi_aksesibel_dengan_ringkasan(): void
    {
        [$dekan, , $mahasiswa] = $this->createUsers();
        $jenis = $this->createJenis('mahasiswa');

        $surat = SuratPengajuan::create([
            'user_id' => $mahasiswa->id,
            'jenis_surat_id' => $jenis->id,
            'data' => ['keperluan' => 'Rekomendasi'],
            'status' => 'menunggu_dekan',
        ]);

        $this->actingAs($dekan)
            ->get("/dekan/surat/{$surat->id}")
            ->assertOk()
            ->assertSee('Konfirmasi Keputusan Akhir Dekan')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-required="true"', false)
            ->assertSee($jenis->nama)
            ->assertSee($mahasiswa->name);
    }

    public function test_penolakan_dekan_menolak_alasan_kosong_dan_menyimpan_alasan_valid_beserta_timestamp(): void
    {
        [$dekan, , , $dosen] = $this->createUsers();
        $jenis = $this->createJenis('dosen');

        $surat = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => ['kegiatan' => 'Seminar'],
            'status' => 'menunggu_dekan',
        ]);

        // Alasan kosong -> ditolak 422
        $this->actingAs($dekan)
            ->postJson("/dekan/surat/{$surat->id}/tolak", ['alasan_tolak' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['alasan_tolak']);

        // Alasan hanya spasi -> ditolak 422
        $this->actingAs($dekan)
            ->postJson("/dekan/surat/{$surat->id}/tolak", ['alasan_tolak' => '        '])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['alasan_tolak']);

        // Alasan valid -> ditolak dan timestamp tercatat
        $this->actingAs($dekan)
            ->post("/dekan/surat/{$surat->id}/tolak", [
                'alasan_tolak' => 'Jadwal   bentrok   dengan agenda fakultas',
            ])
            ->assertRedirect('/dekan/dashboard');

        $surat->refresh();
        $this->assertSame('ditolak', $surat->status);
        $this->assertSame('ditolak', $surat->keputusan_dekan);
        $this->assertSame($dekan->id, $surat->diputuskan_dekan_oleh);
        $this->assertNotNull($surat->diputuskan_dekan_at);
        $this->assertSame('Jadwal bentrok dengan agenda fakultas', $surat->alasan_tolak);
    }

    public function test_non_dekan_ditolak_403_saat_mengakses_endpoint_keputusan_dekan(): void
    {
        [, $kaprodi, $mahasiswa] = $this->createUsers();
        $jenis = $this->createJenis('mahasiswa');

        $surat = SuratPengajuan::create([
            'user_id' => $mahasiswa->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'menunggu_dekan',
        ]);

        $this->actingAs($kaprodi)
            ->post("/dekan/surat/{$surat->id}/setujui")
            ->assertForbidden();

        $this->actingAs($kaprodi)
            ->post("/dekan/surat/{$surat->id}/tolak", ['alasan_tolak' => 'Coba akses ilegal'])
            ->assertForbidden();
    }
}
