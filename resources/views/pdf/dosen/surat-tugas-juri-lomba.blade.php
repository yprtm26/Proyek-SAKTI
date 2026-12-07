@include('surat.partials.dosen-surat-tugas.surat-tugas-juri-lomba', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
