@include('surat.partials.dosen-surat-tugas.surat-tugas-pendaftaran-hak-kekayaan-intelektual', ['layout' => 'pdf.dosen._layout-surat-tugas', 'surat' => $surat, 'qrUrl' => $qrUrl ?? null])
