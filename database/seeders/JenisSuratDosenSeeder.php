<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JenisSurat;

class JenisSuratDosenSeeder extends Seeder
{
    public function run(): void
    {
        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-penulisan-publikasi-artikel-ilmiah'
            ],
            [
                'nama' => 'Surat Tugas Penulisan & Publikasi Artikel Ilmiah',
                'slug' => 'surat-tugas-penulisan-publikasi-artikel-ilmiah',
                'indeks_kegiatan' => 'penelitian',
                'kode' => 'ST PN.10',
                'target_user' => 'dosen', 
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'nama_dosen',
                    'judul_artikel',
                    'tujuan_penulisan',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-penulisan-laporan-penelitian'
            ],
            [
                'nama' => 'Surat Tugas Penulisan Laporan Penelitian',
                'slug' => 'surat-tugas-penulisan-laporan-penelitian',
                'indeks_kegiatan' => 'penelitian',
                'kode' => 'ST PN.10',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'informasi_penelitian',
                    'nama_dosen',
                    'tujuan_penulisan',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pelatihan'
            ],
            [
                'nama' => 'Surat Tugas Pelatihan',
                'slug' => 'surat-tugas-pelatihan',
                'indeks_kegiatan' => 'pengabdian',
                'kode' => 'ST KP.40',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'nama_dosen',
                    'nama_pelatihan',
                    'tanggal_pelatihan',
                    'waktu_pelatihan',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pendaftaran-hak-kekayaan-intelektual'
            ],
            [
                'nama' => 'Surat Tugas Pendaftaran Hak Kekayaan Intelektual',
                'slug' => 'surat-tugas-pendaftaran-hak-kekayaan-intelektual',
                'indeks_kegiatan' => 'penelitian',
                'kode' => 'ST PN.20',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'anggota',
                    'judul_karya',
                    'tanggal_pendaftaran',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-juri-lomba'
            ],
            [
                'nama' => 'Surat Tugas Juri Lomba',
                'slug' => 'surat-tugas-juri-lomba',
                'indeks_kegiatan' => 'kemahasiswaan',
                'kode' => 'ST KP.40.03',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'nama_lomba',
                    'nama_dosen',
                    'informasi_lomba',
                    'nama_lomba',
                    'tanggal_lomba',
                    'waktu_lomba',
                    'nama_tempat',
                    'kota',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-narasumber'
            ],
            [
                'nama' => 'Surat Tugas Narasumber',
                'slug' => 'surat-tugas-narasumber',
                'indeks_kegiatan' => 'kemahasiswaan',
                'kode' => 'ST KP.40.02',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'informasi',
                    'nama_dosen',
                    'keperluan',
                    'tanggal',
                    'waktu',
                    'nama_tempat',
                    'kota',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pengembangan-rps'
            ],
            [
                'nama' => 'Surat Tugas Pengembangan RPS',
                'slug' => 'surat-tugas-pengembangan-rps',
                'indeks_kegiatan' => 'pendidikan',
                'kode' => 'ST PN.00',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'nama_dosen',
                    'nama_matkul',
                    'semester',
                    'tahun_akademik',
                    'prodi',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-penulisan-buku-ajar'
            ],
            [
                'nama' => 'Surat Tugas Penulisan Buku Ajar',
                'slug' => 'surat-tugas-penulisan-buku-ajar',
                'indeks_kegiatan' => 'pendidikan',
                'kode' => 'ST PN.20',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'anggota',
                    'judul',
                    'prodi',
                    'tanggal',
                    'nama_tempat',
                    'kota',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-penulisan-dan-publikasi-penelitian'
            ],
            [
                'nama' => 'Surat Tugas Penulisan Dan Publikasi Penelitian',
                'slug' => 'surat-tugas-penulisan-dan-publikasi-penelitian',
                'indeks_kegiatan' => 'penelitian',
                'kode' => 'ST PN.10',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'anggota',
                    'judul',
                    'nama_jurnal',
                    'link_jurnal',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-kegiatan-kuliah'
            ],
            [
                'nama' => 'Surat Tugas Kegiatan Kuliah',
                'slug' => 'surat-tugas-kegiatan-kuliah',
                'indeks_kegiatan' => 'pendidikan',
                'kode' => 'ST PP.20.05',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'nama_penugas',
                    'nama_ditugaskan',
                    'jabatan_penugas',
                    'jabatan_ditugaskan',
                    'no_nip',
                    'instansi_penugas',
                    'instansi_ditugaskan',
                    'nama_kegiatan',
                    'sks',
                    'tanggal',
                    'waktu',
                    'nama_tempat',
                    'kota',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pengembangan-modul'
            ],
            [
                'nama' => 'Surat Tugas Pengembangan Modul',
                'slug' => 'surat-tugas-pengembangan-modul',
                'indeks_kegiatan' => 'pendidikan',
                'kode' => 'ST PN.00',
                'target_user' => 'dosen', // 🔑 PEMBEDA UTAMA
                'aktif' => true,

                // FIELD FORM DOSEN
                'fields' => [
                    'nama_dosen',
                    'nama_matkul',
                    'semester',
                    'tahun_akademik',
                    'prodi',
                ],

                // ALUR VALIDASI
                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pkm'
            ],
            [
                'nama' => 'Surat Tugas Pengabdian kepada Masyarakat (PkM / P2M)',
                'slug' => 'surat-tugas-pkm',
                'indeks_kegiatan' => 'pengabdian',
                'kode' => 'ST PM.00',
                'target_user' => 'dosen',
                'aktif' => true,

                'fields' => [
                    'nama_dosen',
                    'perihal',
                    'dasar_penugasan',
                    'personel',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'waktu_mulai',
                    'waktu_selesai',
                    'nama_tempat',
                    'kota',
                    'agenda',
                ],

                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pengampu-mata-kuliah'
            ],
            [
                'nama' => 'Surat Tugas Pengampu Mata Kuliah',
                'slug' => 'surat-tugas-pengampu-mata-kuliah',
                'indeks_kegiatan' => 'pendidikan',
                'kode' => 'ST PP.20.07',
                'target_user' => 'dosen',
                'aktif' => true,

                'fields' => [
                    'nama_dosen',
                    'status_dosen',
                    'semester',
                    'tahun_akademik',
                    'prodi',
                    'daftar_mata_kuliah',
                ],

                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-pembimbing-mbkm'
            ],
            [
                'nama' => 'Surat Tugas Pembimbing MBKM / Magang / KKN',
                'slug' => 'surat-tugas-pembimbing-mbkm',
                'indeks_kegiatan' => 'kemahasiswaan',
                'kode' => 'ST PP.20.07',
                'target_user' => 'dosen',
                'aktif' => true,

                'fields' => [
                    'nama_dosen',
                    'jenis_program',
                    'semester',
                    'tahun_akademik',
                    'prodi',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'daftar_bimbingan',
                ],

                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );

        JenisSurat::updateOrCreate(
            [
                'slug' => 'surat-tugas-kegiatan-umum'
            ],
            [
                'nama' => 'Surat Tugas Kegiatan / Penugasan Umum',
                'slug' => 'surat-tugas-kegiatan-umum',
                'indeks_kegiatan' => 'pengabdian',
                'kode' => 'ST KP.40',
                'target_user' => 'dosen',
                'aktif' => true,

                'fields' => [
                    'nama_dosen',
                    'kategori_kegiatan',
                    'perihal',
                    'dasar_penugasan',
                    'personel',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'waktu_mulai',
                    'waktu_selesai',
                    'nama_tempat',
                    'kota',
                    'agenda',
                ],

                'alur' => [
                    'admin',
                    'dekan'
                ],

                'perlu_dekan' => true,
            ]
        );
    }
}
