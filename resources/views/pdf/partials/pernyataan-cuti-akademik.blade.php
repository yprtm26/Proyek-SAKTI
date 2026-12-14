@php
    $isPdf = ! empty($forPdf);
    $logoSrc = $isPdf ? public_path('img/logo.jpeg') : asset('img/logo.jpeg');
@endphp

<div class="surat-manual-sheet">
    <div class="surat-header-logo">
        <img src="{{ $logoSrc }}" alt="Logo Universitas YARSI FTI">
    </div>

    <div class="surat-title">PERNYATAAN CUTI AKADEMIK</div>

    <p class="surat-p">Assalamu&rsquo;alaikum Wr.Wb.</p>

    <p class="surat-p">Yang bertandatangan di bawah ini :</p>

    <table class="surat-biodata" width="100%">
        <tr>
            <td class="label-col">Nama</td>
            <td class="colon-col">:</td>
            <td class="dots-cell">&nbsp;</td>
        </tr>
        <tr>
            <td class="label-col">NPM</td>
            <td class="colon-col">:</td>
            <td class="dots-cell">&nbsp;</td>
        </tr>
        <tr>
            <td class="label-col">Program Studi</td>
            <td class="colon-col">:</td>
            <td class="dots-cell">&nbsp;</td>
        </tr>
    </table>

    <p class="surat-p" style="line-height: 2;">
        menyatakan <span class="dots-inline" style="width: 170px;">&nbsp;</span>
        akademik pada semester <span class="dots-inline" style="width: 95px;">&nbsp;</span>
        tahun akademik <span class="dots-inline" style="width: 65px;">&nbsp;</span> / <span class="dots-inline" style="width: 65px;">&nbsp;</span>
    </p>

    <p class="surat-p" style="margin-bottom: 4px;">dikarenakan:</p>
    <div class="dots-line">&nbsp;</div>
    <div class="dots-line" style="margin-bottom: 18px;">&nbsp;</div>

    <p class="surat-p">
        Demikianlah pemberitahuan saya. Atas perhatian, saya mengucapkan terima kasih.
    </p>

    <p class="surat-p">Wassalamu&rsquo;alaikum Wr.Wb.</p>

    <table width="100%" style="margin-top: 18px;">
        <tr>
            <td width="55%">&nbsp;</td>
            <td width="45%">
                Jakarta, <span class="dots-inline" style="width: 150px;">&nbsp;</span>
            </td>
        </tr>
        <tr>
            <td>&nbsp;</td>
            <td class="ttd-cell" style="padding-top: 56px; text-align: center;">
                <div class="ttd-line">&nbsp;</div>
                <div class="ttd-role">Mahasiswa,</div>
            </td>
        </tr>
    </table>

    <div class="ttd-section-heading">Menyetujui :</div>

    <table width="100%">
        <tr>
            <td width="45%" class="ttd-cell" style="padding-top: 54px; text-align: center;">
                <div class="ttd-line">&nbsp;</div>
                <div class="ttd-role">Orang tua/wali,</div>
            </td>
            <td width="10%">&nbsp;</td>
            <td width="45%" class="ttd-cell" style="padding-top: 54px; text-align: center;">
                <div class="ttd-line">&nbsp;</div>
                <div class="ttd-role">Kepala Program Studi</div>
            </td>
        </tr>
    </table>

    <div class="ttd-section-heading">Mengetahui :</div>

    <table width="100%">
        <tr>
            <td width="45%" class="ttd-cell" style="padding-top: 54px; text-align: center;">
                <div class="ttd-line">&nbsp;</div>
                <div class="ttd-role">SBAU</div>
            </td>
            <td width="10%">&nbsp;</td>
            <td width="45%" class="ttd-cell" style="padding-top: 54px; text-align: center;">
                <div class="ttd-line">&nbsp;</div>
                <div class="ttd-role">UPT Perpustakaan</div>
            </td>
        </tr>
    </table>

    <div class="surat-doc-code">4.0.000.1.03.0.12 Rev 00</div>
</div>
