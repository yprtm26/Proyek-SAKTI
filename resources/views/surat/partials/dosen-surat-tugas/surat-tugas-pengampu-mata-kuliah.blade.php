@php
    $semesterNama = $surat->data['semester'] ?? '-';
    $tahunAkademik = $surat->data['tahun_akademik'] ?? '-';
    $prodiKode = $surat->data['prodi'] ?? $surat->user?->prodi;
    $prodiNama = namaProdi($prodiKode);
    $statusDosen = $surat->data['status_dosen'] ?? 'Dosen Tetap';
    $daftarMatkul = is_array($surat->data['daftar_mata_kuliah'] ?? null) ? $surat->data['daftar_mata_kuliah'] : [];
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'compact' => true,
    'subtitleTop' => 'PENGAMPU MATA KULIAH SEMESTER ' . e($semesterNama) . ' TA. ' . e($tahunAkademik),
    'subtitle' => 'PRODI ' . e($prodiNama) . ' FTI UNIVERSITAS YARSI',
    'tembusan' => [
        'Wadek I',
        'Kepala Prodi ' . ($prodiKode ?: $prodiNama),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Dalam rangka penyelenggaraan Proses Belajar Mengajar Semester {{ $semesterNama }}
        Tahun Akademik {{ $tahunAkademik }} di Prodi {{ $prodiNama }} ({{ $prodiKode }})
        Fakultas Teknologi Informasi Universitas YARSI, perlu adanya pengangkatan dosen pengampu mata kuliah yang diselenggarakan.
        Dengan mempertimbangkan kualifikasi akademik, kompetensi, dan kualifikasi lainnya yang diperlukan,
        Dekan Fakultas Teknologi Informasi Universitas YARSI <span class="st-bold">mengizinkan dan menugaskan:</span>
    </p>

    <table class="st-detail-table" style="margin-left: 0; width: 100%;">
        <tr>
            <td style="width: 16%; vertical-align: top;">Nama</td>
            <td style="width: 3%; vertical-align: top;">:</td>
            <td class="st-bold">{{ $surat->data['nama_dosen'] ?? $surat->user?->name }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Status</td>
            <td style="vertical-align: top;">:</td>
            <td>{{ $statusDosen }}<br>Prodi {{ $prodiKode }} Fakultas Teknologi Informasi Universitas YARSI</td>
        </tr>
    </table>

    <p class="st-bold">Untuk mengampu mata kuliah sebagai berikut :</p>

    <table class="st-table">
        <thead>
            <tr>
                <th rowspan="2" width="6%">No</th>
                <th rowspan="2" width="38%">Mata Kuliah</th>
                <th rowspan="2" width="11%">Semester</th>
                <th colspan="2" width="18%">SKS</th>
                <th rowspan="2" width="27%">Keterangan</th>
            </tr>
            <tr>
                <th>Teori</th>
                <th>Praktikum</th>
            </tr>
        </thead>
        <tbody>
            @forelse($daftarMatkul as $idx => $mk)
                <tr>
                    <td class="st-center">{{ $idx + 1 }}</td>
                    <td>{{ $mk['nama_matkul'] ?? '-' }}</td>
                    <td class="st-center">{{ $mk['semester_mk'] ?? '-' }}</td>
                    <td class="st-center">{{ $mk['sks_teori'] ?? 0 }}</td>
                    <td class="st-center">{{ $mk['sks_praktikum'] ?? 0 }}</td>
                    <td>{{ $mk['keterangan'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="st-center">-</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="st-justify st-indent">
        Demikian surat tugas ini diberikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
