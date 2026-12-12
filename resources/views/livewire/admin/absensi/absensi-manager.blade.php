{{-- Livewire: elemen root harus satu --}}
<div class="space-y-6">

    {{-- ================= HEADER ================= --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 p-6 text-white shadow-lg shadow-brand-500/20 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold sm:text-3xl">Rekap Absensi</h1>
                <p class="mt-2 max-w-lg text-sm text-brand-50">
                    Pantau sesi pembelajaran, rekapitulasi kehadiran, serta daftar siswa yang telah melakukan absensi di setiap kelas.
                </p>

                <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-xs font-medium backdrop-blur">
                    <i class="fa-solid fa-clipboard-user"></i>
                    {{ $absensis->total() }} sesi absensi tercatat
                </span>
            </div>
        </div>
    </section>

    {{-- ================= FILTER & PENCARIAN ================= --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            {{-- Pencarian --}}
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-brand-400"></i>

                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari kelas, mata pelajaran, atau nama/NIS siswa..."
                    class="w-full rounded-xl border border-brand-100 bg-brand-50/50 py-2.5 pl-11 pr-11 text-sm text-slate-700 outline-none transition
                           placeholder:text-slate-400 focus:border-brand-300 focus:bg-white focus:ring-2 focus:ring-brand-200">

                <i wire:loading wire:target="search"
                    class="fa-solid fa-circle-notch fa-spin absolute right-4 top-1/2 -translate-y-1/2 text-sm text-brand-500"></i>
            </div>

            {{-- Filter Tanggal, Status & Reset --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input
                    type="date"
                    wire:model.live="tanggal"
                    aria-label="Filter tanggal"
                    class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                           focus:border-brand-400 focus:ring-2 focus:ring-brand-200">

                <select
                    wire:model.live="status"
                    aria-label="Filter status kehadiran"
                    class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                           focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                    <option value="">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpa">Alpa</option>
                </select>

                <button
                    type="button"
                    wire:click="resetFilter"
                    wire:loading.attr="disabled"
                    wire:target="resetFilter"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-brand-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-brand-50 hover:text-brand-700 disabled:opacity-60">
                    <i class="fa-solid fa-rotate-left text-xs"></i>
                    Reset
                </button>
            </div>
        </div>
    </div>

    {{-- ================= TABEL DESKTOP REKAP ABSENSI ================= --}}
    <div class="hidden overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm md:block">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="px-5 py-3.5">No</th>
                        <th class="px-5 py-3.5">Kelas &amp; Mapel</th>
                        <th class="px-5 py-3.5">Tanggal &amp; Jam</th>
                        <th class="px-5 py-3.5">Siswa Telah Absensi</th>
                        <th class="px-5 py-3.5 text-center">Rekap Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($absensis as $absensi)
                    @php
                    $details = $absensi->detailAbsensis ?? collect();
                    $jumlahHadir = $details->where('status', 'hadir')->count();
                    $jumlahIzin = $details->where('status', 'izin')->count();
                    $jumlahSakit = $details->where('status', 'sakit')->count();
                    $jumlahAlpa = $details->where('status', 'alpa')->count();
                    $totalAbsen = $details->count();

                    $filteredPreview = $status !== ''
                    ? $details->where('status', $status)
                    : $details;
                    @endphp

                    <tr wire:key="rekap-{{ $absensi->id }}" class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                            {{ $absensis->firstItem() + $loop->index }}
                        </td>

                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                                    <i class="fa-solid fa-book-open text-xs"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800">
                                        {{ $absensi->pengajaran?->mataPelajaran?->nama ?? $absensi->pengajaran?->mataPelajaran?->nama_mata_pelajaran ?? '-' }}
                                    </p>
                                    <span class="mt-1 inline-block rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-700">
                                        {{ $absensi->pengajaran?->kelas?->nama_kelas ?? '-' }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="space-y-1 text-xs">
                                <p class="flex items-center gap-1.5 font-semibold text-slate-700">
                                    <i class="fa-regular fa-calendar text-brand-500"></i>
                                    <span>{{ $absensi->tanggal ? \Carbon\Carbon::parse($absensi->tanggal)->translatedFormat('d M Y') : '-' }}</span>
                                </p>
                                <p class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600">
                                    <i class="fa-regular fa-clock text-brand-500"></i>
                                    {{ $absensi->jam_mulai ? substr($absensi->jam_mulai, 0, 5) : '-' }}
                                    -
                                    {{ $absensi->jam_selesai ? substr($absensi->jam_selesai, 0, 5) : '-' }}
                                </p>
                            </div>
                        </td>

                        {{-- Kolom Pratinjau Data Siswa yang Telah Absensi --}}
                        <td class="px-5 py-4">
                            @if ($filteredPreview->isEmpty())
                            <span class="text-xs italic text-slate-400">Belum ada siswa absen</span>
                            @else
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($filteredPreview->take(3) as $det)
                                @php
                                $namaSiswa = $det->siswa?->nama_lengkap
                                ?? $det->siswa?->nama
                                ?? $det->siswa?->user?->name
                                ?? 'Siswa';
                                $chipStyle = match ($det->status) {
                                'hadir' => 'bg-brand-50 text-brand-700 border-brand-200',
                                'izin' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'sakit' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-red-50 text-red-700 border-red-200',
                                };
                                @endphp
                                <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $chipStyle }}">
                                    <span class="max-w-[110px] truncate">{{ $namaSiswa }}</span>
                                </span>
                                @endforeach

                                @if ($filteredPreview->count() > 3)
                                <button type="button"
                                    wire:click="openDetailModal({{ $absensi->id }})"
                                    class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600 transition hover:bg-brand-100 hover:text-brand-700">
                                    +{{ $filteredPreview->count() - 3 }} lainnya
                                </button>
                                @endif
                            </div>
                            @endif
                        </td>

                        {{-- Kolom Rekap Status --}}
                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <div class="inline-flex flex-wrap items-center justify-center gap-1.5 text-[11px] font-bold">
                                <button type="button" wire:click="openDetailModal({{ $absensi->id }}, 'hadir')"
                                    title="Lihat siswa hadir"
                                    class="rounded-full bg-brand-100 px-2.5 py-1 text-brand-700 transition hover:bg-brand-200">
                                    H: {{ $jumlahHadir }}
                                </button>
                                <button type="button" wire:click="openDetailModal({{ $absensi->id }}, 'izin')"
                                    title="Lihat siswa izin"
                                    class="rounded-full bg-sky-50 px-2.5 py-1 text-sky-700 transition hover:bg-sky-100">
                                    I: {{ $jumlahIzin }}
                                </button>
                                <button type="button" wire:click="openDetailModal({{ $absensi->id }}, 'sakit')"
                                    title="Lihat siswa sakit"
                                    class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-700 transition hover:bg-amber-100">
                                    S: {{ $jumlahSakit }}
                                </button>
                                <button type="button" wire:click="openDetailModal({{ $absensi->id }}, 'alpa')"
                                    title="Lihat siswa alpa"
                                    class="rounded-full bg-red-50 px-2.5 py-1 text-red-600 transition hover:bg-red-100">
                                    A: {{ $jumlahAlpa }}
                                </button>
                            </div>
                        </td>

                        {{-- Kolom Aksi --}}
                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <button type="button"
                                wire:click="openDetailModal({{ $absensi->id }})"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                <i class="fa-solid fa-users text-[11px]"></i>
                                <span>Daftar Siswa ({{ $totalAbsen }})</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                                <i class="fa-solid fa-clipboard-user"></i>
                            </span>
                            <p class="mt-4 font-bold text-brand-900">Belum ada data absensi</p>
                            <p class="mt-1 text-sm text-slate-500">
                                Data sesi kehadiran akan muncul di sini atau coba sesuaikan filter pencarian Anda.
                            </p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= KARTU MOBILE REKAP ABSENSI ================= --}}
    <div class="space-y-3 md:hidden">
        @forelse ($absensis as $absensi)
        @php
        $details = $absensi->detailAbsensis ?? collect();
        $jumlahHadir = $details->where('status', 'hadir')->count();
        $jumlahIzin = $details->where('status', 'izin')->count();
        $jumlahSakit = $details->where('status', 'sakit')->count();
        $jumlahAlpa = $details->where('status', 'alpa')->count();
        $totalAbsen = $details->count();
        @endphp

        <div wire:key="rekap-mobile-{{ $absensi->id }}"
            class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                        <i class="fa-solid fa-book-open text-xs"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="truncate font-extrabold text-slate-800">
                            {{ $absensi->pengajaran?->mataPelajaran?->nama ?? $absensi->pengajaran?->mataPelajaran?->nama_mata_pelajaran ?? '-' }}
                        </h3>
                        <span class="mt-1 inline-block rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-700">
                            {{ $absensi->pengajaran?->kelas?->nama_kelas ?? '-' }}
                        </span>
                    </div>
                </div>

                <span class="shrink-0 text-xs font-medium text-slate-500">
                    {{ $absensi->tanggal ? \Carbon\Carbon::parse($absensi->tanggal)->translatedFormat('d M Y') : '-' }}
                </span>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-brand-700">Hadir: {{ $jumlahHadir }}</span>
                <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-sky-700">Izin: {{ $jumlahIzin }}</span>
                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-amber-700">Sakit: {{ $jumlahSakit }}</span>
                <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-red-600">Alpa: {{ $jumlahAlpa }}</span>
            </div>

            <div class="mt-3.5 border-t border-brand-50 pt-3">
                <button type="button"
                    wire:click="openDetailModal({{ $absensi->id }})"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-brand-200 bg-brand-50/50 py-2 text-xs font-bold text-brand-700 transition hover:bg-brand-100">
                    <i class="fa-solid fa-users text-[11px]"></i>
                    Lihat Daftar Siswa ({{ $totalAbsen }} Siswa)
                </button>
            </div>
        </div>
        @empty
        <div class="rounded-2xl border border-dashed border-brand-200 bg-white/70 px-6 py-14 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                <i class="fa-solid fa-clipboard-user"></i>
            </span>
            <p class="mt-4 font-bold text-brand-900">Belum ada data absensi</p>
            <p class="mt-1 text-sm text-slate-500">
                Data sesi kehadiran akan muncul di sini atau coba sesuaikan filter pencarian Anda.
            </p>
        </div>
        @endforelse
    </div>

    <div>{{ $absensis->links() }}</div>

    {{-- ================= MODAL DAFTAR SISWA YANG TELAH ABSENSI ================= --}}
    @if ($showDetailModal && $this->selectedAbsensi)
    @php
    $session = $this->selectedAbsensi;
    $allDetails = $session->detailAbsensis ?? collect();
    $countHadir = $allDetails->where('status', 'hadir')->count();
    $countIzin = $allDetails->where('status', 'izin')->count();
    $countSakit = $allDetails->where('status', 'sakit')->count();
    $countAlpa = $allDetails->where('status', 'alpa')->count();

    $filteredDetails = $allDetails
    ->when($modalStatusFilter !== '', fn ($col) => $col->where('status', $modalStatusFilter))
    ->when($modalSearchSiswa !== '', function ($col) use ($modalSearchSiswa) {
    $keyword = mb_strtolower($modalSearchSiswa);
    return $col->filter(function ($item) use ($keyword) {
    $nama = mb_strtolower((string) (
    $item->siswa?->nama_lengkap
    ?? $item->siswa?->nama
    ?? $item->siswa?->user?->name
    ?? ''
    ));
    $nis = mb_strtolower((string) ($item->siswa?->nis ?? $item->siswa?->nisn ?? ''));
    return str_contains($nama, $keyword) || str_contains($nis, $keyword);
    });
    })
    ->values();
    @endphp

    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.closeDetailModal()"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="closeDetailModal"></div>

        <div class="relative z-10 flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            wire:click.stop>

            {{-- Header Modal --}}
            <div class="flex shrink-0 items-center justify-between gap-3 bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                <div class="flex min-w-0 items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-brand-700 shadow-md">
                        <i class="fa-solid fa-clipboard-user"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-brand-100">
                            <span>{{ $session->pengajaran?->kelas?->nama_kelas ?? 'Kelas' }}</span>
                            <span>&bull;</span>
                            <span>{{ $session->tanggal ? \Carbon\Carbon::parse($session->tanggal)->translatedFormat('d M Y') : '-' }}</span>
                            <span>&bull;</span>
                            <span>
                                {{ $session->jam_mulai ? substr($session->jam_mulai, 0, 5) : '-' }}
                                -
                                {{ $session->jam_selesai ? substr($session->jam_selesai, 0, 5) : '-' }}
                            </span>
                        </div>
                        <h2 class="truncate text-lg font-extrabold sm:text-xl">
                            {{ $session->pengajaran?->mataPelajaran?->nama ?? $session->pengajaran?->mataPelajaran?->nama_mata_pelajaran ?? 'Daftar Kehadiran Siswa' }}
                        </h2>
                    </div>
                </div>

                <button type="button" wire:click="closeDetailModal" aria-label="Tutup"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- Filter Status & Pencarian Siswa di dalam Modal --}}
            <div class="shrink-0 space-y-3 border-b border-brand-100 bg-brand-50/40 px-6 py-4">
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <button type="button" wire:click="$set('modalStatusFilter', '')"
                        class="rounded-full px-3 py-1.5 transition {{ $modalStatusFilter === '' ? 'bg-brand-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-brand-100 hover:bg-brand-50' }}">
                        Semua ({{ $allDetails->count() }})
                    </button>

                    <button type="button" wire:click="$set('modalStatusFilter', 'hadir')"
                        class="rounded-full px-3 py-1.5 transition {{ $modalStatusFilter === 'hadir' ? 'bg-brand-600 text-white shadow-xs' : 'bg-white text-brand-700 border border-brand-200 hover:bg-brand-50' }}">
                        Hadir ({{ $countHadir }})
                    </button>

                    <button type="button" wire:click="$set('modalStatusFilter', 'izin')"
                        class="rounded-full px-3 py-1.5 transition {{ $modalStatusFilter === 'izin' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white text-sky-700 border border-sky-200 hover:bg-sky-50' }}">
                        Izin ({{ $countIzin }})
                    </button>

                    <button type="button" wire:click="$set('modalStatusFilter', 'sakit')"
                        class="rounded-full px-3 py-1.5 transition {{ $modalStatusFilter === 'sakit' ? 'bg-amber-500 text-white shadow-xs' : 'bg-white text-amber-700 border border-amber-200 hover:bg-amber-50' }}">
                        Sakit ({{ $countSakit }})
                    </button>

                    <button type="button" wire:click="$set('modalStatusFilter', 'alpa')"
                        class="rounded-full px-3 py-1.5 transition {{ $modalStatusFilter === 'alpa' ? 'bg-red-600 text-white shadow-xs' : 'bg-white text-red-600 border border-red-200 hover:bg-red-50' }}">
                        Alpa ({{ $countAlpa }})
                    </button>
                </div>

                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-400"></i>
                    <input type="text"
                        wire:model.live.debounce.200ms="modalSearchSiswa"
                        placeholder="Cari nama siswa atau NIS..."
                        class="w-full rounded-xl border border-brand-200 bg-white py-2 pl-9 pr-4 text-xs text-slate-700 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                </div>
            </div>

            {{-- Daftar Siswa Absensi --}}
            <div class="flex-1 overflow-y-auto">
                @if ($filteredDetails->isEmpty())
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                        <i class="fa-solid fa-user-slash"></i>
                    </span>
                    <p class="mt-3 text-sm font-bold text-brand-900">Data siswa tidak ditemukan</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Belum ada siswa dengan status kehadiran yang dipilih pada sesi ini.
                    </p>
                </div>
                @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-brand-50 text-[11px] uppercase tracking-wider text-brand-700">
                            <tr>
                                <th class="w-12 px-5 py-3">No</th>
                                <th class="px-5 py-3">Nama Siswa</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3">Waktu Tercatat</th>
                                <th class="px-5 py-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-50">
                            @foreach ($filteredDetails as $idx => $detail)
                            @php
                            $namaSiswa = $detail->siswa?->nama_lengkap
                            ?? $detail->siswa?->nama
                            ?? $detail->siswa?->user?->name
                            ?? 'Siswa #' . $detail->siswa_id;
                            $nisSiswa = $detail->siswa?->nis ?? $detail->siswa?->nisn ?? null;

                            $badgeConfig = match ($detail->status) {
                            'hadir' => ['bg' => 'bg-brand-100 text-brand-700', 'icon' => 'fa-circle-check', 'label' => 'Hadir'],
                            'izin' => ['bg' => 'bg-sky-100 text-sky-700', 'icon' => 'fa-envelope-open-text', 'label' => 'Izin'],
                            'sakit' => ['bg' => 'bg-amber-100 text-amber-700', 'icon' => 'fa-notes-medical', 'label' => 'Sakit'],
                            default => ['bg' => 'bg-red-100 text-red-700', 'icon' => 'fa-circle-xmark', 'label' => ucfirst((string) $detail->status)],
                            };

                            $waktuAbsen = $detail->waktu_absen ?? $detail->jam_absen ?? $detail->created_at;
                            @endphp

                            <tr wire:key="detail-siswa-{{ $detail->id }}" class="transition hover:bg-brand-50/40">
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-400">
                                    {{ $idx + 1 }}
                                </td>

                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-brand-100 text-xs font-extrabold text-brand-700">
                                            {{ mb_strtoupper(mb_substr($namaSiswa, 0, 1)) }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-slate-800">{{ $namaSiswa }}</p>
                                            @if ($nisSiswa)
                                            <p class="font-mono text-[11px] text-slate-400">NIS: {{ $nisSiswa }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ $badgeConfig['bg'] }}">
                                        <i class="fa-solid {{ $badgeConfig['icon'] }} text-[10px]"></i>
                                        {{ $badgeConfig['label'] }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-500">
                                    {{ $waktuAbsen ? \Carbon\Carbon::parse($waktuAbsen)->translatedFormat('d M Y, H:i') : '-' }}
                                </td>

                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    {{ $detail->keterangan ?: '-' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- Footer Modal --}}
            <div class="flex shrink-0 items-center justify-between border-t border-brand-100 bg-white px-6 py-4">
                <p class="text-xs text-slate-500">
                    Menampilkan <strong class="text-slate-800">{{ $filteredDetails->count() }}</strong> dari <strong class="text-slate-800">{{ $allDetails->count() }}</strong> siswa
                </p>

                <button type="button"
                    wire:click="closeDetailModal"
                    class="rounded-xl border border-brand-200 px-5 py-2 text-xs font-bold text-slate-700 transition hover:bg-brand-50 sm:text-sm">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif

</div>