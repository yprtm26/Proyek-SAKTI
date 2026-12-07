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
| **B-23 A** | Persetujuan atau penolakan akhir surat oleh Dekan | 🟡 Parsial | Persetujuan Dekan sudah ada (`/dekan/surat/{id}/setujui`), tetapi belum terhubung ke tahap SekFak (B-22). |
| **B-23 B** | Pembuatan QR Code verifikasi keaslian pada surat sah | 🟡 Parsial | `qr_token`, halaman validasi publik, dan gambar QR (api.qrserver.com / `simple-qrcode`) sudah ada; integrasi ke PDF final baru belum tuntas. |
| **B-24 A** | Validasi format dan keunikan nomor surat sebelum final | 🟡 Parsial | Regex format + cek duplikat sudah ada di finalisasi Admin TU; belum ada service khusus & riwayat validasi. |
| **B-24 B** | Pembuatan dokumen PDF final dari surat yang disetujui | 🟡 Parsial | PDF DomPDF untuk surat `disetujui_final` sudah ada; belum ada langkah generate & simpan berkas final tersendiri. |
| **B-25** | Pembaruan indikator status surat secara real-time | ⛔ Belum | Status masih statis; belum ada polling/WebSocket. |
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

---

## Hasil Suite Penuh

```text
php artisan test
Tests: 1 failed, 159 passed (897 assertions)
```

Satu kegagalan adalah `ValidasiInputDanEncodingTest` (validasi NPM anti-SQL-injection) yang **sudah gagal pada `origin/main` sebelum perubahan Sprint 3** dan tidak berkaitan dengan B-04/B-17/B-21.

---

## Panduan Update Dokumen Ini

1. Ubah kolom **Status** menjadi `🟡 Parsial` saat implementasi mulai dikerjakan, dan `✅ Selesai` setelah seluruh AC lulus.
2. Cantumkan perintah test dan jumlah assertion sebagai bukti.
3. Tautkan dokumen `docs/progres-b-xx.md` saat PBI selesai.
