<?php

namespace Tests\Feature;

use App\Models\KesehatanOrangRecord;
use App\Models\PelatukRujukan;
use App\Models\User;
use App\Services\PrlDukService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PelatukRujukanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_pelatuk_form_rujukan(): void
    {
        $this->get('/kesehatan-orang/form-rujukan')->assertRedirect('/login');
        $this->get('/kesehatan-orang/pelatuk?tab=form-rujukan')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_form_rujukan_tab_inside_pelatuk(): void
    {
        $mockDuk = new class extends PrlDukService
        {
            public function getActiveDukEmployees(): array
            {
                return [
                    [
                        'id_data_pegawai' => 7,
                        'nama' => 'dr. AMRIYAH SN',
                        'nip' => '197605202005012003',
                        'id_unit_kerja' => 1,
                        'jabatan' => 'Dokter Ahli Madya (JFT)',
                    ],
                ];
            }
        };

        $this->app->instance(PrlDukService::class, $mockDuk);
        $user = User::factory()->create();

        KesehatanOrangRecord::create([
            'registration_no' => 'KO-ABK-20261209-0001',
            'kategori' => KesehatanOrangRecord::KATEGORI_ABK,
            'wilker' => 'Wilayah Kerja Cirebon',
            'tanggal' => '2026-12-09',
            'nama' => 'ANDI ABK',
            'diagnosis' => 'Febris',
            'rujuk' => 'RSUD Gunung Jati',
        ]);

        foreach (['/kesehatan-orang/pelatuk?tab=form-rujukan', '/kesehatan-orang/form-rujukan'] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('KesehatanOrang/PelatukRujukanIndex')
                    ->has('records.data')
                    ->has('summary')
                    ->where('dokterOptions.0.nama', 'dr. AMRIYAH SN')
                    ->where('dokterOptions.0.nip', '197605202005012003')
                    ->has('recentPelatukPatients', 1)
                );
        }
    }

    public function test_store_update_pdf_export_and_delete_for_rujukan_and_penolakan(): void
    {
        $user = User::factory()->create();

        // 1. Surat Rujukan
        $this->actingAs($user)
            ->post('/kesehatan-orang/form-rujukan', [
                'jenis_formulir' => PelatukRujukan::JENIS_RUJUKAN,
                'wilker' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)',
                'kode_faskes' => '32731200001',
                'tempat_surat' => 'Bandung',
                'tanggal_surat' => '2026-12-09',
                'faskes_tujuan' => 'RSUP Dr. Hasan Sadikin Bandung',
                'nama_pasien' => 'BUDI SANTOSO',
                'nik' => '3273010101900001',
                'tanggal_lahir' => '1990-12-09',
                'jenis_kelamin' => 'L',
                'pekerjaan' => 'Karyawan Swasta',
                'alamat' => 'Jl. Cikapayang No. 5 Bandung',
                'no_hp' => '08123456789',
                'hasil_pemeriksaan' => 'TD 160/100 mmHg, nyeri kepala hebat',
                'permintaan_bantuan' => 'Konsultasi penyakit dalam & CT Scan kepala',
                'icd_10' => 'I10',
                'diagnosa_kerja' => 'Hipertensi Grade II',
                'terapi_diberikan' => 'Captopril 25mg sublingual',
                'dokter_pemeriksa' => 'dr. AMRIYAH SN',
                'nip_dokter' => '197605202005012003',
            ])
            ->assertRedirect('/kesehatan-orang/form-rujukan');

        $rujukan = PelatukRujukan::where('jenis_formulir', PelatukRujukan::JENIS_RUJUKAN)->first();
        $this->assertNotNull($rujukan);
        $this->assertStringStartsWith('KO-RJ-20261209-', $rujukan->registration_no);
        $this->assertSame('36 Tahun', $rujukan->usia);
        $this->assertSame('RSUP Dr. Hasan Sadikin Bandung', $rujukan->faskes_tujuan);

        // Stream Rujukan PDF
        $this->actingAs($user)
            ->get('/kesehatan-orang/form-rujukan/'.$rujukan->id.'/pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // 2. Surat Pernyataan Menolak Rujukan
        $this->actingAs($user)
            ->post('/kesehatan-orang/form-rujukan', [
                'jenis_formulir' => PelatukRujukan::JENIS_PENOLAKAN,
                'wilker' => 'POS Bandara Husen Sastranegara',
                'tanggal_surat' => '2026-12-09',
                'nama_pasien' => 'SITI AMINAH',
                'nik' => '3273010101850002',
                'tanggal_lahir' => '1985-12-09',
                'jenis_kelamin' => 'P',
                'pekerjaan' => 'Wiraswasta',
                'alamat' => 'Bandung',
                'no_hp' => '08198765432',
                'diagnosa_kerja' => 'Vertigo Akut',
                'hubungan_pernyataan' => 'suami',
                'nama_penandatangan' => 'AHMAD WALINYA',
                'dokter_pemeriksa' => 'dr. AMRIYAH SN',
                'nip_dokter' => '197605202005012003',
            ])
            ->assertRedirect('/kesehatan-orang/form-rujukan');

        $penolakan = PelatukRujukan::where('jenis_formulir', PelatukRujukan::JENIS_PENOLAKAN)->first();
        $this->assertNotNull($penolakan);
        $this->assertStringStartsWith('KO-MRJ-20261209-', $penolakan->registration_no);
        $this->assertSame('suami', $penolakan->hubungan_pernyataan);
        $this->assertSame('AHMAD WALINYA', $penolakan->nama_penandatangan);

        // Stream Penolakan PDF
        $this->actingAs($user)
            ->get('/kesehatan-orang/form-rujukan/'.$penolakan->id.'/pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Update
        $this->actingAs($user)
            ->put('/kesehatan-orang/form-rujukan/'.$rujukan->id, [
                'jenis_formulir' => PelatukRujukan::JENIS_RUJUKAN,
                'wilker' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)',
                'tanggal_surat' => '2026-12-09',
                'nama_pasien' => 'BUDI SANTOSO',
                'faskes_tujuan' => 'RS Santosa Kebon Jati',
            ])
            ->assertRedirect('/kesehatan-orang/form-rujukan');

        $rujukan->refresh();
        $this->assertSame('RS Santosa Kebon Jati', $rujukan->faskes_tujuan);

        // Export Excel
        $this->actingAs($user)
            ->get('/kesehatan-orang/form-rujukan/export')
            ->assertStatus(200)
            ->assertHeader(
                'content-type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );

        // Delete
        $this->actingAs($user)
            ->delete('/kesehatan-orang/form-rujukan/'.$rujukan->id)
            ->assertRedirect('/kesehatan-orang/form-rujukan');

        $this->assertSoftDeleted('pelatuk_rujukans', ['id' => $rujukan->id]);
    }
}
