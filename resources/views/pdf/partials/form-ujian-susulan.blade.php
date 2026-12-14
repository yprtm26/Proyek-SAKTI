@php
    $isPdf = ! empty($forPdf);
    $logoSrc = $isPdf ? public_path('img/logo.jpeg') : asset('img/logo.jpeg');
    $footerSrc = $isPdf ? public_path('img/footer.jpg') : asset('img/footer.jpg');
@endphp

<div class="surat-manual-sheet surat-manual-sheet--with-footer">
    <div class="surat-header-logo">
        <img src="{{ $logoSrc }}" alt="Logo Universitas YARSI FTI">
    </div>

    <div class="surat-title surat-title--underline">FORM UJIAN SUSULAN</div>

    <table class="surat-grid-table" width="100%">
        <tr>
            <td width="42%">NPM</td>
            <td width="58%">&nbsp;</td>
        </tr>
        <tr>
            <td>Nama Mahasiswa</td>
            <td>&nbsp;</td>
        </tr>
        <tr>
            <td>Program Studi</td>
            <td>&nbsp;</td>
        </tr>
        <tr>
            <td>Mata Kuliah Yang Diujikan</td>
            <td>&nbsp;</td>
        </tr>
        <tr>
            <td>Semester / Tahun Ajaran</td>
            <td>&nbsp;</td>
        </tr>
        <tr>
            <td>Alasan Tidak Mengikuti Ujian</td>
            <td>&nbsp;</td>
        </tr>
        <tr>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
        </tr>
    </table>

    <div style="margin-top: 22px;">
        <p class="surat-p" style="margin-bottom: 6px;">
            Jakarta, <span class="dots-inline" style="width: 170px;">&nbsp;</span>
        </p>
        <p class="surat-p" style="margin-bottom: 10px;">Yang Mengajukan</p>
    </div>

    <div class="ttd-section-heading" style="margin-top: 4px;">Menyetujui</div>

    <table width="100%">
        <tr>
            <td width="45%" style="padding-top: 56px; text-align: left;">
                <div class="ttd-line" style="width: 170px; margin: 0;">&nbsp;</div>
                <div style="margin-top: 4px;">Mahasiswa</div>
            </td>
            <td width="10%">&nbsp;</td>
            <td width="45%" style="padding-top: 56px; text-align: center;">
                <div class="ttd-line" style="width: 170px; margin: 0 auto;">&nbsp;</div>
                <div style="margin-top: 4px;">Wadek 1 FTI</div>
            </td>
        </tr>
    </table>

    <div class="surat-catatan">
        <div style="margin-bottom: 6px;">Catatan :</div>
        <ol>
            <li>Form ini harap dilengkapi dengan surat keterangan dokter/ rumah sakit atau dari orang tua.</li>
            <li>Pengajuan / penyerahan form ujian susulan paling lambat 3 (tiga) hari setelah ujian dilaksanakan (kecuali rawat inap).</li>
            <li>Form ini harus dilengkapi dengan surat keterangan dokter (bila sakit), surat kematian dan kartu keluarga (bila keluarga inti meninggal), atau surat tugas (bila bertugas sbg perwakilan acara/lomba).</li>
        </ol>
    </div>

    <div class="surat-footer-img">
        <img src="{{ $footerSrc }}" alt="Universitas YARSI - Smart Campus That You Can Rely On">
    </div>
</div>
