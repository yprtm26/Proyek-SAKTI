@extends('layouts.app')

@section('content')
@php
    $semesterLama = old('semester')
        ? \App\Models\Semester::query()->where('jenis', 'paruh')->find(old('semester'))
        : null;
    $rowsMatkul = old('daftar_mata_kuliah', [
        ['nama_matkul' => '', 'semester_mk' => '', 'sks_teori' => '2', 'sks_praktikum' => '0', 'keterangan' => ''],
    ]);
    if (! is_array($rowsMatkul) || count($rowsMatkul) === 0) {
        $rowsMatkul = [
            ['nama_matkul' => '', 'semester_mk' => '', 'sks_teori' => '2', 'sks_praktikum' => '0', 'keterangan' => ''],
        ];
    }
@endphp

<main class="max-w-4xl mx-auto p-6">

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700">
            {{ $jenisSurat->nama }}
        </h2>
        <p class="text-sm text-gray-500">
            Isi data dosen dan daftar mata kuliah yang diampu pada semester berjalan.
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

        {{-- IDENTITAS DOSEN (TERKUNCI) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b pb-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Dosen</label>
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
                <input type="text"
                       name="prodi"
                       value="{{ Auth::user()->prodi }}"
                       hidden>
                <input type="text"
                       value="{{ namaProdi(Auth::user()->prodi) }}"
                       readonly
                       class="w-full border rounded-lg px-3 py-2 bg-gray-100 cursor-not-allowed">
            </div>
        </div>

        {{-- STATUS DOSEN, SEMESTER, TAHUN AKADEMIK --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="status_dosen" class="block text-sm font-medium text-gray-700 mb-1">
                    Status Dosen <span class="text-red-500">*</span>
                </label>
                <select id="status_dosen"
                        name="status_dosen"
                        class="w-full border rounded-lg px-3 py-2"
                        required>
                    <option value="">-- Pilih Status --</option>
                    <option value="Dosen Tetap" @selected(old('status_dosen') === 'Dosen Tetap')>Dosen Tetap</option>
                    <option value="Dosen Tidak Tetap" @selected(old('status_dosen') === 'Dosen Tidak Tetap')>Dosen Tidak Tetap</option>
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

        {{-- TABEL DINAMIS DAFTAR MATA KULIAH --}}
        <section class="space-y-3 pt-2" data-matkul-container>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-800">
                        Daftar Mata Kuliah yang Diampu <span class="text-red-500">*</span>
                    </h3>
                    <p class="text-xs text-gray-500">
                        Tambahkan satu atau lebih mata kuliah beserta semester dan bobot SKS (Teori & Praktikum).
                    </p>
                </div>
                <button type="button"
                        id="btn-tambah-matkul"
                        class="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium">
                    + Tambah Mata Kuliah
                </button>
            </div>

            <div id="matkul-rows" class="space-y-3">
                @foreach($rowsMatkul as $idx => $row)
                    <div class="matkul-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3 border rounded-lg bg-gray-50">
                        <div class="md:col-span-4">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Mata Kuliah *</label>
                            <input type="text"
                                   name="daftar_mata_kuliah[{{ $idx }}][nama_matkul]"
                                   value="{{ $row['nama_matkul'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="Contoh: Manajemen Perpustakaan Digital"
                                   required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Semester *</label>
                            <input type="text"
                                   name="daftar_mata_kuliah[{{ $idx }}][semester_mk]"
                                   value="{{ $row['semester_mk'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="1 / 3 / 5"
                                   required>
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Teori *</label>
                            <input type="number"
                                   min="0"
                                   max="12"
                                   name="daftar_mata_kuliah[{{ $idx }}][sks_teori]"
                                   value="{{ $row['sks_teori'] ?? 0 }}"
                                   class="w-full border rounded-lg px-2 py-2 text-sm bg-white"
                                   required>
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Prak. *</label>
                            <input type="number"
                                   min="0"
                                   max="12"
                                   name="daftar_mata_kuliah[{{ $idx }}][sks_praktikum]"
                                   value="{{ $row['sks_praktikum'] ?? 0 }}"
                                   class="w-full border rounded-lg px-2 py-2 text-sm bg-white"
                                   required>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-gray-700 mb-1">Keterangan</label>
                            <input type="text"
                                   name="daftar_mata_kuliah[{{ $idx }}][keterangan]"
                                   value="{{ $row['keterangan'] ?? '' }}"
                                   class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white"
                                   placeholder="Opsional (mis. Tim Teaching)">
                        </div>
                        <div class="md:col-span-1 flex items-end justify-end">
                            <button type="button"
                                    class="btn-hapus-matkul px-2.5 py-2 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 text-xs font-medium">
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
    const container = document.getElementById('matkul-rows');
    const addBtn = document.getElementById('btn-tambah-matkul');
    let nextIdx = container.querySelectorAll('.matkul-row').length;

    function updateRemoveButtons() {
        const rows = container.querySelectorAll('.matkul-row');
        rows.forEach((row) => {
            const btn = row.querySelector('.btn-hapus-matkul');
            btn.disabled = rows.length <= 1;
            btn.classList.toggle('opacity-40', rows.length <= 1);
        });
    }

    addBtn.addEventListener('click', function () {
        const idx = nextIdx++;
        const div = document.createElement('div');
        div.className = 'matkul-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3 border rounded-lg bg-gray-50';
        div.innerHTML = `
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-gray-700 mb-1">Mata Kuliah *</label>
                <input type="text" name="daftar_mata_kuliah[${idx}][nama_matkul]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="Nama mata kuliah" required>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Semester *</label>
                <input type="text" name="daftar_mata_kuliah[${idx}][semester_mk]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="1 / 3 / 5" required>
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-700 mb-1">Teori *</label>
                <input type="number" min="0" max="12" name="daftar_mata_kuliah[${idx}][sks_teori]" value="2" class="w-full border rounded-lg px-2 py-2 text-sm bg-white" required>
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-gray-700 mb-1">Prak. *</label>
                <input type="number" min="0" max="12" name="daftar_mata_kuliah[${idx}][sks_praktikum]" value="0" class="w-full border rounded-lg px-2 py-2 text-sm bg-white" required>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Keterangan</label>
                <input type="text" name="daftar_mata_kuliah[${idx}][keterangan]" class="w-full border rounded-lg px-2.5 py-2 text-sm bg-white" placeholder="Opsional">
            </div>
            <div class="md:col-span-1 flex items-end justify-end">
                <button type="button" class="btn-hapus-matkul px-2.5 py-2 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 text-xs font-medium">Hapus</button>
            </div>
        `;
        container.appendChild(div);
        updateRemoveButtons();
    });

    container.addEventListener('click', function (e) {
        if (e.target.classList.contains('btn-hapus-matkul') && container.querySelectorAll('.matkul-row').length > 1) {
            e.target.closest('.matkul-row').remove();
            updateRemoveButtons();
        }
    });

    updateRemoveButtons();
});
</script>
@endsection
