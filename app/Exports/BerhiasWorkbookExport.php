<?php

namespace App\Exports;

use App\Models\BerhiasInspection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BerhiasWorkbookExport
{
    private const HEADER_TEAL = 'FF004640';

    private const SUBHEADER_BLUE = 'FFE0F2FE';

    private const SUCCESS_FILL = 'FFDCFCE7';

    private const WARNING_FILL = 'FFFEF3C7';

    private const THIN_BORDER = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FF475569'],
            ],
        ],
    ];

    /**
     * Build 3-sheet BERHIAS Excel workbook for Zona Integritas reporting.
     *
     * @param  iterable<int, BerhiasInspection>  $inspections
     */
    public function build(iterable $inspections, array $filters = []): Spreadsheet
    {
        $rows = collect($inspections);

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('SADAYA • BKK Kelas I Bandung')
            ->setTitle('Rekap Pemeriksaan BERHIAS')
            ->setSubject('Laporan Kebersihan dan Kerapian Kantor (BERHIAS)');

        $rekapSheet = $spreadsheet->getActiveSheet();
        $this->buildRekapSheet($rekapSheet, $rows, $filters);

        $checklistSheet = $spreadsheet->createSheet();
        $this->buildChecklistSheet($checklistSheet, $rows);

        $followUpSheet = $spreadsheet->createSheet();
        $this->buildFollowUpSheet($followUpSheet, $rows);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    protected function buildRekapSheet(Worksheet $sheet, $rows, array $filters): void
    {
        $sheet->setTitle('Rekap Pemeriksaan BERHIAS');
        $sheet->setShowGridlines(true);

        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', 'REKAPITULASI PEMERIKSAAN KEBERSIHAN DAN KERAPIAN KANTOR (BERHIAS)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_TEAL);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $periodeInfo = ! empty($filters['periode']) ? $filters['periode'] : 'Semua Periode/TW';
        $areaInfo = ! empty($filters['gedung_area']) ? $filters['gedung_area'] : 'Semua Gedung/Area';
        $sheet->mergeCells('A2:N2');
        $sheet->setCellValue('A2', "Periode: {$periodeInfo} | Gedung/Area: {$areaInfo} | Target Minimal Nilai BERHIAS: >= 90%");
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::SUBHEADER_BLUE);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headers = [
            'No',
            'No. Registrasi',
            'Tanggal',
            'Pukul',
            'Periode / TW',
            'Pemeriksaan Ke',
            'Nama Instansi / Unit',
            'Gedung / Lantai / Area',
            'Nama Pemeriksa',
            'Kriteria Berlaku',
            'Skor Diperoleh',
            'Skor Maksimum',
            'Nilai (%)',
            'Status Target (>= 90%)',
        ];

        $headerRow = 4;
        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $title);
        }
        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_TEAL);
        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        $rowNum = $headerRow + 1;
        foreach ($rows->values() as $idx => $item) {
            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValue("B{$rowNum}", $item->registration_no);
            $sheet->setCellValue("C{$rowNum}", optional($item->tanggal_pemeriksaan)->format('Y-m-d') ?: '-');
            $sheet->setCellValue("D{$rowNum}", $item->pukul_pemeriksaan ?: '-');
            $sheet->setCellValue("E{$rowNum}", $item->periode_triwulan);
            $sheet->setCellValue("F{$rowNum}", $item->pemeriksaan_ke);
            $sheet->setCellValue("G{$rowNum}", $item->nama_instansi);
            $sheet->setCellValue("H{$rowNum}", $item->gedung_area);
            $sheet->setCellValue("I{$rowNum}", $item->nama_pemeriksa);
            $sheet->setCellValue("J{$rowNum}", $item->kriteria_berlaku);
            $sheet->setCellValue("K{$rowNum}", $item->skor_diperoleh);
            $sheet->setCellValue("L{$rowNum}", $item->skor_maksimum);
            $sheet->setCellValue("M{$rowNum}", number_format((float) $item->nilai_persen, 2, '.', '').'%');
            $sheet->setCellValue("N{$rowNum}", $item->target_tercapai ? 'Tercapai' : 'Belum Tercapai');

            $statusFill = $item->target_tercapai ? self::SUCCESS_FILL : self::WARNING_FILL;
            $sheet->getStyle("N{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($statusFill);
            $sheet->getStyle("A{$rowNum}:N{$rowNum}")->applyFromArray(self::THIN_BORDER);
            $sheet->getStyle("A{$rowNum}:F{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("J{$rowNum}:N{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum++;
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    protected function buildChecklistSheet(Worksheet $sheet, $rows): void
    {
        $sheet->setTitle('Detail Skor 10 Kriteria');
        $headers = [
            'No. Registrasi',
            'Tanggal',
            'Gedung / Area',
            'No. Kriteria',
            'Aspek Pemeriksaan',
            'Skor (2/1/0/TB)',
            'Catatan / Temuan',
        ];
        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $title);
        }
        $sheet->getStyle('A1:G1')->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle('A1:G1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:G1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_TEAL);

        $rowNum = 2;
        foreach ($rows as $inspection) {
            foreach ($inspection->checklist ?? [] as $item) {
                $sheet->setCellValue("A{$rowNum}", $inspection->registration_no);
                $sheet->setCellValue("B{$rowNum}", optional($inspection->tanggal_pemeriksaan)->format('Y-m-d') ?: '-');
                $sheet->setCellValue("C{$rowNum}", $inspection->gedung_area);
                $sheet->setCellValue("D{$rowNum}", $item['no'] ?? '');
                $sheet->setCellValue("E{$rowNum}", $item['aspek'] ?? '');
                $sheet->setCellValue("F{$rowNum}", $item['skor'] ?? '');
                $sheet->setCellValue("G{$rowNum}", $item['catatan'] ?? '');
                $sheet->getStyle("A{$rowNum}:G{$rowNum}")->applyFromArray(self::THIN_BORDER);
                $rowNum++;
            }
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    protected function buildFollowUpSheet(Worksheet $sheet, $rows): void
    {
        $sheet->setTitle('Rencana Tindak Lanjut');
        $headers = [
            'No. Registrasi',
            'Tanggal Pemeriksaan',
            'Gedung / Area',
            'Kriteria / Area & Temuan',
            'Tindakan Perbaikan',
            'Penanggung Jawab',
            'Target Tanggal',
            'Status',
            'Tanggal Selesai',
        ];
        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $title);
        }
        $sheet->getStyle('A1:I1')->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_TEAL);

        $rowNum = 2;
        foreach ($rows as $inspection) {
            foreach ($inspection->follow_ups ?? [] as $followUp) {
                $sheet->setCellValue("A{$rowNum}", $inspection->registration_no);
                $sheet->setCellValue("B{$rowNum}", optional($inspection->tanggal_pemeriksaan)->format('Y-m-d') ?: '-');
                $sheet->setCellValue("C{$rowNum}", $inspection->gedung_area);
                $sheet->setCellValue("D{$rowNum}", $followUp['kriteria_area'] ?? '-');
                $sheet->setCellValue("E{$rowNum}", $followUp['tindakan_perbaikan'] ?? '-');
                $sheet->setCellValue("F{$rowNum}", $followUp['penanggung_jawab'] ?? '-');
                $sheet->setCellValue("G{$rowNum}", $followUp['target_tanggal'] ?? '-');
                $sheet->setCellValue("H{$rowNum}", $followUp['status'] ?? 'Belum ditindaklanjuti');
                $sheet->setCellValue("I{$rowNum}", $followUp['tanggal_selesai'] ?? '-');
                $sheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray(self::THIN_BORDER);
                $rowNum++;
            }
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
