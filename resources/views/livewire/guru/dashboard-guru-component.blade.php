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
                        {{ $sekolah ? $sekolah->nama_sekolah : 'Panel Akademik Guru' }}
                    </span>

                    @if ($guru && !empty($guru->nip))
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 font-mono text-xs font-semibold backdrop-blur">
                        NIP: {{ $guru->nip }}
                    </span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-calendar-days text-[11px]"></i>
                        TA {{ $tahunAjaranAktif }}
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">
                    Dashboard Guru
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm text-brand-50">
                    Selamat datang, <strong class="font-bold text-white">{{ $guru->nama_lengkap ?? $guru->nama ?? auth()->user()->name ?? 'Bapak/Ibu Guru' }}</strong> — kelola materi pembelajaran, koreksi tugas siswa, absensi pertemuan, dan capaian nilai kelas Anda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="$refresh"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white/15 px-4 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99]">
                    <i class="fa-solid fa-rotate text-xs" wire:loading.class="fa-spin"></i>
                    <span>Segarkan</span>
                </button>

                @if (Route::has('guru.pengajaran.index'))
                <a href="{{ route('guru.pengajaran.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-md transition hover:bg-brand-50 active:scale-[0.99]">
                    <i class="fa-solid fa-chalkboard-user text-xs"></i>
                    <span>Kelas Diampu</span>
                </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ================= PERINGATAN JIKA PROFIL GURU BELUM TERHUBUNG ================= --}}
    @if (!$guru)
    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-500"></i>
        <div>
            <p class="font-bold">Profil data guru belum terhubung ke akun ini</p>
            <p class="mt-0.5 text-xs text-amber-700">
                Hubungi Admin Sekolah untuk menautkan akun pengguna Anda dengan data guru dan penugasan kelas.
            </p>
        </div>
    </div>
    @endif

    {{-- ================= KARTU STATISTIK (5 KPI GURU) ================= --}}
    @php
    $cards = [
    [
    'label' => 'Kelas Diampu',
    'sub' => $pengajarans->count() . ' jadwal mapel',
    'value' => $stats['kelas'] ?? 0,
    'icon' => 'fa-door-open',
    'iconBg' => 'bg-brand-100 text-brand-700',
    'accent' => 'text-brand-700',
    ],
    [
    'label' => 'Siswa Diampu',
    'sub' => 'Peserta didik aktif',
    'value' => $stats['siswa'] ?? 0,
    'icon' => 'fa-user-graduate',
    'iconBg' => 'bg-sky-100 text-sky-700',
    'accent' => 'text-sky-700',
    ],
    [
    'label' => 'Materi Dibuat',
    'sub' => 'Modul ajar',
    'value' => $stats['materi'] ?? 0,
    'icon' => 'fa-book-open',
    'iconBg' => 'bg-emerald-100 text-emerald-700',
    'accent' => 'text-emerald-700',
    ],
    [
    'label' => 'Tugas Aktif',
    'sub' => ($stats['belum_dinilai'] ?? 0) . ' perlu dinilai',
    'value' => $stats['tugas'] ?? 0,
    'icon' => 'fa-list-check',
    'iconBg' => 'bg-amber-100 text-amber-700',
    'accent' => ($stats['belum_dinilai'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-500',
    ],
    [
    'label' => 'Ujian / CBT',
    'sub' => 'Evaluasi belajar',
    'value' => $stats['ujian'] ?? 0,
    'icon' => 'fa-file-pen',
    'iconBg' => 'bg-indigo-100 text-indigo-700',
    'accent' => 'text-indigo-700',
    ],
    ];
    @endphp

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        @foreach ($cards as $card)
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm transition hover:border-brand-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        {{ $card['label'] }}
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-brand-950">
                        {{ number_format($card['value'], 0, ',', '.') }}
                    </p>
                </div>

                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl text-base {{ $card['iconBg'] }}">
                    <i class="fa-solid {{ $card['icon'] }}"></i>
                </span>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <span class="font-medium {{ $card['accent'] }}">{{ $card['sub'] }}</span>
                <span class="font-bold text-slate-400">SIMAK</span>
            </div>
        </div>
        @endforeach
    </section>

    {{-- ================= GRAFIK CAPAIAN NILAI KELAS & PERSENTASE KETUNTASAN ================= --}}
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- GRAFIK BATANG: RATA-RATA NILAI PER KELAS / MAPEL DIAMPU --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-7">
            <div class="flex flex-col gap-3 border-b border-brand-50 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                        <i class="fa-solid fa-chart-column"></i>
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                            Rata-Rata Nilai Kelas Diampu
                        </h2>
                        <p class="text-xs text-slate-500">
                            Perbandingan capaian nilai siswa pada setiap kelas yang Anda ajar
                        </p>
                    </div>
                </div>

                <select wire:model.live="filterJenisNilai"
                    class="rounded-xl border border-brand-200 bg-brand-50/50 px-3.5 py-2 text-xs font-bold text-slate-700 outline-none focus:border-brand-400 focus:bg-white">
                    <option value="">Semua Jenis Nilai</option>
                    @foreach ($analisisNilai['jenisOptions'] as $jenis)
                    <option value="{{ $jenis }}">{{ strtoupper($jenis) }}</option>
                    @endforeach
                </select>
            </div>

            @if ($analisisNilai['perPengajaran']->isEmpty())
            <div class="py-14 text-center">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                    <i class="fa-solid fa-chart-simple"></i>
                </span>
                <p class="mt-3 text-sm font-bold text-brand-900">Belum ada penugasan kelas</p>
                <p class="mt-1 text-xs text-slate-500">Grafik capaian nilai akan muncul setelah Anda memiliki jadwal pengajaran.</p>
            </div>
            @else
            <div class="mt-6 overflow-x-auto pb-2">
                <div class="min-w-[440px]">
                    <div class="relative h-64 pl-9 pr-2 pt-6">
                        @foreach ([100, 75, 50, 25, 0] as $tick)
                        <div class="absolute inset-x-0 flex items-center" style="bottom: calc({{ $tick }}% * 0.82 + 28px);">
                            <span class="w-7 text-right text-[10px] font-bold text-slate-400">{{ $tick }}</span>
                            <div class="ml-2 flex-1 border-b {{ $tick === 75 ? 'border-dashed border-amber-400/80' : 'border-slate-100' }}"></div>
                        </div>
                        @endforeach

                        <div class="relative z-10 flex h-full items-end justify-around gap-3 pl-2 pb-7">
                            @foreach ($analisisNilai['perPengajaran'] as $bar)
                            @php
                            $barColor = match (true) {
                            $bar['rata_rata'] >= 85 => 'from-brand-500 to-brand-600',
                            $bar['rata_rata'] >= 75 => 'from-sky-400 to-sky-600',
                            $bar['rata_rata'] > 0 => 'from-amber-400 to-amber-500',
                            default => 'from-slate-200 to-slate-300',
                            };
                            @endphp

                            <div wire:key="guru-bar-{{ $bar['id'] }}"
                                class="group relative flex h-full flex-1 max-w-[74px] flex-col items-center justify-end">

                                <div class="pointer-events-none absolute -top-9 z-20 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white shadow-md group-hover:block">
                                    {{ $bar['label_lengkap'] }}: {{ number_format($bar['rata_rata'], 1) }} ({{ $bar['jumlah_data'] }} nilai)
                                </div>

                                <span class="mb-1.5 text-xs font-extrabold {{ $bar['rata_rata'] > 0 ? 'text-slate-700' : 'text-slate-400' }}">
                                    {{ $bar['rata_rata'] > 0 ? number_format($bar['rata_rata'], 1) : '0' }}
                                </span>

                                <div class="w-full max-w-[38px] overflow-hidden rounded-t-xl bg-brand-50/70" style="height: 82%;">
                                    <div class="flex h-full w-full items-end">
                                        <div class="w-full rounded-t-xl bg-gradient-to-t {{ $barColor }} shadow-sm transition-all duration-500 group-hover:opacity-90"
                                            style="height: {{ $bar['rata_rata'] > 0 ? max(8, $bar['persen']) : 4 }}%;">
                                        </div>
                                    </div>
                                </div>

                                <span class="mt-2 w-full truncate text-center text-[11px] font-bold text-slate-700"
                                    title="{{ $bar['label_lengkap'] }}">
                                    {{ $bar['label_pendek'] }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-brand-50 pt-3.5 text-xs text-slate-500">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-brand-600"></span> &ge; 85
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-sky-500"></span> 75–84
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-amber-500"></span> &lt; 75
                    </span>
                </div>
                <span class="font-semibold text-amber-700">Garis putus-putus: KKM 75</span>
            </div>
            @endif
        </div>

        {{-- GRAFIK PERSENTASE KETUNTASAN NILAI --}}
        <div class="flex flex-col justify-between rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-5">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-brand-50 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                            <i class="fa-solid fa-chart-pie"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Ketuntasan Belajar Siswa
                            </h2>
                            <p class="text-xs text-slate-500">
                                Sebaran dari {{ number_format($analisisNilai['totalDataNilai'], 0, ',', '.') }} nilai terinput
                            </p>
                        </div>
                    </div>

                    <span class="rounded-full border border-brand-100 bg-brand-50 px-3 py-1 text-xs font-extrabold text-brand-700">
                        Rata-rata: {{ number_format($analisisNilai['rataRataNilai'], 1) }}
                    </span>
                </div>

                @if ($analisisNilai['totalDataNilai'] === 0)
                <div class="py-12 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-sky-50 text-xl text-sky-500">
                        <i class="fa-solid fa-chart-pie"></i>
                    </span>
                    <p class="mt-3 text-sm font-bold text-slate-800">Belum ada data nilai</p>
                    <p class="mt-1 text-xs text-slate-500">Persentase ketuntasan akan tampil otomatis setelah nilai siswa diinput.</p>
                </div>
                @else
                <div class="mt-5 flex flex-col items-center gap-5 sm:flex-row">
                    <div class="relative h-36 w-36 shrink-0">
                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                            <circle cx="50" cy="50" r="42" fill="transparent" stroke="#f1f5f9" stroke-width="12" />

                            @foreach ($analisisNilai['distribusi'] as $segmen)
                            @if ($segmen['persen'] > 0)
                            <circle cx="50" cy="50" r="42"
                                fill="transparent"
                                stroke="{{ $segmen['color'] }}"
                                stroke-width="12"
                                stroke-dasharray="{{ $segmen['dashArray'] }}"
                                stroke-dashoffset="{{ $segmen['dashOffset'] }}"
                                class="transition-all duration-500" />
                            @endif
                            @endforeach
                        </svg>

                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-xl font-extrabold text-brand-950">
                                {{ $analisisNilai['persentaseTuntas'] }}%
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Tuntas &ge;75
                            </span>
                        </div>
                    </div>

                    <div class="w-full flex-1 space-y-3">
                        @foreach ($analisisNilai['distribusi'] as $item)
                        <div wire:key="guru-predikat-{{ $item['kode'] }}" class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 font-semibold text-slate-700">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $item['dot'] }}"></span>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                <span class="font-extrabold text-slate-800">
                                    {{ $item['persen'] }}%
                                    <span class="font-normal text-slate-400">({{ $item['count'] }})</span>
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $item['dot'] }} transition-all duration-500"
                                    style="width: {{ $item['persen'] }}%"></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <div class="mt-6 grid grid-cols-3 gap-2.5 border-t border-brand-50 pt-4">
                <div class="rounded-xl bg-brand-50/70 p-3 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Nilai Mapel</p>
                    <p class="mt-0.5 text-base font-extrabold text-brand-700">
                        {{ number_format($analisisNilai['rataRataNilai'], 1) }}
                    </p>
                    <p class="text-[10px] text-slate-400">{{ $analisisNilai['totalDataNilai'] }} entri</p>
                </div>

                <div class="rounded-xl bg-sky-50/70 p-3 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Skor Ujian</p>
                    <p class="mt-0.5 text-base font-extrabold text-sky-700">
                        {{ number_format($analisisNilai['avgUjian'], 1) }}
                    </p>
                    <p class="text-[10px] text-slate-400">{{ $analisisNilai['totalUjianSelesai'] }} hasil</p>
                </div>

                <div class="rounded-xl bg-amber-50/70 p-3 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Nilai Tugas</p>
                    <p class="mt-0.5 text-base font-extrabold text-amber-700">
                        {{ number_format($analisisNilai['avgTugas'], 1) }}
                    </p>
                    <p class="text-[10px] text-slate-400">{{ $analisisNilai['totalTugasDinilai'] }} dinilai</p>
                </div>
            </div>
        </div>

    </section>

    {{-- ================= KONTEN UTAMA (2 KOLOM) ================= --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- KOLOM KIRI (8 KOLOM): PENGAJARAN DIAMPU & DISKUSI MATERI --}}
        <div class="space-y-6 xl:col-span-8">

            {{-- Daftar Kelas & Mata Pelajaran Diampu --}}
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Jadwal Pengajaran Saya
                            </h2>
                            <p class="text-xs text-slate-500">
                                Daftar kelas dan mata pelajaran yang Anda ampu pada tahun ajaran ini
                            </p>
                        </div>
                    </div>

                    <span class="rounded-full border border-brand-100 bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700">
                        {{ $pengajarans->count() }} Kelas Mapel
                    </span>
                </div>

                @if ($pengajarans->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-bold text-brand-900">Belum ada jadwal pengajaran</p>
                    <p class="mt-1 text-xs text-slate-500">Admin sekolah belum menetapkan kelas dan mata pelajaran untuk akun Anda.</p>
                </div>
                @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                            <tr>
                                <th class="px-5 py-3">Kelas</th>
                                <th class="px-5 py-3">Mata Pelajaran</th>
                                <th class="px-5 py-3 text-center">Materi</th>
                                <th class="px-5 py-3">Tahun Ajaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-50">
                            @foreach ($pengajarans as $ajar)
                            <tr wire:key="ajar-{{ $ajar->id }}" class="transition hover:bg-brand-50/40">
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span class="rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700">
                                        {{ $ajar->kelas->nama_kelas ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-800">
                                    {{ $ajar->mataPelajaran->nama_mata_pelajaran ?? $ajar->mataPelajaran->nama ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-center">
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                                        {{ $ajar->materi_count ?? 0 }} Modul
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                                    {{ $ajar->tahunAjaran->nama ?? $ajar->tahunAjaran->tahun_ajaran ?? $tahunAjaranAktif }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- Diskusi Materi Terbaru --}}
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                            <i class="fa-solid fa-comments"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Diskusi Materi Terbaru
                            </h2>
                            <p class="text-xs text-slate-500">
                                Pertanyaan dan komentar siswa pada materi pembelajaran Anda
                            </p>
                        </div>
                    </div>
                </div>

                @if ($latestDiskusi->isNotEmpty())
                <div class="divide-y divide-brand-50">
                    @foreach ($latestDiskusi as $diskusi)
                    @php
                    $judulMateri = $diskusi->materi->judul ?? $diskusi->materi->judul_materi ?? 'Materi';
                    $namaKelas = $diskusi->materi?->pengajaran?->kelas?->nama_kelas;
                    $isiBersih = \Illuminate\Support\Str::limit(trim(strip_tags((string) $diskusi->isi)), 160);
                    @endphp

                    <div wire:key="guru-diskusi-{{ $diskusi->id }}"
                        class="flex gap-3.5 px-5 py-4 transition hover:bg-brand-50/40">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-sm font-extrabold text-brand-700">
                            {{ mb_strtoupper(mb_substr($diskusi->user->name ?? 'S', 0, 1)) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-slate-800">
                                        {{ $diskusi->user->name ?? 'Siswa' }}
                                    </p>
                                    @if ($diskusi->parent_id)
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                                        Balasan
                                    </span>
                                    @endif
                                </div>
                                <span class="text-xs text-slate-400">
                                    {{ $diskusi->created_at ? \Carbon\Carbon::parse($diskusi->created_at)->diffForHumans() : '-' }}
                                </span>
                            </div>

                            <p class="mt-1 text-sm text-slate-600">
                                {{ $isiBersih ?: 'Tidak ada isi pesan.' }}
                            </p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                    <i class="fa-solid fa-book-open text-[10px]"></i>
                                    <span class="max-w-xs truncate">{{ $judulMateri }}</span>
                                </span>
                                @if ($namaKelas)
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    {{ $namaKelas }}
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                        <i class="fa-regular fa-comments"></i>
                    </span>
                    <p class="mt-3 text-sm font-bold text-brand-900">Belum ada diskusi baru</p>
                    <p class="mt-1 text-xs text-slate-500">Komentar siswa pada materi ajar Anda akan tampil di sini.</p>
                </div>
                @endif
            </div>

        </div>

        {{-- KOLOM KANAN (4 KOLOM): TUGAS PERLU DINILAI, ABSENSI TERAKHIR & AKSES CEPAT --}}
        <div class="space-y-6 xl:col-span-4">

            {{-- Antrean Tugas Belum Dinilai --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2 border-b border-brand-50 pb-3.5">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Tugas Perlu Dinilai</h2>
                        <p class="text-xs text-slate-500">Pengumpulan terbaru menunggu koreksi</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-extrabold text-amber-800">
                        {{ $stats['belum_dinilai'] ?? 0 }}
                    </span>
                </div>

                @if ($tugasPerluDinilai->isEmpty())
                <div class="mt-4 rounded-xl border border-brand-100 bg-brand-50/40 p-4 text-center">
                    <p class="text-xs font-bold text-brand-800">Semua tugas telah dinilai</p>
                    <p class="mt-1 text-[11px] text-slate-500">Tidak ada antrean pengumpulan tugas baru saat ini.</p>
                </div>
                @else
                <div class="mt-3 divide-y divide-brand-50">
                    @foreach ($tugasPerluDinilai as $kumpul)
                    <div wire:key="kumpul-{{ $kumpul->id }}" class="py-3 first:pt-1 last:pb-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold text-slate-800">
                                    {{ $kumpul->siswa->nama_lengkap ?? $kumpul->siswa->nama ?? 'Siswa' }}
                                </p>
                                <p class="truncate text-[11px] text-slate-500">
                                    {{ $kumpul->tugas->judul ?? $kumpul->tugas->nama_tugas ?? 'Tugas' }}
                                    ({{ $kumpul->tugas?->pengajaran?->kelas?->nama_kelas ?? '-' }})
                                </p>
                            </div>
                            <span class="shrink-0 text-[10px] text-slate-400">
                                {{ $kumpul->tanggal_pengumpulan ? \Carbon\Carbon::parse($kumpul->tanggal_pengumpulan)->diffForHumans() : '-' }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Sesi Absensi Terakhir --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2 border-b border-brand-50 pb-3.5">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Sesi Absensi Terakhir</h2>
                        <p class="text-xs text-slate-500">Riwayat pertemuan kelas Anda</p>
                    </div>
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-100 text-sm text-brand-700">
                        <i class="fa-solid fa-clipboard-user"></i>
                    </span>
                </div>

                @if ($recentAbsensis->isEmpty())
                <p class="mt-4 text-center text-xs text-slate-500">Belum ada sesi absensi tercatat.</p>
                @else
                <div class="mt-3 space-y-2.5">
                    @foreach ($recentAbsensis as $abs)
                    <div wire:key="guru-abs-{{ $abs->id }}"
                        class="flex items-center justify-between gap-2 rounded-xl border border-brand-50 bg-brand-50/40 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-800">
                                {{ $abs->pengajaran?->kelas?->nama_kelas ?? '-' }} &bull;
                                {{ $abs->pengajaran?->mataPelajaran?->nama_mata_pelajaran ?? $abs->pengajaran?->mataPelajaran?->nama ?? '-' }}
                            </p>
                            <p class="text-[11px] text-slate-500">
                                {{ $abs->tanggal ? \Carbon\Carbon::parse($abs->tanggal)->translatedFormat('d M Y') : '-' }}
                            </p>
                        </div>

                        @if (isset($abs->total_hadir))
                        <span class="shrink-0 rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] font-extrabold text-brand-700">
                            {{ $abs->total_hadir }}/{{ $abs->total_absen }} Hadir
                        </span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Akses Cepat Menu Guru --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-800">Akses Cepat Guru</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pintasan pengelolaan kelas &amp; penilaian</p>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    @if (Route::has('guru.materi.index'))
                    <a href="{{ route('guru.materi.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-book-open"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Kelola Materi</span>
                    </a>
                    @endif

                    @if (Route::has('guru.tugas.index'))
                    <a href="{{ route('guru.tugas.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-list-check"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Kelola Tugas</span>
                    </a>
                    @endif

                    @if (Route::has('guru.ujian.index'))
                    <a href="{{ route('guru.ujian.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-file-pen"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Kelola Ujian</span>
                    </a>
                    @endif

                    @if (Route::has('guru.absensi.index'))
                    <a href="{{ route('guru.absensi.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-clipboard-user"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Absensi Siswa</span>
                    </a>
                    @endif

                    @if (Route::has('guru.nilai.index'))
                    <a href="{{ route('guru.nilai.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-star-half-stroke"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Input Nilai</span>
                    </a>
                    @endif

                    @if (Route::has('guru.rapor.index'))
                    <a href="{{ route('guru.rapor.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-book-bookmark"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Rapor Siswa</span>
                    </a>
                    @endif
                </div>
            </div>

        </div>
    </div>

</div>