<?php

namespace Tests\Feature;

use App\Models\BerhiasInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BerhiasInspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_berhias_page(): void
    {
        $this->get('/layanan-publik/berhias')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_berhias_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/layanan-publik/berhias')
            ->assertStatus(200)
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('LayananPublik/Berhias/Index')
                    ->has('berhias.criteria', 10)
                    ->has('berhias.summary')
                    ->has('berhias.inspections')
                    ->has('berhias.area_options', 7)
                    ->where('berhias.area_options.0.is_induk', true)
            );
    }

    public function test_store_computes_automatic_recap_saves_follow_ups_and_uploads_photos(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Rina Kartika']);

        $checklist = collect(range(1, 10))->map(function (int $no) {
            if ($no === 9) {
                return ['no' => $no, 'skor' => '1', 'catatan' => 'Kabel printer perlu dirapikan'];
            }
            if ($no === 10) {
                return ['no' => $no, 'skor' => 'TB', 'catatan' => 'Tidak ada panel listrik utama di ruang tunggu ini'];
            }

            return ['no' => $no, 'skor' => '2', 'catatan' => ''];
        })->all();

        $followUps = [
            [
                'kriteria_area' => '9. Peralatan dan fasilitas kantor',
                'tindakan_perbaikan' => 'Pasang cable tray di meja layanan 2',
                'penanggung_jawab' => 'Subbag Umum',
                'target_tanggal' => '2026-12-15',
                'status' => 'Dalam proses',
                'tanggal_selesai' => null,
            ],
        ];

        $response = $this->actingAs($user)->post('/layanan-publik/berhias', [
            'nama_instansi' => 'BKK Kelas I Bandung',
            'gedung_area' => 'Gedung Pelayanan Terpadu Lt. 1',
            'tanggal_pemeriksaan' => '2026-12-06',
            'pukul_pemeriksaan' => '09:30',
            'nama_pemeriksa' => 'Rina Kartika',
            'jabatan_pemeriksa' => 'Tim Kerja Layanan Publik & ZI',
            'periode_triwulan' => 'Triwulan IV 2026',
            'pemeriksaan_ke' => 1,
            'checklist' => json_encode($checklist),
            'follow_ups' => json_encode($followUps),
            'catatan_pemeriksa' => 'Kondisi ruang pelayanan umum rapi dan bersih.',
            'dokumentasi_terlampir' => 'Ya',
            'temuan_keselamatan' => 'Tidak ada',
            'nama_koordinator' => 'Dedi Kurniawan',
            'ttd_pemeriksa_tanggal' => '2026-12-06',
            'ttd_koordinator_tanggal' => '2026-12-06',
            'foto_dokumentasi' => [
                UploadedFile::fake()->image('area-pelayanan.jpg', 800, 600),
            ],
        ]);

        $response->assertRedirect('/layanan-publik/berhias');

        $record = BerhiasInspection::first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('BRH-', $record->registration_no);
        $this->assertSame(9, $record->kriteria_berlaku);
        $this->assertSame(17, $record->skor_diperoleh);
        $this->assertSame(18, $record->skor_maksimum);
        $this->assertEquals(94.44, (float) $record->nilai_persen);
        $this->assertTrue((bool) $record->target_tercapai);
        $this->assertCount(1, $record->follow_ups);
        $this->assertCount(1, $record->foto_dokumentasi);
        Storage::disk('public')->assertExists($record->foto_dokumentasi[0]['path']);
    }

    public function test_store_rejects_tb_score_without_reason_in_catatan(): void
    {
        $user = User::factory()->create();

        $checklist = collect(range(1, 10))->map(fn(int $no) => [
            'no' => $no,
            'skor' => $no === 6 ? 'TB' : '2',
            'catatan' => '',
        ])->all();

        $this->actingAs($user)
            ->post('/layanan-publik/berhias', [
                'nama_instansi' => 'BKK Kelas I Bandung',
                'gedung_area' => 'Wilker Cirebon',
                'tanggal_pemeriksaan' => '2026-12-06',
                'pukul_pemeriksaan' => '10:00',
                'nama_pemeriksa' => 'Petugas A',
                'periode_triwulan' => 'Triwulan IV 2026',
                'pemeriksaan_ke' => 1,
                'checklist' => json_encode($checklist),
            ])
            ->assertSessionHasErrors('checklist');

        $this->assertSame(0, BerhiasInspection::count());
    }

    public function test_user_can_update_follow_up_status_stream_pdf_export_xlsx_and_delete(): void
    {
        $user = User::factory()->create();

        $inspection = BerhiasInspection::create([
            'registration_no' => 'BRH-20261206-TEST',
            'nama_instansi' => 'BKK Kelas I Bandung',
            'gedung_area' => 'Wilker Bandara Kertajati',
            'tanggal_pemeriksaan' => '2026-12-06',
            'pukul_pemeriksaan' => '08:15',
            'nama_pemeriksa' => 'Ahmad Fauzi',
            'jabatan_pemeriksa' => 'Sanitarian',
            'periode_triwulan' => 'Triwulan IV 2026',
            'pemeriksaan_ke' => 2,
            'checklist' => collect(range(1, 10))->map(fn(int $no) => [
                'no' => $no,
                'aspek' => BerhiasInspection::CRITERIA[$no]['aspek'],
                'indikator' => BerhiasInspection::CRITERIA[$no]['indikator'],
                'skor' => $no === 4 ? '0' : '2',
                'catatan' => $no === 4 ? 'Tempat sampah penuh' : '',
            ])->values()->all(),
            'kriteria_berlaku' => 10,
            'skor_diperoleh' => 18,
            'skor_maksimum' => 20,
            'nilai_persen' => 90.00,
            'target_tercapai' => true,
            'follow_ups' => [
                [
                    'kriteria_area' => '4. Tempat sampah',
                    'tindakan_perbaikan' => 'Pengosongan rutin 2x sehari',
                    'penanggung_jawab' => 'CS Lantai 1',
                    'target_tanggal' => '2026-12-07',
                    'status' => 'Belum ditindaklanjuti',
                    'tanggal_selesai' => null,
                ],
            ],
            'dokumentasi_terlampir' => 'Tidak',
            'temuan_keselamatan' => 'Tidak ada',
            'created_by' => $user->id,
        ]);

        // Quick follow-up status update (index mode)
        $this->actingAs($user)
            ->patch("/layanan-publik/berhias/{$inspection->id}/follow-up", [
                'index' => 0,
                'status' => 'Selesai',
                'tanggal_selesai' => '2026-12-06',
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $this->assertSame('Selesai', $inspection->fresh()->follow_ups[0]['status']);

        // Full update with retained_photos & score change
        $updatedChecklist = $inspection->checklist;
        $updatedChecklist[3]['skor'] = '2';
        $this->actingAs($user)
            ->put("/layanan-publik/berhias/{$inspection->id}", [
                'nama_instansi' => 'BKK Kelas I Bandung',
                'gedung_area' => 'Wilker Bandara Kertajati Lt. 2',
                'tanggal_pemeriksaan' => '2026-12-06',
                'pukul_pemeriksaan' => '08:30',
                'nama_pemeriksa' => 'Ahmad Fauzi',
                'periode_triwulan' => 'Triwulan IV 2026',
                'pemeriksaan_ke' => 2,
                'checklist' => json_encode($updatedChecklist),
                'follow_ups' => json_encode($inspection->fresh()->follow_ups),
                'retained_photos' => json_encode([]),
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $this->assertEquals(100.0, (float) $inspection->fresh()->nilai_persen);
        $this->assertSame('Wilker Bandara Kertajati Lt. 2', $inspection->fresh()->gedung_area);

        // PDF stream
        $pdfRes = $this->actingAs($user)->get("/layanan-publik/berhias/{$inspection->id}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        // Excel export
        $xlsxRes = $this->actingAs($user)->get('/layanan-publik/berhias/export');
        $xlsxRes->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxRes->headers->get('Content-Type')
        );
        $this->assertStringStartsWith('PK', $xlsxRes->streamedContent());

        // Soft delete
        $this->actingAs($user)
            ->delete("/layanan-publik/berhias/{$inspection->id}")
            ->assertRedirect('/layanan-publik/berhias');

        $this->assertSoftDeleted('berhias_inspections', ['id' => $inspection->id]);
    }

    public function test_guest_can_access_public_berhias_form_and_shortcut_redirects(): void
    {
        $this->get('/public_berhias')->assertRedirect('/travelconsent/public_berhias');
        $this->get('/berhias')->assertRedirect('/travelconsent/public_berhias');

        $this->get('/travelconsent/public_berhias')
            ->assertStatus(200)
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('LayananPublik/Berhias/PublicForm')
                    ->where('target_percent', 90)
                    ->has('area_options', 7)
            );

        $this->get('/travelconsent/berhias')
            ->assertStatus(200)
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('LayananPublik/Berhias/PublicForm')
            );
    }

    public function test_guest_can_submit_public_berhias_form_view_receipt_and_stream_pdf(): void
    {
        Storage::fake('public');

        $checklist = collect(range(1, 10))->map(function (int $no) {
            if ($no === 4) {
                return ['no' => $no, 'skor' => '1', 'catatan' => 'Tempat sampah hampir penuh'];
            }

            return ['no' => $no, 'skor' => '2', 'catatan' => ''];
        })->all();

        $followUps = [
            [
                'kriteria_area' => '4. Tempat sampah',
                'tindakan_perbaikan' => 'Jadwalkan pengosongan siang hari',
                'penanggung_jawab' => 'Petugas CS',
                'target_tanggal' => '2026-12-10',
                'status' => 'Belum ditindaklanjuti',
                'tanggal_selesai' => null,
            ],
        ];

        $response = $this->post('/travelconsent/submit_berhias', [
            'nama_instansi' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
            'gedung_area' => 'Wilker Pelabuhan Cirebon',
            'tanggal_pemeriksaan' => '2026-12-07',
            'pukul_pemeriksaan' => '09:00',
            'nama_pemeriksa' => 'Petugas Lapangan Publik',
            'jabatan_pemeriksa' => 'Sanitarian',
            'periode_triwulan' => 'Triwulan IV 2026',
            'pemeriksaan_ke' => 1,
            'checklist' => json_encode($checklist),
            'follow_ups' => json_encode($followUps),
            'catatan_pemeriksa' => 'Umumnya bersih dan tertata.',
            'dokumentasi_terlampir' => 'Ya',
            'temuan_keselamatan' => 'Tidak ada',
            'foto_dokumentasi' => [
                UploadedFile::fake()->image('public-berhias.jpg', 640, 480),
            ],
        ]);

        $record = BerhiasInspection::first();
        $this->assertNotNull($record);
        $this->assertNull($record->created_by);
        $this->assertSame(10, $record->kriteria_berlaku);
        $this->assertSame(19, $record->skor_diperoleh);
        $this->assertSame(20, $record->skor_maksimum);
        $this->assertEquals(95.0, (float) $record->nilai_persen);
        $this->assertTrue((bool) $record->target_tercapai);
        Storage::disk('public')->assertExists($record->foto_dokumentasi[0]['path']);

        $response->assertRedirect("/travelconsent/receipt_berhias/{$record->registration_no}");

        $this->get("/travelconsent/receipt_berhias/{$record->registration_no}")
            ->assertStatus(200)
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('LayananPublik/Berhias/PublicReceipt')
                    ->where('inspection.registration_no', $record->registration_no)
                    ->where('pdf_url', "/travelconsent/pdf_berhias/{$record->registration_no}")
            );

        $pdfRes = $this->get("/travelconsent/pdf_berhias/{$record->registration_no}");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }

    public function test_public_berhias_submission_rejects_tb_without_reason(): void
    {
        $checklist = collect(range(1, 10))->map(fn(int $no) => [
            'no' => $no,
            'skor' => $no === 3 ? 'TB' : '2',
            'catatan' => '',
        ])->all();

        $this->post('/travelconsent/submit_berhias', [
            'nama_instansi' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
            'gedung_area' => 'Pos Bandara Husein',
            'tanggal_pemeriksaan' => '2026-12-07',
            'nama_pemeriksa' => 'Petugas Publik',
            'periode_triwulan' => 'Triwulan IV 2026',
            'pemeriksaan_ke' => 1,
            'checklist' => json_encode($checklist),
        ])->assertSessionHasErrors('checklist');

        $this->assertSame(0, BerhiasInspection::count());
    }

    public function test_checklist_row_photos_upload_retain_and_render_in_pdf(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $checklist = collect(range(1, 10))->map(fn(int $no) => [
            'no' => $no,
            'skor' => $no === 1 ? '1' : '2',
            'catatan' => $no === 1 ? 'Lantai dekat pintu masuk basah' : '',
            'fotos' => [],
        ])->all();

        $this->actingAs($user)
            ->post('/layanan-publik/berhias', [
                'nama_instansi' => 'BKK Kelas I Bandung',
                'gedung_area' => 'Lobi Utama',
                'tanggal_pemeriksaan' => '2026-12-08',
                'nama_pemeriksa' => 'Petugas BERHIAS',
                'periode_triwulan' => 'Triwulan IV 2026',
                'pemeriksaan_ke' => 1,
                'checklist' => json_encode($checklist),
                'checklist_photos' => [
                    1 => [UploadedFile::fake()->image('lantai-k1.jpg', 640, 480)],
                    7 => [UploadedFile::fake()->image('toilet-k7.png', 640, 480)],
                ],
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $record = BerhiasInspection::first();
        $this->assertNotNull($record);
        $this->assertSame('Ya', $record->dokumentasi_terlampir);
        $this->assertCount(1, $record->checklist[0]['fotos']);
        $this->assertCount(1, $record->checklist[6]['fotos']);
        Storage::disk('public')->assertExists($record->checklist[0]['fotos'][0]['path']);
        Storage::disk('public')->assertExists($record->checklist[6]['fotos'][0]['path']);

        // Update retaining criterion 1 photo, dropping criterion 7 photo, and adding one on criterion 9
        $updatedChecklist = $record->checklist;
        $updatedChecklist[6]['fotos'] = [];
        $this->actingAs($user)
            ->put("/layanan-publik/berhias/{$record->id}", [
                'nama_instansi' => 'BKK Kelas I Bandung',
                'gedung_area' => 'Lobi Utama',
                'tanggal_pemeriksaan' => '2026-12-08',
                'nama_pemeriksa' => 'Petugas BERHIAS',
                'periode_triwulan' => 'Triwulan IV 2026',
                'pemeriksaan_ke' => 1,
                'checklist' => json_encode($updatedChecklist),
                'checklist_photos' => [
                    9 => [UploadedFile::fake()->image('peralatan-k9.webp', 640, 480)],
                ],
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $record->refresh();
        $this->assertCount(1, $record->checklist[0]['fotos']);
        $this->assertCount(0, $record->checklist[6]['fotos']);
        $this->assertCount(1, $record->checklist[8]['fotos']);
        Storage::disk('public')->assertExists($record->checklist[8]['fotos'][0]['path']);

        $pdfRes = $this->actingAs($user)->get("/layanan-publik/berhias/{$record->id}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }

    public function test_follow_up_row_photos_upload_retain_preserve_on_status_update_and_render_in_pdf(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $checklist = collect(range(1, 10))->map(fn(int $no) => [
            'no' => $no,
            'skor' => $no === 4 ? '1' : '2',
            'catatan' => $no === 4 ? 'Tempat sampah hampir penuh' : '',
            'fotos' => [],
        ])->all();

        $followUps = [
            [
                'upload_key' => '0',
                'kriteria_area' => '4. Tempat sampah',
                'tindakan_perbaikan' => 'Penggantian kantong sampah lebih sering',
                'penanggung_jawab' => 'Subbag Umum',
                'target_tanggal' => '2026-12-12',
                'status' => 'Belum ditindaklanjuti',
                'fotos' => [],
            ],
            [
                'upload_key' => '1',
                'kriteria_area' => '8. Ventilasi dan pencahayaan',
                'tindakan_perbaikan' => 'Perbaikan lampu ruang tunggu',
                'penanggung_jawab' => 'Teknisi Gedung',
                'target_tanggal' => '2026-12-14',
                'status' => 'Dalam proses',
                'fotos' => [],
            ],
        ];

        $this->actingAs($user)
            ->post('/layanan-publik/berhias', [
                'nama_instansi' => 'BKK Kelas I Bandung',
                'gedung_area' => 'Area Pelayanan',
                'tanggal_pemeriksaan' => '2026-12-10',
                'nama_pemeriksa' => 'Petugas BERHIAS',
                'periode_triwulan' => 'Triwulan IV 2026',
                'pemeriksaan_ke' => 1,
                'checklist' => json_encode($checklist),
                'follow_ups' => json_encode($followUps),
                'follow_up_photos' => [
                    0 => [UploadedFile::fake()->image('temuan-sampah.jpg', 640, 480)],
                    1 => [UploadedFile::fake()->image('temuan-lampu.png', 640, 480)],
                ],
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $record = BerhiasInspection::first();
        $this->assertNotNull($record);
        $this->assertSame('Ya', $record->dokumentasi_terlampir);
        $this->assertCount(1, $record->follow_ups[0]['fotos']);
        $this->assertCount(1, $record->follow_ups[1]['fotos']);
        Storage::disk('public')->assertExists($record->follow_ups[0]['fotos'][0]['path']);
        Storage::disk('public')->assertExists($record->follow_ups[1]['fotos'][0]['path']);

        // Status quick update must keep uploaded follow-up photos intact
        $this->actingAs($user)
            ->patch("/layanan-publik/berhias/{$record->id}/follow-up", [
                'index' => 0,
                'status' => 'Selesai',
                'tanggal_selesai' => '2026-12-10',
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $record->refresh();
        $this->assertSame('Selesai', $record->follow_ups[0]['status']);
        $this->assertCount(1, $record->follow_ups[0]['fotos']);

        // Update retaining row 0 photo, dropping row 1 photo, adding new photo to row 1
        $updatedFollowUps = $record->follow_ups;
        $updatedFollowUps[0]['upload_key'] = '0';
        $updatedFollowUps[1]['upload_key'] = '1';
        $updatedFollowUps[1]['fotos'] = [];

        $this->actingAs($user)
            ->put("/layanan-publik/berhias/{$record->id}", [
                'nama_instansi' => 'BKK Kelas I Bandung',
                'gedung_area' => 'Area Pelayanan',
                'tanggal_pemeriksaan' => '2026-12-10',
                'nama_pemeriksa' => 'Petugas BERHIAS',
                'periode_triwulan' => 'Triwulan IV 2026',
                'pemeriksaan_ke' => 1,
                'checklist' => json_encode($record->checklist),
                'follow_ups' => json_encode($updatedFollowUps),
                'follow_up_photos' => [
                    1 => [UploadedFile::fake()->image('perbaikan-lampu-baru.webp', 640, 480)],
                ],
            ])
            ->assertRedirect('/layanan-publik/berhias');

        $record->refresh();
        $this->assertCount(1, $record->follow_ups[0]['fotos']);
        $this->assertCount(1, $record->follow_ups[1]['fotos']);
        $this->assertStringContainsString('perbaikan-lampu-baru.webp', $record->follow_ups[1]['fotos'][0]['original_name']);
        Storage::disk('public')->assertExists($record->follow_ups[1]['fotos'][0]['path']);

        $pdfRes = $this->actingAs($user)->get("/layanan-publik/berhias/{$record->id}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }
}
