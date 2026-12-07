# Aturan Hak Akses Menu & Endpoint

Dokumen ini adalah acuan resmi **Sprint 1 (Backend)** untuk menentukan siapa
boleh mengakses menu dan endpoint apa pada aplikasi SAKTI.

---

## 1. Daftar Role

| Role | Kode | Keterangan |
|------|------|------------|
| Mahasiswa | `mahasiswa` | Mengajukan surat, melihat & mengunduh surat miliknya |
| Dosen | `dosen` | Mengajukan surat tugas, melihat & mengunduh surat miliknya |
| Admin TU | `admin` | Memproses, menyetujui, menolak, dan memfinalisasi surat; mengelola disposisi |
| Kaprodi | `kaprodi` | Menyetujui surat tingkat prodi; melihat arsip fakultas |
| Dekan | `dekan` | Menyetujui surat tingkat fakultas; menerima disposisi |
| Administrator | `administrator` | Super admin: mengelola akun seluruh pengguna dan mengalokasikan role (B-04) |

> **Penting:** `administrator` **tidak otomatis** memiliki akses ke menu role lain.
> Aksesnya hanya untuk manajemen akun, kecuali secara eksplisit ditambahkan.

---

## 2. Aturan Umum

1. Semua endpoint selain `/login`, `/logout`, `/`, `/up`, `/storage/*`, dan
   `/surat/validasi/{token}` **wajib login** (`auth`).
2. Endpoint dengan prefix role (`/mahasiswa/*`, `/dosen/*`, `/admin/*`,
   `/kaprodi/*`, `/dekan/*`, `/administrator/*`) **wajib** memiliki role yang
   sesuai, diperiksa di sisi server oleh `RoleMiddleware` (alias `role`).
3. Role middleware dapat menerima lebih dari satu role:
   `->middleware('role:admin,kaprodi,dekan')`.
4. Selain role, beberapa endpoint menerapkan **aturan kepemilikan** (ownership):
   user hanya boleh mengakses data miliknya sendiri.
5. Jika user belum login → redirect ke `/login`.
   Jika role tidak sesuai → HTTP **403** dan percobaan dicatat di log
   (`storage/logs/laravel.log`).
6. Menu di UI hanya alat bantu. **Otorisasi tetap dilakukan di server**, bukan
   hanya dengan menyembunyikan tombol.

---

## 3. Matriks Menu per Role

| Menu | mahasiswa | dosen | admin | kaprodi | dekan | administrator |
|------|:---------:|:-----:|:-----:|:-------:|:-----:|:-------------:|
| Dashboard | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Notifikasi | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Panduan & Sumber Daya | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Profil / Edit Profil | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Pengajuan Surat | ✅ | ✅ | — | — | — | — |
| Log / Riwayat Surat | ✅ | ✅ | ✅ | ✅ | ✅ | — |
| Proses & Finalisasi Surat | — | — | ✅ | — | — | — |
| Persetujuan Kaprodi | — | — | — | ✅ | — | — |
| Persetujuan Dekan | — | — | — | — | ✅ | — |
| Arsip Fakultas | — | — | — | ✅ | — | — |
| Disposisi (surat masuk) | — | ✅ | ✅ | ✅ | ✅ | — |
| Export Excel | — | — | ✅ | — | — | — |
| Manajemen Akun | — | — | — | — | — | ✅ |

> Menu Disposisi hanya muncul untuk role yang terlibat. Admin membuat disposisi,
> Dekan/Dosen/Kaprodi menerima atau meneruskan disposisi.

---

## 4. Matriks Endpoint per Role

### 4.1 Publik (tanpa login)

| Method | Endpoint | Keterangan |
|--------|----------|------------|
| GET | `/` | Redirect ke login |
| GET | `/login` | Form login |
| POST | `/login` | Proses login (LDAP + fallback DB) |
| POST | `/logout` | Logout |
| GET | `/surat/validasi/{token}` | Validasi keaslian surat via QR (publik) |
| GET | `/up` | Health check |

### 4.2 Semua Role (login)

| Method | Endpoint | Aturan tambahan |
|--------|----------|-----------------|
| GET | `/notifikasi` | Hanya notifikasi milik user |
| POST | `/notifikasi/read-all` | Hanya notifikasi milik user |
| GET | `/profile` | Data user sendiri |
| GET | `/profile/edit` | Data user sendiri |
| POST | `/profile/update` | Field yang boleh diubah dibatasi per role |
| GET | `/sumberdaya` | Filter: `role = null` atau `role = role user` |
| GET | `/sumberdaya/download/{id}` | File ber-role hanya untuk role tersebut |
| GET | `/disposisi` | Admin & Dekan: semua; lainnya: hanya yang terkait |
| GET | `/disposisi/{id}` | Admin & Dekan: semua; lainnya: hanya pengirim/penerima |
| POST | `/disposisi/{id}/terima` | Hanya penerima (bukan admin) |
| POST | `/disposisi/{id}/lempar` | Hanya penerima (bukan admin) |
| POST | `/disposisi/{id}/kirim-admin` | Hanya penerima |
| POST | `/disposisi/{id}/upload-file` | Hanya admin penerima |

> Catatan: `/mahasiswa/surat/{id}/pdf` dan `/dosen/surat/{id}/pdf` berada di
> grup `auth` karena dipakai juga oleh staf. Otorisasinya dilakukan di dalam
> handler: **pemilik surat** atau **admin/kaprodi/dekan**.

### 4.2.1 Pengusul — Mahasiswa & Dosen (`role:mahasiswa,dosen`)

| Method | Endpoint | Aturan tambahan |
|--------|----------|-----------------|
| GET | `/api/template-surat` | Hanya template `aktif`; pengusul hanya boleh melihat template milik role-nya sendiri. Filter `target_user` ke role lain ditolak **403**. Filter `target_user` selain `mahasiswa`/`dosen` ditolak **422**. |
| DELETE | `/surat/{id}/draf` | Hanya pemilik draf (`mahasiswa`/`dosen`) dan hanya status `draf`. Akses lintas akun ditolak **403**; status non-draf ditolak **422**. |
| GET | `/riwayat-surat` | Daftar riwayat pengajuan khusus akun `mahasiswa`/`dosen` yang sedang login. |
| GET | `/api/riwayat-surat` | Endpoint JSON daftar riwayat pengajuan khusus akun `mahasiswa`/`dosen` yang sedang login. |
| GET | `/surat/{id}/pratinjau` | Pratinjau HTML terformat; pengusul hanya untuk surat miliknya (**403** jika akun lain), staf (`admin`/`kaprodi`/`dekan`) mendapat **404** untuk draf atau ID tidak ada. |

> Endpoint ini khusus halaman pengusul. Staf yang perlu melihat seluruh template
> memakai halaman `/admin/template-surat`.

### 4.3 Mahasiswa (`role:mahasiswa`)

| Method | Endpoint |
|--------|----------|
| GET | `/mahasiswa/dashboard` |
| GET | `/mahasiswa/surat` |
| GET | `/mahasiswa/surat/ajukan/{id}` |
| POST | `/mahasiswa/surat/ajukan/{id}` |
| GET | `/mahasiswa/surat/{id}` (hanya milik sendiri) |
| POST | `/mahasiswa/surat/{id}/batal` (hanya milik sendiri) |
| GET | `/mahasiswa/surat/{id}/pdf` (pemilik atau staf) |

### 4.4 Dosen (`role:dosen`)

| Method | Endpoint |
|--------|----------|
| GET | `/dosen/dashboard` |
| GET | `/dosen/surat` |
| GET | `/dosen/surat/ajukan/{id}` |
| POST | `/dosen/surat/ajukan/{id}` |
| GET | `/dosen/surat/{id}` (hanya milik sendiri) |
| POST | `/dosen/surat/{id}/batal` (hanya milik sendiri) |
| GET | `/dosen/surat/{id}/pdf` (pemilik atau staf) |

### 4.5 Admin TU (`role:admin`)

| Method | Endpoint |
|--------|----------|
| GET | `/admin/dashboard` |
| GET | `/admin/dashboard-dosen` |
| GET | `/admin/surat` |
| GET | `/admin/surat/{id}` |
| POST | `/admin/surat/{id}/setujui` |
| POST | `/admin/surat/{id}/verifikasi` |
| POST | `/admin/surat/{id}/revisi` |
| POST | `/admin/surat/{id}/tolak` |
| POST | `/admin/surat/{id}/validasi-nomor` |
| POST | `/admin/surat/{id}/generate-pdf` |
| POST | `/admin/surat/{id}/finalisasi` |
| GET | `/admin/surat/export/excel` |
| GET | `/admin/disposisi` |
| GET | `/admin/disposisi/create` |
| POST | `/admin/disposisi` |
| GET | `/admin/disposisi/export/excel` |
| POST | `/admin/disposisi/{id}/selesai` |

### 4.6 Kaprodi (`role:kaprodi`)

| Method | Endpoint | Aturan tambahan |
|--------|----------|-----------------|
| GET | `/kaprodi/dashboard` | Antrean surat milik prodi Kaprodi dengan status `diverifikasi_tu` (khusus pengusul dosen) atau `menunggu_kaprodi`, dan template beralur `kaprodi`. |
| GET | `/kaprodi/surat` | Log surat prodi sendiri (`disetujui_final`, `disetujui_kaprodi`, `ditolak`). |
| GET | `/kaprodi/surat/{id}` | Hanya surat prodi sendiri; akses lintas prodi ditolak **403**. |
| POST | `/kaprodi/surat/{id}/setujui` | Hanya prodi sendiri (**403** jika lintas prodi). Surat tugas dosen (status `diverifikasi_tu`/`menunggu_kaprodi`) disetujui menjadi `disetujui_kaprodi`. |
| POST | `/kaprodi/surat/{id}/tolak` | Hanya prodi sendiri (**403** jika lintas prodi). `alasan_tolak` **wajib** (minimal 5 karakter), disimpan pada surat. |
| GET | `/kaprodi/arsip-fakultas` | Arsip surat fakultas prodi sendiri (read-only). |
| GET | `/kaprodi/arsip-fakultas/{id}` | Arsip surat fakultas prodi sendiri (read-only). |

### 4.7 Dekan (`role:dekan`)

| Method | Endpoint |
|--------|----------|
| GET | `/dekan/dashboard` |
| GET | `/dekan/dashboard-dosen` |
| GET | `/dekan/surat` |
| GET | `/dekan/surat/{id}` |
| POST | `/dekan/surat/{id}/setujui` (mencatat timestamp & keputusan akhir Dekan; mahasiswa langsung terbit nomor & PDF final) |
| POST | `/dekan/surat/{id}/tolak` (`alasan_tolak` **wajib** minimal 5 karakter, mencatat timestamp & keputusan akhir Dekan) |

### 4.8 Administrator (`role:administrator`)

| Method | Endpoint | Aturan tambahan |
|--------|----------|-----------------|
| GET | `/administrator/dashboard` | Menampilkan seluruh akun terdaftar, role aktif, dan riwayat perubahan role. |
| GET | `/administrator/tambah-akun` | Form tambah akun. |
| POST | `/administrator/simpan-akun` | Membuat akun baru. |
| POST | `/administrator/ubah-role/{id}` | Mengubah role akun mana pun. Role yang diizinkan: `mahasiswa`, `dosen`, `admin`, `kaprodi`, `dekan`, `administrator`. Perubahan langsung berlaku. Super Admin tidak boleh menurunkan role akunnya sendiri (**403**). Dicatat pada `role_audit_logs` dan log keamanan. |
| DELETE | `/administrator/hapus-akun/{id}` | Menghapus akun selain akun sendiri (**403** untuk akun sendiri). |

---

## 5. Implementasi Middleware

Middleware: `app/Http/Middleware/RoleMiddleware.php`
Alias: `role` (didaftarkan di `bootstrap/app.php`)

Contoh pemakaian:

```php
// Satu role
Route::middleware('role:admin')->group(function () {
    // ...
});

// Beberapa role
Route::middleware('role:admin,kaprodi,dekan')->group(function () {
    // ...
});
```

Perilaku middleware:

| Kondisi | Respons |
|---------|---------|
| Belum login (HTML) | Redirect ke `/login` |
| Belum login (JSON) | `401 Unauthorized` |
| Role tidak sesuai (HTML) | `403 Forbidden` |
| Role tidak sesuai (JSON) | `403 Forbidden` + pesan JSON |
| Role sesuai | Lanjut ke handler |

Setiap penolakan akses dicatat sebagai `warning` pada log aplikasi agar mudah
diaudit.

---

## 6. Aturan Kepemilikan (Ownership)

| Objek | Aturan |
|-------|--------|
| Surat Pengajuan | Mahasiswa/Dosen hanya boleh melihat, membatalkan, dan mengunduh surat miliknya |
| PDF Surat | Pemilik surat atau `admin`/`kaprodi`/`dekan` |
| Disposisi | `admin` & `dekan` boleh melihat semua; role lain hanya disposisi yang dikirim/diterima |
| Sumber Daya | File dengan `role` hanya dapat diunduh role tersebut; `role = null` untuk semua |
| Profil | User hanya dapat mengubah profilnya sendiri; field yang dapat diubah dibatasi per role |
| Alokasi Role | Hanya `administrator`; akun sendiri tidak boleh diturunkan role-nya (**403**) |
| Surat Kaprodi | Kaprodi hanya boleh melihat/menyetujui/menolak surat prodi sendiri; lintas prodi **403** |

---

## 7. Catatan Pengembangan

- Jangan menambahkan endpoint baru dengan hanya `auth` jika seharusnya khusus
  role tertentu. Gunakan selalu `role:<role>`.
- Jika endpoint harus diakses banyak role, sebutkan semuanya secara eksplisit.
- Untuk endpoint yang memakai aturan kepemilikan, tetap lakukan pengecekan di
  handler (contoh: `$surat->user_id !== Auth::id()`).
- Perubahan aturan hak akses wajib disertai pembaruan dokumen ini dan test
  pada `tests/Feature/HakAksesRoleTest.php`.
