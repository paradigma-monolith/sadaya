<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pemeriksaan Obat P3K, Kesehatan ABK & Penumpang Kapal - {{ $inspection->registration_no }}</title>
    <style>
        @page { margin: 10mm 12mm; size: A4 portrait; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 8.6px; line-height: 1.25; color: #0f172a; }
        .doc-title { text-align: center; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 6px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 8.5px; }
        table.meta td { border: 1px solid #475569; padding: 2.5px 5px; }
        table.chk { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 8px; }
        table.chk th, table.chk td { border: 1px solid #334155; padding: 2.2px 4px; vertical-align: middle; }
        table.chk th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .mark { font-family: DejaVu Sans, sans-serif; font-weight: bold; text-align: center; font-size: 9.5px; }
        .sig-box { height: 46px; margin: 2px auto; text-align: center; }
        .sig-box img { max-height: 42px; max-width: 150px; }
    </style>
</head>
<body>
@include('pdf.partials.bkk-kop', ['inspection' => $inspection])

<div class="doc-title">
    FORMULIR PEMERIKSAAN OBAT P3K, KESEHATAN ABK DAN PENUMPANG KAPAL<br>
    <span style="font-size:8.5px; font-style:italic; font-weight:normal;">FORM OF HEALTH DRUG EXAMINATION, HEALTH OF CREW AND PASSENGER SHIP</span>
</div>

@php
    $items = $payload['items'] ?? [];
    $kes = $payload['kesehatan_abk'] ?? [];
    $box = $payload['box_obat'] ?? [];
    $rekom = $payload['rekomendasi_p3k'] ?? 'diterbitkan';
    $tglDiperiksa = $inspection->tanggal_diperiksa ? $inspection->tanggal_diperiksa->format('d/m/Y') : '-';

    $obatRows = [
        ['code' => 'a', 'label' => 'Anti Infeksi', 'header' => true],
        ['code' => '1)', 'key' => 'antibiotik', 'label' => 'Antibiotik'],
        ['code' => '2)', 'key' => 'anti_malaria', 'label' => 'Anti Malaria'],
        ['code' => '3)', 'key' => 'anti_jamur', 'label' => 'Anti Jamur'],
        ['code' => '4)', 'key' => 'anti_amuba', 'label' => 'Anti Amuba'],
        ['code' => 'b', 'label' => 'Analgetik / Antipiretik / Anti Inflamasi', 'header' => true],
        ['code' => '1)', 'key' => 'antalgin', 'label' => 'Antalgin'],
        ['code' => '2)', 'key' => 'paracetamol', 'label' => 'Paracetamol'],
        ['code' => '3)', 'key' => 'mefenamic_acid', 'label' => 'Mefenamic Acid'],
        ['code' => '4)', 'key' => 'ibuprofen', 'label' => 'Ibuprofen'],
        ['code' => 'c', 'label' => 'Obat Saluran Nafas', 'header' => true],
        ['code' => '1)', 'key' => 'anti_asma', 'label' => 'Anti Asma'],
        ['code' => '2)', 'key' => 'antitusif', 'label' => 'Antitusif / Expectoran'],
        ['code' => '3)', 'key' => 'dekongestan', 'label' => 'Dekongestan'],
        ['code' => 'd', 'label' => 'Obat Saluran Cerna', 'header' => true],
        ['code' => '1)', 'key' => 'antacida', 'label' => 'Antacida'],
        ['code' => '2)', 'key' => 'antiemetik', 'label' => 'Antiemetik'],
        ['code' => '3)', 'key' => 'antidiare', 'label' => 'Antidiare'],
        ['code' => 'e', 'label' => 'Obat Jantung Dan Peredaran Darah', 'header' => true],
        ['code' => '1)', 'key' => 'antihipertensi', 'label' => 'Antihipertensi'],
        ['code' => 'f', 'key' => 'obat_lain', 'label' => 'Obat lain-lain (mata, telinga, kulit)'],
        ['code' => 'g', 'label' => 'Obat Alergi', 'header' => true],
        ['code' => '1)', 'key' => 'ctm', 'label' => 'Chlorpheniramine Maleat (CTM)'],
        ['code' => '2)', 'key' => 'dexamethasone', 'label' => 'Dexamethasone'],
        ['code' => 'h', 'label' => 'Alat / Instrumen & Bahan', 'header' => true],
        ['code' => '1)', 'key' => 'emergency_kit', 'label' => 'Emergency kit'],
        ['code' => '2)', 'key' => 'bahan_medis', 'label' => 'Bahan (Desinfektan, Kasa Pembalut, Kasa Steril, dll)'],
        ['code' => 'i', 'key' => 'apd', 'label' => 'APD (Masker, Sarung Tangan, Kacamata, dll)'],
    ];
@endphp

<table class="meta">
    <tr>
        <td width="18%" style="background:#f8fafc;"><strong>Nama Kapal</strong></td>
        <td width="32%"><strong>{{ $inspection->nama_kapal }}</strong></td>
        <td width="18%" style="background:#f8fafc;"><strong>Pelabuhan Asal</strong></td>
        <td width="32%">{{ $inspection->pelabuhan_asal ?: '-' }}</td>
    </tr>
    <tr>
        <td style="background:#f8fafc;"><strong>Bendera</strong></td>
        <td>{{ $inspection->bendera ?: '-' }}</td>
        <td style="background:#f8fafc;"><strong>Pelabuhan Tujuan</strong></td>
        <td>{{ $inspection->pelabuhan_tujuan ?: $inspection->pelabuhan_pemeriksaan ?: '-' }}</td>
    </tr>
    <tr>
        <td style="background:#f8fafc;"><strong>No. Registrasi / IMO</strong></td>
        <td>{{ $inspection->tanda_pendaftaran_imo ?: '-' }}</td>
        <td style="background:#f8fafc;"><strong>Nahkoda / Captain</strong></td>
        <td>{{ $inspection->nama_kapten ?: '-' }}</td>
    </tr>
    <tr>
        <td style="background:#f8fafc;"><strong>Berat (GT)</strong></td>
        <td colspan="3">{{ $inspection->besar_kapal_grt ? number_format($inspection->besar_kapal_grt).' GT' : '-' }}</td>
    </tr>
</table>

<div style="font-weight:bold; margin-bottom:4px;">A. HASIL PEMERIKSAAN OBAT DAN ALAT P3K KAPAL</div>
<div style="margin-bottom:4px; font-size:8.4px;">
    1. Tempat Penyimpanan / Box of Medicine: <strong>{{ strtoupper($payload['tempat_penyimpanan'] ?? 'ada') === 'ada' ? 'Ada / Yes' : 'Tidak / No' }}</strong> &nbsp;|&nbsp;
    2. Kondisi Box: <strong>{{ strtoupper($box['ya_no'] ?? 'ya') }}</strong>
    ({{ !empty($box['protect_from_light']) ? 'Terlindung sinar matahari' : '-' }},
     {{ !empty($box['easy_to_reach']) ? 'Mudah dijangkau' : '-' }})
</div>

<table class="chk">
    <thead>
        <tr>
            <th rowspan="2" width="5%">No</th>
            <th rowspan="2" width="35%">Jenis Obat / Alat Kesehatan</th>
            <th colspan="2" width="14%">Jumlah / Amount</th>
            <th colspan="2" width="14%">Exp Date</th>
            <th colspan="2" width="16%">Kondisi Fisik</th>
            <th colspan="2" width="16%">Petunjuk / Dosage</th>
        </tr>
        <tr>
            <th>Cukup</th><th>Tidak</th>
            <th>Ya</th><th>Tidak</th>
            <th>Baik</th><th>Tidak</th>
            <th>Ada</th><th>Tidak</th>
        </tr>
    </thead>
    <tbody>
        @foreach($obatRows as $or)
            @if(!empty($or['header']))
                <tr style="background:#f8fafc;">
                    <td align="center"><strong>{{ $or['code'] }}</strong></td>
                    <td colspan="9"><strong>{{ $or['label'] }}</strong></td>
                </tr>
            @else
                @php
                    $it = $items[$or['key']] ?? [];
                    $jml = $it['jumlah'] ?? 'cukup';
                    $exp = $it['exp_date'] ?? 'ya';
                    $knd = $it['kondisi'] ?? 'baik';
                    $ptj = $it['petunjuk'] ?? 'ada';
                @endphp
                <tr>
                    <td align="center">{{ $or['code'] }}</td>
                    <td>{{ $or['label'] }}</td>
                    <td class="mark">{!! $jml === 'cukup' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $jml === 'tidak' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $exp === 'ya' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $exp === 'tidak' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $knd === 'baik' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $knd === 'tidak' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $ptj === 'ada' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $ptj === 'tidak' ? '&#10003;' : '' !!}</td>
                </tr>
            @endif
        @endforeach
    </tbody>
</table>

<div style="font-weight:bold; margin-bottom:3px;">B. HASIL PEMERIKSAAN KESEHATAN ABK &amp; PENUMPANG KAPAL</div>
<table class="meta">
    <tr>
        <td width="33%">Jumlah ABK: <strong>{{ $kes['jml_abk'] ?? ($inspection->abk_asing + $inspection->abk_ri) }} Orang</strong><br>(Sehat: {{ $kes['abk_sehat'] ?? ($inspection->abk_asing + $inspection->abk_ri) }}, Sakit: {{ $kes['abk_sakit'] ?? 0 }})</td>
        <td width="34%">Jumlah Penumpang: <strong>{{ $kes['jml_penumpang'] ?? ($inspection->penumpang_asing + $inspection->penumpang_ri) }} Orang</strong><br>(Sehat: {{ $kes['penumpang_sehat'] ?? 0 }}, Sakit: {{ $kes['penumpang_sakit'] ?? 0 }})</td>
        <td width="33%">Dokumen Kesehatan (Vaccination):<br><strong>{{ strtoupper($kes['vaccination'] ?? 'ada') === 'ada' ? 'Ada / Yes' : 'Tidak / No' }}</strong></td>
    </tr>
</table>

<div style="font-weight:bold; margin-bottom:3px;">C. REKOMENDASI</div>
<table style="width:100%; border-collapse:collapse; font-size:8.8px;">
    <tr>
        <td width="50%" align="center" style="border:1px solid #334155; padding:4px;">
            <div style="text-align:left; margin-bottom:6px;">
                <span class="mark">{!! $rekom === 'diterbitkan' ? '&#9745;' : '&#9744;' !!}</span> <strong>Diterbitkan Sertifikat P3K</strong><br>
                <span class="mark">{!! $rekom === 'tidak_diterbitkan' ? '&#9745;' : '&#9744;' !!}</span> <strong>Tidak Diterbitkan Sertifikat P3K</strong>
            </div>
            <div><strong>Nahkoda / Master</strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_nahkoda) && str_starts_with($inspection->ttd_nahkoda, 'data:image'))
                    <img src="{{ $inspection->ttd_nahkoda }}" alt="TTD Nahkoda">
                @endif
            </div>
            <div><strong>{{ $inspection->nama_kapten ?: '______________________' }}</strong></div>
        </td>
        <td width="50%" align="center" style="border:1px solid #334155; padding:4px;">
            <div>{{ strtoupper($inspection->kota_pemeriksaan ?: 'INDRAMAYU') }}, {{ $tglDiperiksa }}</div>
            <div><strong>Pemeriksa / Health Inspector</strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_pemeriksa) && str_starts_with($inspection->ttd_pemeriksa, 'data:image'))
                    <img src="{{ $inspection->ttd_pemeriksa }}" alt="TTD Petugas">
                @endif
            </div>
            <div><strong>({{ $inspection->nama_pemeriksa ?: '______________________' }})</strong></div>
        </td>
    </tr>
</table>
</body>
</html>
