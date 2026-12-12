<?php

namespace App\Livewire\Murid;

use App\Models\Absensi;
use App\Models\Kelas;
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

#[\Livewire\Attributes\Layout('murid.layouts.app')]
class DashboardMurid extends Component
{
    private function resolveSiswa(): ?Siswa
    {
        $user = Auth::user();
        if (!$user || !class_exists(Siswa::class) || !Schema::hasTable((new Siswa)->getTable())) {
            return null;
        }

        if (method_exists($user, 'siswa') && $user->siswa) {
            return $user->siswa;
        }

        return Siswa::where('user_id', $user->id)->first();
    }

    private function resolveKelas(?Siswa $siswa, $user): ?Kelas
    {
        if (!class_exists(Kelas::class) || !Schema::hasTable((new Kelas)->getTable())) {
            return null;
        }

        // 1. Cek relasi kelas pada model Siswa (bisa BelongsTo atau BelongsToMany/HasMany)
        if ($siswa && method_exists($siswa, 'kelas')) {
            $relasi = $siswa->kelas;

            if ($relasi instanceof Kelas) {
                return $relasi;
            }

            if ($relasi instanceof Collection && $relasi->isNotEmpty()) {
                return $relasi->firstWhere('pivot.is_active', true)
                    ?? $relasi->firstWhere('is_active', true)
                    ?? $relasi->last();
            }
        }

        // 2. Cek kolom kelas_id langsung pada Siswa atau User
        $kelasId = $siswa?->kelas_id ?? $user?->kelas_id ?? null;
        if ($kelasId && !is_iterable($kelasId)) {
            return Kelas::find($kelasId);
        }

        // 3. Cek relasi kelas pada model User
        if ($user && method_exists($user, 'kelas')) {
            $relasiUser = $user->kelas;

            if ($relasiUser instanceof Kelas) {
                return $relasiUser;
            }

            if ($relasiUser instanceof Collection && $relasiUser->isNotEmpty()) {
                return $relasiUser->last();
            }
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

    private function buildStatistikKehadiran(?Siswa $siswa, Collection $pengajaranIds): array
    {
        $default = [
            'hadir'      => 0,
            'izin'       => 0,
            'sakit'      => 0,
            'alpa'       => 0,
            'total_sesi' => 0,
            'persen'     => 0,
            'segmen'     => [],
        ];

        if (!$siswa || !method_exists($siswa, 'absensiSiswas')) {
            return $default;
        }

        $detailTable  = $siswa->absensiSiswas()->getRelated()->getTable();
        $absensiTable = (new Absensi)->getTable();

        if (!Schema::hasTable($detailTable) || !Schema::hasTable($absensiTable)) {
            return $default;
        }

        $row = DB::table($detailTable)
            ->join($absensiTable, "{$detailTable}.absensi_id", '=', "{$absensiTable}.id")
            ->where("{$detailTable}.siswa_id", $siswa->id)
            ->when($pengajaranIds->isNotEmpty(), fn($q) => $q->whereIn("{$absensiTable}.pengajaran_id", $pengajaranIds))
            ->selectRaw("
                SUM(CASE WHEN {$detailTable}.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN {$detailTable}.status = 'izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN {$detailTable}.status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN {$detailTable}.status = 'alpa' THEN 1 ELSE 0 END) as alpa,
                COUNT({$detailTable}.id) as total
            ")
            ->first();

        $hadir = (int) ($row->hadir ?? 0);
        $izin  = (int) ($row->izin ?? 0);
        $sakit = (int) ($row->sakit ?? 0);
        $alpa  = (int) ($row->alpa ?? 0);
        $total = (int) ($row->total ?? 0);

        $persenHadir = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        $items = [
            ['kode' => 'hadir', 'label' => 'Hadir', 'count' => $hadir, 'color' => '#2a7e49', 'dot' => 'bg-brand-600'],
            ['kode' => 'izin',  'label' => 'Izin',  'count' => $izin,  'color' => '#0ea5e9', 'dot' => 'bg-sky-500'],
            ['kode' => 'sakit', 'label' => 'Sakit', 'count' => $sakit, 'color' => '#f59e0b', 'dot' => 'bg-amber-500'],
            ['kode' => 'alpa',  'label' => 'Alpa',  'count' => $alpa,  'color' => '#f43f5e', 'dot' => 'bg-rose-500'],
        ];

        $circumference    = 263.89;
        $cumulativeOffset = 0;

        $segmen = collect($items)->map(function ($item) use ($total, $circumference, &$cumulativeOffset) {
            $persen     = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0;
            $dashLength = ($persen / 100) * $circumference;
            $offset     = -$cumulativeOffset;
            $cumulativeOffset += $dashLength;

            return array_merge($item, [
                'persen'     => $persen,
                'dashArray'  => round($dashLength, 2) . ' ' . $circumference,
                'dashOffset' => round($offset, 2),
            ]);
        })->all();

        return [
            'hadir'      => $hadir,
            'izin'       => $izin,
            'sakit'      => $sakit,
            'alpa'       => $alpa,
            'total_sesi' => $total,
            'persen'     => $persenHadir,
            'segmen'     => $segmen,
        ];
    }

    private function buildPerformaMapel(?Siswa $siswa, Collection $pengajarans): array
    {
        $default = [
            'perMapel'   => collect(),
            'avgNilai'   => 0,
            'avgUjian'   => 0,
            'avgTugas'   => 0,
            'totalNilai' => 0,
        ];

        if (!$siswa || $pengajarans->isEmpty()) {
            return $default;
        }

        $pengajaranIds = $pengajarans->pluck('id');

        // 1. Rata-rata dari tabel nilais per pengajaran
        $nilaiPerPengajaran = collect();
        if (class_exists(Nilai::class) && Schema::hasTable((new Nilai)->getTable())) {
            $nilaiPerPengajaran = Nilai::where('siswa_id', $siswa->id)
                ->whereIn('pengajaran_id', $pengajaranIds)
                ->select('pengajaran_id', DB::raw('ROUND(AVG(nilai), 1) as rata_nilai'), DB::raw('COUNT(id) as jml'))
                ->groupBy('pengajaran_id')
                ->get()
                ->keyBy('pengajaran_id');

            $default['totalNilai'] = (int) Nilai::where('siswa_id', $siswa->id)
                ->whereIn('pengajaran_id', $pengajaranIds)
                ->count();
        }

        // 2. Fallback & ringkasan rata-rata Tugas
        $tugasAvgPerPengajaran = collect();
        if (class_exists(PengumpulanTugas::class) && Schema::hasTable((new PengumpulanTugas)->getTable())) {
            $tugasTable = (new Tugas)->getTable();
            $kumpulTable = (new PengumpulanTugas)->getTable();

            $tugasRows = DB::table($kumpulTable)
                ->join($tugasTable, "{$kumpulTable}.tugas_id", '=', "{$tugasTable}.id")
                ->where("{$kumpulTable}.siswa_id", $siswa->id)
                ->whereIn("{$tugasTable}.pengajaran_id", $pengajaranIds)
                ->whereNotNull("{$kumpulTable}.nilai")
                ->select(
                    "{$tugasTable}.pengajaran_id",
                    DB::raw("ROUND(AVG(({$kumpulTable}.nilai / NULLIF({$tugasTable}.nilai_maksimal, 0)) * 100), 1) as rata_tugas")
                )
                ->groupBy("{$tugasTable}.pengajaran_id")
                ->get();

            $tugasAvgPerPengajaran = $tugasRows->pluck('rata_tugas', 'pengajaran_id');
            if ($tugasRows->isNotEmpty()) {
                $default['avgTugas'] = round((float) $tugasRows->avg('rata_tugas'), 1);
            }
        }

        // 3. Fallback & ringkasan rata-rata Ujian
        $ujianAvgPerPengajaran = collect();
        if (class_exists(UjianResult::class) && Schema::hasTable((new UjianResult)->getTable())) {
            $ujianTable  = (new Ujian)->getTable();
            $resultTable = (new UjianResult)->getTable();

            $ujianRows = DB::table($resultTable)
                ->join($ujianTable, "{$resultTable}.ujian_id", '=', "{$ujianTable}.id")
                ->where("{$resultTable}.siswa_id", $siswa->id)
                ->whereIn("{$ujianTable}.pengajaran_id", $pengajaranIds)
                ->whereNotNull("{$resultTable}.skor")
                ->select(
                    "{$ujianTable}.pengajaran_id",
                    DB::raw("ROUND(AVG({$resultTable}.skor), 1) as rata_ujian")
                )
                ->groupBy("{$ujianTable}.pengajaran_id")
                ->get();

            $ujianAvgPerPengajaran = $ujianRows->pluck('rata_ujian', 'pengajaran_id');
            if ($ujianRows->isNotEmpty()) {
                $default['avgUjian'] = round((float) $ujianRows->avg('rata_ujian'), 1);
            }
        }

        $perMapel = $pengajarans->map(function ($p) use ($nilaiPerPengajaran, $tugasAvgPerPengajaran, $ujianAvgPerPengajaran) {
            $mapelNama = $p->mataPelajaran->nama_mata_pelajaran ?? $p->mataPelajaran->nama ?? 'Mapel';
            $rowNilai  = $nilaiPerPengajaran->get($p->id);

            $skor = $rowNilai ? (float) $rowNilai->rata_nilai : null;

            // Jika guru belum sinkron ke tabel nilais, hitung gabungan sementara dari tugas & ujian
            if ($skor === null) {
                $komponen = collect([
                    $tugasAvgPerPengajaran->get($p->id),
                    $ujianAvgPerPengajaran->get($p->id),
                ])->filter(fn($v) => $v !== null);

                $skor = $komponen->isNotEmpty() ? round((float) $komponen->avg(), 1) : 0.0;
            }

            return [
                'id'         => $p->id,
                'mapel'      => $mapelNama,
                'kode_pendek' => mb_strimwidth($mapelNama, 0, 12, '…'),
                'guru'       => $p->guru->nama_lengkap ?? $p->guru->nama ?? '-',
                'skor'       => $skor,
                'persen'     => min(100, max(0, round($skor))),
            ];
        });

        $validSkor = $perMapel->pluck('skor')->filter(fn($v) => $v > 0);
        $default['avgNilai'] = $validSkor->isNotEmpty() ? round((float) $validSkor->avg(), 1) : 0;
        $default['perMapel'] = $perMapel;

        return $default;
    }

    public function render()
    {
        $user  = Auth::user();
        $siswa = $this->resolveSiswa();
        $kelas = $this->resolveKelas($siswa, $user);

        $kelasId = $kelas?->id ?? $siswa?->kelas_id ?? $user?->kelas_id ?? null;

        $sekolahId = $siswa?->sekolah_id ?? $user?->sekolah_id ?? $kelas?->sekolah_id ?? null;
        $sekolah   = ($sekolahId && class_exists(Sekolah::class) && Schema::hasTable('sekolahs'))
            ? Sekolah::find($sekolahId)
            : null;

        $pengajarans   = collect();
        $materi        = collect();
        $kuis          = collect();
        $tugasTerbaru  = collect();
        $hasilUjianMap = collect();
        $kumpulTugasMap = collect();

        $stats = [
            'mapel'         => 0,
            'materi'        => 0,
            'tugas_total'   => 0,
            'tugas_belum'   => 0,
            'ujian_total'   => 0,
            'ujian_selesai' => 0,
        ];

        if ($kelasId && class_exists(Pengajaran::class) && Schema::hasTable((new Pengajaran)->getTable())) {
            $pengajarans = Pengajaran::with(['mataPelajaran', 'guru'])
                ->where('kelas_id', $kelasId)
                ->where('is_active', true)
                ->get();

            $pengajaranIds = $pengajarans->pluck('id');
            $stats['mapel'] = $pengajarans->count();

            // 1. Materi Belajar
            if ($pengajaranIds->isNotEmpty() && class_exists(Materi::class) && Schema::hasTable((new Materi)->getTable())) {
                $materiQuery = Materi::whereIn('pengajaran_id', $pengajaranIds);
                $stats['materi'] = (clone $materiQuery)->count();

                $materi = (clone $materiQuery)
                    ->with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
                    ->latest()
                    ->take(5)
                    ->get();
            }

            // 2. Kuis & Ujian (published / aktif)
            if ($pengajaranIds->isNotEmpty() && class_exists(Ujian::class) && Schema::hasTable((new Ujian)->getTable())) {
                $kuisQuery = Ujian::whereIn('pengajaran_id', $pengajaranIds)
                    ->whereIn('status', ['published', 'aktif']);

                $stats['ujian_total'] = (clone $kuisQuery)->count();

                $kuis = (clone $kuisQuery)
                    ->with(['pengajaran.mataPelajaran'])
                    ->withCount('questions')
                    ->latest()
                    ->take(5)
                    ->get();

                if ($siswa && class_exists(UjianResult::class) && Schema::hasTable((new UjianResult)->getTable())) {
                    $allUjianIds = (clone $kuisQuery)->pluck('id');
                    $hasilUjianMap = UjianResult::where('siswa_id', $siswa->id)
                        ->whereIn('ujian_id', $allUjianIds)
                        ->get()
                        ->keyBy('ujian_id');

                    $stats['ujian_selesai'] = $hasilUjianMap->where('status', 'selesai')->count();
                }
            }

            // 3. Tugas Siswa
            if ($pengajaranIds->isNotEmpty() && class_exists(Tugas::class) && Schema::hasTable((new Tugas)->getTable())) {
                $tugasTable = (new Tugas)->getTable();
                $tugasQuery = Tugas::whereIn('pengajaran_id', $pengajaranIds)
                    ->when(Schema::hasColumn($tugasTable, 'is_active'), fn($q) => $q->where('is_active', true));

                $allTugasIds = (clone $tugasQuery)->pluck('id');
                $stats['tugas_total'] = $allTugasIds->count();

                if ($siswa && $allTugasIds->isNotEmpty() && class_exists(PengumpulanTugas::class) && Schema::hasTable((new PengumpulanTugas)->getTable())) {
                    $kumpulTugasMap = PengumpulanTugas::where('siswa_id', $siswa->id)
                        ->whereIn('tugas_id', $allTugasIds)
                        ->get()
                        ->keyBy('tugas_id');
                }

                $stats['tugas_belum'] = max(0, $stats['tugas_total'] - $kumpulTugasMap->count());

                $tugasTerbaru = (clone $tugasQuery)
                    ->with(['pengajaran.mataPelajaran'])
                    ->orderByRaw('CASE WHEN deadline >= NOW() THEN 0 ELSE 1 END')
                    ->orderBy('deadline')
                    ->take(5)
                    ->get();
            }
        } else {
            $pengajaranIds = collect();
        }

        return view('livewire.siswa.dashboard-murid', [
            'siswa'            => $siswa,
            'kelas'            => $kelas,
            'sekolah'          => $sekolah,
            'tahunAjaranAktif' => $this->resolveTahunAjaranAktif(),
            'stats'            => $stats,
            'kehadiran'        => $this->buildStatistikKehadiran($siswa, $pengajaranIds),
            'performa'         => $this->buildPerformaMapel($siswa, $pengajarans),
            'materi'           => $materi,
            'kuis'             => $kuis,
            'tugasTerbaru'     => $tugasTerbaru,
            'hasilUjianMap'    => $hasilUjianMap,
            'kumpulTugasMap'   => $kumpulTugasMap,
        ])->title('Dashboard Murid');
    }
}
