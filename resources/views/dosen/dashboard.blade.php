@extends('layouts.app')

@section('content')
@php
    $statusTidakAktif = ['disetujui_final', 'ditolak'];
    $daftarRingkas = $suratRingkas ?? [];
    $jumlahAktif = collect($daftarRingkas)->filter(
        fn ($item) => ! in_array((string) $item->status, $statusTidakAktif, true)
    )->count();
    $adaRingkas = count($daftarRingkas) > 0;
@endphp

<main class="max-w-7xl mx-auto px-6 py-8">

    {{-- TITLE + SEARCH --}}
    <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-8">

        <h2 class="text-2xl font-semibold text-gray-700 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                 stroke-width="1.5" stroke="currentColor" class="w-10 h-10">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Zm3.75 11.625a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>
            </svg>
            Daftar Form Surat Dosen
        </h2>

        {{-- ACTION AREA --}}
        <div class="flex items-center gap-3 flex-wrap">

            {{-- SEARCH --}}
            <form id="searchForm" method="GET" action="{{ url('/dosen/dashboard') }}" class="relative">
                @if($indeksKegiatan)
                    <input type="hidden" name="indeks_kegiatan" value="{{ $indeksKegiatan }}">
                @endif
                <input
                    type="text"
                    id="searchInput"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari..."
                    autocomplete="off"
                    class="pl-11 pr-10 py-2 w-full
                        border border-gray-300 rounded-full
                        focus:outline-none focus:ring-2 focus:ring-green-400">

                <svg class="absolute left-4 top-2.5 w-5 h-5 text-gray-400"
                     fill="none" stroke="currentColor" stroke-width="2"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M21 21l-4.35-4.35M16.65 10.825a5.825 5.825 0 11-11.65 0 5.825 5.825 0 0111.65 0z"/>
                </svg>

                @if(request('search'))
                    <a href="{{ url('/dosen/dashboard') }}"
                       class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600">
                        ✕
                    </a>
                @endif
            </form>

            {{-- LOG SURAT --}}
            <a href="{{ url('/dosen/surat') }}"
               class="inline-flex items-center gap-2
                      px-4 py-2
                      bg-white border border-gray-300
                      text-gray-700 text-sm font-medium
                      rounded-full
                      hover:bg-gray-100 hover:border-gray-400
                      transition">

                <svg xmlns="http://www.w3.org/2000/svg"
                     class="w-4 h-4 text-gray-500"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.25 12.75V6.75a3 3 0 013-3h4.28
                          a1.5 1.5 0 011.06.44l1.72 1.72
                          a1.5 1.5 0 001.06.44H18.75
                          a3 3 0 013 3v3.75" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.25 12.75A3.75 3.75 0 016 9h15.75
                          a3.75 3.75 0 013.75 3.75v4.5
                          A3.75 3.75 0 0118.75 21H6
                          a3.75 3.75 0 01-3.75-3.75v-4.5z" />
                </svg>

                Log Surat
            </a>

            {{-- DASHBOARD DISPOSISI --}}
            <a href="{{ auth()->user()->role === 'admin' ? url('/admin/disposisi') : url('/disposisi') }}"
               class="inline-flex items-center gap-2
                      px-4 py-2
                      bg-green-500 text-white text-sm font-medium
                      rounded-full
                      hover:bg-green-600 transition">

                <svg xmlns="http://www.w3.org/2000/svg"
                     class="w-4 h-4 text-white"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8m0 0v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8m18 0L12 13 3 8"/>
                </svg>

                Dashboard Disposisi
            </a>

        </div>
    </div>

    {{-- NAVIGASI TAB (sama seperti dashboard mahasiswa) --}}
    <div role="tablist" aria-label="Navigasi dashboard" class="flex items-center gap-1 border-b border-gray-200 mb-6">
        <button type="button"
                id="tab-ajukan"
                role="tab"
                data-tab="ajukan"
                aria-controls="panel-ajukan"
                aria-selected="true"
                tabindex="0"
                class="sakti-tab">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 shrink-0" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
            </svg>
            <span>Ajukan Surat</span>
        </button>

        <button type="button"
                id="tab-status"
                role="tab"
                data-tab="status"
                aria-controls="panel-status"
                aria-selected="false"
                tabindex="-1"
                class="sakti-tab">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 shrink-0" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>Status Pengajuan</span>
            <span class="sakti-tab-count" data-active-count @if($jumlahAktif === 0) hidden @endif>{{ $jumlahAktif }}</span>
        </button>
    </div>

    {{-- ISI TAB 1: filter + formulir dosen (isi lama, tidak diubah) --}}
    <section id="panel-ajukan"
             role="tabpanel"
             data-panel="ajukan"
             aria-labelledby="tab-ajukan"
             tabindex="0"
             class="focus:outline-none scroll-mt-6">

        {{-- FILTER INDEKS KEGIATAN (US-07): chip sekali klik, tanpa tombol terapkan --}}
        <div class="mb-6 flex flex-wrap items-center gap-2" role="group" aria-label="Filter indeks kegiatan">
            <span class="mr-1 text-sm font-semibold text-gray-700">Indeks kegiatan:</span>

            <a href="{{ url('/dosen/dashboard') }}{{ $search ? '?search='.urlencode($search) : '' }}"
               class="sakti-filter-chip @if(! $indeksKegiatan) is-aktif @endif"
               @if(! $indeksKegiatan) aria-current="true" @endif>
                Semua
            </a>

            @foreach([
                'pendidikan' => 'Pendidikan',
                'penelitian' => 'Penelitian',
                'pengabdian' => 'Pengabdian',
                'kemahasiswaan' => 'Kemahasiswaan',
            ] as $kunci => $label)
                <a href="{{ url('/dosen/dashboard') }}?indeks_kegiatan={{ $kunci }}{{ $search ? '&search='.urlencode($search) : '' }}"
                   class="sakti-filter-chip @if($indeksKegiatan === $kunci) is-aktif @endif"
                   @if($indeksKegiatan === $kunci) aria-current="true" @endif>
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- CARD SURAT --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 items-stretch">

            @foreach($jenisSurat as $surat)
                <div class="bg-white border border-gray-200
                            rounded-xl p-5
                            shadow-sm hover:shadow-md
                            hover:-translate-y-0.5 transition-all duration-200
                            flex flex-col items-center text-center h-full">

                    <div class="flex justify-center text-gray-500 mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke-width="1.5"
                             stroke="currentColor"
                             class="w-10 h-10">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15
                                  a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0
                                  A2.25 2.25 0 0 0 19.5 4.5h-15
                                  a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243
                                  a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615
                                  a2.25 2.25 0 0 1-2.36 0L3.32 8.91
                                  a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </div>

                    <h3 class="text-sm font-semibold text-gray-800 mb-4 line-clamp-2">
                        {{ $surat->nama }}
                    </h3>

                    <a href="{{ url('/dosen/surat/ajukan/'.$surat->id) }}"
                       class="w-full bg-green-500 hover:bg-green-600
                              text-white text-sm font-semibold
                              py-2.5 rounded-lg transition mt-auto">
                        + Ajukan Surat
                    </a>
                </div>
            @endforeach

            {{-- JIKA KOSONG --}}
            @if($jenisSurat->isEmpty())
                <div class="col-span-full text-center text-gray-700 mt-6" role="status">
                    @if($indeksKegiatan)
                        Tidak ada formulir aktif pada kategori {{ ucfirst($indeksKegiatan) }}.
                    @else
                        Jenis surat tidak ditemukan.
                    @endif
                </div>
            @endif

        </div>
    </section>

    {{-- ISI TAB 2: kartu status terbaru (tetap tampil seperti sebelum ada tab) --}}
    <section id="panel-status"
             role="tabpanel"
             data-panel="status"
             aria-labelledby="tab-status"
             tabindex="0"
             hidden
             class="focus:outline-none">

        @if(! $adaRingkas)
            <div class="bg-white border border-gray-200 rounded-xl p-8 sm:p-12 text-center shadow-sm">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-[#92400E]">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-7 h-7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Belum ada pengajuan surat</h3>
                <p class="mx-auto mt-1.5 max-w-md text-sm text-gray-500">
                    Anda belum memiliki pengajuan yang sedang diproses. Ajukan surat pertama Anda sekarang.
                </p>
                <button type="button"
                        data-tab-target="ajukan"
                        class="sakti-touch-target mt-5 inline-flex items-center gap-2 bg-green-500 hover:bg-green-600 text-white text-sm font-semibold py-2.5 px-5 rounded-lg transition">
                    + Ajukan Surat
                </button>
            </div>
        @else
            {{-- B-25: status terbaru dipantau otomatis tanpa refresh --}}
            @include('surat.partials.status-ringkas', [
                'suratRingkas' => $daftarRingkas,
                'role' => 'dosen',
                'riwayatUrl' => '/dosen/surat',
            ])

            <div class="flex justify-end">
                <button type="button"
                        data-tab-target="ajukan"
                        class="sakti-touch-target inline-flex items-center gap-2 bg-green-500 hover:bg-green-600 text-white text-sm font-semibold py-2.5 px-5 rounded-lg transition">
                    + Ajukan Surat Lagi
                </button>
            </div>
        @endif
    </section>
</main>

<script>
    let timer = null;

    document.getElementById('searchInput').addEventListener('input', function () {
        clearTimeout(timer);

        timer = setTimeout(() => {
            document.getElementById('searchForm').submit();
        }, 400); 
    });

    // Pemisah tab: hanya berpindah panel, tanpa reload halaman.
    (function () {
        const tabs = Array.from(document.querySelectorAll('[role="tab"][data-tab]'));
        const panels = Array.from(document.querySelectorAll('[role="tabpanel"][data-panel]'));

        function aktifkanTab(nama, fokus = false) {
            tabs.forEach((tab) => {
                const aktif = tab.dataset.tab === nama;
                tab.setAttribute('aria-selected', aktif ? 'true' : 'false');
                tab.tabIndex = aktif ? 0 : -1;
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.panel !== nama;
            });
            if (fokus) {
                const tab = tabs.find((item) => item.dataset.tab === nama);
                if (tab) tab.focus();
            }
        }

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => aktifkanTab(tab.dataset.tab));
            tab.addEventListener('keydown', (event) => {
                let target = null;
                if (event.key === 'ArrowRight') {
                    target = tabs[(index + 1) % tabs.length];
                } else if (event.key === 'ArrowLeft') {
                    target = tabs[(index - 1 + tabs.length) % tabs.length];
                } else if (event.key === 'Home') {
                    target = tabs[0];
                } else if (event.key === 'End') {
                    target = tabs[tabs.length - 1];
                }
                if (target) {
                    event.preventDefault();
                    aktifkanTab(target.dataset.tab, true);
                }
            });
        });

        document.querySelectorAll('[data-tab-target]').forEach((button) => {
            button.addEventListener('click', () => aktifkanTab(button.dataset.tabTarget, true));
        });
    })();
</script>

@endsection
