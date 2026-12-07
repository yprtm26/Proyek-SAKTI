# Progres B-04 — Pengelolaan Alokasi Role Akun Pengguna oleh Super Admin

> **Sprint 3 · SAKTI — Mode A · Proyek LDAP UY, Universitas YARSI**

---

## 1. User Story

> Sebagai Super Admin, saya ingin dapat mengelola dan mengalokasikan _role_ (peran) pada akun pengguna di dalam aplikasi Sakti, agar hak akses setiap pengguna dapat diatur, diubah, dan disesuaikan secara terpusat sesuai dengan kewenangan di lingkungan fakultas.

---

## 2. Acceptance Criteria

| # | Kriteria | Status |
|---|----------|--------|
| AC-1 | Super Admin dapat mengubah role pengguna pada daftar akun dan perubahan hak akses langsung aktif pada sesi berikutnya. | ✅ Selesai |
| AC-2 | Dropdown pilihan role dan tombol simpan dapat dioperasikan via keyboard dengan focus outline kontras >= 3:1. | ✅ Selesai |
| AC-3 | Sistem menolak perubahan role jika dilakukan oleh akun selain Super Admin atau jika Super Admin mencoba mencabut role dirinya sendiri. | ✅ Selesai |

---

## 3. Checklist Trello / Lembar Tugas

| ID | Tugas | Lapisan | Status |
|----|-------|---------|--------|
| T-05 | Desain tabel manajemen akun & dropdown alokasi role Super Admin | UI/UX | ✅ Selesai |
| T-06 | Buat API kelola role pengguna dengan proteksi hanya Super Admin & anti self-demote | Backend | ✅ Selesai |
| T-07 | Bangun halaman manajemen role Super Admin teraksesibel via keyboard | Front-end | ✅ Selesai |
| T-08 | Uji update role instan, penolakan non-Super Admin, & anti self-demote | Pengujian | ✅ Selesai |

---

## 4. Implementasi

### 4.1 Endpoint (`routes/web.php`)

| Method | URL | Keterangan |
|--------|-----|------------|
| `GET` | `/administrator/dashboard` | Menampilkan **seluruh akun** terdaftar, role aktif, dan 20 riwayat perubahan role terakhir. |
| `POST` | `/administrator/ubah-role/{id}` | Mengubah role akun mana pun. Whitelist: `mahasiswa`, `dosen`, `admin`, `kaprodi`, `dekan`, `administrator`. |
| `DELETE` | `/administrator/hapus-akun/{id}` | Menghapus akun selain akun sendiri (akun sendiri ditolak **403**). |

**Aturan `POST /administrator/ubah-role/{id}`:**

1. `role` wajib dan harus salah satu dari whitelist (selain itu **422**).
2. `prodi` wajib jika role baru `kaprodi` (`TI`/`PdSI`).
3. Target boleh akun mana pun, termasuk mahasiswa/dosen (bukan hanya admin/kaprodi/dekan).
4. Jika target adalah akun Super Admin sendiri dan role baru bukan `administrator` → **403** (anti self-demote).
5. Jika role sama dengan role lama → tidak ada perubahan, hanya pesan "Role tidak berubah".
6. Setiap perubahan dicatat ke tabel `role_audit_logs` **dan** `SecurityAuditLogger::logRoleChanged`.
7. Perubahan role dibaca middleware dari database, sehingga langsung berlaku pada request/sesi berikutnya.

### 4.2 Skema Audit (`role_audit_logs`)

| Kolom | Keterangan |
|-------|------------|
| `actor_id` | Super Admin yang melakukan perubahan. |
| `target_user_id` | Akun yang diubah. |
| `role_lama` | Role sebelum perubahan. |
| `role_baru` | Role setelah perubahan. |
| `ip_address` | Alamat IP pemohon. |
| `created_at` / `updated_at` | Waktu perubahan. |

### 4.3 View

| File | Perubahan |
|------|-----------|
| `resources/views/administrator/dashboard.blade.php` | Tabel **Seluruh Akun**, panel **Riwayat Perubahan Role**, notifikasi sukses/error. |
| `resources/views/administrator/partials/tabel-akun.blade.php` | Kolom role aktif + form ubah role (dropdown role & prodi) untuk setiap akun. |

**Aksesibilitas (AC-2):**
- `<select>` memiliki `<label class="sr-only">` yang terhubung via `for`/`id`.
- Fokus keyboard memakai `focus:ring-2 focus:ring-blue-700` (kontras `#1D4ED8` di atas putih > 3:1) serta fokus tombol `focus:ring-2 focus:ring-amber-700`.
- Seluruh kontrol dapat dicapai dengan Tab dan diaktifkan dengan Enter/Space.

---

## 5. Keamanan

| Mekanisme | Detail |
|-----------|--------|
| **Batas role** | Route group `middleware(['auth', 'role:administrator'])`; akun lain mendapat **403**. |
| **Anti self-demote** | Super Admin tidak dapat menurunkan role akunnya sendiri (**403**), sehingga tidak ada jalan kehilangan akses terakhir. |
| **Whitelist role** | Hanya enam role resmi yang diterima; nilai lain **422**. |
| **Audit ganda** | Jejak permanen di `role_audit_logs` + log keamanan terpusat. |
| **Anti hapus diri** | Akun yang sedang login tidak dapat menghapus dirinya sendiri. |

---

## 6. Test Otomatis (`tests/Feature/ManajemenRoleB04Test.php`)

| # | Nama Test | Membuktikan |
|---|-----------|-------------|
| 1 | `test_super_admin_dapat_mengubah_role_pengguna_lain_dan_mencatat_audit` | AC-1: role berubah + baris audit tercatat. |
| 2 | `test_super_admin_dapat_mengubah_role_kaprodi_dengan_prodi` | Role `kaprodi` menyimpan `prodi`. |
| 3 | `test_super_admin_tidak_boleh_menurunkan_role_akun_sendiri` | AC-3: self-demote **403**, tanpa audit. |
| 4 | `test_pengguna_selain_super_admin_ditolak_403` | AC-3: Admin TU tidak dapat mengubah role. |
| 5 | `test_role_di_luar_whitelist_ditolak_422` | Validasi whitelist role. |
| 6 | `test_dashboard_menampilkan_seluruh_akun_dan_kontrol_role_aksesibel` | AC-1 & AC-2: semua akun tampil, kontrol role + focus ring tersedia. |

**Hasil terakhir:** `Tests: 6 passed (25 assertions)`.

---

## 7. Verifikasi Manual

1. Login sebagai akun ber-role `administrator`.
2. Buka `/administrator/dashboard` → pastikan **seluruh akun** tampil, bukan hanya admin/kaprodi/dekan.
3. Ubah role sebuah akun mahasiswa menjadi `dosen`, klik **Ubah Role**.
4. Login sebagai akun tersebut → menu/hak akses mengikuti role baru.
5. Coba ubah role akun Super Admin sendiri menjadi `admin` → harus **403**.
6. Login sebagai Admin TU lalu kirim request ke `/administrator/ubah-role/{id}` → harus **403**.
7. Periksa tabel `role_audit_logs` dan panel **Riwayat Perubahan Role**.

---

## 8. File yang Diubah / Dibuat

| File | Status |
|------|--------|
| `routes/web.php` | ✏️ Diubah — dashboard seluruh akun, ubah role, hapus akun, audit |
| `app/Models/RoleAuditLog.php` | ➕ Dibuat baru |
| `database/migrations/2026_12_07_000001_create_role_audit_logs_table.php` | ➕ Dibuat baru |
| `resources/views/administrator/dashboard.blade.php` | ✏️ Diubah |
| `resources/views/administrator/partials/tabel-akun.blade.php` | ✏️ Diubah |
| `docs/hak-akses.md` | ✏️ Diubah — aturan role administrator |
| `tests/Feature/ManajemenRoleB04Test.php` | ➕ Dibuat baru — 6 test |
| `docs/progres-b-04.md` | ➕ Dibuat baru |
