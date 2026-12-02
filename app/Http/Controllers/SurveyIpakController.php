<?php

namespace App\Http\Controllers;

use App\Exports\SukmaIpakWorkbookExport;
use App\Services\SukmaIpakService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyIpakController extends Controller
{
    public function __construct(
        private readonly SukmaIpakService $ipakService,
        private readonly SukmaIpakWorkbookExport $workbookExport
    ) {}

    /**
     * Render the Survei Persepsi Anti Korupsi & Kualitas Pelayanan (IPAK) page.
     */
    public function index(Request $request): Response
    {
        $activeTab = in_array($request->query('tab'), ['rekap', 'responden', 'krisan'], true)
            ? $request->query('tab')
            : 'rekap';

        $data = $this->ipakService->getIpakDashboardData([
            'tanggal_awal' => $request->query('tanggal_awal'),
            'tanggal_akhir' => $request->query('tanggal_akhir'),
            'unit_kerja' => $request->query('unit_kerja'),
            'search' => $request->query('search'),
            'page' => $request->query('page', 1),
            'per_page' => 15,
        ]);

        return Inertia::render('LayananPublik/Ipak/Index', [
            'ipak' => $data,
            'active_tab' => $activeTab,
        ]);
    }

    /**
     * Export IPAK LKE & respondent scores workbook (.xlsx).
     */
    public function export(Request $request): StreamedResponse
    {
        $data = $this->ipakService->getIpakDashboardData([
            'tanggal_awal' => $request->query('tanggal_awal'),
            'tanggal_akhir' => $request->query('tanggal_akhir'),
            'unit_kerja' => $request->query('unit_kerja'),
            'search' => $request->query('search'),
            'page' => 1,
            'per_page' => 5000,
            'for_export' => true,
        ]);

        $filename = sprintf(
            'LAPORAN_IPAK_KUALITAS_LAYANAN_%s_sd_%s.xlsx',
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
