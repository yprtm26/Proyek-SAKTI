<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersetujuanKaprodiB21Test extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeUser(string $role, string $prodi = 'TI', array $attributes = []): User
    {
        $this->counter++;

        return User::create(array_merge([
            'name' => ucfirst($role) . ' B21 ' . $this->counter,
            'username' => $role . '_b21_' . $this->counter,
            'password' => 'password',
            'role' => $role,
            'prodi' => $prodi,
            'npm' => $role === 'mahasiswa' ? '221210' . $this->counter : null,
            'nidn' => $role === 'dosen' ? '04221' . $this->counter : null,
        ], $attributes));
    }

    private function makeSurat(User $pengusul, string $status, array $alur = ['admin', 'kaprodi']): SuratPengajuan
    {
        $this->counter++;

        $template = JenisSurat::create([
            'nama' => 'Surat Tugas Kaprodi ' . $this->counter,
            'slug' => 'surat-tugas-kaprodi-' . $this->counter,
            'target_user' => $pengusul->role === 'dosen' ? 'dosen' : 'mahasiswa',
            'fields' => ['keperluan'],
            'alur' => $alur,
            'aktif' => true,
            'perlu_dekan' => false,
        ]);

        return SuratPengajuan::create([
            'user_id' => $pengusul->id,
            'jenis_surat_id' => $template->id,
            'data' => ['keperluan' => 'Uji Kaprodi'],
            'status' => $status,
        ]);
    }

    public function test_kaprodi_melihat_surat_tugas_prodinya_yang_diverifikasi_tu(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenTi = $this->makeUser('dosen', 'TI', ['name' => 'Dosen TI Terlihat']);
        $dosenPdSI = $this->makeUser('dosen', 'PdSI', ['name' => 'Dosen PdSI Tersembunyi']);

        $this->makeSurat($dosenTi, 'diverifikasi_tu');
        $this->makeSurat($dosenPdSI, 'diverifikasi_tu');

        $response = $this->actingAs($kaprodiTi)->get('/kaprodi/dashboard');

        $response->assertOk()
            ->assertSee('Dosen TI Terlihat')
            ->assertSee('Diverifikasi TU')
            ->assertDontSee('Dosen PdSI Tersembunyi');
    }

    public function test_kaprodi_tidak_melihat_surat_mahasiswa_diverifikasi_tu(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $mahasiswaTi = $this->makeUser('mahasiswa', 'TI', ['name' => 'Mahasiswa Belum Diteruskan']);

        $this->makeSurat($mahasiswaTi, 'diverifikasi_tu');

        $this->actingAs($kaprodiTi)
            ->get('/kaprodi/dashboard')
            ->assertOk()
            ->assertDontSee('Mahasiswa Belum Diteruskan');
    }

    public function test_kaprodi_dapat_menyetujui_surat_tugas_dari_diverifikasi_tu_menjadi_disetujui_kaprodi(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenTi = $this->makeUser('dosen', 'TI');
        $surat = $this->makeSurat($dosenTi, 'diverifikasi_tu');

        $this->actingAs($kaprodiTi)
            ->post('/kaprodi/surat/' . $surat->id . '/setujui')
            ->assertRedirect('/kaprodi/dashboard');

        $this->assertSame('disetujui_kaprodi', $surat->fresh()->status);
    }

    public function test_kaprodi_dapat_menyetujui_surat_tugas_dari_menunggu_kaprodi(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenTi = $this->makeUser('dosen', 'TI');
        $surat = $this->makeSurat($dosenTi, 'menunggu_kaprodi');

        $this->actingAs($kaprodiTi)
            ->post('/kaprodi/surat/' . $surat->id . '/setujui')
            ->assertRedirect('/kaprodi/dashboard');

        $this->assertSame('disetujui_kaprodi', $surat->fresh()->status);
    }

    public function test_penolakan_kaprodi_wajib_memiliki_alasan_dan_alasan_dicatat(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenTi = $this->makeUser('dosen', 'TI');
        $surat = $this->makeSurat($dosenTi, 'menunggu_kaprodi');

        // Tanpa alasan: ditolak dan status tidak berubah.
        $this->actingAs($kaprodiTi)
            ->postJson('/kaprodi/surat/' . $surat->id . '/tolak', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_tolak');

        $this->assertSame('menunggu_kaprodi', $surat->fresh()->status);

        // Dengan alasan: tersimpan dan terbaca.
        $this->actingAs($kaprodiTi)
            ->post('/kaprodi/surat/' . $surat->id . '/tolak', [
                'alasan_tolak' => '  Data   anggota tidak lengkap  ',
            ])
            ->assertRedirect('/kaprodi/dashboard');

        $surat->refresh();
        $this->assertSame('ditolak', $surat->status);
        $this->assertSame('Data anggota tidak lengkap', $surat->alasan_tolak);
    }

    public function test_alasan_penolakan_terlalu_pendek_ditolak(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenTi = $this->makeUser('dosen', 'TI');
        $surat = $this->makeSurat($dosenTi, 'menunggu_kaprodi');

        $this->actingAs($kaprodiTi)
            ->postJson('/kaprodi/surat/' . $surat->id . '/tolak', [
                'alasan_tolak' => 'no',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_tolak');

        $this->assertSame('menunggu_kaprodi', $surat->fresh()->status);
    }

    public function test_alasan_penolakan_hanya_spasi_ditolak(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenTi = $this->makeUser('dosen', 'TI');
        $surat = $this->makeSurat($dosenTi, 'menunggu_kaprodi');

        $this->actingAs($kaprodiTi)
            ->postJson('/kaprodi/surat/' . $surat->id . '/tolak', [
                'alasan_tolak' => '        ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_tolak');

        $this->assertSame('menunggu_kaprodi', $surat->fresh()->status);
    }

    public function test_akses_lintas_prodi_ditolak_403_pada_detail_setujui_dan_tolak(): void
    {
        $kaprodiTi = $this->makeUser('kaprodi', 'TI');
        $dosenPdSI = $this->makeUser('dosen', 'PdSI');
        $surat = $this->makeSurat($dosenPdSI, 'menunggu_kaprodi');

        $this->actingAs($kaprodiTi)
            ->get('/kaprodi/surat/' . $surat->id)
            ->assertStatus(403);

        $this->actingAs($kaprodiTi)
            ->post('/kaprodi/surat/' . $surat->id . '/setujui')
            ->assertStatus(403);

        $this->actingAs($kaprodiTi)
            ->post('/kaprodi/surat/' . $surat->id . '/tolak', [
                'alasan_tolak' => 'Data tidak sesuai',
            ])
            ->assertStatus(403);

        $this->assertSame('menunggu_kaprodi', $surat->fresh()->status);
    }
}
