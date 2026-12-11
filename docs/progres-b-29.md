# Progres Kerja — B-29: Pengunduhan file PDF resmi untuk surat berstatus Selesai

**Status:** ✅ Selesai
**Terakhir Diperbarui:** 10 Desember 2026
**Sprint:** 3
**Sumber rencana:** `docs/TPAM3.Format_Tugas_Tim_Persiapan_Sprint_Planning_Sprint_3 (1).xlsx`
(lembar *Backlog*, *Sprint Goal*, *Acceptance Criteria*, *Lembar Tugas*)

---

## Acceptance Criteria

| No | Kriteria | Bukti |
|---|---|---|
| AC-1 | Pengusul dapat mengunduh file PDF resmi melalui tombol **Unduh PDF** pada baris surat yang sudah berstatus Selesai; file PDF valid terunduh. | `GET /surat/{id}/unduh-pdf` → `200`, `application/pdf`, `Content-Disposition: attachment`, konten `%PDF-`; `UnduhPdfB29Test::test_pengusul_dapat_mengunduh_pdf_resmi_dari_berkas_yang_sudah_disimpan` |
| AC-2 | Tombol memiliki label jelas, target sentuh ≥ 44×44 px, dan dapat diaktifkan dengan Enter. | Teks **Unduh PDF** + `aria-label="Unduh PDF resmi {nama surat}"`; elemen `<a>` (Enter aktif); kelas `.sakti-touch-target` (`min-width/min-height: 44px`) di `public/css/sakti-ui.css` |
| AC-3 | Tombol unduh nonaktif pada surat yang belum Selesai; endpoint menolak akses pengusul lain (**403**). | `<button disabled aria-disabled="true" title="PDF resmi dapat diunduh setelah surat selesai">`; cek `user_id !== Auth::id()` → `abort(403)`; `UnduhPdfB29Test::test_endpoint_menolak_pengusul_lain_surat_belum_selesai_dan_role_staf` |

---

## Checklist Tugas (T-40 s.d. T-42)

- [x] **T-40 (Backend)** — Endpoint unduh/resmi dengan otorisasi pemilik & status Selesai
  - `routes/web.php` — `GET /surat/{id}/unduh-pdf`, middleware `role:mahasiswa,dosen`, nama `surat.unduh-pdf`
  - Memakai `SuratPdfService::getOrGenerateBytes()` (berkas `pdf_path` hasil B-24 B dipakai langsung, generate hanya fallback) dan `downloadFilename()`
  - Guard: `findOrFail` → pemilik (`403`) → `status === 'disetujui_final'` (`403`)
  - `GET /api/riwayat-surat` — field baru `unduh_url` (hanya non-null untuk surat Selesai)
- [x] **T-41 (Front-end)** — Tombol unduh teraksesibel di riwayat pengusul
  - `resources/views/surat/partials/unduh-pdf-control.blade.php` (baru) — satu kontrol untuk desktop & mobile
  - `resources/views/surat/partials/riwayat-pengusul.blade.php` — disisipkan di dekat **Nomor Surat**, bukan di kolom **Aksi** yang sudah berisi Pratinjau/Edit/Hapus/Detail
  - Dua state disiapkan (aktif & nonaktif) agar polling B-25 dapat mengaktifkan tombol tanpa reload
  - `public/js/status-realtime.js` — `unduhState()` + penyesuaian `applyStatusToItem()` saat `unduh_url` berubah
- [x] **T-42 (Pengujian)**
  - `tests/Feature/UnduhPdfB29Test.php` — 3 test / 25 assertion
  - `tests/js/status-realtime.test.mjs` — 1 test tambahan untuk `unduhState()`

---

## Keputusan Implementasi

1. **Endpoint baru, bukan mengganti yang lama.** `/mahasiswa/surat/{id}/pdf` dan `/dosen/surat/{id}/pdf` sengaja dibiarkan apa adanya (tetap dipakai halaman detail dan oleh staf). Endpoint B-29 khusus pengusul dan **owner-only**; staf yang mengaksesnya tetap mendapat 403.
2. **Satu sumber kebenaran PDF.** `SuratPdfService::getOrGenerateBytes()` memakai berkas tersimpan `surat-final/{tahun}/surat-{id}.pdf` bila ada. Test membuktikan `pdf_generated_at` tidak berubah setelah unduh, jadi PDF tidak di-generate ulang.
3. **UX: tombol mengikuti nomor surat.** Kolom Aksi sudah memuat hingga empat kontrol; tombol unduh diletakkan tepat di bawah nomor surat (desktop) dan setelah judul surat (mobile) agar mudah ditemukan, tidak menumpuk, dan tetap konsisten di kedua tampilan. Status nonaktif sengaja dibuat lebih tenang (abu-abu, border putus-putus, `title` penjelas).
4. **Istilah status.** AC memakai kata “Selesai”; kode memakai `disetujui_final` dengan label UI “Disetujui” dan tahap timeline “Selesai”. Label lama sengaja **tidak diubah** agar tidak mengganggu tampilan dan test yang sudah ada.
5. **Sinkron real-time.** `/api/riwayat-surat` kini mengirim `unduh_url`. Polling B-25 menukar tombol nonaktif menjadi tautan aktif begitu status menjadi `disetujui_final`; data API lama tanpa `unduh_url` tidak berubah perilakunya (`unduhState()` → `null`).
6. **Keamanan.** Path berkas berasal dari kolom `pdf_path` di database (bukan input pengguna), dan nama file dibuat oleh `downloadFilename()` dari `Str::slug`.

### Catatan perubahan pada yang sudah ada

| Yang lama | Perlakuan |
|---|---|
| Endpoint `/mahasiswa/surat/{id}/pdf`, `/dosen/surat/{id}/pdf`, route PDF duplikat di `web.php` | **Tidak diubah sama sekali** |
| Halaman detail (`surat/detail.blade.php`) dan tautan “Download PDF” di sana | **Tidak diubah** |
| Tombol Pratinjau / Detail / Edit Draf / Hapus Draf di riwayat | **Tidak diubah, tidak dihapus, tidak diurut ulang** |
| Response `/api/riwayat-surat` | **Ditambah** field `unduh_url` (kompatibel, tanpa menghapus field lama) |
| `status-realtime.js` | **Ditambah** `unduhState()` dan logika toggle tombol; polling, merge status, dan event lama tidak diubah |

---

## Bukti Pengujian

```text
$env:APP_ENV='testing'; $env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'
$env:SESSION_DRIVER='array'; $env:CACHE_STORE='array'; $env:QUEUE_CONNECTION='sync'
php vendor/bin/phpunit --filter=UnduhPdfB29Test --testdox
OK (3 tests, 25 assertions)

node --test tests/js/status-realtime.test.mjs
tests 7, pass 7, fail 0

node --test tests/js/*.test.mjs
tests 52, pass 52, fail 0

php vendor/bin/phpunit
Tests: 186, Assertions: 1291, Failures: 1 (185 passed)
```

Satu kegagalan pada suite penuh adalah `ValidasiInputDanEncodingTest` (validasi NPM anti-SQL-injection) yang sudah gagal sejak `origin/main` sebelum Sprint 3 dan tidak berkaitan dengan B-29.

> Catatan lingkungan: jalankan dengan env testing eksplisit seperti di atas. `.env` lokal memakai
> MySQL dan `SESSION_DRIVER=file` sehingga test tanpa env akan gagal dengan 419/QueryException.
