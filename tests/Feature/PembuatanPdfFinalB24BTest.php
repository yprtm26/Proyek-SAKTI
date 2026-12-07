<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PembuatanPdfFinalB24BTest extends TestCase
{
    use RefreshDatabase;

    private function createSetup(): array
    {
        $admin = User::create([
            'name' => 'Admin TU PDF',
            'username' => 'admin.b24b',
            'email' => 'admin.b24b@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $dosen = User::create([
            'name' => 'Dosen PDF',
            'username' => 'dosen.b24b',
            'email' => 'dosen.b24b@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'dosen',
            'prodi' => 'TI',
            'nidn' => '531141195777',
        ]);

        $jenis = JenisSurat::create([
            'nama' => 'Surat Tugas Narasumber Uji',
            'slug' => 'surat-tugas-narasumber-uji-dinamis',
            'kode' => 'ST',
            'scope_nomor' => 'FTI',
            'target_user' => 'dosen',
            'alur' => ['admin', 'kaprodi', 'dekan'],
            'fields' => ['nama_tempat', 'kota'],
            'aktif' => true,
        ]);

        return [$admin, $dosen, $jenis];
    }

    public function test_generate_pdf_final_menghasilkan_dan_menyimpan_berkas_pdf_valid_di_storage(): void
    {
        Storage::fake('local');
        [$admin, $dosen, $jenis] = $this->createSetup();

        $surat = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [
                'perihal' => 'Menjadi   Narasumber   Workshop   Nasional',
                'nama_tempat' => 'Auditorium   FTI   YARSI',
                'kota' => 'Jakarta   Pusat',
            ],
            'nama_tempat' => 'Auditorium FTI YARSI',
            'kota' => 'Jakarta Pusat',
            'status' => 'disetujui_final',
            'nomor_surat' => '0005/FTI/ST/XII/2026',
            'tanggal_disetujui_final' => now(),
            'qr_token' => (string) Str::uuid(),
            'penandatangan' => 'Dr. Ummi Azizah Rachmawati, M.Kom.',
        ]);

        $response = $this->actingAs($admin)
            ->postJson("/admin/surat/{$surat->id}/generate-pdf");

        $response->assertOk()
            ->assertJson(['status' => 'ok']);

        $surat->refresh();
        $this->assertNotNull($surat->pdf_path);
        $this->assertNotNull($surat->pdf_generated_at);
        Storage::disk('local')->assertExists($surat->pdf_path);

        $bytes = Storage::disk('local')->get($surat->pdf_path);
        $this->assertStringStartsWith('%PDF-', (string) $bytes);
        $this->assertGreaterThan(1000, strlen((string) $bytes));
    }

    public function test_generate_pdf_final_ditolak_400_bila_surat_belum_disetujui_atau_belum_bernomor_valid(): void
    {
        Storage::fake('local');
        [$admin, $dosen, $jenis] = $this->createSetup();

        // Status masih Diverifikasi TU (belum disetujui akhir) -> 400
        $suratBelumSah = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'diverifikasi_tu',
            'nomor_surat' => '0006/FTI/ST/XII/2026',
        ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$suratBelumSah->id}/generate-pdf")
            ->assertStatus(400);

        $this->assertNull($suratBelumSah->fresh()->pdf_path);

        // Status sudah disetujui_final tapi nomor surat belum valid / kosong -> 400
        $suratTanpaNomorValid = SuratPengajuan::create([
            'user_id' => $dosen->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'disetujui_final',
            'nomor_surat' => 'NOMOR-SALAH',
            'tanggal_disetujui_final' => now(),
        ]);

        $this->actingAs($admin)
            ->postJson("/admin/surat/{$suratTanpaNomorValid->id}/generate-pdf")
            ->assertStatus(400);

        $this->assertNull($suratTanpaNomorValid->fresh()->pdf_path);
    }
}
