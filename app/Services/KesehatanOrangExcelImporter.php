<?php

namespace App\Services;

use App\Models\KesehatanOrangRecord;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class KesehatanOrangExcelImporter
{
    private const MONTH_MAP = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
        'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'agustuts' => 8,
        'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    /**
     * Import rows from an uploaded Excel (.xlsx/.xls) file for a target kategori.
     * Supports both SADAYA exports and legacy PELATUK.xlsx sheets (with section Wilker & Month markers).
     *
     * @return array{imported: int, skipped: int}
     */
    public function import(string $filePath, string $kategori, ?string $defaultWilker = null, ?int $userId = null): array
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);

        $worksheet = $this->resolveWorksheet($spreadsheet, $kategori);
        $highestRow = $worksheet->getHighestRow();
        $maxCol = Coordinate::columnIndexFromString($worksheet->getHighestColumn());

        [$headerRow, $colMap] = $this->detectHeaderColumns($worksheet, min(10, $highestRow), $maxCol);
        if ($headerRow === null || ! isset($colMap['nama'])) {
            throw new \RuntimeException('Struktur header kolom Excel (minimal kolom "Nama") tidak ditemukan pada sheet.');
        }

        $activeWilker = $defaultWilker ?: 'Kantor Induk Bandung';
        $activeMonth = null;
        $imported = 0;
        $skipped = 0;

        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $rawRow = [];
            $nonEmpty = [];
            for ($c = 1; $c <= $maxCol; $c++) {
                $val = $worksheet->getCellByColumnAndRow($c, $r)->getValue();
                $strVal = is_string($val) ? trim($val) : $val;
                $rawRow[$c] = $strVal;
                if ($strVal !== null && $strVal !== '') {
                    $nonEmpty[$c] = $strVal;
                }
            }

            if (empty($nonEmpty)) {
                continue;
            }

            // Skip checkmark template rows ("✓" in header check row)
            if (($nonEmpty[$colMap['nama']] ?? null) === '✓') {
                continue;
            }

            // Detect Wilker / Month section rows in column A (single populated cell like CIREBON, BANDARA KERTAJATI, JANUARI, NIHIL)
            $firstColVal = trim((string) ($rawRow[1] ?? ''));
            if (count($nonEmpty) === 1 && isset($nonEmpty[1])) {
                $upper = strtoupper($firstColVal);
                $lower = strtolower($firstColVal);
                if ($upper === 'NIHIL' || $firstColVal === '') {
                    continue;
                }
                if (isset(self::MONTH_MAP[$lower])) {
                    $activeMonth = self::MONTH_MAP[$lower];
                    continue;
                }
                if (! is_numeric($firstColVal) && ! str_contains($firstColVal, '/')) {
                    $activeWilker = $this->normalizeWilkerName($firstColVal);
                    continue;
                }
            }

            $nama = trim((string) ($rawRow[$colMap['nama']] ?? ''));
            if ($nama === '' || strtoupper($nama) === 'NIHIL') {
                $skipped++;
                continue;
            }

            $wilkerCell = isset($colMap['wilker']) ? trim((string) ($rawRow[$colMap['wilker']] ?? '')) : '';
            $wilker = $wilkerCell !== '' ? $this->normalizeWilkerName($wilkerCell) : $activeWilker;

            $tanggal = $this->parseDateValue($rawRow[$colMap['tanggal'] ?? -1] ?? null, $activeMonth);

            $riskFlags = [];
            foreach ($cfg['fields']['risk_factors'] as $rfKey) {
                $colIdx = $colMap['fr.'.$rfKey] ?? null;
                $riskFlags[$rfKey] = $colIdx ? KesehatanOrangRecord::toBool($rawRow[$colIdx] ?? false) : false;
            }

            $jenisPasienVal = isset($colMap['jenis_pasien'])
                ? trim((string) ($rawRow[$colMap['jenis_pasien']] ?? ''))
                : null;
            $ruteVal = isset($colMap['penumpang_rute'])
                ? trim((string) ($rawRow[$colMap['penumpang_rute']] ?? ''))
                : null;

            // Infer jenis_pasien if legacy sheet fills PENUMPANG RUTE / PEGAWAI / UMUM checkmark columns
            if ($jenisPasienVal === '' || $jenisPasienVal === null) {
                if ($ruteVal && $ruteVal !== '') {
                    $jenisPasienVal = 'Penumpang';
                } elseif (! empty($colMap['_jp_pegawai']) && trim((string) ($rawRow[$colMap['_jp_pegawai']] ?? '')) !== '') {
                    $jenisPasienVal = 'Pegawai Bandara/Pelabuhan';
                } elseif (! empty($colMap['_jp_umum']) && trim((string) ($rawRow[$colMap['_jp_umum']] ?? '')) !== '') {
                    $jenisPasienVal = 'Umum';
                }
            }

            KesehatanOrangRecord::create([
                'registration_no' => KesehatanOrangRecord::generateRegistrationNo($kategori),
                'kategori' => $kategori,
                'wilker' => $wilker,
                'tanggal' => $tanggal,
                'nama_kapal' => $this->val($rawRow, $colMap, 'nama_kapal'),
                'nama' => $nama,
                'usia' => $this->cleanUsia($rawRow[$colMap['usia'] ?? -1] ?? null),
                'jenis_kelamin' => KesehatanOrangRecord::normalizeGender($this->val($rawRow, $colMap, 'jenis_kelamin')),
                'alamat' => $this->val($rawRow, $colMap, 'alamat'),
                'jenis_pasien' => $jenisPasienVal ?: null,
                'penumpang_rute' => $ruteVal ?: null,
                'maskapai' => $this->val($rawRow, $colMap, 'maskapai'),
                'sinkarkes_url' => $this->val($rawRow, $colMap, 'sinkarkes_url'),
                'td' => $this->val($rawRow, $colMap, 'td'),
                'nadi' => $this->val($rawRow, $colMap, 'nadi'),
                'rr' => $this->val($rawRow, $colMap, 'rr'),
                'spo2' => $this->val($rawRow, $colMap, 'spo2'),
                'suhu' => $this->val($rawRow, $colMap, 'suhu'),
                'keluhan' => $this->val($rawRow, $colMap, 'keluhan'),
                'diagnosis' => $this->val($rawRow, $colMap, 'diagnosis'),
                'icd_10' => $this->val($rawRow, $colMap, 'icd_10'),
                'faktor_resiko' => $riskFlags,
                'terapi' => $this->val($rawRow, $colMap, 'terapi'),
                'edukasi' => $this->boolVal($rawRow, $colMap, 'edukasi'),
                'vaksin_yf' => $this->boolVal($rawRow, $colMap, 'vaksin_yf'),
                'vaksin_mm' => $this->boolVal($rawRow, $colMap, 'vaksin_mm'),
                'rujuk' => $this->normalizeRujuk($rawRow[$colMap['rujuk'] ?? -1] ?? null),
                'sks' => $this->boolVal($rawRow, $colMap, 'sks'),
                'sklt' => $this->boolVal($rawRow, $colMap, 'sklt'),
                'sktlt' => $this->boolVal($rawRow, $colMap, 'sktlt'),
                'siaos' => $this->boolVal($rawRow, $colMap, 'siaos'),
                'ambulans' => $this->boolVal($rawRow, $colMap, 'ambulans'),
                'keterangan' => $this->val($rawRow, $colMap, 'keterangan'),
                'dokter' => $this->val($rawRow, $colMap, 'dokter'),
                'perawat' => $this->val($rawRow, $colMap, 'perawat'),
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function resolveWorksheet($spreadsheet, string $kategori)
    {
        $hints = match ($kategori) {
            KesehatanOrangRecord::KATEGORI_ABK => ['abk'],
            KesehatanOrangRecord::KATEGORI_BEROBAT_PENUMPANG => ['berobat penumpang'],
            KesehatanOrangRecord::KATEGORI_BEROBAT_NON_PENUMPANG => ['berobat non penump', 'berobat non penumpang'],
            KesehatanOrangRecord::KATEGORI_SKS_SKLT_SIAOS => ['sks sklt siaos', 'sklt', 'siaos'],
            default => [],
        };

        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $lower = strtolower($sheet->getTitle());
            if ($lower === 'list menu') {
                continue;
            }
            foreach ($hints as $hint) {
                if (str_contains($lower, $hint)) {
                    return $sheet;
                }
            }
        }

        // Fall back to first non-"LIst menu" sheet
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            if (strtolower($sheet->getTitle()) !== 'list menu') {
                return $sheet;
            }
        }

        return $spreadsheet->getActiveSheet();
    }

    /**
     * Match normalized column labels across row headers (supports row 1/2/5 variants).
     */
    private function detectHeaderColumns($worksheet, int $scanRows, int $maxCol): array
    {
        $colMap = [];
        $headerRow = null;

        for ($r = 1; $r <= $scanRows; $r++) {
            $rowMatched = false;
            for ($c = 1; $c <= $maxCol; $c++) {
                $raw = trim((string) ($worksheet->getCellByColumnAndRow($c, $r)->getValue() ?? ''));
                if ($raw === '') {
                    continue;
                }
                $key = $this->mapHeaderLabel($raw);
                if ($key !== null && ! isset($colMap[$key])) {
                    $colMap[$key] = $c;
                    $rowMatched = true;
                }
            }
            if ($rowMatched && isset($colMap['nama'])) {
                $headerRow = $r;
            }
        }

        return [$headerRow, $colMap];
    }

    private function mapHeaderLabel(string $label): ?string
    {
        $norm = strtolower(preg_replace('/\s+/', ' ', trim($label)));

        return match (true) {
            str_contains($norm, 'wilker') => 'wilker',
            $norm === 'tanggal' => 'tanggal',
            $norm === 'nama kapal' => 'nama_kapal',
            $norm === 'nama' => 'nama',
            $norm === 'usia' => 'usia',
            $norm === 'jenis kelamin' => 'jenis_kelamin',
            $norm === 'alamat' => 'alamat',
            $norm === 'kategori pasien' => 'jenis_pasien',
            str_contains($norm, 'penumpang rute') => 'penumpang_rute',
            $norm === 'maskapai' => 'maskapai',
            str_contains($norm, 'pegawai (') => '_jp_pegawai',
            $norm === 'umum' => '_jp_umum',
            str_contains($norm, 'sinkarkes') => 'sinkarkes_url',
            $norm === 'td' => 'td',
            $norm === 'nadi' => 'nadi',
            $norm === 'rr' => 'rr',
            $norm === 'spo2' => 'spo2',
            $norm === 'suhu' => 'suhu',
            $norm === 'keluhan' => 'keluhan',
            $norm === 'diagnosis' => 'diagnosis',
            $norm === 'icd-10' || $norm === 'icd 10' => 'icd_10',
            str_contains($norm, 'suhu >') => 'fr.suhu_gt_37_5',
            str_contains($norm, '(+) covid') => 'fr.covid_pos',
            $norm === 'sakit non suhu' => 'fr.sakit_non_suhu',
            str_contains($norm, 'hamil <14') || str_contains($norm, 'hamil < 14') => 'fr.hamil_lt_14',
            str_contains($norm, 'hamil 14') => 'fr.hamil_14_32',
            str_contains($norm, 'hamil >32') || str_contains($norm, 'hamil > 32') => 'fr.hamil_gt_32',
            str_contains($norm, 'hb <') => 'fr.hb_lt_8_5',
            str_contains($norm, 'pml') => 'fr.pml_potensial_wabah',
            str_contains($norm, 'menigitis') || str_contains($norm, 'meningitis') => 'fr.belum_vaksin_meningitis',
            str_contains($norm, 'yellow fever') => 'fr.belum_vaksin_yellow_fever',
            str_contains($norm, 'icv palsu') => 'fr.icv_palsu_expired',
            str_contains($norm, '(+) hiv') => 'fr.hiv_pos',
            str_contains($norm, '(+) tb') => 'fr.tb_pos',
            str_contains($norm, 'terapi') => 'terapi',
            str_contains($norm, 'edukasi') => 'edukasi',
            $norm === 'vaksin yf' => 'vaksin_yf',
            $norm === 'vaksin mm' => 'vaksin_mm',
            $norm === 'rujuk' => 'rujuk',
            $norm === 'sks' => 'sks',
            $norm === 'sklt' => 'sklt',
            str_contains($norm, 'sktlt') || str_contains($norm, 'tolak berangkat') => 'sktlt',
            $norm === 'siaos' => 'siaos',
            $norm === 'ambulans' => 'ambulans',
            $norm === 'keterangan' => 'keterangan',
            $norm === 'dokter' => 'dokter',
            $norm === 'perawat' => 'perawat',
            default => null,
        };
    }

    private function normalizeWilkerName(string $raw): string
    {
        $u = strtoupper(trim($raw));

        return match (true) {
            str_contains($u, 'CIREBON') => 'Wilayah Kerja Cirebon',
            str_contains($u, 'INDRAMAYU') => 'Wilayah Kerja Indramayu',
            str_contains($u, 'KERTAJATI') => 'Wilayah Kerja Kertajati',
            str_contains($u, 'HUSEIN') || str_contains($u, 'HUSEN') => 'POS Bandara Husen Sastranegara',
            str_contains($u, 'PATIMBAN') => 'Wilayah Kerja Patimban',
            str_contains($u, 'PELABUHAN RATU') || str_contains($u, 'PELABUHARATU') || str_contains($u, 'PALABUHAN') => 'Wilayah Kerja Pelabuharatu',
            str_contains($u, 'BANDUNG') || str_contains($u, 'INDUK') => 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)',
            default => trim($raw),
        };
    }

    private function parseDateValue(mixed $value, ?int $fallbackMonth): string
    {
        if (is_numeric($value) && (float) $value > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable) {
            }
        }
        $str = trim((string) ($value ?? ''));
        if ($str !== '') {
            // Handle common Indonesian month names e.g. "14 Oktober 2026"
            $idMonths = [
                'januari' => 'January', 'februari' => 'February', 'maret' => 'March',
                'april' => 'April', 'mei' => 'May', 'juni' => 'June',
                'juli' => 'July', 'agustus' => 'August', 'september' => 'September',
                'oktober' => 'October', 'november' => 'November', 'desember' => 'December',
            ];
            $replaced = str_ireplace(array_keys($idMonths), array_values($idMonths), $str);
            foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd M Y', 'd F Y'] as $fmt) {
                try {
                    return Carbon::createFromFormat($fmt, $replaced)->format('Y-m-d');
                } catch (\Throwable) {
                }
            }
            try {
                return Carbon::parse($replaced)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        if ($fallbackMonth !== null) {
            return Carbon::create(now()->year, $fallbackMonth, 1)->format('Y-m-d');
        }

        return now()->format('Y-m-d');
    }

    private function val(array $row, array $colMap, string $key): ?string
    {
        if (! isset($colMap[$key])) {
            return null;
        }
        $v = trim((string) ($row[$colMap[$key]] ?? ''));
        if ($v === '' || $v === '✓') {
            return null;
        }

        return $v;
    }

    private function boolVal(array $row, array $colMap, string $key): bool
    {
        if (! isset($colMap[$key])) {
            return false;
        }

        return KesehatanOrangRecord::toBool($row[$colMap[$key]] ?? false);
    }

    private function normalizeRujuk(mixed $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        if ($v === '' || $v === '-') {
            return null;
        }
        if (in_array(strtolower($v), ['1', 'v', '✓', 'ya', 'yes', 'true'], true)) {
            return 'Dirujuk ke RS';
        }

        return $v;
    }

    private function cleanUsia(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (string) ((int) round((float) $value));
        }

        return trim((string) $value) ?: null;
    }
}
