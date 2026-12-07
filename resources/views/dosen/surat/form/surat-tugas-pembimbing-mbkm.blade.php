@extends('layouts.app')

@section('content')
@php
    $semesterLama = old('semester')
        ? \App\Models\Semester::query()->where('jenis', 'paruh')->find(old('semester'))
        : null;
    $rowsBimbingan = old('daftar_bimbingan', [
        ['npm' => '', 'nama_mahasiswa' => '', 'program' => '', 'mitra' => ''],
    ]);
    if (! is_array($rowsBimbingan) || count($rowsBimbingan) === 0) {
        $rowsBimbingan = [
            ['npm' => '', 'nama_mahasiswa' => '', 'program' => '', 'mitra' => ''],
        ];
    }
@endphp

<main class="max-w-4xl mx-auto p-6">

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700">
            {{ $jenisSurat->nama }}
        </h2>
        <p class="text-sm text-gray-500">
            Isi periode pembimbingan dan daftar mahasiswa bimbingan MBKM, Magang, atau KKN.
        </p>
    </div>

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ url('/dosen/surat/ajukan/'.$jenisSurat->id) }}"
          class="bg-white shadow rounded-lg p-6 space-y-5">
        @csrf

        {{-- IDENTITAS DOSEN PEMBIMBING (TERKUNCI) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b pb-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Dosen Pembimbing</label>
                <input type="text"
                       name="nama_dosen"
                       value="{{ old('nama_dosen', Auth::user()->name ?? '') }}"
                       readonly
                       class="w-full border rounded-lg px-3 py-2 bg-gray-100 cursor-not-allowed"
                       required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">NIDN</label>
                <input type="text"
                       value="{{ Auth::user()->nidn ?? '-' }}"
                       readonly
                       class="w-full border rounded-lg px-3 py-2 bg-gray-100 cursor-not-allowed">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Program Studi</label>
                <input type="text" name="prodi" value="{{ Auth::user()->prodi }}" hidden>
                <input type="text"
                       value="{{ namaProdi(Auth::user()->prodi) }}"
                       readonly
                       class="w-full border rounded-lg px-3 py-2 bg-gray-100 cursor-not-allowed">
            </div>
        </div>

        {{-- JENIS PROGRAM, SEMESTER, TAHUN AKADEMIK --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="jenis_program" class="block text-sm font-medium text-gray-700 mb-1">
                    Jenis Program <span class="text-red-500">*</span>
                </label>
                <select id="jenis_program"
                        name="jenis_program"
                        class="w-full border rounded-lg px-3 py-2"
                        required>
                    <option value="">-- Pilih Program --</option>
                    <option value="MBKM" @selected(old('jenis_program') === 'MBKM')>MBKM</option>
                    <option value="Magang" @selected(old('jenis_program') === 'Magang')>Magang</option>
                    <option value="KKN" @selected(old('jenis_program') === 'KKN')>KKN</option>
                </select>
            </div>

            <div>
                <x-combobox
                    name="semester"
                    id="field-semester"
                    label="Semester"
                    endpoint="{{ url('/api/master/semester') }}"
                    :params="['jenis' => 'paruh']"
                    :value="old('semester')"
                    :value-label="$semesterLama?->nama"
                    placeholder="-- Pilih Semester --"
                    search-placeholder="Cari semester..."
                    required
                />
            </div>

            <div>
                <label for="tahun_akademik" class="block text-sm font-medium text-gray-700 mb-1">
                    Tahun Akademik <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="tahun_akademik"
                       name="tahun_akademik"
                       value="{{ old('tahun_akademik') }}"
                       class="w-full border rounded-lg px-3 py-2"
                       placeholder="Contoh: 2025/2026"
                       required>
            </div>
        </div>

        {{-- PERIODE PELAKSANAAN --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-date-field
                name="tanggal_mulai"
                label="Tanggal Mulai Periode"
                :value="old('tanggal_mulai')"
                required
            />
            <x-date-field
                name="tanggal_selesai"
                label="Tanggal Selesai Periode"
                :value="old('tanggal_selesai')"
                min-field="tanggal_mulai"
                required
            />
        </div>

        {{-- TABEL DINAMIS MAHASISWA BIMBINGAN --}}
        <section class="space-y-3 pt-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">
                        Daftar Mahasiswa Bimbingan <span class="text-red-500">*</span>
                    </h3>
                    <p class="text-xs text-gray-500">
                        Masukkan NPM, nama mahasiswa, program (mis. Studi Independen / Bangkit / Magang), dan mitra.
                    </p>
                </div>
                <button type="button"
                        id="btn-tambah-bimbingan"
                        class="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium">
                    + Tambah Mahasiswa
                </button>
            </div>

            <div id="bimbingan-rows" class="space-y-3">
                @foreach($rowsBimbingan as $idx => $row)
                    <div class="bimbingan-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3 border rounded-lg bg-gray-50">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1">NPM *</label>
                            <input type="text"
                                   name="daftar_bimbingan[{{ $idx }}][npm]"
                                   value="{{ $row['npm'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="140202..."
                                   required>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Nama Mahasiswa *</label>
                            <input type="text"
                                   name="daftar_bimbingan[{{ $idx }}][nama_mahasiswa]"
                                   value="{{ $row['nama_mahasiswa'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="Nama lengkap"
                                   required>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Program *</label>
                            <input type="text"
                                   name="daftar_bimbingan[{{ $idx }}][program]"
                                   value="{{ $row['program'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="Studi Independen / Magang"
                                   required>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Mitra / Lokasi *</label>
                            <input type="text"
                                   name="daftar_bimbingan[{{ $idx }}][mitra]"
                                   value="{{ $row['mitra'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="Contoh: Bangkit Academy"
                                   required>
                        </div>
                        <div class="md:col-span-1 flex items-end justify-end">
                            <button type="button"
                                    class="btn-hapus-bimbingan px-2.5 py-2 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 text-xs font-medium">
                                Hapus
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- AKSI --}}
        <div class="flex flex-wrap justify-end gap-3 pt-4 border-t">
            <a href="{{ url('/dosen/dashboard') }}"
               class="sakti-touch-target px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-900 font-medium">
                Batal
            </a>

            <x-tombol-simpan-draf :jenis-surat="$jenisSurat" />

            <button type="submit"
                    class="sakti-touch-target px-5 py-2 rounded-lg bg-green-700 hover:bg-green-800 text-white font-semibold">
                Ajukan Surat
            </button>
        </div>
    </form>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('bimbingan-rows');
    const addBtn = document.getElementById('btn-tambah-bimbingan');
    let nextIdx = container.querySelectorAll('.bimbingan-row').length;

    function updateRemoveButtons() {
        const rows = container.querySelectorAll('.bimbingan-row');
        rows.forEach((row) => {
            const btn = row.querySelector('.btn-hapus-bimbingan');
            btn.disabled = rows.length <= 1;
            btn.classList.toggle('opacity-40', rows.length <= 1);
        });
    }

    addBtn.addEventListener('click', function () {
        const idx = nextIdx++;
        const div = document.createElement('div');
        div.className = 'bimbingan-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3 border rounded-lg bg-gray-50';
        div.innerHTML = `
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">NPM *</label>
                <input type="text" name="daftar_bimbingan[${idx}][npm]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="140202..." required>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Nama Mahasiswa *</label>
                <input type="text" name="daftar_bimbingan[${idx}][nama_mahasiswa]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="Nama lengkap" required>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Program *</label>
                <input type="text" name="daftar_bimbingan[${idx}][program]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="Studi Independen / Magang" required>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Mitra / Lokasi *</label>
                <input type="text" name="daftar_bimbingan[${idx}][mitra]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="Nama mitra" required>
            </div>
            <div class="md:col-span-1 flex items-end justify-end">
                <button type="button" class="btn-hapus-bimbingan px-2.5 py-2 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 text-xs font-medium">Hapus</button>
            </div>
        `;
        container.appendChild(div);
        updateRemoveButtons();
    });

    container.addEventListener('click', function (e) {
        if (e.target.classList.contains('btn-hapus-bimbingan') && container.querySelectorAll('.bimbingan-row').length > 1) {
            e.target.closest('.bimbingan-row').remove();
            updateRemoveButtons();
        }
    });

    updateRemoveButtons();
});
</script>
@endsection
