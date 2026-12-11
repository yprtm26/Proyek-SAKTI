<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\NomorSuratCounter;
use App\Models\SuratPengajuan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class GenerasiNomorSuratB30Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        foreach (glob(sys_get_temp_dir() . '/b30-*-ready-*') ?: [] as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function buatUser(string $role, string $username): User
    {
        return User::create([
            'name' => 'Uji B-30 ' . $username,
            'username' => $username,
            'email' => $username . '@yarsi.ac.id',
            'password' => 'password123',
            'role' => $role,
            'prodi' => 'TI',
            'nidn' => '1234567890' . random_int(10, 99),
        ]);
    }

    private function buatJenis(string $scope, string $kode = 'ST'): JenisSurat
    {
        return JenisSurat::create([
            'nama' => 'Surat Uji B-30 ' . $kode,
            'slug' => 'surat-uji-b30-' . strtolower($kode),
            'kode' => $kode,
            'scope_nomor' => $scope,
            'target_user' => $scope === 'PRODI' ? 'mahasiswa' : 'dosen',
            'alur' => ['admin'],
            'fields' => [],
            'aktif' => true,
        ]);
    }

    private function buatSurat(User $user, JenisSurat $jenis): SuratPengajuan
    {
        return SuratPengajuan::create([
            'user_id' => $user->id,
            'jenis_surat_id' => $jenis->id,
            'data' => [],
            'status' => 'menunggu',
        ]);
    }

    /**
     * AC-1: dua finalisasi berturut-turut menghasilkan nomor +1 sesuai format baku.
     */
    public function test_ac1_nomor_berikutnya_naik_berurutan_dan_tersimpan_di_counter(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00'));

        $dosen = $this->buatUser('dosen', 'b30.dosen.ac1');
        $jenis = $this->buatJenis('FTI');

        $pertama = generateNomorSurat($this->buatSurat($dosen, $jenis));
        $kedua = generateNomorSurat($this->buatSurat($dosen, $jenis));

        $this->assertSame('0001/FTI/ST/XII/2026', $pertama);
        $this->assertSame('0002/FTI/ST/XII/2026', $kedua);

        $this->assertDatabaseHas('nomor_surat_counters', [
            'jenis_surat_id' => $jenis->id,
            'tahun' => 2026,
            'scope' => '',
            'counter' => 2,
        ]);
    }

    /**
     * AC-1: format prodi tetap memakai awalan "No." dan counter terpisah per prodi.
     */
    public function test_ac1_format_prodi_memakai_counter_tersendiri(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00'));

        $mahasiswa = $this->buatUser('mahasiswa', 'b30.mhs.ac1');
        $jenis = $this->buatJenis('PRODI', 'SK');

        $this->assertSame(
            'No.0001/TI/SK/XII/2026',
            generateNomorSurat($this->buatSurat($mahasiswa, $jenis))
        );
        $this->assertSame(
            'No.0002/TI/SK/XII/2026',
            generateNomorSurat($this->buatSurat($mahasiswa, $jenis))
        );

        $this->assertDatabaseHas('nomor_surat_counters', [
            'jenis_surat_id' => $jenis->id,
            'tahun' => 2026,
            'scope' => 'TI',
            'counter' => 2,
        ]);
    }

    /**
     * AC-2: counter tahun lama tidak dipakai lagi pada 1 Januari tahun baru.
     */
    public function test_ac2_counter_reset_pada_1_januari(): void
    {
        $dosen = $this->buatUser('dosen', 'b30.dosen.ac2');
        $jenis = $this->buatJenis('FTI');

        NomorSuratCounter::create([
            'jenis_surat_id' => $jenis->id,
            'tahun' => 2026,
            'scope' => '',
            'counter' => 7,
        ]);

        Carbon::setTestNow(Carbon::parse('2027-01-01 08:30:00'));

        $this->assertSame(
            '0001/FTI/ST/I/2027',
            generateNomorSurat($this->buatSurat($dosen, $jenis))
        );

        $this->assertDatabaseHas('nomor_surat_counters', [
            'jenis_surat_id' => $jenis->id,
            'tahun' => 2027,
            'scope' => '',
            'counter' => 1,
        ]);
        $this->assertSame(
            7,
            (int) NomorSuratCounter::where('jenis_surat_id', $jenis->id)->where('tahun', 2026)->value('counter')
        );
    }

    /**
     * Pratinjau form tidak boleh menghabiskan nomor urut.
     */
    public function test_pratinjau_tidak_menaikkan_counter(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00'));

        $dosen = $this->buatUser('dosen', 'b30.dosen.preview');
        $jenis = $this->buatJenis('FTI');
        $surat = $this->buatSurat($dosen, $jenis);

        $this->assertSame('0001/FTI/ST/XII/2026', previewNomorSurat($surat));
        $this->assertDatabaseMissing('nomor_surat_counters', ['jenis_surat_id' => $jenis->id]);

        $this->assertSame('0001/FTI/ST/XII/2026', generateNomorSurat($surat));
    }

    /**
     * AC-1 (integrasi): alur persetujuan Admin TU menyimpan nomor otomatis.
     */
    public function test_ac1_admin_setujui_menyimpan_nomor_otomatis(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00'));

        $admin = $this->buatUser('admin', 'b30.admin.route');
        $mahasiswa = $this->buatUser('mahasiswa', 'b30.mhs.route');
        $jenis = $this->buatJenis('PRODI', 'SK');
        $surat = $this->buatSurat($mahasiswa, $jenis);

        $this->actingAs($admin)
            ->post("/admin/surat/{$surat->id}/setujui")
            ->assertRedirect();

        $this->assertSame('No.0001/TI/SK/XII/2026', $surat->fresh()->nomor_surat);
        $this->assertSame('disetujui_final', $surat->fresh()->status);
    }

    /**
     * AC-3: dua proses yang memfinalisasi bersamaan tidak boleh mendapat nomor ganda.
     */
    public function test_ac3_dua_finalisasi_bersamaan_tidak_menghasilkan_nomor_ganda(): void
    {
        $dbFile = tempnam(sys_get_temp_dir(), 'b30') . '.sqlite';
        $readyDir = sys_get_temp_dir() . '/b30-' . uniqid();
        mkdir($readyDir);

        config([
            'database.connections.b30file' => array_merge(
                config('database.connections.sqlite'),
                ['database' => $dbFile, 'busy_timeout' => 5000]
            ),
        ]);
        DB::purge('b30file');
        Artisan::call('migrate', ['--database' => 'b30file', '--force' => true]);

        $db = DB::connection('b30file');
        $userId = $db->table('users')->insertGetId([
            'name' => 'Uji B-30 Race',
            'username' => 'b30.race',
            'email' => 'b30.race@yarsi.ac.id',
            'password' => 'password123',
            'role' => 'dosen',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $jenisId = $db->table('jenis_surat')->insertGetId([
            'nama' => 'Surat Race B-30',
            'slug' => 'surat-race-b30',
            'kode' => 'ST',
            'scope_nomor' => 'FTI',
            'target_user' => 'dosen',
            'alur' => json_encode(['admin']),
            'fields' => json_encode([]),
            'aktif' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $makeSurat = fn () => $db->table('surat_pengajuan')->insertGetId([
            'user_id' => $userId,
            'jenis_surat_id' => $jenisId,
            'data' => json_encode([]),
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $env = [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => $dbFile,
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ];

        $command = static fn (int $suratId, string $index) => [
            PHP_BINARY,
            'tests/Feature/Fixtures/b30_generate.php',
            (string) $suratId,
            $readyDir,
            $index,
        ];

        $process1 = Process::path(base_path())->env($env)->start($command($makeSurat(), '1'));
        $process2 = Process::path(base_path())->env($env)->start($command($makeSurat(), '2'));

        $hasil1 = $process1->wait();
        $hasil2 = $process2->wait();

        try {
            $this->assertTrue($hasil1->successful(), 'Proses konkurensi 1 gagal: ' . $hasil1->errorOutput());
            $this->assertTrue($hasil2->successful(), 'Proses konkurensi 2 gagal: ' . $hasil2->errorOutput());

            $nomor1 = trim($hasil1->output());
            $nomor2 = trim($hasil2->output());

            $this->assertNotSame($nomor1, $nomor2, 'Dua finalisasi bersamaan mendapat nomor ganda.');
            $this->assertEqualsCanonicalizing(
                ['0001/FTI/ST/XII/2026', '0002/FTI/ST/XII/2026'],
                [$nomor1, $nomor2]
            );
            $this->assertSame(2, (int) $db->table('nomor_surat_counters')->value('counter'));
        } finally {
            foreach (glob($readyDir . '/ready-*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($readyDir);
            @unlink($dbFile);
        }
    }
}
