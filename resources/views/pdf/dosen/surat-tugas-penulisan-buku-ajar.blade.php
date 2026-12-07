@include('surat.partials.dosen-surat-tugas.surat-tugas-penulisan-buku-ajar', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
