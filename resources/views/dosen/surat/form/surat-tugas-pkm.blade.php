@extends('layouts.app')

@section('content')
<main class="max-w-3xl mx-auto p-6">

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700">
            {{ $jenisSurat->nama }}
        </h2>
        <p class="text-sm text-gray-500">
            Isi data kegiatan Pengabdian kepada Masyarakat (PkM / P2M) berikut dengan benar.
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

        {{-- IDENTITAS PENGUSUL (TERKUNCI) --}}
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
                       value="{{ namaProdi(Auth::user()->prodi) }}"
                       readonly
                       class="w-full border rounded-lg px-3 py-2 bg-gray-100 cursor-not-allowed">
            </div>
        </div>

        {{-- PERIHAL / JUDUL KEGIATAN --}}
        <div>
            <label for="perihal" class="block text-sm font-medium text-gray-700 mb-1">
                Judul / Perihal Kegiatan PkM <span class="text-red-500">*</span>
            </label>
            <input type="text"
                   id="perihal"
                   name="perihal"
                   value="{{ old('perihal') }}"
                   class="w-full border rounded-lg px-3 py-2"
                   placeholder="Contoh: Melaksanakan Kegiatan PkM di SMAN 52 Jakarta"
                   required>
        </div>

        {{-- DASAR PENUGASAN --}}
        <div>
            <label for="dasar_penugasan" class="block text-sm font-medium text-gray-700 mb-1">
                Dasar / Latar Belakang Penugasan <span class="text-red-500">*</span>
            </label>
            <textarea id="dasar_penugasan"
                      name="dasar_penugasan"
                      rows="3"
                      class="w-full border rounded-lg px-3 py-2"
                      placeholder="Contoh: Sehubungan dengan kegiatan Pengabdian kepada Masyarakat (PkM) Program Studi Teknik Informatika FTI Universitas YARSI"
                      required>{{ old('dasar_penugasan') }}</textarea>
        </div>

        {{-- DAFTAR PERSONEL (DOSEN & MAHASISWA) --}}
        <x-personel-list
            name="personel"
            id="personel-pkm"
            label="Daftar Pelaksana PkM (Dosen / Mahasiswa)"
            :rows="old('personel', [])"
            :prefill-user="true"
            default-peran="Ketua Tim PkM"
            required
        />

        {{-- RENTANG TANGGAL --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-date-field
                name="tanggal_mulai"
                label="Tanggal Mulai"
                :value="old('tanggal_mulai')"
                required
            />
            <x-date-field
                name="tanggal_selesai"
                label="Tanggal Selesai"
                :value="old('tanggal_selesai')"
                min-field="tanggal_mulai"
                required
            />
        </div>

        {{-- RENTANG WAKTU --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-time-field
                name="waktu_mulai"
                label="Waktu Mulai"
                :value="old('waktu_mulai')"
                required
            />
            <x-time-field
                name="waktu_selesai"
                label="Waktu Selesai"
                :value="old('waktu_selesai')"
                min-field="waktu_mulai"
                required
            />
        </div>

        {{-- TEMPAT & KOTA (B-17) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="nama_tempat" class="block text-sm font-medium text-gray-700 mb-1">
                    Nama Tempat / Lokasi <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="nama_tempat"
                       name="nama_tempat"
                       value="{{ old('nama_tempat') }}"
                       class="w-full border rounded-lg px-3 py-2"
                       placeholder="Contoh: Ruang Aula SMAN 52 Jakarta"
                       required>
            </div>
            <div>
                <label for="kota" class="block text-sm font-medium text-gray-700 mb-1">
                    Kota / Kabupaten <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="kota"
                       name="kota"
                       value="{{ old('kota') }}"
                       class="w-full border rounded-lg px-3 py-2"
                       placeholder="Contoh: Jakarta Utara"
                       required>
            </div>
        </div>

        {{-- AGENDA / TEMA --}}
        <div>
            <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1">
                Agenda / Tema Kegiatan <span class="text-red-500">*</span>
            </label>
            <textarea id="agenda"
                      name="agenda"
                      rows="3"
                      class="w-full border rounded-lg px-3 py-2"
                      placeholder="Contoh: Penyuluhan kepada Remaja dengan tema Kenali Tuberkulosis dan Cegah Penularannya"
                      required>{{ old('agenda') }}</textarea>
        </div>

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
@endsection
