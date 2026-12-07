@include('surat.partials.dosen-surat-tugas.surat-tugas-pembimbing-mbkm', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
