# Progres Kerja — B-30: Generasi nomor surat keluar otomatis dan reset 1 Januari

**Status:** ✅ Selesai
**Terakhir Diperbarui:** 11 Desember 2026
**Sprint:** 3
**Sumber rencana:** `docs/TPAM3.Format_Tugas_Tim_Persiapan_Sprint_Planning_Sprint_3 (1).xlsx`
(lembar *Backlog*, *Sprint Goal*, *Acceptance Criteria*, *Lembar Tugas*)
**Kartu Trello:** Sprint 3 — Card B-30 (list *Doing*)

---

## Acceptance Criteria

| No | Kriteria | Bukti |
|---|---|---|
| AC-1 | Sistem menghasilkan nomor urut surat keluar berikutnya secara otomatis sesuai format baku saat surat difinalisasi. | `generateNomorSurat()` → `0001/FTI/ST/XII/2026`, `0002/FTI/ST/XII/2026` (counter `2`); format prodi `No.0001/TI/SK/XII/2026`; `GenerasiNomorSuratB30Test::test_ac1_*` + integrasi `POST /admin/surat/{id}/setujui`. |
| AC-2 | Penomoran urut otomatis reset ke nomor awal (`001`) saat memasuki tahun baru (1 Januari). | Counter kunci `(jenis_surat, tahun, scope)`; dengan `Carbon::setTestNow('2027-01-01 08:30:00')` hasil `0001/FTI/ST/I/2027`, counter 2026 tetap `7`; `test_ac2_counter_reset_pada_1_januari`. |
| AC-3 | Saat dua Admin TU memfinalisasi bersamaan (race condition), transaksi dikunci sehingga tidak ada nomor ganda. | `DB::transaction` + `lockForUpdate()` + compare-and-swap di `NomorSuratGenerator`; uji dua proses PHP bersamaan pada satu file SQLite menghasilkan `0001` dan `0002`; `test_ac3_dua_finalisasi_bersamaan_tidak_menghasilkan_nomor_ganda`. |

---

## Checklist Tugas (T-43 s.d. T-46)

- [x] **T-43 (Backend)** — Skema counter penomoran tahunan & format baku fakultas
  - `database/migrations/2026_12_11_000001_create_nomor_surat_counters_table.php` — tabel `nomor_surat_counters` dengan `unique(jenis_surat_id, tahun, scope)`
  - Backfill counter dari data lama memakai nomor urut terbesar per jenis/tahun/scope
  - `app/Models/NomorSuratCounter.php`
- [x] **T-44 (Backend)** — Generator otomatis dengan lock transaksi
  - `app/Services/NomorSuratGenerator.php` — `generate()` + `reserve()` + `incrementAtomic()`
  - `app/Helpers/NomorSuratHelper.php` — `generateNomorSurat($surat, $waktu = null)` kini mendelegasi ke service (API lama tetap kompatibel)
  - `routes/web.php` — tiga jalur final otomatis (Admin TU, Kaprodi, Dekan) membungkus reservasi & `save()` dalam `DB::transaction`
- [x] **T-45 (Backend)** — Reset urut otomatis setiap 1 Januari
  - Counter dikeluarkan per tahun; `generate()` memakai tahun dari waktu finalisasi
  - Jalur Dekan meneruskan `$waktuKeputusan` supaya tahun/bulan mengikuti waktu keputusan, bukan asumsi `now()` terpisah
- [x] **T-46 (Pengujian)** — Unit test reset & uji konkurensi anti nomor ganda
  - `tests/Feature/GenerasiNomorSuratB30Test.php` — 6 test / 20 assertion
  - `tests/Feature/Fixtures/b30_generate.php` — skrip pekerja untuk simulasi dua request bersamaan

---

## Keputusan Implementasi

1. **Counter table, bukan turunan dari baris surat.** Pendekatan lama mencari `nomor_surat` terakhir dengan `whereYear('tanggal_disetujui_final', now()->year)`. Itu tidak bisa dikunci dengan andal dan bisa bentrok saat dua transaksi membaca baris terakhir yang sama. Counter per `(jenis, tahun, scope)` membuat reset 1 Januari menjadi konsekuensi alami dari kunci tahun.
2. **`scope = ''` untuk FTI.** MySQL menganggap beberapa nilai `NULL` sebagai berbeda dalam unique index, sehingga scope fakultas memakai string kosong.
3. **`FOR UPDATE` + compare-and-swap.** MySQL mengunci baris counter. SQLite tidak mengenal `FOR UPDATE`, jadi kenaikan memakai `UPDATE ... WHERE counter = nilai_lama` yang hanya berhasil untuk satu request; yang kalah membaca ulang dan mencoba lagi. Unique key + retry menangani dua request yang simultaneously membuat baris counter pertama.
4. **API helper tidak berubah.** `generateNomorSurat($surat)` tetap dipakai blade pratinjau dan tiga route lama; parameter opsional `$waktu` hanya dipakai jalur Dekan.
5. **Nomor manual B-24 A tetap dihormati.** `NomorSuratGenerator::syncNomor()` menaikkan counter ke nomor yang dimasukkan Admin TU saat finalisasi manual, sehingga nomor otomatis berikutnya tidak mundur.
6. **Backfill migrasi.** Data produksi yang sudah bernomor tidak kehilangan urutan: counter awal diambil dari nomor terbesar per jenis/tahun/scope.

### Catatan perubahan pada yang sudah ada

| Yang lama | Perlakuan |
|---|---|
| `generateNomorSurat()` di `app/Helpers/NomorSuratHelper.php` | **Logika dipindah** ke service; tanda tangan helper tetap `(SuratPengajuan $surat, ?CarbonInterface $waktu = null)` |
| Pratinjau nomor di `resources/views/surat/detail.blade.php` | **Ditambah** `previewNomorSurat()` yang hanya membaca counter, agar membuka modal tidak menghabiskan nomor |
| Route `/admin/surat/{id}/setujui`, `/kaprodi/surat/{id}/setujui`, `/dekan/surat/{id}/setujui` | **Ditambah** `DB::transaction` around reservasi + simpan; alur status & notifikasi tidak diubah |
| Route `/admin/surat/{id}/finalisasi` (B-24 A) | **Ditambah** `syncNomor()`; validasi, format, dan PDF tidak diubah |
| `NomorSuratValidator` | **Tidak diubah** |
| Endpoint/PDF/notifikasi lain | **Tidak diubah** |

---

## Bukti Pengujian

```text
php vendor/bin/phpunit --filter=GenerasiNomorSuratB30Test --testdox
OK (6 tests, 20 assertions)

php vendor/bin/phpunit
Tests: 193, Assertions: 1320, Failures: 1 (192 passed)
```

Satu kegagalan pada suite penuh adalah `ValidasiInputDanEncodingTest` (validasi NPM anti-SQL-injection) yang sudah gagal sejak `origin/main` sebelum Sprint 3 dan tidak berkaitan dengan B-30.

> Catatan lingkungan: jalankan dengan env testing eksplisit seperti di atas. `.env` lokal memakai MySQL dan `SESSION_DRIVER=file` sehingga test tanpa env akan gagal dengan 419/QueryException. Uji konkurensi memakai dua proses PHP yang mengakses satu file SQLite sementara; file dibersihkan di `finally`.
