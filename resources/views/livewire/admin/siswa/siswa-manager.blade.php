@php
use Illuminate\Support\Carbon;

$jumlahTerpilih = count($selected ?? []);
@endphp

{{-- Livewire: elemen root harus satu --}}
<div class="space-y-6">

    {{-- ================= HEADER ================= --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 p-6 text-white shadow-lg shadow-brand-500/20 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold sm:text-3xl">Manajemen Siswa</h1>
                <p class="mt-2 max-w-lg text-sm text-brand-50">
                    Kelola data induk, biodata lengkap, informasi orang tua/wali, dan status akademik siswa di sekolah Anda.
                </p>

                <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-xs font-medium backdrop-blur">
                    <i class="fa-solid fa-user-graduate"></i>
                    {{ $siswas->total() }} siswa terdaftar
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
                <button type="button" wire:click="openImportModal"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-white/30 bg-white/15 px-4 py-3 text-sm font-bold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99]">
                    <i class="fa-solid fa-file-import text-xs"></i>
                    Import Excel
                </button>

                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-white/30 bg-white/15 px-4 py-3 text-sm font-bold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99] disabled:opacity-60">
                    <i wire:loading.remove wire:target="exportExcel" class="fa-solid fa-file-excel text-xs"></i>
                    <i wire:loading wire:target="exportExcel" class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                    Export Excel
                </button>

                <button type="button" wire:click="create"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-md transition hover:bg-brand-50 active:scale-[0.99]">
                    <i class="fa-solid fa-plus text-xs"></i>
                    Tambah Siswa
                </button>
            </div>
        </div>
    </section>

    {{-- ================= NOTIFIKASI ================= --}}
    @if (session()->has('success'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="flex items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
        <i class="fa-solid fa-circle-check text-brand-500"></i>
        <span class="flex-1">{{ session('success') }}</span>
        <button type="button" @click="show = false" class="text-brand-400 transition hover:text-brand-600" aria-label="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if (session()->has('error'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <i class="fa-solid fa-circle-exclamation text-red-500"></i>
        <span class="flex-1">{{ session('error') }}</span>
        <button type="button" @click="show = false" class="text-red-400 transition hover:text-red-600" aria-label="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    {{-- ================= FILTER & AKSI MASSAL ================= --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative flex-1 sm:max-w-md">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-brand-400"></i>

                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, NIS, NISN, NIK, atau asal sekolah..."
                    class="w-full rounded-xl border border-brand-100 bg-brand-50/50 py-3 pl-11 pr-11 text-sm text-slate-700 outline-none transition
                           placeholder:text-slate-400 focus:border-brand-300 focus:bg-white focus:ring-2 focus:ring-brand-200">

                <i wire:loading wire:target="search"
                    class="fa-solid fa-circle-notch fa-spin absolute right-4 top-1/2 -translate-y-1/2 text-sm text-brand-500"></i>
            </div>

            <button
                type="button"
                wire:click="confirmBulkDelete"
                @disabled($jumlahTerpilih===0)
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50/50 px-4 py-2.5 text-xs font-semibold text-red-600 transition
                       hover:bg-red-100 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-50 disabled:text-slate-400 sm:text-sm">
                <i class="fa-solid fa-trash-can text-xs"></i>
                <span>Hapus Terpilih ({{ $jumlahTerpilih }})</span>
            </button>
        </div>
    </div>

    {{-- ================= TABEL DESKTOP ================= --}}
    <div class="hidden overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm md:block">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="w-11 px-5 py-3.5">
                            <input
                                type="checkbox"
                                wire:model.live="selectAll"
                                class="h-4 w-4 rounded border-brand-300 text-brand-600 focus:ring-brand-200"
                                aria-label="Pilih semua siswa">
                        </th>
                        <th class="w-14 px-5 py-3.5">No</th>
                        <th class="px-5 py-3.5">Siswa</th>
                        <th class="px-5 py-3.5">NIS / NISN</th>
                        <th class="px-5 py-3.5">Jenis Kelamin</th>
                        <th class="px-5 py-3.5 text-center">Tahun Masuk</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($siswas as $index => $siswa)
                    @php
                    $statusBadge = match ($siswa->status) {
                    'aktif' => ['bg' => 'bg-brand-100 text-brand-700', 'dot' => 'bg-brand-600'],
                    'lulus' => ['bg' => 'bg-sky-100 text-sky-700', 'dot' => 'bg-sky-600'],
                    'pindah' => ['bg' => 'bg-amber-100 text-amber-700', 'dot' => 'bg-amber-600'],
                    'keluar' => ['bg' => 'bg-red-100 text-red-700', 'dot' => 'bg-red-600'],
                    default => ['bg' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-500'],
                    };
                    @endphp

                    <tr wire:key="siswa-row-{{ $siswa->id }}" class="transition hover:bg-brand-50/40">
                        <td class="px-5 py-4">
                            <input
                                type="checkbox"
                                wire:model.live="selected"
                                value="{{ $siswa->id }}"
                                class="h-4 w-4 rounded border-brand-300 text-brand-600 focus:ring-brand-200"
                                aria-label="Pilih siswa {{ $siswa->nama_lengkap }}">
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                            {{ $siswas->firstItem() + $index }}
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-extrabold text-brand-700">
                                    {{ strtoupper(mb_substr($siswa->nama_lengkap, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <p class="font-bold text-slate-800">{{ $siswa->nama_lengkap }}</p>
                                        @if ($siswa->ppdb_pendaftar_id)
                                        <span title="Terdaftar melalui PPDB"
                                            class="rounded-md bg-brand-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-brand-700 ring-1 ring-inset ring-brand-200">
                                            PPDB
                                        </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                                        <span class="inline-flex items-center gap-1">
                                            <i class="fa-solid fa-phone text-[10px] text-brand-400"></i>
                                            {{ $siswa->no_hp ?: 'Belum ada no. HP' }}
                                        </span>
                                        @if ($siswa->user)
                                        <span class="text-slate-300">·</span>
                                        <span class="inline-flex items-center gap-1 text-emerald-600" title="Memiliki akun login">
                                            <i class="fa-solid fa-user-check text-[10px]"></i> Akun aktif
                                        </span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="space-y-1 text-xs">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-semibold text-slate-400">NIS:</span>
                                    <span class="font-mono font-bold text-slate-700">{{ $siswa->nis ?: '-' }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-semibold text-slate-400">NISN:</span>
                                    <span class="font-mono text-slate-600">{{ $siswa->nisn ?: '-' }}</span>
                                </div>
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($siswa->jenis_kelamin === 'L')
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">
                                <i class="fa-solid fa-mars text-[11px]"></i>
                                Laki-laki
                            </span>
                            @elseif ($siswa->jenis_kelamin === 'P')
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-pink-50 px-2.5 py-1 text-xs font-semibold text-pink-700">
                                <i class="fa-solid fa-venus text-[11px]"></i>
                                Perempuan
                            </span>
                            @else
                            <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            @if ($siswa->tahun_masuk)
                            <span class="inline-block rounded-lg border border-brand-100 bg-brand-50/60 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700">
                                {{ $siswa->tahun_masuk }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadge['bg'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                {{ ucfirst($siswa->status) }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button"
                                    wire:click="detail({{ $siswa->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="detail({{ $siswa->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50/60 px-3 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 disabled:opacity-60"
                                    title="Lihat Detail Siswa">
                                    <i wire:loading.remove wire:target="detail({{ $siswa->id }})" class="fa-solid fa-eye text-[11px]"></i>
                                    <i wire:loading wire:target="detail({{ $siswa->id }})" class="fa-solid fa-circle-notch fa-spin text-[11px]"></i>
                                    Detail
                                </button>

                                <button type="button"
                                    wire:click="edit({{ $siswa->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="edit({{ $siswa->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 disabled:opacity-60"
                                    title="Edit">
                                    <i wire:loading.remove wire:target="edit({{ $siswa->id }})" class="fa-solid fa-pen-to-square text-[11px]"></i>
                                    <i wire:loading wire:target="edit({{ $siswa->id }})" class="fa-solid fa-circle-notch fa-spin text-[11px]"></i>
                                    Edit
                                </button>

                                <button type="button"
                                    wire:click="confirmDelete({{ $siswa->id }})"
                                    class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                    title="Hapus"
                                    aria-label="Hapus">
                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-16 text-center">
                            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                                <i class="fa-solid fa-user-graduate"></i>
                            </span>
                            <p class="mt-4 font-bold text-brand-900">
                                {{ filled($search ?? null) ? 'Data siswa tidak ditemukan' : 'Belum ada data siswa' }}
                            </p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ filled($search ?? null) ? 'Coba gunakan kata kunci nama, NIS, NISN, atau NIK lain.' : 'Klik tombol "Tambah Siswa" untuk menambahkan data siswa baru.' }}
                            </p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= KARTU MOBILE ================= --}}
    <div class="space-y-3 md:hidden">
        @forelse ($siswas as $siswa)
        @php
        $statusBadge = match ($siswa->status) {
        'aktif' => ['bg' => 'bg-brand-100 text-brand-700', 'dot' => 'bg-brand-600'],
        'lulus' => ['bg' => 'bg-sky-100 text-sky-700', 'dot' => 'bg-sky-600'],
        'pindah' => ['bg' => 'bg-amber-100 text-amber-700', 'dot' => 'bg-amber-600'],
        'keluar' => ['bg' => 'bg-red-100 text-red-700', 'dot' => 'bg-red-600'],
        default => ['bg' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-500'],
        };
        @endphp

        <div wire:key="siswa-mobile-{{ $siswa->id }}"
            class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm transition hover:border-brand-200">
            <div class="flex items-start gap-3">
                <input
                    type="checkbox"
                    wire:model.live="selected"
                    value="{{ $siswa->id }}"
                    class="mt-1 h-4 w-4 rounded border-brand-300 text-brand-600 focus:ring-brand-200"
                    aria-label="Pilih siswa {{ $siswa->nama_lengkap }}">

                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-extrabold text-brand-700">
                    {{ strtoupper(mb_substr($siswa->nama_lengkap, 0, 1)) }}
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h3 class="truncate text-base font-extrabold text-slate-800">
                            {{ $siswa->nama_lengkap }}
                        </h3>

                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadge['bg'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                            {{ ucfirst($siswa->status) }}
                        </span>
                    </div>

                    <p class="mt-1 font-mono text-xs text-slate-500">
                        NIS: <strong class="text-slate-700">{{ $siswa->nis ?: '-' }}</strong>
                        <span class="mx-1 text-slate-300">·</span>
                        NISN: <strong class="text-slate-700">{{ $siswa->nisn ?: '-' }}</strong>
                    </p>

                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        @if ($siswa->jenis_kelamin === 'L')
                        <span class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-2 py-0.5 font-semibold text-sky-700">
                            <i class="fa-solid fa-mars text-[10px]"></i> Laki-laki
                        </span>
                        @elseif ($siswa->jenis_kelamin === 'P')
                        <span class="inline-flex items-center gap-1 rounded-md bg-pink-50 px-2 py-0.5 font-semibold text-pink-700">
                            <i class="fa-solid fa-venus text-[10px]"></i> Perempuan
                        </span>
                        @endif

                        <span>Masuk: <strong class="font-semibold text-slate-700">{{ $siswa->tahun_masuk ?: '-' }}</strong></span>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex gap-2 border-t border-brand-50 pt-3">
                <button type="button" wire:click="detail({{ $siswa->id }})"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50/70 py-2 text-xs font-semibold text-sky-700 transition hover:bg-sky-100">
                    <i class="fa-solid fa-eye text-[11px]"></i>
                    Detail
                </button>
                <button type="button" wire:click="edit({{ $siswa->id }})"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50/50 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">
                    <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                    Edit
                </button>
                <button type="button" wire:click="confirmDelete({{ $siswa->id }})"
                    class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50/50 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100"
                    aria-label="Hapus">
                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                </button>
            </div>
        </div>
        @empty
        <div class="rounded-2xl border border-dashed border-brand-200 bg-white/70 px-6 py-14 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                <i class="fa-solid fa-user-graduate"></i>
            </span>
            <p class="mt-4 font-bold text-brand-900">
                {{ filled($search ?? null) ? 'Data siswa tidak ditemukan' : 'Belum ada data siswa' }}
            </p>
            <p class="mt-1 text-sm text-slate-500">
                {{ filled($search ?? null) ? 'Coba gunakan kata kunci nama, NIS, NISN, atau NIK lain.' : 'Klik tombol "Tambah Siswa" untuk menambahkan data siswa baru.' }}
            </p>
        </div>
        @endforelse
    </div>

    {{-- ================= PAGINASI ================= --}}
    <div>{{ $siswas->links() }}</div>

    {{-- ================= MODAL DETAIL LENGKAP SISWA ================= --}}
    @if ($showDetailModal && $detailSiswa)
    @php
    $detailStatusBadge = match ($detailSiswa->status) {
    'aktif' => ['bg' => 'bg-emerald-400/20 text-white border-white/30', 'label' => 'Aktif'],
    'lulus' => ['bg' => 'bg-sky-400/20 text-white border-white/30', 'label' => 'Lulus'],
    'pindah' => ['bg' => 'bg-amber-400/20 text-white border-white/30', 'label' => 'Pindah'],
    'keluar' => ['bg' => 'bg-red-400/20 text-white border-white/30', 'label' => 'Keluar'],
    default => ['bg' => 'bg-white/15 text-white border-white/30', 'label' => ucfirst($detailSiswa->status)],
    };
    @endphp

    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        wire:key="siswa-detail-modal-{{ $detailSiswa->id }}"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.closeDetail()"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="closeDetail"></div>

        <div class="relative z-10 flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            wire:click.stop>

            {{-- Header Modal Detail --}}
            <div class="flex shrink-0 items-center justify-between gap-4 bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white text-xl font-extrabold text-brand-700 shadow-md">
                        {{ strtoupper(mb_substr($detailSiswa->nama_lengkap, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider {{ $detailStatusBadge['bg'] }}">
                                {{ $detailStatusBadge['label'] }}
                            </span>
                            @if ($detailSiswa->ppdbPendaftar)
                            <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-brand-50">
                                PPDB: {{ $detailSiswa->ppdbPendaftar->nomor_pendaftaran }}
                            </span>
                            @endif
                        </div>
                        <h2 class="mt-1 truncate text-lg font-extrabold sm:text-xl">
                            {{ $detailSiswa->nama_lengkap }}
                        </h2>
                        <p class="mt-0.5 font-mono text-xs text-brand-100">
                            NIS: {{ $detailSiswa->nis ?: '-' }} · NISN: {{ $detailSiswa->nisn ?: '-' }} · NIK: {{ $detailSiswa->nik ?: '-' }}
                        </p>
                    </div>
                </div>

                <button type="button" wire:click="closeDetail" aria-label="Tutup"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- Body Modal Detail --}}
            <div class="space-y-6 overflow-y-auto p-6">

                {{-- Ringkasan Akun & Kelas --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-brand-100 bg-brand-50/50 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun Login Siswa</p>
                        <p class="mt-1 truncate text-xs font-bold text-slate-800">
                            {{ $detailSiswa->user?->email ?? 'Belum terhubung ke akun user' }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-brand-100 bg-brand-50/50 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kelas Terdaftar</p>
                        <p class="mt-1 truncate text-xs font-bold text-slate-800">
                            {{ $detailSiswa->kelas->isNotEmpty() ? $detailSiswa->kelas->pluck('nama_kelas')->implode(', ') : 'Belum ditempatkan di kelas' }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-brand-100 bg-brand-50/50 p-3.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tahun Masuk</p>
                        <p class="mt-1 font-mono text-xs font-bold text-slate-800">
                            {{ $detailSiswa->tahun_masuk ?: '-' }}
                        </p>
                    </div>
                </div>

                {{-- 1. Identitas Pribadi --}}
                <div class="space-y-3">
                    <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                            <i class="fa-solid fa-id-card"></i>
                        </span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Identitas Pribadi</h3>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-slate-400">Jenis Kelamin</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">
                                {{ $detailSiswa->jenis_kelamin === 'L' ? 'Laki-laki' : ($detailSiswa->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Tempat, Tanggal Lahir</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">
                                {{ $detailSiswa->tempat_lahir ?: '-' }}{{ $detailSiswa->tanggal_lahir ? ', ' . Carbon::parse($detailSiswa->tanggal_lahir)->translatedFormat('d F Y') : '' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Agama</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->agama ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Kewarganegaraan</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->kewarganegaraan ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Anak Ke-</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->anak_ke ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Status Orang Tua</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->status_orang_tua ?: '-' }}</dd>
                        </div>
                        <div class="sm:col-span-3">
                            <dt class="text-xs text-slate-400">Bakat & Hobi</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->bakat_hobi ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- 2. Alamat & Kontak --}}
                <div class="space-y-3">
                    <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                            <i class="fa-solid fa-location-dot"></i>
                        </span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Alamat & Kontak</h3>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <dt class="text-xs text-slate-400">Alamat Lengkap</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->alamat ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Status Tempat Tinggal</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->status_tempat_tinggal ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Jarak Rumah ke Sekolah</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->jarak_rumah ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Email</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->email ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">No. HP Siswa</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->no_hp ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">No. Telepon Rumah</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->no_telepon ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">No. HP Orang Tua / Wali</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->no_hp_orang_tua ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- 3. Kesehatan & Riwayat Sekolah --}}
                <div class="space-y-3">
                    <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                            <i class="fa-solid fa-heart-pulse"></i>
                        </span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Kesehatan & Riwayat Sekolah</h3>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-slate-400">Tinggi Badan</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ filled($detailSiswa->tinggi_badan) ? $detailSiswa->tinggi_badan . ' cm' : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Berat Badan</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ filled($detailSiswa->berat_badan) ? $detailSiswa->berat_badan . ' kg' : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Golongan Darah</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->golongan_darah ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Asal Sekolah</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->asal_sekolah ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Nomor & Tanggal Ijazah</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">
                                {{ $detailSiswa->nomor_ijazah ?: '-' }}{{ $detailSiswa->tanggal_ijazah ? ' (' . Carbon::parse($detailSiswa->tanggal_ijazah)->format('d/m/Y') . ')' : '' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Jumlah Nilai SKHUN</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $detailSiswa->jumlah_skhun ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- 4. Data Orang Tua & Wali --}}
                <div class="space-y-3">
                    <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                            <i class="fa-solid fa-people-roof"></i>
                        </span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Data Orang Tua & Wali</h3>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                        {{-- Kartu Ayah --}}
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Data Ayah</p>
                            <dl class="mt-2.5 space-y-2 text-xs">
                                <div>
                                    <dt class="text-slate-400">Nama Lengkap</dt>
                                    <dd class="font-bold text-slate-800">{{ $detailSiswa->nama_ayah ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Tempat, Tanggal Lahir</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ $detailSiswa->tempat_lahir_ayah ?: '-' }}{{ $detailSiswa->tanggal_lahir_ayah ? ', ' . Carbon::parse($detailSiswa->tanggal_lahir_ayah)->format('d/m/Y') : '' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Pendidikan / Pekerjaan</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ $detailSiswa->pendidikan_ayah ?: '-' }} / {{ $detailSiswa->pekerjaan_ayah ?: '-' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Penghasilan</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ filled($detailSiswa->penghasilan_ayah) ? 'Rp ' . (is_numeric($detailSiswa->penghasilan_ayah) ? number_format((float) $detailSiswa->penghasilan_ayah, 0, ',', '.') : $detailSiswa->penghasilan_ayah) : '-' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {{-- Kartu Ibu --}}
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Data Ibu</p>
                            <dl class="mt-2.5 space-y-2 text-xs">
                                <div>
                                    <dt class="text-slate-400">Nama Lengkap</dt>
                                    <dd class="font-bold text-slate-800">{{ $detailSiswa->nama_ibu ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Tempat, Tanggal Lahir</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ $detailSiswa->tempat_lahir_ibu ?: '-' }}{{ $detailSiswa->tanggal_lahir_ibu ? ', ' . Carbon::parse($detailSiswa->tanggal_lahir_ibu)->format('d/m/Y') : '' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Pendidikan / Pekerjaan</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ $detailSiswa->pendidikan_ibu ?: '-' }} / {{ $detailSiswa->pekerjaan_ibu ?: '-' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Penghasilan</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ filled($detailSiswa->penghasilan_ibu) ? 'Rp ' . (is_numeric($detailSiswa->penghasilan_ibu) ? number_format((float) $detailSiswa->penghasilan_ibu, 0, ',', '.') : $detailSiswa->penghasilan_ibu) : '-' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {{-- Kartu Wali --}}
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Data Wali</p>
                            <dl class="mt-2.5 space-y-2 text-xs">
                                <div>
                                    <dt class="text-slate-400">Nama Wali & Hubungan</dt>
                                    <dd class="font-bold text-slate-800">
                                        {{ $detailSiswa->nama_wali ?: '-' }}{{ $detailSiswa->hubungan_wali ? ' (' . $detailSiswa->hubungan_wali . ')' : '' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Pendidikan / Pekerjaan</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ $detailSiswa->pendidikan_wali ?: '-' }} / {{ $detailSiswa->pekerjaan_wali ?: '-' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Penghasilan</dt>
                                    <dd class="font-semibold text-slate-700">
                                        {{ filled($detailSiswa->penghasilan_wali) ? 'Rp ' . (is_numeric($detailSiswa->penghasilan_wali) ? number_format((float) $detailSiswa->penghasilan_wali, 0, ',', '.') : $detailSiswa->penghasilan_wali) : '-' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Kewarganegaraan Ortu</dt>
                                    <dd class="font-semibold text-slate-700">{{ $detailSiswa->kewarganegaraan_orang_tua ?: '-' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-xs">
                        <span class="font-semibold text-slate-400">Alamat Orang Tua / Wali:</span>
                        <span class="ml-1 font-semibold text-slate-700">{{ $detailSiswa->alamat_orang_tua_wali ?: '-' }}</span>
                    </div>
                </div>
            </div>

            {{-- Footer Modal Detail --}}
            <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-brand-100 bg-white px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" wire:click="closeDetail"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Tutup
                </button>

                <button type="button" wire:click="edit({{ $detailSiswa->id }})"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700">
                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                    Edit Data Siswa
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ================= MODAL TAMBAH / EDIT SISWA ================= --}}
    @if ($showModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        wire:key="siswa-form-modal"
        x-data="{ show: false, tab: 'identitas' }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.set('showModal', false)"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="$set('showModal', false)"></div>

        <div class="relative z-10 flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            wire:click.stop>

            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                {{-- Header Modal --}}
                <div class="flex shrink-0 items-center justify-between gap-3 bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-brand-700 shadow-md">
                            <i class="fa-solid {{ $isEdit ? 'fa-user-pen' : 'fa-user-plus' }}"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">
                                {{ $isEdit ? 'Perbarui Data Induk' : 'Data Induk Siswa Baru' }}
                            </p>
                            <h2 class="truncate text-lg font-extrabold sm:text-xl">
                                {{ $isEdit ? 'Edit Data Siswa' : 'Tambah Siswa' }}
                            </h2>
                        </div>
                    </div>

                    <button type="button" wire:click="$set('showModal', false)" aria-label="Tutup"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                {{-- Navigasi Tab Form --}}
                <div class="flex shrink-0 gap-1 overflow-x-auto border-b border-brand-100 bg-brand-50/50 px-6 py-2.5 text-xs font-bold">
                    <button type="button" @click="tab = 'identitas'"
                        :class="tab === 'identitas' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white'"
                        class="shrink-0 rounded-xl px-3.5 py-2 transition">
                        1. Identitas & Kontak
                    </button>
                    <button type="button" @click="tab = 'kesehatan'"
                        :class="tab === 'kesehatan' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white'"
                        class="shrink-0 rounded-xl px-3.5 py-2 transition">
                        2. Kesehatan & Sekolah
                    </button>
                    <button type="button" @click="tab = 'ortu'"
                        :class="tab === 'ortu' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white'"
                        class="shrink-0 rounded-xl px-3.5 py-2 transition">
                        3. Data Orang Tua
                    </button>
                    <button type="button" @click="tab = 'wali'"
                        :class="tab === 'wali' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-white'"
                        class="shrink-0 rounded-xl px-3.5 py-2 transition">
                        4. Data Wali & Keluarga
                    </button>
                </div>

                {{-- Alert Ringkasan Error Validasi --}}
                @if ($errors->any())
                <div class="mx-6 mt-4 flex items-center gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700">
                    <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                    <span>Periksa kembali isian formulir: {{ $errors->first() }}</span>
                </div>
                @endif

                {{-- Body Form --}}
                <div class="space-y-6 overflow-y-auto p-6">

                    {{-- TAB 1: IDENTITAS & KONTAK --}}
                    <div x-show="tab === 'identitas'" class="space-y-6">
                        <div class="space-y-4">
                            {{-- Pilihan Akun User --}}
                            <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Akun User Login Siswa <span class="font-normal normal-case text-slate-400">(Opsional)</span>
                                </label>
                                <select wire:model.live="user_id"
                                    class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                                           focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    <option value="">-- Tanpa akun user / Hubungkan nanti --</option>
                                    @foreach ($availableUsers as $userOption)
                                    <option value="{{ $userOption->id }}">
                                        {{ $userOption->name }} ({{ $userOption->email }})
                                    </option>
                                    @endforeach
                                </select>
                                <p class="mt-1.5 text-[11px] text-slate-500">
                                    Menampilkan akun dengan role <strong>siswa/murid</strong> di sekolah ini yang belum terhubung ke data siswa lain.
                                </p>
                                @error('user_id')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-id-card"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Identitas Utama Siswa</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="sm:col-span-3">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                        Nama Lengkap <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" wire:model="nama_lengkap"
                                        placeholder="Masukkan nama lengkap siswa..."
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                                                   placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    @error('nama_lengkap')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">NIS</label>
                                    <input type="text" wire:model="nis" placeholder="Nomor Induk Siswa"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">NISN</label>
                                    <input type="text" wire:model="nisn" placeholder="Nomor Induk Siswa Nasional"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">NIK</label>
                                    <input type="text" wire:model="nik" placeholder="16 digit NIK"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Jenis Kelamin</label>
                                    <select wire:model="jenis_kelamin"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                        <option value="">Pilih jenis kelamin</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tempat Lahir</label>
                                    <input type="text" wire:model="tempat_lahir" placeholder="Kota / Kabupaten"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tanggal Lahir</label>
                                    <input type="date" wire:model="tanggal_lahir"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    @error('tanggal_lahir')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Agama</label>
                                    <input type="text" wire:model="agama" placeholder="Islam / Kristen / dll"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Kewarganegaraan</label>
                                    <input type="text" wire:model="kewarganegaraan" placeholder="Indonesia"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Anak Ke-</label>
                                    <input type="number" wire:model="anak_ke" min="1" placeholder="1"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Status Orang Tua</label>
                                    <input type="text" wire:model="status_orang_tua" placeholder="Kandung / Yatim / Piatu"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Bakat & Hobi</label>
                                    <input type="text" wire:model="bakat_hobi" placeholder="Contoh: Olahraga, Seni Musik, Membaca"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-location-dot"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Alamat & Kontak Siswa</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">No. HP Siswa</label>
                                    <input type="text" wire:model="no_hp" placeholder="08xxxxxxxxxx"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">No. Telepon Rumah</label>
                                    <input type="text" wire:model="no_telepon" placeholder="021xxxxxxx"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Email Siswa</label>
                                    <input type="email" wire:model="email" placeholder="siswa@email.com"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    @error('email')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Status Tempat Tinggal</label>
                                    <input type="text" wire:model="status_tempat_tinggal" placeholder="Bersama Orang Tua / Wali / Kos"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Jarak Rumah ke Sekolah</label>
                                    <input type="text" wire:model="jarak_rumah" placeholder="Contoh: 2 km"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Alamat Lengkap</label>
                                    <textarea wire:model="alamat" rows="2" placeholder="Masukkan alamat tempat tinggal siswa..."
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: KESEHATAN & SEKOLAH --}}
                    <div x-show="tab === 'kesehatan'" x-cloak class="space-y-6">
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-heart-pulse"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Data Kesehatan</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tinggi Badan (cm)</label>
                                    <input type="number" step="0.01" wire:model="tinggi_badan" placeholder="Contoh: 155"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Berat Badan (kg)</label>
                                    <input type="number" step="0.01" wire:model="berat_badan" placeholder="Contoh: 45"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Golongan Darah</label>
                                    <select wire:model="golongan_darah"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                        <option value="">Pilih golongan darah</option>
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="AB">AB</option>
                                        <option value="O">O</option>
                                        <option value="-">Belum diketahui</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-school"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Riwayat Sekolah Sebelumnya</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Asal Sekolah</label>
                                    <input type="text" wire:model="asal_sekolah" placeholder="Nama sekolah sebelumnya"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Nomor Ijazah</label>
                                    <input type="text" wire:model="nomor_ijazah" placeholder="Nomor seri ijazah"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tanggal Ijazah</label>
                                    <input type="date" wire:model="tanggal_ijazah"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Jumlah Nilai SKHUN</label>
                                    <input type="number" step="0.01" wire:model="jumlah_skhun" placeholder="Contoh: 265.50"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Status Akademik</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tahun Masuk</label>
                                    <input type="number" wire:model="tahun_masuk"
                                        min="1900" max="{{ date('Y') + 1 }}"
                                        placeholder="{{ date('Y') }}"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 font-mono text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                        Status Siswa <span class="text-red-500">*</span>
                                    </label>
                                    <select wire:model="status"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                        <option value="aktif">Aktif</option>
                                        <option value="lulus">Lulus</option>
                                        <option value="pindah">Pindah</option>
                                        <option value="keluar">Keluar</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 3: DATA ORANG TUA (AYAH & IBU) --}}
                    <div x-show="tab === 'ortu'" x-cloak class="space-y-6">
                        {{-- Ayah --}}
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-user-tie"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Data Ayah Kandung</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="sm:col-span-3">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Nama Lengkap Ayah</label>
                                    <input type="text" wire:model="nama_ayah" placeholder="Nama lengkap ayah"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tempat Lahir Ayah</label>
                                    <input type="text" wire:model="tempat_lahir_ayah" placeholder="Kota kelahiran"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tanggal Lahir Ayah</label>
                                    <input type="date" wire:model="tanggal_lahir_ayah"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Pendidikan Ayah</label>
                                    <input type="text" wire:model="pendidikan_ayah" placeholder="SMA / S1 / dll"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Pekerjaan Ayah</label>
                                    <input type="text" wire:model="pekerjaan_ayah" placeholder="Wiraswasta / PNS / Karyawan"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Penghasilan Ayah (Rp)</label>
                                    <input type="text" wire:model="penghasilan_ayah" min="0" placeholder="3000000"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>
                            </div>
                        </div>

                        {{-- Ibu --}}
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-person-dress"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Data Ibu Kandung</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="sm:col-span-3">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Nama Lengkap Ibu</label>
                                    <input type="text" wire:model="nama_ibu" placeholder="Nama lengkap ibu"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tempat Lahir Ibu</label>
                                    <input type="text" wire:model="tempat_lahir_ibu" placeholder="Kota kelahiran"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Tanggal Lahir Ibu</label>
                                    <input type="date" wire:model="tanggal_lahir_ibu"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Pendidikan Ibu</label>
                                    <input type="text" wire:model="pendidikan_ibu" placeholder="SMA / S1 / dll"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Pekerjaan Ibu</label>
                                    <input type="text" wire:model="pekerjaan_ibu" placeholder="Ibu Rumah Tangga / Guru / dll"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Penghasilan Ibu (Rp)</label>
                                    <input type="text" wire:model="penghasilan_ibu" min="0" placeholder="0"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 4: DATA WALI & KONTAK KELUARGA --}}
                    <div x-show="tab === 'wali'" x-cloak class="space-y-6">
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-people-roof"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Data Wali (Opsional)</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Nama Lengkap Wali</label>
                                    <input type="text" wire:model="nama_wali" placeholder="Nama lengkap wali"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Hubungan dengan Siswa</label>
                                    <input type="text" wire:model="hubungan_wali" placeholder="Paman / Bibi / Kakak / Kakek"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Pendidikan Wali</label>
                                    <input type="text" wire:model="pendidikan_wali" placeholder="SMA / S1 / dll"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Pekerjaan Wali</label>
                                    <input type="text" wire:model="pekerjaan_wali" placeholder="Pekerjaan wali"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Penghasilan Wali (Rp)</label>
                                    <input type="text" wire:model="penghasilan_wali" min="0" placeholder="0"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-brand-100 pb-2">
                                <span class="grid h-6 w-6 place-items-center rounded-lg bg-brand-100 text-xs text-brand-700">
                                    <i class="fa-solid fa-phone-volume"></i>
                                </span>
                                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Kontak & Alamat Orang Tua / Wali</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Nomor HP Orang Tua / Wali</label>
                                    <input type="text" wire:model="no_hp_orang_tua" placeholder="08xxxxxxxxxx"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Kewarganegaraan Orang Tua</label>
                                    <input type="text" wire:model="kewarganegaraan_orang_tua" placeholder="Indonesia"
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">Alamat Orang Tua / Wali</label>
                                    <textarea wire:model="alamat_orang_tua_wali" rows="2" placeholder="Masukkan alamat lengkap orang tua/wali..."
                                        class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Footer Modal --}}
                <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-brand-100 bg-white px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="$set('showModal', false)"
                        class="rounded-xl border border-brand-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-brand-50">
                        Batal
                    </button>

                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk text-xs"></i>
                            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Siswa' }}
                        </span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ================= MODAL KONFIRMASI HAPUS SATU SISWA ================= --}}
    @if ($showDeleteModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.set('showDeleteModal', false)"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="$set('showDeleteModal', false)"></div>

        <div class="relative z-10 flex w-full max-w-md flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            wire:click.stop>

            <div class="flex items-center justify-between gap-3 bg-gradient-to-br from-red-500 to-red-600 px-6 py-5 text-white">
                <div class="flex items-center gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-red-600 shadow-md">
                        <i class="fa-solid fa-trash-can"></i>
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-white/80">Konfirmasi Hapus</p>
                        <h2 class="text-lg font-extrabold">Hapus Data Siswa?</h2>
                    </div>
                </div>

                <button type="button" wire:click="$set('showDeleteModal', false)" aria-label="Tutup"
                    class="grid h-9 w-9 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-3 p-6">
                <p class="text-sm leading-relaxed text-slate-600">
                    Apakah Anda yakin ingin menghapus data siswa ini dari sistem?
                </p>
                <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                    <i class="fa-solid fa-circle-info mt-0.5 text-amber-500"></i>
                    <p>Siswa yang sudah memiliki riwayat akademik (absensi, nilai, ujian, atau rapor) <strong>tidak dapat dihapus</strong>.</p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" wire:click="$set('showDeleteModal', false)"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </button>

                <button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-red-500/20 transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                    <span wire:loading.remove wire:target="delete" class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                        Ya, Hapus
                    </span>
                    <span wire:loading wire:target="delete" class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                        Menghapus...
                    </span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ================= MODAL KONFIRMASI HAPUS MASSAL ================= --}}
    @if ($showBulkDeleteModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.set('showBulkDeleteModal', false)"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="$set('showBulkDeleteModal', false)"></div>

        <div class="relative z-10 flex w-full max-w-md flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            wire:click.stop>

            <div class="flex items-center justify-between gap-3 bg-gradient-to-br from-red-500 to-red-600 px-6 py-5 text-white">
                <div class="flex items-center gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-red-600 shadow-md">
                        <i class="fa-solid fa-trash-can"></i>
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-white/80">Konfirmasi Hapus Massal</p>
                        <h2 class="text-lg font-extrabold">Hapus {{ $jumlahTerpilih }} Siswa Terpilih?</h2>
                    </div>
                </div>

                <button type="button" wire:click="$set('showBulkDeleteModal', false)" aria-label="Tutup"
                    class="grid h-9 w-9 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-3 p-6">
                <p class="text-sm leading-relaxed text-slate-600">
                    Apakah Anda yakin ingin menghapus semua data siswa yang dipilih?
                </p>
                <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                    <i class="fa-solid fa-circle-info mt-0.5 text-amber-500"></i>
                    <p>Siswa yang sudah memiliki riwayat akademik akan <strong>otomatis dilewati</strong>.</p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" wire:click="$set('showBulkDeleteModal', false)"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </button>

                <button type="button" wire:click="deleteSelected" wire:loading.attr="disabled" wire:target="deleteSelected"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-red-500/20 transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                    <span wire:loading.remove wire:target="deleteSelected" class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                        Ya, Hapus Terpilih
                    </span>
                    <span wire:loading wire:target="deleteSelected" class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                        Menghapus...
                    </span>
                </button>
            </div>
        </div>
    </div>
    @endif
    {{-- ================= MODAL IMPORT EXCEL (MAPPING KOLOM) ================= --}}
    @if ($showImportModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        wire:key="siswa-import-modal"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.closeImportModal()"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="closeImportModal"></div>

        <div class="relative z-10 flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            wire:click.stop>

            <form wire:submit="importExcel" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                {{-- Header Modal --}}
                <div class="flex shrink-0 items-center justify-between gap-3 bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-brand-700 shadow-md">
                            <i class="fa-solid fa-file-import"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">
                                Unggah & Petakan Kolom
                            </p>
                            <h2 class="truncate text-lg font-extrabold sm:text-xl">
                                Import Data Siswa dari Excel
                            </h2>
                        </div>
                    </div>

                    <button type="button" wire:click="closeImportModal" aria-label="Tutup"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                {{-- Body Modal --}}
                <div class="space-y-6 overflow-y-auto p-6">
                    {{-- Langkah 1: Pilih File & Pengaturan Dasar --}}
                    <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 sm:p-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    1. Pilih File Excel (.xlsx, .xls, .csv) <span class="text-red-500">*</span>
                                </label>
                                <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv"
                                    class="block w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-700 hover:file:bg-brand-200">
                                <div wire:loading wire:target="importFile, headerRow" class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-medium text-brand-600">
                                    <i class="fa-solid fa-circle-notch fa-spin"></i>
                                    Membaca struktur kolom Excel...
                                </div>
                                @error('importFile')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Baris Header
                                </label>
                                <input type="number" min="1" max="30" wire:model.live="headerRow"
                                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                <p class="mt-1 text-[10px] text-slate-500">Baris judul kolom</p>
                            </div>

                            <div class="sm:col-span-4">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Jika NISN / NIS Sudah Ada
                                </label>
                                <select wire:model="duplicateMode"
                                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    <option value="skip">Lewati (Jangan timpa)</option>
                                    <option value="update">Perbarui data yang ada</option>
                                    <option value="create">Tetap tambah sebagai baru</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Langkah 2: Dropdown Mapping Per Field Siswa --}}
                    @if (count($excelHeaders) > 0)
                    <div class="space-y-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-800">
                                    2. Pilih Kolom Excel untuk Setiap Data Siswa
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Terdeteksi <strong>{{ count($excelRows) }} baris data</strong> dan <strong>{{ count($excelHeaders) }} kolom</strong>. Pilih kolom Excel yang sesuai untuk masing-masing data siswa.
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="autoDetectMapping"
                                    class="rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-700 transition hover:bg-brand-100">
                                    <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Deteksi Otomatis
                                </button>
                                <button type="button" wire:click="clearMapping"
                                    class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                    Reset Pilihan
                                </button>
                            </div>
                        </div>

                        @error('columnMapping.nama_lengkap')
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-700">
                            <i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $message }}
                        </div>
                        @enderror

                        <div class="space-y-5">
                            @foreach ($importFieldGroups as $groupTitle => $fields)
                            <div class="overflow-hidden rounded-2xl border border-slate-200">
                                <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5">
                                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                                        {{ $groupTitle }}
                                    </h4>
                                </div>

                                <div class="divide-y divide-slate-100 bg-white">
                                    @foreach ($fields as $dbField => $meta)
                                    <div class="grid grid-cols-1 items-center gap-2 px-4 py-2.5 sm:grid-cols-12 sm:gap-4">
                                        <label class="text-xs font-semibold text-slate-700 sm:col-span-5">
                                            {{ $meta['label'] }}
                                            @if ($meta['required'])
                                            <span class="text-red-500">*</span>
                                            @endif
                                        </label>

                                        <div class="sm:col-span-7">
                                            <select wire:model="columnMapping.{{ $dbField }}"
                                                class="w-full rounded-xl border {{ ($columnMapping[$dbField] ?? '') !== '' ? 'border-emerald-300 bg-emerald-50/40 font-semibold text-slate-800' : 'border-slate-200 bg-white text-slate-500' }} px-3 py-2 text-xs outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                                <option value="">-- Abaikan / Tidak diimpor --</option>
                                                @foreach ($excelHeaders as $header)
                                                <option value="{{ $header['index'] }}">
                                                    {{ $header['label'] }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endforeach
                            {{-- Langkah 3: Pencocokan Akun User Per Baris --}}
                            @php
                            $namaColIdx = $columnMapping['nama_lengkap'] ?? '';
                            $nisColIdx = $columnMapping['nis'] ?? '';
                            $nisnColIdx = $columnMapping['nisn'] ?? '';
                            $jumlahCocok = collect($rowUserMapping)->filter(fn ($v) => $v !== '' && $v !== null)->count();
                            @endphp

                            <div class="overflow-hidden rounded-2xl border border-brand-200">
                                <div class="flex flex-col gap-2 border-b border-brand-200 bg-brand-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">
                                            3. Pencocokan Akun User Login Per Siswa ({{ $jumlahCocok }} / {{ count($excelRows) }} Terhubung)
                                        </h4>
                                        <p class="text-[11px] text-slate-600">
                                            Sistem otomatis mencocokkan berdasarkan email, NISN, atau nama. Anda tetap bisa memilih atau mengubah akun per baris di bawah ini.
                                        </p>
                                    </div>

                                    <button type="button" wire:click="autoMatchRowUsers"
                                        class="shrink-0 self-start rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-bold text-brand-700 transition hover:bg-brand-100 sm:self-auto">
                                        <i class="fa-solid fa-rotate mr-1"></i> Cocokkan Ulang
                                    </button>
                                </div>

                                <div class="max-h-72 overflow-y-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead class="sticky top-0 bg-slate-100 text-[11px] font-bold uppercase text-slate-600">
                                            <tr>
                                                <th class="w-12 px-4 py-2.5">No</th>
                                                <th class="px-4 py-2.5">Data Siswa (Excel)</th>
                                                <th class="px-4 py-2.5">NIS / NISN</th>
                                                <th class="px-4 py-2.5">Akun User Login Terhubung</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 bg-white">
                                            @foreach ($excelRows as $rowIndex => $row)
                                            @php
                                            $previewNama = $namaColIdx !== '' ? ($row[(int) $namaColIdx] ?? '-') : '(Pilih kolom Nama Lengkap)';
                                            $previewNis = $nisColIdx !== '' ? ($row[(int) $nisColIdx] ?? '-') : '-';
                                            $previewNisn = $nisnColIdx !== '' ? ($row[(int) $nisnColIdx] ?? '-') : '-';
                                            $selectedUid = $rowUserMapping[$rowIndex] ?? '';
                                            @endphp
                                            <tr class="{{ $selectedUid !== '' ? 'bg-emerald-50/30' : '' }}">
                                                <td class="px-4 py-2 font-mono text-slate-400">{{ $rowIndex + 1 }}</td>
                                                <td class="px-4 py-2 font-bold text-slate-800">{{ $previewNama }}</td>
                                                <td class="px-4 py-2 font-mono text-slate-500">{{ $previewNis }} / {{ $previewNisn }}</td>
                                                <td class="px-4 py-2">
                                                    <select wire:model="rowUserMapping.{{ $rowIndex }}"
                                                        class="w-full rounded-lg border {{ $selectedUid !== '' ? 'border-emerald-300 bg-emerald-50/50 font-semibold text-emerald-900' : 'border-slate-200 bg-white text-slate-500' }} px-2.5 py-1.5 text-xs outline-none focus:border-brand-400">
                                                        <option value="">-- Belum dihubungkan ke akun --</option>
                                                        @foreach ($availableUsers as $userOption)
                                                        <option value="{{ $userOption->id }}">
                                                            {{ $userOption->name }} ({{ $userOption->email }})
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-10 text-center">
                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-brand-100 text-lg text-brand-600">
                            <i class="fa-solid fa-table-columns"></i>
                        </span>
                        <p class="mt-3 text-sm font-bold text-slate-700">Belum ada file Excel dipilih</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Unggah file Excel terlebih dahulu untuk memunculkan dropdown pilihan kolom per data siswa.
                        </p>
                    </div>
                    @endif
                </div>

                {{-- Footer Modal --}}
                <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-brand-100 bg-white px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeImportModal"
                        class="rounded-xl border border-brand-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-brand-50">
                        Batal
                    </button>

                    <button type="submit"
                        @disabled(count($excelRows)===0)
                        wire:loading.attr="disabled"
                        wire:target="importExcel, importFile"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <span wire:loading.remove wire:target="importExcel" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-file-import text-xs"></i>
                            Import {{ count($excelRows) > 0 ? count($excelRows) . ' Data Siswa' : 'Data' }}
                        </span>
                        <span wire:loading wire:target="importExcel" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                            Mengimpor data...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>