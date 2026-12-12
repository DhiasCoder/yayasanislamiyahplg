<?php

namespace App\Livewire\Guru;

use App\Models\Absensi;
use App\Models\Diskusi_materi;
use App\Models\Guru;
use App\Models\Materi;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\Ujian;
use App\Models\UjianResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class DashboardGuruComponent extends Component
{
    public string $filterJenisNilai = '';

    private function resolveGuru(): ?Guru
    {
        $user = Auth::user();
        if (!$user || !class_exists(Guru::class) || !Schema::hasTable((new Guru)->getTable())) {
            return null;
        }

        if (method_exists($user, 'guru') && $user->guru) {
            return $user->guru;
        }

        return Guru::where('user_id', $user->id)->first();
    }

    private function resolveSekolah(?Guru $guru): ?Sekolah
    {
        $user = Auth::user();
        $sekolahId = $guru?->sekolah_id ?? $user?->sekolah_id ?? null;

        if (empty($sekolahId) && $user && method_exists($user, 'userRoles')) {
            $sekolahId = $user->userRoles()
                ->whereHas('role', fn($q) => $q->where('nama_role', 'guru'))
                ->value('sekolah_id');
        }

        if ($sekolahId && class_exists(Sekolah::class) && Schema::hasTable('sekolahs')) {
            return Sekolah::with('yayasan:id,nama_yayasan')->find($sekolahId);
        }

        return null;
    }

    private function resolveTahunAjaranAktif(): string
    {
        if (!class_exists(TahunAjaran::class) || !Schema::hasTable((new TahunAjaran)->getTable())) {
            return date('Y') . '/' . (date('Y') + 1);
        }

        $table = (new TahunAjaran)->getTable();
        $query = TahunAjaran::query();

        if (Schema::hasColumn($table, 'is_active')) {
            $query->where('is_active', true);
        } elseif (Schema::hasColumn($table, 'status')) {
            $query->whereIn('status', ['aktif', 'active', '1', 1]);
        }

        $ta = $query->latest()->first();

        if (!$ta) {
            return date('Y') . '/' . (date('Y') + 1);
        }

        return $ta->nama ?? $ta->tahun_ajaran ?? $ta->tahun ?? (date('Y') . '/' . (date('Y') + 1));
    }

    private function buildAnalisisNilaiGuru(Collection $pengajarans): array
    {
        $default = [
            'jenisOptions'      => collect(),
            'perPengajaran'     => collect(),
            'distribusi'        => [],
            'totalDataNilai'    => 0,
            'rataRataNilai'     => 0,
            'persentaseTuntas'  => 0,
            'avgUjian'          => 0,
            'totalUjianSelesai' => 0,
            'avgTugas'          => 0,
            'totalTugasDinilai' => 0,
        ];

        $pengajaranIds = $pengajarans->pluck('id');
        if ($pengajaranIds->isEmpty()) {
            return $default;
        }

        // 1. Analisis dari tabel Nilai (nilais) milik pengajaran guru
        if (class_exists(Nilai::class) && Schema::hasTable((new Nilai)->getTable())) {
            $nilaiTable = (new Nilai)->getTable();

            $baseQuery = DB::table($nilaiTable)
                ->whereIn('pengajaran_id', $pengajaranIds)
                ->whereNotNull('nilai');

            $default['jenisOptions'] = (clone $baseQuery)
                ->whereNotNull('jenis_nilai')
                ->where('jenis_nilai', '!=', '')
                ->distinct()
                ->orderBy('jenis_nilai')
                ->pluck('jenis_nilai');

            $filteredQuery = (clone $baseQuery)
                ->when($this->filterJenisNilai !== '', fn($q) => $q->where('jenis_nilai', $this->filterJenisNilai));

            // Grafik Batang: Rata-rata nilai per Kelas & Mapel yang diampu
            $aggPerPengajaran = (clone $filteredQuery)
                ->select(
                    'pengajaran_id',
                    DB::raw('ROUND(AVG(nilai), 1) as rata_rata'),
                    DB::raw('COUNT(id) as jumlah_data')
                )
                ->groupBy('pengajaran_id')
                ->get()
                ->keyBy('pengajaran_id');

            $default['perPengajaran'] = $pengajarans->map(function ($p) use ($aggPerPengajaran) {
                $row  = $aggPerPengajaran->get($p->id);
                $avg  = $row ? (float) $row->rata_rata : 0.0;
                $kelas = $p->kelas->nama_kelas ?? 'Kelas';
                $mapel = $p->mataPelajaran->nama_mata_pelajaran ?? $p->mataPelajaran->nama ?? 'Mapel';

                return [
                    'id'          => $p->id,
                    'label_pendek' => $kelas,
                    'label_lengkap' => "{$kelas} • {$mapel}",
                    'mapel'       => $mapel,
                    'rata_rata'   => $avg,
                    'jumlah_data' => $row ? (int) $row->jumlah_data : 0,
                    'persen'      => min(100, max(0, round($avg))),
                ];
            });

            // Grafik Persentase: Distribusi predikat & ketuntasan (KKM 75)
            $summary = (clone $filteredQuery)
                ->selectRaw("
                    COUNT(id) as total,
                    ROUND(AVG(nilai), 1) as avg_nilai,
                    SUM(CASE WHEN nilai >= 85 THEN 1 ELSE 0 END) as predikat_a,
                    SUM(CASE WHEN nilai >= 75 AND nilai < 85 THEN 1 ELSE 0 END) as predikat_b,
                    SUM(CASE WHEN nilai >= 65 AND nilai < 75 THEN 1 ELSE 0 END) as predikat_c,
                    SUM(CASE WHEN nilai < 65 THEN 1 ELSE 0 END) as predikat_d,
                    SUM(CASE WHEN nilai >= 75 THEN 1 ELSE 0 END) as total_tuntas
                ")
                ->first();

            $total = (int) ($summary->total ?? 0);
            $default['totalDataNilai']   = $total;
            $default['rataRataNilai']    = (float) ($summary->avg_nilai ?? 0);
            $default['persentaseTuntas'] = $total > 0
                ? round(((int) $summary->total_tuntas / $total) * 100, 1)
                : 0;

            $items = [
                [
                    'kode'  => 'A',
                    'label' => 'Sangat Baik (85–100)',
                    'count' => (int) ($summary->predikat_a ?? 0),
                    'color' => '#2a7e49',
                    'dot'   => 'bg-brand-600',
                ],
                [
                    'kode'  => 'B',
                    'label' => 'Baik (75–84)',
                    'count' => (int) ($summary->predikat_b ?? 0),
                    'color' => '#0ea5e9',
                    'dot'   => 'bg-sky-500',
                ],
                [
                    'kode'  => 'C',
                    'label' => 'Cukup (65–74)',
                    'count' => (int) ($summary->predikat_c ?? 0),
                    'color' => '#f59e0b',
                    'dot'   => 'bg-amber-500',
                ],
                [
                    'kode'  => 'D',
                    'label' => 'Perlu Bimbingan (< 65)',
                    'count' => (int) ($summary->predikat_d ?? 0),
                    'color' => '#f43f5e',
                    'dot'   => 'bg-rose-500',
                ],
            ];

            $circumference = 263.89;
            $cumulativeOffset = 0;

            $default['distribusi'] = collect($items)->map(function ($item) use ($total, $circumference, &$cumulativeOffset) {
                $persen = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0;
                $dashLength = ($persen / 100) * $circumference;
                $offset = -$cumulativeOffset;
                $cumulativeOffset += $dashLength;

                return array_merge($item, [
                    'persen'     => $persen,
                    'dashArray'  => round($dashLength, 2) . ' ' . $circumference,
                    'dashOffset' => round($offset, 2),
                ]);
            })->all();
        }

        // 2. Rata-rata Skor Ujian CBT pada pengajaran guru
        if (class_exists(UjianResult::class) && Schema::hasTable((new UjianResult)->getTable())) {
            $ujianStats = UjianResult::whereNotNull('skor')
                ->whereHas('ujian', fn($q) => $q->whereIn('pengajaran_id', $pengajaranIds))
                ->selectRaw('COUNT(id) as total, ROUND(AVG(skor), 1) as avg_skor')
                ->first();

            $default['avgUjian']          = (float) ($ujianStats->avg_skor ?? 0);
            $default['totalUjianSelesai'] = (int) ($ujianStats->total ?? 0);
        }

        // 3. Rata-rata Nilai Tugas pada pengajaran guru
        if (class_exists(PengumpulanTugas::class) && Schema::hasTable((new PengumpulanTugas)->getTable())) {
            $tugasStats = PengumpulanTugas::whereNotNull('nilai')
                ->whereHas('tugas', fn($q) => $q->whereIn('pengajaran_id', $pengajaranIds))
                ->selectRaw('COUNT(id) as total, ROUND(AVG(nilai), 1) as avg_nilai')
                ->first();

            $default['avgTugas']          = (float) ($tugasStats->avg_nilai ?? 0);
            $default['totalTugasDinilai'] = (int) ($tugasStats->total ?? 0);
        }

        return $default;
    }

    public function render()
    {
        $guru    = $this->resolveGuru();
        $sekolah = $this->resolveSekolah($guru);

        $stats = [
            'kelas'        => 0,
            'siswa'        => 0,
            'materi'       => 0,
            'tugas'        => 0,
            'belum_dinilai' => 0,
            'ujian'        => 0,
        ];

        $pengajarans         = collect();
        $tugasPerluDinilai   = collect();
        $latestDiskusi       = collect();
        $recentAbsensis      = collect();

        if ($guru && class_exists(Pengajaran::class) && Schema::hasTable((new Pengajaran)->getTable())) {
            $pengajaranTable = (new Pengajaran)->getTable();
            $hasIsActive     = Schema::hasColumn($pengajaranTable, 'is_active');

            $pengajaranQuery = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
                ->withCount('materi')
                ->where('guru_id', $guru->id);

            $activePengajarans = $hasIsActive
                ? (clone $pengajaranQuery)->where('is_active', true)->get()
                : collect();

            $pengajarans = $activePengajarans->isNotEmpty()
                ? $activePengajarans
                : $pengajaranQuery->get();

            $pengajaranIds = $pengajarans->pluck('id');
            $kelasIds      = $pengajarans->pluck('kelas_id')->filter()->unique();

            $totalSiswa = 0;
            if ($kelasIds->isNotEmpty() && class_exists(Siswa::class) && Schema::hasTable((new Siswa)->getTable())) {
                $siswaTable = (new Siswa)->getTable();
                if (Schema::hasColumn($siswaTable, 'kelas_id')) {
                    $totalSiswa = Siswa::whereIn('kelas_id', $kelasIds)->count();
                } elseif ($sekolah) {
                    $totalSiswa = Siswa::where('sekolah_id', $sekolah->id)->count();
                }
            }

            $totalMateri = ($pengajaranIds->isNotEmpty() && class_exists(Materi::class) && Schema::hasTable((new Materi)->getTable()))
                ? Materi::whereIn('pengajaran_id', $pengajaranIds)->count()
                : 0;

            $totalTugas = ($pengajaranIds->isNotEmpty() && class_exists(Tugas::class) && Schema::hasTable((new Tugas)->getTable()))
                ? Tugas::whereIn('pengajaran_id', $pengajaranIds)->count()
                : 0;

            $totalUjian = ($pengajaranIds->isNotEmpty() && class_exists(Ujian::class) && Schema::hasTable((new Ujian)->getTable()))
                ? Ujian::whereIn('pengajaran_id', $pengajaranIds)->count()
                : 0;

            $belumDinilaiCount = 0;
            if ($pengajaranIds->isNotEmpty() && class_exists(PengumpulanTugas::class) && Schema::hasTable((new PengumpulanTugas)->getTable())) {
                $belumDinilaiQuery = PengumpulanTugas::whereNull('nilai')
                    ->whereHas('tugas', fn($q) => $q->whereIn('pengajaran_id', $pengajaranIds));

                $belumDinilaiCount = (clone $belumDinilaiQuery)->count();

                $tugasPerluDinilai = (clone $belumDinilaiQuery)
                    ->with(['siswa', 'tugas.pengajaran.kelas', 'tugas.pengajaran.mataPelajaran'])
                    ->latest('tanggal_pengumpulan')
                    ->take(5)
                    ->get();
            }

            if ($pengajaranIds->isNotEmpty() && class_exists(Diskusi_materi::class) && Schema::hasTable((new Diskusi_materi)->getTable())) {
                $latestDiskusi = Diskusi_materi::with(['user', 'materi.pengajaran.kelas', 'parent.user'])
                    ->withCount('replies')
                    ->whereHas('materi', fn($q) => $q->whereIn('pengajaran_id', $pengajaranIds))
                    ->latest()
                    ->take(5)
                    ->get();
            }

            if ($pengajaranIds->isNotEmpty() && class_exists(Absensi::class) && Schema::hasTable((new Absensi)->getTable())) {
                $absensiQuery = Absensi::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
                    ->whereIn('pengajaran_id', $pengajaranIds)
                    ->latest('tanggal')
                    ->take(4);

                if (method_exists(new Absensi, 'detailAbsensis')) {
                    $absensiQuery->withCount([
                        'detailAbsensis as total_absen',
                        'detailAbsensis as total_hadir' => fn($q) => $q->where('status', 'hadir'),
                    ]);
                }

                $recentAbsensis = $absensiQuery->get();
            }

            $stats = [
                'kelas'         => $kelasIds->count(),
                'siswa'         => $totalSiswa,
                'materi'        => $totalMateri,
                'tugas'         => $totalTugas,
                'belum_dinilai' => $belumDinilaiCount,
                'ujian'         => $totalUjian,
            ];
        }

        return view('livewire.guru.dashboard-guru-component', [
            'guru'              => $guru,
            'sekolah'           => $sekolah,
            'tahunAjaranAktif'  => $this->resolveTahunAjaranAktif(),
            'stats'             => $stats,
            'pengajarans'       => $pengajarans,
            'tugasPerluDinilai' => $tugasPerluDinilai,
            'latestDiskusi'     => $latestDiskusi,
            'recentAbsensis'    => $recentAbsensis,
            'analisisNilai'     => $this->buildAnalisisNilaiGuru($pengajarans),
        ])
            ->layout('guru.layouts.app')
            ->title('Dashboard Guru');
    }
}
