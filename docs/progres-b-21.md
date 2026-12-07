# Progres B-21 — Persetujuan Surat Tugas Tingkat Prodi oleh Kaprodi

> **Sprint 3 · SAKTI — Mode A · Proyek LDAP UY, Universitas YARSI**

---

## 1. User Story

> Sebagai Kaprodi, saya ingin melihat dan menyetujui atau menolak surat tugas dari program studi saya setelah diverifikasi oleh Admin TU, agar surat tugas dapat disahkan di tingkat prodi secara cepat, terkontrol, dan terisolasi dari prodi lain.

---

## 2. Acceptance Criteria

| # | Kriteria | Status |
|---|----------|--------|
| AC-1 | Kaprodi melihat antrean surat tugas dari program studinya yang berstatus 'Diverifikasi TU' dan dapat menyetujuinya menjadi 'Disetujui Kaprodi'. | ✅ Selesai |
| AC-2 | Kaprodi dapat menolak atau mengembalikan surat ke pengusul beserta catatan alasan wajib yang terbaca jelas. | ✅ Selesai |
| AC-3 | Kaprodi Prodi A tidak dapat melihat atau menyetujui surat milik Prodi B (ditolak 403 Forbidden). | ✅ Selesai |

---

## 3. Checklist Trello / Lembar Tugas

| ID | Tugas | Lapisan | Status |
|----|-------|---------|--------|
| T-13 | Desain halaman antrean & modal persetujuan/penolakan Kaprodi | UI/UX | ✅ Selesai |
| T-14 | Buat endpoint antrean & aksi persetujuan Kaprodi dengan filter prodi | Backend | ✅ Selesai |
| T-15 | Bangun halaman antrean & form persetujuan surat tugas Kaprodi | Front-end | ✅ Selesai |
| T-16 | Uji persetujuan Kaprodi serta isolasi akses antar prodi (403) | Pengujian | ✅ Selesai |

---

## 4. Implementasi

### 4.1 Endpoint (`routes/web.php`)

| Method | URL | Keterangan |
|--------|-----|------------|
| `GET` | `/kaprodi/dashboard` | Antrean surat tugas prodi sendiri: status `menunggu_kaprodi`, atau `diverifikasi_tu` **khusus pengusul dosen**; template harus beralur `kaprodi`; pengusul harus satu prodi. |
| `GET` | `/kaprodi/surat/{id}` | Detail surat prodi sendiri. Lintas prodi → **403**; template tanpa alur Kaprodi → **403**. |
| `POST` | `/kaprodi/surat/{id}/setujui` | Persetujuan. Lintas prodi → **403**. |
| `POST` | `/kaprodi/surat/{id}/tolak` | Penolakan wajib catatan. Lintas prodi → **403**. |
| `POST` | `/admin/surat/{id}/finalisasi` | Admin TU kini menerima status `disetujui_kaprodi` (selain `menunggu_admin_final`). |

### 4.2 Alur Persetujuan (`POST /kaprodi/surat/{id}/setujui`)

1. Cek prodi pengusul = prodi Kaprodi → selain itu **403**.
2. Cek template memiliki alur `kaprodi` → selain itu **403**.
3. Status yang diizinkan:
   - Pengusul **dosen**: `diverifikasi_tu` atau `menunggu_kaprodi`.
   - Pengusul **non-dosen**: `menunggu_kaprodi` (alur lama tetap).
4. Jika pengusul dosen → status menjadi **`disetujui_kaprodi`**, `alasan_tolak` dikosongkan, pengusul diberi notifikasi, dan Admin TU diberi notifikasi bahwa surat siap difinalisasi.
5. Jika non-dosen → alur lama (Dekan bila `perlu_dekan`, atau final di Kaprodi).

### 4.3 Alur Penolakan (`POST /kaprodi/surat/{id}/tolak`)

1. Cek prodi dan alur template → **403** bila tidak sesuai.
2. `alasan_tolak` **wajib**, minimal 5 karakter, maksimal 500 karakter, tanpa tag HTML.
3. Spasi berulang dipadatkan **sebelum** validasi, sehingga catatan yang hanya berisi spasi tetap ditolak.
4. Status menjadi `ditolak`; catatan disimpan pada `surat.alasan_tolak` dan dikirim ke notifikasi pengusul.
5. Halaman detail menampilkan catatan penolakan yang tersimpan.

### 4.4 Status dan Tampilan

| File | Perubahan |
|------|-----------|
| `app/Helpers/StatusHelper.php` | Label `disetujui_kaprodi` pada `statusMahasiswa()`/`statusDosen()` + badge kontras. |
| `app/Models/SuratPengajuan.php` | `scopeAntreanTuAktif` menyertakan `disetujui_kaprodi` agar masuk antrean Admin TU. |
| `resources/views/kaprodi/dashboard.blade.php` | Badge status mengikuti role pengusul (dosen/mahasiswa). |
| `resources/views/surat/detail.blade.php` | Tombol aksi Kaprodi muncul untuk `menunggu_kaprodi` atau `diverifikasi_tu` (pengusul dosen); modal tolak menampilkan textarea **wajib** dengan `required`, `minlength`, `maxlength`, dan `aria-required`. |
| `resources/views/admin/surat/detail.blade.php` | Aksi finalisasi tersedia untuk status `disetujui_kaprodi`. |

---

## 5. Keamanan & Isolasi

| Mekanisme | Detail |
|-----------|--------|
| **Isolasi prodi** | Detail, setujui, dan tolak membandingkan `surat->user->prodi` dengan `Auth::user()->prodi`; lintas prodi **403**. |
| **Guard alur** | Surat yang template-nya tidak memuat `kaprodi` ditolak **403**. |
| **Guard status** | Hanya status tahap Kaprodi yang dapat diproses; status lain diarahkan kembali ke dasbor. |
| **Catatan wajib** | Penolakan tanpa catatan → **422**; catatan hanya spasi → **422**. |
| **Sanitasi** | Catatan menolak tag HTML (`regex:/^[^<>]*$/`) dan dinormalisasi. |

---

## 6. Test Otomatis (`tests/Feature/PersetujuanKaprodiB21Test.php`)

| # | Nama Test | Membuktikan |
|---|-----------|-------------|
| 1 | `test_kaprodi_melihat_surat_tugas_prodinya_yang_diverifikasi_tu` | AC-1: antrean prodi sendiri, prodi lain tidak tampil. |
| 2 | `test_kaprodi_tidak_melihat_surat_mahasiswa_diverifikasi_tu` | Surat mahasiswa `diverifikasi_tu` belum masuk antrean Kaprodi. |
| 3 | `test_kaprodi_dapat_menyetujui_surat_tugas_dari_diverifikasi_tu_menjadi_disetujui_kaprodi` | AC-1: `diverifikasi_tu` → `disetujui_kaprodi`. |
| 4 | `test_kaprodi_dapat_menyetujui_surat_tugas_dari_menunggu_kaprodi` | `menunggu_kaprodi` → `disetujui_kaprodi`. |
| 5 | `test_penolakan_kaprodi_wajib_memiliki_alasan_dan_alasan_dicatat` | AC-2: tanpa alasan **422**; dengan alasan tersimpan & dinormalisasi. |
| 6 | `test_alasan_penolakan_terlalu_pendek_ditolak` | AC-2: alasan < 5 karakter ditolak. |
| 7 | `test_alasan_penolakan_hanya_spasi_ditolak` | AC-2: alasan hanya spasi ditolak. |
| 8 | `test_akses_lintas_prodi_ditolak_403_pada_detail_setujui_dan_tolak` | AC-3: detail/setujui/tolak lintas prodi **403**. |

**Hasil terakhir:** `Tests: 8 passed (32 assertions)`.

---

## 7. Verifikasi Manual

1. Login sebagai Kaprodi Prodi A.
2. Buka `/kaprodi/dashboard` → surat tugas dosen Prodi A berstatus **Diverifikasi TU** tampil.
3. Klik detail → klik **Setujui** → status berubah menjadi **Disetujui Kaprodi**.
4. Pada surat lain, klik **Tolak** tanpa mengisi alasan → harus muncul error wajib.
5. Isi alasan (mis. `Data anggota tidak lengkap`) → status **Ditolak** dan catatan tampil pada detail.
6. Login sebagai Kaprodi Prodi B, akses ID surat Prodi A → harus **403**.
7. Login sebagai Admin TU → surat `disetujui_kaprodi` muncul di antrean dan dapat difinalisasi.

---

## 8. File yang Diubah / Dibuat

| File | Status |
|------|--------|
| `routes/web.php` | ✏️ Diubah — antrean, detail, setujui, tolak, finalisasi Admin, `scopeAntreanTuAktif` |
| `resources/views/kaprodi/dashboard.blade.php` | ✏️ Diubah — label status per role |
| `resources/views/surat/detail.blade.php` | ✏️ Diubah — aksi Kaprodi & modal catatan wajib |
| `resources/views/admin/surat/detail.blade.php` | ✏️ Diubah — aksi finalisasi `disetujui_kaprodi` |
| `app/Helpers/StatusHelper.php` | ✏️ Diubah — label & badge `disetujui_kaprodi` |
| `app/Models/SuratPengajuan.php` | ✏️ Diubah — `scopeAntreanTuAktif` |
| `docs/hak-akses.md` | ✏️ Diubah — aturan endpoint Kaprodi |
| `tests/Feature/PersetujuanKaprodiB21Test.php` | ➕ Dibuat baru — 8 test |
| `docs/progres-b-21.md` | ➕ Dibuat baru |
