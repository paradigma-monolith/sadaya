<?php

namespace App\Console\Commands;

use App\Services\JavaSeaAisRadarService;
use Illuminate\Console\Command;

class AisCollectJavaSea extends Command
{
    protected $signature = 'ais:collect-java-sea {--duration=26 : Durasi tangkapan WebSocket AISStream dalam detik}';

    protected $description = 'Kumpulkan data kapal laut AIS real-time koridor Selat Sunda & Laut Jawa dari AISStream ke cache lokal Sadaya';

    public function handle(JavaSeaAisRadarService $service): int
    {
        if (trim((string) config('services.aisstream.key', '')) === '') {
            $this->warn('AISSTREAM_API_KEY belum dikonfigurasi; dilewati.');
            return self::SUCCESS;
        }

        $result = $service->collectSnapshot((int) $this->option('duration'));
        if (! empty($result['ok'])) {
            $this->info("AISStream sinkron: {$result['messages']} pesan, {$result['vessels']} kapal aktif tersimpan.");
            return self::SUCCESS;
        }

        $this->warn('AISStream koleksi selesai dengan catatan: '.($result['error'] ?? 'Tidak ada pesan'));
        return self::SUCCESS;
    }
}
