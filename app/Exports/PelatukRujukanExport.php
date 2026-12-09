<?php

namespace App\Exports;

use App\Models\PelatukRujukan;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PelatukRujukanExport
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
     * @param  iterable<int, PelatukRujukan>  $records
     */
    public function build(iterable $records, array $filters = []): Spreadsheet
    {
        $rows = collect($records);
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('SADAYA • BKK Kelas I Bandung')
            ->setTitle('Rekap Form Rujukan & Penolakan Rujukan PELATUK')
            ->setSubject('PELATUK Rujukan');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Form Rujukan PELATUK');

        $columns = [
            ['label' => 'No', 'width' => 6],
            ['label' => 'No. Registrasi', 'width' => 22],
            ['label' => 'Jenis Formulir', 'width' => 22],
            ['label' => 'Nomor Surat', 'width' => 24],
            ['label' => 'Tanggal Surat', 'width' => 14],
            ['label' => 'Wilayah Kerja / Pos', 'width' => 28],
            ['label' => 'Faskes Tujuan', 'width' => 26],
            ['label' => 'Nama Pasien', 'width' => 26],
            ['label' => 'NIK', 'width' => 20],
            ['label' => 'Tanggal Lahir', 'width' => 14],
            ['label' => 'Usia', 'width' => 12],
            ['label' => 'L/P', 'width' => 8],
            ['label' => 'Pekerjaan', 'width' => 22],
            ['label' => 'Alamat', 'width' => 30],
            ['label' => 'No. HP', 'width' => 16],
            ['label' => 'Hasil Anamnesa / Fisik', 'width' => 32],
            ['label' => 'Bantuan / Pengendalian', 'width' => 28],
            ['label' => 'ICD-10', 'width' => 12],
            ['label' => 'Diagnosa Kerja', 'width' => 28],
            ['label' => 'Terapi Diberikan', 'width' => 28],
            ['label' => 'Hubungan Penolak', 'width' => 20],
            ['label' => 'Pembuat Pernyataan', 'width' => 24],
            ['label' => 'Dokter Pemeriksa', 'width' => 26],
            ['label' => 'NIP Dokter', 'width' => 22],
        ];

        $lastCol = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'REKAPITULASI FORM RUJUKAN & PENOLAKAN RUJUKAN (PELATUK) — BKK KELAS I BANDUNG');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::HEADER_TEAL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $filterDesc = array_filter([
            ! empty($filters['wilker']) ? 'Wilker: '.$filters['wilker'] : null,
            ! empty($filters['jenis_formulir']) ? 'Jenis: '.$filters['jenis_formulir'] : null,
            ! empty($filters['bulan']) ? 'Bulan: '.$filters['bulan'] : null,
            'Total: '.$rows->count().' dokumen',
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
            $values = [
                $i + 1,
                $r->registration_no,
                $r->jenis_formulir === PelatukRujukan::JENIS_PENOLAKAN ? 'Menolak Rujukan' : 'Surat Rujukan',
                $r->nomor_surat,
                optional($r->tanggal_surat)->format('Y-m-d'),
                $r->wilker,
                $r->faskes_tujuan,
                $r->nama_pasien,
                $r->nik,
                optional($r->tanggal_lahir)->format('Y-m-d'),
                $r->usia,
                $r->jenis_kelamin,
                $r->pekerjaan,
                $r->alamat,
                $r->no_hp,
                $r->hasil_pemeriksaan,
                $r->permintaan_bantuan,
                $r->icd_10,
                $r->diagnosa_kerja,
                $r->terapi_diberikan,
                $r->hubungan_pernyataan,
                $r->nama_penandatangan,
                $r->dokter_pemeriksa,
                $r->nip_dokter,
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
