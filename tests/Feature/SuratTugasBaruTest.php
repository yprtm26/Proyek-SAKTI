<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Semester;
use App\Models\SuratPengajuan;
use App\Models\User;
use App\Services\SuratPdfService;
use App\Support\SuratPreview;
use Database\Seeders\JenisSuratDosenSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\SemesterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratTugasBaruTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;
    private Semester $semesterGanjil;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            ProdiSeeder::class,
            SemesterSeeder::class,
            JenisSuratDosenSeeder::class,
        ]);

        $this->dosen = User::create([
            'name' => 'Dr. Dosen Uji, M.Kom.',
            'username' => 'dosen_uji_st',
            'password' => 'password',
            'role' => 'dosen',
            'prodi' => 'TI',
            'nidn' => '0312345678',
        ]);

        $this->semesterGanjil = Semester::query()
            ->where('jenis', 'paruh')
            ->firstOrFail();
    }

    public function test_seeder_mendaftarkan_4_template_surat_tugas_baru(): void
    {
        $slugs = [
            'surat-tugas-pkm',
            'surat-tugas-pengampu-mata-kuliah',
            'surat-tugas-pembimbing-mbkm',
            'surat-tugas-kegiatan-umum',
        ];

        foreach ($slugs as $slug) {
            $jenis = JenisSurat::where('slug', $slug)->first();
            $this->assertNotNull($jenis, "JenisSurat {$slug} tidak ditemukan.");
            $this->assertSame('dosen', $jenis->target_user);
            $this->assertTrue((bool) $jenis->aktif);
        }
    }

    public function test_pengajuan_dan_pratinjau_surat_tugas_pkm(): void
    {
        $jenis = JenisSurat::where('slug', 'surat-tugas-pkm')->firstOrFail();

        $this->actingAs($this->dosen)
            ->get('/dosen/surat/ajukan/' . $jenis->id)
            ->assertOk()
            ->assertSee($jenis->nama);

        $response = $this->actingAs($this->dosen)->post('/dosen/surat/ajukan/' . $jenis->id, [
            'perihal' => 'Melaksanakan Kegiatan PkM di SMAN 52 Jakarta',
            'dasar_penugasan' => 'Sehubungan dengan kegiatan Pengabdian kepada Masyarakat Prodi TI',
            'personel' => [
                ['nama' => 'Dr. Dosen Uji, M.Kom.', 'peran' => 'Ketua Tim PkM', 'instansi' => 'Universitas YARSI'],
                ['nama' => 'Dias Alfiansyah', 'peran' => 'Mahasiswa Prodi TI', 'instansi' => '1402021075'],
            ],
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-10',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:30',
            'nama_tempat' => 'Ruang Aula SMAN 52 Jakarta',
            'kota' => 'Jakarta Utara',
            'agenda' => 'Penyuluhan kepada Remaja tentang Kesehatan Digital',
        ]);

        $surat = SuratPengajuan::latest('id')->firstOrFail();
        $response->assertRedirect('/dosen/surat/' . $surat->id);
        $this->assertCount(2, $surat->personel);
        $this->assertSame('preview.dosen.surat-tugas-pkm', SuratPreview::resolveView($surat));
        $this->assertSame('pdf.dosen.surat-tugas-pkm', app(SuratPdfService::class)->resolveView($surat));

        $previewHtml = view(SuratPreview::resolveView($surat), ['surat' => $surat->load(['user', 'jenisSurat', 'personel'])])->render();
        $this->assertStringContainsString('Dias Alfiansyah', $previewHtml);
        $this->assertStringContainsString('Ruang Aula SMAN 52 Jakarta', $previewHtml);
    }

    public function test_pengajuan_dan_pratinjau_surat_tugas_pengampu_mata_kuliah(): void
    {
        $jenis = JenisSurat::where('slug', 'surat-tugas-pengampu-mata-kuliah')->firstOrFail();

        $this->actingAs($this->dosen)
            ->get('/dosen/surat/ajukan/' . $jenis->id)
            ->assertOk()
            ->assertSee('Daftar Mata Kuliah yang Diampu');

        $response = $this->actingAs($this->dosen)->post('/dosen/surat/ajukan/' . $jenis->id, [
            'status_dosen' => 'Dosen Tidak Tetap',
            'semester' => $this->semesterGanjil->id,
            'tahun_akademik' => '2025/2026',
            'prodi' => 'TI',
            'daftar_mata_kuliah' => [
                [
                    'nama_matkul' => 'Manajemen Perpustakaan Digital',
                    'semester_mk' => '5',
                    'sks_teori' => 2,
                    'sks_praktikum' => 1,
                    'keterangan' => 'Tim Teaching',
                ],
            ],
        ]);

        $surat = SuratPengajuan::latest('id')->firstOrFail();
        $response->assertRedirect('/dosen/surat/' . $surat->id);
        $this->assertSame('preview.dosen.surat-tugas-pengampu-mata-kuliah', SuratPreview::resolveView($surat));
        $this->assertSame('pdf.dosen.surat-tugas-pengampu-mata-kuliah', app(SuratPdfService::class)->resolveView($surat));

        $previewHtml = view(SuratPreview::resolveView($surat), ['surat' => $surat->load(['user', 'jenisSurat'])])->render();
        $this->assertStringContainsString('Manajemen Perpustakaan Digital', $previewHtml);
        $this->assertStringContainsString('Dosen Tidak Tetap', $previewHtml);
    }

    public function test_pengajuan_dan_pratinjau_surat_tugas_pembimbing_mbkm(): void
    {
        $jenis = JenisSurat::where('slug', 'surat-tugas-pembimbing-mbkm')->firstOrFail();

        $this->actingAs($this->dosen)
            ->get('/dosen/surat/ajukan/' . $jenis->id)
            ->assertOk()
            ->assertSee('Daftar Mahasiswa Bimbingan');

        $response = $this->actingAs($this->dosen)->post('/dosen/surat/ajukan/' . $jenis->id, [
            'jenis_program' => 'MBKM',
            'semester' => $this->semesterGanjil->id,
            'tahun_akademik' => '2025/2026',
            'prodi' => 'TI',
            'tanggal_mulai' => '2026-02-01',
            'tanggal_selesai' => '2026-07-20',
            'daftar_bimbingan' => [
                [
                    'npm' => '1402020005',
                    'nama_mahasiswa' => 'Ahmad Fadhlur Rahman',
                    'program' => 'Studi Independen',
                    'mitra' => 'Bangkit Academy',
                ],
            ],
        ]);

        $surat = SuratPengajuan::latest('id')->firstOrFail();
        $response->assertRedirect('/dosen/surat/' . $surat->id);
        $this->assertSame('preview.dosen.surat-tugas-pembimbing-mbkm', SuratPreview::resolveView($surat));
        $this->assertSame('pdf.dosen.surat-tugas-pembimbing-mbkm', app(SuratPdfService::class)->resolveView($surat));

        $previewHtml = view(SuratPreview::resolveView($surat), ['surat' => $surat->load(['user', 'jenisSurat'])])->render();
        $this->assertStringContainsString('Ahmad Fadhlur Rahman', $previewHtml);
        $this->assertStringContainsString('Bangkit Academy', $previewHtml);
    }

    public function test_pengajuan_dan_pratinjau_surat_tugas_kegiatan_umum(): void
    {
        $jenis = JenisSurat::where('slug', 'surat-tugas-kegiatan-umum')->firstOrFail();

        $this->actingAs($this->dosen)
            ->get('/dosen/surat/ajukan/' . $jenis->id)
            ->assertOk()
            ->assertSee('Kategori Kegiatan');

        $response = $this->actingAs($this->dosen)->post('/dosen/surat/ajukan/' . $jenis->id, [
            'kategori_kegiatan' => 'Rapat / Koordinasi / FGD / Rakornas',
            'perihal' => 'Rapat Koordinasi Perpustakaan Nasional',
            'dasar_penugasan' => 'Sehubungan dengan undangan Rapat Koordinasi Perpustakaan Nasional RI',
            'personel' => [
                ['nama' => 'Dr. Dosen Uji, M.Kom.', 'peran' => 'Peserta Rapat', 'instansi' => 'Universitas YARSI'],
            ],
            'tanggal_mulai' => '2026-12-15',
            'tanggal_selesai' => '2026-12-16',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '15:00',
            'nama_tempat' => 'Perpustakaan Nasional RI',
            'kota' => 'Jakarta Pusat',
            'agenda' => 'Pembahasan kerja sama pengembangan sistem informasi perpustakaan',
        ]);

        $surat = SuratPengajuan::latest('id')->firstOrFail();
        $response->assertRedirect('/dosen/surat/' . $surat->id);
        $this->assertSame('preview.dosen.surat-tugas-kegiatan-umum', SuratPreview::resolveView($surat));
        $this->assertSame('pdf.dosen.surat-tugas-kegiatan-umum', app(SuratPdfService::class)->resolveView($surat));

        $previewHtml = view(SuratPreview::resolveView($surat), ['surat' => $surat->load(['user', 'jenisSurat', 'personel'])])->render();
        $this->assertStringContainsString('Rapat Koordinasi Perpustakaan Nasional', $previewHtml);
        $this->assertStringContainsString('Perpustakaan Nasional RI', $previewHtml);
    }

    public function test_seluruh_15_template_pdf_dan_pratinjau_seragam_format_fti(): void
    {
        $sampelSemua = [
            'surat-tugas-juri-lomba' => [
                'nama_lomba' => 'Lomba Perpustakaan Sekolah',
                'nama_dosen' => $this->dosen->name,
                'informasi_lomba' => 'Sehubungan dengan undangan Suku Dinas Perpustakaan',
                'tanggal_lomba' => '2026-03-04',
                'waktu_lomba' => '09:00',
                'nama_tempat' => 'Suku Dinas Perpustakaan Jakarta Barat',
                'kota' => 'Jakarta Barat',
            ],
            'surat-tugas-kegiatan-kuliah' => [
                'nama_penugas' => 'Dr. Penugas',
                'nama_ditugaskan' => $this->dosen->name,
                'jabatan_penugas' => 'Kaprodi TI',
                'jabatan_ditugaskan' => 'Dosen',
                'no_nip' => $this->dosen->nidn,
                'instansi_penugas' => 'FTI Universitas YARSI',
                'instansi_ditugaskan' => 'FTI Universitas YARSI',
                'nama_kegiatan' => 'Kuliah Umum Rekayasa Perangkat Lunak',
                'sks' => '3',
                'tanggal' => '2026-03-10',
                'waktu' => '10:00',
                'nama_tempat' => 'Auditorium YARSI',
                'kota' => 'Jakarta Pusat',
            ],
            'surat-tugas-narasumber' => [
                'informasi' => 'Seminar Nasional Teknologi Informasi',
                'nama_dosen' => $this->dosen->name,
                'keperluan' => 'Narasumber materi AI untuk Pendidikan',
                'tanggal' => '2026-03-12',
                'waktu' => '09:00',
                'nama_tempat' => 'Perpustakaan Nasional RI',
                'kota' => 'Jakarta Pusat',
            ],
            'surat-tugas-pelatihan' => [
                'nama_dosen' => $this->dosen->name,
                'nama_pelatihan' => 'Pelatihan SLiMS Lanjutan',
                'tanggal_pelatihan' => '2026-03-15',
                'waktu_pelatihan' => '08:30',
            ],
            'surat-tugas-pendaftaran-hak-kekayaan-intelektual' => [
                'anggota' => [['nama' => $this->dosen->name, 'keterangan' => 'Pencipta Utama']],
                'judul_karya' => 'Aplikasi SAKTI FTI',
                'tanggal_pendaftaran' => '2026-03-18',
            ],
            'surat-tugas-pengembangan-modul' => [
                'nama_dosen' => $this->dosen->name,
                'nama_matkul' => 'Pemrograman Web',
                'semester' => 'Genap',
                'tahun_akademik' => '2025/2026',
                'prodi' => 'TI',
            ],
            'surat-tugas-pengembangan-rps' => [
                'nama_dosen' => $this->dosen->name,
                'nama_matkul' => 'Basis Data',
                'semester' => 'Genap',
                'tahun_akademik' => '2025/2026',
                'prodi' => 'TI',
            ],
            'surat-tugas-penulisan-buku-ajar' => [
                'anggota' => [['nama' => $this->dosen->name]],
                'judul' => 'Pengantar Rekayasa Perangkat Lunak',
                'prodi' => 'TI',
                'tanggal' => '2026-03-20',
                'nama_tempat' => 'DJKI Kemenkumham',
                'kota' => 'Jakarta Selatan',
            ],
            'surat-tugas-penulisan-dan-publikasi-penelitian' => [
                'anggota' => [['nama' => $this->dosen->name, 'keterangan' => 'Penulis Pertama']],
                'judul' => 'Optimasi Sistem Informasi Kampus',
                'nama_jurnal' => 'Jurnal Teknologi Informasi',
                'link_jurnal' => 'https://jurnal.example.ac.id',
            ],
            'surat-tugas-penulisan-laporan-penelitian' => [
                'informasi_penelitian' => 'Hibah Internal Universitas YARSI',
                'nama_dosen' => $this->dosen->name,
                'tujuan_penulisan' => 'Repository LPPM Universitas YARSI',
            ],
            'surat-tugas-penulisan-publikasi-artikel-ilmiah' => [
                'nama_dosen' => $this->dosen->name,
                'judul_artikel' => 'Analisis Kinerja Layanan Akademik',
                'tujuan_penulisan' => 'Untuk mempublikasikan artikel pada jurnal nasional terakreditasi',
            ],
            'surat-tugas-pkm' => [
                'perihal' => 'Melaksanakan Kegiatan PkM di SMAN 52 Jakarta',
                'dasar_penugasan' => 'Sehubungan dengan kegiatan PkM Prodi TI',
                'personel' => [['nama' => $this->dosen->name, 'peran' => 'Ketua Tim', 'instansi' => 'Universitas YARSI']],
                'tanggal_mulai' => '2026-04-01',
                'tanggal_selesai' => '2026-04-01',
                'waktu_mulai' => '09:00',
                'waktu_selesai' => '11:30',
                'nama_tempat' => 'SMAN 52 Jakarta',
                'kota' => 'Jakarta Utara',
                'agenda' => 'Penyuluhan literasi digital',
            ],
            'surat-tugas-pengampu-mata-kuliah' => [
                'nama_dosen' => $this->dosen->name,
                'status_dosen' => 'Dosen Tetap',
                'semester' => 'Genap',
                'tahun_akademik' => '2025/2026',
                'prodi' => 'TI',
                'daftar_mata_kuliah' => [
                    ['nama_matkul' => 'Struktur Data', 'semester_mk' => '2', 'sks_teori' => 2, 'sks_praktikum' => 1, 'keterangan' => ''],
                ],
            ],
            'surat-tugas-pembimbing-mbkm' => [
                'nama_dosen' => $this->dosen->name,
                'jenis_program' => 'MBKM',
                'semester' => 'Genap',
                'tahun_akademik' => '2025/2026',
                'prodi' => 'TI',
                'tanggal_mulai' => '2026-02-01',
                'tanggal_selesai' => '2026-07-20',
                'daftar_bimbingan' => [
                    ['npm' => '1402020005', 'nama_mahasiswa' => 'Ahmad Fadhlur Rahman', 'program' => 'Studi Independen', 'mitra' => 'Bangkit Academy'],
                ],
            ],
            'surat-tugas-kegiatan-umum' => [
                'kategori_kegiatan' => 'Rapat / Koordinasi / FGD / Rakornas',
                'perihal' => 'Rapat Koordinasi FTI',
                'dasar_penugasan' => 'Sehubungan dengan undangan rapat koordinasi',
                'personel' => [['nama' => $this->dosen->name, 'peran' => 'Peserta', 'instansi' => 'Universitas YARSI']],
                'tanggal_mulai' => '2026-04-05',
                'tanggal_selesai' => '2026-04-05',
                'waktu_mulai' => '10:00',
                'waktu_selesai' => '12:00',
                'nama_tempat' => 'Ruang Rapat FTI',
                'kota' => 'Jakarta Pusat',
                'agenda' => 'Evaluasi semester',
            ],
        ];

        $this->assertCount(15, $sampelSemua);

        foreach ($sampelSemua as $slug => $data) {
            $jenis = JenisSurat::where('slug', $slug)->firstOrFail();
            $surat = SuratPengajuan::create([
                'user_id' => $this->dosen->id,
                'jenis_surat_id' => $jenis->id,
                'nomor_surat' => '0001/FTI/' . $jenis->kode . '/XII/2026',
                'data' => $data,
                'status' => 'disetujui_final',
                'tanggal_disetujui_final' => now(),
                'penandatangan' => 'Dr. Ummi Azizah Rachmawati, M.Kom.',
            ]);

            $surat->load(['user', 'jenisSurat', 'personel']);

            $previewHtml = view('preview.dosen.' . $slug, ['surat' => $surat])->render();
            $pdfHtml = view('pdf.dosen.' . $slug, ['surat' => $surat])->render();

            foreach ([$previewHtml, $pdfHtml] as $html) {
                $this->assertStringContainsString('SURAT TUGAS', $html, "Missing title in {$slug}");
                $this->assertStringContainsString("Assalamu'alaikum. Wr. Wb.", $html, "Missing greeting in {$slug}");
                $this->assertStringContainsString("Wassalamu'alaikum. Wr. Wb.", $html, "Missing closing in {$slug}");
                $this->assertStringContainsString('FAKULTAS TEKNOLOGI INFORMASI', $html, "Missing dean signature in {$slug}");
                $this->assertStringContainsString('Tembusan :', $html, "Missing tembusan in {$slug}");
                $this->assertStringContainsString($surat->nomor_surat, $html, "Missing nomor_surat in {$slug}");
            }
        }
    }
}
