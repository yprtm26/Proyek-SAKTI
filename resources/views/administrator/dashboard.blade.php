@extends('layouts.app')

@section('content')
<div class="container mx-auto px-6 py-6">

    <h2 class="text-2xl font-semibold mb-1">
        Manajemen Akun &amp; Role Pengguna
    </h2>
    <p class="text-sm text-gray-500 mb-4">
        Super Admin dapat melihat seluruh akun terdaftar dan mengubah alokasi role pengguna.
    </p>

    {{-- tombol tambah --}}
    <a href="/administrator/tambah-akun"
       class="inline-block mb-4 px-4 py-2 bg-blue-700 text-white rounded
              focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-2">
        + Tambah Akun
    </a>

    {{-- notifikasi --}}
    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ================= SELURUH AKUN ================= --}}
    <h3 class="text-xl font-semibold mt-6 mb-2">Seluruh Akun ({{ $users->count() }})</h3>
    @include('administrator.partials.tabel-akun', ['users' => $users])

    {{-- ================= RIWAYAT PERUBAHAN ROLE ================= --}}
    <h3 class="text-xl font-semibold mt-8 mb-2">Riwayat Perubahan Role</h3>
    <div class="bg-white rounded shadow overflow-x-auto">
        <table class="w-full border border-gray-300 rounded-lg overflow-hidden text-sm">
            <thead class="bg-gray-200">
                <tr>
                    <th class="px-4 py-3 text-left">Waktu</th>
                    <th class="px-4 py-3 text-left">Diubah Oleh</th>
                    <th class="px-4 py-3 text-left">Akun</th>
                    <th class="px-4 py-3 text-left">Role Lama</th>
                    <th class="px-4 py-3 text-left">Role Baru</th>
                </tr>
            </thead>
            <tbody class="divide-y">
            @forelse($roleLogs as $log)
                <tr>
                    <td class="px-4 py-3">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $log->actor->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $log->targetUser->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $log->role_lama ?? '-' }}</td>
                    <td class="px-4 py-3 font-semibold">{{ $log->role_baru }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                        Belum ada perubahan role
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
