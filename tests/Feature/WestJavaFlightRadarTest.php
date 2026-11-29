<?php

namespace Tests\Feature;

use App\Models\AircraftSanitationInspection;
use App\Models\User;
use App\Services\WestJavaFlightRadarService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WestJavaFlightRadarTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::where('email', 'admin@hybrid.local')->firstOrFail();
        Cache::forget(WestJavaFlightRadarService::CACHE_KEY);
    }

    public function test_guest_cannot_access_flight_radar_endpoint(): void
    {
        $this->get('/dashboard/flight-radar')->assertRedirect('/login');
    }

    public function test_authenticated_user_receives_filtered_west_java_flights_from_adsb_fi(): void
    {
        AircraftSanitationInspection::create([
            'registration_no' => 'BKK-AC-RADAR-01',
            'pemilik' => 'Garuda Indonesia',
            'tanda_kebangsaan' => 'PK-GFM',
            'tanggal' => '2026-11-29',
            'waktu' => '08:00',
            'kesimpulan' => 'layak',
            'petugas_kabin_nama' => 'Crew',
            'petugas_bkk_nama' => 'Petugas BKK',
            'status' => 'approved',
        ]);

        Http::fake([
            'opendata.adsb.fi/*' => Http::response([
                'aircraft' => [
                    [
                        'hex' => '8a026e',
                        'flight' => 'GIA172  ',
                        'r' => 'PK-GFM',
                        't' => 'B738',
                        'desc' => 'BOEING 737-800',
                        'lat' => -6.88,
                        'lon' => 107.60,
                        'alt_baro' => 4200,
                        'gs' => 210,
                        'track' => 112,
                        'baro_rate' => -600,
                    ],
                    [
                        // Outside West Java (East Java) - must be excluded
                        'hex' => '8a9999',
                        'flight' => 'LNI999',
                        'r' => 'PK-OUT',
                        'lat' => -7.38,
                        'lon' => 112.78,
                        'alt_baro' => 30000,
                        'gs' => 450,
                        'track' => 90,
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($this->admin)->getJson('/dashboard/flight-radar');

        $res->assertOk()
            ->assertJsonPath('provider', 'adsb.fi')
            ->assertJsonPath('stats.total', 1)
            ->assertJsonPath('flights.0.callsign', 'GIA172')
            ->assertJsonPath('flights.0.registration', 'PK-GFM')
            ->assertJsonPath('flights.0.airline', 'Garuda Indonesia')
            ->assertJsonPath('flights.0.nearest_airport_code', 'BDO')
            ->assertJsonPath('flights.0.inspected_in_sadaya', true);
    }

    public function test_flight_radar_falls_back_to_adsb_lol_and_opensky_when_primary_fails(): void
    {
        Http::fake([
            'opendata.adsb.fi/*' => Http::response([], 503),
            'api.adsb.lol/*' => Http::response([], 503),
            'opensky-network.org/*' => Http::response([
                'states' => [
                    [
                        '8a0493',
                        'BTK7369 ',
                        'Indonesia',
                        1795914039,
                        1795914039,
                        108.15,
                        -6.65,
                        1524,
                        false,
                        124.1,
                        248.8,
                        -4.0,
                        null,
                        1653.5,
                        '2551',
                        false,
                        0,
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($this->admin)->getJson('/dashboard/flight-radar');

        $res->assertOk()
            ->assertJsonPath('provider', 'OpenSky Network')
            ->assertJsonPath('stats.total', 1)
            ->assertJsonPath('flights.0.callsign', 'BTK7369')
            ->assertJsonPath('flights.0.airline', 'Batik Air')
            ->assertJsonPath('flights.0.nearest_airport_code', 'KJT');
    }
}
