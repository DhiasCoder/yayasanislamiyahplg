<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SiswaExport extends DefaultValueBinder implements
    FromArray,
    WithEvents,
    WithTitle,
    ShouldAutoSize,
    WithCustomValueBinder
{
    public function __construct(
        protected Collection $siswas,
        protected string $namaSekolah,
        protected string $tanggalUnduh,
        protected string $pengunduh
    ) {}

    public function title(): string
    {
        return 'Daftar Peserta Didik';
    }

    /**
     * Paksa kolom nomor identitas & telepon tetap sebagai string agar tidak terpotong / jadi notasi ilmiah.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        $stringColumns = ['C', 'D', 'E', 'Q', 'R', 'X', 'AT'];

        if (in_array($cell->getColumn(), $stringColumns, true) && $cell->getRow() >= 6 && $value !== null && $value !== '-') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function array(): array
    {
        $rows = [];

        // Baris 1 - 4: Header Laporan
        $rows[] = ['DAFTAR PESERTA DIDIK'];
        $rows[] = [$this->namaSekolah];
        $rows[] = [
            'Tanggal Unduh: ' . $this->tanggalUnduh,
            '',
            '',
            '',
            '',
            '',
            'Pengunduh: ' . $this->pengunduh,
        ];
        $rows[] = ['']; // Baris pemisah

        // Baris 5: Header Tabel
        $rows[] = [
            'No',
            'Nama Lengkap',
            'NIS',
            'NISN',
            'NIK',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Agama',
            'Kewarganegaraan',
            'Anak Ke',
            'Status Orang Tua',
            'Bakat & Hobi',
            'Alamat',
            'Status Tempat Tinggal',
            'Jarak Rumah',
            'No. Telepon',
            'No. HP',
            'Email',
            'Tinggi Badan (cm)',
            'Berat Badan (kg)',
            'Golongan Darah',
            'Asal Sekolah',
            'Nomor Ijazah',
            'Tanggal Ijazah',
            'Jumlah SKHUN',
            'Nama Ayah',
            'Tempat Lahir Ayah',
            'Tanggal Lahir Ayah',
            'Pendidikan Ayah',
            'Pekerjaan Ayah',
            'Penghasilan Ayah',
            'Nama Ibu',
            'Tempat Lahir Ibu',
            'Tanggal Lahir Ibu',
            'Pendidikan Ibu',
            'Pekerjaan Ibu',
            'Penghasilan Ibu',
            'Nama Wali',
            'Hubungan Wali',
            'Pendidikan Wali',
            'Pekerjaan Wali',
            'Penghasilan Wali',
            'Alamat Orang Tua / Wali',
            'Kewarganegaraan Orang Tua',
            'No. HP Orang Tua',
            'Tahun Masuk',
            'Status',
            'Akun User',
        ];

        // Baris 6+: Data Siswa
        foreach ($this->siswas as $index => $siswa) {
            $rows[] = [
                $index + 1,
                $siswa->nama_lengkap,
                $siswa->nis ?: '-',
                $siswa->nisn ?: '-',
                $siswa->nik ?: '-',
                $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa->jenis_kelamin === 'P' ? 'Perempuan' : '-'),
                $siswa->tempat_lahir ?: '-',
                $siswa->tanggal_lahir ? $siswa->tanggal_lahir->format('Y-m-d') : '-',
                $siswa->agama ?: '-',
                $siswa->kewarganegaraan ?: '-',
                $siswa->anak_ke ?: '-',
                $siswa->status_orang_tua ?: '-',
                $siswa->bakat_hobi ?: '-',
                $siswa->alamat ?: '-',
                $siswa->status_tempat_tinggal ?: '-',
                $siswa->jarak_rumah ?: '-',
                $siswa->no_telepon ?: '-',
                $siswa->no_hp ?: '-',
                $siswa->email ?: '-',
                $siswa->tinggi_badan ?: '-',
                $siswa->berat_badan ?: '-',
                $siswa->golongan_darah ?: '-',
                $siswa->asal_sekolah ?: '-',
                $siswa->nomor_ijazah ?: '-',
                $siswa->tanggal_ijazah ? $siswa->tanggal_ijazah->format('Y-m-d') : '-',
                $siswa->jumlah_skhun ?: '-',
                $siswa->nama_ayah ?: '-',
                $siswa->tempat_lahir_ayah ?: '-',
                $siswa->tanggal_lahir_ayah ? $siswa->tanggal_lahir_ayah->format('Y-m-d') : '-',
                $siswa->pendidikan_ayah ?: '-',
                $siswa->pekerjaan_ayah ?: '-',
                $siswa->penghasilan_ayah ?: '-',
                $siswa->nama_ibu ?: '-',
                $siswa->tempat_lahir_ibu ?: '-',
                $siswa->tanggal_lahir_ibu ? $siswa->tanggal_lahir_ibu->format('Y-m-d') : '-',
                $siswa->pendidikan_ibu ?: '-',
                $siswa->pekerjaan_ibu ?: '-',
                $siswa->penghasilan_ibu ?: '-',
                $siswa->nama_wali ?: '-',
                $siswa->hubungan_wali ?: '-',
                $siswa->pendidikan_wali ?: '-',
                $siswa->pekerjaan_wali ?: '-',
                $siswa->penghasilan_wali ?: '-',
                $siswa->alamat_orang_tua_wali ?: '-',
                $siswa->kewarganegaraan_orang_tua ?: '-',
                $siswa->no_hp_orang_tua ?: '-',
                $siswa->tahun_masuk ?: '-',
                ucfirst($siswa->status ?? 'aktif'),
                $siswa->user?->email ?: '-',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = 'AW';
                $lastRow = max(5, $this->siswas->count() + 5);

                // Merge & Style Judul Utama (Baris 1)
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 15,
                        'color' => ['rgb' => '0F172A'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);

                // Merge & Style Nama Sekolah (Baris 2)
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 12,
                        'color' => ['rgb' => '334155'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(20);

                // Metadata Tanggal Unduh (Kiri) & Pengunduh (Kanan) pada Baris 3
                $sheet->mergeCells('A3:F3');
                $sheet->mergeCells('G3:M3');
                $sheet->getStyle('A3:M3')->applyFromArray([
                    'font' => [
                        'italic' => true,
                        'size' => 10,
                        'color' => ['rgb' => '475569'],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getStyle('G3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getRowDimension(3)->setRowHeight(18);

                // Style Header Tabel (Baris 5)
                $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1E293B'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(5)->setRowHeight(24);

                // Border & Alignment untuk seluruh tabel (Baris 5 s/d terakhir)
                $sheet->getStyle("A5:{$lastCol}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Rata tengah untuk kolom No, Jenis Kelamin, Tahun Masuk, Status
                if ($lastRow >= 6) {
                    $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F6:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("AU6:AV{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Freeze header tabel saat scroll
                $sheet->freezePane('A6');
            },
        ];
    }
}
