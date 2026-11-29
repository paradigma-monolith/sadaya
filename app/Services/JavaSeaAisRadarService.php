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
        'PTB' => ['code' => 'PTB', 'name' => 'Pelabuhan Patimban', 'lat' => -6.2258, 'lng' => 107.9056, 'is_wilker' => true],
        'IDM' => ['code' => 'IDM', 'name' => 'Pelabuhan Indramayu', 'lat' => -6.3035, 'lng' => 108.3695, 'is_wilker' => true],
        'CBN' => ['code' => 'CBN', 'name' => 'Pelabuhan Cirebon', 'lat' => -6.7175, 'lng' => 108.5735, 'is_wilker' => true],
        'PLR' => ['code' => 'PLR', 'name' => 'Pelabuhanratu', 'lat' => -6.9896, 'lng' => 106.5425, 'is_wilker' => true],
        'BLW' => ['code' => 'BLW', 'name' => 'Pelabuhan Belawan Medan', 'lat' => 3.7850, 'lng' => 98.6940, 'is_wilker' => false],
        'BTH' => ['code' => 'BTH', 'name' => 'Pelabuhan Batu Ampar Batam', 'lat' => 1.1630, 'lng' => 104.0040, 'is_wilker' => false],
        'PLM' => ['code' => 'PLM', 'name' => 'Pelabuhan Boom Baru Palembang', 'lat' => -2.9780, 'lng' => 104.7790, 'is_wilker' => false],
        'TJP' => ['code' => 'TJP', 'name' => 'Pelabuhan Tanjung Priok', 'lat' => -6.1015, 'lng' => 106.8825, 'is_wilker' => false],
        'TES' => ['code' => 'TES', 'name' => 'Pelabuhan Tanjung Emas Semarang', 'lat' => -6.9450, 'lng' => 110.4250, 'is_wilker' => false],
        'TPE' => ['code' => 'TPE', 'name' => 'Pelabuhan Tanjung Perak Surabaya', 'lat' => -7.1990, 'lng' => 112.7330, 'is_wilker' => false],
        'BNO' => ['code' => 'BNO', 'name' => 'Pelabuhan Benoa Bali', 'lat' => -8.7430, 'lng' => 115.2120, 'is_wilker' => false],
        'BPN' => ['code' => 'BPN', 'name' => 'Pelabuhan Semayang Balikpapan', 'lat' => -1.2740, 'lng' => 116.8080, 'is_wilker' => false],
        'MKS' => ['code' => 'MKS', 'name' => 'Pelabuhan Makassar', 'lat' => -5.1190, 'lng' => 119.4040, 'is_wilker' => false],
        'BIT' => ['code' => 'BIT', 'name' => 'Pelabuhan Bitung', 'lat' => 1.4420, 'lng' => 125.1930, 'is_wilker' => false],
        'KPG' => ['code' => 'KPG', 'name' => 'Pelabuhan Tenau Kupang', 'lat' => -10.1940, 'lng' => 123.5270, 'is_wilker' => false],
        'AMB' => ['code' => 'AMB', 'name' => 'Pelabuhan Ambon', 'lat' => -3.6940, 'lng' => 128.1760, 'is_wilker' => false],
        'SRG' => ['code' => 'SRG', 'name' => 'Pelabuhan Sorong', 'lat' => -0.8830, 'lng' => 131.2520, 'is_wilker' => false],
        'JYP' => ['code' => 'JYP', 'name' => 'Pelabuhan Jayapura', 'lat' => -2.5380, 'lng' => 140.7130, 'is_wilker' => false],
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
            $norm = $this->normalizeVesselIdentityName((string) ($av['name'] ?? ''));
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
        $stationaryGridCounts = [];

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

            $lat = (float) $lat;
            $lng = (float) $lng;
            if (! $this->isWithinIndonesianWaters($lat, $lng)) {
                continue;
            }

            $posUnix = (int) ($v['position_unix'] ?? $v['updated_unix'] ?? time());
            if ($posUnix < $cutoff) {
                continue;
            }

            $ageSeconds = max(0, time() - $posUnix);
            $speedKts = isset($v['speed_kts']) && is_numeric($v['speed_kts']) ? round((float) $v['speed_kts'], 1) : 0.0;
            $speedKmh = (int) round($speedKts * 1.852);
            $courseDeg = isset($v['course_deg']) && is_numeric($v['course_deg']) ? ((((int) round((float) $v['course_deg'])) % 360) + 360) % 360 : 0;

            // Cap moored/stationary ships per 1x1 deg grid cell so busy ports don't drown out underway vessels nationwide
            if ($speedKts < 0.6) {
                $cell = ((int) floor($lat)).':'.((int) floor($lng));
                $stationaryGridCounts[$cell] = ($stationaryGridCounts[$cell] ?? 0) + 1;
                if ($stationaryGridCounts[$cell] > 6) {
                    continue;
                }
            }

            $nearest = $this->findNearestPort($lat, $lng);
            $inWestJavaCorridor = ($lat >= -8.5 && $lat <= -5.4 && $lng >= 105.5 && $lng <= 109.2);

            $name = trim((string) ($v['name'] ?? ''));
            $imo = trim((string) ($v['imo'] ?? ''));
            $normalizedName = $this->normalizeVesselIdentityName($name);
            $matchedSadaya = ($imo !== '' && isset($knownShips['imo'][$imo]))
                || ($normalizedName !== '' && isset($knownShips['name'][$normalizedName]));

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
                'lat' => round($lat, 6),
                'lng' => round($lng, 6),
                'speed_kts' => $speedKts,
                'speed_kmh' => $speedKmh,
                'course_deg' => $courseDeg,
                'heading_deg' => isset($v['heading_deg']) && is_numeric($v['heading_deg']) ? (int) $v['heading_deg'] : $courseDeg,
                'nearest_port_code' => $nearest['code'],
                'nearest_port_name' => $nearest['name'],
                'nearest_distance_km' => $nearest['distance_km'],
                'in_west_java_corridor' => $inWestJavaCorridor,
                'zone_label' => $inWestJavaCorridor ? 'Koridor Jabar' : 'Perairan Nusantara',
                'inspected_in_sadaya' => $matchedSadaya,
                'seen_ago_min' => (int) floor($ageSeconds / 60),
                'updated_unix' => $posUnix,
            ];
        }

        usort($list, function (array $a, array $b): int {
            if ($a['in_west_java_corridor'] !== $b['in_west_java_corridor']) {
                return $a['in_west_java_corridor'] ? -1 : 1;
            }
            $aUnderway = ($a['speed_kts'] ?? 0) >= 0.6;
            $bUnderway = ($b['speed_kts'] ?? 0) >= 0.6;
            if ($aUnderway !== $bUnderway) {
                return $aUnderway ? -1 : 1;
            }

            return $a['nearest_distance_km'] <=> $b['nearest_distance_km'];
        });

        return array_slice($list, 0, 220);
    }

    protected function isWithinIndonesianWaters(float $lat, float $lng): bool
    {
        if (abs($lat) < 0.0001 && abs($lng) < 0.0001) {
            return false;
        }
        if ($lat < -11.20 || $lat > 6.20 || $lng < 94.80 || $lng > 141.02) {
            return false;
        }
        // Exclude Singapore harbor & straits enclave
        if ($lat >= 1.23 && $lat <= 1.48 && $lng >= 103.58 && $lng <= 104.10) {
            return false;
        }
        // Exclude Peninsular Malaysia
        if (($lat >= 1.35 && $lat <= 6.30 && $lng >= 100.0 && $lng <= 104.40) || ($lat >= 4.40 && $lat <= 6.30 && $lng >= 99.50 && $lng <= 100.0)) {
            return false;
        }
        // Exclude Sarawak / Brunei / Sabah
        if (($lat >= 1.45 && $lng >= 110.10 && $lng <= 114.95 && ($lng < 114.20 || $lat >= 3.20)) || ($lat >= 4.25 && $lng >= 114.95 && $lng <= 119.50)) {
            return false;
        }
        // Exclude Southern Philippines (keeps Pulau Miangas)
        if ($lat >= 4.65 && $lng >= 119.20 && $lng <= 126.30) {
            return false;
        }
        // Exclude Timor-Leste
        if ($lat >= -9.50 && $lat <= -8.10 && $lng >= 125.05 && $lng <= 127.35) {
            return false;
        }

        return true;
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
                $name = $this->normalizeVesselIdentityName((string) ($row->nama_kapal ?? ''));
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
                $normName = $this->normalizeVesselIdentityName($name);
                if ($normName === '' || isset($seenNames[$normName])) {
                    continue;
                }
                $seenNames[$normName] = true;

                $portCode = $this->resolvePortCode((string) ($row->pelabuhan ?? ''));
                $slotIdx = $portCounters[$portCode] ?? 0;
                if ($slotIdx >= 2) {
                    continue;
                }
                $portMeta = self::PORTS[$portCode] ?? self::PORTS['CBN'];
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
                    'lat' => round($lat, 6),
                    'lng' => round($lng, 6),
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

                if (count($vessels) >= 8) {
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

        // Strictly placed in verified open offshore roadstead water (never on inland addresses)
        return match ($portCode) {
            'PTB' => [
                -6.2020 + ($ring * 0.0085),
                107.9080 + (($slot - 1.5) * 0.0090),
            ],
            'IDM' => [
                -6.2760 + ($ring * 0.0085),
                108.3880 + (($slot - 1.5) * 0.0090),
            ],
            'PLR' => [
                -6.9965 - ($ring * 0.0075),
                106.5250 - ($slot * 0.0080),
            ],
            default => [
                -6.7120 + (($slot - 1.5) * 0.0075),
                108.5960 + ($ring * 0.0095),
            ],
        };
    }

    /**
     * Normalize ship identity across AIS telemetry and Sadaya forms (strip prefixes like MV, TB, KM, SPB, SPOB).
     */
    protected function normalizeVesselIdentityName(string $name): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9\s]/', ' ', trim($name)));
        $clean = preg_replace('/\b(MV|MT|TB|KM|KMP|SPOB|SPB|TK|BG|KN)\b\s*/i', '', $clean);
        return trim((string) preg_replace('/\s+/', ' ', (string) $clean));
    }

    /**
     * Project a spherical coordinate forward along bearingDeg for distanceKm.
     */
    protected function projectForwardCoordinate(float $lat, float $lng, float $bearingDeg, float $distanceKm): array
    {
        $earthRadius = 6371.0;
        $lat1 = deg2rad($lat);
        $lng1 = deg2rad($lng);
        $brng = deg2rad($bearingDeg);
        $d = $distanceKm / $earthRadius;

        $lat2 = asin(sin($lat1) * cos($d) + cos($lat1) * sin($d) * cos($brng));
        $lng2 = $lng1 + atan2(
            sin($brng) * sin($d) * cos($lat1),
            cos($d) - sin($lat1) * sin($lat2)
        );

        return [rad2deg($lat2), rad2deg($lng2)];
    }
}
