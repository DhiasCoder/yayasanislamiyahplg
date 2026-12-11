<?php

namespace App\Livewire\Landing;

use App\Models\User;
use App\Models\Guru;
use App\Models\PpdbPeriods;
use App\Models\Sekolah;
use App\Models\Siswa;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('user.layouts.app')]
class SekolahShow extends Component
{
    public Sekolah $sekolah;
    public string $slug;

    public string $activeTab = 'program';
    public string $searchGuru = '';

    public function mount(string $slug): void
    {
        $this->slug = strtolower($slug);

        $this->sekolah = Sekolah::with('yayasan')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereRaw('LOWER(jenjang) LIKE ?', ['%' . $this->slug . '%'])
                    ->orWhereRaw('LOWER(kode_sekolah) = ?', [$this->slug]);
            })
            ->firstOrFail();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    /**
     * Cek periode PPDB yang aktif/buka untuk unit sekolah ini
     */
    public function getActivePpdbProperty(): ?PpdbPeriods
    {
        if (!class_exists(PpdbPeriods::class) || !Schema::hasTable('ppdb_periods')) {
            return null;
        }

        return PpdbPeriods::where('sekolah_id', $this->sekolah->id)
            ->whereRaw('LOWER(status) IN (?, ?, ?, ?, ?, ?)', [
                'aktif',
                'buka',
                'dibuka',
                'open',
                'active',
                '1'
            ])
            ->orderByDesc('tanggal_mulai')
            ->first();
    }

    /**
     * URL menuju halaman PPDB masing-masing sekolah
     */
    public function getPpdbUrlProperty(): ?string
    {
        if (!$this->activePpdb) {
            return null;
        }

        if (Route::has('ppdb.daftar')) {
            return route('ppdb.daftar', ['periode' => $this->activePpdb->id]);
        }

        return url('/ppdb/daftar/' . $this->activePpdb->id);
    }

    /**
     * Statistik real-time khusus unit sekolah ini dari database
     */
    public function getStatsProperty(): array
    {
        $sekolahId = $this->sekolah->id;

        $totalSiswa = 0;
        if (class_exists(Siswa::class) && Schema::hasTable((new Siswa)->getTable())) {
            $siswaTable = (new Siswa)->getTable();
            $query = Siswa::query();

            if (Schema::hasColumn($siswaTable, 'sekolah_id')) {
                $query->where('sekolah_id', $sekolahId);
            }
            if (Schema::hasColumn($siswaTable, 'status')) {
                $query->where('status', 'aktif');
            }

            $totalSiswa = $query->count();
        }

        $totalGuru = 0;
        if (class_exists(Guru::class) && Schema::hasTable((new Guru)->getTable())) {
            $guruTable = (new Guru)->getTable();
            $query = Guru::query();

            if (Schema::hasColumn($guruTable, 'sekolah_id')) {
                $query->where('sekolah_id', $sekolahId);
            }
            if (Schema::hasColumn($guruTable, 'is_active')) {
                $query->where('is_active', true);
            }

            $totalGuru = $query->count();
        } elseif (class_exists(User::class) && Schema::hasColumn('users', 'role')) {
            $query = User::where('role', 'guru');
            if (Schema::hasColumn('users', 'sekolah_id')) {
                $query->where('sekolah_id', $sekolahId);
            }
            $totalGuru = $query->count();
        }

        $totalKelas = 0;
        if (class_exists(\App\Models\Kelas::class) && Schema::hasTable((new \App\Models\Kelas)->getTable())) {
            $kelasTable = (new \App\Models\Kelas)->getTable();
            $query = \App\Models\Kelas::query();

            if (Schema::hasColumn($kelasTable, 'sekolah_id')) {
                $query->where('sekolah_id', $sekolahId);
            }

            $totalKelas = $query->count();
        }

        return [
            'siswa' => $totalSiswa,
            'guru'  => $totalGuru,
            'kelas' => $totalKelas,
        ];
    }

    /**
     * Daftar tenaga pendidik real-time + pencarian
     */
    public function getDaftarGuruProperty()
    {
        $sekolahId = $this->sekolah->id;

        if (class_exists(Guru::class) && Schema::hasTable((new Guru)->getTable())) {
            $table = (new Guru)->getTable();
            $nameCol = Schema::hasColumn($table, 'nama_lengkap')
                ? 'nama_lengkap'
                : (Schema::hasColumn($table, 'nama') ? 'nama' : 'name');

            return Guru::query()
                ->when(Schema::hasColumn($table, 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->when(Schema::hasColumn($table, 'is_active'), fn($q) => $q->where('is_active', true))
                ->when($this->searchGuru !== '', fn($q) => $q->where($nameCol, 'like', '%' . $this->searchGuru . '%'))
                ->orderBy($nameCol)
                ->limit(12)
                ->get()
                ->map(fn($g) => [
                    'nama'    => $g->{$nameCol} ?? 'Tenaga Pendidik',
                    'jabatan' => $g->jabatan ?? $g->mata_pelajaran ?? 'Guru Mata Pelajaran',
                    'nip'     => $g->nip ?? $g->nuptk ?? null,
                ]);
        }

        if (class_exists(User::class) && Schema::hasColumn('users', 'role')) {
            return User::where('role', 'guru')
                ->when(Schema::hasColumn('users', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->when($this->searchGuru !== '', fn($q) => $q->where('name', 'like', '%' . $this->searchGuru . '%'))
                ->orderBy('name')
                ->limit(12)
                ->get()
                ->map(fn($u) => [
                    'nama'    => $u->name,
                    'jabatan' => 'Tenaga Pendidik',
                    'nip'     => null,
                ]);
        }

        return collect();
    }

    public function getProfilJenjangProperty(): array
    {
        $jenjang = strtoupper((string) $this->sekolah->jenjang);

        return match (true) {
            str_contains($jenjang, 'SMP') => [
                'tagline'   => 'Membentuk Karakter Islami, Literasi Digital, dan Prestasi Akademik Sejak Dini',
                'deskripsi' => $this->sekolah->nama_sekolah . ' menyelenggarakan pendidikan menengah pertama terpadu yang menyeimbangkan penguasaan ilmu pengetahuan umum, teknologi informasi, serta pembinaan akhlak dan tahfidz Al-Qur\'an.',
                'program'   => [
                    ['judul' => 'Kurikulum Merdeka Terpadu', 'ket' => 'Pembelajaran aktif berbasis proyek (P5) yang mendorong nalar kritis dan kreativitas siswa.'],
                    ['judul' => 'Pembinaan Tahfidz & Ibadah', 'ket' => 'Program hafalan juz pilihan, pembiasaan shalat berjamaah, dan kajian akhlak harian.'],
                    ['judul' => 'Literasi Digital & Sains', 'ket' => 'Pengenalan dasar informatika, laboratorium komputer, serta klub sains dan bahasa.'],
                    ['judul' => 'Ekstrakurikuler Bakat & Minat', 'ket' => 'Pramuka, Paskibra, Futsal, Rohis, Seni Hadroh, dan Palang Merah Remaja (PMR).'],
                ],
            ],
            str_contains($jenjang, 'SMA') => [
                'tagline'   => 'Mempersiapkan Lulusan Unggul, Berakhlak Mulia, dan Siap Menembus Perguruan Tinggi',
                'deskripsi' => $this->sekolah->nama_sekolah . ' berfokus pada penguatan akademik, riset ilmiah, dan pembinaan karakter islami untuk mengantarkan peserta didik meraih prestasi di tingkat daerah maupun nasional.',
                'program'   => [
                    ['judul' => 'Peminatan MIPA & IPS', 'ket' => 'Pendalaman materi sains dan sosial yang terstruktur sesuai minat serta rencana studi lanjut siswa.'],
                    ['judul' => 'Bimbingan Intensif PTN', 'ket' => 'Tryout berkala berbasis CBT, bedah soal SNBP/SNBT, dan konsultasi pemilihan jurusan kuliah.'],
                    ['judul' => 'Olimpiade & Karya Ilmiah', 'ket' => 'Pembinaan khusus OSN, debat bahasa, dan penulisan karya tulis ilmiah remaja.'],
                    ['judul' => 'Kepemimpinan & Kerohanian', 'ket' => 'Penguatan jiwa kepemimpinan melalui OSIS, Rohis, dan mentoring karakter islami.'],
                ],
            ],
            default => [
                'tagline'   => 'Pendidikan Vokasi Islami yang Siap Kerja, Santun, dan Berjiwa Wirausaha',
                'deskripsi' => $this->sekolah->nama_sekolah . ' membekali peserta didik dengan keterampilan praktis berstandar industri, sertifikasi kompetensi, serta etos kerja profesional berlandaskan nilai keislaman.',
                'program'   => [
                    ['judul' => 'Praktik Kejuruan Modern', 'ket' => 'Pembelajaran berbasis praktik langsung di bengkel/laboratorium keahlian sesuai kebutuhan industri.'],
                    ['judul' => 'Praktik Kerja Lapangan (PKL)', 'ket' => 'Program magang terarah di perusahaan dan instansi mitra di Kota Palembang dan sekitarnya.'],
                    ['judul' => 'Uji Sertifikasi Kompetensi', 'ket' => 'Sertifikasi keahlian bekerja sama dengan Lembaga Sertifikasi Profesi (LSP) dan mitra DUDI.'],
                    ['judul' => 'Bursa Kerja & Wirausaha', 'ket' => 'Pendampingan penyaluran kerja lulusan serta inkubasi kewirausahaan digital siswa.'],
                ],
            ],
        };
    }

    public function render()
    {
        $unitLainnya = Sekolah::where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn(Sekolah $item) => [
                'nama'  => strtoupper((string) $item->jenjang),
                'judul' => $item->nama_sekolah,
                'slug'  => Str::slug($item->jenjang ?: $item->kode_sekolah),
                'aktif' => $item->id === $this->sekolah->id,
            ]);

        return view('livewire.landing.sekolah-show', [
            'unitLainnya' => $unitLainnya,
        ])->title($this->sekolah->nama_sekolah . ' - Yayasan Islamiyah Palembang');
    }
}
