<?php

namespace App\Http\Controllers;

use App\Exports\KesehatanOrangWorkbookExport;
use App\Models\KantorWilker;
use App\Models\KesehatanOrangRecord;
use App\Services\KesehatanOrangExcelImporter;
use App\Services\PrlDukService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KesehatanOrangController extends Controller
{
    public function __construct(
        private readonly KesehatanOrangWorkbookExport $workbookExport,
        private readonly KesehatanOrangExcelImporter $excelImporter,
        private readonly PrlDukService $dukService,
    ) {}

    /**
     * Unified PELATUK entry point under Kesehatan Orang, switchable via ?tab=.
     */
    public function pelatuk(Request $request): Response
    {
        $tab = trim((string) $request->query('tab', KesehatanOrangRecord::KATEGORI_ABK));
        if ($tab === 'form-rujukan') {
            return app(PelatukRujukanController::class)->index($request);
        }
        if ($tab === 'komorbid') {
            return app(PelatukKomorbidController::class)->index($request);
        }

        $kategori = KesehatanOrangRecord::slugToKategori($tab) ?? KesehatanOrangRecord::KATEGORI_ABK;

        return $this->index($request, $kategori);
    }

    /**
     * Search the complete WHO + Indonesian ICD-10 catalog (10,470+ codes).
     */
    public function searchIcd10(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $limit = min(80, max(10, (int) $request->query('limit', 60)));

        $path = resource_path('data/icd10_master.json');
        if (! is_file($path)) {
            return response()->json(['results' => []]);
        }

        static $catalog = null;
        if ($catalog === null) {
            $decoded = json_decode((string) file_get_contents($path), true);
            $catalog = is_array($decoded) ? $decoded : [];
        }

        if ($q === '') {
            $slice = array_slice($catalog, 0, $limit);

            return response()->json([
                'results' => array_map(fn ($r) => [
                    'code' => $r['code'],
                    'diagnosis' => $r['diagnosis'],
                    'label' => $r['code'].' — '.$r['diagnosis'],
                ], $slice),
            ]);
        }

        $prefixMatches = [];
        $codeMatches = [];
        $textMatches = [];
        $needle = mb_strtolower($q);

        foreach ($catalog as $row) {
            $code = (string) ($row['code'] ?? '');
            $diagnosis = (string) ($row['diagnosis'] ?? '');
            $codeLower = mb_strtolower($code);

            if (str_starts_with($codeLower, $needle)) {
                $prefixMatches[] = $row;
            } elseif (str_contains($codeLower, $needle)) {
                $codeMatches[] = $row;
            } elseif (str_contains(mb_strtolower($diagnosis), $needle)) {
                $textMatches[] = $row;
            }

            if (count($prefixMatches) >= $limit) {
                break;
            }
        }

        $merged = array_slice(array_merge($prefixMatches, $codeMatches, $textMatches), 0, $limit);

        return response()->json([
            'results' => array_map(fn ($r) => [
                'code' => $r['code'],
                'diagnosis' => $r['diagnosis'],
                'label' => $r['code'].' — '.$r['diagnosis'],
            ], $merged),
        ]);
    }

    /**
     * Render any of the 4 Kesehatan Orang service sub-menu pages.
     */
    public function index(Request $request, string $kategori): Response
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);

        $wilker = trim((string) $request->query('wilker', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 15)));

        $baseQuery = KesehatanOrangRecord::query()->where('kategori', $kategori);
        $filteredQuery = $this->applyFilters(clone $baseQuery, $wilker, $bulan, $search);

        $records = (clone $filteredQuery)
            ->latest('tanggal')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $allMatching = (clone $filteredQuery)
            ->latest('tanggal')
            ->latest('id')
            ->get([
                'id',
                'wilker',
                'tanggal',
                'faktor_resiko',
                'vaksin_yf',
                'vaksin_mm',
                'edukasi',
                'rujuk',
                'sks',
                'sklt',
                'sktlt',
                'siaos',
                'ambulans',
            ]);

        $summary = $this->buildSummary($kategori, $allMatching, (clone $baseQuery)->count());

        return Inertia::render('KesehatanOrang/PelayananIndex', [
            'kategori' => $kategori,
            'config' => $cfg,
            'riskFactorDefinitions' => KesehatanOrangRecord::FAKTOR_RESIKO_DEFINITIONS,
            'pemeriksaanFisikOptions' => KesehatanOrangRecord::PEMERIKSAAN_FISIK_OPTIONS,
            'jenisVaksinOptions' => KesehatanOrangRecord::JENIS_VAKSIN_OPTIONS,
            'wilkerOptions' => $this->resolveWilkerOptions($cfg['default_wilker_scope'] ?? 'all'),
            'petugasOptions' => $this->dukService->getMedicalStaffOptions(),
            'filters' => [
                'wilker' => $wilker,
                'bulan' => $bulan,
                'search' => $search,
                'per_page' => $perPage,
            ],
            'summary' => $summary,
            'records' => $records,
        ]);
    }

    public function store(Request $request, string $kategori): RedirectResponse
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $this->normalizeMultipartInputs($request);
        $validated = $this->validatePayload($request, $kategori);

        [$photos, $exifCoords] = $this->processUploadedPhotos($request);
        $attrs = $this->extractWritableAttributes($validated, $kategori);
        $attrs = $this->applyGpsFallback($attrs, $exifCoords);
        $attrs['foto_dokumentasi'] = $photos;
        $attrs = array_merge($attrs, $this->resolveSinkarkesDokumenAttributes($request, null, $attrs));

        $record = KesehatanOrangRecord::create(array_merge($attrs, [
            'registration_no' => KesehatanOrangRecord::generateRegistrationNo($kategori),
            'kategori' => $kategori,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]));

        return $this->redirectToWorkspace($request, $cfg)
            ->with('success', "Data {$cfg['short_title']} ({$record->registration_no}) berhasil disimpan.");
    }

    public function update(Request $request, int $record, string $kategori): RedirectResponse
    {
        $item = KesehatanOrangRecord::where('kategori', $kategori)->findOrFail($record);
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $this->normalizeMultipartInputs($request);
        $validated = $this->validatePayload($request, $kategori);

        $existingPhotos = is_array($item->foto_dokumentasi) ? $item->foto_dokumentasi : [];
        if ($request->has('retained_photos')) {
            $retainedSet = collect($validated['retained_photos'] ?? [])->filter()->values()->all();
            $existingPhotos = array_values(array_filter(
                $existingPhotos,
                fn ($p) => in_array($p['path'] ?? '', $retainedSet, true)
            ));
        }

        [$newPhotos, $exifCoords] = $this->processUploadedPhotos($request);
        $mergedPhotos = array_values(array_merge($existingPhotos, $newPhotos));

        $attrs = $this->extractWritableAttributes($validated, $kategori);
        $attrs = $this->applyGpsFallback($attrs, $exifCoords);
        $attrs['foto_dokumentasi'] = $mergedPhotos;
        $attrs = array_merge($attrs, $this->resolveSinkarkesDokumenAttributes($request, $item, $attrs));

        $item->update(array_merge($attrs, [
            'updated_by' => $request->user()?->id,
        ]));

        return $this->redirectToWorkspace($request, $cfg)
            ->with('success', "Data {$item->registration_no} berhasil diperbarui.");
    }

    public function destroy(Request $request, int $record, string $kategori): RedirectResponse
    {
        $item = KesehatanOrangRecord::where('kategori', $kategori)->findOrFail($record);
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $regNo = $item->registration_no;

        $item->delete();

        return $this->redirectToWorkspace($request, $cfg)
            ->with('success', "Data {$regNo} berhasil dihapus.");
    }

    public function import(Request $request, string $kategori): RedirectResponse
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
            'default_wilker' => ['nullable', 'string', 'max:120'],
        ]);

        $file = $request->file('file');
        $result = $this->excelImporter->import(
            $file->getRealPath(),
            $kategori,
            $request->input('default_wilker'),
            $request->user()?->id
        );

        return $this->redirectToWorkspace($request, $cfg)
            ->with(
                'success',
                "Impor Excel selesai: {$result['imported']} data ditambahkan ({$result['skipped']} baris dilewati)."
            );
    }

    protected function redirectToWorkspace(Request $request, array $cfg): RedirectResponse
    {
        $referer = (string) $request->headers->get('referer', '');
        if ($request->boolean('pelatuk') || str_contains($referer, '/kesehatan-orang/pelatuk')) {
            return redirect()->route('kesehatan-orang.pelatuk', ['tab' => $cfg['slug']]);
        }

        return redirect()->route('kesehatan-orang.'.$cfg['slug']);
    }

    public function export(Request $request, string $kategori): StreamedResponse
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);

        $wilker = trim((string) $request->query('wilker', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $search = trim((string) $request->query('search', ''));

        $records = $this->applyFilters(
            KesehatanOrangRecord::query()->where('kategori', $kategori),
            $wilker,
            $bulan,
            $search
        )
            ->latest('tanggal')
            ->latest('id')
            ->get();

        $spreadsheet = $this->workbookExport->build($kategori, $records, [
            'wilker' => $wilker,
            'bulan' => $bulan,
        ]);

        $writer = new Xlsx($spreadsheet);
        $filename = 'LAPORAN_'.strtoupper(str_replace('-', '_', $cfg['slug'])).'_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    protected function applyFilters(Builder $query, string $wilker, string $bulan, string $search): Builder
    {
        $query->when($wilker !== '', fn (Builder $q) => $q->where('wilker', $wilker))
            ->when($search !== '', fn (Builder $q) => $q->search($search));

        if ($bulan !== '') {
            if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()->toDateString();
                $end = Carbon::createFromFormat('Y-m', $bulan)->endOfMonth()->toDateString();
                $query->whereDate('tanggal', '>=', $start)
                    ->whereDate('tanggal', '<=', $end);
            } elseif (preg_match('/^\d{1,2}$/', $bulan) && (int) $bulan >= 1 && (int) $bulan <= 12) {
                $month = (int) $bulan;
                $start = Carbon::create(now()->year, $month, 1)->startOfMonth()->toDateString();
                $end = Carbon::create(now()->year, $month, 1)->endOfMonth()->toDateString();
                $query->whereDate('tanggal', '>=', $start)
                    ->whereDate('tanggal', '<=', $end);
            }
        }

        return $query;
    }

    protected function buildSummary(string $kategori, $rows, int $totalAll): array
    {
        $riskFactorCount = 0;
        foreach ($rows as $row) {
            $fr = $row->faktor_resiko ?? [];
            if (collect($fr)->contains(fn ($flag) => (bool) $flag)) {
                $riskFactorCount++;
            }
        }

        $byWilker = $rows->groupBy('wilker')
            ->map(fn ($group, $label) => ['wilker' => $label ?: 'Lainnya', 'count' => $group->count()])
            ->values()
            ->sortByDesc('count')
            ->values()
            ->all();

        $byMonth = $rows->groupBy(fn ($item) => optional($item->tanggal)->format('Y-m') ?: 'Tanpa Tanggal')
            ->map(fn ($group, $ym) => ['bulan' => $ym, 'count' => $group->count()])
            ->sortKeys()
            ->values()
            ->all();

        return [
            'total_all' => $totalAll,
            'total_filtered' => $rows->count(),
            'risk_detected' => $riskFactorCount,
            'rujuk_count' => $rows->filter(fn ($r) => trim((string) $r->rujuk) !== '')->count(),
            'edukasi_count' => $rows->where('edukasi', true)->count(),
            'sks_count' => $rows->where('sks', true)->count(),
            'sklt_count' => $rows->where('sklt', true)->count(),
            'sktlt_count' => $rows->where('sktlt', true)->count(),
            'siaos_count' => $rows->where('siaos', true)->count(),
            'ambulans_count' => $rows->where('ambulans', true)->count(),
            'vaksin_count' => $rows->filter(fn ($r) => $r->vaksin_yf || $r->vaksin_mm)->count(),
            'by_wilker' => $byWilker,
            'by_month' => $byMonth,
            'kategori' => $kategori,
        ];
    }

    protected function validatePayload(Request $request, string $kategori): array
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $fields = $cfg['fields'];

        return $request->validate([
            'wilker' => ['required', 'string', 'max:120'],
            'tanggal' => ['required', 'date'],
            'nama_kapal' => [$fields['nama_kapal'] ? 'nullable' : 'nullable', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'usia' => ['nullable', 'string', 'max:40'],
            'jenis_kelamin' => ['nullable', 'string', Rule::in(['Pria', 'Wanita', 'L', 'P'])],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'jenis_pasien' => ['nullable', 'string', 'max:64'],
            'penumpang_rute' => ['nullable', 'string', 'max:120'],
            'maskapai' => ['nullable', 'string', 'max:120'],
            'sinkarkes_url' => ['nullable', 'string', 'max:500'],
            'sinkarkes_dokumen' => ['nullable', 'file', 'mimes:pdf,jpeg,png,jpg,webp', 'max:10240'],
            'remove_sinkarkes_dokumen' => ['nullable', 'boolean'],
            'td' => ['nullable', 'string', 'max:32'],
            'nadi' => ['nullable', 'string', 'max:32'],
            'rr' => ['nullable', 'string', 'max:32'],
            'spo2' => ['nullable', 'string', 'max:32'],
            'suhu' => ['nullable', 'string', 'max:32'],
            'keluhan' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['nullable', 'string', 'max:2000'],
            'icd_10' => ['nullable', 'string', 'max:120'],
            'pemeriksaan_fisik' => ['nullable', 'array'],
            'pemeriksaan_fisik.*' => ['nullable', 'string', 'max:120'],
            'faktor_resiko' => ['nullable', 'array'],
            'terapi' => ['nullable', 'string', 'max:2000'],
            'edukasi' => ['nullable', 'boolean'],
            'vaksin_yf' => ['nullable', 'boolean'],
            'vaksin_mm' => ['nullable', 'boolean'],
            'jenis_vaksin' => ['nullable', 'string', 'max:120'],
            'rujuk' => ['nullable', 'string', 'max:255'],
            'sks' => ['nullable', 'boolean'],
            'sklt' => ['nullable', 'boolean'],
            'sktlt' => ['nullable', 'boolean'],
            'siaos' => ['nullable', 'boolean'],
            'ambulans' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'dokter' => ['nullable', 'string', 'max:255'],
            'perawat' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'lokasi_geotag' => ['nullable', 'string', 'max:255'],
            'retained_photos' => ['nullable', 'array'],
            'retained_photos.*' => ['nullable', 'string', 'max:500'],
            'foto_dokumentasi' => ['nullable', 'array'],
            'foto_dokumentasi.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:12288'],
        ]);
    }

    protected function normalizeMultipartInputs(Request $request): void
    {
        foreach (['faktor_resiko', 'pemeriksaan_fisik', 'retained_photos'] as $jsonField) {
            $raw = $request->input($jsonField);
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $request->merge([$jsonField => $decoded]);
                }
            }
        }
    }

    protected function extractWritableAttributes(array $validated, string $kategori): array
    {
        $cfg = KesehatanOrangRecord::getCategoryConfig($kategori);
        $fields = $cfg['fields'];
        $pengendalian = $fields['pengendalian'];

        $tanggalLahir = ! empty($validated['tanggal_lahir']) ? (string) $validated['tanggal_lahir'] : null;
        $computedUsia = $tanggalLahir
            ? KesehatanOrangRecord::computeUsiaFromBirthDate($tanggalLahir, $validated['tanggal'])
            : null;
        $usia = $computedUsia ?: ($validated['usia'] ?? null);

        $pemeriksaanFisik = ! empty($fields['pemeriksaan_fisik'])
            ? collect($validated['pemeriksaan_fisik'] ?? [])
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->unique()
                ->values()
                ->all()
            : [];

        return [
            'wilker' => trim((string) $validated['wilker']),
            'tanggal' => $validated['tanggal'],
            'nama_kapal' => $fields['nama_kapal'] ? ($validated['nama_kapal'] ?? null) : null,
            'nama' => trim((string) $validated['nama']),
            'tanggal_lahir' => $tanggalLahir,
            'usia' => $usia,
            'jenis_kelamin' => KesehatanOrangRecord::normalizeGender($validated['jenis_kelamin'] ?? null),
            'alamat' => $validated['alamat'] ?? null,
            'jenis_pasien' => $fields['jenis_pasien'] ? ($validated['jenis_pasien'] ?? null) : null,
            'penumpang_rute' => $fields['penumpang_rute'] ? ($validated['penumpang_rute'] ?? null) : null,
            'maskapai' => $fields['maskapai'] ? ($validated['maskapai'] ?? null) : null,
            'sinkarkes_url' => $fields['sinkarkes_url'] ? ($validated['sinkarkes_url'] ?? null) : null,
            'td' => $validated['td'] ?? null,
            'nadi' => $validated['nadi'] ?? null,
            'rr' => $validated['rr'] ?? null,
            'spo2' => $validated['spo2'] ?? null,
            'suhu' => $validated['suhu'] ?? null,
            'keluhan' => $validated['keluhan'] ?? null,
            'diagnosis' => $validated['diagnosis'] ?? null,
            'icd_10' => $validated['icd_10'] ?? null,
            'pemeriksaan_fisik' => $pemeriksaanFisik,
            'faktor_resiko' => KesehatanOrangRecord::normalizeFaktorResiko(
                $kategori,
                $validated['faktor_resiko'] ?? []
            ),
            'terapi' => ! empty($pengendalian['terapi']) ? ($validated['terapi'] ?? null) : null,
            'edukasi' => ! empty($pengendalian['edukasi']) && (bool) ($validated['edukasi'] ?? false),
            'vaksin_yf' => ! empty($pengendalian['vaksin_yf']) && (bool) ($validated['vaksin_yf'] ?? false),
            'vaksin_mm' => ! empty($pengendalian['vaksin_mm']) && (bool) ($validated['vaksin_mm'] ?? false),
            'jenis_vaksin' => ! empty($pengendalian['jenis_vaksin']) ? ($validated['jenis_vaksin'] ?? null) : null,
            'rujuk' => ! empty($pengendalian['rujuk']) ? ($validated['rujuk'] ?? null) : null,
            'sks' => ! empty($pengendalian['sks']) && (bool) ($validated['sks'] ?? false),
            'sklt' => ! empty($pengendalian['sklt']) && (bool) ($validated['sklt'] ?? false),
            'sktlt' => ! empty($pengendalian['sktlt']) && (bool) ($validated['sktlt'] ?? false),
            'siaos' => ! empty($pengendalian['siaos']) && (bool) ($validated['siaos'] ?? false),
            'ambulans' => ! empty($pengendalian['ambulans']) && (bool) ($validated['ambulans'] ?? false),
            'keterangan' => ! empty($pengendalian['keterangan']) ? ($validated['keterangan'] ?? null) : null,
            'dokter' => $validated['dokter'] ?? null,
            'perawat' => $validated['perawat'] ?? null,
            'latitude' => isset($validated['latitude']) && $validated['latitude'] !== '' ? (float) $validated['latitude'] : null,
            'longitude' => isset($validated['longitude']) && $validated['longitude'] !== '' ? (float) $validated['longitude'] : null,
            'lokasi_geotag' => $validated['lokasi_geotag'] ?? null,
        ];
    }

    /**
     * Store uploaded field photos and read GPS EXIF coordinates if available.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array{latitude: float, longitude: float}|null}
     */
    protected function processUploadedPhotos(Request $request): array
    {
        if (! $request->hasFile('foto_dokumentasi')) {
            return [[], null];
        }

        $uploaded = [];
        $firstExifGps = null;

        foreach ($request->file('foto_dokumentasi') as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $coords = $this->readPhotoExifGps($file->getRealPath());
            if ($coords !== null && $firstExifGps === null) {
                $firstExifGps = $coords;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $cleanName = 'pelatuk_'.date('Ymd_His').'_'.Str::random(8).'.'.$ext;
            $path = $file->storeAs('kesehatan_orang_photos', $cleanName, 'public');

            $uploaded[] = [
                'path' => $path,
                'url' => Storage::url($path),
                'original_name' => $file->getClientOriginalName(),
                'uploaded_at' => now()->toIso8601String(),
                'latitude' => $coords['latitude'] ?? null,
                'longitude' => $coords['longitude'] ?? null,
            ];
        }

        return [$uploaded, $firstExifGps];
    }

    protected function applyGpsFallback(array $attrs, ?array $exifCoords): array
    {
        if ($exifCoords !== null && ($attrs['latitude'] === null || $attrs['longitude'] === null)) {
            $attrs['latitude'] = $exifCoords['latitude'];
            $attrs['longitude'] = $exifCoords['longitude'];
        }

        return $attrs;
    }

    /**
     * Resolve uploaded or retained SINKARKES document attributes cleanly.
     *
     * @return array<string, mixed>
     */
    protected function resolveSinkarkesDokumenAttributes(
        Request $request,
        ?KesehatanOrangRecord $existing,
        array $currentAttrs
    ): array {
        if ($request->hasFile('sinkarkes_dokumen')) {
            $file = $request->file('sinkarkes_dokumen');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
                $cleanName = 'sinkarkes_'.date('Ymd_His').'_'.Str::random(8).'.'.$ext;
                $path = $file->storeAs('kesehatan_orang_sinkarkes', $cleanName, 'public');
                $url = Storage::url($path);

                return [
                    'sinkarkes_dokumen' => [
                        'path' => $path,
                        'url' => $url,
                        'original_name' => $file->getClientOriginalName(),
                        'uploaded_at' => now()->toIso8601String(),
                    ],
                    'sinkarkes_url' => $url,
                ];
            }
        }

        if ($request->boolean('remove_sinkarkes_dokumen')) {
            return [
                'sinkarkes_dokumen' => null,
                'sinkarkes_url' => null,
            ];
        }

        if ($existing) {
            return [
                'sinkarkes_dokumen' => $existing->sinkarkes_dokumen,
                'sinkarkes_url' => $currentAttrs['sinkarkes_url'] ?: $existing->sinkarkes_url,
            ];
        }

        return [
            'sinkarkes_dokumen' => null,
        ];
    }

    protected function readPhotoExifGps(?string $realPath): ?array
    {
        if (! $realPath || ! function_exists('exif_read_data')) {
            return null;
        }

        $exif = @exif_read_data($realPath);
        if (! is_array($exif) || empty($exif['GPSLatitude']) || empty($exif['GPSLongitude']) || empty($exif['GPSLatitudeRef']) || empty($exif['GPSLongitudeRef'])) {
            return null;
        }

        $parseCoord = function ($coord): float {
            if (is_numeric($coord)) {
                return (float) $coord;
            }
            if (is_string($coord) && str_contains($coord, '/')) {
                $parts = explode('/', $coord);
                if (count($parts) === 2 && (float) $parts[1] != 0.0) {
                    return (float) $parts[0] / (float) $parts[1];
                }
            }

            return 0.0;
        };

        $calc = function ($coordinate, $hemisphere) use ($parseCoord): ?float {
            if (! is_array($coordinate) || count($coordinate) < 3) {
                return null;
            }
            $degrees = $parseCoord($coordinate[0]);
            $minutes = $parseCoord($coordinate[1]);
            $seconds = $parseCoord($coordinate[2]);
            $flip = in_array(strtoupper((string) $hemisphere), ['S', 'W'], true) ? -1 : 1;

            return $flip * ($degrees + ($minutes / 60) + ($seconds / 3600));
        };

        $lat = $calc($exif['GPSLatitude'], $exif['GPSLatitudeRef']);
        $lng = $calc($exif['GPSLongitude'], $exif['GPSLongitudeRef']);

        if ($lat === null || $lng === null) {
            return null;
        }

        return [
            'latitude' => round($lat, 7),
            'longitude' => round($lng, 7),
        ];
    }

    /**
     * Resolve official Wilker options from KantorWilker with fallback to DEFAULT_OFFICES.
     */
    protected function resolveWilkerOptions(string $scope = 'all'): array
    {
        if (Schema::hasTable('kantor_wilkers')) {
            $query = match ($scope) {
                'laut' => KantorWilker::laut(),
                'udara' => KantorWilker::udara(),
                default => KantorWilker::active(),
            };
            $items = $query->get(['kode', 'nama', 'nama_pendek', 'moda', 'alamat', 'latitude', 'longitude']);
            if ($items->isNotEmpty()) {
                return $items->map(fn ($w) => [
                    'kode' => $w->kode,
                    'nama' => $w->nama,
                    'nama_pendek' => $w->nama_pendek,
                    'moda' => $w->moda,
                    'alamat' => $w->alamat,
                    'latitude' => $w->latitude,
                    'longitude' => $w->longitude,
                ])->all();
            }
        }

        return collect(KantorWilker::DEFAULT_OFFICES)
            ->map(fn ($w) => [
                'kode' => $w['kode'],
                'nama' => $w['nama'],
                'nama_pendek' => $w['nama_pendek'],
                'moda' => $w['moda'],
                'alamat' => $w['alamat'],
                'latitude' => $w['latitude'],
                'longitude' => $w['longitude'],
            ])
            ->values()
            ->all();
    }
}
