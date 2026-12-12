<?php

namespace App\Livewire\Admin;

use App\Models\Diskusi_materi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\PpdbPendaftar;
use App\Models\PpdbPeriods;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use App\Models\UjianResult;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class DashboardComponent extends Component
{
    public array $stats = [];
    public string $filterJenisNilai = '';
    public string $filterDiskusi = 'all';

    private function resolveSekolahId(): ?int
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $sekolahId = null;

        if (method_exists($user, 'userRoles')) {
            $sekolahId = $user->userRoles()
                ->whereHas('role', function ($query) {
                    $query->where('nama_role', 'admin');
                })
                ->value('sekolah_id');
        }

        if (empty($sekolahId) && !empty($user->sekolah_id)) {
            $sekolahId = $user->sekolah_id;
        }

        return $sekolahId ? (int) $sekolahId : null;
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

    private function buildAnalisisNilai(?int $sekolahId): array
    {
        $default = [
            'jenisOptions'       => collect(),
            'perKelas'           => collect(),
            'distribusi'         => [],
            'totalDataNilai'     => 0,
            'rataRataNilai'      => 0,
            'persentaseTuntas'   => 0,
            'avgUjian'           => 0,
            'totalUjianSelesai'  => 0,
            'avgTugas'           => 0,
            'totalTugasDinilai'  => 0,
        ];

        if (!$sekolahId) {
            return $default;
        }

        $kelasTable      = (new Kelas)->getTable();
        $pengajaranTable = (new Pengajaran)->getTable();

        // 1. Analisis Tabel Nilai (nilais)
        if (class_exists(Nilai::class) && Schema::hasTable((new Nilai)->getTable())) {
            $nilaiTable = (new Nilai)->getTable();

            $baseNilaiQuery = DB::table($nilaiTable)
                ->join($pengajaranTable, "{$nilaiTable}.pengajaran_id", '=', "{$pengajaranTable}.id")
                ->join($kelasTable, "{$pengajaranTable}.kelas_id", '=', "{$kelasTable}.id")
                ->where("{$kelasTable}.sekolah_id", $sekolahId)
                ->whereNotNull("{$nilaiTable}.nilai");

            // Opsi filter jenis_nilai yang tersedia di sekolah ini
            $default['jenisOptions'] = (clone $baseNilaiQuery)
                ->whereNotNull("{$nilaiTable}.jenis_nilai")
                ->where("{$nilaiTable}.jenis_nilai", '!=', '')
                ->distinct()
                ->orderBy("{$nilaiTable}.jenis_nilai")
                ->pluck("{$nilaiTable}.jenis_nilai");

            $filteredNilaiQuery = (clone $baseNilaiQuery)
                ->when($this->filterJenisNilai !== '', function ($q) use ($nilaiTable) {
                    $q->where("{$nilaiTable}.jenis_nilai", $this->filterJenisNilai);
                });

            // Grafik Batang: Rata-rata nilai per kelas
            $aggPerKelas = (clone $filteredNilaiQuery)
                ->select(
                    "{$kelasTable}.id as kelas_id",
                    DB::raw("ROUND(AVG({$nilaiTable}.nilai), 1) as rata_rata"),
                    DB::raw("COUNT({$nilaiTable}.id) as jumlah_data")
                )
                ->groupBy("{$kelasTable}.id")
                ->get()
                ->keyBy('kelas_id');

            $allKelas = Kelas::where('sekolah_id', $sekolahId)
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas']);

            $default['perKelas'] = $allKelas->map(function ($k) use ($aggPerKelas) {
                $row = $aggPerKelas->get($k->id);
                $avg = $row ? (float) $row->rata_rata : 0.0;

                return [
                    'id'          => $k->id,
                    'nama_kelas'  => $k->nama_kelas,
                    'rata_rata'   => $avg,
                    'jumlah_data' => $row ? (int) $row->jumlah_data : 0,
                    'persen'      => min(100, max(0, round($avg))),
                ];
            });

            // Grafik Persentase: Distribusi predikat & ketuntasan (KKM 75)
            $summary = (clone $filteredNilaiQuery)
                ->selectRaw("
                    COUNT({$nilaiTable}.id) as total,
                    ROUND(AVG({$nilaiTable}.nilai), 1) as avg_nilai,
                    SUM(CASE WHEN {$nilaiTable}.nilai >= 85 THEN 1 ELSE 0 END) as predikat_a,
                    SUM(CASE WHEN {$nilaiTable}.nilai >= 75 AND {$nilaiTable}.nilai < 85 THEN 1 ELSE 0 END) as predikat_b,
                    SUM(CASE WHEN {$nilaiTable}.nilai >= 65 AND {$nilaiTable}.nilai < 75 THEN 1 ELSE 0 END) as predikat_c,
                    SUM(CASE WHEN {$nilaiTable}.nilai < 65 THEN 1 ELSE 0 END) as predikat_d,
                    SUM(CASE WHEN {$nilaiTable}.nilai >= 75 THEN 1 ELSE 0 END) as total_tuntas
                ")
                ->first();

            $total = (int) ($summary->total ?? 0);
            $default['totalDataNilai'] = $total;
            $default['rataRataNilai']  = (float) ($summary->avg_nilai ?? 0);
            $default['persentaseTuntas'] = $total > 0
                ? round(((int) $summary->total_tuntas / $total) * 100, 1)
                : 0;

            $items = [
                [
                    'kode'   => 'A',
                    'label'  => 'Sangat Baik (85–100)',
                    'count'  => (int) ($summary->predikat_a ?? 0),
                    'color'  => '#2a7e49', // brand-600
                    'dot'    => 'bg-brand-600',
                    'badge'  => 'bg-brand-50 text-brand-700',
                ],
                [
                    'kode'   => 'B',
                    'label'  => 'Baik (75–84)',
                    'count'  => (int) ($summary->predikat_b ?? 0),
                    'color'  => '#0ea5e9', // sky-500
                    'dot'    => 'bg-sky-500',
                    'badge'  => 'bg-sky-50 text-sky-700',
                ],
                [
                    'kode'   => 'C',
                    'label'  => 'Cukup (65–74)',
                    'count'  => (int) ($summary->predikat_c ?? 0),
                    'color'  => '#f59e0b', // amber-500
                    'dot'    => 'bg-amber-500',
                    'badge'  => 'bg-amber-50 text-amber-700',
                ],
                [
                    'kode'   => 'D',
                    'label'  => 'Perlu Bimbingan (< 65)',
                    'count'  => (int) ($summary->predikat_d ?? 0),
                    'color'  => '#f43f5e', // rose-500
                    'dot'    => 'bg-rose-500',
                    'badge'  => 'bg-rose-50 text-rose-700',
                ],
            ];

            // Hitung persentase & offset segmen SVG Donut (keliling lingkaran r=42 -> 2 * pi * 42 = 263.89)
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

        // 2. Rata-rata Skor Ujian CBT (ujian_results)
        if (class_exists(UjianResult::class) && Schema::hasTable((new UjianResult)->getTable())) {
            $ujianStats = UjianResult::whereNotNull('skor')
                ->whereHas('ujian.pengajaran.kelas', function ($q) use ($sekolahId) {
                    $q->where('sekolah_id', $sekolahId);
                })
                ->selectRaw('COUNT(id) as total, ROUND(AVG(skor), 1) as avg_skor')
                ->first();

            $default['avgUjian']          = (float) ($ujianStats->avg_skor ?? 0);
            $default['totalUjianSelesai'] = (int) ($ujianStats->total ?? 0);
        }

        // 3. Rata-rata Nilai Tugas (pengumpulan_tugas)
        if (class_exists(PengumpulanTugas::class) && Schema::hasTable((new PengumpulanTugas)->getTable())) {
            $tugasStats = PengumpulanTugas::whereNotNull('nilai')
                ->whereHas('tugas.pengajaran.kelas', function ($q) use ($sekolahId) {
                    $q->where('sekolah_id', $sekolahId);
                })
                ->selectRaw('COUNT(id) as total, ROUND(AVG(nilai), 1) as avg_nilai')
                ->first();

            $default['avgTugas']          = (float) ($tugasStats->avg_nilai ?? 0);
            $default['totalTugasDinilai'] = (int) ($tugasStats->total ?? 0);
        }

        return $default;
    }

    public function render()
    {
        $sekolahId = $this->resolveSekolahId();
        $sekolah = ($sekolahId && class_exists(Sekolah::class) && Schema::hasTable('sekolahs'))
            ? Sekolah::with('yayasan:id,nama_yayasan')->find($sekolahId)
            : null;

        // Default aman: tidak menampilkan data lintas sekolah
        $this->stats = [
            'guru'   => 0,
            'siswa'  => 0,
            'kelas'  => 0,
            'materi' => 0,
            'ujian'  => 0,
        ];

        $latestDiskusi = collect();
        $totalDiskusiSekolah = 0;
        $ppdbAktif = null;
        $totalPendaftarPpdb = 0;

        if ($sekolahId) {
            $this->stats = [
                'guru'  => Guru::where('sekolah_id', $sekolahId)->count(),
                'siswa' => Siswa::where('sekolah_id', $sekolahId)->count(),
                'kelas' => Kelas::where('sekolah_id', $sekolahId)->count(),

                'materi' => Materi::whereHas('pengajaran', function ($query) use ($sekolahId) {
                    $query->whereHas('kelas', function ($kelasQuery) use ($sekolahId) {
                        $kelasQuery->where('sekolah_id', $sekolahId);
                    });
                })->count(),

                'ujian' => Ujian::whereHas('pengajaran.kelas', function ($query) use ($sekolahId) {
                    $query->where('sekolah_id', $sekolahId);
                })->count(),
            ];

            // Perbaikan Query Diskusi Materi
            if (class_exists(Diskusi_materi::class) && Schema::hasTable((new Diskusi_materi)->getTable())) {
                $baseDiskusiQuery = Diskusi_materi::whereHas('materi.pengajaran.kelas', function ($query) use ($sekolahId) {
                    $query->where('sekolah_id', $sekolahId);
                });

                $totalDiskusiSekolah = (clone $baseDiskusiQuery)->count();

                $latestDiskusi = (clone $baseDiskusiQuery)
                    ->with([
                        'user',
                        'materi.pengajaran.kelas',
                        'parent.user',
                    ])
                    ->withCount('replies')
                    ->when($this->filterDiskusi === 'utama', fn($q) => $q->whereNull('parent_id'))
                    ->when($this->filterDiskusi === 'balasan', fn($q) => $q->whereNotNull('parent_id'))
                    ->latest()
                    ->take(5)
                    ->get();
            }

            // Informasi PPDB khusus unit sekolah admin ini
            if (class_exists(PpdbPeriods::class) && Schema::hasTable('ppdb_periods')) {
                $ppdbQuery = PpdbPeriods::where('sekolah_id', $sekolahId)
                    ->whereRaw('LOWER(status) IN (?, ?, ?, ?, ?, ?)', ['aktif', 'buka', 'dibuka', 'open', 'active', '1'])
                    ->orderByDesc('tanggal_mulai');

                if (class_exists(PpdbPendaftar::class) && Schema::hasTable((new PpdbPendaftar)->getTable())) {
                    $ppdbQuery->withCount('pendaftars');

                    $pendaftarTable = (new PpdbPendaftar)->getTable();
                    if (Schema::hasColumn($pendaftarTable, 'sekolah_id')) {
                        $totalPendaftarPpdb = PpdbPendaftar::where('sekolah_id', $sekolahId)->count();
                    } elseif (Schema::hasColumn($pendaftarTable, 'ppdb_period_id')) {
                        $periodIds = PpdbPeriods::where('sekolah_id', $sekolahId)->pluck('id');
                        $totalPendaftarPpdb = PpdbPendaftar::whereIn('ppdb_period_id', $periodIds)->count();
                    }
                }

                $ppdbAktif = $ppdbQuery->first();
            }
        }

        return view('livewire.admin.dashboard-component', [
            'sekolah'             => $sekolah,
            'tahunAjaranAktif'    => $this->resolveTahunAjaranAktif(),
            'latestDiskusi'       => $latestDiskusi,
            'totalDiskusiSekolah' => $totalDiskusiSekolah,
            'ppdbAktif'           => $ppdbAktif,
            'totalPendaftarPpdb'  => $totalPendaftarPpdb,
            'analisisNilai'       => $this->buildAnalisisNilai($sekolahId),
        ])
            ->layout('admin.layouts.app')
            ->title('Dashboard Admin');
    }
}
