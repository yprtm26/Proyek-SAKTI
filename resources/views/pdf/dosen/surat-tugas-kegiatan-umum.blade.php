@include('surat.partials.dosen-surat-tugas.surat-tugas-kegiatan-umum', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
