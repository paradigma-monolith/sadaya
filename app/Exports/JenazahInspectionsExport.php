<?php

namespace App\Exports;

use App\Models\JenazahTransportInspection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class JenazahInspectionsExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected ?string $pemetian;
    protected ?string $status;
    protected ?string $jenisMuatan;
    protected ?string $search;

    public function __construct(
        ?string $pemetian = null,
        ?string $status = null,
        ?string $jenisMuatan = null,
        ?string $search = null
    ) {
        $this->pemetian = $pemetian;
        $this->status = $status;
        $this->jenisMuatan = $jenisMuatan;
        $this->search = $search;
    }

    public function collection()
    {
        $query = JenazahTransportInspection::latest('tanggal_pemeriksaan')->latest('id');

        if ($this->search) {
            $query->search($this->search);
        }

        if ($this->pemetian) {
            $query->filterPemetian($this->pemetian);
        }

        if ($this->jenisMuatan) {
            $query->filterJenisMuatan($this->jenisMuatan);
        }

        if ($this->status) {
            $query->filterStatus($this->status);
        }

        return $query->get()->map(function (JenazahTransportInspection $item) {
            $docs = is_array($item->kelengkapan_dokumen) ? $item->kelengkapan_dokumen : [];
            $adaCount = 0;
            foreach (array_keys(JenazahTransportInspection::DOCUMENT_ITEMS) as $key) {
                if (($docs[$key]['status'] ?? null) === 'ada') {
                    $adaCount++;
                }
            }

            $sebabLabel = $item->sebab_kematian === 'penyakit_menular'
                ? 'Penyakit Menular'
                : 'Bukan Penyakit Menular';
            if (!empty($item->sebab_kematian_keterangan)) {
                $sebabLabel .= " ({$item->sebab_kematian_keterangan})";
            }

            return [
                'No. Registrasi' => $item->registration_no,
                'Jenis Muatan' => $item->jenis_muatan_label,
                'Nama Jenazah' => $item->nama,
                'NIK / Identitas' => $item->nik ?: '-',
                'Jenis Kelamin' => $item->jenis_kelamin === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)',
                'Tanggal Lahir' => $item->tanggal_lahir ? $item->tanggal_lahir->format('Y-m-d') : '-',
                'Kebangsaan' => $item->kebangsaan ?: 'Indonesia',
                'Sebab Kematian' => $sebabLabel,
                'Tempat Meninggal' => $item->tempat_meninggal ?: '-',
                'Berangkat Dari' => $item->berangkat_dari,
                'Tujuan Ke' => $item->tujuan_ke,
                'Dokumen Ada' => "{$adaCount} / 5 Dokumen",
                'Peti Memenuhi Syarat' => $item->pemetian_memenuhi_syarat === 'ya' ? 'YA' : 'TIDAK',
                'Tanggal Pemeriksaan' => $item->tanggal_pemeriksaan ? $item->tanggal_pemeriksaan->format('Y-m-d') : '-',
                'Petugas Pemeriksa' => $item->petugas_pemeriksa_nama,
                'Status Approval' => strtoupper($item->status),
                'Koordinat GPS' => ($item->latitude && $item->longitude) ? "{$item->latitude}, {$item->longitude}" : '-',
                'Jumlah Foto' => is_array($item->foto_dokumentasi) ? count($item->foto_dokumentasi) : 0,
                'Waktu Input Sistem' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'No. Registrasi',
            'Jenis Muatan',
            'Nama Jenazah',
            'NIK / Identitas',
            'Jenis Kelamin',
            'Tanggal Lahir',
            'Kebangsaan',
            'Sebab Kematian',
            'Tempat Meninggal',
            'Berangkat Dari',
            'Tujuan Ke',
            'Kelengkapan Dokumen',
            'Peti Jenazah Memenuhi Syarat',
            'Tanggal Pemeriksaan',
            'Petugas Pemeriksa BKK',
            'Status Approval',
            'Koordinat GPS',
            'Jumlah Foto Geotag',
            'Waktu Input Sistem',
        ];
    }
}
