<?php

namespace App\Exports;

use App\Models\ShipBoardingInspection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ShipBoardingInspectionsExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected ?string $formType;
    protected ?string $pelabuhan;
    protected ?string $search;

    public function __construct(?string $formType = null, ?string $pelabuhan = null, ?string $search = null)
    {
        $this->formType = $formType;
        $this->pelabuhan = $pelabuhan;
        $this->search = $search;
    }

    public function collection()
    {
        $query = ShipBoardingInspection::with('surveillance:id,registration_no')
            ->latest('tanggal_diperiksa')
            ->latest('id');

        if ($this->formType) {
            $query->filterFormType($this->formType);
        }
        if ($this->pelabuhan) {
            $query->filterPelabuhan($this->pelabuhan);
        }
        if ($this->search) {
            $query->search($this->search);
        }

        return $query->get()->map(function (ShipBoardingInspection $item) {
            return [
                'No. Registrasi' => $item->registration_no,
                'Jenis Pemeriksaan' => $item->form_type_label,
                'Ref. TANGKAP MDH' => $item->surveillance?->registration_no ?? '-',
                'Nama Kapal' => $item->nama_kapal,
                'Bendera' => $item->bendera ?: '-',
                'IMO / Reg Kapal' => $item->tanda_pendaftaran_imo ?: '-',
                'Besar Kapal (GRT)' => $item->besar_kapal_grt ?? '-',
                'Nahkoda / Master' => $item->nama_kapten ?: '-',
                'Pelabuhan Asal' => $item->pelabuhan_asal ?: '-',
                'Pelabuhan Pemeriksaan' => $item->pelabuhan_pemeriksaan ?: '-',
                'Tanggal Diperiksa' => $item->tanggal_diperiksa ? $item->tanggal_diperiksa->format('Y-m-d') : '-',
                'Hasil Ringkas' => $item->hasil_ringkas ?: '-',
                'Petugas Pemeriksa' => $item->nama_pemeriksa,
                'Koordinat GPS' => ($item->latitude && $item->longitude) ? "{$item->latitude}, {$item->longitude}" : '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'No. Registrasi',
            'Jenis Pemeriksaan',
            'Ref. TANGKAP MDH',
            'Nama Kapal',
            'Bendera',
            'IMO / Reg Kapal',
            'Besar Kapal (GRT)',
            'Nahkoda / Master',
            'Pelabuhan Asal',
            'Pelabuhan Pemeriksaan',
            'Tanggal Diperiksa',
            'Hasil Ringkas / Rekomendasi',
            'Petugas Pemeriksa BKK',
            'Koordinat GPS',
        ];
    }
}
