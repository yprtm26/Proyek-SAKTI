<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use App\Services\SuratPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnduhPdfB29Test extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeUser(string $role): User
    {
        $this->counter++;

        return User::create([
            'name' => ucfirst($role) . ' B29 ' . $this->counter,
            'username' => $role . '_b29_' . $this->counter,
            'password' => 'password',
            'role' => $role,
            'prodi' => 'TI',
            'npm' => $role === 'mahasiswa' ? '2290' . $this->counter : null,
            'nidn' => $role === 'dosen' ? '04290' . $this->counter : null,
        ]);
    }

    private function makeJenis(string $target = 'mahasiswa'): JenisSurat
    {
        $this->counter++;

        return JenisSurat::create([
            'nama' => 'Surat Keterangan Uji B29',
            'slug' => 'surat-keterangan-uji-b29-' . $this->counter,
            'kode' => 'SK',
            'scope_nomor' => 'FTI',
            'target_user' => $target,
            'fields' => ['keperluan'],
            'alur' => ['admin'],
            'aktif' => true,
        ]);
    }

    private function makeSurat(User $user, JenisSurat $jenis, string $status, ?string $pdfPath = null): SuratPengajuan
    {
        $this->counter++;

        return SuratPengajuan::create([
            'user_id' => $user->id,
            'jenis_surat_id' => $jenis->id,
            'data' => ['keperluan' => 'Uji unduh PDF'],
            'status' => $status,
            'nomor_surat' => '00' . $this->counter . '/FTI/SK/XII/2026',
            'qr_token' => (string) Str::uuid(),
            'tanggal_disetujui_final' => $status === 'disetujui_final' ? now() : null,
            'pdf_path' => $pdfPath,
            'pdf_generated_at' => $pdfPath ? now()->subDay() : null,
        ]);
    }

    /** Berkas palsu yang sudah tersimpan — dipakai untuk membuktikan endpoint menyajikan pdf_path. */
    private function simpanPdfPalsu(string $path): string
    {
        $isi = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF\n";
        Storage::disk(SuratPdfService::DISK)->put($path, $isi);

        return $isi;
    }

    public function test_pengusul_dapat_mengunduh_pdf_resmi_dari_berkas_yang_sudah_disimpan(): void
    {
        Storage::fake(SuratPdfService::DISK);

        $pengusul = $this->makeUser('mahasiswa');
        $jenis = $this->makeJenis();
        $path = 'surat-final/2026/surat-b29.pdf';
        $isi = $this->simpanPdfPalsu($path);
        $surat = $this->makeSurat($pengusul, $jenis, 'disetujui_final', $path);

        $response = $this->actingAs($pengusul)->get('/surat/' . $surat->id . '/unduh-pdf');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
        $this->assertSame($isi, $response->streamedContent());

        // Berkas tersimpan dipakai langsung: PDF tidak di-generate ulang.
        $this->assertSame(
            $surat->pdf_generated_at?->toDateTimeString(),
            $surat->fresh()->pdf_generated_at?->toDateTimeString()
        );
    }

    public function test_riwayat_menampilkan_tombol_unduh_aktif_hanya_pada_surat_selesai(): void
    {
        Storage::fake(SuratPdfService::DISK);

        $pengusul = $this->makeUser('mahasiswa');
        $jenis = $this->makeJenis();
        $path = 'surat-final/2026/surat-b29-riwayat.pdf';
        $this->simpanPdfPalsu($path);

        $selesai = $this->makeSurat($pengusul, $jenis, 'disetujui_final', $path);
        $menunggu = $this->makeSurat($pengusul, $jenis, 'menunggu');

        $response = $this->actingAs($pengusul)->get('/riwayat-surat');

        $response->assertOk()->assertSee('Unduh PDF');
        $html = $response->getContent();

        $this->assertStringContainsString(
            'href="/surat/' . $selesai->id . '/unduh-pdf"',
            $html,
            'Tombol unduh aktif harus mengarah ke endpoint B-29.'
        );
        $this->assertStringNotContainsString(
            'href="/surat/' . $menunggu->id . '/unduh-pdf"',
            $html,
            'Surat belum selesai tidak boleh memiliki tautan unduh aktif.'
        );
        $jumlahPenanda = substr_count($html, 'data-unduh-pdf');
        $jumlahNonaktif = substr_count($html, 'data-unduh-pdf-nonaktif');
        // Dua rendering (desktop + mobile) untuk masing-masing dua surat.
        $this->assertSame(4, $jumlahPenanda - $jumlahNonaktif);
        $this->assertSame(4, $jumlahNonaktif);
        $this->assertStringContainsString('PDF resmi dapat diunduh setelah surat selesai', $html);

        $this->actingAs($pengusul)->getJson('/api/riwayat-surat')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $selesai->id,
                'unduh_url' => '/surat/' . $selesai->id . '/unduh-pdf',
            ])
            ->assertJsonFragment([
                'id' => $menunggu->id,
                'unduh_url' => null,
            ]);
    }

    public function test_endpoint_menolak_pengusul_lain_surat_belum_selesai_dan_role_staf(): void
    {
        Storage::fake(SuratPdfService::DISK);

        $pengusul = $this->makeUser('mahasiswa');
        $pengusulLain = $this->makeUser('mahasiswa');
        $staf = $this->makeUser('admin');
        $jenis = $this->makeJenis();
        $path = 'surat-final/2026/surat-b29-akses.pdf';
        $this->simpanPdfPalsu($path);

        $suratSelesai = $this->makeSurat($pengusul, $jenis, 'disetujui_final', $path);
        $suratMenunggu = $this->makeSurat($pengusul, $jenis, 'menunggu');

        $this->actingAs($pengusulLain)
            ->get('/surat/' . $suratSelesai->id . '/unduh-pdf')
            ->assertForbidden();

        $this->actingAs($pengusul)
            ->get('/surat/' . $suratMenunggu->id . '/unduh-pdf')
            ->assertForbidden();

        $this->actingAs($staf)
            ->get('/surat/' . $suratSelesai->id . '/unduh-pdf')
            ->assertForbidden();

        Auth::logout();
        $this->get('/surat/' . $suratSelesai->id . '/unduh-pdf')->assertRedirect(route('login'));
    }
}
