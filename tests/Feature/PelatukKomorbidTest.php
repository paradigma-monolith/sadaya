<?php

namespace Tests\Feature;

use App\Models\PelatukKomorbid;
use App\Models\PelatukKomorbidMedicine;
use App\Models\User;
use App\Services\PrlDukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PelatukKomorbidTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_admin_komorbid_tab(): void
    {
        $this->get('/kesehatan-orang/komorbid')->assertRedirect('/login');
        $this->get('/kesehatan-orang/pelatuk?tab=komorbid')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_komorbid_tab_and_crud_export_pdf(): void
    {
        $mockDuk = new class extends PrlDukService
        {
            public function getActiveDukEmployees(): array
            {
                return [
                    [
                        'id_data_pegawai' => 11,
                        'nama' => 'dr. nadindra',
                        'nip' => '198801012015012001',
                        'id_unit_kerja' => 1,
                        'jabatan' => 'Dokter Pertama',
                    ],
                ];
            }
        };
        $this->app->instance(PrlDukService::class, $mockDuk);
        $user = User::factory()->create();

        foreach (['/kesehatan-orang/pelatuk?tab=komorbid', '/kesehatan-orang/komorbid'] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('KesehatanOrang/PelatukKomorbidIndex')
                    ->has('records.data')
                    ->has('summary')
                    ->where('dokterOptions.0.nama', 'dr. nadindra')
                    ->where('publicFormPath', '/komorbid')
                );
        }

        // Store internal komorbid record
        $this->actingAs($user)
            ->post('/kesehatan-orang/komorbid', [
                'wilker' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)',
                'tanggal' => '2026-12-09',
                'nama' => 'KARTIKA NINGRUM',
                'jenis_kelamin' => 'P',
                'umur' => 43,
                'satuan_umur' => 'Tahun',
                'jenis_vaksin' => 'MENINGITIS, IPV',
                'tujuan_negara' => 'ARAB SAUDI',
                'ht' => true,
                'dm' => false,
                'sistol' => 180,
                'diastol' => 110,
                'heart_rate' => 79,
                'edukasi' => true,
                'pemberian_obat' => 'AMLODIPIN 10 MG',
                'rujukan' => false,
                'status_vaksin' => PelatukKomorbid::STATUS_LAIK,
                'dokter_penanggung_jawab' => 'dr. nadindra',
            ])
            ->assertRedirect('/kesehatan-orang/komorbid');

        $record = PelatukKomorbid::first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('KO-KMB-20261209-', $record->registration_no);
        $this->assertSame('internal', $record->source);
        $this->assertTrue($record->ht);
        $this->assertFalse($record->dm);
        $this->assertSame('43 Tahun', $record->umur_label);

        // Update record
        $this->actingAs($user)
            ->put('/kesehatan-orang/komorbid/'.$record->id, [
                'wilker' => 'Wilayah Kerja Cirebon',
                'tanggal' => '2026-12-09',
                'nama' => 'KARTIKA NINGRUM UPDATED',
                'jenis_kelamin' => 'P',
                'umur' => 43,
                'satuan_umur' => 'Tahun',
                'ht' => true,
                'rujukan' => true,
                'status_vaksin' => PelatukKomorbid::STATUS_TUNDA,
            ])
            ->assertRedirect('/kesehatan-orang/komorbid');

        $record->refresh();
        $this->assertSame('KARTIKA NINGRUM UPDATED', $record->nama);
        $this->assertSame(PelatukKomorbid::STATUS_TUNDA, $record->status_vaksin);
        $this->assertTrue($record->rujukan);

        // PDF & Excel export
        $this->actingAs($user)
            ->get('/kesehatan-orang/komorbid/'.$record->id.'/pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get('/kesehatan-orang/komorbid/export')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Delete
        $this->actingAs($user)
            ->delete('/kesehatan-orang/komorbid/'.$record->id)
            ->assertRedirect('/kesehatan-orang/komorbid');

        $this->assertSoftDeleted('pelatuk_komorbids', ['id' => $record->id]);
    }

    public function test_public_komorbid_submission_receipt_and_pdf_work_without_login(): void
    {
        $this->get('/public_komorbid')->assertRedirect('/komorbid');

        $this->get('/komorbid?wilker=Wilayah%20Kerja%20Indramayu')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/PublicKomorbidForm')
                ->where('initialWilker', 'Wilayah Kerja Indramayu')
                ->where('submitUrl', '/komorbid/submit')
            );

        $response = $this->post('/komorbid/submit', [
            'wilker' => 'Wilayah Kerja Indramayu',
            'tanggal' => '2026-12-09',
            'nama' => 'MUSTAKIM SIWAN',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1970-01-01',
            'jenis_vaksin' => 'MENINGITIS, IPV',
            'tujuan_negara' => 'ARAB SAUDI',
            'ht' => true,
            'riwayat_penyakit_lainnya' => 'Kolesterol ringan',
            'terapi_obat_dikonsumsi' => 'Amlodipine 5mg',
        ]);

        $record = PelatukKomorbid::where('source', PelatukKomorbid::SOURCE_PUBLIC)->first();
        $this->assertNotNull($record);
        $this->assertSame(PelatukKomorbid::STATUS_MENUNGGU, $record->status_vaksin);
        $this->assertSame(56.0, $record->umur);
        $this->assertTrue($record->ht);

        $response->assertRedirect('/komorbid/receipt/'.$record->registration_no);

        $this->get('/komorbid/receipt/'.$record->registration_no)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/PublicKomorbidReceipt')
                ->where('record.registration_no', $record->registration_no)
            );

        $this->get('/komorbid/pdf/'.$record->registration_no)
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_excel_importer_parses_multisheet_komorbid_workbook(): void
    {
        $user = User::factory()->create();

        $ss = new Spreadsheet();
        $sheet1 = $ss->getActiveSheet();
        $sheet1->setTitle('BALAI KARKES BANDUNG');
        $sheet1->setCellValue('A1', 'REKAP KOMORBID VAKSINASI');
        $sheet1->setCellValue('A4', 'TAHUN 2026');
        $sheet1->fromArray([
            'NO', 'NAMA', 'NAMA', 'TANGGAL (KLIK 2X DI TABEL)', 'JENIS KELAMIN', 'UMUR', 'SATUAN',
            'JENIS VAKSIN', 'TUJUAN NEGARA', 'SUHU >37,5', 'ASMA', 'HT', 'DM', 'JANTUNG',
            'AUTOIMUN', 'GINJAL', 'TB', 'RIWAYAT PENYAKIT LAINNYA', 'TERAPI YANG DILAKUKAN ATAU OBAT YANG DIKONSUMSI',
            'SISTOL', 'DIASTOL', 'HEART RATE', 'RR', 'SPO2', 'GDS', 'PEMERIKSAAN LAINNYA', 'EDUKASI',
            'PEMEBERIAN OBAT/PENATALAKSANAAN', 'KETERANGAN LAINNYA', 'RUJUKAN', 'STATUS VAKSIN', 'DOKTER PENANGGUNG JAWAB',
        ], null, 'A6');
        $sheet1->setCellValue('A7', 'JANUARI');
        $sheet1->fromArray([
            1, '', 'FARUQ*', '2 January 2026', 'L', '24 BLN', 'Bulan', 'MENINGITIS, IPV', 'ARAB SAUDI',
            'TIDAK', 'TIDAK', false, false, true, false, 'TIDAK', 'TIDAK', 'KONSUL VAKSIN POLIO', '',
            '204/95', 95, '', '', 99, '', '', true, '', '', false, 'LAIK VAKSIN', 'dr. nadindra',
        ], null, 'A8');

        $sheet2 = $ss->createSheet();
        $sheet2->setTitle('WILKER CIREBON');
        $sheet2->setCellValue('A4', 'TAHUN 2026');
        $sheet2->fromArray([
            'NO', 'NAMA', 'TANGGAL (KLIK 2X DI TABEL)', 'JENIS KELAMIN', 'UMUR', 'SATUAN',
            'JENIS VAKSIN', 'TUJUAN NEGARA', 'SUHU >37,5', 'ASMA', 'HT', 'DM', 'JANTUNG',
            'AUTOIMUN', 'GINJAL', 'TB', 'RIWAYAT PENYAKIT LAINNYA', 'TERAPI', 'SISTOL', 'DIASTOL',
            'HEART RATE', 'RR', 'SPO2', 'GDS', 'PEMERIKSAAN LAINNYA', 'EDUKASI', 'PEMEBERIAN OBAT',
            'KETERANGAN LAINNYA', 'RUJUKAN', 'STATUS VAKSIN', 'DOKTER PENANGGUNG JAWAB',
        ], null, 'A5');
        $sheet2->setCellValue('A6', 'FEBRUARI');
        $sheet2->fromArray([
            1, 'HELMI YUNIAWAN', '02/02/2026', 'LAKI - LAKI', 51, 'Tahun', 'YELLOW FEVER', 'NON ARAB SAUDI',
            'TIDAK', 'TIDAK', 'YA', 'TIDAK', 'TIDAK', 'TIDAK', 'TIDAK', 'TIDAK', '', '',
            165, 100, '', '', '', '', '', 'TER EDUKASI', 'AMLODIPIN 5 MG', '', 'TIDAK DIRUJUK', 'LAIK VAKSIN', 'dr. Widy Astuti',
        ], null, 'A7');

        $dir = storage_path('framework/testing');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $tmpPath = $dir.'/komorbid_test_'.uniqid().'.xlsx';
        (new Xlsx($ss))->save($tmpPath);

        try {
            $upload = new UploadedFile(
                $tmpPath,
                'komorbid.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($user)
                ->post('/kesehatan-orang/komorbid/import', ['file' => $upload])
                ->assertRedirect('/kesehatan-orang/komorbid');

            $this->assertDatabaseCount('pelatuk_komorbids', 2);

            $faruq = PelatukKomorbid::where('nama', 'FARUQ')->first();
            $this->assertNotNull($faruq);
            $this->assertSame('Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)', $faruq->wilker);
            $this->assertSame('24 Bulan', $faruq->umur_label);
            $this->assertSame(204, $faruq->sistol);
            $this->assertSame(95, $faruq->diastol);
            $this->assertTrue($faruq->jantung);

            $helmi = PelatukKomorbid::where('nama', 'HELMI YUNIAWAN')->first();
            $this->assertNotNull($helmi);
            $this->assertSame('Wilayah Kerja Cirebon', $helmi->wilker);
            $this->assertTrue($helmi->ht);
            $this->assertTrue($helmi->edukasi);
            $this->assertFalse($helmi->rujukan);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_medicine_master_crud_and_dropdown_filtering(): void
    {
        $user = User::factory()->create();

        // Default seeded medicines present on migration
        $this->assertGreaterThan(0, PelatukKomorbidMedicine::count());

        $this->actingAs($user)
            ->post('/kesehatan-orang/komorbid/medicines', [
                'nama' => 'nifedipine 10 mg',
                'kategori' => 'Antihipertensi',
                'sort_order' => 5,
            ])
            ->assertRedirect('/kesehatan-orang/komorbid');

        $med = PelatukKomorbidMedicine::where('nama', 'NIFEDIPINE 10 MG')->first();
        $this->assertNotNull($med);
        $this->assertTrue($med->is_active);

        // Appears in both admin suggestions and public form suggestions
        $this->actingAs($user)
            ->get('/kesehatan-orang/komorbid')
            ->assertInertia(fn (Assert $page) => $page
                ->where('pemberianObatSuggestions.0.nama', 'NIFEDIPINE 10 MG')
                ->where('medicineOptions.0.nama', 'NIFEDIPINE 10 MG')
            );

        // Deactivate medicine and confirm it drops out of active suggestions while staying in medicineOptions
        $this->actingAs($user)
            ->put('/kesehatan-orang/komorbid/medicines/'.$med->id, [
                'nama' => 'NIFEDIPINE 20 MG',
                'kategori' => 'Antihipertensi',
                'sort_order' => 5,
                'is_active' => false,
            ])
            ->assertRedirect('/kesehatan-orang/komorbid');

        $med->refresh();
        $this->assertSame('NIFEDIPINE 20 MG', $med->nama);
        $this->assertFalse($med->is_active);

        $this->actingAs($user)
            ->get('/kesehatan-orang/komorbid')
            ->assertInertia(fn (Assert $page) => $page
                ->where('medicineOptions.0.nama', 'NIFEDIPINE 20 MG')
                ->where('medicineOptions.0.is_active', false)
                ->where('pemberianObatSuggestions', fn ($items) => collect($items)->doesntContain('nama', 'NIFEDIPINE 20 MG'))
            );

        // Delete medicine
        $this->actingAs($user)
            ->delete('/kesehatan-orang/komorbid/medicines/'.$med->id)
            ->assertRedirect('/kesehatan-orang/komorbid');

        $this->assertDatabaseMissing('pelatuk_komorbid_medicines', ['id' => $med->id]);
    }
}
