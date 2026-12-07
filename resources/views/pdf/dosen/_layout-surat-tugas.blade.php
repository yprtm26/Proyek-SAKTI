@php
    $compact = (bool) ($compact ?? false);
    $subtitleHtml = $subtitle ?? null;
    $prodiKodeDefault = $surat->data['prodi'] ?? $surat->user?->prodi;
    $tembusanList = $tembusan ?? [
        'Kepala Prodi ' . ($prodiKodeDefault ?: namaProdi($surat->user?->prodi)),
        'Arsip',
    ];
    $resolvedQrUrl = $qrUrl
        ?? (! empty($surat->qr_token)
            ? 'https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=' . urlencode(url('/surat/validasi/' . $surat->qr_token))
            : null);
    $tanggalTtd = ($surat->tanggal_disetujui_final
        ? \Carbon\Carbon::parse($surat->tanggal_disetujui_final)
        : now())->locale('id')->translatedFormat('j F Y');
    $penandatangan = $surat->penandatangan ?: 'Dr. Ummi Azizah Rachmawati, M.Kom.';

    $fontBauhaus = str_replace('\\', '/', public_path('fonts/surat-tugas/BAUHS93.TTF'));
    $fontArialBlack = str_replace('\\', '/', public_path('fonts/surat-tugas/ariblk.ttf'));
    $fontHarlow = str_replace('\\', '/', public_path('fonts/surat-tugas/HARLOWSI.TTF'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @font-face {
            font-family: 'Bauhaus93FTI';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontBauhaus }}') format('truetype');
        }
        @font-face {
            font-family: 'ArialBlackFTI';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontArialBlack }}') format('truetype');
        }
        @font-face {
            font-family: 'HarlowSolidFTI';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontHarlow }}') format('truetype');
        }

        @page {
            size: A4 portrait;
            margin: 2.8cm 2.4cm 2.4cm 3.2cm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: {{ $compact ? '10.5pt' : '11.5pt' }};
            line-height: {{ $compact ? '1.35' : '1.4' }};
            color: #000;
            margin: 0;
            padding: 0;
        }

        p {
            margin: 0 0 {{ $compact ? '7px' : '9px' }} 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .st-center { text-align: center; }
        .st-left { text-align: left; }
        .st-bold { font-weight: bold; }
        .st-italic { font-style: italic; }
        .st-underline { text-decoration: underline; }
        .st-justify { text-align: justify; }
        .st-indent { text-indent: 36px; }
        .st-upper { text-transform: uppercase; }

        /* ===== KOP SURAT POJOK KIRI ATAS (PERSIS DRIVE FTI) ===== */
        .st-header {
            position: fixed;
            top: -2.2cm;
            left: -2.1cm;
        }
        .st-header img {
            height: 74px;
            width: auto;
        }

        /* ===== JUDUL & NOMOR (BAUHAUS 93 + ARIAL BLACK PERSIS DRIVE FTI) ===== */
        .st-judul {
            text-align: center;
            margin-top: 0;
            margin-bottom: {{ $compact ? '12px' : '18px' }};
        }
        .st-judul .st-title {
            font-family: 'Bauhaus93FTI', "DejaVu Sans", Arial, sans-serif;
            font-size: 20pt;
            font-weight: normal;
            letter-spacing: 0.3px;
            line-height: 1.1;
        }
        .st-judul .st-subtitle {
            font-family: 'ArialBlackFTI', "DejaVu Sans", Arial, sans-serif;
            font-size: 11pt;
            font-weight: normal;
            text-transform: uppercase;
            margin-top: 8px;
            line-height: 1.3;
        }
        .st-judul .st-subtitle-line {
            display: inline-block;
            border-bottom: 2px solid #000;
            padding-bottom: 1px;
        }
        .st-judul .st-nomor {
            font-family: 'ArialBlackFTI', "DejaVu Sans", Arial, sans-serif;
            font-size: 10.5pt;
            font-weight: normal;
            margin-top: 2px;
        }

        /* ===== SALAM (HARLOW SOLID ITALIC PERSIS DRIVE FTI) ===== */
        .st-salam {
            font-family: 'HarlowSolidFTI', "Times New Roman", serif;
            font-size: 13pt;
            font-weight: normal;
            font-style: normal;
            margin: {{ $compact ? '10px 0 8px 0' : '14px 0 10px 0' }};
        }

        /* ===== PENERIMA TUNGGAL ===== */
        .st-single-name {
            font-family: "Times New Roman", Times, serif;
            font-weight: bold;
            font-size: 12pt;
            margin: 14px 0 14px 36px;
        }

        /* ===== TABEL DETAIL KEY-VALUE ===== */
        .st-detail-table {
            width: 90%;
            margin: 8px 0 14px 36px;
        }
        .st-detail-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .st-detail-label {
            width: 24%;
        }
        .st-detail-colon {
            width: 3%;
        }

        /* ===== TABEL BERGARIS (PERSONEL / RPS / MATKUL / MBKM / ANGGOTA) ===== */
        .st-table {
            margin: 12px 0 14px 0;
            font-size: {{ $compact ? '10pt' : '11.5pt' }};
        }
        .st-table th,
        .st-table td {
            border: 1px solid #000;
            padding: {{ $compact ? '4px 6px' : '5px 8px' }};
            vertical-align: top;
        }
        .st-table th {
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
        }

        /* ===== PENGESAHAN / TTD ===== */
        .st-signature {
            width: 52%;
            margin-left: auto;
            margin-top: {{ $compact ? '14px' : '18px' }};
            line-height: 1.3;
        }
        .st-signature p {
            margin: 0 0 2px 0;
        }
        .st-signature .st-qr {
            width: 72px;
            height: 72px;
            margin: 6px 0;
            display: block;
        }
        .st-signature .st-sign-space {
            height: 54px;
        }

        /* ===== TEMBUSAN ===== */
        .st-tembusan {
            margin-top: {{ $compact ? '8px' : '10px' }};
            font-size: 10pt;
            line-height: 1.3;
        }
        .st-tembusan p {
            margin: 0 0 2px 0;
        }

        /* ===== FOOTER TETAP DI BAWAH HALAMAN A4 ===== */
        .st-footer {
            position: fixed;
            bottom: -1.8cm;
            left: -2.1cm;
            right: -1.3cm;
            text-align: center;
        }
        .st-footer img {
            width: 340px;
        }
    </style>
</head>
<body>

    <div class="st-header">
        <img src="{{ public_path('img/logo.jpeg') }}" alt="Logo Universitas YARSI">
    </div>

    <div class="st-footer">
        <img src="{{ public_path('img/footer.jpg') }}" alt="Footer Universitas YARSI">
    </div>

    <div class="st-judul">
        <div class="st-title">SURAT TUGAS</div>
        @if(! empty($subtitleHtml))
            <div class="st-subtitle">
                @if(! empty($subtitleTop))
                    <div>{!! $subtitleTop !!}</div>
                @endif
                <span class="st-subtitle-line">{!! $subtitleHtml !!}</span>
            </div>
        @endif
        <div class="st-nomor">No. : {{ $surat->nomor_surat ?? '—' }}</div>
    </div>

    <p class="st-salam">Assalamu'alaikum. Wr. Wb.</p>

    {{ $slot }}

    <p class="st-salam">Wassalamu'alaikum. Wr. Wb.</p>

    <div class="st-signature">
        <p>Jakarta, {{ $tanggalTtd }}</p>
        <p class="st-bold">DEKAN<br>FAKULTAS TEKNOLOGI INFORMASI</p>

        @if($resolvedQrUrl)
            <img class="st-qr" src="{{ $resolvedQrUrl }}" alt="QR Validasi">
        @else
            <div class="st-sign-space"></div>
        @endif

        <p class="st-bold">{{ $penandatangan }}</p>
    </div>

    <div class="st-tembusan">
        <p class="st-bold">Tembusan :</p>
        @foreach($tembusanList as $idx => $item)
            <p>{{ $idx + 1 }}. {{ $item }}</p>
        @endforeach
    </div>

</body>
</html>
