<?php

namespace App\Http\Controllers;

use App\Exports\BerhiasWorkbookExport;
use App\Models\BerhiasInspection;
use App\Models\KantorWilker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerhiasInspectionController extends Controller
{
    public function __construct(
        private readonly BerhiasWorkbookExport $workbookExport
    ) {}

    /**
     * Render the BERHIAS workspace page under Layanan Publik & ZI.
     */
    public function index(Request $request): Response
    {
        $activeTab = in_array($request->query('tab'), ['daftar', 'tindak-lanjut'], true)
            ? $request->query('tab')
            : 'daftar';

        $periode = trim((string) $request->query('periode', ''));
        $gedungArea = trim((string) $request->query('gedung_area', ''));
        $target = trim((string) $request->query('target', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = min(50, max(5, (int) $request->query('per_page', 12)));

        $baseQuery = BerhiasInspection::query();

        $filteredQuery = BerhiasInspection::query()
            ->when($periode !== '', fn ($q) => $q->where('periode_triwulan', $periode))
            ->when($gedungArea !== '', fn ($q) => $q->where('gedung_area', $gedungArea))
            ->when($target === 'tercapai', fn ($q) => $q->where('target_tercapai', true))
            ->when($target === 'belum', fn ($q) => $q->where('target_tercapai', false))
            ->when($search !== '', fn ($q) => $q->search($search));

        $inspections = (clone $filteredQuery)
            ->latest('tanggal_pemeriksaan')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $allMatching = (clone $filteredQuery)
            ->latest('tanggal_pemeriksaan')
            ->latest('id')
            ->get();

        $totalInspections = $allMatching->count();
        $avgNilai = $totalInspections > 0
            ? round((float) $allMatching->avg('nilai_persen'), 2)
            : 0.0;
        $targetTercapaiCount = $allMatching->where('target_tercapai', true)->count();

        $followUpItems = [];
        $openFollowUps = 0;
        $doneFollowUps = 0;

        foreach ($allMatching as $inspection) {
            foreach ($inspection->follow_ups ?? [] as $index => $fu) {
                $status = $fu['status'] ?? 'Belum ditindaklanjuti';
                if ($status === 'Selesai') {
                    $doneFollowUps++;
                } else {
                    $openFollowUps++;
                }

                $followUpItems[] = [
                    'inspection_id' => $inspection->id,
                    'registration_no' => $inspection->registration_no,
                    'gedung_area' => $inspection->gedung_area,
                    'periode_triwulan' => $inspection->periode_triwulan,
                    'tanggal_pemeriksaan' => optional($inspection->tanggal_pemeriksaan)->format('Y-m-d'),
                    'index' => $index,
                    'kriteria_area' => $fu['kriteria_area'] ?? '-',
                    'tindakan_perbaikan' => $fu['tindakan_perbaikan'] ?? '-',
                    'penanggung_jawab' => $fu['penanggung_jawab'] ?? '-',
                    'target_tanggal' => $fu['target_tanggal'] ?? null,
                    'status' => $status,
                    'tanggal_selesai' => $fu['tanggal_selesai'] ?? null,
                    'fotos' => is_array($fu['fotos'] ?? null) ? array_values($fu['fotos']) : [],
                ];
            }
        }

        $areaSummary = $allMatching
            ->groupBy('gedung_area')
            ->map(function ($group, $area) {
                return [
                    'gedung_area' => $area,
                    'count' => $group->count(),
                    'avg_nilai' => round((float) $group->avg('nilai_persen'), 2),
                    'latest_nilai' => round((float) ($group->first()?->nilai_persen ?? 0), 2),
                    'target_tercapai' => (bool) ($group->first()?->target_tercapai ?? false),
                ];
            })
            ->values()
            ->all();

        $periods = (clone $baseQuery)
            ->select('periode_triwulan')
            ->distinct()
            ->orderByDesc('periode_triwulan')
            ->pluck('periode_triwulan')
            ->filter()
            ->values()
            ->all();

        $areas = (clone $baseQuery)
            ->select('gedung_area')
            ->distinct()
            ->orderBy('gedung_area')
            ->pluck('gedung_area')
            ->filter()
            ->values()
            ->all();

        return Inertia::render('LayananPublik/Berhias/Index', [
            'active_tab' => $activeTab,
            'berhias' => [
                'criteria' => array_values(BerhiasInspection::CRITERIA),
                'follow_up_statuses' => BerhiasInspection::FOLLOW_UP_STATUSES,
                'target_percent' => BerhiasInspection::TARGET_PERCENT,
                'filters' => [
                    'periode' => $periode,
                    'gedung_area' => $gedungArea,
                    'target' => $target,
                    'search' => $search,
                ],
                'filter_options' => [
                    'periods' => $periods,
                    'areas' => $areas,
                ],
                'area_options' => $this->resolveAreaOptions(),
                'summary' => [
                    'total_inspections' => $totalInspections,
                    'avg_nilai' => $avgNilai,
                    'target_tercapai_count' => $targetTercapaiCount,
                    'target_tercapai_rate' => $totalInspections > 0
                        ? round(($targetTercapaiCount / $totalInspections) * 100, 1)
                        : 0.0,
                    'open_follow_ups' => $openFollowUps,
                    'done_follow_ups' => $doneFollowUps,
                ],
                'area_summary' => $areaSummary,
                'inspections' => $inspections,
                'follow_ups' => $followUpItems,
            ],
        ]);
    }

    /**
     * Store a new BERHIAS inspection record from authenticated workspace.
     */
    public function store(Request $request): RedirectResponse
    {
        $inspection = $this->createInspectionFromRequest($request);

        return redirect('/layanan-publik/berhias')
            ->with('success', "Pemeriksaan BERHIAS {$inspection->registration_no} berhasil disimpan ({$inspection->nilai_persen}%).");
    }

    /**
     * Show standalone public BERHIAS inspection form.
     */
    public function publicForm(): Response
    {
        return Inertia::render('LayananPublik/Berhias/PublicForm', [
            'target_percent' => BerhiasInspection::TARGET_PERCENT,
            'area_options' => $this->resolveAreaOptions(),
        ]);
    }

    /**
     * Handle public BERHIAS form submission and redirect to public receipt.
     */
    public function publicStore(Request $request): RedirectResponse
    {
        $inspection = $this->createInspectionFromRequest($request);

        return redirect()
            ->route('travelconsent.receipt_berhias', $inspection->registration_no)
            ->with('success', "Pemeriksaan BERHIAS {$inspection->registration_no} berhasil dikirim ({$inspection->nilai_persen}%).");
    }

    /**
     * Show public confirmation & summary receipt for a submitted BERHIAS inspection.
     */
    public function publicReceipt(string $registrationNo): Response
    {
        $inspection = BerhiasInspection::where('registration_no', $registrationNo)->firstOrFail();

        return Inertia::render('LayananPublik/Berhias/PublicReceipt', [
            'inspection' => $inspection,
            'target_percent' => BerhiasInspection::TARGET_PERCENT,
            'public_form_url' => route('travelconsent.public_berhias', absolute: false),
            'pdf_url' => route('travelconsent.pdf_berhias', $inspection->registration_no, absolute: false),
        ]);
    }

    /**
     * Stream official A4 PDF printout via public registration number.
     */
    public function publicPdf(string $registrationNo)
    {
        $inspection = BerhiasInspection::where('registration_no', $registrationNo)->firstOrFail();

        return $this->streamInspectionPdf($inspection);
    }

    /**
     * Update an existing BERHIAS inspection record.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $inspection = BerhiasInspection::findOrFail($id);
        $validated = $this->validateInspection($request);
        $rawChecklist = $this->decodeJsonArray($request->input('checklist'));
        $this->validateChecklistRules($rawChecklist);

        $evaluated = BerhiasInspection::evaluateChecklist($rawChecklist);
        $followUps = $this->attachFollowUpPhotos(
            $request,
            $this->decodeJsonArray($request->input('follow_ups')),
            is_array($inspection->follow_ups) ? $inspection->follow_ups : []
        );

        $retainedPaths = $this->decodeJsonArray($request->input('retained_photos'));
        $existingPhotos = is_array($inspection->foto_dokumentasi) ? $inspection->foto_dokumentasi : [];

        if ($request->has('retained_photos')) {
            $retainedSet = collect($retainedPaths)->filter()->values()->all();
            $existingPhotos = array_values(array_filter(
                $existingPhotos,
                fn ($p) => in_array($p['path'] ?? '', $retainedSet, true)
            ));
        }

        $newPhotos = $this->processPhotoUploads($request);
        $mergedPhotos = array_values(array_merge($existingPhotos, $newPhotos));
        $checklistWithPhotos = $this->attachChecklistPhotos(
            $request,
            $evaluated['checklist'],
            is_array($inspection->checklist) ? $inspection->checklist : []
        );
        $hasAnyChecklistPhotos = $this->hasChecklistPhotos($checklistWithPhotos);
        $hasAnyFollowUpPhotos = $this->hasFollowUpPhotos($followUps);

        $inspection->update([
            'nama_instansi' => $validated['nama_instansi'],
            'gedung_area' => $validated['gedung_area'],
            'tanggal_pemeriksaan' => $validated['tanggal_pemeriksaan'],
            'pukul_pemeriksaan' => $validated['pukul_pemeriksaan'] ?? null,
            'nama_pemeriksa' => $validated['nama_pemeriksa'],
            'jabatan_pemeriksa' => $validated['jabatan_pemeriksa'] ?? null,
            'periode_triwulan' => $validated['periode_triwulan'],
            'pemeriksaan_ke' => (int) ($validated['pemeriksaan_ke'] ?? 1),
            'checklist' => $checklistWithPhotos,
            'kriteria_berlaku' => $evaluated['summary']['kriteria_berlaku'],
            'skor_diperoleh' => $evaluated['summary']['skor_diperoleh'],
            'skor_maksimum' => $evaluated['summary']['skor_maksimum'],
            'nilai_persen' => $evaluated['summary']['nilai_persen'],
            'target_tercapai' => $evaluated['summary']['target_tercapai'],
            'follow_ups' => $followUps,
            'catatan_pemeriksa' => $validated['catatan_pemeriksa'] ?? null,
            'dokumentasi_terlampir' => (! empty($mergedPhotos) || $hasAnyChecklistPhotos || $hasAnyFollowUpPhotos)
                ? 'Ya'
                : ($validated['dokumentasi_terlampir'] ?? 'Tidak'),
            'temuan_keselamatan' => $validated['temuan_keselamatan'] ?? 'Tidak ada',
            'foto_dokumentasi' => $mergedPhotos,
            'ttd_pemeriksa_nama' => $validated['ttd_pemeriksa_nama'] ?? $validated['nama_pemeriksa'],
            'ttd_pemeriksa_tanggal' => $validated['ttd_pemeriksa_tanggal'] ?? $validated['tanggal_pemeriksaan'],
            'ttd_pemeriksa_data' => $validated['ttd_pemeriksa_data'] ?? $inspection->ttd_pemeriksa_data,
            'nama_koordinator' => $validated['nama_koordinator'] ?? null,
            'ttd_koordinator_tanggal' => $validated['ttd_koordinator_tanggal'] ?? null,
            'ttd_koordinator_data' => $validated['ttd_koordinator_data'] ?? $inspection->ttd_koordinator_data,
            'nama_atasan' => $validated['nama_atasan'] ?? null,
            'ttd_atasan_tanggal' => $validated['ttd_atasan_tanggal'] ?? null,
            'ttd_atasan_data' => $validated['ttd_atasan_data'] ?? $inspection->ttd_atasan_data,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect('/layanan-publik/berhias')
            ->with('success', "Data pemeriksaan BERHIAS {$inspection->registration_no} berhasil diperbarui.");
    }

    /**
     * Quick update of follow-up action items (status / completion date).
     */
    public function updateFollowUp(Request $request, int $id): RedirectResponse
    {
        $inspection = BerhiasInspection::findOrFail($id);

        $request->validate([
            'follow_ups' => ['nullable', 'array'],
            'index' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:'.implode(',', BerhiasInspection::FOLLOW_UP_STATUSES)],
            'tanggal_selesai' => ['nullable', 'date'],
        ]);

        if ($request->has('follow_ups')) {
            $followUps = $this->normalizeFollowUps($request->input('follow_ups', []));
        } elseif ($request->has('index')) {
            $followUps = is_array($inspection->follow_ups) ? $inspection->follow_ups : [];
            $idx = (int) $request->input('index');
            if (isset($followUps[$idx])) {
                $followUps[$idx]['status'] = (string) $request->input('status', 'Belum ditindaklanjuti');
                $followUps[$idx]['tanggal_selesai'] = $request->input('tanggal_selesai');
            }
            $followUps = $this->normalizeFollowUps($followUps);
        } else {
            $followUps = is_array($inspection->follow_ups) ? $inspection->follow_ups : [];
        }

        $inspection->update([
            'follow_ups' => $followUps,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect('/layanan-publik/berhias')
            ->with('success', "Status tindak lanjut {$inspection->registration_no} berhasil diperbarui.");
    }

    /**
     * Soft-delete a BERHIAS inspection record.
     */
    public function destroy(int $id): RedirectResponse
    {
        $inspection = BerhiasInspection::findOrFail($id);
        $regNo = $inspection->registration_no;
        $inspection->delete();

        return redirect('/layanan-publik/berhias')
            ->with('success', "Pemeriksaan BERHIAS {$regNo} berhasil dihapus.");
    }

    /**
     * Stream official A4 PDF printout of a BERHIAS inspection.
     */
    public function pdf(int $id)
    {
        $inspection = BerhiasInspection::findOrFail($id);

        return $this->streamInspectionPdf($inspection);
    }

    /**
     * Validate request payload, evaluate checklist, upload photos, and persist BERHIAS inspection.
     */
    protected function createInspectionFromRequest(Request $request): BerhiasInspection
    {
        $validated = $this->validateInspection($request);
        $rawChecklist = $this->decodeJsonArray($request->input('checklist'));
        $this->validateChecklistRules($rawChecklist);

        $evaluated = BerhiasInspection::evaluateChecklist($rawChecklist);
        $checklistWithPhotos = $this->attachChecklistPhotos($request, $evaluated['checklist']);
        $followUps = $this->attachFollowUpPhotos($request, $this->decodeJsonArray($request->input('follow_ups')));
        $photos = $this->processPhotoUploads($request);
        $hasAnyChecklistPhotos = $this->hasChecklistPhotos($checklistWithPhotos);
        $hasAnyFollowUpPhotos = $this->hasFollowUpPhotos($followUps);

        return BerhiasInspection::create([
            'nama_instansi' => $validated['nama_instansi'],
            'gedung_area' => $validated['gedung_area'],
            'tanggal_pemeriksaan' => $validated['tanggal_pemeriksaan'],
            'pukul_pemeriksaan' => $validated['pukul_pemeriksaan'] ?? null,
            'nama_pemeriksa' => $validated['nama_pemeriksa'],
            'jabatan_pemeriksa' => $validated['jabatan_pemeriksa'] ?? null,
            'periode_triwulan' => $validated['periode_triwulan'],
            'pemeriksaan_ke' => (int) ($validated['pemeriksaan_ke'] ?? 1),
            'checklist' => $checklistWithPhotos,
            'kriteria_berlaku' => $evaluated['summary']['kriteria_berlaku'],
            'skor_diperoleh' => $evaluated['summary']['skor_diperoleh'],
            'skor_maksimum' => $evaluated['summary']['skor_maksimum'],
            'nilai_persen' => $evaluated['summary']['nilai_persen'],
            'target_tercapai' => $evaluated['summary']['target_tercapai'],
            'follow_ups' => $followUps,
            'catatan_pemeriksa' => $validated['catatan_pemeriksa'] ?? null,
            'dokumentasi_terlampir' => (! empty($photos) || $hasAnyChecklistPhotos || $hasAnyFollowUpPhotos)
                ? 'Ya'
                : ($validated['dokumentasi_terlampir'] ?? 'Tidak'),
            'temuan_keselamatan' => $validated['temuan_keselamatan'] ?? 'Tidak ada',
            'foto_dokumentasi' => $photos,
            'ttd_pemeriksa_nama' => $validated['ttd_pemeriksa_nama'] ?? $validated['nama_pemeriksa'],
            'ttd_pemeriksa_tanggal' => $validated['ttd_pemeriksa_tanggal'] ?? $validated['tanggal_pemeriksaan'],
            'ttd_pemeriksa_data' => $validated['ttd_pemeriksa_data'] ?? null,
            'nama_koordinator' => $validated['nama_koordinator'] ?? null,
            'ttd_koordinator_tanggal' => $validated['ttd_koordinator_tanggal'] ?? null,
            'ttd_koordinator_data' => $validated['ttd_koordinator_data'] ?? null,
            'nama_atasan' => $validated['nama_atasan'] ?? null,
            'ttd_atasan_tanggal' => $validated['ttd_atasan_tanggal'] ?? null,
            'ttd_atasan_data' => $validated['ttd_atasan_data'] ?? null,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);
    }

    /**
     * Render and stream the A4 BERHIAS PDF document for a given inspection model.
     */
    protected function streamInspectionPdf(BerhiasInspection $inspection)
    {
        $photoImages = [];
        foreach ($inspection->foto_dokumentasi ?? [] as $photo) {
            if ($encoded = $this->encodeStoragePhoto($photo)) {
                $photoImages[] = $encoded;
            }
        }

        $checklistPhotoMap = [];
        foreach ($inspection->checklist ?? [] as $row) {
            $no = (int) ($row['no'] ?? 0);
            $encodedList = [];
            foreach ($row['fotos'] ?? [] as $photo) {
                if ($encoded = $this->encodeStoragePhoto($photo)) {
                    $encodedList[] = $encoded;
                }
            }
            if (! empty($encodedList)) {
                $checklistPhotoMap[$no] = $encodedList;
            }
        }

        $followUpPhotoMap = [];
        foreach (array_values($inspection->follow_ups ?? []) as $idx => $fu) {
            $encodedList = [];
            foreach ($fu['fotos'] ?? [] as $photo) {
                if ($encoded = $this->encodeStoragePhoto($photo)) {
                    $encodedList[] = $encoded;
                }
            }
            if (! empty($encodedList)) {
                $followUpPhotoMap[$idx] = $encodedList;
            }
        }

        $pdf = Pdf::loadView('pdf.berhias-inspection-pdf', [
            'inspection' => $inspection,
            'photoImages' => $photoImages,
            'checklistPhotoMap' => $checklistPhotoMap,
            'followUpPhotoMap' => $followUpPhotoMap,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $filename = 'BERHIAS_'.str_replace('-', '_', $inspection->registration_no).'.pdf';

        return $pdf->stream($filename);
    }

    protected function encodeStoragePhoto(mixed $photo): ?array
    {
        $path = is_array($photo) ? ($photo['path'] ?? null) : null;
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }
        $fullPath = Storage::disk('public')->path($path);
        $mime = @mime_content_type($fullPath) ?: 'image/jpeg';

        return [
            'name' => $photo['original_name'] ?? basename($path),
            'src' => 'data:'.$mime.';base64,'.base64_encode(file_get_contents($fullPath)),
        ];
    }

    /**
     * Export filtered BERHIAS inspections to Excel (.xlsx).
     */
    public function export(Request $request): StreamedResponse
    {
        $periode = trim((string) $request->query('periode', ''));
        $gedungArea = trim((string) $request->query('gedung_area', ''));
        $target = trim((string) $request->query('target', ''));
        $search = trim((string) $request->query('search', ''));

        $inspections = BerhiasInspection::query()
            ->when($periode !== '', fn ($q) => $q->where('periode_triwulan', $periode))
            ->when($gedungArea !== '', fn ($q) => $q->where('gedung_area', $gedungArea))
            ->when($target === 'tercapai', fn ($q) => $q->where('target_tercapai', true))
            ->when($target === 'belum', fn ($q) => $q->where('target_tercapai', false))
            ->when($search !== '', fn ($q) => $q->search($search))
            ->latest('tanggal_pemeriksaan')
            ->latest('id')
            ->get();

        $spreadsheet = $this->workbookExport->build($inspections, [
            'periode' => $periode,
            'gedung_area' => $gedungArea,
        ]);

        $writer = new Xlsx($spreadsheet);
        $filename = 'LAPORAN_BERHIAS_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    protected function validateInspection(Request $request): array
    {
        return $request->validate([
            'nama_instansi' => ['required', 'string', 'max:255'],
            'gedung_area' => ['required', 'string', 'max:255'],
            'tanggal_pemeriksaan' => ['required', 'date'],
            'pukul_pemeriksaan' => ['nullable', 'string', 'max:20'],
            'nama_pemeriksa' => ['required', 'string', 'max:255'],
            'jabatan_pemeriksa' => ['nullable', 'string', 'max:255'],
            'periode_triwulan' => ['required', 'string', 'max:64'],
            'pemeriksaan_ke' => ['required', 'integer', 'min:1', 'max:999'],
            'checklist' => ['required'],
            'follow_ups' => ['nullable'],
            'catatan_pemeriksa' => ['nullable', 'string', 'max:3000'],
            'dokumentasi_terlampir' => ['nullable', 'string', 'in:Ya,Tidak'],
            'temuan_keselamatan' => ['nullable', 'string', 'in:Ada,Tidak ada'],
            'ttd_pemeriksa_nama' => ['nullable', 'string', 'max:255'],
            'ttd_pemeriksa_tanggal' => ['nullable', 'date'],
            'ttd_pemeriksa_data' => ['nullable', 'string'],
            'nama_koordinator' => ['nullable', 'string', 'max:255'],
            'ttd_koordinator_tanggal' => ['nullable', 'date'],
            'ttd_koordinator_data' => ['nullable', 'string'],
            'nama_atasan' => ['nullable', 'string', 'max:255'],
            'ttd_atasan_tanggal' => ['nullable', 'date'],
            'ttd_atasan_data' => ['nullable', 'string'],
            'foto_dokumentasi' => ['nullable', 'array'],
            'foto_dokumentasi.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:12288'],
            'checklist_photos' => ['nullable', 'array'],
            'checklist_photos.*' => ['nullable', 'array'],
            'checklist_photos.*.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:12288'],
            'follow_up_photos' => ['nullable', 'array'],
            'follow_up_photos.*' => ['nullable', 'array'],
            'follow_up_photos.*.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:12288'],
        ]);
    }

    protected function decodeJsonArray(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    protected function validateChecklistRules(array $checklist): void
    {
        foreach ($checklist as $row) {
            $no = (int) ($row['no'] ?? 0);
            $skor = strtoupper(trim((string) ($row['skor'] ?? '')));
            $catatan = trim((string) ($row['catatan'] ?? ''));

            if (! in_array($skor, ['0', '1', '2', 'TB'], true)) {
                throw ValidationException::withMessages([
                    'checklist' => "Skor tidak valid pada kriteria #{$no}.",
                ]);
            }

            if ($skor === 'TB' && $catatan === '') {
                throw ValidationException::withMessages([
                    'checklist' => "Alasan pada Catatan/temuan wajib diisi apabila memilih TB (Tidak Berlaku) pada kriteria #{$no}.",
                ]);
            }
        }
    }

    /**
     * Merge retained existing photos with newly uploaded files per follow-up row.
     */
    protected function attachFollowUpPhotos(Request $request, array $rawFollowUps, array $existingFollowUps = []): array
    {
        $allowedByPath = [];
        foreach ($existingFollowUps as $row) {
            foreach ($row['fotos'] ?? [] as $photo) {
                if (is_array($photo) && ! empty($photo['path'])) {
                    $allowedByPath[$photo['path']] = $photo;
                }
            }
        }

        $uploadedFiles = $request->file('follow_up_photos', []);

        $withPhotos = collect($rawFollowUps)
            ->values()
            ->map(function ($row, int $idx) use ($allowedByPath, $uploadedFiles) {
                if (! is_array($row)) {
                    return $row;
                }

                $retained = [];
                foreach ($row['fotos'] ?? [] as $candidate) {
                    $path = is_array($candidate) ? ($candidate['path'] ?? null) : null;
                    if ($path && isset($allowedByPath[$path])) {
                        $retained[] = $allowedByPath[$path];
                    }
                }

                $uploadKey = $row['upload_key'] ?? $idx;
                $filesForRow = $uploadedFiles[$uploadKey] ?? ($uploadedFiles[(string) $uploadKey] ?? []);
                if (! is_array($filesForRow)) {
                    $filesForRow = $filesForRow ? [$filesForRow] : [];
                }

                foreach ($filesForRow as $file) {
                    if ($stored = $this->storeUploadedPhoto($file, 'berhias_fu')) {
                        $retained[] = $stored;
                    }
                }

                $row['fotos'] = array_values($retained);

                return $row;
            })
            ->all();

        return $this->normalizeFollowUps($withPhotos);
    }

    protected function hasFollowUpPhotos(array $followUps): bool
    {
        foreach ($followUps as $row) {
            if (! empty($row['fotos'])) {
                return true;
            }
        }

        return false;
    }

    protected function normalizeFollowUps(array $rows): array
    {
        return collect($rows)
            ->filter(function ($row) {
                if (! is_array($row)) {
                    return false;
                }

                return trim((string) ($row['kriteria_area'] ?? '')) !== ''
                    || trim((string) ($row['tindakan_perbaikan'] ?? '')) !== ''
                    || ! empty($row['fotos']);
            })
            ->map(function (array $row) {
                $status = (string) ($row['status'] ?? 'Belum ditindaklanjuti');
                if (! in_array($status, BerhiasInspection::FOLLOW_UP_STATUSES, true)) {
                    $status = 'Belum ditindaklanjuti';
                }

                $fotos = collect($row['fotos'] ?? [])
                    ->filter(fn ($photo) => is_array($photo) && ! empty($photo['path']))
                    ->values()
                    ->all();

                return [
                    'kriteria_area' => trim((string) ($row['kriteria_area'] ?? '')),
                    'tindakan_perbaikan' => trim((string) ($row['tindakan_perbaikan'] ?? '')),
                    'penanggung_jawab' => trim((string) ($row['penanggung_jawab'] ?? '')),
                    'target_tanggal' => ! empty($row['target_tanggal']) ? (string) $row['target_tanggal'] : null,
                    'status' => $status,
                    'tanggal_selesai' => ! empty($row['tanggal_selesai']) ? (string) $row['tanggal_selesai'] : null,
                    'fotos' => $fotos,
                ];
            })
            ->values()
            ->all();
    }

    protected function processPhotoUploads(Request $request): array
    {
        if (! $request->hasFile('foto_dokumentasi')) {
            return [];
        }

        $uploaded = [];
        foreach ($request->file('foto_dokumentasi') as $file) {
            if ($stored = $this->storeUploadedPhoto($file, 'berhias')) {
                $uploaded[] = $stored;
            }
        }

        return $uploaded;
    }

    /**
     * Merge retained existing photos with newly uploaded files per BERHIAS criterion.
     */
    protected function attachChecklistPhotos(Request $request, array $evaluatedChecklist, array $existingChecklist = []): array
    {
        $allowedByNo = [];
        foreach ($existingChecklist as $row) {
            $no = (int) ($row['no'] ?? 0);
            foreach ($row['fotos'] ?? [] as $photo) {
                if (! empty($photo['path'])) {
                    $allowedByNo[$no][$photo['path']] = $photo;
                }
            }
        }

        $uploadedFiles = $request->file('checklist_photos', []);

        return collect($evaluatedChecklist)->map(function (array $row) use ($allowedByNo, $uploadedFiles) {
            $no = (int) ($row['no'] ?? 0);
            $retained = [];
            foreach ($row['fotos'] ?? [] as $candidate) {
                $path = $candidate['path'] ?? null;
                if ($path && isset($allowedByNo[$no][$path])) {
                    $retained[] = $allowedByNo[$no][$path];
                }
            }

            $filesForNo = $uploadedFiles[$no] ?? [];
            if (! is_array($filesForNo)) {
                $filesForNo = $filesForNo ? [$filesForNo] : [];
            }

            foreach ($filesForNo as $file) {
                if ($stored = $this->storeUploadedPhoto($file, "berhias_k{$no}")) {
                    $retained[] = $stored;
                }
            }

            $row['fotos'] = array_values($retained);

            return $row;
        })->values()->all();
    }

    protected function hasChecklistPhotos(array $checklist): bool
    {
        foreach ($checklist as $row) {
            if (! empty($row['fotos'])) {
                return true;
            }
        }

        return false;
    }

    protected function storeUploadedPhoto(mixed $file, string $prefix = 'berhias'): ?array
    {
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $cleanName = $prefix.'_'.date('Ymd_His').'_'.Str::random(8).'.'.$ext;
        $path = $file->storeAs('berhias_inspections', $cleanName, 'public');

        return [
            'path' => $path,
            'url' => Storage::url($path),
            'original_name' => $file->getClientOriginalName(),
            'uploaded_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Resolve active Induk & Wilker options for the BERHIAS area dropdown.
     */
    protected function resolveAreaOptions(): array
    {
        if (Schema::hasTable('kantor_wilkers')) {
            $items = KantorWilker::active()->get(['kode', 'nama', 'nama_pendek', 'tipe', 'is_induk']);
            if ($items->isNotEmpty()) {
                return $items->map(fn ($w) => [
                    'kode' => $w->kode,
                    'nama' => $w->nama,
                    'nama_pendek' => $w->nama_pendek,
                    'tipe' => $w->tipe,
                    'is_induk' => (bool) $w->is_induk,
                ])->all();
            }
        }

        return collect(KantorWilker::DEFAULT_OFFICES)
            ->map(fn ($w) => [
                'kode' => $w['kode'],
                'nama' => $w['nama'],
                'nama_pendek' => $w['nama_pendek'],
                'tipe' => $w['tipe'],
                'is_induk' => (bool) ($w['is_induk'] ?? false),
            ])
            ->values()
            ->all();
    }
}
