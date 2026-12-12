<div class="space-y-5">

    {{-- ================= TOOLBAR & FILTER ================= --}}
    <div class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm sm:p-5 space-y-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">Rekap Nilai &amp; Kehadiran per Mata Pelajaran</h2>
                <p class="text-xs text-slate-500">Pilih mata pelajaran untuk memfilter tingkat kehadiran &amp; nilai, atau klik rincian mapel pada setiap siswa.</p>
            </div>

            @if ($filterSearchActive = ($search !== '' || $filterKelas !== '' || $filterMapel !== '' || $filterTahunAjaran !== ''))
            <button type="button" wire:click="resetFilter"
                class="inline-flex items-center gap-1.5 self-start rounded-xl border border-brand-200 bg-brand-50/60 px-3.5 py-2 text-xs font-bold text-brand-700 transition hover:bg-brand-100">
                <i class="fa-solid fa-rotate-left text-[11px]"></i>
                Reset Filter
            </button>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 border-t border-brand-50 pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-brand-400"></i>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama atau NIS siswa..."
                    class="w-full rounded-xl border border-brand-100 bg-brand-50/50 py-2.5 pl-9 pr-4 text-xs text-slate-700 outline-none focus:border-brand-300 focus:bg-white focus:ring-2 focus:ring-brand-200 sm:text-sm">
            </div>

            <select wire:model.live="filterKelas"
                class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterMapel"
                class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-brand-800 outline-none focus:border-brand-400 sm:text-sm">
                <option value="">Semua Mata Pelajaran (Gabungan)</option>
                @foreach ($mapelList as $m)
                <option value="{{ $m->id }}">{{ $m->nama_mata_pelajaran ?? $m->nama }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterTahunAjaran"
                class="rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 outline-none focus:border-brand-400 sm:text-sm">
                <option value="">Semua Tahun Ajaran (Nilai)</option>
                @foreach ($tahunAjaranList as $ta)
                <option value="{{ $ta->id }}">{{ $ta->nama ?? $ta->tahun_ajaran }}</option>
                @endforeach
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
                        <th class="px-5 py-3.5 text-center">Rata-rata Nilai</th>
                        <th class="px-5 py-3.5 text-center">Hadir</th>
                        <th class="px-5 py-3.5 text-center">Izin</th>
                        <th class="px-5 py-3.5 text-center">Sakit</th>
                        <th class="px-5 py-3.5 text-center">Alpa</th>
                        <th class="px-5 py-3.5">Tingkat Kehadiran</th>
                        <th class="px-5 py-3.5 text-right">Rincian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-50">
                    @forelse ($siswas as $siswa)
                    @php
                    $totalSesi = ($siswa->jumlah_hadir ?? 0) + ($siswa->jumlah_izin ?? 0) + ($siswa->jumlah_sakit ?? 0) + ($siswa->jumlah_alpa ?? 0);
                    $persenHadir = $totalSesi > 0 ? round((($siswa->jumlah_hadir ?? 0) / $totalSesi) * 100) : 0;
                    $avgNilai = $siswa->nilais_avg_nilai !== null ? (float) $siswa->nilais_avg_nilai : null;
                    @endphp

                    <tr wire:key="rekap-siswa-{{ $siswa->id }}" class="transition hover:bg-brand-50/40">
                        <td class="whitespace-nowrap px-5 py-4 text-slate-400">
                            {{ $siswas->firstItem() + $loop->index }}
                        </td>

                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-brand-100 text-xs font-extrabold text-brand-700">
                                    {{ mb_strtoupper(mb_substr($siswa->nama_lengkap ?? 'S', 0, 1)) }}
                                </span>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $siswa->nama_lengkap }}</p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ $siswa->nis ? "NIS: {$siswa->nis}" : '' }}
                                        @if (isset($siswa->kelas->nama_kelas))
                                        &bull; {{ $siswa->kelas->nama_kelas }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            @if ($avgNilai !== null)
                            <span class="inline-block rounded-full px-3 py-1 text-xs font-extrabold
                                        {{ $avgNilai >= 75 ? 'bg-brand-100 text-brand-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ number_format($avgNilai, 2) }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-700">
                                {{ $siswa->jumlah_hadir }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700">
                                {{ $siswa->jumlah_izin }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700">
                                {{ $siswa->jumlah_sakit }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-center">
                            <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-bold text-red-600">
                                {{ $siswa->jumlah_alpa }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($totalSesi > 0)
                            <div class="space-y-1">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $persenHadir >= 80 ? 'bg-brand-600' : ($persenHadir >= 60 ? 'bg-amber-500' : 'bg-red-500') }}"
                                            style="width: {{ $persenHadir }}%"></div>
                                    </div>
                                    <span class="text-xs font-extrabold text-slate-700">{{ $persenHadir }}%</span>
                                </div>
                                <p class="text-[10px] text-slate-400">
                                    {{ $siswa->jumlah_hadir }}/{{ $totalSesi }} pertemuan
                                </p>
                            </div>
                            @else
                            <span class="text-xs italic text-slate-400">Belum ada sesi</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-5 py-4 text-right">
                            <button type="button" wire:click="lihatDetailMapel({{ $siswa->id }})"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                <i class="fa-solid fa-layer-group text-[11px]"></i>
                                <span>Per Mapel</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-14 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-xl text-brand-500">
                                <i class="fa-solid fa-chart-line"></i>
                            </span>
                            <p class="mt-3 font-bold text-brand-900">Data siswa tidak ditemukan</p>
                            <p class="mt-1 text-xs text-slate-500">Coba ubah kata kunci pencarian atau filter yang dipilih.</p>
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
        $totalSesi = ($siswa->jumlah_hadir ?? 0) + ($siswa->jumlah_izin ?? 0) + ($siswa->jumlah_sakit ?? 0) + ($siswa->jumlah_alpa ?? 0);
        $persenHadir = $totalSesi > 0 ? round((($siswa->jumlah_hadir ?? 0) / $totalSesi) * 100) : 0;
        @endphp
        <div wire:key="rekap-siswa-mob-{{ $siswa->id }}" class="rounded-2xl border border-brand-100 bg-white p-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="font-extrabold text-slate-800">{{ $siswa->nama_lengkap }}</p>
                    <p class="text-[11px] text-slate-400">Kehadiran: {{ $persenHadir }}% ({{ $siswa->jumlah_hadir }}/{{ $totalSesi }})</p>
                </div>
                <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-extrabold text-brand-700">
                    Rata-rata: {{ $siswa->nilais_avg_nilai !== null ? number_format((float) $siswa->nilais_avg_nilai, 2) : '-' }}
                </span>
            </div>

            <div class="grid grid-cols-4 gap-1.5 rounded-xl bg-brand-50/50 p-2 text-center text-xs">
                <div>
                    <p class="font-extrabold text-brand-700">{{ $siswa->jumlah_hadir }}</p>
                    <p class="text-[10px] text-slate-500">Hadir</p>
                </div>
                <div>
                    <p class="font-extrabold text-sky-700">{{ $siswa->jumlah_izin }}</p>
                    <p class="text-[10px] text-slate-500">Izin</p>
                </div>
                <div>
                    <p class="font-extrabold text-amber-700">{{ $siswa->jumlah_sakit }}</p>
                    <p class="text-[10px] text-slate-500">Sakit</p>
                </div>
                <div>
                    <p class="font-extrabold text-red-600">{{ $siswa->jumlah_alpa }}</p>
                    <p class="text-[10px] text-slate-500">Alpa</p>
                </div>
            </div>

            <button type="button" wire:click="lihatDetailMapel({{ $siswa->id }})"
                class="w-full rounded-xl border border-brand-200 bg-brand-50/40 py-2 text-xs font-bold text-brand-700 hover:bg-brand-100">
                Lihat Rincian per Mata Pelajaran
            </button>
        </div>
        @empty
        <div class="rounded-2xl border border-dashed border-brand-200 bg-white p-10 text-center text-sm text-slate-500">
            Data siswa tidak ditemukan.
        </div>
        @endforelse
    </div>

    <div>{{ $siswas->links() }}</div>

    {{-- ================= MODAL RINCIAN KEHADIRAN & NILAI PER MATA PELAJARAN ================= --}}
    @if ($showDetailMapelModal && $this->detailMapelData)
    @php
    $detailSiswa = $this->detailMapelData['siswa'];
    $rincianMapel = $this->detailMapelData['rincian'];
    @endphp

    <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-4"
        x-on:keydown.escape.window="$wire.closeDetailMapel()">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="closeDetailMapel"></div>

        <div class="relative z-10 flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl" wire:click.stop>
            <div class="flex shrink-0 items-center justify-between bg-gradient-to-br from-brand-500 to-brand-600 px-6 py-5 text-white">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-100">
                        Rincian Kehadiran &amp; Nilai per Mata Pelajaran
                    </p>
                    <h3 class="text-lg font-extrabold">{{ $detailSiswa->nama_lengkap }}</h3>
                </div>
                <button type="button" wire:click="closeDetailMapel" class="text-white/80 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6">
                @if ($rincianMapel->isEmpty())
                <div class="py-12 text-center text-sm text-slate-500">
                    Belum ada mata pelajaran atau sesi absensi yang tercatat untuk siswa ini.
                </div>
                @else
                <div class="overflow-x-auto rounded-2xl border border-brand-100">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-50 text-xs uppercase text-brand-700">
                            <tr>
                                <th class="px-4 py-3">Mata Pelajaran</th>
                                <th class="px-4 py-3 text-center">H</th>
                                <th class="px-4 py-3 text-center">I</th>
                                <th class="px-4 py-3 text-center">S</th>
                                <th class="px-4 py-3 text-center">A</th>
                                <th class="px-4 py-3">Kehadiran Mapel</th>
                                <th class="px-4 py-3 text-center">Rata-rata Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-50">
                            @foreach ($rincianMapel as $row)
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-800">{{ $row['mapel'] }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $row['kelas'] }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-brand-700">{{ $row['hadir'] }}</td>
                                <td class="px-4 py-3.5 text-center font-bold text-sky-700">{{ $row['izin'] }}</td>
                                <td class="px-4 py-3.5 text-center font-bold text-amber-700">{{ $row['sakit'] }}</td>
                                <td class="px-4 py-3.5 text-center font-bold text-red-600">{{ $row['alpa'] }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($row['total_sesi'] > 0)
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-20 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full {{ $row['persen_hadir'] >= 80 ? 'bg-brand-600' : ($row['persen_hadir'] >= 60 ? 'bg-amber-500' : 'bg-red-500') }}"
                                                style="width: {{ $row['persen_hadir'] }}%"></div>
                                        </div>
                                        <span class="text-xs font-extrabold text-slate-700">{{ $row['persen_hadir'] }}%</span>
                                        <span class="text-[11px] text-slate-400">({{ $row['hadir'] }}/{{ $row['total_sesi'] }})</span>
                                    </div>
                                    @else
                                    <span class="text-xs italic text-slate-400">0 sesi</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($row['rata_nilai'] !== null)
                                    <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-extrabold text-brand-700">
                                        {{ number_format((float) $row['rata_nilai'], 2) }}
                                    </span>
                                    @else
                                    <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            <div class="flex shrink-0 justify-end border-t border-brand-100 px-6 py-4">
                <button type="button" wire:click="closeDetailMapel"
                    class="rounded-xl border border-brand-200 px-5 py-2 text-xs font-bold text-slate-700 hover:bg-brand-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif
</div>