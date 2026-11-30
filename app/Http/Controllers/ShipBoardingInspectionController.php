<?php

namespace App\Http\Controllers;

use App\Exports\ShipBoardingInspectionsExport;
use App\Models\ShipBoardingInspection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ShipBoardingInspectionController extends Controller
{
    protected const PDF_VIEW_MAP = [
        'dokumen_kesehatan' => 'pdf.tangkap-dokumen-kapal-pdf',
        'hygiene_sanitasi' => 'pdf.tangkap-hygiene-sanitasi-pdf',
        'obat_p3k' => 'pdf.tangkap-obat-p3k-pdf',
        'kutu_busuk' => 'pdf.tangkap-kutu-busuk-pdf',
        'izin_jenazah' => 'pdf.tangkap-izin-jenazah-pdf',
    ];

    /**
     * Store a new TANGKAP ship boarding inspection record.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateInspection($request);
        $validated['payload'] = $this->decodePayload($request->input('payload'));
        $this->validateFormPayload($validated['form_type'], $validated['payload']);
        $validated['hasil_ringkas'] = $this->computeHasilRingkas($validated['form_type'], $validated['payload']);
        $validated['kota_pemeriksaan'] = ! empty($validated['kota_pemeriksaan'])
            ? $validated['kota_pemeriksaan']
            : ($validated['pelabuhan_pemeriksaan'] ?: 'Indramayu');
        $validated['foto_dokumentasi'] = $this->processPhotoUploads($request, $validated);
        $validated['created_by'] = $request->user()?->id;

        $inspection = ShipBoardingInspection::create($validated);

        return redirect('/ship-surveillance?tab=pemeriksaan')
            ->with('success', "Pemeriksaan {$inspection->form_type_label} ({$inspection->registration_no}) berhasil disimpan.");
    }

    /**
     * Update an existing TANGKAP ship boarding inspection record.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $inspection = ShipBoardingInspection::findOrFail($id);
        $validated = $this->validateInspection($request);
        $validated['payload'] = $this->decodePayload($request->input('payload'));
        $this->validateFormPayload($validated['form_type'], $validated['payload']);
        $validated['hasil_ringkas'] = $this->computeHasilRingkas($validated['form_type'], $validated['payload']);

        $newPhotos = $this->processPhotoUploads($request, $validated);
        if (! empty($newPhotos)) {
            $existing = is_array($inspection->foto_dokumentasi) ? $inspection->foto_dokumentasi : [];
            $validated['foto_dokumentasi'] = array_values(array_merge($existing, $newPhotos));
        }

        $inspection->update($validated);

        return redirect('/ship-surveillance?tab=pemeriksaan')
            ->with('success', "Data pemeriksaan {$inspection->registration_no} berhasil diperbarui.");
    }

    /**
     * Soft-delete a TANGKAP ship boarding inspection record.
     */
    public function destroy(int $id): RedirectResponse
    {
        $inspection = ShipBoardingInspection::findOrFail($id);
        $regNo = $inspection->registration_no;
        $inspection->delete();

        return redirect('/ship-surveillance?tab=pemeriksaan')
            ->with('success', "Data pemeriksaan {$regNo} berhasil dihapus.");
    }

    /**
     * Export ship boarding inspections to Excel / CSV.
     */
    public function export(Request $request)
    {
        $formType = $request->query('form_type');
        $pelabuhan = $request->query('pelabuhan');
        $search = $request->query('search');
        $format = $request->query('format', 'xlsx');

        $fileName = 'TANGKAP_PEMERIKSAAN_KAPAL_' . now()->format('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'xlsx');

        return Excel::download(
            new ShipBoardingInspectionsExport($formType, $pelabuhan, $search),
            $fileName,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * Download / stream the corresponding official A4 PDF checklist for a TANGKAP inspection.
     */
    public function downloadPdf(int $id)
    {
        $inspection = ShipBoardingInspection::with('surveillance')->findOrFail($id);
        $viewName = self::PDF_VIEW_MAP[$inspection->form_type] ?? 'pdf.tangkap-dokumen-kapal-pdf';

        $pdf = Pdf::loadView($viewName, [
            'inspection' => $inspection,
            'payload' => is_array($inspection->payload) ? $inspection->payload : [],
        ])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $fileName = strtoupper($inspection->form_type) . '_' . str_replace('-', '_', $inspection->registration_no) . '.pdf';

        return $pdf->stream($fileName);
    }

    protected function validateInspection(Request $request): array
    {
        return $request->validate([
            'ship_health_surveillance_id' => ['nullable', 'integer', 'exists:ship_health_surveillances,id'],
            'form_type' => ['required', 'string', 'in:dokumen_kesehatan,hygiene_sanitasi,obat_p3k,kutu_busuk,izin_jenazah'],
            'nama_kapal' => ['required', 'string', 'max:255'],
            'bendera' => ['nullable', 'string', 'max:120'],
            'besar_kapal_grt' => ['nullable', 'integer', 'min:0'],
            'tanda_pendaftaran_imo' => ['nullable', 'string', 'max:100'],
            'pemilik_kapal' => ['nullable', 'string', 'max:255'],
            'agen_kapal' => ['nullable', 'string', 'max:255'],
            'nama_kapten' => ['nullable', 'string', 'max:255'],
            'pelabuhan_asal' => ['nullable', 'string', 'max:255'],
            'pelabuhan_tujuan' => ['nullable', 'string', 'max:255'],
            'pelabuhan_pemeriksaan' => ['nullable', 'string', 'max:255'],
            'tanggal_tiba' => ['nullable', 'date'],
            'tanggal_tujuan' => ['nullable', 'date'],
            'tanggal_diperiksa' => ['required', 'date'],
            'jam_diperiksa' => ['nullable', 'string', 'max:20'],
            'abk_asing' => ['nullable', 'integer', 'min:0'],
            'abk_ri' => ['nullable', 'integer', 'min:0'],
            'penumpang_asing' => ['nullable', 'integer', 'min:0'],
            'penumpang_ri' => ['nullable', 'integer', 'min:0'],
            'payload' => ['required'],
            'kota_pemeriksaan' => ['nullable', 'string', 'max:120'],
            'nama_pemeriksa' => ['required', 'string', 'max:255'],
            'nip_pemeriksa' => ['nullable', 'string', 'max:64'],
            'ttd_pemeriksa' => ['nullable', 'string'],
            'ttd_nahkoda' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'lokasi_geotag' => ['nullable', 'string', 'max:255'],
            'foto_dokumentasi' => ['nullable', 'array'],
            'foto_dokumentasi.*' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:12288'],
            'foto_kategori' => ['nullable', 'array'],
        ]);
    }

    protected function decodePayload(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    protected function validateFormPayload(string $formType, array $payload): void
    {
        if ($formType === 'izin_jenazah' && trim((string) ($payload['nama'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'payload' => 'Nama lengkap jenazah / abu / kerangka wajib diisi.',
            ]);
        }
    }

    protected function computeHasilRingkas(string $formType, array $payload): string
    {
        return match ($formType) {
            'dokumen_kesehatan' => ($payload['rekomendasi_dokumen'] ?? 'phqc') === 'cop'
                ? 'DITERBITKAN COP'
                : 'DITERBITKAN PHQC',
            'hygiene_sanitasi' => ($payload['kesimpulan'] ?? 'baik') === 'tidak_baik'
                ? 'TIDAK BAIK'
                : 'BAIK',
            'obat_p3k' => ($payload['rekomendasi_p3k'] ?? 'diterbitkan') === 'tidak_diterbitkan'
                ? 'TIDAK TERBIT SERTIFIKAT P3K'
                : 'DITERBITKAN SERTIFIKAT P3K',
            'kutu_busuk' => collect($payload['items'] ?? [])->contains(fn ($it) => ($it['ditemukan'] ?? 'tidak') === 'ya')
                ? 'DITEMUKAN KUTU BUSUK'
                : 'NIHIL KUTU BUSUK',
            'izin_jenazah' => ($payload['pemetian_memenuhi_syarat'] ?? 'ya') === 'tidak'
                ? 'PETI TIDAK MEMENUHI SYARAT'
                : 'LAIK ANGKUT JENAZAH',
            default => 'TERCATAT',
        };
    }

    protected function processPhotoUploads(Request $request, array &$validated): ?array
    {
        if (! $request->hasFile('foto_dokumentasi')) {
            return null;
        }

        $categories = $request->input('foto_kategori', []);
        $uploaded = [];

        foreach ($request->file('foto_dokumentasi') as $index => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $cleanName = 'tangkap_' . date('Ymd_His') . '_' . Str::random(8) . '.' . strtolower($ext);
            $path = $file->storeAs('tangkap_inspections', $cleanName, 'public');

            $uploaded[] = [
                'path' => $path,
                'url' => Storage::url($path),
                'original_name' => $file->getClientOriginalName(),
                'category' => $categories[$index] ?? 'Dokumentasi Pemeriksaan Kapal',
                'latitude' => isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                'longitude' => isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                'captured_at' => now()->toIso8601String(),
            ];
        }

        return ! empty($uploaded) ? $uploaded : null;
    }
}
