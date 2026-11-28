<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checklist Izin Angkut Jenazah - {{ $inspection->registration_no }}</title>
@php
    $kopPath = null;
    $possibleKopPaths = [
        public_path('images/Kop_BKK_bandung.png'),
        public_path('dist/img/Kop_BKK_bandung.png'),
        public_path('storage/images/Kop_BKK_bandung.png'),
        storage_path('app/public/images/Kop_BKK_bandung.png'),
    ];
    foreach ($possibleKopPaths as $kp) {
        if (file_exists($kp)) {
            $kopPath = $kp;
            break;
        }
    }
    $kopBase64 = ($kopPath && file_exists($kopPath))
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath))
        : null;

    $docs = is_array($inspection->kelengkapan_dokumen) ? $inspection->kelengkapan_dokumen : [];
    $documentItems = \App\Models\JenazahTransportInspection::DOCUMENT_ITEMS;
    $jenisMuatan = $inspection->jenis_muatan ?: 'jenazah';
    $tanggalPemeriksaanFormatted = $inspection->tanggal_pemeriksaan
        ? \Carbon\Carbon::parse($inspection->tanggal_pemeriksaan)->locale('id')->translatedFormat('d F Y')
        : now()->locale('id')->translatedFormat('d F Y');
    $tanggalLahirFormatted = $inspection->tanggal_lahir
        ? \Carbon\Carbon::parse($inspection->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
        : '-';
@endphp
    <style>
        @page {
            margin: 14mm 15mm 14mm 15mm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10.8px;
            line-height: 1.35;
            color: #0f172a;
        }
        .kop-surat {
            width: 100%;
            text-align: center;
            margin-bottom: 10px;
        }
        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .reg-pill {
            text-align: right;
            font-family: monospace;
            font-size: 8.8px;
            font-weight: bold;
            color: #0369a1;
            margin-bottom: 6px;
        }
        .doc-title-wrap {
            text-align: center;
            margin-bottom: 14px;
        }
        .doc-title {
            font-size: 12.5px;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            line-height: 1.35;
        }
        .strike-unused {
            text-decoration: line-through;
            color: #94a3b8;
            font-weight: normal;
        }
        .section-heading {
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 10px 0 5px 0;
            letter-spacing: 0.2px;
            color: #0f172a;
        }
        .bordered-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 11px;
            font-size: 10.2px;
        }
        .bordered-table th,
        .bordered-table td {
            border: 1px solid #334155;
            padding: 5px 7px;
            vertical-align: middle;
        }
        .bordered-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 9.8px;
        }
        .label-cell {
            background-color: #f8fafc;
            font-weight: bold;
            width: 17%;
            vertical-align: top;
        }
        .val-cell {
            width: 33%;
            vertical-align: top;
        }
        .check-mark {
            font-family: DejaVu Sans, sans-serif;
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            text-align: center;
        }
        .signature-layout {
            width: 100%;
            margin-top: 14px;
            border-collapse: collapse;
        }
        .signature-layout td {
            vertical-align: top;
        }
        .signature-box {
            height: 68px;
            margin: 4px auto;
            text-align: center;
        }
        .signature-box img {
            max-height: 64px;
            max-width: 185px;
        }
        .footer-note {
            margin-top: 16px;
            font-size: 8px;
            color: #64748b;
            text-align: center;
            border-top: 1px dashed #cbd5e1;
            padding-top: 5px;
        }
    </style>
</head>
<body>

    <div class="kop-surat">
        @if($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Balai Kekarantinaan Kesehatan Kelas I Bandung">
        @else
            <h3 style="margin: 0; text-transform: uppercase;">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</h3>
            <h4 style="margin: 2px 0;">DIREKTORAT JENDERAL PENANGGULANGAN PENYAKIT</h4>
            <h2 style="margin: 3px 0;">BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG</h2>
        @endif
    </div>

    <div class="reg-pill">
        No. Registrasi: {{ $inspection->registration_no }} &bull; Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
    </div>

    <div class="doc-title-wrap">
        <div class="doc-title">CHECKLIST DOKUMEN PERSYARATAN</div>
        <div class="doc-title">
            IZIN ANGKUT
            <span class="{{ $jenisMuatan !== 'jenazah' ? 'strike-unused' : '' }}">JENAZAH</span> /
            <span class="{{ $jenisMuatan !== 'abu_jenazah' ? 'strike-unused' : '' }}">ABU JENAZAH</span> /
            <span class="{{ $jenisMuatan !== 'kerangka_jenazah' ? 'strike-unused' : '' }}">KERANGKA JENAZAH</span>
        </div>
    </div>

    <!-- 1. DATA UMUM -->
    <div class="section-heading">
        DATA UMUM JENAZAH/ABU JENAZAH/KERANGKA JENAZAH
    </div>
    <table class="bordered-table">
        <tr>
            <td class="label-cell">Nama</td>
            <td class="val-cell"><strong>{{ $inspection->nama }}</strong></td>
            <td class="label-cell">Kebangsaan</td>
            <td class="val-cell">{{ $inspection->kebangsaan ?: 'Indonesia' }}</td>
        </tr>
        <tr>
            <td class="label-cell">NIK</td>
            <td class="val-cell">{{ $inspection->nik ?: '-' }}</td>
            <td class="label-cell">Alamat Terakhir</td>
            <td class="val-cell">{{ $inspection->alamat_terakhir ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Tanggal Lahir</td>
            <td class="val-cell">{{ $tanggalLahirFormatted }}</td>
            <td class="label-cell">Tempat Meninggal</td>
            <td class="val-cell">{{ $inspection->tempat_meninggal ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Jenis Kelamin</td>
            <td class="val-cell">
                @if($inspection->jenis_kelamin === 'P')
                    <span class="strike-unused">L</span> / <strong>P</strong>
                @else
                    <strong>L</strong> / <span class="strike-unused">P</span>
                @endif
            </td>
            <td class="label-cell">Berangkat Dari</td>
            <td class="val-cell">{{ $inspection->berangkat_dari }}</td>
        </tr>
        <tr>
            <td class="label-cell">Sebab Kematian</td>
            <td class="val-cell">
                <div>
                    @if($inspection->sebab_kematian === 'penyakit_menular')
                        <strong>Penyakit Menular*</strong> / <span class="strike-unused">Bukan Penyakit Menular*</span>
                    @else
                        <span class="strike-unused">Penyakit Menular*</span> / <strong>Bukan Penyakit Menular*</strong>
                    @endif
                </div>
                <div style="margin-top: 3px;">
                    <strong>Ket :</strong> {{ $inspection->sebab_kematian_keterangan ?: '-' }}
                </div>
            </td>
            <td class="label-cell">Tujuan Ke</td>
            <td class="val-cell">{{ $inspection->tujuan_ke }}</td>
        </tr>
    </table>

    <!-- 2. KELENGKAPAN DOKUMEN -->
    <div class="section-heading">KELENGKAPAN DOKUMEN</div>
    <table class="bordered-table">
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
                    <td class="check-mark">{!! $docStatus === 'ada' ? '&#10003;' : '' !!}</td>
                    <td class="check-mark">{!! $docStatus === 'tidak_ada' ? '&#10003;' : '' !!}</td>
                    <td align="center">{{ $docDate }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- 3. PEMETIAN JENAZAH -->
    <div class="section-heading">PEMETIAN JENAZAH</div>
    <table class="bordered-table">
        <tr>
            <td rowspan="3" width="55%" style="font-weight: bold; font-size: 11px;">
                Peti Jenazah
            </td>
            <th colspan="2" width="45%">Memenuhi Syarat</th>
        </tr>
        <tr>
            <th width="22.5%">YA</th>
            <th width="22.5%">TIDAK</th>
        </tr>
        <tr>
            <td class="check-mark" style="height: 24px;">
                {!! $inspection->pemetian_memenuhi_syarat === 'ya' ? '&#10003;' : '' !!}
            </td>
            <td class="check-mark" style="height: 24px;">
                {!! $inspection->pemetian_memenuhi_syarat === 'tidak' ? '&#10003;' : '' !!}
            </td>
        </tr>
    </table>

    @if(!empty($inspection->catatan_rekomendasi))
    <div style="border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 9px; border-radius: 4px; font-size: 9.8px; margin-bottom: 8px;">
        <strong>Catatan Pemeriksaan / Verifikasi:</strong> {{ $inspection->catatan_rekomendasi }}
    </div>
    @endif

    <!-- 4. TANDA TANGAN PETUGAS PEMERIKSA -->
    <table class="signature-layout">
        <tr>
            <td width="55%" style="font-size: 9px; color: #475569; padding-top: 4px;">
                <div><em>* Coret yang tidak perlu</em></div>
                @if(!empty($inspection->wilker))
                    <div style="margin-top: 4px;">Pos / Wilker: <strong>{{ $inspection->wilker }}</strong></div>
                @endif
                @if($inspection->latitude && $inspection->longitude)
                    <div style="margin-top: 2px; font-family: monospace; font-size: 8.5px;">
                        Geotag: {{ number_format($inspection->latitude, 6) }}, {{ number_format($inspection->longitude, 6) }}
                    </div>
                @endif
            </td>
            <td width="45%" align="center">
                <div>{{ $inspection->kota_pemeriksaan ?: 'Bandung' }}, {{ $tanggalPemeriksaanFormatted }}</div>
                <div style="font-weight: bold; margin-top: 2px;">Petugas Pemeriksa</div>
                <div class="signature-box">
                    @if(!empty($inspection->petugas_pemeriksa_ttd) && str_starts_with($inspection->petugas_pemeriksa_ttd, 'data:image'))
                        <img src="{{ $inspection->petugas_pemeriksa_ttd }}" alt="Tanda Tangan Petugas Pemeriksa">
                    @endif
                </div>
                <div style="font-weight: bold; text-decoration: underline;">
                    {{ $inspection->petugas_pemeriksa_nama ?: '___________________________' }}
                </div>
                @if(!empty($inspection->petugas_pemeriksa_nip))
                    <div style="font-size: 9.5px; color: #334155;">NIP. {{ $inspection->petugas_pemeriksa_nip }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen Checklist Persyaratan Izin Angkut Jenazah/Abu Jenazah/Kerangka Jenazah &bull; Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; No. Reg: {{ $inspection->registration_no }}
    </div>

    <!-- LAMPIRAN DOKUMENTASI FOTO GEOTAGGING (BILA ADA) -->
    @if(!empty($inspection->foto_dokumentasi) && is_array($inspection->foto_dokumentasi) && count($inspection->foto_dokumentasi) > 0)
    <div style="page-break-before: always;">
        <div class="kop-surat">
            @if($kopBase64)
                <img src="{{ $kopBase64 }}" alt="Kop Balai Kekarantinaan Kesehatan Kelas I Bandung">
            @endif
        </div>

        <div class="reg-pill">
            Lampiran Foto Dokumentasi &bull; No. Reg: {{ $inspection->registration_no }}
        </div>

        <div class="doc-title-wrap">
            <div class="doc-title">LAMPIRAN DOKUMENTASI PEMERIKSAAN LAPANGAN</div>
            <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                {{ $inspection->nama }} ({{ $inspection->berangkat_dari }} &rarr; {{ $inspection->tujuan_ke }})
            </div>
        </div>

        <table style="width: 100%; border-collapse: separate; border-spacing: 10px;">
            @foreach(array_chunk($inspection->foto_dokumentasi, 2) as $row)
            <tr>
                @foreach($row as $p)
                @php
                    $fullImgPath = null;
                    $possibleImgPaths = [
                        public_path($p['path'] ?? ''),
                        storage_path('app/public/' . ($p['path'] ?? '')),
                        public_path('storage/' . ($p['path'] ?? '')),
                    ];
                    foreach ($possibleImgPaths as $ip) {
                        if (!empty($p['path']) && file_exists($ip)) {
                            $fullImgPath = $ip;
                            break;
                        }
                    }
                    $photoSrc = null;
                    if ($fullImgPath && file_exists($fullImgPath)) {
                        $mime = mime_content_type($fullImgPath) ?: 'image/jpeg';
                        $photoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullImgPath));
                    }
                @endphp
                <td style="width: 50%; padding: 8px; vertical-align: top; border: 1px solid #cbd5e1; border-radius: 6px; background: #ffffff;">
                    <div style="height: 190px; text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; overflow: hidden; margin-bottom: 6px; display: table; width: 100%;">
                        <div style="display: table-cell; vertical-align: middle; text-align: center;">
                            @if($photoSrc)
                                <img src="{{ $photoSrc }}" style="max-width: 100%; max-height: 185px; object-fit: contain; border-radius: 4px; display: inline-block;">
                            @else
                                <div style="color: #94a3b8; font-size: 10px;">[ Foto: {{ $p['category'] ?? 'Dokumentasi' }} ]</div>
                            @endif
                        </div>
                    </div>
                    <div style="font-size: 10px; font-weight: bold; color: #0f172a; margin-bottom: 2px;">
                        {{ $p['category'] ?? 'Dokumentasi Pemeriksaan Jenazah' }}
                    </div>
                    @if(!empty($p['latitude']) && !empty($p['longitude']))
                    <div style="font-size: 8.5px; color: #0369a1; font-family: monospace;">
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
