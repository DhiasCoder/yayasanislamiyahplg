<div class="space-y-5">

    {{-- ================= NOTIFIKASI ================= --}}
    @if (session()->has('success'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
        class="flex items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
        <i class="fa-solid fa-circle-check text-brand-500"></i>
        <span class="flex-1">{{ session('success') }}</span>
        <button type="button" @click="show = false" class="text-brand-400 hover:text-brand-600">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if (session()->has('error'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show"
        class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <i class="fa-solid fa-circle-exclamation text-red-500"></i>
        <span class="flex-1">{{ session('error') }}</span>
        <button type="button" @click="show = false" class="text-red-400 hover:text-red-600">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    {{-- ================= TOOLBAR & FILTER ================= --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm sm:p-5 space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">Buku Induk Nilai Siswa</h2>
                <p class="text-xs text-slate-500">Input nilai manual atau tarik otomatis dari penilaian Tugas &amp; Ujian CBT.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="openSyncModal"
                    class="inline-flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-2.5 text-xs font-bold text-brand-700 transition hover:bg-brand-100 sm:text-sm">
                    <i class="fa-solid fa-cloud-arrow-down text-xs"></i>
                    <span>Tarik Nilai E-Learning</span>
                </button>

                <button type="button" wire:click="openCreate"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700 sm:text-sm">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Input Nilai</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 border-t border-brand-50 pt-4 sm:grid-cols-2 lg:grid-cols-12">
            <div class="relative lg:col-span-4">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-400"></i>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Cari siswa atau mata pelajaran..."
                    class="w-full rounded-xl border border-brand-100 bg-brand-50/50 py-2.5 pl-9 pr-4 text-xs text-slate-700 outline-none focus:border-brand-300 focus:bg-white focus:ring-2 focus:ring-brand-200 sm:text-sm">
            </div>

            <div class="lg:col-span-3">
                <select wire:model.live="filterKelas"
                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <select wire:model.live="filterJenis"
                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisOptions as $j)
                    <option value="{{ $j }}">{{ $j }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <select wire:model.live="filterTahunAjaran"
                    class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                    <option value="">Semua TA</option>
                    @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}">{{ $ta->nama ?? $ta->tahun_ajaran }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-1">
                <button type="button" wire:click="resetFilter"
                    title="Reset Filter"
                    class="inline-flex w-full items-center justify-center rounded-xl border border-brand-200 bg-white py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-brand-50 hover:text-brand-700 sm:text-sm">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- ================= TABEL DESKTOP ================= --}}
    <div class="hidden overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm md:block">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="px-5 py-3.5">No</th>
                        <th class="px-5 py-3.5">Siswa</th>
                        <th class="px-5 py-3.5">Kelas &amp; Mapel</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5 text-center">Nilai</th>
                        <th class="px-5 py-3.5">Tahun Ajaran</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-50">
                    @forelse ($nilais as $item)
                    @php
                    $skor = (float) $item->nilai;
                    $badgeNilai = match (true) {
                    $skor >= 85 => 'bg-brand-100 text-brand-700',
                    $skor >= 75 => 'bg-sky-50 text-sky-700',
                    $skor >= 65 => 'bg-amber-50 text-amber-700',
                    default => 'bg-red-50 text-red-600',
                    };
                    @endphp
                    <tr wire:key="nilai-{{ $item->id }}" class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                            {{ $nilais->firstItem() + $loop->index }}
                        </td>

                        <td class="px-5 py-4">
                            <p class="font-bold text-slate-800">{{ $item->siswa->nama_lengkap ?? '-' }}</p>
                            @if (!empty($item->siswa->nis))
                            <p class="font-mono text-[11px] text-slate-400">NIS: {{ $item->siswa->nis }}</p>
                            @endif
                        </td>

                        <td class="px-5 py-4">
                            <p class="font-semibold text-slate-800">
                                {{ $item->pengajaran->mataPelajaran->nama_mata_pelajaran ?? $item->pengajaran->mataPelajaran->nama ?? '-' }}
                            </p>
                            <span class="mt-0.5 inline-block rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-700">
                                {{ $item->pengajaran->kelas->nama_kelas ?? '-' }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                                {{ $item->jenis_nilai }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-extrabold {{ $badgeNilai }}">
                                {{ number_format($skor, 2) }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">
                            {{ $item->tahunAjaran->nama ?? $item->tahunAjaran->tahun_ajaran ?? '-' }}
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" wire:click="edit({{ $item->id }})"
                                    class="inline-flex items-center gap-1 rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                    <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $item->id }})"
                                    class="inline-flex items-center gap-1 rounded-xl border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                                <i class="fa-solid fa-star-half-stroke"></i>
                            </span>
                            <p class="mt-3 font-bold text-brand-900">Belum ada data nilai</p>
                            <p class="mt-1 text-xs text-slate-500">Gunakan tombol "Input Nilai" atau "Tarik Nilai E-Learning".</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= KARTU MOBILE ================= --}}
    <div class="space-y-3 md:hidden">
        @forelse ($nilais as $item)
        <div wire:key="nilai-mob-{{ $item->id }}" class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-extrabold text-slate-800">{{ $item->siswa->nama_lengkap ?? '-' }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $item->pengajaran->mataPelajaran->nama_mata_pelajaran ?? $item->pengajaran->mataPelajaran->nama ?? '-' }}
                        &bull; {{ $item->pengajaran->kelas->nama_kelas ?? '-' }}
                    </p>
                </div>
                <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-extrabold text-brand-700">
                    {{ number_format((float) $item->nilai, 2) }}
                </span>
            </div>

            <div class="mt-3 flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <span class="font-semibold text-slate-500">{{ $item->jenis_nilai }}</span>
                <div class="flex gap-2">
                    <button type="button" wire:click="edit({{ $item->id }})" class="font-bold text-brand-700">Edit</button>
                    <button type="button" wire:click="confirmDelete({{ $item->id }})" class="font-bold text-red-600">Hapus</button>
                </div>
            </div>
        </div>
        @empty
        <div class="rounded-2xl border border-dashed border-brand-200 bg-white p-10 text-center text-sm text-slate-500">
            Belum ada data nilai.
        </div>
        @endforelse
    </div>

    <div>{{ $nilais->links() }}</div>

    {{-- ================= MODAL INPUT / EDIT NILAI ================= --}}
    @if ($showModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-data="{ show: false }" x-init="$nextTick(() => show = true)"
        x-on:keydown.escape.window="$wire.set('showModal', false)">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('showModal', false)"></div>

        <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" wire:click.stop>
            <form wire:submit="save">
                <div class="flex items-center justify-between bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">Buku Induk Nilai</p>
                        <h3 class="text-lg font-extrabold">{{ $editMode ? 'Edit Nilai Siswa' : 'Input Nilai Baru' }}</h3>
                    </div>
                    <button type="button" wire:click="$set('showModal', false)" class="text-white/80 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Siswa *</label>
                        <select wire:model="siswa_id" class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                            <option value="">-- Pilih Siswa --</option>
                            @foreach ($siswaList as $s)
                            <option value="{{ $s->id }}">{{ $s->nama_lengkap }} {{ $s->nis ? "({$s->nis})" : '' }}</option>
                            @endforeach
                        </select>
                        @error('siswa_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Kelas &amp; Mata Pelajaran *</label>
                        <select wire:model="pengajaran_id" class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                            <option value="">-- Pilih Pengajaran --</option>
                            @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->kelas->nama_kelas ?? '-' }} - {{ $p->mataPelajaran->nama_mata_pelajaran ?? $p->mataPelajaran->nama ?? '-' }}
                            </option>
                            @endforeach
                        </select>
                        @error('pengajaran_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Tahun Ajaran *</label>
                            <select wire:model="tahun_ajaran_id" class="w-full rounded-xl border border-brand-200 px-3 py-2.5 text-sm">
                                <option value="">-- Pilih --</option>
                                @foreach ($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->nama ?? $ta->tahun_ajaran }}</option>
                                @endforeach
                            </select>
                            @error('tahun_ajaran_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Jenis Nilai *</label>
                            <select wire:model="jenis_nilai" class="w-full rounded-xl border border-brand-200 px-3 py-2.5 text-sm">
                                <option value="Tugas">Tugas</option>
                                <option value="UH">UH (Ulangan Harian)</option>
                                <option value="UTS">UTS</option>
                                <option value="UAS">UAS</option>
                                <option value="Ujian">Ujian</option>
                                <option value="Praktik">Praktik</option>
                            </select>
                            @error('jenis_nilai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Nilai (0–100) *</label>
                            <input type="number" step="0.01" min="0" max="100" wire:model="nilai" placeholder="85.00"
                                class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                            @error('nilai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Keterangan</label>
                        <input type="text" wire:model="keterangan" placeholder="Catatan tambahan (opsional)"
                            class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-brand-100 px-6 py-4">
                    <button type="button" wire:click="$set('showModal', false)"
                        class="rounded-xl border border-brand-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-brand-50">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-600 px-5 py-2 text-sm font-bold text-white hover:bg-brand-700">
                        Simpan Nilai
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ================= MODAL SINKRONISASI E-LEARNING ================= --}}
    @if ($showSyncModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-on:keydown.escape.window="$wire.set('showSyncModal', false)">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('showSyncModal', false)"></div>

        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" wire:click.stop>
            <form wire:submit="syncFromElearning">
                <div class="flex items-center justify-between bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">Integrasi E-Learning</p>
                        <h3 class="text-lg font-extrabold">Tarik Nilai ke Buku Induk</h3>
                    </div>
                    <button type="button" wire:click="$set('showSyncModal', false)" class="text-white/80 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <p class="text-xs leading-relaxed text-slate-600">
                        Sistem akan menghitung rata-rata nilai dari <strong>Pengumpulan Tugas</strong> dan/atau <strong>Hasil Ujian CBT</strong> lalu menyimpannya ke tabel <code class="font-mono text-brand-700">nilais</code> agar siap diolah menjadi rapor.
                    </p>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Tahun Ajaran Tujuan *</label>
                        <select wire:model="syncTahunAjaranId" class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                            <option value="">-- Pilih Tahun Ajaran --</option>
                            @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}">{{ $ta->nama ?? $ta->tahun_ajaran }}</option>
                            @endforeach
                        </select>
                        @error('syncTahunAjaranId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Sumber Nilai *</label>
                        <select wire:model="syncSumber" class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                            <option value="semua">Semua (Nilai Tugas &amp; Skor Ujian)</option>
                            <option value="tugas">Hanya Nilai Tugas E-Learning</option>
                            <option value="ujian">Hanya Skor Ujian CBT</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-brand-100 px-6 py-4">
                    <button type="button" wire:click="$set('showSyncModal', false)"
                        class="rounded-xl border border-brand-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-brand-50">
                        Batal
                    </button>
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2 text-sm font-bold text-white hover:bg-brand-700">
                        <i class="fa-solid fa-cloud-arrow-down text-xs"></i>
                        <span>Mulai Sinkronisasi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ================= MODAL KONFIRMASI HAPUS ================= --}}
    @if ($confirmingDelete)
    <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('confirmingDelete', false)"></div>
        <div class="relative z-10 w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
            <h3 class="text-lg font-extrabold text-slate-900">Hapus Data Nilai?</h3>
            <p class="mt-2 text-sm text-slate-600">Data nilai yang dihapus tidak dapat dikembalikan.</p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" wire:click="$set('confirmingDelete', false)"
                    class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600">
                    Batal
                </button>
                <button type="button" wire:click="deleteConfirmed"
                    class="rounded-xl bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>
    @endif
</div>