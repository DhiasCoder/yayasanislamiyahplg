<?php

namespace App\Livewire\Admin\Akademik;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\UjianResult;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class NilaiManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterKelas = '';
    public string $filterJenis = '';
    public string $filterTahunAjaran = '';

    // Modal Tambah / Edit Nilai
    public bool $showModal = false;
    public bool $editMode = false;
    public ?int $nilaiId = null;

    public string $siswa_id = '';
    public string $pengajaran_id = '';
    public string $tahun_ajaran_id = '';
    public string $jenis_nilai = 'UH';
    public string $nilai = '';
    public string $keterangan = '';

    // Modal Sinkronisasi E-Learning -> Tabel Nilai
    public bool $showSyncModal = false;
    public string $syncTahunAjaranId = '';
    public string $syncSumber = 'semua'; // semua | tugas | ujian

    // Konfirmasi Hapus
    public bool $confirmingDelete = false;
    public ?int $deleteId = null;

    protected $paginationTheme = 'tailwind';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
    public function updatingFilterKelas(): void
    {
        $this->resetPage();
    }
    public function updatingFilterJenis(): void
    {
        $this->resetPage();
    }
    public function updatingFilterTahunAjaran(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['search', 'filterKelas', 'filterJenis', 'filterTahunAjaran']);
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

    private function getDefaultTahunAjaranId(): string
    {
        if (!class_exists(TahunAjaran::class) || !Schema::hasTable((new TahunAjaran)->getTable())) {
            return '';
        }

        $table = (new TahunAjaran)->getTable();
        $q = TahunAjaran::query();
        if (Schema::hasColumn($table, 'is_active')) {
            $q->where('is_active', true);
        } elseif (Schema::hasColumn($table, 'status')) {
            $q->whereIn('status', ['aktif', 'active', '1', 1]);
        }

        $ta = $q->latest()->first() ?? TahunAjaran::latest()->first();
        return $ta ? (string) $ta->id : '';
    }

    public function openCreate(): void
    {
        $this->reset(['nilaiId', 'siswa_id', 'pengajaran_id', 'nilai', 'keterangan', 'editMode']);
        $this->jenis_nilai = 'UH';
        $this->tahun_ajaran_id = $this->getDefaultTahunAjaranId();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();

        $record = Nilai::whereHas('siswa', fn($q) => $q->where('sekolah_id', $this->sekolahId()))
            ->findOrFail($id);

        $this->nilaiId         = $record->id;
        $this->siswa_id        = (string) $record->siswa_id;
        $this->pengajaran_id   = (string) $record->pengajaran_id;
        $this->tahun_ajaran_id = (string) $record->tahun_ajaran_id;
        $this->jenis_nilai     = (string) $record->jenis_nilai;
        $this->nilai           = (string) $record->nilai;
        $this->keterangan      = (string) ($record->keterangan ?? '');

        $this->editMode  = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        $sekolahId = $this->sekolahId();

        $validated = $this->validate([
            'siswa_id'        => ['required', 'integer'],
            'pengajaran_id'   => ['required', 'integer'],
            'tahun_ajaran_id' => ['required', 'integer'],
            'jenis_nilai'     => ['required', 'string', 'max:50'],
            'nilai'           => ['required', 'numeric', 'min:0', 'max:100'],
            'keterangan'      => ['nullable', 'string', 'max:255'],
        ], [
            'siswa_id.required'        => 'Pilih siswa terlebih dahulu.',
            'pengajaran_id.required'   => 'Pilih kelas & mata pelajaran.',
            'tahun_ajaran_id.required' => 'Pilih tahun ajaran.',
            'jenis_nilai.required'     => 'Jenis nilai wajib diisi.',
            'nilai.required'           => 'Nilai wajib diisi.',
            'nilai.min'                => 'Nilai minimal 0.',
            'nilai.max'                => 'Nilai maksimal 100.',
        ]);

        // Pastikan siswa & pengajaran milik sekolah admin ini
        Siswa::where('sekolah_id', $sekolahId)->findOrFail($validated['siswa_id']);
        Pengajaran::whereHas('kelas', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->findOrFail($validated['pengajaran_id']);

        if ($this->editMode && $this->nilaiId) {
            Nilai::whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))
                ->findOrFail($this->nilaiId)
                ->update([
                    'siswa_id'        => $validated['siswa_id'],
                    'pengajaran_id'   => $validated['pengajaran_id'],
                    'tahun_ajaran_id' => $validated['tahun_ajaran_id'],
                    'jenis_nilai'     => $validated['jenis_nilai'],
                    'nilai'           => $validated['nilai'],
                    'keterangan'      => $validated['keterangan'] ?: null,
                ]);

            session()->flash('success', 'Data nilai siswa berhasil diperbarui.');
        } else {
            Nilai::updateOrCreate(
                [
                    'siswa_id'        => $validated['siswa_id'],
                    'pengajaran_id'   => $validated['pengajaran_id'],
                    'tahun_ajaran_id' => $validated['tahun_ajaran_id'],
                    'jenis_nilai'     => $validated['jenis_nilai'],
                ],
                [
                    'nilai'      => $validated['nilai'],
                    'keterangan' => $validated['keterangan'] ?: null,
                ]
            );

            session()->flash('success', 'Data nilai siswa berhasil disimpan.');
        }

        $this->showModal = false;
        $this->reset(['nilaiId', 'siswa_id', 'pengajaran_id', 'nilai', 'keterangan', 'editMode']);
    }

    public function openSyncModal(): void
    {
        $this->syncTahunAjaranId = $this->getDefaultTahunAjaranId();
        $this->syncSumber = 'semua';
        $this->resetValidation();
        $this->showSyncModal = true;
    }

    public function syncFromElearning(): void
    {
        $this->validate([
            'syncTahunAjaranId' => ['required', 'integer'],
            'syncSumber'        => ['required', 'in:semua,tugas,ujian'],
        ], [
            'syncTahunAjaranId.required' => 'Pilih tahun ajaran tujuan.',
        ]);

        $sekolahId = $this->sekolahId();
        $syncedCount = 0;

        // 1. Tarik rata-rata Nilai Tugas dari pengumpulan_tugas -> jenis_nilai = 'Tugas'
        if (
            in_array($this->syncSumber, ['semua', 'tugas'], true)
            && class_exists(PengumpulanTugas::class)
            && Schema::hasTable((new PengumpulanTugas)->getTable())
        ) {

            $tugasRows = DB::table('pengumpulan_tugas')
                ->join('tugas', 'pengumpulan_tugas.tugas_id', '=', 'tugas.id')
                ->join('pengajarans', 'tugas.pengajaran_id', '=', 'pengajarans.id')
                ->join('kelas', 'pengajarans.kelas_id', '=', 'kelas.id')
                ->where('kelas.sekolah_id', $sekolahId)
                ->whereNotNull('pengumpulan_tugas.nilai')
                ->select(
                    'pengumpulan_tugas.siswa_id',
                    'tugas.pengajaran_id',
                    DB::raw('ROUND(AVG(pengumpulan_tugas.nilai), 2) as rata_nilai')
                )
                ->groupBy('pengumpulan_tugas.siswa_id', 'tugas.pengajaran_id')
                ->get();

            foreach ($tugasRows as $row) {
                Nilai::updateOrCreate(
                    [
                        'siswa_id'        => $row->siswa_id,
                        'pengajaran_id'   => $row->pengajaran_id,
                        'tahun_ajaran_id' => $this->syncTahunAjaranId,
                        'jenis_nilai'     => 'Tugas',
                    ],
                    [
                        'nilai'      => $row->rata_nilai,
                        'keterangan' => 'Sinkronisasi otomatis dari E-Learning Tugas',
                    ]
                );
                $syncedCount++;
            }
        }

        // 2. Tarik rata-rata Skor Ujian dari ujian_results -> jenis_nilai = 'Ujian'
        if (
            in_array($this->syncSumber, ['semua', 'ujian'], true)
            && class_exists(UjianResult::class)
            && Schema::hasTable((new UjianResult)->getTable())
        ) {

            $ujianRows = DB::table('ujian_results')
                ->join('ujians', 'ujian_results.ujian_id', '=', 'ujians.id')
                ->join('pengajarans', 'ujians.pengajaran_id', '=', 'pengajarans.id')
                ->join('kelas', 'pengajarans.kelas_id', '=', 'kelas.id')
                ->where('kelas.sekolah_id', $sekolahId)
                ->whereNotNull('ujian_results.skor')
                ->select(
                    'ujian_results.siswa_id',
                    'ujians.pengajaran_id',
                    DB::raw('ROUND(AVG(ujian_results.skor), 2) as rata_skor')
                )
                ->groupBy('ujian_results.siswa_id', 'ujians.pengajaran_id')
                ->get();

            foreach ($ujianRows as $row) {
                Nilai::updateOrCreate(
                    [
                        'siswa_id'        => $row->siswa_id,
                        'pengajaran_id'   => $row->pengajaran_id,
                        'tahun_ajaran_id' => $this->syncTahunAjaranId,
                        'jenis_nilai'     => 'Ujian',
                    ],
                    [
                        'nilai'      => $row->rata_skor,
                        'keterangan' => 'Sinkronisasi otomatis dari Ujian CBT',
                    ]
                );
                $syncedCount++;
            }
        }

        $this->showSyncModal = false;

        if ($syncedCount > 0) {
            session()->flash('success', "Berhasil menyinkronkan {$syncedCount} entri nilai dari E-Learning ke tabel Nilai.");
        } else {
            session()->flash('error', 'Belum ada nilai tugas atau skor ujian yang siap disinkronkan.');
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->confirmingDelete = true;
    }

    public function deleteConfirmed(): void
    {
        if (!$this->deleteId) {
            return;
        }

        $nilai = Nilai::whereHas('siswa', fn($q) => $q->where('sekolah_id', $this->sekolahId()))
            ->findOrFail($this->deleteId);

        $nilai->delete();

        $this->confirmingDelete = false;
        $this->deleteId = null;

        session()->flash('success', 'Data nilai berhasil dihapus.');
    }

    public function render()
    {
        $sekolahId = $this->sekolahId();

        $mapelTable = (new MataPelajaran)->getTable();
        $hasMapelNamaPanjang = Schema::hasTable($mapelTable) && Schema::hasColumn($mapelTable, 'nama_mata_pelajaran');
        $hasMapelNama = Schema::hasTable($mapelTable) && Schema::hasColumn($mapelTable, 'nama');

        $nilais = Nilai::with([
            'siswa',
            'pengajaran.kelas',
            'pengajaran.mataPelajaran',
            'tahunAjaran',
        ])
            ->whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when($this->filterKelas !== '', function ($q) {
                $q->whereHas('pengajaran', fn($p) => $p->where('kelas_id', $this->filterKelas));
            })
            ->when($this->filterJenis !== '', fn($q) => $q->where('jenis_nilai', $this->filterJenis))
            ->when($this->filterTahunAjaran !== '', fn($q) => $q->where('tahun_ajaran_id', $this->filterTahunAjaran))
            ->when($this->search !== '', function ($q) use ($hasMapelNamaPanjang, $hasMapelNama) {
                $search = $this->search;

                $q->where(function ($sub) use ($search, $hasMapelNamaPanjang, $hasMapelNama) {
                    $sub->whereHas(
                        'siswa',
                        fn($s) =>
                        $s->where('nama_lengkap', 'like', "%{$search}%")
                    );

                    if ($hasMapelNamaPanjang) {
                        $sub->orWhereHas(
                            'pengajaran.mataPelajaran',
                            fn($m) =>
                            $m->where('nama_mata_pelajaran', 'like', "%{$search}%")
                        );
                    } elseif ($hasMapelNama) {
                        $sub->orWhereHas(
                            'pengajaran.mataPelajaran',
                            fn($m) =>
                            $m->where('nama', 'like', "%{$search}%")
                        );
                    }
                });
            })
            ->latest()
            ->paginate(10);

        $kelasList = Kelas::where('sekolah_id', $sekolahId)->orderBy('nama_kelas')->get();
        $tahunAjaranList = TahunAjaran::latest()->get();
        $siswaList = Siswa::where('sekolah_id', $sekolahId)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'nis']);
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->whereHas('kelas', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->get();

        $jenisOptions = Nilai::whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))
            ->distinct()
            ->pluck('jenis_nilai')
            ->filter()
            ->values();

        return view('livewire.admin.akademik.nilai-manager', [
            'nilais'          => $nilais,
            'kelasList'       => $kelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'siswaList'       => $siswaList,
            'pengajaranList'  => $pengajaranList,
            'jenisOptions'    => $jenisOptions,
        ]);
    }
}
