@php
    $anggota = is_array($surat->data['anggota'] ?? null) ? $surat->data['anggota'] : [];
    $tglDaftar = ! empty($surat->data['tanggal_pendaftaran'])
        ? \Carbon\Carbon::parse($surat->data['tanggal_pendaftaran'])->locale('id')->translatedFormat('d F Y')
        : '-';
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'PENDAFTARAN HAK KEKAYAAN INTELEKTUAL (HKI)',
    'tembusan' => [
        'Wadek II',
        'Kepala Prodi ' . ($surat->user?->prodi ?: namaProdi($surat->user?->prodi)),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka pemenuhan salah satu dharma di bidang penelitian dosen Fakultas Teknologi Informasi
        Universitas YARSI, <span class="st-bold">dengan ini kami mengizinkan dan menugaskan:</span>
    </p>

    @if(count($anggota) > 0)
        <table class="st-table">
            <thead>
                <tr>
                    <th width="8%">No</th>
                    <th width="52%">Nama</th>
                    <th width="40%">Keterangan</th>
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
        Untuk mendaftarkan Surat Pencatatan Ciptaan Program Komputer
        <span class="st-bold">"{{ $surat->data['judul_karya'] ?? '-' }}"</span>
        ke Direktorat Jenderal Kekayaan Intelektual, Kementerian Hukum dan Hak Asasi Manusia pada
        {{ $tglDaftar }}.
    </p>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan agar pihak-pihak yang terkait dapat membantu seperlunya.
    </p>
@endcomponent
