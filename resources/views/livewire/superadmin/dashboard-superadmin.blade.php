<div wire:poll.60s class="space-y-6">

    {{-- ================= HEADER / HERO BANNER ================= --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 p-6 text-white shadow-lg shadow-brand-500/20 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-52 w-52 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/3 h-44 w-44 rounded-full bg-white/10"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-emerald-300 animate-pulse"></span>
                        Panel Kontrol Super Admin
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-calendar-days text-[11px]"></i>
                        TA {{ $this->tahunAjaranAktif }}
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">
                    Selamat Datang, {{ auth()->user()->name ?? 'Super Admin' }}
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm text-brand-50">
                    Pantau statistik akademik real-time, unit pendidikan SMP/SMA/SMK, gelombang PPDB aktif, dan manajemen akses pengguna yayasan dalam satu layar.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="$refresh"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white/15 px-4 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99]">
                    <i class="fa-solid fa-rotate text-xs" wire:loading.class="fa-spin"></i>
                    <span>Segarkan</span>
                </button>

                @if (Route::has('superadmin.yayasan.index'))
                <a href="{{ route('superadmin.yayasan.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-md transition hover:bg-brand-50 active:scale-[0.99]">
                    <i class="fa-solid fa-building-columns text-xs"></i>
                    <span>Kelola Yayasan</span>
                </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ================= KARTU STATISTIK UTAMA (4 KPI) ================= --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Card 1: Yayasan & Unit Sekolah --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm transition hover:border-brand-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Unit Sekolah Aktif</p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-950">
                        {{ number_format($this->summaryStats['sekolah_aktif'], 0, ',', '.') }}
                        <span class="text-sm font-semibold text-slate-400">/ {{ $this->summaryStats['sekolah_total'] }}</span>
                    </p>
                </div>
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg text-brand-700">
                    <i class="fa-solid fa-school"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <span class="text-slate-500">Induk Yayasan</span>
                <span class="font-bold text-brand-700">{{ $this->summaryStats['yayasan'] }} Yayasan</span>
            </div>
        </div>

        {{-- Card 2: Total Siswa Aktif --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm transition hover:border-brand-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Siswa Aktif</p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-950">
                        {{ number_format($this->summaryStats['siswa'], 0, ',', '.') }}
                    </p>
                </div>
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-sky-100 text-lg text-sky-700">
                    <i class="fa-solid fa-user-graduate"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <span class="text-slate-500">Seluruh Jenjang</span>
                <span class="font-bold text-sky-700">Terdaftar di SIMAK</span>
            </div>
        </div>

        {{-- Card 3: Tenaga Pendidik --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm transition hover:border-brand-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Tenaga Pendidik</p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-950">
                        {{ number_format($this->summaryStats['guru'], 0, ',', '.') }}
                    </p>
                </div>
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-lg text-emerald-700">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <span class="text-slate-500">Status Mengajar</span>
                <span class="font-bold text-emerald-700">Guru Aktif</span>
            </div>
        </div>

        {{-- Card 4: Akun Pengguna & PPDB --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm transition hover:border-brand-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Akun Sistem</p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-950">
                        {{ number_format($this->summaryStats['users'], 0, ',', '.') }}
                    </p>
                </div>
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-amber-100 text-lg text-amber-700">
                    <i class="fa-solid fa-users-gear"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <span class="text-slate-500">Total Pendaftar PPDB</span>
                <span class="font-bold text-amber-700">{{ number_format($this->summaryStats['ppdb_pendaftar'], 0, ',', '.') }} Calon Siswa</span>
            </div>
        </div>
    </section>

    {{-- ================= KONTEN UTAMA (2 KOLOM) ================= --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- KOLOM KIRI (8 KOLOM): RINGKASAN UNIT SEKOLAH --}}
        <div class="space-y-6 xl:col-span-8">
            <div class="rounded-2xl border border-brand-100 bg-white shadow-sm overflow-hidden">
                <div class="flex flex-col gap-3 border-b border-brand-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                            Ringkasan Satuan Pendidikan
                        </h2>
                        <p class="text-xs text-slate-500">
                            Distribusi siswa, tenaga pendidik, rombel, dan status PPDB per unit sekolah
                        </p>
                    </div>

                    @if ($yayasans->count() > 1)
                    <select wire:model.live="filterYayasan"
                        class="rounded-xl border border-brand-200 bg-brand-50/50 px-3.5 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-brand-400 focus:bg-white">
                        <option value="">Semua Yayasan</option>
                        @foreach ($yayasans as $y)
                        <option value="{{ $y->id }}">{{ $y->nama_yayasan }}</option>
                        @endforeach
                    </select>
                    @endif
                </div>

                {{-- Tabel Desktop --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                            <tr>
                                <th class="px-5 py-3.5">Unit Sekolah</th>
                                <th class="px-5 py-3.5 text-center">Siswa</th>
                                <th class="px-5 py-3.5 text-center">Guru</th>
                                <th class="px-5 py-3.5 text-center">Rombel</th>
                                <th class="px-5 py-3.5">Status PPDB</th>
                                <th class="px-5 py-3.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-50">
                            @forelse ($this->unitSekolahList as $unit)
                            <tr wire:key="unit-row-{{ $unit['id'] }}" class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($unit['logo'])
                                        <img src="{{ asset('storage/' . $unit['logo']) }}"
                                            alt="{{ $unit['nama_sekolah'] }}"
                                            class="h-10 w-10 shrink-0 rounded-xl border border-brand-200 object-cover">
                                        @else
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-xs font-extrabold text-brand-700">
                                            {{ $unit['jenjang'] ?: 'UNIT' }}
                                        </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-800">{{ $unit['nama_sekolah'] }}</p>
                                            <p class="truncate text-xs text-slate-400">{{ $unit['yayasan'] }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center font-bold text-slate-800">
                                    {{ number_format($unit['siswa_count'], 0, ',', '.') }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center font-bold text-slate-800">
                                    {{ number_format($unit['guru_count'], 0, ',', '.') }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-center font-bold text-slate-800">
                                    {{ number_format($unit['kelas_count'], 0, ',', '.') }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($unit['ppdb_aktif'])
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        {{ $unit['ppdb_aktif'] }}
                                    </span>
                                    @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">
                                        Tutup
                                    </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    @if ($unit['is_active'])
                                    <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700">
                                        <i class="fa-solid fa-circle-check text-[10px]"></i>
                                        Aktif
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-600">
                                        <i class="fa-solid fa-circle-xmark text-[10px]"></i>
                                        Nonaktif
                                    </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                                        <i class="fa-solid fa-school"></i>
                                    </span>
                                    <p class="mt-3 font-bold text-brand-900">Belum ada data unit sekolah</p>
                                    <p class="mt-1 text-xs text-slate-500">Tambahkan unit sekolah terlebih dahulu melalui menu manajemen sekolah.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Mobile --}}
                <div class="divide-y divide-brand-50 md:hidden">
                    @forelse ($this->unitSekolahList as $unit)
                    <div wire:key="unit-mobile-{{ $unit['id'] }}" class="p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-xs font-extrabold text-brand-700">
                                    {{ $unit['jenjang'] ?: 'UNIT' }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-bold text-slate-800">{{ $unit['nama_sekolah'] }}</p>
                                    <p class="truncate text-xs text-slate-400">{{ $unit['yayasan'] }}</p>
                                </div>
                            </div>

                            @if ($unit['is_active'])
                            <span class="shrink-0 rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700">Aktif</span>
                            @else
                            <span class="shrink-0 rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-bold text-red-600">Nonaktif</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2 rounded-xl bg-brand-50/60 p-2.5 text-center text-xs">
                            <div>
                                <p class="font-extrabold text-slate-800">{{ number_format($unit['siswa_count'], 0, ',', '.') }}</p>
                                <p class="text-[11px] text-slate-500">Siswa</p>
                            </div>
                            <div>
                                <p class="font-extrabold text-slate-800">{{ number_format($unit['guru_count'], 0, ',', '.') }}</p>
                                <p class="text-[11px] text-slate-500">Guru</p>
                            </div>
                            <div>
                                <p class="font-extrabold text-slate-800">{{ number_format($unit['kelas_count'], 0, ',', '.') }}</p>
                                <p class="text-[11px] text-slate-500">Rombel</p>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada data unit sekolah.
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- GELOMBANG PPDB AKTIF --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-brand-50 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700">
                            <i class="fa-solid fa-user-plus"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800">Gelombang PPDB Sedang Dibuka</h2>
                            <p class="text-xs text-slate-500">Monitoring pendaftaran peserta didik baru tiap unit</p>
                        </div>
                    </div>

                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">
                        {{ $this->activePpdbList->count() }} Aktif
                    </span>
                </div>

                @if ($this->activePpdbList->isEmpty())
                <div class="py-8 text-center">
                    <p class="text-sm font-semibold text-slate-600">Tidak ada gelombang PPDB yang aktif saat ini</p>
                    <p class="mt-1 text-xs text-slate-400">Buka periode PPDB baru melalui menu pengaturan PPDB unit sekolah.</p>
                </div>
                @else
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($this->activePpdbList as $ppdb)
                    <div wire:key="ppdb-{{ $ppdb->id }}" class="rounded-xl border border-brand-100 bg-brand-50/40 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-block rounded-md bg-brand-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                                    {{ strtoupper($ppdb->sekolah->jenjang ?? 'SEKOLAH') }}
                                </span>
                                <h3 class="mt-1.5 font-bold text-slate-800">{{ $ppdb->nama }}</h3>
                                <p class="text-xs text-slate-500">{{ $ppdb->sekolah->nama_sekolah ?? '-' }}</p>
                            </div>

                            @if (isset($ppdb->pendaftars_count))
                            <span class="rounded-full bg-white px-2.5 py-1 text-xs font-extrabold text-brand-700 shadow-2xs border border-brand-100">
                                {{ $ppdb->pendaftars_count }} Pendaftar
                            </span>
                            @endif
                        </div>

                        @if ($ppdb->tanggal_mulai || $ppdb->tanggal_selesai)
                        <p class="mt-3 flex items-center gap-1.5 border-t border-brand-100/80 pt-2.5 text-[11px] font-medium text-slate-500">
                            <i class="fa-regular fa-clock text-brand-500"></i>
                            <span>
                                {{ $ppdb->tanggal_mulai ? \Carbon\Carbon::parse($ppdb->tanggal_mulai)->translatedFormat('d M Y') : '-' }}
                                &ndash;
                                {{ $ppdb->tanggal_selesai ? \Carbon\Carbon::parse($ppdb->tanggal_selesai)->translatedFormat('d M Y') : '-' }}
                            </span>
                        </p>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- KOLOM KANAN (4 KOLOM): AKSES CEPAT, DISTRIBUSI ROLE & USER TERBARU --}}
        <div class="space-y-6 xl:col-span-4">

            {{-- Akses Cepat Menu Superadmin --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-800">Akses Cepat Manajemen</h2>
                <p class="mt-0.5 text-xs text-slate-500">Navigasi cepat modul pengaturan sistem</p>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    @if (Route::has('superadmin.yayasan.index'))
                    <a href="{{ route('superadmin.yayasan.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-building-columns"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Data Yayasan</span>
                    </a>
                    @endif

                    @if (Route::has('superadmin.sekolah.index'))
                    <a href="{{ route('superadmin.sekolah.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-school"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Unit Sekolah</span>
                    </a>
                    @endif

                    @if (Route::has('superadmin.roles.index'))
                    <a href="{{ route('superadmin.roles.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-user-shield"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Manajemen Role</span>
                    </a>
                    @endif

                    @if (Route::has('superadmin.users.index'))
                    <a href="{{ route('superadmin.users.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-users"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Akun Pengguna</span>
                    </a>
                    @endif

                    <a href="{{ route('home') }}" target="_blank"
                        class="col-span-2 flex items-center justify-between rounded-xl border border-brand-200 bg-white px-4 py-3 text-xs font-bold text-brand-700 transition hover:bg-brand-50">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-globe"></i>
                            Lihat Halaman Publik Yayasan
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                    </a>
                </div>
            </div>

            {{-- Distribusi Pengguna per Role --}}
            @if ($this->roleDistribusi->isNotEmpty())
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Distribusi Hak Akses</h2>
                        <p class="text-xs text-slate-500">Jumlah pengguna berdasarkan role</p>
                    </div>
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-100 text-sm text-brand-700">
                        <i class="fa-solid fa-user-shield"></i>
                    </span>
                </div>

                <div class="mt-4 space-y-3">
                    @php
                    $maxRoleUser = max(1, (int) $this->roleDistribusi->max('users_count'));
                    @endphp

                    @foreach ($this->roleDistribusi as $role)
                    @php
                    $persen = round(($role->users_count / $maxRoleUser) * 100);
                    @endphp
                    <div wire:key="role-stat-{{ $role->id }}" class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-mono font-bold text-slate-700">{{ $role->nama_role }}</span>
                            <span class="font-bold text-brand-700">{{ $role->users_count }} user</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-brand-50">
                            <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-600 transition-all duration-500"
                                style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Pengguna Terbaru --}}
            @if ($this->recentUsers->isNotEmpty())
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between border-b border-brand-50 pb-3.5">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Pengguna Terbaru</h2>
                        <p class="text-xs text-slate-500">5 akun terakhir yang terdaftar</p>
                    </div>
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sm text-sky-700">
                        <i class="fa-solid fa-user-clock"></i>
                    </span>
                </div>

                <div class="mt-3.5 divide-y divide-brand-50">
                    @foreach ($this->recentUsers as $u)
                    <div wire:key="recent-user-{{ $u->id }}" class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-brand-100 text-xs font-extrabold text-brand-700">
                                {{ mb_strtoupper(mb_substr($u->name ?? 'U', 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-800">{{ $u->name }}</p>
                                <p class="truncate text-[11px] text-slate-400">{{ $u->email }}</p>
                            </div>
                        </div>

                        @if (isset($u->role->nama_role))
                        <span class="shrink-0 rounded-full bg-brand-50 px-2.5 py-0.5 font-mono text-[10px] font-bold text-brand-700">
                            {{ $u->role->nama_role }}
                        </span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </div>

</div>