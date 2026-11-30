<?php

namespace App\Livewire\Admin\Pengguna;

use App\Models\Guru;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class PenggunaManagers extends Component
{
    use WithPagination;
    use WithFileUploads;

    protected string $paginationTheme = 'tailwind';

    public string $search = '';

    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public bool $isEdit = false;

    public ?int $penggunaId = null;
    public ?int $deleteId = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role_id = '';

    // Import Excel State
    public bool $showImportModal = false;
    public $importFile = null;
    public int $headerRow = 1;
    public string $duplicateMode = 'skip'; // skip | update
    public string $defaultRoleId = '';
    public string $defaultPassword = '';
    public array $excelHeaders = [];
    public array $excelRows = [];
    public array $columnMapping = [];

    protected function getSekolahId(): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        $id = $user->userRoles()
            ->whereHas(
                'role',
                fn($query) =>
                $query->where('nama_role', 'admin')
            )
            ->value('sekolah_id');

        return $id ? (int) $id : null;
    }

    protected function penggunaQuery()
    {
        return User::query()
            ->whereHas('userRoles', function ($query) {
                $query->where('sekolah_id', $this->getSekolahId())
                    ->whereHas(
                        'role',
                        fn($roleQuery) =>
                        $roleQuery->whereIn('nama_role', ['guru', 'siswa'])
                    );
            });
    }

    protected function roleQuery()
    {
        // Admin sekolah hanya boleh membuat akun Guru dan Siswa.
        return Role::query()
            ->whereIn('nama_role', ['guru', 'siswa']);
    }

    public function getImportFields(): array
    {
        return [
            'name' => [
                'label' => 'Nama Lengkap',
                'required' => true,
                'aliases' => ['nama', 'nama lengkap', 'nama siswa', 'nama guru', 'nama pengguna', 'name', 'full name'],
            ],
            'email' => [
                'label' => 'Email Login',
                'required' => true,
                'aliases' => ['email', 'e-mail', 'surel', 'email login', 'akun user', 'username'],
            ],
            'password' => [
                'label' => 'Password (Opsional — pakai Password Bawaan jika kosong)',
                'required' => false,
                'aliases' => ['password', 'kata sandi', 'sandi', 'pass'],
            ],
            'role' => [
                'label' => 'Role: guru / siswa (Opsional — pakai Role Bawaan jika kosong)',
                'required' => false,
                'aliases' => ['role', 'peran', 'jabatan', 'tipe akun', 'jenis akun'],
            ],
        ];
    }

    // ==================== IMPORT EXCEL ====================

    public function downloadTemplate()
    {
        $export = new class implements FromArray, ShouldAutoSize {
            public function array(): array
            {
                return [
                    ['Nama Lengkap', 'Email', 'Password', 'Role'],
                    ['Ahmad Fauzi', 'ahmad.fauzi@siswa.sch.id', 'siswa12345', 'siswa'],
                    ['Siti Rahmawati', 'siti.rahmawati@siswa.sch.id', 'siswa12345', 'siswa'],
                    ['Budi Santoso, S.Pd', 'budi.santoso@guru.sch.id', 'guru12345', 'guru'],
                ];
            }
        };

        return Excel::download($export, 'Template_Import_Akun_Pengguna.xlsx');
    }

    public function openImportModal(): void
    {
        $this->resetImportState();

        // Set default role otomatis ke "siswa" jika tersedia
        $siswaRole = $this->roleQuery()->where('nama_role', 'siswa')->first();
        if ($siswaRole) {
            $this->defaultRoleId = (string) $siswaRole->id;
        }

        $this->showImportModal = true;
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->resetImportState();
    }

    protected function resetImportState(): void
    {
        $this->reset([
            'importFile',
            'excelHeaders',
            'excelRows',
            'columnMapping',
            'defaultRoleId',
            'defaultPassword',
        ]);
        $this->headerRow = 1;
        $this->duplicateMode = 'skip';
        $this->resetValidation();
    }

    public function updatedImportFile(): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'importFile.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
            'importFile.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $this->parseExcelFile();
    }

    public function updatedHeaderRow(): void
    {
        if ($this->importFile) {
            $this->parseExcelFile();
        }
    }

    protected function parseExcelFile(): void
    {
        if (! $this->importFile) {
            return;
        }

        try {
            $sheets = Excel::toArray(new class implements ToArray {
                public function array(array $array): array
                {
                    return $array;
                }
            }, $this->importFile);

            $sheetRows = $sheets[0] ?? [];
            $headerIndex = max(0, ((int) $this->headerRow) - 1);

            if (! isset($sheetRows[$headerIndex])) {
                $this->excelHeaders = [];
                $this->excelRows = [];
                $this->addError('importFile', "Baris header ke-{$this->headerRow} tidak ditemukan dalam file Excel.");
                return;
            }

            $rawHeaders = $sheetRows[$headerIndex];
            $dataRows = array_slice($sheetRows, $headerIndex + 1);

            $filteredRows = array_values(array_filter($dataRows, function ($row) {
                if (! is_array($row)) {
                    return false;
                }

                foreach ($row as $cell) {
                    if ($cell !== null && trim((string) $cell) !== '') {
                        return true;
                    }
                }

                return false;
            }));

            $headers = [];
            $firstSampleRow = $filteredRows[0] ?? [];

            foreach ($rawHeaders as $colIndex => $headerTitle) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                $cleanTitle = trim((string) ($headerTitle ?? ''));
                $sampleValue = isset($firstSampleRow[$colIndex]) && trim((string) $firstSampleRow[$colIndex]) !== ''
                    ? Str::limit(trim((string) $firstSampleRow[$colIndex]), 30)
                    : null;

                if ($cleanTitle === '' && $sampleValue === null) {
                    continue;
                }

                $displayTitle = $cleanTitle !== '' ? $cleanTitle : "Kolom {$colLetter} (Tanpa Judul)";
                $label = "Kolom {$colLetter}: {$displayTitle}" . ($sampleValue !== null ? " (Contoh: {$sampleValue})" : '');

                $headers[] = [
                    'index' => $colIndex,
                    'letter' => $colLetter,
                    'title' => $cleanTitle,
                    'label' => $label,
                ];
            }

            $this->excelHeaders = $headers;
            $this->excelRows = $filteredRows;
            $this->autoDetectMapping();
        } catch (\Throwable $e) {
            $this->excelHeaders = [];
            $this->excelRows = [];
            $this->addError('importFile', 'Gagal membaca file Excel: ' . $e->getMessage());
        }
    }

    public function autoDetectMapping(): void
    {
        $mapping = [];

        foreach ($this->getImportFields() as $field => $meta) {
            $mapping[$field] = '';

            foreach ($this->excelHeaders as $header) {
                $normalizedHeader = Str::lower(trim($header['title']));

                if ($normalizedHeader === '') {
                    continue;
                }

                if ($normalizedHeader === $field || in_array($normalizedHeader, $meta['aliases'], true)) {
                    $mapping[$field] = (string) $header['index'];
                    break;
                }
            }
        }

        $this->columnMapping = $mapping;
    }

    public function clearMapping(): void
    {
        foreach (array_keys($this->getImportFields()) as $field) {
            $this->columnMapping[$field] = '';
        }
    }

    protected function buildImportPreview(): array
    {
        if (empty($this->excelRows)) {
            return [];
        }

        $rolesByName = $this->roleQuery()->get()->keyBy(fn($r) => Str::lower($r->nama_role));
        $rolesById = $this->roleQuery()->get()->keyBy('id');
        $defaultRole = $this->defaultRoleId !== '' ? $rolesById->get((int) $this->defaultRoleId) : null;

        $nameCol = $this->columnMapping['name'] ?? '';
        $emailCol = $this->columnMapping['email'] ?? '';
        $passCol = $this->columnMapping['password'] ?? '';
        $roleCol = $this->columnMapping['role'] ?? '';

        // Kumpulkan semua email dari Excel untuk cek ke database dalam 1 query
        $allEmails = [];
        if ($emailCol !== '') {
            foreach ($this->excelRows as $row) {
                $rawEmail = Str::lower(trim((string) ($row[(int) $emailCol] ?? '')));
                if ($rawEmail !== '') {
                    $allEmails[] = $rawEmail;
                }
            }
        }

        $existingEmails = ! empty($allEmails)
            ? User::whereIn(DB::raw('LOWER(email)'), array_unique($allEmails))
            ->pluck('email')
            ->map(fn($e) => Str::lower(trim($e)))
            ->flip()
            ->all()
            : [];

        $seenInBatch = [];
        $preview = [];

        foreach ($this->excelRows as $index => $row) {
            $nama = $nameCol !== '' ? trim((string) ($row[(int) $nameCol] ?? '')) : '';
            $email = $emailCol !== '' ? Str::lower(trim((string) ($row[(int) $emailCol] ?? ''))) : '';
            $excelPass = $passCol !== '' ? trim((string) ($row[(int) $passCol] ?? '')) : '';
            $excelRoleRaw = $roleCol !== '' ? Str::lower(trim((string) ($row[(int) $roleCol] ?? ''))) : '';

            $resolvedPassword = $excelPass !== '' ? $excelPass : $this->defaultPassword;
            $passwordSource = $excelPass !== '' ? 'Excel' : ($this->defaultPassword !== '' ? 'Bawaan' : '-');

            $resolvedRole = $rolesByName->get($excelRoleRaw) ?? $defaultRole;

            $status = 'ready';
            $statusLabel = 'Siap dibuat';

            if ($nama === '') {
                $status = 'invalid';
                $statusLabel = 'Nama kosong';
            } elseif ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $status = 'invalid';
                $statusLabel = 'Email tidak valid';
            } elseif (! $resolvedRole) {
                $status = 'invalid';
                $statusLabel = 'Role belum dipilih';
            } elseif (mb_strlen($resolvedPassword) < 8) {
                $status = 'invalid';
                $statusLabel = 'Password < 8 karakter';
            } elseif (isset($seenInBatch[$email])) {
                $status = 'duplicate_batch';
                $statusLabel = 'Duplikat di Excel';
            } elseif (isset($existingEmails[$email])) {
                $status = 'exists';
                $statusLabel = $this->duplicateMode === 'update' ? 'Akan diperbarui' : 'Sudah terdaftar (Lewati)';
            }

            if ($email !== '') {
                $seenInBatch[$email] = true;
            }

            $preview[] = [
                'no' => $index + 1,
                'name' => $nama !== '' ? $nama : '-',
                'email' => $email !== '' ? $email : '-',
                'role_name' => $resolvedRole ? ucfirst($resolvedRole->nama_role) : '-',
                'role_raw' => $resolvedRole?->nama_role ?? '',
                'password_source' => $passwordSource,
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        return $preview;
    }

    public function importExcel(): void
    {
        $sekolahId = $this->getSekolahId();

        if (! $sekolahId) {
            session()->flash('error', 'Sekolah untuk akun Admin tidak ditemukan.');
            return;
        }

        if (empty($this->excelRows)) {
            $this->addError('importFile', 'Silakan unggah file Excel yang berisi data pengguna terlebih dahulu.');
            return;
        }

        $hasPasswordCol = isset($this->columnMapping['password']) && $this->columnMapping['password'] !== '';
        $hasRoleCol = isset($this->columnMapping['role']) && $this->columnMapping['role'] !== '';

        $this->validate([
            'columnMapping.name' => ['required'],
            'columnMapping.email' => ['required'],
            'defaultRoleId' => [
                $hasRoleCol ? 'nullable' : 'required',
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->whereIn('nama_role', ['guru', 'siswa']),
            ],
            'defaultPassword' => [
                $hasPasswordCol ? 'nullable' : 'required',
                'nullable',
                'string',
                'min:8',
            ],
        ], [
            'columnMapping.name.required' => 'Kolom Excel untuk "Nama Lengkap" wajib dipilih.',
            'columnMapping.email.required' => 'Kolom Excel untuk "Email Login" wajib dipilih.',
            'defaultRoleId.required' => 'Pilih Role Bawaan karena kolom Role tidak dipilih.',
            'defaultPassword.required' => 'Isi Password Bawaan (min. 8 karakter) karena kolom Password tidak dipilih.',
            'defaultPassword.min' => 'Password bawaan minimal 8 karakter.',
        ]);

        $rolesByName = $this->roleQuery()->get()->keyBy(fn($r) => Str::lower($r->nama_role));
        $rolesById = $this->roleQuery()->get()->keyBy('id');
        $defaultRole = $this->defaultRoleId !== '' ? $rolesById->get((int) $this->defaultRoleId) : null;

        $nameCol = (int) $this->columnMapping['name'];
        $emailCol = (int) $this->columnMapping['email'];
        $passCol = ($this->columnMapping['password'] ?? '') !== '' ? (int) $this->columnMapping['password'] : null;
        $roleCol = ($this->columnMapping['role'] ?? '') !== '' ? (int) $this->columnMapping['role'] : null;

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $sekolahId,
            $rolesByName,
            $defaultRole,
            $nameCol,
            $emailCol,
            $passCol,
            $roleCol,
            &$created,
            &$updated,
            &$skipped
        ) {
            $processedEmails = [];

            foreach ($this->excelRows as $row) {
                $nama = trim((string) ($row[$nameCol] ?? ''));
                $email = Str::lower(trim((string) ($row[$emailCol] ?? '')));
                $excelPass = $passCol !== null ? trim((string) ($row[$passCol] ?? '')) : '';
                $excelRoleRaw = $roleCol !== null ? Str::lower(trim((string) ($row[$roleCol] ?? ''))) : '';

                $resolvedPassword = $excelPass !== '' ? $excelPass : $this->defaultPassword;
                $resolvedRole = $rolesByName->get($excelRoleRaw) ?? $defaultRole;

                // Validasi per baris
                if (
                    $nama === ''
                    || $email === ''
                    || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                    || ! $resolvedRole
                    || mb_strlen($resolvedPassword) < 8
                    || isset($processedEmails[$email])
                ) {
                    $skipped++;
                    continue;
                }

                $processedEmails[$email] = true;

                $existingUser = User::whereRaw('LOWER(email) = ?', [$email])->first();

                if ($existingUser) {
                    if ($this->duplicateMode === 'update') {
                        $schoolUserRole = $existingUser->userRoles()
                            ->where('sekolah_id', $sekolahId)
                            ->whereHas('role', fn($q) => $q->whereIn('nama_role', ['guru', 'siswa']))
                            ->first();

                        if ($schoolUserRole) {
                            $existingUser->name = $nama;

                            if ($excelPass !== '' && mb_strlen($excelPass) >= 8) {
                                $existingUser->password = Hash::make($excelPass);
                            }

                            $existingUser->save();

                            // Ubah role hanya jika belum terhubung ke profil Guru/Siswa
                            if ((int) $schoolUserRole->role_id !== (int) $resolvedRole->id) {
                                $hasProfile = Guru::where('user_id', $existingUser->id)->exists()
                                    || Siswa::where('user_id', $existingUser->id)->exists();

                                if (! $hasProfile) {
                                    $schoolUserRole->update(['role_id' => $resolvedRole->id]);
                                }
                            }

                            $updated++;
                            continue;
                        }
                    }

                    $skipped++;
                    continue;
                }

                $user = User::create([
                    'name' => $nama,
                    'email' => $email,
                    'password' => Hash::make($resolvedPassword),
                ]);

                UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $resolvedRole->id,
                    'sekolah_id' => $sekolahId,
                ]);

                $created++;
            }
        });

        $summaryParts = [];
        if ($created > 0) {
            $summaryParts[] = "{$created} akun baru berhasil dibuat";
        }
        if ($updated > 0) {
            $summaryParts[] = "{$updated} akun diperbarui";
        }
        if ($skipped > 0) {
            $summaryParts[] = "{$skipped} baris dilewati";
        }

        session()->flash(
            'success',
            'Import selesai: ' . (count($summaryParts) > 0 ? implode(', ', $summaryParts) . '.' : 'Tidak ada akun yang diproses.')
        );

        $this->closeImportModal();
        $this->resetPage();
    }

    // ==================== CRUD SATUAN ====================

    protected function rules(): array
    {
        $user = $this->isEdit
            ? $this->penggunaQuery()->findOrFail($this->penggunaId)
            : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => $this->isEdit
                ? ['nullable', 'string', 'min:8']
                : ['required', 'string', 'min:8'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')
                    ->whereIn('nama_role', ['guru', 'siswa']),
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role yang dipilih tidak valid.',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();

        $this->isEdit = false;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $user = $this->penggunaQuery()
            ->with('userRoles.role')
            ->findOrFail($id);

        $userRole = $user->userRoles
            ->first(
                fn($item) =>
                (int) $item->sekolah_id === $this->getSekolahId()
            );

        if (! $userRole || ! $userRole->role) {
            session()->flash('error', 'Role akun tidak ditemukan.');
            return;
        }

        $this->penggunaId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role_id = (string) $userRole->role_id;
        $this->password = '';

        $this->isEdit = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        if (! $this->getSekolahId()) {
            $this->addError('form', 'Sekolah untuk akun Admin tidak ditemukan.');
            return;
        }

        $validated = $this->validate();

        $role = $this->roleQuery()->findOrFail((int) $validated['role_id']);

        DB::transaction(function () use ($validated, $role) {
            if ($this->isEdit) {
                $user = $this->penggunaQuery()
                    ->lockForUpdate()
                    ->findOrFail($this->penggunaId);

                $currentRole = $user->userRoles()
                    ->where('sekolah_id', $this->getSekolahId())
                    ->firstOrFail();

                // Jangan sampai profil Guru/Siswa menjadi tidak sesuai role.
                if ((int) $currentRole->role_id !== (int) $role->id) {
                    $hasGuruProfile = Guru::where('user_id', $user->id)->exists();
                    $hasSiswaProfile = Siswa::where('user_id', $user->id)->exists();

                    if ($hasGuruProfile || $hasSiswaProfile) {
                        throw new \RuntimeException(
                            'Role tidak dapat diubah karena akun sudah terhubung dengan profil Guru atau Siswa.'
                        );
                    }
                }

                $user->name = trim($validated['name']);
                $user->email = trim($validated['email']);

                if (filled($validated['password'] ?? null)) {
                    $user->password = Hash::make($validated['password']);
                }

                $user->save();

                // Hanya memperbarui penetapan role milik sekolah Admin.
                $currentRole->update([
                    'role_id' => $role->id,
                ]);
            } else {
                $user = User::create([
                    'name' => trim($validated['name']),
                    'email' => trim($validated['email']),
                    'password' => Hash::make($validated['password']),
                ]);

                UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                    'sekolah_id' => $this->getSekolahId(),
                ]);
            }
        });

        $message = $this->isEdit
            ? 'Akun pengguna berhasil diperbarui.'
            : 'Akun pengguna berhasil ditambahkan.';

        $this->showModal = false;
        $this->resetForm();

        session()->flash('success', $message);
    }

    public function confirmDelete(int $id): void
    {
        $user = $this->penggunaQuery()->findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            return;
        }

        $this->deleteId = $user->id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $user = $this->penggunaQuery()->findOrFail($this->deleteId);

        if ($user->id === auth()->id()) {
            $this->showDeleteModal = false;
            session()->flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            return;
        }

        // Profil akademik harus dikelola dari menu Guru/Siswa,
        // bukan dihapus secara tidak sengaja dari menu akun.
        if (
            Guru::where('user_id', $user->id)->exists()
            || Siswa::where('user_id', $user->id)->exists()
        ) {
            $this->showDeleteModal = false;

            session()->flash(
                'error',
                'Akun masih terhubung dengan profil Guru atau Siswa. Lepaskan atau kelola keterkaitannya terlebih dahulu.'
            );

            return;
        }

        DB::transaction(function () use ($user) {
            $user->userRoles()->delete();
            $user->delete();
        });

        $this->showDeleteModal = false;
        $this->deleteId = null;

        session()->flash('success', 'Akun pengguna berhasil dihapus.');
    }

    protected function resetForm(): void
    {
        $this->resetValidation();

        $this->penggunaId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->role_id = '';
    }

    public function render()
    {
        $roles = $this->roleQuery()->orderBy('nama_role')->get();

        return view('livewire.admin.pengguna.pengguna-manager', [
            'penggunas' => $this->penggunaQuery()
                ->with('userRoles.role')
                ->when(trim($this->search) !== '', function ($query) {
                    $search = trim($this->search);

                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(10),

            'roles' => $roles,
            'importFields' => $this->getImportFields(),
            'importPreview' => $this->showImportModal ? $this->buildImportPreview() : [],

            'totalPengguna' => $this->penggunaQuery()->count(),
            'totalGuru' => $this->penggunaQuery()
                ->whereHas(
                    'userRoles.role',
                    fn($query) =>
                    $query->where('nama_role', 'guru')
                )
                ->count(),
            'totalSiswa' => $this->penggunaQuery()
                ->whereHas(
                    'userRoles.role',
                    fn($query) =>
                    $query->where('nama_role', 'siswa')
                )
                ->count(),
        ])
            ->layout('admin.layouts.app')
            ->title('Akun dan Role Pengguna');
    }
}
