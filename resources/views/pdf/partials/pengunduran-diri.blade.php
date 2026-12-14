@php
    $isPdf = ! empty($forPdf);
    $logoSrc = $isPdf ? public_path('img/logo.jpeg') : asset('img/logo.jpeg');
@endphp

<div class="surat-manual-sheet">
    <div class="surat-header-logo">
        <img src="{{ $logoSrc }}" alt="Logo Universitas YARSI FTI">
    </div>

    <div class="surat-title">PENGUNDURAN DIRI</div>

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
        bermaksud mengundurkan diri dari program studi
        <span class="dots-inline" style="width: 175px;">&nbsp;</span>
        Fakultas Teknologi Informasi Universitas YARSI mulai semester
        <span class="dots-inline" style="width: 95px;">&nbsp;</span>
        tahun akademik <span class="dots-inline" style="width: 65px;">&nbsp;</span> / <span class="dots-inline" style="width: 65px;">&nbsp;</span>
    </p>

    <p class="surat-p" style="margin-bottom: 4px;">dikarenakan:</p>
    <div class="dots-line">&nbsp;</div>
    <div class="dots-line" style="margin-bottom: 18px;">&nbsp;</div>

    <p class="surat-p">
        Demikianlah pengunduran diri saya. Atas perhatian dan terkabulnya permohonan ini, saya mengucapkan terima kasih.
    </p>

    <p class="surat-p">Wassalamu&rsquo;alaikum Wr.Wb.</p>

    <table width="100%" style="margin-top: 20px;">
        <tr>
            <td width="50%">Menyetujui :</td>
            <td width="50%">
                Jakarta, <span class="dots-inline" style="width: 155px;">&nbsp;</span>
            </td>
        </tr>
        <tr>
            <td class="ttd-cell" style="padding-top: 56px; text-align: left;">
                <div class="ttd-line" style="width: 170px; margin: 0;">&nbsp;</div>
                <div class="ttd-role">Orang tua/wali,</div>
            </td>
            <td class="ttd-cell" style="padding-top: 56px; text-align: center;">
                <div class="ttd-line" style="width: 170px; margin: 0 auto;">&nbsp;</div>
                <div class="ttd-role">Mahasiswa,</div>
            </td>
        </tr>
    </table>

    <div class="ttd-section-heading" style="margin-top: 24px;">Mengetahui :</div>

    <table width="100%">
        <tr>
            <td width="33.3%" class="ttd-cell" style="padding-top: 56px; text-align: center;">
                <div class="ttd-line" style="width: 145px; margin: 0 auto;">&nbsp;</div>
                <div class="ttd-role">Kepala Program Studi</div>
            </td>
            <td width="33.3%" class="ttd-cell" style="padding-top: 56px; text-align: center;">
                <div class="ttd-line" style="width: 145px; margin: 0 auto;">&nbsp;</div>
                <div class="ttd-role">Kepala Tata Usaha</div>
            </td>
            <td width="33.3%" class="ttd-cell" style="padding-top: 56px; text-align: center;">
                <div class="ttd-line" style="width: 145px; margin: 0 auto;">&nbsp;</div>
                <div class="ttd-role">UPT Perpustakaan</div>
            </td>
        </tr>
    </table>

    <div class="surat-doc-code">4.0.000.1.03.0.13 Rev 01</div>
</div>
