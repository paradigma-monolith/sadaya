<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShipSurveillance\SubmitAssessmentRequest;
use App\Models\KantorWilker;
use App\Models\QuarantineCountry;
use App\Models\QuarantineCountryImportLog;
use App\Models\ShipBoardingInspection;
use App\Models\ShipHealthSurveillance;
use App\Services\RedZonePdfImportService;
use App\Services\ShipSurveillanceImportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipHealthSurveillanceController extends Controller
{
    /**
     * Display data management and analytics dashboard for Ship Health Surveillance (MDH).
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $pelabuhan = $request->input('pelabuhan');
        $kategori = $request->input('kategori');
        $kresiko = $request->input('kresiko');
        $status = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $selectedMonth = (int) $request->input('bulan', date('n'));
        $selectedQuarter = (int) $request->input('triwulan', ceil(date('n') / 3));
        $selectedYear = (int) $request->input('tahun', date('Y'));
        $activeTab = $request->input('tab', 'data');
        if (! in_array($activeTab, ['data', 'pemeriksaan', 'laporan', 'red-zones'], true)) {
            $activeTab = 'data';
        }

        $query = ShipHealthSurveillance::with('verifier')
            ->latest('tanggal_kedatangan')
            ->latest('id');

        if ($search) {
            $query->search($search);
        }

        if ($pelabuhan) {
            $query->filterPelabuhan($pelabuhan);
        }

        if ($kategori) {
            $query->filterKategori($kategori);
        }

        if ($kresiko) {
            $query->filterKresiko($kresiko);
        }

        if ($status) {
            $query->filterStatus($status);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('tanggal_kedatangan', [$startDate, $endDate]);
        }

        $surveillances = $query->paginate($request->input('per_page', 10))->withQueryString();

        // Consolidated KPI Summaries, Risk Levels, and Operational Status in a single aggregate query
        $kpiAgg = ShipHealthSurveillance::selectRaw("
            COUNT(*) as total_kapal,
            COALESCE(SUM(gross_tonnage), 0) as total_gt,
            COALESCE(SUM(estimasi_pnbp), 0) as total_pnbp,
            COALESCE(SUM(CASE WHEN kategori = 'Dalam Negeri' THEN 1 ELSE 0 END), 0) as kapal_dalam_negeri,
            COALESCE(SUM(CASE WHEN kategori = 'Luar Negeri' THEN 1 ELSE 0 END), 0) as kapal_luar_negeri,
            COALESCE(SUM(CASE WHEN kresiko = 'TINGGI' THEN 1 ELSE 0 END), 0) as kresiko_tinggi,
            COALESCE(SUM(CASE WHEN kresiko = 'SEDANG' THEN 1 ELSE 0 END), 0) as kresiko_sedang,
            COALESCE(SUM(CASE WHEN kresiko = 'RENDAH' THEN 1 ELSE 0 END), 0) as kresiko_rendah,
            COALESCE(SUM(CASE WHEN hasil_status = 'SANDAR' THEN 1 ELSE 0 END), 0) as status_sandar,
            COALESCE(SUM(CASE WHEN hasil_status = 'ZONA KARANTINA' THEN 1 ELSE 0 END), 0) as status_karantina,
            COALESCE(SUM(CASE WHEN status_verifikasi = 'pending' THEN 1 ELSE 0 END), 0) as status_pending,
            COALESCE(SUM(CASE WHEN status_verifikasi = 'verified' THEN 1 ELSE 0 END), 0) as status_verified
        ")->first();

        $totalKapal = (int) ($kpiAgg->total_kapal ?? 0);
        $totalGt = (int) ($kpiAgg->total_gt ?? 0);
        $totalPnbp = (float) ($kpiAgg->total_pnbp ?? 0);
        $kapalDalamNegeri = (int) ($kpiAgg->kapal_dalam_negeri ?? 0);
        $kapalLuarNegeri = (int) ($kpiAgg->kapal_luar_negeri ?? 0);

        $kresikoTinggi = (int) ($kpiAgg->kresiko_tinggi ?? 0);
        $kresikoSedang = (int) ($kpiAgg->kresiko_sedang ?? 0);
        $kresikoRendah = (int) ($kpiAgg->kresiko_rendah ?? 0);

        $statusSandar = (int) ($kpiAgg->status_sandar ?? 0);
        $statusKarantina = (int) ($kpiAgg->status_karantina ?? 0);
        $statusPending = (int) ($kpiAgg->status_pending ?? 0);
        $statusVerified = (int) ($kpiAgg->status_verified ?? 0);

        // PNBP Breakdown per Pelabuhan
        $pnbpPerPelabuhan = ShipHealthSurveillance::selectRaw('pelabuhan, COUNT(*) as jumlah_kapal, SUM(estimasi_pnbp) as total_pnbp, SUM(gross_tonnage) as total_gt')
            ->groupBy('pelabuhan')
            ->orderByDesc('total_pnbp')
            ->get()
            ->map(function ($row) use ($totalPnbp) {
                $percentage = $totalPnbp > 0 ? round(($row->total_pnbp / $totalPnbp) * 100, 1) : 0;

                return [
                    'pelabuhan' => $row->pelabuhan,
                    'jumlah_kapal' => (int) $row->jumlah_kapal,
                    'total_pnbp' => (float) $row->total_pnbp,
                    'total_gt' => (int) $row->total_gt,
                    'persentase' => $percentage,
                ];
            });

        // Top Verifikator Leaderboard (Kecualikan MOHAMAD DAHLAN FAZHRY)
        $topVerifikators = ShipHealthSurveillance::whereNotNull('verifier_name')
            ->where('status_verifikasi', 'verified')
            ->whereRaw("UPPER(TRIM(verifier_name)) NOT LIKE '%MOHAMAD DAHLAN FAZHRY%'")
            ->selectRaw('verifier_name, COUNT(*) as jumlah_verifikasi')
            ->groupBy('verifier_name')
            ->orderByDesc('jumlah_verifikasi')
            ->take(5)
            ->get();

        // Target Kinerja Kapal Luar Negeri (PK) — single aggregate across Month, Quarter, Year
        $monthStartDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth()->toDateString();
        $monthEndDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth()->toDateString();
        $quarterStartMonth = ($selectedQuarter - 1) * 3 + 1;
        $quarterEndMonth = $selectedQuarter * 3;
        $quarterStartDate = Carbon::create($selectedYear, $quarterStartMonth, 1)->startOfMonth()->toDateString();
        $quarterEndDate = Carbon::create($selectedYear, $quarterEndMonth, 1)->endOfMonth()->toDateString();
        $yearStartDate = Carbon::create($selectedYear, 1, 1)->startOfYear()->toDateString();
        $yearEndDate = Carbon::create($selectedYear, 12, 31)->endOfYear()->toDateString();

        $pkAgg = ShipHealthSurveillance::where('kategori', 'Luar Negeri')
            ->whereBetween('tanggal_kedatangan', [$yearStartDate, $yearEndDate])
            ->selectRaw('
                COALESCE(SUM(CASE WHEN tanggal_kedatangan BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) as bulanan,
                COALESCE(SUM(CASE WHEN tanggal_kedatangan BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) as triwulanan,
                COUNT(*) as tahunan
            ', [$monthStartDate, $monthEndDate, $quarterStartDate, $quarterEndDate])
            ->first();

        $realisasiBulanan = (int) ($pkAgg->bulanan ?? 0);
        $targetBulanan = 10;
        $persenBulanan = $targetBulanan > 0 ? min(100, round(($realisasiBulanan / $targetBulanan) * 100, 1)) : 0;

        $realisasiTriwulanan = (int) ($pkAgg->triwulanan ?? 0);
        $targetTriwulan = 30;
        $persenTriwulan = $targetTriwulan > 0 ? min(100, round(($realisasiTriwulanan / $targetTriwulan) * 100, 1)) : 0;

        $realisasiTahunan = (int) ($pkAgg->tahunan ?? 0);
        $targetTahunan = 120;
        $persenTahunan = $targetTahunan > 0 ? min(100, round(($realisasiTahunan / $targetTahunan) * 100, 1)) : 0;

        // Available Ports List (Master Data & Observed DB)
        $officialPorts = Cache::remember('kantor_wilkers:laut_names', 600, function () {
            try {
                return KantorWilker::laut()->pluck('nama')->toArray();
            } catch (\Throwable $e) {
                return [
                    'Wilayah Kerja Patimban',
                    'Wilayah Kerja Cirebon',
                    'Wilayah Kerja Indramayu',
                    'Wilayah Kerja Palabuhanratu',
                ];
            }
        });

        $dbPorts = ShipHealthSurveillance::whereNotNull('pelabuhan')
            ->distinct()
            ->pluck('pelabuhan')
            ->toArray();

        $ports = array_values(array_unique(array_filter(array_merge($officialPorts, $dbPorts))));

        return Inertia::render('ShipSurveillance/Index', [
            'active_tab' => $activeTab,
            'surveillances' => $surveillances,
            'filters' => [
                'search' => $search,
                'pelabuhan' => $pelabuhan,
                'kategori' => $kategori,
                'kresiko' => $kresiko,
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'bulan' => $selectedMonth,
                'triwulan' => $selectedQuarter,
                'tahun' => $selectedYear,
            ],
            'ports' => $ports,
            'summary' => [
                'total_kapal' => $totalKapal,
                'total_gt' => $totalGt,
                'total_pnbp' => $totalPnbp,
                'kapal_dalam_negeri' => $kapalDalamNegeri,
                'kapal_luar_negeri' => $kapalLuarNegeri,
                'kresiko_tinggi' => $kresikoTinggi,
                'kresiko_sedang' => $kresikoSedang,
                'kresiko_rendah' => $kresikoRendah,
                'status_sandar' => $statusSandar,
                'status_karantina' => $statusKarantina,
                'status_pending' => $statusPending,
                'status_verified' => $statusVerified,
            ],
            'pnbp_per_pelabuhan' => $pnbpPerPelabuhan,
            'top_verifikators' => $topVerifikators,
            'kpi_targets' => [
                'bulanan' => [
                    'bulan' => $selectedMonth,
                    'realisasi' => $realisasiBulanan,
                    'target' => $targetBulanan,
                    'persentase' => $persenBulanan,
                ],
                'triwulanan' => [
                    'triwulan' => $selectedQuarter,
                    'realisasi' => $realisasiTriwulanan,
                    'target' => $targetTriwulan,
                    'persentase' => $persenTriwulan,
                ],
                'tahunan' => [
                    'tahun' => $selectedYear,
                    'realisasi' => $realisasiTahunan,
                    'target' => $targetTahunan,
                    'persentase' => $persenTahunan,
                ],
            ],
            'quarantine_questions' => ShipHealthSurveillance::QUARANTINE_QUESTIONS,
            'red_zones_data' => $this->buildRedZonesPayload(),
            'boarding_data' => $this->buildBoardingData($request),
        ]);
    }

    /**
     * Build paginated TANGKAP ship boarding inspections dataset and stats.
     */
    protected function buildBoardingData(Request $request): array
    {
        if (! Schema::hasTable('ship_boarding_inspections')) {
            return [
                'inspections' => ['data' => [], 'total' => 0, 'current_page' => 1, 'last_page' => 1, 'links' => []],
                'filters' => ['search' => '', 'form_type' => '', 'pelabuhan' => ''],
                'stats' => [
                    'total' => 0,
                    'dokumen_kesehatan' => 0,
                    'hygiene_sanitasi' => 0,
                    'obat_p3k' => 0,
                    'kutu_busuk' => 0,
                    'izin_jenazah' => 0,
                ],
                'arrival_options' => [],
            ];
        }

        $bSearch = $request->input('b_search');
        $bType = $request->input('b_form_type');
        $bPelabuhan = $request->input('b_pelabuhan');

        $query = ShipBoardingInspection::with('surveillance:id,registration_no,nama_kapal,pelabuhan,datang_dari,origin_country,gross_tonnage,jml_crew,tanggal_kedatangan')
            ->latest('tanggal_diperiksa')
            ->latest('id');

        if ($bSearch) {
            $query->search($bSearch);
        }
        if ($bType) {
            $query->filterFormType($bType);
        }
        if ($bPelabuhan) {
            $query->filterPelabuhan($bPelabuhan);
        }

        $inspections = $query->paginate(10, ['*'], 'page_boarding')->withQueryString();

        $arrivalOptions = ShipHealthSurveillance::query()
            ->latest('tanggal_kedatangan')
            ->latest('id')
            ->take(50)
            ->get([
                'id',
                'registration_no',
                'nama_kapal',
                'datang_dari',
                'origin_country',
                'pelabuhan',
                'gross_tonnage',
                'jml_crew',
                'tanggal_kedatangan',
            ]);

        $boardingCounts = ShipBoardingInspection::selectRaw('form_type, COUNT(*) as cnt')
            ->groupBy('form_type')
            ->pluck('cnt', 'form_type');

        return [
            'inspections' => $inspections,
            'filters' => [
                'search' => $bSearch,
                'form_type' => $bType,
                'pelabuhan' => $bPelabuhan,
            ],
            'stats' => [
                'total' => (int) $boardingCounts->sum(),
                'dokumen_kesehatan' => (int) ($boardingCounts['dokumen_kesehatan'] ?? 0),
                'hygiene_sanitasi' => (int) ($boardingCounts['hygiene_sanitasi'] ?? 0),
                'obat_p3k' => (int) ($boardingCounts['obat_p3k'] ?? 0),
                'kutu_busuk' => (int) ($boardingCounts['kutu_busuk'] ?? 0),
                'izin_jenazah' => (int) ($boardingCounts['izin_jenazah'] ?? 0),
            ],
            'arrival_options' => $arrivalOptions,
        ];
    }

    /**
     * Get detailed record data for modal.
     */
    public function show(int $id): JsonResponse
    {
        $item = ShipHealthSurveillance::with('verifier')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $item,
        ]);
    }

    /**
     * AJAX endpoint to update Gross Tonnage inline and recalculate PNBP.
     */
    public function updateGrossTonnage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'gross_tonnage' => 'required|numeric|min:0',
        ]);

        $item = ShipHealthSurveillance::findOrFail($id);
        $gt = (int) $request->input('gross_tonnage');
        $pnbp = ShipHealthSurveillance::calculatePnbp($gt);

        $item->update([
            'gross_tonnage' => $gt,
            'estimasi_pnbp' => $pnbp,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Gross Tonnage dan estimasi PNBP berhasil diperbarui.',
            'data' => [
                'id' => $item->id,
                'gross_tonnage' => $item->gross_tonnage,
                'estimasi_pnbp' => $item->estimasi_pnbp,
                'formatted_pnbp' => 'Rp '.number_format($item->estimasi_pnbp, 0, ',', '.'),
            ],
        ]);
    }

    /**
     * Verify or update quarantine status (SANDAR / ZONA KARANTINA).
     */
    public function verify(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'hasil_status' => 'required|in:SANDAR,ZONA KARANTINA',
            'catatan_verifikasi' => 'nullable|string|max:1000',
        ]);

        $item = ShipHealthSurveillance::findOrFail($id);
        $user = $request->user();

        $item->update([
            'hasil_status' => $request->input('hasil_status'),
            'status_verifikasi' => 'verified',
            'catatan_verifikasi' => $request->input('catatan_verifikasi'),
            'verified_by' => $user?->id,
            'verifier_name' => $user?->name ?? 'Petugas Verifikator BKK',
            'verified_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status pengawasan kapal berhasil diverifikasi sebagai '.$item->hasil_status.'.',
                'data' => $item,
            ]);
        }

        return back()->with('success', 'Status pengawasan kapal '.$item->nama_kapal.' berhasil diverifikasi sebagai '.$item->hasil_status.'.');
    }

    /**
     * Delete a surveillance record.
     */
    public function destroy(int $id): RedirectResponse
    {
        $item = ShipHealthSurveillance::findOrFail($id);
        $nama = $item->nama_kapal;
        $item->delete();

        return back()->with('success', "Data pengawasan kapal {$nama} berhasil dihapus.");
    }

    /**
     * Export surveillance records to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'Laporan_Pengawasan_Kapal_'.date('Ymd_His').'.csv';

        $query = ShipHealthSurveillance::latest('tanggal_kedatangan');

        if ($request->filled('pelabuhan')) {
            $query->filterPelabuhan($request->input('pelabuhan'));
        }
        if ($request->filled('kategori')) {
            $query->filterKategori($request->input('kategori'));
        }
        if ($request->filled('kresiko')) {
            $query->filterKresiko($request->input('kresiko'));
        }
        if ($request->filled('status')) {
            $query->filterStatus($request->input('status'));
        }

        $records = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($records) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            fputcsv($handle, [
                'No',
                'No Registrasi',
                'Tanggal Kedatangan',
                'Nama Kapal',
                'Pelabuhan Asal',
                'Pelabuhan Tujuan',
                'Negara Asal',
                'Gross Tonnage (GT)',
                'Jumlah Crew',
                'Kategori',
                'Skor Risiko',
                'Tingkat Risiko',
                'Keputusan Karantina',
                'Estimasi PNBP (Rp)',
                'Status Verifikasi',
                'Petugas Verifikator',
                'Catatan Verifikasi',
            ]);

            $no = 1;
            foreach ($records as $row) {
                fputcsv($handle, [
                    $no++,
                    $row->registration_no,
                    $row->tanggal_kedatangan?->format('d/m/Y') ?? '-',
                    $row->nama_kapal,
                    $row->datang_dari,
                    $row->pelabuhan,
                    $row->origin_country ?? '-',
                    $row->gross_tonnage,
                    $row->jml_crew,
                    $row->kategori,
                    $row->skoring,
                    $row->kresiko,
                    $row->hasil_status,
                    $row->estimasi_pnbp,
                    $row->status_verifikasi,
                    $row->verifier_name ?? '-',
                    $row->catatan_verifikasi ?? '-',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show public landing portal for Ship Health Quarantine Assessment (TANGKAP).
     */
    public function publicPortal()
    {
        return view('ship_surveillance.portal');
    }

    /**
     * Show public domestic ship health quarantine assessment form.
     */
    public function publicDomestic()
    {
        return view('ship_surveillance.form_domestic');
    }

    /**
     * Show public international (English) ship health quarantine assessment form.
     */
    public function publicInternational()
    {
        return view('ship_surveillance.form_international', [
            'countries' => ShipHealthSurveillance::getCountriesMap(),
        ]);
    }

    /**
     * Handle submission of ship health quarantine assessment form.
     */
    public function submitAssessment(SubmitAssessmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Upload Master's statement if present
        $suratPath = null;
        if ($request->hasFile('surat_pernyataan_nahkoda')) {
            $suratPath = $request->file('surat_pernyataan_nahkoda')->store('surveillance_docs', 'public');
        }

        $isInternational = $validated['kategori'] === 'Luar Negeri';
        $selectedCountries = [];
        $q1Score = 0;
        $negaraSinggah = null;

        if ($isInternational) {
            $rawQ1 = $request->input('Q1');
            if (is_array($rawQ1)) {
                $selectedCountries = array_values(array_filter(array_map('trim', $rawQ1), fn ($v) => $v !== ''));
            } elseif (is_string($rawQ1) && ! is_numeric($rawQ1) && trim($rawQ1) !== '') {
                $selectedCountries = [trim($rawQ1)];
            } elseif (! $request->has('Q1') && ! empty($validated['origin_country'])) {
                $selectedCountries = [trim($validated['origin_country'])];
            }

            if (! empty($selectedCountries)) {
                $negaraSinggah = mb_substr(implode(', ', $selectedCountries), 0, 255);
                $q1Score = ShipHealthSurveillance::hasRedZoneCountry($selectedCountries) ? 20 : 0;
            } elseif (is_numeric($rawQ1)) {
                $q1Score = (int) $rawQ1;
            }
        }

        // Collect structured question answers (1 through 19) & compute authoritative score
        $questions = [];
        $q7Score = (int) $request->input('Q7', 0);
        $totalScore = 0;

        foreach (ShipHealthSurveillance::QUARANTINE_QUESTIONS as $i => $questionText) {
            if ($i === 1) {
                $answerLabel = $isInternational
                    ? (! empty($selectedCountries) ? implode(', ', $selectedCountries) : '-')
                    : 'Tidak Berlaku (Domestik)';
                $questions[$i] = [
                    'text' => $questionText,
                    'answer' => $answerLabel,
                    'score' => $q1Score,
                ];
                $totalScore += $q1Score;

                continue;
            }

            $val = (int) $request->input("Q{$i}", 0);
            if ($i === 8 && $q7Score <= 0) {
                $val = 0;
            }

            $answerLabel = $i === 19
                ? ($val === 0 ? 'Ya' : 'Tidak')
                : ($val > 0 ? 'Ya' : 'Tidak');

            $questions[$i] = [
                'text' => $questionText,
                'answer' => $answerLabel,
                'score' => $val,
            ];
            $totalScore += $val;
        }

        $score = $totalScore;
        $riskData = ShipHealthSurveillance::calculateRisk($score);
        $gt = (int) $validated['gross_tonnage'];
        $pnbp = ShipHealthSurveillance::calculatePnbp($gt);

        $regNo = 'MDH-'.date('Ymd').'-'.strtoupper(Str::random(5));

        $record = ShipHealthSurveillance::create([
            'registration_no' => $regNo,
            'nama_kapal' => strtoupper(trim($validated['nama_kapal'])),
            'datang_dari' => strtoupper(trim($validated['datang_dari'])),
            'origin_country' => $validated['origin_country'] ?? null,
            'pelabuhan' => $validated['pelabuhan'],
            'tanggal_kedatangan' => $validated['tanggal_kedatangan'],
            'gross_tonnage' => $gt,
            'jml_crew' => (int) $validated['jml_crew'],
            'negara_singgah_14_hari' => $negaraSinggah,
            'kategori' => $validated['kategori'],
            'questions' => $questions,
            'skoring' => $score,
            'kresiko' => $riskData['kresiko'],
            'hasil_status' => $riskData['hasil_status'],
            'estimasi_pnbp' => $pnbp,
            'surat_pernyataan_nahkoda' => $suratPath,
            'dokumen_pendukung' => $request->input('checklist_dokumen', []),
            'status_verifikasi' => 'pending',
        ]);

        return redirect()->route('ship-surveillance.receipt', $record->registration_no)
            ->with('success', 'Formulir Karantina Kesehatan Kapal berhasil dikirim. Nomor Registrasi: '.$record->registration_no);
    }

    /**
     * Show official receipt page for ship health surveillance assessment.
     */
    public function receipt(string $registration_no)
    {
        $surveillance = ShipHealthSurveillance::where('registration_no', $registration_no)->firstOrFail();

        return view('ship_surveillance.receipt', [
            'surveillance' => $surveillance,
        ]);
    }

    /**
     * Test connection to Simply MySQL database and return statistics.
     */
    public function testImportConnection(Request $request, ShipSurveillanceImportService $service): JsonResponse
    {
        $validated = $request->validate([
            'host' => 'nullable|string',
            'port' => 'nullable|numeric',
            'database' => 'nullable|string',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'table' => 'nullable|string',
        ]);

        $result = $service->testConnection($validated);

        return response()->json($result);
    }

    /**
     * Execute direct database migration from Simply MySQL to Sadaya.
     */
    public function importDirect(Request $request, ShipSurveillanceImportService $service): JsonResponse
    {
        $config = $request->only(['host', 'port', 'database', 'username', 'password', 'table']);
        $options = [
            'skip_duplicate' => (bool) $request->input('skip_duplicate', true),
            'recalculate_pnbp' => (bool) $request->input('recalculate_pnbp', true),
            'normalize_ports' => (bool) $request->input('normalize_ports', true),
            'truncate_first' => (bool) $request->input('truncate_first', false),
        ];

        $result = $service->importFromMysql($config, $options);

        return response()->json($result);
    }

    /**
     * Import records from an uploaded backup file (.sql, .json, .csv).
     */
    public function importFile(Request $request, ShipSurveillanceImportService $service): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:51200', // max 50MB
        ]);

        $options = [
            'skip_duplicate' => (bool) $request->input('skip_duplicate', true),
            'recalculate_pnbp' => (bool) $request->input('recalculate_pnbp', true),
            'normalize_ports' => (bool) $request->input('normalize_ports', true),
            'truncate_first' => (bool) $request->input('truncate_first', false),
        ];

        $result = $service->importFromFile($request->file('file'), $options);

        return response()->json($result);
    }

    /**
     * Build shared payload for red zone countries management UI.
     */
    protected function buildRedZonesPayload(): array
    {
        if (! Schema::hasTable('quarantine_countries')) {
            $countries = [];
            foreach (ShipHealthSurveillance::QUARANTINE_COUNTRIES as $name => $isRed) {
                $countries[] = [
                    'id' => null,
                    'name' => $name,
                    'is_red_zone' => (bool) $isRed,
                    'source_label' => null,
                    'last_imported_at' => null,
                ];
            }
            $redCount = count(array_filter($countries, static fn ($c) => $c['is_red_zone']));

            return [
                'countries' => $countries,
                'summary' => [
                    'total' => count($countries),
                    'red_count' => $redCount,
                    'safe_count' => count($countries) - $redCount,
                ],
                'logs' => [],
            ];
        }

        $countries = QuarantineCountry::query()
            ->orderBy('name')
            ->get(['id', 'name', 'is_red_zone', 'source_label', 'last_imported_at'])
            ->map(static fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'is_red_zone' => (bool) $c->is_red_zone,
                'source_label' => $c->source_label,
                'last_imported_at' => $c->last_imported_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $redCount = count(array_filter($countries, static fn ($c) => $c['is_red_zone']));

        $logs = Schema::hasTable('quarantine_country_import_logs')
            ? QuarantineCountryImportLog::with('importer:id,name')
                ->latest('id')
                ->take(10)
                ->get()
                ->map(static fn ($log) => [
                    'id' => $log->id,
                    'filename' => $log->filename,
                    'mode' => $log->mode,
                    'total_extracted' => $log->total_extracted,
                    'matched_count' => $log->matched_count,
                    'newly_flagged_count' => $log->newly_flagged_count,
                    'unflagged_count' => $log->unflagged_count,
                    'added_countries_count' => $log->added_countries_count,
                    'importer_name' => $log->importer?->name ?? 'Sistem',
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        return [
            'countries' => $countries,
            'summary' => [
                'total' => count($countries),
                'red_count' => $redCount,
                'safe_count' => count($countries) - $redCount,
            ],
            'logs' => $logs,
        ];
    }

    /**
     * List current quarantine countries and recent PDF update logs.
     */
    public function redZonesIndex(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->buildRedZonesPayload(),
        ]);
    }

    /**
     * Parse an uploaded Kemenkes/Emerging Disease PDF and preview country red-zone diff.
     */
    public function previewRedZonePdf(Request $request, RedZonePdfImportService $service): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'mode' => ['nullable', 'string', 'in:replace,merge'],
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath() ?: $file->getPathname();
        $mode = $validated['mode'] ?? 'replace';

        try {
            $preview = $service->buildPreviewFromPdf($path, $file->getClientOriginalName(), $mode);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas PDF: '.$e->getMessage(),
            ], 422);
        }

        if ($preview['total_extracted'] === 0) {
            return response()->json([
                'success' => false,
                'message' => $preview['warnings'][0] ?? 'Kolom NEGARA tidak ditemukan atau tidak memiliki teks terbaca di PDF.',
                'preview' => $preview,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'preview' => $preview,
        ]);
    }

    /**
     * Apply approved country red-zone changes extracted from PDF.
     */
    public function applyRedZoneUpdate(Request $request, RedZonePdfImportService $service): JsonResponse
    {
        $validated = $request->validate([
            'red_countries' => ['present', 'array'],
            'red_countries.*' => ['string', 'max:150'],
            'new_countries' => ['nullable', 'array'],
            'new_countries.*' => ['string', 'max:150'],
            'mode' => ['required', 'string', 'in:replace,merge'],
            'source_filename' => ['required', 'string', 'max:255'],
            'extracted_countries' => ['nullable', 'array'],
            'extracted_countries.*' => ['string', 'max:150'],
            'source_label_map' => ['nullable', 'array'],
        ]);

        $result = $service->applyUpdate(
            $validated['red_countries'],
            $validated['new_countries'] ?? [],
            $validated['mode'],
            $validated['source_filename'],
            $request->user()?->id,
            $validated['extracted_countries'] ?? [],
            $validated['source_label_map'] ?? []
        );

        return response()->json([
            'success' => true,
            'message' => sprintf(
                'Berhasil memperbarui daftar Zona Merah (%d baru ditandai merah, %d keluar zona merah, %d negara/wilayah baru ditambahkan).',
                count($result['newly_flagged']),
                count($result['unflagged']),
                $result['added_count']
            ),
            'result' => $result,
            'data' => $this->buildRedZonesPayload(),
        ]);
    }

    /**
     * Manually toggle red-zone status for a single country.
     */
    public function toggleRedZoneCountry(Request $request, int $country): JsonResponse
    {
        $item = QuarantineCountry::findOrFail($country);
        $nextStatus = $request->has('is_red_zone')
            ? (bool) $request->boolean('is_red_zone')
            : ! $item->is_red_zone;

        $item->update([
            'is_red_zone' => $nextStatus,
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$item->name} diubah menjadi ".($nextStatus ? 'Zona Merah (+20 skor)' : 'Zona Aman (0 skor)').'.',
            'data' => $this->buildRedZonesPayload(),
        ]);
    }

    /**
     * Manually add a new country/territory into TANGKAP quarantine list.
     */
    public function storeRedZoneCountry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:quarantine_countries,name'],
            'is_red_zone' => ['nullable', 'boolean'],
        ]);

        $item = QuarantineCountry::create([
            'name' => trim($validated['name']),
            'is_red_zone' => (bool) ($validated['is_red_zone'] ?? true),
            'source_label' => 'Manual Input',
            'last_imported_at' => now(),
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Negara/wilayah {$item->name} berhasil ditambahkan.",
            'data' => $this->buildRedZonesPayload(),
        ]);
    }

    /**
     * Reset all baseline countries back to default SHIP_SURVEILLANCE reference.
     */
    public function resetRedZoneDefaults(Request $request, RedZonePdfImportService $service): JsonResponse
    {
        $service->resetToDefaults($request->user()?->id);

        return response()->json([
            'success' => true,
            'message' => 'Daftar negara Zona Merah dikembalikan ke data referensi awal.',
            'data' => $this->buildRedZonesPayload(),
        ]);
    }
}
