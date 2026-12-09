<?php

namespace App\Services;

use App\Models\PelatukKomorbid;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PelatukKomorbidExcelImporter
{
    private const MONTH_MAP = [
        'januari' => 1, 'january' => 1, 'jan' => 1,
        'februari' => 2, 'february' => 2, 'pebruari' => 2, 'febuary' => 2, 'feb' => 2,
        'maret' => 3, 'march' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6, 'jun' => 6,
        'juli' => 7, 'july' => 7, 'jul' => 7,
        'agustus' => 8, 'august' => 8, 'agustuts' => 8, 'agu' => 8, 'aug' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'october' => 10, 'okt' => 10, 'oct' => 10,
        'november' => 11, 'nopember' => 11, 'nov' => 11,
        'desember' => 12, 'december' => 12, 'des' => 12, 'dec' => 12,
    ];

    /**
     * Import all matching sheets or a specific target wilker from an uploaded Komorbid workbook.
     *
     * @return array{imported: int, skipped: int, per_sheet: array<string, int>}
     */
    public function import(string $filePath, ?string $defaultWilker = null, ?int $userId = null, bool $replaceExisting = false): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);

        $totalImported = 0;
        $totalSkipped = 0;
        $perSheet = [];

        DB::transaction(function () use ($spreadsheet, $defaultWilker, $userId, $replaceExisting, &$totalImported, &$totalSkipped, &$perSheet) {
            if ($replaceExisting) {
                PelatukKomorbid::withTrashed()->where('source', PelatukKomorbid::SOURCE_IMPORT)->forceDelete();
            }

            $existingRegSet = array_flip(
                PelatukKomorbid::withTrashed()->pluck('registration_no')->all()
            );
            $seqByDate = [];
            $now = now()->toDateTimeString();

            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $sheetTitle = trim((string) $sheet->getTitle());
                $resolvedWilker = $this->resolveWilkerFromSheetTitle($sheetTitle) ?? ($defaultWilker ?: 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)');

                $highestRow = $sheet->getHighestDataRow();
                if ($highestRow < 5) {
                    continue;
                }

                // Detect workbook year in rows 1..5
                $defaultYear = 2026;
                for ($r = 1; $r <= min(5, $highestRow); $r++) {
                    $titleText = trim((string) $sheet->getCell('A'.$r)->getCalculatedValue());
                    if (preg_match('/TAHUN\s+(\d{4})/i', $titleText, $m)) {
                        $defaultYear = (int) $m[1];
                        break;
                    }
                }

                [$headerRow, $colMap] = $this->detectHeaderRow($sheet, min(10, $highestRow));
                if ($headerRow === null || ! isset($colMap['nama_primary'])) {
                    continue;
                }

                $activeMonth = null;
                $batch = [];
                $sheetImported = 0;

                for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
                    $colA = trim((string) $sheet->getCell('A'.$r)->getCalculatedValue());
                    if ($colA !== '') {
                        $monthParsed = $this->parseMonthMarker($colA);
                        if ($monthParsed !== null) {
                            $activeMonth = $monthParsed;
                            continue;
                        }
                        if (str_contains(strtoupper($colA), 'NIHIL') || strtoupper($colA) === 'BULAN') {
                            continue;
                        }
                    }

                    $rawPrimaryName = $this->cleanPatientName($this->cellValue($sheet, $colMap['nama_primary'], $r));
                    $rawSecondaryName = isset($colMap['nama_secondary'])
                        ? $this->cleanPatientName($this->cellValue($sheet, $colMap['nama_secondary'], $r))
                        : '';

                    // Dual NAMA column in BALAI KARKES BANDUNG: col B may hold companion/staff or mixed case, col C holds uppercase patient name.
                    if (isset($colMap['nama_secondary'])) {
                        $nama = $rawSecondaryName !== '' ? $rawSecondaryName : $rawPrimaryName;
                        $petugasPendaftar = ($rawPrimaryName !== '' && strcasecmp($rawPrimaryName, $nama) !== 0)
                            ? $rawPrimaryName
                            : null;
                    } else {
                        $nama = $rawPrimaryName;
                        $petugasPendaftar = null;
                    }

                    if ($nama === '' || strtoupper($nama) === 'NIHIL' || $nama === '-') {
                        $totalSkipped++;
                        continue;
                    }

                    $tanggal = $this->parseDateValue(
                        isset($colMap['tanggal']) ? $this->cellValue($sheet, $colMap['tanggal'], $r) : null,
                        $activeMonth,
                        $defaultYear
                    );

                    if ($tanggal === null) {
                        $totalSkipped++;
                        continue;
                    }

                    $datePart = $tanggal->format('Ymd');
                    if (! isset($seqByDate[$datePart])) {
                        $seqByDate[$datePart] = 1;
                    }
                    do {
                        $regNo = 'KO-KMB-'.$datePart.'-'.str_pad((string) $seqByDate[$datePart]++, 4, '0', STR_PAD_LEFT);
                    } while (isset($existingRegSet[$regNo]));
                    $existingRegSet[$regNo] = true;

                    [$umurNum, $satuanUmur] = $this->parseAge(
                        isset($colMap['umur']) ? $this->cellValue($sheet, $colMap['umur'], $r) : null,
                        isset($colMap['satuan']) ? $this->cellValue($sheet, $colMap['satuan'], $r) : null
                    );

                    $rawSistol = isset($colMap['sistol']) ? $this->cellValue($sheet, $colMap['sistol'], $r) : null;
                    $rawDiastol = isset($colMap['diastol']) ? $this->cellValue($sheet, $colMap['diastol'], $r) : null;
                    [$sistol, $diastol] = $this->parseBloodPressure($rawSistol, $rawDiastol);

                    $jk = $this->normalizeGender(isset($colMap['jk']) ? $this->cellValue($sheet, $colMap['jk'], $r) : null);
                    $statusVaksin = $this->normalizeStatusVaksin(isset($colMap['status_vaksin']) ? $this->cellValue($sheet, $colMap['status_vaksin'], $r) : null);

                    $batch[] = [
                        'registration_no' => $regNo,
                        'source' => PelatukKomorbid::SOURCE_IMPORT,
                        'wilker' => $resolvedWilker,
                        'tanggal' => $tanggal->format('Y-m-d'),
                        'bulan' => $tanggal->format('Y-m'),
                        'nama' => $nama,
                        'nama_petugas_pendaftar' => $petugasPendaftar,
                        'jenis_kelamin' => $jk,
                        'tanggal_lahir' => null,
                        'umur' => $umurNum,
                        'satuan_umur' => $satuanUmur,
                        'jenis_vaksin' => $this->nullableTrim($colMap, $sheet, 'jenis_vaksin', $r),
                        'tujuan_negara' => $this->nullableTrim($colMap, $sheet, 'tujuan_negara', $r),
                        'suhu_gt_37_5' => $this->parseBool($colMap, $sheet, 'suhu', $r),
                        'asma' => $this->parseBool($colMap, $sheet, 'asma', $r),
                        'ht' => $this->parseBool($colMap, $sheet, 'ht', $r),
                        'dm' => $this->parseBool($colMap, $sheet, 'dm', $r),
                        'jantung' => $this->parseBool($colMap, $sheet, 'jantung', $r),
                        'autoimun' => $this->parseBool($colMap, $sheet, 'autoimun', $r),
                        'ginjal' => $this->parseBool($colMap, $sheet, 'ginjal', $r),
                        'tb' => $this->parseBool($colMap, $sheet, 'tb', $r),
                        'riwayat_penyakit_lainnya' => $this->nullableTrim($colMap, $sheet, 'riwayat_lainnya', $r),
                        'terapi_obat_dikonsumsi' => $this->nullableTrim($colMap, $sheet, 'terapi_obat', $r),
                        'sistol' => $sistol,
                        'diastol' => $diastol,
                        'heart_rate' => $this->parseInt($colMap, $sheet, 'heart_rate', $r, 20, 260),
                        'rr' => $this->parseInt($colMap, $sheet, 'rr', $r, 5, 80),
                        'spo2' => $this->parseInt($colMap, $sheet, 'spo2', $r, 40, 100),
                        'gds' => $this->nullableTrim($colMap, $sheet, 'gds', $r),
                        'pemeriksaan_lainnya' => $this->nullableTrim($colMap, $sheet, 'pemeriksaan_lainnya', $r),
                        'edukasi' => $this->parseBool($colMap, $sheet, 'edukasi', $r),
                        'pemberian_obat' => $this->nullableTrim($colMap, $sheet, 'pemberian_obat', $r),
                        'keterangan_lainnya' => $this->nullableTrim($colMap, $sheet, 'keterangan_lainnya', $r),
                        'rujukan' => $this->parseBool($colMap, $sheet, 'rujukan', $r),
                        'status_vaksin' => $statusVaksin,
                        'dokter_penanggung_jawab' => $this->nullableTrim($colMap, $sheet, 'dokter', $r),
                        'catatan_verifikasi' => null,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $sheetImported++;
                    $totalImported++;

                    if (count($batch) >= 200) {
                        PelatukKomorbid::insert($batch);
                        $batch = [];
                    }
                }

                if (! empty($batch)) {
                    PelatukKomorbid::insert($batch);
                }

                $perSheet[$sheetTitle] = $sheetImported;
            }
        });

        return [
            'imported' => $totalImported,
            'skipped' => $totalSkipped,
            'per_sheet' => $perSheet,
        ];
    }

    protected function resolveWilkerFromSheetTitle(string $title): ?string
    {
        $upper = strtoupper(trim($title));
        foreach (PelatukKomorbid::WILKER_CLINIC_MAP as $entry) {
            if (strtoupper($entry['sheet']) === $upper) {
                return $entry['wilker'];
            }
        }
        if (str_contains($upper, 'INDUK') || str_contains($upper, 'BANDUNG')) {
            return 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)';
        }
        if (str_contains($upper, 'CIREBON')) {
            return 'Wilayah Kerja Cirebon';
        }
        if (str_contains($upper, 'HUSEIN')) {
            return 'POS Bandara Husen Sastranegara';
        }
        if (str_contains($upper, 'INDRAMAYU')) {
            return 'Wilayah Kerja Indramayu';
        }
        if (str_contains($upper, 'KERTAJATI')) {
            return 'Wilayah Kerja Kertajati';
        }
        if (str_contains($upper, 'PATIMBAN')) {
            return 'Wilayah Kerja Patimban';
        }
        if (str_contains($upper, 'RATU')) {
            return 'Wilayah Kerja Pelabuharatu';
        }

        return null;
    }

    protected function detectHeaderRow($sheet, int $maxScanRow): array
    {
        $highestCol = $sheet->getHighestDataColumn();
        $maxColIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        for ($r = 1; $r <= $maxScanRow; $r++) {
            $namaCols = [];
            $map = [];
            for ($c = 1; $c <= min($maxColIdx, 36); $c++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $label = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $sheet->getCell($colLetter.$r)->getCalculatedValue())));
                if ($label === '') {
                    continue;
                }

                if ($label === 'NAMA') {
                    $namaCols[] = $colLetter;
                } elseif (str_starts_with($label, 'TANGGAL')) {
                    $map['tanggal'] = $colLetter;
                } elseif (str_contains($label, 'JENIS KELAMIN')) {
                    $map['jk'] = $colLetter;
                } elseif ($label === 'UMUR') {
                    $map['umur'] = $colLetter;
                } elseif ($label === 'SATUAN') {
                    $map['satuan'] = $colLetter;
                } elseif (str_contains($label, 'JENIS VAKSIN')) {
                    $map['jenis_vaksin'] = $colLetter;
                } elseif (str_contains($label, 'TUJUAN NEGARA')) {
                    $map['tujuan_negara'] = $colLetter;
                } elseif (str_contains($label, 'SUHU')) {
                    $map['suhu'] = $colLetter;
                } elseif ($label === 'ASMA') {
                    $map['asma'] = $colLetter;
                } elseif ($label === 'HT') {
                    $map['ht'] = $colLetter;
                } elseif ($label === 'DM') {
                    $map['dm'] = $colLetter;
                } elseif ($label === 'JANTUNG') {
                    $map['jantung'] = $colLetter;
                } elseif ($label === 'AUTOIMUN') {
                    $map['autoimun'] = $colLetter;
                } elseif ($label === 'GINJAL') {
                    $map['ginjal'] = $colLetter;
                } elseif ($label === 'TB') {
                    $map['tb'] = $colLetter;
                } elseif (str_contains($label, 'RIWAYAT PENYAKIT')) {
                    $map['riwayat_lainnya'] = $colLetter;
                } elseif (str_contains($label, 'TERAPI YANG DILAKUKAN')) {
                    $map['terapi_obat'] = $colLetter;
                } elseif ($label === 'SISTOL') {
                    $map['sistol'] = $colLetter;
                } elseif ($label === 'DIASTOL') {
                    $map['diastol'] = $colLetter;
                } elseif (str_contains($label, 'HEART RATE')) {
                    $map['heart_rate'] = $colLetter;
                } elseif ($label === 'RR') {
                    $map['rr'] = $colLetter;
                } elseif ($label === 'SPO2') {
                    $map['spo2'] = $colLetter;
                } elseif ($label === 'GDS') {
                    $map['gds'] = $colLetter;
                } elseif (str_contains($label, 'PEMERIKSAAN LAINNYA')) {
                    $map['pemeriksaan_lainnya'] = $colLetter;
                } elseif ($label === 'EDUKASI') {
                    $map['edukasi'] = $colLetter;
                } elseif (str_contains($label, 'PEMEBERIAN OBAT') || str_contains($label, 'PEMBERIAN OBAT')) {
                    $map['pemberian_obat'] = $colLetter;
                } elseif (str_contains($label, 'KETERANGAN LAINNYA')) {
                    $map['keterangan_lainnya'] = $colLetter;
                } elseif ($label === 'RUJUKAN') {
                    $map['rujukan'] = $colLetter;
                } elseif (str_contains($label, 'STATUS VAKSIN')) {
                    $map['status_vaksin'] = $colLetter;
                } elseif (str_contains($label, 'DOKTER') || str_contains($label, 'PENANGGUNG JAWAB')) {
                    $map['dokter'] = $colLetter;
                }
            }

            if (! empty($namaCols) && (isset($map['tanggal']) || isset($map['status_vaksin']))) {
                $map['nama_primary'] = $namaCols[0];
                if (count($namaCols) > 1) {
                    $map['nama_secondary'] = $namaCols[1];
                }

                return [$r, $map];
            }
        }

        return [null, []];
    }

    protected function cellValue($sheet, string $col, int $row): mixed
    {
        return $sheet->getCell($col.$row)->getCalculatedValue();
    }

    protected function nullableTrim(array $colMap, $sheet, string $key, int $row): ?string
    {
        if (! isset($colMap[$key])) {
            return null;
        }
        $val = trim(preg_replace('/\s+/', ' ', (string) $this->cellValue($sheet, $colMap[$key], $row)));

        return ($val === '' || $val === '-') ? null : $val;
    }

    protected function cleanPatientName(mixed $val): string
    {
        $s = trim(preg_replace('/\s+/', ' ', (string) $val));
        $s = rtrim($s, "* \t\n\r");

        return trim($s);
    }

    protected function parseMonthMarker(string $text): ?int
    {
        $clean = strtolower(trim(preg_replace('/\(.+?\)/', '', $text)));

        return self::MONTH_MAP[$clean] ?? null;
    }

    protected function parseDateValue(mixed $val, ?int $activeMonth, int $defaultYear): ?Carbon
    {
        if (is_numeric($val) && (float) $val > 25000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val));
            } catch (\Throwable) {
            }
        }

        $str = trim(preg_replace('/\s+/', ' ', (string) $val));
        if ($str !== '') {
            // Insert space between digits and letters like "13januari 2026"
            $str = preg_replace('/(\d+)([A-Za-z]+)/', '$1 $2', $str);
            $normalized = strtr(strtolower($str), [
                'januari' => 'January', 'februari' => 'February', 'pebruari' => 'February', 'febuary' => 'February',
                'maret' => 'March', 'mei' => 'May', 'juni' => 'June', 'juli' => 'July',
                'agustus' => 'August', 'oktober' => 'October', 'nopember' => 'November', 'desember' => 'December',
            ]);

            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})$/', $str, $m)) {
                $first = (int) $m[1];
                $second = (int) $m[2];
                $year = (int) $m[3];
                if ($year < 100) {
                    $year += 2000;
                }
                // Handle both d/m/Y and m/d/Y when one exceeds 12 or when activeMonth disambiguates
                if ($second > 12) {
                    return Carbon::createFromDate($year, $first, $second);
                }
                if ($first > 12) {
                    return Carbon::createFromDate($year, $second, $first);
                }
                if ($activeMonth !== null) {
                    if ($second === $activeMonth) {
                        return Carbon::createFromDate($year, $second, $first);
                    }
                    if ($first === $activeMonth) {
                        return Carbon::createFromDate($year, $first, $second);
                    }
                }

                return Carbon::createFromDate($year, $second, $first);
            }

            if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)$/i', $normalized, $m)) {
                $normalized .= ' '.$defaultYear;
            }

            try {
                return Carbon::parse($normalized);
            } catch (\Throwable) {
            }
        }

        if ($activeMonth !== null) {
            return Carbon::createFromDate($defaultYear, $activeMonth, 1);
        }

        return null;
    }

    protected function parseAge(mixed $rawUmur, mixed $rawSatuan): array
    {
        $satuan = strtolower(trim((string) $rawSatuan));
        $satuanNorm = str_contains($satuan, 'bln') || str_contains($satuan, 'bulan') ? 'Bulan' : 'Tahun';

        $str = trim((string) $rawUmur);
        if ($str === '') {
            return [null, $satuanNorm];
        }

        if (preg_match('/(bln|bulan)/i', $str)) {
            $satuanNorm = 'Bulan';
        }

        if (preg_match('/(\d+(?:[\.,]\d+)?)/', $str, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);

            return [$num, $satuanNorm];
        }

        return [null, $satuanNorm];
    }

    protected function parseBloodPressure(mixed $rawSistol, mixed $rawDiastol): array
    {
        $sistol = null;
        $diastol = null;

        $sStr = trim((string) $rawSistol);
        if ($sStr !== '') {
            if (preg_match('/(\d+)\s*\/\s*(\d+)/', $sStr, $m)) {
                $sistol = (int) $m[1];
                $diastol = (int) $m[2];
            } elseif (preg_match('/(\d+)/', $sStr, $m)) {
                $sistol = (int) $m[1];
            }
        }

        $dStr = trim((string) $rawDiastol);
        if ($dStr !== '' && preg_match('/(\d+)/', $dStr, $m)) {
            $diastol = (int) $m[1];
        }

        return [
            ($sistol !== null && $sistol > 0 && $sistol < 400) ? $sistol : null,
            ($diastol !== null && $diastol > 0 && $diastol < 300) ? $diastol : null,
        ];
    }

    protected function parseInt(array $colMap, $sheet, string $key, int $row, int $min, int $max): ?int
    {
        if (! isset($colMap[$key])) {
            return null;
        }
        $val = trim((string) $this->cellValue($sheet, $colMap[$key], $row));
        if ($val === '' || ! preg_match('/\d+/', $val, $m)) {
            return null;
        }
        $num = (int) $m[0];

        return ($num >= $min && $num <= $max) ? $num : null;
    }

    protected function parseBool(array $colMap, $sheet, string $key, int $row): bool
    {
        if (! isset($colMap[$key])) {
            return false;
        }
        $val = $this->cellValue($sheet, $colMap[$key], $row);
        if (is_bool($val)) {
            return $val;
        }
        $upper = strtoupper(trim((string) $val));

        return in_array($upper, ['1', 'TRUE', 'YA', 'YES', 'V', '√', 'TER EDUKASI', 'DIRUJUK', 'ADA'], true);
    }

    protected function normalizeGender(mixed $val): ?string
    {
        $upper = strtoupper(trim((string) $val));
        if ($upper === '') {
            return null;
        }
        if ($upper === 'L' || str_contains($upper, 'LAKI') || $upper === 'PRIA') {
            return 'L';
        }
        if ($upper === 'P' || str_contains($upper, 'PEREMPUAN') || $upper === 'WANITA') {
            return 'P';
        }

        return null;
    }

    protected function normalizeStatusVaksin(mixed $val): ?string
    {
        $upper = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $val)));
        if ($upper === '') {
            return null;
        }
        if (str_contains($upper, 'TIDAK LAIK')) {
            return PelatukKomorbid::STATUS_TIDAK_LAIK;
        }
        if (str_contains($upper, 'TUNDA')) {
            return PelatukKomorbid::STATUS_TUNDA;
        }
        if (str_contains($upper, 'LAIK')) {
            return PelatukKomorbid::STATUS_LAIK;
        }
        if (str_contains($upper, 'MENUNGGU')) {
            return PelatukKomorbid::STATUS_MENUNGGU;
        }

        return $upper;
    }
}
