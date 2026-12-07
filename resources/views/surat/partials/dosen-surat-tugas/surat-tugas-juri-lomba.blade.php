@php
    $namaLomba = $surat->data['nama_lomba'] ?? 'LOMBA';
    [$namaTempat, $kotaTempat] = lokasiSurat($surat);
    $tanggalText = formatRentangTanggalSurat($surat->data['tanggal_lomba'] ?? null);
    $waktuText = formatRentangWaktuSurat($surat->data['waktu_lomba'] ?? null);
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'JURI ' . e($namaLomba),
    'tembusan' => [
        'Wadek II',
        'Kepala Prodi ' . ($surat->user?->prodi ?: namaProdi($surat->user?->prodi)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        {{ $surat->data['informasi_lomba'] ?? '' }},
        <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    <p class="st-single-name">
        {{ $surat->data['nama_dosen'] ?? $surat->user?->name }}
    </p>

    <p class="st-bold st-justify">
        Untuk menjadi Juri kegiatan lomba pada:
    </p>

    <table class="st-detail-table">
        <tr>
            <td class="st-detail-label">Hari/Tanggal</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $tanggalText }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Waktu</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $waktuText }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Tempat</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $namaTempat ?? '-' }}@if($kotaTempat), {{ $kotaTempat }}@endif</td>
        </tr>
        <tr>
            <td class="st-detail-label">Agenda</td>
            <td class="st-detail-colon">:</td>
            <td class="st-justify">Juri kegiatan {{ $namaLomba }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
