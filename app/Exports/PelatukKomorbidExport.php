<?php

namespace App\Exports;

use App\Models\PelatukKomorbid;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PelatukKomorbidExport
{
    public function buildSpreadsheet(Collection $records): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $grouped = $records->groupBy('wilker');

        foreach (PelatukKomorbid::WILKER_CLINIC_MAP as $entry) {
            $sheetRecords = $grouped->get($entry['wilker'], collect());
            $this->buildWilkerSheet($spreadsheet, $entry['sheet'], $entry['clinic'], $sheetRecords);
        }

        // Catch any records whose wilker doesn't match default 7
        $knownWilkers = collect(PelatukKomorbid::WILKER_CLINIC_MAP)->pluck('wilker')->all();
        $extraRecords = $records->reject(fn ($r) => in_array($r->wilker, $knownWilkers, true));
        if ($extraRecords->isNotEmpty()) {
            $this->buildWilkerSheet($spreadsheet, 'LAINNYA', 'WILAYAH KERJA LAINNYA', $extraRecords);
        }

        if ($spreadsheet->getSheetCount() === 0) {
            $this->buildWilkerSheet($spreadsheet, 'BALAI KARKES BANDUNG', 'POLIKLINIK INDUK (BKK BANDUNG)', $records);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    protected function buildWilkerSheet(Spreadsheet $spreadsheet, string $sheetTitle, string $clinicSubtitle, Collection $records): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        $headers = [
            'NO',
            'NAMA',
            'TANGGAL',
            'JENIS KELAMIN',
            'UMUR',
            'SATUAN',
            'JENIS VAKSIN',
            'TUJUAN NEGARA',
            'SUHU >37,5',
            'ASMA',
            'HT',
            'DM',
            'JANTUNG',
            'AUTOIMUN',
            'GINJAL',
            'TB',
            'RIWAYAT PENYAKIT LAINNYA',
            'TERAPI / OBAT YANG DIKONSUMSI',
            'SISTOL',
            'DIASTOL',
            'HEART RATE',
            'RR',
            'SPO2',
            'GDS',
            'PEMERIKSAAN LAINNYA',
            'EDUKASI',
            'PEMBERIAN OBAT / PENATALAKSANAAN',
            'KETERANGAN LAINNYA',
            'RUJUKAN',
            'STATUS VAKSIN',
            'DOKTER PENANGGUNG JAWAB',
        ];

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->setCellValue('A1', 'REKAP KOMORBID VAKSINASI');
        $sheet->setCellValue('A2', 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG');
        $sheet->setCellValue('A3', $clinicSubtitle);
        $sheet->setCellValue('A4', 'TAHUN '.now()->format('Y'));

        for ($r = 1; $r <= 4; $r++) {
            $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
        }

        $sheet->getStyle("A1:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A1')->getFont()->setSize(13);

        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'A4C2F4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(28);
        $sheet->freezePane('A6');

        $row = 6;
        $currentMonthKey = null;
        $monthSeq = 0;

        foreach ($records->sortBy(['tanggal', 'id']) as $rec) {
            $monthKey = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m') : ($rec->bulan ?: '');
            if ($monthKey !== '' && $monthKey !== $currentMonthKey) {
                $currentMonthKey = $monthKey;
                $monthSeq = 0;
                $monthLabel = strtoupper(Carbon::createFromFormat('Y-m', $monthKey)->locale('id')->translatedFormat('F Y'));
                $sheet->setCellValue("A{$row}", $monthLabel);
                $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF9900']],
                ]);
                $row++;
            }

            $monthSeq++;
            $sheet->fromArray([
                $monthSeq,
                $rec->nama,
                $rec->tanggal ? Carbon::parse($rec->tanggal)->format('d/m/Y') : '',
                $rec->jenis_kelamin === 'L' ? 'LAKI - LAKI' : ($rec->jenis_kelamin === 'P' ? 'PEREMPUAN' : ''),
                $rec->umur,
                $rec->satuan_umur ?: 'Tahun',
                $rec->jenis_vaksin,
                $rec->tujuan_negara,
                $rec->suhu_gt_37_5 ? 'YA' : 'TIDAK',
                $rec->asma ? 'YA' : 'TIDAK',
                $rec->ht ? 'YA' : 'TIDAK',
                $rec->dm ? 'YA' : 'TIDAK',
                $rec->jantung ? 'YA' : 'TIDAK',
                $rec->autoimun ? 'YA' : 'TIDAK',
                $rec->ginjal ? 'YA' : 'TIDAK',
                $rec->tb ? 'YA' : 'TIDAK',
                $rec->riwayat_penyakit_lainnya,
                $rec->terapi_obat_dikonsumsi,
                $rec->sistol,
                $rec->diastol,
                $rec->heart_rate,
                $rec->rr,
                $rec->spo2,
                $rec->gds,
                $rec->pemeriksaan_lainnya,
                $rec->edukasi ? 'TER EDUKASI' : 'TIDAK TER EDUKASI',
                $rec->pemberian_obat,
                $rec->keterangan_lainnya,
                $rec->rujukan ? 'DIRUJUK' : 'TIDAK DIRUJUK',
                $rec->status_vaksin,
                $rec->dokter_penanggung_jawab,
            ], null, "A{$row}");
            $row++;
        }

        if ($row > 6) {
            $sheet->getStyle('A6:'.$lastCol.($row - 1))->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
            ]);
        }

        foreach (range(1, count($headers)) as $colIdx) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
    }
}
