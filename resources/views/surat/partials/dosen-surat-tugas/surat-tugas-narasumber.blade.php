@php
    [$namaTempat, $kotaTempat] = lokasiSurat($surat);
    $tanggalText = formatRentangTanggalSurat($surat->data['tanggal'] ?? null);
    $waktuText = formatRentangWaktuSurat($surat->data['waktu'] ?? null);
    $prodiKode = $surat->user?->prodi;
    $keperluan = $surat->data['keperluan'] ?? 'KEGIATAN NARASUMBER';
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitleTop' => 'NARASUMBER',
    'subtitle' => e($keperluan),
    'tembusan' => [
        'Kepala Prodi ' . ($prodiKode ?: namaProdi($prodiKode)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Sehubungan dengan {{ $surat->data['informasi'] ?? '' }},
        <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    <p class="st-single-name">
        {{ $surat->data['nama_dosen'] ?? $surat->user?->name }}
    </p>

    <p class="st-justify">
        untuk menjadi narasumber kegiatan pada:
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
            <td class="st-justify">{{ $keperluan }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini diberikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
