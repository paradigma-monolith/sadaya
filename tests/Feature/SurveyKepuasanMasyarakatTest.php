<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SukmaIpakService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SurveyKepuasanMasyarakatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_skm_page(): void
    {
        $this->get('/layanan-publik/skm')->assertRedirect('/login');
    }

    public function test_authenticated_user_renders_skm_fallback_when_external_db_is_absent(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/layanan-publik/skm')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('LayananPublik/Skm/Index')
                ->where('skm.source', 'snapshot')
                ->where('skm.summary.ikm_mutu', 'A')
                ->has('skm.unsur_scores', 9)
                ->has('skm.conversion_scale', 4)
            );

        $exportRes = $this->actingAs($user)->get('/layanan-publik/skm/export');
        $exportRes->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportRes->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $exportRes->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $exportRes->streamedContent());
    }

    public function test_skm_aggregates_live_tables_accurately_with_deduplication_and_ratings(): void
    {
        $this->createMockSukmaTables();
        Config::set('services.sukma.connection', 'sqlite');
        Config::set('services.sukma.simply_connection', 'sqlite');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/layanan-publik/skm?tanggal_awal=2026-11-01&tanggal_akhir=2026-11-30')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('LayananPublik/Skm/Index')
                ->where('skm.source', 'live')
                ->where('skm.summary.total_responden', 2)
                ->where('skm.summary.krisan_count', 1)
                ->where('skm.summary.rating_count', 1)
                ->where('skm.respondents.total', 2)
                ->where('skm.unsur_scores.0.no', 'U1')
                ->where('skm.unsur_scores.0.nrr', 3.5)
                ->where('skm.officer_ratings.0.nama_pegawai', 'dr. Siti Rahma')
                ->where('skm.krisan_list.0.saran', 'Pertahankan antrean cepat.')
            );
    }

    public function test_guest_is_redirected_from_ipak_page(): void
    {
        $this->get('/layanan-publik/ipak')->assertRedirect('/login');
    }

    public function test_authenticated_user_renders_ipak_fallback_and_excel_export_when_external_db_is_absent(): void
    {
        $user = User::factory()->create();
        Config::set('services.sukma.connection', 'missing_sukma_conn');
        Config::set('services.sukma.simply_connection', 'missing_simply_conn');

        $this->actingAs($user)
            ->get('/layanan-publik/ipak')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('LayananPublik/Ipak/Index')
                ->where('ipak.source', 'snapshot')
                ->where('ipak.summary.total_responden', 166)
                ->where('ipak.summary.perempuan', 86)
                ->where('ipak.summary.laki_laki', 80)
                ->has('ipak.item_scores', 13)
            );

        $exportResponse = $this->actingAs($user)->get('/layanan-publik/ipak/export');
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('content-type')
        );
        $this->assertStringStartsWith('PK', $exportResponse->streamedContent());
    }

    public function test_ipak_aggregates_live_tables_accurately_and_exports_xlsx(): void
    {
        $this->createMockSukmaTables();
        $this->seedIpakMockData();
        Config::set('services.sukma.connection', 'sqlite');
        Config::set('services.sukma.simply_connection', 'sqlite');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/layanan-publik/ipak?tanggal_awal=2026-11-01&tanggal_akhir=2026-11-30')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('LayananPublik/Ipak/Index')
                ->where('ipak.source', 'live')
                ->where('ipak.summary.total_responden', 2)
                ->where('ipak.summary.perempuan', 1)
                ->where('ipak.summary.laki_laki', 1)
                ->where('ipak.summary.krisan_count', 1)
                ->where('ipak.groups.p1.default_total', 17.5)
                ->where('ipak.groups.p1.lke_bobot', 17.5)
                ->where('ipak.groups.p1.lke_nilai', 4)
                ->where('ipak.groups.p2.default_total', 17.5)
                ->where('ipak.groups.p2.lke_bobot', 17.5)
                ->where('ipak.groups.p2.lke_nilai', 4)
                ->where('ipak.groups.p2.indeks_persen', 90)
                ->has('ipak.item_scores', 13)
                ->where('ipak.item_scores.0.kode', 'P1-1')
                ->where('ipak.item_scores.5.kode', 'P2-1')
                ->where('ipak.respondents.total', 2)
                ->where('ipak.krisan_list.0.saran', 'Layanan IPAK bebas pungli sangat bagus.')
            );

        $exportResponse = $this->actingAs($user)
            ->get('/layanan-publik/ipak/export?tanggal_awal=2026-11-01&tanggal_akhir=2026-11-30');
        $exportResponse->assertStatus(200);
        $this->assertStringStartsWith('PK', $exportResponse->streamedContent());
    }

    private function createMockSukmaTables(): void
    {
        Schema::create('unit_kerja', function (Blueprint $t) {
            $t->integer('id_unit_kerja')->primary();
            $t->string('unit_kerja');
        });
        DB::table('unit_kerja')->insert([
            ['id_unit_kerja' => 13, 'unit_kerja' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung'],
        ]);

        Schema::create('data_pegawai', function (Blueprint $t) {
            $t->integer('id_data_pegawai')->primary();
            $t->string('nama');
        });
        DB::table('data_pegawai')->insert([
            ['id_data_pegawai' => 55, 'nama' => 'dr. Siti Rahma'],
        ]);

        Schema::create('tbl_pasien', function (Blueprint $t) {
            $t->integer('id_pasien')->primary();
            $t->string('nama')->nullable();
            $t->string('no_hp')->nullable();
            $t->string('email')->nullable();
            $t->string('jeniskelamin')->nullable();
        });

        Schema::create('tbl_kuisioner_pendidikan', function (Blueprint $t) {
            $t->integer('id_kuisioner_pendidikan')->primary();
            $t->string('pendidikan');
        });
        DB::table('tbl_kuisioner_pendidikan')->insert([
            ['id_kuisioner_pendidikan' => 5, 'pendidikan' => 'D3/S1'],
        ]);

        Schema::create('tbl_kuisioner_pekerjaan', function (Blueprint $t) {
            $t->integer('id_kuisioner_pekerjaan')->primary();
            $t->string('pekerjaan');
        });
        DB::table('tbl_kuisioner_pekerjaan')->insert([
            ['id_kuisioner_pekerjaan' => 4, 'pekerjaan' => 'Swasta/Wirausaha'],
        ]);

        Schema::create('tbl_kuisioner_jenis_layanan', function (Blueprint $t) {
            $t->integer('id_kuisioner_jenis_layanan')->primary();
            $t->string('jenis_layanan');
        });
        DB::table('tbl_kuisioner_jenis_layanan')->insert([
            ['id_kuisioner_jenis_layanan' => 2, 'jenis_layanan' => 'Layanan Vaksinasi'],
        ]);

        Schema::create('tbl_kuisioner_jenis_pengguna_layanan', function (Blueprint $t) {
            $t->integer('id_kuisioner_jenis_pengguna_layanan')->primary();
            $t->string('jenis_pengguna_layanan');
        });
        DB::table('tbl_kuisioner_jenis_pengguna_layanan')->insert([
            ['id_kuisioner_jenis_pengguna_layanan' => 4, 'jenis_pengguna_layanan' => 'Jemaah umroh/haji'],
        ]);

        Schema::create('tbl_kuisioner_pertanyaan', function (Blueprint $t) {
            $t->integer('id_kuisioner_pertanyaan')->primary();
            $t->string('tipe_kuisioner');
            $t->string('kode');
            $t->string('kode_pertanyaan');
            $t->string('pertanyaan');
            $t->decimal('nilai_default', 5, 2)->default(0);
            $t->string('keterangan')->nullable();
            $t->string('status');
        });
        for ($i = 1; $i <= 9; $i++) {
            DB::table('tbl_kuisioner_pertanyaan')->insert([
                'id_kuisioner_pertanyaan' => 80 + $i,
                'tipe_kuisioner' => 'skm',
                'kode' => 'skm-' . $i,
                'kode_pertanyaan' => 'U' . $i,
                'pertanyaan' => 'Pertanyaan U' . $i,
                'nilai_default' => 0,
                'keterangan' => null,
                'status' => 'Aktif',
            ]);
        }

        Schema::create('tbl_kuisioner_opsi_pertanyaan', function (Blueprint $t) {
            $t->integer('id_kuisioner_opsi_pertanyaan')->primary();
            $t->integer('id_kuisioner_pertanyaan');
            $t->decimal('nilai', 4, 2);
            $t->string('label');
        });
        DB::table('tbl_kuisioner_opsi_pertanyaan')->insert([
            ['id_kuisioner_opsi_pertanyaan' => 1, 'id_kuisioner_pertanyaan' => 81, 'nilai' => 4.00, 'label' => 'Sangat mudah'],
            ['id_kuisioner_opsi_pertanyaan' => 2, 'id_kuisioner_pertanyaan' => 81, 'nilai' => 3.00, 'label' => 'Mudah'],
        ]);

        Schema::create('tbl_kuisioner_responden', function (Blueprint $t) {
            $t->integer('id_kuisioner_responden')->primary();
            $t->integer('id_pasien')->default(0);
            $t->string('nama_responden')->nullable();
            $t->string('jenis_kelamin')->nullable();
            $t->string('no_hp')->nullable();
            $t->string('email')->nullable();
            $t->date('tanggal_kuisioner');
            $t->string('tipe_kuisioner');
            $t->integer('id_unit_kerja');
            $t->integer('id_jenis_layanan');
            $t->string('jenis_layanan_lainnya')->nullable();
            $t->integer('id_jenis_pengguna_layanan');
            $t->string('jenis_pengguna_layanan_lainnya')->nullable();
            $t->integer('id_pendidikan')->nullable();
            $t->string('pendidikan_lainnya')->nullable();
            $t->integer('id_pekerjaan');
            $t->string('pekerjaan_lainnya')->nullable();
            $t->integer('id_petugas_terbaik')->nullable();
            $t->integer('id_petugas_kurang')->nullable();
        });
        DB::table('tbl_kuisioner_responden')->insert([
            [
                'id_kuisioner_responden' => 101,
                'id_pasien' => 0,
                'nama_responden' => 'Ahmad Fauzi',
                'jenis_kelamin' => 'Laki-Laki',
                'no_hp' => '08123456789',
                'email' => 'ahmad@example.com',
                'tanggal_kuisioner' => '2026-11-15',
                'tipe_kuisioner' => 'skm',
                'id_unit_kerja' => 13,
                'id_jenis_layanan' => 2,
                'id_jenis_pengguna_layanan' => 4,
                'id_pendidikan' => 5,
                'id_pekerjaan' => 4,
                'id_petugas_terbaik' => 55,
                'id_petugas_kurang' => 1000,
            ],
            [
                'id_kuisioner_responden' => 102,
                'id_pasien' => 0,
                'nama_responden' => 'Rina Kartika',
                'jenis_kelamin' => 'Perempuan',
                'no_hp' => '08129876543',
                'email' => 'rina@example.com',
                'tanggal_kuisioner' => '2026-11-20',
                'tipe_kuisioner' => 'skm',
                'id_unit_kerja' => 13,
                'id_jenis_layanan' => 2,
                'id_jenis_pengguna_layanan' => 4,
                'id_pendidikan' => 5,
                'id_pekerjaan' => 4,
                'id_petugas_terbaik' => 55,
                'id_petugas_kurang' => 1000,
            ],
        ]);

        Schema::create('tbl_kuisioner_tipe', function (Blueprint $t) {
            $t->integer('id_kuisioner_tipe')->primary();
            $t->integer('id_kuisioner_responden');
            $t->string('tipe_kuisioner');
        });
        DB::table('tbl_kuisioner_tipe')->insert([
            ['id_kuisioner_tipe' => 201, 'id_kuisioner_responden' => 101, 'tipe_kuisioner' => 'skm'],
            ['id_kuisioner_tipe' => 202, 'id_kuisioner_responden' => 102, 'tipe_kuisioner' => 'skm'],
        ]);

        Schema::create('tbl_kuisioner_jawaban', function (Blueprint $t) {
            $t->integer('id_kuisioner_jawaban')->primary();
            $t->integer('id_kuisioner_responden');
            $t->integer('id_kuisioner_tipe');
            $t->integer('id_kuisioner_pertanyaan');
            $t->integer('id_kuisioner_opsi_pertanyaan');
            $t->decimal('nilai', 4, 2);
        });
        // Include duplicate U1 answer on respondent 101 to verify MAX deduplication (mean U1 = (4 + 3)/2 = 3.5)
        $jawabanRows = [
            ['id_kuisioner_jawaban' => 1, 'id_kuisioner_responden' => 101, 'id_kuisioner_tipe' => 201, 'id_kuisioner_pertanyaan' => 81, 'id_kuisioner_opsi_pertanyaan' => 2, 'nilai' => 3.00],
            ['id_kuisioner_jawaban' => 2, 'id_kuisioner_responden' => 101, 'id_kuisioner_tipe' => 201, 'id_kuisioner_pertanyaan' => 81, 'id_kuisioner_opsi_pertanyaan' => 1, 'nilai' => 4.00],
            ['id_kuisioner_jawaban' => 3, 'id_kuisioner_responden' => 102, 'id_kuisioner_tipe' => 202, 'id_kuisioner_pertanyaan' => 81, 'id_kuisioner_opsi_pertanyaan' => 2, 'nilai' => 3.00],
        ];
        $nextId = 4;
        for ($i = 2; $i <= 9; $i++) {
            $jawabanRows[] = ['id_kuisioner_jawaban' => $nextId++, 'id_kuisioner_responden' => 101, 'id_kuisioner_tipe' => 201, 'id_kuisioner_pertanyaan' => 80 + $i, 'id_kuisioner_opsi_pertanyaan' => 1, 'nilai' => 4.00];
            $jawabanRows[] = ['id_kuisioner_jawaban' => $nextId++, 'id_kuisioner_responden' => 102, 'id_kuisioner_tipe' => 202, 'id_kuisioner_pertanyaan' => 80 + $i, 'id_kuisioner_opsi_pertanyaan' => 1, 'nilai' => 4.00];
        }
        DB::table('tbl_kuisioner_jawaban')->insert($jawabanRows);

        Schema::create('tbl_kuisioner_krisan', function (Blueprint $t) {
            $t->integer('id_kuisioner_krisan')->primary();
            $t->integer('id_kuisioner_responden');
            $t->integer('id_kuisioner_tipe');
            $t->text('kritik')->nullable();
            $t->text('saran')->nullable();
        });
        DB::table('tbl_kuisioner_krisan')->insert([
            ['id_kuisioner_krisan' => 301, 'id_kuisioner_responden' => 101, 'id_kuisioner_tipe' => 201, 'kritik' => '-', 'saran' => 'Pertahankan antrean cepat.'],
        ]);

        Schema::create('tbl_kuisioner_rating_pegawai', function (Blueprint $t) {
            $t->integer('id_kuisioner_rating_pegawai')->primary();
            $t->integer('id_kuisioner_responden');
            $t->integer('id_data_pegawai');
            $t->integer('rating');
            $t->decimal('nilai', 4, 2);
        });
        DB::table('tbl_kuisioner_rating_pegawai')->insert([
            ['id_kuisioner_rating_pegawai' => 401, 'id_kuisioner_responden' => 101, 'id_data_pegawai' => 55, 'rating' => 5, 'nilai' => 5.00],
        ]);
    }

    private function seedIpakMockData(): void
    {
        $questions = SukmaIpakService::DEFAULT_IPAK_QUESTIONS;
        foreach ($questions as $idx => $q) {
            DB::table('tbl_kuisioner_pertanyaan')->insert([
                'id_kuisioner_pertanyaan' => 101 + $idx,
                'tipe_kuisioner' => 'ipak',
                'kode' => 'ipak-' . ($idx + 1),
                'kode_pertanyaan' => $q['kode'],
                'pertanyaan' => $q['pertanyaan'],
                'nilai_default' => $q['nilai_default'],
                'keterangan' => $q['kategori'],
                'status' => 'Aktif',
            ]);
        }

        DB::table('tbl_kuisioner_responden')->insert([
            [
                'id_kuisioner_responden' => 201,
                'id_pasien' => 0,
                'nama_responden' => 'Budi Santoso',
                'jenis_kelamin' => 'Laki-Laki',
                'no_hp' => '08121111222',
                'email' => 'budi@example.com',
                'tanggal_kuisioner' => '2026-11-18',
                'tipe_kuisioner' => 'ipak',
                'id_unit_kerja' => 13,
                'id_jenis_layanan' => 2,
                'id_jenis_pengguna_layanan' => 4,
                'id_pendidikan' => 5,
                'id_pekerjaan' => 4,
                'id_petugas_terbaik' => null,
                'id_petugas_kurang' => null,
            ],
            [
                'id_kuisioner_responden' => 202,
                'id_pasien' => 0,
                'nama_responden' => 'Siti Aminah',
                'jenis_kelamin' => 'Perempuan',
                'no_hp' => '08123333444',
                'email' => 'siti@example.com',
                'tanggal_kuisioner' => '2026-11-22',
                'tipe_kuisioner' => 'ipak',
                'id_unit_kerja' => 13,
                'id_jenis_layanan' => 2,
                'id_jenis_pengguna_layanan' => 4,
                'id_pendidikan' => 5,
                'id_pekerjaan' => 4,
                'id_petugas_terbaik' => null,
                'id_petugas_kurang' => null,
            ],
        ]);

        DB::table('tbl_kuisioner_tipe')->insert([
            ['id_kuisioner_tipe' => 301, 'id_kuisioner_responden' => 201, 'tipe_kuisioner' => 'ipak'],
            ['id_kuisioner_tipe' => 302, 'id_kuisioner_responden' => 202, 'tipe_kuisioner' => 'ipak'],
        ]);

        $jawabanRows = [];
        $nextId = 100;
        foreach ($questions as $idx => $q) {
            $qId = 101 + $idx;
            $jawabanRows[] = [
                'id_kuisioner_jawaban' => $nextId++,
                'id_kuisioner_responden' => 201,
                'id_kuisioner_tipe' => 301,
                'id_kuisioner_pertanyaan' => $qId,
                'id_kuisioner_opsi_pertanyaan' => 1,
                'nilai' => 1.00,
            ];
            $jawabanRows[] = [
                'id_kuisioner_jawaban' => $nextId++,
                'id_kuisioner_responden' => 202,
                'id_kuisioner_tipe' => 302,
                'id_kuisioner_pertanyaan' => $qId,
                'id_kuisioner_opsi_pertanyaan' => 1,
                'nilai' => $q['group'] === 'p2' ? 0.80 : 1.00,
            ];
        }
        DB::table('tbl_kuisioner_jawaban')->insert($jawabanRows);

        DB::table('tbl_kuisioner_krisan')->insert([
            ['id_kuisioner_krisan' => 302, 'id_kuisioner_responden' => 202, 'id_kuisioner_tipe' => 302, 'kritik' => '-', 'saran' => 'Layanan IPAK bebas pungli sangat bagus.'],
        ]);
    }
}
