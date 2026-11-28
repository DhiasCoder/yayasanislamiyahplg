<?php

namespace App\Livewire\Admin\Siswa;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SiswaManager extends Component
{
    use WithPagination;

    public $search = '';
    public $showModal = false;
    public $showDetailModal = false;
    public $showDeleteModal = false;
    public $showBulkDeleteModal = false;
    public $isEdit = false;
    public $siswaId = null;
    public $detailId = null;

    // Akun User Terhubung
    public $user_id = '';

    // Identitas Utama
    public $nama_lengkap = '';
    public $nis = '';
    public $nisn = '';
    public $nik = '';
    public $jenis_kelamin = '';
    public $tempat_lahir = '';
    public $tanggal_lahir = '';
    public $agama = '';
    public $kewarganegaraan = 'Indonesia';
    public $anak_ke = '';
    public $status_orang_tua = '';
    public $bakat_hobi = '';

    // Alamat & Kontak
    public $alamat = '';
    public $status_tempat_tinggal = '';
    public $jarak_rumah = '';
    public $no_telepon = '';
    public $no_hp = '';
    public $email = '';

    // Data Kesehatan
    public $berat_badan = '';
    public $tinggi_badan = '';
    public $golongan_darah = '';

    // Riwayat Sekolah Sebelumnya
    public $asal_sekolah = '';
    public $nomor_ijazah = '';
    public $tanggal_ijazah = '';
    public $jumlah_skhun = '';

    // Data Ayah
    public $nama_ayah = '';
    public $tempat_lahir_ayah = '';
    public $tanggal_lahir_ayah = '';
    public $pendidikan_ayah = '';
    public $pekerjaan_ayah = '';
    public $penghasilan_ayah = '';

    // Data Ibu
    public $nama_ibu = '';
    public $tempat_lahir_ibu = '';
    public $tanggal_lahir_ibu = '';
    public $pendidikan_ibu = '';
    public $pekerjaan_ibu = '';
    public $penghasilan_ibu = '';

    // Data Wali & Kontak Keluarga
    public $nama_wali = '';
    public $hubungan_wali = '';
    public $pendidikan_wali = '';
    public $pekerjaan_wali = '';
    public $penghasilan_wali = '';
    public $alamat_orang_tua_wali = '';
    public $kewarganegaraan_orang_tua = '';
    public $no_hp_orang_tua = '';

    // Akademik
    public $tahun_masuk = '';
    public $status = 'aktif';

    public $selected = [];
    public $selectAll = false;
    public $deleteId = null;

    protected function getSekolahId(): ?int
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        return $user->userRoles()
            ->whereHas('role', function ($query) {
                $query->where('nama_role', 'admin');
            })
            ->value('sekolah_id');
    }

    protected function siswaQuery()
    {
        $sekolahId = $this->getSekolahId();

        if (! $sekolahId) {
            return Siswa::query()->whereRaw('1 = 0');
        }

        return Siswa::query()
            ->where('sekolah_id', $sekolahId);
    }

    public function updatedUserId($value): void
    {
        if (blank($value)) {
            return;
        }

        $sekolahId = $this->getSekolahId();

        if (! $sekolahId) {
            return;
        }

        $user = User::whereHas('userRoles', function ($query) use ($sekolahId) {
            $query->where('sekolah_id', $sekolahId)
                ->whereHas('role', fn($r) => $r->whereIn('nama_role', ['siswa', 'murid']));
        })->find($value);

        if ($user) {
            if (blank($this->nama_lengkap)) {
                $this->nama_lengkap = $user->name;
            }

            if (blank($this->email)) {
                $this->email = $user->email;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll($value): void
    {
        $this->selected = $value
            ? $this->siswaQuery()
            ->where(function ($query) {
                $search = trim($this->search);

                if ($search !== '') {
                    $query->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                }
            })
            ->latest()
            ->paginate(10)
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray()
            : [];
    }

    protected function rules(): array
    {
        return [
            // Akun User
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('siswas', 'user_id')->ignore($this->siswaId),
                function ($attribute, $value, $fail) {
                    if (blank($value)) {
                        return;
                    }

                    $sekolahId = $this->getSekolahId();

                    $validUser = User::where('id', $value)
                        ->whereHas('userRoles', function ($query) use ($sekolahId) {
                            $query->where('sekolah_id', $sekolahId)
                                ->whereHas('role', fn($r) => $r->whereIn('nama_role', ['siswa', 'murid']));
                        })
                        ->exists();

                    if (! $validUser) {
                        $fail('Akun user tidak valid atau bukan akun siswa di sekolah ini.');
                    }
                },
            ],

            // Identitas Utama
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nis' => ['nullable', 'string', 'max:255'],
            'nisn' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'agama' => ['nullable', 'string', 'max:255'],
            'kewarganegaraan' => ['nullable', 'string', 'max:255'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status_orang_tua' => ['nullable', 'string', 'max:255'],
            'bakat_hobi' => ['nullable', 'string', 'max:255'],

            // Alamat & Kontak
            'alamat' => ['nullable', 'string'],
            'status_tempat_tinggal' => ['nullable', 'string', 'max:255'],
            'jarak_rumah' => ['nullable', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],

            // Kesehatan
            'berat_badan' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'golongan_darah' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', '-'])],

            // Riwayat Sekolah
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'nomor_ijazah' => ['nullable', 'string', 'max:255'],
            'tanggal_ijazah' => ['nullable', 'date'],
            'jumlah_skhun' => ['nullable', 'numeric', 'min:0', 'max:1000'],

            // Ayah
            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'tempat_lahir_ayah' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir_ayah' => ['nullable', 'date', 'before_or_equal:today'],
            'pendidikan_ayah' => ['nullable', 'string', 'max:255'],
            'pekerjaan_ayah' => ['nullable', 'string', 'max:255'],
            'penghasilan_ayah' => ['nullable', 'numeric', 'min:0'],

            // Ibu
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'tempat_lahir_ibu' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir_ibu' => ['nullable', 'date', 'before_or_equal:today'],
            'pendidikan_ibu' => ['nullable', 'string', 'max:255'],
            'pekerjaan_ibu' => ['nullable', 'string', 'max:255'],
            'penghasilan_ibu' => ['nullable', 'numeric', 'min:0'],

            // Wali & Keluarga
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'hubungan_wali' => ['nullable', 'string', 'max:255'],
            'pendidikan_wali' => ['nullable', 'string', 'max:255'],
            'pekerjaan_wali' => ['nullable', 'string', 'max:255'],
            'penghasilan_wali' => ['nullable', 'numeric', 'min:0'],
            'alamat_orang_tua_wali' => ['nullable', 'string'],
            'kewarganegaraan_orang_tua' => ['nullable', 'string', 'max:255'],
            'no_hp_orang_tua' => ['nullable', 'string', 'max:255'],

            // Akademik
            'tahun_masuk' => [
                'nullable',
                'integer',
                'min:1900',
                'max:' . (date('Y') + 1),
            ],
            'status' => [
                'required',
                Rule::in(['aktif', 'lulus', 'pindah', 'keluar']),
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'user_id.unique' => 'Akun user ini sudah terhubung dengan data siswa lain.',
            'user_id.exists' => 'Akun user yang dipilih tidak ditemukan.',
            'nama_lengkap.required' => 'Nama lengkap siswa wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'tanggal_lahir_ayah.before_or_equal' => 'Tanggal lahir ayah tidak boleh melebihi hari ini.',
            'tanggal_lahir_ibu.before_or_equal' => 'Tanggal lahir ibu tidak boleh melebihi hari ini.',
            'tahun_masuk.integer' => 'Tahun masuk harus berupa angka.',
            'status.required' => 'Status siswa wajib dipilih.',
        ];
    }

    public function detail($id): void
    {
        $this->siswaQuery()->findOrFail($id);
        $this->detailId = $id;
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->detailId = null;
    }

    public function create(): void
    {
        $this->resetForm();
        $this->isEdit = false;
        $this->showModal = true;
    }

    public function edit($id): void
    {
        $siswa = $this->siswaQuery()->findOrFail($id);

        $this->closeDetail();

        $this->siswaId = $siswa->id;
        $this->user_id = $siswa->user_id ?? '';
        $this->nama_lengkap = $siswa->nama_lengkap;
        $this->nis = $siswa->nis ?? '';
        $this->nisn = $siswa->nisn ?? '';
        $this->nik = $siswa->nik ?? '';
        $this->jenis_kelamin = $siswa->jenis_kelamin ?? '';
        $this->tempat_lahir = $siswa->tempat_lahir ?? '';
        $this->tanggal_lahir = $siswa->tanggal_lahir
            ? Carbon::parse($siswa->tanggal_lahir)->format('Y-m-d')
            : '';
        $this->agama = $siswa->agama ?? '';
        $this->kewarganegaraan = $siswa->kewarganegaraan ?? 'Indonesia';
        $this->anak_ke = $siswa->anak_ke ?? '';
        $this->status_orang_tua = $siswa->status_orang_tua ?? '';
        $this->bakat_hobi = $siswa->bakat_hobi ?? '';

        $this->alamat = $siswa->alamat ?? '';
        $this->status_tempat_tinggal = $siswa->status_tempat_tinggal ?? '';
        $this->jarak_rumah = $siswa->jarak_rumah ?? '';
        $this->no_telepon = $siswa->no_telepon ?? '';
        $this->no_hp = $siswa->no_hp ?? '';
        $this->email = $siswa->email ?? '';

        $this->berat_badan = $siswa->berat_badan ?? '';
        $this->tinggi_badan = $siswa->tinggi_badan ?? '';
        $this->golongan_darah = $siswa->golongan_darah ?? '';

        $this->asal_sekolah = $siswa->asal_sekolah ?? '';
        $this->nomor_ijazah = $siswa->nomor_ijazah ?? '';
        $this->tanggal_ijazah = $siswa->tanggal_ijazah
            ? Carbon::parse($siswa->tanggal_ijazah)->format('Y-m-d')
            : '';
        $this->jumlah_skhun = $siswa->jumlah_skhun ?? '';

        $this->nama_ayah = $siswa->nama_ayah ?? '';
        $this->tempat_lahir_ayah = $siswa->tempat_lahir_ayah ?? '';
        $this->tanggal_lahir_ayah = $siswa->tanggal_lahir_ayah
            ? Carbon::parse($siswa->tanggal_lahir_ayah)->format('Y-m-d')
            : '';
        $this->pendidikan_ayah = $siswa->pendidikan_ayah ?? '';
        $this->pekerjaan_ayah = $siswa->pekerjaan_ayah ?? '';
        $this->penghasilan_ayah = $siswa->penghasilan_ayah ?? '';

        $this->nama_ibu = $siswa->nama_ibu ?? '';
        $this->tempat_lahir_ibu = $siswa->tempat_lahir_ibu ?? '';
        $this->tanggal_lahir_ibu = $siswa->tanggal_lahir_ibu
            ? Carbon::parse($siswa->tanggal_lahir_ibu)->format('Y-m-d')
            : '';
        $this->pendidikan_ibu = $siswa->pendidikan_ibu ?? '';
        $this->pekerjaan_ibu = $siswa->pekerjaan_ibu ?? '';
        $this->penghasilan_ibu = $siswa->penghasilan_ibu ?? '';

        $this->nama_wali = $siswa->nama_wali ?? '';
        $this->hubungan_wali = $siswa->hubungan_wali ?? '';
        $this->pendidikan_wali = $siswa->pendidikan_wali ?? '';
        $this->pekerjaan_wali = $siswa->pekerjaan_wali ?? '';
        $this->penghasilan_wali = $siswa->penghasilan_wali ?? '';
        $this->alamat_orang_tua_wali = $siswa->alamat_orang_tua_wali ?? '';
        $this->kewarganegaraan_orang_tua = $siswa->kewarganegaraan_orang_tua ?? '';
        $this->no_hp_orang_tua = $siswa->no_hp_orang_tua ?? '';

        $this->tahun_masuk = $siswa->tahun_masuk ?? '';
        $this->status = $siswa->status;

        $this->isEdit = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        $sekolahId = $this->getSekolahId();

        if (! $sekolahId) {
            session()->flash('error', 'Sekolah untuk akun Admin tidak ditemukan.');
            return;
        }

        $validated = $this->validate();

        $nullableFields = [
            'user_id',
            'nis',
            'nisn',
            'nik',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'kewarganegaraan',
            'anak_ke',
            'status_orang_tua',
            'bakat_hobi',
            'alamat',
            'status_tempat_tinggal',
            'jarak_rumah',
            'no_telepon',
            'no_hp',
            'email',
            'berat_badan',
            'tinggi_badan',
            'golongan_darah',
            'asal_sekolah',
            'nomor_ijazah',
            'tanggal_ijazah',
            'jumlah_skhun',
            'nama_ayah',
            'tempat_lahir_ayah',
            'tanggal_lahir_ayah',
            'pendidikan_ayah',
            'pekerjaan_ayah',
            'penghasilan_ayah',
            'nama_ibu',
            'tempat_lahir_ibu',
            'tanggal_lahir_ibu',
            'pendidikan_ibu',
            'pekerjaan_ibu',
            'penghasilan_ibu',
            'nama_wali',
            'hubungan_wali',
            'pendidikan_wali',
            'pekerjaan_wali',
            'penghasilan_wali',
            'alamat_orang_tua_wali',
            'kewarganegaraan_orang_tua',
            'no_hp_orang_tua',
            'tahun_masuk',
        ];

        $data = [
            ...$validated,
            'sekolah_id' => $sekolahId,
        ];

        foreach ($nullableFields as $field) {
            if (! isset($data[$field]) || $data[$field] === '') {
                $data[$field] = null;
            }
        }

        if ($this->isEdit) {
            $siswa = $this->siswaQuery()->findOrFail($this->siswaId);
            $siswa->update($data);

            session()->flash('success', 'Data siswa berhasil diperbarui.');
        } else {
            Siswa::create($data);

            session()->flash('success', 'Data siswa berhasil ditambahkan.');
        }

        $this->showModal = false;
        $this->resetForm();
        $this->resetPage();
    }

    public function confirmDelete($id): void
    {
        $this->siswaQuery()->findOrFail($id);
        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    protected function hasAcademicRecords(Siswa $siswa): bool
    {
        $tables = [
            'absensi_siswas',
            'ujian_results',
            'nilais',
            'rapors',
        ];

        foreach ($tables as $table) {
            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, 'siswa_id')
                && DB::table($table)->where('siswa_id', $siswa->id)->exists()
            ) {
                return true;
            }
        }

        return false;
    }

    public function delete(): void
    {
        $siswa = $this->siswaQuery()->findOrFail($this->deleteId);

        if ($this->hasAcademicRecords($siswa)) {
            session()->flash(
                'error',
                'Siswa memiliki riwayat akademik sehingga tidak dapat dihapus.'
            );
        } else {
            $siswa->kelas()->detach();
            $siswa->delete();

            session()->flash('success', 'Data siswa berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deleteId = null;
        $this->selected = [];
        $this->selectAll = false;
    }

    public function confirmBulkDelete(): void
    {
        if (empty($this->selected)) {
            session()->flash('error', 'Pilih minimal satu siswa terlebih dahulu.');
            return;
        }

        $this->showBulkDeleteModal = true;
    }

    public function deleteSelected(): void
    {
        $deleted = 0;
        $skipped = 0;

        $siswas = $this->siswaQuery()
            ->whereIn('id', $this->selected)
            ->get();

        DB::transaction(function () use ($siswas, &$deleted, &$skipped) {
            foreach ($siswas as $siswa) {
                if ($this->hasAcademicRecords($siswa)) {
                    $skipped++;
                    continue;
                }

                $siswa->kelas()->detach();
                $siswa->delete();
                $deleted++;
            }
        });

        if ($deleted > 0) {
            session()->flash('success', "{$deleted} data siswa berhasil dihapus.");
        }

        if ($skipped > 0) {
            session()->flash(
                'error',
                "{$skipped} siswa dilewati karena memiliki riwayat akademik."
            );
        }

        $this->showBulkDeleteModal = false;
        $this->selected = [];
        $this->selectAll = false;
        $this->resetPage();
    }

    protected function resetForm(): void
    {
        $this->reset([
            'siswaId',
            'user_id',
            'nama_lengkap',
            'nis',
            'nisn',
            'nik',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'anak_ke',
            'status_orang_tua',
            'bakat_hobi',
            'alamat',
            'status_tempat_tinggal',
            'jarak_rumah',
            'no_telepon',
            'no_hp',
            'email',
            'berat_badan',
            'tinggi_badan',
            'golongan_darah',
            'asal_sekolah',
            'nomor_ijazah',
            'tanggal_ijazah',
            'jumlah_skhun',
            'nama_ayah',
            'tempat_lahir_ayah',
            'tanggal_lahir_ayah',
            'pendidikan_ayah',
            'pekerjaan_ayah',
            'penghasilan_ayah',
            'nama_ibu',
            'tempat_lahir_ibu',
            'tanggal_lahir_ibu',
            'pendidikan_ibu',
            'pekerjaan_ibu',
            'penghasilan_ibu',
            'nama_wali',
            'hubungan_wali',
            'pendidikan_wali',
            'pekerjaan_wali',
            'penghasilan_wali',
            'alamat_orang_tua_wali',
            'kewarganegaraan_orang_tua',
            'no_hp_orang_tua',
            'tahun_masuk',
        ]);

        $this->kewarganegaraan = 'Indonesia';
        $this->status = 'aktif';
        $this->resetValidation();
    }

    public function render()
    {
        $sekolahId = $this->getSekolahId();

        $siswas = $this->siswaQuery()
            ->with(['user', 'ppdbPendaftar'])
            ->when(trim($this->search) !== '', function ($query) {
                $search = trim($this->search);

                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('asal_sekolah', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        $availableUsers = $sekolahId
            ? User::query()
            ->whereHas('userRoles', function ($query) use ($sekolahId) {
                $query->where('sekolah_id', $sekolahId)
                    ->whereHas('role', fn($r) => $r->whereIn('nama_role', ['siswa', 'murid']));
            })
            ->whereDoesntHave('siswa', function ($query) {
                if ($this->siswaId) {
                    $query->where('id', '!=', $this->siswaId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            : collect();

        $detailSiswa = $this->detailId
            ? $this->siswaQuery()
            ->with(['user', 'ppdbPendaftar', 'kelas'])
            ->find($this->detailId)
            : null;

        return view('livewire.admin.siswa.siswa-manager', [
            'siswas' => $siswas,
            'availableUsers' => $availableUsers,
            'detailSiswa' => $detailSiswa,
        ])->layout('admin.layouts.app')
            ->title('Manajemen Siswa');
    }
}
