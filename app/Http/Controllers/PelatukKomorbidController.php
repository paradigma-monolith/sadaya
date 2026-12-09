<?php

namespace App\Http\Controllers;

use App\Exports\PelatukKomorbidExport;
use App\Models\KantorWilker;
use App\Models\PelatukKomorbid;
use App\Models\PelatukKomorbidMedicine;
use App\Services\PelatukKomorbidExcelImporter;
use App\Services\PrlDukService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PelatukKomorbidController extends Controller
{
    public function __construct(
        private readonly PelatukKomorbidExport $exporter,
        private readonly PelatukKomorbidExcelImporter $importer,
        private readonly PrlDukService $dukService,
    ) {}

    public function index(Request $request): Response
    {
        $wilker = trim((string) $request->query('wilker', ''));
        $statusVaksin = trim((string) $request->query('status_vaksin', ''));
        $komorbid = trim((string) $request->query('komorbid', ''));
        $source = trim((string) $request->query('source', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 15)));

        $baseQuery = PelatukKomorbid::query();
        $filteredQuery = $this->applyFilters(clone $baseQuery, $wilker, $statusVaksin, $komorbid, $source, $bulan, $search);

        $records = (clone $filteredQuery)
            ->latest('tanggal')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $allMatching = (clone $filteredQuery)
            ->get([
                'id',
                'wilker',
                'source',
                'status_vaksin',
                'rujukan',
                'suhu_gt_37_5',
                'asma',
                'ht',
                'dm',
                'jantung',
                'autoimun',
                'ginjal',
                'tb',
                'bulan',
            ]);

        $summary = $this->buildSummary($allMatching, (clone $baseQuery)->count());
        $medicalStaff = $this->dukService->getMedicalStaffOptions();

        return Inertia::render('KesehatanOrang/PelatukKomorbidIndex', [
            'filters' => [
                'wilker' => $wilker,
                'status_vaksin' => $statusVaksin,
                'komorbid' => $komorbid,
                'source' => $source,
                'bulan' => $bulan,
                'search' => $search,
                'per_page' => $perPage,
            ],
            'summary' => $summary,
            'records' => $records,
            'wilkerOptions' => $this->resolveWilkerOptions(),
            'dokterOptions' => $medicalStaff['dokter'] ?? [],
            'komorbidFlags' => PelatukKomorbid::KOMORBID_FLAGS,
            'statusVaksinOptions' => PelatukKomorbid::STATUS_VAKSIN_OPTIONS,
            'jenisVaksinSuggestions' => PelatukKomorbid::JENIS_VAKSIN_SUGGESTIONS,
            'tujuanNegaraSuggestions' => PelatukKomorbid::TUJUAN_NEGARA_SUGGESTIONS,
            'pemberianObatSuggestions' => $this->resolveMedicineOptions(true),
            'medicineOptions' => $this->resolveMedicineOptions(false),
            'medicineKategoriOptions' => PelatukKomorbidMedicine::KATEGORI_OPTIONS,
            'publicFormPath' => '/komorbid',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request, false);
        $attributes = $this->mapPayloadToAttributes($validated, PelatukKomorbid::SOURCE_INTERNAL);

        $attributes['registration_no'] = PelatukKomorbid::generateRegistrationNo($attributes['tanggal']);
        $attributes['created_by'] = $request->user()?->id;
        $attributes['updated_by'] = $request->user()?->id;

        $record = PelatukKomorbid::create($attributes);

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Data komorbid vaksinasi {$record->registration_no} berhasil disimpan.");
    }

    public function update(Request $request, PelatukKomorbid $record): RedirectResponse
    {
        $validated = $this->validatePayload($request, false);
        $attributes = $this->mapPayloadToAttributes($validated, $record->source ?: PelatukKomorbid::SOURCE_INTERNAL);
        $attributes['updated_by'] = $request->user()?->id;

        $record->update($attributes);

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Data komorbid vaksinasi {$record->registration_no} berhasil diperbarui.");
    }

    public function destroy(PelatukKomorbid $record): RedirectResponse
    {
        $regNo = $record->registration_no;
        $record->delete();

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Data komorbid vaksinasi {$regNo} berhasil dihapus.");
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
            'wilker' => ['nullable', 'string', 'max:120'],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('file')->getRealPath();
        $result = $this->importer->import(
            $path,
            $validated['wilker'] ?? null,
            $request->user()?->id,
            (bool) ($validated['replace_existing'] ?? false)
        );

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Import Excel komorbid selesai: {$result['imported']} baris berhasil diimpor ({$result['skipped']} baris kosong/header dilewati).");
    }

    public function storeMedicine(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nama = mb_strtoupper(trim((string) $validated['nama']));
        if (PelatukKomorbidMedicine::where('nama', $nama)->exists()) {
            return back()->withErrors([
                'nama' => 'Nama obat atau penatalaksanaan ini sudah terdaftar.',
            ]);
        }

        PelatukKomorbidMedicine::create([
            'nama' => $nama,
            'kategori' => ! empty($validated['kategori']) ? trim((string) $validated['kategori']) : null,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : 100,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Obat \"{$nama}\" berhasil ditambahkan ke daftar master.");
    }

    public function updateMedicine(Request $request, PelatukKomorbidMedicine $medicine): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nama = mb_strtoupper(trim((string) $validated['nama']));
        if (PelatukKomorbidMedicine::where('nama', $nama)->where('id', '!=', $medicine->id)->exists()) {
            return back()->withErrors([
                'nama' => 'Nama obat atau penatalaksanaan ini sudah digunakan entri lain.',
            ]);
        }

        $medicine->update([
            'nama' => $nama,
            'kategori' => ! empty($validated['kategori']) ? trim((string) $validated['kategori']) : null,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $medicine->sort_order,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $medicine->is_active,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Master obat \"{$nama}\" berhasil diperbarui.");
    }

    public function destroyMedicine(PelatukKomorbidMedicine $medicine): RedirectResponse
    {
        $nama = $medicine->nama;
        $medicine->delete();

        return redirect('/kesehatan-orang/komorbid')
            ->with('success', "Obat \"{$nama}\" berhasil dihapus dari daftar master.");
    }

    public function export(Request $request): StreamedResponse
    {
        $wilker = trim((string) $request->query('wilker', ''));
        $statusVaksin = trim((string) $request->query('status_vaksin', ''));
        $komorbid = trim((string) $request->query('komorbid', ''));
        $source = trim((string) $request->query('source', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $search = trim((string) $request->query('search', ''));

        $query = $this->applyFilters(PelatukKomorbid::query(), $wilker, $statusVaksin, $komorbid, $source, $bulan, $search);
        $records = $query->orderBy('tanggal')->orderBy('id')->get();

        $spreadsheet = $this->exporter->buildSpreadsheet($records);
        $filename = 'REKAP_KOMORBID_VAKSINASI_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(PelatukKomorbid $record)
    {
        return $this->streamRecordPdf($record);
    }

    // ==================== PUBLIC FORM & RECEIPT ENDPOINTS ====================

    public function publicForm(Request $request): Response
    {
        $medicalStaff = $this->dukService->getMedicalStaffOptions();

        return Inertia::render('KesehatanOrang/PublicKomorbidForm', [
            'wilkerOptions' => $this->resolveWilkerOptions(),
            'dokterOptions' => $medicalStaff['dokter'] ?? [],
            'komorbidFlags' => PelatukKomorbid::KOMORBID_FLAGS,
            'statusVaksinOptions' => PelatukKomorbid::STATUS_VAKSIN_OPTIONS,
            'jenisVaksinSuggestions' => PelatukKomorbid::JENIS_VAKSIN_SUGGESTIONS,
            'tujuanNegaraSuggestions' => PelatukKomorbid::TUJUAN_NEGARA_SUGGESTIONS,
            'pemberianObatSuggestions' => $this->resolveMedicineOptions(true),
            'initialWilker' => trim((string) $request->query('wilker', '')),
            'submitUrl' => '/komorbid/submit',
        ]);
    }

    public function publicStore(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request, true);
        $attributes = $this->mapPayloadToAttributes($validated, PelatukKomorbid::SOURCE_PUBLIC);

        if (empty($attributes['status_vaksin'])) {
            $attributes['status_vaksin'] = PelatukKomorbid::STATUS_MENUNGGU;
        }

        $attributes['registration_no'] = PelatukKomorbid::generateRegistrationNo($attributes['tanggal']);
        $record = PelatukKomorbid::create($attributes);

        return redirect()
            ->route('komorbid.public.receipt', $record->registration_no)
            ->with('success', "Data skrining komorbid {$record->registration_no} berhasil dikirim.");
    }

    public function publicReceipt(string $registrationNo): Response
    {
        $record = PelatukKomorbid::where('registration_no', $registrationNo)->firstOrFail();

        return Inertia::render('KesehatanOrang/PublicKomorbidReceipt', [
            'record' => $record,
            'komorbidFlags' => PelatukKomorbid::KOMORBID_FLAGS,
            'public_form_url' => route('komorbid.public', absolute: false),
            'pdf_url' => route('komorbid.public.pdf', $record->registration_no, absolute: false),
        ]);
    }

    public function publicPdf(string $registrationNo)
    {
        $record = PelatukKomorbid::where('registration_no', $registrationNo)->firstOrFail();

        return $this->streamRecordPdf($record);
    }

    protected function streamRecordPdf(PelatukKomorbid $record)
    {
        $pdf = Pdf::loadView('pdf.pelatuk_komorbid', [
            'record' => $record,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('Komorbid_Vaksinasi_'.$record->registration_no.'.pdf');
    }

    protected function validatePayload(Request $request, bool $isPublic): array
    {
        return $request->validate([
            'wilker' => ['required', 'string', 'max:120'],
            'tanggal' => ['required', 'date'],
            'nama' => ['required', 'string', 'max:180'],
            'nama_petugas_pendaftar' => ['nullable', 'string', 'max:180'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P', 'Laki-laki', 'Perempuan', 'LAKI - LAKI', 'PEREMPUAN'])],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'umur' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'satuan_umur' => ['nullable', Rule::in(['Tahun', 'Bulan'])],
            'jenis_vaksin' => [$isPublic ? 'nullable' : 'nullable', 'string', 'max:200'],
            'tujuan_negara' => ['nullable', 'string', 'max:120'],
            'suhu_gt_37_5' => ['nullable', 'boolean'],
            'asma' => ['nullable', 'boolean'],
            'ht' => ['nullable', 'boolean'],
            'dm' => ['nullable', 'boolean'],
            'jantung' => ['nullable', 'boolean'],
            'autoimun' => ['nullable', 'boolean'],
            'ginjal' => ['nullable', 'boolean'],
            'tb' => ['nullable', 'boolean'],
            'riwayat_penyakit_lainnya' => ['nullable', 'string', 'max:2000'],
            'terapi_obat_dikonsumsi' => ['nullable', 'string', 'max:2000'],
            'sistol' => ['nullable', 'integer', 'min:40', 'max:350'],
            'diastol' => ['nullable', 'integer', 'min:20', 'max:250'],
            'heart_rate' => ['nullable', 'integer', 'min:20', 'max:250'],
            'rr' => ['nullable', 'integer', 'min:5', 'max:80'],
            'spo2' => ['nullable', 'integer', 'min:40', 'max:100'],
            'gds' => ['nullable', 'string', 'max:60'],
            'pemeriksaan_lainnya' => ['nullable', 'string', 'max:2000'],
            'edukasi' => ['nullable', 'boolean'],
            'pemberian_obat' => ['nullable', 'string', 'max:2000'],
            'keterangan_lainnya' => ['nullable', 'string', 'max:2000'],
            'rujukan' => ['nullable', 'boolean'],
            'status_vaksin' => ['nullable', Rule::in(PelatukKomorbid::STATUS_VAKSIN_OPTIONS)],
            'dokter_penanggung_jawab' => ['nullable', 'string', 'max:160'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    protected function mapPayloadToAttributes(array $validated, string $source): array
    {
        $tanggal = Carbon::parse($validated['tanggal']);
        $tanggalLahir = ! empty($validated['tanggal_lahir']) ? $validated['tanggal_lahir'] : null;
        $umur = isset($validated['umur']) && $validated['umur'] !== '' ? (float) $validated['umur'] : null;
        $satuanUmur = $validated['satuan_umur'] ?? 'Tahun';

        if ($tanggalLahir && $umur === null) {
            $dob = Carbon::parse($tanggalLahir);
            $years = (int) floor($dob->diffInYears($tanggal));
            if ($years >= 1) {
                $umur = (float) $years;
                $satuanUmur = 'Tahun';
            } else {
                $months = (int) floor($dob->diffInMonths($tanggal));
                $umur = (float) max(1, $months);
                $satuanUmur = 'Bulan';
            }
        }

        $jkUpper = strtoupper(trim((string) ($validated['jenis_kelamin'] ?? '')));
        $jk = match (true) {
            $jkUpper === 'P' || str_contains($jkUpper, 'PEREMPUAN') => 'P',
            $jkUpper === 'L' || str_contains($jkUpper, 'LAKI') => 'L',
            default => null,
        };

        return [
            'source' => $source,
            'wilker' => trim((string) $validated['wilker']),
            'tanggal' => $tanggal->format('Y-m-d'),
            'bulan' => $tanggal->format('Y-m'),
            'nama' => trim((string) $validated['nama']),
            'nama_petugas_pendaftar' => $validated['nama_petugas_pendaftar'] ?? null,
            'jenis_kelamin' => $jk,
            'tanggal_lahir' => $tanggalLahir,
            'umur' => $umur,
            'satuan_umur' => $satuanUmur,
            'jenis_vaksin' => $validated['jenis_vaksin'] ?? null,
            'tujuan_negara' => $validated['tujuan_negara'] ?? null,
            'suhu_gt_37_5' => (bool) ($validated['suhu_gt_37_5'] ?? false),
            'asma' => (bool) ($validated['asma'] ?? false),
            'ht' => (bool) ($validated['ht'] ?? false),
            'dm' => (bool) ($validated['dm'] ?? false),
            'jantung' => (bool) ($validated['jantung'] ?? false),
            'autoimun' => (bool) ($validated['autoimun'] ?? false),
            'ginjal' => (bool) ($validated['ginjal'] ?? false),
            'tb' => (bool) ($validated['tb'] ?? false),
            'riwayat_penyakit_lainnya' => $validated['riwayat_penyakit_lainnya'] ?? null,
            'terapi_obat_dikonsumsi' => $validated['terapi_obat_dikonsumsi'] ?? null,
            'sistol' => isset($validated['sistol']) && $validated['sistol'] !== '' ? (int) $validated['sistol'] : null,
            'diastol' => isset($validated['diastol']) && $validated['diastol'] !== '' ? (int) $validated['diastol'] : null,
            'heart_rate' => isset($validated['heart_rate']) && $validated['heart_rate'] !== '' ? (int) $validated['heart_rate'] : null,
            'rr' => isset($validated['rr']) && $validated['rr'] !== '' ? (int) $validated['rr'] : null,
            'spo2' => isset($validated['spo2']) && $validated['spo2'] !== '' ? (int) $validated['spo2'] : null,
            'gds' => $validated['gds'] ?? null,
            'pemeriksaan_lainnya' => $validated['pemeriksaan_lainnya'] ?? null,
            'edukasi' => (bool) ($validated['edukasi'] ?? false),
            'pemberian_obat' => $validated['pemberian_obat'] ?? null,
            'keterangan_lainnya' => $validated['keterangan_lainnya'] ?? null,
            'rujukan' => (bool) ($validated['rujukan'] ?? false),
            'status_vaksin' => $validated['status_vaksin'] ?? null,
            'dokter_penanggung_jawab' => $validated['dokter_penanggung_jawab'] ?? null,
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
        ];
    }

    protected function applyFilters(
        Builder $query,
        string $wilker,
        string $statusVaksin,
        string $komorbid,
        string $source,
        string $bulan,
        string $search
    ): Builder {
        return $query
            ->when($wilker !== '', fn (Builder $q) => $q->where('wilker', $wilker))
            ->when($statusVaksin !== '', fn (Builder $q) => $q->where('status_vaksin', $statusVaksin))
            ->when($komorbid !== '' && array_key_exists($komorbid, PelatukKomorbid::KOMORBID_FLAGS), fn (Builder $q) => $q->where($komorbid, true))
            ->when($source !== '', fn (Builder $q) => $q->where('source', $source))
            ->when($bulan !== '', fn (Builder $q) => $q->where('bulan', $bulan))
            ->when($search !== '', fn (Builder $q) => $q->search($search));
    }

    protected function buildSummary($allMatching, int $totalAll): array
    {
        $byWilker = $allMatching
            ->groupBy('wilker')
            ->map(fn ($group, $name) => ['name' => $name ?: 'Lainnya', 'count' => $group->count()])
            ->sortByDesc('count')
            ->values()
            ->all();

        $komorbidCounts = [];
        foreach (PelatukKomorbid::KOMORBID_FLAGS as $key => $label) {
            $komorbidCounts[] = [
                'key' => $key,
                'name' => $label,
                'count' => $allMatching->where($key, true)->count(),
            ];
        }

        return [
            'total_records' => $totalAll,
            'filtered_count' => $allMatching->count(),
            'laik_count' => $allMatching->where('status_vaksin', PelatukKomorbid::STATUS_LAIK)->count(),
            'tunda_count' => $allMatching->where('status_vaksin', PelatukKomorbid::STATUS_TUNDA)->count(),
            'tidak_laik_count' => $allMatching->where('status_vaksin', PelatukKomorbid::STATUS_TIDAK_LAIK)->count(),
            'menunggu_count' => $allMatching->where('status_vaksin', PelatukKomorbid::STATUS_MENUNGGU)->count(),
            'public_count' => $allMatching->where('source', PelatukKomorbid::SOURCE_PUBLIC)->count(),
            'rujukan_count' => $allMatching->where('rujukan', true)->count(),
            'by_wilker' => $byWilker,
            'komorbid_counts' => $komorbidCounts,
        ];
    }

    protected function resolveWilkerOptions(): array
    {
        if (Schema::hasTable('kantor_wilkers')) {
            $items = KantorWilker::active()->get(['kode', 'nama', 'nama_pendek', 'moda']);
            if ($items->isNotEmpty()) {
                return $items->map(fn ($w) => [
                    'kode' => $w->kode,
                    'nama' => $w->nama,
                    'nama_pendek' => $w->nama_pendek,
                    'moda' => $w->moda,
                ])->all();
            }
        }

        return collect(KantorWilker::DEFAULT_OFFICES)
            ->map(fn ($w) => [
                'kode' => $w['kode'],
                'nama' => $w['nama'],
                'nama_pendek' => $w['nama_pendek'],
                'moda' => $w['moda'],
            ])
            ->values()
            ->all();
    }

    protected function resolveMedicineOptions(bool $activeOnly = false): array
    {
        if (Schema::hasTable('pelatuk_komorbid_medicines')) {
            $query = PelatukKomorbidMedicine::query()->ordered();
            if ($activeOnly) {
                $query->active();
            }

            return $query->get(['id', 'nama', 'kategori', 'is_active', 'sort_order'])
                ->map(fn (PelatukKomorbidMedicine $m) => [
                    'id' => $m->id,
                    'nama' => $m->nama,
                    'kategori' => $m->kategori,
                    'is_active' => (bool) $m->is_active,
                    'sort_order' => (int) $m->sort_order,
                ])
                ->all();
        }

        return collect(PelatukKomorbidMedicine::DEFAULT_MEDICINES)
            ->map(fn ($m, $idx) => [
                'id' => $idx + 1,
                'nama' => $m['nama'],
                'kategori' => $m['kategori'],
                'is_active' => true,
                'sort_order' => $m['sort_order'],
            ])
            ->values()
            ->all();
    }
}
