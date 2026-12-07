<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $surat->jenisSurat->nama ?? 'Surat Resmi FTI' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2cm 2cm 2cm 2cm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000000;
            margin: 0;
            padding: 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .kop {
            text-align: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }

        .kop-title {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }

        .kop-subtitle {
            font-size: 11pt;
            margin: 2px 0 0 0;
        }

        .judul {
            text-align: center;
            margin: 18px 0;
        }

        .judul-utama {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 0;
        }

        .nomor {
            font-size: 11.5pt;
            font-weight: bold;
            margin: 6px 0 0 0;
        }

        table.info {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 18px 0;
            table-layout: fixed;
        }

        table.info td {
            padding: 4px 4px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.info td.label {
            width: 32%;
            font-weight: bold;
        }

        table.info td.sep {
            width: 3%;
        }

        .signature {
            width: 48%;
            margin-left: auto;
            margin-top: 28px;
            page-break-inside: avoid;
        }

        .signature p {
            margin: 0 0 6px 0;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 14px;
        }
    </style>
</head>
<body>
    <div class="kop">
        <p class="kop-title">Universitas YARSI</p>
        <p class="kop-subtitle">Fakultas Teknologi Informasi — Sistem Administrasi dan Kelola Tata Informasi (SAKTI)</p>
    </div>

    <div class="judul">
        <p class="judul-utama">{{ \App\Support\TextNormalizer::collapse((string) ($surat->jenisSurat->nama ?? 'Surat Resmi')) }}</p>
        <p class="nomor">Nomor: {{ $surat->nomor_surat }}</p>
    </div>

    <p>Yang bertanda tangan di bawah ini menerangkan rincian pengajuan surat resmi sebagai berikut:</p>

    <table class="info">
        <tr>
            <td class="label">Nama Pengusul</td>
            <td class="sep">:</td>
            <td>{{ \App\Support\TextNormalizer::collapse((string) ($surat->user->name ?? '-')) }}</td>
        </tr>
        @if($surat->user?->npm)
        <tr>
            <td class="label">NPM</td>
            <td class="sep">:</td>
            <td>{{ $surat->user->npm }}</td>
        </tr>
        @elseif($surat->user?->nidn)
        <tr>
            <td class="label">NIDN / NIK</td>
            <td class="sep">:</td>
            <td>{{ $surat->user->nidn }}</td>
        </tr>
        @endif
        @if($surat->user?->prodi)
        <tr>
            <td class="label">Program Studi</td>
            <td class="sep">:</td>
            <td>{{ $surat->user->prodi }}</td>
        </tr>
        @endif
        @if(! empty($surat->nama_tempat) || ! empty($surat->kota))
        <tr>
            <td class="label">Nama Tempat / Gedung</td>
            <td class="sep">:</td>
            <td>{{ \App\Support\TextNormalizer::collapse((string) ($surat->nama_tempat ?? '-')) }}</td>
        </tr>
        <tr>
            <td class="label">Kota / Kabupaten</td>
            <td class="sep">:</td>
            <td>{{ \App\Support\TextNormalizer::collapse((string) ($surat->kota ?? '-')) }}</td>
        </tr>
        @endif
        @foreach(($normalizedData ?? []) as $key => $val)
            @if(! in_array($key, ['nama_tempat', 'kota', 'tempat', 'tempat_lomba'], true) && is_scalar($val) && trim((string) $val) !== '')
            <tr>
                <td class="label">{{ ucwords(str_replace('_', ' ', (string) $key)) }}</td>
                <td class="sep">:</td>
                <td>{{ \App\Support\TextNormalizer::collapse((string) $val) }}</td>
            </tr>
            @endif
        @endforeach
    </table>

    <p>Demikian surat resmi ini diterbitkan untuk dipergunakan sebagaimana mestinya.</p>

    <div class="signature">
        <p>Jakarta, {{ optional($surat->tanggal_disetujui_final)->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</p>
        <p>Dekan Fakultas Teknologi Informasi,</p>
        @if(! empty($surat->qr_token) && ! empty($qrUrl))
            <p><img src="{{ $qrUrl }}" alt="QR Verifikasi" style="width: 90px; height: 90px;"></p>
        @endif
        <p class="signature-name">{{ $surat->penandatangan ?: 'Dr. Ummi Azizah Rachmawati, M.Kom.' }}</p>
    </div>
</body>
</html>
