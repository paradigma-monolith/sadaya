<?php

namespace App\Http\Controllers;

use App\Exports\JenazahInspectionsExport;
use App\Models\JenazahTransportInspection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class JenazahInspectionController extends Controller
{
    /**
     * Display the dedicated TANGKAP > BARANG portal (Izin Angkut Jenazah / Abu / Kerangka).
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search', $request->input('jenazah_search'));
        $pemetian = $request->input('pemetian', $request->input('jenazah_pemetian'));
        $jenisMuatan = $request->input('jenis_muatan', $request->input('jenazah_jenis_muatan'));
        $status = $request->input('status', $request->input('jenazah_status'));
        $perPage = min(100, max(5, (int) $request->input('per_page', $request->input('jenazah_per_page', 10))));

        $query = JenazahTransportInspection::with('verifier')
            ->latest('tanggal_pemeriksaan')
            ->latest('id');

        if ($search) {
            $query->search($search);
        }
        if ($pemetian) {
            $query->filterPemetian($pemetian);
        }
        if ($jenisMuatan) {
            $query->filterJenisMuatan($jenisMuatan);
        }
        if ($status) {
            $query->filterStatus($status);
        }

        $inspections = $query->paginate($perPage, ['*'], 'page_jenazah')->withQueryString();

        $today = now()->toDateString();
        $agg = JenazahTransportInspection::selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN pemetian_memenuhi_syarat = 'ya' THEN 1 ELSE 0 END), 0) as memenuhi_count,
            COALESCE(SUM(CASE WHEN pemetian_memenuhi_syarat = 'tidak' THEN 1 ELSE 0 END), 0) as tidak_memenuhi_count,
            COALESCE(SUM(CASE WHEN sebab_kematian = 'penyakit_menular' THEN 1 ELSE 0 END), 0) as menular_count,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) as approved_count,
            COALESCE(SUM(CASE WHEN status IN ('submitted', 'verified') THEN 1 ELSE 0 END), 0) as pending_count,
            COALESCE(SUM(CASE WHEN DATE(tanggal_pemeriksaan) = ? THEN 1 ELSE 0 END), 0) as today_count
        ", [$today])->first();

        return Inertia::render('Barang/Index', [
            'jenazah' => [
                'inspections' => $inspections,
                'filters' => [
                    'search' => $search,
                    'pemetian' => $pemetian,
                    'jenis_muatan' => $jenisMuatan,
                    'status' => $status,
                ],
                'stats' => [
                    'total' => (int) ($agg->total ?? 0),
                    'memenuhi_count' => (int) ($agg->memenuhi_count ?? 0),
                    'tidak_memenuhi_count' => (int) ($agg->tidak_memenuhi_count ?? 0),
                    'menular_count' => (int) ($agg->menular_count ?? 0),
                    'approved_count' => (int) ($agg->approved_count ?? 0),
                    'pending_count' => (int) ($agg->pending_count ?? 0),
                    'today_count' => (int) ($agg->today_count ?? 0),
                ],
                'document_items' => JenazahTransportInspection::DOCUMENT_ITEMS,
            ],
        ]);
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
