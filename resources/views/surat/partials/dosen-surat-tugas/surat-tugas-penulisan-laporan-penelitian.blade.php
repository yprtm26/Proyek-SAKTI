@php
    $prodiKode = $surat->user?->prodi;
    $prodiLengkap = namaProdi($prodiKode);
    $infoPenelitian = $surat->data['informasi_penelitian'] ?? ($surat->data['tujuan_penulisan'] ?? '-');
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'PENULISAN LAPORAN PENELITIAN',
    'tembusan' => [
        'Wadek II',
        'Kepala Prodi ' . ($prodiKode ?: $prodiLengkap),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka pemenuhan luaran hasil penelitian dosen Program Studi
        {{ $prodiLengkap }} ({{ $prodiKode }}) Program Sarjana Fakultas Teknologi Informasi
        Universitas YARSI, <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    <p class="st-single-name">
        {{ $surat->data['nama_dosen'] ?? $surat->user?->name }}
    </p>

    <p class="st-justify">
        untuk melaksanakan tugas pada:
    </p>

    <table class="st-detail-table">
        <tr>
            <td class="st-detail-label">Agenda</td>
            <td class="st-detail-colon">:</td>
            <td>Penulisan laporan hasil penelitian</td>
        </tr>
        <tr>
            <td class="st-detail-label">Judul / Topik</td>
            <td class="st-detail-colon">:</td>
            <td class="st-justify">{{ $infoPenelitian }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Tujuan / Tempat</td>
            <td class="st-detail-colon">:</td>
            <td class="st-justify">{{ $surat->data['tujuan_penulisan'] ?? '-' }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini diberikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
