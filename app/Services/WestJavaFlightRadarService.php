<?php

namespace App\Services;

use App\Models\AircraftSanitationInspection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WestJavaFlightRadarService
{
    public const CACHE_KEY = 'west_java_flight_radar:v1';

    public const MIN_LAT = -7.85;

    public const MAX_LAT = -5.90;

    public const MIN_LNG = 106.35;

    public const MAX_LNG = 108.95;

    private const QUERY_CENTER_LAT = -6.82;

    private const QUERY_CENTER_LNG = 107.65;

    private const QUERY_RADIUS_NM = 105;

    private const AIRPORTS = [
        'BDO' => [
            'code' => 'BDO',
            'name' => 'Bandara Husein Sastranegara',
            'lat' => -6.9006,
            'lng' => 107.5763,
        ],
        'KJT' => [
            'code' => 'KJT',
            'name' => 'BIJB Kertajati',
            'lat' => -6.6453,
            'lng' => 108.1575,
        ],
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

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(12), function (): array {
            return $this->fetchFromProviders();
        });
    }

    /**
     * Try free ADS-B providers sequentially until one succeeds with valid data.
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

                $enriched = $this->enrichAndFilterFlights($rawFlights, $provider['name']);

                if (count($enriched) > 0) {
                    return $this->buildPayload($enriched, $provider['name'], null);
                }

                if ($emptySuccessResult === null) {
                    $emptySuccessResult = $this->buildPayload([], $provider['name'], null);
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
     * Fetch from opendata.adsb.fi (free community ADS-B API v2).
     */
    protected function fetchFromAdsbFi(): ?array
    {
        $url = sprintf(
            'https://opendata.adsb.fi/api/v2/lat/%s/lon/%s/dist/%d',
            self::QUERY_CENTER_LAT,
            self::QUERY_CENTER_LNG,
            self::QUERY_RADIUS_NM
        );

        $response = Http::timeout(6)
            ->withHeaders(['User-Agent' => 'SadayaBKKBandung/1.0'])
            ->get($url);

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();
        $list = $json['aircraft'] ?? $json['ac'] ?? null;
        if (! is_array($list)) {
            return null;
        }

        return array_map(fn (array $item) => $this->normalizeReadsbItem($item), $list);
    }

    /**
     * Fetch from api.adsb.lol (free community ADS-B API v2).
     */
    protected function fetchFromAdsbLol(): ?array
    {
        $url = sprintf(
            'https://api.adsb.lol/v2/point/%s/%s/%d',
            self::QUERY_CENTER_LAT,
            self::QUERY_CENTER_LNG,
            self::QUERY_RADIUS_NM
        );

        $response = Http::timeout(6)
            ->withHeaders(['User-Agent' => 'SadayaBKKBandung/1.0'])
            ->get($url);

        if (! $response->successful()) {
            return null;
        }

        $json = $response->json();
        $list = $json['ac'] ?? $json['aircraft'] ?? null;
        if (! is_array($list)) {
            return null;
        }

        return array_map(fn (array $item) => $this->normalizeReadsbItem($item), $list);
    }

    /**
     * Fetch from OpenSky Network public REST API (bounding box West Java).
     */
    protected function fetchFromOpenSky(): ?array
    {
        $response = Http::timeout(7)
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

            // Strictly bound to West Java airspace rectangle
            if ($lat < self::MIN_LAT || $lat > self::MAX_LAT || $lng < self::MIN_LNG || $lng > self::MAX_LNG) {
                continue;
            }

            $callsign = $f['callsign'] ?: ($f['registration'] ?: $f['hex']);
            if ($callsign === '') {
                continue;
            }

            $speedKtsF = (float) ($f['ground_speed_kts'] ?? 0);
            $seenSec = (float) ($f['seen_sec'] ?? 0);
            $trackDeg = (int) ($f['track_deg'] ?? 0);

            // Compensate ADS-B position report age (seen_pos) along aircraft track vector
            if (! $f['on_ground'] && $speedKtsF >= 55 && $seenSec > 0 && $seenSec <= 20) {
                $driftKm = ($speedKtsF * 1.852) * ($seenSec / 3600.0);
                [$lat, $lng] = $this->projectForwardCoordinate($lat, $lng, $trackDeg, $driftKm);
            }

            // Exclude surface/taxiing clutter outside West Java airports (e.g. far NW corner near Banten/CGK border)
            $nearest = $this->findNearestWilkerAirport($lat, $lng);
            if ($f['on_ground'] && $nearest['distance_km'] > 25) {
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
            } elseif ($nearest['distance_km'] <= 45 || $altFt <= 12000) {
                $phase = 'approach';
                $phaseLabel = $f['vertical_rate_fpm'] < -250 ? 'Mendekat / Turun' : ($f['vertical_rate_fpm'] > 250 ? 'Naik / Lepas Landas' : 'Area Wilker');
            }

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
                'phase' => $phase,
                'phase_label' => $phaseLabel,
                'inspected_in_sadaya' => $matchedSadaya,
                'source' => $providerName,
            ];
        }

        // Prioritize aircraft closest to West Java BKK airports (KJT / BDO) and lower altitudes
        usort($result, function (array $a, array $b): int {
            $prioA = $a['phase'] === 'approach' ? 0 : ($a['phase'] === 'ground' ? 1 : 2);
            $prioB = $b['phase'] === 'approach' ? 0 : ($b['phase'] === 'ground' ? 1 : 2);
            if ($prioA !== $prioB) {
                return $prioA <=> $prioB;
            }
            return $a['nearest_distance_km'] <=> $b['nearest_distance_km'];
        });

        return $result;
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
