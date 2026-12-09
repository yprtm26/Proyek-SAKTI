<?php

if (! function_exists('statusMahasiswa')) {
    function statusMahasiswa($status)
    {
        return match ($status) {
            'draf'                 => 'Draf',
            'menunggu'             => 'Menunggu Verifikasi TU',
            'diverifikasi_tu'      => 'Diverifikasi TU',
            'perlu_revisi'         => 'Perlu Revisi',
            'menunggu_kaprodi'     => 'Menunggu Kaprodi',
            'menunggu_dekan'       => 'Menunggu Dekan',
            'menunggu_admin_final' => 'Menunggu Finalisasi Admin',
            'disetujui_kaprodi'    => 'Disetujui Kaprodi',
            'disetujui_final'      => 'Disetujui',
            'ditolak'              => 'Ditolak',
            default                => ucfirst(str_replace('_', ' ', (string) $status)),
        };
    }
}

if (! function_exists('statusDosen')) {
    function statusDosen($status)
    {
        return match ($status) {
            'draf'                 => 'Draf',
            'menunggu'             => 'Menunggu Verifikasi TU',
            'diverifikasi_tu'      => 'Diverifikasi TU',
            'perlu_revisi'         => 'Perlu Revisi',
            'menunggu_kaprodi'     => 'Menunggu Persetujuan Kaprodi',
            'menunggu_dekan'       => 'Menunggu Persetujuan Dekan',
            'menunggu_admin_final' => 'Menunggu Finalisasi Admin',
            'disetujui_kaprodi'    => 'Disetujui Kaprodi',
            'disetujui_final'      => 'Disetujui',
            'ditolak'              => 'Ditolak',
            default                => ucfirst(str_replace('_', ' ', (string) $status)),
        };
    }
}

if (! function_exists('statusTahap')) {
    /**
     * B-25: Pemetaan status pengajuan ke tahap timeline.
     *
     * Tahap timeline: TU -> Kaprodi -> SekFak -> Dekan -> Selesai.
     * Status 'draf', 'perlu_revisi', dan 'ditolak' tidak termasuk tahap
     * tersebut dan ditandai terpisah oleh komponen timeline.
     */
    function statusTahap(string $status): string
    {
        return match ($status) {
            'draf'                 => 'draf',
            'menunggu',
            'diverifikasi_tu'      => 'tu',
            'perlu_revisi'         => 'revisi',
            'menunggu_kaprodi',
            'disetujui_kaprodi'    => 'kaprodi',
            'menunggu_dekan'       => 'dekan',
            'menunggu_admin_final',
            'disetujui_final'      => 'selesai',
            'ditolak'              => 'ditolak',
            default                => 'tu',
        };
    }
}

if (! function_exists('statusBadgeMeta')) {
    /**
     * B-27: Metadata badge status pengajuan dengan gaya soft (latar muda).
     *
     * Menunggu/diproses memakai amber atau biru muda, disetujui hijau muda,
     * revisi dan ditolak merah muda. Semua pasangan teks/latar memenuhi
     * rasio kontras >= 4.5:1 (WCAG AA).
     *
     * @return array{class: string, bg: string, fg: string}
     */
    function statusBadgeMeta(string $status): array
    {
        return match ($status) {
            'draf' => [
                'class' => 'sakti-badge sakti-badge-draf',
                'bg' => '#F1F5F9',
                'fg' => '#334155',
            ],
            'diverifikasi_tu' => [
                'class' => 'sakti-badge sakti-badge-diverifikasi',
                'bg' => '#DBEAFE',
                'fg' => '#1E40AF',
            ],
            'perlu_revisi' => [
                'class' => 'sakti-badge sakti-badge-revisi',
                'bg' => '#FEE2E2',
                'fg' => '#991B1B',
            ],
            'disetujui_final' => [
                'class' => 'sakti-badge sakti-badge-disetujui',
                'bg' => '#DCFCE7',
                'fg' => '#166534',
            ],
            'disetujui_kaprodi' => [
                'class' => 'sakti-badge sakti-badge-disetujui',
                'bg' => '#DCFCE7',
                'fg' => '#166534',
            ],
            'ditolak' => [
                'class' => 'sakti-badge sakti-badge-ditolak',
                'bg' => '#FEE2E2',
                'fg' => '#991B1B',
            ],
            default => [
                'class' => 'sakti-badge sakti-badge-menunggu',
                'bg' => '#FEF3C7',
                'fg' => '#92400E',
            ],
        };
    }
}
