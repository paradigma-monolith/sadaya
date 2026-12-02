<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SukmaIpakWorkbookExport
{
    private const HEADER_BLUE = 'FFD9EAF7';
    private const SUMMARY_YELLOW = 'FFFCE5A3';
    private const HEADER_TEAL = 'FF004640';
    private const SUBTLE_FILL = 'FFF1F5F9';

    private const THIN_BORDER = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FF475569'],
            ],
        ],
    ];

    /**
     * Build official 3-sheet IPAK Excel workbook matching SUKMA LKE layout.
     */
    public function build(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('SADAYA • BKK Kelas I Bandung')
            ->setTitle('Survei Persepsi Anti Korupsi dan Kualitas Pelayanan (IPAK)')
            ->setSubject('Laporan LKE IPAK BKK Kelas I Bandung');

        $lkeSheet = $spreadsheet->getActiveSheet();
        $this->buildLkeSheet($lkeSheet, $data);

        $respondenSheet = $spreadsheet->createSheet();
        $this->buildRespondentsSheet($respondenSheet, $data);

        $demografiSheet = $spreadsheet->createSheet();
        $this->buildDemographicsAndFeedbackSheet($demografiSheet, $data);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    protected function buildLkeSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Rekap IPAK LKE');
        $sheet->setShowGridlines(true);

        $questions = $data['questions'] ?? [];
        $p1Questions = array_values(array_filter($questions, fn ($q) => $q['group'] === 'p1'));
        $p2Questions = array_values(array_filter($questions, fn ($q) => $q['group'] === 'p2'));

        $p1Count = count($p1Questions);
        $p2Count = count($p2Questions);

        // Column index coordinates matching ExportExcel::exportExcelIpak
        $startColP1 = 'C';
        $endColP1 = Coordinate::stringFromColumnIndex(2 + $p1Count);
        $totalColP1 = Coordinate::stringFromColumnIndex(3 + $p1Count);

        $startColP2 = Coordinate::stringFromColumnIndex(4 + $p1Count);
        $endColP2 = Coordinate::stringFromColumnIndex(3 + $p1Count + $p2Count);
        $totalColP2 = Coordinate::stringFromColumnIndex(4 + $p1Count + $p2Count);

        // Row 1: Main Header
        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'Responden');
        if ($p1Count > 0) {
            $sheet->setCellValue("{$startColP1}1", 'Persepsi Anti Korupsi');
            $sheet->mergeCells("{$startColP1}1:{$endColP1}1");
        }
        $sheet->setCellValue("{$totalColP1}1", 'Total');

        if ($p2Count > 0) {
            $sheet->setCellValue("{$startColP2}1", 'Kualitas Pelayanan Publik');
            $sheet->mergeCells("{$startColP2}1:{$endColP2}1");
        }
        $sheet->setCellValue("{$totalColP2}1", 'Total');

        // Row 2 & 3: Kode Pertanyaan & Nilai Default Bobot
        $colIdx = 3;
        $colByKode = [];
        $defaultByKode = [];
        foreach ($p1Questions as $q) {
            $col = Coordinate::stringFromColumnIndex($colIdx++);
            $colByKode[$q['kode']] = $col;
            $defaultByKode[$q['kode']] = (float) $q['nilai_default'];
            $sheet->setCellValue("{$col}2", $q['kode']);
            $sheet->setCellValue("{$col}3", (float) $q['nilai_default']);
        }
        $colIdx++; // skip Total P1

        foreach ($p2Questions as $q) {
            $col = Coordinate::stringFromColumnIndex($colIdx++);
            $colByKode[$q['kode']] = $col;
            $defaultByKode[$q['kode']] = (float) $q['nilai_default'];
            $sheet->setCellValue("{$col}2", $q['kode']);
            $sheet->setCellValue("{$col}3", (float) $q['nilai_default']);
        }

        // Row 4: Total Bobot Default
        if ($p1Count > 0) {
            $sheet->setCellValue("{$startColP1}4", "=SUM({$startColP1}3:{$endColP1}3)");
            $sheet->mergeCells("{$startColP1}4:{$endColP1}4");
        }
        if ($p2Count > 0) {
            $sheet->setCellValue("{$startColP2}4", "=SUM({$startColP2}3:{$endColP2}3)");
            $sheet->mergeCells("{$startColP2}4:{$endColP2}4");
        }

        // Vertical Header Merges
        $sheet->mergeCells('A1:A4');
        $sheet->mergeCells('B1:B4');
        $sheet->mergeCells("{$totalColP1}1:{$totalColP1}4");
        $sheet->mergeCells("{$totalColP2}1:{$totalColP2}4");

        $this->applySolidFill($sheet, "A1:{$totalColP2}4", self::HEADER_BLUE, 'FF0F172A', true);
        $sheet->getStyle("A1:{$totalColP2}4")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("A1:{$totalColP2}4")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Top-right KPI Summary Cards (Total Pengguna Layanan | Perempuan | Laki-Laki)
        $respondents = $data['respondents']['data'] ?? [];
        $totalResponden = count($respondents) > 0 ? count($respondents) : (int) ($data['summary']['total_responden'] ?? 0);

        $sumStartIdx = Coordinate::columnIndexFromString($totalColP2) + 2;
        $sumTotalStart = Coordinate::stringFromColumnIndex($sumStartIdx);
        $sumTotalEnd = Coordinate::stringFromColumnIndex($sumStartIdx + 1);
        $sumPrCol = Coordinate::stringFromColumnIndex($sumStartIdx + 2);
        $sumLkCol = Coordinate::stringFromColumnIndex($sumStartIdx + 3);

        $sheet->mergeCells("{$sumTotalStart}1:{$sumTotalEnd}2");
        $sheet->mergeCells("{$sumTotalStart}3:{$sumTotalEnd}4");
        $sheet->mergeCells("{$sumPrCol}1:{$sumPrCol}2");
        $sheet->mergeCells("{$sumPrCol}3:{$sumPrCol}4");
        $sheet->mergeCells("{$sumLkCol}1:{$sumLkCol}2");
        $sheet->mergeCells("{$sumLkCol}3:{$sumLkCol}4");

        $sheet->setCellValue("{$sumTotalStart}1", "Total Pengguna\nLayanan");
        $sheet->setCellValue("{$sumTotalStart}3", $totalResponden);
        $sheet->setCellValue("{$sumPrCol}1", 'Perempuan');
        $sheet->setCellValue("{$sumPrCol}3", (int) ($data['summary']['perempuan'] ?? 0));
        $sheet->setCellValue("{$sumLkCol}1", 'Laki-Laki');
        $sheet->setCellValue("{$sumLkCol}3", (int) ($data['summary']['laki_laki'] ?? 0));

        $sheet->getStyle("{$sumTotalStart}1:{$sumLkCol}4")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("{$sumTotalStart}1:{$sumLkCol}4")->getFont()->setBold(true);
        $sheet->getStyle("{$sumTotalStart}1:{$sumLkCol}4")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("{$sumTotalStart}3:{$sumLkCol}4")->getFont()->setSize(22);

        // Respondent Rows (5..N)
        $row = 5;
        $no = 1;
        foreach ($respondents as $resp) {
            $sheet->setCellValue("A{$row}", $no);
            $sheet->setCellValue("B{$row}", 'R' . $no);

            $answersByKode = [];
            foreach ($resp['answers'] ?? [] as $ans) {
                $answersByKode[$ans['kode']] = (float) $ans['nilai'];
            }

            foreach ($colByKode as $kode => $col) {
                if (array_key_exists($kode, $answersByKode)) {
                    $nilaiIpak = $answersByKode[$kode];
                    $defaultVal = $defaultByKode[$kode] ?? 0;
                    if ($nilaiIpak > 0 && $defaultVal > 0) {
                        $nilaiStr = rtrim(rtrim(number_format($nilaiIpak, 6, '.', ''), '0'), '.');
                        $defStr = rtrim(rtrim(number_format($defaultVal, 6, '.', ''), '0'), '.');
                        $sheet->setCellValue("{$col}{$row}", "=IFERROR(({$nilaiStr}/{$nilaiStr})*{$defStr},\"\")");
                    } else {
                        $sheet->setCellValue("{$col}{$row}", 0);
                    }
                }
            }

            if ($p1Count > 0) {
                $sheet->setCellValue("{$totalColP1}{$row}", "=SUM({$startColP1}{$row}:{$endColP1}{$row})");
            }
            if ($p2Count > 0) {
                $sheet->setCellValue("{$totalColP2}{$row}", "=SUM({$startColP2}{$row}:{$endColP2}{$row})");
            }

            $row++;
            $no++;
        }

        if ($row > 5) {
            $sheet->getStyle("A5:{$totalColP2}" . ($row - 1))->applyFromArray(self::THIN_BORDER);
            $sheet->getStyle("A5:{$totalColP2}" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Yellow Group Summary Block
        $dataEndRow = $row - 1;
        $jumlahRow = $row;
        $bobotRow = $jumlahRow + 1;
        $lkeRow = $jumlahRow + 2;
        $persenRow = $jumlahRow + 3;

        foreach ([$jumlahRow => 'Jumlah', $bobotRow => 'Nilai Bobot', $lkeRow => 'Nilai LKE', $persenRow => 'Persentase Bobot'] as $rIdx => $lbl) {
            $sheet->mergeCells("A{$rIdx}:B{$rIdx}");
            $sheet->setCellValue("A{$rIdx}", $lbl);
        }

        $this->fillGroupSummaryBlock($sheet, $startColP1, $totalColP1, $p1Count, $row, $dataEndRow, $totalResponden, $jumlahRow, $bobotRow, $lkeRow, $persenRow);
        $this->fillGroupSummaryBlock($sheet, $startColP2, $totalColP2, $p2Count, $row, $dataEndRow, $totalResponden, $jumlahRow, $bobotRow, $lkeRow, $persenRow);

        $this->applySolidFill($sheet, "A{$jumlahRow}:{$totalColP2}{$persenRow}", self::SUMMARY_YELLOW, 'FF0F172A', true);
        $sheet->getStyle("A{$jumlahRow}:{$totalColP2}{$persenRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("A{$jumlahRow}:{$totalColP2}{$persenRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$startColP1}{$jumlahRow}:{$totalColP2}{$lkeRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("{$startColP1}{$persenRow}:{$totalColP2}{$persenRow}")->getNumberFormat()->setFormatCode('0.00%');

        // Yellow Per-Item Summary Block
        $itemJumlahRow = $persenRow + 2;
        $itemBobotRow = $itemJumlahRow + 1;
        $itemLkeRow = $itemJumlahRow + 2;
        $itemPersenRow = $itemJumlahRow + 3;

        foreach ([$itemJumlahRow => 'Jumlah', $itemBobotRow => 'Nilai Bobot', $itemLkeRow => 'Nilai LKE', $itemPersenRow => 'Persentase Bobot'] as $rIdx => $lbl) {
            $sheet->mergeCells("A{$rIdx}:B{$rIdx}");
            $sheet->setCellValue("A{$rIdx}", $lbl);
        }

        foreach ($colByKode as $col) {
            $sheet->setCellValue("{$col}{$itemJumlahRow}", $row > 5 ? "=SUM({$col}5:{$col}{$dataEndRow})" : 0);
            if ($totalResponden > 0 && $row > 5) {
                $sheet->setCellValue("{$col}{$itemBobotRow}", "={$col}{$itemJumlahRow}/{$totalResponden}");
                $sheet->setCellValue("{$col}{$itemLkeRow}", "={$col}{$itemBobotRow}/{$col}3*4");
                $sheet->setCellValue("{$col}{$itemPersenRow}", "={$col}{$itemBobotRow}/{$col}3");
            } else {
                $sheet->setCellValue("{$col}{$itemBobotRow}", 0);
                $sheet->setCellValue("{$col}{$itemLkeRow}", 0);
                $sheet->setCellValue("{$col}{$itemPersenRow}", 0);
            }
        }

        $this->applySolidFill($sheet, "A{$itemJumlahRow}:{$totalColP2}{$itemPersenRow}", self::SUMMARY_YELLOW, 'FF0F172A', true);
        $sheet->getStyle("A{$itemJumlahRow}:{$totalColP2}{$itemPersenRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("A{$itemJumlahRow}:{$totalColP2}{$itemPersenRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C{$itemJumlahRow}:{$totalColP2}{$itemLkeRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("C{$itemPersenRow}:{$totalColP2}{$itemPersenRow}")->getNumberFormat()->setFormatCode('0.00%');

        // Column dimensions
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(18);
        $endIdx = Coordinate::columnIndexFromString($totalColP2);
        for ($i = 3; $i <= $endIdx; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(8);
        }
        $sheet->getColumnDimension($sumTotalStart)->setWidth(12);
        $sheet->getColumnDimension($sumTotalEnd)->setWidth(12);
        $sheet->getColumnDimension($sumPrCol)->setWidth(14);
        $sheet->getColumnDimension($sumLkCol)->setWidth(14);
    }

    protected function fillGroupSummaryBlock(
        Worksheet $sheet,
        string $startCol,
        string $totalCol,
        int $itemCount,
        int $row,
        int $dataEndRow,
        int $totalResponden,
        int $jumlahRow,
        int $bobotRow,
        int $lkeRow,
        int $persenRow
    ): void {
        if ($itemCount <= 0) {
            return;
        }

        $sheet->mergeCells("{$startCol}{$jumlahRow}:{$totalCol}{$jumlahRow}");
        $sheet->mergeCells("{$startCol}{$bobotRow}:{$totalCol}{$bobotRow}");
        $sheet->mergeCells("{$startCol}{$lkeRow}:{$totalCol}{$lkeRow}");
        $sheet->mergeCells("{$startCol}{$persenRow}:{$totalCol}{$persenRow}");

        $sheet->setCellValue("{$startCol}{$jumlahRow}", $row > 5 ? "=SUM({$totalCol}5:{$totalCol}{$dataEndRow})" : 0);
        if ($totalResponden > 0 && $row > 5) {
            $sheet->setCellValue("{$startCol}{$bobotRow}", "={$startCol}{$jumlahRow}/{$totalResponden}");
            $sheet->setCellValue("{$startCol}{$lkeRow}", "={$startCol}{$bobotRow}/{$startCol}4*4");
            $sheet->setCellValue("{$startCol}{$persenRow}", "={$startCol}{$bobotRow}/{$startCol}4");
        } else {
            $sheet->setCellValue("{$startCol}{$bobotRow}", 0);
            $sheet->setCellValue("{$startCol}{$lkeRow}", 0);
            $sheet->setCellValue("{$startCol}{$persenRow}", 0);
        }
    }

    protected function buildRespondentsSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Data Responden & Skor');
        $questions = $data['questions'] ?? [];
        $headers = array_merge(
            ['No', 'Tanggal', 'Unit Kerja', 'Nama Responden', 'Jenis Kelamin', 'Pendidikan', 'Pekerjaan', 'Jenis Layanan'],
            array_map(fn ($q) => $q['kode'], $questions),
            ['Rata-Rata Aktual', 'Petugas Terbaik', 'Kritik', 'Saran']
        );

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $h);
        }
        $this->applySolidFill($sheet, "A1:{$lastCol}1", self::HEADER_TEAL, 'FFFFFFFF', true);
        $sheet->getStyle("A1:{$lastCol}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $r = 2;
        foreach ($data['respondents']['data'] ?? [] as $idx => $item) {
            $scoreMap = [];
            foreach ($item['answers'] ?? [] as $ans) {
                $scoreMap[$ans['kode']] = $ans['nilai'];
            }

            $rowValues = array_merge(
                [
                    $idx + 1,
                    $item['tanggal'],
                    $item['unit_kerja'],
                    $item['nama'],
                    $item['jenis_kelamin'],
                    $item['pendidikan'],
                    $item['pekerjaan'],
                    $item['jenis_layanan'],
                ],
                array_map(fn ($q) => $scoreMap[$q['kode']] ?? '', $questions),
                [
                    $item['rata_rata'],
                    $item['petugas_terbaik'],
                    $item['kritik'],
                    $item['saran'],
                ]
            );

            foreach ($rowValues as $cIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet->setCellValue("{$col}{$r}", $val);
            }
            $r++;
        }

        $endRow = max(1, $r - 1);
        $sheet->getStyle("A1:{$lastCol}{$endRow}")->applyFromArray(self::THIN_BORDER);
        foreach (range(1, count($headers)) as $cIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }
    }

    protected function buildDemographicsAndFeedbackSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Demografi & Kritikan');
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'RINGKASAN SKOR AKTUAL PER ITEM & KRITIK SARAN IPAK');
        $this->applySolidFill($sheet, 'A1:F1', self::HEADER_TEAL, 'FFFFFFFF', true);

        $headers = ['Kode', 'Kategori', 'Indikator Pertanyaan', 'Bobot Default', 'Skor Aktual (0-4)', 'Persentase (%)'];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}2", $h);
        }
        $this->applySolidFill($sheet, 'A2:F2', self::SUBTLE_FILL, 'FF0F172A', true);

        $r = 3;
        foreach ($data['item_scores'] ?? [] as $item) {
            $sheet->setCellValue("A{$r}", $item['kode']);
            $sheet->setCellValue("B{$r}", $item['kategori']);
            $sheet->setCellValue("C{$r}", $item['short']);
            $sheet->setCellValue("D{$r}", $item['nilai_default']);
            $sheet->setCellValue("E{$r}", $item['indeks_skala_4']);
            $sheet->setCellValue("F{$r}", $item['indeks_persen']);
            $sheet->getStyle("D{$r}:F{$r}")->getNumberFormat()->setFormatCode('0.00');
            $r++;
        }
        $sheet->getStyle('A1:F' . max(2, $r - 1))->applyFromArray(self::THIN_BORDER);

        $kStart = $r + 2;
        $sheet->mergeCells("A{$kStart}:F{$kStart}");
        $sheet->setCellValue("A{$kStart}", 'KRITIK & SARAN RESPONDEN IPAK');
        $this->applySolidFill($sheet, "A{$kStart}:F{$kStart}", self::HEADER_TEAL, 'FFFFFFFF', true);

        $kHead = $kStart + 1;
        foreach (['Tanggal', 'Unit Kerja', 'Responden', 'Jenis Layanan', 'Kritik', 'Saran'] as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$kHead}", $h);
        }
        $this->applySolidFill($sheet, "A{$kHead}:F{$kHead}", self::SUBTLE_FILL, 'FF0F172A', true);

        $kr = $kHead + 1;
        foreach ($data['krisan_list'] ?? [] as $k) {
            $sheet->setCellValue("A{$kr}", $k['tanggal']);
            $sheet->setCellValue("B{$kr}", $k['unit_kerja']);
            $sheet->setCellValue("C{$kr}", $k['nama']);
            $sheet->setCellValue("D{$kr}", $k['jenis_layanan']);
            $sheet->setCellValue("E{$kr}", $k['kritik']);
            $sheet->setCellValue("F{$kr}", $k['saran']);
            $kr++;
        }
        if ($kr === $kHead + 1) {
            $sheet->mergeCells("A{$kr}:F{$kr}");
            $sheet->setCellValue("A{$kr}", 'Belum ada kritik dan saran IPAK tertulis pada periode ini.');
            $kr++;
        }
        $sheet->getStyle("A{$kStart}:F" . ($kr - 1))->applyFromArray(self::THIN_BORDER);

        foreach (range(1, 6) as $cIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }
    }

    protected function applySolidFill(Worksheet $sheet, string $range, string $fillArgb, string $fontArgb, bool $bold = false): void
    {
        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($fillArgb);
        $style->getFont()->getColor()->setARGB($fontArgb);
        if ($bold) {
            $style->getFont()->setBold(true);
        }
    }
}
