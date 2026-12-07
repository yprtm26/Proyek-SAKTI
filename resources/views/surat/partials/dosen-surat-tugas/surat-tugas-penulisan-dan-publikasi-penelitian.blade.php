@php
    $anggota = is_array($surat->data['anggota'] ?? null) ? $surat->data['anggota'] : [];
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'PENULISAN DAN PUBLIKASI PENELITIAN',
    'tembusan' => [
        'Wadek II',
        'Kepala Prodi ' . ($surat->user?->prodi ?: namaProdi($surat->user?->prodi)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka pemenuhan luaran hasil penelitian dosen Fakultas Teknologi Informasi Universitas YARSI,
        <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    @if(count($anggota) > 0)
        <table class="st-table">
            <thead>
                <tr>
                    <th width="8%">No</th>
                    <th width="52%">Nama</th>
                    <th width="40%">Sebagai</th>
                </tr>
            </thead>
            <tbody>
                @foreach($anggota as $i => $a)
                    <tr>
                        <td class="st-center">{{ $i + 1 }}</td>
                        <td class="st-bold">{{ $a['nama'] ?? '-' }}</td>
                        <td>{{ $a['keterangan'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="st-single-name">{{ $surat->user?->name }}</p>
    @endif

    <p class="st-justify st-indent">
        Untuk menulis dan mempublikasikan penelitian dengan judul
        <span class="st-bold">"{{ $surat->data['judul'] ?? '-' }}"</span>
        pada Jurnal <span class="st-bold">{{ $surat->data['nama_jurnal'] ?? '-' }}</span>
        @if(! empty($surat->data['link_jurnal']))
            di <span class="st-underline">{{ $surat->data['link_jurnal'] }}</span>
        @endif.
    </p>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
