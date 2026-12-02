<?php

namespace App\Http\Controllers;

use App\Exports\SukmaSkmWorkbookExport;
use App\Services\SukmaSkmService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyKepuasanMasyarakatController extends Controller
{
    public function __construct(
        private readonly SukmaSkmService $skmService,
        private readonly SukmaSkmWorkbookExport $workbookExport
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
     * Export complete 3-sheet SKM workbook (.xlsx) matching PermenpanRB No. 14/2017.
     */
    public function export(Request $request): StreamedResponse
    {
        $data = $this->skmService->getDashboardData([
            'tanggal_awal' => $request->query('tanggal_awal'),
            'tanggal_akhir' => $request->query('tanggal_akhir'),
            'unit_kerja' => $request->query('unit_kerja'),
            'search' => $request->query('search'),
            'page' => 1,
            'per_page' => 5000,
            'for_export' => true,
        ]);

        $filename = sprintf(
            'LAPORAN_SKM_BKK_BANDUNG_%s_sd_%s.xlsx',
            $data['filters']['tanggal_awal'],
            $data['filters']['tanggal_akhir']
        );

        $spreadsheet = $this->workbookExport->build($data);
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
