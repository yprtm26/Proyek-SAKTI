# Progres B-17 — Standarisasi Spasi Tunggal dan Pemisahan Field Lokasi

> **Sprint 3 · SAKTI — Mode A · Proyek LDAP UY, Universitas YARSI**

---

## 1. User Story

> Sebagai pengusul surat tugas, saya ingin spasi pada isian surat distandarkan menjadi satu spasi dan field lokasi dipisah menjadi **Nama Tempat/Gedung** serta **Kota/Kabupaten**, agar dokumen konsisten, mudah dibaca, dan data lokasi mudah diolah.

---

## 2. Acceptance Criteria

| # | Kriteria | Status |
|---|----------|--------|
| AC-1 | Sistem otomatis mengubah beberapa spasi berurutan jadi satu spasi tunggal saat disimpan. | ✅ Selesai |
| AC-2 | Form menyediakan field terpisah untuk 'Nama Tempat/Gedung' dan 'Kota/Kabupaten' kegiatan. | ✅ Selesai |
| AC-3 | Sistem menolak submit jika salah satu kolom lokasi (nama tempat atau kota) kosong pada form yang mewajibkan lokasi. | ✅ Selesai |

---

## 3. Checklist Trello / Lembar Tugas

| ID | Tugas | Lapisan | Status |
|----|-------|---------|--------|
| T-09 | Helper regex normalisasi multiple space menjadi spasi tunggal di backend | Backend | ✅ Selesai |
| T-10 | Pisahkan field input nama gedung dan kota kegiatan pada form & template | Front-end | ✅ Selesai |
| T-11 | Tambahkan kolom `nama_tempat` dan `kota` di skema database surat (migration) | Backend | ✅ Selesai |
| T-12 | Uji normalisasi spasi teks dan validasi kelengkapan kedua field lokasi | Pengujian | ✅ Selesai |

---

## 4. Implementasi

### 4.1 Helper Backend

| File | Fungsi |
|------|--------|
| `app/Support/TextNormalizer.php` | `collapse()` mengubah seluruh whitespace berurutan (spasi, tab, newline, NBSP) menjadi satu spasi lalu `trim`; `normalizeData()` menelusuri array/JSON secara rekursif. |
| `app/Support/LocationFields.php` | `rules()` menentukan aturan validasi lokasi; `finalize()` melengkapi pasangan lokasi + field gabungan lama; `extract()`/`columns()` mengambil nilai untuk view dan kolom DB. |
| `app/Support/DynamicSuratValidator.php` | Mengintegrasikan normalisasi teks dan validasi lokasi untuk semua form dinamis. |

**Aturan validasi lokasi:**
- Template dengan `nama_tempat`/`kota` → **keduanya wajib** (`required|string|max:255`).
- Template lama dengan `tempat`/`tempat_lomba` → field gabungan tetap wajib, tetapi endpoint **masih menerima** kontrak lama (kompatibilitas).
- Form tanpa field lokasi tidak terpengaruh.

### 4.2 Skema Database

| Migrasi | Perubahan |
|---------|-----------|
| `2026_12_07_000002_add_location_columns_to_surat_pengajuan_table.php` | Menambah kolom `nama_tempat` dan `kota` pada `surat_pengajuan`. |
| `2026_12_07_000003_split_location_fields_on_jenis_surat_table.php` | Memecah field template lama `tempat`/`tempat_lomba` menjadi `nama_tempat` + `kota` pada `jenis_surat.fields`. |

Nilai lokasi tetap disimpan di JSON `data` **dan** kolom terpisah, sehingga data lama dan fitur lama tetap aman.

### 4.3 Alur Simpan (`routes/web.php`)

| Alur | Perubahan |
|------|-----------|
| Pengajuan final dosen/mahasiswa | Data dinormalisasi (`TextNormalizer::normalizeData`) lalu kolom `nama_tempat`/`kota` diisi dari `LocationFields::columns`. |
| Simpan draf `/surat/draf` | Data draf dinormalisasi dan kolom lokasi disimpan. |
| Update draf (dosen & mahasiswa) | Data gabungan dinormalisasi, kolom lokasi diperbarui, validasi lokasi diterapkan saat kirim pengajuan. |

### 4.4 Form dan Tampilan

| File | Perubahan |
|------|-----------|
| `resources/views/dosen/surat/form/surat-tugas-narasumber.blade.php` | Input `Tempat Kegiatan` → dua input: **Nama Tempat/Gedung** + **Kota/Kabupaten**. |
| `resources/views/dosen/surat/form/surat-tugas-kegiatan-kuliah.blade.php` | Sama; field `tempat` → `nama_tempat` + `kota`. |
| `resources/views/dosen/surat/form/surat-tugas-juri-lomba.blade.php` | Sama; field `tempat_lomba` → `nama_tempat` + `kota`. |
| `resources/views/dosen/surat/form/surat-tugas-penulisan-buku-ajar.blade.php` | Sama; field `tempat` → `nama_tempat` + `kota`. |
| `resources/views/surat/form-dinamis.blade.php` | Otomatis merender `nama_tempat` dan `kota` karena template sudah dipecah. |
| `database/seeders/JenisSuratDosenSeeder.php` | Field template dosen dipecah menjadi `nama_tempat` + `kota`. |
| `resources/views/pdf/dosen/*`, `resources/views/preview/dosen/*` | Memakai helper `lokasiSurat()` dengan fallback ke field gabungan lama. |
| `app/Helpers/SuratHelper.php` | Menambah label `nama_tempat`/`kota` dan helper `lokasiSurat()`. |

---

## 5. Kompatibilitas Data Lama

| Kondisi | Perilaku |
|---------|----------|
| Surat lama hanya punya `tempat`/`tempat_lomba` | Preview/PDF tetap menampilkan nilai lama via fallback `lokasiSurat()`. |
| Template lama belum dimigrasi | Endpoint tetap menerima field gabungan dan menormalkannya. |
| Surat baru | Menyimpan `nama_tempat` dan `kota` terpisah di JSON dan kolom DB. |

---

## 6. Test Otomatis (`tests/Feature/LokasiTerpisahB17Test.php`)

| # | Nama Test | Membuktikan |
|---|-----------|-------------|
| 1 | `test_nama_tempat_dan_kota_terpisah_tersimpan_dan_spasi_dipadatkan` | AC-1 & AC-2: spasi dipadatkan, lokasi tersimpan di JSON + kolom. |
| 2 | `test_submit_ditolak_jika_kota_kosong` | AC-3: kota kosong → **422**. |
| 3 | `test_submit_ditolak_jika_nama_tempat_kosong` | AC-3: nama tempat hanya spasi → **422**. |
| 4 | `test_kontrak_lama_tempat_tetap_diterima_dan_dinormalisasi` | Kompatibilitas field lama `tempat`. |
| 5 | `test_draf_menyimpan_lokasi_terpisah_dan_menormalkan_spasi` | Normalisasi & lokasi terpisah juga berlaku pada draf. |

**Hasil terakhir:** `Tests: 5 passed (26 assertions)`.

---

## 7. Verifikasi Manual

1. Login sebagai Dosen, buka form **Surat Tugas Narasumber** (atau 3 form dosen lainnya).
2. Pastikan terdapat dua input terpisah: **Nama Tempat/Gedung** dan **Kota/Kabupaten**.
3. Isi keperluan dengan banyak spasi (mis. `Rapat    koordinasi    prodi`), isi kedua field lokasi, lalu simpan.
4. Periksa database: spasi pada `data` sudah menjadi satu spasi; kolom `nama_tempat` dan `kota` terisi.
5. Kosongkan salah satu field lokasi lalu submit → harus muncul error validasi pada field tersebut.
6. Buka preview/PDF surat lama yang hanya punya `tempat` → nilai lama tetap tampil.

---

## 8. File yang Diubah / Dibuat

| File | Status |
|------|--------|
| `app/Support/TextNormalizer.php` | ➕ Dibuat baru |
| `app/Support/LocationFields.php` | ➕ Dibuat baru |
| `app/Support/DynamicSuratValidator.php` | ✏️ Diubah |
| `app/Models/SuratPengajuan.php` | ✏️ Diubah — `nama_tempat`, `kota` fillable |
| `database/migrations/2026_12_07_000002_add_location_columns_to_surat_pengajuan_table.php` | ➕ Dibuat baru |
| `database/migrations/2026_12_07_000003_split_location_fields_on_jenis_surat_table.php` | ➕ Dibuat baru |
| `database/seeders/JenisSuratDosenSeeder.php` | ✏️ Diubah |
| `routes/web.php` | ✏️ Diubah — create, draf, update-draf |
| 4 form dosen + preview/PDF + `SuratHelper.php` | ✏️ Diubah |
| `tests/Feature/LokasiTerpisahB17Test.php` | ➕ Dibuat baru — 5 test |
| `docs/progres-b-17.md` | ➕ Dibuat baru |
