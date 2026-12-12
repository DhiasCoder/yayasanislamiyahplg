<?php

namespace App\Livewire\Superadmin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PpdbPendaftar;
use App\Models\PpdbPeriods;
use App\Models\Role;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Yayasan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class DashboardSuperadmin extends Component
{
    public string $filterYayasan = '';

    private function resolveUserModel(): ?string
    {
        if (class_exists(\App\Models\User::class)) {
            return \App\Models\User::class;
        }

        if (class_exists(\App\Models\User::class)) {
            return \App\Models\User::class;
        }

        return null;
    }

    public function getTahunAjaranAktifProperty(): ?string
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

    public function getSummaryStatsProperty(): array
    {
        $totalYayasan = class_exists(Yayasan::class) && Schema::hasTable('yayasans')
            ? Yayasan::count()
            : 0;

        $totalSekolah = 0;
        $sekolahAktif = 0;
        if (class_exists(Sekolah::class) && Schema::hasTable('sekolahs')) {
            $totalSekolah = Sekolah::count();
            $sekolahAktif = Schema::hasColumn('sekolahs', 'is_active')
                ? Sekolah::where('is_active', true)->count()
                : $totalSekolah;
        }

        $totalSiswa = 0;
        if (class_exists(Siswa::class) && Schema::hasTable((new Siswa)->getTable())) {
            $siswaTable = (new Siswa)->getTable();
            $query = Siswa::query();
            if (Schema::hasColumn($siswaTable, 'status')) {
                $query->where('status', 'aktif');
            }
            $totalSiswa = $query->count();
        }

        $totalGuru = 0;
        if (class_exists(Guru::class) && Schema::hasTable((new Guru)->getTable())) {
            $guruTable = (new Guru)->getTable();
            $query = Guru::query();
            if (Schema::hasColumn($guruTable, 'is_active')) {
                $query->where('is_active', true);
            }
            $totalGuru = $query->count();
        }

        $totalUsers = 0;
        $userModel = $this->resolveUserModel();
        if ($userModel && Schema::hasTable((new $userModel)->getTable())) {
            $totalUsers = $userModel::count();
        }

        $totalPendaftarPpdb = 0;
        if (class_exists(PpdbPendaftar::class) && Schema::hasTable((new PpdbPendaftar)->getTable())) {
            $totalPendaftarPpdb = PpdbPendaftar::count();
        }

        return [
            'yayasan'        => $totalYayasan,
            'sekolah_total'  => $totalSekolah,
            'sekolah_aktif'  => $sekolahAktif,
            'siswa'          => $totalSiswa,
            'guru'           => $totalGuru,
            'users'          => $totalUsers,
            'ppdb_pendaftar' => $totalPendaftarPpdb,
        ];
    }

    public function getUnitSekolahListProperty(): Collection
    {
        if (!class_exists(Sekolah::class) || !Schema::hasTable('sekolahs')) {
            return collect();
        }

        $hasSiswa = class_exists(Siswa::class) && Schema::hasTable((new Siswa)->getTable());
        $hasGuru  = class_exists(Guru::class) && Schema::hasTable((new Guru)->getTable());
        $hasKelas = class_exists(Kelas::class) && Schema::hasTable((new Kelas)->getTable());
        $hasPpdb  = class_exists(PpdbPeriods::class) && Schema::hasTable('ppdb_periods');

        return Sekolah::with('yayasan:id,nama_yayasan')
            ->when($this->filterYayasan !== '', fn($q) => $q->where('yayasan_id', $this->filterYayasan))
            ->orderBy('id')
            ->get()
            ->map(function (Sekolah $sekolah) use ($hasSiswa, $hasGuru, $hasKelas, $hasPpdb) {
                $siswaCount = 0;
                if ($hasSiswa && Schema::hasColumn((new Siswa)->getTable(), 'sekolah_id')) {
                    $q = Siswa::where('sekolah_id', $sekolah->id);
                    if (Schema::hasColumn((new Siswa)->getTable(), 'status')) {
                        $q->where('status', 'aktif');
                    }
                    $siswaCount = $q->count();
                }

                $guruCount = 0;
                if ($hasGuru && Schema::hasColumn((new Guru)->getTable(), 'sekolah_id')) {
                    $q = Guru::where('sekolah_id', $sekolah->id);
                    if (Schema::hasColumn((new Guru)->getTable(), 'is_active')) {
                        $q->where('is_active', true);
                    }
                    $guruCount = $q->count();
                }

                $kelasCount = ($hasKelas && Schema::hasColumn((new Kelas)->getTable(), 'sekolah_id'))
                    ? Kelas::where('sekolah_id', $sekolah->id)->count()
                    : 0;

                $ppdbAktif = $hasPpdb
                    ? PpdbPeriods::where('sekolah_id', $sekolah->id)
                    ->whereRaw('LOWER(status) IN (?, ?, ?, ?, ?, ?)', ['aktif', 'buka', 'dibuka', 'open', 'active', '1'])
                    ->first()
                    : null;

                return [
                    'id'           => $sekolah->id,
                    'nama_sekolah' => $sekolah->nama_sekolah,
                    'jenjang'      => strtoupper((string) $sekolah->jenjang),
                    'kode_sekolah' => $sekolah->kode_sekolah ?? null,
                    'logo'         => $sekolah->logo ?? null,
                    'yayasan'      => $sekolah->yayasan->nama_yayasan ?? 'Yayasan Islamiyah Palembang',
                    'is_active'    => (bool) ($sekolah->is_active ?? true),
                    'siswa_count'  => $siswaCount,
                    'guru_count'   => $guruCount,
                    'kelas_count'  => $kelasCount,
                    'ppdb_aktif'   => $ppdbAktif?->nama,
                ];
            });
    }

    public function getActivePpdbListProperty(): Collection
    {
        if (!class_exists(PpdbPeriods::class) || !Schema::hasTable('ppdb_periods')) {
            return collect();
        }

        $query = PpdbPeriods::with('sekolah:id,nama_sekolah,jenjang')
            ->whereRaw('LOWER(status) IN (?, ?, ?, ?, ?, ?)', ['aktif', 'buka', 'dibuka', 'open', 'active', '1'])
            ->orderByDesc('tanggal_mulai');

        if (class_exists(PpdbPendaftar::class) && Schema::hasTable((new PpdbPendaftar)->getTable())) {
            $query->withCount('pendaftars');
        }

        return $query->limit(5)->get();
    }

    public function getRoleDistribusiProperty(): Collection
    {
        if (!class_exists(Role::class) || !Schema::hasTable('roles')) {
            return collect();
        }

        return Role::withCount('users')
            ->orderByDesc('users_count')
            ->limit(6)
            ->get();
    }

    public function getRecentUsersProperty(): Collection
    {
        $userModel = $this->resolveUserModel();
        if (!$userModel || !Schema::hasTable((new $userModel)->getTable())) {
            return collect();
        }

        $query = $userModel::query()->latest();

        if (method_exists(new $userModel, 'role')) {
            $query->with('role');
        }

        return $query->limit(5)->get();
    }

    public function render()
    {
        $yayasans = class_exists(Yayasan::class) && Schema::hasTable('yayasans')
            ? Yayasan::select('id', 'nama_yayasan')->orderBy('nama_yayasan')->get()
            : collect();

        return view('livewire.superadmin.dashboard-superadmin', [
            'yayasans' => $yayasans,
        ])
            ->layout('superadmin.layouts.app')
            ->title('Dashboard Super Admin');
    }
}
