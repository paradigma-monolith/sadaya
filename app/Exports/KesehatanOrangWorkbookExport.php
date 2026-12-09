<?php

namespace App\Exports;

use App\Models\KesehatanOrangRecord;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KesehatanOrangWorkbookExport
{
    private const HEADER_TEAL = 'FF004640';

    private const GROUP_ORANGE = 'FFF97316';

    private const SUBHEADER_ORANGE = 'FFFFEDD5';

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
     * Build dynamic grouped Excel workbook matching PELATUK.xlsx column matrix.
     *
     * @param  iterable<int, KesehatanOrangRecord>  $records
     */
    public function build(string $kategori, iterable $records, array $filters = []): Spreadsheet
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $rows = collect($records);

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('SADAYA • BKK Kelas I Bandung')
            ->setTitle('Rekap '.$cfg['title'])
            ->setSubject($cfg['subtitle']);

        $sheet = $spreadsheet->getActiveSheet();
        $this->buildDataSheet($sheet, $cfg, $rows, $filters);

        return $spreadsheet;
    }

    /**
     * Define exact ordered column descriptors driven by CATEGORY_CONFIGS so layout never diverges.
     *
     * @return array<int, array{group: string, label: string, key: string, type: string, width: int}>
     */
    public function buildColumnSchema(array $cfg): array
    {
        $f = $cfg['fields'];
        $p = $f['pengendalian'];

        $cols = [
            ['group' => 'IDENTITAS & WAKTU', 'label' => 'No', 'key' => '_no', 'type' => 'index', 'width' => 6],
            ['group' => 'IDENTITAS & WAKTU', 'label' => 'No. Registrasi', 'key' => 'registration_no', 'type' => 'text', 'width' => 20],
            ['group' => 'IDENTITAS & WAKTU', 'label' => 'Wilker / Pos', 'key' => 'wilker', 'type' => 'text', 'width' => 24],
            ['group' => 'IDENTITAS & WAKTU', 'label' => 'Tanggal', 'key' => 'tanggal', 'type' => 'date', 'width' => 14],
        ];

        if ($f['nama_kapal']) {
            $cols[] = ['group' => 'IDENTITAS & WAKTU', 'label' => 'Nama Kapal', 'key' => 'nama_kapal', 'type' => 'text', 'width' => 24];
        }

        $cols[] = ['group' => 'IDENTITAS & WAKTU', 'label' => 'Nama', 'key' => 'nama', 'type' => 'text', 'width' => 26];
        $cols[] = ['group' => 'IDENTITAS & WAKTU', 'label' => 'Tanggal Lahir', 'key' => 'tanggal_lahir', 'type' => 'date', 'width' => 14];
        $cols[] = ['group' => 'IDENTITAS & WAKTU', 'label' => 'Usia', 'key' => 'usia', 'type' => 'text', 'width' => 12];
        $cols[] = ['group' => 'IDENTITAS & WAKTU', 'label' => 'Jenis Kelamin', 'key' => 'jenis_kelamin', 'type' => 'text', 'width' => 14];
        $cols[] = ['group' => 'IDENTITAS & WAKTU', 'label' => 'Alamat', 'key' => 'alamat', 'type' => 'text', 'width' => 28];

        if ($f['jenis_pasien']) {
            $cols[] = ['group' => 'JENIS PASIEN', 'label' => 'Kategori Pasien', 'key' => 'jenis_pasien', 'type' => 'text', 'width' => 22];
        }
        if ($f['penumpang_rute']) {
            $cols[] = ['group' => 'JENIS PASIEN', 'label' => 'Penumpang Rute', 'key' => 'penumpang_rute', 'type' => 'text', 'width' => 18];
        }
        if ($f['maskapai']) {
            $cols[] = ['group' => 'JENIS PASIEN', 'label' => 'Maskapai', 'key' => 'maskapai', 'type' => 'text', 'width' => 18];
        }
        if ($f['sinkarkes_url']) {
            $cols[] = ['group' => 'JENIS PASIEN', 'label' => 'Dokumen SINKARKES', 'key' => 'sinkarkes_url', 'type' => 'text', 'width' => 28];
        }

        foreach ([
            ['label' => 'TD', 'key' => 'td', 'width' => 12],
            ['label' => 'Nadi', 'key' => 'nadi', 'width' => 10],
            ['label' => 'RR', 'key' => 'rr', 'width' => 10],
            ['label' => 'SpO2', 'key' => 'spo2', 'width' => 10],
            ['label' => 'Suhu', 'key' => 'suhu', 'width' => 10],
        ] as $vital) {
            $cols[] = ['group' => 'PEMERIKSAAN', 'label' => $vital['label'], 'key' => $vital['key'], 'type' => 'text', 'width' => $vital['width']];
        }

        foreach ([
            ['label' => 'Keluhan', 'key' => 'keluhan', 'width' => 28],
            ['label' => 'Diagnosis', 'key' => 'diagnosis', 'width' => 24],
            ['label' => 'ICD-10', 'key' => 'icd_10', 'width' => 14],
        ] as $diag) {
            $cols[] = ['group' => 'KELUHAN & DIAGNOSIS', 'label' => $diag['label'], 'key' => $diag['key'], 'type' => 'text', 'width' => $diag['width']];
        }

        if (! empty($f['pemeriksaan_fisik'])) {
            $cols[] = ['group' => 'PEMERIKSAAN FISIK', 'label' => 'Temuan Pemeriksaan Fisik', 'key' => 'pemeriksaan_fisik', 'type' => 'list', 'width' => 30];
        }

        foreach ($f['risk_factors'] as $rfKey) {
            $cols[] = [
                'group' => 'FAKTOR RESIKO YANG DITEMUKAN',
                'label' => KesehatanOrangRecord::FAKTOR_RESIKO_DEFINITIONS[$rfKey] ?? $rfKey,
                'key' => 'fr.'.$rfKey,
                'type' => 'flag',
                'width' => 16,
            ];
        }

        $ctrlMap = [
            'terapi' => ['label' => 'Terapi yang Diberikan', 'type' => 'text', 'width' => 28],
            'edukasi' => ['label' => 'Edukasi / Penyuluhan', 'type' => 'flag', 'width' => 16],
            'vaksin_yf' => ['label' => 'Vaksin YF', 'type' => 'flag', 'width' => 12],
            'vaksin_mm' => ['label' => 'Vaksin MM', 'type' => 'flag', 'width' => 12],
            'jenis_vaksin' => ['label' => 'Jenis Vaksin', 'type' => 'text', 'width' => 24],
            'rujuk' => ['label' => 'Rujuk', 'type' => 'text', 'width' => 18],
            'sks' => ['label' => 'SKS', 'type' => 'flag', 'width' => 10],
            'sklt' => ['label' => 'SKLT', 'type' => 'flag', 'width' => 10],
            'sktlt' => ['label' => 'SKTLT / Tolak Berangkat', 'type' => 'flag', 'width' => 16],
            'siaos' => ['label' => 'SIAOS', 'type' => 'flag', 'width' => 10],
            'ambulans' => ['label' => 'Ambulans', 'type' => 'flag', 'width' => 12],
            'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'width' => 24],
        ];

        foreach ($ctrlMap as $key => $meta) {
            if (! empty($p[$key])) {
                $cols[] = [
                    'group' => 'PENGENDALIAN FAKTOR RESIKO',
                    'label' => $meta['label'],
                    'key' => $key,
                    'type' => $meta['type'],
                    'width' => $meta['width'],
                ];
            }
        }

        $cols[] = ['group' => 'PETUGAS', 'label' => 'Dokter', 'key' => 'dokter', 'type' => 'text', 'width' => 22];
        $cols[] = ['group' => 'PETUGAS', 'label' => 'Perawat', 'key' => 'perawat', 'type' => 'text', 'width' => 22];
        $cols[] = ['group' => 'GEOTAGGING', 'label' => 'Koordinat & Lokasi GPS', 'key' => '_geotag', 'type' => 'geotag', 'width' => 28];

        return $cols;
    }

    protected function buildDataSheet(Worksheet $sheet, array $cfg, $rows, array $filters): void
    {
        $sheet->setTitle(substr($cfg['sheet_name'], 0, 31));
        $sheet->setShowGridlines(true);

        $columns = $this->buildColumnSchema($cfg);
        $lastCol = Coordinate::stringFromColumnIndex(count($columns));

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'PELAYANAN KESEHATAN ORANG — '.strtoupper($cfg['title']).' (BKK KELAS I BANDUNG)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_TEAL);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $wilkerInfo = ! empty($filters['wilker']) ? $filters['wilker'] : 'Semua Wilker/Pos';
        $bulanInfo = ! empty($filters['bulan']) ? $filters['bulan'] : 'Semua Bulan';
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "Sub-Menu: {$cfg['title']} | Wilker: {$wilkerInfo} | Bulan/Periode: {$bulanInfo} | Diekspor: ".now()->format('d/m/Y H:i'));
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::SUBHEADER_INFO);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $groupRow = 4;
        $headerRow = 5;

        // Build grouped top-banner merges cleanly
        $groupStartIdx = 0;
        $totalCols = count($columns);
        while ($groupStartIdx < $totalCols) {
            $groupName = $columns[$groupStartIdx]['group'];
            $groupEndIdx = $groupStartIdx;
            while ($groupEndIdx + 1 < $totalCols && $columns[$groupEndIdx + 1]['group'] === $groupName) {
                $groupEndIdx++;
            }
            $startCol = Coordinate::stringFromColumnIndex($groupStartIdx + 1);
            $endCol = Coordinate::stringFromColumnIndex($groupEndIdx + 1);
            if ($groupEndIdx > $groupStartIdx) {
                $sheet->mergeCells("{$startCol}{$groupRow}:{$endCol}{$groupRow}");
            }
            $sheet->setCellValue("{$startCol}{$groupRow}", $groupName);
            $groupStartIdx = $groupEndIdx + 1;
        }

        $sheet->getStyle("A{$groupRow}:{$lastCol}{$groupRow}")->getFont()->setBold(true)->setSize(10)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A{$groupRow}:{$lastCol}{$groupRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::GROUP_ORANGE);
        $sheet->getStyle("A{$groupRow}:{$lastCol}{$groupRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$groupRow}:{$lastCol}{$groupRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getRowDimension($groupRow)->setRowHeight(22);

        foreach ($columns as $idx => $colMeta) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $colMeta['label']);
            $sheet->getColumnDimension($colLetter)->setWidth($colMeta['width']);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFont()->setBold(true)->setSize(9)->getColor()->setARGB('FF7C2D12');
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::SUBHEADER_ORANGE);
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $rowNum = $headerRow + 1;
        foreach ($rows->values() as $index => $record) {
            /** @var KesehatanOrangRecord $record */
            $fr = $record->faktor_resiko ?? [];
            foreach ($columns as $cIdx => $colMeta) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $val = '';
                if ($colMeta['key'] === '_no') {
                    $val = $index + 1;
                } elseif ($colMeta['key'] === 'tanggal' || $colMeta['key'] === 'tanggal_lahir') {
                    $val = optional($record->{$colMeta['key']})->format('Y-m-d') ?? '';
                } elseif ($colMeta['type'] === 'list') {
                    $val = implode(', ', is_array($record->{$colMeta['key']}) ? $record->{$colMeta['key']} : []);
                } elseif ($colMeta['type'] === 'geotag') {
                    $coords = ($record->latitude !== null && $record->longitude !== null)
                        ? "{$record->latitude}, {$record->longitude}"
                        : '';
                    $val = trim(implode(' — ', array_filter([$coords, $record->lokasi_geotag])));
                } elseif (str_starts_with($colMeta['key'], 'fr.')) {
                    $frKey = substr($colMeta['key'], 3);
                    $val = ! empty($fr[$frKey]) ? '✓' : '';
                } elseif ($colMeta['type'] === 'flag') {
                    $val = ! empty($record->{$colMeta['key']}) ? '✓' : '';
                } else {
                    $val = $record->{$colMeta['key']} ?? '';
                }
                $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
            }
            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray(self::THIN_BORDER);
            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $rowNum++;
        }

        $sheet->freezePane('E6');
    }
}
