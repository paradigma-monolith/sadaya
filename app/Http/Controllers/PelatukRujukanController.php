<?php

namespace App\Http\Controllers;

use App\Exports\PelatukRujukanExport;
use App\Models\KantorWilker;
use App\Models\KesehatanOrangRecord;
use App\Models\PelatukRujukan;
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

class PelatukRujukanController extends Controller
{
    public function __construct(
        private readonly PelatukRujukanExport $exporter,
        private readonly PrlDukService $dukService,
    ) {}

    public function index(Request $request): Response
    {
        $wilker = trim((string) $request->query('wilker', ''));
        $jenisFormulir = trim((string) $request->query('jenis_formulir', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 15)));

        $baseQuery = PelatukRujukan::query();
        $filteredQuery = $this->applyFilters(clone $baseQuery, $wilker, $jenisFormulir, $bulan, $search);

        $records = (clone $filteredQuery)
            ->latest('tanggal_surat')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $allMatching = (clone $filteredQuery)
            ->latest('tanggal_surat')
            ->latest('id')
            ->get(['id', 'wilker', 'jenis_formulir', 'tanggal_surat']);

        $summary = $this->buildSummary($allMatching, (clone $baseQuery)->count());
        $medicalStaff = $this->dukService->getMedicalStaffOptions();

        $recentPelatukPatients = KesehatanOrangRecord::query()
            ->latest('tanggal')
            ->latest('id')
            ->limit(100)
            ->get([
                'id',
                'registration_no',
                'kategori',
                'wilker',
                'tanggal',
                'nama',
                'tanggal_lahir',
                'usia',
                'jenis_kelamin',
                'alamat',
                'td',
                'nadi',
                'rr',
                'spo2',
                'suhu',
                'keluhan',
                'diagnosis',
                'icd_10',
                'terapi',
                'rujuk',
                'dokter',
            ])
            ->map(fn (KesehatanOrangRecord $r) => [
                'id' => $r->id,
                'registration_no' => $r->registration_no,
                'label' => "{$r->nama} ({$r->registration_no})".($r->rujuk ? " — Rujuk: {$r->rujuk}" : ''),
                'wilker' => $r->wilker,
                'nama' => $r->nama,
                'tanggal_lahir' => optional($r->tanggal_lahir)->format('Y-m-d'),
                'usia' => $r->usia,
                'jenis_kelamin' => in_array($r->jenis_kelamin, ['Wanita', 'P', 'Perempuan'], true) ? 'P' : 'L',
                'alamat' => $r->alamat,
                'hasil_pemeriksaan' => $this->composeHasilPemeriksaanFromRecord($r),
                'icd_10' => $r->icd_10,
                'diagnosis' => $r->diagnosis,
                'terapi' => $r->terapi,
                'rujuk' => $r->rujuk,
                'dokter' => $r->dokter,
            ])
            ->values()
            ->all();

        return Inertia::render('KesehatanOrang/PelatukRujukanIndex', [
            'filters' => [
                'wilker' => $wilker,
                'jenis_formulir' => $jenisFormulir,
                'bulan' => $bulan,
                'search' => $search,
                'per_page' => $perPage,
            ],
            'summary' => $summary,
            'records' => $records,
            'wilkerOptions' => $this->resolveWilkerOptions(),
            'dokterOptions' => $medicalStaff['dokter'] ?? [],
            'recentPelatukPatients' => $recentPelatukPatients,
            'hubunganOptions' => PelatukRujukan::HUBUNGAN_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $attrs = $this->extractWritableAttributes($validated);
        $attrs['registration_no'] = PelatukRujukan::generateRegistrationNo(
            $attrs['jenis_formulir'],
            $attrs['tanggal_surat']
        );
        if (empty($attrs['nomor_surat'])) {
            $attrs['nomor_surat'] = $attrs['registration_no'];
        }
        $attrs['created_by'] = $request->user()?->id;
        $attrs['updated_by'] = $request->user()?->id;

        PelatukRujukan::create($attrs);

        return redirect()
            ->route('kesehatan-orang.form-rujukan.index')
            ->with('success', 'Dokumen Form Rujukan berhasil disimpan.');
    }

    public function update(Request $request, PelatukRujukan $record): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $attrs = $this->extractWritableAttributes($validated);
        if (empty($attrs['nomor_surat'])) {
            $attrs['nomor_surat'] = $record->nomor_surat ?: $record->registration_no;
        }
        $attrs['updated_by'] = $request->user()?->id;

        $record->update($attrs);

        return redirect()
            ->route('kesehatan-orang.form-rujukan.index')
            ->with('success', 'Dokumen Form Rujukan berhasil diperbarui.');
    }

    public function destroy(PelatukRujukan $record): RedirectResponse
    {
        $record->delete();

        return redirect()
            ->route('kesehatan-orang.form-rujukan.index')
            ->with('success', 'Dokumen Form Rujukan berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $wilker = trim((string) $request->query('wilker', ''));
        $jenisFormulir = trim((string) $request->query('jenis_formulir', ''));
        $bulan = trim((string) $request->query('bulan', ''));
        $search = trim((string) $request->query('search', ''));

        $rows = $this->applyFilters(PelatukRujukan::query(), $wilker, $jenisFormulir, $bulan, $search)
            ->orderBy('tanggal_surat')
            ->orderBy('id')
            ->get();

        $spreadsheet = $this->exporter->build($rows, [
            'wilker' => $wilker,
            'jenis_formulir' => $jenisFormulir,
            'bulan' => $bulan,
        ]);

        $filename = 'PELATUK_FORM_RUJUKAN_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(PelatukRujukan $record)
    {
        $pdf = Pdf::loadView('pdf.pelatuk_rujukan', [
            'record' => $record,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $prefix = $record->jenis_formulir === PelatukRujukan::JENIS_PENOLAKAN
            ? 'MENOLAK_RUJUKAN_'
            : 'FORM_RUJUKAN_';
        $filename = $prefix.str_replace(['/', '-', ' '], '_', $record->registration_no).'.pdf';

        return $pdf->stream($filename);
    }

    protected function applyFilters(
        Builder $query,
        string $wilker,
        string $jenisFormulir,
        string $bulan,
        string $search
    ): Builder {
        if ($wilker !== '') {
            $query->where('wilker', $wilker);
        }

        if ($jenisFormulir !== '') {
            $query->where('jenis_formulir', $jenisFormulir);
        }

        if ($bulan !== '') {
            if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                [$year, $month] = explode('-', $bulan);
                $query->whereYear('tanggal_surat', (int) $year)
                    ->whereMonth('tanggal_surat', (int) $month);
            } elseif (preg_match('/^\d{1,2}$/', $bulan)) {
                $query->whereMonth('tanggal_surat', (int) $bulan);
            }
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('nama_pasien', 'like', $like)
                    ->orWhere('nik', 'like', $like)
                    ->orWhere('nomor_surat', 'like', $like)
                    ->orWhere('registration_no', 'like', $like)
                    ->orWhere('faskes_tujuan', 'like', $like)
                    ->orWhere('diagnosa_kerja', 'like', $like)
                    ->orWhere('dokter_pemeriksa', 'like', $like)
                    ->orWhere('nama_penandatangan', 'like', $like);
            });
        }

        return $query;
    }

    protected function buildSummary($rows, int $totalAll): array
    {
        $byWilker = $rows
            ->groupBy(fn ($r) => $r->wilker ?: 'Lainnya')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'total' => $group->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $byMonth = $rows
            ->groupBy(fn ($r) => $r->tanggal_surat ? Carbon::parse($r->tanggal_surat)->format('Y-m') : 'Unknown')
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
            'rujukan_count' => $rows->where('jenis_formulir', PelatukRujukan::JENIS_RUJUKAN)->count(),
            'penolakan_count' => $rows->where('jenis_formulir', PelatukRujukan::JENIS_PENOLAKAN)->count(),
            'by_wilker' => $byWilker,
            'by_month' => $byMonth,
        ];
    }

    protected function validatePayload(Request $request): array
    {
        return $request->validate([
            'jenis_formulir' => ['required', 'string', Rule::in([PelatukRujukan::JENIS_RUJUKAN, PelatukRujukan::JENIS_PENOLAKAN])],
            'kesehatan_orang_record_id' => ['nullable', 'integer', 'exists:kesehatan_orang_records,id'],
            'wilker' => ['required', 'string', 'max:120'],
            'kode_faskes' => ['nullable', 'string', 'max:32'],
            'nomor_surat' => ['nullable', 'string', 'max:120'],
            'tempat_surat' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'faskes_tujuan' => ['nullable', 'string', 'max:255'],
            'nama_pasien' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32'],
            'tanggal_lahir' => ['nullable', 'date'],
            'usia' => ['nullable', 'string', 'max:40'],
            'jenis_kelamin' => ['nullable', 'string', Rule::in(['L', 'P', 'Laki-laki', 'Perempuan'])],
            'pekerjaan' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'no_hp' => ['nullable', 'string', 'max:32'],
            'hasil_pemeriksaan' => ['nullable', 'string', 'max:3000'],
            'permintaan_bantuan' => ['nullable', 'string', 'max:2000'],
            'icd_10' => ['nullable', 'string', 'max:120'],
            'diagnosa_kerja' => ['nullable', 'string', 'max:2000'],
            'terapi_diberikan' => ['nullable', 'string', 'max:2000'],
            'hubungan_pernyataan' => ['nullable', 'string', 'max:64'],
            'nama_penandatangan' => ['nullable', 'string', 'max:255'],
            'ttd_pembuat_pernyataan' => ['nullable', 'string'],
            'dokter_pemeriksa' => ['nullable', 'string', 'max:255'],
            'nip_dokter' => ['nullable', 'string', 'max:64'],
            'ttd_dokter' => ['nullable', 'string'],
        ]);
    }

    protected function extractWritableAttributes(array $validated): array
    {
        $tanggalLahir = $validated['tanggal_lahir'] ?? null;
        $usia = $validated['usia'] ?? null;
        if ($tanggalLahir) {
            $usia = KesehatanOrangRecord::computeUsiaFromBirthDate($tanggalLahir, $validated['tanggal_surat']) ?: $usia;
        }

        $jk = match ($validated['jenis_kelamin'] ?? null) {
            'Laki-laki', 'L' => 'L',
            'Perempuan', 'P' => 'P',
            default => null,
        };

        $jenis = $validated['jenis_formulir'];

        return [
            'jenis_formulir' => $jenis,
            'kesehatan_orang_record_id' => $validated['kesehatan_orang_record_id'] ?? null,
            'wilker' => trim((string) $validated['wilker']),
            'kode_faskes' => trim((string) ($validated['kode_faskes'] ?? '')) ?: PelatukRujukan::DEFAULT_KODE_FASKES,
            'nomor_surat' => $validated['nomor_surat'] ?? null,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? '')) ?: 'Bandung',
            'tanggal_surat' => $validated['tanggal_surat'],
            'faskes_tujuan' => $jenis === PelatukRujukan::JENIS_RUJUKAN ? ($validated['faskes_tujuan'] ?? null) : null,
            'nama_pasien' => trim((string) $validated['nama_pasien']),
            'nik' => $validated['nik'] ?? null,
            'tanggal_lahir' => $tanggalLahir,
            'usia' => $usia,
            'jenis_kelamin' => $jk,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'no_hp' => $validated['no_hp'] ?? null,
            'hasil_pemeriksaan' => $jenis === PelatukRujukan::JENIS_RUJUKAN ? ($validated['hasil_pemeriksaan'] ?? null) : null,
            'permintaan_bantuan' => $jenis === PelatukRujukan::JENIS_RUJUKAN ? ($validated['permintaan_bantuan'] ?? null) : null,
            'icd_10' => $validated['icd_10'] ?? null,
            'diagnosa_kerja' => $validated['diagnosa_kerja'] ?? null,
            'terapi_diberikan' => $jenis === PelatukRujukan::JENIS_RUJUKAN ? ($validated['terapi_diberikan'] ?? null) : null,
            'hubungan_pernyataan' => $jenis === PelatukRujukan::JENIS_PENOLAKAN
                ? ($validated['hubungan_pernyataan'] ?? 'diri saya sendiri')
                : null,
            'nama_penandatangan' => $jenis === PelatukRujukan::JENIS_PENOLAKAN
                ? ($validated['nama_penandatangan'] ?: $validated['nama_pasien'])
                : null,
            'ttd_pembuat_pernyataan' => $jenis === PelatukRujukan::JENIS_PENOLAKAN
                ? ($validated['ttd_pembuat_pernyataan'] ?? null)
                : null,
            'dokter_pemeriksa' => $validated['dokter_pemeriksa'] ?? null,
            'nip_dokter' => $validated['nip_dokter'] ?? null,
            'ttd_dokter' => $validated['ttd_dokter'] ?? null,
        ];
    }

    protected function composeHasilPemeriksaanFromRecord(KesehatanOrangRecord $r): string
    {
        $parts = [];
        if ($r->keluhan) {
            $parts[] = 'Keluhan: '.$r->keluhan;
        }
        $vitals = array_filter([
            $r->td ? "TD {$r->td} mmHg" : null,
            $r->nadi ? "Nadi {$r->nadi} x/mnt" : null,
            $r->rr ? "RR {$r->rr} x/mnt" : null,
            $r->spo2 ? "SpO2 {$r->spo2}%" : null,
            $r->suhu ? "Suhu {$r->suhu} °C" : null,
        ]);
        if (! empty($vitals)) {
            $parts[] = 'TTV: '.implode(', ', $vitals);
        }
        if (is_array($r->pemeriksaan_fisik) && ! empty($r->pemeriksaan_fisik)) {
            $parts[] = 'Pemeriksaan Fisik: '.implode(', ', $r->pemeriksaan_fisik);
        }

        return implode(' | ', $parts);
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
}
