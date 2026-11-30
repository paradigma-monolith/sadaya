<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checklist Izin Angkut Jenazah - {{ $inspection->registration_no }}</title>
    <style>
        @page { margin: 12mm 14mm; size: A4 portrait; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 9.8px; line-height: 1.32; color: #0f172a; }
        .doc-title-wrap { text-align: center; margin-bottom: 10px; }
        .doc-title { font-size: 11.8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.25px; line-height: 1.32; }
        .strike-unused { text-decoration: line-through; color: #94a3b8; font-weight: normal; }
        .section-title { font-weight: bold; font-size: 9.8px; margin: 8px 0 4px 0; text-transform: uppercase; color: #0f172a; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9.2px; }
        table.meta td { border: 1px solid #334155; padding: 4px 6px; vertical-align: top; }
        table.meta td.lbl { background: #f8fafc; font-weight: bold; width: 19%; }
        table.meta td.val { width: 31%; }
        table.chk { width: 100%; border-collapse: collapse; font-size: 9.2px; margin-bottom: 9px; }
        table.chk th, table.chk td { border: 1px solid #334155; padding: 4.5px 6px; vertical-align: middle; }
        table.chk th { background: #f1f5f9; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 8.8px; }
        .mark { font-family: DejaVu Sans, sans-serif; font-size: 12px; font-weight: bold; text-align: center; color: #0f172a; }
        .sig-box { height: 54px; margin: 3px auto; text-align: center; }
        .sig-box img { max-height: 50px; max-width: 165px; }
        .footer-note { margin-top: 12px; font-size: 8px; color: #64748b; text-align: center; border-top: 1px dashed #cbd5e1; padding-top: 4px; }
    </style>
</head>
<body>
@include('pdf.partials.bkk-kop', ['inspection' => $inspection])

@php
    $jenisMuatan = $payload['jenis_muatan'] ?? 'jenazah';
    $docs = is_array($payload['kelengkapan_dokumen'] ?? null) ? $payload['kelengkapan_dokumen'] : [];
    $documentItems = \App\Models\ShipBoardingInspection::JENAZAH_DOCUMENT_ITEMS;
    $pemetianMemenuhi = $payload['pemetian_memenuhi_syarat'] ?? 'ya';
    $tglDiperiksa = $inspection->tanggal_diperiksa
        ? \Carbon\Carbon::parse($inspection->tanggal_diperiksa)->locale('id')->translatedFormat('d F Y')
        : now()->locale('id')->translatedFormat('d F Y');
    $tglLahirFormatted = !empty($payload['tanggal_lahir'])
        ? \Carbon\Carbon::parse($payload['tanggal_lahir'])->locale('id')->translatedFormat('d F Y')
        : '-';
    $berangkatDari = ($payload['berangkat_dari'] ?? '') !== '' ? $payload['berangkat_dari'] : ($inspection->pelabuhan_asal ?: '-');
    $tujuanKe = ($payload['tujuan_ke'] ?? '') !== '' ? $payload['tujuan_ke'] : ($inspection->pelabuhan_tujuan ?: $inspection->pelabuhan_pemeriksaan ?: '-');
@endphp

<div class="doc-title-wrap">
    <div class="doc-title">CHECKLIST DOKUMEN PERSYARATAN</div>
    <div class="doc-title">
        IZIN ANGKUT
        <span class="{{ $jenisMuatan !== 'jenazah' ? 'strike-unused' : '' }}">JENAZAH</span> /
        <span class="{{ $jenisMuatan !== 'abu_jenazah' ? 'strike-unused' : '' }}">ABU JENAZAH</span> /
        <span class="{{ $jenisMuatan !== 'kerangka_jenazah' ? 'strike-unused' : '' }}">KERANGKA JENAZAH</span>
    </div>
</div>

<!-- IDENTITAS KAPAL PENGANGKUT (TANGKAP) -->
<div class="section-title">A. DATA KAPAL PENGANGKUT &amp; PEMERIKSAAN TANGKAP</div>
<table class="meta">
    <tr>
        <td class="lbl">Nama Kapal</td>
        <td class="val"><strong>{{ $inspection->nama_kapal }}</strong></td>
        <td class="lbl">Pelabuhan Periksa</td>
        <td class="val">{{ $inspection->pelabuhan_pemeriksaan ?: '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Bendera / GRT</td>
        <td class="val">{{ $inspection->bendera ?: '-' }} &bull; {{ $inspection->besar_kapal_grt ? number_format($inspection->besar_kapal_grt).' GT' : '-' }}</td>
        <td class="lbl">IMO / Nahkoda</td>
        <td class="val">{{ $inspection->tanda_pendaftaran_imo ?: '-' }} / {{ $inspection->nama_kapten ?: '-' }}</td>
    </tr>
</table>

<!-- 1. DATA UMUM JENAZAH / ABU JENAZAH / KERANGKA JENAZAH -->
<div class="section-title">B. DATA UMUM JENAZAH / ABU JENAZAH / KERANGKA JENAZAH</div>
<table class="meta">
    <tr>
        <td class="lbl">Nama</td>
        <td class="val"><strong>{{ $payload['nama'] ?? '-' }}</strong></td>
        <td class="lbl">Kebangsaan</td>
        <td class="val">{{ ($payload['kebangsaan'] ?? '') !== '' ? $payload['kebangsaan'] : 'Indonesia' }}</td>
    </tr>
    <tr>
        <td class="lbl">NIK / Paspor</td>
        <td class="val">{{ ($payload['nik'] ?? '') !== '' ? $payload['nik'] : '-' }}</td>
        <td class="lbl">Alamat Terakhir</td>
        <td class="val">{{ ($payload['alamat_terakhir'] ?? '') !== '' ? $payload['alamat_terakhir'] : '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanggal Lahir</td>
        <td class="val">{{ $tglLahirFormatted }}</td>
        <td class="lbl">Tempat Meninggal</td>
        <td class="val">{{ ($payload['tempat_meninggal'] ?? '') !== '' ? $payload['tempat_meninggal'] : '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Jenis Kelamin</td>
        <td class="val">
            @if(($payload['jenis_kelamin'] ?? 'L') === 'P')
                <span class="strike-unused">L</span> / <strong>P</strong>
            @else
                <strong>L</strong> / <span class="strike-unused">P</span>
            @endif
        </td>
        <td class="lbl">Berangkat Dari</td>
        <td class="val">{{ $berangkatDari }}</td>
    </tr>
    <tr>
        <td class="lbl">Sebab Kematian</td>
        <td class="val">
            <div>
                @if(($payload['sebab_kematian'] ?? 'bukan_penyakit_menular') === 'penyakit_menular')
                    <strong>Penyakit Menular*</strong> / <span class="strike-unused">Bukan Penyakit Menular*</span>
                @else
                    <span class="strike-unused">Penyakit Menular*</span> / <strong>Bukan Penyakit Menular*</strong>
                @endif
            </div>
            <div style="margin-top: 2px;">
                <strong>Ket :</strong> {{ ($payload['sebab_kematian_keterangan'] ?? '') !== '' ? $payload['sebab_kematian_keterangan'] : '-' }}
            </div>
        </td>
        <td class="lbl">Tujuan Ke</td>
        <td class="val">{{ $tujuanKe }}</td>
    </tr>
</table>

<!-- 2. KELENGKAPAN DOKUMEN -->
<div class="section-title">C. KELENGKAPAN DOKUMEN</div>
<table class="chk">
    <thead>
        <tr>
            <th width="6%">NO</th>
            <th width="49%">DOKUMEN</th>
            <th width="12%">ADA</th>
            <th width="13%">TIDAK ADA</th>
            <th width="20%">TANGGAL DOKUMEN</th>
        </tr>
    </thead>
    <tbody>
        @php $rowNo = 1; @endphp
        @foreach($documentItems as $docKey => $docLabel)
            @php
                $docEntry = is_array($docs[$docKey] ?? null) ? $docs[$docKey] : [];
                $docStatus = $docEntry['status'] ?? 'tidak_ada';
                $docDate = !empty($docEntry['tanggal_dokumen'])
                    ? \Carbon\Carbon::parse($docEntry['tanggal_dokumen'])->format('d/m/Y')
                    : '-';
            @endphp
            <tr>
                <td align="center">{{ $rowNo++ }}</td>
                <td>{{ $docLabel }}</td>
                <td class="mark">{!! $docStatus === 'ada' ? '&#10003;' : '' !!}</td>
                <td class="mark">{!! $docStatus === 'tidak_ada' ? '&#10003;' : '' !!}</td>
                <td align="center">{{ $docDate }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<!-- 3. PEMETIAN JENAZAH -->
<div class="section-title">D. PEMETIAN JENAZAH</div>
<table class="chk">
    <tr>
        <td rowspan="3" width="55%" style="font-weight: bold; font-size: 10.5px;">
            Peti Jenazah / Wadah Abu / Kerangka
        </td>
        <th colspan="2" width="45%">Memenuhi Syarat</th>
    </tr>
    <tr>
        <th width="22.5%">YA</th>
        <th width="22.5%">TIDAK</th>
    </tr>
    <tr>
        <td class="mark" style="height: 22px;">
            {!! $pemetianMemenuhi === 'ya' ? '&#10003;' : '' !!}
        </td>
        <td class="mark" style="height: 22px;">
            {!! $pemetianMemenuhi === 'tidak' ? '&#10003;' : '' !!}
        </td>
    </tr>
</table>

@if(!empty($payload['catatan_rekomendasi']))
<div style="border: 1px solid #cbd5e1; background: #f8fafc; padding: 5px 8px; border-radius: 3px; font-size: 9.2px; margin-bottom: 8px;">
    <strong>Catatan / Rekomendasi Pemeriksaan:</strong> {{ $payload['catatan_rekomendasi'] }}
</div>
@endif

<!-- 4. PENGESAHAN -->
<table style="width:100%; border-collapse:collapse; font-size:9.2px; margin-top:8px;">
    <tr>
        <td width="50%" align="center" valign="top">
            <div><strong>Master / Nahkoda Kapal</strong></div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_nahkoda) && str_starts_with($inspection->ttd_nahkoda, 'data:image'))
                    <img src="{{ $inspection->ttd_nahkoda }}" alt="TTD Nahkoda">
                @endif
            </div>
            <div style="font-weight:bold; text-decoration:underline;">
                {{ $inspection->nama_kapten ?: '___________________________' }}
            </div>
            @if($inspection->latitude && $inspection->longitude)
                <div style="margin-top:3px; font-family:monospace; font-size:8px; color:#475569;">
                    Geotag: {{ number_format($inspection->latitude, 6) }}, {{ number_format($inspection->longitude, 6) }}
                </div>
            @endif
        </td>
        <td width="50%" align="center" valign="top">
            <div>{{ $inspection->kota_pemeriksaan ?: 'Indramayu' }}, {{ $tglDiperiksa }}</div>
            <div style="font-weight:bold;">Petugas Pemeriksa</div>
            <div class="sig-box">
                @if(!empty($inspection->ttd_pemeriksa) && str_starts_with($inspection->ttd_pemeriksa, 'data:image'))
                    <img src="{{ $inspection->ttd_pemeriksa }}" alt="TTD Petugas Pemeriksa">
                @endif
            </div>
            <div style="font-weight:bold; text-decoration:underline;">
                {{ $inspection->nama_pemeriksa ?: '___________________________' }}
            </div>
            @if(!empty($inspection->nip_pemeriksa))
                <div style="font-size:8.8px; color:#334155;">NIP. {{ $inspection->nip_pemeriksa }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="footer-note">
    * Coret yang tidak perlu &bull; Dokumen Checklist Izin Angkut Jenazah TANGKAP &bull; BKK Kelas I Bandung &bull; No. Reg: {{ $inspection->registration_no }}
</div>

@if(!empty($inspection->foto_dokumentasi) && is_array($inspection->foto_dokumentasi) && count($inspection->foto_dokumentasi) > 0)
<div style="page-break-before: always;">
    @include('pdf.partials.bkk-kop', ['inspection' => $inspection])
    <div class="doc-title-wrap">
        <div class="doc-title">LAMPIRAN DOKUMENTASI PEMERIKSAAN IZIN ANGKUT JENAZAH</div>
        <div style="font-size: 9.5px; color: #475569; margin-top: 2px;">
            {{ $inspection->nama_kapal }} &bull; {{ $payload['nama'] ?? '-' }} ({{ $berangkatDari }} &rarr; {{ $tujuanKe }})
        </div>
    </div>
    <table style="width: 100%; border-collapse: separate; border-spacing: 8px;">
        @foreach(array_chunk($inspection->foto_dokumentasi, 2) as $row)
        <tr>
            @foreach($row as $p)
            @php
                $fullImgPath = null;
                foreach ([public_path($p['path'] ?? ''), storage_path('app/public/' . ($p['path'] ?? '')), public_path('storage/' . ($p['path'] ?? ''))] as $ip) {
                    if (!empty($p['path']) && file_exists($ip)) {
                        $fullImgPath = $ip;
                        break;
                    }
                }
                $photoSrc = ($fullImgPath && file_exists($fullImgPath))
                    ? 'data:' . (mime_content_type($fullImgPath) ?: 'image/jpeg') . ';base64,' . base64_encode(file_get_contents($fullImgPath))
                    : null;
            @endphp
            <td style="width: 50%; padding: 7px; vertical-align: top; border: 1px solid #cbd5e1; background: #ffffff;">
                <div style="height: 175px; text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 5px;">
                    @if($photoSrc)
                        <img src="{{ $photoSrc }}" style="max-width: 100%; max-height: 170px; object-fit: contain;">
                    @else
                        <div style="color: #94a3b8; font-size: 9px; padding-top: 75px;">[ Foto Dokumentasi ]</div>
                    @endif
                </div>
                <div style="font-size: 9.2px; font-weight: bold;">{{ $p['category'] ?? 'Dokumentasi Pemeriksaan Jenazah' }}</div>
                @if(!empty($p['latitude']) && !empty($p['longitude']))
                <div style="font-size: 8px; color: #0369a1; font-family: monospace;">
                    Koordinat: {{ number_format($p['latitude'], 6) }}, {{ number_format($p['longitude'], 6) }}
                </div>
                @endif
            </td>
            @endforeach
            @if(count($row) === 1)
                <td style="width: 50%; border: none;"></td>
            @endif
        </tr>
        @endforeach
    </table>
</div>
@endif
</body>
</html>
