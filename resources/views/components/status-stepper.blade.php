{{-- Stepper horizontal untuk kartu "Status Pengajuan Terbaru".

     Hanya tahap yang benar-benar dilalui oleh jenis surat yang dirender.
     Kunci alur template ("admin") disamakan dengan kunci tahap UI ("tu").
     data-status-timeline / data-stage / data-state / data-stage-note sengaja
     dipertahankan agar public/js/status-realtime.js tetap dapat memperbarui
     stepper tanpa memuat ulang halaman. --}}
@props([
    'status' => '',
    'alur' => [],
    'label' => null,
])

@php
    $status = (string) $status;
    $alur = is_array($alur) ? $alur : [];
    $tahapAktif = statusTahap($status);
    $statusSelesai = $status === 'disetujui_final';
    $statusLabel = $label ?? statusMahasiswa($status);

    // Alias nilai alur di template ke kunci tahap yang dipakai UI.
    $aliasAlur = [
        'admin' => 'tu',
        'tu' => 'tu',
        'admin_tu' => 'tu',
        'kaprodi' => 'kaprodi',
        'sekfak' => 'sekfak',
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

    // Template tanpa alur tetap dianggap melalui Admin TU.
    if ($alurKeys === []) {
        $alurKeys['tu'] = true;
    }

    $labelTahap = [
        'pengajuan' => 'Pengajuan',
        'tu' => 'Admin TU',
        'kaprodi' => 'Kaprodi',
        'sekfak' => 'SekFak',
        'dekan' => 'Dekan',
        'selesai' => 'Selesai',
    ];

    // Pengajuan & Selesai selalu tampil; tahap lain hanya bila ada di alur
    // (atau sedang aktif, supaya status tetap terbaca bila alur berubah).
    $tahapTampil = ['pengajuan'];
    if (isset($alurKeys['tu']) || $tahapAktif === 'tu') {
        $tahapTampil[] = 'tu';
    }
    foreach (['kaprodi', 'sekfak', 'dekan'] as $kunci) {
        if (isset($alurKeys[$kunci]) || $tahapAktif === $kunci) {
            $tahapTampil[] = $kunci;
        }
    }
    $tahapTampil[] = 'selesai';

    $indeksAktif = array_search($tahapAktif, $tahapTampil, true);
    $perluCatatan = in_array($status, ['draf', 'perlu_revisi', 'ditolak'], true);
@endphp

<div class="sakti-status-stepper"
     data-status-timeline
     data-visual="stepper"
     data-status="{{ $status }}"
     data-alur="{{ json_encode($alur) }}"
     aria-label="Tahap proses surat">
    <ol class="sakti-stepper-track">
        @foreach($tahapTampil as $index => $kunci)
            @php
                if ($kunci === 'pengajuan' || $statusSelesai) {
                    $state = 'done';
                } elseif ($indeksAktif !== false && $index < $indeksAktif) {
                    $state = 'done';
                } elseif ($indeksAktif !== false && $index === $indeksAktif) {
                    $state = 'current';
                } else {
                    $state = 'upcoming';
                }

                $marker = $state === 'done' ? '✓' : ($state === 'current' ? '●' : '');
            @endphp
            <li class="sakti-stepper-step"
                data-stage="{{ $kunci }}"
                data-state="{{ $state }}"
                @if($state === 'current') aria-current="step" @endif>
                <span class="sakti-stepper-marker sakti-timeline-marker" aria-hidden="true">{{ $marker }}</span>
                <span class="sakti-stepper-label">{{ $labelTahap[$kunci] }}</span>
                @if($state === 'current')
                    <span class="sakti-stepper-note sakti-timeline-note" data-stage-note>Sedang diproses</span>
                @else
                    <span class="sakti-stepper-note sakti-timeline-note" data-stage-note></span>
                @endif
            </li>
        @endforeach
    </ol>

    {{-- Tetap dirender agar status-realtime.js dapat menampilkannya saat status berubah. --}}
    <span class="sakti-timeline-step sakti-timeline-catatan"
          data-state="{{ $perluCatatan ? 'current' : 'idle' }}"
          @if($perluCatatan) aria-current="step" @else hidden @endif>
        <span class="sakti-timeline-marker" aria-hidden="true">●</span>
        <span class="sakti-timeline-label" data-stage-note>{{ $statusLabel }}</span>
    </span>
</div>
