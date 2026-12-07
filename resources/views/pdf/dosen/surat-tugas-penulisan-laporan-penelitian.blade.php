@include('surat.partials.dosen-surat-tugas.surat-tugas-penulisan-laporan-penelitian', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
