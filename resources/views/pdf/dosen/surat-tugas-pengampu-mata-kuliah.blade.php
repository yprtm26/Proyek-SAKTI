@include('surat.partials.dosen-surat-tugas.surat-tugas-pengampu-mata-kuliah', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
