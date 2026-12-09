# Progres Kerja — Sprint 3 (Proyek SAKTI)

**Terakhir Diperbarui:** 7 Desember 2026
**Sprint Goal:** Pengajuan surat dapat diproses melalui persetujuan berjenjang secara real-time hingga terbit PDF resmi bernomor, ber-QR Code, dan terarsip otomatis, disertai pengelolaan surat kedinasan dan role secara mandiri.

> Sumber backlog: `docs/TPAM3.Format_Tugas_Tim_Persiapan_Sprint_Planning_Sprint_3 (1).xlsx`
> (lembar **Sprint Goal**, tabel *PBI terpilih untuk Sprint 3* — 14 PBI).

---

## Ringkasan Status

| ID PBI | Nama PBI | Status | Dokumen / Keterangan |
| :--- | :--- | :---: | :--- |
| **B-03** | Halaman pengajuan dan riwayat surat kedinasan tendik | ⛔ Belum | Belum ada halaman/endpoint pengajuan kedinasan untuk role Admin TU (Tendik). |
| **B-04** | Pengelolaan role akun pengguna oleh Super Admin | ✅ Selesai | `docs/progres-b-04.md` (6 test). |
| **B-06** | Notifikasi email hasil pengajuan | ⛔ Belum | Saat ini hanya notifikasi in-app (`notifications`), belum ada pengiriman email. |
| **B-17** | Standarisasi spasi tunggal dan pemisahan field lokasi | ✅ Selesai | `docs/progres-b-17.md` (5 test). |
| **B-21** | Persetujuan surat tugas tingkat prodi oleh Kaprodi | ✅ Selesai | `docs/progres-b-21.md` (8 test). |
| **B-22** | Verifikasi berjenjang oleh Sekretaris Fakultas (SekFak) | ⛔ Belum | Belum ada role/alur/rute SekFak. |
| **B-23 A** | Persetujuan atau penolakan akhir surat oleh Dekan | ✅ Selesai | `KeputusanAkhirDekanB23ATest` (4 test); modal aksesibel, timestamp & log keputusan Dekan, alasan tolak wajib (**422**), proteksi non-Dekan (**403**). Siap disambungkan ke SekFak (`B-22`). |
| **B-23 B** | Pembuatan QR Code verifikasi keaslian pada surat sah | 🟡 Parsial | Menunggu konfirmasi akhir klien (terkait tata letak/tanda tangan vs QR Code); sengaja belum diubah. |
| **B-24 A** | Validasi format dan keunikan nomor surat sebelum final | ✅ Selesai | `ValidasiNomorSuratB24ATest` (3 test); `NomorSuratValidator`, endpoint `/admin/surat/{id}/validasi-nomor`, tabel `nomor_surat_logs`, indikator & riwayat di UI Admin TU, tolak **422** format salah/duplikat. |
| **B-24 B** | Pembuatan dokumen PDF final dari surat yang disetujui | ✅ Selesai | `PembuatanPdfFinalB24BTest` (2 test); `SuratPdfService`, simpan PDF A4 ke storage (`pdf_path`, `pdf_generated_at`), endpoint `/admin/surat/{id}/generate-pdf`, guard **400** surat belum sah/belum bernomor valid. |
| **B-25** | Pembaruan indikator status surat secara real-time | ✅ Selesai | `docs/progres-b-25.md` (4 test + 6 test JS); polling 15 detik via `/api/riwayat-surat`, timeline 5 tahap & fallback reconnect. |
| **B-29** | Pengunduhan file PDF resmi untuk surat berstatus Selesai | 🟡 Parsial | Endpoint & tautan unduh PDF ada di halaman detail; belum ada tombol khusus pada tabel riwayat. |
| **B-30** | Generasi nomor surat keluar otomatis dan reset 1 Januari | 🟡 Parsial | `generateNomorSurat()` sudah ada dan reset tahun via filter `whereYear`; belum ada lock transaksi anti race condition. |
| **B-34** | Penyimpanan otomatis surat keluar Selesai ke arsip | ⛔ Belum | Belum ada tabel/model arsip surat keluar dan trigger auto-simpan. |

**Catatan:** lembar *Backlog* pada workbook mencantumkan ringkasan "10 item / 36 poin", sedangkan tabel *PBI terpilih* pada lembar *Sprint Goal* memuat 14 PBI. Tabel di atas mengikuti daftar PBI terpilih (14 PBI).

---

## Detail PBI yang Selesai di Sprint Ini

### 1. [B-04] Pengelolaan role akun pengguna oleh Super Admin

- **Status:** ✅ Selesai (AC-1 s.d. AC-3)
- **PIC (Lembar Tugas):** T-05 Josua Rajak, T-06 Yuga Pratama, T-07 Arman Dava, T-08 Arman Dava
- **Ringkasan:** Dashboard `administrator` menampilkan seluruh akun & riwayat role; endpoint ubah role dengan whitelist, anti self-demote (**403**), audit `role_audit_logs`; dropdown/keyboard focus ring ≥ 3:1.
- **Bukti uji:** `php artisan test --filter=ManajemenRoleB04Test` → **6 passed (25 assertions)**.
- **Dokumentasi:** `docs/progres-b-04.md`

### 2. [B-17] Standarisasi spasi tunggal dan pemisahan field lokasi

- **Status:** ✅ Selesai (AC-1 s.d. AC-3)
- **PIC (Lembar Tugas):** T-09 Yuga Pratama, T-10 Josua Rajak, T-11 Yuga Pratama, T-12 Arman Dava
- **Ringkasan:** `TextNormalizer` memadatkan spasi saat simpan (final & draf); field `nama_tempat` + `kota` terpisah di 4 form dosen dan DB; validasi wajib kedua field; kontrak lama `tempat`/`tempat_lomba` tetap diterima.
- **Bukti uji:** `php artisan test --filter=LokasiTerpisahB17Test` → **5 passed (26 assertions)**.
- **Dokumentasi:** `docs/progres-b-17.md`

### 3. [B-21] Persetujuan surat tugas tingkat prodi oleh Kaprodi

- **Status:** ✅ Selesai (AC-1 s.d. AC-3)
- **PIC (Lembar Tugas):** T-13 Josua Rajak, T-14 Yuga Pratama, T-15 Josua Rajak, T-16 Arman Dava
- **Ringkasan:** Kaprodi melihat surat tugas prodi sendiri berstatus `diverifikasi_tu`/`menunggu_kaprodi`, menyetujui menjadi `disetujui_kaprodi`; penolakan wajib catatan terbaca yang disimpan; lintas prodi **403**.
- **Bukti uji:** `php artisan test --filter=PersetujuanKaprodiB21Test` → **8 passed (32 assertions)**.
- **Dokumentasi:** `docs/progres-b-21.md`

### 4. [B-24 A] Validasi format dan keunikan nomor surat sebelum final

- **Status:** ✅ Selesai (AC-1 s.d. AC-3)
- **Ringkasan:** Service `App\Services\NomorSuratValidator` (pola resmi FTI & Prodi + cek duplikat), tabel `nomor_surat_logs`, endpoint `POST /admin/surat/{id}/validasi-nomor`, penolakan **422** untuk format salah/duplikat pada finalisasi, serta indikator validasi & tabel riwayat di halaman detail Admin TU.
- **Bukti uji:** `php vendor/bin/phpunit --filter=ValidasiNomorSuratB24ATest` → **3 passed**.

### 5. [B-23 A] Persetujuan atau penolakan akhir surat oleh Dekan

- **Status:** ✅ Selesai (AC-1 s.d. AC-3; siap disambungkan ke B-22)
- **Ringkasan:** Kolom `diputuskan_dekan_at`, `diputuskan_dekan_oleh`, `keputusan_dekan`; audit log keputusan Dekan; `alasan_tolak` wajib diisi (**422** jika kosong/spasi); modal konfirmasi keputusan akhir Dekan aksesibel (`role="dialog"`, `aria-modal`, kontras `>= 4.5:1`, keyboard `Tab`/`Enter`/`Escape`); proteksi non-Dekan (**403**).
- **Bukti uji:** `php vendor/bin/phpunit --filter=KeputusanAkhirDekanB23ATest` → **4 passed**.

### 6. [B-24 B] Pembuatan dokumen PDF final dari surat yang disetujui

- **Status:** ✅ Selesai (AC-1 s.d. AC-3)
- **Ringkasan:** Service `App\Services\SuratPdfService`, kolom `pdf_path` & `pdf_generated_at`, penyimpanan file PDF A4 ke storage server (`storage/app/private/surat-final/...`), template `pdf.generic-surat` dengan spasi tunggal & lokasi terpisah (`B-17`), endpoint `POST /admin/surat/{id}/generate-pdf`, dan guard **400** untuk surat belum sah/belum bernomor valid.
- **Bukti uji:** `php vendor/bin/phpunit --filter=PembuatanPdfFinalB24BTest` → **2 passed**.

### 7. [B-25] Pembaruan indikator status surat secara real-time

- **Status:** ✅ Selesai (AC-1 s.d. AC-3)
- **Ringkasan:** Endpoint `/api/riwayat-surat` kini mengirim `tahap`, `alur`, dan `updated_at` tanpa menambah route/hak akses baru; helper `statusTahap()` menyamakan peta status PHP–JS. Komponen `<x-status-timeline>` merender 5 tahap dengan `aria-current="step"` + teks "(Tahap saat ini)" dan kontras ≥ 4.5:1. `public/js/status-realtime.js` melakukan polling 15 detik, menjeda saat offline/tab tersembunyi, serta langsung sinkron pada event `online`/`visibilitychange`; `mergeStatus()` menjaga status terakhir tetap tampil saat gagal. Widget ringkas ditambahkan ke dashboard mahasiswa/dosen. Tahap SekFak ditandai "(belum tersedia)" menunggu B-22.
- **Bukti uji:** `php vendor/bin/phpunit --filter=StatusRealtimeB25Test` → **4 passed (46 assertions)**; `node --test tests/js/status-realtime.test.mjs` → **6 passed**; seluruh JS **51 passed**.
- **Dokumentasi:** `docs/progres-b-25.md`

---

## Hasil Suite Penuh

```text
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: \
SESSION_DRIVER=array CACHE_STORE=array QUEUE_CONNECTION=sync \
php vendor/bin/phpunit
Tests: 183, Assertions: 1266, Failures: 1 (182 passed)
```

Satu kegagalan adalah `ValidasiInputDanEncodingTest` (validasi NPM anti-SQL-injection) yang **sudah gagal pada `origin/main` sebelum perubahan Sprint 3** dan tidak berkaitan dengan B-04/B-17/B-21/B-25. Perlu env testing eksplisit karena `.env` lokal memakai MySQL dan `SESSION_DRIVER=file`.

---

## Panduan Update Dokumen Ini

1. Ubah kolom **Status** menjadi `🟡 Parsial` saat implementasi mulai dikerjakan, dan `✅ Selesai` setelah seluruh AC lulus.
2. Cantumkan perintah test dan jumlah assertion sebagai bukti.
3. Tautkan dokumen `docs/progres-b-xx.md` saat PBI selesai.
