@include('surat.partials.dosen-surat-tugas.surat-tugas-penulisan-publikasi-artikel-ilmiah', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
