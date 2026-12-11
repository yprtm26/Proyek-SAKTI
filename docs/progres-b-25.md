# Progres Kerja — B-25: Pembaruan indikator status surat secara real-time

**Status:** ✅ Selesai
**Terakhir Diperbarui:** 8 Desember 2026
**Sprint:** 3
**Sumber rencana:** `docs/TPAM3.Format_Tugas_Tim_Persiapan_Sprint_Planning_Sprint_3 (1).xlsx`
(lembar *Sprint Goal*, *Acceptance Criteria*, *Lembar Tugas*)

---

## Acceptance Criteria

| No | Kriteria | Bukti |
|---|---|---|
| AC-1 | Dasbor dan riwayat pengusul memperbarui badge dan timeline status otomatis tanpa refresh manual saat ada aksi persetujuan. | `StatusRealtimeB25Test::test_endpoint_polling_memberikan_status_terkini_tanpa_memuat_ulang_halaman` + JS `initStatusRealtime()` |
| AC-2 | Timeline hanya menampilkan tahap yang benar-benar dilalui sesuai `JenisSurat.alur` (+ tahap aktif & Selesai), kontras ≥ 4.5:1, label jelas, tahap aktif dibedakan teks/ikon + `aria-current="step"`, bukan warna saja. | Komponen `status-timeline`, CSS `.sakti-timeline-*`, `visibleStages()` di JS, `StatusRealtimeB25Test::test_timeline_hanya_menampilkan_tahap_yang_ada_di_alur_template` |
| AC-3 | Saat koneksi terputus, status terakhir tetap tampil dan otomatis sinkron saat terhubung kembali. | `mergeStatus()` + event `online`/`visibilitychange` + indikator `data-sync-state="pending/error"`; unit test JS |

---

## Checklist Tugas (T-36 s.d. T-39)

- [x] **T-36 (UI/UX)** — Timeline & badge indikator status kontras ≥ 4.5:1
  - `resources/views/components/status-timeline.blade.php`
  - `resources/views/surat/partials/status-ringkas.blade.php`
  - `public/css/sakti-ui.css` (`.sakti-status-timeline`, `.sakti-timeline-step`, `[aria-current="step"]`, `.sakti-sync-status`)
- [x] **T-37 (Backend)** — Polling status memakai endpoint yang sudah ada
  - `routes/web.php` — `GET /api/riwayat-surat` kini mengembalikan `tahap`, `alur`, dan `updated_at`; tetap `role:mahasiswa,dosen` + filter `user_id`
  - `app/Helpers/StatusHelper.php` — `statusTahap()` (peta status → tahap timeline, identik dengan JS)
  - `routes/web.php` — dashboard mahasiswa/dosen mengirim `$suratRingkas` (maks. 5 surat terakhir milik user)
- [x] **T-38 (Front-end)** — Listener polling + fallback reconnect
  - `public/js/status-realtime.js` — interval 15 detik, `AbortController`/`inFlight`, event `online`, `offline`, `visibilitychange`, `aria-live`, `mergeStatus()` untuk mempertahankan status terakhir
  - `resources/views/layouts/app.blade.php` — memuat modul JS baru
  - `resources/views/surat/partials/riwayat-pengusul.blade.php` — `data-status-realtime`, `data-surat-id`, `data-status-badge`, `data-note`, indikator sinkron
  - `resources/views/components/tombol-kembali-dashboard.blade.php` — gaya tombol "Kembali ke Dashboard" diseragamkan (outline biru → biru penuh saat hover/sentuh/fokus) dan dipakai di seluruh halaman
  - `resources/views/surat/detail.blade.php` — timeline statis pada halaman detail
  - `resources/views/mahasiswa/dashboard.blade.php`, `resources/views/dosen/dashboard.blade.php` — widget status terbaru
- [x] **T-39 (Pengujian)**
  - `tests/Feature/StatusRealtimeB25Test.php`
  - `tests/js/status-realtime.test.mjs`

---

## Keputusan Implementasi

1. **Polling, bukan WebSocket.** `BROADCAST_CONNECTION=log` dan tidak ada Laravel Echo/Reverb di `package.json`. T-37 secara eksplisit memperbolehkan polling. Interval 15 detik, dijeda saat tab tersembunyi atau offline, langsung sinkron saat `online`/tab aktif kembali.
2. **Tanpa endpoint baru.** Memakai `/api/riwayat-surat` yang sudah ada → matriks hak akses di `docs/hak-akses.md` tidak berubah dan `HakAksesRoleTest` tetap hijau.
3. **Hanya tahap sesuai alur yang dirender.** `JenisSurat.alur` dinormalisasi (`admin` → `tu`); tahap di luar alur tidak ditampilkan lagi, kecuali tahap yang sedang aktif (jaga-jaga bila alur berubah) dan `Selesai`. SekFak tetap muncul dengan keterangan `(belum tersedia)` **hanya jika memang ada di alur**, karena B-22 belum dikerjakan. Polling JS mengikuti aturan yang sama lewat `visibleStages()`.
4. **Status terakhir tidak dihapus saat gagal.** `mergeStatus()` menggabungkan data lama dengan data baru; indikator hanya berubah ke `pending`/`error`.

### Catatan perubahan pada tampilan status

| Yang lama | Perlakuan |
|---|---|
| Kelima tahap `TU, Kaprodi, SekFak, Dekan, Selesai` selalu dirender dengan catatan `(tidak dalam alur)` / `(belum tersedia)` | **Diubah sesuai permintaan:** tahap di luar alur surat tidak dirender lagi |
| Komponen `status-stepper` di dashboard | **Tidak diubah** — memang sudah memakai aturan “hanya alur”. Timeline riwayat kini diselaraskan dengannya |
| Badge status, warna, kontras, `aria-current="step"`, polling 15 detik, `mergeStatus()`, event reconnect | **Tidak diubah** |

---

## Bukti Pengujian

```text
$env:APP_ENV='testing'; $env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'
$env:SESSION_DRIVER='array'; $env:CACHE_STORE='array'; $env:QUEUE_CONNECTION='sync'
php vendor/bin/phpunit --filter=StatusRealtimeB25Test --testdox
OK (5 tests, 55 assertions)

node --test tests/js/status-realtime.test.mjs
tests 8, pass 8, fail 0

node --test tests/js/*.test.mjs   (seluruh JS)
tests 53, pass 53, fail 0

php vendor/bin/phpunit            (suite penuh, env testing di atas)
Tests: 187, Assertions: 1300, Failures: 1
```

Satu kegagalan pada suite penuh adalah `ValidasiInputDanEncodingTest` (validasi NPM anti-SQL-injection) yang sudah gagal sejak `origin/main` dan tidak berkaitan dengan B-25.

> Catatan lingkungan: menjalankan `php artisan test` tanpa env testing akan memakai `.env` lokal
> (`DB_CONNECTION=mysql`, `SESSION_DRIVER=file`, `APP_ENV=local`) sehingga banyak test gagal dengan
> 419/QueryException. Gunakan perintah dengan env eksplisit seperti di atas.
