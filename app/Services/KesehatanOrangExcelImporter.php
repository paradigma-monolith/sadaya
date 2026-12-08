<?php

namespace App\Services;

use App\Models\KesehatanOrangRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use XMLReader;
use ZipArchive;

class KesehatanOrangExcelImporter
{
    private const MONTH_MAP = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
        'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'agustuts' => 8,
        'september' => 9, 'oktober' => 10, 'okttober' => 10, 'november' => 11, 'desember' => 12,
    ];

    /**
     * Import all matching sheets from a complete PELATUK workbook.
     *
     * @return array<string, array{imported: int, skipped: int}>
     */
    public function importWorkbook(string $filePath, ?int $userId = null, bool $fresh = false): array
    {
        $results = [];

        DB::transaction(function () use ($filePath, $userId, $fresh, &$results) {
            foreach (array_keys(KesehatanOrangRecord::CATEGORY_CONFIGS) as $kategori) {
                if ($fresh) {
                    KesehatanOrangRecord::withTrashed()->where('kategori', $kategori)->forceDelete();
                }
                $results[$kategori] = $this->import($filePath, $kategori, null, $userId);
            }
        });

        return $results;
    }

    /**
     * Import rows from an uploaded Excel (.xlsx/.xls) file for a target kategori.
     * Uses a low-memory ZipArchive+XMLReader streaming path for .xlsx workbooks.
     *
     * @return array{imported: int, skipped: int}
     */
    public function import(string $filePath, string $kategori, ?string $defaultWilker = null, ?int $userId = null): array
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $isXlsx = $this->isXlsxZip($filePath);

        if ($isXlsx) {
            [$sheetRows, $hyperlinksByRow] = $this->streamXlsxSheetRows($filePath, $kategori);
        } else {
            [$sheetRows, $hyperlinksByRow] = $this->readLegacySpreadsheetRows($filePath, $kategori);
        }

        [$headerRow, $colMap] = $this->detectHeaderColumnsFromRows($sheetRows, 10);
        if ($headerRow === null || ! isset($colMap['nama'])) {
            throw new \RuntimeException('Struktur header kolom Excel (minimal kolom "Nama") tidak ditemukan pada sheet.');
        }

        $activeWilker = $defaultWilker ?: 'Kantor Induk Bandung';
        $activeMonth = null;
        $imported = 0;
        $skipped = 0;
        $batch = [];
        $now = now()->toDateTimeString();
        $datePrefix = $cfg['prefix'].'-'.now()->format('Ymd').'-';
        $seq = 1;
        $existingRegSet = array_flip(
            KesehatanOrangRecord::withTrashed()
                ->where('registration_no', 'like', $datePrefix.'%')
                ->pluck('registration_no')
                ->all()
        );

        foreach ($sheetRows as $rNum => $rawRow) {
            if ($rNum <= $headerRow) {
                continue;
            }

            $nonEmpty = [];
            foreach ($rawRow as $cIdx => $val) {
                if ($val !== null && $val !== '') {
                    $nonEmpty[$cIdx] = $val;
                }
            }

            if (empty($nonEmpty)) {
                continue;
            }

            $namaCell = trim((string) ($rawRow[$colMap['nama']] ?? ''));
            if ($namaCell === '✓' || strcasecmp($namaCell, 'Nama') === 0) {
                continue;
            }

            // Detect Wilker / Month / NIHIL marker rows in column A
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

            if ($namaCell === '' || strtoupper($namaCell) === 'NIHIL' || strtoupper($namaCell) === '-') {
                $skipped++;
                continue;
            }

            $wilkerCell = isset($colMap['wilker']) ? trim((string) ($rawRow[$colMap['wilker']] ?? '')) : '';
            $wilker = $wilkerCell !== '' ? $this->normalizeWilkerName($wilkerCell) : $activeWilker;
            $tanggal = $this->parseDateValue($rawRow[$colMap['tanggal'] ?? -1] ?? null, $activeMonth);

            $isLegacyPelatuk = ! isset($colMap['wilker']);
            $vitalsAndClinical = $this->extractVitalsAndClinical($kategori, $rawRow, $colMap, $isLegacyPelatuk);

            $riskFlags = [];
            foreach ($cfg['fields']['risk_factors'] as $rfKey) {
                $colIdx = $colMap['fr.'.$rfKey] ?? null;
                $riskFlags[$rfKey] = $colIdx ? KesehatanOrangRecord::toBool($rawRow[$colIdx] ?? false) : false;
            }

            $jenisPasienVal = isset($colMap['jenis_pasien'])
                ? trim((string) ($rawRow[$colMap['jenis_pasien']] ?? ''))
                : null;
            $ruteVal = $vitalsAndClinical['penumpang_rute'];

            if ($jenisPasienVal === '' || $jenisPasienVal === null) {
                if ($ruteVal && $ruteVal !== '') {
                    $jenisPasienVal = 'Penumpang';
                } elseif (! empty($colMap['_jp_pegawai'])) {
                    $pegCell = trim((string) ($rawRow[$colMap['_jp_pegawai']] ?? ''));
                    if ($pegCell !== '' && $pegCell !== '-') {
                        $jenisPasienVal = KesehatanOrangRecord::toBool($pegCell) || $pegCell === '√'
                            ? 'Pegawai Bandara/Pelabuhan'
                            : $pegCell;
                    }
                } elseif (! empty($colMap['_jp_umum']) && trim((string) ($rawRow[$colMap['_jp_umum']] ?? '')) !== '') {
                    $jenisPasienVal = 'Umum';
                }
            }

            $sinkarkesUrl = $this->val($rawRow, $colMap, 'sinkarkes_url')
                ?? ($hyperlinksByRow[$rNum] ?? null);

            $rujukVal = $this->normalizeRujuk($rawRow[$colMap['rujuk'] ?? -1] ?? null);
            $keteranganVal = $this->val($rawRow, $colMap, 'keterangan');
            if ($rujukVal && str_contains(strtolower($rujukVal), 'rawat jalan klinik')) {
                $keteranganVal = trim(($keteranganVal ? $keteranganVal.' • ' : '').$rujukVal);
                $rujukVal = null;
            }

            do {
                $regNo = $datePrefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
                $seq++;
            } while (isset($existingRegSet[$regNo]));
            $existingRegSet[$regNo] = true;

            $batch[] = [
                'registration_no' => $regNo,
                'kategori' => $kategori,
                'wilker' => $wilker,
                'tanggal' => $tanggal,
                'nama_kapal' => $cfg['fields']['nama_kapal'] ? $this->cleanShipOrRole($this->val($rawRow, $colMap, 'nama_kapal')) : null,
                'nama' => $namaCell,
                'usia' => $this->cleanUsia($rawRow[$colMap['usia'] ?? -1] ?? null),
                'jenis_kelamin' => KesehatanOrangRecord::normalizeGender($this->val($rawRow, $colMap, 'jenis_kelamin')),
                'alamat' => $this->val($rawRow, $colMap, 'alamat'),
                'jenis_pasien' => $cfg['fields']['jenis_pasien'] ? ($jenisPasienVal ?: null) : null,
                'penumpang_rute' => $cfg['fields']['penumpang_rute'] ? ($ruteVal ?: null) : null,
                'maskapai' => $cfg['fields']['maskapai'] ? $vitalsAndClinical['maskapai'] : null,
                'sinkarkes_url' => $cfg['fields']['sinkarkes_url'] ? $sinkarkesUrl : null,
                'td' => $vitalsAndClinical['td'],
                'nadi' => $vitalsAndClinical['nadi'],
                'rr' => $vitalsAndClinical['rr'],
                'spo2' => $vitalsAndClinical['spo2'],
                'suhu' => $vitalsAndClinical['suhu'],
                'keluhan' => $vitalsAndClinical['keluhan'],
                'diagnosis' => $vitalsAndClinical['diagnosis'],
                'icd_10' => $this->val($rawRow, $colMap, 'icd_10'),
                'faktor_resiko' => json_encode($riskFlags),
                'terapi' => $vitalsAndClinical['terapi'],
                'edukasi' => ! empty($cfg['fields']['pengendalian']['edukasi']) && $this->boolVal($rawRow, $colMap, 'edukasi'),
                'vaksin_yf' => ! empty($cfg['fields']['pengendalian']['vaksin_yf']) && $this->boolVal($rawRow, $colMap, 'vaksin_yf'),
                'vaksin_mm' => ! empty($cfg['fields']['pengendalian']['vaksin_mm']) && $this->boolVal($rawRow, $colMap, 'vaksin_mm'),
                'rujuk' => ! empty($cfg['fields']['pengendalian']['rujuk']) ? $rujukVal : null,
                'sks' => ! empty($cfg['fields']['pengendalian']['sks']) && $this->boolVal($rawRow, $colMap, 'sks'),
                'sklt' => ! empty($cfg['fields']['pengendalian']['sklt']) && $this->boolVal($rawRow, $colMap, 'sklt'),
                'sktlt' => ! empty($cfg['fields']['pengendalian']['sktlt']) && $this->boolVal($rawRow, $colMap, 'sktlt'),
                'siaos' => ! empty($cfg['fields']['pengendalian']['siaos']) && $this->boolVal($rawRow, $colMap, 'siaos'),
                'ambulans' => ! empty($cfg['fields']['pengendalian']['ambulans']) && $this->boolVal($rawRow, $colMap, 'ambulans'),
                'keterangan' => $keteranganVal,
                'dokter' => $this->val($rawRow, $colMap, 'dokter'),
                'perawat' => $this->val($rawRow, $colMap, 'perawat'),
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $imported++;
            if (count($batch) >= 250) {
                KesehatanOrangRecord::insert($batch);
                $batch = [];
            }
        }

        if (! empty($batch)) {
            KesehatanOrangRecord::insert($batch);
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function isXlsxZip(string $filePath): bool
    {
        $fh = @fopen($filePath, 'rb');
        if (! $fh) {
            return false;
        }
        $sig = fread($fh, 4);
        fclose($fh);

        return $sig === "PK\x03\x04";
    }

    /**
     * Stream an .xlsx worksheet using ZipArchive + XMLReader so large sheets use minimal RAM.
     *
     * @return array{0: array<int, array<int, string>>, 1: array<int, string>}
     */
    private function streamXlsxSheetRows(string $filePath, string $kategori): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('Tidak dapat membuka arsip Excel (.xlsx).');
        }

        try {
            $wbXml = @simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
            $relsXml = @simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
            if (! $wbXml || ! $relsXml) {
                throw new \RuntimeException('Struktur workbook Excel tidak valid.');
            }

            $relTargets = [];
            foreach ($relsXml->Relationship as $rel) {
                $relTargets[(string) $rel['Id']] = ltrim((string) $rel['Target'], '/');
            }

            $sheetTarget = $this->findMatchingSheetTarget($wbXml, $relTargets, $kategori);
            if (! $sheetTarget) {
                throw new \RuntimeException("Sheet untuk kategori {$kategori} tidak ditemukan.");
            }

            $sharedStrings = $this->readSharedStrings($zip);
            $hyperlinks = $this->readSheetHyperlinks($zip, $sheetTarget);
            $rows = $this->readSheetRowsXml($zip, $sheetTarget, $sharedStrings);

            return [$rows, $hyperlinks];
        } finally {
            $zip->close();
        }
    }

    private function findMatchingSheetTarget(\SimpleXMLElement $wbXml, array $relTargets, string $kategori): ?string
    {
        $hints = match ($kategori) {
            KesehatanOrangRecord::KATEGORI_ABK => ['abk'],
            KesehatanOrangRecord::KATEGORI_BEROBAT_PENUMPANG => ['berobat penumpang'],
            KesehatanOrangRecord::KATEGORI_BEROBAT_NON_PENUMPANG => ['berobat non penump', 'berobat non penumpang'],
            KesehatanOrangRecord::KATEGORI_SKS_SKLT_SIAOS => ['sks sklt siaos', 'sklt', 'siaos'],
            default => [],
        };

        $fallbackTarget = null;
        foreach ($wbXml->sheets->sheet as $sh) {
            $name = (string) $sh['name'];
            $lower = strtolower($name);
            $attrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rid = (string) ($attrs['id'] ?? '');
            if ($rid === '' || ! isset($relTargets[$rid])) {
                continue;
            }
            $target = str_starts_with($relTargets[$rid], 'xl/') ? $relTargets[$rid] : 'xl/'.$relTargets[$rid];
            if ($lower === 'list menu') {
                continue;
            }
            $fallbackTarget ??= $target;
            foreach ($hints as $hint) {
                if (str_contains($lower, $hint)) {
                    return $target;
                }
            }
        }

        return $fallbackTarget;
    }

    private function readSharedStrings(ZipArchive $zip): array
    {
        $xmlContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlContent === false) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;
        $reader->xml($xmlContent);
        $inSi = false;
        $buffer = '';

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $inSi = true;
                $buffer = '';
            } elseif ($inSi && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                $buffer .= $reader->readString();
            } elseif ($inSi && $reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                $strings[] = $buffer;
                $inSi = false;
            }
        }
        $reader->close();

        return $strings;
    }

    private function readSheetHyperlinks(ZipArchive $zip, string $sheetTarget): array
    {
        $links = [];
        $sheetRelsPath = dirname($sheetTarget).'/_rels/'.basename($sheetTarget).'.rels';
        $relsStr = $zip->getFromName($sheetRelsPath);
        if ($relsStr === false) {
            return $links;
        }
        $wsRelsXml = @simplexml_load_string($relsStr);
        $wsXml = @simplexml_load_string((string) $zip->getFromName($sheetTarget));
        if (! $wsXml || ! $wsRelsXml || ! isset($wsXml->hyperlinks)) {
            return $links;
        }

        $urlMap = [];
        foreach ($wsRelsXml->Relationship as $rel) {
            $urlMap[(string) $rel['Id']] = (string) $rel['Target'];
        }

        foreach ($wsXml->hyperlinks->hyperlink as $hl) {
            $ref = (string) $hl['ref'];
            $attrs = $hl->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rid = (string) ($attrs['id'] ?? '');
            if ($rid !== '' && isset($urlMap[$rid]) && preg_match('/(\d+)$/', $ref, $m)) {
                $links[(int) $m[1]] = $urlMap[$rid];
            }
        }

        return $links;
    }

    private function readSheetRowsXml(ZipArchive $zip, string $sheetTarget, array $sharedStrings): array
    {
        $xmlContent = $zip->getFromName($sheetTarget);
        if ($xmlContent === false) {
            return [];
        }

        $rows = [];
        $reader = new XMLReader;
        $reader->xml($xmlContent);
        $currentRowNum = null;
        $currentRow = [];

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                $currentRowNum = (int) $reader->getAttribute('r');
                $currentRow = [];
            } elseif ($currentRowNum !== null && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                $ref = (string) $reader->getAttribute('r');
                $type = (string) $reader->getAttribute('t');
                $colLetters = preg_replace('/\d+$/', '', $ref);
                $colIdx = Coordinate::columnIndexFromString($colLetters ?: 'A');
                $isEmpty = $reader->isEmptyElement;
                $rawVal = '';

                if (! $isEmpty) {
                    $cellDepth = $reader->depth;
                    while ($reader->read()) {
                        if ($reader->nodeType === XMLReader::ELEMENT && ($reader->localName === 'v' || $reader->localName === 't')) {
                            $rawVal .= $reader->readString();
                        } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'c' && $reader->depth === $cellDepth) {
                            break;
                        }
                    }
                }

                if ($type === 's' && $rawVal !== '') {
                    $val = $sharedStrings[(int) $rawVal] ?? '';
                } else {
                    $val = $rawVal;
                }
                $trimmed = trim($val);
                if ($trimmed !== '') {
                    $currentRow[$colIdx] = $trimmed;
                }
            } elseif ($currentRowNum !== null && $reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                if (! empty($currentRow)) {
                    $rows[$currentRowNum] = $currentRow;
                }
                $currentRowNum = null;
            }
        }
        $reader->close();

        return $rows;
    }

    /**
     * Fallback for .xls files via PhpSpreadsheet.
     */
    private function readLegacySpreadsheetRows(string $filePath, string $kategori): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $worksheet = $this->resolveWorksheet($spreadsheet, $kategori);

        $rows = [];
        $highestRow = $worksheet->getHighestRow();
        $maxCol = Coordinate::columnIndexFromString($worksheet->getHighestColumn());
        for ($r = 1; $r <= $highestRow; $r++) {
            $row = [];
            for ($c = 1; $c <= $maxCol; $c++) {
                $val = trim((string) ($worksheet->getCellByColumnAndRow($c, $r)->getValue() ?? ''));
                if ($val !== '') {
                    $row[$c] = $val;
                }
            }
            if (! empty($row)) {
                $rows[$r] = $row;
            }
        }

        return [$rows, []];
    }

    private function extractVitalsAndClinical(string $kategori, array $rawRow, array $colMap, bool $isLegacyPelatuk = false): array
    {
        $td = $this->cleanNumericText($this->val($rawRow, $colMap, 'td'));
        $nadi = $this->cleanNumericText($this->val($rawRow, $colMap, 'nadi'));
        $rr = $this->cleanNumericText($this->val($rawRow, $colMap, 'rr'));
        $spo2 = $this->normalizeSpo2($this->val($rawRow, $colMap, 'spo2'));
        $suhu = $this->cleanTemperature($this->val($rawRow, $colMap, 'suhu'));
        $rute = $this->val($rawRow, $colMap, 'penumpang_rute');
        $maskapai = $this->val($rawRow, $colMap, 'maskapai');
        $keluhan = $this->val($rawRow, $colMap, 'keluhan');
        $diagnosis = $this->val($rawRow, $colMap, 'diagnosis');
        $terapi = $this->val($rawRow, $colMap, 'terapi');

        if ($isLegacyPelatuk && $kategori === KesehatanOrangRecord::KATEGORI_SKS_SKLT_SIAOS && $maskapai === null) {
            // Legacy SKS SKLT SIAOS header shifted PENUMPANG RUTE to H while data stores route in G (col 7) & airline in H (col 8)
            $col7 = trim((string) ($rawRow[7] ?? ''));
            $col8 = trim((string) ($rawRow[8] ?? ''));
            if ($col7 !== '' && $col7 !== '-' && $col8 !== '' && $col8 !== '-') {
                $rute = $col7;
                $maskapai = $col8;
            }
        }

        if ($isLegacyPelatuk && $kategori === KesehatanOrangRecord::KATEGORI_BEROBAT_PENUMPANG) {
            $colF = $this->cleanTemperature($maskapai);
            $colG = $this->val($rawRow, $colMap, '_jp_pegawai') ?? $this->cleanNumericText($rawRow[7] ?? null);
            if ($colF !== null && preg_match('/^(3[4-9]|4[0-2])([.,]\d+)?$/', $colF)) {
                $suhu = $colF;
                $maskapai = null;
                if ($colG && str_contains($colG, '/')) {
                    $td = $colG;
                    $nadi = $this->cleanNumericText($rawRow[8] ?? null);
                    $rr = $this->cleanNumericText($rawRow[9] ?? null);
                    $spo2 = $this->normalizeSpo2(isset($rawRow[10]) ? (string) $rawRow[10] : null);
                }
            }

            if ($rr !== null && preg_match('/[a-z]{3,}/i', $rr) && $keluhan === null) {
                $keluhan = $rr;
                $rr = null;
            }
            if ($spo2 !== null && preg_match('/[a-z]{3,}/i', $spo2) && $terapi === null) {
                $terapi = $spo2;
                $spo2 = null;
            }

            $icdRaw = $this->val($rawRow, $colMap, 'icd_10');
            if ($terapi === null && $icdRaw !== null && strlen($icdRaw) > 8 && ! preg_match('/^[A-Z]\d{2}/i', $icdRaw)) {
                $terapi = $icdRaw;
            }
        }

        if ($rr !== null && preg_match('/^0\.(9\d|8\d|10)$/', $rr) && $spo2 !== null && preg_match('/^3\d([.,]\d+)?$/', $spo2)) {
            $suhu = str_replace(',', '.', $spo2);
            $spo2 = $this->normalizeSpo2($rr);
            $rr = null;
        }

        return [
            'penumpang_rute' => $rute,
            'td' => $td,
            'nadi' => $nadi,
            'rr' => $rr,
            'spo2' => $spo2,
            'suhu' => $suhu,
            'maskapai' => $maskapai,
            'keluhan' => $keluhan,
            'diagnosis' => $diagnosis,
            'terapi' => $terapi,
        ];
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

        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            if (strtolower($sheet->getTitle()) !== 'list menu') {
                return $sheet;
            }
        }

        return $spreadsheet->getActiveSheet();
    }

    private function detectHeaderColumnsFromRows(array $rows, int $scanLimit): array
    {
        $colMap = [];
        $headerRow = null;

        foreach ($rows as $r => $cols) {
            if ($r > $scanLimit) {
                break;
            }
            $rowMatched = false;
            foreach ($cols as $c => $raw) {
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
        if ($v === '' || $v === '✓' || $v === '-') {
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
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }
        if (is_numeric($value)) {
            return (string) ((int) round((float) $value));
        }

        return trim((string) $value) ?: null;
    }

    private function cleanNumericText(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value) && str_ends_with($value, '.0')) {
            return substr($value, 0, -2);
        }

        return $value;
    }

    private function cleanTemperature(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return str_replace(',', '.', trim($value));
    }

    private function normalizeSpo2(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $clean = str_replace(',', '.', trim($value));
        if (is_numeric($clean)) {
            $num = (float) $clean;
            if ($num > 0 && $num <= 1.0) {
                return (string) round($num * 100);
            }
            if (str_ends_with($clean, '.0')) {
                return substr($clean, 0, -2);
            }
        }

        return $clean;
    }

    private function cleanShipOrRole(?string $value): ?string
    {
        return $value === '-' ? null : $value;
    }
}
