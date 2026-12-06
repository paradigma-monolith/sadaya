<?php

namespace Tests\Feature;

use App\Models\PrlInspeksiHsbu;
use App\Models\PrlInspeksiSab;
use App\Models\PrlInspeksiTpp;
use App\Models\PrlSiveraVektor;
use App\Models\PrlTpp;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrlAndSiveraTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanitasi_and_sivera_require_authentication(): void
    {
        $this->get('/sanitasi-lingkungan')->assertRedirect(route('login'));
        $this->get('/sivera')->assertRedirect(route('login'));
        $this->get('/prl')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_render_sanitasi_lingkungan_tabs_and_prl_alias(): void
    {
        $user = User::factory()->create();

        foreach ([
            '/sanitasi-lingkungan',
            '/sanitasi-lingkungan/tpp',
            '/sanitasi-lingkungan/sab',
            '/sanitasi-lingkungan/hsbu',
            '/prl',
        ] as $url) {
            $this->actingAs($user)->get($url)->assertStatus(200);
        }
    }

    public function test_authenticated_user_can_create_tpp_sarana_inspeksi_and_delete(): void
    {
        $user = User::factory()->create();

        $saranaRes = $this->actingAs($user)->postJson('/sanitasi-lingkungan/tpp', [
            'wilker' => 'Induk BKK Bandung',
            'nama_tpp' => 'Kantin Sehat Terminal A',
            'penanggung_jawab' => 'Budi Santoso',
            'jml_karyawan' => '12',
            'kapasitas_produksi' => '150 porsi/hari',
        ]);

        $saranaRes->assertStatus(200)->assertJson([
            'success' => true,
        ]);

        $tpp = PrlTpp::where('nama_tpp', 'Kantin Sehat Terminal A')->first();
        $this->assertNotNull($tpp);

        $inspRes = $this->actingAs($user)->postJson('/sanitasi-lingkungan/inspeksi/tpp', [
            'wilker' => 'Induk BKK Bandung',
            'tanggal_inspeksi' => now()->toDateString(),
            'nama_tpp' => 'Kantin Sehat Terminal A',
            'prl_tpp_id' => $tpp->id,
            'nama_pemeriksa' => $user->name,
            'hasil' => 86,
            'tingkat_risiko' => 'Rendah',
            'kesimpulan' => 'Memenuhi syarat higiene sanitasi',
        ]);

        $inspRes->assertStatus(200)->assertJson([
            'success' => true,
        ]);

        $inspId = $inspRes->json('data.id');
        $this->assertDatabaseHas('prl_inspeksi_tpp', [
            'id' => $inspId,
            'prl_tpp_id' => $tpp->id,
            'tingkat_risiko' => 'Rendah',
        ]);

        $this->actingAs($user)
            ->deleteJson("/sanitasi-lingkungan/inspeksi/tpp/{$inspId}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertNull(PrlInspeksiTpp::find($inspId));
    }

    public function test_authenticated_user_can_crud_sivera_surveillance_and_pengendalian(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/sivera')->assertStatus(200);

        $createRes = $this->actingAs($user)->postJson('/sivera', [
            'jenis_vektor' => 'Lalat',
            'wilker' => 'Wilker Cirebon',
            'lokasi' => 'Area TPS Pelabuhan',
            'tanggal' => now()->toDateString(),
            'parameter_utama' => 'Fly Grill Index',
            'nilai_indeks' => 4.2,
            'baku_mutu_status' => 'Melebihi Baku Mutu',
            'tindakan_pengendalian' => 'Larvasidasi awal',
        ]);

        $createRes->assertStatus(200)->assertJson(['success' => true]);
        $id = $createRes->json('data.id');

        $controlRes = $this->actingAs($user)->postJson("/sivera/{$id}/pengendalian", [
            'tindakan_pengendalian' => 'Penyemprotan residual dan sanitasi TPS',
            'pengendalian_detail' => [
                'metode' => 'ULV & kebersihan lingkungan',
                'petugas' => $user->name,
            ],
        ]);

        $controlRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('prl_sivera_vektor', [
            'id' => $id,
            'tindakan_pengendalian' => 'Penyemprotan residual dan sanitasi TPS',
        ]);

        $this->actingAs($user)
            ->deleteJson("/sivera/{$id}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertNull(PrlSiveraVektor::find($id));
    }

    public function test_sanitasi_lingkungan_loads_active_duk_pegawai_without_splitting_title_commas(): void
    {
        Schema::dropIfExists('data_pegawai');
        Schema::create('data_pegawai', function (Blueprint $table) {
            $table->integer('id_data_pegawai')->primary();
            $table->string('nama');
            $table->string('nip')->nullable();
            $table->unsignedInteger('id_unit_kerja')->nullable();
            $table->string('status_bekerja')->default('Aktif');
        });

        DB::table('data_pegawai')->insert([
            ['id_data_pegawai' => 35, 'nama' => 'SIRA ELKO, S.K.M, M.K.M.', 'nip' => '198304062008121003', 'id_unit_kerja' => 13, 'status_bekerja' => 'Aktif'],
            ['id_data_pegawai' => 63, 'nama' => 'LISDA DARYATI', 'nip' => '199005252012122001', 'id_unit_kerja' => 13, 'status_bekerja' => 'Aktif'],
            ['id_data_pegawai' => 2, 'nama' => 'EX PEGAWAI', 'nip' => '197001012000011001', 'id_unit_kerja' => 13, 'status_bekerja' => 'Tidak Aktif'],
        ]);

        Config::set('services.sukma.simply_connection', 'sqlite');
        Cache::forget('prl:duk_pegawai:sqlite');

        $user = User::factory()->create();

        PrlInspeksiTpp::create([
            'wilker' => 'Induk BKK Bandung',
            'tanggal_inspeksi' => now()->toDateString(),
            'nama_tpp' => 'Resto Bandara',
            'nama_pemeriksa' => 'SIRA ELKO, S.K.M, M.K.M.; LISDA DARYATI',
            'hasil' => 3,
            'tingkat_risiko' => 'Rendah',
        ]);

        $this->actingAs($user)
            ->get('/sanitasi-lingkungan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('SanitasiLingkungan/Index')
                ->has('duk_pegawai', 2)
                ->where('duk_pegawai.0.nama', 'LISDA DARYATI')
                ->where('duk_pegawai.1.nama', 'SIRA ELKO, S.K.M, M.K.M.')
                ->where('pemeriksa_options', fn ($opts) => collect($opts)->contains('SIRA ELKO, S.K.M, M.K.M.')
                    && ! collect($opts)->contains('SIRA ELKO'))
            );
    }

    public function test_sanitasi_lingkungan_saves_multiple_duk_inspectors_with_separate_signatures_and_renders_split_pdf(): void
    {
        $user = User::factory()->create();
        $sigOne = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $sigTwo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        $inspRes = $this->actingAs($user)->postJson('/sanitasi-lingkungan/inspeksi/sab', [
            'wilker' => 'Wilayah Kerja Patimban',
            'tanggal_inspeksi' => '2026-12-06',
            'nama_sab' => 'Reservoir Dermaga',
            'hasil' => 10,
            'tingkat_risiko' => 'Rendah',
            'ttd_pemeriksa' => [
                [
                    'id_data_pegawai' => 35,
                    'nama' => 'SIRA ELKO, S.K.M, M.K.M.',
                    'nip' => '198304062008121003',
                    'ttd' => $sigOne,
                ],
                [
                    'id_data_pegawai' => 63,
                    'nama' => 'LISDA DARYATI',
                    'nip' => '199005252012122001',
                    'ttd' => $sigTwo,
                ],
            ],
        ]);

        $inspRes->assertStatus(200)->assertJson(['success' => true]);

        $sabId = $inspRes->json('data.id');
        $saved = PrlInspeksiSab::findOrFail($sabId);
        $this->assertSame('SIRA ELKO, S.K.M, M.K.M.; LISDA DARYATI', $saved->nama_pemeriksa);
        $this->assertCount(2, $saved->ttd_pemeriksa);
        $this->assertSame($sigOne, $saved->ttd_pemeriksa[0]['ttd']);
        $this->assertSame($sigTwo, $saved->ttd_pemeriksa[1]['ttd']);

        $html = view('pdf.prl_inspeksi', [
            'type' => 'sab',
            'title' => 'Laporan Inspeksi Sanitasi Sarana Air Bersih (SAB)',
            'item' => $saved,
            'kop' => null,
            'inspectors' => $saved->ttd_pemeriksa,
        ])->render();

        $this->assertSame(2, substr_count($html, 'class="signature-cell"'));
        $this->assertStringContainsString('Petugas Pemeriksa Sanitasi 1,', $html);
        $this->assertStringContainsString('Petugas Pemeriksa Sanitasi 2,', $html);
        $this->assertStringContainsString('NIP. 198304062008121003', $html);
        $this->assertStringContainsString('NIP. 199005252012122001', $html);

        $pdfRes = $this->actingAs($user)->get("/sanitasi-lingkungan/inspeksi/sab/{$sabId}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }

    public function test_authenticated_user_can_update_tpp_sab_and_hsbu_inspections(): void
    {
        $user = User::factory()->create();

        $tpp = PrlInspeksiTpp::create([
            'wilker' => 'Induk BKK Bandung',
            'tanggal_inspeksi' => '2026-12-01',
            'nama_tpp' => 'Kantin Awal',
            'nama_pemeriksa' => 'PETUGAS AWAL',
            'hasil' => 5,
            'tingkat_risiko' => 'Rendah',
        ]);

        $sab = PrlInspeksiSab::create([
            'wilker' => 'Induk BKK Bandung',
            'tanggal_inspeksi' => '2026-12-01',
            'nama_sab' => 'Tandon Awal',
            'nama_pemeriksa' => 'PETUGAS AWAL',
            'hasil' => 10,
            'tingkat_risiko' => 'Rendah',
        ]);

        $hsbu = PrlInspeksiHsbu::create([
            'wilker' => 'Induk BKK Bandung',
            'tanggal_inspeksi' => '2026-12-01',
            'nama_gedung' => 'Gedung Awal',
            'nama_pemeriksa' => 'PETUGAS AWAL',
            'total' => 850,
            'tingkat_risiko' => 'Rendah',
        ]);

        $inspectors = [
            ['id_data_pegawai' => 35, 'nama' => 'SIRA ELKO, S.K.M, M.K.M.', 'nip' => '198304062008121003', 'ttd' => 'data:image/png;base64,AAA'],
            ['id_data_pegawai' => 63, 'nama' => 'LISDA DARYATI', 'nip' => '199005252012122001', 'ttd' => 'data:image/png;base64,BBB'],
        ];

        $this->actingAs($user)
            ->putJson("/sanitasi-lingkungan/inspeksi/tpp/{$tpp->id}", [
                'wilker' => 'Wilayah Kerja Cirebon',
                'tanggal_inspeksi' => '2026-12-06',
                'nama_tpp' => 'Kantin Diperbarui',
                'hasil' => 12,
                'tingkat_risiko' => 'Sedang',
                'kesimpulan' => 'Perlu perbaikan ringan',
                'ttd_pemeriksa' => $inspectors,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $tpp->refresh();
        $this->assertSame('Kantin Diperbarui', $tpp->nama_tpp);
        $this->assertSame('SIRA ELKO, S.K.M, M.K.M.; LISDA DARYATI', $tpp->nama_pemeriksa);
        $this->assertCount(2, $tpp->ttd_pemeriksa);

        $this->actingAs($user)
            ->putJson("/sanitasi-lingkungan/inspeksi/sab/{$sab->id}", [
                'wilker' => 'Wilayah Kerja Patimban',
                'tanggal_inspeksi' => '2026-12-06',
                'nama_sab' => 'Tandon Diperbarui',
                'hasil' => 40,
                'tingkat_risiko' => 'Sedang',
                'ttd_pemeriksa' => $inspectors,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSame('Tandon Diperbarui', $sab->fresh()->nama_sab);
        $this->assertCount(2, $sab->fresh()->ttd_pemeriksa);

        $this->actingAs($user)
            ->putJson("/sanitasi-lingkungan/inspeksi/hsbu/{$hsbu->id}", [
                'wilker' => 'Bandara Kertajati',
                'tanggal_inspeksi' => '2026-12-06',
                'nama_gedung' => 'Gedung Diperbarui',
                'total' => 600,
                'tingkat_risiko' => 'Sedang',
                'ttd_pemeriksa' => $inspectors,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSame('Gedung Diperbarui', $hsbu->fresh()->nama_gedung);
        $this->assertCount(2, $hsbu->fresh()->ttd_pemeriksa);
    }
}
