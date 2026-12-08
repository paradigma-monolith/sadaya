<?php

namespace App\Exports;

use App\Models\SkriningTerintegrasi;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SkriningTerintegrasiExport
{
    private const HEADER_TEAL = 'FF004640';

    private const SUBHEADER_INFO = 'FFE0F2FE';

    private const THIN_BORDER = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FF475569'],
            ],
        ],
    ];

    /**
     * @param  iterable<int, SkriningTerintegrasi>  $records
     */
    public function build(iterable $records, array $filters = []): Spreadsheet
    {
        $rows = collect($records);
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('SADAYA • BKK Kelas I Bandung')
            ->setTitle('Rekap Skrining Kesehatan Terintegrasi')
            ->setSubject('Formulir Pemeriksaan Kesehatan Terintegrasi');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Skrining Terintegrasi');

        $columns = [
            ['label' => 'No', 'width' => 6],
            ['label' => 'No. Registrasi', 'width' => 22],
            ['label' => 'Tanggal Periksa', 'width' => 15],
            ['label' => 'Tempat', 'width' => 24],
            ['label' => 'Wilayah Kerja / Pos', 'width' => 28],
            ['label' => 'No. KTP', 'width' => 20],
            ['label' => 'Nama Lengkap', 'width' => 28],
            ['label' => 'Tanggal Lahir', 'width' => 14],
            ['label' => 'Usia', 'width' => 12],
            ['label' => 'Jenis Kelamin', 'width' => 14],
            ['label' => 'Pekerjaan', 'width' => 24],
            ['label' => 'Penjamah Makanan', 'width' => 16],
            ['label' => 'Pendidikan', 'width' => 16],
            ['label' => 'Alamat', 'width' => 32],
            ['label' => 'Status Pernikahan', 'width' => 18],
            ['label' => 'No. Telepon', 'width' => 18],
            ['label' => 'TD (mmHg)', 'width' => 12],
            ['label' => 'Suhu (°C)', 'width' => 12],
            ['label' => 'TB (cm)', 'width' => 11],
            ['label' => 'BB (kg)', 'width' => 11],
            ['label' => 'Lingkar Perut (cm)', 'width' => 16],
            ['label' => 'Gula Darah (mg/dl)', 'width' => 16],
            ['label' => 'Asam Urat (mg/dl)', 'width' => 16],
            ['label' => 'Kolesterol (mg/dl)', 'width' => 16],
            ['label' => 'Rapid HIV', 'width' => 14],
            ['label' => 'TB Ya', 'width' => 10],
            ['label' => 'HIV Ya', 'width' => 10],
            ['label' => 'Jiwa Ya', 'width' => 10],
            ['label' => 'Hati Ya', 'width' => 10],
            ['label' => 'ICD-10', 'width' => 14],
            ['label' => 'Diagnosa Medis', 'width' => 32],
            ['label' => 'Kesimpulan', 'width' => 18],
            ['label' => 'Rujukan', 'width' => 24],
            ['label' => 'Resep Obat', 'width' => 32],
            ['label' => 'Dokter Pemeriksa', 'width' => 28],
        ];

        $lastCol = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'REKAPITULASI FORMULIR PEMERIKSAAN KESEHATAN TERINTEGRASI — BKK KELAS I BANDUNG');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::HEADER_TEAL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $filterDesc = array_filter([
            ! empty($filters['wilker']) ? 'Wilker: '.$filters['wilker'] : null,
            ! empty($filters['bulan']) ? 'Bulan: '.$filters['bulan'] : null,
            ! empty($filters['kesimpulan']) ? 'Kesimpulan: '.$filters['kesimpulan'] : null,
            'Total: '.$rows->count().' data',
        ]);
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', implode(' | ', $filterDesc));
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'italic' => true, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::SUBHEADER_INFO]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headerRow = 4;
        foreach ($columns as $idx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $col['label']);
            $sheet->getColumnDimension($colLetter)->setWidth($col['width']);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::HEADER_TEAL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ...self::THIN_BORDER,
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        $rowNum = $headerRow + 1;
        foreach ($rows as $i => $r) {
            $tbYa = collect($r->skrining_tb ?? [])->where('jawaban', 'Ya')->count();
            $hivUtama = $r->skrining_hiv['utama'] ?? ($r->skrining_hiv ?? []);
            $hivYa = collect($hivUtama)->where('jawaban', 'Ya')->count();
            $jiwaYa = collect($r->skrining_jiwa ?? [])->where('jawaban', 'Ya')->count();
            $hatiYa = collect($r->faktor_resiko_hati ?? [])->where('jawaban', 'Ya')->count();

            $rujukanText = trim((string) ($r->rujukan_status ?? ''));
            if ($rujukanText === 'YA' && $r->rujukan_keterangan) {
                $rujukanText = 'YA ('.$r->rujukan_keterangan.')';
            }

            $resepText = collect($r->resep_obat ?? [])->filter()->implode('; ');

            $values = [
                $i + 1,
                $r->registration_no,
                optional($r->tanggal_periksa)->format('Y-m-d'),
                $r->tempat,
                $r->wilker,
                $r->no_ktp,
                $r->nama_lengkap,
                optional($r->tanggal_lahir)->format('Y-m-d'),
                $r->usia,
                $r->jenis_kelamin,
                $r->pekerjaan,
                $r->is_penjamah_makanan ? 'Ya' : 'Bukan',
                $r->pendidikan,
                $r->alamat,
                $r->status_pernikahan,
                $r->no_telepon,
                $r->tekanan_darah,
                $r->suhu,
                $r->tinggi_badan,
                $r->berat_badan,
                $r->lingkar_perut,
                $r->gula_darah,
                $r->asam_urat,
                $r->kolesterol,
                $r->rapid_hiv,
                $tbYa,
                $hivYa,
                $jiwaYa,
                $hatiYa,
                $r->icd_10,
                $r->diagnosa_medis,
                $r->kesimpulan,
                $rujukanText,
                $resepText,
                $r->dokter_pemeriksa,
            ];

            foreach ($values as $colIdx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
            }

            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
                'font' => ['size' => 9.5],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ...self::THIN_BORDER,
            ]);
            $rowNum++;
        }

        $sheet->freezePane('A5');

        return $spreadsheet;
    }
}
