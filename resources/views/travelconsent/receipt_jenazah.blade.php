<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Checklist Izin Angkut Jenazah &bull; {{ $inspection->registration_no }}</title>
    @include('partials.public_head')
    <style>
        *, ::before, ::after { box-sizing: border-box; border-width: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            margin: 0;
            padding: 32px 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card {
            background: #ffffff;
            max-width: 720px;
            width: 100%;
            border-radius: 24px;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
            padding: 36px;
        }
        .kop-wrap img {
            width: 100%;
            max-height: 150px;
            object-fit: contain;
            display: block;
            margin: 0 auto 18px auto;
        }
        .badge-reg {
            display: inline-block;
            font-family: 'JetBrains Mono', monospace;
            font-size: 14px;
            font-weight: 800;
            color: #005851;
            background: #e6f7f5;
            border: 1.5px solid #99dfd6;
            padding: 7px 16px;
            border-radius: 999px;
            margin: 8px 0 18px 0;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 18px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            font-size: 13px;
            margin-bottom: 18px;
        }
        @media (max-width: 600px) {
            .card { padding: 22px 18px; }
            .summary-grid { grid-template-columns: 1fr; }
        }
        .doc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 18px;
        }
        .doc-table th, .doc-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
        }
        .doc-table th {
            background: #f1f5f9;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 11px;
        }
        .btn-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-top: 22px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-primary {
            background: #005851;
            color: #ffffff;
        }
        .btn-primary:hover { background: #00443f; }
        .btn-secondary {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-secondary:hover { background: #e2e8f0; }
    </style>
</head>
<body>
    <div class="card">
        <div class="kop-wrap">
            <img src="{{ asset('storage/images/Kop_BKK_bandung.png') }}" alt="Kop BKK Kelas I Bandung" onerror="this.onerror=null;this.src='{{ asset('images/Kop_BKK_bandung.png') }}';">
        </div>

        <div style="text-align: center;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </div>
            <h1 style="font-size: 19px; font-weight: 800; margin: 0;">Checklist Izin Angkut Jenazah Berhasil Disimpan</h1>
            <p style="font-size: 12.5px; color: #64748b; margin: 4px 0 8px 0;">
                Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; {{ $inspection->jenis_muatan_label }}
            </p>
            <div class="badge-reg">{{ $inspection->registration_no }}</div>
        </div>

        <div class="summary-grid">
            <div>
                <div style="color: #64748b; font-size: 11px;">Nama Almarhum / Jenazah</div>
                <div style="font-weight: 700;">{{ $inspection->nama }} ({{ $inspection->jenis_kelamin }})</div>
            </div>
            <div>
                <div style="color: #64748b; font-size: 11px;">NIK / Kebangsaan</div>
                <div style="font-weight: 600;">{{ $inspection->nik ?: '-' }} &bull; {{ $inspection->kebangsaan }}</div>
            </div>
            <div>
                <div style="color: #64748b; font-size: 11px;">Rute Pengangkutan</div>
                <div style="font-weight: 700;">{{ $inspection->berangkat_dari }} &rarr; {{ $inspection->tujuan_ke }}</div>
            </div>
            <div>
                <div style="color: #64748b; font-size: 11px;">Sebab Kematian</div>
                <div style="font-weight: 700; color: {{ $inspection->sebab_kematian === 'penyakit_menular' ? '#be123c' : '#0f766e' }};">
                    {{ $inspection->sebab_kematian === 'penyakit_menular' ? 'Penyakit Menular' : 'Bukan Penyakit Menular' }}
                    @if($inspection->sebab_kematian_keterangan)
                        <span style="font-weight: 500; color: #475569;">({{ $inspection->sebab_kematian_keterangan }})</span>
                    @endif
                </div>
            </div>
            <div>
                <div style="color: #64748b; font-size: 11px;">Pemetian Jenazah Memenuhi Syarat</div>
                <div style="font-weight: 800; color: {{ $inspection->pemetian_memenuhi_syarat === 'ya' ? '#15803d' : '#be123c' }};">
                    {{ $inspection->pemetian_memenuhi_syarat === 'ya' ? 'YA (MEMENUHI SYARAT)' : 'TIDAK MEMENUHI SYARAT' }}
                </div>
            </div>
            <div>
                <div style="color: #64748b; font-size: 11px;">Petugas Pemeriksa &amp; Tanggal</div>
                <div style="font-weight: 700;">
                    {{ $inspection->petugas_pemeriksa_nama }} &bull;
                    {{ $inspection->tanggal_pemeriksaan ? $inspection->tanggal_pemeriksaan->format('d/m/Y') : '-' }}
                </div>
            </div>
        </div>

        @php $docs = is_array($inspection->kelengkapan_dokumen) ? $inspection->kelengkapan_dokumen : []; @endphp
        <table class="doc-table">
            <thead>
                <tr>
                    <th style="width: 36px; text-align: center;">No</th>
                    <th>Dokumen Persyaratan</th>
                    <th style="width: 105px; text-align: center;">Kelengkapan</th>
                    <th style="width: 120px; text-align: center;">Tanggal Dokumen</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach($documentItems as $key => $label)
                    @php
                        $d = $docs[$key] ?? [];
                        $isAda = ($d['status'] ?? 'tidak_ada') === 'ada';
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $no++ }}</td>
                        <td>{{ $label }}</td>
                        <td style="text-align: center; font-weight: 700; color: {{ $isAda ? '#15803d' : '#94a3b8' }};">
                            {{ $isAda ? 'ADA' : 'TIDAK ADA' }}
                        </td>
                        <td style="text-align: center; font-family: monospace;">
                            {{ !empty($d['tanggal_dokumen']) ? \Carbon\Carbon::parse($d['tanggal_dokumen'])->format('d/m/Y') : '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if(!empty($inspection->foto_dokumentasi) && is_array($inspection->foto_dokumentasi) && count($inspection->foto_dokumentasi) > 0)
        <div style="margin-bottom: 18px; text-align: left;">
            <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 10px;">
                Dokumentasi Foto Geotagging ({{ count($inspection->foto_dokumentasi) }} Foto)
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px;">
                @foreach($inspection->foto_dokumentasi as $foto)
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden;">
                    <div style="position: relative; width: 100%; height: 115px; background: #0f172a;">
                        <a href="{{ $foto['url'] ?? asset('storage/' . ($foto['path'] ?? '')) }}" target="_blank">
                            <img src="{{ $foto['url'] ?? asset('storage/' . ($foto['path'] ?? '')) }}" alt="Foto Dokumentasi" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        </a>
                        @if(!empty($foto['latitude']) && !empty($foto['longitude']))
                        <div style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(15, 23, 42, 0.85); color: #ffffff; font-family: monospace; font-size: 9px; padding: 3px 6px;">
                            📍 {{ number_format($foto['latitude'], 5) }}, {{ number_format($foto['longitude'], 5) }}
                        </div>
                        @endif
                    </div>
                    <div style="padding: 7px 9px; font-size: 11px; font-weight: 600; color: #166534; background: #f8fafc;">
                        {{ $foto['category'] ?? 'Dokumentasi Lapangan' }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="btn-row">
            <a href="{{ route('travelconsent.pdf_jenazah', $inspection->registration_no) }}" target="_blank" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Buka / Unduh PDF A4 Resmi</span>
            </a>
            <button type="button" onclick="copyPdfLink()" id="btnCopyLink" class="btn btn-secondary">
                <span>Salin Link PDF</span>
            </button>
            <a href="{{ route('travelconsent.public_jenazah') }}" class="btn btn-secondary">
                <span>+ Input Form Baru</span>
            </a>
            <a href="{{ route('travelconsent.home') }}" class="btn btn-secondary">
                <span>&larr; Portal Travel Consent</span>
            </a>
        </div>
    </div>

    <script>
        function copyPdfLink() {
            var url = @json(route('travelconsent.pdf_jenazah', $inspection->registration_no));
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url);
            }
            var btn = document.getElementById('btnCopyLink');
            if (btn) {
                btn.innerHTML = '<span>&#10003; Link Tersalin</span>';
                setTimeout(function() { btn.innerHTML = '<span>Salin Link PDF</span>'; }, 2200);
            }
        }
    </script>
</body>
</html>
