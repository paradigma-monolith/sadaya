<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Supervisi Checklist Dokumen Kesehatan Kapal - {{ $inspection->registration_no }}</title>
    <style>
        @page { margin: 11mm 13mm; size: A4 portrait; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 9.2px; line-height: 1.28; color: #0f172a; }
        .doc-title { text-align: center; font-size: 11.5px; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
        .section-title { font-weight: bold; font-size: 9.5px; margin: 7px 0 3px 0; text-transform: uppercase; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 7px; font-size: 8.8px; }
        table.meta td { border: 1px solid #475569; padding: 2.5px 5px; vertical-align: top; }
        table.meta td.lbl { background: #f8fafc; font-weight: bold; width: 22%; }
        table.meta td.val { width: 28%; }
        table.chk { width: 100%; border-collapse: collapse; font-size: 8.5px; margin-bottom: 8px; }
        table.chk th, table.chk td { border: 1px solid #334155; padding: 3px 5px; vertical-align: top; }
        table.chk th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .mark { font-family: DejaVu Sans, sans-serif; font-size: 11px; font-weight: bold; text-align: center; }
        .sub { font-size: 7.8px; color: #334155; }
        .sig-box { height: 48px; margin: 2px auto; text-align: center; }
        .sig-box img { max-height: 44px; max-width: 140px; }
    </style>
</head>
<body>
@include('pdf.partials.bkk-kop', ['inspection' => $inspection])

<div class="doc-title">SUPERVISI CHECKLIST PEMERIKSAAN<br>DOKUMEN KESEHATAN KAPAL</div>

@php
    $docs = $payload['dokumen'] ?? [];
    $petugasList = $payload['petugas_pemeriksa'] ?? [['nama' => $inspection->nama_pemeriksa, 'nip' => $inspection->nip_pemeriksa]];
    $rekom = $payload['rekomendasi_dokumen'] ?? 'phqc';
    $tglDiperiksa = $inspection->tanggal_diperiksa ? $inspection->tanggal_diperiksa->format('d/m/Y') : '-';
    $tglTiba = $inspection->tanggal_tiba ? $inspection->tanggal_tiba->format('d/m/Y') : '-';
    $tglTujuan = $inspection->tanggal_tujuan ? $inspection->tanggal_tujuan->format('d/m/Y') : '-';

    $rows = [
        ['no' => '1', 'key' => 'mdh', 'label' => 'MDH', 'sub_toggle' => ['SEHAT', 'TIDAK SEHAT']],
        ['no' => '2', 'key' => 'sscec', 'label' => 'SSCEC / SSCC', 'meta' => true, 'has_exp' => true, 'sub_toggle' => ['BERLAKU', 'TIDAK BERLAKU']],
        ['no' => '3', 'key' => 'buku_kesehatan', 'label' => 'BUKU KESEHATAN', 'meta' => true, 'has_exp' => false, 'sub_toggle' => ['BERLAKU', 'TIDAK BERLAKU']],
        ['no' => '4', 'key' => 'sertifikat_p3k', 'label' => 'SERTIFIKAT P3K KAPAL', 'meta' => true, 'has_exp' => true, 'sub_toggle' => ['BERLAKU', 'TIDAK BERLAKU']],
        ['no' => '5', 'key' => 'crew_list', 'label' => 'CREW LIST / DAFTAR ABK'],
        ['no' => '6', 'key' => 'vaccination_list', 'label' => 'VACCINATION LIST'],
        ['no' => '7', 'key' => 'voyage_memo', 'label' => 'CATATAN PERJALANAN (VOYAGE MEMO)'],
        ['no' => '8', 'key' => 'data_umum_kapal', 'label' => 'DATA UMUM KAPAL'],
        ['no' => '9', 'key' => 'last_port_clearance', 'label' => 'LAST PORT CLEARANCE', 'meta' => true, 'has_exp' => false, 'sub_toggle' => ['BERLAKU', 'TIDAK BERLAKU']],
        ['no' => '10', 'key' => 'phc_last_port', 'label' => 'PHC LAST PORT', 'meta' => true, 'has_exp' => false, 'sub_toggle' => ['BERLAKU', 'TIDAK BERLAKU']],
        ['no' => '11', 'key' => 'fasilitas_medik_hdr', 'label' => 'FASILITAS MEDIK', 'header_only' => true],
        ['no' => '-', 'key' => 'ruang_pemeriksaan', 'label' => '- RUANG PEMERIKSAAN'],
        ['no' => '-', 'key' => 'tenaga_kesehatan', 'label' => '- TENAGA KESEHATAN'],
        ['no' => '-', 'key' => 'obat_obatan', 'label' => '- OBAT - OBATAN'],
        ['no' => '12', 'key' => 'tindakan_penyehatan', 'label' => 'DILAKUKAN TINDAKAN PENYEHATAN'],
        ['no' => '13', 'key' => 'jenis_tindakan_hdr', 'label' => 'JENIS TINDAKAN PENYEHATAN YANG DILAKUKAN', 'header_only' => true],
        ['no' => '-', 'key' => 'hapus_tikus', 'label' => '- HAPUS TIKUS'],
        ['no' => '-', 'key' => 'hapus_serangga', 'label' => '- HAPUS SERANGGA'],
        ['no' => '-', 'key' => 'hapus_kuman', 'label' => '- HAPUS KUMAN'],
        ['no' => '-', 'key' => 'hapus_kontaminasi', 'label' => '- HAPUS KONTAMINASI BAHAN BERBAHAYA'],
    ];
@endphp

<div class="section-title">A. DATA UMUM</div>
<table class="meta">
    <tr>
        <td class="lbl">Nama Kapal</td><td class="val"><strong>{{ $inspection->nama_kapal }}</strong></td>
        <td class="lbl">Nama Kapten</td><td class="val">{{ $inspection->nama_kapten ?: '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Bendera</td><td class="val">{{ $inspection->bendera ?: '-' }}</td>
        <td class="lbl">Besar Kapal (GRT)</td><td class="val">{{ $inspection->besar_kapal_grt ? number_format($inspection->besar_kapal_grt).' GT' : '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanda Pendaftaran Kapal</td><td class="val">{{ $inspection->tanda_pendaftaran_imo ?: '-' }}</td>
        <td class="lbl">Pemilik Kapal</td><td class="val">{{ $inspection->pemilik_kapal ?: '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Agen Kapal</td><td class="val">{{ $inspection->agen_kapal ?: '-' }}</td>
        <td class="lbl">Penumpang Kapal</td><td class="val">{{ ($inspection->penumpang_asing + $inspection->penumpang_ri) }} Orang</td>
    </tr>
    <tr>
        <td class="lbl">Pelabuhan Asal</td><td class="val">{{ $inspection->pelabuhan_asal ?: '-' }}</td>
        <td class="lbl">Pelabuhan Tujuan</td><td class="val">{{ $inspection->pelabuhan_tujuan ?: $inspection->pelabuhan_pemeriksaan ?: '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanggal Tiba</td><td class="val">{{ $tglTiba }}</td>
        <td class="lbl">Tanggal Tujuan</td><td class="val">{{ $tglTujuan }}</td>
    </tr>
    <tr>
        <td class="lbl">Tanggal Diperiksa</td><td class="val">{{ $tglDiperiksa }}</td>
        <td class="lbl">Jam Diperiksa</td><td class="val">{{ $inspection->jam_diperiksa ?: '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Jumlah ABK</td><td class="val">Asing: {{ $inspection->abk_asing }} &bull; RI: {{ $inspection->abk_ri }}</td>
        <td class="lbl">Jumlah Penumpang</td><td class="val">Asing: {{ $inspection->penumpang_asing }} &bull; RI: {{ $inspection->penumpang_ri }}</td>
    </tr>
</table>

<div class="section-title">B. DOKUMEN KESEHATAN</div>
<table class="chk">
    <thead>
        <tr>
            <th width="5%">NO</th>
            <th width="42%">JENIS DOKUMEN</th>
            <th width="10%">ADA</th>
            <th width="11%">TIDAK ADA</th>
            <th width="32%">KETERANGAN / STATUS</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $r)
            @if(!empty($r['header_only']))
                <tr>
                    <td align="center"><strong>{{ $r['no'] }}</strong></td>
                    <td colspan="4"><strong>{{ $r['label'] }}</strong></td>
                </tr>
            @else
                @php
                    $d = $docs[$r['key']] ?? [];
                    $st = $d['status'] ?? 'tidak_ada';
                    $subVal = $d['kondisi_berlaku'] ?? '';
                @endphp
                <tr>
                    <td align="center">{{ $r['no'] }}</td>
                    <td>
                        <strong>{{ $r['label'] }}</strong>
                        @if(!empty($r['meta']))
                            <div class="sub">
                                Tempat terbit: {{ $d['tempat_terbit'] ?? '-' }} |
                                Tgl terbit: {{ $d['tanggal_terbit'] ?? '-' }}
                                @if(!empty($r['has_exp'])) | Berlaku s.d.: {{ $d['berlaku_sd'] ?? '-' }} @endif
                            </div>
                        @endif
                        @if(!empty($r['sub_toggle']))
                            <div class="sub">Status: <strong>{{ strtoupper($subVal ?: $r['sub_toggle'][0]) }}</strong></div>
                        @endif
                    </td>
                    <td class="mark">{!! $st === 'ada' ? '&#10003;' : '' !!}</td>
                    <td class="mark">{!! $st === 'tidak_ada' ? '&#10003;' : '' !!}</td>
                    <td>{{ $d['keterangan'] ?? '' }}</td>
                </tr>
            @endif
        @endforeach
    </tbody>
</table>

<div class="section-title">C. REKOMENDASI</div>
<table style="width:100%; border-collapse:collapse; font-size:9px;">
    <tr>
        <td width="45%" style="vertical-align:top; padding:4px; border:1px solid #334155;">
            <div style="margin-bottom:4px;">
                <span class="mark">{!! $rekom === 'phqc' ? '&#9745;' : '&#9744;' !!}</span> <strong>DITERBITKAN PHQC</strong>
            </div>
            <div>
                <span class="mark">{!! $rekom === 'cop' ? '&#9745;' : '&#9744;' !!}</span> <strong>DITERBITKAN COP</strong>
            </div>
            <div style="margin-top:12px; text-align:center;">
                <div>Mengetahui,<br><strong>Nahkoda / MASTER</strong></div>
                <div class="sig-box">
                    @if(!empty($inspection->ttd_nahkoda) && str_starts_with($inspection->ttd_nahkoda, 'data:image'))
                        <img src="{{ $inspection->ttd_nahkoda }}" alt="TTD Nahkoda">
                    @endif
                </div>
                <div><strong>{{ $inspection->nama_kapten ?: '______________________' }}</strong></div>
            </div>
        </td>
        <td width="55%" style="vertical-align:top; padding:6px; border:1px solid #334155;">
            <div style="text-align:right; font-weight:bold; margin-bottom:4px;">
                {{ strtoupper($inspection->kota_pemeriksaan ?: 'INDRAMAYU') }}, {{ $tglDiperiksa }}
            </div>
            <div style="font-weight:bold; text-align:center; margin-bottom:4px;">PETUGAS PEMERIKSA</div>
            @foreach(array_slice($petugasList, 0, 3) as $pIdx => $pItem)
                <div style="margin-bottom:4px; border-bottom:1px dotted #cbd5e1; padding-bottom:2px;">
                    {{ $pIdx + 1 }}. {{ $pItem['nama'] ?? '-' }}
                    @if(!empty($pItem['nip'])) (NIP. {{ $pItem['nip'] }}) @endif
                </div>
            @endforeach
            <div class="sig-box" style="margin-top:4px;">
                @if(!empty($inspection->ttd_pemeriksa) && str_starts_with($inspection->ttd_pemeriksa, 'data:image'))
                    <img src="{{ $inspection->ttd_pemeriksa }}" alt="TTD Petugas">
                @endif
            </div>
        </td>
    </tr>
</table>
</body>
</html>
