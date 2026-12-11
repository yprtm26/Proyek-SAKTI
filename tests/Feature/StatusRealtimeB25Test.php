<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B-25: Pembaruan indikator status surat secara real-time.
 *
 * AC-1: dasbor & riwayat pengusul memperbarui badge/timeline tanpa refresh manual.
 * AC-2: timeline TU -> Kaprodi -> SekFak -> Dekan -> Selesai, kontras >= 4.5:1,
 *       tahap aktif dibedakan dengan teks/aria-current, bukan warna saja.
 * AC-3: koneksi putus tetap menampilkan status terakhir dan sinkron saat kembali.
 */
class StatusRealtimeB25Test extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeUser(string $role): User
    {
        $this->counter++;

        return User::create([
            'name' => ucfirst($role) . ' B25 ' . $this->counter,
            'username' => $role . '_b25_' . $this->counter,
            'password' => 'password',
            'role' => $role,
            'prodi' => 'TI',
            'npm' => $role === 'mahasiswa' ? '221025' . $this->counter : null,
            'nidn' => $role === 'dosen' ? '04250' . $this->counter : null,
        ]);
    }

    private function makeTemplate(array $alur = ['admin', 'kaprodi', 'dekan']): JenisSurat
    {
        $this->counter++;

        return JenisSurat::create([
            'nama' => 'Surat Uji B25 ' . $this->counter,
            'slug' => 'surat-uji-b25-' . $this->counter,
            'kode' => 'PP.20.99',
            'target_user' => 'mahasiswa',
            'fields' => ['keperluan'],
            'alur' => $alur,
            'aktif' => true,
        ]);
    }

    public function test_endpoint_polling_memberikan_status_terkini_tanpa_memuat_ulang_halaman(): void
    {
        $mhs = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate();
        $surat = SuratPengajuan::create([
            'user_id' => $mhs->id,
            'jenis_surat_id' => $template->id,
            'data' => ['keperluan' => 'Uji polling'],
            'status' => 'menunggu',
        ]);

        $this->actingAs($mhs)
            ->getJson('/api/riwayat-surat')
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [[
                    'id',
                    'status',
                    'status_label',
                    'tahap',
                    'alur',
                    'updated_at',
                ]],
            ])
            ->assertJsonPath('data.0.status', 'menunggu')
            ->assertJsonPath('data.0.tahap', 'tu')
            ->assertJsonPath('data.0.alur.0', 'admin');

        // Simulasikan aksi persetujuan di tab lain, lalu polling ulang endpoint.
        $surat->forceFill(['status' => 'diverifikasi_tu'])->saveQuietly();

        $this->actingAs($mhs)
            ->getJson('/api/riwayat-surat')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'diverifikasi_tu')
            ->assertJsonPath('data.0.status_label', 'Diverifikasi TU');
    }

    public function test_riwayat_dan_dashboard_merender_badge_timeline_serta_wadah_polling(): void
    {
        $mhs = $this->makeUser('mahasiswa');
        // Surat Keterangan Aktif: alur Admin TU -> Kaprodi -> Selesai.
        $template = $this->makeTemplate(['admin', 'kaprodi']);
        $surat = SuratPengajuan::create([
            'user_id' => $mhs->id,
            'jenis_surat_id' => $template->id,
            'data' => ['keperluan' => 'Uji timeline'],
            'status' => 'menunggu_kaprodi',
        ]);

        $halaman = $this->actingAs($mhs)->get('/riwayat-surat');
        $halaman->assertOk();
        $halaman->assertSee('data-status-realtime', false);
        $halaman->assertSee('data-surat-id="' . $surat->id . '"', false);
        $halaman->assertSee('data-status="' . $surat->status . '"', false);
        $halaman->assertSee('data-status-badge', false);
        $halaman->assertSee('data-stage="tu"', false);
        $halaman->assertSee('data-stage="kaprodi"', false);
        $halaman->assertSee('data-stage="selesai"', false);
        $halaman->assertSee('aria-current="step"', false);
        $halaman->assertSee('(Tahap saat ini)');
        // Hanya tahap sesuai alur yang dirender.
        $halaman->assertDontSee('data-stage="sekfak"', false);
        $halaman->assertDontSee('data-stage="dekan"', false);
        $halaman->assertDontSee('(belum tersedia)');
        $halaman->assertDontSee('(tidak dalam alur)');
        $halaman->assertSee('data-sync-status', false);

        $dashboard = $this->actingAs($mhs)->get('/mahasiswa/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('Status Pengajuan Terbaru');
        $dashboard->assertSee('data-status-realtime', false);
        $dashboard->assertSee('data-stage="kaprodi"', false);
        $dashboard->assertDontSee('data-stage="dekan"', false);
    }

    public function test_timeline_hanya_menampilkan_tahap_yang_ada_di_alur_template(): void
    {
        $mhs = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['admin']);
        $surat = SuratPengajuan::create([
            'user_id' => $mhs->id,
            'jenis_surat_id' => $template->id,
            'data' => ['keperluan' => 'Uji alur pendek'],
            'status' => 'menunggu',
        ]);

        $html = $this->actingAs($mhs)->get('/riwayat-surat')->getContent();

        $this->assertSame(2, substr_count($html, 'data-stage="tu"')); // desktop + mobile
        $this->assertStringContainsString('data-stage="selesai"', $html);
        $this->assertStringNotContainsString('data-stage="kaprodi"', $html);
        $this->assertStringNotContainsString('data-stage="sekfak"', $html);
        $this->assertStringNotContainsString('data-stage="dekan"', $html);
    }

    public function test_endpoint_polling_hanya_mengembalikan_surat_milik_sendiri_dan_menolak_staf(): void
    {
        $mhsA = $this->makeUser('mahasiswa');
        $mhsB = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['admin']);

        SuratPengajuan::create([
            'user_id' => $mhsA->id,
            'jenis_surat_id' => $template->id,
            'data' => ['keperluan' => 'Milik A'],
            'status' => 'menunggu',
        ]);
        SuratPengajuan::create([
            'user_id' => $mhsB->id,
            'jenis_surat_id' => $template->id,
            'data' => ['keperluan' => 'Milik B'],
            'status' => 'menunggu',
        ]);

        $this->actingAs($mhsA)
            ->getJson('/api/riwayat-surat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis_surat', $template->nama);

        $this->actingAs($this->makeUser('admin'))
            ->getJson('/api/riwayat-surat')
            ->assertForbidden();
    }

    public function test_helper_status_tahap_digunakan_js_dan_blade_secara_konsisten(): void
    {
        $expected = [
            'draf' => 'draf',
            'menunggu' => 'tu',
            'diverifikasi_tu' => 'tu',
            'perlu_revisi' => 'revisi',
            'menunggu_kaprodi' => 'kaprodi',
            'disetujui_kaprodi' => 'kaprodi',
            'menunggu_dekan' => 'dekan',
            'menunggu_admin_final' => 'selesai',
            'disetujui_final' => 'selesai',
            'ditolak' => 'ditolak',
        ];

        foreach ($expected as $status => $tahap) {
            $this->assertSame($tahap, statusTahap($status), $status);
        }
    }
}
