{{-- B-25: Ringkasan status pengajuan terbaru pada dashboard pengusul.
     Badge dan stepper diperbarui oleh public/js/status-realtime.js tanpa refresh. --}}
@props([
    'suratRingkas' => [],
    'role' => 'mahasiswa',
    'riwayatUrl' => '/riwayat-surat',
])

@if(count($suratRingkas) > 0)
    @php
        $waktuSinkron = $suratRingkas[0]->updated_at
            ? $suratRingkas[0]->updated_at->format('H:i')
            : '—';
    @endphp
    <section class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 mb-6 shadow-sm hover:shadow-md transition-shadow duration-200"
             data-status-realtime
             data-role="{{ $role }}"
             aria-labelledby="statusRingkasJudul">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
            <div>
                <h2 id="statusRingkasJudul" class="text-base sm:text-lg font-bold text-gray-900">
                    Status Pengajuan Terbaru
                </h2>
                <span class="sakti-sync-status" data-sync-status role="status" aria-live="polite" data-sync-state="idle">
                    Disinkronkan pukul {{ $waktuSinkron }}
                </span>
            </div>
            <a href="{{ $riwayatUrl }}"
               class="sakti-touch-target inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 hover:border-gray-400 text-sm font-semibold transition">
                Lihat Semua Riwayat <span aria-hidden="true">→</span>
            </a>
        </div>

        <ul class="divide-y divide-gray-100">
            @foreach($suratRingkas as $surat)
                @php
                    $badge = statusBadgeMeta((string) $surat->status);
                    $labelStatus = $role === 'dosen'
                        ? statusDosen($surat->status)
                        : statusMahasiswa($surat->status);
                    $namaSurat = $surat->jenisSurat?->nama ?? 'Pengajuan Surat';
                @endphp
                <li class="py-4 first:pt-0 last:pb-0"
                    data-surat-id="{{ $surat->id }}"
                    data-status="{{ $surat->status }}"
                    data-updated-at="{{ optional($surat->updated_at)->toIso8601String() ?? '' }}">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-3">
                        <a href="{{ $riwayatUrl }}"
                           class="text-sm font-semibold text-gray-900 hover:text-green-700 hover:underline">
                            {{ $namaSurat }}
                        </a>
                        <span class="{{ $badge['class'] }}"
                              style="background-color: {{ $badge['bg'] }}; color: {{ $badge['fg'] }};"
                              data-status-badge>
                            {{ $labelStatus }}
                        </span>
                    </div>

                    <x-status-stepper
                        :status="$surat->status"
                        :alur="$surat->jenisSurat?->alur ?? []"
                        :label="$labelStatus"
                    />

                    @if($surat->status === 'perlu_revisi' && $surat->catatan_revisi)
                        <p class="mt-3 text-xs font-medium text-red-800 bg-red-50 border border-red-200 rounded-lg px-3 py-2" data-note="revisi">
                            Catatan Revisi: {{ $surat->catatan_revisi }}
                        </p>
                    @elseif($surat->status === 'ditolak' && $surat->alasan_tolak)
                        <p class="mt-3 text-xs font-medium text-red-800 bg-red-50 border border-red-200 rounded-lg px-3 py-2" data-note="tolak">
                            Alasan Penolakan: {{ $surat->alasan_tolak }}
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
