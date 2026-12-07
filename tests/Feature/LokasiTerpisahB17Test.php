<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratPengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LokasiTerpisahB17Test extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeUser(string $role): User
    {
        $this->counter++;

        return User::create([
            'name' => ucfirst($role) . ' B17 ' . $this->counter,
            'username' => $role . '_b17_' . $this->counter,
            'password' => 'password',
            'role' => $role,
            'prodi' => 'TI',
            'npm' => $role === 'mahasiswa' ? '221070' . $this->counter : null,
            'nidn' => $role === 'dosen' ? '04207' . $this->counter : null,
        ]);
    }

    private function makeTemplate(array $fields, string $target = 'mahasiswa'): JenisSurat
    {
        $this->counter++;

        return JenisSurat::create([
            'nama' => 'Template Lokasi ' . $this->counter,
            'slug' => 'template-lokasi-' . $this->counter,
            'target_user' => $target,
            'fields' => $fields,
            'alur' => ['admin', 'kaprodi'],
            'aktif' => true,
        ]);
    }

    public function test_nama_tempat_dan_kota_terpisah_tersimpan_dan_spasi_dipadatkan(): void
    {
        $mahasiswa = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['keperluan', 'nama_tempat', 'kota']);

        $this->actingAs($mahasiswa)
            ->post('/mahasiswa/surat/ajukan/' . $template->id, [
                'keperluan' => 'Keperluan    dengan   spasi',
                'nama_tempat' => 'Gedung   A   Lantai 2',
                'kota' => 'Jakarta    Barat',
            ])
            ->assertRedirect();

        $surat = SuratPengajuan::query()->sole();

        $this->assertSame('Keperluan dengan spasi', $surat->data['keperluan']);
        $this->assertSame('Gedung A Lantai 2', $surat->data['nama_tempat']);
        $this->assertSame('Jakarta Barat', $surat->data['kota']);

        // Kolom database terpisah juga terisi.
        $this->assertSame('Gedung A Lantai 2', $surat->nama_tempat);
        $this->assertSame('Jakarta Barat', $surat->kota);
    }

    public function test_submit_ditolak_jika_kota_kosong(): void
    {
        $mahasiswa = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['keperluan', 'nama_tempat', 'kota']);

        $this->actingAs($mahasiswa)
            ->postJson('/mahasiswa/surat/ajukan/' . $template->id, [
                'keperluan' => 'Keperluan',
                'nama_tempat' => 'Gedung A',
                'kota' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kota');

        $this->assertSame(0, SuratPengajuan::query()->count());
    }

    public function test_submit_ditolak_jika_nama_tempat_kosong(): void
    {
        $mahasiswa = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['keperluan', 'nama_tempat', 'kota']);

        $this->actingAs($mahasiswa)
            ->postJson('/mahasiswa/surat/ajukan/' . $template->id, [
                'keperluan' => 'Keperluan',
                'nama_tempat' => '   ',
                'kota' => 'Jakarta',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama_tempat');

        $this->assertSame(0, SuratPengajuan::query()->count());
    }

    public function test_kontrak_lama_tempat_tetap_diterima_dan_dinormalisasi(): void
    {
        $mahasiswa = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['keperluan', 'tempat']);

        $this->actingAs($mahasiswa)
            ->post('/mahasiswa/surat/ajukan/' . $template->id, [
                'keperluan' => 'Keperluan',
                'tempat' => 'Lab   A-301',
            ])
            ->assertRedirect();

        $surat = SuratPengajuan::query()->sole();

        $this->assertSame('Lab A-301', $surat->data['tempat']);
        $this->assertSame('Lab A-301', $surat->data['nama_tempat']);
        $this->assertSame('Lab A-301', $surat->nama_tempat);
        $this->assertNull($surat->kota);
    }

    public function test_draf_menyimpan_lokasi_terpisah_dan_menormalkan_spasi(): void
    {
        $mahasiswa = $this->makeUser('mahasiswa');
        $template = $this->makeTemplate(['keperluan', 'nama_tempat', 'kota']);

        $this->actingAs($mahasiswa)
            ->postJson('/surat/draf', [
                'jenis_surat_id' => $template->id,
                'keperluan' => 'Draf   keperluan',
                'nama_tempat' => 'Ruang   501',
                'kota' => 'Jakarta   Pusat',
            ])
            ->assertStatus(201);

        $draf = SuratPengajuan::query()->sole();
        $this->assertSame('draf', $draf->status);
        $this->assertSame('Draf keperluan', $draf->data['keperluan']);
        $this->assertSame('Ruang 501', $draf->data['nama_tempat']);
        $this->assertSame('Jakarta Pusat', $draf->data['kota']);
        $this->assertSame('Ruang 501', $draf->nama_tempat);
        $this->assertSame('Jakarta Pusat', $draf->kota);
    }
}
