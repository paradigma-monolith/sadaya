<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SukmaSkmWorkbookExport
{
    private const HEADER_TEAL = 'FF004640';
    private const ACCENT_BLUE = 'FF0070C0';
    private const ACCENT_GREEN = 'FF92D050';
    private const SUBTLE_FILL = 'FFF1F5F9';

    private const THIN_BORDER = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FFCBD5E1'],
            ],
        ],
    ];

    /**
     * Build a styled 3-sheet SKM Excel workbook matching PermenpanRB No. 14/2017.
     */
    public function build(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('SADAYA • BKK Kelas I Bandung')
            ->setTitle('Laporan Survei Kepuasan Masyarakat (SKM)')
            ->setSubject('Rekapitulasi SKM PermenpanRB No. 14 Tahun 2017');

        $rekapSheet = $spreadsheet->getActiveSheet();
        $this->buildRekapSheet($rekapSheet, $data);

        $respondenSheet = $spreadsheet->createSheet();
        $this->buildRespondentsSheet($respondenSheet, $data);

        $feedbackSheet = $spreadsheet->createSheet();
        $this->buildFeedbackAndOfficersSheet($feedbackSheet, $data);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    protected function buildRekapSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Rekap SKM');
        $sheet->setShowGridlines(true);

        $filters = $data['filters'];
        $summary = $data['summary'];
        $unsurScores = $data['unsur_scores'];
        $breakdowns = $data['breakdowns'];

        // Title Banner
        $sheet->mergeCells('A1:U1');
        $sheet->setCellValue('A1', 'SKM (SURVEI KEPUASAN MASYARAKAT)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:U2');
        $sheet->setCellValue('A2', 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A3:U3');
        $sheet->setCellValue('A3', 'Periode: ' . $filters['tanggal_awal'] . ' s.d. ' . $filters['tanggal_akhir'] . ($data['source'] === 'live' ? ' (Data Live SUKMA)' : ' (Snapshot)'));
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Left Card: Jumlah Pengguna Jasa Yang Mengisi Survey
        $sheet->mergeCells('A5:B7');
        $sheet->setCellValue('A5', "Jumlah Pengguna Jasa\nYang Mengisi Survey");
        $sheet->getStyle('A5')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(10);

        $sheet->mergeCells('A8:B11');
        $sheet->setCellValue('A8', (int) $summary['total_responden']);
        $sheet->getStyle('A8')->getFont()->setBold(true)->setSize(32);
        $sheet->getStyle('A8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A8')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('A5:B11')->applyFromArray(self::THIN_BORDER);

        // Top Center: NILAI AKTUAL KEPUASAN MASYARAKAT PER-UNSUR (D5:O10)
        $sheet->mergeCells('D5:O5');
        $sheet->setCellValue('D5', 'NILAI AKTUAL KEPUASAN MASYARAKAT PER - UNSUR PELAYANAN');
        $this->applySolidFill($sheet, 'D5:O5', self::ACCENT_BLUE, 'FFFFFFFF', true);
        $sheet->getStyle('D5:O5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('D6:F6');
        $sheet->setCellValue('D6', 'Unsur Pelayanan');
        $uCols = ['G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'];
        foreach ($uCols as $idx => $col) {
            $sheet->setCellValue($col . '6', 'U' . ($idx + 1));
        }

        $sheet->mergeCells('D7:F7');
        $sheet->setCellValue('D7', 'Total Nilai Unsur');
        $sheet->mergeCells('D8:F8');
        $sheet->setCellValue('D8', 'Nilai Rata-Rata');
        $sheet->mergeCells('D9:F9');
        $sheet->setCellValue('D9', 'Nilai Rata-Rata Tertimbang');

        foreach ($unsurScores as $idx => $u) {
            $col = $uCols[$idx];
            $sheet->setCellValue($col . '7', (float) $u['total_nilai']);
            $sheet->setCellValue($col . '8', (float) $u['nrr']);
            $sheet->setCellValue($col . '9', (float) $u['nrr_tertimbang']);
            $sheet->getStyle($col . '7')->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle($col . '8')->getNumberFormat()->setFormatCode('0.000');
            $sheet->getStyle($col . '9')->getNumberFormat()->setFormatCode('0.000');
        }

        $sheet->getStyle('D6:O9')->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle('D6:O6')->getFont()->setBold(true);
        $sheet->getStyle('G6:O9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('D8:O9')->getFont()->setBold(true);

        // SKM Unit Pelayanan Box (Green)
        $sheet->mergeCells('F11:M11');
        $sheet->setCellValue('F11', 'SKM Unit pelayanan  **)')->getStyle('F11:M11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->mergeCells('N11:O11');
        $sheet->setCellValue('N11', (float) $summary['ikm_score']);
        $sheet->getStyle('N11')->getNumberFormat()->setFormatCode('0.000');
        $sheet->getStyle('N11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('F12:O12');
        $sheet->setCellValue('F12', (string) $summary['ikm_kategori'] . ' (Mutu ' . $summary['ikm_mutu'] . ')');
        $sheet->getStyle('F12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $this->applySolidFill($sheet, 'F11:O12', self::ACCENT_GREEN, 'FF0F172A', true);
        $sheet->getStyle('F11:O12')->applyFromArray(self::THIN_BORDER);

        // Top Right: NRR Per Unsur (Q4:U15)
        $sheet->setCellValue('Q4', 'NRR Per Unsur');
        $sheet->getStyle('Q4')->getFont()->setBold(true);

        $sheet->mergeCells('Q5:Q6');
        $sheet->setCellValue('Q5', 'No.');
        $sheet->mergeCells('R5:S6');
        $sheet->setCellValue('R5', 'UNSUR PELAYANAN');
        $sheet->mergeCells('T5:U5');
        $sheet->setCellValue('T5', 'Actual Masyarakat');
        $sheet->setCellValue('T6', 'Indeks Konversi');
        $sheet->setCellValue('U6', 'Mutu');

        $this->applySolidFill($sheet, 'Q5:U6', self::HEADER_TEAL, 'FFFFFFFF', true);
        $sheet->getStyle('Q5:U6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $r = 7;
        foreach ($unsurScores as $u) {
            $sheet->setCellValue('Q' . $r, $u['no']);
            $sheet->mergeCells("R{$r}:S{$r}");
            $sheet->setCellValue('R' . $r, $u['unsur']);
            $sheet->setCellValue('T' . $r, (float) $u['indeks_konversi']);
            $sheet->setCellValue('U' . $r, $u['mutu']);
            $sheet->getStyle('T' . $r)->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle("Q{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("T{$r}:U{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $r++;
        }
        $sheet->getStyle('Q5:U15')->applyFromArray(self::THIN_BORDER);

        // Bottom Right: PermenpanRB Scale Legend (Q17:U21)
        $sheet->setCellValue('Q17', 'Nilai');
        $sheet->setCellValue('R17', 'Nilai Interval (NI)');
        $sheet->setCellValue('S17', 'Nilai Interval Konversi (NIK)');
        $sheet->setCellValue('T17', 'Mutu Pelayanan');
        $sheet->setCellValue('U17', 'Kinerja Unit Pelayanan');
        $this->applySolidFill($sheet, 'Q17:U17', self::SUBTLE_FILL, 'FF0F172A', true);
        $sheet->getStyle('Q17:U17')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $lr = 18;
        foreach ($data['conversion_scale'] as $scale) {
            $sheet->setCellValue('Q' . $lr, $scale['nilai']);
            $sheet->setCellValue('R' . $lr, $scale['interval']);
            $sheet->setCellValue('S' . $lr, $scale['konversi']);
            $sheet->setCellValue('T' . $lr, $scale['mutu']);
            $sheet->setCellValue('U' . $lr, $scale['kinerja']);
            $sheet->getStyle("Q{$lr}:U{$lr}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lr++;
        }
        $sheet->getStyle('Q17:U21')->applyFromArray(self::THIN_BORDER);

        // Demographic & Service Breakdown Blocks (Row 15 onward on left A:O)
        $nextAfterRow1 = max(
            $this->writeKeyValueBlock($sheet, 'A', 'C', 15, 'JENIS KELAMIN', $breakdowns['jenis_kelamin']),
            $this->writeKeyValueBlock($sheet, 'E', 'H', 15, 'PENDIDIKAN', $breakdowns['pendidikan']),
            $this->writeKeyValueBlock($sheet, 'J', 'N', 15, 'PEKERJAAN', $breakdowns['pekerjaan'])
        );

        $row2Start = $nextAfterRow1 + 2;
        $this->writeKeyValueBlock($sheet, 'A', 'D', $row2Start, 'TEMPAT PELAYANAN', $breakdowns['tempat_pelayanan']);
        $this->writeKeyValueBlock($sheet, 'F', 'I', $row2Start, 'JENIS LAYANAN', $breakdowns['jenis_layanan']);
        $this->writeKeyValueBlock($sheet, 'K', 'O', $row2Start, 'JENIS PENGGUNA LAYANAN', $breakdowns['jenis_pengguna_layanan']);

        // Column widths for crisp readability
        $widths = [
            'A' => 26, 'B' => 14, 'C' => 10, 'D' => 10, 'E' => 14,
            'F' => 18, 'G' => 10, 'H' => 10, 'I' => 10, 'J' => 14,
            'K' => 16, 'L' => 10, 'M' => 10, 'N' => 10, 'O' => 12,
            'P' => 3,  'Q' => 8,  'R' => 22, 'S' => 24, 'T' => 16, 'U' => 20,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
    }

    protected function buildRespondentsSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Data Responden');
        $headers = [
            'No', 'Tanggal', 'Unit Kerja / Tempat Pelayanan', 'Nama Responden', 'No. HP', 'Email',
            'Jenis Kelamin', 'Pendidikan', 'Pekerjaan', 'Jenis Layanan', 'Jenis Pengguna',
            'U1', 'U2', 'U3', 'U4', 'U5', 'U6', 'U7', 'U8', 'U9',
            'Rata-Rata', 'Petugas Terbaik', 'Petugas Kurang', 'Kritik', 'Saran',
        ];

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col . '1', $title);
        }

        $this->applySolidFill($sheet, "A1:{$lastCol}1", self::HEADER_TEAL, 'FFFFFFFF', true);
        $sheet->getStyle("A1:{$lastCol}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $r = 2;
        foreach ($data['respondents']['data'] as $idx => $item) {
            $scoresByCode = [];
            foreach ($item['answers'] ?? [] as $ans) {
                $scoresByCode[$ans['kode']] = $ans['nilai'];
            }

            $values = [
                $idx + 1,
                $item['tanggal'],
                $item['unit_kerja'],
                $item['nama'],
                $item['no_hp'],
                $item['email'],
                $item['jenis_kelamin'],
                $item['pendidikan'],
                $item['pekerjaan'],
                $item['jenis_layanan'],
                $item['jenis_pengguna'],
                $scoresByCode['U1'] ?? '',
                $scoresByCode['U2'] ?? '',
                $scoresByCode['U3'] ?? '',
                $scoresByCode['U4'] ?? '',
                $scoresByCode['U5'] ?? '',
                $scoresByCode['U6'] ?? '',
                $scoresByCode['U7'] ?? '',
                $scoresByCode['U8'] ?? '',
                $scoresByCode['U9'] ?? '',
                $item['rata_rata'],
                $item['petugas_terbaik'],
                $item['petugas_kurang'],
                $item['kritik'],
                $item['saran'],
            ];

            foreach ($values as $cIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet->setCellValue($col . $r, $val);
            }
            $sheet->getStyle("U{$r}")->getNumberFormat()->setFormatCode('0.00');
            $r++;
        }

        $endRow = max(1, $r - 1);
        $sheet->getStyle("A1:{$lastCol}{$endRow}")->applyFromArray(self::THIN_BORDER);
        foreach (range(1, count($headers)) as $cIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }
    }

    protected function buildFeedbackAndOfficersSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Kritik Saran & Petugas');

        // Section 1: Officer Ratings
        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'REKAPITULASI PENILAIAN PETUGAS LAYANAN');
        $this->applySolidFill($sheet, 'A1:I1', self::HEADER_TEAL, 'FFFFFFFF', true);

        $officerHeaders = ['No', 'Nama Petugas', 'Responden', 'Bintang 5', 'Bintang 4', 'Bintang 3', 'Bintang 2', 'Bintang 1', 'Rata-Rata'];
        foreach ($officerHeaders as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col . '2', $h);
        }
        $this->applySolidFill($sheet, 'A2:I2', self::SUBTLE_FILL, 'FF0F172A', true);

        $r = 3;
        foreach ($data['officer_ratings'] as $idx => $o) {
            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $o['nama_pegawai']);
            $sheet->setCellValue("C{$r}", $o['jumlah_responden']);
            $sheet->setCellValue("D{$r}", $o['bintang_5']);
            $sheet->setCellValue("E{$r}", $o['bintang_4']);
            $sheet->setCellValue("F{$r}", $o['bintang_3']);
            $sheet->setCellValue("G{$r}", $o['bintang_2']);
            $sheet->setCellValue("H{$r}", $o['bintang_1']);
            $sheet->setCellValue("I{$r}", $o['rata_rata']);
            $sheet->getStyle("I{$r}")->getNumberFormat()->setFormatCode('0.00');
            $r++;
        }
        if ($r === 3) {
            $sheet->mergeCells('A3:I3');
            $sheet->setCellValue('A3', 'Belum ada data penilaian petugas pada periode ini.');
            $r = 4;
        }
        $sheet->getStyle('A1:I' . ($r - 1))->applyFromArray(self::THIN_BORDER);

        // Section 2: Kritik & Saran
        $kStart = $r + 2;
        $sheet->mergeCells("A{$kStart}:F{$kStart}");
        $sheet->setCellValue("A{$kStart}", 'DAFTAR KRITIK & SARAN PENGGUNA LAYANAN');
        $this->applySolidFill($sheet, "A{$kStart}:F{$kStart}", self::ACCENT_BLUE, 'FFFFFFFF', true);

        $kHeadRow = $kStart + 1;
        $kHeaders = ['Tanggal', 'Unit Kerja', 'Nama Responden', 'Jenis Layanan', 'Kritik', 'Saran'];
        foreach ($kHeaders as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col . $kHeadRow, $h);
        }
        $this->applySolidFill($sheet, "A{$kHeadRow}:F{$kHeadRow}", self::SUBTLE_FILL, 'FF0F172A', true);

        $kr = $kHeadRow + 1;
        foreach ($data['krisan_list'] as $k) {
            $sheet->setCellValue("A{$kr}", $k['tanggal']);
            $sheet->setCellValue("B{$kr}", $k['unit_kerja']);
            $sheet->setCellValue("C{$kr}", $k['nama']);
            $sheet->setCellValue("D{$kr}", $k['jenis_layanan']);
            $sheet->setCellValue("E{$kr}", $k['kritik']);
            $sheet->setCellValue("F{$kr}", $k['saran']);
            $kr++;
        }
        if ($kr === $kHeadRow + 1) {
            $sheet->mergeCells("A{$kr}:F{$kr}");
            $sheet->setCellValue("A{$kr}", 'Belum ada kritik dan saran tertulis pada periode ini.');
            $kr++;
        }
        $sheet->getStyle("A{$kStart}:F" . ($kr - 1))->applyFromArray(self::THIN_BORDER);

        foreach (range(1, 9) as $cIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }
    }

    protected function writeKeyValueBlock(Worksheet $sheet, string $startCol, string $endCol, int $startRow, string $title, array $rows): int
    {
        $endIdx = Coordinate::columnIndexFromString($endCol);
        $labelEndCol = Coordinate::stringFromColumnIndex(max(Coordinate::columnIndexFromString($startCol), $endIdx - 1));

        $sheet->mergeCells("{$startCol}{$startRow}:{$endCol}{$startRow}");
        $sheet->setCellValue("{$startCol}{$startRow}", $title);
        $this->applySolidFill($sheet, "{$startCol}{$startRow}:{$endCol}{$startRow}", self::HEADER_TEAL, 'FFFFFFFF', true);
        $sheet->getStyle("{$startCol}{$startRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $r = $startRow + 1;
        foreach ($rows as $row) {
            if ($labelEndCol !== $startCol) {
                $sheet->mergeCells("{$startCol}{$r}:{$labelEndCol}{$r}");
            }
            $sheet->setCellValue("{$startCol}{$r}", $row['label']);
            $sheet->setCellValue("{$endCol}{$r}", (int) $row['count']);
            $sheet->getStyle("{$endCol}{$r}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("{$endCol}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $r++;
        }

        if ($r === $startRow + 1) {
            if ($labelEndCol !== $startCol) {
                $sheet->mergeCells("{$startCol}{$r}:{$labelEndCol}{$r}");
            }
            $sheet->setCellValue("{$startCol}{$r}", 'Tidak ada data');
            $sheet->setCellValue("{$endCol}{$r}", 0);
            $r++;
        }

        $endRow = $r - 1;
        $sheet->getStyle("{$startCol}{$startRow}:{$endCol}{$endRow}")->applyFromArray(self::THIN_BORDER);

        return $endRow;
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
