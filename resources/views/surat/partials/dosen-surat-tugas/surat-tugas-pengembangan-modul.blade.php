@php
    $namaMatkul = $surat->data['nama_matkul'] ?? '-';
    $prodiKode = $surat->data['prodi'] ?? $surat->user?->prodi;
    $prodiTampil = $surat->data['prodi_nama']
        ?? (namaProdi($prodiKode) !== '-' ? namaProdi($prodiKode) : ($prodiKode ?? '-'));
    $semester = $surat->data['semester'] ?? '-';
    $tahunAkademik = $surat->data['tahun_akademik'] ?? '-';
    $jumlahSks = $surat->data['sks'] ?? null;
@endphp

@component($layout, [
    'surat' => $surat,
    'qrUrl' => $qrUrl ?? null,
    'subtitle' => 'PENGEMBANGAN MODUL PEMBELAJARAN',
    'tembusan' => [
        'Wadek I',
        'Kepala Prodi ' . ($prodiKode ?: $prodiTampil),
        'Arsip',
    ],
])
    <p class="st-justify st-indent">
        Sehubungan dengan persiapan pelaksanaan kegiatan Proses Belajar Mengajar (PBM) pada semester
        {{ $semester }} TA. {{ $tahunAkademik }} Prodi {{ $prodiTampil }}
        FTI Universitas YARSI, <span class="st-bold">dengan ini kami menugaskan dosen:</span>
    </p>

    <table class="st-table" style="width: 88%; margin: 14px auto;">
        <thead>
            <tr>
                <th width="10%">No</th>
                <th width="42%">Nama</th>
                <th width="{{ $jumlahSks ? '32%' : '48%' }}">Mata Kuliah</th>
                @if($jumlahSks)
                    <th width="16%">Jumlah SKS</th>
                @endif
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="st-center st-bold">1</td>
                <td class="st-bold">{{ $surat->data['nama_dosen'] ?? $surat->user?->name }}</td>
                <td class="st-bold">{{ $namaMatkul }}</td>
                @if($jumlahSks)
                    <td class="st-center st-bold">{{ $jumlahSks }}</td>
                @endif
            </tr>
        </tbody>
    </table>

    <p class="st-justify">
        untuk membuat pengembangan <span class="st-bold">Modul Pembelajaran Semester</span>
        mata kuliah tersebut pada semester {{ $semester }} TA. {{ $tahunAkademik }}.
    </p>

    <p class="st-justify st-indent">
        Demikian surat tugas ini diberikan, agar dapat dipergunakan sebagaimana mestinya.
    </p>
@endcomponent
