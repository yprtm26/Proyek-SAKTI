<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Surat;
use App\Models\Disposisi;
use App\Models\User;
use Carbon\Carbon;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TemplateSuratController;
use App\Services\NomorSuratGenerator;
use App\Services\NomorSuratValidator;
use App\Services\SecurityAuditLogger;
use App\Services\SuratPdfService;
use App\Models\JenisSurat;
use App\Models\Semester;
use App\Models\SuratPengajuan;
use App\Models\SumberDaya;
use App\Models\RoleAuditLog;
use App\Support\DateRange;
use App\Support\DynamicSuratValidator;
use App\Support\LocationFields;
use App\Support\MasterData;
use App\Support\SuratPersonelSync;
use App\Support\SuratPreview;
use App\Support\TextNormalizer;
use App\Support\TimeRange;
use App\Exports\SuratPengajuanExport;
use App\Exports\DisposisiExport;
use Maatwebsite\Excel\Facades\Excel;

/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| ROUTE UJI KENDALA SISTEM & PENANGANAN ERROR TERPUSAT (TESTING ONLY)
|--------------------------------------------------------------------------
*/
if (app()->environment('local', 'testing')) {
    Route::get('/_test/trigger-error', function () {
        // Di local, hanya administrator yang boleh memicu simulasi ini.
        // Di testing, route dipakai oleh automated test.
        if (app()->environment('local') && ! (Auth::check() && Auth::user()->role === 'administrator')) {
            abort(404);
        }

        throw new \RuntimeException('Simulasi galat internal basis data untuk pengujian error handling.');
    });
}

/*
|--------------------------------------------------------------------------
| VALIDASI SURAT (PUBLIK - QR CODE)
|--------------------------------------------------------------------------
*/
Route::get('/surat/validasi/{token}', function ($token) {

    $surat = \App\Models\SuratPengajuan::with(['user','jenisSurat'])
        ->where('qr_token', $token)
        ->where('status', 'disetujui_final')
        ->first();

    if (! $surat) {
        return response()->view('surat.tidak-valid', [], 404);
    }

    return view('surat.validasi', compact('surat'));
});

/*
|--------------------------------------------------------------------------
| SEMUA ROUTE WAJIB LOGIN
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

/*
|--------------------------------------------------------------------------
| API PROFIL PENGUSUL (B-02)
|--------------------------------------------------------------------------
*/
Route::get('/api/profil-pengusul', function () {
    $user = Auth::user();
    return response()->json([
        'status' => 'success',
        'data' => [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'prodi' => $user->prodi,
            'nama_prodi' => namaProdi($user->prodi),
            'npm' => $user->npm,
            'nidn' => $user->nidn,
            'telephonenumber' => $user->telephonenumber,
        ],
    ]);
})->name('api.profil-pengusul');

Route::get('/api/me', function () {
    return redirect()->route('api.profil-pengusul');
});

/*
|--------------------------------------------------------------------------
| B-13 A: SIMPAN PENGAJUAN SEBAGAI DRAF (ISIAN PARSIAL)
|--------------------------------------------------------------------------
| Draft boleh disimpan dengan field yang belum lengkap, tetapi:
|  - template surat wajib dipilih (validasi ditolak bila tidak ada),
|  - identitas pengusul tetap dikunci dari akun yang login,
|  - status langsung 'draf' sehingga tidak masuk antrean Admin TU
|    dan tidak memicu notifikasi ke admin.
*/
Route::post('/surat/draf', function (Request $request) {

    $user = Auth::user();
    $targetUser = $user->role === 'dosen' ? 'dosen' : 'mahasiswa';

    $validasi = $request->validate([
        'jenis_surat_id' => ['required', 'integer'],
    ], [
        'jenis_surat_id.required' => 'Template surat belum dipilih. Silakan pilih jenis surat terlebih dahulu.',
    ]);

    // B-06/B-13 A: tolak template nonaktif / bukan milik role pengusul.
    $jenisSurat = JenisSurat::aktif()
        ->untukPengguna($targetUser)
        ->find($validasi['jenis_surat_id']);

    if (! $jenisSurat) {
        return back()->withInput()->withErrors([
            'jenis_surat_id' => 'Template surat tidak valid atau tidak aktif untuk akun Anda.',
        ]);
    }

    if ($jenisSurat->isManualTemplate()) {
        $pesan = 'Template ini diisi manual oleh mahasiswa dan dicetak langsung, tidak disimpan sebagai draf.';
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $pesan,
            ], 422);
        }

        return back()->withErrors(['jenis_surat_id' => $pesan]);
    }

    // Hanya field yang dikenal template (plus field form lama) yang disimpan.
    $fieldDiizinkan = array_values(array_unique(array_merge(
        (array) ($jenisSurat->fields ?? []),
        ['nama_tempat', 'kota', 'mahasiswa', 'anggota', 'anggota_tim', 'personel', 'label_lampiran']
    )));

    // B-02: identitas pengusul tidak boleh dipercaya dari request.
    $identitasTerkunci = [
        'nama'            => $user->name,
        'nama_dosen'      => $user->name,
        'nama_ditugaskan' => $user->name,
        'npm'             => $user->npm,
        'nidn'            => $user->nidn,
        'no_nip'          => $user->nidn,
        'prodi'           => $user->prodi,
    ];

    $dataDraf = [];

    foreach ($fieldDiizinkan as $field) {
        if (! $request->exists($field)) {
            continue;
        }

        $nilai = $request->input($field);

        if (is_array($nilai)) {
            $nilai = array_map(function ($item) {
                if (is_array($item)) {
                    return array_map(fn ($v) => is_scalar($v)
                        ? mb_substr(strip_tags((string) $v), 0, 500)
                        : null, $item);
                }

                return is_scalar($item) ? mb_substr(strip_tags((string) $item), 0, 500) : null;
            }, $nilai);
        } else {
            $nilai = mb_substr(strip_tags((string) $nilai), 0, 500);
        }

        $dataDraf[$field] = array_key_exists($field, $identitasTerkunci)
            ? $identitasTerkunci[$field]
            : $nilai;
    }

    // Pastikan identitas pengusul ikut tersimpan walau tidak dikirim form.
    foreach ($identitasTerkunci as $field => $nilai) {
        if (in_array($field, $fieldDiizinkan, true)) {
            $dataDraf[$field] = $nilai;
        }
    }

    $dataDraf = TextNormalizer::normalizeData($dataDraf);
    $kolomLokasi = LocationFields::columns($dataDraf);

    $draf = SuratPengajuan::create([
        'user_id'        => Auth::id(),
        'jenis_surat_id' => $jenisSurat->id,
        'data'           => $dataDraf,
        'nama_tempat'    => $kolomLokasi['nama_tempat'],
        'kota'           => $kolomLokasi['kota'],
        'status'         => 'draf',
    ]);

    if ($request->has('personel') && is_array($request->input('personel'))) {
        SuratPersonelSync::syncToSurat($draf, $request->input('personel'));
    }

    if ($request->expectsJson()) {
        return response()->json([
            'status'  => 'success',
            'message' => 'Draf berhasil disimpan.',
            'data'    => ['id' => $draf->id, 'status' => $draf->status],
        ], 201);
    }

    return back()->with('success', 'Draf berhasil disimpan. Anda dapat melanjutkan pengisian nanti.');
})->middleware('role:mahasiswa,dosen')->name('surat.draf.store');

/*
|--------------------------------------------------------------------------
| B-14: PENGHAPUSAN PERMANEN DRAF PENGAJUAN SURAT
|--------------------------------------------------------------------------
| Hanya pemilik draf yang dapat menghapus, dan hanya surat berstatus 'draf'
| yang diizinkan dihapus permanen. Surat yang sudah diajukan ditolak 422.
*/
$hapusDrafHandler = function (Request $request, $id) {
    $surat = SuratPengajuan::findOrFail($id);

    if ((int) $surat->user_id !== (int) Auth::id()) {
        abort(403, 'Anda tidak memiliki akses untuk menghapus draf milik akun lain.');
    }

    if ($surat->status !== 'draf') {
        $pesan = 'Surat yang sudah diajukan atau bukan berstatus Draf tidak dapat dihapus.';
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $pesan,
            ], 422);
        }

        return back()->withErrors(['hapus_draf' => $pesan])->with('error', $pesan);
    }

    $surat->delete();

    if ($request->expectsJson()) {
        return response()->json([
            'status' => 'success',
            'message' => 'Draf pengajuan surat berhasil dihapus permanen.',
        ]);
    }

    $redirectUrl = Auth::user()->role === 'dosen' ? '/dosen/surat' : '/mahasiswa/surat';

    return redirect($redirectUrl)
        ->with('success', 'Draf pengajuan surat berhasil dihapus permanen.');
};

Route::delete('/surat/{id}/draf', $hapusDrafHandler)
    ->middleware('role:mahasiswa,dosen')
    ->name('surat.draf.destroy');

/*
|--------------------------------------------------------------------------
| B-27: ENDPOINT TERPADU RIWAYAT PENGAJUAN SURAT PENGUSUL
|--------------------------------------------------------------------------
*/
Route::get('/riwayat-surat', function (Request $request) {
    $user = Auth::user();
    $baseQuery = SuratPengajuan::where('user_id', $user->id);
    $totalSemuaSurat = (clone $baseQuery)->count();

    $query = SuratPengajuan::with('jenisSurat')->where('user_id', $user->id);
    if ($request->status) {
        $query->where('status', $request->status);
    }

    $suratList = $query->orderBy('created_at', 'desc')->get();
    $view = $user->role === 'dosen' ? 'dosen.surat.log' : 'mahasiswa.surat.log';

    return view($view, compact('suratList', 'totalSemuaSurat'));
})->middleware('role:mahasiswa,dosen')->name('surat.riwayat');

Route::get('/api/riwayat-surat', function (Request $request) {
    $user = Auth::user();
    $query = SuratPengajuan::with('jenisSurat')->where('user_id', $user->id);

    if ($request->status) {
        $query->where('status', $request->status);
    }

    $items = $query->orderBy('created_at', 'desc')->get()->map(function (SuratPengajuan $surat) use ($user) {
        $statusLabel = $user->role === 'dosen'
            ? statusDosen($surat->status)
            : statusMahasiswa($surat->status);

        return [
            'id' => $surat->id,
            'nomor_surat' => $surat->nomor_surat,
            'jenis_surat' => $surat->jenisSurat?->nama,
            'status' => $surat->status,
            'status_label' => $statusLabel,
            'tahap' => statusTahap((string) $surat->status),
            'alur' => $surat->jenisSurat?->alur ?? [],
            'catatan_revisi' => $surat->catatan_revisi,
            'alasan_tolak' => $surat->alasan_tolak,
            'tanggal' => $surat->created_at?->format('d/m/Y H:i'),
            // B-25: penanda perubahan untuk polling status (tanpa refresh manual).
            'updated_at' => $surat->updated_at?->toIso8601String(),
            // B-29: tautan unduh hanya tersedia untuk surat yang sudah selesai.
            'unduh_url' => $surat->status === 'disetujui_final'
                ? '/surat/' . $surat->id . '/unduh-pdf'
                : null,
        ];
    });

    return response()->json([
        'status' => 'success',
        'data' => $items,
    ]);
})->middleware('role:mahasiswa,dosen')->name('api.surat.riwayat');

/*
|--------------------------------------------------------------------------
| B-28: PRATINJAU (PREVIEW) DOKUMEN SURAT TERFORMAT
|--------------------------------------------------------------------------
*/
Route::get('/surat/{id}/pratinjau', function (Request $request, $id) {
    $surat = SuratPreview::authorizeAndFind($id, Auth::user());

    if ($request->boolean('fragment') || $request->ajax()) {
        return view('surat.partials.pratinjau-content', compact('surat'));
    }

    return view('surat.pratinjau', compact('surat'));
})->middleware('role:mahasiswa,dosen,admin,kaprodi,dekan')->name('surat.pratinjau');

/*
|--------------------------------------------------------------------------
| B-29: UNDUH PDF RESMI UNTUK SURAT BERSTATUS SELESAI (PENGUSUL)
|--------------------------------------------------------------------------
| Endpoint ini ditambahkan tanpa mengubah endpoint PDF lama
| (/mahasiswa/surat/{id}/pdf dan /dosen/surat/{id}/pdf) yang tetap dipakai
| untuk pratinjau/cetak ulang oleh pengusul maupun staf.
*/
Route::get('/surat/{id}/unduh-pdf', function ($id, SuratPdfService $pdfService) {
    $surat = SuratPengajuan::with(['user', 'jenisSurat'])->findOrFail($id);

    // AC-3: hanya pemilik surat yang boleh mengunduh berkas resmi.
    if ($surat->user_id !== Auth::id()) {
        abort(403, 'ANDA TIDAK MEMILIKI AKSES KE SURAT INI');
    }

    if ($surat->status !== 'disetujui_final') {
        abort(403, 'PDF resmi hanya dapat diunduh untuk surat yang sudah selesai.');
    }

    // Memakai berkas final hasil B-24 B bila ada; generate hanya sebagai fallback.
    $bytes = $pdfService->getOrGenerateBytes($surat);

    return response()->streamDownload(
        function () use ($bytes) {
            echo $bytes;
        },
        $pdfService->downloadFilename($surat),
        ['Content-Type' => 'application/pdf']
    );
})->middleware('role:mahasiswa,dosen')->name('surat.unduh-pdf');

/*
|--------------------------------------------------------------------------
| B-10 B: ENDPOINT SIMPAN BULK & AMBIL DAFTAR ANGGOTA KEGIATAN
|--------------------------------------------------------------------------
*/
Route::get('/surat/{id}/personel', function ($id) {
    $surat = SuratPengajuan::with('personel')->findOrFail($id);

    if ($surat->user_id !== Auth::id()) {
        abort(403, 'Anda tidak memiliki akses ke daftar anggota surat milik akun lain.');
    }

    return response()->json([
        'status' => 'success',
        'data' => SuratPersonelSync::readFromSurat($surat),
    ]);
})->middleware(['auth', 'role:mahasiswa,dosen'])->name('surat.personel.index');

Route::post('/surat/{id}/personel', function (Request $request, $id) {
    $surat = SuratPengajuan::findOrFail($id);

    if ($surat->user_id !== Auth::id()) {
        abort(403, 'Anda tidak memiliki akses untuk mengubah anggota surat milik akun lain.');
    }

    if (! in_array($surat->status, ['draf', 'menunggu'], true)) {
        return response()->json([
            'status' => 'error',
            'message' => 'Daftar anggota hanya dapat diubah saat surat berstatus draf atau menunggu.',
        ], 422);
    }

    $rows = SuratPersonelSync::validateRows($request, true);
    SuratPersonelSync::syncToSurat($surat, $rows);

    if ($request->expectsJson()) {
        return response()->json([
            'status' => 'success',
            'message' => 'Daftar anggota kegiatan berhasil disimpan.',
            'data' => SuratPersonelSync::readFromSurat($surat->fresh()),
        ]);
    }

    return back()->with('success', 'Daftar anggota kegiatan berhasil disimpan.');
})->middleware(['auth', 'role:mahasiswa,dosen'])->name('surat.personel.bulk');

/*

| Semua endpoint hanya mengembalikan data master yang aktif sehingga
| dropdown tidak pernah menampilkan pilihan yang tidak valid.
*/

Route::get('/api/master/prodi', function (Request $request) {
    $q = $request->query('q');
    $limit = $request->query('limit', 50);

    return response()->json([
        'status' => 'success',
        'data' => MasterData::prodiOptions(
            is_string($q) ? $q : null,
            is_numeric($limit) ? (int) $limit : 50
        ),
    ]);
})->name('api.master.prodi');

Route::get('/api/master/semester', function (Request $request) {
    $q = $request->query('q');
    $jenis = $request->query('jenis');
    $limit = $request->query('limit', 50);

    return response()->json([
        'status' => 'success',
        'data' => MasterData::semesterOptions(
            is_string($q) ? $q : null,
            is_string($jenis) ? $jenis : null,
            is_numeric($limit) ? (int) $limit : 50
        ),
    ]);
})->name('api.master.semester');

Route::get('/api/master/dosen', function (Request $request) {
    $q = $request->query('q');
    $prodi = $request->query('prodi');
    $limit = $request->query('limit', 100);

    return response()->json([
        'status' => 'success',
        'data' => MasterData::dosenOptions(
            is_string($q) ? $q : null,
            is_string($prodi) ? $prodi : null,
            is_numeric($limit) ? (int) $limit : 100
        ),
    ]);
})->name('api.master.dosen');

/**
 * Validasi cepat ID master sebelum/ketika form dikirim.
 * Mengembalikan 422 bila ada ID yang tidak terdaftar di database.
 */
Route::match(['get', 'post'], '/api/master/validasi', function (Request $request) {
    $input = collect($request->only(['prodi_id', 'semester_id', 'dosen_id']))
        ->filter(fn ($value) => filled($value));

    if ($input->isEmpty()) {
        return response()->json([
            'status' => 'error',
            'message' => 'Tidak ada ID master yang dikirim.',
            'errors' => [],
        ], 422);
    }

    $rules = [];
    foreach ($input->keys() as $key) {
        $rules[$key] = match ($key) {
            'prodi_id' => MasterData::prodiRules(true),
            'semester_id' => MasterData::semesterRules(true),
            'dosen_id' => MasterData::dosenRules(true),
        };
    }

    $validator = Validator::make($input->all(), $rules);

    if ($validator->fails()) {
        return response()->json([
            'status' => 'error',
            'message' => 'Data master tidak valid.',
            'errors' => $validator->errors(),
        ], 422);
    }

    return response()->json([
        'status' => 'success',
        'message' => 'Data master valid.',
        'data' => $input->all(),
    ]);
})->name('api.master.validasi');


/*
|--------------------------------------------------------------------------
| API DAFTAR TEMPLATE SURAT AKTIF (B-06)
|--------------------------------------------------------------------------
*/
Route::get('/api/template-surat', [TemplateSuratController::class, 'index'])
    ->middleware('role:mahasiswa,dosen')
    ->name('api.template-surat.index');

// MANUAL BOOK
Route::get('/sumberdaya', function () {

        $user = Auth::user();

        $data = \App\Models\SumberDaya::where(function($q) use ($user) {
            $q->whereNull('role') // semua boleh
            ->orWhere('role', $user->role);
        })->latest()->get();

        return view('sumberdaya.index', compact('data'));

    })->name('sumberdaya.index');

Route::get('/sumberdaya/download/{id}', function ($id) {
    $file = SumberDaya::findOrFail($id);

    // File dengan role tertentu hanya boleh diunduh oleh role tersebut.
    if ($file->role !== null && $file->role !== Auth::user()->role) {
        abort(403, 'ANDA TIDAK MEMILIKI AKSES KE FILE INI');
    }

    return response()->download(
        storage_path('app/public/' . $file->file_path)
    );
});

// DISPOSISI
// Catatan: route detail disposisi didefinisikan sekali di bagian
// "DISPOSISI — SEMUA ROLE" di bawah. Definisi duplikat di sini dihapus
// agar aturan hak akses tidak saling menimpa (route terakhir yang menang).

//----------------DOSEN---------------------
Route::get('/dosen/surat/{id}/pdf', function ($id) {

            $surat = SuratPengajuan::with(['user','jenisSurat'])
                ->where('id', $id)
                ->where('status', 'disetujui_final')
                ->firstOrFail();

            // Endpoint ini khusus surat milik dosen.
            if ($surat->user->role !== 'dosen') {
                abort(404);
            }

            /** @var User $user */
            $user = Auth::user();

            // Pemilik surat atau staf (admin/kaprodi/dekan) boleh mengunduh.
            if (! $user->isStaffSurat() && $surat->user_id !== $user->id) {
                abort(403, 'ANDA TIDAK MEMILIKI AKSES KE SURAT INI');
            }

            $view = 'pdf.dosen.' . $surat->jenisSurat->slug;

            if (!view()->exists($view)) {
                abort(404, 'Template PDF belum tersedia');
            }

            // QR URL (AMAN TANPA EXTENSION PHP)
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data='
                . urlencode(url('/surat/validasi/'.$surat->qr_token));

            $pdf = Pdf::loadView($view, compact('surat','qrUrl'))
                ->setPaper('A4', 'portrait');

            return $pdf->download(
                str_replace(' ', '-', $surat->jenisSurat->nama)
                . '-' . $surat->user->nidn . '.pdf'
            );
        });

//--------------MAHASISWA-------------
Route::get('/mahasiswa/surat/{id}/pdf', function ($id) {

            $surat = SuratPengajuan::with(['user','jenisSurat'])
                ->where('id', $id)
                ->where('status', 'disetujui_final')
                ->firstOrFail();

            // Endpoint ini khusus surat milik mahasiswa.
            if ($surat->user->role !== 'mahasiswa') {
                abort(404);
            }

            /** @var User $user */
            $user = Auth::user();

            // Pemilik surat atau staf (admin/kaprodi/dekan) boleh mengunduh.
            if (! $user->isStaffSurat() && $surat->user_id !== $user->id) {
                abort(403, 'ANDA TIDAK MEMILIKI AKSES KE SURAT INI');
            }

            // KHUSUS MAGANG
            if ($surat->jenisSurat->slug === 'surat-permohonan-magang') {
                $view = 'pdf.magang.' . $surat->data['tipe_magang'];
            } else {
                $view = 'pdf.' . $surat->jenisSurat->slug; // selain magang
            }

            if (!view()->exists($view)) {
                abort(404, 'Template PDF belum tersedia');
            }

            // QR URL
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data='
                . urlencode(url('/surat/validasi/'.$surat->qr_token));

            $pdf = Pdf::loadView($view, compact('surat','qrUrl'))
                ->setPaper('A4', 'portrait');

            return $pdf->download(
                str_replace(' ', '-', $surat->jenisSurat->nama)
                . '-' . $surat->user->npm . '.pdf'
            );
        });

/*
|--------------------------------------------------------------------------
| NOTIFIKASI — SEMUA ROLE
|--------------------------------------------------------------------------
*/
Route::get('/notifikasi', function () {

    $notifications = \App\Models\Notification::where('user_id', Auth::id())
        ->orderBy('created_at', 'desc')
        ->paginate(15); //

    return view('notifikasi.index', compact('notifications'));
});

/*
|--------------------------------------------------------------------------
| NOTIFIKASI — TANDAI SEMUA DIBACA
|--------------------------------------------------------------------------
*/
Route::post('/notifikasi/read-all', function () {

    \App\Models\Notification::where('user_id', Auth::id())
        ->where('is_read', false)
        ->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

    return back()->with('success', 'Semua notifikasi telah dibaca');
});


        /*
|--------------------------------------------------------------------------
| DOSEN
|-------------------------------------------------------------------------- --BARU--
*/
    Route::middleware('role:dosen')->group(function () use ($hapusDrafHandler) {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD DOSEN
        |--------------------------------------------------------------------------
        */
        Route::get('/dosen/dashboard', function (Request $request) {

            $search = $request->query('search');
            $indeksKegiatan = $request->query('indeks_kegiatan');

            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('dosen')
                ->when($indeksKegiatan, function ($q, $indeksKegiatan) {
                    $q->where('indeks_kegiatan', $indeksKegiatan);
                })
                ->cari($search)
                ->orderBy('nama')
                ->get();

            // B-25: ringkasan status terakhir milik dosen yang dipantau secara berkala.
            $suratRingkas = SuratPengajuan::with('jenisSurat')
                ->where('user_id', Auth::id())
                ->latest()
                ->limit(5)
                ->get();

            return view('dosen.dashboard', compact('jenisSurat', 'search', 'indeksKegiatan', 'suratRingkas'));
        });

        /*
        |--------------------------------------------------------------------------
        | FORM AJUKAN SURAT DOSEN
        |--------------------------------------------------------------------------
        */
        Route::get('/dosen/surat/ajukan/{id}', function ($id) {

            // B-06: template nonaktif / milik role lain tidak boleh dipakai.
            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('dosen')
                ->findOrFail($id);

            // Form khusus tetap dipakai jika tersedia.
            $view = 'dosen.surat.form.' . $jenisSurat->slug;

            if (view()->exists($view)) {
                return view($view, compact('jenisSurat'));
            }

            // Fallback: render form dari field dinamis template.
            return view('surat.form-dinamis', [
                'jenisSurat' => $jenisSurat,
                'targetUser' => 'dosen',
                'action' => url('/dosen/surat/ajukan/' . $jenisSurat->id),
                'kembaliUrl' => url('/dosen/dashboard'),
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | SIMPAN PENGAJUAN SURAT DOSEN
        |--------------------------------------------------------------------------
        */
        Route::post('/dosen/surat/ajukan/{id}', function (Request $request, $id) {

            // tolak pengajuan ke template nonaktif / milik role lain.
            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('dosen')
                ->findOrFail($id);

            // VALIDASI DINAMIS & ALLOWLIST (MODE A + B-08 + B-09 + B-10 A)
            $lockedIdentityFields = ['nama_dosen', 'nama_ditugaskan', 'no_nip', 'prodi'];
            $fields = (array) ($jenisSurat->fields ?? []);

            $validated = DynamicSuratValidator::validate($request, $jenisSurat, $lockedIdentityFields);

            $personelRows = null;
            if (SuratPersonelSync::shouldValidate($request, $fields)) {
                $personelRows = SuratPersonelSync::validateRows($request, true);
            }

            // B-02: Kunci identitas utama agar tidak bisa dimanipulasi dari request
            if (in_array('nama_dosen', $fields, true)) {
                $validated['nama_dosen'] = Auth::user()->name;
            }
            if (in_array('nama_ditugaskan', $fields, true)) {
                $validated['nama_ditugaskan'] = Auth::user()->name;
            }
            if (in_array('no_nip', $fields, true)) {
                $validated['no_nip'] = Auth::user()->nidn;
            }
            if (in_array('prodi', $fields, true) && ! array_key_exists('prodi_id', $validated)) {
                $validated['prodi'] = Auth::user()->prodi;
            }

            // simpan label master agar dokumen tetap terbaca.
            if (array_key_exists('prodi_id', $validated)) {
                $prodi = MasterData::findProdi($validated['prodi_id']);
                if ($prodi) {
                    $validated['prodi_id'] = $prodi->id;
                    $validated['prodi'] = $prodi->kode;
                    $validated['prodi_nama'] = $prodi->nama;
                }
            }
            if (array_key_exists('semester', $validated)) {
                $semester = MasterData::findSemester($validated['semester']);
                if ($semester) {
                    $validated['semester_id'] = $semester->id;
                    $validated['semester'] = $semester->nama;
                }
            }
            if (array_key_exists('dosen_id', $validated)) {
                $dosen = User::query()
                    ->where('role', 'dosen')
                    ->find($validated['dosen_id']);
                if ($dosen) {
                    $validated['dosen_id'] = $dosen->id;
                    $validated['nama_penugas'] = $dosen->name;
                    $validated['nidn_penugas'] = $dosen->nidn;
                }
            }

            if (isset($validated['anggota']) && is_array($validated['anggota']) && count($validated['anggota']) > 0) {
                $validated['anggota'][0]['nama'] = Auth::user()->name;
            }

            $dataSurat = TextNormalizer::normalizeData($validated);
            $kolomLokasi = LocationFields::columns($dataSurat);

            $surat = SuratPengajuan::create([
                'user_id' => Auth::id(),
                'jenis_surat_id' => $jenisSurat->id,
                'data' => $dataSurat,
                'nama_tempat' => $kolomLokasi['nama_tempat'],
                'kota' => $kolomLokasi['kota'],
                'status' => 'menunggu',
            ]);

            if ($personelRows !== null) {
                SuratPersonelSync::syncToSurat($surat, $personelRows);
            }

            // NOTIFIKASI ADMIN
            foreach (\App\Models\User::where('role', 'admin')->get() as $admin) {
                pushNotif(
                    $admin->id,
                    'Surat Masuk',
                    'Pengajuan "' . $jenisSurat->nama . '" dari ' . Auth::user()->name,
                    '/admin/surat/' . $surat->id
                );
            }

            return redirect('/dosen/surat/' . $surat->id);
        });


        /*
        |--------------------------------------------------------------------------
        | DETAIL SURAT DOSEN
        |--------------------------------------------------------------------------
        */
        Route::get('/dosen/surat/{id}', function ($id) {

            $surat = SuratPengajuan::with('jenisSurat')
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            // Tandai notifikasi dibaca
            Auth::user()->unreadNotifications
                ->where('data.surat_id', $surat->id)
                ->each(fn ($notif) => $notif->markAsRead());

            // TAMBAHKAN INI
            $anggota = json_decode($surat->anggota, true) ?? [];

            // DEFAULT
            $qrUrl = null;

            // HANYA JIKA FINAL
            if ($surat->status === 'disetujui_final') {
                $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data='
                    . urlencode(url('/surat/validasi/' . $surat->qr_token));
            }

            $surat = SuratPengajuan::with(['jenisSurat','user'])
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            return view('dosen.surat.detail', compact('surat','anggota'));
        });


        /*
        |--------------------------------------------------------------------------
        | B-13 B: BUKA & EDIT DRAF SURAT DOSEN
        |--------------------------------------------------------------------------
        | AC-1: Pengusul dapat membuka draf miliknya dengan semua isian terisi.
        | AC-3: 403 Forbidden jika bukan milik akun yang login.
        */
        Route::get('/dosen/surat/{id}/edit-draf', function ($id) {

            // Guard kepemilikan — 403 Forbidden jika bukan milik pengusul yang login.
            $draf = SuratPengajuan::with(['jenisSurat'])
                ->where('id', $id)
                ->where('status', 'draf')
                ->firstOrFail(); // 404 jika tidak ada / bukan draf

            if ($draf->user_id !== Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke draf surat milik akun lain.');
            }

            $jenisSurat = $draf->jenisSurat;

            // B-13 B: selalu pakai form edit generik. Form khusus (create)
            // tidak membaca $draf dan masih POST ke endpoint create, sehingga
            // isian lama tidak muncul & "Kirim Pengajuan" akan membuat surat baru.
            return view('surat.edit-draf', [
                'jenisSurat'  => $jenisSurat,
                'draf'        => $draf,
                'targetUser'  => 'dosen',
                'action'      => url('/dosen/surat/' . $draf->id . '/update-draf'),
                'kembaliUrl'  => url('/dosen/surat'),
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | B-13 B: UPDATE DRAF SURAT DOSEN (SIMPAN ULANG / KIRIM PENGAJUAN)
        |--------------------------------------------------------------------------
        | AC-2: Menekan 'Kirim Pengajuan' mengubah status menjadi 'menunggu'.
        | AC-3: 403 jika bukan pemilik.
        */
        Route::post('/dosen/surat/{id}/update-draf', function (Request $request, $id) {

            $draf = SuratPengajuan::where('id', $id)
                ->where('status', 'draf')
                ->firstOrFail();

            if ($draf->user_id !== Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke draf surat milik akun lain.');
            }

            $jenisSurat  = $draf->jenisSurat;
            $isDraft     = $request->input('action') === 'draft' || $request->has('simpan_draf');
            $user        = Auth::user();

            // ===== VALIDASI =====
            $personelRows = null;
            if (! $isDraft) {
                // Kirim pengajuan — validasi penuh wajib.
                $rules = [];
                foreach ($jenisSurat->fields as $field) {
                    if ($field === 'personel') {
                        continue;
                    }
                    // B-17: lokasi divalidasi terpisah (mendukung field lama).
                    if (in_array($field, LocationFields::LEGACY_FIELDS, true)
                        || in_array($field, ['nama_tempat', 'kota'], true)) {
                        continue;
                    }
                    $rules[$field] = 'required';
                }
                foreach (LocationFields::rules((array) $jenisSurat->fields, $request) as $field => $locationRules) {
                    $rules[$field] = $locationRules;
                }
                $request->validate($rules);

                if (SuratPersonelSync::shouldValidate($request, (array) ($jenisSurat->fields ?? []))) {
                    $personelRows = SuratPersonelSync::validateRows($request, true);
                }
            }

            // Allowlist field + sanitasi XSS
            $fieldDiizinkan = array_values(array_unique(array_merge(
                (array) ($jenisSurat->fields ?? []),
                ['nama_tempat', 'kota', 'mahasiswa', 'anggota', 'anggota_tim', 'personel', 'label_lampiran']
            )));

            $identitasTerkunci = [
                'nama'            => $user->name,
                'nama_dosen'      => $user->name,
                'nama_ditugaskan' => $user->name,
                'npm'             => $user->npm,
                'nidn'            => $user->nidn,
                'no_nip'          => $user->nidn,
                'prodi'           => $user->prodi,
            ];

            // Gabung data lama dengan isian baru dari request.
            $dataBaru = (array) ($draf->data ?? []);

            foreach ($fieldDiizinkan as $field) {
                if (! $request->exists($field)) {
                    continue;
                }
                $nilai = $request->input($field);
                if (is_array($nilai)) {
                    $nilai = array_map(function ($item) {
                        if (is_array($item)) {
                            return array_map(fn ($v) => is_scalar($v) ? mb_substr(strip_tags((string)$v), 0, 500) : null, $item);
                        }
                        return is_scalar($item) ? mb_substr(strip_tags((string)$item), 0, 500) : null;
                    }, $nilai);
                } else {
                    $nilai = mb_substr(strip_tags((string)$nilai), 0, 500);
                }
                $dataBaru[$field] = array_key_exists($field, $identitasTerkunci) ? $identitasTerkunci[$field] : $nilai;
            }

            // Pastikan identitas selalu terkunci.
            foreach ($identitasTerkunci as $field => $nilai) {
                if (in_array($field, $fieldDiizinkan, true)) {
                    $dataBaru[$field] = $nilai;
                }
            }

            // B-08: resolusi prodi/semester
            if (array_key_exists('prodi_id', $dataBaru)) {
                $prodi = \App\Models\MasterData::findProdi($dataBaru['prodi_id']);
                if ($prodi) {
                    $dataBaru['prodi']      = $prodi->kode;
                    $dataBaru['prodi_nama'] = $prodi->nama;
                }
            }
            if (array_key_exists('semester', $dataBaru) && is_numeric($dataBaru['semester'])) {
                $semester = \App\Models\MasterData::findSemester($dataBaru['semester']);
                if ($semester) {
                    $dataBaru['semester_id'] = $semester->id;
                    $dataBaru['semester']    = $semester->nama;
                }
            }

            $statusBaru = $isDraft ? 'draf' : 'menunggu';

            $dataBaru = TextNormalizer::normalizeData($dataBaru);

            $draf->update([
                'data'        => $dataBaru,
                'nama_tempat' => LocationFields::columns($dataBaru)['nama_tempat'],
                'kota'        => LocationFields::columns($dataBaru)['kota'],
                'status'      => $statusBaru,
            ]);

            if ($personelRows !== null) {
                SuratPersonelSync::syncToSurat($draf, $personelRows);
            } elseif ($isDraft && $request->has('personel') && is_array($request->input('personel'))) {
                SuratPersonelSync::syncToSurat($draf, $request->input('personel'));
            }

            if ($statusBaru === 'menunggu') {
                // Kirim notifikasi ke admin.
                foreach (\App\Models\User::where('role', 'admin')->get() as $admin) {
                    pushNotif(
                        $admin->id,
                        'Surat Masuk',
                        'Pengajuan "' . $jenisSurat->nama . '" dari ' . $user->name,
                        '/admin/surat/' . $draf->id
                    );
                }
                return redirect('/dosen/surat/' . $draf->id)
                    ->with('success', 'Pengajuan surat berhasil dikirim dan sedang menunggu verifikasi.');
            }

            return redirect('/dosen/surat')
                ->with('success', 'Draf berhasil diperbarui.');
        });

        /*
        |--------------------------------------------------------------------------
        | BATALKAN SURAT (SELAMA MENUNGGU)
        |--------------------------------------------------------------------------
        */
        Route::post('/dosen/surat/{id}/batal', function ($id) {

            $surat = SuratPengajuan::where('id', $id)
                ->where('user_id', Auth::id())
                ->where('status', 'menunggu')
                ->firstOrFail();

            $surat->delete();

            return redirect('/dosen/dashboard')
                ->with('success', 'Pengajuan surat dibatalkan');
        });

        /*
        |--------------------------------------------------------------------------
        | LOG / RIWAYAT SURAT DOSEN (B-27) & HAPUS DRAF DOSEN (B-14)
        |--------------------------------------------------------------------------
        */
        Route::delete('/dosen/surat/{id}/draf', $hapusDrafHandler)->name('dosen.surat.draf.destroy');

        Route::get('/dosen/surat', function (Request $request) {

            $totalSemuaSurat = SuratPengajuan::where('user_id', Auth::id())->count();

            $query = SuratPengajuan::with('jenisSurat')
                ->where('user_id', Auth::id());

            if ($request->status) {
                $query->where('status', $request->status);
            }

            $suratList = $query
                ->orderBy('created_at', 'desc')
                ->get();
            return view('dosen.surat.log', compact('suratList', 'totalSemuaSurat'));
        });

    });



    /*
    |--------------------------------------------------------------------------
    | MAHASISWA
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:mahasiswa')->group(function () use ($hapusDrafHandler) {

        /*
        |----------------------------------------------------------------------
        | DASHBOARD MAHASISWA
        |----------------------------------------------------------------------
        */
        Route::get('/mahasiswa/dashboard', function (Request $request) {

            $search = $request->query('search');
            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('mahasiswa')
                ->cari($search)
                ->orderBy('nama')
                ->get();

            // B-25: ringkasan status terakhir milik mahasiswa yang dipantau secara berkala.
            $suratRingkas = SuratPengajuan::with('jenisSurat')
                ->where('user_id', Auth::id())
                ->latest()
                ->limit(5)
                ->get();

            return view('mahasiswa.dashboard', compact('jenisSurat', 'search', 'suratRingkas'));
        });

        // FORM SURAT (DINAMIS BERDASARKAN JENIS)

        Route::get('/mahasiswa/surat/ajukan/{id}', function ($id) {

            // template nonaktif / milik role lain tidak boleh dipakai.
            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('mahasiswa')
                ->findOrFail($id);

            // Template formulir cetak manual (diisi tulisan tangan oleh mahasiswa).
            if ($jenisSurat->isManualTemplate()) {
                return view('mahasiswa.surat.template-manual', [
                    'jenisSurat' => $jenisSurat,
                    'templatePartial' => 'pdf.partials.' . $jenisSurat->slug,
                ]);
            }

            // Form khusus tetap dipakai jika tersedia.
            $view = 'mahasiswa.surat.form.' . $jenisSurat->slug;

            if (view()->exists($view)) {
                return view($view, compact('jenisSurat'));
            }

            // Fallback: render form dari field dinamis template.
            return view('surat.form-dinamis', [
                'jenisSurat' => $jenisSurat,
                'targetUser' => 'mahasiswa',
                'action' => url('/mahasiswa/surat/ajukan/' . $jenisSurat->id),
                'kembaliUrl' => url('/mahasiswa/dashboard'),
            ]);
        });

        // UNDUH PDF TEMPLATE FORMULIR MANUAL MAHASISWA
        Route::get('/mahasiswa/surat/ajukan/{id}/pdf', function ($id) {
            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('mahasiswa')
                ->findOrFail($id);

            if (! $jenisSurat->isManualTemplate()) {
                abort(404);
            }

            $view = 'pdf.' . $jenisSurat->slug;
            if (! view()->exists($view)) {
                abort(404, 'Template PDF belum tersedia');
            }

            $pdf = Pdf::loadView($view, [
                'jenisSurat' => $jenisSurat,
                'forPdf' => true,
            ])->setPaper('A4', 'portrait');

            return $pdf->download(Str::slug($jenisSurat->nama) . '.pdf');
        })->name('mahasiswa.surat.template-manual.pdf');

        //SIMPAN PENGAJUAN SURAT
        Route::post('/mahasiswa/surat/ajukan/{id}', function (Request $request, $id) {

            // tolak pengajuan ke template nonaktif / milik role lain.
            $jenisSurat = JenisSurat::aktif()
                ->untukPengguna('mahasiswa')
                ->findOrFail($id);

            if ($jenisSurat->isManualTemplate()) {
                $pesan = 'Template ini diisi manual oleh mahasiswa. Silakan unduh PDF atau cetak formulirnya secara langsung.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $pesan,
                    ], 422);
                }

                return redirect('/mahasiswa/surat/ajukan/' . $jenisSurat->id)
                    ->with('error', $pesan);
            }

            // SURAT REMEDIAL BAHASA INGGRIS
            if ($jenisSurat->slug === 'surat-pengantar-remedial-bahasa-inggris') {

                $request->validate([
                    'mahasiswa' => 'required|array|min:1',
                    'mahasiswa.*.nama' => 'required|string',
                    'mahasiswa.*.npm' => 'required|string',
                    'mahasiswa.*.mata_kuliah' => 'required|array|min:1',
                    'mahasiswa.*.mata_kuliah.*' => 'string',
                ]);

                $data = [
                    'mahasiswa' => collect($request->mahasiswa)->map(function ($mhs, $idx) {
                        return [
                            'nama' => $idx === 0 ? Auth::user()->name : $mhs['nama'],
                            'npm'  => $idx === 0 ? Auth::user()->npm : $mhs['npm'],
                            'mata_kuliah' => array_values($mhs['mata_kuliah']),
                        ];
                    })->toArray(),
                ];

            }
            // Surat Permohonan Aktif
            elseif ($jenisSurat->slug === 'surat-permohonan-aktif-akademik') {

                $validated = $request->validate([
                    'semester' => 'required|in:ganjil,genap',
                    'tahun_akademik' => 'required|string',
                    'batas_pembayaran' => 'required|date',
                    'nominal_pembayaran' => 'required|numeric|min:1000|max:100000000',
                    'lampiran' => 'required|file|max:2048|mimes:pdf,jpg,jpeg,png',
                ], [
                    'tahun_akademik.regex' => 'Format tahun akademik tidak valid (contoh: 2026/2027).',
                    'lampiran.mimes' => 'Format lampiran harus berupa PDF atau gambar yang valid.',
                ]);

                $semester = MasterData::findSemester($validated['semester']);

                $data = [
                    'semester' => $semester?->nama ?? $validated['semester'],
                    'semester_id' => $semester?->id,
                    'tahun_akademik' => $validated['tahun_akademik'],
                    'batas_pembayaran' => $validated['batas_pembayaran'],
                    'nominal_pembayaran' => $validated['nominal_pembayaran'],
                ];
            }

            // Surat Permohonan Magang
            elseif ($jenisSurat->slug === 'surat-permohonan-magang') {

                $magangDateFields = ['tanggal_mulai', 'tanggal_selesai'];
                $validated = $request->validate(array_merge([
                    'tipe_magang' => 'required|in:reguler-ti,reguler-pdsi,mandiri',
                    'perihal' => 'required|string',
                    'kepada_yth' => 'required|string',
                    'nama_mitra' => 'required|string',
                    'alamat_mitra' => 'required|string',
                    'mahasiswa' => 'required|array|min:1',
                    'mahasiswa.*.npm' => 'required|string',
                    'mahasiswa.*.nama' => 'required|string',
                    'mahasiswa.*.semester' => MasterData::semesterRules(true, 'tingkat'),
                    'mahasiswa.*.no_kontak' => 'required|string',
                ], DateRange::rules($magangDateFields)), DateRange::messages($magangDateFields));

                // VALIDASI PRODI
                if (
                    $validated['tipe_magang'] === 'reguler-ti' &&
                    Auth::user()->prodi !== 'TI'
                ) abort(403);

                if (
                    $validated['tipe_magang'] === 'reguler-pdsi' &&
                    Auth::user()->prodi !== 'PdSI'
                ) abort(403);

                $data = $validated;
                $semesterMap = Semester::query()
                    ->whereIn('id', collect($validated['mahasiswa'])->pluck('semester')->all())
                    ->pluck('nama', 'id');

                $data['mahasiswa'] = collect($validated['mahasiswa'])->map(function ($m, $i) use ($semesterMap) {
                    return [
                        'npm' => $i === 0 ? Auth::user()->npm : $m['npm'],
                        'nama' => $i === 0 ? Auth::user()->name : $m['nama'],
                        'prodi' => Auth::user()->prodi,
                        'semester' => $semesterMap[$m['semester']] ?? $m['semester'],
                        'semester_id' => (int) $m['semester'],
                        'no_kontak' => $m['no_kontak'],
                        'role_kontak' => $i === 0 ? 'pengaju' : 'anggota',
                    ];
                })->toArray();
            }

            // DEFAULT: SURAT LAIN
            else {

                // Identitas pengusul dikunci dan ditimpa dari akun login.
                $lockedIdentityFields = ['nama', 'npm', 'prodi'];
                $fields = (array) ($jenisSurat->fields ?? []);

                $validated = DynamicSuratValidator::validate($request, $jenisSurat, $lockedIdentityFields);

                $personelRows = null;
                if (SuratPersonelSync::shouldValidate($request, $fields)) {
                    $personelRows = SuratPersonelSync::validateRows($request, true);
                }

                // B-02/B-06: Identitas pengusul dikunci di server, bukan hanya
                // read-only di tampilan, agar tidak bisa dimanipulasi dari request.
                if (in_array('nama', $fields, true)) {
                    $validated['nama'] = Auth::user()->name;
                }
                if (in_array('npm', $fields, true)) {
                    $validated['npm'] = Auth::user()->npm;
                }
                if (in_array('prodi', $fields, true)) {
                    $validated['prodi'] = Auth::user()->prodi;
                }

                // simpan label semester agar dokumen tetap terbaca.
                if (array_key_exists('semester', $validated)) {
                    $semester = MasterData::findSemester($validated['semester']);
                    if ($semester) {
                        $validated['semester_id'] = $semester->id;
                        $validated['semester'] = $semester->nama;
                    }
                }

                // Kunci pemohon pertama pada anggota tim
                if (isset($validated['anggota_tim']) && is_array($validated['anggota_tim'])) {
                    $firstApplicant = array_key_first($validated['anggota_tim']);
                    if ($firstApplicant !== null) {
                        $validated['anggota_tim'][$firstApplicant]['nama'] = Auth::user()->name;
                        $validated['anggota_tim'][$firstApplicant]['npm'] = Auth::user()->npm;
                    }
                }

                $data = $validated;
            }

            // SIMPAN SURAT
            $dataSurat = TextNormalizer::normalizeData($data);
            $kolomLokasi = LocationFields::columns($dataSurat);

            $surat = SuratPengajuan::create([
                'user_id' => Auth::id(),
                'jenis_surat_id' => $jenisSurat->id,
                'data' => $dataSurat,
                'nama_tempat' => $kolomLokasi['nama_tempat'],
                'kota' => $kolomLokasi['kota'],
                'status' => 'menunggu',
            ]);

            if (isset($personelRows) && is_array($personelRows)) {
                SuratPersonelSync::syncToSurat($surat, $personelRows);
            }

            // ================= SIMPAN LAMPIRAN =================
            if ($request->hasFile('lampiran')) {

                $file = $request->file('lampiran');

                // Ambil info dasar
                $ext = $file->getClientOriginalExtension();
                $npm = Auth::user()->npm ?? 'user'; // ambil NPM
                $tanggal = now()->format('Ymd_His'); // format YYYYMMDD_HHMMSS
                $label = $request->input('label_lampiran', 'Lampiran');
                $labelSlug = str_replace(' ', '', ucwords($label));
                $namaFile = "{$labelSlug}_{$npm}_{$tanggal}.{$ext}";


                // Simpan file dengan nama custom di storage/public/lampiran-surat
                $path = $file->storeAs('lampiran-surat', $namaFile, 'public');

                \App\Models\SuratLampiran::create([
                    'surat_pengajuan_id' => $surat->id,
                    'nama_file_asli' => $file->getClientOriginalName(),
                    'path_file' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'label' => $label,
                ]);
            }


            // NOTIFIKASI ADMIN
            foreach (\App\Models\User::where('role', 'admin')->get() as $admin) {
                pushNotif(
                    $admin->id,
                    'Surat Masuk',
                    'Pengajuan "' . $jenisSurat->nama . '" dari ' . Auth::user()->name,
                    '/admin/surat/' . $surat->id
                );
            }

            return redirect('/mahasiswa/surat/' . $surat->id);
        });

        /*
        |----------------------------------------------------------------------
        | DETAIL SURAT MAHASISWA
        |----------------------------------------------------------------------
        */
        Route::get('/mahasiswa/surat/{id}', function ($id) {

            // ================================
            // AUTO MARK NOTIF AS READ
            // ================================
            \App\Models\Notification::where('user_id', Auth::id())
                ->where('url', '/mahasiswa/surat/' . $id)
                ->where('is_read', false)
                ->update(['is_read'=>true,'read_at'=>now()]);

            /*$surat = SuratPengajuan::with('jenisSurat')
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();*/

            // KE DETAIL BERDASARKAN JENIS SURAT
            $surat = SuratPengajuan::with([
                'jenisSurat',
                'user',
                'children.jenisSurat'
            ])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

            return view('mahasiswa.surat.detail', compact('surat'));
        });

        /*
        |----------------------------------------------------------------------
        | B-13 B: BUKA & EDIT DRAF SURAT MAHASISWA
        |----------------------------------------------------------------------
        | AC-1: Pengusul dapat membuka draf miliknya dengan semua isian terisi.
        | AC-3: 403 Forbidden jika bukan milik akun yang login.
        */
        Route::get('/mahasiswa/surat/{id}/edit-draf', function ($id) {

            $draf = SuratPengajuan::with(['jenisSurat'])
                ->where('id', $id)
                ->where('status', 'draf')
                ->firstOrFail();

            if ($draf->user_id !== Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke draf surat milik akun lain.');
            }

            $jenisSurat = $draf->jenisSurat;

            // B-13 B: selalu pakai form edit generik (lihat catatan di route dosen).
            return view('surat.edit-draf', [
                'jenisSurat'  => $jenisSurat,
                'draf'        => $draf,
                'targetUser'  => 'mahasiswa',
                'action'      => url('/mahasiswa/surat/' . $draf->id . '/update-draf'),
                'kembaliUrl'  => url('/mahasiswa/surat'),
            ]);
        });

        /*
        |----------------------------------------------------------------------
        | B-13 B: UPDATE DRAF SURAT MAHASISWA (SIMPAN ULANG / KIRIM PENGAJUAN)
        |----------------------------------------------------------------------
        */
        Route::post('/mahasiswa/surat/{id}/update-draf', function (Request $request, $id) {

            $draf = SuratPengajuan::where('id', $id)
                ->where('status', 'draf')
                ->firstOrFail();

            if ($draf->user_id !== Auth::id()) {
                abort(403, 'Anda tidak memiliki akses ke draf surat milik akun lain.');
            }

            $jenisSurat  = $draf->jenisSurat;
            $isDraft     = $request->input('action') === 'draft' || $request->has('simpan_draf');
            $user        = Auth::user();

            $personelRows = null;
            if (! $isDraft) {
                $rules = [];
                foreach ($jenisSurat->fields as $field) {
                    if ($field === 'personel') {
                        continue;
                    }
                    // B-17: lokasi divalidasi terpisah (mendukung field lama).
                    if (in_array($field, LocationFields::LEGACY_FIELDS, true)
                        || in_array($field, ['nama_tempat', 'kota'], true)) {
                        continue;
                    }
                    $rules[$field] = 'required';
                }
                foreach (LocationFields::rules((array) $jenisSurat->fields, $request) as $field => $locationRules) {
                    $rules[$field] = $locationRules;
                }
                $request->validate($rules);

                if (SuratPersonelSync::shouldValidate($request, (array) ($jenisSurat->fields ?? []))) {
                    $personelRows = SuratPersonelSync::validateRows($request, true);
                }
            }

            $fieldDiizinkan = array_values(array_unique(array_merge(
                (array) ($jenisSurat->fields ?? []),
                ['nama_tempat', 'kota', 'mahasiswa', 'anggota', 'anggota_tim', 'personel', 'label_lampiran']
            )));

            $identitasTerkunci = [
                'nama'  => $user->name,
                'npm'   => $user->npm,
                'nidn'  => $user->nidn,
                'prodi' => $user->prodi,
            ];

            $dataBaru = (array) ($draf->data ?? []);

            foreach ($fieldDiizinkan as $field) {
                if (! $request->exists($field)) {
                    continue;
                }
                $nilai = $request->input($field);
                if (is_array($nilai)) {
                    $nilai = array_map(function ($item) {
                        if (is_array($item)) {
                            return array_map(fn ($v) => is_scalar($v) ? mb_substr(strip_tags((string)$v), 0, 500) : null, $item);
                        }
                        return is_scalar($item) ? mb_substr(strip_tags((string)$item), 0, 500) : null;
                    }, $nilai);
                } else {
                    $nilai = mb_substr(strip_tags((string)$nilai), 0, 500);
                }
                $dataBaru[$field] = array_key_exists($field, $identitasTerkunci) ? $identitasTerkunci[$field] : $nilai;
            }

            foreach ($identitasTerkunci as $field => $nilai) {
                if (in_array($field, $fieldDiizinkan, true)) {
                    $dataBaru[$field] = $nilai;
                }
            }

            if (array_key_exists('semester', $dataBaru) && is_numeric($dataBaru['semester'])) {
                $semester = \App\Models\MasterData::findSemester($dataBaru['semester']);
                if ($semester) {
                    $dataBaru['semester_id'] = $semester->id;
                    $dataBaru['semester']    = $semester->nama;
                }
            }

            $statusBaru = $isDraft ? 'draf' : 'menunggu';

            $dataBaru = TextNormalizer::normalizeData($dataBaru);

            $draf->update([
                'data'        => $dataBaru,
                'nama_tempat' => LocationFields::columns($dataBaru)['nama_tempat'],
                'kota'        => LocationFields::columns($dataBaru)['kota'],
                'status'      => $statusBaru,
            ]);

            if ($personelRows !== null) {
                SuratPersonelSync::syncToSurat($draf, $personelRows);
            } elseif ($isDraft && $request->has('personel') && is_array($request->input('personel'))) {
                SuratPersonelSync::syncToSurat($draf, $request->input('personel'));
            }

            if ($statusBaru === 'menunggu') {
                foreach (\App\Models\User::where('role', 'admin')->get() as $admin) {
                    pushNotif(
                        $admin->id,
                        'Surat Masuk',
                        'Pengajuan "' . $jenisSurat->nama . '" dari ' . $user->name,
                        '/admin/surat/' . $draf->id
                    );
                }
                return redirect('/mahasiswa/surat/' . $draf->id)
                    ->with('success', 'Pengajuan surat berhasil dikirim dan sedang menunggu verifikasi.');
            }

            return redirect('/mahasiswa/surat')
                ->with('success', 'Draf berhasil diperbarui.');
        });

        /*
        |----------------------------------------------------------------------
        | BATALKAN SURAT (SELAMA MENUNGGU)
        |----------------------------------------------------------------------
        */
        Route::post('/mahasiswa/surat/{id}/batal', function ($id) {

            $surat = SuratPengajuan::where('id', $id)
                ->where('user_id', Auth::id())
                ->where('status', 'menunggu')
                ->firstOrFail();

            $surat->delete();

            return redirect('/mahasiswa/dashboard');
        });

        /*
        |----------------------------------------------------------------------
        | route PDF
        |----------------------------------------------------------------------

        Route::get('/mahasiswa/surat/{id}/pdf', function ($id) {

            $surat = SuratPengajuan::with(['user','jenisSurat'])
                ->where('id', $id)
                ->where('status', 'disetujui_final')
                ->firstOrFail();

            if (
                Auth::user()->role === 'mahasiswa' &&
                $surat->user_id !== Auth::id()
            ) {
                abort(403);
            }

            $view = 'pdf.' . $surat->jenisSurat->slug;

            if (!view()->exists($view)) {
                abort(404, 'Template PDF belum tersedia');
            }

            // QR URL (AMAN TANPA EXTENSION PHP)
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data='
                . urlencode(url('/surat/validasi/'.$surat->qr_token));

            $pdf = Pdf::loadView($view, compact('surat','qrUrl'))
                ->setPaper('A4', 'portrait');

            return $pdf->download(
                str_replace(' ', '-', $surat->jenisSurat->nama)
                . '-' . $surat->user->npm . '.pdf'
            );
        });*/

        /*
        |----------------------------------------------------------------------
        | LOG SURAT MAHASISWA (B-27) & HAPUS DRAF MAHASISWA (B-14)
        |----------------------------------------------------------------------
        */
        Route::delete('/mahasiswa/surat/{id}/draf', $hapusDrafHandler)->name('mahasiswa.surat.draf.destroy');

        Route::get('/mahasiswa/surat', function (Request $request) {

            $totalSemuaSurat = SuratPengajuan::where('user_id', Auth::id())->count();

            $query = SuratPengajuan::with('jenisSurat')
                ->where('user_id', Auth::id());

            if ($request->status) {
                $query->where('status', $request->status);
            }

            $suratList = $query
                ->orderBy('created_at', 'desc')
                ->get();

            return view('mahasiswa.surat.log', compact('suratList', 'totalSemuaSurat'));
        });

    });

    /*
    |--------------------------------------------------------------------------
    | ADMIN (TU)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {

        // ================= DASHBOARD ADMIN - MAHASISWA (B-19 FIFO) =================
        Route::get('/admin/dashboard', function (Request $request) {

            $roleTarget = 'mahasiswa';
            $query = SuratPengajuan::with(['user','jenisSurat'])
                ->bukanDraf()
                ->antreanTuAktif()
                ->whereHas('user', fn ($query) => $query->where('role', $roleTarget));

            // SEARCH
            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                            ->orWhere('npm', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            // FILTER PRODI
            if ($request->prodi) {
                $query->whereHas('user', function ($u) use ($request) {
                    $u->where('prodi', $request->prodi);
                });
            }

            // FILTER JENIS SURAT
            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            // SORT WAKTU: Default FIFO (terlama masuk -> terbaru)
            $sort = $request->sort === 'desc' ? 'desc' : 'asc';
            $query->urutFifo($sort);

            $suratPengajuan = $query->get();

            // dropdown
            $jenisSurat = JenisSurat::where('target_user', $roleTarget)->orderBy('nama')->get();
            return view('admin.dashboard', compact(
                'suratPengajuan',
                'jenisSurat',
                'sort'
            ));

        })->middleware(['auth','role:admin']);

        // ================= DASHBOARD ADMIN - DOSEN (B-19 FIFO) =================
        Route::get('/admin/dashboard-dosen', function (Request $request) {

            $roleTarget = 'dosen';

            $query = SuratPengajuan::with(['user','jenisSurat'])
                ->bukanDraf()
                ->antreanTuAktif()
                ->whereHas('user', fn ($q) => $q->where('role', $roleTarget));

            // SEARCH
            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('nidn', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

             // FILTER JENIS SURAT
            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            // SORT WAKTU: Default FIFO (terlama masuk -> terbaru)
            $sort = $request->sort === 'desc' ? 'desc' : 'asc';
            $query->urutFifo($sort);

            $suratPengajuan = $query->get();

            // JENIS SURAT KHUSUS DOSEN
            $jenisSurat = JenisSurat::where('target_user', $roleTarget)->orderBy('nama')->get();

            return view('admin.dashboard-dosen', compact(
                'suratPengajuan',
                'jenisSurat',
                'sort'
            ));

        })->middleware(['auth','role:admin']);

        // ================= TEMPLATE SURAT (B-15a) =================

        // Aturan validasi dipakai bersama oleh store & update.
        // $excludeId diisi ID template saat update agar unique check mengecualikan dirinya sendiri.
        $validasiTemplate = function (Request $request, ?int $excludeId = null) {
            return $request->validate([
                'nama'        => [
                    'required', 'string', 'max:255',
                    Rule::unique('jenis_surat', 'nama')->ignore($excludeId),
                ],
                'kode'        => [
                    'nullable', 'string', 'max:255',
                    Rule::unique('jenis_surat', 'kode')->ignore($excludeId),
                ],
                'target_user' => ['required', 'in:mahasiswa,dosen'],
                'alur'        => ['required', 'array', 'min:1'],
                'alur.*'      => ['in:admin,kaprodi,dekan'],
                'fields'      => ['required', 'array', 'min:1'],
                'fields.*'    => ['required', 'string', 'max:100', 'distinct', 'regex:/^[a-z0-9_]+$/'],
                'aktif'       => ['nullable', 'boolean'],
            ], [
                'nama.required'        => 'Nama template wajib diisi.',
                'nama.max'             => 'Nama template maksimal 255 karakter.',
                'nama.unique'          => 'Nama template sudah digunakan, gunakan nama lain.',
                'kode.max'             => 'Kode klasifikasi maksimal 255 karakter.',
                'kode.unique'          => 'Kode klasifikasi sudah digunakan oleh template lain.',
                'target_user.required' => 'Target pengguna wajib dipilih.',
                'target_user.in'       => 'Target pengguna tidak valid.',
                'alur.required'        => 'Pilih minimal satu alur persetujuan.',
                'alur.min'             => 'Pilih minimal satu alur persetujuan.',
                'alur.*.in'            => 'Alur persetujuan tidak valid.',
                'fields.required'      => 'Tambahkan minimal satu field dinamis.',
                'fields.min'           => 'Tambahkan minimal satu field dinamis.',
                'fields.*.required'    => 'Nama field tidak boleh kosong.',
                'fields.*.max'         => 'Nama field maksimal 100 karakter.',
                'fields.*.distinct'    => 'Nama field tidak boleh sama.',
                'fields.*.regex'       => 'Nama field hanya boleh huruf kecil, angka, dan garis bawah (contoh: tahun_akademik).',
            ]);
        };

        // DAFTAR TEMPLATE
        Route::get('/admin/template-surat', function () {
            $semua = JenisSurat::orderBy('nama')->get();

            return view('admin.template-surat.index', [
                'title'              => 'Kelola Template Surat',
                'templateMahasiswa'  => $semua->where('target_user', 'mahasiswa')->values(),
                'templateDosen'      => $semua->where('target_user', 'dosen')->values(),
            ]);
        })->name('admin.template-surat.index');

        // FORM BUAT
        Route::get('/admin/template-surat/create', function () {
            return view('admin.template-surat.create', [
                'title' => 'Buat Template Surat',
            ]);
        })->name('admin.template-surat.create');

        // SIMPAN
        Route::post('/admin/template-surat', function (Request $request) use ($validasiTemplate) {

            $validated = $validasiTemplate($request);

            // Slug unik dari nama template
            $slug = Str::slug($validated['nama']) ?: 'template-surat';
            $slugAsli = $slug;
            $urutan = 2;

            while (JenisSurat::where('slug', $slug)->exists()) {
                $slug = $slugAsli . '-' . $urutan++;
            }

            $alur = array_values($validated['alur']);

            $jenisSurat = new JenisSurat();
            $jenisSurat->fill([
                'nama'        => $validated['nama'],
                'slug'        => $slug,
                'kode'        => $validated['kode'] ?? null,
                'target_user' => $validated['target_user'],
                'scope_nomor' => in_array('dekan', $alur)
                    ? 'FTI'
                    : (in_array('kaprodi', $alur) ? 'PRODI' : null),
                'alur'        => $alur,
                'ttd_qr_type' => 'admin',
                'fields'      => array_values($validated['fields']),
                'perlu_dekan' => in_array('dekan', $alur),
                'aktif'       => $request->boolean('aktif'),
            ]);

            $jenisSurat->save();

            return redirect()
                ->route('admin.template-surat.index')
                ->with('success', 'Template surat "' . $jenisSurat->nama . '" berhasil disimpan.');
        })->name('admin.template-surat.store');

        // FORM EDIT
        Route::get('/admin/template-surat/{jenisSurat}/edit', function (JenisSurat $jenisSurat) {
            return view('admin.template-surat.edit', [
                'title'      => 'Edit Template Surat',
                'jenisSurat' => $jenisSurat,
            ]);
        })->name('admin.template-surat.edit');

        // PERBARUI
        Route::put('/admin/template-surat/{jenisSurat}', function (Request $request, JenisSurat $jenisSurat) use ($validasiTemplate) {

            $validated = $validasiTemplate($request, (int) $jenisSurat->id);

            $alur = array_values($validated['alur']);

            // Slug sengaja tidak diubah agar data lama tetap konsisten.
            $jenisSurat->fill([
                'nama'        => $validated['nama'],
                'kode'        => $validated['kode'] ?? null,
                'target_user' => $validated['target_user'],
                'scope_nomor' => in_array('dekan', $alur)
                    ? 'FTI'
                    : (in_array('kaprodi', $alur) ? 'PRODI' : null),
                'alur'        => $alur,
                'fields'      => array_values($validated['fields']),
                'perlu_dekan' => in_array('dekan', $alur),
                'aktif'       => $request->boolean('aktif'),
            ]);

            $jenisSurat->save();

            return redirect()
                ->route('admin.template-surat.index')
                ->with('success', 'Template surat "' . $jenisSurat->nama . '" berhasil diperbarui.');
        })->name('admin.template-surat.update');

        // HAPUS
        Route::delete('/admin/template-surat/{jenisSurat}', function (JenisSurat $jenisSurat) {

            // Jangan hapus template yang sudah dipakai pengajuan.
            // Relasi DB memakai cascadeOnDelete, jadi penghapusan akan ikut
            // menghapus surat pengajuan milik mahasiswa/dosen.
            if ($jenisSurat->suratPengajuan()->exists()) {
                return redirect()
                    ->route('admin.template-surat.index')
                    ->with('error', 'Template "' . $jenisSurat->nama . '" tidak dapat dihapus karena sudah memiliki pengajuan surat. Nonaktifkan template ini sebagai gantinya.');
            }

            $nama = $jenisSurat->nama;
            $jenisSurat->delete();

            return redirect()
                ->route('admin.template-surat.index')
                ->with('success', 'Template surat "' . $nama . '" berhasil dihapus.');
        })->name('admin.template-surat.destroy');

        Route::get('/admin/surat/{id}', function ($id) {

            // AUTO MARK NOTIF AS READ
            \App\Models\Notification::where('user_id', Auth::id())
                ->where('url', '/admin/surat/' . $id)
                ->where('is_read', false)
                ->update(['is_read'=>true,'read_at'=>now()]);

            $surat = SuratPengajuan::with(['user', 'jenisSurat', 'nomorSuratLogs.user', 'pemutusDekan'])->findOrFail($id);

            // Surat berstatus draf tidak boleh diakses oleh Admin TU
            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }
            /*if (!$surat->qr_token) {
                $surat->update([
                    'qr_token' => Str::uuid(),
                ]);
            }*/
            return view('surat.detail', compact('surat'));
        });

        /*
        |----------------------------------------------------------------------
        | B-20: VERIFIKASI SURAT OLEH ADMIN TU & PENGEMBALIAN REVISI
        |----------------------------------------------------------------------
        */
        Route::post('/admin/surat/{id}/verifikasi', function (Request $request, $id) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat'])->findOrFail($id);

            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }

            if ($surat->status !== 'menunggu') {
                $pesan = 'Hanya surat berstatus menunggu verifikasi TU yang dapat diverifikasi.';
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $pesan], 422);
                }

                return back()->with('error', $pesan);
            }

            $surat->update([
                'status' => 'diverifikasi_tu',
                'diverifikasi_tu_at' => now(),
                'catatan_revisi' => null,
            ]);

            $route = $surat->user->role === 'dosen'
                ? '/dosen/surat/' . $surat->id
                : '/mahasiswa/surat/' . $surat->id;

            pushNotif(
                $surat->user_id,
                'Surat Diverifikasi TU',
                'Pengajuan "' . $surat->jenisSurat->nama . '" telah lolos verifikasi Admin TU.',
                $route
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Surat berhasil diverifikasi TU.',
                    'data' => ['id' => $surat->id, 'status' => $surat->status],
                ]);
            }

            $dashboardRedirect = $surat->user->role === 'dosen' ? '/admin/dashboard-dosen' : '/admin/dashboard';

            return redirect($dashboardRedirect)
                ->with('success', 'Surat berhasil diverifikasi (Diverifikasi TU).');
        })->name('admin.surat.verifikasi');

        Route::post('/admin/surat/{id}/revisi', function (Request $request, $id) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat'])->findOrFail($id);

            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }

            if (! in_array($surat->status, ['menunggu', 'diverifikasi_tu'], true)) {
                $pesan = 'Hanya surat dalam tahap verifikasi TU yang dapat dikembalikan untuk revisi.';
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $pesan], 422);
                }

                return back()->with('error', $pesan);
            }

            $validated = $request->validate([
                'catatan_revisi' => ['required', 'string', 'min:3', 'max:1000', 'regex:/^[^<>]*$/'],
            ], [
                'catatan_revisi.required' => 'Catatan revisi wajib diisi sebelum mengembalikan surat.',
                'catatan_revisi.min' => 'Catatan revisi minimal 3 karakter.',
                'catatan_revisi.max' => 'Catatan revisi maksimal 1000 karakter.',
                'catatan_revisi.regex' => 'Catatan revisi tidak boleh mengandung tag HTML (< atau >).',
            ]);

            $catatan = trim($validated['catatan_revisi']);

            $surat->update([
                'status' => 'perlu_revisi',
                'catatan_revisi' => $catatan,
            ]);

            $route = $surat->user->role === 'dosen'
                ? '/dosen/surat/' . $surat->id
                : '/mahasiswa/surat/' . $surat->id;

            pushNotif(
                $surat->user_id,
                'Surat Perlu Revisi',
                'Pengajuan "' . $surat->jenisSurat->nama . '" dikembalikan Admin TU: ' . $catatan,
                $route
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Surat dikembalikan kepada pengusul dengan status Perlu Revisi.',
                    'data' => [
                        'id' => $surat->id,
                        'status' => $surat->status,
                        'catatan_revisi' => $surat->catatan_revisi,
                    ],
                ]);
            }

            $dashboardRedirect = $surat->user->role === 'dosen' ? '/admin/dashboard-dosen' : '/admin/dashboard';

            return redirect($dashboardRedirect)
                ->with('success', 'Surat dikembalikan dengan status Perlu Revisi.');
        })->name('admin.surat.revisi');

        Route::post('/admin/surat/{id}/setujui', function ($id) {

            $surat = SuratPengajuan::with(['user', 'jenisSurat'])->findOrFail($id);

            if (! in_array($surat->status, ['menunggu', 'diverifikasi_tu'], true)) {
                return redirect('/admin/dashboard');
            }

            $alur = $surat->jenisSurat->alur; // contoh: ['admin','dekan']

            // Cari posisi admin di alur
            $indexAdmin = array_search('admin', $alur);

            // Ambil step setelah admin
            $nextStep = $alur[$indexAdmin + 1] ?? null;

            $notifTitle = 'Surat Disetujui TU';
            $notifMessage = 'Pengajuan "' . $surat->jenisSurat->nama . '" telah disetujui oleh TU.';

            if ($nextStep === 'kaprodi') {
                $surat->update([
                    'status' => 'menunggu_kaprodi',
                    'diverifikasi_tu_at' => $surat->diverifikasi_tu_at ?? now(),
                    'catatan_revisi' => null,
                ]);
                $msg = 'Surat disetujui TU & dikirim ke Kaprodi';
                $notifMessage = 'Pengajuan "' . $surat->jenisSurat->nama . '" telah disetujui oleh TU dan menunggu persetujuan Kaprodi.';
                // notif kaprodi
                $kaprodis = \App\Models\User::where('role', 'kaprodi')
                    ->where('prodi', $surat->user->prodi)->get();

                foreach ($kaprodis as $k) {
                    pushNotif(
                        $k->id,
                        'Surat Menunggu Persetujuan',
                        'Pengajuan "' . $surat->jenisSurat->nama . '" menunggu persetujuan Anda',
                        '/kaprodi/surat/' . $surat->id

                    );
                }

            } elseif ($nextStep === 'dekan') {
                $surat->update([
                    'status' => 'menunggu_dekan',
                    'diverifikasi_tu_at' => $surat->diverifikasi_tu_at ?? now(),
                    'catatan_revisi' => null,
                ]);
                $msg = 'Surat disetujui TU & dikirim ke Dekan';
                $notifMessage = 'Pengajuan "' . $surat->jenisSurat->nama . '" telah disetujui oleh TU dan menunggu persetujuan Dekan.';

                $dekans = \App\Models\User::where('role', 'dekan')->get();

                foreach ($dekans as $d) {
                    pushNotif(
                        $d->id,
                        'Surat Menunggu Persetujuan',
                        'Pengajuan "' . $surat->jenisSurat->nama . '" menunggu persetujuan Anda',
                        '/dekan/surat/' . $surat->id
                    );
                }

            } else {

                // KHUSUS SURAT DOSEN → JANGAN FINAL DULU
                if ($surat->user->role === 'dosen') {

                    $surat->update([
                        'status' => 'menunggu_admin_final',
                        'diverifikasi_tu_at' => $surat->diverifikasi_tu_at ?? now(),
                        'catatan_revisi' => null,
                    ]);

                    $msg = 'Surat disetujui TU & menunggu finalisasi Admin';
                    $notifMessage = 'Pengajuan "' . $surat->jenisSurat->nama . '" telah disetujui oleh TU dan menunggu finalisasi Admin TU.';

                } else {

                    // MAHASISWA → BOLEH FINAL LANGSUNG
                    $surat->status = 'disetujui_final';
                    $surat->diverifikasi_tu_at = $surat->diverifikasi_tu_at ?? now();
                    $surat->catatan_revisi = null;
                    $surat->tanggal_disetujui_final = now();
                    $surat->qr_token = $surat->qr_token ?? Str::uuid();
                    $surat->penandatangan = 'Admin Fakultas';
                    $surat->save();

                    $surat->refresh();
                    $surat->load(['user','jenisSurat']);

                    // B-30: reservasi nomor + simpan hasil dalam satu transaksi.
                    DB::transaction(function () use ($surat) {
                        if (!$surat->nomor_surat) {
                            $surat->nomor_surat = generateNomorSurat($surat);
                            $surat->save();
                        }
                    });

                    $msg = 'Surat disetujui final';
                    $notifTitle = 'Surat Disetujui';
                }
            }

            // Permohonan ke Persetujuan
            if ($surat->jenisSurat->slug === 'surat-permohonan-aktif-akademik') {

                // set permohonan final
                $surat->update([
                    'status' => 'disetujui_final',
                    'diverifikasi_tu_at' => $surat->diverifikasi_tu_at ?? now(),
                    'catatan_revisi' => null,
                    'tanggal_disetujui_final' => now(),
                    'qr_token' => $surat->qr_token ?? Str::uuid(),
                ]);

                // AUTO BUAT SURAT PERSETUJUAN
                $jenisPersetujuan = JenisSurat::where(
                    'slug',
                    'surat-persetujuan-aktif-akademik'
                )->firstOrFail();

                $suratPersetujuan = SuratPengajuan::create([
                    'user_id' => $surat->user_id,
                    'jenis_surat_id' => $jenisPersetujuan->id,
                    'parent_id' => $surat->id,
                    'data' => [
                        'tanggal_permohonan_disetujui' => $surat->tanggal_disetujui_final,
                        'batas_pembayaran' => $surat->data['batas_pembayaran'],
                        'nominal_pembayaran' => $surat->data['nominal_pembayaran'],
                    ],
                    'status' => 'menunggu_kaprodi',
                ]);

                // NOTIFIKASI KAPRODI
                $kaprodis = \App\Models\User::where('role', 'kaprodi')
                    ->where('prodi', $surat->user->prodi)
                    ->get();

                foreach ($kaprodis as $k) {
                    pushNotif(
                        $k->id,
                        'Surat Persetujuan Aktif Akademik',
                        'Surat Persetujuan Aktif Akademik menunggu persetujuan Anda',
                        '/kaprodi/surat/' . $suratPersetujuan->id
                    );
                }

                // NOTIFIKASI KE MAHASISWA
                pushNotif(
                    $surat->user_id,
                    'Surat Persetujuan Aktif Dibuat',
                    'Surat Persetujuan Aktif Akademik telah dibuat dan menunggu persetujuan Kaprodi',
                    '/mahasiswa/surat/' . $suratPersetujuan->id
                );

                return redirect('/admin/dashboard')
                    ->with('success', 'Permohonan disetujui & surat persetujuan dibuat');
            }

            // === NOTIF KE PENGUSUL (DISETUJUI TU) ===
            $route = $surat->user->role === 'dosen'
                ? '/dosen/surat/' . $surat->id
                : '/mahasiswa/surat/' . $surat->id;

            pushNotif(
                $surat->user_id,
                $notifTitle,
                $notifMessage,
                $route
            );

            $dashboardRedirect = $surat->user->role === 'dosen' ? '/admin/dashboard-dosen' : '/admin/dashboard';

            return redirect($dashboardRedirect)->with('success', $msg);
        });

        /*
        |----------------------------------------------------------------------
        | B-24 A: VALIDASI FORMAT & KEUNIKAN NOMOR SURAT SEBELUM FINAL
        |----------------------------------------------------------------------
        */
        Route::post('/admin/surat/{id}/validasi-nomor', function ($id, Request $request, NomorSuratValidator $nomorValidator) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat'])->findOrFail($id);

            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }

            $nomor = (string) $request->input('nomor_surat', '');
            $result = $nomorValidator->validateForSurat($surat, $nomor, (int) Auth::id(), true);

            if (! $result['valid']) {
                return response()->json([
                    'valid' => false,
                    'status' => $result['status'],
                    'message' => $result['message'],
                    'errors' => [
                        'nomor_surat' => [$result['message']],
                    ],
                ], 422);
            }

            return response()->json([
                'valid' => true,
                'status' => $result['status'],
                'nomor_surat' => $result['normalized'],
                'message' => $result['message'],
            ]);
        })->name('admin.surat.validasi-nomor');

        /*
        |----------------------------------------------------------------------
        | B-24 B: GENERATE & SIMPAN DOKUMEN PDF FINAL KE STORAGE SERVER
        |----------------------------------------------------------------------
        */
        Route::post('/admin/surat/{id}/generate-pdf', function ($id, Request $request, SuratPdfService $pdfService) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat', 'personel'])->findOrFail($id);

            if ($surat->status === 'draf') {
                abort(400, 'PDF final tidak dapat dibuat untuk surat berstatus draf.');
            }

            $path = $pdfService->generateAndStore($surat, true);

            Log::info('[AUDIT_SURAT] Dokumen PDF final diterbitkan dan disimpan', [
                'surat_id' => $surat->id,
                'nomor_surat' => $surat->nomor_surat,
                'actor_id' => Auth::id(),
                'pdf_path' => $path,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'ok',
                    'message' => 'Dokumen PDF final berhasil dibuat dan disimpan.',
                    'pdf_path' => $path,
                    'pdf_generated_at' => optional($surat->pdf_generated_at)->toIso8601String(),
                ]);
            }

            return redirect()->back()->with('success', 'Dokumen PDF final berhasil dibuat dan disimpan.');
        })->name('admin.surat.generate-pdf');

        Route::post('/admin/surat/{id}/finalisasi', function (
            $id,
            Request $request,
            NomorSuratValidator $nomorValidator,
            SuratPdfService $pdfService
        ) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat', 'personel'])->findOrFail($id);

            // Surat berstatus draf tidak boleh diakses oleh Admin TU
            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }

            if (! in_array($surat->status, ['menunggu_admin_final', 'disetujui_kaprodi'], true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Surat belum berada pada tahap finalisasi Admin TU.',
                    ], 400);
                }

                return redirect('/admin/dashboard');
            }

            // VALIDASI INPUT DASAR
            $request->validate([
                'nomor_surat' => ['required', 'string', 'min:5', 'max:100'],
                'tanggal_ttd' => 'required|date',
            ], [
                'nomor_surat.required' => 'Nomor surat wajib diisi sebelum finalisasi.',
                'nomor_surat.min' => 'Format nomor surat tidak valid. Minimal 5 karakter.',
                'nomor_surat.max' => 'Format nomor surat tidak valid. Maksimal 100 karakter.',
            ]);

            // B-24 A: Validasi pola format resmi fakultas dan keunikan nomor surat + catat riwayat.
            $validasiNomor = $nomorValidator->validateForSurat(
                $surat,
                (string) $request->input('nomor_surat'),
                (int) Auth::id(),
                true
            );

            if (! $validasiNomor['valid']) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $validasiNomor['message'],
                        'errors' => [
                            'nomor_surat' => [$validasiNomor['message']],
                        ],
                    ], 422);
                }

                throw ValidationException::withMessages([
                    'nomor_surat' => $validasiNomor['message'],
                ]);
            }

            $nomorSuratBaru = $validasiNomor['normalized'];

            // =========================
            // Finalisasi surat
            // =========================
            $tanggalTTD = Carbon::parse($request->tanggal_ttd)
                ->setTimeFromTimeString(now()->format('H:i:s'));

            // B-30: nomor manual tetap dihitung dalam counter tahunan.
            app(NomorSuratGenerator::class)->syncNomor($surat, $nomorSuratBaru, $tanggalTTD);

            $surat->update([
                'status' => 'disetujui_final',
                'nomor_surat' => $nomorSuratBaru,
                'tanggal_disetujui_final' => $tanggalTTD,
                'penandatangan' => $surat->penandatangan ?: 'Dr. Ummi Azizah Rachmawati, M.Kom.',
                'qr_token' => $surat->qr_token ?? Str::uuid(),
            ]);

            // B-24 B: Buat dan simpan berkas PDF final di penyimpanan server.
            $pdfService->generateAndStore($surat->fresh(['user', 'jenisSurat', 'personel']), true);

            Log::info('[AUDIT_SURAT] Finalisasi surat oleh Admin TU', [
                'surat_id' => $surat->id,
                'nomor_surat' => $nomorSuratBaru,
                'actor_id' => Auth::id(),
            ]);

            // notif ke pengusul
            $targetUrl = $surat->user->role === 'dosen'
                ? '/dosen/surat/' . $surat->id
                : '/mahasiswa/surat/' . $surat->id;

            pushNotif(
                $surat->user_id,
                'Surat Telah Terbit',
                'Surat "' . $surat->jenisSurat->nama . '" telah selesai dan siap diunduh',
                $targetUrl
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'ok',
                    'message' => 'Surat berhasil difinalisasi dan PDF resmi telah diterbitkan.',
                    'nomor_surat' => $nomorSuratBaru,
                    'pdf_path' => $surat->fresh()->pdf_path,
                ]);
            }

            return redirect('/admin/dashboard')
                ->with('success', 'Surat berhasil difinalisasi');
        });

        Route::post('/admin/surat/{id}/tolak', function (Request $request, $id) {

            $surat = SuratPengajuan::findOrFail($id);

            if (! in_array($surat->status, ['menunggu', 'diverifikasi_tu'], true)) {
                return redirect('/admin/dashboard');
            }

            $validated = $request->validate([
                'alasan_tolak' => ['nullable', 'string', 'min:5', 'max:500', 'regex:/^[^<>]*$/'],
            ], [
                'alasan_tolak.regex' => 'Alasan penolakan tidak boleh mengandung tag HTML atau karakter khusus.',
                'alasan_tolak.min' => 'Alasan penolakan minimal 5 karakter.',
                'alasan_tolak.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]);

            $surat->update([
                'status' => 'ditolak',
                'alasan_tolak' => $validated['alasan_tolak'] ?? null,
            ]);

            // === NOTIF KE MAHASISWA/DOSEN (DITOLAK) ===
            $targetRole = $surat->user->role; // mahasiswa | dosen

            $url = $targetRole === 'mahasiswa'
                ? '/mahasiswa/surat/'.$surat->id
                : '/dosen/surat/'.$surat->id;

            pushNotif(
                $surat->user_id,
                'Surat Ditolak',
                'Pengajuan "' . $surat->jenisSurat->nama . '" ditolak'
                    . ($request->alasan_tolak ? ': '.$request->alasan_tolak : ''),
                $url
            );

            return redirect('/admin/dashboard')
                ->with('success', 'Surat ditolak admin');
        });

        // EXPORT LOG SURAT KE EXCEL
        Route::get('/admin/surat/export/excel', function (Request $request) {

            return Excel::download(
                new SuratPengajuanExport(
                    $request->status,
                    $request->prodi,
                    $request->jenis,
                    $request->sort,
                    $request->role
                ),
                'arsip-surat-'.$request->role.'-'.now()->format('Ymd_His').'.xlsx'
            );
        });

        Route::get('/admin/surat', function (Request $request) {

            // Draf tidak boleh ditampilkan di arsip dan antrean verifikasi Admin TU
            $query = SuratPengajuan::with(['user','jenisSurat'])->bukanDraf();

            // SEARCH
            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('nidn', 'like', '%'.$request->q.'%')
                        ->orWhere('npm', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            // STATUS
            if ($request->status) {
                $query->where('status', $request->status);
            }

            // PRODI
            if ($request->prodi) {
                $query->whereHas('user', fn($q) =>
                    $q->where('prodi', $request->prodi)
                );
            }

            // TANGGAL
            if ($request->tanggal) {
                $query->whereDate('updated_at', $request->tanggal);
            }

            // JENIS SURAT
            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            // ROLE (Mahasiswa / Dosen)
            if ($request->role) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('role', $request->role);
                });
            }

            // SORT
            $sort = $request->sort ?? 'desc';
            $query->orderBy('updated_at', $sort);

            $suratList = $query->get();
            $jenisSurat = JenisSurat::all();

            return view('admin.surat.log', compact(
                'suratList',
                'jenisSurat'
            ));
        });

    // Dashboard admin disposisi
    Route::get('/admin/disposisi', function() {

        $disposisiList = Disposisi::with(['surat','fromUser','toUser'])
            ->orderBy('created_at','desc')
            ->get(); // 🔥 TANPA WHERE

        return view('admin.disposisi.dashboard', compact('disposisiList'));
    });

    // EXPORT EXCEL DISPOSISI
    Route::get('/admin/disposisi/export/excel', function () {

        return Excel::download(
            new \App\Exports\DisposisiExport(),
            'disposisi-surat-masuk-'.now()->format('Ymd_His').'.xlsx'
        );

    });

    // Form buat disposisi baru
    Route::get('/admin/disposisi/create', function() {
        $users = User::whereIn('role',['dekan'])->get();
        return view('admin.disposisi.create', compact('users'));
    });

    // Simpan disposisi baru (ADMIN)
    Route::post('/admin/disposisi', function (Request $request) {

        $request->validate([
            'no_surat'          => 'required|string|max:100',
            'to_user_id'        => 'required|exists:users,id',
            'file'              => 'required|file|mimes:pdf,doc,docx',
            'perihal'           => 'required|string|max:255',
            'catatan'           => 'nullable|string',
            'tgl_surat'         => 'required|date',           // validasi tanggal surat
            'tgl_terima_surat'  => 'required|date',           // validasi tanggal diterima
            'nama_pengirim'     => 'required|string|max:255', // validasi nama pengirim
            'jumlah_pembayaran' => 'nullable|numeric',        // opsional, harus angka kalau diisi
            'pilihan_kirim'     => 'required|in:email,cetak', // validasi pilihan email/cetak
        ]);
        // 🔍 ambil user tujuan + validasi role
        $toUser = User::where('id', $request->to_user_id)
            ->whereIn('role', ['dosen', 'kaprodi', 'dekan'])
            ->first();

        if (!$toUser) {
            return back()
                ->withErrors(['to_user_id' => 'User tujuan tidak valid'])
                ->withInput();
        }

        // 📂 upload file
        $filePath = $request->file('file')->store('disposisi_files', 'public');

        // 📨 buat surat
        $surat = Surat::create([
            'no_surat'          => $request->no_surat,
            'perihal'           => $request->perihal,
            'file_path'         => $filePath,
            'created_by'        => Auth::id(),
            'jenis_surat_id'    => 1, // default
            'tgl_surat'         => $request->tgl_surat,          // input baru
            'tgl_terima_surat'  => $request->tgl_terima_surat,   // input baru
            'nama_pengirim'     => $request->nama_pengirim,      // input baru
            'jumlah_pembayaran' => $request->jumlah_pembayaran,  // opsional
            'pilihan_kirim'     => $request->pilihan_kirim, // validasi pilihan email/cetak
        ]);

        // 📌 buat disposisi
        $disposisi = Disposisi::create([
            'surat_id'     => $surat->id,
            'from_user_id' => Auth::id(),
            'to_user_id'   => $toUser->id,
            'prioritas'    => $request->prioritas,
            'catatan'      => $request->catatan,
            'status'       => 'terkirim',
        ]);

        // 🔔 notifikasi
        pushNotif(
            $toUser->id,
            'Disposisi Surat Masuk',
            'Ada disposisi baru dari ' . Auth::user()->name,
            '/disposisi/' . $disposisi->id
        );

        return redirect('/admin/disposisi')
            ->with('success', 'Disposisi berhasil dikirim');
    });


    });

    // Dashboard disposisi untuk semua role
    Route::get('/disposisi', function() {

        $user = Auth::user();

        // 🔥 KHUSUS DEKAN → lihat semua
        if ($user->role === 'dekan') {

            $disposisiList = Disposisi::with(['surat','fromUser','toUser'])
                ->orderBy('created_at','desc')
                ->get();

        } else {

            // 🔒 Dosen & Kaprodi hanya lihat yang terlibat
            $disposisiList = Disposisi::with(['surat','fromUser','toUser'])
                ->where(function($q) use ($user) {
                    $q->where('to_user_id', $user->id)
                    ->orWhere('from_user_id', $user->id);
                })
                ->orderBy('created_at','desc')
                ->get();
        }

        return view('disposisi.dashboard', compact('disposisiList'));
    });

    Route::get('/disposisi/{id}', function($id) {
        $disposisi = Disposisi::with(['surat','fromUser','toUser'])->findOrFail($id);
        $user = Auth::user();

        // 🔥 ADMIN & DEKAN BOLEH LIHAT SEMUA
        if (!in_array($user->role, ['admin','dekan'])) {

            if (
                $disposisi->to_user_id !== $user->id &&
                $disposisi->from_user_id !== $user->id
            ) {
                abort(403, 'Anda tidak memiliki akses ke disposisi ini.');
            }
        }

        // ✅ TAMBAHKAN INI
        $users = \App\Models\User::whereIn('role', ['dosen','kaprodi','dekan'])
            ->where('id', '!=', $disposisi->to_user_id) // jangan kirim ke diri sendiri
            ->get();

        \App\Models\Notification::where('user_id', Auth::id())
            ->where('url', '/disposisi/' . $id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return view('disposisi.detail', compact('disposisi', 'users'));
    });

    // Terima disposisi
    Route::post('/disposisi/{id}/terima', function($id) {
        $disposisi = Disposisi::with('surat')->findOrFail($id);

        if ($disposisi->to_user_id !== Auth::id() || Auth::user()->role === 'admin') {
            abort(403);
        }

        // ✅ disposisi selesai
        $disposisi->update([
            'status' => 'selesai'
        ]);

        // ✅ surat juga selesai
        if ($disposisi->surat) {
            $disposisi->surat->update([
                'status' => 'selesai'
            ]);
        }

        return back()->with('success','Disposisi diterima. Surat selesai.');
    });

   Route::post('/disposisi/{id}/lempar', function (Request $request, $id) {

        $request->validate([
            'to_user_id' => 'required|exists:users,id',
            'catatan'    => 'nullable|string',
        ]);

        $disposisi = Disposisi::findOrFail($id);

        // 🔒 hanya penerima aktif yang boleh lempar
        if (
            $disposisi->to_user_id !== Auth::id() ||
            $disposisi->status === 'selesai' ||
            Auth::user()->role === 'admin'
        ) {
            abort(403, 'Anda tidak memiliki akses.');
        }

        // ❌ tidak boleh kirim ke diri sendiri
        if ($request->to_user_id == Auth::id()) {
            return back()
                ->withErrors(['to_user_id' => 'Tidak boleh mengirim ke diri sendiri'])
                ->withInput();
        }

        $toUser = User::where('id', $request->to_user_id)
            ->whereIn('role', ['dosen', 'kaprodi', 'dekan'])
            ->first();

        if (!$toUser) {
            return back()
                ->withErrors(['to_user_id' => 'User tujuan tidak valid'])
                ->withInput();
        }

        // ✅ UPDATE record yang sama (TIDAK CREATE BARU)
        $disposisi->update([
            'from_user_id' => Auth::id(),
            'to_user_id'   => $toUser->id,
            'catatan'      => $request->catatan,
            'status'       => 'terkirim',
        ]);

        // 🔔 notif
        pushNotif(
            $toUser->id,
            'Disposisi Diteruskan',
            'Disposisi diteruskan oleh ' . Auth::user()->name,
            '/disposisi/' . $disposisi->id
        );

        return back()->with('success', 'Disposisi berhasil dikirim ke user lain.');
    });


    Route::post('/disposisi/{id}/kirim-admin', function (Request $request, $id) {

        $request->validate([
            'catatan' => 'nullable|string',
        ]);

        $disposisi = Disposisi::findOrFail($id);

        if (
            $disposisi->to_user_id !== Auth::id() ||
            $disposisi->status === 'selesai'
        ) {
            abort(403);
        }

        $admin = \App\Models\User::where('role', 'admin')->first();

        if (!$admin) {
            return back()->withErrors('Admin tidak ditemukan');
        }

        // ✅ UPDATE saja
        $disposisi->update([
            'from_user_id' => Auth::id(),
            'to_user_id'   => $admin->id,
            'catatan'      => $request->catatan,
            'status'       => 'terkirim',
        ]);

        pushNotif(
            $admin->id,
            'Disposisi ke Admin',
            'Disposisi diteruskan oleh ' . Auth::user()->name,
            '/disposisi/' . $disposisi->id
        );

        return back()->with('success', 'Disposisi berhasil dikirim ke admin.');
    });

    Route::post('/disposisi/{id}/upload-file', function (Request $request, $id) {

        $request->validate([
            'file_tambahan' => 'required|file|max:5120',
        ]);

        $disposisi = Disposisi::findOrFail($id);

        // 🔒 hanya admin & hanya disposisi miliknya
        if (
            Auth::user()->role !== 'admin' ||
            $disposisi->to_user_id !== Auth::id()
        ) {
            abort(403);
        }

        // ✅ SIMPAN FILE
        $path = $request->file('file_tambahan')
            ->store('disposisi_file_tambahan', 'public');

        // ✅ UPDATE KOLOM DISPOSISI (INI YANG KEMARIN GAK KEJADI)
        $disposisi->update([
            'file_tambahan' => $path
        ]);

        return redirect('/disposisi/'.$disposisi->id);
    });

    Route::post('/admin/disposisi/{id}/selesai', function ($id) {
        $disposisi = \App\Models\Disposisi::findOrFail($id);

        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $disposisi->status = 'selesai';
        $disposisi->save();

        // 🔍 cari pengirim asli / terakhir sebelum admin
        $previousDisposisi = \App\Models\Disposisi::where('surat_id', $disposisi->surat_id)
        ->where('to_user_id', Auth::id())       // penerima = admin
        ->where('from_user_id', '!=', Auth::id()) // dikirim oleh user biasa
        ->latest('created_at')
        ->first();

        if($previousDisposisi?->fromUser) {
            pushNotif(
                $previousDisposisi->fromUser->id,
                'Disposisi Selesai',
                'Disposisi "' . $disposisi->surat->no_surat . '" telah selesai oleh admin.',
                '/disposisi/' . $disposisi->id
            );
        }

        return redirect('/admin/disposisi')->with('success', 'Disposisi telah selesai.');
    })->middleware('role:admin');


    /*
    |--------------------------------------------------------------------------
    | KAPRODI
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:kaprodi')->group(function () {

        Route::get('/kaprodi/dashboard', function (Request $request) {

            // B-21: antrean Kaprodi mencakup surat tugas yang sudah Diverifikasi TU
            // (khusus pengusul dosen) dan surat yang sudah diteruskan Admin TU.
            $query = SuratPengajuan::with(['user','jenisSurat'])
                ->where(function ($q) {
                    $q->where('status', 'menunggu_kaprodi')
                        ->orWhere(function ($q2) {
                            $q2->where('status', 'diverifikasi_tu')
                                ->whereHas('user', fn ($u) => $u->where('role', 'dosen'));
                        });
                })
                ->whereHas('jenisSurat', function ($q) {
                    $q->whereJsonContains('alur', 'kaprodi');
                })
                ->whereHas('user', function ($q) {
                    $q->where('prodi', Auth::user()->prodi);
                });

            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('npm', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            $sort = $request->sort === 'asc' ? 'asc' : 'desc';
            $query->orderBy('created_at', $sort);

            $suratPengajuan = $query->get();
            $jenisSurat = JenisSurat::whereJsonContains('alur','kaprodi')->get();

            return view('kaprodi.dashboard', compact(
                'suratPengajuan',
                'jenisSurat'
            ));
        });

        /*
        |--------------------------------------------------------------------------
        | ARSIP SURAT FAKULTAS (READ ONLY) - KAPRODI
        |--------------------------------------------------------------------------
        */
        Route::get('/kaprodi/arsip-fakultas', function (Request $request) {

            $query = SuratPengajuan::with(['user','jenisSurat'])
                ->where('status', 'disetujui_final')
                ->whereHas('jenisSurat', function ($q) {
                    // surat fakultas = ada DEKAN di alur
                    $q->whereJsonContains('alur', 'dekan');
                })
                ->whereHas('user', function ($q) {
                    // FILTER PRODI KAPRODI LOGIN
                    $q->where('prodi', Auth::user()->prodi);
                });

            // FILTER OPSIONAL
            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            if ($request->tanggal) {
                $query->whereDate('tanggal_disetujui_final', $request->tanggal);
            }

            $suratList = $query
                ->orderBy('tanggal_disetujui_final', 'desc')
                ->get();

            $jenisSurat = JenisSurat::whereJsonContains('alur', 'dekan')->get();

            return view('kaprodi.arsip-fakultas', compact(
                'suratList',
                'jenisSurat'
            ));
        });


        /*
        |--------------------------------------------------------------------------
        | DETAIL ARSIP SURAT FAKULTAS - KAPRODI (READ ONLY)
        |--------------------------------------------------------------------------
        */
        Route::get('/kaprodi/arsip-fakultas/{id}', function ($id) {

            $surat = SuratPengajuan::with(['user','jenisSurat'])
                ->where('status', 'disetujui_final')
                ->whereHas('jenisSurat', function ($q) {
                    // surat fakultas = ada dekan
                    $q->whereJsonContains('alur', 'dekan');
                })
                ->whereHas('user', function ($q) {
                    // filter prodi kaprodi login
                    $q->where('prodi', Auth::user()->prodi);
                })
                ->findOrFail($id);

            return view('surat.detail', compact('surat'));
        });


        // Kaprodi menyetujui / tolak

        Route::get('/kaprodi/surat/{id}', function ($id) {

            // AUTO MARK NOTIF AS READ (KAPRODI)

            \App\Models\Notification::where('user_id', Auth::id())
                ->where('url', '/kaprodi/surat/' . $id)
                ->where('is_read', false)
                ->update(['is_read'=>true,'read_at'=>now()]);

            // B-21: Kaprodi hanya boleh membuka surat pada prodinya sendiri.
            $surat = SuratPengajuan::with(['user','jenisSurat'])->find($id);

            if (! $surat) {
                abort(404);
            }

            if ((string) $surat->user?->prodi !== (string) Auth::user()->prodi) {
                abort(403, 'Anda tidak memiliki akses ke surat dari program studi lain.');
            }

            if (! in_array('kaprodi', (array) ($surat->jenisSurat?->alur ?? []), true)) {
                abort(403, 'Surat ini tidak berada pada alur persetujuan Kaprodi.');
            }

            return view('surat.detail', compact('surat'));
        });

        Route::post('/kaprodi/surat/{id}/setujui', function ($id) {

            $surat = SuratPengajuan::with(['user','jenisSurat'])
                ->findOrFail($id);

            // B-21: tolak akses lintas prodi dengan 403.
            if ((string) $surat->user?->prodi !== (string) Auth::user()->prodi) {
                abort(403, 'Anda tidak memiliki akses ke surat dari program studi lain.');
            }

            if (! in_array('kaprodi', (array) ($surat->jenisSurat?->alur ?? []), true)) {
                abort(403, 'Surat ini tidak berada pada alur persetujuan Kaprodi.');
            }

            // B-21: surat tugas (pengusul dosen) dapat disetujui langsung dari
            // status Diverifikasi TU. Surat lain tetap menunggu diteruskan Admin TU.
            $statusDiizinkan = $surat->user->role === 'dosen'
                ? ['diverifikasi_tu', 'menunggu_kaprodi']
                : ['menunggu_kaprodi'];

            if (! in_array($surat->status, $statusDiizinkan, true)) {
                return redirect('/kaprodi/dashboard')
                    ->with('error', 'Surat tidak berada pada tahap persetujuan Kaprodi.');
            }

            // B-21: persetujuan surat tugas dosen berhenti di status Disetujui Kaprodi.
            if ($surat->user->role === 'dosen') {
                $surat->update([
                    'status' => 'disetujui_kaprodi',
                    'alasan_tolak' => null,
                ]);

                pushNotif(
                    $surat->user_id,
                    'Surat Disetujui Kaprodi',
                    'Surat tugas "' . $surat->jenisSurat->nama . '" telah disetujui Kaprodi.',
                    '/dosen/surat/' . $surat->id
                );

                // Beri tahu Admin TU bahwa surat siap difinalisasi.
                foreach (\App\Models\User::where('role', 'admin')->get() as $admin) {
                    pushNotif(
                        $admin->id,
                        'Surat Tugas Disetujui Kaprodi',
                        'Surat tugas "' . $surat->jenisSurat->nama . '" dari ' . $surat->user->name
                            . ' telah disetujui Kaprodi dan siap difinalisasi.',
                        '/admin/surat/' . $surat->id
                    );
                }

                return redirect('/kaprodi/dashboard')
                    ->with('success', 'Surat tugas disetujui Kaprodi');
            }

            // JIKA PERLU DEKAN
            if ($surat->jenisSurat->perlu_dekan) {
                $surat->update(['status' => 'menunggu_dekan']);

                // ================================
                // NOTIF KE DEKAN
                // ================================
                foreach (\App\Models\User::where('role','dekan')->get() as $d) {
                    pushNotif(
                        $d->id,
                        'Surat Menunggu Persetujuan',
                        'Pengajuan "' . $surat->jenisSurat->nama . '" menunggu persetujuan Anda',
                        '/dekan/surat/' . $surat->id
                    );
                }
                return redirect('/kaprodi/dashboard')
                    ->with('success', 'Surat dikirim ke Dekan');
            }

            // FINAL DI KAPRODI (QR Kaprodi)
            $surat->status = 'disetujui_final';
            $surat->tanggal_disetujui_final = now();
            $surat->qr_token = $surat->qr_token ?? Str::uuid();
            $surat->penandatangan = namaKaprodi($surat->user->prodi);
            $surat->save();

            $surat->refresh();
            $surat->load(['user','jenisSurat']);

            // B-30: reservasi nomor + simpan hasil dalam satu transaksi.
            DB::transaction(function () use ($surat) {
                if (!$surat->nomor_surat) {
                    $surat->nomor_surat = generateNomorSurat($surat);
                    $surat->save();
                }
            });

            // ================================
            // NOTIF KE MAHASISWA
            // ================================
            pushNotif(
                $surat->user_id,
                'Surat Disetujui',
                'Pengajuan "' . $surat->jenisSurat->nama . '" telah disetujui Kaprodi',
                '/mahasiswa/surat/'.$surat->id
            );

            return redirect('/kaprodi/dashboard')
                ->with('success', 'Surat disetujui');
        });

        Route::post('/kaprodi/surat/{id}/tolak', function (Request $request, $id) {

            $surat = SuratPengajuan::with(['user','jenisSurat'])->findOrFail($id);

            // B-21: tolak akses lintas prodi dengan 403.
            if ((string) $surat->user?->prodi !== (string) Auth::user()->prodi) {
                abort(403, 'Anda tidak memiliki akses ke surat dari program studi lain.');
            }

            if (! in_array('kaprodi', (array) ($surat->jenisSurat?->alur ?? []), true)) {
                abort(403, 'Surat ini tidak berada pada alur persetujuan Kaprodi.');
            }

            $statusDiizinkan = $surat->user->role === 'dosen'
                ? ['diverifikasi_tu', 'menunggu_kaprodi']
                : ['menunggu_kaprodi'];

            if (! in_array($surat->status, $statusDiizinkan, true)) {
                return redirect('/kaprodi/dashboard')
                    ->with('error', 'Surat tidak berada pada tahap persetujuan Kaprodi.');
            }

            // B-21: padatkan spasi lebih dulu agar catatan hanya berisi spasi
            // tidak lolos validasi dan panjang minimal dihitung dari teks asli.
            $request->merge([
                'alasan_tolak' => TextNormalizer::collapse((string) $request->input('alasan_tolak')),
            ]);

            // B-21: catatan penolakan wajib dan harus terbaca.
            $validated = $request->validate([
                'alasan_tolak' => ['required', 'string', 'min:5', 'max:500', 'regex:/^[^<>]*$/'],
            ], [
                'alasan_tolak.required' => 'Alasan penolakan wajib diisi.',
                'alasan_tolak.regex' => 'Alasan penolakan tidak boleh mengandung tag HTML atau karakter khusus.',
                'alasan_tolak.min' => 'Alasan penolakan minimal 5 karakter.',
                'alasan_tolak.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]);

            $catatan = $validated['alasan_tolak'];

            $surat->update([
                'status' => 'ditolak',
                'alasan_tolak' => $catatan,
            ]);

            // ================================
            // NOTIF KE PENGUSUL
            // ================================
            $route = $surat->user->role === 'dosen'
                ? '/dosen/surat/' . $surat->id
                : '/mahasiswa/surat/' . $surat->id;

            pushNotif(
                $surat->user_id,
                'Surat Ditolak',
                'Pengajuan "' . $surat->jenisSurat->nama . '" ditolak oleh Kaprodi: ' . $catatan,
                $route
            );

            return redirect('/kaprodi/dashboard')
                ->with('success', 'Surat ditolak');
        });

        // LOG SURAT KAPRODI
        Route::get('/kaprodi/surat', function (Request $request) {

            $query = SuratPengajuan::with(['user','jenisSurat'])
                ->whereIn('status', ['disetujui_final','disetujui_kaprodi','ditolak'])
                ->whereHas('jenisSurat', function ($q) {
                    $q->whereJsonContains('alur', 'kaprodi');
                })
                ->whereHas('user', function ($q) {
                    $q->where('prodi', Auth::user()->prodi);
                });

            // SEARCH
            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('npm', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            // STATUS
            if ($request->status) {
                $query->where('status', $request->status);
            }

            // FILTER JENIS SURAT
            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            // FILTER TANGGAL
            if ($request->tanggal) {
                $query->whereDate('updated_at', $request->tanggal);
            }

            // SORT
            $sort = $request->sort ?? 'desc';
            $query->orderBy('updated_at', $sort);

            $suratList = $query->get();

            $jenisSurat = JenisSurat::whereJsonContains('alur','kaprodi')->get();

            return view('kaprodi.surat.log', compact(
                'suratList',
                'jenisSurat'
            ));
        });

    });

    /*
    |--------------------------------------------------------------------------
    | DEKAN
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:dekan')->group(function () {

        // ================= DASHBOARD DEKAN - MAHASISWA ================= --BARU--
        Route::get('/dekan/dashboard', function (Request $request) {

            $roleTarget = 'mahasiswa';

            $query = SuratPengajuan::with(['user', 'jenisSurat'])
                ->where('status', 'menunggu_dekan')
                ->whereHas('jenisSurat', function ($q) {
                    $q->whereJsonContains('alur', 'dekan');
                })
                ->whereHas('user', function ($q) use ($roleTarget) {
                    $q->where('role', $roleTarget);
                });


            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('npm', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            $sort = $request->sort === 'asc' ? 'asc' : 'desc';
            $query->orderBy('created_at', $sort);

            $suratPengajuan = $query->get();
            $jenisSurat = JenisSurat::whereJsonContains('alur','dekan')->get();

            // ✅ JENIS SURAT KHUSUS MAHASISWA
            $jenisSurat = JenisSurat::where('target_user', $roleTarget)->get();
            // contoh kolom: untuk_role = mahasiswa / dosen

            return view('dekan.dashboard', compact(
                'suratPengajuan',
                'jenisSurat'
            ));
        })->middleware(['auth','role:dekan']);

        // ================= DASHBOARD DEKAN - DOSEN ================= --BARU--
        Route::get('/dekan/dashboard-dosen', function (Request $request) {

            $roleTarget = 'dosen';

            $query = SuratPengajuan::with(['user', 'jenisSurat'])
                ->where('status', 'menunggu_dekan')
                ->whereHas('jenisSurat', function ($q) {
                    $q->whereJsonContains('alur', 'dekan');
                })
                ->whereHas('user', function ($q) use ($roleTarget) {
                    $q->where('role', $roleTarget);
                });

            //  SEARCH
            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('nidn', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            $sort = $request->sort === 'asc' ? 'asc' : 'desc';
            $query->orderBy('created_at', $sort);

            $suratPengajuan = $query->get();
            $jenisSurat = JenisSurat::whereJsonContains('alur','dekan')->get();

            // ✅ JENIS SURAT KHUSUS DOSEN
            $jenisSurat = JenisSurat::where('target_user', $roleTarget)->get();

            return view('dekan.dashboard-dosen', compact(
                'suratPengajuan',
                'jenisSurat'
            ));

        })->middleware(['auth','role:dekan']);

        Route::get('/dekan/surat/{id}', function ($id) {

            // ================================
            // AUTO MARK NOTIF AS READ (DEKAN)
            // ================================
            \App\Models\Notification::where('user_id', Auth::id())
                ->where('url', '/dekan/surat/' . $id)
                ->where('is_read', false)
                ->update(['is_read'=>true,'read_at'=>now()]);

            $surat = SuratPengajuan::with(['user', 'jenisSurat', 'pemutusDekan'])
                    ->whereHas('jenisSurat', fn ($q) =>
                        $q->whereJsonContains('alur','dekan')
                    )
                    ->findOrFail($id);

                return view('surat.detail', compact('surat'));
            });

        Route::post('/dekan/surat/{id}/setujui', function (
            $id,
            Request $request,
            NomorSuratValidator $nomorValidator,
            SuratPdfService $pdfService
        ) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat', 'personel'])->findOrFail($id);

            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }

            if ($surat->status !== 'menunggu_dekan') {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Surat tidak berada pada antrean persetujuan Dekan.',
                    ], 422);
                }

                return redirect('/dekan/dashboard');
            }

            $waktuKeputusan = now();

            // ============================
            // JIKA DOSEN → KIRIM KE ADMIN FINALISASI
            // ============================
            if ($surat->user->role === 'dosen') {
                $surat->update([
                    'status' => 'menunggu_admin_final',
                    'diputuskan_dekan_at' => $waktuKeputusan,
                    'diputuskan_dekan_oleh' => Auth::id(),
                    'keputusan_dekan' => 'disetujui',
                    'alasan_tolak' => null,
                ]);

                Log::info('[AUDIT_SURAT] Keputusan akhir Dekan: disetujui (lanjut finalisasi Admin TU)', [
                    'surat_id' => $surat->id,
                    'actor_id' => Auth::id(),
                    'diputuskan_dekan_at' => $waktuKeputusan->toIso8601String(),
                ]);

                foreach (\App\Models\User::where('role', 'admin')->get() as $admin) {
                    pushNotif(
                        $admin->id,
                        'Finalisasi Surat Dosen',
                        'Surat dosen "' . $surat->jenisSurat->nama . '" menunggu finalisasi',
                        '/admin/surat/' . $surat->id
                    );
                }

                return redirect('/dekan/dashboard')
                    ->with('success', 'Surat disetujui & dikirim ke Admin');
            }

            // ============================
            // JIKA MAHASISWA → LANGSUNG FINAL
            // ============================
            // B-30: nomor direservasi dan status final disimpan dalam satu
            // transaksi. Waktu keputusan dipakai untuk tahun/bulan penomoran.
            $nomorSurat = null;
            DB::transaction(function () use ($surat, $waktuKeputusan, &$nomorSurat) {
                $nomorSurat = generateNomorSurat($surat, $waktuKeputusan);

                $surat->status = 'disetujui_final';
                $surat->diputuskan_dekan_at = $waktuKeputusan;
                $surat->diputuskan_dekan_oleh = Auth::id();
                $surat->keputusan_dekan = 'disetujui';
                $surat->alasan_tolak = null;
                $surat->tanggal_disetujui_final = $waktuKeputusan;
                $surat->nomor_surat = $nomorSurat;
                $surat->qr_token = $surat->qr_token ?? Str::uuid();
                $surat->penandatangan = Auth::user()->name ?: 'Dr. Ummi Azizah Rachmawati, M.Kom.';
                $surat->save();
            });

            if ($nomorSurat !== null) {
                $nomorValidator->validateForSurat($surat, $nomorSurat, (int) Auth::id(), true);
                $pdfService->generateAndStore($surat->fresh(['user', 'jenisSurat', 'personel']), true);
            }

            Log::info('[AUDIT_SURAT] Keputusan akhir Dekan: disetujui final', [
                'surat_id' => $surat->id,
                'nomor_surat' => $nomorSurat,
                'actor_id' => Auth::id(),
                'diputuskan_dekan_at' => $waktuKeputusan->toIso8601String(),
            ]);

            pushNotif(
                $surat->user_id,
                'Surat Disetujui',
                'Pengajuan "' . $surat->jenisSurat->nama . '" telah disetujui dan siap diunduh',
                '/mahasiswa/surat/' . $surat->id
            );

            return redirect('/dekan/dashboard')
                ->with('success', 'Surat mahasiswa disetujui final');
        });

        Route::post('/dekan/surat/{id}/tolak', function (Request $request, $id) {
            $surat = SuratPengajuan::with(['user', 'jenisSurat'])->findOrFail($id);

            if ($surat->status === 'draf') {
                abort(404, 'Surat masih berstatus draf oleh pengusul.');
            }

            if ($surat->status !== 'menunggu_dekan') {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Surat tidak berada pada antrean persetujuan Dekan.',
                    ], 422);
                }

                return redirect('/dekan/dashboard');
            }

            // Normalisasi spasi sebelum validasi agar alasan berisi spasi saja tetap ditolak.
            $request->merge([
                'alasan_tolak' => TextNormalizer::collapse((string) $request->input('alasan_tolak', '')),
            ]);

            $validated = $request->validate([
                'alasan_tolak' => ['required', 'string', 'min:5', 'max:500', 'regex:/^[^<>]*$/'],
            ], [
                'alasan_tolak.required' => 'Alasan penolakan wajib diisi oleh Dekan.',
                'alasan_tolak.regex' => 'Alasan penolakan tidak boleh mengandung tag HTML atau karakter khusus.',
                'alasan_tolak.min' => 'Alasan penolakan minimal 5 karakter.',
                'alasan_tolak.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]);

            $waktuKeputusan = now();

            $surat->update([
                'status' => 'ditolak',
                'alasan_tolak' => $validated['alasan_tolak'],
                'diputuskan_dekan_at' => $waktuKeputusan,
                'diputuskan_dekan_oleh' => Auth::id(),
                'keputusan_dekan' => 'ditolak',
            ]);

            Log::info('[AUDIT_SURAT] Keputusan akhir Dekan: ditolak', [
                'surat_id' => $surat->id,
                'actor_id' => Auth::id(),
                'diputuskan_dekan_at' => $waktuKeputusan->toIso8601String(),
            ]);

            $route = $surat->user->role === 'dosen'
                ? '/dosen/surat/' . $surat->id
                : '/mahasiswa/surat/' . $surat->id;

            pushNotif(
                $surat->user_id,
                'Surat Ditolak',
                'Pengajuan "' . $surat->jenisSurat->nama . '" ditolak oleh Dekan: ' . $validated['alasan_tolak'],
                $route
            );

            return redirect('/dekan/dashboard')
                ->with('success', 'Surat ditolak');
        });
        // LOG SURAT DEKAN
        Route::get('/dekan/surat', function (Request $request) {

            $query = SuratPengajuan::with(['user','jenisSurat'])
                ->whereIn('status', ['disetujui_final','ditolak'])
                ->whereHas('jenisSurat', function ($q) {
                    $q->whereJsonContains('alur', 'dekan');
                });

            // FILTER & SEARCH
            if ($request->q) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($u) use ($request) {
                        $u->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('nidn', 'like', '%'.$request->q.'%')
                        ->orWhere('npm', 'like', '%'.$request->q.'%');
                    })
                    ->orWhereHas('jenisSurat', function ($j) use ($request) {
                        $j->where('nama', 'like', '%'.$request->q.'%');
                    });
                });
            }

            if ($request->status) {
                $query->where('status', $request->status);
            }

            if ($request->jenis) {
                $query->where('jenis_surat_id', $request->jenis);
            }

            if ($request->tanggal) {
                $query->whereDate('updated_at', $request->tanggal);
            }

            $sort = $request->sort ?? 'desc';
            $query->orderBy('updated_at', $sort);

            $suratList = $query->get();
            $jenisSurat = JenisSurat::whereJsonContains('alur','dekan')->get();

            return view('dekan.surat.log', compact(
                'suratList',
                'jenisSurat'
            ));
        });
    });

    Route::get('/profile', function () {
        return view('profile.index', [
            'user' => Auth::user()
        ]);
    })->name('profile.index');

    Route::get('/profile/edit', function () {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    })->middleware('auth')->name('profile.edit');

    Route::post('/profile/update', function (Request $request) {

    /** @var \App\Models\User $user */
    $user = Auth::user();

    // ===============================
    // VALIDASI DASAR (SEMUA ROLE)
    // ===============================
    $rules = [
        // 'email' => 'nullable|email|users,email,' . $user->id,
        'email' => 'nullable|email',
        'telephonenumber' => 'nullable|string|max:20',
    ];

    // ===============================
    // KHUSUS DOSEN → BOLEH EDIT
    // ===============================
    if ($user->role === 'dosen') {
        $rules['name']  = 'required|string|max:255';
        $rules['prodi'] = 'nullable|in:TI,PdSI';
    }

    // ===============================
    // KHUSUS ADMIN → GANTI PASSWORD
    // ===============================
    if ($user->role === 'admin') {
        $rules['password'] = 'nullable|min:6|confirmed';
    }

    $validated = $request->validate($rules);

    // ===============================
    // DATA UMUM
    // ===============================
    $data = [
        'email' => $validated['email'],
        'telephonenumber' => $validated['telephonenumber'] ?? $user->telephonenumber,
    ];

    // ===============================
    // UPDATE DOSEN
    // ===============================
    if ($user->role === 'dosen') {
        $data['name']  = $validated['name'];
        $data['prodi'] = $validated['prodi'];
    }

    // ===============================
    // UPDATE PASSWORD ADMIN
    // ===============================
    if ($user->role === 'admin' && !empty($validated['password'])) {
        $data['password'] = Hash::make($validated['password']);
    }

    $user->update($data);

    return back()->with('success', 'Profil berhasil diperbarui');
})->middleware('auth');

    /*
    |--------------------------------------------------------------------------
    | ADMINISTRATOR (SUPER ADMIN)
    |--------------------------------------------------------------------------
    | TUGAS:
    | - Membuat akun admin / kaprodi / dekan
    | - Melihat & menghapus akun tersebut
    */

    Route::middleware(['auth', 'role:administrator'])->group(function () {

        // ================= DASHBOARD ADMINISTRATOR =================
        Route::get('/administrator/dashboard', function () {

            // B-04: Super Admin melihat seluruh akun yang terdaftar beserta role aktif.
            $users = User::orderBy('name')->get();

            // B-04: tampilkan jejak audit perubahan role terakhir.
            $roleLogs = RoleAuditLog::with(['actor', 'targetUser'])
                ->latest('created_at')
                ->limit(20)
                ->get();

            return view('administrator.dashboard', compact('users', 'roleLogs'));
        });

        // ================= FORM TAMBAH AKUN =================
        Route::get('/administrator/tambah-akun', function () {
            return view('administrator.tambah-akun');
        });

        // ================= SIMPAN AKUN BARU =================
        Route::post('/administrator/simpan-akun', function (Request $request) {

            $request->validate([
                'name'     => 'required|string|max:255',
                'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
                'email'    => 'required|email|unique:users,email',
                'password' => 'required|min:6',
                'role'     => 'required|in:admin,kaprodi,dekan',
                // khusus kaprodi
                'prodi'    => 'nullable|required_if:role,kaprodi|in:TI,PdSI',
            ], [
                'username.regex' => 'Format username tidak valid. Hanya boleh memuat huruf, angka, titik, dan tanda hubung (-).',
                'username.min'   => 'Username minimal terdiri dari 3 karakter.',
                'username.max'   => 'Username maksimal terdiri dari 30 karakter.',
            ]);

            User::create([
                'name'     => $request->name,
                'username' => $request->username,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => $request->role,
                'prodi'    => $request->role === 'kaprodi' ? $request->prodi : null,
            ]);

            return redirect('/administrator/dashboard')
                ->with('success', 'Akun berhasil ditambahkan');

        })->middleware(['auth', 'role:administrator']);

        // ================= UBAH ROLE AKUN =================
        Route::post('/administrator/ubah-role/{id}', function (Request $request, $id) {

            // B-04: role yang dapat dialokasikan Super Admin.
            $daftarRole = ['mahasiswa', 'dosen', 'admin', 'kaprodi', 'dekan', 'administrator'];

            $request->validate([
                'role'  => ['required', Rule::in($daftarRole)],
                'prodi' => ['nullable', 'required_if:role,kaprodi', 'in:TI,PdSI'],
            ]);

            // B-04: Super Admin dapat mengubah role akun pengguna mana pun.
            $target = User::findOrFail($id);

            $oldRole = $target->role;
            $newRole = $request->role;

            // B-04: Sistem mencegah Super Admin menurunkan role akunnya sendiri.
            if ($target->id === Auth::id() && $newRole !== 'administrator') {
                abort(403, 'Anda tidak dapat menurunkan role akun Anda sendiri.');
            }

            if ($oldRole === $newRole) {
                return back()->with('success', 'Role tidak berubah');
            }

            $target->update([
                'role'  => $newRole,
                'prodi' => $newRole === 'kaprodi' ? $request->prodi : $target->prodi,
            ]);

            // Jejak audit tersimpan di database agar dapat ditampilkan pada dashboard.
            RoleAuditLog::create([
                'actor_id'       => Auth::id(),
                'target_user_id' => $target->id,
                'role_lama'      => $oldRole,
                'role_baru'      => $newRole,
                'ip_address'     => $request->ip(),
            ]);

            SecurityAuditLogger::logRoleChanged(
                Auth::user(),
                $target,
                $oldRole,
                $newRole,
                $request
            );

            return back()->with('success', 'Role akun berhasil diubah');
        });

        // ================= HAPUS AKUN =================
        Route::delete('/administrator/hapus-akun/{id}', function ($id) {

            // B-04: dashboard menampilkan seluruh akun; cegah penghapusan akun sendiri.
            if ((int) $id === Auth::id()) {
                abort(403, 'Anda tidak dapat menghapus akun Anda sendiri.');
            }

            User::where('id', $id)->delete();

            return back()->with('success', 'Akun berhasil dihapus');
        });

    });

});
