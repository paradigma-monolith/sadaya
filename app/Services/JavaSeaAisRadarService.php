<?php

namespace App\Services;

use App\Models\ShipHealthSurveillance;
use App\Models\ShipSanitationInspection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class JavaSeaAisRadarService
{
    public const SNAPSHOT_REL_PATH = 'ais_java_vessels.json';

    public const MAX_VESSEL_AGE_SECONDS = 1800; // 30 minutes rolling window

    private const PORTS = [
        'PTB' => ['code' => 'PTB', 'name' => 'Pelabuhan Patimban', 'lat' => -6.2415, 'lng' => 107.9048],
        'IDM' => ['code' => 'IDM', 'name' => 'Pelabuhan Indramayu', 'lat' => -6.3276, 'lng' => 108.3249],
        'CBN' => ['code' => 'CBN', 'name' => 'Pelabuhan Cirebon', 'lat' => -6.7320, 'lng' => 108.5523],
        'PLR' => ['code' => 'PLR', 'name' => 'Pelabuhanratu', 'lat' => -6.9875, 'lng' => 106.5514],
    ];

    /**
     * Collect live AIS messages from AISStream WebSocket using the Node collector script.
     */
    public function collectSnapshot(?int $durationSeconds = null): array
    {
        $apiKey = trim((string) config('services.aisstream.key', ''));
        if ($apiKey === '') {
            return ['ok' => false, 'messages' => 0, 'vessels' => 0, 'error' => 'AISSTREAM_API_KEY belum dikonfigurasi.'];
        }

        $duration = max(10, min(55, (int) ($durationSeconds ?? config('services.aisstream.duration', 28))));
        $scriptPath = base_path('scripts/aisstream-collect.mjs');
        $outPath = $this->snapshotPath();

        if (! is_file($scriptPath)) {
            return ['ok' => false, 'messages' => 0, 'vessels' => 0, 'error' => 'Script kolektor AIS tidak ditemukan.'];
        }

        $nodeBinary = env('NODE_BINARY', 'node');
        $process = new Process([
            $nodeBinary,
            $scriptPath,
            "--duration={$duration}",
            "--out={$outPath}",
        ], base_path(), [
            'AISSTREAM_API_KEY' => $apiKey,
        ]);
        $process->setTimeout($duration + 15);

        try {
            $process->run();
            $out = trim($process->getOutput());
            $decoded = json_decode($out, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            if (! $process->isSuccessful()) {
                Log::warning('AISStream collector gagal: '.$process->getErrorOutput());
            }
        } catch (\Throwable $e) {
            Log::warning('AISStream collector error: '.$e->getMessage());
        }

        return ['ok' => false, 'messages' => 0, 'vessels' => 0, 'error' => 'Gagal menjalankan kolektor AISStream.'];
    }

    /**
     * Return cached/collected AIS vessels for Sunda Strait & Java Sea, enriched for BKK Wilker.
     */
    public function getLiveVessels(bool $forceCollect = false): array
    {
        $apiKey = trim((string) config('services.aisstream.key', ''));
        if ($apiKey === '') {
            return $this->buildPayload([], false, 'AISSTREAM_API_KEY belum diatur di .env server.', 0);
        }

        $snapshotPath = $this->snapshotPath();
        if ($forceCollect && ! app()->runningUnitTests()) {
            $cooldownKey = 'java_sea_ais:manual_cooldown';
            if (! Cache::has($cooldownKey)) {
                Cache::put($cooldownKey, true, now()->addSeconds(45));
                $this->collectSnapshot(min(24, (int) config('services.aisstream.duration', 28)));
            }
        } elseif (! is_file($snapshotPath) && ! app()->runningUnitTests()) {
            $this->collectSnapshot(min(24, (int) config('services.aisstream.duration', 28)));
        }

        $raw = $this->readSnapshot($snapshotPath);
        $rawVessels = is_array($raw['vessels'] ?? null) ? $raw['vessels'] : [];
        $collectedUnix = (int) ($raw['collected_unix'] ?? 0);
        $error = ! empty($raw['error']) ? (string) $raw['error'] : null;

        $aisVessels = $this->enrichVessels($rawVessels);
        $existingNames = [];
        foreach ($aisVessels as $av) {
            $norm = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($av['name'] ?? ''))));
            if ($norm !== '') {
                $existingNames[$norm] = true;
            }
        }
        $portVessels = $this->loadRecentTangkapPortVessels($existingNames);
        $merged = array_merge($aisVessels, $portVessels);

        return $this->buildPayload($merged, true, $error, $collectedUnix);
    }

    public function snapshotPath(): string
    {
        return storage_path('app/'.self::SNAPSHOT_REL_PATH);
    }

    protected function readSnapshot(string $path): array
    {
        if (! is_file($path)) {
            return ['vessels' => [], 'collected_unix' => 0];
        }
        $decoded = json_decode((string) @file_get_contents($path), true);
        return is_array($decoded) ? $decoded : ['vessels' => [], 'collected_unix' => 0];
    }

    protected function enrichVessels(array $rawVessels): array
    {
        $knownShips = $this->loadKnownSadayaVessels();
        $cutoff = time() - self::MAX_VESSEL_AGE_SECONDS;
        $list = [];

        foreach ($rawVessels as $v) {
            if (! is_array($v)) {
                continue;
            }
            $lat = $v['lat'] ?? null;
            $lng = $v['lng'] ?? null;
            $mmsi = trim((string) ($v['mmsi'] ?? ''));
            if ($mmsi === '' || ! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $updatedUnix = (int) ($v['updated_unix'] ?? time());
            if ($updatedUnix < $cutoff) {
                continue;
            }

            $lat = (float) $lat;
            $lng = (float) $lng;
            $nearest = $this->findNearestPort($lat, $lng);

            $inWestJavaCorridor = ($lat >= -8.5 && $lat <= -5.4 && $lng >= 105.5 && $lng <= 109.2);
            $speedKts = isset($v['speed_kts']) && is_numeric($v['speed_kts']) ? round((float) $v['speed_kts'], 1) : 0.0;
            $speedKmh = (int) round($speedKts * 1.852);
            $courseDeg = isset($v['course_deg']) && is_numeric($v['course_deg']) ? (((int) round((float) $v['course_deg'])) % 360) : 0;

            $name = trim((string) ($v['name'] ?? ''));
            $imo = trim((string) ($v['imo'] ?? ''));
            $normalizedName = strtoupper(preg_replace('/\s+/', ' ', $name));
            $matchedSadaya = ($imo !== '' && isset($knownShips['imo'][$imo]))
                || ($normalizedName !== '' && isset($knownShips['name'][$normalizedName]));

            $ageSeconds = max(0, time() - $updatedUnix);

            $list[] = [
                'mmsi' => $mmsi,
                'imo' => $imo !== '' ? $imo : null,
                'name' => $name !== '' ? $name : "Kapal {$mmsi}",
                'source_type' => 'ais_live',
                'source_label' => 'AIS Live',
                'risk_level' => 'normal',
                'callsign' => ! empty($v['callsign']) ? trim((string) $v['callsign']) : null,
                'destination' => ! empty($v['destination']) ? trim((string) $v['destination']) : null,
                'vessel_type' => $this->resolveShipTypeLabel(isset($v['ship_type_code']) ? (int) $v['ship_type_code'] : null),
                'lat' => round($lat, 5),
                'lng' => round($lng, 5),
                'speed_kts' => $speedKts,
                'speed_kmh' => $speedKmh,
                'course_deg' => $courseDeg,
                'heading_deg' => isset($v['heading_deg']) && is_numeric($v['heading_deg']) ? (int) $v['heading_deg'] : $courseDeg,
                'nearest_port_code' => $nearest['code'],
                'nearest_port_name' => $nearest['name'],
                'nearest_distance_km' => $nearest['distance_km'],
                'in_west_java_corridor' => $inWestJavaCorridor,
                'zone_label' => $inWestJavaCorridor ? 'Koridor Jabar' : 'Laut Jawa / Sunda',
                'inspected_in_sadaya' => $matchedSadaya,
                'seen_ago_min' => (int) floor($ageSeconds / 60),
                'updated_unix' => $updatedUnix,
            ];
        }

        usort($list, function (array $a, array $b): int {
            if ($a['in_west_java_corridor'] !== $b['in_west_java_corridor']) {
                return $a['in_west_java_corridor'] ? -1 : 1;
            }
            return $a['nearest_distance_km'] <=> $b['nearest_distance_km'];
        });

        return $list;
    }

    protected function resolveShipTypeLabel(?int $code): string
    {
        if ($code === null || $code <= 0) {
            return 'Kapal AIS';
        }
        if ($code >= 80 && $code <= 89) {
            return 'Tanker';
        }
        if ($code >= 70 && $code <= 79) {
            return 'Kargo';
        }
        if ($code >= 60 && $code <= 69) {
            return 'Penumpang';
        }
        if ($code >= 50 && $code <= 59) {
            return 'Tunda / Layanan Pelabuhan';
        }
        if ($code === 30) {
            return 'Kapal Ikan';
        }
        if ($code >= 40 && $code <= 49) {
            return 'Kapal Cepat';
        }
        return 'Kapal Niaga / Lainnya';
    }

    protected function findNearestPort(float $lat, float $lng): array
    {
        $best = null;
        foreach (self::PORTS as $port) {
            $dLat = deg2rad($port['lat'] - $lat);
            $dLng = deg2rad($port['lng'] - $lng);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($port['lat'])) * sin($dLng / 2) ** 2;
            $distKm = 2 * 6371.0 * asin(min(1.0, sqrt($a)));
            if ($best === null || $distKm < $best['distance_km']) {
                $best = [
                    'code' => $port['code'],
                    'name' => $port['name'],
                    'distance_km' => (int) round($distKm),
                ];
            }
        }
        return $best;
    }

    protected function loadKnownSadayaVessels(): array
    {
        $known = ['imo' => [], 'name' => []];
        try {
            if (! Schema::hasTable('ship_sanitation_inspections')) {
                return $known;
            }
            $rows = ShipSanitationInspection::query()
                ->select(['imo_no', 'nama_kapal'])
                ->get();
            foreach ($rows as $row) {
                $imo = preg_replace('/[^0-9]/', '', (string) ($row->imo_no ?? ''));
                if ($imo !== '') {
                    $known['imo'][$imo] = true;
                }
                $name = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($row->nama_kapal ?? ''))));
                if ($name !== '') {
                    $known['name'][$name] = true;
                }
            }
        } catch (\Throwable $e) {
            // ignore DB failure in stateless contexts
        }
        return $known;
    }

    protected function buildPayload(array $vessels, bool $configured, ?string $error, int $collectedUnix): array
    {
        $corridorCount = count(array_filter($vessels, fn (array $v) => ! empty($v['in_west_java_corridor'])));
        $aisLiveCount = count(array_filter($vessels, fn (array $v) => ($v['source_type'] ?? 'ais_live') === 'ais_live'));
        $portMdhCount = count(array_filter($vessels, fn (array $v) => ($v['source_type'] ?? '') === 'tangkap_mdh'));
        $highRiskCount = count(array_filter($vessels, fn (array $v) => in_array(strtolower((string) ($v['risk_level'] ?? '')), ['merah', 'kuning', 'high'], true)));

        return [
            'vessels' => $vessels,
            'stats' => [
                'total' => count($vessels),
                'ais_live' => $aisLiveCount,
                'port_mdh' => $portMdhCount,
                'west_java_corridor' => $corridorCount,
                'java_sea' => max(0, count($vessels) - $corridorCount),
                'high_risk' => $highRiskCount,
            ],
            'provider' => 'AISStream',
            'configured' => $configured,
            'error' => $error,
            'fetched_at' => $collectedUnix > 0
                ? Carbon::createFromTimestamp($collectedUnix, 'Asia/Jakarta')->format('H:i:s').' WIB'
                : null,
        ];
    }

    /**
     * Load recent TANGKAP port arrival declarations placed at offshore anchorage zones around Wilker ports.
     */
    protected function loadRecentTangkapPortVessels(array $existingNames): array
    {
        try {
            if (! Schema::hasTable('ship_health_surveillances')) {
                return [];
            }

            $rows = ShipHealthSurveillance::query()
                ->select([
                    'id',
                    'registration_no',
                    'nama_kapal',
                    'datang_dari',
                    'origin_country',
                    'pelabuhan',
                    'gross_tonnage',
                    'jml_crew',
                    'kategori',
                    'kresiko',
                    'status_verifikasi',
                    'tanggal_kedatangan',
                    'created_at',
                ])
                ->orderByDesc('tanggal_kedatangan')
                ->orderByDesc('id')
                ->limit(40)
                ->get();

            $seenNames = $existingNames;
            $portCounters = [];
            $vessels = [];

            foreach ($rows as $row) {
                $name = trim((string) ($row->nama_kapal ?? ''));
                if ($name === '') {
                    continue;
                }
                $normName = strtoupper(preg_replace('/\s+/', ' ', $name));
                if (isset($seenNames[$normName])) {
                    continue;
                }
                $seenNames[$normName] = true;

                $portCode = $this->resolvePortCode((string) ($row->pelabuhan ?? ''));
                $portMeta = self::PORTS[$portCode] ?? self::PORTS['CBN'];
                $slotIdx = $portCounters[$portCode] ?? 0;
                $portCounters[$portCode] = $slotIdx + 1;
                [$lat, $lng] = $this->anchorageCoordinates($portCode, $slotIdx);

                $riskRaw = strtolower(trim((string) ($row->kresiko ?? 'hijau')));
                $riskLevel = str_contains($riskRaw, 'merah')
                    ? 'merah'
                    : (str_contains($riskRaw, 'kuning') ? 'kuning' : 'hijau');

                $arrivalDate = $row->tanggal_kedatangan
                    ? Carbon::parse($row->tanggal_kedatangan)->format('d M Y')
                    : ($row->created_at ? Carbon::parse($row->created_at)->format('d M Y') : null);

                $vessels[] = [
                    'mmsi' => 'MDH-'.$row->id,
                    'imo' => null,
                    'name' => $name,
                    'source_type' => 'tangkap_mdh',
                    'source_label' => 'MDH Pelabuhan',
                    'registration_no' => $row->registration_no,
                    'surveillance_id' => $row->id,
                    'origin' => trim((string) ($row->datang_dari ?: $row->origin_country ?: '-')),
                    'callsign' => null,
                    'destination' => $portMeta['name'],
                    'vessel_type' => ucfirst(strtolower(trim((string) ($row->kategori ?: 'Kapal Niaga')))),
                    'gross_tonnage' => (int) ($row->gross_tonnage ?? 0),
                    'crew_count' => (int) ($row->jml_crew ?? 0),
                    'risk_level' => $riskLevel,
                    'verification_status' => $row->status_verifikasi ?: 'pending',
                    'arrival_date' => $arrivalDate,
                    'lat' => round($lat, 5),
                    'lng' => round($lng, 5),
                    'speed_kts' => 0.0,
                    'speed_kmh' => 0,
                    'course_deg' => 0,
                    'heading_deg' => 0,
                    'nearest_port_code' => $portCode,
                    'nearest_port_name' => $portMeta['name'],
                    'nearest_distance_km' => 3,
                    'in_west_java_corridor' => true,
                    'zone_label' => 'Pelabuhan '.$portCode,
                    'inspected_in_sadaya' => true,
                    'seen_ago_min' => 0,
                    'updated_unix' => $row->created_at ? Carbon::parse($row->created_at)->timestamp : time(),
                ];

                if (count($vessels) >= 16) {
                    break;
                }
            }

            return $vessels;
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function resolvePortCode(string $pelabuhan): string
    {
        $hay = strtolower($pelabuhan);
        if (str_contains($hay, 'patimban') || str_contains($hay, 'subang')) {
            return 'PTB';
        }
        if (str_contains($hay, 'indramayu')) {
            return 'IDM';
        }
        if (str_contains($hay, 'pelabuhanratu') || str_contains($hay, 'pelabuharatu') || str_contains($hay, 'sukabumi')) {
            return 'PLR';
        }
        return 'CBN';
    }

    protected function anchorageCoordinates(string $portCode, int $idx): array
    {
        $ring = intdiv($idx, 4);
        $slot = $idx % 4;
        $base = self::PORTS[$portCode] ?? self::PORTS['CBN'];

        return match ($portCode) {
            'PTB' => [
                $base['lat'] + 0.022 + ($ring * 0.010),
                $base['lng'] + (($slot - 1.5) * 0.012),
            ],
            'IDM' => [
                $base['lat'] + 0.022 + ($ring * 0.010),
                $base['lng'] + 0.012 + (($slot - 1.5) * 0.012),
            ],
            'PLR' => [
                $base['lat'] - 0.012 - ($ring * 0.008),
                $base['lng'] - 0.024 - ($slot * 0.010),
            ],
            default => [
                $base['lat'] + (($slot - 1.5) * 0.010),
                $base['lng'] + 0.024 + ($ring * 0.010),
            ],
        };
    }
}
