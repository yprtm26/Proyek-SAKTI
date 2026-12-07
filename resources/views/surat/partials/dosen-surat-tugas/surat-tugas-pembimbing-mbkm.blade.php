@php
    $jenisProgram = $surat->data['jenis_program'] ?? 'MBKM';
    $semesterNama = $surat->data['semester'] ?? '-';
    $tahunAkademik = $surat->data['tahun_akademik'] ?? '-';
    $prodiKode = $surat->data['prodi'] ?? $surat->user?->prodi;
    $prodiNama = namaProdi($prodiKode);
    $periodeText = formatRentangTanggalSurat($surat->data['tanggal_mulai'] ?? null, $surat->data['tanggal_selesai'] ?? null);
    $daftarBimbingan = is_array($surat->data['daftar_bimbingan'] ?? null) ? $surat->data['daftar_bimbingan'] : [];
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'compact' => true,
    'subtitleTop' => 'PEMBIMBING ' . e($jenisProgram) . ' SEMESTER ' . e($semesterNama) . ' TA. ' . e($tahunAkademik),
    'subtitle' => 'PRODI ' . e($prodiNama) . ' (' . e($prodiKode) . ')',
    'tembusan' => [
        'Wadek I',
        'Kepala Prodi ' . ($prodiKode ?: $prodiNama),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka pelaksanaan program {{ $jenisProgram }} mahasiswa Program Studi {{ $prodiNama }} ({{ $prodiKode }})
        Fakultas Teknologi Informasi Universitas YARSI Semester {{ $semesterNama }} Tahun Akademik {{ $tahunAkademik }},
        <span class="st-bold">dengan ini kami menugaskan:</span>
    </p>

    <p class="st-single-name">
        {{ $surat->data['nama_dosen'] ?? $surat->user?->name }}
    </p>

    <p class="st-justify">
        Sebagai <span class="st-bold">Dosen Pembimbing {{ $jenisProgram }}</span> pada periode
        <span class="st-bold">{{ $periodeText }}</span> dengan daftar mahasiswa bimbingan sebagai berikut:
    </p>

    <table class="st-table">
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="18%">NPM</th>
                <th width="28%">Nama Mahasiswa</th>
                <th width="22%">Program</th>
                <th width="26%">Mitra / Lokasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($daftarBimbingan as $idx => $mhs)
                <tr>
                    <td class="st-center">{{ $idx + 1 }}</td>
                    <td class="st-center">{{ $mhs['npm'] ?? '-' }}</td>
                    <td>{{ $mhs['nama_mahasiswa'] ?? '-' }}</td>
                    <td>{{ $mhs['program'] ?? '-' }}</td>
                    <td>{{ $mhs['mitra'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="st-center">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini kami berikan, agar dapat dilaksanakan dan dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
