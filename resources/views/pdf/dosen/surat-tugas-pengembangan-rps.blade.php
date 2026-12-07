@include('surat.partials.dosen-surat-tugas.surat-tugas-pengembangan-rps', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
