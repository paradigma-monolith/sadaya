<?php

namespace App\Http\Controllers;

use App\Exports\JenazahInspectionsExport;
use App\Models\JenazahTransportInspection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class JenazahInspectionController extends Controller
{
    /**
     * Display data management table for Izin Angkut Jenazah
     * inside the unified Travel Consent multi-tab hub.
     */
    public function index(Request $request)
    {
        return app(TravelConsentHubController::class)->jenazahTab($request);
    }

    /**
     * Update verification status, coffin compliance & official notes.
     */
    public function updateStatus(Request $request, $id)
    {
        $inspection = JenazahTransportInspection::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:submitted,verified,approved,rejected'],
            'pemetian_memenuhi_syarat' => ['nullable', 'string', 'in:ya,tidak'],
            'catatan_rekomendasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if (empty($validated['pemetian_memenuhi_syarat'])) {
            unset($validated['pemetian_memenuhi_syarat']);
        }

        $validated['verified_by'] = auth()->id();
        $validated['verified_at'] = now();

        $inspection->update($validated);

        return redirect()->back()->with('success', "Status checklist izin angkut jenazah {$inspection->registration_no} berhasil diperbarui.");
    }

    /**
     * Delete an inspection record.
     */
    public function destroy($id)
    {
        $inspection = JenazahTransportInspection::findOrFail($id);
        $regNo = $inspection->registration_no;
        $inspection->delete();

        return redirect()->back()->with('success', "Data izin angkut jenazah {$regNo} berhasil dihapus.");
    }

    /**
     * Export inspection records to Excel or CSV.
     */
    public function export(Request $request)
    {
        $pemetian = $request->query('pemetian');
        $status = $request->query('status');
        $jenisMuatan = $request->query('jenis_muatan');
        $search = $request->query('search');
        $format = $request->query('format', 'xlsx');

        $fileName = 'LAPORAN_IZIN_ANGKUT_JENAZAH_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        return Excel::download(
            new JenazahInspectionsExport($pemetian, $status, $jenisMuatan, $search),
            $fileName,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * Download the official A4 PDF checklist for an inspection.
     */
    public function downloadPdf($id)
    {
        $inspection = JenazahTransportInspection::findOrFail($id);

        $pdf = Pdf::loadView('pdf.jenazah-inspection-pdf', [
            'inspection' => $inspection,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $fileName = 'IZIN_ANGKUT_JENAZAH_' . str_replace('-', '_', $inspection->registration_no) . '.pdf';

        return $pdf->download($fileName);
    }
}
