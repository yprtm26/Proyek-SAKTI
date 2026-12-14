# Desain 3 Template Surat Manual Mahasiswa

## Tujuan
Menambahkan 3 jenis formulir baru di dashboard mahasiswa yang diisi secara manual (tulisan tangan) setelah dicetak:
1. **Pernyataan Cuti Akademik** (`pernyataan-cuti-akademik`, kode dokumen `4.0.000.1.03.0.12 Rev 00`)
2. **Form Ujian Susulan** (`form-ujian-susulan`)
3. **Pengunduran Diri** (`pengunduran-diri`, kode dokumen `4.0.000.1.03.0.13 Rev 01`)

Saat mahasiswa mengklik tombol **+ Ajukan Surat** pada kartu salah satu dari 3 jenis surat ini, aplikasi langsung menampilkan pratinjau template surat kosong siap cetak/unduh PDF (bukan form isian digital dan tidak masuk antrean persetujuan Admin TU/Kaprodi/Dekan).

## Ruang Lingkup & Batasan
- **Termasuk:**
  - Pendaftaran 3 data `JenisSurat` (`target_user = 'mahasiswa'`, `aktif = true`, `alur = []`, `fields = []`, `kode = null`, `scope_nomor = null`) lewat `JenisSuratSeeder` dan migration agar otomatis tersedia di database yang sudah berjalan.
  - Halaman pratinjau A4 pada `/mahasiswa/surat/ajukan/{id}` dengan tombol **Kembali**, **Cetak** (`window.print()`), dan **Unduh PDF**.
  - Endpoint `GET /mahasiswa/surat/ajukan/{id}/pdf` (khusus `role:mahasiswa`) untuk mengunduh PDF A4 via DomPDF.
  - Penolakan `POST /mahasiswa/surat/ajukan/{id}` dan `POST /surat/draf` untuk 3 template manual ini (422/redirect dengan pesan informatif) agar tidak masuk antrean Admin TU atau Log Surat.
  - Semua kolom isian dan pilihan (Nama, NPM, Program Studi, jenis cuti/perpanjangan cuti, semester ganjil/genap, tahun akademik, alasan `dikarenakan`, tanggal `Jakarta, ...`, dan garis tanda tangan) dibuat titik-titik kosong untuk ditulis manual oleh mahasiswa; catatan `*) Coret yang tidak perlu` dihilangkan karena tidak ada pilihan yang dicoret.
- **Tidak termasuk:**
  - Alur pengajuan online, penyimpanan ke `surat_pengajuan`, nomor surat otomatis, maupun QR validasi untuk 3 formulir ini.

## Pendekatan yang Dipilih
**Template Blade A4 + DomPDF** (dipilih dibanding menyimpan file PDF statis + `<iframe>`):
- **Alasan:** Konsisten dengan seluruh PDF lain di aplikasi (`barryvdh/laravel-dompdf`), teks tajam saat dicetak, tampilan rapi di desktop maupun mobile, dan mudah disesuaikan jika redaksi berubah.
- **Trade-off:** Sedikit lebih banyak penyesuaian CSS cetak A4 dibanding menaruh file PDF statis, namun jauh lebih fleksibel.

## Rincian Perubahan
- **Database:** `JenisSuratSeeder.php` + migration `2026_12_14_000001_seed_manual_template_jenis_surat.php` menambahkan 3 slug manual.
- **Konstanta/Helper:** Daftar slug template manual dipusatkan di `JenisSurat::MANUAL_TEMPLATE_SLUGS` + method `isManualTemplate()`.
- **Routing (`routes/web.php`):**
  - `GET /mahasiswa/surat/ajukan/{id}` tetap memakai view khusus `mahasiswa.surat.form.<slug>` (atau view bersama `mahasiswa.surat.form.template-manual`).
  - `GET /mahasiswa/surat/ajukan/{id}/pdf` merender view `pdf.<slug>` dalam format A4 portrait via DomPDF.
  - `POST /mahasiswa/surat/ajukan/{id}` dan `POST /surat/draf` menolak `isManualTemplate()`.
- **Views:**
  - Wrapper halaman pratinjau: `resources/views/mahasiswa/surat/template-manual.blade.php` (memakai `layouts.app`, toolbar Kembali/Cetak/Unduh PDF, kertas A4 di tengah, dan `@media print` bersih).
  - 3 partial konten surat bersama (dipakai untuk pratinjau layar & PDF):
    - `resources/views/pdf/partials/pernyataan-cuti-akademik.blade.php`
    - `resources/views/pdf/partials/form-ujian-susulan.blade.php`
    - `resources/views/pdf/partials/pengunduran-diri.blade.php`
  - 3 wrapper PDF DomPDF:
    - `resources/views/pdf/pernyataan-cuti-akademik.blade.php`
    - `resources/views/pdf/form-ujian-susulan.blade.php`
    - `resources/views/pdf/pengunduran-diri.blade.php`
- **Verifikasi:** Feature test PHPUnit memastikan 3 kartu muncul di dashboard mahasiswa, halaman pratinjau tampil dengan teks & titik-titik sesuai foto, endpoint PDF mengembalikan `application/pdf`, dan `POST` ajukan/draf ditolak.
