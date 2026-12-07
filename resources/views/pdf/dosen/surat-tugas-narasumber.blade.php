@include('surat.partials.dosen-surat-tugas.surat-tugas-narasumber', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
