@php
$angka = fn ($n) => is_numeric($n)
? rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',')
: $n;

$avatar = fn ($nama) => 'https://ui-avatars.com/api/?name=' . urlencode($nama ?: 'Siswa') . '&background=e1f4e6&color=23653c&bold=true';

$tabs = [
'tugas' => ['Tugas', 'fa-list-check'],
'ujian' => ['Kuis & Ujian', 'fa-file-pen'],
'praktik' => ['Praktik', 'fa-flask'],
'rekap' => ['Rekap Nilai', 'fa-chart-column'],
];

$pengajaranDipilih = $pengajaran_id
? collect($pengajaranList)->firstWhere('id', (int) $pengajaran_id)
: null;

$gayaStatusUjian = [
'selesai' => 'bg-brand-100 text-brand-700',
'sedang_mengerjakan'=> 'bg-sky-100 text-sky-700',
];
@endphp

<div class="space-y-6">

    {{-- ================= HEADER ================= --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 p-6 text-white shadow-lg shadow-brand-500/20 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="relative">
            <h1 class="text-2xl font-extrabold sm:text-3xl">Manajemen Nilai</h1>
            <p class="mt-2 max-w-xl text-sm text-brand-50">
                Kelola nilai tugas, koreksi essay ujian, nilai praktik opsional, dan rekap nilai akhir siswa.
            </p>

            @if ($pengajaranDipilih)
            <div class="mt-4 inline-flex flex-wrap items-center gap-x-3 gap-y-1 rounded-full bg-white/15 px-4 py-1.5 text-sm backdrop-blur">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-school text-xs"></i>
                    {{ $pengajaranDipilih->kelas->nama_kelas }}
                </span>
                <span class="text-brand-100">·</span>
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-book text-xs"></i>
                    {{ $pengajaranDipilih->mataPelajaran->nama_mata_pelajaran ?? $pengajaranDipilih->mataPelajaran->nama }}
                </span>
            </div>
            @endif
        </div>
    </section>

    {{-- ================= NOTIFIKASI ================= --}}
    @if (session()->has('success'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show"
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

    {{-- ================= PILIH PENGAJARAN ================= --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 md:flex-row md:items-center">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-brand-100 text-brand-600">
                <i class="fa-solid fa-chalkboard"></i>
            </span>

            <div class="min-w-0 flex-1">
                <label for="pengajaran_id" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Pilih Kelas dan Mata Pelajaran
                </label>

                <select id="pengajaran_id" wire:model.live="pengajaran_id"
                    class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition md:max-w-md
                           focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                    <option value="">Pilih pengajaran</option>

                    @foreach ($pengajaranList as $item)
                    <option value="{{ $item->id }}">
                        {{ $item->kelas->nama_kelas }} — {{ $item->mataPelajaran->nama_mata_pelajaran ?? $item->mataPelajaran->nama }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div wire:loading wire:target="pengajaran_id,tabAktif" class="flex items-center gap-2 text-sm text-brand-600">
                <i class="fa-solid fa-circle-notch fa-spin"></i> Memuat...
            </div>
        </div>
    </div>

    {{-- ================= TAB ================= --}}
    <div class="inline-flex w-full flex-wrap gap-1 rounded-2xl bg-brand-100/60 p-1.5 sm:w-auto">
        @foreach ($tabs as $key => [$label, $ikon])
        <button type="button"
            wire:click="$set('tabAktif', '{{ $key }}')"
            class="flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition sm:flex-none
                        {{ $tabAktif === $key
                            ? 'bg-white text-brand-700 shadow-sm'
                            : 'text-slate-500 hover:text-brand-700' }}">
            <i class="fa-solid {{ $ikon }} text-xs"></i>
            {{ $label }}
        </button>
        @endforeach
    </div>

    @if (! $pengajaran_id)

    <div class="rounded-2xl border border-dashed border-brand-200 bg-white/70 px-6 py-14 text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-3xl text-brand-500">
            <i class="fa-solid fa-chalkboard"></i>
        </span>
        <p class="mt-4 font-semibold text-brand-900">Pilih kelas terlebih dahulu</p>
        <p class="mt-1 text-sm text-slate-500">
            Pilih kelas dan mata pelajaran untuk melihat data penilaian.
        </p>
    </div>

    @else

    {{-- ================= TAB TUGAS ================= --}}
    @if ($tabAktif === 'tugas')
    <div class="space-y-5 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-100 text-brand-600">
                <i class="fa-solid fa-list-check"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-brand-900">Penilaian Tugas</h2>
                <p class="text-sm text-slate-500">Input nilai dan feedback berdasarkan pengumpulan siswa.</p>
            </div>
        </div>

        <div>
            <label for="tugas_id" class="mb-1.5 block text-sm font-semibold text-slate-700">Pilih Tugas</label>

            <select id="tugas_id" wire:model.live="tugas_id"
                class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition md:max-w-md
                               focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                <option value="">Pilih tugas</option>

                @foreach ($tugasList as $tugas)
                <option value="{{ $tugas->id }}">{{ $tugas->judul }}</option>
                @endforeach
            </select>
        </div>

        @if ($tugas_id)
        @php
        $tugasDipilih = $tugasList->firstWhere('id', (int) $tugas_id);
        $maksNilai = $tugasDipilih?->nilai_maksimal;
        $totalKumpul = $pengumpulan->count();
        $sudahDinilai = $pengumpulan->filter(fn ($p) => $p->nilai !== null)->count();
        $rataNilai = $pengumpulan->whereNotNull('nilai')->avg('nilai');
        @endphp

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl bg-brand-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-brand-700">{{ $totalKumpul }}</p>
                <p class="text-xs font-medium text-brand-600">Pengumpulan</p>
            </div>
            <div class="rounded-xl bg-brand-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-brand-700">{{ $sudahDinilai }}<span class="text-sm font-semibold text-slate-400">/{{ $totalKumpul }}</span></p>
                <p class="text-xs font-medium text-brand-600">Sudah dinilai</p>
            </div>
            <div class="rounded-xl bg-brand-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-brand-700">{{ $rataNilai !== null ? $angka(round($rataNilai, 2)) : '-' }}</p>
                <p class="text-xs font-medium text-brand-600">Rata-rata nilai</p>
            </div>
            <div class="rounded-xl bg-slate-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-slate-700">{{ $maksNilai !== null ? $angka($maksNilai) : '-' }}</p>
                <p class="text-xs font-medium text-slate-500">Nilai maksimal</p>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-brand-100">
            <table class="w-full text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="p-3 text-left">Siswa</th>
                        <th class="p-3 text-left">Pengumpulan</th>
                        <th class="p-3 text-left">Nilai</th>
                        <th class="p-3 text-left">Feedback</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($pengumpulan as $item)
                    @php
                    $namaSiswa = $item->siswa?->nama_lengkap
                    ?? $item->siswa?->user?->name
                    ?? 'Siswa tidak ditemukan';
                    $terlambat = $tugasDipilih?->deadline
                    && $item->tanggal_pengumpulan
                    && \Carbon\Carbon::parse($item->tanggal_pengumpulan)->gt(\Carbon\Carbon::parse($tugasDipilih->deadline));
                    @endphp

                    <tr wire:key="nilai-tugas-{{ $item->id }}" class="transition hover:bg-brand-50/40">
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $avatar($namaSiswa) }}" alt="{{ $namaSiswa }}"
                                    class="h-9 w-9 shrink-0 rounded-full ring-2 ring-brand-100">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800">{{ $namaSiswa }}</p>
                                    @if ($item->nilai !== null)
                                    <p class="text-xs font-medium text-brand-600">
                                        <i class="fa-solid fa-circle-check"></i> Nilai tersimpan: {{ $angka($item->nilai) }}
                                    </p>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="p-3">
                            @if ($item->file_jawaban)
                            <a href="{{ Storage::disk('public')->url($item->file_jawaban) }}" target="_blank"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">
                                <i class="fa-solid fa-file-arrow-down"></i>
                                Lihat Jawaban
                            </a>

                            @if ($item->tanggal_pengumpulan)
                            <p class="mt-1 text-xs text-slate-400">
                                {{ \Carbon\Carbon::parse($item->tanggal_pengumpulan)->translatedFormat('d M Y, H:i') }}
                                @if ($terlambat)
                                <span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-600">Terlambat</span>
                                @endif
                            </p>
                            @endif
                            @else
                            <span class="text-slate-400">Tidak ada file</span>
                            @endif
                        </td>

                        <td class="min-w-36 p-3">
                            <div class="flex items-center gap-2">
                                <input type="number" step="0.01" min="0" max="{{ $maksNilai }}"
                                    wire:model="nilaiInputs.{{ $item->id }}"
                                    placeholder="Nilai"
                                    class="w-24 rounded-lg border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-brand-400 focus:ring-2 focus:ring-brand-200">

                                @if ($maksNilai !== null)
                                <span class="text-xs font-medium text-slate-400">/ {{ $angka($maksNilai) }}</span>
                                @endif
                            </div>

                            @error("nilaiInputs.{$item->id}")
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </td>

                        <td class="min-w-56 p-3">
                            <input type="text"
                                wire:model="feedbackInputs.{{ $item->id }}"
                                placeholder="Feedback guru"
                                class="w-full rounded-lg border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                                <i class="fa-regular fa-folder-open"></i>
                            </span>
                            <p class="mt-3 font-semibold text-slate-700">Belum ada pengumpulan tugas</p>
                            <p class="mt-1 text-sm text-slate-500">Pengumpulan siswa akan tampil di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pengumpulan->isNotEmpty())
        <div class="sticky bottom-0 -mx-5 -mb-5 flex items-center justify-between gap-3 rounded-b-2xl border-t border-brand-100 bg-white/95 px-5 py-4 backdrop-blur sm:-mx-6 sm:-mb-6 sm:px-6">
            <p class="hidden text-sm text-slate-500 sm:block">
                <span class="font-bold text-brand-700">{{ $sudahDinilai }}</span> dari {{ $totalKumpul }} pengumpulan sudah dinilai
            </p>

            <button type="button" wire:click="simpanNilaiTugas" wire:loading.attr="disabled" wire:target="simpanNilaiTugas"
                class="ml-auto inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-brand-500/30 transition
                                       hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-300 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                <span wire:loading.remove wire:target="simpanNilaiTugas" class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    Simpan Nilai
                </span>
                <span wire:loading wire:target="simpanNilaiTugas" class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                    Menyimpan...
                </span>
            </button>
        </div>
        @endif
        @endif
    </div>
    @endif

    {{-- ================= TAB KUIS DAN UJIAN (DENGAN KOREKSI ESSAY) ================= --}}
    @if ($tabAktif === 'ujian')
    <div class="space-y-5 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-100 text-brand-600">
                    <i class="fa-solid fa-file-pen"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-brand-900">Nilai Kuis &amp; Ujian</h2>
                    <p class="text-sm text-slate-500">Pilihan ganda dinilai otomatis; soal essay dikoreksi manual per peserta.</p>
                </div>
            </div>

            @if ($ujian_id && $jumlahSoalEssay > 0)
            <span class="inline-flex items-center gap-2 self-start rounded-full border border-amber-200 bg-amber-50 px-3.5 py-1.5 text-xs font-bold text-amber-800">
                <i class="fa-solid fa-pen-nib text-amber-600"></i>
                {{ $jumlahSoalEssay }} Soal Essay (Koreksi Manual)
            </span>
            @endif
        </div>

        <div>
            <label for="ujian_id" class="mb-1.5 block text-sm font-semibold text-slate-700">Pilih Ujian</label>

            <select id="ujian_id" wire:model.live="ujian_id"
                class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition md:max-w-md
                               focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                <option value="">Pilih kuis atau ujian</option>

                @foreach ($ujianList as $ujian)
                <option value="{{ $ujian->id }}">
                    {{ $ujian->judul }} {{ ($ujian->essay_count ?? 0) > 0 ? "({$ujian->essay_count} Essay)" : '' }}
                </option>
                @endforeach
            </select>
        </div>

        @if ($ujian_id)
        @php
        $totalHasil = $hasilUjian->count();
        $jmlSelesai = $hasilUjian->where('status', 'selesai')->count();
        $rataSkor = $hasilUjian->whereNotNull('skor')->avg('skor');
        $skorTertinggi = $hasilUjian->whereNotNull('skor')->max('skor');
        @endphp

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl bg-brand-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-brand-700">{{ $totalHasil }}</p>
                <p class="text-xs font-medium text-brand-600">Peserta</p>
            </div>
            <div class="rounded-xl bg-brand-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-brand-700">{{ $jmlSelesai }}<span class="text-sm font-semibold text-slate-400">/{{ $totalHasil }}</span></p>
                <p class="text-xs font-medium text-brand-600">Selesai</p>
            </div>
            <div class="rounded-xl bg-brand-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-brand-700">{{ $rataSkor !== null ? $angka(round($rataSkor, 2)) : '-' }}</p>
                <p class="text-xs font-medium text-brand-600">Rata-rata skor</p>
            </div>
            <div class="rounded-xl bg-slate-50 px-4 py-3">
                <p class="text-2xl font-extrabold text-slate-700">{{ $skorTertinggi !== null ? $angka($skorTertinggi) : '-' }}</p>
                <p class="text-xs font-medium text-slate-500">Skor tertinggi</p>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-brand-100">
            <table class="w-full text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="p-3 text-left">Siswa</th>
                        <th class="p-3 text-left">Skor Akhir</th>
                        <th class="p-3 text-left">Status</th>
                        <th class="p-3 text-left">Waktu Selesai</th>
                        <th class="p-3 text-right">Koreksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($hasilUjian as $hasil)
                    @php
                    $namaSiswa = $hasil->siswa?->nama_lengkap
                    ?? $hasil->siswa?->user?->name
                    ?? 'Siswa tidak ditemukan';

                    $kelasStatus = $gayaStatusUjian[$hasil->status]
                    ?? 'bg-slate-100 text-slate-600';
                    @endphp

                    <tr wire:key="hasil-ujian-{{ $hasil->id }}" class="transition hover:bg-brand-50/40">
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $avatar($namaSiswa) }}" alt="{{ $namaSiswa }}"
                                    class="h-9 w-9 shrink-0 rounded-full ring-2 ring-brand-100">
                                <span class="font-semibold text-slate-800">{{ $namaSiswa }}</span>
                            </div>
                        </td>

                        <td class="p-3 text-base font-extrabold text-brand-700">
                            {{ $hasil->skor !== null ? $angka($hasil->skor) : '-' }}
                        </td>

                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $kelasStatus }}">
                                {{ ucfirst(str_replace('_', ' ', $hasil->status ?? '-')) }}
                            </span>
                        </td>

                        <td class="p-3 text-slate-600">
                            {{ $hasil->tanggal_selesai ? \Carbon\Carbon::parse($hasil->tanggal_selesai)->translatedFormat('d M Y, H:i') : '-' }}
                        </td>

                        <td class="p-3 text-right">
                            <button type="button" wire:click="bukaKoreksiEssay({{ $hasil->id }})"
                                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold transition
                                                {{ $jumlahSoalEssay > 0
                                                    ? 'bg-amber-500 text-white shadow-sm shadow-amber-500/20 hover:bg-amber-600'
                                                    : 'border border-brand-200 bg-white text-brand-700 hover:bg-brand-50' }}">
                                <i class="fa-solid fa-pen-nib text-[11px]"></i>
                                {{ $jumlahSoalEssay > 0 ? 'Nilai Essay' : 'Lihat Jawaban' }}
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-2xl text-brand-500">
                                <i class="fa-regular fa-folder-open"></i>
                            </span>
                            <p class="mt-3 font-semibold text-slate-700">Belum ada siswa yang mengerjakan ujian</p>
                            <p class="mt-1 text-sm text-slate-500">Hasil ujian siswa akan tampil di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif
    </div>
    @endif

    {{-- ================= TAB PRAKTIK (OPSIONAL JIKA GURU MEMBERIKAN PRAKTIK) ================= --}}
    @if ($tabAktif === 'praktik')
    <div class="space-y-5 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-100 text-brand-600">
                    <i class="fa-solid fa-flask"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-brand-900">Penilaian Praktik (Opsional)</h2>
                    <p class="text-sm text-slate-500">
                        Isi nilai hanya jika mata pelajaran ini mengadakan kegiatan praktik. Jika kosong, rekap tidak akan memotong nilai siswa.
                    </p>
                </div>
            </div>

            @if (collect($praktikNilaiInputs)->filter(fn ($v) => $v !== '' && $v !== null)->isNotEmpty())
            <button type="button"
                wire:click="hapusSemuaNilaiPraktik"
                wire:confirm="Hapus seluruh nilai praktik pada kelas ini?"
                class="inline-flex items-center gap-1.5 self-start rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                <i class="fa-solid fa-trash-can text-[11px]"></i>
                Hapus Nilai Praktik
            </button>
            @endif
        </div>

        <div class="max-w-lg">
            <label for="keteranganPraktik" class="mb-1.5 block text-sm font-semibold text-slate-700">
                Nama / Topik Kegiatan Praktik
            </label>
            <input id="keteranganPraktik" type="text" wire:model="keteranganPraktik"
                placeholder="Contoh: Praktik Lab Komputer / Praktik Pidato (opsional)"
                class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition
                               placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
        </div>

        <div class="overflow-x-auto rounded-xl border border-brand-100">
            <table class="w-full text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="p-3 text-left">No</th>
                        <th class="p-3 text-left">Siswa</th>
                        <th class="p-3 text-left">Nilai Praktik (0–100)</th>
                        <th class="p-3 text-left">Catatan Kinerja</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($siswaPengajaran as $idx => $siswa)
                    @php
                    $namaSiswa = $siswa->nama_lengkap ?? $siswa->user?->name ?? 'Siswa';
                    @endphp
                    <tr wire:key="praktik-siswa-{{ $siswa->id }}" class="transition hover:bg-brand-50/40">
                        <td class="p-3 text-slate-400">{{ $idx + 1 }}</td>

                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $avatar($namaSiswa) }}" alt="{{ $namaSiswa }}"
                                    class="h-9 w-9 shrink-0 rounded-full ring-2 ring-brand-100">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $namaSiswa }}</p>
                                    @if (!empty($siswa->nis))
                                    <p class="font-mono text-[11px] text-slate-400">NIS: {{ $siswa->nis }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="min-w-36 p-3">
                            <input type="number" step="0.01" min="0" max="100"
                                wire:model="praktikNilaiInputs.{{ $siswa->id }}"
                                placeholder="Kosongkan jika tidak ada"
                                class="w-40 rounded-lg border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition placeholder:text-xs placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">

                            @error("praktikNilaiInputs.{$siswa->id}")
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </td>

                        <td class="min-w-56 p-3">
                            <input type="text"
                                wire:model="praktikCatatanInputs.{{ $siswa->id }}"
                                placeholder="Catatan praktik (opsional)"
                                class="w-full rounded-lg border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-400 focus:ring-2 focus:ring-brand-200">
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-slate-500">
                            Tidak ada daftar siswa ditemukan pada kelas ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($siswaPengajaran->isNotEmpty())
        <div class="sticky bottom-0 -mx-5 -mb-5 flex items-center justify-between gap-3 rounded-b-2xl border-t border-brand-100 bg-white/95 px-5 py-4 backdrop-blur sm:-mx-6 sm:-mb-6 sm:px-6">
            <p class="hidden text-xs text-slate-500 sm:block">
                Tersimpan langsung ke tabel <code class="font-mono text-brand-700">nilais</code> (jenis: Praktik).
            </p>

            <button type="button" wire:click="simpanNilaiPraktik" wire:loading.attr="disabled" wire:target="simpanNilaiPraktik"
                class="ml-auto inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-brand-500/30 transition
                                   hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-300 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                <span wire:loading.remove wire:target="simpanNilaiPraktik" class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    Simpan Nilai Praktik
                </span>
                <span wire:loading wire:target="simpanNilaiPraktik" class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                    Menyimpan...
                </span>
            </button>
        </div>
        @endif
    </div>
    @endif

    {{-- ================= TAB REKAP NILAI (AKTIF) ================= --}}
    @if ($tabAktif === 'rekap')
    <div class="space-y-5 rounded-2xl border border-brand-100 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-100 text-brand-600">
                    <i class="fa-solid fa-chart-column"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-brand-900">Rekap Nilai Siswa</h2>
                    <p class="text-sm text-slate-500">
                        Gabungan otomatis Tugas, Kuis/Ujian{{ $rekapData['hasPraktik'] ? ', dan Praktik' : ' (tanpa praktik)' }}.
                    </p>
                </div>
            </div>

            @if ($rekapData['rows']->isNotEmpty())
            <button type="button"
                wire:click="sinkronkanRekapKeBukuInduk"
                wire:loading.attr="disabled"
                wire:target="sinkronkanRekapKeBukuInduk"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-brand-500/20 transition hover:bg-brand-700 sm:text-sm">
                <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                <span>Sinkronkan ke Buku Induk Nilai</span>
            </button>
            @endif
        </div>

        {{-- Ringkasan & Pengaturan Bobot --}}
        <div class="grid grid-cols-1 gap-4 rounded-2xl border border-brand-100 bg-brand-50/40 p-4 lg:grid-cols-12 lg:items-center">
            <div class="grid grid-cols-3 gap-2.5 lg:col-span-5">
                <div class="rounded-xl bg-white p-3 text-center shadow-xs">
                    <p class="text-xl font-extrabold text-brand-700">
                        {{ $rekapData['rataKelas'] !== null ? $angka($rekapData['rataKelas']) : '-' }}
                    </p>
                    <p class="text-[11px] font-medium text-slate-500">Rata-rata Kelas</p>
                </div>
                <div class="rounded-xl bg-white p-3 text-center shadow-xs">
                    <p class="text-xl font-extrabold text-brand-700">
                        {{ $rekapData['jumlahTuntas'] }}/{{ $rekapData['rows']->count() }}
                    </p>
                    <p class="text-[11px] font-medium text-slate-500">Tuntas (&ge;75)</p>
                </div>
                <div class="rounded-xl bg-white p-3 text-center shadow-xs">
                    <p class="text-xl font-extrabold text-slate-700">
                        {{ $rekapData['totalTugas'] + $rekapData['totalUjian'] }}
                    </p>
                    <p class="text-[11px] font-medium text-slate-500">Tugas &amp; Ujian</p>
                </div>
            </div>

            <div class="lg:col-span-7">
                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-brand-800">
                    Proporsi Bobot Nilai Akhir (%)
                    @if (! $rekapData['hasPraktik'])
                    <span class="ml-1 font-normal normal-case text-slate-500">(Praktik tidak aktif — otomatis dibagi ke Tugas &amp; Ujian)</span>
                    @endif
                </p>
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600">Tugas (%)</label>
                        <input type="number" min="0" max="100" wire:model.live.debounce.300ms="bobotTugas"
                            class="mt-1 w-full rounded-lg border border-brand-200 bg-white px-2.5 py-1.5 text-sm font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600">Ujian (%)</label>
                        <input type="number" min="0" max="100" wire:model.live.debounce.300ms="bobotUjian"
                            class="mt-1 w-full rounded-lg border border-brand-200 bg-white px-2.5 py-1.5 text-sm font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600">Praktik (%)</label>
                        <input type="number" min="0" max="100" wire:model.live.debounce.300ms="bobotPraktik"
                            @disabled(!$rekapData['hasPraktik'])
                            class="mt-1 w-full rounded-lg border border-brand-200 bg-white px-2.5 py-1.5 text-sm font-bold text-slate-800 disabled:bg-slate-100 disabled:text-slate-400">
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel Rekap Nilai --}}
        <div class="overflow-x-auto rounded-xl border border-brand-100">
            <table class="w-full text-sm">
                <thead class="bg-brand-50 text-xs uppercase tracking-wide text-brand-700">
                    <tr>
                        <th class="p-3 text-left">No</th>
                        <th class="p-3 text-left">Siswa</th>
                        <th class="p-3 text-center">Rata-rata Tugas</th>
                        <th class="p-3 text-center">Rata-rata Ujian</th>
                        @if ($rekapData['hasPraktik'])
                        <th class="p-3 text-center">Praktik</th>
                        @endif
                        <th class="p-3 text-center">Nilai Akhir</th>
                        <th class="p-3 text-center">Predikat</th>
                        <th class="p-3 text-center">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-brand-50">
                    @forelse ($rekapData['rows'] as $idx => $row)
                    <tr wire:key="rekap-row-{{ $row['siswa']->id }}" class="transition hover:bg-brand-50/40">
                        <td class="p-3 text-slate-400">{{ $idx + 1 }}</td>

                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $avatar($row['nama']) }}" alt="{{ $row['nama'] }}"
                                    class="h-9 w-9 shrink-0 rounded-full ring-2 ring-brand-100">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $row['nama'] }}</p>
                                    @if ($row['nis'])
                                    <p class="font-mono text-[11px] text-slate-400">NIS: {{ $row['nis'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="p-3 text-center">
                            <p class="font-bold text-slate-800">
                                {{ $row['rata_tugas'] !== null ? $angka($row['rata_tugas']) : '-' }}
                            </p>
                            <p class="text-[11px] text-slate-400">{{ $row['jml_tugas'] }} tugas</p>
                        </td>

                        <td class="p-3 text-center">
                            <p class="font-bold text-slate-800">
                                {{ $row['rata_ujian'] !== null ? $angka($row['rata_ujian']) : '-' }}
                            </p>
                            <p class="text-[11px] text-slate-400">{{ $row['jml_ujian'] }} ujian</p>
                        </td>

                        @if ($rekapData['hasPraktik'])
                        <td class="p-3 text-center font-bold text-slate-800">
                            {{ $row['nilai_praktik'] !== null ? $angka($row['nilai_praktik']) : '-' }}
                        </td>
                        @endif

                        <td class="p-3 text-center">
                            @if ($row['nilai_akhir'] !== null)
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-extrabold
                                                {{ $row['tuntas'] ? 'bg-brand-100 text-brand-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $angka($row['nilai_akhir']) }}
                            </span>
                            @else
                            <span class="text-slate-400">-</span>
                            @endif
                        </td>

                        <td class="p-3 text-center">
                            <span class="inline-grid h-7 w-7 place-items-center rounded-lg bg-slate-100 text-xs font-extrabold text-slate-700">
                                {{ $row['predikat'] }}
                            </span>
                        </td>

                        <td class="p-3 text-center">
                            @if ($row['nilai_akhir'] === null)
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500">
                                Belum ada nilai
                            </span>
                            @elseif ($row['tuntas'])
                            <span class="rounded-full bg-brand-100 px-2.5 py-1 text-[11px] font-bold text-brand-700">
                                Tuntas
                            </span>
                            @else
                            <span class="rounded-full bg-red-100 px-2.5 py-1 text-[11px] font-bold text-red-600">
                                Belum Tuntas
                            </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                            Belum ada data siswa pada kelas ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @endif

    {{-- ================= MODAL KOREKSI ESSAY & JAWABAN UJIAN ================= --}}
    @if ($showModalEssay)
    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-on:keydown.escape.window="$wire.closeModalEssay()">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="closeModalEssay"></div>

        <div class="relative z-10 flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" wire:click.stop>
            <form wire:submit="simpanNilaiEssay" class="flex min-h-0 flex-1 flex-col">
                <div class="flex shrink-0 items-center justify-between bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">
                            Lembar Jawaban &amp; Koreksi Essay
                        </p>
                        <h3 class="text-lg font-extrabold">Penilaian Jawaban Siswa</h3>
                    </div>
                    <button type="button" wire:click="closeModalEssay" class="text-white/80 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-6">
                    @forelse ($detailSoalUjian as $soal)
                    @php $isEssay = $soal['tipe_soal'] === 'essay'; @endphp
                    <div wire:key="koreksi-soal-{{ $soal['id'] }}"
                        class="rounded-2xl border p-4 {{ $isEssay ? 'border-amber-200 bg-amber-50/30' : 'border-brand-100 bg-slate-50/40' }}">

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="grid h-7 w-7 place-items-center rounded-lg text-xs font-extrabold
                                            {{ $isEssay ? 'bg-amber-100 text-amber-800' : 'bg-brand-100 text-brand-700' }}">
                                    {{ $soal['nomor'] }}
                                </span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold
                                            {{ $isEssay ? 'bg-amber-100 text-amber-800' : 'bg-brand-100 text-brand-700' }}">
                                    {{ $isEssay ? 'Soal Essay' : 'Pilihan Ganda' }}
                                </span>
                            </div>

                            <span class="text-xs font-bold text-slate-500">
                                Bobot Maksimal: {{ $angka($soal['bobot']) }} poin
                            </span>
                        </div>

                        <p class="mt-2.5 whitespace-pre-line text-sm font-semibold text-slate-800">
                            {{ $soal['pertanyaan'] }}
                        </p>

                        @if ($isEssay)
                        <div class="mt-3 rounded-xl border border-slate-200 bg-white p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Jawaban Siswa:</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                                {{ $soal['jawaban_siswa'] ?: '(Siswa tidak mengisi jawaban)' }}
                            </p>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                            <label for="essay-poin-{{ $soal['id'] }}" class="text-xs font-bold text-amber-900">
                                Berikan Poin Essay (0 – {{ $angka($soal['bobot']) }}):
                            </label>

                            <div class="flex items-center gap-2">
                                <input id="essay-poin-{{ $soal['id'] }}"
                                    type="number"
                                    step="0.5"
                                    min="0"
                                    max="{{ $soal['bobot'] }}"
                                    wire:model="essayNilaiInputs.{{ $soal['id'] }}"
                                    placeholder="0"
                                    class="w-28 rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm font-bold text-slate-800 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200">
                                <span class="text-xs font-semibold text-slate-500">/ {{ $angka($soal['bobot']) }} poin</span>
                            </div>
                        </div>

                        @error("essayNilaiInputs.{$soal['id']}")
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                        @else
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-3.5 py-2.5 text-xs">
                            <span class="text-slate-600">
                                Jawaban siswa:
                                <strong class="uppercase text-slate-800">{{ $soal['jawaban_siswa'] ?: '-' }}</strong>
                                &bull; Kunci:
                                <strong class="uppercase text-brand-700">{{ $soal['jawaban_benar'] ?: '-' }}</strong>
                            </span>

                            <span class="rounded-full px-2.5 py-0.5 font-bold
                                            {{ $soal['poin_pg'] > 0 ? 'bg-brand-100 text-brand-700' : 'bg-red-50 text-red-600' }}">
                                {{ $angka($soal['poin_pg']) }} / {{ $angka($soal['bobot']) }} poin
                            </span>
                        </div>
                        @endif
                    </div>
                    @empty
                    <p class="py-8 text-center text-sm text-slate-500">Soal ujian tidak ditemukan.</p>
                    @endforelse
                </div>

                <div class="flex shrink-0 items-center justify-end gap-2 border-t border-brand-100 bg-white px-6 py-4">
                    <button type="button" wire:click="closeModalEssay"
                        class="rounded-xl border border-brand-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-brand-50">
                        Tutup
                    </button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="simpanNilaiEssay"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-brand-700">
                        <i class="fa-solid fa-calculator text-xs"></i>
                        <span>Simpan &amp; Hitung Ulang Skor</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>