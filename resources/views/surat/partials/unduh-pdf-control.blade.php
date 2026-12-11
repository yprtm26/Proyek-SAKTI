{{-- B-29: kontrol unduh PDF resmi ditempatkan di dekat nomor surat supaya
     kolom Aksi tidak bertambah tombol dan alur pandang tetap jelas.
     Kedua elemen disiapkan agar B-25 (polling status) dapat mengaktifkan
     tombol tanpa memuat ulang halaman. --}}
@php
    $unduhTersedia = $surat->status === 'disetujui_final';
    $unduhUrl = '/surat/' . $surat->id . '/unduh-pdf';
    $unduhLabel = 'Unduh PDF resmi ' . ($namaSurat ?? 'surat');
    $ikonUnduh = '<svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>';
@endphp
<a @if($unduhTersedia) href="{{ $unduhUrl }}" @endif
   data-unduh-pdf
   aria-label="{{ $unduhLabel }}"
   style="{{ $unduhTersedia ? '' : 'display: none;' }}"
   class="sakti-touch-target mt-2 inline-flex items-center gap-1.5 rounded-md bg-green-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-green-800">
    {!! $ikonUnduh !!}
    <span>Unduh PDF</span>
</a>
<button type="button"
        data-unduh-pdf-nonaktif
        disabled
        aria-disabled="true"
        title="PDF resmi dapat diunduh setelah surat selesai"
        style="{{ $unduhTersedia ? 'display: none;' : '' }}"
        class="sakti-touch-target mt-2 inline-flex cursor-not-allowed items-center gap-1.5 rounded-md border border-dashed border-gray-300 bg-gray-100 px-2.5 py-1.5 text-xs font-semibold text-gray-500">
    {!! $ikonUnduh !!}
    <span>Unduh PDF</span>
</button>
