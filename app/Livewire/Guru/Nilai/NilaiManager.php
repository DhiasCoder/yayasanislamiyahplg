<?php

namespace App\Livewire\Guru\Nilai;

use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\Ujian;
use App\Models\UjianQuestion;
use App\Models\UjianResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class NilaiManager extends Component
{
    public string $tabAktif = 'tugas';

    public $pengajaran_id = '';
    public $tugas_id = '';
    public $ujian_id = '';

    // Tab Tugas
    public array $nilaiInputs = [];
    public array $feedbackInputs = [];

    // Modal Koreksi Essay Ujian
    public bool $showModalEssay = false;
    public ?int $selectedResultId = null;
    public array $essayNilaiInputs = [];
    public array $detailSoalUjian = [];

    // Tab Praktik (opsional jika guru mengadakan praktik)
    public string $keteranganPraktik = '';
    public array $praktikNilaiInputs = [];
    public array $praktikCatatanInputs = [];

    // Tab Rekap Nilai (bobot default; otomatis disesuaikan jika tidak ada praktik)
    public int $bobotTugas = 30;
    public int $bobotUjian = 50;
    public int $bobotPraktik = 20;

    private function guru()
    {
        $guru = Auth::user()->guru;

        abort_if(!$guru, 403);

        return $guru;
    }

    public function updatedPengajaranId(): void
    {
        $this->tugas_id = '';
        $this->ujian_id = '';
        $this->nilaiInputs = [];
        $this->feedbackInputs = [];
        $this->closeModalEssay();

        $this->muatFormPraktik();
    }

    public function updatedTabAktif(string $tab): void
    {
        if ($tab === 'praktik' && $this->pengajaran_id) {
            $this->muatFormPraktik();
        }
    }

    public function updatedTugasId(): void
    {
        $this->nilaiInputs = [];
        $this->feedbackInputs = [];

        if (!$this->tugas_id) {
            return;
        }

        $tugas = Tugas::where('guru_id', $this->guru()->id)
            ->where('pengajaran_id', $this->pengajaran_id)
            ->findOrFail($this->tugas_id);

        foreach ($tugas->pengumpulan as $pengumpulan) {
            $this->nilaiInputs[$pengumpulan->id] = $pengumpulan->nilai;
            $this->feedbackInputs[$pengumpulan->id] = $pengumpulan->feedback_guru;
        }
    }

    public function simpanNilaiTugas(): void
    {
        $guru = $this->guru();
        $this->resetErrorBag();

        $tugas = Tugas::where('guru_id', $guru->id)
            ->where('pengajaran_id', $this->pengajaran_id)
            ->findOrFail($this->tugas_id);

        $pengumpulan = $tugas->pengumpulan()->get();

        foreach ($pengumpulan as $item) {
            $nilai = $this->nilaiInputs[$item->id] ?? null;

            if ($nilai === null || $nilai === '') {
                continue;
            }

            if (!is_numeric($nilai) || $nilai < 0 || $nilai > $tugas->nilai_maksimal) {
                $this->addError(
                    "nilaiInputs.{$item->id}",
                    "Nilai harus antara 0 sampai {$tugas->nilai_maksimal}."
                );

                continue;
            }

            $item->update([
                'nilai' => $nilai,
                'feedback_guru' => $this->feedbackInputs[$item->id] ?? null,
            ]);
        }

        if (count($this->getErrorBag()) > 0) {
            return;
        }

        session()->flash('success', 'Nilai tugas berhasil disimpan.');
    }

    // =========================================================================
    // 1. SOLUSI PENILAIAN SOAL ESSAY UJIAN
    // =========================================================================

    private function resolveJawabanSchema(): array
    {
        $relation = (new UjianQuestion)->jawabans();
        $model    = $relation->getRelated();
        $table    = $model->getTable();
        $fkSoal   = $relation->getForeignKeyName();
        $cols     = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];

        $colResultId = collect(['ujian_result_id', 'result_id'])->first(fn($c) => in_array($c, $cols, true));
        $colSiswaId  = collect(['siswa_id', 'user_id'])->first(fn($c) => in_array($c, $cols, true));
        $colJawaban  = collect(['jawaban', 'jawaban_siswa', 'jawaban_essay', 'isi_jawaban', 'answer'])->first(fn($c) => in_array($c, $cols, true));
        $colNilai    = collect(['nilai', 'skor', 'poin', 'score'])->first(fn($c) => in_array($c, $cols, true));
        $colIsBenar  = collect(['is_benar', 'is_correct'])->first(fn($c) => in_array($c, $cols, true));

        return [
            'table'       => $table,
            'fkSoal'      => $fkSoal,
            'cols'        => $cols,
            'colResultId' => $colResultId,
            'colSiswaId'  => $colSiswaId,
            'colJawaban'  => $colJawaban,
            'colNilai'    => $colNilai,
            'colIsBenar'  => $colIsBenar,
        ];
    }

    private function ambilJawabanSiswaUjian(UjianResult $result, Collection $questionIds, array $schema): Collection
    {
        if (empty($schema['table']) || !Schema::hasTable($schema['table']) || $questionIds->isEmpty()) {
            return collect();
        }

        $query = DB::table($schema['table'])
            ->whereIn($schema['fkSoal'], $questionIds);

        if ($schema['colResultId']) {
            $query->where($schema['colResultId'], $result->id);
        } elseif ($schema['colSiswaId']) {
            $targetId = $schema['colSiswaId'] === 'user_id'
                ? ($result->siswa?->user_id ?? 0)
                : $result->siswa_id;
            $query->where($schema['colSiswaId'], $targetId);
        }

        return $query->get()->keyBy($schema['fkSoal']);
    }

    public function bukaKoreksiEssay(int $resultId): void
    {
        $guru = $this->guru();
        $this->resetValidation();

        $result = UjianResult::with(['siswa.user', 'ujian.questions' => fn($q) => $q->orderBy('id')])
            ->whereHas('ujian.pengajaran', fn($q) => $q->where('guru_id', $guru->id))
            ->findOrFail($resultId);

        $schema     = $this->resolveJawabanSchema();
        $questions  = $result->ujian->questions;
        $jawabanMap = $this->ambilJawabanSiswaUjian($result, $questions->pluck('id'), $schema);

        $this->selectedResultId = $result->id;
        $this->essayNilaiInputs = [];
        $this->detailSoalUjian  = [];

        foreach ($questions as $index => $q) {
            $ansRow      = $jawabanMap->get($q->id);
            $teksJawaban = ($schema['colJawaban'] && $ansRow) ? ($ansRow->{$schema['colJawaban']} ?? null) : null;
            $isEssay     = ($q->tipe_soal ?? 'pilihan_ganda') === 'essay';

            $poinTersimpan = null;
            if ($schema['colNilai'] && $ansRow && isset($ansRow->{$schema['colNilai']})) {
                $poinTersimpan = (float) $ansRow->{$schema['colNilai']};
            }

            if ($isEssay) {
                $this->essayNilaiInputs[$q->id] = $poinTersimpan !== null ? $poinTersimpan : '';
            } else {
                // Hitung poin PG otomatis
                $benarPg = false;
                if ($schema['colIsBenar'] && $ansRow && isset($ansRow->{$schema['colIsBenar']})) {
                    $benarPg = (bool) $ansRow->{$schema['colIsBenar']};
                } elseif ($teksJawaban !== null && $q->jawaban_benar !== null) {
                    $benarPg = strtolower(trim((string) $teksJawaban)) === strtolower(trim((string) $q->jawaban_benar));
                }

                $poinTersimpan = $poinTersimpan ?? ($benarPg ? (float) $q->bobot : 0.0);
            }

            $this->detailSoalUjian[] = [
                'id'            => $q->id,
                'nomor'         => $index + 1,
                'tipe_soal'     => $q->tipe_soal ?? 'pilihan_ganda',
                'pertanyaan'    => $q->pertanyaan,
                'bobot'         => (float) $q->bobot,
                'jawaban_benar' => $q->jawaban_benar,
                'jawaban_siswa' => $teksJawaban,
                'poin_pg'       => !$isEssay ? (float) $poinTersimpan : 0.0,
            ];
        }

        $this->showModalEssay = true;
    }

    public function closeModalEssay(): void
    {
        $this->showModalEssay   = false;
        $this->selectedResultId = null;
        $this->essayNilaiInputs = [];
        $this->detailSoalUjian  = [];
    }

    public function simpanNilaiEssay(): void
    {
        if (!$this->selectedResultId) {
            return;
        }

        $guru = $this->guru();
        $this->resetErrorBag();

        $result = UjianResult::with(['siswa', 'ujian.questions' => fn($q) => $q->orderBy('id')])
            ->whereHas('ujian.pengajaran', fn($q) => $q->where('guru_id', $guru->id))
            ->findOrFail($this->selectedResultId);

        $questions  = $result->ujian->questions;
        $schema     = $this->resolveJawabanSchema();
        $jawabanMap = $this->ambilJawabanSiswaUjian($result, $questions->pluck('id'), $schema);

        $totalBobot = 0.0;
        $totalPoin  = 0.0;

        foreach ($questions as $q) {
            $bobot   = (float) ($q->bobot ?: 10);
            $isEssay = ($q->tipe_soal ?? 'pilihan_ganda') === 'essay';

            $totalBobot += $bobot;

            if ($isEssay) {
                $rawInput = $this->essayNilaiInputs[$q->id] ?? null;

                if ($rawInput === null || $rawInput === '') {
                    $poinEssay = 0.0;
                } elseif (!is_numeric($rawInput) || $rawInput < 0 || $rawInput > $bobot) {
                    $this->addError(
                        "essayNilaiInputs.{$q->id}",
                        "Poin essay soal ini harus antara 0 sampai {$bobot}."
                    );
                    continue;
                } else {
                    $poinEssay = (float) $rawInput;
                }

                $totalPoin += $poinEssay;

                // Simpan ke tabel jawaban jika kolom nilai/skor tersedia
                $ansRow = $jawabanMap->get($q->id);
                if ($ansRow && $schema['colNilai']) {
                    $updateData = [$schema['colNilai'] => $poinEssay];
                    if ($schema['colIsBenar']) {
                        $updateData[$schema['colIsBenar']] = $poinEssay > 0;
                    }

                    DB::table($schema['table'])
                        ->where('id', $ansRow->id)
                        ->update($updateData);
                }
            } else {
                // Poin pilihan ganda
                $ansRow = $jawabanMap->get($q->id);
                $poinPg = 0.0;

                if ($schema['colNilai'] && $ansRow && isset($ansRow->{$schema['colNilai']})) {
                    $poinPg = (float) $ansRow->{$schema['colNilai']};
                } elseif ($schema['colIsBenar'] && $ansRow && isset($ansRow->{$schema['colIsBenar']})) {
                    $poinPg = $ansRow->{$schema['colIsBenar']} ? $bobot : 0.0;
                } elseif ($schema['colJawaban'] && $ansRow && $q->jawaban_benar !== null) {
                    $teks = (string) ($ansRow->{$schema['colJawaban']} ?? '');
                    if (strtolower(trim($teks)) === strtolower(trim((string) $q->jawaban_benar))) {
                        $poinPg = $bobot;
                    }
                }

                $totalPoin += $poinPg;
            }
        }

        if (count($this->getErrorBag()) > 0) {
            return;
        }

        $skorAkhir = $totalBobot > 0
            ? round(($totalPoin / $totalBobot) * 100, 2)
            : 0.0;

        $result->update([
            'skor' => $skorAkhir,
        ]);

        $this->closeModalEssay();
        session()->flash('success', "Nilai essay disimpan & skor ujian diperbarui menjadi {$skorAkhir}.");
    }

    // =========================================================================
    // 2. SOLUSI NILAI PRAKTIK (OPSIONAL JIKA GURU MEMBERIKAN PRAKTIK)
    // =========================================================================

    private function ambilSiswaPengajaran(?Pengajaran $pengajaran): Collection
    {
        if (!$pengajaran) {
            return collect();
        }

        $siswaTable = (new Siswa)->getTable();
        if (Schema::hasTable($siswaTable) && Schema::hasColumn($siswaTable, 'kelas_id') && $pengajaran->kelas_id) {
            $siswas = Siswa::with('user')
                ->where('kelas_id', $pengajaran->kelas_id)
                ->orderBy('nama_lengkap')
                ->get();

            if ($siswas->isNotEmpty()) {
                return $siswas;
            }
        }

        // Fallback jika relasi siswa ke kelas melalui pivot atau aktivitas pengajaran
        $ids = collect()
            ->merge(PengumpulanTugas::whereHas('tugas', fn($q) => $q->where('pengajaran_id', $pengajaran->id))->pluck('siswa_id'))
            ->merge(UjianResult::whereHas('ujian', fn($q) => $q->where('pengajaran_id', $pengajaran->id))->pluck('siswa_id'))
            ->merge(Nilai::where('pengajaran_id', $pengajaran->id)->pluck('siswa_id'))
            ->unique()
            ->filter();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Siswa::with('user')
            ->whereIn('id', $ids)
            ->orderBy('nama_lengkap')
            ->get();
    }

    private function resolveTahunAjaranId(Pengajaran $pengajaran): ?int
    {
        if (!empty($pengajaran->tahun_ajaran_id)) {
            return (int) $pengajaran->tahun_ajaran_id;
        }

        return TahunAjaran::latest()->value('id');
    }

    public function muatFormPraktik(): void
    {
        $this->praktikNilaiInputs   = [];
        $this->praktikCatatanInputs = [];
        $this->keteranganPraktik    = '';

        if (!$this->pengajaran_id) {
            return;
        }

        $pengajaran = Pengajaran::where('guru_id', $this->guru()->id)
            ->find($this->pengajaran_id);

        if (!$pengajaran) {
            return;
        }

        $tahunAjaranId = $this->resolveTahunAjaranId($pengajaran);
        $siswas        = $this->ambilSiswaPengajaran($pengajaran);

        $existingPraktik = Nilai::where('pengajaran_id', $pengajaran->id)
            ->when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->where('jenis_nilai', 'praktik')
            ->get()
            ->keyBy('siswa_id');

        $firstNote = $existingPraktik->pluck('keterangan')->filter()->first();
        if ($firstNote) {
            $this->keteranganPraktik = (string) explode(' - ', $firstNote)[0];
        }

        foreach ($siswas as $siswa) {
            $row = $existingPraktik->get($siswa->id);
            $this->praktikNilaiInputs[$siswa->id] = $row ? (float) $row->nilai : '';

            $catatan = '';
            if ($row && $row->keterangan && str_contains($row->keterangan, ' - ')) {
                $catatan = explode(' - ', $row->keterangan, 2)[1] ?? '';
            }
            $this->praktikCatatanInputs[$siswa->id] = $catatan;
        }
    }

    public function simpanNilaiPraktik(): void
    {
        $guru = $this->guru();
        $this->resetErrorBag();

        $pengajaran = Pengajaran::where('guru_id', $guru->id)
            ->findOrFail($this->pengajaran_id);

        $tahunAjaranId = $this->resolveTahunAjaranId($pengajaran);
        $siswas        = $this->ambilSiswaPengajaran($pengajaran);
        $judulKegiatan = trim($this->keteranganPraktik) ?: 'Nilai Praktik';

        $jumlahDisimpan = 0;

        foreach ($siswas as $siswa) {
            $nilai = $this->praktikNilaiInputs[$siswa->id] ?? null;

            // Jika dikosongkan, hapus entri praktik siswa tsb jika ada (karena praktik opsional)
            if ($nilai === null || $nilai === '') {
                Nilai::where('siswa_id', $siswa->id)
                    ->where('pengajaran_id', $pengajaran->id)
                    ->when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
                    ->where('jenis_nilai', 'praktik')
                    ->delete();
                continue;
            }

            if (!is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
                $this->addError(
                    "praktikNilaiInputs.{$siswa->id}",
                    'Nilai praktik harus antara 0 sampai 100.'
                );
                continue;
            }

            $catatanSiswa = trim($this->praktikCatatanInputs[$siswa->id] ?? '');
            $keterangan   = $catatanSiswa !== ''
                ? "{$judulKegiatan} - {$catatanSiswa}"
                : $judulKegiatan;

            Nilai::updateOrCreate(
                [
                    'siswa_id'        => $siswa->id,
                    'pengajaran_id'   => $pengajaran->id,
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'jenis_nilai'     => 'praktik',
                ],
                [
                    'nilai'      => (float) $nilai,
                    'keterangan' => $keterangan,
                ]
            );

            $jumlahDisimpan++;
        }

        if (count($this->getErrorBag()) > 0) {
            return;
        }

        session()->flash('success', "Berhasil menyimpan nilai praktik untuk {$jumlahDisimpan} siswa.");
    }

    public function hapusSemuaNilaiPraktik(): void
    {
        $pengajaran = Pengajaran::where('guru_id', $this->guru()->id)
            ->findOrFail($this->pengajaran_id);

        $tahunAjaranId = $this->resolveTahunAjaranId($pengajaran);

        Nilai::where('pengajaran_id', $pengajaran->id)
            ->when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->where('jenis_nilai', 'Praktik')
            ->delete();

        $this->muatFormPraktik();
        session()->flash('success', 'Seluruh nilai praktik pada kelas ini telah dihapus.');
    }

    // =========================================================================
    // 3. SOLUSI REKAP NILAI & SINKRONISASI KE BUKU INDUK (nilais)
    // =========================================================================

    private function buildRekapData(?Pengajaran $pengajaran, Collection $siswas): array
    {
        if (!$pengajaran || $siswas->isEmpty()) {
            return [
                'rows'        => collect(),
                'hasPraktik'  => false,
                'totalTugas'  => 0,
                'totalUjian'  => 0,
                'rataKelas'   => null,
                'jumlahTuntas' => 0,
            ];
        }

        $tahunAjaranId = $this->resolveTahunAjaranId($pengajaran);

        // 1. Data Tugas
        $tugasCollection = Tugas::where('guru_id', $this->guru()->id)
            ->where('pengajaran_id', $pengajaran->id)
            ->get(['id', 'nilai_maksimal']);

        $tugasMapMaks = $tugasCollection->pluck('nilai_maksimal', 'id');

        $pengumpulanPerSiswa = PengumpulanTugas::whereIn('tugas_id', $tugasCollection->pluck('id'))
            ->whereNotNull('nilai')
            ->get(['siswa_id', 'tugas_id', 'nilai'])
            ->groupBy('siswa_id');

        // 2. Data Kuis & Ujian
        $ujianCollection = Ujian::where('pengajaran_id', $pengajaran->id)
            ->get(['id', 'jenis']);

        $ujianHasilPerSiswa = UjianResult::whereIn('ujian_id', $ujianCollection->pluck('id'))
            ->whereNotNull('skor')
            ->get(['siswa_id', 'ujian_id', 'skor'])
            ->groupBy('siswa_id');

        // 3. Data Praktik (dari tabel nilais)
        $praktikPerSiswa = Nilai::where('pengajaran_id', $pengajaran->id)
            ->when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->where('jenis_nilai', 'Praktik')
            ->pluck('nilai', 'siswa_id');

        $hasPraktik = $praktikPerSiswa->isNotEmpty();

        $wTugas   = max(0, (float) $this->bobotTugas);
        $wUjian   = max(0, (float) $this->bobotUjian);
        $wPraktik = $hasPraktik ? max(0, (float) $this->bobotPraktik) : 0.0;

        $rows = $siswas->map(function ($siswa) use (
            $tugasCollection,
            $tugasMapMaks,
            $pengumpulanPerSiswa,
            $ujianCollection,
            $ujianHasilPerSiswa,
            $praktikPerSiswa,
            $wTugas,
            $wUjian,
            $wPraktik,
        ) {
            // Rata-rata Tugas (dinormalisasi ke skala 0-100)
            $kumpulList = $pengumpulanPerSiswa->get($siswa->id, collect());
            $rataTugas  = null;
            if ($kumpulList->isNotEmpty()) {
                $rataTugas = round($kumpulList->avg(function ($item) use ($tugasMapMaks) {
                    $maks = (float) ($tugasMapMaks[$item->tugas_id] ?? 100);
                    return $maks > 0 ? (((float) $item->nilai / $maks) * 100) : (float) $item->nilai;
                }), 2);
            }

            // Rata-rata Ujian
            $ujianList = $ujianHasilPerSiswa->get($siswa->id, collect());
            $rataUjian = $ujianList->isNotEmpty()
                ? round((float) $ujianList->avg('skor'), 2)
                : null;

            // Nilai Praktik (jika ada)
            $nilaiPraktik = $praktikPerSiswa->has($siswa->id)
                ? round((float) $praktikPerSiswa->get($siswa->id), 2)
                : null;

            // Hitung Nilai Akhir Berbobot Adaptif (komponen yang kosong tidak menghukum siswa)
            $totalBobotAktif = 0.0;
            $akumulasi       = 0.0;

            if ($rataTugas !== null && $wTugas > 0) {
                $akumulasi       += $rataTugas * $wTugas;
                $totalBobotAktif += $wTugas;
            }
            if ($rataUjian !== null && $wUjian > 0) {
                $akumulasi       += $rataUjian * $wUjian;
                $totalBobotAktif += $wUjian;
            }
            if ($nilaiPraktik !== null && $wPraktik > 0) {
                $akumulasi       += $nilaiPraktik * $wPraktik;
                $totalBobotAktif += $wPraktik;
            }

            $nilaiAkhir = $totalBobotAktif > 0
                ? round($akumulasi / $totalBobotAktif, 2)
                : null;

            $predikat = '-';
            if ($nilaiAkhir !== null) {
                $predikat = match (true) {
                    $nilaiAkhir >= 85 => 'A',
                    $nilaiAkhir >= 75 => 'B',
                    $nilaiAkhir >= 65 => 'C',
                    default           => 'D',
                };
            }

            return [
                'siswa'         => $siswa,
                'nama'          => $siswa->nama_lengkap ?? $siswa->user?->name ?? 'Siswa',
                'nis'           => $siswa->nis ?? null,
                'rata_tugas'    => $rataTugas,
                'jml_tugas'     => $kumpulList->count() . '/' . $tugasCollection->count(),
                'rata_ujian'    => $rataUjian,
                'jml_ujian'     => $ujianList->count() . '/' . $ujianCollection->count(),
                'nilai_praktik' => $nilaiPraktik,
                'nilai_akhir'   => $nilaiAkhir,
                'predikat'      => $predikat,
                'tuntas'        => $nilaiAkhir !== null && $nilaiAkhir >= 75,
            ];
        });

        $nilaiValid = $rows->pluck('nilai_akhir')->filter(fn($v) => $v !== null);

        return [
            'rows'         => $rows,
            'hasPraktik'   => $hasPraktik,
            'totalTugas'   => $tugasCollection->count(),
            'totalUjian'   => $ujianCollection->count(),
            'rataKelas'    => $nilaiValid->isNotEmpty() ? round((float) $nilaiValid->avg(), 2) : null,
            'jumlahTuntas' => $rows->where('tuntas', true)->count(),
        ];
    }

    public function sinkronkanRekapKeBukuInduk(): void
    {
        $guru = $this->guru();

        $pengajaran = Pengajaran::where('guru_id', $guru->id)
            ->findOrFail($this->pengajaran_id);

        $tahunAjaranId = $this->resolveTahunAjaranId($pengajaran);
        $siswas        = $this->ambilSiswaPengajaran($pengajaran);
        $rekap         = $this->buildRekapData($pengajaran, $siswas);

        $synced = 0;

        DB::transaction(function () use ($rekap, $pengajaran, $tahunAjaranId, &$synced) {
            foreach ($rekap['rows'] as $row) {
                $siswaId = $row['siswa']->id;

                if ($row['rata_tugas'] !== null) {
                    Nilai::updateOrCreate(
                        [
                            'siswa_id'        => $siswaId,
                            'pengajaran_id'   => $pengajaran->id,
                            'tahun_ajaran_id' => $tahunAjaranId,
                            'jenis_nilai'     => 'tugas',
                        ],
                        [
                            'nilai'      => $row['rata_tugas'],
                            'keterangan' => 'Rekap rata-rata tugas',
                        ]
                    );
                }

                if ($row['rata_ujian'] !== null) {
                    Nilai::updateOrCreate(
                        [
                            'siswa_id'        => $siswaId,
                            'pengajaran_id'   => $pengajaran->id,
                            'tahun_ajaran_id' => $tahunAjaranId,
                            'jenis_nilai'     => 'ujian',
                        ],
                        [
                            'nilai'      => $row['rata_ujian'],
                            'keterangan' => 'Rekap rata-rata kuis & ujian',
                        ]
                    );
                }

                if ($row['nilai_akhir'] !== null) {
                    Nilai::updateOrCreate(
                        [
                            'siswa_id'        => $siswaId,
                            'pengajaran_id'   => $pengajaran->id,
                            'tahun_ajaran_id' => $tahunAjaranId,
                            'jenis_nilai'     => 'lainnya',
                        ],
                        [
                            'nilai'      => $row['nilai_akhir'],
                            'keterangan' => "Nilai Akhir (Predikat {$row['predikat']})",
                        ]
                    );
                    $synced++;
                }
            }
        });

        session()->flash('success', "Rekap nilai {$synced} siswa berhasil disinkronkan ke Buku Induk Nilai.");
    }

    public function render()
    {
        $guru = $this->guru();

        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
            ->where('guru_id', $guru->id)
            ->where('is_active', true)
            ->get();

        $tugasList         = collect();
        $ujianList         = collect();
        $pengumpulan       = collect();
        $hasilUjian        = collect();
        $jumlahSoalEssay   = 0;
        $siswaPengajaran   = collect();
        $rekapData         = [
            'rows'         => collect(),
            'hasPraktik'   => false,
            'totalTugas'   => 0,
            'totalUjian'   => 0,
            'rataKelas'    => null,
            'jumlahTuntas' => 0,
        ];

        if ($this->pengajaran_id) {
            $pengajaran = $pengajaranList->firstWhere('id', (int) $this->pengajaran_id);

            if ($pengajaran) {
                $siswaPengajaran = $this->ambilSiswaPengajaran($pengajaran);

                $tugasList = Tugas::where('guru_id', $guru->id)
                    ->where('pengajaran_id', $pengajaran->id)
                    ->latest()
                    ->get();

                $ujianList = Ujian::where('pengajaran_id', $pengajaran->id)
                    ->withCount([
                        'results',
                        'questions as essay_count' => fn($q) => $q->where('tipe_soal', 'essay'),
                    ])
                    ->latest()
                    ->get();

                if ($this->tugas_id) {
                    $pengumpulan = PengumpulanTugas::with('siswa.user')
                        ->where('tugas_id', $this->tugas_id)
                        ->latest()
                        ->get();
                }

                if ($this->ujian_id) {
                    $ujian = $ujianList->firstWhere('id', (int) $this->ujian_id);

                    if ($ujian) {
                        $jumlahSoalEssay = (int) ($ujian->essay_count ?? 0);
                        $hasilUjian = UjianResult::with('siswa.user')
                            ->where('ujian_id', $ujian->id)
                            ->latest()
                            ->get();
                    }
                }

                if ($this->tabAktif === 'rekap') {
                    $rekapData = $this->buildRekapData($pengajaran, $siswaPengajaran);
                }
            }
        }

        return view('livewire.guru.nilai.nilai-manager', [
            'pengajaranList'  => $pengajaranList,
            'tugasList'       => $tugasList,
            'ujianList'       => $ujianList,
            'pengumpulan'     => $pengumpulan,
            'hasilUjian'      => $hasilUjian,
            'jumlahSoalEssay' => $jumlahSoalEssay,
            'siswaPengajaran' => $siswaPengajaran,
            'rekapData'       => $rekapData,
        ])->layout('guru.layouts.app');
    }
}
