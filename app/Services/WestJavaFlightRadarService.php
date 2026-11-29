<?php

namespace App\Services;

use App\Models\AircraftSanitationInspection;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WestJavaFlightRadarService
{
    public const CACHE_KEY = 'indonesia_flight_radar:v1';

    public const MIN_LAT = -11.20;

    public const MAX_LAT = 6.20;

    public const MIN_LNG = 94.80;

    public const MAX_LNG = 141.05;

    /**
     * 8 overlapping 250-NM ADS-B sectors covering the entire Indonesian archipelago (Sabang to Merauke).
     */
    private const INDONESIA_SECTORS = [
        ['lat' => 3.55, 'lng' => 98.65, 'dist' => 250],   // Aceh & Sumatera Utara
        ['lat' => 0.50, 'lng' => 102.20, 'dist' => 250],  // Riau, Kepri, Sumbar, Jambi
        ['lat' => -5.40, 'lng' => 106.50, 'dist' => 250], // Sumsel, Lampung, Banten, DKI, Jabar
        ['lat' => -7.60, 'lng' => 113.20, 'dist' => 250], // Jateng, DIY, Jatim, Bali, NTB
        ['lat' => -0.80, 'lng' => 111.80, 'dist' => 250], // Kalimantan Barat & Tengah
        ['lat' => -2.80, 'lng' => 118.50, 'dist' => 250], // Kaltim, Kalsel, Kaltara, Sulsel, Sulteng
        ['lat' => -2.50, 'lng' => 125.80, 'dist' => 250], // Sulut, Maluku, NTT
        ['lat' => -4.20, 'lng' => 136.20, 'dist' => 250], // Papua & Papua Barat
    ];

    private const AIRPORTS = [
        'BDO' => [
            'code' => 'BDO',
            'name' => 'Bandara Husein Sastranegara',
            'lat' => -6.9006,
            'lng' => 107.5763,
            'is_wilker' => true,
        ],
        'KJT' => [
            'code' => 'KJT',
            'name' => 'BIJB Kertajati',
            'lat' => -6.6453,
            'lng' => 108.1575,
            'is_wilker' => true,
        ],
        'CGK' => ['code' => 'CGK', 'name' => 'Bandara Soekarno-Hatta', 'lat' => -6.1256, 'lng' => 106.6559, 'is_wilker' => false],
        'SUB' => ['code' => 'SUB', 'name' => 'Bandara Juanda Surabaya', 'lat' => -7.3798, 'lng' => 112.7869, 'is_wilker' => false],
        'DPS' => ['code' => 'DPS', 'name' => 'Bandara Ngurah Rai Bali', 'lat' => -8.7482, 'lng' => 115.1672, 'is_wilker' => false],
        'KNO' => ['code' => 'KNO', 'name' => 'Bandara Kualanamu Medan', 'lat' => 3.6422, 'lng' => 98.8853, 'is_wilker' => false],
        'BTH' => ['code' => 'BTH', 'name' => 'Bandara Hang Nadim Batam', 'lat' => 1.1210, 'lng' => 104.1187, 'is_wilker' => false],
        'PLM' => ['code' => 'PLM', 'name' => 'Bandara SMB II Palembang', 'lat' => -2.8982, 'lng' => 104.7013, 'is_wilker' => false],
        'PNK' => ['code' => 'PNK', 'name' => 'Bandara Supadio Pontianak', 'lat' => -0.1507, 'lng' => 109.4039, 'is_wilker' => false],
        'BPN' => ['code' => 'BPN', 'name' => 'Bandara Sepinggan Balikpapan', 'lat' => -1.2683, 'lng' => 116.8944, 'is_wilker' => false],
        'UPG' => ['code' => 'UPG', 'name' => 'Bandara Sultan Hasanuddin', 'lat' => -5.0616, 'lng' => 119.5540, 'is_wilker' => false],
        'MDC' => ['code' => 'MDC', 'name' => 'Bandara Sam Ratulangi Manado', 'lat' => 1.5493, 'lng' => 124.9260, 'is_wilker' => false],
        'KOE' => ['code' => 'KOE', 'name' => 'Bandara El Tari Kupang', 'lat' => -10.1772, 'lng' => 123.6711, 'is_wilker' => false],
        'AMQ' => ['code' => 'AMQ', 'name' => 'Bandara Pattimura Ambon', 'lat' => -3.7103, 'lng' => 128.0891, 'is_wilker' => false],
        'DJJ' => ['code' => 'DJJ', 'name' => 'Bandara Sentani Jayapura', 'lat' => -2.5769, 'lng' => 140.5164, 'is_wilker' => false],
    ];

    private const AIRLINE_PREFIXES = [
        'GIA' => 'Garuda Indonesia',
        'CTV' => 'Citilink',
        'BTK' => 'Batik Air',
        'LNI' => 'Lion Air',
        'WON' => 'Wings Air',
        'AWQ' => 'Indonesia AirAsia',
        'SJY' => 'Sriwijaya Air',
        'NAM' => 'NAM Air',
        'PAS' => 'Pelita Air',
        'TNU' => 'TransNusa',
        'SJV' => 'Super Air Jet',
        'TRG' => 'Trigana Air',
        'SUS' => 'Susi Air',
        'MYU' => 'My Indo Airlines',
        'SIA' => 'Singapore Airlines',
        'MAS' => 'Malaysia Airlines',
        'SLK' => 'SilkAir',
        'AXM' => 'AirAsia',
        'QFA' => 'Qantas',
        'JST' => 'Jetstar',
        'SVA' => 'Saudia',
    ];

    private const FOREIGN_AIRLINE_PREFIXES = [
        'SIA', 'MAS', 'AXM', 'QFA', 'JST', 'SVA', 'UAE', 'QTR', 'THA',
        'CPA', 'EVA', 'CAL', 'ANA', 'JAL', 'KLM', 'TUR', 'ETD', 'SCO', 'TRK',
    ];

    /**
     * Fetch live West Java flights with short server-side caching and multi-provider fallback.
     */
    public function getLiveFlights(bool $forceRefresh = false): array
    {
        if ($forceRefresh && ! app()->runningUnitTests()) {
            $cooldownKey = 'west_java_flight_radar:cooldown';
            if (! Cache::has($cooldownKey)) {
                Cache::forget(self::CACHE_KEY);
                Cache::put($cooldownKey, true, now()->addSeconds(5));
            }
        }

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(18), function (): array {
            return $this->fetchFromProviders();
        });
    }

    /**
     * Try free ADS-B providers sequentially until one succeeds with valid data,
     * supplementing eastern/satellite airspace from OpenSky Network when available.
     */
    public function fetchFromProviders(): array
    {
        $providers = [
            ['name' => 'adsb.fi', 'method' => 'fetchFromAdsbFi'],
            ['name' => 'adsb.lol', 'method' => 'fetchFromAdsbLol'],
            ['name' => 'OpenSky Network', 'method' => 'fetchFromOpenSky'],
        ];

        $lastError = null;
        $emptySuccessResult = null;

        foreach ($providers as $provider) {
            try {
                $rawFlights = $this->{$provider['method']}();
                if ($rawFlights === null) {
                    continue;
                }

                // Supplement eastern Indonesian skies (Kalimantan, Sulawesi, Maluku, Papua) via OpenSky
                $providerLabel = $provider['name'];
                if ($provider['method'] !== 'fetchFromOpenSky' && ! app()->runningUnitTests()) {
                    $openSkyExtra = $this->fetchFromOpenSky(4);
                    if (is_array($openSkyExtra) && count($openSkyExtra) > 0) {
                        $seenHex = [];
                        foreach ($rawFlights as $item) {
                            if (! empty($item['hex'])) {
                                $seenHex[$item['hex']] = true;
                            }
                        }
                        foreach ($openSkyExtra as $extra) {
                            if (! empty($extra['hex']) && ! isset($seenHex[$extra['hex']])) {
                                $rawFlights[] = $extra;
                                $seenHex[$extra['hex']] = true;
                            }
                        }
                        $providerLabel = "{$provider['name']} + OpenSky";
                    }
                }

                $enriched = $this->enrichAndFilterFlights($rawFlights, $providerLabel);

                if (count($enriched) > 0) {
                    return $this->buildPayload($enriched, $providerLabel, null);
                }

                if ($emptySuccessResult === null) {
                    $emptySuccessResult = $this->buildPayload([], $providerLabel, null);
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning("Flight radar provider {$provider['name']} gagal: {$lastError}");
            }
        }

        if ($emptySuccessResult !== null) {
            return $emptySuccessResult;
        }

        return $this->buildPayload([], 'offline', $lastError ?: 'Semua sumber ADS-B sementara tidak merespons.');
    }

    /**
     * Fetch concurrently across 8 sectors from opendata.adsb.fi (free community ADS-B API v2).
     */
    protected function fetchFromAdsbFi(): ?array
    {
        $responses = Http::pool(function (Pool $pool): array {
            $reqs = [];
            foreach (self::INDONESIA_SECTORS as $idx => $sec) {
                $url = sprintf(
                    'https://opendata.adsb.fi/api/v2/lat/%s/lon/%s/dist/%d',
                    $sec['lat'],
                    $sec['lng'],
                    $sec['dist']
                );
                $reqs[] = $pool->as("fi_{$idx}")
                    ->timeout(7)
                    ->withHeaders(['User-Agent' => 'SadayaBKKBandung/1.0'])
                    ->get($url);
            }

            return $reqs;
        });

        $merged = [];
        $anySuccess = false;

        foreach ($responses as $res) {
            if (! $res instanceof Response || ! $res->successful()) {
                continue;
            }
            $json = $res->json();
            $list = $json['aircraft'] ?? $json['ac'] ?? null;
            if (! is_array($list)) {
                continue;
            }
            $anySuccess = true;
            foreach ($list as $item) {
                $norm = $this->normalizeReadsbItem($item);
                if ($norm['hex'] !== '' && ! isset($merged[$norm['hex']])) {
                    $merged[$norm['hex']] = $norm;
                }
            }
        }

        return $anySuccess ? array_values($merged) : null;
    }

    /**
     * Fetch concurrently across 8 sectors from api.adsb.lol (free community ADS-B API v2).
     */
    protected function fetchFromAdsbLol(): ?array
    {
        $responses = Http::pool(function (Pool $pool): array {
            $reqs = [];
            foreach (self::INDONESIA_SECTORS as $idx => $sec) {
                $url = sprintf(
                    'https://api.adsb.lol/v2/point/%s/%s/%d',
                    $sec['lat'],
                    $sec['lng'],
                    $sec['dist']
                );
                $reqs[] = $pool->as("lol_{$idx}")
                    ->timeout(7)
                    ->withHeaders(['User-Agent' => 'SadayaBKKBandung/1.0'])
                    ->get($url);
            }

            return $reqs;
        });

        $merged = [];
        $anySuccess = false;

        foreach ($responses as $res) {
            if (! $res instanceof Response || ! $res->successful()) {
                continue;
            }
            $json = $res->json();
            $list = $json['ac'] ?? $json['aircraft'] ?? null;
            if (! is_array($list)) {
                continue;
            }
            $anySuccess = true;
            foreach ($list as $item) {
                $norm = $this->normalizeReadsbItem($item);
                if ($norm['hex'] !== '' && ! isset($merged[$norm['hex']])) {
                    $merged[$norm['hex']] = $norm;
                }
            }
        }

        return $anySuccess ? array_values($merged) : null;
    }

    /**
     * Fetch from OpenSky Network public REST API (Indonesian sovereign bounding box).
     */
    protected function fetchFromOpenSky(int $timeout = 7): ?array
    {
        $response = Http::timeout($timeout)
            ->withHeaders(['User-Agent' => 'SadayaBKKBandung/1.0'])
            ->get('https://opensky-network.org/api/states/all', [
                'lamin' => self::MIN_LAT,
                'lomin' => self::MIN_LNG,
                'lamax' => self::MAX_LAT,
                'lomax' => self::MAX_LNG,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $states = $response->json('states');
        if (! is_array($states)) {
            return null;
        }

        $normalized = [];
        foreach ($states as $s) {
            if (! is_array($s) || count($s) < 12) {
                continue;
            }
            $lat = isset($s[6]) ? (float) $s[6] : null;
            $lng = isset($s[5]) ? (float) $s[5] : null;
            if ($lat === null || $lng === null) {
                continue;
            }

            $altMeters = is_numeric($s[7] ?? null) ? (float) $s[7] : (is_numeric($s[13] ?? null) ? (float) $s[13] : 0.0);
            $speedMs = is_numeric($s[9] ?? null) ? (float) $s[9] : 0.0;
            $vRateMs = is_numeric($s[11] ?? null) ? (float) $s[11] : 0.0;

            $normalized[] = [
                'hex' => strtoupper(trim((string) ($s[0] ?? ''))),
                'callsign' => strtoupper(trim((string) ($s[1] ?? ''))),
                'registration' => '',
                'aircraft_type' => '',
                'aircraft_desc' => trim((string) ($s[2] ?? '')),
                'lat' => $lat,
                'lng' => $lng,
                'altitude_ft' => (int) round($altMeters * 3.28084),
                'ground_speed_kts' => (int) round($speedMs * 1.94384),
                'track_deg' => is_numeric($s[10] ?? null) ? (int) round((float) $s[10]) % 360 : 0,
                'vertical_rate_fpm' => (int) round($vRateMs * 196.85),
                'on_ground' => (bool) ($s[8] ?? false),
                'squawk' => trim((string) ($s[14] ?? '')),
                'seen_sec' => 0,
            ];
        }

        return $normalized;
    }

    /**
     * Normalize readsb / ADSBExchange-compatible JSON item (adsb.fi / adsb.lol).
     */
    protected function normalizeReadsbItem(array $item): array
    {
        $altBaro = $item['alt_baro'] ?? ($item['alt_geom'] ?? 0);
        $onGround = $altBaro === 'ground';
        $altFt = $onGround ? 0 : (is_numeric($altBaro) ? (int) round((float) $altBaro) : 0);

        return [
            'hex' => strtoupper(trim((string) ($item['hex'] ?? ''))),
            'callsign' => strtoupper(trim((string) ($item['flight'] ?? ''))),
            'registration' => strtoupper(trim((string) ($item['r'] ?? ''))),
            'aircraft_type' => strtoupper(trim((string) ($item['t'] ?? ''))),
            'aircraft_desc' => trim((string) ($item['desc'] ?? '')),
            'lat' => isset($item['lat']) && is_numeric($item['lat']) ? (float) $item['lat'] : null,
            'lng' => isset($item['lon']) && is_numeric($item['lon']) ? (float) $item['lon'] : null,
            'altitude_ft' => max(0, $altFt),
            'ground_speed_kts' => is_numeric($item['gs'] ?? null) ? round((float) $item['gs'], 1) : 0.0,
            'track_deg' => is_numeric($item['track'] ?? null) ? ((int) round((float) $item['track']) + 360) % 360 : 0,
            'vertical_rate_fpm' => is_numeric($item['baro_rate'] ?? null) ? (int) round((float) $item['baro_rate']) : 0,
            'on_ground' => $onGround,
            'squawk' => trim((string) ($item['squawk'] ?? '')),
            'seen_sec' => is_numeric($item['seen_pos'] ?? null) ? round((float) $item['seen_pos'], 1) : 0.0,
        ];
    }

    /**
     * Keep only flights inside West Java airspace and enrich airline, airport proximity, and Sadaya match.
     */
    protected function enrichAndFilterFlights(array $rawFlights, string $providerName): array
    {
        $knownRegistrations = $this->loadKnownSadayaAircraftRegistrations();
        $result = [];

        foreach ($rawFlights as $f) {
            $lat = $f['lat'] ?? null;
            $lng = $f['lng'] ?? null;
            if (! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $lat = (float) $lat;
            $lng = (float) $lng;

            // Keep aircraft strictly inside sovereign Indonesian airspace
            if (! $this->isWithinIndonesianTerritory($lat, $lng)) {
                continue;
            }

            $callsign = $f['callsign'] ?: ($f['registration'] ?: $f['hex']);
            if ($callsign === '') {
                continue;
            }

            $speedKtsF = (float) ($f['ground_speed_kts'] ?? 0);
            $seenSec = (float) ($f['seen_sec'] ?? 0);
            $trackDeg = (int) ($f['track_deg'] ?? 0);

            $nearest = $this->findNearestWilkerAirport($lat, $lng);
            if ($f['on_ground'] && $nearest['distance_km'] > 35) {
                continue;
            }

            $altFt = (int) ($f['altitude_ft'] ?? 0);
            $speedKts = (int) round($speedKtsF);
            $altMeters = (int) round($altFt * 0.3048);
            $speedKmh = (int) round($speedKtsF * 1.852);

            $phase = 'transit';
            $phaseLabel = 'Lintas Udara';
            if ($f['on_ground'] || ($altFt > 0 && $altFt <= 1200 && $speedKts <= 60)) {
                $phase = 'ground';
                $phaseLabel = 'Di Darat';
            } elseif ($nearest['distance_km'] <= 45 || ($altFt > 0 && $altFt <= 10000)) {
                $phase = 'approach';
                $phaseLabel = $f['vertical_rate_fpm'] < -250 ? 'Mendekat / Turun' : ($f['vertical_rate_fpm'] > 250 ? 'Naik / Lepas Landas' : (($nearest['is_wilker'] ?? false) ? 'Area Wilker' : 'Area Bandara'));
            }

            $isNearWilker = ($nearest['is_wilker'] ?? false) && $nearest['distance_km'] <= 55;

            $prefix = substr(preg_replace('/[^A-Z]/', '', $callsign), 0, 3);
            $airline = self::AIRLINE_PREFIXES[$prefix] ?? null;

            $regUpper = strtoupper(trim((string) ($f['registration'] ?? '')));
            if ($regUpper !== '') {
                $isInternational = ! str_starts_with($regUpper, 'PK-');
            } else {
                $isInternational = in_array($prefix, self::FOREIGN_AIRLINE_PREFIXES, true);
            }

            $regClean = strtoupper(str_replace(['-', ' '], '', (string) ($f['registration'] ?? '')));
            $matchedSadaya = $regClean !== '' && isset($knownRegistrations[$regClean]);

            $result[] = [
                'hex' => $f['hex'],
                'callsign' => $callsign,
                'registration' => $f['registration'] ?: null,
                'aircraft_type' => $f['aircraft_type'] ?: null,
                'aircraft_desc' => $f['aircraft_desc'] ?: null,
                'airline' => $airline,
                'scope' => $isInternational ? 'international' : 'domestic',
                'scope_label' => $isInternational ? 'Internasional' : 'Domestik',
                'lat' => round($lat, 6),
                'lng' => round($lng, 6),
                'altitude_ft' => $altFt,
                'altitude_m' => $altMeters,
                'ground_speed_kts' => $speedKts,
                'ground_speed_kmh' => $speedKmh,
                'track_deg' => $trackDeg,
                'vertical_rate_fpm' => (int) ($f['vertical_rate_fpm'] ?? 0),
                'on_ground' => (bool) $f['on_ground'],
                'squawk' => $f['squawk'] ?: null,
                'seen_sec' => (int) round($seenSec),
                'nearest_airport_code' => $nearest['code'],
                'nearest_airport_name' => $nearest['name'],
                'nearest_distance_km' => $nearest['distance_km'],
                'near_wilker' => $isNearWilker,
                'phase' => $phase,
                'phase_label' => $phaseLabel,
                'inspected_in_sadaya' => $matchedSadaya,
                'source' => $providerName,
            ];
        }

        // Prioritize flights near BKK Wilker (BDO / KJT), then active approaches and national air traffic
        usort($result, function (array $a, array $b): int {
            if (($a['near_wilker'] ?? false) !== ($b['near_wilker'] ?? false)) {
                return ($a['near_wilker'] ?? false) ? -1 : 1;
            }
            $prioA = $a['phase'] === 'approach' ? 0 : ($a['phase'] === 'ground' ? 1 : 2);
            $prioB = $b['phase'] === 'approach' ? 0 : ($b['phase'] === 'ground' ? 1 : 2);
            if ($prioA !== $prioB) {
                return $prioA <=> $prioB;
            }

            return $a['nearest_distance_km'] <=> $b['nearest_distance_km'];
        });

        return array_slice($result, 0, 240);
    }

    protected function isWithinIndonesianTerritory(float $lat, float $lng): bool
    {
        if ($lat < self::MIN_LAT || $lat > self::MAX_LAT || $lng < self::MIN_LNG || $lng > 141.02) {
            return false;
        }
        // Exclude Singapore island & Changi traffic
        if ($lat >= 1.23 && $lat <= 1.48 && $lng >= 103.58 && $lng <= 104.10) {
            return false;
        }
        // Exclude Peninsular Malaysia
        if (($lat >= 1.35 && $lat <= 6.30 && $lng >= 100.0 && $lng <= 104.40) || ($lat >= 4.40 && $lat <= 6.30 && $lng >= 99.50 && $lng <= 100.0)) {
            return false;
        }
        // Exclude Sarawak, Brunei & Sabah (Malaysian Borneo)
        if (($lat >= 1.45 && $lng >= 110.10 && $lng <= 114.95 && ($lng < 114.20 || $lat >= 3.20)) || ($lat >= 4.25 && $lng >= 114.95 && $lng <= 119.50)) {
            return false;
        }
        // Exclude Southern Philippines (while preserving Pulau Miangas at 5.56N, 126.58E)
        if ($lat >= 4.65 && $lng >= 119.20 && $lng <= 126.30) {
            return false;
        }
        // Exclude Timor-Leste
        if ($lat >= -9.50 && $lat <= -8.10 && $lng >= 125.05 && $lng <= 127.35) {
            return false;
        }

        return true;
    }

    protected function findNearestWilkerAirport(float $lat, float $lng): array
    {
        $best = null;
        foreach (self::AIRPORTS as $airport) {
            $dist = $this->haversineKm($lat, $lng, $airport['lat'], $airport['lng']);
            if ($best === null || $dist < $best['distance_km']) {
                $best = [
                    'code' => $airport['code'],
                    'name' => $airport['name'],
                    'is_wilker' => (bool) ($airport['is_wilker'] ?? false),
                    'distance_km' => (int) round($dist),
                ];
            }
        }
        return $best;
    }

    protected function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    protected function loadKnownSadayaAircraftRegistrations(): array
    {
        try {
            if (! Schema::hasTable('aircraft_sanitation_inspections')) {
                return [];
            }

            $regs = AircraftSanitationInspection::query()
                ->whereNotNull('tanda_kebangsaan')
                ->pluck('tanda_kebangsaan');

            $map = [];
            foreach ($regs as $reg) {
                $clean = strtoupper(str_replace(['-', ' '], '', trim((string) $reg)));
                if ($clean !== '') {
                    $map[$clean] = true;
                }
            }
            return $map;
        } catch (\Throwable $e) {
            return [];
        }
    }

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

    protected function buildPayload(array $flights, string $provider, ?string $error): array
    {
        $nearWilker = count(array_filter($flights, fn (array $f) => $f['phase'] === 'approach' || $f['phase'] === 'ground'));
        $international = count(array_filter($flights, fn (array $f) => ($f['scope'] ?? 'domestic') === 'international'));

        return [
            'flights' => $flights,
            'stats' => [
                'total' => count($flights),
                'near_wilker' => $nearWilker,
                'transit' => max(0, count($flights) - $nearWilker),
                'international' => $international,
                'domestic' => max(0, count($flights) - $international),
            ],
            'provider' => $provider,
            'error' => $error,
            'bounds' => [
                'min_lat' => self::MIN_LAT,
                'max_lat' => self::MAX_LAT,
                'min_lng' => self::MIN_LNG,
                'max_lng' => self::MAX_LNG,
            ],
            'fetched_unix' => time(),
            'fetched_at' => now('Asia/Jakarta')->format('H:i:s').' WIB',
        ];
    }
}
