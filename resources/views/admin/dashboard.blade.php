@extends('layouts.app')

@section('content')

<div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
    <h2 class="text-xl font-bold text-gray-900">
        Antrean Pengajuan Surat - Mahasiswa
    </h2>

    <div class="flex flex-wrap gap-2">
        <a href="{{ auth()->user()->role === 'admin' ? url('/admin/disposisi') : url('/disposisi') }}"
           class="sakti-touch-target inline-flex items-center gap-2 px-4 py-2 bg-green-700 text-white text-sm font-semibold rounded-lg hover:bg-green-800 transition">
            Dashboard Disposisi
        </a>

        <a href="{{ url('/admin/surat') }}"
           class="sakti-touch-target inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-400 text-gray-900 text-sm font-semibold rounded-lg hover:bg-gray-100 transition">
            Log Surat
        </a>

        <a href="{{ url('/admin/template-surat') }}"
           class="sakti-touch-target inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-400 text-gray-900 text-sm font-semibold rounded-lg hover:bg-gray-100 transition">
            Kelola Template
        </a>
    </div>
</div>

{{-- NAVIGASI TAB: Mahasiswa / Dosen (di luar filter, sejajar seperti dashboard mahasiswa) --}}
<div role="tablist" aria-label="Jenis pengajuan surat"
     class="flex items-center gap-1 border-b border-gray-200 mb-6">
    <a href="{{ url('/admin/dashboard') }}"
       role="tab"
       aria-selected="true"
       class="sakti-tab">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
             stroke-width="1.5" stroke="currentColor"
             class="w-5 h-5 shrink-0" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
        </svg>
        <span>Mahasiswa</span>
    </a>

    <a href="{{ url('/admin/dashboard-dosen') }}"
       role="tab"
       aria-selected="false"
       class="sakti-tab">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
             stroke-width="1.5" stroke="currentColor"
             class="w-5 h-5 shrink-0" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3 9.75 12 3l9 6.75V21a.75.75 0 0 1-.75.75H3.75A.75.75 0 0 1 3 21V9.75Z" />
        </svg>
        <span>Dosen</span>
    </a>
</div>

{{-- ================= FILTER & SEARCH ================= --}}
<form method="GET"
      action="/admin/dashboard"
      class="bg-white border border-gray-300 rounded-xl p-4 mb-6">

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-3 items-end">

        {{-- SEARCH --}}
        <div class="lg:col-span-3">
            <label for="adminSearchQ" class="block text-xs font-semibold text-gray-800 mb-1">Pencarian</label>
            <input type="text"
                   id="adminSearchQ"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari nama / NPM / jenis surat"
                   class="w-full min-h-[44px] px-3 py-2 border border-gray-400 rounded-lg text-sm text-gray-900 bg-white">
        </div>

        {{-- PRODI --}}
        <div class="lg:col-span-2">
            <label for="adminFilterProdi" class="block text-xs font-semibold text-gray-800 mb-1">Prodi</label>
            <select id="adminFilterProdi" name="prodi"
                    class="w-full min-h-[44px] border border-gray-400 rounded-lg px-3 py-2 text-sm text-gray-900 bg-white">
                <option value="">Semua Prodi</option>
                <option value="PdSI" {{ request('prodi')=='PdSI'?'selected':'' }}>PdSI</option>
                <option value="TI" {{ request('prodi')=='TI'?'selected':'' }}>TI</option>
            </select>
        </div>

        {{-- JENIS --}}
        <div class="lg:col-span-2">
            <label for="adminFilterJenis" class="block text-xs font-semibold text-gray-800 mb-1">Jenis Surat</label>
            <select id="adminFilterJenis" name="jenis"
                    class="w-full min-h-[44px] border border-gray-400 rounded-lg px-3 py-2 text-sm text-gray-900 bg-white">
                <option value="">Semua Jenis</option>
                @foreach($jenisSurat as $j)
                    <option value="{{ $j->id }}"
                        {{ request('jenis')==$j->id?'selected':'' }}>
                        {{ $j->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- SORT (Default FIFO: asc) --}}
        <div class="lg:col-span-2">
            <label for="adminFilterSort" class="block text-xs font-semibold text-gray-800 mb-1">Urutan Antrean</label>
            <select id="adminFilterSort" name="sort"
                    onchange="this.form.submit()"
                    class="w-full min-h-[44px] border border-gray-400 rounded-lg px-3 py-2 text-sm text-gray-900 bg-white">
                <option value="asc" {{ ($sort ?? request('sort', 'asc')) === 'asc' ? 'selected' : '' }}>
                    Terlama
                </option>
                <option value="desc" {{ ($sort ?? request('sort')) === 'desc' ? 'selected' : '' }}>
                    Terbaru
                </option>
            </select>
        </div>

        {{-- RESET & APPLY --}}
        <div class="lg:col-span-1">
            <a href="/admin/dashboard"
               class="sakti-touch-target w-full px-3 py-2 border border-gray-400 text-gray-900 text-sm font-semibold rounded-lg hover:bg-gray-100">
                Reset
            </a>
        </div>

        <div class="lg:col-span-1">
            <button type="submit"
                    class="sakti-touch-target w-full px-3 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold rounded-lg">
                Terapkan
            </button>
        </div>

    </div>
</form>

@include('admin.partials.antrean-fifo-table', [
    'suratPengajuan' => $suratPengajuan,
    'roleTarget' => 'mahasiswa',
    'identityLabel' => 'NPM / NIDN / NIP',
    'emptyMessage' => 'Belum ada pengajuan surat aktif dari mahasiswa.',
    'sort' => $sort ?? 'asc',
])

@endsection
