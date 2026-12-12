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
                        {{ $sekolah ? $sekolah->nama_sekolah : 'Panel Admin Sekolah' }}
                    </span>

                    @if ($sekolah && $sekolah->jenjang)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold uppercase backdrop-blur">
                        <i class="fa-solid fa-school text-[10px]"></i>
                        Jenjang {{ $sekolah->jenjang }}
                    </span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-calendar-days text-[11px]"></i>
                        TA {{ $tahunAjaranAktif }}
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">
                    Dashboard Admin
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm text-brand-50">
                    Halo, <strong class="font-bold text-white">{{ auth()->user()->name ?? 'Admin' }}</strong> — pantau ringkasan akademik, grafik capaian nilai siswa per kelas, serta diskusi pembelajaran sekolah Anda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="$refresh"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white/15 px-4 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99]">
                    <i class="fa-solid fa-rotate text-xs" wire:loading.class="fa-spin"></i>
                    <span>Segarkan</span>
                </button>

                @if ($sekolah && Route::has('sekolah.show'))
                <a href="{{ route('sekolah.show', \Illuminate\Support\Str::slug($sekolah->jenjang ?: $sekolah->kode_sekolah)) }}"
                    target="_blank"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-md transition hover:bg-brand-50 active:scale-[0.99]">
                    <i class="fa-solid fa-globe text-xs"></i>
                    <span>Profil Publik Sekolah</span>
                </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ================= PERINGATAN JIKA AKUN BELUM TERHUBUNG KE SEKOLAH ================= --}}
    @if (!$sekolah)
    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-500"></i>
        <div>
            <p class="font-bold">Akun admin belum terhubung ke unit sekolah</p>
            <p class="mt-0.5 text-xs text-amber-700">
                Hubungi Super Admin untuk menetapkan penugasan unit sekolah (SMP/SMA/SMK) pada akun Anda agar data akademik tampil.
            </p>
        </div>
    </div>
    @endif

    {{-- ================= KARTU STATISTIK (5 KPI) ================= --}}
    @php
    $cards = [
    [
    'label' => 'Total Guru',
    'sub' => 'Tenaga pendidik',
    'value' => $stats['guru'] ?? 0,
    'icon' => 'fa-chalkboard-user',
    'iconBg' => 'bg-brand-100 text-brand-700',
    'accent' => 'text-brand-700',
    ],
    [
    'label' => 'Total Siswa',
    'sub' => 'Peserta didik',
    'value' => $stats['siswa'] ?? 0,
    'icon' => 'fa-user-graduate',
    'iconBg' => 'bg-sky-100 text-sky-700',
    'accent' => 'text-sky-700',
    ],
    [
    'label' => 'Total Kelas',
    'sub' => 'Rombongan belajar',
    'value' => $stats['kelas'] ?? 0,
    'icon' => 'fa-door-open',
    'iconBg' => 'bg-emerald-100 text-emerald-700',
    'accent' => 'text-emerald-700',
    ],
    [
    'label' => 'Total Materi',
    'sub' => 'Modul pembelajaran',
    'value' => $stats['materi'] ?? 0,
    'icon' => 'fa-book-open',
    'iconBg' => 'bg-amber-100 text-amber-700',
    'accent' => 'text-amber-700',
    ],
    [
    'label' => 'Total Ujian',
    'sub' => 'Evaluasi & CBT',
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
                <span class="text-slate-400">{{ $card['sub'] }}</span>
                <span class="font-bold {{ $card['accent'] }}">SIMAK</span>
            </div>
        </div>
        @endforeach
    </section>

    {{-- ================= GRAFIK DATA NILAI (BAR CHART & GRAFIK PERSENTASE) ================= --}}
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- GRAFIK BATANG: PERBANDINGAN RATA-RATA NILAI PER KELAS --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-7">
            <div class="flex flex-col gap-3 border-b border-brand-50 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                        <i class="fa-solid fa-chart-column"></i>
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                            Grafik Rata-Rata Nilai per Kelas
                        </h2>
                        <p class="text-xs text-slate-500">
                            Perbandingan capaian rata-rata nilai antar rombongan belajar
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <select wire:model.live="filterJenisNilai"
                        class="rounded-xl border border-brand-200 bg-brand-50/50 px-3.5 py-2 text-xs font-bold text-slate-700 outline-none focus:border-brand-400 focus:bg-white">
                        <option value="">Semua Jenis Nilai</option>
                        @foreach ($analisisNilai['jenisOptions'] as $jenis)
                        <option value="{{ $jenis }}">{{ strtoupper($jenis) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($analisisNilai['perKelas']->isEmpty())
            <div class="py-14 text-center">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                    <i class="fa-solid fa-chart-simple"></i>
                </span>
                <p class="mt-3 text-sm font-bold text-brand-900">Data kelas belum tersedia</p>
                <p class="mt-1 text-xs text-slate-500">Grafik batang perbandingan nilai akan tampil setelah data kelas dan nilai diinput.</p>
            </div>
            @else
            {{-- Area Grafik Batang --}}
            <div class="mt-6 overflow-x-auto pb-2">
                <div class="min-w-[460px]">
                    <div class="relative h-64 pl-9 pr-2 pt-6">
                        {{-- Garis Grid Skala Y (0, 25, 50, 75, 100) --}}
                        @foreach ([100, 75, 50, 25, 0] as $tick)
                        <div class="absolute inset-x-0 flex items-center" style="bottom: calc({{ $tick }}% * 0.82 + 28px);">
                            <span class="w-7 text-right text-[10px] font-bold text-slate-400">{{ $tick }}</span>
                            <div class="ml-2 flex-1 border-b {{ $tick === 75 ? 'border-dashed border-amber-400/80' : 'border-slate-100' }}"></div>
                        </div>
                        @endforeach

                        {{-- Batang per Kelas --}}
                        <div class="relative z-10 flex h-full items-end justify-around gap-3 pl-2 pb-7">
                            @foreach ($analisisNilai['perKelas'] as $kelasBar)
                            @php
                            $barColor = match (true) {
                            $kelasBar['rata_rata'] >= 85 => 'from-brand-500 to-brand-600',
                            $kelasBar['rata_rata'] >= 75 => 'from-sky-400 to-sky-600',
                            $kelasBar['rata_rata'] > 0 => 'from-amber-400 to-amber-500',
                            default => 'from-slate-200 to-slate-300',
                            };
                            @endphp

                            <div wire:key="bar-kelas-{{ $kelasBar['id'] }}"
                                class="group relative flex h-full flex-1 max-w-[68px] flex-col items-center justify-end">

                                {{-- Tooltip Hover --}}
                                <div class="pointer-events-none absolute -top-9 z-20 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white shadow-md group-hover:block">
                                    {{ $kelasBar['nama_kelas'] }}: {{ number_format($kelasBar['rata_rata'], 1) }} ({{ $kelasBar['jumlah_data'] }} nilai)
                                </div>

                                {{-- Label Angka di Atas Batang --}}
                                <span class="mb-1.5 text-xs font-extrabold {{ $kelasBar['rata_rata'] > 0 ? 'text-slate-700' : 'text-slate-400' }}">
                                    {{ $kelasBar['rata_rata'] > 0 ? number_format($kelasBar['rata_rata'], 1) : '0' }}
                                </span>

                                {{-- Batang Grafik --}}
                                <div class="w-full max-w-[38px] overflow-hidden rounded-t-xl bg-brand-50/70" style="height: 82%;">
                                    <div class="flex h-full w-full items-end">
                                        <div class="w-full rounded-t-xl bg-gradient-to-t {{ $barColor }} shadow-sm transition-all duration-500 group-hover:opacity-90"
                                            style="height: {{ $kelasBar['rata_rata'] > 0 ? max(8, $kelasBar['persen']) : 4 }}%;">
                                        </div>
                                    </div>
                                </div>

                                {{-- Label Nama Kelas (Sumbu X) --}}
                                <span class="mt-2 w-full truncate text-center text-[11px] font-bold text-slate-700"
                                    title="{{ $kelasBar['nama_kelas'] }}">
                                    {{ $kelasBar['nama_kelas'] }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Legenda Grafik Batang --}}
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-brand-50 pt-3.5 text-xs text-slate-500">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-brand-600"></span> Sangat Baik (&ge; 85)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-sky-500"></span> Tuntas (75–84)
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-xs bg-amber-500"></span> Di Bawah KKM (&lt; 75)
                    </span>
                </div>

                <span class="font-semibold text-amber-700">
                    Garis putus-putus: KKM 75
                </span>
            </div>
            @endif
        </div>

        {{-- GRAFIK PERSENTASE: DISTRIBUSI PREDIKAT & KETUNTASAN NILAI --}}
        <div class="flex flex-col justify-between rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-5">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-brand-50 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                            <i class="fa-solid fa-chart-pie"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Persentase Predikat Nilai
                            </h2>
                            <p class="text-xs text-slate-500">
                                Proporsi ketuntasan dari {{ number_format($analisisNilai['totalDataNilai'], 0, ',', '.') }} data nilai
                            </p>
                        </div>
                    </div>

                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-extrabold text-brand-700 border border-brand-100">
                        Rata-rata: {{ number_format($analisisNilai['rataRataNilai'], 1) }}
                    </span>
                </div>

                @if ($analisisNilai['totalDataNilai'] === 0)
                <div class="py-12 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-sky-50 text-xl text-sky-500">
                        <i class="fa-solid fa-chart-pie"></i>
                    </span>
                    <p class="mt-3 text-sm font-bold text-slate-800">Belum ada data nilai terekam</p>
                    <p class="mt-1 text-xs text-slate-500">Persentase predikat nilai akan otomatis dihitung setelah guru menginput nilai.</p>
                </div>
                @else
                <div class="mt-5 flex flex-col items-center gap-5 sm:flex-row">
                    {{-- SVG Donut Chart --}}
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

                    {{-- Rincian Persentase per Predikat --}}
                    <div class="w-full flex-1 space-y-3">
                        @foreach ($analisisNilai['distribusi'] as $item)
                        <div wire:key="predikat-{{ $item['kode'] }}" class="space-y-1">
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

            {{-- Ringkasan Perbandingan 3 Sumber Nilai (Nilai Mapel, Ujian CBT, Tugas) --}}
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

    {{-- ================= KONTEN UTAMA (2 KOLOM): DISKUSI MATERI & PANEL KANAN ================= --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- KOLOM KIRI (8 KOLOM): DISKUSI MATERI TERBARU (DIPERBAIKI) --}}
        <div class="xl:col-span-8">
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-brand-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                            <i class="fa-solid fa-comments"></i>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                    Diskusi Materi Terbaru
                                </h2>
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-700 border border-brand-100">
                                    {{ number_format($totalDiskusiSekolah, 0, ',', '.') }} total
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Aktivitas tanya jawab guru &amp; siswa pada materi pembelajaran di sekolah Anda
                            </p>
                        </div>
                    </div>

                    {{-- Filter Tipe Diskusi --}}
                    <div class="inline-flex rounded-xl border border-brand-100 bg-brand-50/50 p-1 text-xs font-semibold">
                        <button type="button" wire:click="$set('filterDiskusi', 'all')"
                            class="rounded-lg px-2.5 py-1 transition {{ $filterDiskusi === 'all' ? 'bg-white text-brand-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-700' }}">
                            Semua
                        </button>
                        <button type="button" wire:click="$set('filterDiskusi', 'utama')"
                            class="rounded-lg px-2.5 py-1 transition {{ $filterDiskusi === 'utama' ? 'bg-white text-brand-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-700' }}">
                            Topik
                        </button>
                        <button type="button" wire:click="$set('filterDiskusi', 'balasan')"
                            class="rounded-lg px-2.5 py-1 transition {{ $filterDiskusi === 'balasan' ? 'bg-white text-brand-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-700' }}">
                            Balasan
                        </button>
                    </div>
                </div>

                @if ($latestDiskusi->isNotEmpty())
                <div class="divide-y divide-brand-50">
                    @foreach ($latestDiskusi as $diskusi)
                    @php
                    $judulMateri = $diskusi->materi->judul
                    ?? $diskusi->materi->judul_materi
                    ?? 'Materi tidak tersedia';
                    $namaKelas = $diskusi->materi?->pengajaran?->kelas?->nama_kelas;
                    $isiBersih = \Illuminate\Support\Str::limit(trim(strip_tags((string) $diskusi->isi)), 180);
                    @endphp

                    <div wire:key="diskusi-{{ $diskusi->id }}"
                        class="flex gap-3.5 px-5 py-4 transition hover:bg-brand-50/40">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-sm font-extrabold text-brand-700">
                            {{ mb_strtoupper(mb_substr($diskusi->user->name ?? 'U', 0, 1)) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-slate-800">
                                        {{ $diskusi->user->name ?? 'Pengguna' }}
                                    </p>

                                    @if ($diskusi->parent_id)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                                        <i class="fa-solid fa-reply text-[9px]"></i>
                                        Membalas {{ $diskusi->parent->user->name ?? 'komentar' }}
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                        <i class="fa-solid fa-message text-[9px]"></i>
                                        Topik Diskusi
                                    </span>
                                    @endif
                                </div>

                                <span class="text-xs text-slate-400">
                                    {{ $diskusi->created_at?->diffForHumans() ?? '-' }}
                                    <span class="hidden sm:inline">({{ $diskusi->created_at?->format('d M Y, H:i') }})</span>
                                </span>
                            </div>

                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                {{ $isiBersih ?: 'Tidak ada isi pesan.' }}
                            </p>

                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                    <i class="fa-solid fa-book-open text-[10px]"></i>
                                    <span class="max-w-xs truncate">{{ $judulMateri }}</span>
                                </span>

                                @if ($namaKelas)
                                <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    <i class="fa-solid fa-door-open text-[10px]"></i>
                                    {{ $namaKelas }}
                                </span>
                                @endif

                                @if (($diskusi->replies_count ?? 0) > 0)
                                <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                    <i class="fa-regular fa-comment-dots text-[10px]"></i>
                                    {{ $diskusi->replies_count }} balasan
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                        <i class="fa-regular fa-comments"></i>
                    </span>

                    <h3 class="mt-4 font-bold text-brand-900">
                        Belum ada diskusi materi
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        {{ $filterDiskusi !== 'all' ? 'Tidak ada diskusi untuk kategori filter yang dipilih.' : 'Diskusi antara guru dan siswa pada materi pembelajaran akan tampil di sini.' }}
                    </p>
                </div>
                @endif
            </div>
        </div>

        {{-- KOLOM KANAN (4 KOLOM): STATUS PPDB & AKSES CEPAT --}}
        <div class="space-y-6 xl:col-span-4">

            {{-- Status PPDB Unit Sekolah --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-brand-50 pb-3.5">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Status PPDB Sekolah</h2>
                        <p class="text-xs text-slate-500">Penerimaan peserta didik baru</p>
                    </div>
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-100 text-sm text-amber-700">
                        <i class="fa-solid fa-user-plus"></i>
                    </span>
                </div>

                @if ($ppdbAktif)
                <div class="mt-4 rounded-xl border border-amber-200/80 bg-amber-50/60 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500 px-2.5 py-0.5 text-[11px] font-bold text-white">
                            <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                            Sedang Dibuka
                        </span>
                        <span class="text-xs font-extrabold text-amber-900">
                            {{ number_format($ppdbAktif->pendaftars_count ?? $totalPendaftarPpdb, 0, ',', '.') }} Pendaftar
                        </span>
                    </div>

                    <p class="mt-2.5 text-sm font-extrabold text-slate-800">
                        {{ $ppdbAktif->nama }}
                    </p>

                    @if ($ppdbAktif->tanggal_mulai || $ppdbAktif->tanggal_selesai)
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-600">
                        <i class="fa-regular fa-calendar text-amber-600"></i>
                        <span>
                            {{ $ppdbAktif->tanggal_mulai ? \Carbon\Carbon::parse($ppdbAktif->tanggal_mulai)->translatedFormat('d M Y') : '-' }}
                            &ndash;
                            {{ $ppdbAktif->tanggal_selesai ? \Carbon\Carbon::parse($ppdbAktif->tanggal_selesai)->translatedFormat('d M Y') : '-' }}
                        </span>
                    </p>
                    @endif
                </div>
                @else
                <div class="mt-4 rounded-xl border border-brand-100 bg-brand-50/40 p-4 text-center">
                    <p class="text-xs font-bold text-slate-700">Tidak ada gelombang PPDB aktif</p>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Total riwayat pendaftar unit ini: <strong>{{ number_format($totalPendaftarPpdb, 0, ',', '.') }}</strong> calon siswa.
                    </p>
                </div>
                @endif
            </div>

            {{-- Akses Cepat Manajemen Sekolah --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-800">Akses Cepat Akademik</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pintasan menu pengelolaan sekolah</p>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    @if (Route::has('admin.guru.index'))
                    <a href="{{ route('admin.guru.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Data Guru</span>
                    </a>
                    @endif

                    @if (Route::has('admin.siswa.index'))
                    <a href="{{ route('admin.siswa.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-user-graduate"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Data Siswa</span>
                    </a>
                    @endif

                    @if (Route::has('admin.kelas.index'))
                    <a href="{{ route('admin.kelas.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-door-open"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Data Kelas</span>
                    </a>
                    @endif

                    @if (Route::has('admin.ppdb.index'))
                    <a href="{{ route('admin.ppdb.index') }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-user-plus"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Kelola PPDB</span>
                    </a>
                    @endif
                </div>

                @if ($sekolah)
                <div class="mt-4 border-t border-brand-50 pt-3.5 text-xs text-slate-500 space-y-1">
                    <p class="font-bold text-slate-700">{{ $sekolah->nama_sekolah }}</p>
                    <p>{{ $sekolah->yayasan->nama_yayasan ?? 'Yayasan Islamiyah Palembang' }}</p>
                </div>
                @endif
            </div>

        </div>
    </div>

</div>