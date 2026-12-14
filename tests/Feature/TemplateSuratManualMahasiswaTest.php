<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateSuratManualMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private function makeMahasiswa(): User
    {
        return User::create([
            'name' => 'Budi Santoso',
            'username' => 'mhs_manual_1',
            'password' => 'password',
            'role' => 'mahasiswa',
            'prodi' => 'TI',
            'npm' => '1402022001',
        ]);
    }

    public function test_tiga_template_manual_muncul_di_dashboard_mahasiswa(): void
    {
        $mahasiswa = $this->makeMahasiswa();

        $response = $this->actingAs($mahasiswa)->get('/mahasiswa/dashboard');

        $response->assertOk();
        $response->assertSee('Pernyataan Cuti Akademik');
        $response->assertSee('Form Ujian Susulan');
        $response->assertSee('Pengunduran Diri');
    }

    public function test_klik_ajukan_surat_menampilkan_template_kosong_untuk_diisi_manual(): void
    {
        $mahasiswa = $this->makeMahasiswa();

        $expectedBySlug = [
            'pernyataan-cuti-akademik' => [
                'title' => 'PERNYATAAN CUTI AKADEMIK',
                'mustSee' => ['4.0.000.1.03.0.12 Rev 00', 'Orang tua/wali,', 'Kepala Program Studi', 'SBAU', 'UPT Perpustakaan', 'Unduh PDF', 'Cetak'],
                'mustNotSee' => ['Budi Santoso', '1402022001', 'Ilmu Perpustakaan', 'cuti/memperpanjang cuti', 'ganjil/genap', 'Coret yang tidak perlu'],
            ],
            'form-ujian-susulan' => [
                'title' => 'FORM UJIAN SUSULAN',
                'mustSee' => ['Mata Kuliah Yang Diujikan', 'Semester / Tahun Ajaran', 'Alasan Tidak Mengikuti Ujian', 'Wadek 1 FTI', 'Catatan :', 'Unduh PDF', 'Cetak'],
                'mustNotSee' => ['Budi Santoso', '1402022001'],
            ],
            'pengunduran-diri' => [
                'title' => 'PENGUNDURAN DIRI',
                'mustSee' => ['4.0.000.1.03.0.13 Rev 01', 'Orang tua/wali,', 'Kepala Program Studi', 'Kepala Tata Usaha', 'UPT Perpustakaan', 'Unduh PDF', 'Cetak'],
                'mustNotSee' => ['Budi Santoso', '1402022001', 'Ilmu Perpustakaan', 'ganjil/genap', 'Coret yang tidak perlu'],
            ],
        ];

        foreach ($expectedBySlug as $slug => $assertions) {
            $jenisSurat = JenisSurat::where('slug', $slug)->firstOrFail();

            $response = $this->actingAs($mahasiswa)->get('/mahasiswa/surat/ajukan/' . $jenisSurat->id);

            $response->assertOk();
            $response->assertSee($assertions['title']);

            foreach ($assertions['mustSee'] as $text) {
                $response->assertSee($text);
            }

            $html = $response->getContent();
            $sheetStart = strpos($html, 'id="manual-template-print-area"');
            $this->assertNotFalse($sheetStart, 'Elemen pratinjau template tidak ditemukan.');
            $sheetHtml = substr($html, $sheetStart);

            foreach ($assertions['mustNotSee'] as $text) {
                $this->assertStringNotContainsString($text, $sheetHtml);
            }
        }
    }

    public function test_mahasiswa_dapat_mengunduh_pdf_untuk_ketiga_template_manual(): void
    {
        $mahasiswa = $this->makeMahasiswa();

        foreach (JenisSurat::MANUAL_TEMPLATE_SLUGS as $slug) {
            $jenisSurat = JenisSurat::where('slug', $slug)->firstOrFail();

            $response = $this->actingAs($mahasiswa)->get('/mahasiswa/surat/ajukan/' . $jenisSurat->id . '/pdf');

            $response->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_template_manual_tidak_dapat_disubmit_atau_disimpan_sebagai_draf(): void
    {
        $mahasiswa = $this->makeMahasiswa();
        $jenisSurat = JenisSurat::where('slug', 'pernyataan-cuti-akademik')->firstOrFail();

        $this->actingAs($mahasiswa)
            ->postJson('/mahasiswa/surat/ajukan/' . $jenisSurat->id, [])
            ->assertStatus(422);

        $this->actingAs($mahasiswa)
            ->postJson('/surat/draf', ['jenis_surat_id' => $jenisSurat->id])
            ->assertStatus(422);

        $this->assertSame(0, SuratPengajuan::count());
    }

    public function test_endpoint_pdf_template_manual_menolak_jenis_surat_non_manual(): void
    {
        $mahasiswa = $this->makeMahasiswa();
        $nonManual = JenisSurat::create([
            'nama' => 'Surat Non Manual',
            'slug' => 'surat-non-manual-test',
            'target_user' => 'mahasiswa',
            'alur' => ['admin'],
            'fields' => ['keperluan'],
            'aktif' => true,
        ]);

        $this->actingAs($mahasiswa)
            ->get('/mahasiswa/surat/ajukan/' . $nonManual->id . '/pdf')
            ->assertNotFound();
    }
}
