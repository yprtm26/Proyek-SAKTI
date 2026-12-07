@php
    $personel = \App\Support\SuratPersonelSync::readFromSurat($surat);
    [$namaTempat, $kotaTempat] = lokasiSurat($surat);
    $tanggalText = formatRentangTanggalSurat($surat->data['tanggal_mulai'] ?? null, $surat->data['tanggal_selesai'] ?? null);
    $waktuText = formatRentangWaktuSurat($surat->data['waktu_mulai'] ?? null, $surat->data['waktu_selesai'] ?? null);
    $kategori = (string) ($surat->data['kategori_kegiatan'] ?? '');
    $wadekTembusan = match (true) {
        str_contains($kategori, 'Akreditasi'), str_contains($kategori, 'Kurikulum') => 'Wadek I',
        str_contains($kategori, 'Mahasiswa') => 'Wadek III',
        default => 'Wadek II',
    };
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => e($surat->data['perihal'] ?? 'PENUGASAN KEGIATAN'),
    'tembusan' => [
        $wadekTembusan,
        'Kepala Prodi ' . ($surat->user?->prodi ?: namaProdi($surat->user?->prodi)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        {{ $surat->data['dasar_penugasan'] ?? '' }},
        <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    @if(count($personel) === 1)
        <p class="st-single-name">
            {{ $personel[0]['nama'] }}@if(! empty($personel[0]['instansi'])) ({{ $personel[0]['instansi'] }})@endif
        </p>
    @elseif(count($personel) > 1)
        <table class="st-table">
            <thead>
                <tr>
                    <th width="8%">No</th>
                    <th width="54%">Nama</th>
                    <th width="38%">Peran / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($personel as $idx => $p)
                    <tr>
                        <td class="st-center">{{ $idx + 1 }}</td>
                        <td class="st-bold">
                            {{ $p['nama'] }}@if(! empty($p['instansi'])) ({{ $p['instansi'] }})@endif
                        </td>
                        <td>{{ $p['peran'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="st-single-name">
            {{ $surat->data['nama_dosen'] ?? $surat->user?->name }}
        </p>
    @endif

    <p class="st-bold st-justify">
        Untuk melaksanakan kegiatan tersebut pada:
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
            <td class="st-justify">{{ $surat->data['agenda'] ?? '-' }}</td>
        </tr>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan, agar dapat dilaksanakan dan dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
