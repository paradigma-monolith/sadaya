<?php

namespace Tests\Feature;

use App\Models\SkriningTerintegrasi;
use App\Models\User;
use App\Services\PrlDukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SkriningTerintegrasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_skrining_terintegrasi(): void
    {
        $this->get('/kesehatan-orang/skrining-terintegrasi')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_skrining_terintegrasi_with_schema_and_doctors(): void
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
                ];
            }
        };

        $this->app->instance(PrlDukService::class, $mockDuk);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/kesehatan-orang/skrining-terintegrasi')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/SkriningTerintegrasiIndex')
                ->has('records.data')
                ->has('summary')
                ->has('formSchema.penjamah_makanan', 10)
                ->has('formSchema.faktor_risiko_ptm', 9)
                ->has('formSchema.skrining_tb', 7)
                ->has('formSchema.skrining_hiv_utama', 5)
                ->has('formSchema.skrining_hiv_lanjutan', 6)
                ->has('formSchema.skrining_jiwa', 4)
                ->has('formSchema.faktor_resiko_hati', 6)
                ->where('dokterOptions.0.nama', 'dr. AMRIYAH SUCI NURANI')
                ->count('dokterOptions', 1)
            );
    }

    public function test_store_update_delete_conditional_hiv_export_and_pdf_work(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        // Missing no_ktp (NIK) must fail validation
        $this->actingAs($user)
            ->post('/kesehatan-orang/skrining-terintegrasi', [
                'tempat' => 'Bandara Husein Sastranegara',
                'tanggal_periksa' => '2026-12-08',
                'nama_lengkap' => 'TANPA NIK',
            ])
            ->assertSessionHasErrors('no_ktp');

        $this->actingAs($user)
            ->post('/kesehatan-orang/skrining-terintegrasi', [
                'wilker' => 'POS Bandara Husen Sastranegara',
                'tempat' => 'Bandara Husein Sastranegara',
                'tanggal_periksa' => '2026-12-08',
                'no_ktp' => '3273010101900001',
                'nama_lengkap' => 'BUDI SANTOSO',
                'tanggal_lahir' => '1990-12-08',
                'jenis_kelamin' => 'Laki-laki',
                'pekerjaan' => 'Koki Katering Penerbangan',
                'is_penjamah_makanan' => true,
                'pendidikan' => 'Diploma (D1-D3)',
                'alamat' => 'Jl. Pajajaran No. 10 Bandung',
                'status_pernikahan' => 'Kawin',
                'no_telepon' => '081234567890',
                'riwayat_kesehatan_sekarang' => 'Sehat',
                'penjamah_makanan' => json_encode([
                    'q1' => ['jawaban' => 'Ya', 'ket' => ''],
                    'q10' => ['jawaban' => 'Ya', 'ket' => 'Aktif 2026'],
                ]),
                'faktor_risiko_ptm' => json_encode([
                    'q1' => ['jawaban' => 'Ya', 'jenis_rokok' => 'Konvensional', 'jangka_waktu' => '3 thn', 'jumlah_per_hari' => '4', 'ket' => ''],
                ]),
                'skrining_tb' => json_encode([
                    'q1' => ['jawaban' => 'Tidak', 'ket' => ''],
                ]),
                'skrining_hiv' => json_encode([
                    'utama' => [
                        'q1' => ['jawaban' => 'Ya', 'ket' => ''],
                        'q2' => ['jawaban' => 'Ya', 'ket' => ''],
                        'q3' => ['jawaban' => 'Ya', 'ket' => ''],
                        'q4' => ['jawaban' => 'Tidak', 'ket' => ''],
                        'q5' => ['jawaban' => 'Tidak', 'ket' => ''],
                    ],
                    'lanjutan' => [
                        'l1' => ['jawaban' => 'Ya', 'ket' => 'Periksa lanjut'],
                    ],
                ]),
                'tekanan_darah' => '120/80',
                'suhu' => '36.6',
                'tinggi_badan' => '170',
                'berat_badan' => '68',
                'lingkar_perut' => '82',
                'gula_darah' => '95',
                'asam_urat' => '5.1',
                'kolesterol' => '178',
                'rapid_hiv' => 'Non Reaktif',
                'personal_hygiene' => json_encode(['kulit' => 'Bersih']),
                'pemeriksaan_fisik_detail' => json_encode(['dada' => 'Normal']),
                'icd_10' => 'Z00.0',
                'diagnosa_medis' => 'General medical examination',
                'kesimpulan' => SkriningTerintegrasi::KESIMPULAN_FIT_WITH_NOTE,
                'rujukan_status' => 'YA',
                'rujukan_keterangan' => 'Konsultasi VCT Puskesmas',
                'resep_obat' => json_encode(['Vitamin B Complex 1x1', 'Paracetamol 500mg prn']),
                'dokter_pemeriksa' => 'dr. AMRIYAH SUCI NURANI',
                'latitude' => -6.9006,
                'longitude' => 107.5763,
                'lokasi_geotag' => 'POS Bandara Husen Sastranegara',
                'foto_dokumentasi' => [
                    UploadedFile::fake()->image('skrining.jpg', 640, 480),
                ],
            ])
            ->assertRedirect('/kesehatan-orang/skrining-terintegrasi');

        $record = SkriningTerintegrasi::where('nama_lengkap', 'BUDI SANTOSO')->first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('KO-SKR-20261208-', $record->registration_no);
        $this->assertSame('36 Tahun', $record->usia);
        $this->assertTrue($record->is_penjamah_makanan);
        $this->assertSame(3, $record->skrining_hiv['ya_count']);
        $this->assertSame('Ya', $record->skrining_hiv['lanjutan']['l1']['jawaban']);
        $this->assertSame(['Vitamin B Complex 1x1', 'Paracetamol 500mg prn'], $record->resep_obat);
        $this->assertCount(1, $record->foto_dokumentasi);
        Storage::disk('public')->assertExists($record->foto_dokumentasi[0]['path']);

        // Update when HIV utama Ya < 3 drops lanjutan
        $this->actingAs($user)
            ->put('/kesehatan-orang/skrining-terintegrasi/'.$record->id, [
                'tempat' => 'Kantor Induk BKK Bandung',
                'tanggal_periksa' => '2026-12-08',
                'no_ktp' => '3273010101900001',
                'nama_lengkap' => 'BUDI SANTOSO',
                'is_penjamah_makanan' => false,
                'skrining_hiv' => json_encode([
                    'utama' => [
                        'q1' => ['jawaban' => 'Tidak', 'ket' => ''],
                    ],
                    'lanjutan' => [
                        'l1' => ['jawaban' => 'Ya', 'ket' => 'Should clear'],
                    ],
                ]),
                'kesimpulan' => SkriningTerintegrasi::KESIMPULAN_FIT,
            ])
            ->assertRedirect('/kesehatan-orang/skrining-terintegrasi');

        $record->refresh();
        $this->assertFalse($record->is_penjamah_makanan);
        $this->assertSame(0, $record->skrining_hiv['ya_count']);
        $this->assertEmpty($record->skrining_hiv['lanjutan']);
        $this->assertSame(SkriningTerintegrasi::KESIMPULAN_FIT, $record->kesimpulan);

        // Export Excel
        $this->actingAs($user)
            ->get('/kesehatan-orang/skrining-terintegrasi/export')
            ->assertStatus(200)
            ->assertHeader(
                'content-type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );

        // Stream PDF
        $this->actingAs($user)
            ->get('/kesehatan-orang/skrining-terintegrasi/'.$record->id.'/pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Soft delete
        $this->actingAs($user)
            ->delete('/kesehatan-orang/skrining-terintegrasi/'.$record->id)
            ->assertRedirect('/kesehatan-orang/skrining-terintegrasi');

        $this->assertSoftDeleted('skrining_terintegrasis', ['id' => $record->id]);
    }

    public function test_public_skrining_terintegrasi_submission_receipt_and_pdf_work_without_login(): void
    {
        $this->get('/public_skrining')->assertRedirect('/skrining-terintegrasi');
        $this->get('/public_skrining_terintegrasi')->assertRedirect('/skrining-terintegrasi');

        $this->get('/skrining-terintegrasi?wilker=Wilayah%20Kerja%20Cirebon')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/PublicSkriningForm')
                ->where('initialWilker', 'Wilayah Kerja Cirebon')
                ->where('submitUrl', '/skrining-terintegrasi/submit')
                ->has('formSchema.skrining_tb', 7)
            );

        $response = $this->post('/skrining-terintegrasi/submit', [
            'wilker' => 'Wilayah Kerja Cirebon',
            'tempat' => 'Pelabuhan Cirebon',
            'tanggal_periksa' => '2026-12-09',
            'no_ktp' => '3209010101850002',
            'nama_lengkap' => 'SITI AMINAH',
            'tanggal_lahir' => '1985-05-01',
            'jenis_kelamin' => 'Perempuan',
            'pekerjaan' => 'Penjamah Makanan Katering',
            'is_penjamah_makanan' => true,
            'skrining_tb' => json_encode([
                'q1' => ['jawaban' => 'Tidak', 'ket' => ''],
            ]),
        ]);

        $record = SkriningTerintegrasi::where('no_ktp', '3209010101850002')->first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('KO-SKR-20261209-', $record->registration_no);
        $this->assertNull($record->kesimpulan);
        $this->assertTrue($record->is_penjamah_makanan);

        $response->assertRedirect('/skrining-terintegrasi/receipt/'.$record->registration_no);

        $this->get('/skrining-terintegrasi/receipt/'.$record->registration_no)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('KesehatanOrang/PublicSkriningReceipt')
                ->where('record.registration_no', $record->registration_no)
            );

        $this->get('/skrining-terintegrasi/pdf/'.$record->registration_no)
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }
}
