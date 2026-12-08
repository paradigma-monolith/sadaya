<?php

namespace App\Console\Commands;

use App\Models\KesehatanOrangRecord;
use App\Services\KesehatanOrangExcelImporter;
use Illuminate\Console\Command;

class ImportPelatukCommand extends Command
{
    protected $signature = 'kesehatan-orang:import-pelatuk
                            {file : Path ke file PELATUK.xlsx}
                            {--fresh : Hapus data PELATUK sebelumnya sebelum impor}';

    protected $description = 'Impor data PELATUK (.xlsx) seluruh kategori Kesehatan Orang (ABK, Berobat Penumpang, Non Penumpang, SKS SKLT SIAOS).';

    public function handle(KesehatanOrangExcelImporter $importer): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $fresh = (bool) $this->option('fresh');
        $this->info('Memulai impor workbook PELATUK...');

        $results = $importer->importWorkbook($file, null, $fresh);

        $totalImported = 0;
        foreach ($results as $kategori => $stat) {
            $label = KesehatanOrangRecord::CATEGORY_CONFIGS[$kategori]['title'] ?? $kategori;
            $this->line(" - {$label}: {$stat['imported']} diimpor ({$stat['skipped']} dilewati)");
            $totalImported += $stat['imported'];
        }

        $this->info("Selesai! Total diimpor: {$totalImported} baris.");

        return self::SUCCESS;
    }
}
