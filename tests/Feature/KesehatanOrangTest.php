<?php

namespace Tests\Feature;

use App\Models\KesehatanOrangRecord;
use App\Models\User;
use App\Services\PrlDukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class KesehatanOrangTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_all_kesehatan_orang_submenus(): void
    {
        $this->get('/kesehatan-orang/pelatuk')->assertRedirect('/login');

        foreach (KesehatanOrangRecord::CATEGORY_CONFIGS as $cfg) {
            $this->get('/kesehatan-orang/'.$cfg['slug'])->assertRedirect('/login');
        }
    }

    public function test_authenticated_user_can_view_pelatuk_and_all_four_tabs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/kesehatan-orang/pelatuk')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/PelayananIndex')
                ->where('kategori', KesehatanOrangRecord::KATEGORI_ABK)
            );

        foreach (KesehatanOrangRecord::CATEGORY_CONFIGS as $kategori => $cfg) {
            $this->actingAs($user)
                ->get('/kesehatan-orang/pelatuk?tab='.$cfg['slug'])
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('KesehatanOrang/PelayananIndex')
                    ->where('kategori', $kategori)
                    ->where('config.slug', $cfg['slug'])
                    ->has('records.data')
                    ->has('summary')
                );
        }
    }

    public function test_abk_store_update_and_delete_preserves_ship_risk_factors_and_vaccines(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/kesehatan-orang/abk', [
            'wilker' => 'Wilayah Kerja Cirebon',
            'tanggal' => '2026-06-15',
            'nama_kapal' => 'MT. BITUMEN SHOURI',
            'nama' => 'ANDI SUPRASETIYONO',
            'usia' => '51 Tahun',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cirebon',
            'td' => '130/80',
            'nadi' => '80',
            'rr' => '20',
            'spo2' => '98',
            'suhu' => '37.8',
            'keluhan' => 'Demam ringan',
            'diagnosis' => 'Febris',
            'icd_10' => 'R50.9',
            'faktor_resiko' => [
                'suhu_gt_37_5' => true,
                'belum_vaksin_yellow_fever' => true,
                'covid_pos' => false,
            ],
            'terapi' => 'Paracetamol 500mg',
            'edukasi' => true,
            'vaksin_yf' => true,
            'vaksin_mm' => false,
            'rujuk' => '',
            'sks' => true, // Not applicable to ABK per LIst menu -> must stay false
            'keterangan' => 'Pemantauan suhu',
            'dokter' => 'dr. Maya',
            'perawat' => 'Ns. Budi',
        ]);

        $response->assertRedirect('/kesehatan-orang/abk');

        $record = KesehatanOrangRecord::first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('KO-ABK-', $record->registration_no);
        $this->assertSame('MT. BITUMEN SHOURI', $record->nama_kapal);
        $this->assertSame('Pria', $record->jenis_kelamin);
        $this->assertTrue($record->faktor_resiko['suhu_gt_37_5']);
        $this->assertTrue($record->faktor_resiko['belum_vaksin_yellow_fever']);
        $this->assertTrue($record->vaksin_yf);
        $this->assertFalse($record->sks);

        // Update via PUT
        $this->actingAs($user)
            ->put('/kesehatan-orang/abk/'.$record->id, [
                'wilker' => 'Wilayah Kerja Indramayu',
                'tanggal' => '2026-06-16',
                'nama_kapal' => 'KM. SAMUDERA',
                'nama' => 'ANDI SUPRASETIYONO',
                'diagnosis' => 'Observasi membaik',
                'vaksin_mm' => true,
            ])
            ->assertRedirect('/kesehatan-orang/abk');

        $record->refresh();
        $this->assertSame('Wilayah Kerja Indramayu', $record->wilker);
        $this->assertSame('KM. SAMUDERA', $record->nama_kapal);
        $this->assertTrue($record->vaksin_mm);

        // Guard cross-category update/delete
        $this->actingAs($user)
            ->delete('/kesehatan-orang/sks-sklt-siaos/'.$record->id)
            ->assertStatus(404);

        // Delete in matching category
        $this->actingAs($user)
            ->delete('/kesehatan-orang/abk/'.$record->id)
            ->assertRedirect('/kesehatan-orang/abk');

        $this->assertSoftDeleted('kesehatan_orang_records', ['id' => $record->id]);
    }

    public function test_sks_sklt_siaos_stores_flight_fitness_flags_and_exports_xlsx(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/kesehatan-orang/sks-sklt-siaos', [
            'wilker' => 'POS Bandara Husen Sastranegara',
            'tanggal' => '2026-06-10',
            'nama' => 'GRACE KUSUMODJOJO',
            'usia' => '86',
            'jenis_kelamin' => 'Wanita',
            'alamat' => 'Jl dr Setiabudhi Bandung',
            'penumpang_rute' => 'BDO-CGK',
            'maskapai' => 'JET',
            'sinkarkes_url' => 'https://sinkarkes.kemkes.go.id/sert_kekarantinaan_kesehatan/laik_terbang/view/123',
            'td' => '130/70',
            'nadi' => '70',
            'rr' => '20',
            'spo2' => '97',
            'suhu' => '36.5',
            'keluhan' => 'Fraktur of Femur',
            'faktor_resiko' => [
                'sakit_non_suhu' => true,
                'icv_palsu_expired' => true, // not in SKS SKLT SIAOS risk matrix
            ],
            'sklt' => true,
            'siaos' => true,
            'ambulans' => true,
            'dokter' => 'dr. Sinta',
        ])->assertRedirect('/kesehatan-orang/sks-sklt-siaos');

        $record = KesehatanOrangRecord::where('kategori', KesehatanOrangRecord::KATEGORI_SKS_SKLT_SIAOS)->first();
        $this->assertNotNull($record);
        $this->assertTrue($record->sklt);
        $this->assertTrue($record->siaos);
        $this->assertTrue($record->ambulans);
        $this->assertArrayHasKey('sakit_non_suhu', $record->faktor_resiko);
        $this->assertArrayNotHasKey('icv_palsu_expired', $record->faktor_resiko);

        $exportResponse = $this->actingAs($user)->get('/kesehatan-orang/sks-sklt-siaos/export');
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }

    public function test_excel_importer_parses_pelatuk_style_sheet_with_wilker_and_month_markers(): void
    {
        $user = User::factory()->create();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Contoh input Berobat non penump');
        $sheet->fromArray([
            ['Tanggal', 'Nama', 'Usia', 'Jenis Kelamin', 'Alamat', 'TD', 'Nadi', 'RR', 'SpO2', 'Keluhan', 'TERAPI YANG DIBERIKAN', 'SKS', 'Dokter'],
            ['', '', '', '', '', '', '', '', '', '', '', '', ''],
            ['✓', '✓', '✓', '✓', '✓', '✓', '✓', '✓', '✓', '✓', '✓', '✓', '✓'],
            ['CIREBON'],
            ['Januari'],
            ['13/1/2026', 'Sukmana', '44', 'L', 'Cirebon', '120/80', '80', '20', '98', 'pegal pegal', 'natrium diklofenak', 'v', 'dr. Andi'],
            ['INDRAMAYU'],
            ['Februari'],
            ['15/2/2026', 'Wahyuni', '38', 'P', 'Indramayu', '110/80', '80', '20', '99', 'meriang', 'paracetamol', '', 'dr. Nina'],
        ], null, 'A1');

        $tmpPath = storage_path('framework/testing/pelatuk_sample_'.uniqid().'.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0777, true);
        }
        (new Xlsx($spreadsheet))->save($tmpPath);

        $uploadedFile = new UploadedFile(
            $tmpPath,
            'pelatuk_sample.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($user)
            ->post('/kesehatan-orang/berobat-non-penumpang/import', ['file' => $uploadedFile])
            ->assertRedirect('/kesehatan-orang/berobat-non-penumpang');

        @unlink($tmpPath);

        $this->assertDatabaseHas('kesehatan_orang_records', [
            'kategori' => KesehatanOrangRecord::KATEGORI_BEROBAT_NON_PENUMPANG,
            'wilker' => 'Wilayah Kerja Cirebon',
            'nama' => 'Sukmana',
            'jenis_kelamin' => 'Pria',
            'sks' => false,
            'dokter' => 'dr. Andi',
        ]);

        $this->assertDatabaseHas('kesehatan_orang_records', [
            'kategori' => KesehatanOrangRecord::KATEGORI_BEROBAT_NON_PENUMPANG,
            'wilker' => 'Wilayah Kerja Indramayu',
            'nama' => 'Wahyuni',
            'jenis_kelamin' => 'Wanita',
            'sks' => false,
        ]);
    }

    public function test_pelatuk_v2_birth_date_age_physical_exam_gps_photos_and_updated_flags(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $abkConfig = KesehatanOrangRecord::getCategoryConfig(KesehatanOrangRecord::KATEGORI_ABK);
        $this->assertNotContains('hamil_lt_14', $abkConfig['fields']['risk_factors']);
        $this->assertNotContains('hamil_14_32', $abkConfig['fields']['risk_factors']);
        $this->assertNotContains('hamil_gt_32', $abkConfig['fields']['risk_factors']);
        $this->assertNotContains('hb_lt_8_5', $abkConfig['fields']['risk_factors']);
        $this->assertTrue($abkConfig['fields']['pengendalian']['jenis_vaksin']);
        $this->assertCount(19, KesehatanOrangRecord::JENIS_VAKSIN_OPTIONS);

        $bpConfig = KesehatanOrangRecord::getCategoryConfig(KesehatanOrangRecord::KATEGORI_BEROBAT_PENUMPANG);
        $this->assertSame(['Penumpang'], $bpConfig['fields']['jenis_pasien_options']);

        foreach (KesehatanOrangRecord::CATEGORY_CONFIGS as $cfg) {
            $this->assertFalse($cfg['fields']['pengendalian']['sks']);
            $this->assertTrue($cfg['fields']['sinkarkes_url']);
        }

        $this->actingAs($user)
            ->post('/kesehatan-orang/abk', [
                'wilker' => 'Wilayah Kerja Cirebon',
                'tanggal' => '2026-12-08',
                'nama_kapal' => 'KM. NUSANTARA',
                'nama' => 'RAHMAT HIDAYAT',
                'tanggal_lahir' => '1991-12-08',
                'icd_10' => 'A27.9',
                'diagnosis' => 'Leptospirosis, tidak spesifik',
                'jenis_vaksin' => 'Yellow Fever',
                'pemeriksaan_fisik' => json_encode(['Ikterik', 'Nyeri otot betis']),
                'latitude' => -6.7320,
                'longitude' => 108.5523,
                'lokasi_geotag' => 'Dermaga Muara Jati Cirebon',
                'sinkarkes_dokumen' => UploadedFile::fake()->create('sinkarkes-abk.pdf', 120, 'application/pdf'),
                'foto_dokumentasi' => [
                    UploadedFile::fake()->image('abk-lapangan.jpg', 800, 600),
                ],
            ])
            ->assertRedirect('/kesehatan-orang/abk');

        $abk = KesehatanOrangRecord::where('nama', 'RAHMAT HIDAYAT')->first();
        $this->assertNotNull($abk);
        $this->assertSame('35 Tahun', $abk->usia);
        $this->assertSame('Yellow Fever', $abk->jenis_vaksin);
        $this->assertSame(['Ikterik', 'Nyeri otot betis'], $abk->pemeriksaan_fisik);
        $this->assertEquals(-6.732, $abk->latitude);
        $this->assertEquals(108.5523, $abk->longitude);
        $this->assertSame('Dermaga Muara Jati Cirebon', $abk->lokasi_geotag);
        $this->assertNotNull($abk->sinkarkes_dokumen);
        Storage::disk('public')->assertExists($abk->sinkarkes_dokumen['path']);
        $this->assertCount(1, $abk->foto_dokumentasi);
        Storage::disk('public')->assertExists($abk->foto_dokumentasi[0]['path']);

        // Berobat Non Penumpang must ignore sks flag even if passed
        $this->actingAs($user)
            ->post('/kesehatan-orang/berobat-non-penumpang', [
                'wilker' => 'Wilayah Kerja Patimban',
                'tanggal' => '2026-12-08',
                'nama' => 'PETUGAS PELABUHAN',
                'tanggal_lahir' => '1996-06-08',
                'sks' => true,
            ])
            ->assertRedirect('/kesehatan-orang/berobat-non-penumpang');

        $nonPenumpang = KesehatanOrangRecord::where('nama', 'PETUGAS PELABUHAN')->first();
        $this->assertNotNull($nonPenumpang);
        $this->assertFalse($nonPenumpang->sks);
        $this->assertSame('30 Tahun', $nonPenumpang->usia);
    }

    public function test_icd10_search_endpoint_queries_full_who_catalog(): void
    {
        $this->get('/kesehatan-orang/icd10-search?q=A01')->assertRedirect('/login');

        $user = User::factory()->create();

        $res = $this->actingAs($user)
            ->getJson('/kesehatan-orang/icd10-search?q=A01.0');

        $res->assertStatus(200)
            ->assertJsonFragment(['code' => 'A01.0']);

        $textRes = $this->actingAs($user)
            ->getJson('/kesehatan-orang/icd10-search?q=kolera');

        $textRes->assertStatus(200)
            ->assertJsonFragment(['code' => 'A00.0']);
    }

    public function test_medical_staff_options_filter_by_jabatan_dokter_and_perawat(): void
    {
        $mockDuk = new class extends PrlDukService
        {
            public function getActiveDukEmployees(): array
            {
                return [
                    [
                        'id_data_pegawai' => 7,
                        'nama' => 'dr. AMRIYAH SUCI NURANI',
                        'nip' => '197605202005012003',
                        'id_unit_kerja' => 1,
                        'jabatan' => 'Dokter Ahli Madya (JFT)',
                    ],
                    [
                        'id_data_pegawai' => 38,
                        'nama' => 'DEDEH SUPRIATIN, AMK',
                        'nip' => '197708132001122001',
                        'id_unit_kerja' => 1,
                        'jabatan' => 'Perawat Penyelia (JFT)',
                    ],
                    [
                        'id_data_pegawai' => 23,
                        'nama' => 'BENEDECTUS BAYU, SKM',
                        'nip' => '197609282005011001',
                        'id_unit_kerja' => 1,
                        'jabatan' => 'Sanitarian Ahli Madya (JFT)',
                    ],
                ];
            }
        };

        $grouped = $mockDuk->getMedicalStaffOptions();
        $this->assertCount(1, $grouped['dokter']);
        $this->assertCount(1, $grouped['perawat']);
        $this->assertSame('dr. AMRIYAH SUCI NURANI', $grouped['dokter'][0]['nama']);
        $this->assertSame('Dokter Ahli Madya (JFT)', $grouped['dokter'][0]['jabatan']);
        $this->assertSame('DEDEH SUPRIATIN, AMK', $grouped['perawat'][0]['nama']);
        $this->assertSame('Perawat Penyelia (JFT)', $grouped['perawat'][0]['jabatan']);

        $this->app->instance(PrlDukService::class, $mockDuk);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/kesehatan-orang/pelatuk')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/PelayananIndex')
                ->where('petugasOptions.dokter.0.nama', 'dr. AMRIYAH SUCI NURANI')
                ->where('petugasOptions.perawat.0.nama', 'DEDEH SUPRIATIN, AMK')
            );
    }
}
