{{-- B-25: Timeline tahap status (TU -> Kaprodi -> SekFak -> Dekan -> Selesai).

     State tiap tahap: done (✓), current (● + teks "(Tahap saat ini)"),
     upcoming (○), atau na (–, tahap belum tersedia / tidak ada di alur).
     Marker hanya hiasan (aria-hidden); status disampaikan lewat teks dan
     aria-current="step" agar tidak bergantung pada warna saja (AC-2). --}}
@props([
    'status' => '',
    'alur' => [],
    'label' => null,
    'ringkas' => false,
])

@php
    $status = (string) $status;
    $alur = is_array($alur) ? $alur : [];
    $tahapAktif = statusTahap($status);
    $statusSelesai = $status === 'disetujui_final';
    $statusLabel = $label ?? statusMahasiswa($status);

    $stages = [
        ['key' => 'tu', 'label' => 'Admin TU'],
        ['key' => 'kaprodi', 'label' => 'Kaprodi'],
        ['key' => 'sekfak', 'label' => 'SekFak'],
        ['key' => 'dekan', 'label' => 'Dekan'],
        ['key' => 'selesai', 'label' => 'Selesai'],
    ];
    $keys = array_column($stages, 'key');
    $activeIndex = array_search($tahapAktif, $keys, true);
@endphp

<div class="sakti-status-timeline{{ $ringkas ? ' sakti-status-timeline-ringkas' : '' }}"
     data-status-timeline
     data-status="{{ $status }}"
     data-alur="{{ json_encode($alur) }}"
     aria-label="Tahap proses surat">
    @foreach($stages as $index => $stage)
        @php
            $isNa = false;
            $naNote = '';

            if ($stage['key'] === 'sekfak') {
                // B-22 belum diimplementasikan: tahap tetap ditampilkan sebagai
                // label, tetapi dinyatakan belum tersedia.
                $isNa = ! in_array('sekfak', $alur, true);
                $naNote = '(belum tersedia)';
            } elseif (in_array($stage['key'], ['kaprodi', 'dekan'], true)) {
                $isNa = ! $statusSelesai && ! in_array($stage['key'], $alur, true);
                $naNote = '(tidak dalam alur)';
            }

            if ($statusSelesai) {
                $state = 'done';
                $marker = '✓';
            } elseif ($isNa) {
                $state = 'na';
                $marker = '–';
            } elseif ($activeIndex !== false && $index < $activeIndex) {
                $state = 'done';
                $marker = '✓';
            } elseif ($activeIndex !== false && $index === $activeIndex) {
                $state = 'current';
                $marker = '●';
            } else {
                $state = 'upcoming';
                $marker = '○';
            }
        @endphp
        <span class="sakti-timeline-step"
              data-stage="{{ $stage['key'] }}"
              data-state="{{ $state }}"
              @if($state === 'current') aria-current="step" @endif>
            <span class="sakti-timeline-marker" aria-hidden="true">{{ $marker }}</span>
            <span class="sakti-timeline-label">{{ $stage['label'] }}</span>
            @if($state === 'current')
                <span class="sakti-timeline-note" data-stage-note>(Tahap saat ini)</span>
            @elseif($state === 'na')
                <span class="sakti-timeline-note" data-stage-note>{{ $naNote }}</span>
            @endif
        </span>
    @endforeach

    {{-- Catatan tambahan (draf/revisi/ditolak) selalu dirender tetapi disembunyikan,
         supaya js/status-realtime.js dapat menampilkannya saat status berubah. --}}
    <span class="sakti-timeline-step sakti-timeline-catatan"
          data-state="{{ in_array($status, ['draf', 'perlu_revisi', 'ditolak'], true) ? 'current' : 'idle' }}"
          @if(in_array($status, ['draf', 'perlu_revisi', 'ditolak'], true)) aria-current="step" @else hidden @endif>
        <span class="sakti-timeline-marker" aria-hidden="true">●</span>
        <span class="sakti-timeline-label" data-stage-note>{{ $statusLabel }}</span>
    </span>
</div>
