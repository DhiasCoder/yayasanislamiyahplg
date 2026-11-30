@php
$sekolahAdminId = auth()->user()?->userRoles()
->whereHas('role', fn ($q) => $q->where('nama_role', 'admin'))
->value('sekolah_id');

$gayaRole = [
'guru' => ['bg-sky-100 text-sky-700', 'Guru'],
'siswa' => ['bg-brand-100 text-brand-700', 'Siswa'],
];

$badgeRole = fn ($r) => $gayaRole[$r] ?? ['bg-slate-100 text-slate-600', $r ? ucfirst((string) $r) : '-'];
@endphp

{{-- Livewire: elemen root harus satu --}}
<div class="space-y-6">

    {{-- ================= HEADER ================= --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 p-6 text-white shadow-lg shadow-brand-500/20 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold sm:text-3xl">Akun dan Role Pengguna</h1>
                <p class="mt-2 max-w-md text-sm text-brand-50">
                    Kelola akun akses Guru dan Siswa di sekolah Anda.
                </p>

                <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-xs font-medium backdrop-blur">
                    <i class="fa-solid fa-users-gear"></i>
                    {{ $totalPengguna }} akun terdaftar
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
                <button type="button" wire:click="openImportModal"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-white/30 bg-white/15 px-4 py-3 text-sm font-bold text-white backdrop-blur transition hover:bg-white/25 active:scale-[0.99]">
                    <i class="fa-solid fa-file-import text-xs"></i>
                    Import Excel
                </button>

                <button type="button" wire:click="create"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-md transition hover:bg-brand-50 active:scale-[0.99]">
                    <i class="fa-solid fa-plus text-xs"></i>
                    Tambah Akun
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

    {{-- ================= STATISTIK AKUN ================= --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="flex items-center gap-4 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg text-brand-600">
                <i class="fa-solid fa-users"></i>
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Akun</p>
                <p class="mt-0.5 text-2xl font-extrabold text-slate-800">{{ $totalPengguna }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-sky-100 text-lg text-sky-600">
                <i class="fa-solid fa-chalkboard-user"></i>
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Akun Guru</p>
                <p class="mt-0.5 text-2xl font-extrabold text-sky-600">{{ $totalGuru }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg text-brand-600">
                <i class="fa-solid fa-user-graduate"></i>
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Akun Siswa</p>
                <p class="mt-0.5 text-2xl font-extrabold text-brand-600">{{ $totalSiswa }}</p>
            </div>
        </div>
    </div>

    {{-- ================= FILTER PENCARIAN ================= --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm sm:p-5">
        <div class="relative sm:max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-sm text-brand-400"></i>

            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama atau email pengguna..."
                class="w-full rounded-xl border border-brand-100 bg-brand-50/50 py-3 pl-11 pr-11 text-sm outline-none transition
                       placeholder:text-slate-400 focus:border-brand-300 focus:bg-white focus:ring-2 focus:ring-brand-200">

            <i wire:loading wire:target="search"
                class="fa-solid fa-circle-notch fa-spin absolute right-4 top-1/2 -translate-y-1/2 text-sm text-brand-500"></i>
        </div>
    </div>

    {{-- ================= TABEL PENGGUNA ================= --}}
    <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="px-4 py-3.5">No</th>
                        <th class="px-4 py-3.5">Nama Pengguna</th>
                        <th class="px-4 py-3.5">Email</th>
                        <th class="px-4 py-3.5">Role</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($penggunas as $pengguna)
                    @php
                    $rolePengguna = $pengguna->userRoles
                    ->first(fn ($item) => (int) $item->sekolah_id === (int) $sekolahAdminId)
                    ?->role?->nama_role;

                    [$kelasRole, $labelRole] = $badgeRole($rolePengguna);
                    @endphp

                    <tr wire:key="pengguna-{{ $pengguna->id }}" class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-4 py-4 text-slate-400">
                            {{ $penggunas->firstItem() + $loop->index }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-4">
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-extrabold text-brand-700">
                                    {{ strtoupper(mb_substr($pengguna->name, 0, 1)) }}
                                </span>
                                <span class="font-semibold text-slate-800">{{ $pengguna->name }}</span>
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                            {{ $pengguna->email }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-4">
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $kelasRole }}">
                                {{ $labelRole }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-4 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" wire:click="edit({{ $pengguna->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                    <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                                    Edit
                                </button>

                                <button type="button" wire:click="confirmDelete({{ $pengguna->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-16 text-center">
                            <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                                <i class="fa-solid fa-users-slash"></i>
                            </span>
                            <p class="mt-4 font-bold text-brand-900">Belum ada akun pengguna</p>
                            <p class="mt-1 text-sm text-slate-500">Klik tombol "Tambah Akun" untuk membuat akun guru atau siswa.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $penggunas->links() }}</div>

    {{-- ================= MODAL TAMBAH / EDIT AKUN ================= --}}
    @if ($showModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-data="{ show: false, showPass: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.set('showModal', false)"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="$set('showModal', false)"></div>

        <div class="relative z-10 flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">

            <form wire:submit="save" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                {{-- Header Modal --}}
                <div class="flex shrink-0 items-center justify-between gap-3 bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-brand-700 shadow-md">
                            <i class="fa-solid {{ $isEdit ? 'fa-user-pen' : 'fa-user-plus' }}"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">
                                {{ $isEdit ? 'Perbarui Kredensial' : 'Registrasi Akun Baru' }}
                            </p>
                            <h2 class="truncate text-lg font-extrabold sm:text-xl">
                                {{ $isEdit ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna' }}
                            </h2>
                        </div>
                    </div>

                    <button type="button" wire:click="$set('showModal', false)" aria-label="Tutup"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                {{-- Body Form --}}
                <div class="space-y-4 overflow-y-auto p-6">
                    @error('form')
                    <div class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-medium text-red-700">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 text-red-500"></i>
                        <p>{{ $message }}</p>
                    </div>
                    @enderror

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="name"
                            required
                            placeholder="Masukkan nama lengkap"
                            class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                                   placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                        @error('name')
                        <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-600">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="email"
                            wire:model="email"
                            required
                            placeholder="nama@email.com"
                            class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                                   placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                        @error('email')
                        <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-600">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                            Password
                            @unless ($isEdit)
                            <span class="text-red-500">*</span>
                            @else
                            <span class="font-normal normal-case tracking-normal text-slate-400">
                                (kosongkan jika tidak diubah)
                            </span>
                            @endunless
                        </label>
                        <div class="relative">
                            <input
                                :type="showPass ? 'text' : 'password'"
                                wire:model="password"
                                @required(!$isEdit)
                                autocomplete="new-password"
                                placeholder="{{ $isEdit ? 'Password baru (opsional)' : 'Minimal 8 karakter' }}"
                                class="w-full rounded-xl border border-brand-200 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-700 outline-none transition
                                       placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">

                            <button type="button" @click="showPass = !showPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 transition hover:text-brand-600"
                                aria-label="Tampilkan atau sembunyikan password">
                                <i class="fa-solid text-xs" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('password')
                        <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-600">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                            Role <span class="text-red-500">*</span>
                        </label>
                        <select
                            wire:model="role_id"
                            required
                            class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                                   focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                            <option value="">Pilih role</option>
                            @foreach ($roles as $role)
                            <option value="{{ $role->id }}">
                                {{ ucfirst($role->nama_role) }}
                            </option>
                            @endforeach
                        </select>
                        @error('role_id')
                        <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-600">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </p>
                        @enderror
                    </div>

                    <div class="flex items-start gap-2.5 rounded-xl border border-brand-100 bg-brand-50/60 p-3 text-xs text-slate-600">
                        <i class="fa-solid fa-circle-info mt-0.5 text-brand-500"></i>
                        <p>Akun baru akan otomatis terhubung ke sekolah Admin yang sedang login.</p>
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
                            {{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun' }}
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

    {{-- ================= MODAL KONFIRMASI HAPUS AKUN ================= --}}
    @if ($showDeleteModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.set('showDeleteModal', false)"
        role="dialog" aria-modal="true">

        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity duration-200"
            :class="show ? 'opacity-100' : 'opacity-0'"
            wire:click="$set('showDeleteModal', false)"></div>

        <div class="relative z-10 flex w-full max-w-md flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition duration-200 sm:rounded-3xl"
            :class="show ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">

            <div class="flex items-center justify-between gap-3 bg-gradient-to-br from-red-500 to-red-600 px-6 py-5 text-white">
                <div class="flex items-center gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-lg font-extrabold text-red-600 shadow-md">
                        <i class="fa-solid fa-trash-can"></i>
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-white/80">Konfirmasi Hapus</p>
                        <h2 class="text-lg font-extrabold">Hapus Akun Pengguna</h2>
                    </div>
                </div>

                <button type="button" wire:click="$set('showDeleteModal', false)" aria-label="Tutup"
                    class="grid h-9 w-9 place-items-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-3 p-6">
                <p class="text-sm leading-relaxed text-slate-600">
                    Apakah Anda yakin ingin menghapus akun pengguna ini?
                </p>
                <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                    <i class="fa-solid fa-circle-info mt-0.5 text-amber-500"></i>
                    <p>Akun yang masih terhubung dengan profil <strong>Guru</strong> atau <strong>Siswa</strong> tidak dapat dihapus dari menu ini.</p>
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
                        Ya, Hapus Akun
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
    {{-- ================= MODAL IMPORT AKUN PENGGUNA (EXCEL) ================= --}}
    @if ($showImportModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        wire:key="pengguna-import-modal"
        x-data="{ show: false, showDefaultPass: false }" x-init="$nextTick(() => show = true)"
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
                                Buat Akun Massal dari Email
                            </p>
                            <h2 class="truncate text-lg font-extrabold sm:text-xl">
                                Import Akun Pengguna (Excel)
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
                    {{-- Langkah 1: Unggah File & Pengaturan Bawaan --}}
                    <div class="space-y-4 rounded-2xl border border-brand-200 bg-brand-50/40 p-4 sm:p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-brand-700">
                                1. Unggah File & Pengaturan Bawaan
                            </span>

                            <button type="button" wire:click="downloadTemplate"
                                class="inline-flex items-center gap-1.5 self-start rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-bold text-brand-700 transition hover:bg-brand-100 sm:self-auto">
                                <i class="fa-solid fa-download text-[11px]"></i>
                                Download Template Excel
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    File Excel (.xlsx, .xls, .csv) <span class="text-red-500">*</span>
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
                            </div>

                            <div class="sm:col-span-4">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Jika Email Sudah Ada
                                </label>
                                <select wire:model.live="duplicateMode"
                                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    <option value="skip">Lewati (Jangan timpa)</option>
                                    <option value="update">Perbarui nama & password</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 border-t border-brand-200/70 pt-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Role Bawaan (Jika Kolom Role Kosong)
                                </label>
                                <select wire:model.live="defaultRoleId"
                                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    <option value="">-- Wajib dari kolom Excel --</option>
                                    @foreach ($roles as $role)
                                    <option value="{{ $role->id }}">{{ ucfirst($role->nama_role) }}</option>
                                    @endforeach
                                </select>
                                @error('defaultRoleId')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-700">
                                    Password Bawaan (Jika Kolom Password Kosong)
                                </label>
                                <div class="relative">
                                    <input :type="showDefaultPass ? 'text' : 'password'"
                                        wire:model.live.debounce.300ms="defaultPassword"
                                        placeholder="Minimal 8 karakter (contoh: siswa12345)"
                                        class="w-full rounded-xl border border-brand-200 bg-white py-2 pl-3 pr-10 text-sm text-slate-700 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                    <button type="button" @click="showDefaultPass = !showDefaultPass"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-brand-600">
                                        <i class="fa-solid text-xs" :class="showDefaultPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                @error('defaultPassword')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Langkah 2: Dropdown Mapping Kolom --}}
                    @if (count($excelHeaders) > 0)
                    <div class="space-y-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-800">
                                    2. Pilih Kolom Excel untuk Setiap Data Akun
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Terdeteksi <strong>{{ count($excelRows) }} baris data</strong> dan <strong>{{ count($excelHeaders) }} kolom</strong>.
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

                        @if ($errors->has('columnMapping.name') || $errors->has('columnMapping.email'))
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-700">
                            <i class="fa-solid fa-circle-exclamation mr-1"></i>
                            Kolom <strong>Nama Lengkap</strong> dan <strong>Email Login</strong> wajib dipilih.
                        </div>
                        @endif

                        <div class="overflow-hidden rounded-2xl border border-slate-200">
                            <div class="divide-y divide-slate-100 bg-white">
                                @foreach ($importFields as $field => $meta)
                                <div class="grid grid-cols-1 items-center gap-2 px-4 py-3 sm:grid-cols-12 sm:gap-4">
                                    <label class="text-xs font-semibold text-slate-700 sm:col-span-5">
                                        {{ $meta['label'] }}
                                        @if ($meta['required'])
                                        <span class="text-red-500">*</span>
                                        @endif
                                    </label>

                                    <div class="sm:col-span-7">
                                        <select wire:model.live="columnMapping.{{ $field }}"
                                            class="w-full rounded-xl border {{ ($columnMapping[$field] ?? '') !== '' ? 'border-emerald-300 bg-emerald-50/40 font-semibold text-slate-800' : 'border-slate-200 bg-white text-slate-500' }} px-3 py-2 text-xs outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                                            <option value="">-- Abaikan / Gunakan Bawaan --</option>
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
                    </div>

                    {{-- Langkah 3: Preview Hasil Pemetaan --}}
                    @php
                    $readyCount = collect($importPreview)->whereIn('status', ['ready', 'exists'])->filter(fn ($i) => $i['status'] === 'ready' || $duplicateMode === 'update')->count();
                    @endphp

                    <div class="overflow-hidden rounded-2xl border border-brand-200">
                        <div class="flex items-center justify-between border-b border-brand-200 bg-brand-50/70 px-4 py-3">
                            <div>
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">
                                    3. Pratinjau Akun yang Akan Diproses ({{ $readyCount }} / {{ count($importPreview) }} Siap)
                                </h4>
                                <p class="text-[11px] text-slate-600">
                                    Pastikan email, role, dan status setiap baris sudah sesuai sebelum mengimpor.
                                </p>
                            </div>
                        </div>

                        <div class="max-h-64 overflow-y-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="sticky top-0 bg-slate-100 text-[11px] font-bold uppercase text-slate-600">
                                    <tr>
                                        <th class="w-10 px-3 py-2.5">No</th>
                                        <th class="px-3 py-2.5">Nama</th>
                                        <th class="px-3 py-2.5">Email</th>
                                        <th class="px-3 py-2.5">Role</th>
                                        <th class="px-3 py-2.5">Password</th>
                                        <th class="px-3 py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($importPreview as $item)
                                    @php
                                    $statusBadge = match ($item['status']) {
                                    'ready' => 'bg-emerald-100 text-emerald-700',
                                    'exists' => $duplicateMode === 'update' ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-700',
                                    default => 'bg-red-100 text-red-700',
                                    };
                                    $roleBadge = $item['role_raw'] === 'guru'
                                    ? 'bg-sky-100 text-sky-700'
                                    : ($item['role_raw'] === 'siswa' ? 'bg-brand-100 text-brand-700' : 'bg-slate-100 text-slate-600');
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-slate-400">{{ $item['no'] }}</td>
                                        <td class="px-3 py-2 font-semibold text-slate-800">{{ $item['name'] }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $item['email'] }}</td>
                                        <td class="px-3 py-2">
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $roleBadge }}">
                                                {{ $item['role_name'] }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-slate-500">{{ $item['password_source'] }}</td>
                                        <td class="px-3 py-2">
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadge }}">
                                                {{ $item['status_label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-10 text-center">
                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-brand-100 text-lg text-brand-600">
                            <i class="fa-solid fa-users-gear"></i>
                        </span>
                        <p class="mt-3 text-sm font-bold text-slate-700">Belum ada file Excel dipilih</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Unggah file Excel berisi daftar nama & email untuk membuat banyak akun sekaligus.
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
                            Import {{ count($excelRows) > 0 ? count($excelRows) . ' Akun' : 'Akun' }}
                        </span>
                        <span wire:loading wire:target="importExcel" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                            Membuat akun...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>