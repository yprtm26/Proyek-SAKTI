@php
    $namaPelatihan = $surat->data['nama_pelatihan'] ?? 'PELATIHAN';
    $tanggalText = formatRentangTanggalSurat($surat->data['tanggal_pelatihan'] ?? null);
    $waktuText = formatRentangWaktuSurat($surat->data['waktu_pelatihan'] ?? null);
    $prodiKode = $surat->user?->prodi;
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitleTop' => 'MENGIKUTI PELATIHAN',
    'subtitle' => e($namaPelatihan),
    'tembusan' => [
        'Kepala Prodi ' . ($prodiKode ?: namaProdi($prodiKode)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka mengikuti kegiatan pengembangan diri untuk meningkatkan kompetensi dosen
        Fakultas Teknologi Informasi Universitas YARSI,
        <span class="st-bold">dengan ini kami menugaskan:</span>
    </p>

    <p class="st-single-name">
        {{ $surat->data['nama_dosen'] ?? $surat->user?->name }}
    </p>

    <p class="st-justify">
        untuk mengikuti kegiatan pada:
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
            <td class="st-detail-label">Agenda</td>
            <td class="st-detail-colon">:</td>
            <td class="st-justify">{{ $namaPelatihan }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini diberikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
