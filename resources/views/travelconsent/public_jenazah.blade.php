<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checklist Izin Angkut Jenazah &bull; BKK Kelas I Bandung</title>
    @include('partials.public_head')
    <style>
        *, ::before, ::after { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 24px 12px 48px 12px;
            line-height: 1.45;
        }
        .container {
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 20px 45px -18px rgba(15, 23, 42, 0.12);
            padding: 28px 30px 36px 30px;
        }
        @media (max-width: 640px) {
            body { padding: 12px 8px 32px 8px; }
            .container { padding: 18px 14px 26px 14px; border-radius: 16px; }
        }
        .kop-surat img {
            width: 100%;
            max-height: 180px;
            object-fit: contain;
            display: block;
            margin: 0 auto 14px auto;
        }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 16px;
        }
        .badge-verified {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
        }
        .doc-title {
            text-align: center;
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.01em;
            text-transform: uppercase;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            color: #005851;
            margin-top: 2px;
            margin-bottom: 20px;
            text-transform: uppercase;
        }
        .alert-error {
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 12.5px;
            margin-bottom: 18px;
        }
        .section-card {
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            background: #ffffff;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .section-header {
            background: #f8fafc;
            border-bottom: 1px solid #cbd5e1;
            padding: 11px 16px;
            font-size: 12.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .section-body {
            padding: 16px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 18px;
        }
        @media (max-width: 680px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
        .field-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }
        .field-input {
            width: 100%;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 13px;
            font-family: inherit;
            color: #0f172a;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .field-input:focus {
            border-color: #00a99d;
            box-shadow: 0 0 0 3px rgba(0, 169, 157, 0.14);
        }
        .pill-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .pill-option {
            flex: 1;
            min-width: 120px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 700;
            background: #f8fafc;
            transition: all 0.15s;
        }
        .pill-option:has(input:checked) {
            border-color: #005851;
            background: #e6f7f5;
            color: #005851;
        }
        .doc-table-wrap {
            overflow-x: auto;
        }
        .doc-table {
            width: 100%;
            min-width: 620px;
            border-collapse: collapse;
            font-size: 12.5px;
        }
        .doc-table th, .doc-table td {
            border: 1px solid #cbd5e1;
            padding: 10px 10px;
            vertical-align: middle;
        }
        .doc-table th {
            background: #f1f5f9;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            text-align: center;
            color: #1e293b;
        }
        .radio-lg {
            width: 18px;
            height: 18px;
            accent-color: #005851;
            cursor: pointer;
        }
        .pemetian-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        @media (max-width: 560px) {
            .pemetian-grid { grid-template-columns: 1fr; }
        }
        .pemetian-card {
            border: 2px solid #cbd5e1;
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            background: #f8fafc;
            transition: all 0.15s;
        }
        .pemetian-card.ya:has(input:checked) {
            border-color: #16a34a;
            background: #f0fdf4;
            color: #14532d;
        }
        .pemetian-card.tidak:has(input:checked) {
            border-color: #e11d48;
            background: #fff1f2;
            color: #881337;
        }
        .sig-canvas {
            width: 100%;
            max-width: 420px;
            height: 155px;
            border: 1.5px dashed #94a3b8;
            border-radius: 12px;
            background: #ffffff;
            touch-action: none;
            display: block;
            margin: 0 auto;
        }
        .btn-clear {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #475569;
            font-size: 11.5px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 8px;
        }
        .btn-submit {
            background: linear-gradient(135deg, #005851 0%, #00897b 100%);
            color: #ffffff;
            border: none;
            padding: 14px 32px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 24px -6px rgba(0, 88, 81, 0.45);
            transition: transform 0.15s, opacity 0.15s;
        }
        .btn-submit:hover { transform: translateY(-1px); }
        .btn-submit:disabled { opacity: 0.65; cursor: not-allowed; }
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }
        .photo-item {
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            overflow: hidden;
            background: #f8fafc;
            position: relative;
        }
        .photo-item img {
            width: 100%;
            height: 130px;
            object-fit: cover;
            display: block;
        }

        /* Geotagging & Photo Documentation Styles (Sama dengan form Travel Consent lainnya) */
        .geotag-section {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.05);
        }
        .geotag-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 14px;
            border-bottom: 1.5px solid #f1f5f9;
            margin-bottom: 18px;
        }
        .geotag-title {
            font-size: 14.5px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .geo-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
        }
        .geo-status-badge.active {
            background: #ecfdf5;
            color: #047857;
            border-color: #86efac;
        }
        .geo-pulse {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulse-green 1.8s infinite;
        }
        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .geo-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
        }
        @media (max-width: 768px) {
            .geo-info-grid { grid-template-columns: 1fr; }
        }
        .geo-info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 15px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .geo-coords-display {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12.5px;
            font-weight: 700;
            color: #0284c7;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 8px 12px;
            border-radius: 8px;
            margin: 8px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        .geo-map-container {
            height: 205px;
            border-radius: 12px;
            overflow: hidden;
            border: 1.5px solid #cbd5e1;
            position: relative;
            background: #e2e8f0;
        }
        .upload-buttons-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .btn-camera-action {
            flex: 1;
            min-width: 170px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            border: none;
            padding: 11px 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
            transition: all 0.2s;
        }
        .btn-camera-action:hover {
            background: linear-gradient(135deg, #0369a1 0%, #075985 100%);
            transform: translateY(-1px);
        }
        .btn-gallery-action {
            flex: 1;
            min-width: 170px;
            background: #ffffff;
            color: #1e293b;
            border: 1.5px solid #cbd5e1;
            padding: 11px 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-gallery-action:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        .btn-gps-refresh {
            background: #ecfdf5;
            color: #047857;
            border: 1.5px solid #a7f3d0;
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-gps-refresh:hover { background: #d1fae5; }
        .photo-dropzone {
            border: 2px dashed #94a3b8;
            border-radius: 14px;
            padding: 22px 16px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.2s;
            cursor: pointer;
        }
        .photo-dropzone:hover, .photo-dropzone.dragover {
            border-color: #0284c7;
            background: #f0f9ff;
        }
        .photo-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 14px;
            margin-top: 16px;
        }
        .photo-card-item {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.04);
            position: relative;
            display: flex;
            flex-direction: column;
            transition: all 0.2s;
        }
        .photo-preview-wrap {
            position: relative;
            width: 100%;
            height: 175px;
            background: #0f172a;
            overflow: hidden;
        }
        .photo-preview-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .geotag-stamp-badge {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.96) 0%, rgba(15, 23, 42, 0.82) 85%, transparent 100%);
            padding: 8px 10px 5px 10px;
            color: #ffffff;
            font-family: 'JetBrains Mono', monospace;
            font-size: 9.5px;
            line-height: 1.35;
            pointer-events: none;
        }
        .photo-details-body {
            padding: 11px;
            display: flex;
            flex-direction: column;
            gap: 7px;
            flex-grow: 1;
            background: #ffffff;
        }
        .photo-category-input {
            width: 100%;
            font-size: 11.5px;
            padding: 6px 8px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-weight: 600;
        }
        .btn-delete-card {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(225, 29, 72, 0.9);
            color: #ffffff;
            border: none;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            font-size: 13px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            z-index: 10;
        }
        .camera-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.88);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .camera-modal-card {
            background: #0f172a;
            border: 1.5px solid #334155;
            border-radius: 20px;
            width: 100%;
            max-width: 620px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
        }
        .camera-modal-header {
            padding: 14px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
            border-bottom: 1px solid #1e293b;
        }
        .camera-viewfinder-wrapper {
            position: relative;
            background: #000000;
            width: 100%;
            height: 360px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .camera-viewfinder-wrapper video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .camera-live-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.4) 70%, transparent 100%);
            padding: 10px 14px 8px 14px;
            color: #ffffff;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            line-height: 1.4;
            pointer-events: none;
        }
        .camera-controls-bar {
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #0f172a;
            gap: 12px;
        }
        .btn-shutter {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #ffffff;
            border: 4.5px solid #0284c7;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 24px rgba(2, 132, 199, 0.65);
        }
        .btn-cam-switch, .btn-cam-close {
            background: #1e293b;
            color: #ffffff;
            border: 1px solid #334155;
            padding: 10px 15px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<div class="container">
    <div class="kop-surat">
        <img src="{{ asset('storage/images/Kop_BKK_bandung.png') }}" alt="Kop Surat BKK Kelas I Bandung" onerror="this.onerror=null;this.src='{{ asset('images/Kop_BKK_bandung.png') }}';">
    </div>

    <div class="top-bar">
        <span class="badge-verified">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            Pengawasan Kekarantinaan Pengangkutan Jenazah
        </span>
        <a href="{{ route('travelconsent.home') }}" style="font-size: 11.5px; font-weight: 700; color: #334155; text-decoration: none; padding: 5px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #ffffff;">
            &larr; Portal Travel Consent
        </a>
    </div>

    <div class="doc-title">CHECKLIST DOKUMEN PERSYARATAN</div>
    <div class="doc-subtitle">IZIN ANGKUT JENAZAH / ABU JENAZAH / KERANGKA JENAZAH</div>

    @if ($errors->any())
        <div class="alert-error">
            <strong>Mohon periksa kembali isian formulir:</strong>
            <ul style="margin: 6px 0 0 18px; padding: 0;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('travelconsent.submit_jenazah') }}" method="POST" id="jenazahForm" enctype="multipart/form-data">
        @csrf

        <!-- KATEGORI MUATAN & POS WILKER -->
        <div class="section-card">
            <div class="section-header">
                <span>Kategori Pengangkutan &amp; Pos Pemeriksaan</span>
                <span style="font-size: 11px; font-weight: 600; color: #64748b;">BKK Kelas I Bandung</span>
            </div>
            <div class="section-body grid-2">
                <div>
                    <label class="field-label">Jenis Pengangkutan <span style="color:#e11d48">*</span></label>
                    <div class="pill-group">
                        @foreach($jenisMuatanLabels as $jmKey => $jmLabel)
                            <label class="pill-option">
                                <input type="radio" name="jenis_muatan" value="{{ $jmKey }}" class="radio-lg" {{ old('jenis_muatan', 'jenazah') === $jmKey ? 'checked' : '' }} required>
                                <span>{{ $jmLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="field-label" for="wilker_select">Pos Bandara / Pelabuhan / Wilayah Kerja</label>
                    <select name="wilker" id="wilker_select" class="field-input" onchange="onWilkerChange(this)">
                        @foreach($offices as $office)
                            @php
                                $oNama = is_array($office) ? $office['nama'] : $office->nama;
                                $oAlamat = is_array($office) ? ($office['alamat'] ?? '') : ($office->alamat ?? '');
                                $oLat = is_array($office) ? ($office['latitude'] ?? $office['lat'] ?? '') : ($office->latitude ?? '');
                                $oLng = is_array($office) ? ($office['longitude'] ?? $office['lng'] ?? '') : ($office->longitude ?? '');
                            @endphp
                            <option value="{{ $oNama }}" data-alamat="{{ $oAlamat }}" data-lat="{{ $oLat }}" data-lng="{{ $oLng }}" {{ old('wilker', 'POS Bandara Husen Sastranegara') === $oNama ? 'selected' : '' }}>
                                {{ $oNama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- 1. DATA UMUM JENAZAH / ABU JENAZAH / KERANGKA JENAZAH -->
        <div class="section-card">
            <div class="section-header">
                <span>1. Data Umum Jenazah / Abu Jenazah / Kerangka Jenazah</span>
            </div>
            <div class="section-body grid-2">
                <div>
                    <label class="field-label">Nama Lengkap <span style="color:#e11d48">*</span></label>
                    <input type="text" name="nama" class="field-input" placeholder="Nama lengkap sesuai identitas / surat kematian" required value="{{ old('nama') }}">
                </div>
                <div>
                    <label class="field-label">Kebangsaan <span style="color:#e11d48">*</span></label>
                    <input type="text" name="kebangsaan" class="field-input" placeholder="Contoh: Indonesia" required value="{{ old('kebangsaan', 'Indonesia') }}">
                </div>

                <div>
                    <label class="field-label">NIK / Nomor Identitas (Paspor)</label>
                    <input type="text" name="nik" class="field-input" placeholder="16 digit NIK atau No. Paspor" value="{{ old('nik') }}">
                </div>
                <div>
                    <label class="field-label">Alamat Terakhir</label>
                    <input type="text" name="alamat_terakhir" class="field-input" placeholder="Alamat domisili terakhir almarhum/ah" value="{{ old('alamat_terakhir') }}">
                </div>

                <div>
                    <label class="field-label">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" class="field-input" value="{{ old('tanggal_lahir') }}">
                </div>
                <div>
                    <label class="field-label">Tempat Meninggal</label>
                    <input type="text" name="tempat_meninggal" class="field-input" placeholder="Contoh: RSUP Dr. Hasan Sadikin Bandung" value="{{ old('tempat_meninggal') }}">
                </div>

                <div>
                    <label class="field-label">Jenis Kelamin <span style="color:#e11d48">*</span></label>
                    <div class="pill-group">
                        <label class="pill-option">
                            <input type="radio" name="jenis_kelamin" value="L" class="radio-lg" {{ old('jenis_kelamin', 'L') === 'L' ? 'checked' : '' }} required>
                            <span>Laki-laki (L)</span>
                        </label>
                        <label class="pill-option">
                            <input type="radio" name="jenis_kelamin" value="P" class="radio-lg" {{ old('jenis_kelamin') === 'P' ? 'checked' : '' }}>
                            <span>Perempuan (P)</span>
                        </label>
                    </div>
                </div>
                <div>
                    <label class="field-label">Berangkat Dari <span style="color:#e11d48">*</span></label>
                    <input type="text" name="berangkat_dari" id="input_berangkat_dari" class="field-input" placeholder="Contoh: Bandung, Husein Sastranegara" required value="{{ old('berangkat_dari', 'Bandung, Husein Sastranegara') }}">
                </div>

                <div>
                    <label class="field-label">Sebab Kematian <span style="color:#e11d48">*</span></label>
                    <div class="pill-group" style="margin-bottom: 8px;">
                        <label class="pill-option">
                            <input type="radio" name="sebab_kematian" value="bukan_penyakit_menular" class="radio-lg" {{ old('sebab_kematian', 'bukan_penyakit_menular') === 'bukan_penyakit_menular' ? 'checked' : '' }} required>
                            <span>Bukan Penyakit Menular</span>
                        </label>
                        <label class="pill-option">
                            <input type="radio" name="sebab_kematian" value="penyakit_menular" class="radio-lg" {{ old('sebab_kematian') === 'penyakit_menular' ? 'checked' : '' }}>
                            <span>Penyakit Menular</span>
                        </label>
                    </div>
                    <input type="text" name="sebab_kematian_keterangan" class="field-input" placeholder="Ket : Diagnosis / keterangan penyebab kematian (opsional)" value="{{ old('sebab_kematian_keterangan') }}">
                </div>
                <div>
                    <label class="field-label">Tujuan Ke <span style="color:#e11d48">*</span></label>
                    <input type="text" name="tujuan_ke" class="field-input" placeholder="Contoh: Medan, Kualanamu" required value="{{ old('tujuan_ke') }}">
                </div>
            </div>
        </div>

        <!-- 2. KELENGKAPAN DOKUMEN -->
        <div class="section-card">
            <div class="section-header">
                <span>2. Kelengkapan Dokumen Persyaratan</span>
                <span style="font-size: 11px; font-weight: 600; color: #64748b;">Pilih Ada / Tidak Ada &amp; Tanggal</span>
            </div>
            <div class="section-body" style="padding: 0;">
                <div class="doc-table-wrap">
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th width="7%">NO</th>
                                <th width="46%" style="text-align: left;">DOKUMEN</th>
                                <th width="12%">ADA</th>
                                <th width="13%">TIDAK ADA</th>
                                <th width="22%">TANGGAL DOKUMEN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $idx = 1;
                                $defaultAdaKeys = ['surat_kematian_rs', 'surat_formalin'];
                            @endphp
                            @foreach($documentItems as $docKey => $docLabel)
                                @php
                                    $defaultStatus = in_array($docKey, $defaultAdaKeys, true) ? 'ada' : 'tidak_ada';
                                    $curStatus = old("kelengkapan_dokumen.{$docKey}.status", $defaultStatus);
                                    $curDate = old("kelengkapan_dokumen.{$docKey}.tanggal_dokumen");
                                @endphp
                                <tr>
                                    <td align="center" style="font-weight: 700;">{{ $idx++ }}</td>
                                    <td style="font-weight: 600; color: #1e293b;">{{ $docLabel }}</td>
                                    <td align="center" style="background: #f0fdf4;">
                                        <input
                                            type="radio"
                                            class="radio-lg doc-status-radio"
                                            data-target="date_{{ $docKey }}"
                                            name="kelengkapan_dokumen[{{ $docKey }}][status]"
                                            value="ada"
                                            {{ $curStatus === 'ada' ? 'checked' : '' }}
                                            required
                                        >
                                    </td>
                                    <td align="center" style="background: #fff1f2;">
                                        <input
                                            type="radio"
                                            class="radio-lg doc-status-radio"
                                            data-target="date_{{ $docKey }}"
                                            name="kelengkapan_dokumen[{{ $docKey }}][status]"
                                            value="tidak_ada"
                                            {{ $curStatus === 'tidak_ada' ? 'checked' : '' }}
                                        >
                                    </td>
                                    <td>
                                        <input
                                            type="date"
                                            id="date_{{ $docKey }}"
                                            data-radio-ada="kelengkapan_dokumen[{{ $docKey }}][status]"
                                            name="kelengkapan_dokumen[{{ $docKey }}][tanggal_dokumen]"
                                            class="field-input doc-date-input"
                                            style="padding: 6px 9px; font-size: 12px;"
                                            value="{{ $curDate }}"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. PEMETIAN JENAZAH -->
        <div class="section-card">
            <div class="section-header">
                <span>3. Pemetian Jenazah</span>
                <span style="font-size: 11px; font-weight: 600; color: #64748b;">Pemeriksaan Fisik Peti / Wadah</span>
            </div>
            <div class="section-body">
                <label class="field-label" style="margin-bottom: 8px;">Apakah Peti Jenazah / Wadah Abu / Kerangka Memenuhi Syarat Kesehatan? <span style="color:#e11d48">*</span></label>
                <div class="pemetian-grid">
                    <label class="pemetian-card ya">
                        <input type="radio" name="pemetian_memenuhi_syarat" value="ya" class="radio-lg" {{ old('pemetian_memenuhi_syarat', 'ya') === 'ya' ? 'checked' : '' }} required>
                        <div>
                            <div style="font-weight: 800; font-size: 14px;">YA — Memenuhi Syarat</div>
                            <div style="font-size: 11.5px; opacity: 0.85;">Peti tertutup rapat / kedap sesuai standar pengangkutan</div>
                        </div>
                    </label>
                    <label class="pemetian-card tidak">
                        <input type="radio" name="pemetian_memenuhi_syarat" value="tidak" class="radio-lg" {{ old('pemetian_memenuhi_syarat') === 'tidak' ? 'checked' : '' }}>
                        <div>
                            <div style="font-weight: 800; font-size: 14px;">TIDAK — Belum Memenuhi Syarat</div>
                            <div style="font-size: 11.5px; opacity: 0.85;">Perlu perbaikan penyegelan / pemetian ulang</div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- 4. DOKUMENTASI FOTO & GEOTAGGING GPS -->
        <div class="geotag-section" id="geotagSection">
            <div class="geotag-header">
                <div>
                    <div class="geotag-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                        <span>Dokumentasi Foto Lapangan &amp; Geotagging GPS</span>
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                        Bukti foto pemeriksaan peti jenazah &amp; dokumen persyaratan. Koordinat GPS &amp; alamat terekam otomatis.
                    </div>
                </div>

                <div class="geo-status-badge" id="geoStatusBadge">
                    <span class="geo-pulse" id="geoPulseDot"></span>
                    <span id="geoStatusText">Mendeteksi Lokasi GPS...</span>
                </div>
            </div>

            <!-- Sensor GPS & Interactive Location Overview -->
            <div class="geo-info-grid">
                <div class="geo-info-box">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-weight: 700; font-size: 12.5px; color: #1e293b;">Koordinat Geotagging (WGS84)</span>
                            <button type="button" class="btn-gps-refresh" id="btnRefreshGps" title="Klik untuk refresh lokasi perangkat">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>
                                <span>Perbarui GPS</span>
                            </button>
                        </div>

                        <div class="geo-coords-display" id="geoCoordsDisplay">
                            <span>Lat: <strong id="lblLatitude">-6.903890</strong> &bull; Lng: <strong id="lblLongitude">107.618610</strong></span>
                            <span style="font-size: 11px; color: #0369a1; background: #e0f2fe; padding: 2px 6px; border-radius: 4px;" id="lblAccuracy">Akurasi: &plusmn; 10m</span>
                        </div>

                        <div id="displayFullAddress" style="font-size: 11px; color: #475569; margin: 4px 0 8px 0; background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 6px 10px; display: flex; align-items: flex-start; gap: 6px;">
                            <span style="font-size: 13px; line-height: 1;">🏠</span>
                            <span id="lblFullAddress" style="word-break: break-word; line-height: 1.3;">Memuat alamat lengkap lokasi...</span>
                        </div>

                        <div style="margin-top: 8px;">
                            <label class="field-label" style="font-size: 11.5px; margin-bottom: 4px;">Keterangan / Lokasi Bandara / Wilker:</label>
                            <input type="text" name="lokasi_geotag" id="input_lokasi_geotag" class="field-input" style="font-size: 12px; padding: 7px 10px;" placeholder="Lokasi kargo / bandara / wilker pemeriksaan" value="{{ old('lokasi_geotag', 'POS Bandara Husen Sastranegara, Jl. Pajajaran Dalam, Husen Sastranegara, Kec. Cicendo, Kota Bandung, Jawa Barat 40174') }}">
                        </div>
                    </div>

                    <div style="margin-top: 10px; font-size: 11px; color: #64748b; display: flex; align-items: center; gap: 4px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Setiap foto yang diunggah akan otomatis tersemat stempel geotagging koordinat ini.</span>
                    </div>
                </div>

                <!-- Interactive Leaflet Mini-Map -->
                <div class="geo-map-container" id="geoMiniMap"></div>
            </div>

            <input type="hidden" name="latitude" id="input_latitude" value="{{ old('latitude', '-6.903890') }}">
            <input type="hidden" name="longitude" id="input_longitude" value="{{ old('longitude', '107.618610') }}">

            <input type="file" name="foto_dokumentasi[]" id="realPhotoInput" multiple accept="image/*" style="display: none;">
            <input type="file" id="cameraInput" accept="image/*" capture="environment" style="display: none;">
            <input type="file" id="galleryInput" accept="image/*" multiple style="display: none;">

            <!-- Upload Action Toolbar -->
            <div class="upload-buttons-bar">
                <button type="button" class="btn-camera-action" id="btnTriggerCamera">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span>Ambil Foto via Kamera (Live)</span>
                </button>

                <button type="button" class="btn-gallery-action" id="btnTriggerGallery">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span>Pilih Berkas Foto (Galeri)</span>
                </button>
            </div>

            <!-- Drag & Drop Zone -->
            <div class="photo-dropzone" id="photoDropzone">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto 8px auto; display: block;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <div style="font-weight: 700; color: #1e293b; font-size: 13px;">Seret &amp; letakkan foto dokumentasi di sini</div>
                <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Mendukung format JPG, PNG, WEBP (Maksimal 12MB per berkas foto).</div>
            </div>

            <!-- Stamped Photos Gallery Grid -->
            <div class="photo-gallery-grid" id="photoGalleryGrid"></div>

            <div id="emptyPhotoNotice" style="text-align: center; padding: 22px 15px; color: #94a3b8; font-size: 12px; background: #fafafa; border: 1px dashed #e2e8f0; border-radius: 12px; margin-top: 14px;">
                Belum ada foto dokumentasi yang dilampirkan. Klik tombol <strong>Ambil Foto via Kamera (Live)</strong> atau <strong>Pilih Berkas Foto (Galeri)</strong> di atas untuk menambahkan bukti pemeriksaan peti/dokumen.
            </div>
        </div>

        <!-- 5. TANGGAL & TANDA TANGAN PETUGAS PEMERIKSA -->
        <div class="section-card">
            <div class="section-header">
                <span>5. Pengesahan Petugas Pemeriksa BKK</span>
            </div>
            <div class="section-body">
                <div class="grid-2" style="margin-bottom: 18px;">
                    <div>
                        <label class="field-label">Kota Pemeriksaan <span style="color:#e11d48">*</span></label>
                        <input type="text" name="kota_pemeriksaan" class="field-input" required value="{{ old('kota_pemeriksaan', 'Bandung') }}">
                    </div>
                    <div>
                        <label class="field-label">Tanggal Pemeriksaan <span style="color:#e11d48">*</span></label>
                        <input type="date" name="tanggal_pemeriksaan" class="field-input" required value="{{ old('tanggal_pemeriksaan', $today) }}">
                    </div>
                    <div>
                        <label class="field-label">Nama Petugas Pemeriksa <span style="color:#e11d48">*</span></label>
                        <input type="text" name="petugas_pemeriksa_nama" class="field-input" placeholder="Nama lengkap & gelar petugas pemeriksa" required value="{{ old('petugas_pemeriksa_nama') }}">
                    </div>
                    <div>
                        <label class="field-label">NIP Petugas Pemeriksa (Opsional)</label>
                        <input type="text" name="petugas_pemeriksa_nip" class="field-input" placeholder="Contoh: 198801012014021001" value="{{ old('petugas_pemeriksa_nip') }}">
                    </div>
                </div>

                <div style="text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px;">
                    <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">Tanda Tangan Digital Petugas Pemeriksa</div>
                    <div style="font-size: 11.5px; color: #64748b; margin-bottom: 10px;">Goreskan tanda tangan pada kotak di bawah ini</div>
                    <canvas id="pad_petugas" class="sig-canvas"></canvas>
                    <button type="button" class="btn-clear" id="btnClearSig">Bersihkan Tanda Tangan</button>
                    <input type="hidden" name="petugas_pemeriksa_ttd" id="input_petugas_ttd" value="{{ old('petugas_pemeriksa_ttd') }}">
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 26px;">
            <button type="submit" class="btn-submit" id="btnSubmit">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Simpan &amp; Terbitkan Checklist PDF Resmi</span>
            </button>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 10px;">
                Nomor registrasi resmi dan dokumen cetak A4 ber-Kop BKK Kelas I Bandung akan langsung diterbitkan.
            </div>
        </div>
    </form>
</div>

<!-- Live Camera WebRTC Viewfinder Modal -->
<div class="camera-modal-overlay" id="liveCameraModal">
    <div class="camera-modal-card">
        <div class="camera-modal-header">
            <div style="font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2.5"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                <span>Kamera Live Pemeriksaan &bull; Geotagging GPS</span>
            </div>
            <button type="button" class="btn-clear" onclick="closeLiveCamera()" style="margin: 0; background: #334155; color: white; border: none; padding: 5px 12px; border-radius: 8px; cursor: pointer;">&times; Tutup</button>
        </div>

        <div class="camera-viewfinder-wrapper">
            <video id="cameraVideo" autoplay playsinline muted></video>
            <div class="camera-live-overlay">
                <div>🕊️ BKK BANDUNG &bull; IZIN ANGKUT JENAZAH</div>
                <div id="camLiveCoords">📍 Koordinat: -6.903890, 107.618610</div>
                <div id="camLiveTime">🕒 Memuat waktu...</div>
                <div id="camLiveAddress" style="font-size: 9.5px; color: #e2e8f0; margin-top: 2px; line-height: 1.25; opacity: 0.95; word-break: break-word;">
                    🏠 <span id="camLiveAddressText">Memuat alamat lengkap...</span>
                </div>
            </div>
        </div>

        <div class="camera-controls-bar">
            <button type="button" class="btn-cam-switch" id="btnSwitchCamera" title="Ganti Kamera Depan / Belakang">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                <span>Putar Kamera</span>
            </button>

            <button type="button" class="btn-shutter" id="btnShutter" title="Jepret Foto Sekarang">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3" fill="#0284c7"/></svg>
            </button>

            <button type="button" class="btn-cam-close" onclick="closeLiveCamera()">
                <span>Selesai</span>
            </button>
        </div>
    </div>
</div>
<canvas id="cameraCanvas" style="display:none;"></canvas>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // 1. Signature Pad initialization
    var sigCanvas = document.getElementById('pad_petugas');
    var sigPad = null;

    function resizeSigCanvas() {
        if (!sigCanvas) return;
        var ratio = Math.max(window.devicePixelRatio || 1, 1);
        sigCanvas.width = sigCanvas.offsetWidth * ratio;
        sigCanvas.height = sigCanvas.offsetHeight * ratio;
        sigCanvas.getContext('2d').scale(ratio, ratio);
        if (sigPad) sigPad.clear();
    }

    if (sigCanvas && typeof SignaturePad !== 'undefined') {
        sigPad = new SignaturePad(sigCanvas, {
            backgroundColor: 'rgb(255, 255, 255)',
            penColor: 'rgb(15, 23, 42)'
        });
        resizeSigCanvas();
        window.addEventListener('resize', function() {
            if (sigPad && sigPad.isEmpty()) resizeSigCanvas();
        });
    }

    document.getElementById('btnClearSig').addEventListener('click', function() {
        if (sigPad) sigPad.clear();
        document.getElementById('input_petugas_ttd').value = '';
    });

    // 2. Document Date <-> Status smart sync
    document.querySelectorAll('.doc-date-input').forEach(function(dateInput) {
        dateInput.addEventListener('change', function() {
            if (this.value) {
                var radioName = this.getAttribute('data-radio-ada');
                var adaRadio = document.querySelector('input[name="' + radioName + '"][value="ada"]');
                if (adaRadio) adaRadio.checked = true;
            }
        });
    });

    // 3. GPS Geolocation, Reverse Geocode & Interactive Leaflet Mini-Map
    var currentLatitude = parseFloat(document.getElementById('input_latitude').value) || -6.903890;
    var currentLongitude = parseFloat(document.getElementById('input_longitude').value) || 107.618610;
    var currentAccuracy = 10;
    var currentFullAddress = document.getElementById('input_lokasi_geotag')?.value || 'POS Bandara Husen Sastranegara, Kota Bandung';
    var mapInstance = null;
    var markerInstance = null;
    var reverseGeocodeCache = {};
    var reverseGeocodeTimeout = null;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function applyFullAddress(addr) {
        if (!addr) return;
        currentFullAddress = addr;

        var camLiveAddrText = document.getElementById('camLiveAddressText');
        if (camLiveAddrText) camLiveAddrText.textContent = addr;

        var lblFullAddr = document.getElementById('lblFullAddress');
        if (lblFullAddr) lblFullAddr.textContent = addr;

        var inputLokasi = document.getElementById('input_lokasi_geotag');
        if (inputLokasi && (!inputLokasi.dataset.userEdited || inputLokasi.value.trim() === '')) {
            inputLokasi.value = addr.length > 250 ? addr.substring(0, 247) + '...' : addr;
        }

        if (markerInstance) {
            markerInstance.bindPopup('<b>Lokasi Pemeriksaan Jenazah</b><br><span style="font-size: 11px; color: #475569;">' + escapeHtml(addr) + '</span>');
        }
    }

    function fetchReverseGeocode(lat, lng) {
        var key = lat.toFixed(4) + ',' + lng.toFixed(4);
        if (reverseGeocodeCache[key]) {
            applyFullAddress(reverseGeocodeCache[key]);
            return;
        }

        if (reverseGeocodeTimeout) clearTimeout(reverseGeocodeTimeout);
        reverseGeocodeTimeout = setTimeout(function() {
            var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + lat + '&lon=' + lng + '&zoom=18&addressdetails=1';
            fetch(url, { headers: { 'Accept-Language': 'id,en;q=0.8' } })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data && data.display_name) {
                        reverseGeocodeCache[key] = data.display_name;
                        applyFullAddress(data.display_name);
                    }
                })
                .catch(function() {});
        }, 500);
    }

    function initMiniMap(lat, lng) {
        var mapContainer = document.getElementById('geoMiniMap');
        if (!mapContainer || typeof L === 'undefined') return;

        try {
            if (!mapInstance) {
                mapInstance = L.map('geoMiniMap', { zoomControl: false, attributionControl: false }).setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(mapInstance);
                markerInstance = L.marker([lat, lng]).addTo(mapInstance);
                markerInstance.bindPopup('<b>Lokasi Pemeriksaan Jenazah</b><br><span style="font-size: 11px; color: #475569;">' + escapeHtml(currentFullAddress) + '</span>').openPopup();
                L.control.zoom({ position: 'bottomright' }).addTo(mapInstance);
            } else {
                mapInstance.setView([lat, lng], 15);
                if (markerInstance) {
                    markerInstance.setLatLng([lat, lng]);
                    markerInstance.bindPopup('<b>Lokasi Pemeriksaan Jenazah</b><br><span style="font-size: 11px; color: #475569;">' + escapeHtml(currentFullAddress) + '</span>');
                }
            }
        } catch (err) {}
    }

    function updateGpsUI(lat, lng, acc, skipReverseGeocode) {
        currentLatitude = parseFloat(lat);
        currentLongitude = parseFloat(lng);
        if (acc) currentAccuracy = Math.round(acc);

        document.getElementById('input_latitude').value = currentLatitude.toFixed(7);
        document.getElementById('input_longitude').value = currentLongitude.toFixed(7);
        document.getElementById('lblLatitude').textContent = currentLatitude.toFixed(6);
        document.getElementById('lblLongitude').textContent = currentLongitude.toFixed(6);
        document.getElementById('lblAccuracy').textContent = 'Akurasi: ± ' + currentAccuracy + 'm';

        var camCoords = document.getElementById('camLiveCoords');
        if (camCoords) {
            camCoords.textContent = '📍 Lat: ' + currentLatitude.toFixed(6) + ', Lng: ' + currentLongitude.toFixed(6) + ' (±' + currentAccuracy + 'm)';
        }

        var badge = document.getElementById('geoStatusBadge');
        var badgeText = document.getElementById('geoStatusText');
        var dot = document.getElementById('geoPulseDot');

        if (badge && badgeText) {
            badge.classList.add('active');
            badgeText.textContent = 'GPS Aktif • Terkunci (±' + currentAccuracy + 'm)';
            if (dot) dot.style.display = 'inline-block';
        }

        initMiniMap(currentLatitude, currentLongitude);
        if (!skipReverseGeocode) {
            fetchReverseGeocode(currentLatitude, currentLongitude);
        }
    }

    function detectGeolocation(showNotice) {
        var badgeText = document.getElementById('geoStatusText');
        if (badgeText) badgeText.textContent = 'Mencari sinyal GPS satelit...';

        if ('geolocation' in navigator) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    updateGpsUI(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
                },
                function() {
                    var badge = document.getElementById('geoStatusBadge');
                    var badgeTextEl = document.getElementById('geoStatusText');
                    if (badge && badgeTextEl) {
                        badge.classList.remove('active');
                        badgeTextEl.textContent = 'GPS Manual / Preset Pos BKK';
                    }
                    updateGpsUI(currentLatitude, currentLongitude, 25);
                    if (showNotice) {
                        alert('Izin akses lokasi perangkat belum aktif atau sinyal GPS lemah. Koordinat default pos BKK digunakan.');
                    }
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        } else {
            updateGpsUI(currentLatitude, currentLongitude, 50);
        }
    }

    function onWilkerChange(selectEl) {
        if (!selectEl) return;
        var opt = selectEl.options[selectEl.selectedIndex];
        if (!opt || !opt.value) return;

        var alamat = opt.getAttribute('data-alamat') || '';
        var lat = parseFloat(opt.getAttribute('data-lat'));
        var lng = parseFloat(opt.getAttribute('data-lng'));
        var full = alamat ? (opt.value + ', ' + alamat) : opt.value;

        var inputLokasi = document.getElementById('input_lokasi_geotag');
        if (inputLokasi) {
            inputLokasi.value = full.length > 250 ? full.substring(0, 247) + '...' : full;
            delete inputLokasi.dataset.userEdited;
        }
        applyFullAddress(full);

        if (!isNaN(lat) && !isNaN(lng)) {
            updateGpsUI(lat, lng, 5, true);
        }
    }

    var inputLokasiEl = document.getElementById('input_lokasi_geotag');
    if (inputLokasiEl) {
        inputLokasiEl.addEventListener('input', function() {
            this.dataset.userEdited = 'true';
            currentFullAddress = this.value;
            var camLiveAddrText = document.getElementById('camLiveAddressText');
            if (camLiveAddrText) camLiveAddrText.textContent = this.value || 'Pos BKK Bandung';
            var lblFullAddr = document.getElementById('lblFullAddress');
            if (lblFullAddr) lblFullAddr.textContent = this.value || '-';
        });
    }

    document.getElementById('btnRefreshGps').addEventListener('click', function() {
        detectGeolocation(true);
    });

    // 4. EXIF GPS Parser (Client-Side JPEG)
    function extractExifGps(buffer) {
        try {
            var dv = new DataView(buffer);
            if (dv.getUint16(0, false) !== 0xFFD8) return null;
            var length = dv.byteLength;
            var offset = 2;

            while (offset < length) {
                var marker = dv.getUint16(offset, false);
                offset += 2;
                if (marker === 0xFFE1) {
                    offset += 2;
                    if (dv.getUint32(offset, false) !== 0x45786966) return null;
                    var tiffStart = offset + 6;
                    var littleEndian = dv.getUint16(tiffStart, false) === 0x4949;
                    var firstIfdOffset = dv.getUint32(tiffStart + 4, littleEndian);
                    var ifdStart = tiffStart + firstIfdOffset;
                    var numEntries = dv.getUint16(ifdStart, littleEndian);
                    var gpsOffset = null;

                    for (var i = 0; i < numEntries; i++) {
                        var entryOffset = ifdStart + 2 + (i * 12);
                        if (dv.getUint16(entryOffset, littleEndian) === 0x8825) {
                            gpsOffset = dv.getUint32(entryOffset + 8, littleEndian);
                            break;
                        }
                    }
                    if (!gpsOffset) return null;

                    var gpsIfdStart = tiffStart + gpsOffset;
                    var numGpsEntries = dv.getUint16(gpsIfdStart, littleEndian);
                    var latRef = null, lngRef = null, latVal = null, lngVal = null;
                    var readRational = function(valOffset) {
                        var num = dv.getUint32(tiffStart + valOffset, littleEndian);
                        var den = dv.getUint32(tiffStart + valOffset + 4, littleEndian);
                        return den !== 0 ? num / den : 0;
                    };

                    for (var j = 0; j < numGpsEntries; j++) {
                        var gEntry = gpsIfdStart + 2 + (j * 12);
                        var gTag = dv.getUint16(gEntry, littleEndian);
                        var gOffset = dv.getUint32(gEntry + 8, littleEndian);
                        if (gTag === 1) latRef = String.fromCharCode(dv.getUint8(gEntry + 8));
                        if (gTag === 2) latVal = readRational(gOffset) + (readRational(gOffset + 8) / 60) + (readRational(gOffset + 16) / 3600);
                        if (gTag === 3) lngRef = String.fromCharCode(dv.getUint8(gEntry + 8));
                        if (gTag === 4) lngVal = readRational(gOffset) + (readRational(gOffset + 8) / 60) + (readRational(gOffset + 16) / 3600);
                    }
                    if (latVal !== null && lngVal !== null && latRef && lngRef) {
                        if (latRef.toUpperCase() === 'S') latVal = -latVal;
                        if (lngRef.toUpperCase() === 'W') lngVal = -lngVal;
                        return { latitude: latVal, longitude: lngVal };
                    }
                    return null;
                } else if ((marker & 0xFF00) === 0xFF00) {
                    offset += dv.getUint16(offset, false);
                } else {
                    break;
                }
            }
        } catch (ex) {}
        return null;
    }

    // 5. WebRTC Live Camera Controller
    var cameraStream = null;
    var currentFacingMode = 'environment';
    var liveClockInterval = null;

    function openLiveCamera() {
        var modal = document.getElementById('liveCameraModal');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            document.getElementById('cameraInput').click();
            return;
        }
        modal.style.display = 'flex';
        updateLiveCameraOverlayClock();
        var camLiveAddrText = document.getElementById('camLiveAddressText');
        if (camLiveAddrText) {
            camLiveAddrText.textContent = currentFullAddress || document.getElementById('input_lokasi_geotag')?.value || 'Pos BKK Bandung';
        }
        if (liveClockInterval) clearInterval(liveClockInterval);
        liveClockInterval = setInterval(updateLiveCameraOverlayClock, 1000);
        startCameraStream();
    }

    function updateLiveCameraOverlayClock() {
        var el = document.getElementById('camLiveTime');
        if (el) {
            var now = new Date();
            el.textContent = '🕒 ' + now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' +
                             now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
    }

    function startCameraStream() {
        var video = document.getElementById('cameraVideo');
        if (cameraStream) {
            cameraStream.getTracks().forEach(function(track) { track.stop(); });
            cameraStream = null;
        }
        navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: currentFacingMode }, width: { ideal: 1920 }, height: { ideal: 1080 } },
            audio: false
        }).then(function(stream) {
            cameraStream = stream;
            video.srcObject = stream;
            video.play();
        }).catch(function() {
            navigator.mediaDevices.getUserMedia({ video: true, audio: false }).then(function(stream) {
                cameraStream = stream;
                video.srcObject = stream;
                video.play();
            }).catch(function(err2) {
                alert('Tidak dapat mengaktifkan kamera: ' + (err2.name || err2.message));
                closeLiveCamera();
                document.getElementById('cameraInput').click();
            });
        });
    }

    function closeLiveCamera() {
        var modal = document.getElementById('liveCameraModal');
        if (modal) modal.style.display = 'none';
        if (cameraStream) {
            cameraStream.getTracks().forEach(function(track) { track.stop(); });
            cameraStream = null;
        }
        if (liveClockInterval) {
            clearInterval(liveClockInterval);
            liveClockInterval = null;
        }
    }

    function switchCamera() {
        currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
        startCameraStream();
    }

    function snapPhotoFromLiveCamera() {
        var video = document.getElementById('cameraVideo');
        var canvas = document.getElementById('cameraCanvas');
        if (!video || !video.videoWidth) {
            alert('Kamera belum siap, mohon tunggu beberapa detik...');
            return;
        }

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        var ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        var fontSize = Math.max(14, Math.round(canvas.height * 0.024));
        var addressFontSize = Math.max(10, Math.round(fontSize * 0.65));
        var padding = Math.max(16, Math.round(canvas.width * 0.02));
        var bannerHeight = Math.max(92, Math.round(canvas.height * 0.165));

        ctx.fillStyle = 'rgba(15, 23, 42, 0.88)';
        ctx.fillRect(0, canvas.height - bannerHeight, canvas.width, bannerHeight);

        ctx.font = 'bold ' + fontSize + 'px sans-serif';
        ctx.fillStyle = '#ffffff';
        ctx.fillText('🕊️ BKK BANDUNG • IZIN ANGKUT JENAZAH', padding, canvas.height - bannerHeight + (fontSize * 1.25));

        ctx.font = 'bold ' + (fontSize * 0.82) + 'px monospace';
        ctx.fillStyle = '#38bdf8';
        ctx.fillText('📍 Lat: ' + currentLatitude.toFixed(6) + ', Lng: ' + currentLongitude.toFixed(6) + ' (±' + currentAccuracy + 'm)', padding, canvas.height - bannerHeight + (fontSize * 2.35));

        var namaJenazah = document.querySelector('input[name="nama"]')?.value || 'JENAZAH';
        ctx.font = (fontSize * 0.78) + 'px monospace';
        ctx.fillStyle = '#cbd5e1';
        ctx.fillText('🕒 ' + new Date().toLocaleString('id-ID') + ' • ' + namaJenazah, padding, canvas.height - bannerHeight + (fontSize * 3.4));

        var addrRaw = currentFullAddress || document.getElementById('input_lokasi_geotag')?.value || 'Pos BKK Bandung';
        ctx.font = addressFontSize + 'px sans-serif';
        ctx.fillStyle = '#f1f5f9';
        ctx.fillText('🏠 ' + addrRaw.substring(0, 95), padding, canvas.height - bannerHeight + (fontSize * 4.35));

        canvas.toBlob(function(blob) {
            if (!blob) return;
            var file = new File([blob], 'live_jenazah_' + Date.now() + '.jpg', { type: 'image/jpeg' });
            handleSelectedFiles([file]);
            closeLiveCamera();
        }, 'image/jpeg', 0.92);
    }

    // 6. Multi-Photo Geotagging Gallery & Dropzone Management
    var photoTransfer = new DataTransfer();
    var photoGalleryGrid = document.getElementById('photoGalleryGrid');
    var emptyNotice = document.getElementById('emptyPhotoNotice');
    var realPhotoInput = document.getElementById('realPhotoInput');
    var cameraInput = document.getElementById('cameraInput');
    var galleryInput = document.getElementById('galleryInput');
    var photoDropzone = document.getElementById('photoDropzone');

    document.getElementById('btnTriggerCamera').addEventListener('click', openLiveCamera);
    document.getElementById('btnSwitchCamera').addEventListener('click', switchCamera);
    document.getElementById('btnShutter').addEventListener('click', snapPhotoFromLiveCamera);
    document.getElementById('btnTriggerGallery').addEventListener('click', function() { galleryInput.click(); });
    photoDropzone.addEventListener('click', function() { galleryInput.click(); });

    photoDropzone.addEventListener('dragover', function(e) {
        e.preventDefault();
        photoDropzone.classList.add('dragover');
    });
    photoDropzone.addEventListener('dragleave', function() {
        photoDropzone.classList.remove('dragover');
    });
    photoDropzone.addEventListener('drop', function(e) {
        e.preventDefault();
        photoDropzone.classList.remove('dragover');
        if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            handleSelectedFiles(e.dataTransfer.files);
        }
    });

    cameraInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            handleSelectedFiles(this.files);
            this.value = '';
        }
    });
    galleryInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            handleSelectedFiles(this.files);
            this.value = '';
        }
    });

    function updateEmptyNotice() {
        emptyNotice.style.display = (photoTransfer.items.length === 0) ? 'block' : 'none';
        realPhotoInput.files = photoTransfer.files;
    }

    function handleSelectedFiles(files) {
        var defaultCategories = [
            'Peti Jenazah & Penyegelan',
            'Dokumen Persyaratan RS / Formalin',
            'Dokumen Krematorium / Kerangka',
            'Pemeriksaan Kargo Bandara',
            'Dokumentasi Umum Lapangan'
        ];

        Array.from(files).forEach(function(file) {
            if (!file.type.match(/^image\//)) {
                alert('File ' + file.name + ' bukan gambar yang didukung.');
                return;
            }
            var currentIndex = photoTransfer.items.length;
            photoTransfer.items.add(file);

            var readerBuf = new FileReader();
            readerBuf.onload = function(eBuf) {
                var exifGps = extractExifGps(eBuf.target.result);
                var photoLat = exifGps ? exifGps.latitude : currentLatitude;
                var photoLng = exifGps ? exifGps.longitude : currentLongitude;
                var photoAcc = exifGps ? 5 : currentAccuracy;

                var readerData = new FileReader();
                readerData.onload = function(eData) {
                    renderPhotoCard(file, eData.target.result, currentIndex, photoLat, photoLng, photoAcc, defaultCategories);
                    updateEmptyNotice();
                };
                readerData.readAsDataURL(file);
            };
            readerBuf.readAsArrayBuffer(file);
        });
    }

    function renderPhotoCard(file, dataUrl, index, lat, lng, acc, categories) {
        var now = new Date();
        var timeStr = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' +
                      now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        var defaultCat = categories[index % categories.length];
        var displayAddress = currentFullAddress || document.getElementById('input_lokasi_geotag')?.value || 'Pos BKK Bandung';

        var card = document.createElement('div');
        card.className = 'photo-card-item';
        card.dataset.index = index;
        card.innerHTML = `
            <button type="button" class="btn-delete-card" title="Hapus foto ini">&times;</button>
            <div class="photo-preview-wrap">
                <img src="${dataUrl}" alt="${escapeHtml(file.name)}">
                <div class="geotag-stamp-badge">
                    <div style="font-weight: 700;">🕊️ BKK BANDUNG &bull; IZIN ANGKUT JENAZAH</div>
                    <div>📍 ${lat.toFixed(6)}, ${lng.toFixed(6)} (&plusmn;${acc}m)</div>
                    <div>🕒 ${timeStr}</div>
                    <div style="font-size: 8.5px; opacity: 0.92; color: #f1f5f9; margin-top: 2px; line-height: 1.25; word-break: break-word; max-height: 24px; overflow: hidden;">
                        🏠 ${escapeHtml(displayAddress)}
                    </div>
                </div>
            </div>
            <div class="photo-details-body">
                <div style="font-weight: 700; font-size: 11.5px; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                    ${escapeHtml(file.name)}
                </div>
                <div>
                    <label style="font-size: 10.5px; color: #64748b; font-weight: 600; display: block; margin-bottom: 2px;">Kategori Foto:</label>
                    <select name="foto_kategori[]" class="photo-category-input">
                        <option value="Peti Jenazah & Penyegelan" ${defaultCat === 'Peti Jenazah & Penyegelan' ? 'selected' : ''}>Peti Jenazah &amp; Penyegelan</option>
                        <option value="Dokumen Persyaratan RS / Formalin" ${defaultCat === 'Dokumen Persyaratan RS / Formalin' ? 'selected' : ''}>Dokumen Persyaratan RS / Formalin</option>
                        <option value="Dokumen Krematorium / Kerangka" ${defaultCat === 'Dokumen Krematorium / Kerangka' ? 'selected' : ''}>Dokumen Krematorium / Kerangka</option>
                        <option value="Pemeriksaan Kargo Bandara" ${defaultCat === 'Pemeriksaan Kargo Bandara' ? 'selected' : ''}>Pemeriksaan Kargo Bandara</option>
                        <option value="Dokumentasi Umum Lapangan" ${defaultCat === 'Dokumentasi Umum Lapangan' ? 'selected' : ''}>Dokumentasi Umum Lapangan</option>
                    </select>
                </div>
                <input type="hidden" name="foto_latitudes[]" value="${lat.toFixed(7)}">
                <input type="hidden" name="foto_longitudes[]" value="${lng.toFixed(7)}">
                <input type="hidden" name="foto_accuracies[]" value="${acc}">
            </div>
        `;

        card.querySelector('.btn-delete-card').addEventListener('click', function() {
            removePhotoAtIndex(parseInt(card.dataset.index));
        });
        photoGalleryGrid.appendChild(card);
    }

    function removePhotoAtIndex(removeIndex) {
        var newTransfer = new DataTransfer();
        for (var i = 0; i < photoTransfer.files.length; i++) {
            if (i !== removeIndex) newTransfer.items.add(photoTransfer.files[i]);
        }
        photoGalleryGrid.innerHTML = '';
        var remainingFiles = Array.from(newTransfer.files);
        photoTransfer = new DataTransfer();
        handleSelectedFiles(remainingFiles);
        updateEmptyNotice();
    }

    document.addEventListener('DOMContentLoaded', function() {
        applyFullAddress(currentFullAddress);
        detectGeolocation(false);
        initMiniMap(currentLatitude, currentLongitude);
    });

    // 7. AJAX Submit with Official Public Modal & Fallback
    document.getElementById('jenazahForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        var form = this;
        var submitBtn = document.getElementById('btnSubmit');

        if (sigPad && !sigPad.isEmpty()) {
            document.getElementById('input_petugas_ttd').value = sigPad.toDataURL();
        }
        realPhotoInput.files = photoTransfer.files;

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Menyimpan Checklist...</span>';
        }

        try {
            var formData = new FormData(form);
            var response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                var result = await response.json();
                if (result.success) {
                    showPublicModal({
                        regNo: result.registration_no,
                        publicUrl: result.pdf_url || result.receipt_url,
                        title: 'Checklist Izin Angkut Jenazah Tersimpan!'
                    });
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<span>&#10003; Berhasil Terkirim</span>';
                    }
                    return;
                }
            }
            form.submit();
        } catch (err) {
            form.submit();
        }
    });
</script>

@include('travelconsent.modal_public_link')
</body>
</html>
