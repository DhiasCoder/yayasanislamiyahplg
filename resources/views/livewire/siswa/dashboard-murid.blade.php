@php
$namaSiswa = $siswa->nama_lengkap ?? auth()->user()->name ?? 'Siswa';
$angka = fn ($n) => is_numeric($n)
? rtrim(rtrim(number_format((float) $n, 1, ',', '.'), '0'), ',')
: $n;

// Deteksi route yang tersedia di panel siswa/murid
$routeMateri = collect(['siswa.materi', 'murid.materi', 'siswa.materi.index', 'murid.materi.index'])
->first(fn ($r) => \Illuminate\Support\Facades\Route::has($r));

$routeTugas = collect(['siswa.tugas', 'murid.tugas', 'siswa.tugas.index', 'murid.tugas.index'])
->first(fn ($r) => \Illuminate\Support\Facades\Route::has($r));

$routeUjianList = collect(['murid.ujian', 'siswa.ujian', 'murid.quiz', 'siswa.quiz', 'murid.ujian.index', 'siswa.ujian.index'])
->first(fn ($r) => \Illuminate\Support\Facades\Route::has($r));

$routeNilai = collect(['siswa.nilai', 'murid.nilai', 'siswa.rapor', 'murid.rapor'])
->first(fn ($r) => \Illuminate\Support\Facades\Route::has($r));

$routeAbsensi = collect(['siswa.absensi', 'murid.absensi', 'siswa.kehadiran', 'murid.kehadiran'])
->first(fn ($r) => \Illuminate\Support\Facades\Route::has($r));
@endphp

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
                        {{ $sekolah ? $sekolah->nama_sekolah : 'Portal Akademik Siswa' }}
                    </span>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-school text-[11px]"></i>
                        {{ $kelas?->nama_kelas ?? 'Belum Ada Kelas' }}
                    </span>

                    @if ($siswa && !empty($siswa->nis))
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 font-mono text-xs font-semibold backdrop-blur">
                        NIS: {{ $siswa->nis }}
                    </span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-calendar-days text-[11px]"></i>
                        TA {{ $tahunAjaranAktif }}
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">
                    Selamat Datang, {{ $namaSiswa }}
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm text-brand-50">
                    Pantau materi pelajaran terbaru, kerjakan tugas dan kuis tepat waktu, serta lihat perkembangan nilai dan kehadiranmu.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" wire:click="$refresh"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white/15 px-4 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99]">
                    <i class="fa-solid fa-rotate text-xs" wire:loading.class="fa-spin"></i>
                    <span>Segarkan</span>
                </button>

                @if ($routeMateri)
                <a href="{{ route($routeMateri) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-md transition hover:bg-brand-50 active:scale-[0.99]">
                    <i class="fa-solid fa-book-open text-xs"></i>
                    <span>Mulai Belajar</span>
                </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ================= PERINGATAN JIKA BELUM MASUK KELAS ================= --}}
    @if (! $kelas)
    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-500"></i>
        <div>
            <p class="font-bold">Akun Anda belum terdaftar di kelas manapun</p>
            <p class="mt-0.5 text-xs text-amber-700">
                Hubungi Admin Sekolah agar akun Anda dimasukkan ke kelas sehingga materi, tugas, dan ujian dapat diakses.
            </p>
        </div>
    </div>
    @endif

    {{-- ================= KARTU STATISTIK (5 KPI SISWA) ================= --}}
    @php
    $cards = [
    [
    'label' => 'Mata Pelajaran',
    'sub' => $kelas?->nama_kelas ?? 'Belum ada kelas',
    'value' => $stats['mapel'] ?? 0,
    'icon' => 'fa-layer-group',
    'iconBg' => 'bg-brand-100 text-brand-700',
    'accent' => 'text-brand-700',
    ],
    [
    'label' => 'Materi Belajar',
    'sub' => 'Modul tersedia',
    'value' => $stats['materi'] ?? 0,
    'icon' => 'fa-book-open',
    'iconBg' => 'bg-emerald-100 text-emerald-700',
    'accent' => 'text-emerald-700',
    ],
    [
    'label' => 'Tugas Kelas',
    'sub' => ($stats['tugas_belum'] ?? 0) > 0
    ? ($stats['tugas_belum'] . ' belum dikumpulkan')
    : 'Semua tugas terkumpul',
    'value' => $stats['tugas_total'] ?? 0,
    'icon' => 'fa-list-check',
    'iconBg' => 'bg-amber-100 text-amber-700',
    'accent' => ($stats['tugas_belum'] ?? 0) > 0 ? 'text-amber-700' : 'text-brand-700',
    ],
    [
    'label' => 'Kuis & Ujian',
    'sub' => ($stats['ujian_selesai'] ?? 0) . '/' . ($stats['ujian_total'] ?? 0) . ' selesai',
    'value' => $stats['ujian_total'] ?? 0,
    'icon' => 'fa-file-pen',
    'iconBg' => 'bg-sky-100 text-sky-700',
    'accent' => 'text-sky-700',
    ],
    [
    'label' => 'Kehadiran',
    'sub' => $kehadiran['hadir'] . '/' . $kehadiran['total_sesi'] . ' pertemuan',
    'value' => $angka($kehadiran['persen']) . '%',
    'isText' => true,
    'icon' => 'fa-clipboard-user',
    'iconBg' => 'bg-indigo-100 text-indigo-700',
    'accent' => $kehadiran['persen'] >= 80 ? 'text-brand-700' : 'text-amber-700',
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
                        {{ !empty($card['isText']) ? $card['value'] : number_format($card['value'], 0, ',', '.') }}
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

    {{-- ================= GRAFIK CAPAIAN NILAI & KEHADIRAN ================= --}}
    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- GRAFIK BATANG: CAPAIAN NILAI PER MATA PELAJARAN --}}
        <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-7">
            <div class="flex flex-col gap-2 border-b border-brand-50 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                        <i class="fa-solid fa-chart-column"></i>
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                            Capaian Nilai per Mata Pelajaran
                        </h2>
                        <p class="text-xs text-slate-500">
                            Grafik perbandingan nilai kamu pada setiap mata pelajaran aktif
                        </p>
                    </div>
                </div>

                <span class="self-start rounded-full border border-brand-100 bg-brand-50 px-3 py-1 text-xs font-extrabold text-brand-700">
                    Rata-rata: {{ $angka($performa['avgNilai']) }}
                </span>
            </div>

            @if ($performa['perMapel']->isEmpty())
            <div class="py-14 text-center">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                    <i class="fa-solid fa-chart-simple"></i>
                </span>
                <p class="mt-3 text-sm font-bold text-brand-900">Belum ada mata pelajaran aktif</p>
                <p class="mt-1 text-xs text-slate-500">Grafik nilai akan muncul setelah jadwal mata pelajaran kelasmu tersedia.</p>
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
                            @foreach ($performa['perMapel'] as $bar)
                            @php
                            $barColor = match (true) {
                            $bar['skor'] >= 85 => 'from-brand-500 to-brand-600',
                            $bar['skor'] >= 75 => 'from-sky-400 to-sky-600',
                            $bar['skor'] > 0 => 'from-amber-400 to-amber-500',
                            default => 'from-slate-200 to-slate-300',
                            };
                            @endphp

                            <div wire:key="murid-bar-{{ $bar['id'] }}"
                                class="group relative flex h-full flex-1 max-w-[74px] flex-col items-center justify-end">

                                <div class="pointer-events-none absolute -top-9 z-20 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white shadow-md group-hover:block">
                                    {{ $bar['mapel'] }}: {{ $angka($bar['skor']) }} ({{ $bar['guru'] }})
                                </div>

                                <span class="mb-1.5 text-xs font-extrabold {{ $bar['skor'] > 0 ? 'text-slate-700' : 'text-slate-400' }}">
                                    {{ $bar['skor'] > 0 ? $angka($bar['skor']) : '0' }}
                                </span>

                                <div class="w-full max-w-[38px] overflow-hidden rounded-t-xl bg-brand-50/70" style="height: 82%;">
                                    <div class="flex h-full w-full items-end">
                                        <div class="w-full rounded-t-xl bg-gradient-to-t {{ $barColor }} shadow-sm transition-all duration-500 group-hover:opacity-90"
                                            style="height: {{ $bar['skor'] > 0 ? max(8, $bar['persen']) : 4 }}%;">
                                        </div>
                                    </div>
                                </div>

                                <span class="mt-2 w-full truncate text-center text-[11px] font-bold text-slate-700"
                                    title="{{ $bar['mapel'] }}">
                                    {{ $bar['kode_pendek'] }}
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

        {{-- RINGKASAN KEHADIRAN & RATA-RATA SKOR --}}
        <div class="flex flex-col justify-between rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-5">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-brand-50 pb-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Rekap Kehadiran Saya
                            </h2>
                            <p class="text-xs text-slate-500">
                                Total {{ $kehadiran['total_sesi'] }} sesi pertemuan tercatat
                            </p>
                        </div>
                    </div>

                    <span class="rounded-full border border-brand-100 bg-brand-50 px-3 py-1 text-xs font-extrabold text-brand-700">
                        {{ $angka($kehadiran['persen']) }}%
                    </span>
                </div>

                @if ($kehadiran['total_sesi'] === 0)
                <div class="py-10 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-sky-50 text-xl text-sky-500">
                        <i class="fa-regular fa-calendar-check"></i>
                    </span>
                    <p class="mt-3 text-sm font-bold text-slate-800">Belum ada data absensi</p>
                    <p class="mt-1 text-xs text-slate-500">Persentase kehadiranmu akan muncul setelah guru mengisi absensi kelas.</p>
                </div>
                @else
                <div class="mt-5 flex flex-col items-center gap-5 sm:flex-row">
                    <div class="relative h-36 w-36 shrink-0">
                        <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                            <circle cx="50" cy="50" r="42" fill="transparent" stroke="#f1f5f9" stroke-width="12" />

                            @foreach ($kehadiran['segmen'] as $segmen)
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
                                {{ $angka($kehadiran['persen']) }}%
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Hadir
                            </span>
                        </div>
                    </div>

                    <div class="w-full flex-1 space-y-2.5">
                        @foreach ($kehadiran['segmen'] as $item)
                        <div wire:key="murid-abs-{{ $item['kode'] }}" class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 font-semibold text-slate-700">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $item['dot'] }}"></span>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                <span class="font-extrabold text-slate-800">
                                    {{ $item['count'] }}x
                                    <span class="font-normal text-slate-400">({{ $item['persen'] }}%)</span>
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
                    <p class="text-[11px] font-semibold text-slate-500">Rata Nilai</p>
                    <p class="mt-0.5 text-base font-extrabold text-brand-700">
                        {{ $angka($performa['avgNilai']) }}
                    </p>
                    <p class="text-[10px] text-slate-400">Semua mapel</p>
                </div>

                <div class="rounded-xl bg-sky-50/70 p-3 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Skor Ujian</p>
                    <p class="mt-0.5 text-base font-extrabold text-sky-700">
                        {{ $angka($performa['avgUjian']) }}
                    </p>
                    <p class="text-[10px] text-slate-400">{{ $stats['ujian_selesai'] }} ujian</p>
                </div>

                <div class="rounded-xl bg-amber-50/70 p-3 text-center">
                    <p class="text-[11px] font-semibold text-slate-500">Nilai Tugas</p>
                    <p class="mt-0.5 text-base font-extrabold text-amber-700">
                        {{ $angka($performa['avgTugas']) }}
                    </p>
                    <p class="text-[10px] text-slate-400">{{ $kumpulTugasMap->count() }} terkumpul</p>
                </div>
            </div>
        </div>

    </section>

    {{-- ================= KONTEN UTAMA (2 KOLOM) ================= --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- KOLOM KIRI (8 KOLOM): KUIS/UJIAN & TUGAS TERBARU --}}
        <div class="space-y-6 xl:col-span-8">

            {{-- KUIS & UJIAN TERBARU --}}
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                            <i class="fa-solid fa-file-pen"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Kuis &amp; Ujian Tersedia
                            </h2>
                            <p class="text-xs text-slate-500">
                                Evaluasi pembelajaran aktif untuk kelasmu
                            </p>
                        </div>
                    </div>

                    @if ($routeUjianList)
                    <a href="{{ route($routeUjianList) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50/60 px-3.5 py-2 text-xs font-bold text-brand-700 transition hover:bg-brand-100">
                        <span>Lihat Semua</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </a>
                    @endif
                </div>

                <div class="divide-y divide-brand-50">
                    @forelse ($kuis as $k)
                    @php
                    $hasilSiswa = $hasilUjianMap->get($k->id);
                    $sudahSelesai = $hasilSiswa && $hasilSiswa->status === 'selesai';
                    $mapelNama = $k->pengajaran?->mataPelajaran?->nama_mata_pelajaran
                    ?? $k->pengajaran?->mataPelajaran?->nama
                    ?? 'Mata Pelajaran';
                    @endphp

                    <div wire:key="murid-kuis-{{ $k->id }}"
                        class="flex flex-col gap-3.5 px-5 py-4 transition hover:bg-brand-50/40 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-bold uppercase text-sky-700">
                                    {{ $k->jenis ?? 'Kuis' }}
                                </span>
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                                    {{ $mapelNama }}
                                </span>
                                @if ($sudahSelesai)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                    Selesai &bull; Skor: {{ $hasilSiswa->skor !== null ? $angka($hasilSiswa->skor) : '-' }}
                                </span>
                                @endif
                            </div>

                            <h3 class="mt-1.5 font-bold text-slate-800">{{ $k->judul }}</h3>

                            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-list-ol text-brand-500"></i>
                                    {{ $k->questions_count ?? $k->questions->count() }} Soal
                                </span>
                                @if (!empty($k->durasi))
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-regular fa-clock text-brand-500"></i>
                                    {{ $k->durasi }} Menit
                                </span>
                                @endif
                                @if (!empty($k->tanggal_selesai))
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-regular fa-calendar"></i>
                                    Batas: {{ \Carbon\Carbon::parse($k->tanggal_selesai)->translatedFormat('d M Y, H:i') }}
                                </span>
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0">
                            @if ($sudahSelesai)
                            <span class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-2 text-xs font-bold text-brand-700">
                                <i class="fa-solid fa-circle-check"></i>
                                Sudah Dikerjakan
                            </span>
                            @elseif (($k->questions_count ?? $k->questions->count()) > 0 && \Illuminate\Support\Facades\Route::has('murid.quiz.do'))
                            <a href="{{ route('murid.quiz.do', $k->id) }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700">
                                <i class="fa-solid fa-play text-[10px]"></i>
                                <span>Mulai Kuis</span>
                            </a>
                            @else
                            <button type="button" disabled
                                class="cursor-not-allowed rounded-xl bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-500">
                                Belum Tersedia
                            </button>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="px-6 py-12 text-center">
                        <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                            <i class="fa-solid fa-file-circle-check"></i>
                        </span>
                        <p class="mt-3 text-sm font-bold text-brand-900">Belum ada kuis atau ujian</p>
                        <p class="mt-1 text-xs text-slate-500">Kuis yang dipublikasikan gurumu akan tampil di sini.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- DAFTAR TUGAS KELAS --}}
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-brand-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700">
                            <i class="fa-solid fa-list-check"></i>
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                Tugas Pembelajaran
                            </h2>
                            <p class="text-xs text-slate-500">
                                Daftar tugas aktif dan status pengumpulanmu
                            </p>
                        </div>
                    </div>

                    @if ($routeTugas)
                    <a href="{{ route($routeTugas) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50/60 px-3.5 py-2 text-xs font-bold text-brand-700 transition hover:bg-brand-100">
                        <span>Semua Tugas</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </a>
                    @endif
                </div>

                <div class="divide-y divide-brand-50">
                    @forelse ($tugasTerbaru as $t)
                    @php
                    $kumpul = $kumpulTugasMap->get($t->id);
                    $mapelNama = $t->pengajaran?->mataPelajaran?->nama_mata_pelajaran
                    ?? $t->pengajaran?->mataPelajaran?->nama
                    ?? 'Mata Pelajaran';
                    $deadline = $t->deadline ? \Carbon\Carbon::parse($t->deadline) : null;
                    $lewatDeadline = $deadline && now()->gt($deadline);
                    @endphp

                    <div wire:key="murid-tugas-{{ $t->id }}"
                        class="flex flex-col gap-3 px-5 py-4 transition hover:bg-brand-50/40 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                                    {{ $mapelNama }}
                                </span>

                                @if ($kumpul)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                    Terkumpul {{ $kumpul->nilai !== null ? '• Nilai: ' . $angka($kumpul->nilai) : '(Menunggu Nilai)' }}
                                </span>
                                @elseif ($lewatDeadline)
                                <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-bold text-red-600">
                                    Tenggat Berakhir
                                </span>
                                @else
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                    Belum Dikumpulkan
                                </span>
                                @endif
                            </div>

                            <h3 class="mt-1.5 font-bold text-slate-800">{{ $t->judul }}</h3>

                            @if ($deadline)
                            <p class="mt-1 text-xs text-slate-400">
                                <i class="fa-regular fa-clock mr-1"></i>
                                Deadline: {{ $deadline->translatedFormat('d M Y, H:i') }}
                                @if (! $lewatDeadline && ! $kumpul)
                                <span class="font-semibold text-amber-700">({{ $deadline->diffForHumans() }})</span>
                                @endif
                            </p>
                            @endif
                        </div>

                        @if ($routeTugas)
                        <a href="{{ route($routeTugas) }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-brand-200 bg-white px-3.5 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                            <span>{{ $kumpul ? 'Detail' : 'Kerjakan' }}</span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </a>
                        @endif
                    </div>
                    @empty
                    <div class="px-6 py-12 text-center">
                        <p class="text-sm font-bold text-brand-900">Belum ada tugas</p>
                        <p class="mt-1 text-xs text-slate-500">Tugas baru dari guru mata pelajaran akan tampil di sini.</p>
                    </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- KOLOM KANAN (4 KOLOM): MATERI TERBARU & AKSES CEPAT --}}
        <div class="space-y-6 xl:col-span-4">

            {{-- MATERI TERBARU --}}
            <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-2 border-b border-brand-50 px-5 py-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-800">Materi Terbaru</h2>
                        <p class="text-xs text-slate-500">Modul bacaan terbaru di kelasmu</p>
                    </div>

                    @if ($routeMateri)
                    <a href="{{ route($routeMateri) }}" class="text-xs font-bold text-brand-700 hover:underline">
                        Semua &rarr;
                    </a>
                    @endif
                </div>

                @if ($materi->isEmpty())
                <div class="px-5 py-10 text-center">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-brand-100 text-lg text-brand-500">
                        <i class="fa-solid fa-book-open"></i>
                    </span>
                    <p class="mt-3 text-xs font-bold text-slate-700">Belum ada materi terbaru</p>
                </div>
                @else
                <div class="divide-y divide-brand-50">
                    @foreach ($materi as $m)
                    @php
                    $mapelNama = $m->pengajaran?->mataPelajaran?->nama_mata_pelajaran
                    ?? $m->pengajaran?->mataPelajaran?->nama
                    ?? 'Mapel';
                    @endphp
                    <div wire:key="murid-materi-{{ $m->id }}" class="px-5 py-3.5 transition hover:bg-brand-50/40">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1">
                                <span class="inline-block rounded-md bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700">
                                    {{ $mapelNama }}
                                </span>
                                <p class="mt-1 line-clamp-2 text-xs font-extrabold text-slate-800">
                                    {{ $m->judul }}
                                </p>
                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $m->created_at?->translatedFormat('d M Y') ?? '-' }}
                                </p>
                            </div>

                            @if ($routeMateri)
                            <a href="{{ route($routeMateri) }}"
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-brand-50 text-xs text-brand-700 transition hover:bg-brand-600 hover:text-white"
                                title="Buka Materi">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- AKSES CEPAT MENU SISWA --}}
            <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-800">Akses Cepat Siswa</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pintasan menu belajar harian</p>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    @if ($routeMateri)
                    <a href="{{ route($routeMateri) }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-book-open"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Materi Belajar</span>
                    </a>
                    @endif

                    @if ($routeTugas)
                    <a href="{{ route($routeTugas) }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-list-check"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Tugas Kelas</span>
                    </a>
                    @endif

                    @if ($routeUjianList)
                    <a href="{{ route($routeUjianList) }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-file-pen"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Kuis &amp; Ujian</span>
                    </a>
                    @endif

                    @if ($routeNilai)
                    <a href="{{ route($routeNilai) }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-chart-simple"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Nilai &amp; Rapor</span>
                    </a>
                    @endif

                    @if ($routeAbsensi)
                    <a href="{{ route($routeAbsensi) }}"
                        class="flex flex-col items-start gap-2 rounded-xl border border-brand-100 bg-brand-50/40 p-3.5 transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-sm text-white">
                            <i class="fa-solid fa-clipboard-user"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800">Riwayat Absensi</span>
                    </a>
                    @endif
                </div>
            </div>

        </div>
    </div>

</div>