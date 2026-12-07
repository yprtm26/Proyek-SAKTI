@php
    [$namaTempat, $kotaTempat] = lokasiSurat($surat);
    $tanggalText = formatRentangTanggalSurat($surat->data['tanggal'] ?? null);
    $waktuText = formatRentangWaktuSurat($surat->data['waktu'] ?? null);
    $namaKegiatan = $surat->data['nama_kegiatan'] ?? 'KEGIATAN KULIAH';
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'KEGIATAN KULIAH ' . e($namaKegiatan),
    'tembusan' => [
        'Wadek I',
        'Kepala Prodi ' . ($surat->user?->prodi ?: namaProdi($surat->user?->prodi)),
        'Kalab & K',
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Yang bertanda tangan di bawah ini:
    </p>

    <table class="st-detail-table">
        <tr>
            <td class="st-detail-label">Nama</td>
            <td class="st-detail-colon">:</td>
            <td class="st-bold">{{ $surat->data['nama_penugas'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Jabatan</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $surat->data['jabatan_penugas'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Instansi</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $surat->data['instansi_penugas'] ?? '-' }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        <span class="st-bold">Dengan ini menugaskan kepada:</span>
    </p>

    <table class="st-detail-table">
        <tr>
            <td class="st-detail-label">Nama</td>
            <td class="st-detail-colon">:</td>
            <td class="st-bold">{{ $surat->data['nama_ditugaskan'] ?? $surat->user?->name }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">NIP / NIDN</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $surat->data['no_nip'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Jabatan</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $surat->data['jabatan_ditugaskan'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="st-detail-label">Instansi</td>
            <td class="st-detail-colon">:</td>
            <td>{{ $surat->data['instansi_ditugaskan'] ?? '-' }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        Untuk membantu pelaksanaan kegiatan <span class="st-bold">{{ $namaKegiatan }}</span>
        ({{ $surat->data['sks'] ?? '-' }} SKS) yang dilaksanakan pada:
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
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan, agar dapat dilaksanakan dengan penuh tanggung jawab dan dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
