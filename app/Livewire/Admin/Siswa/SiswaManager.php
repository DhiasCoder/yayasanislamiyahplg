<?php

namespace App\Livewire\Admin\Siswa;

use App\Exports\SiswaExport;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class SiswaManager extends Component
{
    use WithPagination;
    use WithFileUploads;

    public $search = '';
    public $showModal = false;
    public $showDetailModal = false;
    public $showDeleteModal = false;
    public $showBulkDeleteModal = false;
    public $isEdit = false;
    public $siswaId = null;
    public $detailId = null;

    // Import Excel State
    public $showImportModal = false;
    public $importFile = null;
    public $headerRow = 1;
    public $duplicateMode = 'skip'; // skip | update | create
    public $excelHeaders = [];
    public $excelRows = [];
    public $columnMapping = [];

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
    public $rowUserMapping = [];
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

    /**
     * Daftar field tujuan di database siswa yang bisa di-mapping dari Excel.
     */
    public function getImportFieldGroups(): array
    {
        return [
            'Identitas Utama' => [
                'user_email' => ['label' => 'Akun User (Email Login)', 'required' => false, 'aliases' => ['akun user', 'email akun', 'user email', 'akun login', 'username']],
                'nama_lengkap' => ['label' => 'Nama Lengkap', 'required' => true, 'aliases' => ['nama lengkap', 'nama siswa', 'nama peserta didik', 'nama']],
                'nis' => ['label' => 'NIS', 'required' => false, 'aliases' => ['nis', 'no induk', 'nomor induk siswa']],
                'nisn' => ['label' => 'NISN', 'required' => false, 'aliases' => ['nisn']],
                'nik' => ['label' => 'NIK', 'required' => false, 'aliases' => ['nik', 'no ktp', 'nomor induk kependudukan']],
                'jenis_kelamin' => ['label' => 'Jenis Kelamin (L/P)', 'required' => false, 'aliases' => ['jenis kelamin', 'jk', 'kelamin', 'gender']],
                'tempat_lahir' => ['label' => 'Tempat Lahir', 'required' => false, 'aliases' => ['tempat lahir', 'tmp lahir']],
                'tanggal_lahir' => ['label' => 'Tanggal Lahir', 'required' => false, 'aliases' => ['tanggal lahir', 'tgl lahir']],
                'agama' => ['label' => 'Agama', 'required' => false, 'aliases' => ['agama']],
                'kewarganegaraan' => ['label' => 'Kewarganegaraan', 'required' => false, 'aliases' => ['kewarganegaraan', 'warga negara']],
                'anak_ke' => ['label' => 'Anak Ke-', 'required' => false, 'aliases' => ['anak ke', 'anak ke-']],
                'status_orang_tua' => ['label' => 'Status Orang Tua', 'required' => false, 'aliases' => ['status orang tua', 'status ortu']],
                'bakat_hobi' => ['label' => 'Bakat & Hobi', 'required' => false, 'aliases' => ['bakat', 'hobi', 'bakat hobi', 'bakat & hobi']],
            ],
            'Alamat & Kontak' => [
                'alamat' => ['label' => 'Alamat Lengkap', 'required' => false, 'aliases' => ['alamat', 'alamat lengkap', 'alamat siswa']],
                'status_tempat_tinggal' => ['label' => 'Status Tempat Tinggal', 'required' => false, 'aliases' => ['status tempat tinggal', 'tempat tinggal', 'jenis tinggal']],
                'jarak_rumah' => ['label' => 'Jarak Rumah ke Sekolah', 'required' => false, 'aliases' => ['jarak rumah', 'jarak']],
                'no_telepon' => ['label' => 'No. Telepon Rumah', 'required' => false, 'aliases' => ['no telepon', 'telepon', 'telp']],
                'no_hp' => ['label' => 'No. HP Siswa', 'required' => false, 'aliases' => ['no hp', 'hp', 'nomor hp', 'no wa', 'whatsapp']],
                'email' => ['label' => 'Email Siswa', 'required' => false, 'aliases' => ['email', 'surel', 'e-mail']],
            ],
            'Kesehatan & Riwayat Sekolah' => [
                'tinggi_badan' => ['label' => 'Tinggi Badan (cm)', 'required' => false, 'aliases' => ['tinggi badan', 'tinggi', 'tb']],
                'berat_badan' => ['label' => 'Berat Badan (kg)', 'required' => false, 'aliases' => ['berat badan', 'berat', 'bb']],
                'golongan_darah' => ['label' => 'Golongan Darah', 'required' => false, 'aliases' => ['golongan darah', 'gol darah']],
                'asal_sekolah' => ['label' => 'Asal Sekolah', 'required' => false, 'aliases' => ['asal sekolah', 'sekolah asal', 'sekolah sebelumnya']],
                'nomor_ijazah' => ['label' => 'Nomor Ijazah', 'required' => false, 'aliases' => ['nomor ijazah', 'no ijazah']],
                'tanggal_ijazah' => ['label' => 'Tanggal Ijazah', 'required' => false, 'aliases' => ['tanggal ijazah', 'tgl ijazah']],
                'jumlah_skhun' => ['label' => 'Jumlah Nilai SKHUN', 'required' => false, 'aliases' => ['jumlah skhun', 'nilai skhun', 'skhun']],
                'tahun_masuk' => ['label' => 'Tahun Masuk', 'required' => false, 'aliases' => ['tahun masuk', 'angkatan']],
                'status' => ['label' => 'Status Siswa (aktif/lulus/pindah/keluar)', 'required' => false, 'aliases' => ['status', 'status siswa']],
            ],
            'Data Ayah' => [
                'nama_ayah' => ['label' => 'Nama Ayah', 'required' => false, 'aliases' => ['nama ayah', 'ayah']],
                'tempat_lahir_ayah' => ['label' => 'Tempat Lahir Ayah', 'required' => false, 'aliases' => ['tempat lahir ayah']],
                'tanggal_lahir_ayah' => ['label' => 'Tanggal Lahir Ayah', 'required' => false, 'aliases' => ['tanggal lahir ayah', 'tgl lahir ayah']],
                'pendidikan_ayah' => ['label' => 'Pendidikan Ayah', 'required' => false, 'aliases' => ['pendidikan ayah']],
                'pekerjaan_ayah' => ['label' => 'Pekerjaan Ayah', 'required' => false, 'aliases' => ['pekerjaan ayah']],
                'penghasilan_ayah' => ['label' => 'Penghasilan Ayah', 'required' => false, 'aliases' => ['penghasilan ayah']],
            ],
            'Data Ibu' => [
                'nama_ibu' => ['label' => 'Nama Ibu', 'required' => false, 'aliases' => ['nama ibu', 'ibu']],
                'tempat_lahir_ibu' => ['label' => 'Tempat Lahir Ibu', 'required' => false, 'aliases' => ['tempat lahir ibu']],
                'tanggal_lahir_ibu' => ['label' => 'Tanggal Lahir Ibu', 'required' => false, 'aliases' => ['tanggal lahir ibu', 'tgl lahir ibu']],
                'pendidikan_ibu' => ['label' => 'Pendidikan Ibu', 'required' => false, 'aliases' => ['pendidikan ibu']],
                'pekerjaan_ibu' => ['label' => 'Pekerjaan Ibu', 'required' => false, 'aliases' => ['pekerjaan ibu']],
                'penghasilan_ibu' => ['label' => 'Penghasilan Ibu', 'required' => false, 'aliases' => ['penghasilan ibu']],
            ],
            'Data Wali & Kontak Keluarga' => [
                'nama_wali' => ['label' => 'Nama Wali', 'required' => false, 'aliases' => ['nama wali', 'wali']],
                'hubungan_wali' => ['label' => 'Hubungan Wali', 'required' => false, 'aliases' => ['hubungan wali']],
                'pendidikan_wali' => ['label' => 'Pendidikan Wali', 'required' => false, 'aliases' => ['pendidikan wali']],
                'pekerjaan_wali' => ['label' => 'Pekerjaan Wali', 'required' => false, 'aliases' => ['pekerjaan wali']],
                'penghasilan_wali' => ['label' => 'Penghasilan Wali', 'required' => false, 'aliases' => ['penghasilan wali']],
                'no_hp_orang_tua' => ['label' => 'No. HP Orang Tua / Wali', 'required' => false, 'aliases' => ['no hp orang tua', 'no hp ortu', 'hp orang tua', 'hp ortu']],
                'kewarganegaraan_orang_tua' => ['label' => 'Kewarganegaraan Orang Tua', 'required' => false, 'aliases' => ['kewarganegaraan orang tua', 'kewarganegaraan ortu']],
                'alamat_orang_tua_wali' => ['label' => 'Alamat Orang Tua / Wali', 'required' => false, 'aliases' => ['alamat orang tua', 'alamat ortu', 'alamat wali']],
            ],
        ];
    }

    // ==================== EXPORT EXCEL ====================

    public function exportExcel()
    {
        $sekolahId = $this->getSekolahId();

        if (! $sekolahId) {
            session()->flash('error', 'Sekolah untuk akun Admin tidak ditemukan.');
            return;
        }

        $sekolah = Sekolah::find($sekolahId);
        $namaSekolah = $sekolah?->nama_sekolah ?? $sekolah?->nama ?? 'Sekolah';
        $pengunduh = Auth::user()?->name ?? 'Admin';
        $tanggalUnduh = Carbon::now()->translatedFormat('d F Y H:i');

        $siswas = $this->siswaQuery()
            ->with('user')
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
            ->orderBy('nama_lengkap')
            ->get();

        $fileName = 'Daftar_Peserta_Didik_' . Str::slug($namaSekolah, '_') . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new SiswaExport($siswas, $namaSekolah, $tanggalUnduh, $pengunduh),
            $fileName
        );
    }

    // ==================== IMPORT EXCEL ====================

    public function openImportModal(): void
    {
        $this->resetImportState();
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
            'rowUserMapping',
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

            // Filter baris kosong sepenuhnya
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

                // Lewati kolom yang header dan contoh datanya sama-sama kosong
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

        foreach ($this->getImportFieldGroups() as $fields) {
            foreach ($fields as $dbField => $meta) {
                $mapping[$dbField] = '';

                foreach ($this->excelHeaders as $header) {
                    $normalizedHeader = Str::lower(trim($header['title']));

                    if ($normalizedHeader === '') {
                        continue;
                    }

                    if ($normalizedHeader === $dbField || in_array($normalizedHeader, $meta['aliases'], true)) {
                        $mapping[$dbField] = (string) $header['index'];
                        break;
                    }
                }
            }
        }

        $this->columnMapping = $mapping;
        $this->autoMatchRowUsers();
    }

    public function clearMapping(): void
    {
        foreach ($this->getImportFieldGroups() as $fields) {
            foreach (array_keys($fields) as $dbField) {
                $this->columnMapping[$dbField] = '';
            }
        }

        $this->rowUserMapping = [];
    }

    public function importExcel(): void
    {
        $sekolahId = $this->getSekolahId();

        if (! $sekolahId) {
            session()->flash('error', 'Sekolah untuk akun Admin tidak ditemukan.');
            return;
        }

        if (empty($this->excelRows)) {
            $this->addError('importFile', 'Silakan unggah file Excel yang berisi data siswa terlebih dahulu.');
            return;
        }

        if (! isset($this->columnMapping['nama_lengkap']) || $this->columnMapping['nama_lengkap'] === '') {
            $this->addError('columnMapping.nama_lengkap', 'Kolom Excel untuk "Nama Lengkap" wajib dipilih.');
            return;
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;

        $dateFields = ['tanggal_lahir', 'tanggal_ijazah', 'tanggal_lahir_ayah', 'tanggal_lahir_ibu'];
        $numericFields = ['anak_ke', 'berat_badan', 'tinggi_badan', 'jumlah_skhun', 'penghasilan_ayah', 'penghasilan_ibu', 'penghasilan_wali', 'tahun_masuk'];

        DB::transaction(function () use ($sekolahId, $dateFields, $numericFields, &$imported, &$updated, &$skipped) {
            $assignedUserIdsInBatch = [];

            foreach ($this->excelRows as $rowIndex => $row) {
                $payload = [];

                foreach ($this->columnMapping as $dbField => $colIndex) {
                    if ($colIndex === '' || $colIndex === null || $dbField === 'user_email') {
                        continue;
                    }

                    $rawVal = $row[(int) $colIndex] ?? null;

                    if ($rawVal === null || trim((string) $rawVal) === '' || trim((string) $rawVal) === '-') {
                        $payload[$dbField] = null;
                        continue;
                    }

                    if ($dbField === 'jenis_kelamin') {
                        $jk = Str::upper(trim((string) $rawVal));
                        $payload[$dbField] = match (true) {
                            in_array($jk, ['L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA', 'MALE'], true) => 'L',
                            in_array($jk, ['P', 'PEREMPUAN', 'WANITA', 'FEMALE'], true) => 'P',
                            default => null,
                        };
                    } elseif ($dbField === 'status') {
                        $st = Str::lower(trim((string) $rawVal));
                        $payload[$dbField] = in_array($st, ['aktif', 'lulus', 'pindah', 'keluar'], true) ? $st : 'aktif';
                    } elseif (in_array($dbField, $dateFields, true)) {
                        $payload[$dbField] = $this->parseExcelDate($rawVal);
                    } elseif (in_array($dbField, $numericFields, true)) {
                        $cleanedNumber = preg_replace('/[^0-9.,]/', '', (string) $rawVal);
                        $cleanedNumber = str_replace(',', '.', $cleanedNumber);
                        $payload[$dbField] = is_numeric($cleanedNumber) ? $cleanedNumber : null;
                    } else {
                        $payload[$dbField] = trim((string) $rawVal);
                    }
                }

                if (empty($payload['nama_lengkap'])) {
                    $skipped++;
                    continue;
                }

                $payload['sekolah_id'] = $sekolahId;
                $payload['kewarganegaraan'] = $payload['kewarganegaraan'] ?? 'Indonesia';
                $payload['status'] = $payload['status'] ?? 'aktif';

                // Cek duplikat berdasarkan NISN atau NIS di sekolah aktif
                $existingSiswa = null;
                if (! empty($payload['nisn']) || ! empty($payload['nis'])) {
                    $existingSiswa = Siswa::where('sekolah_id', $sekolahId)
                        ->where(function ($q) use ($payload) {
                            if (! empty($payload['nisn'])) {
                                $q->orWhere('nisn', $payload['nisn']);
                            }
                            if (! empty($payload['nis'])) {
                                $q->orWhere('nis', $payload['nis']);
                            }
                        })
                        ->first();
                }

                // Ambil pilihan akun user dari tabel pencocokan per baris
                $selectedUserId = $this->rowUserMapping[$rowIndex] ?? '';
                if ($selectedUserId !== '' && ! in_array((int) $selectedUserId, $assignedUserIdsInBatch, true)) {
                    $validUser = User::where('id', (int) $selectedUserId)
                        ->whereHas('userRoles', function ($query) use ($sekolahId) {
                            $query->where('sekolah_id', $sekolahId)
                                ->whereHas('role', fn($r) => $r->whereIn('nama_role', ['siswa', 'murid']));
                        })
                        ->exists();

                    $alreadyUsedInDb = Siswa::where('user_id', (int) $selectedUserId)
                        ->when($existingSiswa, fn($q) => $q->where('id', '!=', $existingSiswa->id))
                        ->exists();

                    if ($validUser && ! $alreadyUsedInDb) {
                        $payload['user_id'] = (int) $selectedUserId;
                        $assignedUserIdsInBatch[] = (int) $selectedUserId;
                    }
                }

                if ($existingSiswa) {
                    if ($this->duplicateMode === 'skip') {
                        $skipped++;
                        continue;
                    }

                    if ($this->duplicateMode === 'update') {
                        $updateData = array_filter($payload, fn($val) => $val !== null);
                        $existingSiswa->update($updateData);
                        $updated++;
                        continue;
                    }
                }

                Siswa::create($payload);
                $imported++;
            }
        });

        $summaryParts = [];
        if ($imported > 0) {
            $summaryParts[] = "{$imported} siswa baru ditambahkan";
        }
        if ($updated > 0) {
            $summaryParts[] = "{$updated} data siswa diperbarui";
        }
        if ($skipped > 0) {
            $summaryParts[] = "{$skipped} baris dilewati";
        }

        session()->flash(
            'success',
            'Import selesai: ' . (count($summaryParts) > 0 ? implode(', ', $summaryParts) . '.' : 'Tidak ada data yang diproses.')
        );

        $this->closeImportModal();
        $this->resetPage();
    }

    protected function parseExcelDate($value): ?string
    {
        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            }

            $str = trim((string) $value);
            if ($str === '') {
                return null;
            }

            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    // ==================== CRUD & AKUN USER ====================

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

            'alamat' => ['nullable', 'string'],
            'status_tempat_tinggal' => ['nullable', 'string', 'max:255'],
            'jarak_rumah' => ['nullable', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],

            'berat_badan' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'tinggi_badan' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'golongan_darah' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', '-'])],

            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'nomor_ijazah' => ['nullable', 'string', 'max:255'],
            'tanggal_ijazah' => ['nullable', 'date'],
            'jumlah_skhun' => ['nullable', 'numeric', 'min:0', 'max:1000'],

            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'tempat_lahir_ayah' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir_ayah' => ['nullable', 'date', 'before_or_equal:today'],
            'pendidikan_ayah' => ['nullable', 'string', 'max:255'],
            'pekerjaan_ayah' => ['nullable', 'string', 'max:255'],
            'penghasilan_ayah' => ['nullable', 'numeric', 'min:0'],

            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'tempat_lahir_ibu' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir_ibu' => ['nullable', 'date', 'before_or_equal:today'],
            'pendidikan_ibu' => ['nullable', 'string', 'max:255'],
            'pekerjaan_ibu' => ['nullable', 'string', 'max:255'],
            'penghasilan_ibu' => ['nullable', 'numeric', 'min:0'],

            'nama_wali' => ['nullable', 'string', 'max:255'],
            'hubungan_wali' => ['nullable', 'string', 'max:255'],
            'pendidikan_wali' => ['nullable', 'string', 'max:255'],
            'pekerjaan_wali' => ['nullable', 'string', 'max:255'],
            'penghasilan_wali' => ['nullable', 'numeric', 'min:0'],
            'alamat_orang_tua_wali' => ['nullable', 'string'],
            'kewarganegaraan_orang_tua' => ['nullable', 'string', 'max:255'],
            'no_hp_orang_tua' => ['nullable', 'string', 'max:255'],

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

    public function updatedColumnMapping(): void
    {
        $this->autoMatchRowUsers();
    }

    public function autoMatchRowUsers(): void
    {
        $this->rowUserMapping = [];
        $sekolahId = $this->getSekolahId();

        if (! $sekolahId || empty($this->excelRows)) {
            return;
        }

        $unassignedUsers = User::query()
            ->whereHas('userRoles', function ($query) use ($sekolahId) {
                $query->where('sekolah_id', $sekolahId)
                    ->whereHas('role', fn($r) => $r->whereIn('nama_role', ['siswa', 'murid']));
            })
            ->whereDoesntHave('siswa')
            ->get(['id', 'name', 'email']);

        if ($unassignedUsers->isEmpty()) {
            return;
        }

        $emailCol = $this->columnMapping['user_email'] ?? '';
        $nisnCol = $this->columnMapping['nisn'] ?? '';
        $namaCol = $this->columnMapping['nama_lengkap'] ?? '';

        $usedUserIds = [];

        foreach ($this->excelRows as $rowIndex => $row) {
            $matchedUser = null;

            // 1. Prioritas utama: cocokkan berdasarkan kolom Email Akun User
            if ($emailCol !== '' && ! empty($row[(int) $emailCol])) {
                $excelEmail = Str::lower(trim((string) $row[(int) $emailCol]));
                $matchedUser = $unassignedUsers->first(
                    fn($u) => ! in_array($u->id, $usedUserIds, true)
                        && Str::lower(trim($u->email)) === $excelEmail
                );
            }

            // 2. Prioritas kedua: cocokkan NISN di bagian depan email (misal: 0081234567@siswa.sch.id)
            if (! $matchedUser && $nisnCol !== '' && ! empty($row[(int) $nisnCol])) {
                $excelNisn = trim((string) $row[(int) $nisnCol]);
                if ($excelNisn !== '' && $excelNisn !== '-') {
                    $matchedUser = $unassignedUsers->first(
                        fn($u) => ! in_array($u->id, $usedUserIds, true)
                            && Str::startsWith(Str::lower($u->email), Str::lower($excelNisn) . '@')
                    );
                }
            }

            // 3. Prioritas ketiga: cocokkan Nama Lengkap yang persis sama (hanya jika kandidatnya tunggal)
            if (! $matchedUser && $namaCol !== '' && ! empty($row[(int) $namaCol])) {
                $excelNama = Str::lower(preg_replace('/\s+/', ' ', trim((string) $row[(int) $namaCol])));
                $candidates = $unassignedUsers->filter(
                    fn($u) => ! in_array($u->id, $usedUserIds, true)
                        && Str::lower(preg_replace('/\s+/', ' ', trim($u->name))) === $excelNama
                );

                if ($candidates->count() === 1) {
                    $matchedUser = $candidates->first();
                }
            }

            if ($matchedUser) {
                $this->rowUserMapping[$rowIndex] = (string) $matchedUser->id;
                $usedUserIds[] = $matchedUser->id;
            } else {
                $this->rowUserMapping[$rowIndex] = '';
            }
        }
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
            'importFieldGroups' => $this->getImportFieldGroups(),
        ])->layout('admin.layouts.app')
            ->title('Manajemen Siswa');
    }
}
