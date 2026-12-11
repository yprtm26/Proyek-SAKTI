<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pengajuan Surat | SAKTI FTI YARSI</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com/3.4.1"></script>

    <!-- Google Fonts: Plus Jakarta Sans & Cinzel -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-yarsi {
            font-family: 'Cinzel', serif;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fadeIn {
            animation: fadeIn 0.6s ease-out both;
        }
    </style>
</head>
<body class="h-screen overflow-hidden bg-[#421708] text-white antialiased selection:bg-amber-400 selection:text-[#2B1508]">
    <div class="relative flex h-screen w-full flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#3E1608] via-[#783011] to-[#B5551B] px-5 py-6">
        <!-- ================================================================
             BACKGROUND FULL-SCREEN — ORANYE HANGAT + VIBES TI & PDSI + SEDIKIT ISLAMI
             ================================================================ -->
        <!-- Pendaran Cahaya Oranye-Emas Hangat -->
        <div class="pointer-events-none absolute -right-24 -top-24 h-[500px] w-[500px] rounded-full bg-amber-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-28 -left-20 h-[460px] w-[460px] rounded-full bg-orange-600/25 blur-3xl"></div>
        <div class="pointer-events-none absolute left-1/2 top-1/2 h-[420px] w-[420px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#F5A642]/15 blur-3xl"></div>

        <!-- Pola Geometris Islami Menyambung Full-Screen (1 Halaman Desktop) -->
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.08]" aria-hidden="true">
            <defs>
                <pattern id="islamicPattern" width="96" height="96" patternUnits="userSpaceOnUse">
                    <path d="M48 0 L62 34 L96 48 L62 62 L48 96 L34 62 L0 48 L34 34 Z" fill="none" stroke="#FCE2B4" stroke-width="0.9"/>
                    <rect x="24" y="24" width="48" height="48" fill="none" stroke="#FCE2B4" stroke-width="0.6"/>
                    <rect x="24" y="24" width="48" height="48" transform="rotate(45 48 48)" fill="none" stroke="#FCE2B4" stroke-width="0.6"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#islamicPattern)"/>
        </svg>

        <!-- Aksen Islami Tipis & Minimalis (Hanya 2 Sudut Halus) -->
        <svg class="pointer-events-none absolute -right-12 -top-12 h-52 w-52 text-[#F8C88A] opacity-[0.12]" viewBox="0 0 240 240" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
            <rect x="65" y="65" width="110" height="110" />
            <rect x="65" y="65" width="110" height="110" transform="rotate(45 120 120)" />
            <circle cx="120" cy="120" r="88" stroke-dasharray="4 6" />
        </svg>
        <svg class="pointer-events-none absolute -bottom-12 -left-12 h-52 w-52 text-[#F8C88A] opacity-[0.12]" viewBox="0 0 240 240" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
            <rect x="65" y="65" width="110" height="110" />
            <rect x="65" y="65" width="110" height="110" transform="rotate(45 120 120)" />
            <circle cx="120" cy="120" r="88" stroke-dasharray="4 6" />
        </svg>

        <!-- Aksen Latar Sisi Kiri — Circuit Board, Chip CPU, Database & Kode (TEKNIK INFORMATIKA) -->
        <svg class="pointer-events-none absolute inset-y-0 left-0 hidden h-full w-1/2 text-[#F8DCA0] opacity-25 lg:block" viewBox="0 0 500 800" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M0 90 H95 L135 130 H230 M0 155 H65 L105 195 V285 L145 325 H215 M0 260 H55 L85 290 V390 M40 0 V65 L85 110 H165" stroke-opacity="0.6"/>
            <circle cx="230" cy="130" r="4" fill="#F8DCA0"/>
            <circle cx="215" cy="325" r="4" fill="#F8DCA0"/>
            <circle cx="165" cy="110" r="3.5" fill="#F8DCA0"/>
            <circle cx="85" cy="390" r="4" fill="#F8DCA0"/>
            <!-- Chip CPU -->
            <rect x="250" y="96" width="52" height="52" rx="8" fill="#3B2014" fill-opacity="0.35"/>
            <rect x="263" y="109" width="26" height="26" rx="3"/>
            <path d="M266 86 V96 M276 86 V96 M286 86 V96 M266 148 V158 M276 148 V158 M286 148 V158 M240 112 H250 M240 122 H250 M240 132 H250 M302 112 H312 M302 122 H312 M302 132 H312"/>
            <!-- Database Cylinder -->
            <ellipse cx="145" cy="235" rx="22" ry="8" fill="#3B2014" fill-opacity="0.35"/>
            <path d="M123 235 V267 C123 271.5 133 275 145 275 C157 275 167 271.5 167 267 V235"/>
            <path d="M123 251 C123 255.5 133 259 145 259 C157 259 167 255.5 167 251"/>
            <!-- Simbol Kode & Biner -->
            <text x="58" y="218" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="22" font-weight="bold" opacity="0.75">&lt;/&gt;</text>
            <text x="242" y="248" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="20" font-weight="bold" opacity="0.65">{ }</text>
            <text x="36" y="445" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="13" opacity="0.6">01001010 1101</text>
            <text x="210" y="388" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="13" opacity="0.55">git push origin</text>
        </svg>

        <!-- Aksen Latar Sisi Kanan — Knowledge Graph, Rak Buku & Metadata (PDSI) -->
        <svg class="pointer-events-none absolute inset-y-0 right-0 hidden h-full w-1/2 text-[#F8DCA0] opacity-25 lg:block" viewBox="0 0 500 800" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M220 110 L310 75 L415 135 L355 225 L260 190 Z M310 75 L355 225 M415 135 L480 185 M260 190 L210 290 L315 330 L355 225" stroke-opacity="0.55"/>
            <circle cx="220" cy="110" r="4.5" fill="#F8DCA0"/>
            <circle cx="310" cy="75" r="5" fill="#F8DCA0"/>
            <circle cx="415" cy="135" r="4.5" fill="#F8DCA0"/>
            <circle cx="355" cy="225" r="5" fill="#F8DCA0"/>
            <circle cx="260" cy="190" r="4" fill="#F8DCA0"/>
            <circle cx="210" cy="290" r="4" fill="#F8DCA0"/>
            <circle cx="315" cy="330" r="4.5" fill="#F8DCA0"/>
            <!-- Rak Buku Perpustakaan -->
            <rect x="368" y="268" width="84" height="58" rx="6" fill="#3B2014" fill-opacity="0.35"/>
            <path d="M378 318 V282 H390 V318 M394 318 V278 H406 V318 M410 318 V286 H422 V318 M427 318 L436 280 L446 283 L437 318"/>
            <!-- Folder Arsip Digital -->
            <path d="M180 154 H204 L212 162 H236 V196 H180 Z" fill="#3B2014" fill-opacity="0.35"/>
            <path d="M190 174 H226 M190 184 H216" stroke-width="1.2"/>
            <!-- Label Klasifikasi & Metadata -->
            <text x="348" y="114" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="13" opacity="0.65">DDC 025.4</text>
            <text x="195" y="365" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="13" opacity="0.6">METADATA • ARSIP</text>
            <text x="382" y="360" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="12" opacity="0.6">ISBN / DOI</text>
        </svg>

        <!-- ================================================================
             VIBES PRODI KIRI — TEKNIK INFORMATIKA (TI) (Tanpa Gambar Orang)
             ================================================================ -->
        <div class="pointer-events-none absolute bottom-9 left-5 z-[5] hidden flex-col items-start lg:flex xl:left-12" aria-hidden="true">
            <svg class="h-56 w-64 text-[#F8DCA0] opacity-55 xl:h-64 xl:w-72" viewBox="0 0 280 240" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <!-- Jendela Code Editor / Terminal Minimalis -->
                <rect x="20" y="34" width="188" height="122" rx="12" fill="#3B2014" fill-opacity="0.55" stroke-width="1.8"/>
                <path d="M20 58 H208" stroke-opacity="0.7"/>
                <circle cx="36" cy="46" r="3" fill="#F8DCA0" fill-opacity="0.8"/>
                <circle cx="48" cy="46" r="3" fill="#F8DCA0" fill-opacity="0.5"/>
                <circle cx="60" cy="46" r="3" fill="#F8DCA0" fill-opacity="0.3"/>
                <path d="M38 78 H84 M94 78 H148 M48 96 H112 M122 96 H172 M48 114 H96 M106 114 H164 M38 132 H76" stroke-width="2" stroke-opacity="0.75"/>
                <!-- Floating Badge Terminal >_ -->
                <rect x="176" y="14" width="66" height="36" rx="9" fill="#4D1E0B" fill-opacity="0.85" stroke-width="1.7"/>
                <path d="M192 27 L200 32 L192 37 M206 37 H224" stroke-width="2"/>
                <!-- Floating Ikon Git Branch -->
                <circle cx="228" cy="94" r="5" fill="#F8DCA0"/>
                <circle cx="228" cy="142" r="5" fill="#F8DCA0"/>
                <circle cx="256" cy="112" r="5" fill="#F8DCA0"/>
                <path d="M228 99 V137 M228 130 C228 118 256 124 256 117" stroke-width="1.8"/>
                <!-- Jalur koneksi ke bawah -->
                <path d="M52 156 V186 H148 L166 204 H238" stroke-opacity="0.65"/>
                <circle cx="238" cy="204" r="4" fill="#F8DCA0"/>
                <text x="24" y="210" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="12" opacity="0.75">&lt;code /&gt; • 010110</text>
            </svg>
            <span class="mt-1 rounded-full border border-[#F8DCA0]/35 bg-[#3B2014]/55 px-3.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#F8DCA0] backdrop-blur-sm">
                Teknik Informatika
            </span>
        </div>

        <!-- ================================================================
             VIBES PRODI KANAN — PERPUSTAKAAN & SAINS INFORMASI (PDSI) (Tanpa Gambar Orang)
             ================================================================ -->
        <div class="pointer-events-none absolute bottom-9 right-5 z-[5] hidden flex-col items-end lg:flex xl:right-12" aria-hidden="true">
            <svg class="h-56 w-64 text-[#F8DCA0] opacity-55 xl:h-64 xl:w-72" viewBox="0 0 280 240" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <!-- Garis pancaran data/pengetahuan di atas buku -->
                <path d="M140 58 V30 M112 66 L96 42 M168 66 L184 42" stroke-opacity="0.65"/>
                <circle cx="140" cy="26" r="4" fill="#F8DCA0"/>
                <circle cx="94" cy="39" r="3.5" fill="#F8DCA0"/>
                <circle cx="186" cy="39" r="3.5" fill="#F8DCA0"/>
                <path d="M97 39 L136 26 L183 39" stroke-opacity="0.45" stroke-dasharray="3 4"/>
                <!-- Buku Terbuka Besar -->
                <path d="M46 92 Q94 78 140 98 Q186 78 234 92 V176 Q186 162 140 182 Q94 162 46 176 Z" fill="#3B2014" fill-opacity="0.6" stroke-width="2"/>
                <path d="M140 98 V182" stroke-width="1.8"/>
                <path d="M64 114 Q96 107 124 118 M64 132 Q96 125 124 136 M64 150 Q96 143 124 154" stroke-width="1.5" stroke-opacity="0.8"/>
                <path d="M156 118 Q184 107 216 114 M156 136 Q184 125 216 132 M156 154 Q184 143 216 150" stroke-width="1.5" stroke-opacity="0.8"/>
                <!-- Floating Kaca Pembesar -->
                <circle cx="222" cy="64" r="14" fill="#4D1E0B" fill-opacity="0.8" stroke-width="1.8"/>
                <path d="M232 74 L244 86" stroke-width="2.4"/>
                <!-- Floating Kartu Katalog / Indeks -->
                <rect x="26" y="50" width="44" height="32" rx="6" fill="#4D1E0B" fill-opacity="0.8" stroke-width="1.6"/>
                <path d="M35 61 H61 M35 69 H54 M35 75 H48" stroke-width="1.4"/>
                <path d="M42 196 H238" stroke-opacity="0.65"/>
                <text x="122" y="214" fill="#F8DCA0" stroke="none" font-family="monospace" font-size="11.5" opacity="0.75">ARCHIVE • KNOWLEDGE</text>
            </svg>
            <span class="mt-1 rounded-full border border-[#F8DCA0]/35 bg-[#3B2014]/55 px-3.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#F8DCA0] backdrop-blur-sm">
                Perpustakaan &amp; Sains Informasi
            </span>
        </div>

        <!-- ================================================================
             KONTEN UTAMA TERPUSAT DI TENGAH LAYAR
             ================================================================ -->
        <main class="relative z-10 w-full max-w-[420px] animate-fadeIn">
            <!-- Header & Logo YARSI -->
            <div class="mb-6 text-center">
                <div class="mb-4 inline-flex flex-col items-center">
                    <div class="inline-flex items-center gap-3">
                        <!-- Ikon Kaligrafi Kufi YARSI Warna Hijau -->
                        <svg class="h-[50px] w-[50px] shrink-0 drop-shadow-[0_2px_8px_rgba(0,0,0,0.3)]" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <rect x="1" y="1" width="98" height="98" rx="4" fill="#177842"/>
                            <path d="M8 8 H40 V46 H44 V8 H58 V46 H62 V8 H76 V46 H80 V8 H92 V60 H25 V22 H21 V62 H42 V76 H8 V8 Z" fill="#2CA35D" stroke="#0F522C" stroke-width="1.4" stroke-linejoin="miter"/>
                            <path d="M8 80 H44 V64 H92 V76 H58 V92 H8 V80 Z" fill="#2CA35D" stroke="#0F522C" stroke-width="1.4" stroke-linejoin="miter"/>
                            <rect x="62" y="80" width="13" height="12" fill="#2CA35D" stroke="#0F522C" stroke-width="1.4"/>
                            <rect x="79" y="80" width="13" height="12" fill="#2CA35D" stroke="#0F522C" stroke-width="1.4"/>
                        </svg>
                        <div class="text-left leading-none">
                            <span class="font-yarsi block text-[16px] font-semibold uppercase tracking-[0.07em] text-white">UNIVERSITAS</span>
                            <span class="font-yarsi mt-0.5 block text-[35px] font-bold leading-[0.9] tracking-[0.05em] text-white">YARSI</span>
                        </div>
                    </div>
                    <span class="mt-1.5 block text-[10.5px] font-medium uppercase tracking-[0.08em] text-[#F4E1D2]">FAKULTAS TEKNOLOGI INFORMASI</span>
                </div>

                <h1 class="text-[26px] font-bold tracking-tight text-[#F8DCA0]">Selamat Datang di SAKTI</h1>
                <p class="mt-1 text-xs text-[#EED9C8] sm:text-[13px]">Sistem Administrasi &amp; Pengajuan Surat Akademik</p>
            </div>

            <!-- Card Form Warm Frosted Glassmorphism (Di Tengah) -->
            <div class="rounded-2xl border border-white/20 bg-[#3B2014]/55 p-6 shadow-[0_24px_55px_rgba(24,8,2,0.55)] backdrop-blur-md sm:p-7">
                @if (session('lockout_seconds'))
                    <div class="mb-4 rounded-xl border border-red-300/40 bg-red-950/50 px-4 py-3"
                         role="alert"
                         aria-live="assertive"
                         id="lockout-alert">
                        <p class="mb-1 text-xs font-semibold text-red-100">Akun dikunci sementara</p>
                        <p class="text-xs text-red-200">
                            Coba lagi dalam
                            <span id="countdown-display"
                                  class="font-bold text-white"
                                  aria-label="Sisa waktu kunci akun"></span>
                        </p>
                    </div>
                @elseif ($errors->any())
                    <div class="mb-4 rounded-xl border border-red-300/40 bg-red-950/50 px-4 py-3 text-xs text-red-100" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ url('/login') }}" class="space-y-4">
                    @csrf

                    <!-- Username -->
                    <div>
                        <label for="username" class="sr-only">Username</label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#E8CBB8]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                            <input id="username"
                                   name="username"
                                   type="text"
                                   value="{{ old('username') }}"
                                   autocomplete="username"
                                   required
                                   autofocus
                                   placeholder="Username"
                                   class="block w-full rounded-xl border border-white/25 bg-white/10 py-2.5 pl-10 pr-4 text-sm text-white placeholder-[#E6CFC0]/75 transition focus:border-[#F8DCA0] focus:bg-white/15 focus:outline-none focus:ring-2 focus:ring-[#F5B056]/30">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#E8CBB8]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                                </svg>
                            </div>
                            <input id="password"
                                   name="password"
                                   type="password"
                                   autocomplete="current-password"
                                   required
                                   placeholder="Password"
                                   class="block w-full rounded-xl border border-white/25 bg-white/10 py-2.5 pl-10 pr-10 text-sm text-white placeholder-[#E6CFC0]/75 transition focus:border-[#F8DCA0] focus:bg-white/15 focus:outline-none focus:ring-2 focus:ring-[#F5B056]/30">
                            <button type="button"
                                    onclick="togglePassword()"
                                    id="toggleIcon"
                                    aria-label="Tampilkan atau sembunyikan password"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#E8CBB8] transition hover:text-[#F8DCA0] focus:outline-none">
                                <svg id="eyeClosed" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                                <svg id="eyeOpen" class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>

                        <div class="mt-2.5 flex justify-end">
                            <a href="{{ Route::has('password.request') ? route('password.request') : 'https://www.yarsi.ac.id/ganti-password-akun-yarsi' }}"
                               class="text-xs font-medium text-[#F5C690] transition hover:text-white">
                                Lupa Password?
                            </a>
                        </div>
                    </div>

                    <!-- Tombol Masuk -->
                    <button type="submit"
                            id="btn-login"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#FDE6B5]/80 bg-gradient-to-r from-[#E6933E] via-[#F9CA7A] to-[#E6933E] px-4 py-2.5 text-sm font-bold text-[#2B1508] shadow-[0_8px_24px_rgba(245,166,66,0.4)] transition duration-200 hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-[#F8DCA0] focus:ring-offset-2 focus:ring-offset-[#4D1E0B] disabled:cursor-not-allowed disabled:opacity-50"
                            @if(session('lockout_seconds')) disabled @endif>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        <span>Masuk</span>
                    </button>
                </form>
            </div>

            <!-- 4 Fitur Ringkas di Bawah Card -->
            <div class="mt-6 flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-[11px] font-medium text-[#F1E2D7]/90">
                <span class="inline-flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-[#F5B762]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    Pengajuan Surat Digital
                </span>
                <span class="text-white/35">&bull;</span>
                <span class="inline-flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-[#F5B762]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    Tracking Mandiri
                </span>
                <span class="text-white/35">&bull;</span>
                <span class="inline-flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-[#F5B762]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                    </svg>
                    Arsip Terpusat
                </span>
                <span class="text-white/35">&bull;</span>
                <span class="inline-flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-[#F5B762]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    Notifikasi Real-time
                </span>
            </div>
        </main>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeOpen.classList.remove('hidden');
                eyeClosed.classList.add('hidden');
            } else {
                passwordInput.type = 'password';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            }
        }

        @if (session('lockout_seconds'))
        (function initLockoutTimer() {
            let remaining = {{ (int) session('lockout_seconds') }};
            const display = document.getElementById('countdown-display');
            const submitBtn = document.getElementById('btn-login');
            const alertBox = document.getElementById('lockout-alert');

            function formatTime(totalSeconds) {
                const minutes = Math.floor(totalSeconds / 60);
                const seconds = totalSeconds % 60;
                return `${minutes} menit ${seconds < 10 ? '0' : ''}${seconds} detik`;
            }

            display.textContent = formatTime(remaining);

            const timer = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(timer);
                    display.textContent = '0 detik';
                    if (submitBtn) {
                        submitBtn.removeAttribute('disabled');
                    }
                    if (alertBox) {
                        alertBox.classList.remove('border-red-300/40', 'bg-red-950/50');
                        alertBox.classList.add('border-emerald-300/40', 'bg-emerald-950/50');
                        alertBox.innerHTML = '<p class="text-center text-xs font-semibold text-emerald-100">Waktu tunggu selesai. Silakan coba login kembali.</p>';
                    }
                } else {
                    display.textContent = formatTime(remaining);
                }
            }, 1000);
        })();
        @endif
    </script>
</body>
</html>
