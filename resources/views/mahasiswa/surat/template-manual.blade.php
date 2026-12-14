@extends('layouts.app')

@section('content')
<style>
    @include('pdf.partials.manual-template-styles')

    .manual-preview-page {
        background: #fff;
        width: 100%;
        max-width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        padding: 20mm 24mm;
        box-sizing: border-box;
    }

    @media (max-width: 768px) {
        .manual-preview-page {
            padding: 20px 18px;
            min-height: auto;
        }
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 20mm 24mm;
        }

        body * {
            visibility: hidden;
        }

        #manual-template-print-area,
        #manual-template-print-area * {
            visibility: visible;
        }

        #manual-template-print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            max-width: none;
            min-height: auto;
            margin: 0;
            padding: 0;
            box-shadow: none !important;
            border: none !important;
        }
    }
</style>

<main class="max-w-5xl mx-auto px-4 sm:px-6 py-8">

    {{-- HEADER & AKSI --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 print:hidden">
        <div>
            <h1 class="text-xl font-semibold text-gray-800">
                {{ $jenisSurat->nama }}
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Template formulir ini diisi secara manual oleh mahasiswa. Silakan unduh PDF atau cetak langsung, lalu lengkapi dengan tulisan tangan dan tanda tangan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ url('/mahasiswa/dashboard') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 text-sm font-medium rounded-lg transition">
                Kembali
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg transition">
                Cetak
            </button>

            <a href="{{ route('mahasiswa.surat.template-manual.pdf', $jenisSurat->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg transition">
                Unduh PDF
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 print:hidden">
            {{ session('error') }}
        </div>
    @endif

    {{-- PRATINJAU KERTAS A4 --}}
    <div class="bg-gray-100 rounded-xl p-4 sm:p-8 border border-gray-200 overflow-x-auto">
        <div id="manual-template-print-area" class="manual-preview-page shadow-md border border-gray-300 rounded-sm">
            @include($templatePartial, ['forPdf' => false])
        </div>
    </div>

</main>
@endsection
