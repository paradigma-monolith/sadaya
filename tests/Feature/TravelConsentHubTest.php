<?php

namespace Tests\Feature;

use App\Models\AircraftSanitationInspection;
use App\Models\FlightMedicalInspection;
use App\Models\JenazahTransportInspection;
use App\Models\ShipSanitationInspection;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TravelConsentHubTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::where('email', 'admin@hybrid.local')->firstOrFail();
    }

    public function test_guest_is_redirected_from_travel_consent_hub(): void
    {
        $this->get('/travel-consent')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_unified_travel_consent_tabs(): void
    {
        $this->actingAs($this->admin)
            ->get('/travel-consent')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('TravelConsent/Index')
                ->where('active_tab', 'aircraft')
                ->has('aircraft.inspections.data')
                ->has('aircraft.stats')
                ->has('ship.inspections.data')
                ->has('ship.stats')
                ->has('alat.inspections.data')
                ->has('alat.stats')
                ->has('obat.inspections.data')
                ->has('obat.stats')
                ->has('summary')
            );

        foreach (['aircraft', 'ship', 'alat', 'obat'] as $tab) {
            $this->actingAs($this->admin)
                ->get("/travel-consent/{$tab}")
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('TravelConsent/Index')
                    ->where('active_tab', $tab)
                );
        }

        // Jenazah moved from Travel Consent Hub into TANGKAP > BARANG (/barang)
        $this->actingAs($this->admin)
            ->get('/travel-consent/jenazah')
            ->assertRedirect('/barang');

        $this->actingAs($this->admin)
            ->get('/barang')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barang/Index')
                ->has('jenazah.inspections.data')
            );

        // Legacy portal tab query/route gracefully falls back to aircraft tab
        $this->actingAs($this->admin)
            ->get('/travel-consent?tab=portal')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('TravelConsent/Index')
                ->where('active_tab', 'aircraft')
            );

        $this->actingAs($this->admin)
            ->get('/travel-consent/portal')
            ->assertRedirect('/travel-consent');
    }

    public function test_legacy_routes_open_corresponding_tab_in_travel_consent_hub(): void
    {
        $legacyMap = [
            '/aircraft-inspections' => 'aircraft',
            '/ship-inspections' => 'ship',
            '/flight-medical-inspections/alat' => 'alat',
            '/flight-medical-inspections/obat' => 'obat',
        ];

        foreach ($legacyMap as $url => $expectedTab) {
            $this->actingAs($this->admin)
                ->get($url)
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('TravelConsent/Index')
                    ->where('active_tab', $expectedTab)
                );
        }

        $this->actingAs($this->admin)
            ->get('/jenazah-inspections')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barang/Index')
                ->has('jenazah.inspections.data')
            );
    }

    public function test_tab_scoped_filters_work_without_cross_tab_interference(): void
    {
        AircraftSanitationInspection::create([
            'registration_no' => 'BKK-AC-TEST-01',
            'pemilik' => 'Garuda Test Airline',
            'tanda_kebangsaan' => 'PK-GTA',
            'tanggal' => now()->toDateString(),
            'waktu' => '10:00',
            'kesimpulan' => 'layak',
            'petugas_kabin_nama' => 'Crew Satu',
            'petugas_bkk_nama' => 'Petugas BKK',
            'status' => 'approved',
        ]);

        AircraftSanitationInspection::create([
            'registration_no' => 'BKK-AC-TEST-02',
            'pemilik' => 'Citilink Other Airline',
            'tanda_kebangsaan' => 'PK-CTO',
            'tanggal' => now()->toDateString(),
            'waktu' => '11:00',
            'kesimpulan' => 'tidak_layak',
            'petugas_kabin_nama' => 'Crew Dua',
            'petugas_bkk_nama' => 'Petugas BKK',
            'status' => 'submitted',
        ]);

        ShipSanitationInspection::create([
            'registration_no' => 'BKK-SP-TEST-01',
            'pelabuhan' => 'Wilayah Kerja Patimban',
            'tanggal' => now()->toDateString(),
            'sertifikat_mencatat' => 'Pembebasan',
            'imo_no' => '9876543',
            'nama_kapal' => 'MV Nusantara Jaya',
            'nama_pemeriksa' => 'Pemeriksa Laut',
            'status' => 'approved',
        ]);

        FlightMedicalInspection::create([
            'registration_no' => 'BKK-ALT-TEST-01',
            'type' => 'alat',
            'penerbangan_haji_h' => '1447',
            'penerbangan_haji_m' => '2026',
            'embarkasi' => 'Kertajati (KJT)',
            'nomor_kloter' => 'KJT-01',
            'crew_nama' => 'Awak Alkes',
            'pelapor_nama' => 'Pelapor Alkes',
            'status' => 'submitted',
            'items_p3k' => [['nama' => 'Gunting', 'satuan' => 'Buah', 'isi' => 1, 'terpakai' => 1]],
            'items_emergensi' => [],
        ]);

        FlightMedicalInspection::create([
            'registration_no' => 'BKK-OBT-TEST-01',
            'type' => 'obat',
            'penerbangan_haji_h' => '1447',
            'penerbangan_haji_m' => '2026',
            'embarkasi' => 'Bekasi (JKS)',
            'nomor_kloter' => 'JKS-02',
            'crew_nama' => 'Awak Obat',
            'pelapor_nama' => 'Pelapor Obat',
            'status' => 'approved',
            'items_p3k' => [['nama' => 'Paracetamol', 'satuan' => 'Tablet', 'isi' => 10, 'terpakai' => 2]],
            'items_emergensi' => [],
        ]);

        $this->actingAs($this->admin)
            ->get('/travel-consent?tab=aircraft&aircraft_search=Garuda')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('TravelConsent/Index')
                ->where('active_tab', 'aircraft')
                ->has('aircraft.inspections.data', 1)
                ->where('aircraft.inspections.data.0.pemilik', 'Garuda Test Airline')
                ->has('ship.inspections.data', 1)
                ->has('alat.inspections.data', 1)
                ->has('obat.inspections.data', 1)
                ->where('alat.stats.total_items_used', 1)
                ->where('obat.stats.total_items_used', 2)
                ->where('summary.total_records', 5)
            );

        // Legacy unprefixed query param fallback scoped to active tab
        $this->actingAs($this->admin)
            ->get('/aircraft-inspections?search=Citilink')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('TravelConsent/Index')
                ->where('active_tab', 'aircraft')
                ->has('aircraft.inspections.data', 1)
                ->where('aircraft.inspections.data.0.pemilik', 'Citilink Other Airline')
                ->has('ship.inspections.data', 1)
            );
    }

    public function test_status_updates_from_travel_consent_tabs_work_end_to_end(): void
    {
        $ship = ShipSanitationInspection::create([
            'registration_no' => 'BKK-SP-UPD-01',
            'pelabuhan' => 'Wilayah Kerja Cirebon',
            'tanggal' => now()->toDateString(),
            'sertifikat_mencatat' => 'Pembebasan',
            'imo_no' => '9123456',
            'nama_kapal' => 'MV Sinar Cirebon',
            'nama_pemeriksa' => 'Pemeriksa',
            'status' => 'submitted',
        ]);

        $alat = FlightMedicalInspection::create([
            'registration_no' => 'BKK-ALT-UPD-01',
            'type' => 'alat',
            'penerbangan_haji_h' => '1447',
            'penerbangan_haji_m' => '2026',
            'embarkasi' => 'Kertajati (KJT)',
            'nomor_kloter' => 'KJT-05',
            'crew_nama' => 'Crew Uji',
            'pelapor_nama' => 'Pelapor Uji',
            'status' => 'submitted',
            'items_p3k' => [],
            'items_emergensi' => [],
        ]);

        $this->actingAs($this->admin)
            ->from('/travel-consent/ship')
            ->put("/ship-inspections/{$ship->id}/status", [
                'status' => 'approved',
                'sertifikat_mencatat' => 'Pembebasan',
                'pejabat_penerbit' => 'Kepala BKK Bandung',
                'keterangan' => 'Memenuhi standar WHO IHR 2005',
            ])
            ->assertRedirect('/travel-consent/ship')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ship_sanitation_inspections', [
            'id' => $ship->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->from('/travel-consent/alat')
            ->put("/flight-medical-inspections/{$alat->id}/status", [
                'status' => 'approved',
                'keterangan' => 'Stok telah diperiksa',
            ])
            ->assertRedirect('/travel-consent/alat')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('flight_medical_inspections', [
            'id' => $alat->id,
            'status' => 'approved',
        ]);
    }

    public function test_public_jenazah_form_moved_from_travel_consent_and_legacy_workflow_preserved(): void
    {
        $this->get('/travelconsent/home')
            ->assertStatus(200)
            ->assertDontSee('Izin Angkut Jenazah');

        // Public jenazah form is accessible directly and linked from TANGKAP > BARANG
        $this->get('/travelconsent/public_jenazah')
            ->assertStatus(200);

        $payload = [
            'jenis_muatan' => 'jenazah',
            'wilker' => 'POS Bandara Husen Sastranegara',
            'nama' => 'Alm. Budi Santoso',
            'nik' => '3273010101700001',
            'tanggal_lahir' => '1970-01-01',
            'jenis_kelamin' => 'L',
            'sebab_kematian' => 'bukan_penyakit_menular',
            'sebab_kematian_keterangan' => 'Henti Jantung',
            'kebangsaan' => 'Indonesia',
            'alamat_terakhir' => 'Jl. Braga No. 10, Kota Bandung',
            'tempat_meninggal' => 'RSUP Dr. Hasan Sadikin Bandung',
            'berangkat_dari' => 'Bandung, Husein Sastranegara',
            'tujuan_ke' => 'Medan, Kualanamu',
            'kelengkapan_dokumen' => [
                'surat_kematian_rs' => ['status' => 'ada', 'tanggal_dokumen' => '2026-11-28'],
                'surat_formalin' => ['status' => 'ada', 'tanggal_dokumen' => '2026-11-28'],
                'surat_krematorium' => ['status' => 'tidak_ada', 'tanggal_dokumen' => null],
                'surat_pemindahan_kerangka' => ['status' => 'tidak_ada', 'tanggal_dokumen' => null],
                'surat_kepolisian' => ['status' => 'ada', 'tanggal_dokumen' => '2026-11-28'],
            ],
            'pemetian_memenuhi_syarat' => 'ya',
            'kota_pemeriksaan' => 'Bandung',
            'tanggal_pemeriksaan' => '2026-11-28',
            'petugas_pemeriksa_nama' => 'dr. Rina Karantina',
            'petugas_pemeriksa_nip' => '198801012015032001',
            'petugas_pemeriksa_ttd' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        ];

        $submitRes = $this->postJson('/travelconsent/submit_jenazah', $payload);
        $submitRes->assertStatus(200)
            ->assertJsonPath('success', true);

        $regNo = $submitRes->json('registration_no');
        $this->assertNotEmpty($regNo);
        $this->assertStringStartsWith('BKK-JNZ-', $regNo);

        $inspection = JenazahTransportInspection::where('registration_no', $regNo)->firstOrFail();
        $this->assertSame('ada', $inspection->kelengkapan_dokumen['surat_kematian_rs']['status']);
        $this->assertSame('tidak_ada', $inspection->kelengkapan_dokumen['surat_krematorium']['status']);

        // Public receipt & official A4 PDF stream
        $this->get("/travelconsent/receipt_jenazah/{$regNo}")
            ->assertStatus(200)
            ->assertSee('Alm. Budi Santoso')
            ->assertSee($regNo);

        $pdfRes = $this->get("/travelconsent/pdf_jenazah/{$regNo}");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        // Admin verification, PDF download, Excel export, and soft delete on /barang
        $this->actingAs($this->admin)
            ->from('/barang')
            ->put("/jenazah-inspections/{$inspection->id}/status", [
                'status' => 'approved',
                'pemetian_memenuhi_syarat' => 'ya',
                'catatan_rekomendasi' => 'Seluruh dokumen dan peti jenazah memenuhi syarat karantina.',
            ])
            ->assertRedirect('/barang')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('jenazah_transport_inspections', [
            'id' => $inspection->id,
            'status' => 'approved',
            'verified_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get("/jenazah-inspections/{$inspection->id}/pdf")
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->get('/jenazah-inspections/export?format=csv')
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->from('/barang')
            ->delete("/jenazah-inspections/{$inspection->id}")
            ->assertRedirect('/barang');

        $this->assertSoftDeleted('jenazah_transport_inspections', [
            'id' => $inspection->id,
        ]);
    }

    public function test_simply_travel_consent_geotagging_photos_sync_and_render_on_receipts(): void
    {
        $tempSourceRoot = storage_path('framework/testing/simply_media_test_' . uniqid());
        $sourceGeotagDir = $tempSourceRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'travel_consent' . DIRECTORY_SEPARATOR . 'geotagging';
        mkdir($sourceGeotagDir, 0775, true);

        $shipRel = 'uploads/travel_consent/geotagging/test_ship_' . uniqid() . '.jpeg';
        $alatRel = 'uploads/travel_consent/geotagging/test_alat_' . uniqid() . '.jpg';
        $airRel = 'uploads/travel_consent/geotagging/test_air_' . uniqid() . '.png';

        file_put_contents($tempSourceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $shipRel), 'fake-jpeg-ship');
        file_put_contents($tempSourceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $alatRel), 'fake-jpg-alat');
        file_put_contents($tempSourceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $airRel), 'fake-png-air');

        $shipDest = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $shipRel));
        $alatDest = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $alatRel));
        $airDest = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $airRel));

        try {
            $ship = ShipSanitationInspection::create([
                'registration_no' => 'BKK-KPL-TEST-GEO1',
                'pelabuhan' => 'Pelabuhan Cirebon',
                'tanggal' => '2026-11-28',
                'sertifikat_mencatat' => 'Pembebasan',
                'imo_no' => 'IMO9999999',
                'jenis_kapal' => 'Cargo',
                'nama_kapal' => 'KM Nusantara Test',
                'bendera' => 'Indonesia',
                'berat_gt' => 1500,
                'nama_pemeriksa' => 'Petugas Uji',
                'status' => 'approved',
                'foto_geotagging' => $shipRel,
            ]);

            $alat = FlightMedicalInspection::create([
                'registration_no' => 'BKK-ALK-TEST-GEO1',
                'type' => 'alat',
                'embarkasi' => 'Kertajati (KJT)',
                'nomor_kloter' => 'KJT-01',
                'penerbangan_haji_h' => '1447',
                'penerbangan_haji_m' => '2026',
                'items_p3k' => [],
                'items_emergensi' => [],
                'pelapor_nama' => 'Dr. Uji',
                'crew_nama' => 'Crew Uji',
                'status' => 'approved',
                'foto_geotagging' => $alatRel,
            ]);

            $aircraft = AircraftSanitationInspection::create([
                'registration_no' => 'BKK-PSW-TEST-GEO1',
                'pemilik' => 'Garuda Indonesia',
                'tanda_kebangsaan' => 'PK-GIA',
                'tanggal' => '2026-11-28',
                'waktu' => '08:00',
                'kesimpulan' => 'layak',
                'petugas_kabin_nama' => 'Crew Pesawat',
                'petugas_bkk_nama' => 'Petugas Pesawat',
                'status' => 'approved',
                'foto_dokumentasi' => [
                    ['path' => $airRel],
                ],
            ]);

            $this->artisan('simply:sync-travel-consent-photos', ['--source' => $tempSourceRoot])
                ->assertExitCode(0);

            $this->assertFileExists($shipDest);
            $this->assertFileExists($alatDest);
            $this->assertFileExists($airDest);

            $aircraft->refresh();
            $this->assertSame('/storage/' . $airRel, $aircraft->foto_dokumentasi[0]['url'] ?? null);

            $this->get("/travelconsent/receipt_sanitasi/{$ship->registration_no}")
                ->assertStatus(200)
                ->assertSee('/storage/' . $shipRel, false);

            $this->get("/travelconsent/receipt_alat/{$alat->registration_no}")
                ->assertStatus(200)
                ->assertSee('/storage/' . $alatRel, false);

            $this->get("/travelconsent/receipt/{$aircraft->registration_no}")
                ->assertStatus(200)
                ->assertSee('/storage/' . $airRel, false);
        } finally {
            foreach ([$shipDest, $alatDest, $airDest] as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
            foreach ([$shipRel, $alatRel, $airRel] as $rel) {
                $src = $tempSourceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                if (is_file($src)) {
                    @unlink($src);
                }
            }
            @rmdir($sourceGeotagDir);
            @rmdir($tempSourceRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'travel_consent');
            @rmdir($tempSourceRoot . DIRECTORY_SEPARATOR . 'uploads');
            @rmdir($tempSourceRoot);
        }
    }

    public function test_travel_consent_list_omits_heavy_blobs_and_detail_endpoints_hydrate_them(): void
    {
        $ship = ShipSanitationInspection::create([
            'registration_no' => 'SHP-PERF-001',
            'pelabuhan' => 'Wilayah Kerja Cirebon',
            'tanggal' => now()->toDateString(),
            'sertifikat_mencatat' => 'Pembebasan',
            'imo_no' => '9988776',
            'jenis_kapal' => 'Cargo',
            'nama_kapal' => 'KM. PERF FAST',
            'bendera' => 'Indonesia',
            'berat_gt' => 2500,
            'nama_pemeriksa' => 'Petugas Uji',
            'areas' => [['no' => 1, 'nama' => 'Dapur', 'status' => 'Tidak Ditemukan Faktor Risiko']],
            'tanda_tangan' => 'data:image/png;base64,FAKE_HEAVY_SIGNATURE',
            'status' => 'submitted',
        ]);

        $aircraft = AircraftSanitationInspection::create([
            'registration_no' => 'AIR-PERF-001',
            'pemilik' => 'Garuda Indonesia',
            'tanda_kebangsaan' => 'PK-PERF',
            'tanggal' => now()->toDateString(),
            'waktu' => '09:00',
            'kesimpulan' => 'layak',
            'petugas_kabin_nama' => 'Purser Uji',
            'petugas_kabin_ttd' => 'data:image/png;base64,FAKE_KABIN_TTD',
            'petugas_bkk_nama' => 'Pemeriksa BKK',
            'petugas_bkk_ttd' => 'data:image/png;base64,FAKE_BKK_TTD',
            'status' => 'submitted',
        ]);

        $this->actingAs($this->admin)
            ->get('/travel-consent')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('ship.inspections.data.0.registration_no', 'SHP-PERF-001')
                ->missing('ship.inspections.data.0.tanda_tangan')
                ->missing('ship.inspections.data.0.areas')
                ->where('ship.inspections.data.0.formatted_areas', [])
                ->where('aircraft.inspections.data.0.registration_no', 'AIR-PERF-001')
                ->missing('aircraft.inspections.data.0.petugas_kabin_ttd')
                ->missing('aircraft.inspections.data.0.petugas_bkk_ttd')
            );

        $this->actingAs($this->admin)
            ->getJson("/ship-inspections/{$ship->id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tanda_tangan', 'data:image/png;base64,FAKE_HEAVY_SIGNATURE')
            ->assertJsonPath('data.areas.0.nama', 'Dapur')
            ->assertJsonCount(32, 'data.formatted_areas');

        $this->actingAs($this->admin)
            ->getJson("/aircraft-inspections/{$aircraft->id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.petugas_kabin_ttd', 'data:image/png;base64,FAKE_KABIN_TTD')
            ->assertJsonPath('data.petugas_bkk_ttd', 'data:image/png;base64,FAKE_BKK_TTD');
    }
}
