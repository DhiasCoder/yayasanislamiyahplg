<?php

namespace App\Livewire\Admin\Absensi;

use App\Models\Absensi;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class AbsensiManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $tanggal = '';
    public string $status = '';

    // State Modal Detail Siswa Absensi
    public bool $showDetailModal = false;
    public ?int $selectedAbsensiId = null;
    public string $modalStatusFilter = '';
    public string $modalSearchSiswa = '';

    protected $paginationTheme = 'tailwind';

    protected function sekolahId(): ?int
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

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTanggal(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['search', 'tanggal', 'status']);
        $this->resetPage();
    }

    public function openDetailModal(int $absensiId, string $initialStatus = ''): void
    {
        $this->selectedAbsensiId = $absensiId;
        $this->modalStatusFilter = $initialStatus !== '' ? $initialStatus : $this->status;
        $this->modalSearchSiswa  = '';
        $this->showDetailModal   = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal   = false;
        $this->selectedAbsensiId = null;
        $this->modalStatusFilter = '';
        $this->modalSearchSiswa  = '';
    }

    private function getSiswaRelations(): array
    {
        $relations = [
            'pengajaran.kelas',
            'pengajaran.mataPelajaran',
            'detailAbsensis.siswa',
        ];

        if (class_exists(Siswa::class) && method_exists(new Siswa, 'user')) {
            $relations[] = 'detailAbsensis.siswa.user';
        }

        return $relations;
    }

    public function getSelectedAbsensiProperty(): ?Absensi
    {
        if (!$this->selectedAbsensiId) {
            return null;
        }

        $sekolahId = $this->sekolahId();

        return Absensi::with($this->getSiswaRelations())
            ->whereHas('pengajaran.kelas', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->find($this->selectedAbsensiId);
    }

    public function render()
    {
        $sekolahId = $this->sekolahId();

        $mapelTable = class_exists(MataPelajaran::class) ? (new MataPelajaran)->getTable() : 'mata_pelajarans';
        $hasMapelNama = Schema::hasTable($mapelTable) && Schema::hasColumn($mapelTable, 'nama');
        $hasMapelNamaPanjang = Schema::hasTable($mapelTable) && Schema::hasColumn($mapelTable, 'nama_mata_pelajaran');

        $siswaTable = class_exists(Siswa::class) ? (new Siswa)->getTable() : 'siswas';
        $hasSiswaNamaLengkap = Schema::hasTable($siswaTable) && Schema::hasColumn($siswaTable, 'nama_lengkap');
        $hasSiswaNama = Schema::hasTable($siswaTable) && Schema::hasColumn($siswaTable, 'nama');
        $hasSiswaNis = Schema::hasTable($siswaTable) && Schema::hasColumn($siswaTable, 'nis');

        $query = Absensi::query()
            ->with($this->getSiswaRelations())
            ->whereHas('pengajaran.kelas', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when($this->tanggal !== '', fn($q) => $q->whereDate('tanggal', $this->tanggal))
            ->when($this->status !== '', function ($q) {
                $q->whereHas('detailAbsensis', fn($detail) => $detail->where('status', $this->status));
            })
            ->when($this->search !== '', function ($q) use ($hasMapelNama, $hasMapelNamaPanjang, $hasSiswaNamaLengkap, $hasSiswaNama, $hasSiswaNis) {
                $search = $this->search;

                $q->where(function ($sub) use ($search, $hasMapelNama, $hasMapelNamaPanjang, $hasSiswaNamaLengkap, $hasSiswaNama, $hasSiswaNis) {
                    $sub->whereHas(
                        'pengajaran.kelas',
                        fn($kelas) =>
                        $kelas->where('nama_kelas', 'like', "%{$search}%")
                    );

                    if ($hasMapelNama) {
                        $sub->orWhereHas(
                            'pengajaran.mataPelajaran',
                            fn($mapel) =>
                            $mapel->where('nama', 'like', "%{$search}%")
                        );
                    } elseif ($hasMapelNamaPanjang) {
                        $sub->orWhereHas(
                            'pengajaran.mataPelajaran',
                            fn($mapel) =>
                            $mapel->where('nama_mata_pelajaran', 'like', "%{$search}%")
                        );
                    }

                    // Pencarian juga mendukung nama/NIS siswa yang absen
                    $sub->orWhereHas('detailAbsensis.siswa', function ($siswaQ) use ($search, $hasSiswaNamaLengkap, $hasSiswaNama, $hasSiswaNis) {
                        $siswaQ->where(function ($s) use ($search, $hasSiswaNamaLengkap, $hasSiswaNama, $hasSiswaNis) {
                            if ($hasSiswaNamaLengkap) {
                                $s->orWhere('nama_lengkap', 'like', "%{$search}%");
                            }
                            if ($hasSiswaNama) {
                                $s->orWhere('nama', 'like', "%{$search}%");
                            }
                            if ($hasSiswaNis) {
                                $s->orWhere('nis', 'like', "%{$search}%");
                            }
                            if (method_exists(new Siswa, 'user')) {
                                $s->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
                            }
                        });
                    });
                });
            })
            ->latest('tanggal');

        $absensis = $query->paginate(10);

        return view('livewire.admin.absensi.absensi-manager', [
            'absensis' => $absensis,
        ])->layout('admin.layouts.app');
    }
}
