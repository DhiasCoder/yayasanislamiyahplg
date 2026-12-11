<div wire:poll.30s>
    {{-- ================= NAVBAR ================= --}}
    <header class="fixed top-0 inset-x-0 z-50 bg-white/90 backdrop-blur-md border-b border-brand-100">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <a href="{{ route('home') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 hover:text-brand-900 bg-brand-50 hover:bg-brand-100 border border-brand-200 px-2.5 sm:px-3 py-1.5 rounded-full transition shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span class="hidden sm:inline">Yayasan</span>
                </a>

                <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

                <div class="flex items-center gap-2.5 min-w-0">
                    @if($sekolah->logo)
                    <img src="{{ asset('storage/' . $sekolah->logo) }}" alt="{{ $sekolah->nama_sekolah }}" class="w-9 h-9 rounded-xl object-cover border border-brand-200 shrink-0">
                    @else
                    <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white grid place-items-center font-extrabold text-xs shrink-0">
                        {{ strtoupper($sekolah->jenjang) }}
                    </span>
                    @endif
                    <div class="leading-tight min-w-0">
                        <span class="block font-extrabold text-brand-950 text-xs sm:text-base truncate">
                            {{ $sekolah->nama_sekolah }}
                        </span>
                        <span class="block text-[11px] font-medium text-slate-500 truncate">
                            {{ $sekolah->yayasan->nama_yayasan ?? 'Yayasan Islamiyah Palembang' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Switcher Cepat Antar Unit (SMP / SMA / SMK) --}}
            <div class="hidden lg:flex items-center gap-1.5 bg-brand-50 p-1 rounded-full border border-brand-100">
                @foreach($unitLainnya as $unit)
                <a href="{{ route('sekolah.show', $unit['slug']) }}"
                    class="px-3.5 py-1 rounded-full text-xs font-bold transition {{ $unit['aktif'] ? 'bg-brand-600 text-white shadow-sm' : 'text-brand-800 hover:bg-brand-100' }}">
                    {{ $unit['nama'] }}
                </a>
                @endforeach
            </div>

            {{-- Action Buttons: Daftar PPDB + Masuk SIMAK --}}
            <div class="flex items-center gap-2 shrink-0">
                @if($this->ppdbUrl)
                <a href="{{ $this->ppdbUrl }}"
                    title="Daftar {{ $this->activePpdb->nama }} - {{ $sekolah->nama_sekolah }}"
                    class="inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-full bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold transition shadow-sm shadow-amber-500/25">
                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                    <span>Daftar <span class="hidden sm:inline">PPDB</span></span>
                </a>
                @else
                <span title="Belum ada gelombang PPDB yang dibuka untuk {{ $sekolah->nama_sekolah }}"
                    class="inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-full bg-slate-100 text-slate-400 text-xs sm:text-sm font-semibold cursor-not-allowed">
                    <span>PPDB Tutup</span>
                </span>
                @endif

                @if (Route::has('login'))
                @auth
                <a href="{{ url('/dashboard') }}" class="px-3.5 sm:px-4 py-2 rounded-full bg-brand-600 text-white text-xs sm:text-sm font-semibold hover:bg-brand-700 transition">
                    Dashboard
                </a>
                @else
                <a href="{{ route('login') }}" class="px-3.5 sm:px-4 py-2 rounded-full bg-brand-600 text-white text-xs sm:text-sm font-semibold hover:bg-brand-700 transition shadow-sm shadow-brand-600/25">
                    Masuk <span class="hidden sm:inline">SIMAK</span>
                </a>
                @endauth
                @endif
            </div>
        </nav>
    </header>

    {{-- ================= HERO UNIT SEKOLAH ================= --}}
    <section class="relative pt-28 pb-16 lg:pt-32 lg:pb-24 overflow-hidden bg-gradient-to-b from-brand-50 via-white to-white">
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-brand-200/45 blur-3xl pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Breadcrumb & Live Indicator --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                    <a href="{{ route('home') }}" class="hover:text-brand-600">Beranda Yayasan</a>
                    <span>/</span>
                    <span class="text-brand-700">{{ $sekolah->nama_sekolah }}</span>
                </nav>

                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    Data Terhubung Real-Time
                </span>
            </div>

            <div class="grid lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-brand-100 text-brand-800 text-xs font-bold">
                            <span>Jenjang {{ strtoupper($sekolah->jenjang) }}</span>
                            @if($sekolah->kode_sekolah)
                            <span>•</span>
                            <span>Kode: {{ $sekolah->kode_sekolah }}</span>
                            @endif
                        </div>

                        @if($this->activePpdb)
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amber-100 border border-amber-200 text-amber-900 text-xs font-bold">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            {{ $this->activePpdb->nama }} Dibuka
                            @if($this->activePpdb->tanggal_selesai)
                            (s.d. {{ \Carbon\Carbon::parse($this->activePpdb->tanggal_selesai)->translatedFormat('d M Y') }})
                            @endif
                        </span>
                        @endif
                    </div>

                    <h1 class="mt-4 text-3xl sm:text-5xl font-extrabold text-brand-950 leading-tight">
                        {{ $sekolah->nama_sekolah }}
                    </h1>

                    <p class="mt-3 text-base sm:text-lg font-semibold text-brand-700">
                        {{ $this->profilJenjang['tagline'] }}
                    </p>

                    <p class="mt-4 text-slate-600 leading-relaxed max-w-2xl">
                        {{ $this->profilJenjang['deskripsi'] }}
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        @if($this->ppdbUrl)
                        <a href="{{ $this->ppdbUrl }}"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold transition shadow-lg shadow-amber-500/25">
                            <span>Daftar PPDB {{ strtoupper($sekolah->jenjang) }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                            </svg>
                        </a>
                        @endif

                        @if (Route::has('login'))
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition shadow-lg shadow-brand-600/25">
                            <span>Login Portal Akademik</span>
                        </a>
                        @endif

                        <a href="#kontak-sekolah"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-white text-brand-800 text-sm font-semibold border border-brand-200 hover:bg-brand-50 transition">
                            <span>Info &amp; Kontak</span>
                        </a>
                    </div>
                </div>

                {{-- Kartu Statistik Real-Time dari Database --}}
                <div class="lg:col-span-5">
                    <div class="rounded-3xl bg-white border border-brand-100 p-6 sm:p-7 shadow-xl shadow-brand-100/60">
                        <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-100">
                            <div>
                                <h2 class="font-extrabold text-brand-950 text-base">Statistik Akademik</h2>
                                <p class="text-xs text-slate-500">Pembaruan otomatis dari sistem SIMAK</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-brand-50 text-brand-700 text-xs font-extrabold">
                                TA {{ date('Y') }}/{{ date('Y') + 1 }}
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="rounded-2xl bg-brand-50 border border-brand-100 p-4">
                                <p class="text-2xl sm:text-3xl font-extrabold text-brand-700">
                                    {{ number_format($this->stats['siswa'], 0, ',', '.') }}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">Siswa Aktif</p>
                            </div>

                            <div class="rounded-2xl bg-brand-50 border border-brand-100 p-4">
                                <p class="text-2xl sm:text-3xl font-extrabold text-brand-700">
                                    {{ number_format($this->stats['guru'], 0, ',', '.') }}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">Pendidik</p>
                            </div>

                            <div class="rounded-2xl bg-brand-50 border border-brand-100 p-4">
                                <p class="text-2xl sm:text-3xl font-extrabold text-brand-700">
                                    {{ number_format($this->stats['kelas'], 0, ',', '.') }}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-slate-600">Rombel</p>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 space-y-2 text-xs text-slate-600">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Status PPDB</span>
                                @if($this->activePpdb)
                                <span class="font-bold text-amber-700">{{ $this->activePpdb->nama }} (Buka)</span>
                                @else
                                <span class="font-bold text-slate-600">Menunggu Gelombang Berikutnya</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Layanan Digital</span>
                                <span class="font-bold text-brand-700">SIMAK &amp; E-Learning</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= KONTEN INTERAKTIF (TABS) ================= --}}
    <section class="py-14 bg-brand-50/60 border-y border-brand-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Tab Navigation --}}
            <div class="flex flex-wrap items-center justify-center gap-2.5 mb-10">
                <button type="button" wire:click="setTab('program')"
                    class="px-5 py-2.5 rounded-full text-sm font-bold transition {{ $activeTab === 'program' ? 'bg-brand-600 text-white shadow-md shadow-brand-600/20' : 'bg-white text-slate-700 border border-brand-100 hover:bg-brand-50' }}">
                    Program &amp; Kurikulum
                </button>

                <button type="button" wire:click="setTab('guru')"
                    class="px-5 py-2.5 rounded-full text-sm font-bold transition {{ $activeTab === 'guru' ? 'bg-brand-600 text-white shadow-md shadow-brand-600/20' : 'bg-white text-slate-700 border border-brand-100 hover:bg-brand-50' }}">
                    Direktori Tenaga Pendidik
                </button>

                <button type="button" wire:click="setTab('layanan')"
                    class="px-5 py-2.5 rounded-full text-sm font-bold transition {{ $activeTab === 'layanan' ? 'bg-brand-600 text-white shadow-md shadow-brand-600/20' : 'bg-white text-slate-700 border border-brand-100 hover:bg-brand-50' }}">
                    Akses SIMAK &amp; E-Learning
                </button>
            </div>

            {{-- TAB 1: PROGRAM UNGGULAN --}}
            @if($activeTab === 'program')
            <div class="grid sm:grid-cols-2 gap-6">
                @foreach($this->profilJenjang['program'] as $idx => $prog)
                <div class="bg-white rounded-3xl p-7 border border-brand-100 shadow-sm">
                    <span class="w-10 h-10 rounded-xl bg-brand-100 text-brand-700 font-extrabold text-sm grid place-items-center mb-4">
                        0{{ $idx + 1 }}
                    </span>
                    <h3 class="text-lg font-extrabold text-brand-950">{{ $prog['judul'] }}</h3>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $prog['ket'] }}</p>
                </div>
                @endforeach
            </div>
            @endif

            {{-- TAB 2: DIREKTORI TENAGA PENDIDIK (REAL-TIME SEARCH) --}}
            @if($activeTab === 'guru')
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-brand-100 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 mb-6 border-b border-slate-100">
                    <div>
                        <h3 class="text-xl font-extrabold text-brand-950">Tenaga Pendidik {{ $sekolah->nama_sekolah }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Data pendidik terdaftar di database akademik</p>
                    </div>

                    <div class="w-full sm:w-72">
                        <input type="text"
                            wire:model.live.debounce.300ms="searchGuru"
                            placeholder="Cari nama guru..."
                            class="w-full px-4 py-2.5 text-sm bg-brand-50/60 border border-brand-200 rounded-xl focus:outline-none focus:border-brand-500 focus:bg-white transition">
                    </div>
                </div>

                @if($this->daftarGuru->isEmpty())
                <div class="text-center py-10 text-slate-500 text-sm">
                    Belum ada data tenaga pendidik yang ditampilkan untuk pencarian ini.
                </div>
                @else
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($this->daftarGuru as $guru)
                    <div class="flex items-center gap-3.5 p-4 rounded-2xl bg-brand-50/60 border border-brand-100">
                        <div class="w-11 h-11 rounded-xl bg-brand-600 text-white font-bold text-sm grid place-items-center shrink-0">
                            {{ mb_strtoupper(mb_substr($guru['nama'], 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-brand-950 text-sm truncate">{{ $guru['nama'] }}</p>
                            <p class="text-xs text-brand-700 font-medium truncate">{{ $guru['jabatan'] }}</p>
                            @if($guru['nip'])
                            <p class="text-[11px] text-slate-400 mt-0.5">NIP/NUPTK: {{ $guru['nip'] }}</p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
            @endif

            {{-- TAB 3: AKSES LAYANAN DIGITAL --}}
            @if($activeTab === 'layanan')
            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white rounded-3xl p-7 border border-brand-100">
                    <span class="px-3 py-1 rounded-full bg-brand-600 text-white text-xs font-bold">SIMAK</span>
                    <h3 class="mt-4 text-xl font-extrabold text-brand-950">Sistem Informasi Akademik</h3>
                    <p class="mt-2 text-sm text-slate-600">Akses jadwal pelajaran, rekap presensi harian, rapor semester, dan administrasi siswa {{ $sekolah->nama_sekolah }}.</p>
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-brand-600 hover:text-brand-800">
                        <span>Buka SIMAK</span>
                        <span>&rarr;</span>
                    </a>
                    @endif
                </div>

                <div class="bg-white rounded-3xl p-7 border border-brand-100">
                    <span class="px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-bold">E-Learning</span>
                    <h3 class="mt-4 text-xl font-extrabold text-brand-950">Kelas Pembelajaran Daring</h3>
                    <p class="mt-2 text-sm text-slate-600">Unduh modul pembelajaran, kumpulkan tugas, dan ikuti ujian berbasis komputer secara terintegrasi.</p>
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-brand-600 hover:text-brand-800">
                        <span>Masuk E-Learning</span>
                        <span>&rarr;</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </section>

    {{-- ================= KONTAK & LOKASI SEKOLAH ================= --}}
    <section id="kontak-sekolah" class="py-16 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-gradient-to-br from-brand-700 to-brand-900 p-8 sm:p-10 text-white grid md:grid-cols-12 gap-8 items-center">
                <div class="md:col-span-7">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-200">Informasi Resmi Unit</span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold">{{ $sekolah->nama_sekolah }}</h2>
                    <p class="mt-3 text-sm text-brand-100 leading-relaxed">
                        {{ $sekolah->alamat ?: 'Kota Palembang, Sumatera Selatan' }}
                    </p>

                    <div class="mt-5 flex flex-wrap gap-4 text-xs sm:text-sm text-brand-100">
                        @if($sekolah->telepon)
                        <span>Telp: <strong class="text-white">{{ $sekolah->telepon }}</strong></span>
                        @endif
                        @if($sekolah->email)
                        <span>Email: <strong class="text-white">{{ $sekolah->email }}</strong></span>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-5 flex flex-col gap-3">
                    @if($this->ppdbUrl)
                    <a href="{{ $this->ppdbUrl }}" class="text-center px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-sm transition">
                        Daftar PPDB {{ $sekolah->nama_sekolah }}
                    </a>
                    @endif
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="text-center px-6 py-3 rounded-xl bg-white text-brand-900 font-bold text-sm hover:bg-brand-50 transition">
                        Masuk Akun Siswa / Guru
                    </a>
                    @endif
                    <a href="{{ route('home') }}" class="text-center px-6 py-3 rounded-xl bg-white/15 border border-white/25 text-white font-semibold text-sm hover:bg-white/25 transition">
                        Kembali ke Beranda Yayasan
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>