<?php

namespace App\Console\Commands;

use App\Services\SimplyDataMigrationService;
use Illuminate\Console\Command;

class SimplySyncTravelConsentPhotos extends Command
{
    protected $signature = 'simply:sync-travel-consent-photos {--source= : Path root folder Simply (opsional)}';

    protected $description = 'Sinkronkan file foto geotagging Travel Consent dari Simply ke storage publik Sadaya dan normalisasi URL metadata';

    public function handle(SimplyDataMigrationService $service): int
    {
        $sourceRoot = $this->option('source');
        $stats = $service->syncTravelConsentGeotaggingPhotos(is_string($sourceRoot) && $sourceRoot !== '' ? $sourceRoot : null);

        $this->info('Sinkronisasi foto geotagging Travel Consent selesai.');
        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Disalin dari referensi DB', $stats['synced_from_records']],
                ['Sudah ada di storage', $stats['already_present']],
                ['Referensi DB tidak ditemukan', $stats['missing']],
                ['Disalin dari scan direktori Simply', $stats['copied_from_scan']],
                ['URL dokumentasi pesawat dinormalisasi', $stats['aircraft_urls_normalized']],
            ]
        );

        return self::SUCCESS;
    }
}
