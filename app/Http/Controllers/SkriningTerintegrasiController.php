<?php

namespace App\Http\Controllers;

use App\Exports\SkriningTerintegrasiExport;
use App\Models\KantorWilker;
use App\Models\SkriningTerintegrasi;
use App\Services\PrlDukService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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

class SkriningTerintegrasiController extends Controller
{
    public function __construct(
        private readonly SkriningTerintegrasiExport $exporter,
        private readonly PrlDukService $dukService,
    ) {}

    public function index(Request $request): Response
    {
        $wilker = trim((string) $request->query('wilker', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $kesimpulan = trim((string) $request->query('kesimpulan', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 15)));

        $baseQuery = SkriningTerintegrasi::query();
        $filteredQuery = $this->applyFilters(clone $baseQuery, $wilker, $bulan, $kesimpulan, $search);

        $records = (clone $filteredQuery)
            ->latest('tanggal_periksa')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $allMatching = (clone $filteredQuery)
            ->latest('tanggal_periksa')
            ->latest('id')
            ->get([
                'id',
                'wilker',
                'tempat',
                'tanggal_periksa',
                'is_penjamah_makanan',
                'skrining_tb',
                'skrining_hiv',
                'skrining_jiwa',
                'faktor_resiko_hati',
                'rapid_hiv',
                'kesimpulan',
                'rujukan_status',
            ]);

        $summary = $this->buildSummary($allMatching, (clone $baseQuery)->count());
        $medicalStaff = $this->dukService->getMedicalStaffOptions();

        return Inertia::render('KesehatanOrang/SkriningTerintegrasiIndex', [
            'filters' => [
                'wilker' => $wilker,
                'bulan' => $bulan,
                'kesimpulan' => $kesimpulan,
                'search' => $search,
                'per_page' => $perPage,
            ],
            'summary' => $summary,
            'records' => $records,
            'formSchema' => SkriningTerintegrasi::formSchema(),
            'wilkerOptions' => $this->resolveWilkerOptions(),
            'dokterOptions' => $medicalStaff['dokter'] ?? [],
            'publicFormPath' => '/skrining-terintegrasi',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeMultipartInputs($request);
        $validated = $this->validatePayload($request);
        [$uploadedPhotos, $exifCoords] = $this->processUploadedPhotos($request);

        $attrs = $this->extractWritableAttributes($validated, $exifCoords);
        $attrs['registration_no'] = SkriningTerintegrasi::generateRegistrationNo($validated['tanggal_periksa']);
        $attrs['foto_dokumentasi'] = $uploadedPhotos;
        $attrs['created_by'] = $request->user()?->id;
        $attrs['updated_by'] = $request->user()?->id;

        SkriningTerintegrasi::create($attrs);

        return redirect()
            ->route('kesehatan-orang.skrining-terintegrasi.index')
            ->with('success', 'Data Skrining Terintegrasi berhasil disimpan.');
    }

    public function update(Request $request, SkriningTerintegrasi $record): RedirectResponse
    {
        $this->normalizeMultipartInputs($request);
        $validated = $this->validatePayload($request);
        [$uploadedPhotos, $exifCoords] = $this->processUploadedPhotos($request);

        $attrs = $this->extractWritableAttributes($validated, $exifCoords);

        if ($request->has('retained_photos')) {
            $retainedPaths = collect($request->input('retained_photos', []))
                ->map(fn ($p) => is_string($p) ? trim($p) : '')
                ->filter()
                ->all();
            $existing = collect($record->foto_dokumentasi ?? [])
                ->filter(fn ($photo) => is_array($photo) && in_array($photo['path'] ?? '', $retainedPaths, true))
                ->values()
                ->all();
            $attrs['foto_dokumentasi'] = array_merge($existing, $uploadedPhotos);
        } elseif (! empty($uploadedPhotos)) {
            $attrs['foto_dokumentasi'] = array_merge($record->foto_dokumentasi ?? [], $uploadedPhotos);
        }

        $attrs['updated_by'] = $request->user()?->id;
        $record->update($attrs);

        return redirect()
            ->route('kesehatan-orang.skrining-terintegrasi.index')
            ->with('success', 'Data Skrining Terintegrasi berhasil diperbarui.');
    }

    public function destroy(SkriningTerintegrasi $record): RedirectResponse
    {
        $record->delete();

        return redirect()
            ->route('kesehatan-orang.skrining-terintegrasi.index')
            ->with('success', 'Data Skrining Terintegrasi berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $wilker = trim((string) $request->query('wilker', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $kesimpulan = trim((string) $request->query('kesimpulan', ''));
        $search = trim((string) $request->query('search', ''));

        $rows = $this->applyFilters(SkriningTerintegrasi::query(), $wilker, $bulan, $kesimpulan, $search)
            ->orderBy('tanggal_periksa')
            ->orderBy('id')
            ->get();

        $spreadsheet = $this->exporter->build($rows, [
            'wilker' => $wilker,
            'bulan' => $bulan,
            'kesimpulan' => $kesimpulan,
        ]);

        $filename = 'SKRINING_TERINTEGRASI_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(SkriningTerintegrasi $record)
    {
        return $this->streamRecordPdf($record);
    }

    // ==================== PUBLIC FORM & RECEIPT ENDPOINTS ====================

    public function publicForm(Request $request): Response
    {
        $medicalStaff = $this->dukService->getMedicalStaffOptions();

        return Inertia::render('KesehatanOrang/PublicSkriningForm', [
            'formSchema' => SkriningTerintegrasi::formSchema(),
            'wilkerOptions' => $this->resolveWilkerOptions(),
            'dokterOptions' => $medicalStaff['dokter'] ?? [],
            'initialWilker' => trim((string) $request->query('wilker', '')),
            'submitUrl' => '/skrining-terintegrasi/submit',
        ]);
    }

    public function publicStore(Request $request): RedirectResponse
    {
        $this->normalizeMultipartInputs($request);
        $validated = $this->validatePayload($request);
        [$uploadedPhotos, $exifCoords] = $this->processUploadedPhotos($request);

        $attrs = $this->extractWritableAttributes($validated, $exifCoords);
        $attrs['registration_no'] = SkriningTerintegrasi::generateRegistrationNo($validated['tanggal_periksa']);
        $attrs['foto_dokumentasi'] = $uploadedPhotos;

        $record = SkriningTerintegrasi::create($attrs);

        return redirect()
            ->route('skrining-terintegrasi.public.receipt', $record->registration_no)
            ->with('success', "Data Skrining Terintegrasi {$record->registration_no} berhasil dikirim.");
    }

    public function publicReceipt(string $registrationNo): Response
    {
        $record = SkriningTerintegrasi::where('registration_no', $registrationNo)->firstOrFail();

        return Inertia::render('KesehatanOrang/PublicSkriningReceipt', [
            'record' => $record,
            'formSchema' => SkriningTerintegrasi::formSchema(),
            'public_form_url' => route('skrining-terintegrasi.public', absolute: false),
            'pdf_url' => route('skrining-terintegrasi.public.pdf', $record->registration_no, absolute: false),
        ]);
    }

    public function publicPdf(string $registrationNo)
    {
        $record = SkriningTerintegrasi::where('registration_no', $registrationNo)->firstOrFail();

        return $this->streamRecordPdf($record);
    }

    protected function streamRecordPdf(SkriningTerintegrasi $record)
    {
        $photoImages = [];
        foreach ($record->foto_dokumentasi ?? [] as $photo) {
            $path = is_array($photo) ? ($photo['path'] ?? null) : null;
            if ($path && Storage::disk('public')->exists($path)) {
                $fullPath = Storage::disk('public')->path($path);
                $mime = @mime_content_type($fullPath) ?: 'image/jpeg';
                $raw = @file_get_contents($fullPath);
                if ($raw !== false) {
                    $photoImages[] = [
                        'dataUri' => 'data:'.$mime.';base64,'.base64_encode($raw),
                    ];
                }
            }
        }

        $pdf = Pdf::loadView('pdf.skrining_terintegrasi', [
            'record' => $record,
            'schema' => SkriningTerintegrasi::formSchema(),
            'photoImages' => $photoImages,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $filename = 'SKRINING_TERINTEGRASI_'.str_replace('-', '_', $record->registration_no).'.pdf';

        return $pdf->stream($filename);
    }

    protected function applyFilters(
        Builder $query,
        string $wilker,
        string $bulan,
        string $kesimpulan,
        string $search
    ): Builder {
        if ($wilker !== '') {
            $query->where('wilker', $wilker);
        }

        if ($bulan !== '') {
            if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                [$year, $month] = explode('-', $bulan);
                $query->whereYear('tanggal_periksa', (int) $year)
                    ->whereMonth('tanggal_periksa', (int) $month);
            } elseif (preg_match('/^\d{1,2}$/', $bulan)) {
                $query->whereMonth('tanggal_periksa', (int) $bulan);
            }
        }

        if ($kesimpulan !== '') {
            $query->where('kesimpulan', $kesimpulan);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('no_ktp', 'like', $like)
                    ->orWhere('tempat', 'like', $like)
                    ->orWhere('registration_no', 'like', $like)
                    ->orWhere('pekerjaan', 'like', $like)
                    ->orWhere('diagnosa_medis', 'like', $like)
                    ->orWhere('icd_10', 'like', $like)
                    ->orWhere('dokter_pemeriksa', 'like', $like);
            });
        }

        return $query;
    }

    protected function buildSummary($rows, int $totalAll): array
    {
        $fitCount = $rows->where('kesimpulan', SkriningTerintegrasi::KESIMPULAN_FIT)->count();
        $fitWithNoteCount = $rows->where('kesimpulan', SkriningTerintegrasi::KESIMPULAN_FIT_WITH_NOTE)->count();
        $unfitCount = $rows->where('kesimpulan', SkriningTerintegrasi::KESIMPULAN_UNFIT)->count();

        $tbRiskCount = $rows->filter(function ($r) {
            return collect($r->skrining_tb ?? [])->where('jawaban', 'Ya')->isNotEmpty();
        })->count();

        $hivRiskCount = $rows->filter(function ($r) {
            if ($r->rapid_hiv === 'Reaktif') {
                return true;
            }
            $utama = $r->skrining_hiv['utama'] ?? ($r->skrining_hiv ?? []);

            return collect($utama)->where('jawaban', 'Ya')->count() >= 3;
        })->count();

        $byWilker = $rows
            ->groupBy(fn ($r) => $r->wilker ?: ($r->tempat ?: 'Lainnya'))
            ->map(fn ($group, $label) => [
                'name' => $label,
                'total' => $group->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $byMonth = $rows
            ->groupBy(fn ($r) => $r->tanggal_periksa ? Carbon::parse($r->tanggal_periksa)->format('Y-m') : 'Unknown')
            ->map(function ($group, $ym) {
                $label = preg_match('/^\d{4}-\d{2}$/', $ym)
                    ? Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y')
                    : $ym;

                return [
                    'month' => $ym,
                    'label' => $label,
                    'total' => $group->count(),
                ];
            })
            ->sortBy('month')
            ->values()
            ->all();

        return [
            'total_all' => $totalAll,
            'total_filtered' => $rows->count(),
            'fit_count' => $fitCount,
            'fit_with_note_count' => $fitWithNoteCount,
            'unfit_count' => $unfitCount,
            'tb_risk_count' => $tbRiskCount,
            'hiv_risk_count' => $hivRiskCount,
            'penjamah_count' => $rows->where('is_penjamah_makanan', true)->count(),
            'rujukan_count' => $rows->where('rujukan_status', 'YA')->count(),
            'by_wilker' => $byWilker,
            'by_month' => $byMonth,
        ];
    }

    protected function validatePayload(Request $request): array
    {
        return $request->validate([
            'wilker' => ['nullable', 'string', 'max:120'],
            'tempat' => ['required', 'string', 'max:255'],
            'tanggal_periksa' => ['required', 'date'],
            'no_ktp' => ['required', 'string', 'max:32'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'usia' => ['nullable', 'string', 'max:40'],
            'jenis_kelamin' => ['nullable', 'string', Rule::in(['Laki-laki', 'Perempuan'])],
            'pekerjaan' => ['nullable', 'string', 'max:255'],
            'is_penjamah_makanan' => ['nullable', 'boolean'],
            'pendidikan' => ['nullable', 'string', 'max:80'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'status_pernikahan' => ['nullable', 'string', 'max:40'],
            'no_telepon' => ['nullable', 'string', 'max:32'],
            'riwayat_kesehatan_sekarang' => ['nullable', 'string', 'max:2000'],
            'riwayat_kesehatan_dahulu' => ['nullable', 'string', 'max:2000'],
            'riwayat_penyakit_keluarga' => ['nullable', 'string', 'max:2000'],
            'obat_rutin' => ['nullable', 'string', 'max:2000'],
            'penjamah_makanan' => ['nullable', 'array'],
            'faktor_risiko_ptm' => ['nullable', 'array'],
            'skrining_tb' => ['nullable', 'array'],
            'skrining_hiv' => ['nullable', 'array'],
            'skrining_jiwa' => ['nullable', 'array'],
            'faktor_resiko_hati' => ['nullable', 'array'],
            'tekanan_darah' => ['nullable', 'string', 'max:32'],
            'suhu' => ['nullable', 'string', 'max:32'],
            'tinggi_badan' => ['nullable', 'string', 'max:32'],
            'berat_badan' => ['nullable', 'string', 'max:32'],
            'lingkar_perut' => ['nullable', 'string', 'max:32'],
            'gula_darah' => ['nullable', 'string', 'max:32'],
            'asam_urat' => ['nullable', 'string', 'max:32'],
            'kolesterol' => ['nullable', 'string', 'max:32'],
            'rapid_hiv' => ['nullable', 'string', Rule::in(['Reaktif', 'Non Reaktif'])],
            'personal_hygiene' => ['nullable', 'array'],
            'pemeriksaan_fisik_detail' => ['nullable', 'array'],
            'icd_10' => ['nullable', 'string', 'max:120'],
            'diagnosa_medis' => ['nullable', 'string', 'max:2000'],
            'kesimpulan' => ['nullable', 'string', Rule::in(SkriningTerintegrasi::KESIMPULAN_OPTIONS)],
            'rujukan_status' => ['nullable', 'string', Rule::in(['TIDAK', 'YA'])],
            'rujukan_keterangan' => ['nullable', 'string', 'max:255'],
            'resep_obat' => ['nullable', 'array'],
            'resep_obat.*' => ['nullable', 'string', 'max:255'],
            'dokter_pemeriksa' => ['nullable', 'string', 'max:255'],
            'ttd_dokter' => ['nullable', 'string'],
            'ttd_yang_diperiksa' => ['nullable', 'string'],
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
        $jsonFields = [
            'penjamah_makanan',
            'faktor_risiko_ptm',
            'skrining_tb',
            'skrining_hiv',
            'skrining_jiwa',
            'faktor_resiko_hati',
            'personal_hygiene',
            'pemeriksaan_fisik_detail',
            'resep_obat',
            'retained_photos',
        ];

        foreach ($jsonFields as $field) {
            $raw = $request->input($field);
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $request->merge([$field => $decoded]);
                }
            }
        }
    }

    protected function extractWritableAttributes(array $validated, ?array $exifCoords = null): array
    {
        $tanggalLahir = $validated['tanggal_lahir'] ?? null;
        $usia = $validated['usia'] ?? null;
        if ($tanggalLahir) {
            $usia = SkriningTerintegrasi::computeAgeLabel($tanggalLahir, $validated['tanggal_periksa'] ?? null) ?? $usia;
        }

        $hivRaw = $validated['skrining_hiv'] ?? [];
        $hivUtama = is_array($hivRaw['utama'] ?? null) ? $hivRaw['utama'] : [];
        $hivLanjutan = is_array($hivRaw['lanjutan'] ?? null) ? $hivRaw['lanjutan'] : [];
        $hivYaCount = collect($hivUtama)->where('jawaban', 'Ya')->count();

        $latitude = isset($validated['latitude']) && $validated['latitude'] !== '' ? (float) $validated['latitude'] : null;
        $longitude = isset($validated['longitude']) && $validated['longitude'] !== '' ? (float) $validated['longitude'] : null;
        if ($exifCoords !== null && ($latitude === null || $longitude === null)) {
            $latitude = $exifCoords['latitude'];
            $longitude = $exifCoords['longitude'];
        }

        $resepList = collect($validated['resep_obat'] ?? [])
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->values()
            ->all();

        return [
            'wilker' => $validated['wilker'] ?? null,
            'tempat' => $validated['tempat'],
            'tanggal_periksa' => $validated['tanggal_periksa'],
            'no_ktp' => $validated['no_ktp'] ?? null,
            'nama_lengkap' => $validated['nama_lengkap'],
            'tanggal_lahir' => $tanggalLahir,
            'usia' => $usia,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'is_penjamah_makanan' => (bool) ($validated['is_penjamah_makanan'] ?? false),
            'pendidikan' => $validated['pendidikan'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'status_pernikahan' => $validated['status_pernikahan'] ?? null,
            'no_telepon' => $validated['no_telepon'] ?? null,
            'riwayat_kesehatan_sekarang' => $validated['riwayat_kesehatan_sekarang'] ?? null,
            'riwayat_kesehatan_dahulu' => $validated['riwayat_kesehatan_dahulu'] ?? null,
            'riwayat_penyakit_keluarga' => $validated['riwayat_penyakit_keluarga'] ?? null,
            'obat_rutin' => $validated['obat_rutin'] ?? null,
            'penjamah_makanan' => (bool) ($validated['is_penjamah_makanan'] ?? false)
                ? ($validated['penjamah_makanan'] ?? [])
                : [],
            'faktor_risiko_ptm' => $validated['faktor_risiko_ptm'] ?? [],
            'skrining_tb' => $validated['skrining_tb'] ?? [],
            'skrining_hiv' => [
                'utama' => $hivUtama,
                'lanjutan' => $hivYaCount >= 3 ? $hivLanjutan : [],
                'ya_count' => $hivYaCount,
            ],
            'skrining_jiwa' => $validated['skrining_jiwa'] ?? [],
            'faktor_resiko_hati' => $validated['faktor_resiko_hati'] ?? [],
            'tekanan_darah' => $validated['tekanan_darah'] ?? null,
            'suhu' => $validated['suhu'] ?? null,
            'tinggi_badan' => $validated['tinggi_badan'] ?? null,
            'berat_badan' => $validated['berat_badan'] ?? null,
            'lingkar_perut' => $validated['lingkar_perut'] ?? null,
            'gula_darah' => $validated['gula_darah'] ?? null,
            'asam_urat' => $validated['asam_urat'] ?? null,
            'kolesterol' => $validated['kolesterol'] ?? null,
            'rapid_hiv' => $validated['rapid_hiv'] ?? null,
            'personal_hygiene' => $validated['personal_hygiene'] ?? [],
            'pemeriksaan_fisik_detail' => $validated['pemeriksaan_fisik_detail'] ?? [],
            'icd_10' => $validated['icd_10'] ?? null,
            'diagnosa_medis' => $validated['diagnosa_medis'] ?? null,
            'kesimpulan' => $validated['kesimpulan'] ?? null,
            'rujukan_status' => $validated['rujukan_status'] ?? 'TIDAK',
            'rujukan_keterangan' => ($validated['rujukan_status'] ?? 'TIDAK') === 'YA'
                ? ($validated['rujukan_keterangan'] ?? null)
                : null,
            'resep_obat' => $resepList,
            'dokter_pemeriksa' => $validated['dokter_pemeriksa'] ?? null,
            'ttd_dokter' => $validated['ttd_dokter'] ?? null,
            'ttd_yang_diperiksa' => $validated['ttd_yang_diperiksa'] ?? null,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'lokasi_geotag' => $validated['lokasi_geotag'] ?? null,
        ];
    }

    /**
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
            $cleanName = 'skrining_'.date('Ymd_His').'_'.Str::random(8).'.'.$ext;
            $path = $file->storeAs('skrining_terintegrasi_photos', $cleanName, 'public');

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
            $flip = in_array(strtoupper((string) $hemisphere), ['S', 'W'], true) ? -1 : 1;

            return $flip * ($parseCoord($coordinate[0]) + ($parseCoord($coordinate[1]) / 60) + ($parseCoord($coordinate[2]) / 3600));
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

    protected function resolveWilkerOptions(): array
    {
        if (Schema::hasTable('kantor_wilkers')) {
            $items = KantorWilker::active()->get(['kode', 'nama', 'nama_pendek', 'moda', 'alamat', 'latitude', 'longitude']);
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
