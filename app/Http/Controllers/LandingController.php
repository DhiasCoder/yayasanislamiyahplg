<?php

namespace App\Http\Controllers;

use App\Models\Auth\User;
use App\Models\Guru;
use App\Models\Sekolah;
use App\Models\Siswa;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LandingController extends Controller
{
    public function index()
    {
        // 1. Ambil daftar sekolah aktif & statistik langsung dari database
        $sekolahList = Sekolah::where('is_active', true)
            ->orderBy('id')
            ->get();

        $totalUnits = $sekolahList->count();

        $totalSiswa = class_exists(Siswa::class) && Schema::hasTable((new Siswa)->getTable())
            ? (Schema::hasColumn((new Siswa)->getTable(), 'status')
                ? Siswa::where('status', 'aktif')->count()
                : Siswa::count())
            : 0;

        if (class_exists(Guru::class) && Schema::hasTable((new Guru)->getTable())) {
            $totalGuru = Schema::hasColumn((new Guru)->getTable(), 'is_active')
                ? Guru::where('is_active', true)->count()
                : Guru::count();
        } elseif (class_exists(User::class) && Schema::hasColumn('users', 'role')) {
            $totalGuru = User::where('role', 'guru')->count();
        } else {
            $totalGuru = 0;
        }

        $stats = [
            'units' => $totalUnits,
            'siswa' => $totalSiswa,
            'guru'  => $totalGuru,
        ];

        // 2. Detail profil & program per jenjang
        $jenjangMeta = [
            'SMP' => [
                'badge' => 'Jenjang Menengah Pertama',
                'desc'  => 'Membentuk fondasi akhlakul karimah, literasi dasar, dan kemandirian siswa dalam lingkungan belajar yang islami dan kondusif.',
                'fitur' => [
                    'Kurikulum Merdeka Terintegrasi',
                    'Pembinaan Tahfidz & Ibadah Harian',
                    'Ekstrakurikuler Sains, Seni & Olahraga',
                ],
            ],
            'SMA' => [
                'badge' => 'Jenjang Menengah Atas',
                'desc'  => 'Mempersiapkan lulusan unggul secara akademik dan spiritual menuju perguruan tinggi negeri maupun swasta terbaik.',
                'fitur' => [
                    'Peminatan MIPA & IPS',
                    'Program Intensif Persiapan PTN',
                    'Pembinaan Olimpiade & Karya Ilmiah',
                ],
            ],
            'SMK' => [
                'badge' => 'Jenjang Vokasi & Kejuruan',
                'desc'  => 'Mencetak tenaga profesional siap kerja dan berjiwa wirausaha melalui praktik kejuruan modern dan kemitraan industri.',
                'fitur' => [
                    'Praktik Kerja Lapangan (PKL)',
                    'Uji Sertifikasi Kompetensi Keahlian',
                    'Kemitraan Dunia Usaha & Industri',
                ],
            ],
        ];

        // 3. Susun data kartu Unit Pendidikan dari tabel sekolah
        $units = $sekolahList->map(function (Sekolah $sekolah) use ($jenjangMeta) {
            $jenjangUpper = strtoupper((string) $sekolah->jenjang);
            $slug = Str::slug($sekolah->jenjang ?: $sekolah->kode_sekolah);
            $meta = $jenjangMeta[$jenjangUpper] ?? [
                'badge' => 'Satuan Pendidikan ' . $jenjangUpper,
                'desc'  => 'Satuan pendidikan di bawah naungan Yayasan Islamiyah Palembang yang mengintegrasikan ilmu pengetahuan dan nilai keislaman.',
                'fitur' => [
                    'Kurikulum Nasional Terintegrasi',
                    'Pembinaan Karakter & Ibadah',
                    'Layanan Akademik SIMAK & E-Learning',
                ],
            ];

            return [
                'id'           => $sekolah->id,
                'slug'         => $slug,
                'nama'         => $jenjangUpper ?: $sekolah->kode_sekolah,
                'judul'        => $sekolah->nama_sekolah,
                'kode_sekolah' => $sekolah->kode_sekolah,
                'alamat'       => $sekolah->alamat,
                'logo'         => $sekolah->logo,
                'badge'        => $meta['badge'],
                'desc'         => $meta['desc'],
                'fitur'        => $meta['fitur'],
                'url'          => route('sekolah.show', $slug),
            ];
        })->values()->all();

        return view('welcome', compact('stats', 'units'));
    }

    public function showSekolah(string $slug)
    {
        $key = strtolower($slug);

        $sekolah = Sekolah::where('is_active', true)
            ->where(function ($query) use ($key) {
                $query->whereRaw('LOWER(jenjang) = ?', [$key])
                    ->orWhereRaw('LOWER(kode_sekolah) = ?', [$key]);
            })
            ->firstOrFail();

        $viewMap = [
            'smp' => 'sekolah.smp',
            'sma' => 'sekolah.sma',
            'smk' => 'sekolah.smk',
        ];

        $viewName = $viewMap[strtolower((string) $sekolah->jenjang)] ?? null;
        abort_unless($viewName && view()->exists($viewName), 404);

        return view($viewName, compact('sekolah'));
    }
}
