<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Yayasan Islamiyah Palembang') }} - Beranda</title>
    <meta name="description" content="Profil resmi Yayasan Islamiyah Palembang beserta unit pendidikan SMP, SMA, dan SMK. Akses layanan akademik SIMAK dan E-Learning.">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#f2faf4',
                            100: '#e1f4e6',
                            200: '#c3e8cd',
                            300: '#95d5a8',
                            400: '#5fba7d',
                            500: '#3a9d5d',
                            600: '#2a7e49',
                            700: '#23653c',
                            800: '#1f5132',
                            900: '#1a432b',
                            950: '#0f291a',
                        }
                    }
                }
            }
        }
    </script>
</head>

<body class="font-sans text-slate-700 bg-white antialiased selection:bg-brand-500 selection:text-white">

    @php
    $totalUnits = $stats['units'] ?? 3;
    $totalSiswa = $stats['siswa'] ?? 0;
    $totalGuru = $stats['guru'] ?? 0;

    $daftarUnit = $units ?? [
    [
    'slug' => 'smp',
    'nama' => 'SMP',
    'judul' => 'SMP Islamiyah Palembang',
    'badge' => 'Jenjang Menengah Pertama',
    'desc' => 'Membentuk fondasi akhlakul karimah, literasi dasar, dan kemandirian siswa dalam lingkungan belajar yang islami dan kondusif.',
    'fitur' => ['Kurikulum Merdeka Terintegrasi', 'Pembinaan Tahfidz & Ibadah Harian', 'Ekstrakurikuler Sains, Seni & Olahraga'],
    'url' => Route::has('sekolah.show') ? route('sekolah.show', 'smp') : url('/sekolah/smp'),
    ],
    [
    'slug' => 'sma',
    'nama' => 'SMA',
    'judul' => 'SMA Islamiyah Palembang',
    'badge' => 'Jenjang Menengah Atas',
    'desc' => 'Mempersiapkan lulusan unggul secara akademik dan spiritual menuju perguruan tinggi negeri maupun swasta terbaik.',
    'fitur' => ['Peminatan MIPA & IPS', 'Program Intensif Persiapan PTN', 'Pembinaan Olimpiade & Karya Ilmiah'],
    'url' => Route::has('sekolah.show') ? route('sekolah.show', 'sma') : url('/sekolah/sma'),
    ],
    [
    'slug' => 'smk',
    'nama' => 'SMK',
    'judul' => 'SMK Islamiyah Palembang',
    'badge' => 'Jenjang Vokasi & Kejuruan',
    'desc' => 'Mencetak tenaga profesional siap kerja dan berjiwa wirausaha melalui praktik kejuruan modern dan kemitraan industri.',
    'fitur' => ['Praktik Kerja Lapangan (PKL)', 'Uji Sertifikasi Kompetensi Keahlian', 'Kemitraan Dunia Usaha & Industri'],
    'url' => Route::has('sekolah.show') ? route('sekolah.show', 'smk') : url('/sekolah/smk'),
    ],
    ];
    @endphp

    {{-- ================= NAVBAR ================= --}}
    <header class="fixed top-0 inset-x-0 z-50 bg-white/90 backdrop-blur-md border-b border-brand-100">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-18 flex items-center justify-between gap-4">
            <a href="#beranda" class="flex items-center gap-3 group">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white grid place-items-center font-extrabold text-sm shadow-sm shadow-brand-500/30 group-hover:scale-105 transition">
                    YIP
                </span>
                <div class="leading-tight">
                    <span class="block font-extrabold text-brand-950 text-sm sm:text-base tracking-tight">
                        Yayasan Islamiyah
                    </span>
                    <span class="block text-xs font-semibold text-brand-600">
                        Palembang
                    </span>
                </div>
            </a>

            <ul class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
                <li><a href="#beranda" class="hover:text-brand-600 transition">Beranda</a></li>
                <li><a href="#profil" class="hover:text-brand-600 transition">Profil</a></li>
                <li><a href="#unit" class="hover:text-brand-600 transition">Unit Pendidikan</a></li>
                <li><a href="#layanan" class="hover:text-brand-600 transition">Layanan</a></li>
                <li><a href="#kontak" class="hover:text-brand-600 transition">Kontak</a></li>
            </ul>

            <div class="hidden md:flex items-center gap-3">
                @if (Route::has('login'))
                @auth
                <a href="{{ url('/dashboard') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition shadow-sm shadow-brand-600/25">
                    <span>Dashboard</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                    </svg>
                </a>
                @else
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition shadow-sm shadow-brand-600/25">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" />
                    </svg>
                    <span>Masuk Portal</span>
                </a>
                @endauth
                @endif
            </div>

            <button id="menu-btn" type="button" aria-label="Buka menu navigasi" aria-expanded="false"
                class="md:hidden p-2 rounded-xl text-brand-800 hover:bg-brand-50 border border-brand-100 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </nav>

        <div id="mobile-menu" class="hidden md:hidden border-t border-brand-100 bg-white/95 backdrop-blur-md">
            <ul class="px-4 py-4 space-y-1.5 text-sm font-semibold text-slate-700">
                <li><a href="#beranda" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-50 hover:text-brand-700">Beranda</a></li>
                <li><a href="#profil" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-50 hover:text-brand-700">Profil Yayasan</a></li>
                <li><a href="#unit" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-50 hover:text-brand-700">Unit Pendidikan</a></li>
                <li><a href="#layanan" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-50 hover:text-brand-700">Layanan Digital</a></li>
                <li><a href="#kontak" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-50 hover:text-brand-700">Kontak</a></li>
                @if (Route::has('login'))
                <li class="pt-2">
                    @auth
                    <a href="{{ url('/dashboard') }}" class="block text-center px-4 py-2.5 rounded-full bg-brand-600 text-white font-semibold shadow-sm">
                        Ke Dashboard
                    </a>
                    @else
                    <a href="{{ route('login') }}" class="block text-center px-4 py-2.5 rounded-full bg-brand-600 text-white font-semibold shadow-sm">
                        Masuk Portal Akademik
                    </a>
                    @endauth
                </li>
                @endif
            </ul>
        </div>
    </header>

    {{-- ================= HERO ================= --}}
    <section id="beranda" class="relative pt-28 pb-20 lg:pt-36 lg:pb-28 overflow-hidden bg-gradient-to-b from-brand-50/90 via-white to-white">
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-brand-200/45 blur-3xl pointer-events-none"></div>
        <div class="absolute top-44 -left-24 w-80 h-80 rounded-full bg-brand-100/80 blur-3xl pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-7 text-center lg:text-left">
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-brand-100 border border-brand-200 text-brand-800 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-brand-500 animate-pulse"></span>
                    Penerimaan Peserta Didik Baru (PPDB) {{ date('Y') }}/{{ date('Y') + 1 }}
                </span>

                <h1 class="mt-5 text-3xl sm:text-5xl lg:text-[3.4rem] font-extrabold text-brand-950 leading-[1.15] tracking-tight">
                    Membangun Generasi <span class="text-brand-600">Islami</span>, Unggul &amp; Berprestasi
                </h1>

                <p class="mt-5 text-base sm:text-lg text-slate-600 max-w-2xl mx-auto lg:mx-0 leading-relaxed">
                    <strong>Yayasan Islamiyah Palembang</strong> menaungi jenjang pendidikan SMP, SMA, dan SMK
                    dengan sistem pengelolaan akademik terpadu melalui layanan <strong>SIMAK</strong> dan <strong>E-Learning</strong>.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row gap-3.5 justify-center lg:justify-start">
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-brand-600 text-white font-semibold hover:bg-brand-700 transition shadow-lg shadow-brand-600/25">
                        <span>Masuk SIMAK &amp; E-Learning</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                        </svg>
                    </a>
                    @endif
                    <a href="#unit"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-white text-brand-800 font-semibold border border-brand-200 hover:border-brand-400 hover:bg-brand-50 transition">
                        <span>Jelajahi Unit Sekolah</span>
                    </a>
                </div>

                {{-- STATISTIK DINAMIS DARI DATABASE --}}
                <dl class="mt-10 grid grid-cols-3 gap-3 sm:gap-5 max-w-lg mx-auto lg:mx-0">
                    <div class="rounded-2xl bg-white border border-brand-100 p-4 shadow-sm">
                        <dt class="text-xs font-medium text-slate-500">Unit Sekolah</dt>
                        <dd class="mt-1 text-2xl sm:text-3xl font-extrabold text-brand-700">
                            {{ number_format($totalUnits, 0, ',', '.') }}
                        </dd>
                    </div>
                    <div class="rounded-2xl bg-white border border-brand-100 p-4 shadow-sm">
                        <dt class="text-xs font-medium text-slate-500">Siswa Aktif</dt>
                        <dd class="mt-1 text-2xl sm:text-3xl font-extrabold text-brand-700">
                            {{ number_format($totalSiswa, 0, ',', '.') }}
                        </dd>
                    </div>
                    <div class="rounded-2xl bg-white border border-brand-100 p-4 shadow-sm">
                        <dt class="text-xs font-medium text-slate-500">Tenaga Pendidik</dt>
                        <dd class="mt-1 text-2xl sm:text-3xl font-extrabold text-brand-700">
                            {{ number_format($totalGuru, 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Kartu Visual Portal Terpadu --}}
            <div class="lg:col-span-5 relative mx-auto w-full max-w-md lg:max-w-none">
                <div class="relative rounded-[2rem] bg-gradient-to-br from-brand-500 via-brand-600 to-brand-800 p-5 sm:p-7 shadow-2xl shadow-brand-700/20">
                    <div class="rounded-2xl bg-white p-6 space-y-5">
                        <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-brand-100 text-brand-600 grid place-items-center shrink-0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-4.5V12" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-bold text-brand-900">Portal Akademik Terpadu</p>
                                    <p class="text-xs text-slate-500">Yayasan Islamiyah Palembang</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                                Online
                            </span>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between rounded-xl bg-brand-50/80 border border-brand-100 px-4 py-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Nilai &amp; Rapor Digital</p>
                                    <p class="text-xs text-slate-500">Pantau capaian akademik siswa</p>
                                </div>
                                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-brand-600 text-white">SIMAK</span>
                            </div>

                            <div class="flex items-center justify-between rounded-xl bg-brand-50/80 border border-brand-100 px-4 py-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Materi, Tugas &amp; Ujian</p>
                                    <p class="text-xs text-slate-500">Kelas daring interaktif terstruktur</p>
                                </div>
                                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-brand-600 text-white">E-Learning</span>
                            </div>

                            <div class="flex items-center justify-between rounded-xl bg-brand-50/80 border border-brand-100 px-4 py-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Presensi &amp; Jadwal KBM</p>
                                    <p class="text-xs text-slate-500">Terintegrasi di seluruh unit sekolah</p>
                                </div>
                                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-brand-600 text-white">SIMAK</span>
                            </div>
                        </div>

                        <div class="pt-1 flex items-center justify-between text-xs text-slate-500">
                            <span>Satu akun untuk guru, siswa &amp; admin</span>
                            <span class="font-bold text-brand-700">24/7 Akses</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= PROFIL YAYASAN ================= --}}
    <section id="profil" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mx-auto text-center">
                <span class="inline-block px-3.5 py-1 rounded-full bg-brand-50 text-brand-600 text-xs font-bold uppercase tracking-wider">
                    Profil Yayasan
                </span>
                <h2 class="mt-3 text-3xl sm:text-4xl font-extrabold text-brand-950">
                    Tentang Yayasan Islamiyah Palembang
                </h2>
                <p class="mt-4 text-slate-600 leading-relaxed">
                    Berkomitmen menyelenggarakan pendidikan Islam yang berkualitas, memadukan ilmu pengetahuan,
                    teknologi, dan pembentukan karakter akhlakul karimah bagi generasi muda di Kota Palembang.
                </p>
            </div>

            <div class="mt-12 grid lg:grid-cols-12 gap-8 items-stretch">
                <div class="lg:col-span-5 rounded-3xl bg-brand-50 border border-brand-100 p-8 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-brand-600 text-white grid place-items-center mb-5 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-brand-900">Sejarah &amp; Dedikasi Pendidikan</h3>
                        <p class="mt-3 text-slate-600 leading-relaxed text-sm sm:text-base">
                            Yayasan Islamiyah Palembang hadir sebagai wujud pengabdian dalam mencerdaskan kehidupan bangsa
                            berlandaskan nilai-nilai keislaman. Kini yayasan menaungi tiga jenjang pendidikan formal yaitu
                            <strong>SMP, SMA, dan SMK Islamiyah Palembang</strong> dengan dukungan tenaga pendidik kompeten
                            serta sistem informasi akademik digital.
                        </p>
                    </div>

                    <div class="mt-6 pt-5 border-t border-brand-200/70 flex items-center gap-3 text-xs font-semibold text-brand-800">
                        <span class="w-2.5 h-2.5 rounded-full bg-brand-500"></span>
                        <span>Palembang, Sumatera Selatan</span>
                    </div>
                </div>

                <div class="lg:col-span-7 grid sm:grid-cols-2 gap-6">
                    <div class="rounded-3xl border border-brand-100 bg-white p-7 hover:shadow-lg hover:shadow-brand-100/70 transition">
                        <div class="w-11 h-11 rounded-xl bg-brand-100 text-brand-600 grid place-items-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
                            </svg>
                        </div>
                        <h3 class="mt-4 text-lg font-bold text-brand-900">Visi</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Menjadi lembaga pendidikan Islam terpercaya di Palembang yang melahirkan generasi beriman,
                            cerdas, berakhlak mulia, dan berdaya saing global.
                        </p>
                    </div>

                    <div class="rounded-3xl border border-brand-100 bg-white p-7 hover:shadow-lg hover:shadow-brand-100/70 transition">
                        <div class="w-11 h-11 rounded-xl bg-brand-100 text-brand-600 grid place-items-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="mt-4 text-lg font-bold text-brand-900">Misi</h3>
                        <ul class="mt-2 text-sm text-slate-600 space-y-1.5 list-disc list-inside">
                            <li>Menyelenggarakan pembelajaran berkualitas &amp; modern</li>
                            <li>Membina akhlak, ibadah, dan karakter islami siswa</li>
                            <li>Mengoptimalkan teknologi informasi pendidikan</li>
                        </ul>
                    </div>

                    <div class="sm:col-span-2 rounded-3xl bg-gradient-to-r from-brand-600 to-brand-500 p-7 text-white shadow-md shadow-brand-600/15">
                        <h3 class="font-bold text-lg">Nilai-Nilai Utama Yayasan</h3>
                        <p class="text-xs text-brand-100 mt-1">Karakter yang ditanamkan di seluruh satuan pendidikan</p>
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            @foreach (['Religius', 'Berakhlak Mulia', 'Disiplin', 'Jujur', 'Mandiri', 'Berprestasi', 'Peduli'] as $nilai)
                            <span class="px-3.5 py-1.5 rounded-full bg-white/15 border border-white/25 text-xs sm:text-sm font-semibold">
                                {{ $nilai }}
                            </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= UNIT PENDIDIKAN ================= --}}
    <section id="unit" class="py-20 bg-brand-50/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mx-auto text-center">
                <span class="inline-block px-3.5 py-1 rounded-full bg-brand-100 text-brand-700 text-xs font-bold uppercase tracking-wider">
                    Satuan Pendidikan
                </span>
                <h2 class="mt-3 text-3xl sm:text-4xl font-extrabold text-brand-950">
                    Unit Pendidikan Yayasan
                </h2>
                <p class="mt-4 text-slate-600">
                    Pilih jenjang sekolah untuk melihat profil lengkap, program unggulan, dan informasi pendaftaran masing-masing unit.
                </p>
            </div>

            <div class="mt-12 grid md:grid-cols-2 lg:grid-cols-3 gap-7">
                @foreach ($daftarUnit as $u)
                <article class="group bg-white rounded-3xl p-7 border border-brand-100 hover:border-brand-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-brand-200/60 transition duration-300 flex flex-col">
                    <div class="flex items-center justify-between gap-3">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white grid place-items-center text-lg font-extrabold shadow-md shadow-brand-600/25">
                            {{ $u['nama'] }}
                        </div>
                        <span class="px-3 py-1 rounded-full bg-brand-50 text-brand-700 text-xs font-semibold border border-brand-100">
                            {{ $u['badge'] ?? 'Unit Sekolah' }}
                        </span>
                    </div>

                    <h3 class="mt-5 text-xl font-extrabold text-brand-950 group-hover:text-brand-700 transition">
                        {{ $u['judul'] }}
                    </h3>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                        {{ $u['desc'] }}
                    </p>

                    <ul class="mt-5 pt-5 border-t border-slate-100 space-y-2.5 text-sm flex-1">
                        @foreach ($u['fitur'] as $f)
                        <li class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-brand-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span class="text-slate-700 font-medium">{{ $f }}</span>
                        </li>
                        @endforeach
                    </ul>

                    <div class="mt-7 pt-4 border-t border-slate-100">
                        <a href="{{ $u['url'] }}"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-brand-50 hover:bg-brand-600 text-brand-700 hover:text-white text-sm font-bold border border-brand-200 hover:border-brand-600 transition">
                            <span>Selengkapnya</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                            </svg>
                        </a>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= LAYANAN DIGITAL ================= --}}
    <section id="layanan" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mx-auto text-center">
                <span class="inline-block px-3.5 py-1 rounded-full bg-brand-50 text-brand-600 text-xs font-bold uppercase tracking-wider">
                    Layanan Digital
                </span>
                <h2 class="mt-3 text-3xl sm:text-4xl font-extrabold text-brand-950">
                    SIMAK &amp; E-Learning Terpadu
                </h2>
                <p class="mt-4 text-slate-600">
                    Digitalisasi administrasi dan pembelajaran untuk memudahkan pimpinan, guru, tata usaha, dan siswa.
                </p>
            </div>

            <div class="mt-12 grid md:grid-cols-2 gap-8">
                <div class="rounded-3xl bg-gradient-to-br from-brand-50 to-brand-100/80 p-8 border border-brand-200/70">
                    <div class="flex items-center justify-between">
                        <span class="px-3.5 py-1 rounded-full bg-brand-600 text-white text-xs font-bold">SIMAK</span>
                        <span class="text-xs font-semibold text-brand-700">Sistem Informasi Akademik</span>
                    </div>
                    <h3 class="mt-4 text-2xl font-extrabold text-brand-950">Manajemen Data Sekolah</h3>
                    <p class="mt-2 text-sm sm:text-base text-slate-600">
                        Kelola administrasi akademik dan kesiswaan di seluruh unit secara akurat dan transparan.
                    </p>
                    <ul class="mt-6 grid grid-cols-2 gap-3 text-sm font-medium text-slate-700">
                        @foreach (['Data Siswa & Guru', 'Jadwal Pelajaran', 'Presensi Harian', 'Nilai & Rapor', 'Administrasi & SPP', 'Pengumuman Resmi'] as $i)
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-brand-500 shrink-0"></span>
                            <span>{{ $i }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <div class="rounded-3xl bg-gradient-to-br from-brand-600 to-brand-800 p-8 text-white shadow-lg shadow-brand-700/15">
                    <div class="flex items-center justify-between">
                        <span class="px-3.5 py-1 rounded-full bg-white/20 text-white text-xs font-bold">E-Learning</span>
                        <span class="text-xs font-semibold text-brand-100">Learning Management System</span>
                    </div>
                    <h3 class="mt-4 text-2xl font-extrabold">Pembelajaran Daring Interaktif</h3>
                    <p class="mt-2 text-sm sm:text-base text-brand-100">
                        Mendukung kegiatan belajar mengajar fleksibel dengan distribusi materi dan evaluasi online.
                    </p>
                    <ul class="mt-6 grid grid-cols-2 gap-3 text-sm font-medium">
                        @foreach (['Modul & Materi Digital', 'Tugas & Latihan', 'Ujian Berbasis Web', 'Forum Diskusi Kelas', 'Video Pembelajaran', 'Rekap Nilai Otomatis'] as $i)
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-brand-300 shrink-0"></span>
                            <span>{{ $i }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= CTA ================= --}}
    <section class="px-4 sm:px-6 lg:px-8 pb-20 bg-white">
        <div class="max-w-5xl mx-auto rounded-3xl bg-gradient-to-r from-brand-100 via-brand-50 to-brand-100 border border-brand-200 px-6 py-12 sm:px-12 text-center">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-950">
                Siap Mengakses Layanan Akademik?
            </h2>
            <p class="mt-3 text-slate-600 max-w-xl mx-auto">
                Masuk menggunakan akun resmi yang telah terdaftar di unit sekolah masing-masing di lingkungan Yayasan Islamiyah Palembang.
            </p>
            @if (Route::has('login'))
            <a href="{{ route('login') }}"
                class="mt-6 inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-brand-600 text-white font-semibold hover:bg-brand-700 transition shadow-lg shadow-brand-600/25">
                <span>Masuk Sekarang</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                </svg>
            </a>
            @endif
        </div>
    </section>

    {{-- ================= FOOTER / KONTAK ================= --}}
    <footer id="kontak" class="relative bg-brand-950 text-brand-100 overflow-hidden">
        {{-- Garis Aksen Atas --}}
        <div class="h-1.5 w-full bg-gradient-to-r from-brand-600 via-brand-400 to-emerald-500"></div>

        {{-- Efek Cahaya Latar Halus --}}
        <div class="absolute -bottom-32 -right-32 w-96 h-96 rounded-full bg-brand-800/30 blur-3xl pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8">
                {{-- Kolom 1: Identitas Yayasan --}}
                <div class="lg:col-span-5 space-y-5">
                    <div class="flex items-center gap-3.5">
                        <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-brand-400 to-brand-600 text-white grid place-items-center font-extrabold text-sm shadow-lg shadow-brand-500/20 shrink-0">
                            YIP
                        </span>
                        <div>
                            <span class="block font-extrabold text-white text-base sm:text-lg tracking-tight leading-tight">
                                Yayasan Islamiyah Palembang
                            </span>
                            <span class="block text-xs font-medium text-brand-300 mt-0.5">
                                Lembaga Pendidikan Islam Terpadu
                            </span>
                        </div>
                    </div>

                    <p class="text-sm text-brand-200/85 max-w-md leading-relaxed">
                        Menaungi satuan pendidikan jenjang SMP, SMA, dan SMK di Kota Palembang dengan komitmen mencetak generasi berilmu, berakhlakul karimah, dan berdaya saing.
                    </p>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-brand-900/90 border border-brand-800 text-xs font-semibold text-brand-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            SIMAK &amp; E-Learning Aktif
                        </span>
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-brand-900/90 border border-brand-800 text-xs font-semibold text-brand-200">
                            PPDB {{ date('Y') }}/{{ date('Y') + 1 }}
                        </span>
                    </div>
                </div>

                {{-- Kolom 2: Navigasi --}}
                <div class="lg:col-span-2">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-white">Navigasi</h4>
                    <ul class="mt-4 space-y-3 text-sm text-brand-200/90">
                        <li><a href="#beranda" class="hover:text-white transition">Beranda</a></li>
                        <li><a href="#profil" class="hover:text-white transition">Profil Yayasan</a></li>
                        <li><a href="#unit" class="hover:text-white transition">Unit Pendidikan</a></li>
                        <li><a href="#layanan" class="hover:text-white transition">Layanan Digital</a></li>
                    </ul>
                </div>

                {{-- Kolom 3: Unit Sekolah --}}
                <div class="lg:col-span-2">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-white">Unit Sekolah</h4>
                    <ul class="mt-4 space-y-3 text-sm text-brand-200/90">
                        @foreach ($daftarUnit as $u)
                        <li>
                            <a href="{{ $u['url'] }}" class="inline-flex items-center gap-1.5 hover:text-white transition">
                                <span class="w-1.5 h-1.5 rounded-full bg-brand-400"></span>
                                <span>{{ $u['judul'] }}</span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Kolom 4: Kontak & Sekretariat --}}
                <div class="lg:col-span-3">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-white">Kontak Sekretariat</h4>
                    <ul class="mt-4 space-y-3.5 text-sm text-brand-200/90">
                        <li class="flex items-start gap-3">
                            <svg class="w-4 h-4 text-brand-400 shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Kota Palembang, Sumatera Selatan</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span>(0711) 000-000</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="break-all">info@yayasanislamiyahplg.sch.id</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Senin – Sabtu, 07.00 – 15.00 WIB</span>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Bottom Bar --}}
            <div class="mt-12 pt-6 border-t border-brand-900 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-brand-300">
                <p>&copy; {{ date('Y') }} Yayasan Islamiyah Palembang. Hak cipta dilindungi.</p>

                <div class="flex items-center gap-5">
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="hover:text-white transition">Portal SIMAK</a>
                    @endif
                    <a href="#beranda" class="inline-flex items-center gap-1 text-brand-200 hover:text-white font-semibold transition">
                        <span>Kembali ke atas</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        const btn = document.getElementById('menu-btn');
        const menu = document.getElementById('mobile-menu');

        btn.addEventListener('click', () => {
            const isHidden = menu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', String(!isHidden));
        });

        menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
            menu.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
        }));
    </script>
</body>

</html>