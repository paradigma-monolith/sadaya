<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Survey Visual Kutu Busuk (Bed Bug) - {{ $inspection->registration_no }}</title>
    <style>
        @page { margin: 11mm 13mm; size: A4 portrait; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 9px; line-height: 1.28; color: #0f172a; }
        .doc-title { text-align: center; font-size: 11.5px; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 7px; font-size: 8.8px; }
        table.meta td { border: 1px solid #475569; padding: 3px 5px; }
        table.chk { width: 100%; border-collapse: collapse; margin-bottom: 7px; font-size: 8.5px; }
        table.chk th, table.chk td { border: 1px solid #334155; padding: 2.5px 5px; vertical-align: middle; }
        table.chk th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .mark { font-family: DejaVu Sans, sans-serif; font-weight: bold; text-align: center; font-size: 11px; }
        .sig-box { height: 50px; margin: 3px auto; text-align: center; }
        .sig-box img { max-height: 45px; max-width: 150px; }
    </style>
</head>
<body>
@include('pdf.partials.bkk-kop', ['inspection' => $inspection])

<div class="doc-title">SURVEY VISUAL KUTU BUSUK (BED BUG)<br>DI LINGKUNGAN BANDARA, PELABUHAN, DAN ALAT ANGKUT</div>

@php
    $tanda = $payload['tanda_keberadaan'] ?? [];
    $items = $payload['items'] ?? [];
    $tglDiperiksa = $inspection->tanggal_diperiksa ? $inspection->tanggal_diperiksa->format('d/m/Y') : '-';

    $itemLabels = [
        1 => 'Kasur matras (mattresses)',
        2 => 'Kasur pegas (box springs)',
        3 => 'Kasur lantai (floor mattress)',
        4 => 'Kepala papan kasur (headboard)',
        5 => 'Rangka papan kasur (bed frames)',
        6 => 'Sofa lapis kain (upholstered furniture)',
        7 => 'Kursi Malas (recliners)',
        8 => 'Lis Dinding Bagian Bawah (baseboards)',
        9 => 'Dibalik Hiasan Dinding (behind pictures)',
        10 => 'Wallpaper dinding terkelupas (under loose wallpaper)',
        11 => 'Stop Kontak (electrical outlets)',
        12 => 'Tumpukan Dokumen / Buku (Stacks of books)',
        13 => 'Tas yang disimpan lama (back packs)',
        14 => 'Koper yang disimpan lama (luggage)',
        15 => 'Gordeng (curtains)',
        16 => 'Boneka (stuffed animals)',
        17 => 'Kaki Meja (furniture legs)',
        18 => 'Kusen dan engsel Pintu (door frames & hinges)',
        19 => 'Box Listrik (wall / ceiling junction)',
        20 => 'Meja Laci Kayu (bed side tables)',
        21 => 'Karpet (edge of carpeting)',
        22 => 'Sela-Sela Sepatu (between shoes)',
        23 => 'Lainnya (others)',
    ];
@endphp

<table class="meta">
    <tr>
        <td width="28%" style="background:#f8fafc;"><strong>Nama Bangunan / Alat Angkut</strong></td>
        <td width="32%"><strong>{{ $inspection->nama_kapal }}</strong></td>
        <td width="18%" style="background:#f8fafc;"><strong>Kategori / Lokasi</strong></td>
        <td width="22%">{{ strtoupper($payload['kategori_lokasi'] ?? 'KAPAL') }} &bull; {{ $payload['lokasi_spesifik'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="background:#f8fafc;"><strong>Tanggal / Waktu Pemeriksaan</strong></td>
        <td>{{ $tglDiperiksa }} {{ $inspection->jam_diperiksa ? '• '.$inspection->jam_diperiksa.' WIB' : '' }}</td>
        <td style="background:#f8fafc;"><strong>Item Yang Diperiksa</strong></td>
        <td>{{ $payload['item_yang_diperiksa'] ?? '-' }}</td>
    </tr>
    <tr>
        <td style="background:#f8fafc;"><strong>Tanda Keberadaan Kutu Busuk</strong></td>
        <td colspan="3">
            @foreach(['telur' => 'Telur', 'darah' => 'Darah', 'feses' => 'Feses', 'kulit' => 'Kulit', 'kutu_hidup' => 'Kutu Hidup', 'orang_digigit' => 'Orang Digigit'] as $tk => $tl)
                <span class="mark">{!! !empty($tanda[$tk]) ? '&#9745;' : '&#9744;' !!}</span> {{ $tl }} &nbsp;&nbsp;
            @endforeach
        </td>
    </tr>
</table>

<table class="chk">
    <thead>
        <tr>
            <th rowspan="2" width="6%">No</th>
            <th rowspan="2" width="46%">Item</th>
            <th colspan="2" width="18%">Ditemukan (&#10003;)</th>
            <th rowspan="2" width="30%">Keterangan *</th>
        </tr>
        <tr>
            <th width="9%">Ya</th>
            <th width="9%">Tidak</th>
        </tr>
    </thead>
    <tbody>
        @foreach($itemLabels as $no => $label)
            @php
                $row = $items[$no] ?? [];
                $found = $row['ditemukan'] ?? 'tidak';
            @endphp
            <tr>
                <td align="center">{{ $no }}</td>
                <td>{{ $label }}</td>
                <td class="mark">{!! $found === 'ya' ? '&#10003;' : '' !!}</td>
                <td class="mark">{!! $found === 'tidak' ? '&#10003;' : '' !!}</td>
                <td>{{ $row['keterangan'] ?? '' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="meta">
    <tr>
        <td width="50%"><strong>Hasil Survey:</strong><br>{{ $payload['hasil'] ?? ($inspection->hasil_ringkas ?: '-') }}</td>
        <td width="50%"><strong>Rekomendasi dan Tindakan:</strong><br>{{ $payload['rekomendasi_tindakan'] ?? '-' }}</td>
    </tr>
</table>

<table style="width:100%; border-collapse:collapse; font-size:9px; margin-top:4px;">
    <tr>
        <td width="50%" align="center">
            <div><strong>Master / Nahkoda</strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_nahkoda) && str_starts_with($inspection->ttd_nahkoda, 'data:image'))
                    <img src="{{ $inspection->ttd_nahkoda }}" alt="TTD Nahkoda">
                @endif
            </div>
            <div><strong>{{ $inspection->nama_kapten ?: '___________________________' }}</strong></div>
        </td>
        <td width="50%" align="center">
            <div>{{ $inspection->kota_pemeriksaan ?: 'Indramayu' }}, {{ $tglDiperiksa }} &bull; <strong>Tanda Tangan Pemeriksa</strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_pemeriksa) && str_starts_with($inspection->ttd_pemeriksa, 'data:image'))
                    <img src="{{ $inspection->ttd_pemeriksa }}" alt="TTD Petugas">
                @endif
            </div>
            <div><strong>({{ $inspection->nama_pemeriksa ?: '___________________________' }})</strong></div>
        </td>
    </tr>
</table>
<div style="font-size:8px; color:#475569; margin-top:4px;">
    Catatan: * diisi jumlah yang terlihat, atau tanda keberadaan kutu busuk. Kutu busuk tidak melompat tetapi merayap, suka kesenyapan, menempel pada barang bawaan.
</div>
</body>
</html>
