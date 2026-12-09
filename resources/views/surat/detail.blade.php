@extends('layouts.app')

@section('content')

@php
    $user = auth()->user();
    $fallbackKembaliUrl = match ($user->role) {
        'admin' => $surat->user->role === 'dosen' ? '/admin/dashboard-dosen' : '/admin/dashboard',
        'kaprodi' => '/kaprodi/dashboard',
        'dekan' => '/dekan/dashboard',
        'dosen' => '/dosen/dashboard',
        'mahasiswa' => '/mahasiswa/dashboard',
        default => '/',
    };
    $previousUrl = url()->previous();
    $kembaliUrl = ($previousUrl && $previousUrl !== url()->current())
        ? $previousUrl
        : url($fallbackKembaliUrl);
@endphp

{{-- ================= HEADER ================= --}}
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-700">
            Detail Surat
        </h2>
        <p class="text-sm text-gray-500">
            {{ $surat->jenisSurat->nama }}
        </p>
    </div>

    {{-- PENTING: tombol kembali SELALU ADA (read-only / aksi) --}}
    <a href="{{ $kembaliUrl }}"
       class="bg-gray-200 hover:bg-gray-300 px-4 py-2 rounded text-sm">
        Kembali
    </a>
</div>

{{-- ================= INFO SURAT ================= --}}
<div class="bg-white rounded shadow p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">
        Informasi Surat
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">

        <div>
            <p class="text-gray-600">Status</p>
            @php
                $badge = statusBadgeMeta((string) $surat->status);
                $statusLabel = $surat->user->role === 'dosen'
                    ? statusDosen($surat->status)
                    : statusMahasiswa($surat->status);
            @endphp
            <span class="inline-block mt-1 {{ $badge['class'] }}"
                  style="background-color: {{ $badge['bg'] }}; color: {{ $badge['fg'] }};"
                  data-status-badge>
                {{ $statusLabel }}
            </span>
            {{-- B-25: timeline tahap status (tampilan detail statis) --}}
            <x-status-timeline
                :status="$surat->status"
                :alur="$surat->jenisSurat?->alur ?? []"
                :label="$statusLabel"
            />
        </div>

        @if($surat->nomor_surat)
        <div>
            <p class="text-gray-500">Nomor Surat</p>
            <p class="font-medium">{{ $surat->nomor_surat }}</p>
        </div>
        @endif

        <div>
            <p class="text-gray-500">Tanggal Pengajuan</p>
            <p class="font-medium">
                {{ $surat->created_at->translatedFormat('d M Y H:i') }}
            </p>
        </div>

        {{-- hanya muncul jika DISETUJUI --}}
        @if($surat->status === 'disetujui_final')
        <div>
            <p class="text-gray-600">Tanggal Persetujuan</p>
            <p class="font-medium text-gray-900">
                {{ optional($surat->tanggal_disetujui_final)->translatedFormat('d M Y H:i') }}
            </p>
        </div>
        @endif

        {{-- B-23 A: Timestamp keputusan akhir Dekan --}}
        @if($surat->diputuskan_dekan_at)
        <div>
            <p class="text-gray-600">Keputusan Akhir Dekan</p>
            <p class="font-medium text-gray-900">
                {{ ucfirst((string) $surat->keputusan_dekan) }}
                @if($surat->pemutusDekan)
                    oleh {{ $surat->pemutusDekan->name }}
                @endif
                ({{ $surat->diputuskan_dekan_at->translatedFormat('d M Y H:i') }})
            </p>
        </div>
        @endif

        {{-- B-24 B: Status berkas PDF final --}}
        @if($surat->pdf_path)
        <div>
            <p class="text-gray-600">Berkas PDF Resmi</p>
            <p class="font-medium text-green-800">
                Tersimpan di server ({{ optional($surat->pdf_generated_at)->translatedFormat('d M Y H:i') ?? 'Siap diunduh' }})
            </p>
        </div>
        @endif

        {{-- hanya muncul jika DITOLAK --}}
        @if($surat->status === 'ditolak' && $surat->alasan_tolak)
        <div class="md:col-span-2">
            <p class="text-gray-600">Alasan Penolakan</p>
            <p class="text-red-700 font-medium">
                {{ $surat->alasan_tolak }}
            </p>
        </div>
        @endif

        {{-- B-20: Catatan Revisi Admin TU --}}
        @if($surat->catatan_revisi)
        <div class="md:col-span-2">
            <p class="text-gray-600">Catatan Revisi TU</p>
            <p class="text-amber-900 bg-amber-50 border border-amber-300 rounded px-3 py-2 font-medium mt-1">
                {{ $surat->catatan_revisi }}
            </p>
        </div>
        @endif
    </div>
</div>

{{-- ================= INFO ================= --}}
<div class="bg-white rounded shadow p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">
        Informasi Pengaju 
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        <div>
            <p class="text-gray-500">Nama</p>
            <p class="font-medium">{{ $surat->user->name }}</p>
        </div>

        <div>
            @if($surat->user->role === 'mahasiswa')
                <p class="text-gray-500">NPM</p>
                <p class="font-medium">{{ $surat->user->npm }}</p>
            @elseif($surat->user->role === 'dosen')
                <p class="text-gray-500">NIK</p>
                <p class="font-medium">{{ $surat->user->nidn ?? '-' }}</p>
            @endif
        </div>

        <div>
            @if($surat->user->role === 'mahasiswa')
            <p class="text-gray-500">Program Studi</p>
            <p class="font-medium">
                {{ namaProdi($surat->user->prodi) }}
            </p>
            @endif
        </div>
    </div>
</div>

{{-- ================= LAMPIRAN ================= --}}
@if($surat->lampiran->count())
<div class="bg-white rounded shadow p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4">
        Lampiran Dokumen
    </h3>

    <ul class="space-y-2 text-sm">
        @foreach($surat->lampiran as $file)
            <li class="flex items-center justify-between">
                <span>{{ $file->nama_file_asli }}</span>

                <a href="{{ asset('storage/'.$file->path_file) }}"
                   target="_blank"
                   class="text-blue-600 hover:underline">
                    Lihat
                </a>
            </li>
        @endforeach
    </ul>
</div>
@endif

{{-- ================= DAFTAR ANGGOTA KEGIATAN ================= --}}
@include('surat.partials.detail-personel', ['surat' => $surat])

{{-- ================= PREVIEW ================= --}}
<div class="-mx-6 bg-gray-100 py-10">
    <h3 class="font-semibold text-gray-700 mb-4 px-6">
        Preview Surat
    </h3>

    {{-- SURAT MAGANG --}}
    @if($surat->jenisSurat->slug === 'surat-permohonan-magang')
        @include(
            'preview.magang.' . $surat->data['tipe_magang'],
            ['surat' => $surat]
        )

    {{-- SURAT DOSEN --}}
    @elseif(
        $surat->user->role === 'dosen' &&
        view()->exists('preview.dosen.' . $surat->jenisSurat->slug)
    )
        @include('preview.dosen.' . $surat->jenisSurat->slug, ['surat' => $surat])    

    {{-- DEFAULT SURAT LAIN --}}
    @elseif(view()->exists('preview.' . $surat->jenisSurat->slug))
        @include('preview.' . $surat->jenisSurat->slug)

    @else
        <p class="text-gray-500 italic text-sm px-6">
            Preview surat belum tersedia
        </p>
    @endif
</div>

{{-- ================= AKSI ================= --}}
@if($errors->has('catatan_revisi'))
    <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
        {{ $errors->first('catatan_revisi') }}
    </div>
@endif

@if($errors->has('alasan_tolak'))
    <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
        {{ $errors->first('alasan_tolak') }}
    </div>
@endif

@if($errors->has('nomor_surat'))
    <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
        {{ $errors->first('nomor_surat') }}
    </div>
@endif

<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ $kembaliUrl }}"
       class="sakti-touch-target inline-flex items-center bg-gray-200 hover:bg-gray-300 text-gray-900 px-4 py-2 rounded-lg text-sm font-semibold">
        Kembali
    </a>

    <div class="flex flex-wrap items-center justify-end gap-3">
        {{-- PENTING: hanya role + status yang VALID --}}
        @if(
            ($user->role === 'admin'   && in_array($surat->status, ['menunggu', 'diverifikasi_tu'], true)) ||
            ($user->role === 'kaprodi' && (
                $surat->status === 'menunggu_kaprodi' ||
                ($surat->status === 'diverifikasi_tu' && $surat->user->role === 'dosen')
            )) ||
            ($user->role === 'dekan'   && $surat->status === 'menunggu_dekan')
        )
            @if($user->role === 'admin' && in_array($surat->status, ['menunggu', 'diverifikasi_tu'], true))
                <button type="button"
                        data-revisi-trigger
                        data-revisi-url="/admin/surat/{{ $surat->id }}/revisi"
                        data-surat-name="{{ $surat->jenisSurat->nama }} - {{ $surat->user->name }}"
                        class="sakti-touch-target bg-amber-700 hover:bg-amber-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                    Kembalikan Revisi
                </button>
            @endif

            <button type="button" onclick="openRejectModal()"
                class="sakti-touch-target bg-red-700 hover:bg-red-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                Tolak
            </button>

            @php
                $labelApprove = 'Setujui & Teruskan';
                if ($user->role === 'dekan') {
                    $labelApprove = 'Setujui Akhir';
                } elseif ($user->role === 'admin' && $surat->status === 'diverifikasi_tu') {
                    $alurSurat = is_array($surat->jenisSurat?->alur) ? $surat->jenisSurat->alur : [];
                    $idxAdmin = array_search('admin', $alurSurat, true);
                    $nextStep = $idxAdmin !== false ? ($alurSurat[$idxAdmin + 1] ?? null) : null;
                    $labelApprove = match ($nextStep) {
                        'kaprodi' => 'Teruskan ke Kaprodi',
                        'dekan' => 'Teruskan ke Dekan',
                        default => $surat->user?->role === 'dosen' ? 'Lanjut ke Finalisasi' : 'Setujui & Selesaikan',
                    };
                }
            @endphp
            <button type="button" onclick="openApproveModal()"
                class="sakti-touch-target bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                {{ $labelApprove }}
            </button>
        @endif

        {{-- ================= FINALISASI ADMIN (DOSEN) ================= --}}
        @if(
            $user->role === 'admin' &&
            in_array($surat->status, ['menunggu_admin_final', 'disetujui_kaprodi'], true) &&
            $surat->user->role === 'dosen'
        )
            <button type="button" onclick="openFinalisasiModal()"
                class="sakti-touch-target bg-indigo-700 hover:bg-indigo-800 text-white px-4 py-2 rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-700">
                Finalisasi Surat
            </button>
        @endif

        {{-- ================= DOWNLOAD & GENERATE PDF (ADMIN) ================= --}}
        @if($surat->status === 'disetujui_final' && $user->role === 'admin')
            @if($surat->user->role === 'mahasiswa')
                <a href="/mahasiswa/surat/{{ $surat->id }}/pdf"
                   class="sakti-touch-target inline-flex items-center justify-center bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                    Download PDF
                </a>
            @elseif($surat->user->role === 'dosen')
                <a href="/dosen/surat/{{ $surat->id }}/pdf"
                   class="sakti-touch-target inline-flex items-center justify-center bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                    Download PDF
                </a>
            @endif

            <form method="POST" action="/admin/surat/{{ $surat->id }}/generate-pdf" class="inline">
                @csrf
                <button type="submit"
                        class="sakti-touch-target bg-indigo-700 hover:bg-indigo-800 text-white px-4 py-2 rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-700">
                    Terbitkan Ulang PDF Final
                </button>
            </form>
        @endif
    </div>
</div>

{{-- ================= B-24 A: RIWAYAT VALIDASI NOMOR SURAT (ADMIN TU) ================= --}}
@if($user->role === 'admin' && $surat->relationLoaded('nomorSuratLogs') && $surat->nomorSuratLogs->isNotEmpty())
<section class="bg-white rounded shadow p-6 mt-6" aria-labelledby="heading-riwayat-nomor">
    <h3 id="heading-riwayat-nomor" class="font-semibold text-gray-900 mb-3">
        Riwayat Validasi &amp; Perubahan Nomor Surat
    </h3>
    <div class="overflow-x-auto">
        <table class="w-full text-sm border-collapse">
            <thead>
                <tr class="bg-gray-100 text-gray-900 border-b border-gray-300">
                    <th scope="col" class="px-3 py-2 text-left font-bold">Waktu</th>
                    <th scope="col" class="px-3 py-2 text-left font-bold">Nomor Surat</th>
                    <th scope="col" class="px-3 py-2 text-left font-bold">Status Validasi</th>
                    <th scope="col" class="px-3 py-2 text-left font-bold">Keterangan</th>
                    <th scope="col" class="px-3 py-2 text-left font-bold">Petugas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($surat->nomorSuratLogs as $log)
                <tr>
                    <td class="px-3 py-2 text-gray-800 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-3 py-2 font-mono text-gray-900">{{ $log->nomor_baru }}</td>
                    <td class="px-3 py-2">
                        @if($log->status_validasi === 'valid')
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-green-800 text-white">Valid</span>
                        @elseif($log->status_validasi === 'duplikat')
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-red-800 text-white">Duplikat</span>
                        @else
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-amber-800 text-white">Format Salah</span>
                        @endif
                    </td>
                    <td class="px-3 py-2 text-gray-800">{{ $log->pesan }}</td>
                    <td class="px-3 py-2 text-gray-800">{{ $log->user?->name ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

{{-- ================= DOWNLOAD PDF Admin, Dekan, Kaprodi =================
@if($surat->status === 'disetujui_final')

    @if($surat->user->role === 'mahasiswa')
        <a href="/mahasiswa/surat/{{ $surat->id }}/pdf"
           class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
            Download PDF
        </a>
    @endif

    @if($surat->user->role === 'dosen')
        <a href="/dosen/surat/{{ $surat->id }}/pdf"
           class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
            Download PDF
        </a>
    @endif

@endif --}}

{{-- ================= MODAL SETUJUI (B-23 A AKSESIBEL) ================= --}}
<div id="approveModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="approveModalTitle"
     class="fixed inset-0 bg-black/60 hidden items-center justify-center z-50 p-4">
    <div class="bg-white w-full max-w-lg rounded-xl p-6 shadow-xl border border-gray-300">
        <h3 id="approveModalTitle" class="text-lg font-bold text-gray-900 mb-3">
            {{ $user->role === 'dekan' ? 'Konfirmasi Keputusan Akhir Dekan' : 'Konfirmasi Persetujuan' }}
        </h3>

        <div class="rounded-lg border border-gray-300 bg-gray-50 p-4 mb-4 text-sm text-gray-900 space-y-1.5">
            <p><span class="font-semibold text-gray-800">Jenis Surat:</span> {{ $surat->jenisSurat->nama }}</p>
            <p><span class="font-semibold text-gray-800">Pengusul:</span> {{ $surat->user->name }} ({{ ucfirst($surat->user->role) }})</p>
            <p><span class="font-semibold text-gray-800">Tanggal Pengajuan:</span> {{ $surat->created_at?->format('d/m/Y H:i') ?? '-' }}</p>
        </div>

        <p class="text-sm text-gray-800 mb-5">
            Apakah Anda yakin ingin menyetujui pengajuan surat ini? Keputusan beserta waktu pemrosesan akan dicatat oleh sistem.
        </p>

        <form method="POST"
              action="/{{ $user->role }}/surat/{{ $surat->id }}/setujui">
            @csrf
            <div class="flex justify-end gap-3">
                <button type="button"
                        onclick="closeApproveModal()"
                        class="sakti-touch-target px-4 py-2 rounded-lg border border-gray-400 bg-white text-gray-900 hover:bg-gray-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-700">
                    Batal
                </button>
                <button type="submit"
                        class="sakti-touch-target px-4 py-2 rounded-lg bg-green-700 hover:bg-green-800 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-700">
                    {{ $user->role === 'dekan' ? 'Setujui Akhir' : 'Ya, Setujui' }}
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ================= MODAL TOLAK (B-23 A & B-21 AKSESIBEL) ================= --}}
<div id="rejectModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="rejectModalTitle"
     class="fixed inset-0 bg-black/60 hidden items-center justify-center z-50 p-4">
    <div class="bg-white w-full max-w-lg rounded-xl p-6 shadow-xl border border-gray-300">
        <h3 id="rejectModalTitle" class="text-lg font-bold text-gray-900 mb-3">
            {{ $user->role === 'dekan' ? 'Konfirmasi Penolakan Akhir Dekan' : 'Konfirmasi Penolakan' }}
        </h3>

        <div class="rounded-lg border border-gray-300 bg-gray-50 p-3 mb-4 text-sm text-gray-900 space-y-1">
            <p><span class="font-semibold text-gray-800">Jenis Surat:</span> {{ $surat->jenisSurat->nama }}</p>
            <p><span class="font-semibold text-gray-800">Pengusul:</span> {{ $surat->user->name }}</p>
        </div>

        <form method="POST"
              action="/{{ $user->role }}/surat/{{ $surat->id }}/tolak">
            @csrf

            {{-- ADMIN: alasan opsional. KAPRODI & DEKAN: alasan wajib dan dicatat. --}}
            @if($user->role === 'admin')
                <label for="alasan-tolak-admin" class="text-sm font-semibold text-gray-800">
                    Alasan Penolakan (opsional)
                </label>
                <textarea id="alasan-tolak-admin"
                    name="alasan_tolak"
                    class="w-full border border-gray-400 rounded-lg px-3 py-2 mt-2 text-gray-900 focus:outline-none focus:ring-2 focus:ring-red-700"
                    rows="3"></textarea>
            @elseif(in_array($user->role, ['kaprodi', 'dekan'], true))
                <label for="alasan-tolak-pejabat" class="text-sm font-semibold text-gray-900">
                    Alasan Penolakan <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <textarea id="alasan-tolak-pejabat"
                    name="alasan_tolak"
                    class="w-full border border-gray-400 rounded-lg px-3 py-2 mt-2 text-gray-900 focus:outline-none focus:ring-2 focus:ring-red-700 @error('alasan_tolak') border-red-600 @enderror"
                    rows="4"
                    minlength="5"
                    maxlength="500"
                    required
                    aria-required="true">{{ old('alasan_tolak') }}</textarea>
                <p class="text-xs text-gray-700 mt-1">
                    Wajib diisi minimal 5 karakter. Catatan akan disimpan beserta waktu keputusan dan ditampilkan kepada pengusul.
                </p>
                @error('alasan_tolak')
                    <p role="alert" class="text-red-700 text-xs font-semibold mt-1">{{ $message }}</p>
                @enderror
            @endif

            <div class="flex justify-end gap-3 mt-5">
                <button type="button"
                        onclick="closeRejectModal()"
                        class="sakti-touch-target px-4 py-2 rounded-lg border border-gray-400 bg-white text-gray-900 hover:bg-gray-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-700">
                    Batal
                </button>
                <button type="submit"
                        class="sakti-touch-target px-4 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-700">
                    Ya, Tolak
                </button>
            </div>
        </form>
    </div>
</div>


{{-- ================= MODAL FINALISASI (B-24 A) ================= --}}
<div id="finalisasiModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="finalisasiModalTitle"
     class="hidden fixed inset-0 bg-black/60 items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl w-full max-w-md p-6 relative shadow-xl border border-gray-300">

        <button type="button"
                onclick="closeFinalisasiModal()"
                aria-label="Tutup modal finalisasi"
                class="sakti-touch-target absolute top-3 right-3 text-gray-700 hover:text-gray-900 rounded-lg px-2 text-lg font-bold focus:outline-none focus:ring-2 focus:ring-indigo-700">&times;</button>

        <h3 id="finalisasiModalTitle" class="text-lg font-bold text-gray-900 mb-4">Finalisasi Surat</h3>

        @if(session('error'))
            <div role="alert" class="bg-red-50 border border-red-400 text-red-900 px-4 py-2 rounded-lg mb-4 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        <form action="/admin/surat/{{ $surat->id }}/finalisasi" method="POST">
            @csrf

            <div class="mb-4">
                <label for="tanggal_ttd" class="block text-sm font-semibold text-gray-900 mb-1">
                    Tanggal Persetujuan Tanda Tangan
                </label>
                <input id="tanggal_ttd"
                       type="date"
                       name="tanggal_ttd"
                       value="{{ old('tanggal_ttd', now()->translatedFormat('Y-m-d')) }}"
                       class="w-full border border-gray-400 rounded-lg px-3 py-2 text-gray-900"
                       required>
            </div>

            <div class="mb-4">
                <label for="nomor_surat_finalisasi" class="block text-sm font-semibold text-gray-900 mb-1">
                    Nomor Surat Resmi
                </label>
                <div class="flex gap-2">
                    <input id="nomor_surat_finalisasi"
                           type="text"
                           name="nomor_surat"
                           value="{{ old('nomor_surat', $surat->nomor_surat ?? generateNomorSurat($surat)) }}"
                           class="w-full border border-gray-400 rounded-lg px-3 py-2 text-gray-900 font-mono text-sm"
                           required>
                    <button type="button"
                            onclick="cekValidasiNomorSurat({{ $surat->id }})"
                            class="sakti-touch-target shrink-0 px-3 py-2 rounded-lg border border-indigo-700 bg-white text-indigo-800 hover:bg-indigo-50 text-xs font-semibold">
                        Cek Validasi
                    </button>
                </div>
                <p id="statusValidasiNomor" role="status" aria-live="polite" class="mt-2 text-xs font-semibold text-gray-700">
                    Pola resmi: 0001/FTI/KODE/XII/2026 atau No.0001/PRODI/KODE/XII/2026.
                </p>
                @error('nomor_surat')
                    <p role="alert" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-3 mt-5">
                <button type="button" onclick="closeFinalisasiModal()"
                        class="sakti-touch-target border border-gray-400 bg-white hover:bg-gray-100 text-gray-900 px-4 py-2 rounded-lg text-sm font-semibold">
                    Batal
                </button>
                <button type="submit"
                        class="sakti-touch-target bg-indigo-700 hover:bg-indigo-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                    Finalisasi &amp; Terbitkan PDF
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let lastModalTrigger = null;

    function openAccessibleModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        lastModalTrigger = document.activeElement;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        const firstFocusable = modal.querySelector('textarea, input, button, [href], [tabindex]:not([tabindex="-1"])');
        if (firstFocusable) firstFocusable.focus();
    }

    function closeAccessibleModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus();
        }
    }

    function openApproveModal() { openAccessibleModal('approveModal'); }
    function closeApproveModal() { closeAccessibleModal('approveModal'); }
    function openRejectModal() { openAccessibleModal('rejectModal'); }
    function closeRejectModal() { closeAccessibleModal('rejectModal'); }
    function openFinalisasiModal() { openAccessibleModal('finalisasiModal'); }
    function closeFinalisasiModal() { closeAccessibleModal('finalisasiModal'); }

    document.addEventListener('keydown', function (event) {
        const activeModal = ['approveModal', 'rejectModal', 'finalisasiModal']
            .map(id => document.getElementById(id))
            .find(el => el && !el.classList.contains('hidden'));
        if (!activeModal) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeAccessibleModal(activeModal.id);
            return;
        }

        if (event.key === 'Tab') {
            const focusables = activeModal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])');
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    async function cekValidasiNomorSurat(suratId) {
        const input = document.getElementById('nomor_surat_finalisasi');
        const statusEl = document.getElementById('statusValidasiNomor');
        if (!input || !statusEl) return;

        statusEl.textContent = 'Memeriksa format dan keunikan nomor surat...';
        statusEl.className = 'mt-2 text-xs font-semibold text-gray-700';

        try {
            const form = input ? input.closest('form') : null;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || (form ? form.querySelector('input[name="_token"]')?.value : '')
                || '';
            const res = await fetch(`/admin/surat/${suratId}/validasi-nomor`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ nomor_surat: input.value }),
            });
            const data = await res.json();
            if (res.ok && data.valid) {
                statusEl.textContent = '✓ ' + (data.message || 'Nomor surat valid dan unik.');
                statusEl.className = 'mt-2 text-xs font-semibold text-green-800';
            } else {
                statusEl.textContent = '✕ ' + (data.message || 'Nomor surat tidak valid.');
                statusEl.className = 'mt-2 text-xs font-semibold text-red-800';
            }
        } catch (err) {
            statusEl.textContent = 'Gagal memverifikasi nomor surat ke server.';
            statusEl.className = 'mt-2 text-xs font-semibold text-red-800';
        }
    }
</script>

<x-modal-revisi-tu />

@endsection
