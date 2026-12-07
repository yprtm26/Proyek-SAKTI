@php
    $anggota = is_array($surat->data['anggota'] ?? null) ? $surat->data['anggota'] : [];
    [$namaTempat, $kotaTempat] = lokasiSurat($surat);
    $tglBuku = ! empty($surat->data['tanggal'])
        ? \Carbon\Carbon::parse($surat->data['tanggal'])->locale('id')->translatedFormat('d F Y')
        : '-';
    $prodiTampil = $surat->data['prodi_nama']
        ?? (namaProdi($surat->data['prodi'] ?? $surat->user?->prodi) !== '-'
            ? namaProdi($surat->data['prodi'] ?? $surat->user?->prodi)
            : ($surat->data['prodi'] ?? '-'));
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'PENULISAN BUKU AJAR ' . e($surat->data['prodi'] ?? ''),
    'tembusan' => [
        'Wakil Rektor I',
        'Kepala Prodi ' . ($surat->user?->prodi ?: namaProdi($surat->user?->prodi)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka pemenuhan salah satu dharma di bidang penelitian dosen Fakultas Teknologi Informasi
        Universitas YARSI, <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    @if(count($anggota) === 1)
        <p class="st-single-name">{{ $anggota[0]['nama'] ?? '-' }}</p>
    @elseif(count($anggota) > 1)
        <table class="st-table">
            <thead>
                <tr>
                    <th width="8%">No</th>
                    <th>Nama Penulis</th>
                </tr>
            </thead>
            <tbody>
                @foreach($anggota as $i => $a)
                    <tr>
                        <td class="st-center">{{ $i + 1 }}</td>
                        <td class="st-bold">{{ $a['nama'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="st-single-name">{{ $surat->user?->name }}</p>
    @endif

    <p class="st-justify st-indent">
        Untuk menulis buku ajar Program Studi <span class="st-bold">{{ $prodiTampil }}</span>
        dan mendaftarkan Surat Pencatatan Ciptaan Buku dengan judul
        <span class="st-bold">"{{ $surat->data['judul'] ?? '-' }}"</span>
        ke {{ $namaTempat ?? '-' }}@if($kotaTempat), {{ $kotaTempat }}@endif
        pada {{ $tglBuku }}.
    </p>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan agar pihak-pihak yang terkait dapat membantu seperlunya.
    </p>
@endcomponent
