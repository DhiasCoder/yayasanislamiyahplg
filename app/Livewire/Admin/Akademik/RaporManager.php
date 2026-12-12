<?php

namespace App\Livewire\Admin\Akademik;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\Rapor;
use App\Models\RaporDetail;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class RaporManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterKelas = '';

    // Modal Generate Rapor Otomatis dari Tabel Nilai
    public bool $showGenerateModal = false;
    public string $genKelasId = '';
    public string $genTahunAjaranId = '';
    public string $genSemester = 'ganjil';

    // Modal Detail / Pratinjau Rapor
    public bool $showDetailModal = false;
    public ?int $selectedRaporId = null;
    public string $catatanWaliKelas = '';

    protected $paginationTheme = 'tailwind';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }
    public function updatingFilterKelas(): void
    {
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

    public function openGenerateModal(): void
    {
        $this->reset(['genKelasId']);
        $this->genSemester = 'ganjil';

        if (class_exists(TahunAjaran::class) && Schema::hasTable((new TahunAjaran)->getTable())) {
            $ta = TahunAjaran::latest()->first();
            $this->genTahunAjaranId = $ta ? (string) $ta->id : '';
        }

        $this->resetValidation();
        $this->showGenerateModal = true;
    }

    public function generateRapor(): void
    {
        $this->validate([
            'genKelasId'       => ['required', 'integer'],
            'genTahunAjaranId' => ['required', 'integer'],
            'genSemester'      => ['required', 'in:ganjil,genap'],
        ], [
            'genKelasId.required'       => 'Pilih kelas terlebih dahulu.',
            'genTahunAjaranId.required' => 'Pilih tahun ajaran.',
        ]);

        $sekolahId = $this->sekolahId();
        $kelas = Kelas::where('sekolah_id', $sekolahId)->findOrFail($this->genKelasId);

        // Ambil pengajaran pada kelas tersebut
        $pengajaranMap = Pengajaran::where('kelas_id', $kelas->id)
            ->pluck('mata_pelajaran_id', 'id');

        if ($pengajaranMap->isEmpty()) {
            session()->flash('error', 'Belum ada mata pelajaran/pengajaran terdaftar pada kelas ini.');
            $this->showGenerateModal = false;
            return;
        }

        // Ambil rekap rata-rata nilai dari tabel nilais per siswa & mata pelajaran
        $nilaiRows = Nilai::whereIn('pengajaran_id', $pengajaranMap->keys())
            ->where('tahun_ajaran_id', $this->genTahunAjaranId)
            ->get()
            ->groupBy('siswa_id');

        if ($nilaiRows->isEmpty()) {
            session()->flash('error', 'Belum ada data nilai pada kelas dan tahun ajaran tersebut. Input atau tarik nilai terlebih dahulu.');
            $this->showGenerateModal = false;
            return;
        }

        $generatedSiswa = 0;

        DB::transaction(function () use ($nilaiRows, $pengajaranMap, $kelas, &$generatedSiswa) {
            foreach ($nilaiRows as $siswaId => $items) {
                $rapor = Rapor::updateOrCreate(
                    [
                        'siswa_id'        => $siswaId,
                        'kelas_id'        => $kelas->id,
                        'tahun_ajaran_id' => $this->genTahunAjaranId,
                        'semester'        => $this->genSemester,
                    ],
                    [
                        'status' => 'draft',
                    ]
                );

                // Kelompokkan berdasarkan mata_pelajaran_id
                $byMapel = $items->groupBy(fn($n) => $pengajaranMap[$n->pengajaran_id] ?? null)
                    ->filter(fn($_, $mapelId) => !is_null($mapelId));

                foreach ($byMapel as $mapelId => $nilaiMapel) {
                    $rataNilai = round((float) $nilaiMapel->avg('nilai'), 2);
                    [$predikat, $deskripsi] = $this->hitungPredikat($rataNilai);

                    RaporDetail::updateOrCreate(
                        [
                            'rapor_id'          => $rapor->id,
                            'mata_pelajaran_id' => $mapelId,
                        ],
                        [
                            'nilai'     => $rataNilai,
                            'predikat'  => $predikat,
                            'deskripsi' => $deskripsi,
                        ]
                    );
                }

                $generatedSiswa++;
            }
        });

        $this->showGenerateModal = false;
        session()->flash('success', "Berhasil men-generate rapor untuk {$generatedSiswa} siswa di kelas {$kelas->nama_kelas}.");
    }

    private function hitungPredikat(float $nilai): array
    {
        return match (true) {
            $nilai >= 85 => ['A', 'Sangat baik dalam menguasai seluruh kompetensi mata pelajaran.'],
            $nilai >= 75 => ['B', 'Baik dalam menguasai sebagian besar kompetensi mata pelajaran.'],
            $nilai >= 65 => ['C', 'Cukup dalam menguasai kompetensi dasar, perlu peningkatan latihan.'],
            default      => ['D', 'Perlu bimbingan intensif untuk mencapai ketuntasan belajar minimal.'],
        };
    }

    public function lihatDetail(int $id): void
    {
        $rapor = Rapor::with(['siswa', 'kelas', 'tahunAjaran', 'details.mataPelajaran'])
            ->whereHas('siswa', fn($q) => $q->where('sekolah_id', $this->sekolahId()))
            ->findOrFail($id);

        $this->selectedRaporId  = $rapor->id;
        $this->catatanWaliKelas = (string) ($rapor->catatan_wali_kelas ?? '');
        $this->showDetailModal  = true;
    }

    public function simpanCatatanRapor(): void
    {
        if (!$this->selectedRaporId) {
            return;
        }

        $rapor = Rapor::whereHas('siswa', fn($q) => $q->where('sekolah_id', $this->sekolahId()))
            ->findOrFail($this->selectedRaporId);

        $rapor->update([
            'catatan_wali_kelas' => $this->catatanWaliKelas ?: null,
        ]);

        session()->flash('success', 'Catatan wali kelas pada rapor berhasil disimpan.');
    }

    public function getSelectedRaporProperty(): ?Rapor
    {
        if (!$this->selectedRaporId) {
            return null;
        }

        return Rapor::with(['siswa', 'kelas', 'tahunAjaran', 'details.mataPelajaran'])
            ->whereHas('siswa', fn($q) => $q->where('sekolah_id', $this->sekolahId()))
            ->find($this->selectedRaporId);
    }

    public function ubahStatus(int $id): void
    {
        $rapor = Rapor::whereHas('siswa', fn($q) => $q->where('sekolah_id', $this->sekolahId()))
            ->findOrFail($id);

        $rapor->status = $rapor->status === 'draft' ? 'published' : 'draft';
        $rapor->save();

        session()->flash('success', 'Status publikasi rapor berhasil diperbarui.');
    }

    public function render()
    {
        $sekolahId = $this->sekolahId();

        $rapors = Rapor::with(['siswa', 'kelas', 'tahunAjaran'])
            ->withCount('details')
            ->withAvg('details', 'nilai')
            ->whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when($this->filterStatus !== '', fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterKelas !== '', fn($q) => $q->where('kelas_id', $this->filterKelas))
            ->when($this->search !== '', function ($q) {
                $search = $this->search;
                $q->whereHas('siswa', fn($s) => $s->where('nama_lengkap', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(10);

        $kelasList = Kelas::where('sekolah_id', $sekolahId)->orderBy('nama_kelas')->get();
        $tahunAjaranList = TahunAjaran::latest()->get();

        return view('livewire.admin.akademik.rapor-manager', [
            'rapors'          => $rapors,
            'kelasList'       => $kelasList,
            'tahunAjaranList' => $tahunAjaranList,
        ]);
    }
}
