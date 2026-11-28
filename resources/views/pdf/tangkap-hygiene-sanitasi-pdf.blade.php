<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Pengamatan Langsung Hygiene Sanitasi Kapal - {{ $inspection->registration_no }}</title>
    <style>
        @page { margin: 12mm 14mm; size: A4 portrait; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 9.5px; line-height: 1.3; color: #0f172a; }
        .doc-title { text-align: center; font-size: 12px; font-weight: bold; text-transform: uppercase; margin-bottom: 10px; }
        .section-title { font-weight: bold; font-size: 9.8px; margin: 8px 0 4px 0; text-transform: uppercase; }
        table.grid { width: 100%; border-collapse: collapse; font-size: 9px; margin-bottom: 8px; }
        table.grid th, table.grid td { border: 1px solid #334155; padding: 3.5px 6px; vertical-align: middle; }
        table.grid th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .mark { font-family: DejaVu Sans, sans-serif; font-weight: bold; text-align: center; font-size: 11px; }
        .eng { font-style: italic; font-size: 8px; color: #475569; }
        .sig-box { height: 56px; margin: 4px auto; text-align: center; }
        .sig-box img { max-height: 50px; max-width: 160px; }
    </style>
</head>
<body>
@include('pdf.partials.bkk-kop', ['inspection' => $inspection])

<div class="doc-title">HASIL PENGAMATAN LANGSUNG<br>HYGIENE SANITASI KAPAL</div>

@php
    $pengamatan = $payload['pengamatan'] ?? [];
    $kesimpulan = $payload['kesimpulan'] ?? 'baik';
    $muatanRows = $payload['muatan_rows'] ?? [];
    $tglDiperiksa = $inspection->tanggal_diperiksa ? $inspection->tanggal_diperiksa->format('d/m/Y') : '-';

    $groups = [
        [
            'no' => '1', 'title' => 'Ruangan / Compartment',
            'items' => [
                'ruangan_perwira' => 'a. Kamar perwira / Officers Cabin',
                'ruangan_abk' => 'b. Kamar ABK / Crew Cabin',
                'ruangan_penumpang' => 'c. Kamar Penumpang / Passenger Cabin',
                'ruangan_dapur' => 'd. Dapur / Galley',
                'ruangan_bahan_makanan' => 'e. Tempat Bahan Makanan / Provisions Room',
                'ruangan_perawatan' => 'f. Ruang Perawatan / Hospital Room',
            ],
        ],
        [
            'no' => '2', 'title' => 'Fasilitas Sanitasi / Sanitation Facilities',
            'items' => [
                'sanitasi_insektisida' => 'a. Insektisida / Insecticide',
                'sanitasi_sampah' => 'b. Tempat Sampah / Garbage Collect',
                'sanitasi_air_bersih' => 'c. Air Bersih / Fresh Water',
                'sanitasi_rat_guard' => 'd. Pengamanan Tikus / Rat Guard',
            ],
        ],
        [
            'no' => '3', 'title' => 'Fasilitas Lain - lain / Others Facility',
            'items' => [
                'lain_obat' => 'a. Obat - obatan / Medicines',
                'lain_vaksinasi' => 'b. Vaksinasi / Vaccination',
            ],
        ],
        [
            'no' => '4', 'title' => 'Ditemukan Binatang / Serangga / Animal / Insect',
            'items' => [
                'vektor_tikus' => 'a. Tikus / Rats',
                'vektor_kecoa' => 'b. Kecoa / Cockroach',
                'vektor_lalat' => 'c. Lalat / Fly',
                'vektor_nyamuk' => 'd. Nyamuk / Mosquito',
            ],
        ],
    ];
@endphp

<div class="section-title">I. IDENTITAS KAPAL / SHIP IDENTITY</div>
<table class="grid">
    <thead>
        <tr>
            <th>Nama Kapal / Name of Ship</th>
            <th>Bendera / Flag</th>
            <th>Besar Kapal / GRT</th>
            <th>Pemilik / Owner / Agent</th>
            <th>Datang Dari / Last Port</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td align="center"><strong>{{ $inspection->nama_kapal }}</strong></td>
            <td align="center">{{ $inspection->bendera ?: '-' }}</td>
            <td align="center">{{ $inspection->besar_kapal_grt ? number_format($inspection->besar_kapal_grt).' GT' : '-' }}</td>
            <td align="center">{{ $inspection->agen_kapal ?: $inspection->pemilik_kapal ?: '-' }}</td>
            <td align="center">{{ $inspection->pelabuhan_asal ?: '-' }}</td>
        </tr>
    </tbody>
</table>

<div class="section-title">II. PETUGAS PENGAMATAN / OBSERVATION OFFICIAL</div>
<table class="grid">
    <thead>
        <tr>
            <th width="8%">NO</th>
            <th width="37%">Nama Petugas / Official</th>
            <th width="17%">Tanggal / Date</th>
            <th width="13%">Jam / Hours</th>
            <th width="25%">Pelabuhan / Port of</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td align="center">1</td>
            <td><strong>{{ $inspection->nama_pemeriksa }}</strong></td>
            <td align="center">{{ $tglDiperiksa }}</td>
            <td align="center">{{ $inspection->jam_diperiksa ?: '-' }}</td>
            <td align="center">{{ strtoupper($inspection->pelabuhan_pemeriksaan ?: $inspection->kota_pemeriksaan ?: 'INDRAMAYU') }}</td>
        </tr>
    </tbody>
</table>

<div class="section-title">III. PENGAMATAN / OBSERVATION</div>
<table class="grid">
    <thead>
        <tr>
            <th rowspan="2" width="6%">NO</th>
            <th rowspan="2" width="50%">PENGAMATAN YANG DILAKUKAN<br><span class="eng">Object Of Observation</span></th>
            <th colspan="2" width="16%">NILAI / GRADE</th>
            <th rowspan="2" width="28%">KETERANGAN<br><span class="eng">Remarks</span></th>
        </tr>
        <tr>
            <th width="8%">V</th>
            <th width="8%">X</th>
        </tr>
    </thead>
    <tbody>
        @foreach($groups as $grp)
            <tr style="background:#f8fafc;">
                <td align="center"><strong>{{ $grp['no'] }}</strong></td>
                <td colspan="4"><strong>{{ $grp['title'] }}</strong></td>
            </tr>
            @foreach($grp['items'] as $k => $lbl)
                @php
                    $row = $pengamatan[$k] ?? [];
                    $nilai = strtoupper($row['nilai'] ?? 'V');
                @endphp
                <tr>
                    <td></td>
                    <td>{{ $lbl }}</td>
                    <td class="mark">{{ $nilai === 'V' ? 'V' : '' }}</td>
                    <td class="mark">{{ $nilai === 'X' ? 'X' : '' }}</td>
                    <td>{{ $row['keterangan'] ?? '' }}</td>
                </tr>
            @endforeach
        @endforeach
        <tr style="background:#f1f5f9;">
            <td colspan="2"><strong>KESIMPULAN HASIL OBSERVASI / <span class="eng">Conclusion Observation Result</span></strong></td>
            <td colspan="3" align="center">
                <strong>{{ $kesimpulan === 'tidak_baik' ? 'TIDAK BAIK (Not Good)' : 'BAIK (Good)' }}</strong>
            </td>
        </tr>
    </tbody>
</table>

<div class="section-title">IV. MUATAN / CARGO</div>
<table class="grid">
    <thead>
        <tr>
            <th width="6%">NO</th>
            <th width="32%">BONGKAR BARANG / JUMLAH</th>
            <th width="32%">MUAT BARANG / JUMLAH</th>
            <th width="30%">PEMILIK BARANG / CONSIGNEE</th>
        </tr>
    </thead>
    <tbody>
        @forelse($muatanRows as $mIdx => $mr)
            <tr>
                <td align="center">{{ $mIdx + 1 }}</td>
                <td>{{ $mr['bongkar'] ?? '-' }}</td>
                <td>{{ $mr['muat'] ?? '-' }}</td>
                <td>{{ $mr['pemilik'] ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td align="center">1</td>
                <td align="center">-</td>
                <td align="center">-</td>
                <td align="center">-</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div style="font-size:8.5px; margin-bottom:8px;">
    Demikian hasil pengamatan ini dibuat untuk digunakan sebagai bahan pengamatan lebih lanjut.<br>
    <span class="eng">Catatan: beri tanda "V" bila sesuai, tanda "X" bila tidak sesuai.</span>
</div>

<table style="width:100%; border-collapse:collapse; font-size:9.2px;">
    <tr>
        <td width="50%" align="center">
            <div>Mengetahui / <span class="eng">With Knowledge</span><br><strong>Nahkoda / Master</strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_nahkoda) && str_starts_with($inspection->ttd_nahkoda, 'data:image'))
                    <img src="{{ $inspection->ttd_nahkoda }}" alt="TTD Nahkoda">
                @endif
            </div>
            <div><strong>{{ $inspection->nama_kapten ?: '___________________________' }}</strong></div>
        </td>
        <td width="50%" align="center">
            <div>{{ $inspection->kota_pemeriksaan ?: 'Indramayu' }}, {{ $tglDiperiksa }}<br><strong>Petugas / <span class="eng">Port Health Officer</span></strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_pemeriksa) && str_starts_with($inspection->ttd_pemeriksa, 'data:image'))
                    <img src="{{ $inspection->ttd_pemeriksa }}" alt="TTD Petugas">
                @endif
            </div>
            <div><strong>{{ $inspection->nama_pemeriksa ?: '___________________________' }}</strong></div>
        </td>
    </tr>
</table>
</body>
</html>
