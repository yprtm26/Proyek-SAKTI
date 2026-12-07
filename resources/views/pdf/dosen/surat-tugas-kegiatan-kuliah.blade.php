@include('surat.partials.dosen-surat-tugas.surat-tugas-kegiatan-kuliah', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
