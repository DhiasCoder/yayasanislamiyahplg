<?php

namespace App\Livewire\Admin\Akademik;

use App\Models\Nilai;
use App\Models\Rapor;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;

class AkademikManager extends Component
{
    #[Url(as: 'tab', history: true)]
    public string $tab = 'nilai';

    public function pilihTab(string $tab): void
    {
        if (in_array($tab, ['nilai', 'rapor', 'rekap'], true)) {
            $this->tab = $tab;
        }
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

    public function render()
    {
        $sekolahId = $this->sekolahId();

        $sekolah = ($sekolahId && class_exists(Sekolah::class) && Schema::hasTable('sekolahs'))
            ? Sekolah::find($sekolahId)
            : null;

        $tahunAjaranAktif = date('Y') . '/' . (date('Y') + 1);
        if (class_exists(TahunAjaran::class) && Schema::hasTable((new TahunAjaran)->getTable())) {
            $taTable = (new TahunAjaran)->getTable();
            $taQuery = TahunAjaran::query();
            if (Schema::hasColumn($taTable, 'is_active')) {
                $taQuery->where('is_active', true);
            } elseif (Schema::hasColumn($taTable, 'status')) {
                $taQuery->whereIn('status', ['aktif', 'active', '1', 1]);
            }
            $ta = $taQuery->latest()->first();
            if ($ta) {
                $tahunAjaranAktif = $ta->nama ?? $ta->tahun_ajaran ?? $tahunAjaranAktif;
            }
        }

        $ringkasan = [
            'total_nilai'     => 0,
            'rapor_published' => 0,
            'rapor_total'     => 0,
            'total_siswa'     => 0,
        ];

        if ($sekolahId) {
            $ringkasan['total_nilai'] = Nilai::whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))->count();
            $ringkasan['rapor_total'] = Rapor::whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))->count();
            $ringkasan['rapor_published'] = Rapor::whereHas('siswa', fn($q) => $q->where('sekolah_id', $sekolahId))
                ->where('status', 'published')
                ->count();
            $ringkasan['total_siswa'] = Siswa::where('sekolah_id', $sekolahId)->count();
        }

        return view('livewire.admin.akademik.akademik-manager', [
            'sekolah'          => $sekolah,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'ringkasan'        => $ringkasan,
        ])->layout('admin.layouts.app')
            ->title('Manajemen Akademik');
    }
}
