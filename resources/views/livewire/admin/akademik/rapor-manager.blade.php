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
                <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">Manajemen Rapor Semester</h2>
                <p class="text-xs text-slate-500">Generate otomatis rincian nilai rapor dari tabel Nilai dan kelola status publikasi.</p>
            </div>

            <button type="button" wire:click="openGenerateModal"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700 sm:text-sm">
                <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                <span>Generate Rapor dari Nilai</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 border-t border-brand-50 pt-4 sm:grid-cols-3">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-400"></i>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama siswa..."
                    class="w-full rounded-xl border border-brand-100 bg-brand-50/50 py-2.5 pl-9 pr-4 text-xs text-slate-700 outline-none focus:border-brand-300 focus:bg-white focus:ring-2 focus:ring-brand-200 sm:text-sm">
            </div>

            <select wire:model.live="filterKelas"
                class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterStatus"
                class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="published">Dipublikasikan</option>
            </select>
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
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">TA &amp; Semester</th>
                        <th class="px-5 py-3.5 text-center">Rata-rata</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-50">
                    @forelse ($rapors as $rapor)
                    <tr wire:key="rapor-{{ $rapor->id }}" class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                            {{ $rapors->firstItem() + $loop->index }}
                        </td>

                        <td class="px-5 py-4">
                            <p class="font-bold text-slate-800">{{ $rapor->siswa->nama_lengkap ?? '-' }}</p>
                            <p class="text-[11px] text-slate-400">{{ $rapor->details_count ?? 0 }} mata pelajaran</p>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700">
                                {{ $rapor->kelas->nama_kelas ?? '-' }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">
                            <p class="font-semibold text-slate-700">{{ $rapor->tahunAjaran->nama ?? $rapor->tahunAjaran->tahun_ajaran ?? '-' }}</p>
                            <p class="capitalize text-slate-400">Semester {{ $rapor->semester }}</p>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center font-extrabold text-brand-700">
                            {{ $rapor->details_avg_nilai !== null ? number_format((float) $rapor->details_avg_nilai, 2) : '-' }}
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold
                                    {{ $rapor->status === 'published' ? 'bg-brand-100 text-brand-700' : 'bg-amber-50 text-amber-700' }}">
                                <i class="fa-solid {{ $rapor->status === 'published' ? 'fa-circle-check' : 'fa-file-pen' }} text-[10px]"></i>
                                {{ $rapor->status === 'published' ? 'Dipublikasikan' : 'Draft' }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" wire:click="lihatDetail({{ $rapor->id }})"
                                    class="inline-flex items-center gap-1 rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                    <i class="fa-solid fa-eye text-[11px]"></i>
                                    Detail
                                </button>

                                <button type="button"
                                    wire:click="ubahStatus({{ $rapor->id }})"
                                    wire:confirm="Yakin ingin mengubah status publikasi rapor ini?"
                                    class="inline-flex items-center gap-1 rounded-xl px-3 py-1.5 text-xs font-bold transition
                                        {{ $rapor->status === 'draft'
                                            ? 'bg-brand-600 text-white hover:bg-brand-700'
                                            : 'border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                                    {{ $rapor->status === 'draft' ? 'Publikasikan' : 'Jadikan Draft' }}
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                                <i class="fa-solid fa-book-bookmark"></i>
                            </span>
                            <p class="mt-3 font-bold text-brand-900">Belum ada data rapor</p>
                            <p class="mt-1 text-xs text-slate-500">Klik "Generate Rapor dari Nilai" untuk menyusun rapor otomatis per kelas.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ================= KARTU MOBILE ================= --}}
    <div class="space-y-3 md:hidden">
        @forelse ($rapors as $rapor)
        <div wire:key="rapor-mob-{{ $rapor->id }}" class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-extrabold text-slate-800">{{ $rapor->siswa->nama_lengkap ?? '-' }}</p>
                    <p class="text-xs text-slate-500">{{ $rapor->kelas->nama_kelas ?? '-' }} &bull; Semester {{ ucfirst($rapor->semester) }}</p>
                </div>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $rapor->status === 'published' ? 'bg-brand-100 text-brand-700' : 'bg-amber-50 text-amber-700' }}">
                    {{ $rapor->status === 'published' ? 'Terbit' : 'Draft' }}
                </span>
            </div>

            <div class="flex items-center justify-between border-t border-brand-50 pt-3 text-xs">
                <button type="button" wire:click="lihatDetail({{ $rapor->id }})" class="font-bold text-brand-700">Lihat Rincian</button>
                <button type="button" wire:click="ubahStatus({{ $rapor->id }})" class="font-bold text-slate-700">
                    {{ $rapor->status === 'draft' ? 'Publikasikan' : 'Jadikan Draft' }}
                </button>
            </div>
        </div>
        @empty
        <div class="rounded-2xl border border-dashed border-brand-200 bg-white p-10 text-center text-sm text-slate-500">
            Belum ada data rapor.
        </div>
        @endforelse
    </div>

    <div>{{ $rapors->links() }}</div>

    {{-- ================= MODAL GENERATE RAPOR ================= --}}
    @if ($showGenerateModal)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-on:keydown.escape.window="$wire.set('showGenerateModal', false)">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('showGenerateModal', false)"></div>

        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" wire:click.stop>
            <form wire:submit="generateRapor">
                <div class="flex items-center justify-between bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">Otomatisasi Rapor</p>
                        <h3 class="text-lg font-extrabold">Generate Rapor dari Nilai</h3>
                    </div>
                    <button type="button" wire:click="$set('showGenerateModal', false)" class="text-white/80 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <p class="text-xs leading-relaxed text-slate-600">
                        Menghitung rata-rata nilai setiap mata pelajaran dari tabel <code class="font-mono text-brand-700">nilais</code> beserta predikat (A/B/C/D) untuk seluruh siswa di kelas terpilih.
                    </p>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Kelas *</label>
                        <select wire:model="genKelasId" class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($kelasList as $k)
                            <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                        @error('genKelasId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Tahun Ajaran *</label>
                            <select wire:model="genTahunAjaranId" class="w-full rounded-xl border border-brand-200 px-3 py-2.5 text-sm">
                                <option value="">-- Pilih --</option>
                                @foreach ($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->nama ?? $ta->tahun_ajaran }}</option>
                                @endforeach
                            </select>
                            @error('genTahunAjaranId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase text-brand-700">Semester *</label>
                            <select wire:model="genSemester" class="w-full rounded-xl border border-brand-200 px-3 py-2.5 text-sm">
                                <option value="ganjil">Ganjil</option>
                                <option value="genap">Genap</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-brand-100 px-6 py-4">
                    <button type="button" wire:click="$set('showGenerateModal', false)"
                        class="rounded-xl border border-brand-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-brand-50">
                        Batal
                    </button>
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2 text-sm font-bold text-white hover:bg-brand-700">
                        <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                        <span>Proses Generate</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ================= MODAL DETAIL RAPOR ================= --}}
    @if ($showDetailModal && $this->selectedRapor)
    @php $raporDetail = $this->selectedRapor; @endphp
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-on:keydown.escape.window="$wire.set('showDetailModal', false)">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('showDetailModal', false)"></div>

        <div class="relative z-10 flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" wire:click.stop>
            <div class="flex shrink-0 items-center justify-between bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">
                        {{ $raporDetail->kelas->nama_kelas ?? '-' }} &bull; Semester {{ ucfirst($raporDetail->semester) }}
                    </p>
                    <h3 class="text-lg font-extrabold">{{ $raporDetail->siswa->nama_lengkap ?? '-' }}</h3>
                </div>
                <button type="button" wire:click="$set('showDetailModal', false)" class="text-white/80 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto p-6">
                <div class="overflow-hidden rounded-2xl border border-brand-100">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-50 text-xs uppercase text-brand-700">
                            <tr>
                                <th class="px-4 py-3">Mata Pelajaran</th>
                                <th class="px-4 py-3 text-center">Nilai</th>
                                <th class="px-4 py-3 text-center">Predikat</th>
                                <th class="px-4 py-3">Deskripsi Capaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-50">
                            @forelse ($raporDetail->details as $det)
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-800">
                                    {{ $det->mataPelajaran->nama_mata_pelajaran ?? $det->mataPelajaran->nama ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center font-extrabold text-brand-700">
                                    {{ number_format((float) $det->nilai, 2) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-extrabold text-brand-700">
                                        {{ $det->predikat }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $det->deskripsi ?: '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-xs text-slate-500">
                                    Belum ada rincian mata pelajaran pada rapor ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-brand-700">Catatan Wali Kelas</label>
                    <textarea rows="2" wire:model="catatanWaliKelas"
                        placeholder="Tuliskan catatan motivasi atau evaluasi perkembangan siswa..."
                        class="w-full rounded-xl border border-brand-200 px-3.5 py-2.5 text-sm"></textarea>
                    <div class="mt-2 flex justify-end">
                        <button type="button" wire:click="simpanCatatanRapor"
                            class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-bold text-white hover:bg-brand-700">
                            Simpan Catatan
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center justify-between border-t border-brand-100 px-6 py-4">
                <span class="text-xs font-semibold text-slate-500">
                    Status: <strong class="uppercase text-brand-700">{{ $raporDetail->status }}</strong>
                </span>
                <button type="button" wire:click="$set('showDetailModal', false)"
                    class="rounded-xl border border-brand-200 px-5 py-2 text-xs font-bold text-slate-700 hover:bg-brand-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif
</div>