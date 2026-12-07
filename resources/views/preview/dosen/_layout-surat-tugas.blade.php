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
@endphp

<style>
    @font-face {
        font-family: 'Bauhaus93FTI';
        font-style: normal;
        font-weight: normal;
        src: url("{{ asset('fonts/surat-tugas/BAUHS93.TTF') }}") format('truetype');
    }
    @font-face {
        font-family: 'ArialBlackFTI';
        font-style: normal;
        font-weight: normal;
        src: url("{{ asset('fonts/surat-tugas/ariblk.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'HarlowSolidFTI';
        font-style: normal;
        font-weight: normal;
        src: url("{{ asset('fonts/surat-tugas/HARLOWSI.TTF') }}") format('truetype');
    }

    .st-paper {
        width: 210mm;
        max-width: 100%;
        min-height: 297mm;
        margin: 0 auto;
        background: #fff;
        padding: 33mm 25mm 30mm 34mm;
        font-family: "Times New Roman", Times, serif;
        font-size: {{ $compact ? '11pt' : '12pt' }};
        line-height: {{ $compact ? '1.4' : '1.44' }};
        color: #000;
        position: relative;
        box-sizing: border-box;
    }
    .st-paper p {
        margin: 0 0 {{ $compact ? '8px' : '11px' }} 0;
    }
    .st-paper table {
        width: 100%;
        border-collapse: collapse;
    }
    .st-paper .st-center { text-align: center; }
    .st-paper .st-left { text-align: left; }
    .st-paper .st-bold { font-weight: bold; }
    .st-paper .st-italic { font-style: italic; }
    .st-paper .st-underline { text-decoration: underline; }
    .st-paper .st-justify { text-align: justify; }
    .st-paper .st-indent { text-indent: 36px; }
    .st-paper .st-upper { text-transform: uppercase; }

    /* ===== KOP DI POJOK KIRI ATAS (PERSIS HEADER WORD FTI DI DRIVE) ===== */
    .st-paper .st-header {
        position: absolute;
        top: 7mm;
        left: 11mm;
    }
    .st-paper .st-header img {
        height: 76px;
        width: auto;
        display: block;
    }

    /* ===== JUDUL & NOMOR (BAUHAUS 93 + ARIAL BLACK PERSIS DRIVE FTI) ===== */
    .st-paper .st-judul {
        text-align: center;
        margin-top: 0;
        margin-bottom: {{ $compact ? '16px' : '24px' }};
    }
    .st-paper .st-judul .st-title {
        font-family: 'Bauhaus93FTI', 'Arial Black', Arial, sans-serif;
        font-size: 20pt;
        font-weight: normal;
        letter-spacing: 0.3px;
        line-height: 1.1;
    }
    .st-paper .st-judul .st-subtitle {
        font-family: 'ArialBlackFTI', 'Arial Black', Arial, sans-serif;
        font-size: 11pt;
        font-weight: normal;
        text-transform: uppercase;
        margin-top: 12px;
        line-height: 1.3;
    }
    .st-paper .st-judul .st-subtitle-line {
        display: inline-block;
        border-bottom: 2px solid #000;
        padding-bottom: 1px;
    }
    .st-paper .st-judul .st-nomor {
        font-family: 'ArialBlackFTI', 'Arial Black', Arial, sans-serif;
        font-size: 10.5pt;
        font-weight: normal;
        margin-top: 3px;
    }

    /* ===== SALAM (HARLOW SOLID ITALIC PERSIS DRIVE FTI) ===== */
    .st-paper .st-salam {
        font-family: 'HarlowSolidFTI', 'Brush Script MT', cursive;
        font-size: 13.5pt;
        font-weight: normal;
        font-style: normal;
        margin: {{ $compact ? '12px 0 10px 0' : '18px 0 14px 0' }};
    }

    .st-paper .st-single-name {
        font-family: "Times New Roman", Times, serif;
        font-weight: bold;
        font-size: 12pt;
        margin: 14px 0 14px 36px;
    }

    .st-paper .st-detail-table {
        width: calc(100% - 36px);
        margin: 8px 0 14px 36px;
    }
    .st-paper .st-detail-table td {
        padding: 2px 0;
        vertical-align: top;
    }
    .st-paper .st-detail-label {
        width: 24%;
    }
    .st-paper .st-detail-colon {
        width: 3%;
    }

    .st-paper .st-table {
        margin: 12px 0 14px 0;
        font-size: {{ $compact ? '10pt' : '11.5pt' }};
    }
    .st-paper .st-table th,
    .st-paper .st-table td {
        border: 1px solid #000;
        padding: {{ $compact ? '4px 6px' : '5px 8px' }};
        vertical-align: top;
    }
    .st-paper .st-table th {
        text-align: center;
        font-weight: bold;
        vertical-align: middle;
    }

    .st-paper .st-signature {
        width: 52%;
        margin-left: auto;
        margin-top: {{ $compact ? '18px' : '28px' }};
        line-height: 1.3;
    }
    .st-paper .st-signature p {
        margin: 0 0 2px 0;
    }
    .st-paper .st-signature .st-qr {
        width: 82px;
        height: 82px;
        margin: 8px 0;
        display: block;
    }
    .st-paper .st-signature .st-sign-space {
        height: 64px;
    }

    .st-paper .st-tembusan {
        margin-top: {{ $compact ? '14px' : '20px' }};
        font-size: 10pt;
        line-height: 1.35;
    }
    .st-paper .st-tembusan p {
        margin: 0 0 2px 0;
        text-align: left;
    }

    .st-paper .st-footer {
        position: absolute;
        bottom: 9mm;
        left: 0;
        width: 100%;
        text-align: center;
    }
    .st-paper .st-footer img {
        width: 345px;
        display: block;
        margin: 0 auto;
    }
</style>

<div class="st-paper">
    <div class="st-header">
        <img src="{{ asset('img/logo.jpeg') }}" alt="Logo Universitas YARSI">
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

    <div class="st-footer">
        <img src="{{ asset('img/footer.jpg') }}" alt="Footer Universitas YARSI">
    </div>
</div>
