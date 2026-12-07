{{-- ================= TABLE AKUN (B-04) ================= --}}
@php
    // B-04: seluruh role yang dapat dialokasikan Super Admin.
    $daftarRole = [
        'mahasiswa'     => 'Mahasiswa',
        'dosen'         => 'Dosen',
        'admin'         => 'Admin TU',
        'kaprodi'       => 'Kaprodi',
        'dekan'         => 'Dekan',
        'administrator' => 'Super Admin',
    ];
@endphp

<div class="bg-white rounded shadow overflow-x-auto mb-6">
    <table class="w-full border border-gray-300 rounded-lg overflow-hidden">
        <thead class="bg-gray-200">
            <tr>
                <th class="px-4 py-3 text-center w-12">No</th>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3">Email / Username</th>
                <th class="px-4 py-3 text-center">Role Aktif</th>
                <th class="px-4 py-3 text-center w-56">Ubah Role</th>
                <th class="px-4 py-3 text-center w-24">Aksi</th>
            </tr>
        </thead>

        <tbody class="divide-y">
        @forelse($users as $user)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 text-center">
                    {{ $loop->iteration }}
                </td>

                <td class="px-4 py-3">
                    {{ $user->name }}
                </td>

                <td class="px-4 py-3">
                    <div>{{ $user->email ?? '-' }}</div>
                    <div class="text-xs text-gray-500">{{ $user->username }}</div>
                </td>

                <td class="px-4 py-3 text-center">
                    <span class="px-2 py-1 rounded text-xs font-semibold text-white
                        @if($user->role === 'admin') bg-blue-600
                        @elseif($user->role === 'kaprodi') bg-green-600
                        @elseif($user->role === 'dekan') bg-purple-600
                        @elseif($user->role === 'administrator') bg-gray-900
                        @elseif($user->role === 'dosen') bg-teal-600
                        @else bg-slate-500
                        @endif">
                        {{ $daftarRole[$user->role] ?? strtoupper((string) $user->role) }}
                    </span>
                </td>

                <td class="px-4 py-3 text-center">
                    <form method="POST"
                          action="/administrator/ubah-role/{{ $user->id }}"
                          class="flex flex-col gap-2">
                        @csrf
                        <label class="sr-only" for="role-{{ $user->id }}">
                            Role untuk {{ $user->name }}
                        </label>
                        <select id="role-{{ $user->id }}"
                                name="role"
                                class="border border-gray-400 rounded px-2 py-1 text-xs bg-white
                                       focus:outline-none focus:ring-2 focus:ring-blue-700 focus:border-blue-700">
                            @foreach($daftarRole as $value => $label)
                                <option value="{{ $value }}" {{ $user->role === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <label class="sr-only" for="prodi-{{ $user->id }}">
                            Prodi untuk {{ $user->name }}
                        </label>
                        <select id="prodi-{{ $user->id }}"
                                name="prodi"
                                class="border border-gray-400 rounded px-2 py-1 text-xs bg-white
                                       focus:outline-none focus:ring-2 focus:ring-blue-700 focus:border-blue-700">
                            <option value="">Prodi (jika Kaprodi)</option>
                            <option value="TI" {{ $user->prodi === 'TI' ? 'selected' : '' }}>TI</option>
                            <option value="PdSI" {{ $user->prodi === 'PdSI' ? 'selected' : '' }}>PdSI</option>
                        </select>
                        <button class="bg-amber-100 text-amber-900 hover:bg-amber-200
                                       px-3 py-1 rounded text-xs font-semibold
                                       focus:outline-none focus:ring-2 focus:ring-amber-700 focus:ring-offset-1">
                            Ubah Role
                        </button>
                    </form>
                </td>

                <td class="px-4 py-3 text-center">
                    @if($user->id === auth()->id())
                        <span class="text-xs text-gray-400">Akun Anda</span>
                    @else
                        <form method="POST" action="/administrator/hapus-akun/{{ $user->id }}">
                            @csrf
                            @method('DELETE')
                            <button
                                onclick="return confirm('Yakin hapus akun ini?')"
                                class="bg-red-100 text-red-700 hover:bg-red-200
                                       px-3 py-1 rounded text-xs font-semibold
                                       focus:outline-none focus:ring-2 focus:ring-red-700 focus:ring-offset-1">
                                Hapus
                            </button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                    Belum ada akun
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
