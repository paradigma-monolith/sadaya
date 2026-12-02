<?php

namespace App\Http\Controllers;

use App\Services\SukmaSkmService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyKepuasanMasyarakatController extends Controller
{
    public function __construct(
        private readonly SukmaSkmService $skmService
    ) {}

    /**
     * Render the Survei Kepuasan Masyarakat (SKM) dashboard integrated with SUKMA data.
     */
    public function index(Request $request): Response
    {
        $activeTab = in_array($request->query('tab'), ['rekap', 'responden', 'krisan'], true)
            ? $request->query('tab')
            : 'rekap';

        $data = $this->skmService->getDashboardData([
            'tanggal_awal' => $request->query('tanggal_awal'),
            'tanggal_akhir' => $request->query('tanggal_akhir'),
            'unit_kerja' => $request->query('unit_kerja'),
            'search' => $request->query('search'),
            'page' => $request->query('page', 1),
            'per_page' => 15,
        ]);

        return Inertia::render('LayananPublik/Skm/Index', [
            'skm' => $data,
            'active_tab' => $activeTab,
        ]);
    }

    /**
     * Export SKM summary, NRR U1-U9, and demographic breakdowns as UTF-8 BOM CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $data = $this->skmService->getDashboardData([
            'tanggal_awal' => $request->query('tanggal_awal'),
            'tanggal_akhir' => $request->query('tanggal_akhir'),
            'unit_kerja' => $request->query('unit_kerja'),
            'search' => $request->query('search'),
            'page' => 1,
            'per_page' => 50,
        ]);

        $filename = sprintf(
            'skm-bkk-bandung-%s-sd-%s.csv',
            $data['filters']['tanggal_awal'],
            $data['filters']['tanggal_akhir']
        );

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['SURVEI KEPUASAN MASYARAKAT (SKM) - BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG']);
            fputcsv($out, ['Periode', $data['filters']['tanggal_awal'] . ' s.d. ' . $data['filters']['tanggal_akhir']]);
            fputcsv($out, ['Sumber Data', $data['source'] === 'live' ? 'Database SUKMA (Live)' : 'Snapshot Lokal']);
            fputcsv($out, ['Jumlah Responden SKM', $data['summary']['total_responden']]);
            fputcsv($out, ['Nilai SKM Unit Pelayanan', number_format($data['summary']['ikm_score'], 3, '.', '')]);
            fputcsv($out, ['Mutu Pelayanan', $data['summary']['ikm_mutu'] . ' (' . $data['summary']['ikm_kategori'] . ')']);
            fputcsv($out, []);

            fputcsv($out, ['No', 'Unsur Pelayanan', 'Total Nilai', 'Jumlah Jawaban', 'Nilai Rata-Rata (NRR)', 'NRR Tertimbang', 'Indeks Konversi', 'Mutu']);
            foreach ($data['unsur_scores'] as $u) {
                fputcsv($out, [
                    $u['no'],
                    $u['unsur'],
                    $u['total_nilai'],
                    $u['jumlah_jawaban'],
                    number_format($u['nrr'], 3, '.', ''),
                    number_format($u['nrr_tertimbang'], 3, '.', ''),
                    number_format($u['indeks_konversi'], 2, '.', ''),
                    $u['mutu'],
                ]);
            }

            foreach ([
                'TEMPAT PELAYANAN' => $data['breakdowns']['tempat_pelayanan'],
                'JENIS KELAMIN' => $data['breakdowns']['jenis_kelamin'],
                'PENDIDIKAN' => $data['breakdowns']['pendidikan'],
                'PEKERJAAN' => $data['breakdowns']['pekerjaan'],
                'JENIS LAYANAN' => $data['breakdowns']['jenis_layanan'],
                'JENIS PENGGUNA LAYANAN' => $data['breakdowns']['jenis_pengguna_layanan'],
            ] as $sectionTitle => $rows) {
                fputcsv($out, []);
                fputcsv($out, [$sectionTitle, 'Jumlah']);
                foreach ($rows as $row) {
                    fputcsv($out, [$row['label'], $row['count']]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
