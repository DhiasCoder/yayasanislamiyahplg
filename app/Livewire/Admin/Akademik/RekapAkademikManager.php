<?php

namespace App\Livewire\Admin\Akademik;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class RekapAkademikManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterKelas = '';
    public string $filterMapel = '';
    public string $filterTahunAjaran = '';

    // Modal Rincian Kehadiran & Nilai per Mata Pelajaran untuk 1 Siswa
    public bool $showDetailMapelModal = false;
    public ?int $selectedSiswaId = null;

    protected $paginationTheme = 'tailwind';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
    public function updatingFilterKelas(): void
    {
        $this->resetPage();
    }
    public function updatingFilterMapel(): void
    {
        $this->resetPage();
    }
    public function updatingFilterTahunAjaran(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['search', 'filterKelas', 'filterMapel', 'filterTahunAjaran']);
        $this->resetPage();
    }

    private function sekolahId(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $sekolahId = null;
        if (method_exists($user, 'userRoles')) {
            $sekolahId = $user->userRoles()
                ->whereHas('role', fn($q) => $q->where('nama_role', 'admin'))
                ->value('sekolah_id');
        }

        if (empty($sekolahId) && !empty($user->sekolah_id)) {
            $sekolahId = $user->sekolah_id;
        }

        return $sekolahId ? (int) $sekolahId : null;
    }

    public function lihatDetailMapel(int $siswaId): void
    {
        $this->selectedSiswaId = $siswaId;
        $this->showDetailMapelModal = true;
    }

    public function closeDetailMapel(): void
    {
        $this->showDetailMapelModal = false;
        $this->selectedSiswaId = null;
    }

    public function getDetailMapelDataProperty(): ?array
    {
        if (!$this->selectedSiswaId) {
            return null;
        }

        $sekolahId = $this->sekolahId();
        $siswa = Siswa::where('sekolah_id', $sekolahId)->find($this->selectedSiswaId);

        if (!$siswa) {
            return null;
        }

        $absensiTable    = (new Absensi)->getTable();
        $pengajaranTable = (new Pengajaran)->getTable();
        $detailTable     = $siswa->absensiSiswas()->getRelated()->getTable();

        // Ambil semua pengajaran yang terkait dengan kelas siswa atau riwayat absensi/nilai siswa
        $pengajaranQuery = Pengajaran::with(['mataPelajaran', 'kelas'])
            ->whereHas('kelas', fn($q) => $q->where('sekolah_id', $sekolahId));

        if (!empty($siswa->kelas_id)) {
            $pengajaranQuery->where('kelas_id', $siswa->kelas_id);
        } else {
            $pengajaranQuery->where(function ($q) use ($siswa, $absensiTable, $detailTable) {
                $q->whereIn('id', function ($sub) use ($siswa, $absensiTable, $detailTable) {
                    $sub->select("{$absensiTable}.pengajaran_id")
                        ->from($absensiTable)
                        ->join($detailTable, "{$detailTable}.absensi_id", '=', "{$absensiTable}.id")
                        ->where("{$detailTable}.siswa_id", $siswa->id);
                })->orWhereHas('nilais', fn($n) => $n->where('siswa_id', $siswa->id));
            });
        }

        $pengajarans = $pengajaranQuery->get();

        // Hitung kehadiran siswa per pengajaran_id
        $rekapAbsensiPerPengajaran = DB::table($detailTable)
            ->join($absensiTable, "{$detailTable}.absensi_id", '=', "{$absensiTable}.id")
            ->where("{$detailTable}.siswa_id", $siswa->id)
            ->select(
                "{$absensiTable}.pengajaran_id",
                DB::raw("SUM(CASE WHEN {$detailTable}.status = 'hadir' THEN 1 ELSE 0 END) as hadir"),
                DB::raw("SUM(CASE WHEN {$detailTable}.status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN {$detailTable}.status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN {$detailTable}.status = 'alpa' THEN 1 ELSE 0 END) as alpa"),
                DB::raw("COUNT({$detailTable}.id) as total_tercatat")
            )
            ->groupBy("{$absensiTable}.pengajaran_id")
            ->get()
            ->keyBy('pengajaran_id');

        // Total sesi pertemuan yang dibuat guru pada masing-masing pengajaran
        $totalSesiPerPengajaran = DB::table($absensiTable)
            ->whereIn('pengajaran_id', $pengajarans->pluck('id'))
            ->select('pengajaran_id', DB::raw('COUNT(id) as total_sesi'))
            ->groupBy('pengajaran_id')
            ->pluck('total_sesi', 'pengajaran_id');

        // Rata-rata nilai per pengajaran_id
        $avgNilaiPerPengajaran = Nilai::where('siswa_id', $siswa->id)
            ->when($this->filterTahunAjaran !== '', fn($q) => $q->where('tahun_ajaran_id', $this->filterTahunAjaran))
            ->select('pengajaran_id', DB::raw('ROUND(AVG(nilai), 2) as rata_nilai'))
            ->groupBy('pengajaran_id')
            ->pluck('rata_nilai', 'pengajaran_id');

        $rincian = $pengajarans->map(function ($p) use ($rekapAbsensiPerPengajaran, $totalSesiPerPengajaran, $avgNilaiPerPengajaran) {
            $row          = $rekapAbsensiPerPengajaran->get($p->id);
            $hadir        = (int) ($row->hadir ?? 0);
            $izin         = (int) ($row->izin ?? 0);
            $sakit        = (int) ($row->sakit ?? 0);
            $alpa         = (int) ($row->alpa ?? 0);
            $tercatat     = (int) ($row->total_tercatat ?? 0);
            $sesiGuru     = (int) ($totalSesiPerPengajaran[$p->id] ?? 0);

            // Pembagi menggunakan total sesi pertemuan mapel (fallback ke total catatan siswa)
            $pembagi      = $sesiGuru > 0 ? $sesiGuru : $tercatat;
            $persenHadir  = $pembagi > 0 ? round(($hadir / $pembagi) * 100, 1) : 0;

            return [
                'mapel'        => $p->mataPelajaran->nama_mata_pelajaran ?? $p->mataPelajaran->nama ?? '-',
                'kelas'        => $p->kelas->nama_kelas ?? '-',
                'hadir'        => $hadir,
                'izin'         => $izin,
                'sakit'        => $sakit,
                'alpa'         => $alpa,
                'total_sesi'   => $pembagi,
                'persen_hadir' => $persenHadir,
                'rata_nilai'   => $avgNilaiPerPengajaran[$p->id] ?? null,
            ];
        })->values();

        return [
            'siswa'   => $siswa,
            'rincian' => $rincian,
        ];
    }

    public function render()
    {
        $sekolahId       = $this->sekolahId();
        $siswaTable      = (new Siswa)->getTable();
        $absensiTable    = (new Absensi)->getTable();
        $pengajaranTable = (new Pengajaran)->getTable();
        $hasKelasId      = Schema::hasTable($siswaTable) && Schema::hasColumn($siswaTable, 'kelas_id');

        // Helper closure filter status absensi + filter mata pelajaran
        $absensiFilter = function (string $status) use ($absensiTable, $pengajaranTable) {
            return function ($q) use ($status, $absensiTable, $pengajaranTable) {
                $q->where('status', $status);

                if ($this->filterMapel !== '') {
                    $q->whereIn('absensi_id', function ($sub) use ($absensiTable, $pengajaranTable) {
                        $sub->select("{$absensiTable}.id")
                            ->from($absensiTable)
                            ->join($pengajaranTable, "{$absensiTable}.pengajaran_id", '=', "{$pengajaranTable}.id")
                            ->where("{$pengajaranTable}.mata_pelajaran_id", $this->filterMapel);
                    });
                }
            };
        };

        $query = Siswa::query()
            ->where('sekolah_id', $sekolahId)
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('nama_lengkap', 'like', '%' . $this->search . '%')
                        ->orWhere('nis', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterKelas !== '', function ($q) use ($hasKelasId) {
                if ($hasKelasId) {
                    $q->where('kelas_id', $this->filterKelas);
                } else {
                    $q->whereHas('nilais.pengajaran', fn($p) => $p->where('kelas_id', $this->filterKelas));
                }
            })
            ->withAvg([
                'nilais' => function ($q) {
                    if ($this->filterTahunAjaran !== '') {
                        $q->where('tahun_ajaran_id', $this->filterTahunAjaran);
                    }
                    if ($this->filterMapel !== '') {
                        $q->whereHas('pengajaran', fn($p) => $p->where('mata_pelajaran_id', $this->filterMapel));
                    }
                },
            ], 'nilai')
            ->withCount([
                'absensiSiswas as jumlah_hadir' => $absensiFilter('hadir'),
                'absensiSiswas as jumlah_izin'  => $absensiFilter('izin'),
                'absensiSiswas as jumlah_sakit' => $absensiFilter('sakit'),
                'absensiSiswas as jumlah_alpa'  => $absensiFilter('alpa'),
            ])
            ->orderBy('nama_lengkap');

        if (method_exists(new Siswa, 'kelas')) {
            $query->with('kelas:id,nama_kelas');
        }

        $siswas = $query->paginate(10);

        $kelasList = Kelas::where('sekolah_id', $sekolahId)->orderBy('nama_kelas')->get();

        // Daftar mata pelajaran yang diajarkan di sekolah ini
        $mapelList = MataPelajaran::whereIn('id', function ($sub) use ($pengajaranTable, $sekolahId) {
            $sub->select('mata_pelajaran_id')
                ->from($pengajaranTable)
                ->join('kelas', "{$pengajaranTable}.kelas_id", '=', 'kelas.id')
                ->where('kelas.sekolah_id', $sekolahId);
        })
            ->get();

        $tahunAjaranList = TahunAjaran::latest()->get();

        return view('livewire.admin.akademik.rekap-akademik-manager', [
            'siswas'          => $siswas,
            'kelasList'       => $kelasList,
            'mapelList'       => $mapelList,
            'tahunAjaranList' => $tahunAjaranList,
        ]);
    }
}
