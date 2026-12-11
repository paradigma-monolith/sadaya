<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Pemeriksaan BERHIAS - {{ $inspection->registration_no }}</title>
    <style>
        @page { margin: 11mm 13mm; size: A4 portrait; }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9px;
            line-height: 1.32;
            color: #0f172a;
        }
        .header-box {
            border: 1px solid #004640;
            border-radius: 4px;
            padding: 7px 10px;
            margin-bottom: 8px;
            background: #f0fdfa;
        }
        .doc-title {
            font-size: 11.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #004640;
            margin: 0 0 2px 0;
        }
        .doc-subtitle {
            font-size: 8.5px;
            color: #334155;
            margin: 0;
        }
        .section-bar {
            background: #004640;
            color: #ffffff;
            font-weight: bold;
            font-size: 9px;
            padding: 3.5px 7px;
            margin: 8px 0 4px 0;
            text-transform: uppercase;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.grid th, table.grid td {
            border: 1px solid #475569;
            padding: 3.5px 5px;
            vertical-align: top;
        }
        table.grid th {
            background: #f1f5f9;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 8.5px;
        }
        .badge-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-warn { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .badge-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .badge-tb { background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; }
        .kpi-row td { text-align: center; background: #f8fafc; }
        .kpi-val { font-size: 11.5px; font-weight: bold; color: #004640; }
        .sig-box {
            height: 52px;
            margin: 4px auto;
            text-align: center;
        }
        .sig-box img {
            max-height: 48px;
            max-width: 145px;
        }
        .photo-grid img {
            max-width: 155px;
            max-height: 105px;
            border: 1px solid #cbd5e1;
            margin: 3px 6px 3px 0;
        }
        .reminder {
            border: 1px solid #94a3b8;
            background: #f8fafc;
            padding: 5px 8px;
            font-size: 8px;
            color: #334155;
            margin-top: 6px;
        }
    </style>
</head>
<body>
@include('pdf.partials.bkk-kop', ['inspection' => $inspection])

<div class="header-box">
    <div class="doc-title">Formulir Pemeriksaan Kebersihan dan Kerapian Kantor BERHIAS</div>
    <div class="doc-subtitle">Instrumen pemeriksaan, penilaian, dokumentasi, dan pemantauan tindak lanjut</div>
</div>

<div class="section-bar">A. Identitas Pemeriksaan</div>
<table class="grid">
    <tbody>
        <tr>
            <th style="width: 18%;">Nama instansi/unit</th>
            <td style="width: 32%;">{{ $inspection->nama_instansi }}</td>
            <th style="width: 18%;">Nama pemeriksa</th>
            <td style="width: 32%;">{{ $inspection->nama_pemeriksa }}</td>
        </tr>
        <tr>
            <th>Gedung/lantai/area</th>
            <td>{{ $inspection->gedung_area }}</td>
            <th>Jabatan</th>
            <td>{{ $inspection->jabatan_pemeriksa ?: '-' }}</td>
        </tr>
        <tr>
            <th>Hari/tanggal pemeriksaan</th>
            <td>{{ $inspection->tanggal_pemeriksaan ? $inspection->tanggal_pemeriksaan->translatedFormat('l, d F Y') : '-' }}</td>
            <th>Periode/TW</th>
            <td>{{ $inspection->periode_triwulan }}</td>
        </tr>
        <tr>
            <th>Pukul</th>
            <td>{{ $inspection->pukul_pemeriksaan ?: '-' }}</td>
            <th>Pemeriksaan ke</th>
            <td>{{ $inspection->pemeriksaan_ke }}</td>
        </tr>
    </tbody>
</table>

<div class="section-bar">B. Checklist Pemeriksaan BERHIAS</div>
<table class="grid">
    <thead>
        <tr>
            <th class="center" style="width: 4%;">No</th>
            <th style="width: 20%;">Aspek Pemeriksaan</th>
            <th style="width: 42%;">Kriteria / Indikator</th>
            <th class="center" style="width: 10%;">Skor</th>
            <th style="width: 24%;">Catatan / Temuan</th>
        </tr>
    </thead>
    <tbody>
        @foreach($inspection->checklist ?? [] as $row)
            @php
                $skor = strtoupper((string) ($row['skor'] ?? '2'));
                $badgeClass = match ($skor) {
                    '2' => 'badge-ok',
                    '1' => 'badge-warn',
                    '0' => 'badge-danger',
                    default => 'badge-tb',
                };
            @endphp
            <tr>
                <td class="center">{{ $row['no'] ?? $loop->iteration }}</td>
                <td><strong>{{ $row['aspek'] ?? '-' }}</strong></td>
                <td>{{ $row['indikator'] ?? '-' }}</td>
                <td class="center"><span class="badge {{ $badgeClass }}">{{ $skor }}</span></td>
                <td>
                    <div>{{ !empty($row['catatan']) ? $row['catatan'] : '-' }}</div>
                    @if(!empty($checklistPhotoMap[(int) ($row['no'] ?? 0)]))
                        <div class="photo-grid" style="margin-top: 4px;">
                            @foreach($checklistPhotoMap[(int) ($row['no'] ?? 0)] as $img)
                                <img src="{{ $img['src'] }}" alt="{{ $img['name'] }}" style="max-height: 46px; max-width: 68px; object-fit: cover; border: 1px solid #cbd5e1; border-radius: 3px;">
                            @endforeach
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
<div style="font-size: 7.8px; color: #475569; margin-bottom: 6px;">
    Keterangan skor: <strong>2</strong> = Memenuhi; <strong>1</strong> = Perlu perbaikan ringan; <strong>0</strong> = Tidak memenuhi; <strong>TB</strong> = Tidak berlaku (alasan wajib dicantumkan di Catatan/temuan).
</div>

<div class="section-bar">C. Rekapitulasi Nilai Otomatis</div>
<table class="grid">
    <tbody>
        <tr class="kpi-row">
            <td style="width: 20%;">
                <div style="font-size: 7.8px; color: #475569;">Kriteria berlaku</div>
                <div class="kpi-val">{{ $inspection->kriteria_berlaku }}</div>
            </td>
            <td style="width: 20%;">
                <div style="font-size: 7.8px; color: #475569;">Skor diperoleh</div>
                <div class="kpi-val">{{ $inspection->skor_diperoleh }}</div>
            </td>
            <td style="width: 20%;">
                <div style="font-size: 7.8px; color: #475569;">Skor maksimum</div>
                <div class="kpi-val">{{ $inspection->skor_maksimum }}</div>
            </td>
            <td style="width: 20%;">
                <div style="font-size: 7.8px; color: #475569;">Nilai (%)</div>
                <div class="kpi-val">{{ number_format((float) $inspection->nilai_persen, 2) }}%</div>
            </td>
            <td style="width: 20%;">
                <div style="font-size: 7.8px; color: #475569;">Target minimal 90%</div>
                <div style="margin-top: 2px;">
                    @if($inspection->target_tercapai)
                        <span class="badge badge-ok">Tercapai</span>
                    @else
                        <span class="badge badge-warn">Belum Tercapai</span>
                    @endif
                </div>
            </td>
        </tr>
    </tbody>
</table>

<div class="section-bar">D. Rencana Tindak Lanjut Temuan</div>
<table class="grid">
    <thead>
        <tr>
            <th class="center" style="width: 4%;">No</th>
            <th style="width: 24%;">Kriteria/area dan temuan</th>
            <th style="width: 28%;">Tindakan perbaikan</th>
            <th style="width: 15%;">Penanggung jawab</th>
            <th class="center" style="width: 10%;">Target tgl</th>
            <th class="center" style="width: 11%;">Status</th>
            <th class="center" style="width: 8%;">Selesai</th>
        </tr>
    </thead>
    <tbody>
        @forelse($inspection->follow_ups ?? [] as $item)
            <tr>
                <td class="center">{{ $loop->iteration }}</td>
                <td>{{ $item['kriteria_area'] ?? '-' }}</td>
                <td>
                    <div>{{ $item['tindakan_perbaikan'] ?? '-' }}</div>
                    @if(!empty($followUpPhotoMap[$loop->index]))
                        <div class="photo-grid" style="margin-top: 4px;">
                            @foreach($followUpPhotoMap[$loop->index] as $img)
                                <img src="{{ $img['src'] }}" alt="{{ $img['name'] }}" style="max-height: 46px; max-width: 68px; object-fit: cover; border: 1px solid #cbd5e1; border-radius: 3px;">
                            @endforeach
                        </div>
                    @endif
                </td>
                <td>{{ $item['penanggung_jawab'] ?? '-' }}</td>
                <td class="center">{{ $item['target_tanggal'] ?? '-' }}</td>
                <td class="center">{{ $item['status'] ?? 'Belum ditindaklanjuti' }}</td>
                <td class="center">{{ $item['tanggal_selesai'] ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="center" style="color: #64748b;">Tidak ada catatan rencana tindak lanjut temuan.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="section-bar">E. Catatan dan Dokumentasi</div>
<table class="grid">
    <tbody>
        <tr>
            <th style="width: 28%;">Catatan pemeriksa/kendala</th>
            <td colspan="3">{{ $inspection->catatan_pemeriksa ?: '-' }}</td>
        </tr>
        <tr>
            <th>Dokumentasi foto terlampir</th>
            <td style="width: 22%;">{{ $inspection->dokumentasi_terlampir }}</td>
            <th style="width: 28%;">Temuan keselamatan segera dilaporkan</th>
            <td style="width: 22%;">{{ $inspection->temuan_keselamatan }}</td>
        </tr>
        @if(!empty($photoImages))
            <tr>
                <th>Lampiran Foto</th>
                <td colspan="3" class="photo-grid">
                    @foreach($photoImages as $img)
                        <img src="{{ $img['src'] }}" alt="{{ $img['name'] }}">
                    @endforeach
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="section-bar">F. Pernyataan dan Pengesahan</div>
<div style="font-style: italic; margin-bottom: 5px;">
    "Dengan ini hasil pemeriksaan dicatat sesuai kondisi nyata pada saat pemeriksaan."
</div>
<table class="grid">
    <thead>
        <tr>
            <th class="center" style="width: 33.3%;">Pemeriksa</th>
            <th class="center" style="width: 33.3%;">Koordinator/penanggung jawab area</th>
            <th class="center" style="width: 33.4%;">Mengetahui atasan (bila diperlukan)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="center">
                <div style="font-size: 8px; color: #475569;">Tanggal: {{ optional($inspection->ttd_pemeriksa_tanggal)->format('d/m/Y') ?: '-' }}</div>
                <div class="sig-box">
                    @if(!empty($inspection->ttd_pemeriksa_data))
                        <img src="{{ $inspection->ttd_pemeriksa_data }}" alt="TTD Pemeriksa">
                    @endif
                </div>
                <strong>{{ $inspection->ttd_pemeriksa_nama ?: $inspection->nama_pemeriksa }}</strong>
            </td>
            <td class="center">
                <div style="font-size: 8px; color: #475569;">Tanggal: {{ optional($inspection->ttd_koordinator_tanggal)->format('d/m/Y') ?: '-' }}</div>
                <div class="sig-box">
                    @if(!empty($inspection->ttd_koordinator_data))
                        <img src="{{ $inspection->ttd_koordinator_data }}" alt="TTD Koordinator">
                    @endif
                </div>
                <strong>{{ $inspection->nama_koordinator ?: '-' }}</strong>
            </td>
            <td class="center">
                <div style="font-size: 8px; color: #475569;">Tanggal: {{ optional($inspection->ttd_atasan_tanggal)->format('d/m/Y') ?: '-' }}</div>
                <div class="sig-box">
                    @if(!empty($inspection->ttd_atasan_data))
                        <img src="{{ $inspection->ttd_atasan_data }}" alt="TTD Atasan">
                    @endif
                </div>
                <strong>{{ $inspection->nama_atasan ?: '-' }}</strong>
            </td>
        </tr>
    </tbody>
</table>

<div class="reminder">
    <strong>G. Pengingat Tindak Lanjut:</strong>
    Pemeriksaan berkala dilakukan minimal 1x per triwulan. Bila ada skor 0 atau 1, temuan dicatat ke Rencana Tindak Lanjut dan dipantau hingga selesai; apabila ditemukan kondisi tidak aman, segera koordinasikan ke koordinator/unit pemeliharaan.
</div>
</body>
</html>
