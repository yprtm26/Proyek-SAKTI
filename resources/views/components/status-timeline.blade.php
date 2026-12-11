{{-- B-25: Timeline tahap status. Hanya tahap yang benar-benar dilalui oleh
     jenis surat (JenisSurat.alur) yang dirender, ditambah tahap aktif dan Selesai.
     Kunci alur template ("admin") disamakan dengan kunci tahap UI ("tu").

     State tiap tahap: done (✓), current (● + teks "(Tahap saat ini)"),
     upcoming (○), atau na (–, SekFak belum tersedia karena B-22 belum ada).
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

    // Alias nilai alur di template ke kunci tahap yang dipakai UI (sama dengan stepper).
    $aliasAlur = [
        'admin' => 'tu',
        'tu' => 'tu',
        'admin_tu' => 'tu',
        'kaprodi' => 'kaprodi',
        'sekfak' => 'sekfak',
        'sek_fakultas' => 'sekfak',
        'sekfakultas' => 'sekfak',
        'dekan' => 'dekan',
    ];

    $alurKeys = [];
    foreach ($alur as $item) {
        if (! is_string($item)) {
            continue;
        }
        $normalisasi = strtolower(str_replace([' ', '-'], '_', trim($item)));
        $kunci = $aliasAlur[$normalisasi] ?? null;
        if ($kunci !== null) {
            $alurKeys[$kunci] = true;
        }
    }

    // Template tanpa alur tetap dianggap melalui Admin TU (data lama).
    if ($alurKeys === []) {
        $alurKeys['tu'] = true;
    }

    $stages = [
        ['key' => 'tu', 'label' => 'Admin TU'],
        ['key' => 'kaprodi', 'label' => 'Kaprodi'],
        ['key' => 'sekfak', 'label' => 'SekFak'],
        ['key' => 'dekan', 'label' => 'Dekan'],
        ['key' => 'selesai', 'label' => 'Selesai'],
    ];

    // Tampilkan hanya alur surat + tahap yang sedang aktif + Selesai.
    $stages = array_values(array_filter($stages, function (array $stage) use ($alurKeys, $tahapAktif): bool {
        if ($stage['key'] === 'selesai') {
            return true;
        }

        return isset($alurKeys[$stage['key']]) || $tahapAktif === $stage['key'];
    }));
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
            // Tahap di luar alur sudah tidak dirender. Yang tersisa adalah
            // SekFak (B-22 belum ada) atau tahap lain yang sedang aktif.
            $isNa = $stage['key'] === 'sekfak';
            $naNote = '(belum tersedia)';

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
