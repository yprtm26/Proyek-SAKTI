{{-- Tombol "Kembali ke Dashboard" terpadu untuk seluruh halaman SAKTI.

     Default: putih dengan border dan tulisan biru.
     Saat di-hover, disentuh (:active), atau difokus: biru penuh dengan tulisan putih.
     Kontras teks >= 4.5:1, focus ring >= 3:1, target sentuh >= 44x44px. --}}
@props([
    'href' => '/',
    'label' => 'Kembali ke Dashboard',
])

<a href="{{ $href }}"
   {{ $attributes->merge([
       'class' => 'sakti-touch-target inline-flex min-h-[44px] min-w-[44px] items-center justify-center
                   rounded-lg border border-blue-600 bg-white px-4 py-2
                   text-sm font-semibold tracking-wide text-blue-700 shadow-sm transition-colors
                   hover:border-blue-700 hover:bg-blue-700 hover:text-white
                   active:border-blue-800 active:bg-blue-800 active:text-white
                   focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2',
   ]) }}>
    {{ $label }}
</a>
