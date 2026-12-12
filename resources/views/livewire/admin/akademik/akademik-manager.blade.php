<div class="space-y-6">

    {{-- ================= HEADER ================= --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 p-6 text-white shadow-lg shadow-brand-500/20 sm:p-8">
        <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-white/10"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-graduation-cap text-[11px]"></i>
                        {{ $sekolah->nama_sekolah ?? 'Akademik Sekolah' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold backdrop-blur">
                        <i class="fa-solid fa-calendar-days text-[11px]"></i>
                        TA {{ $tahunAjaranAktif }}
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">Manajemen Akademik</h1>
                <p class="mt-1.5 max-w-2xl text-sm text-brand-50">
                    Kelola buku induk nilai siswa, sinkronisasi hasil E-Learning, penerbitan rapor semester, serta rekap nilai dan kehadiran.
                </p>
            </div>

            <div class="grid grid-cols-3 gap-2.5 sm:gap-3 shrink-0">
                <div class="rounded-2xl bg-white/15 px-4 py-3 text-center backdrop-blur">
                    <p class="text-lg font-extrabold sm:text-xl">{{ number_format($ringkasan['total_nilai']) }}</p>
                    <p class="text-[11px] font-medium text-brand-100">Entri Nilai</p>
                </div>
                <div class="rounded-2xl bg-white/15 px-4 py-3 text-center backdrop-blur">
                    <p class="text-lg font-extrabold sm:text-xl">{{ $ringkasan['rapor_published'] }}/{{ $ringkasan['rapor_total'] }}</p>
                    <p class="text-[11px] font-medium text-brand-100">Rapor Terbit</p>
                </div>
                <div class="rounded-2xl bg-white/15 px-4 py-3 text-center backdrop-blur">
                    <p class="text-lg font-extrabold sm:text-xl">{{ number_format($ringkasan['total_siswa']) }}</p>
                    <p class="text-[11px] font-medium text-brand-100">Total Siswa</p>
                </div>
            </div>
        </div>

        {{-- Navigasi 3 Submenu --}}
        <div class="relative mt-6 flex flex-wrap gap-2 border-t border-white/15 pt-5">
            <button type="button" wire:click="pilihTab('nilai')"
                class="inline-flex items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-bold transition sm:text-sm
                {{ $tab === 'nilai'
                    ? 'bg-white text-brand-700 shadow-md'
                    : 'bg-white/10 text-white hover:bg-white/20' }}">
                <i class="fa-solid fa-star-half-stroke text-xs"></i>
                <span>Data Nilai</span>
            </button>

            <button type="button" wire:click="pilihTab('rapor')"
                class="inline-flex items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-bold transition sm:text-sm
                {{ $tab === 'rapor'
                    ? 'bg-white text-brand-700 shadow-md'
                    : 'bg-white/10 text-white hover:bg-white/20' }}">
                <i class="fa-solid fa-book-bookmark text-xs"></i>
                <span>Manajemen Rapor</span>
            </button>

            <button type="button" wire:click="pilihTab('rekap')"
                class="inline-flex items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-bold transition sm:text-sm
                {{ $tab === 'rekap'
                    ? 'bg-white text-brand-700 shadow-md'
                    : 'bg-white/10 text-white hover:bg-white/20' }}">
                <i class="fa-solid fa-chart-line text-xs"></i>
                <span>Rekap Nilai &amp; Kehadiran</span>
            </button>
        </div>
    </section>

    {{-- ================= KONTEN SUBMENU ================= --}}
    @if ($tab === 'nilai')
    <livewire:admin.akademik.nilai-manager :key="'akademik-nilai'" />
    @elseif ($tab === 'rapor')
    <livewire:admin.akademik.rapor-manager :key="'akademik-rapor'" />
    @elseif ($tab === 'rekap')
    <livewire:admin.akademik.rekap-akademik-manager :key="'akademik-rekap'" />
    @endif

</div>