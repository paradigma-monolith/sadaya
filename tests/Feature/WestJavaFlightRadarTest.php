<?php

namespace Tests\Feature;

use App\Models\AircraftSanitationInspection;
use App\Models\ShipHealthSurveillance;
use App\Models\ShipSanitationInspection;
use App\Models\User;
use App\Services\JavaSeaAisRadarService;
use App\Services\TransportNewsFeedService;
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
                        'hex' => '76cd01',
                        'flight' => 'SIA952  ',
                        'r' => '9V-SJH',
                        't' => 'A359',
                        'desc' => 'AIRBUS A-350-900',
                        'lat' => -6.45,
                        'lon' => 107.85,
                        'alt_baro' => 33000,
                        'gs' => 475,
                        'track' => 132,
                    ],
                    [
                        // Inside Indonesia (Surabaya / East Java) - must be included in nationwide radar
                        'hex' => '8a9999',
                        'flight' => 'LNI999',
                        'r' => 'PK-SUR',
                        'lat' => -7.38,
                        'lon' => 112.78,
                        'alt_baro' => 30000,
                        'gs' => 450,
                        'track' => 90,
                    ],
                    [
                        // Outside Indonesia (Singapore Changi) - must be excluded
                        'hex' => '769999',
                        'flight' => 'SIA111',
                        'r' => '9V-OUT',
                        'lat' => 1.36,
                        'lon' => 103.99,
                        'alt_baro' => 5000,
                        'gs' => 220,
                        'track' => 180,
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($this->admin)->getJson('/dashboard/flight-radar');

        $res->assertOk()
            ->assertJsonPath('provider', 'adsb.fi')
            ->assertJsonPath('stats.total', 3)
            ->assertJsonPath('stats.domestic', 2)
            ->assertJsonPath('stats.international', 1)
            ->assertJsonPath('flights.0.callsign', 'GIA172')
            ->assertJsonPath('flights.0.scope', 'domestic')
            ->assertJsonPath('flights.0.registration', 'PK-GFM')
            ->assertJsonPath('flights.0.airline', 'Garuda Indonesia')
            ->assertJsonPath('flights.0.nearest_airport_code', 'BDO')
            ->assertJsonPath('flights.0.inspected_in_sadaya', true)
            ->assertJsonPath('flights.1.callsign', 'SIA952')
            ->assertJsonPath('flights.1.scope', 'international')
            ->assertJsonPath('flights.2.callsign', 'LNI999')
            ->assertJsonPath('flights.2.nearest_airport_code', 'SUB');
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

    public function test_guest_cannot_access_vessel_radar_endpoint(): void
    {
        $this->get('/dashboard/vessel-radar')->assertRedirect('/login');
    }

    public function test_authenticated_user_receives_enriched_ais_vessels_from_snapshot(): void
    {
        ShipSanitationInspection::create([
            'registration_no' => 'BKK-KPL-RADAR-01',
            'pelabuhan' => 'Wilayah Kerja Patimban',
            'tanggal' => '2026-11-29',
            'sertifikat_mencatat' => 'Pembebasan',
            'imo_no' => '9876543',
            'nama_kapal' => 'KM PATIMBAN SEJAHTERA',
            'nama_pemeriksa' => 'Petugas Laut',
            'status' => 'approved',
        ]);

        config(['services.aisstream.key' => 'test-ais-key']);
        $snapshotPath = app(JavaSeaAisRadarService::class)->snapshotPath();
        $backup = is_file($snapshotPath) ? file_get_contents($snapshotPath) : null;

        try {
            @mkdir(dirname($snapshotPath), 0775, true);
            file_put_contents($snapshotPath, json_encode([
                'provider' => 'AISStream',
                'collected_unix' => time(),
                'vessels' => [
                    [
                        'mmsi' => '525110773',
                        'name' => 'KM PATIMBAN SEJAHTERA',
                        'imo' => '9876543',
                        'lat' => -6.21,
                        'lng' => 107.92,
                        'speed_kts' => 11.4,
                        'course_deg' => 85,
                        'ship_type_code' => 70,
                        'destination' => 'PATIMBAN',
                        'updated_unix' => time(),
                    ],
                ],
            ]));

            $res = $this->actingAs($this->admin)->getJson('/dashboard/vessel-radar');

            $res->assertOk()
                ->assertJsonPath('provider', 'AISStream')
                ->assertJsonPath('configured', true)
                ->assertJsonPath('stats.total', 1)
                ->assertJsonPath('stats.west_java_corridor', 1)
                ->assertJsonPath('vessels.0.name', 'KM PATIMBAN SEJAHTERA')
                ->assertJsonPath('vessels.0.nearest_port_code', 'PTB')
                ->assertJsonPath('vessels.0.inspected_in_sadaya', true);
        } finally {
            if ($backup !== null) {
                file_put_contents($snapshotPath, $backup);
            } elseif (is_file($snapshotPath)) {
                @unlink($snapshotPath);
            }
        }
    }

    public function test_vessel_radar_merges_recent_tangkap_port_arrivals_with_offshore_coordinates(): void
    {
        ShipHealthSurveillance::create([
            'registration_no' => 'BKK-MDH-TEST-99',
            'nama_kapal' => 'MV SAMUDERA RAYA',
            'datang_dari' => 'Singapura',
            'origin_country' => 'Singapore',
            'pelabuhan' => 'Pelabuhan Patimban',
            'gross_tonnage' => 18500,
            'jml_crew' => 24,
            'kategori' => 'luar_negeri',
            'kresiko' => 'Merah',
            'status_verifikasi' => 'pending',
            'tanggal_kedatangan' => '2026-11-29',
        ]);

        config(['services.aisstream.key' => 'test-ais-key']);
        $snapshotPath = app(JavaSeaAisRadarService::class)->snapshotPath();
        $backup = is_file($snapshotPath) ? file_get_contents($snapshotPath) : null;

        try {
            @mkdir(dirname($snapshotPath), 0775, true);
            file_put_contents($snapshotPath, json_encode([
                'provider' => 'AISStream',
                'collected_unix' => time(),
                'vessels' => [],
            ]));

            $res = $this->actingAs($this->admin)->getJson('/dashboard/vessel-radar');

            $res->assertOk()
                ->assertJsonPath('stats.total', 1)
                ->assertJsonPath('stats.port_mdh', 1)
                ->assertJsonPath('stats.high_risk', 1)
                ->assertJsonPath('vessels.0.name', 'MV SAMUDERA RAYA')
                ->assertJsonPath('vessels.0.source_type', 'tangkap_mdh')
                ->assertJsonPath('vessels.0.risk_level', 'merah')
                ->assertJsonPath('vessels.0.nearest_port_code', 'PTB');
        } finally {
            if ($backup !== null) {
                file_put_contents($snapshotPath, $backup);
            } elseif (is_file($snapshotPath)) {
                @unlink($snapshotPath);
            }
        }
    }

    public function test_tangkap_anchorages_stay_offshore_and_deduplicate_ais_prefixes(): void
    {
        foreach ([
            ['reg' => 'BKK-MDH-PTB', 'name' => 'MV TANGKAP PATIMBAN', 'port' => 'Pelabuhan Patimban'],
            ['reg' => 'BKK-MDH-IDM', 'name' => 'MV TANGKAP INDRAMAYU', 'port' => 'Pelabuhan Indramayu'],
            ['reg' => 'BKK-MDH-CBN', 'name' => 'MV TANGKAP CIREBON', 'port' => 'Pelabuhan Cirebon'],
            ['reg' => 'BKK-MDH-PLR', 'name' => 'MV TANGKAP RATU', 'port' => 'Pelabuhanratu'],
            ['reg' => 'BKK-MDH-DUP', 'name' => 'LAMPAN', 'port' => 'Pelabuhan Cirebon'],
        ] as $row) {
            ShipHealthSurveillance::create([
                'registration_no' => $row['reg'],
                'nama_kapal' => $row['name'],
                'datang_dari' => 'Pontianak',
                'origin_country' => 'Indonesia',
                'pelabuhan' => $row['port'],
                'gross_tonnage' => 4500,
                'jml_crew' => 15,
                'kategori' => 'dalam_negeri',
                'kresiko' => 'Hijau',
                'status_verifikasi' => 'pending',
                'tanggal_kedatangan' => '2026-11-29',
            ]);
        }

        config(['services.aisstream.key' => 'test-ais-key']);
        $snapshotPath = app(JavaSeaAisRadarService::class)->snapshotPath();
        $backup = is_file($snapshotPath) ? file_get_contents($snapshotPath) : null;

        try {
            @mkdir(dirname($snapshotPath), 0775, true);
            file_put_contents($snapshotPath, json_encode([
                'provider' => 'AISStream',
                'collected_unix' => time(),
                'vessels' => [
                    [
                        'mmsi' => '525002014',
                        'name' => 'SPB LAMPAN',
                        'lat' => -6.09141,
                        'lng' => 110.2895,
                        'speed_kts' => 7.7,
                        'course_deg' => 68,
                        'updated_unix' => time(),
                    ],
                ],
            ]));

            $res = $this->actingAs($this->admin)->getJson('/dashboard/vessel-radar');
            $res->assertOk();

            $vessels = collect($res->json('vessels'));

            // SPB LAMPAN (AIS) deduplicates MDH LAMPAN
            $this->assertCount(1, $vessels->where('name', 'SPB LAMPAN'));
            $this->assertCount(0, $vessels->where('name', 'LAMPAN'));

            $ptb = $vessels->firstWhere('name', 'MV TANGKAP PATIMBAN');
            $idm = $vessels->firstWhere('name', 'MV TANGKAP INDRAMAYU');
            $cbn = $vessels->firstWhere('name', 'MV TANGKAP CIREBON');
            $plr = $vessels->firstWhere('name', 'MV TANGKAP RATU');

            $this->assertGreaterThan(-6.215, $ptb['lat']);
            $this->assertGreaterThan(-6.285, $idm['lat']);
            $this->assertGreaterThan(108.37, $idm['lng']);
            $this->assertGreaterThan(108.585, $cbn['lng']);
            $this->assertLessThan(-6.99, $plr['lat']);
            $this->assertLessThan(106.535, $plr['lng']);
        } finally {
            if ($backup !== null) {
                file_put_contents($snapshotPath, $backup);
            } elseif (is_file($snapshotPath)) {
                @unlink($snapshotPath);
            }
        }
    }

    public function test_guest_cannot_access_transport_news_endpoint(): void
    {
        $this->get('/dashboard/transport-news')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_fetch_deduplicated_transport_news_feed(): void
    {
        Cache::forget(TransportNewsFeedService::CACHE_KEY);

        $googleRss = static fn (string $title, string $link, string $source) => <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Test Feed</title>
    <item>
      <title>{$title} - {$source}</title>
      <link>{$link}</link>
      <pubDate>Fri, 11 Dec 2026 10:00:00 GMT</pubDate>
      <source url="https://example.test">{$source}</source>
    </item>
  </channel>
</rss>
XML;

        $bingRss = static function (string $title, string $targetUrl, string $source, string $imgUrl, string $desc): string {
            $escLink = htmlspecialchars('http://www.bing.com/news/apiclick.aspx?ref=FexRss&url='.$targetUrl, ENT_XML1, 'UTF-8');
            $escImg = htmlspecialchars($imgUrl, ENT_XML1, 'UTF-8');

            return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0" xmlns:News="https://www.bing.com/news/search?q=test&amp;format=rss">
  <channel>
    <title>Bing Test</title>
    <item>
      <title>{$title}</title>
      <link>{$escLink}</link>
      <description>{$desc}</description>
      <pubDate>Fri, 11 Dec 2026 10:00:00 GMT</pubDate>
      <News:Source>{$source}</News:Source>
      <News:Image>{$escImg}</News:Image>
    </item>
  </channel>
</rss>
XML;
        };

        Http::fake([
            'https://www.bing.com/news/search*' => Http::sequence()
                ->push($bingRss(
                    'Pesawat Garuda Tambah Rute Bandara Kertajati',
                    urlencode('https://kompas.com/kertajati'),
                    'Kompas.com',
                    'http://www.bing.com/th?id=ONUT.sample123&pid=News',
                    'Penerbangan langsung di Bandara Kertajati ditambah mulai pekan ini.'
                ), 200)
                ->push('', 200)
                ->push('', 200)
                ->push('', 200)
                ->push($bingRss(
                    'Pelabuhan Patimban Tambah Kapasitas Sandar Kapal',
                    urlencode('https://antaranews.com/patimban'),
                    'Antara News',
                    '',
                    'Dermaga baru siap layani kapal ekspor kendaraan.'
                ), 200)
                ->push('', 200),
            'https://news.google.com/rss/search*' => Http::sequence()
                ->push($googleRss('Pesawat Garuda Tambah Rute Bandara Kertajati', 'https://news.google.com/rss/articles/dup1', 'Kompas.com'), 200)
                ->push($googleRss('Pesawat Garuda Tambah Rute Bandara Kertajati', 'https://news.google.com/rss/articles/dup2', 'Kompas.com'), 200)
                ->push('', 200),
            'https://antaranews.com/patimban' => Http::response(
                '<html><head><meta property="og:image" content="https://img.antaranews.com/patimban-cover.jpg"></head></html>',
                200
            ),
        ]);

        $res = $this->actingAs($this->admin)->getJson('/dashboard/transport-news');
        $res->assertOk()
            ->assertJsonStructure(['items', 'counts', 'fetched_at', 'provider', 'error']);

        $items = $res->json('items');
        $this->assertCount(2, $items);
        $this->assertSame('Pesawat Garuda Tambah Rute Bandara Kertajati', $items[0]['title']);
        $this->assertSame('udara', $items[0]['category']);
        $this->assertSame('https://kompas.com/kertajati', $items[0]['link']);
        $this->assertSame('https://www.bing.com/th?id=ONUT.sample123&pid=News&w=480&h=270&c=7', $items[0]['image_url']);
        $this->assertStringContainsString('Bandara Kertajati', $items[0]['summary']);
        $this->assertSame('Kompas.com', $items[0]['source']);
        $this->assertSame('Pelabuhan Patimban Tambah Kapasitas Sandar Kapal', $items[1]['title']);
        $this->assertSame('kapal', $items[1]['category']);
        $this->assertSame('https://img.antaranews.com/patimban-cover.jpg', $items[1]['image_url']);
        $this->assertSame(2, $res->json('counts.all'));
        $this->assertSame(1, $res->json('counts.udara'));
        $this->assertSame(1, $res->json('counts.kapal'));
    }
}
