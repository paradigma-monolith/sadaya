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
    </style>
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

        <!-- 4. DOKUMENTASI FOTO & GEOTAGGING OPSIONAL -->
        <div class="section-card">
            <div class="section-header">
                <span>4. Dokumentasi Foto &amp; Geotagging GPS (Opsional)</span>
                <button type="button" onclick="detectGps()" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; border-radius: 8px; padding: 4px 10px; font-size: 11px; font-weight: 700; cursor: pointer;">
                    Perbarui Titik GPS
                </button>
            </div>
            <div class="section-body">
                <div class="grid-2" style="margin-bottom: 12px;">
                    <div>
                        <label class="field-label">Lokasi Geotagging Pemeriksaan</label>
                        <input type="text" name="lokasi_geotag" id="input_lokasi_geotag" class="field-input" placeholder="Lokasi kargo / bandara / rumah duka" value="{{ old('lokasi_geotag', 'POS Bandara Husen Sastranegara, Kota Bandung') }}">
                    </div>
                    <div>
                        <label class="field-label">Koordinat GPS (Otomatis / Opsional)</label>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" name="latitude" id="input_latitude" class="field-input" placeholder="Latitude" value="{{ old('latitude', '-6.903890') }}" style="font-family: monospace;">
                            <input type="text" name="longitude" id="input_longitude" class="field-input" placeholder="Longitude" value="{{ old('longitude', '107.618610') }}" style="font-family: monospace;">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="field-label">Lampirkan Foto Pemeriksaan Peti / Dokumen (Opsional, JPG/PNG/WEBP maks 12MB)</label>
                    <input type="file" id="photoPicker" accept="image/*" multiple class="field-input" style="padding: 7px;">
                    <input type="file" name="foto_dokumentasi[]" id="realPhotoInput" multiple style="display: none;">
                    <div id="photoPreviewGrid" class="photo-grid"></div>
                </div>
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

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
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

    // 3. Wilker & GPS Geolocation
    function onWilkerChange(sel) {
        var opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        var alamat = opt.getAttribute('data-alamat') || '';
        var lat = parseFloat(opt.getAttribute('data-lat'));
        var lng = parseFloat(opt.getAttribute('data-lng'));
        if (!isNaN(lat) && !isNaN(lng)) {
            document.getElementById('input_latitude').value = lat.toFixed(6);
            document.getElementById('input_longitude').value = lng.toFixed(6);
        }
        if (opt.value) {
            document.getElementById('input_lokasi_geotag').value = alamat ? (opt.value + ', ' + alamat) : opt.value;
        }
    }

    function detectGps() {
        if (!('geolocation' in navigator)) return;
        navigator.geolocation.getCurrentPosition(function(pos) {
            document.getElementById('input_latitude').value = pos.coords.latitude.toFixed(6);
            document.getElementById('input_longitude').value = pos.coords.longitude.toFixed(6);
        }, function() {}, { enableHighAccuracy: true, timeout: 8000 });
    }
    detectGps();

    // 4. Optional Multi-Photo Preview & Sync
    var photoTransfer = new DataTransfer();
    var photoPicker = document.getElementById('photoPicker');
    var realPhotoInput = document.getElementById('realPhotoInput');
    var photoPreviewGrid = document.getElementById('photoPreviewGrid');

    function renderPhotoPreviews() {
        photoPreviewGrid.innerHTML = '';
        realPhotoInput.files = photoTransfer.files;
        var latVal = document.getElementById('input_latitude').value || '';
        var lngVal = document.getElementById('input_longitude').value || '';

        Array.from(photoTransfer.files).forEach(function(file, idx) {
            var card = document.createElement('div');
            card.className = 'photo-item';
            var imgUrl = URL.createObjectURL(file);
            card.innerHTML =
                '<img src="' + imgUrl + '" alt="Preview">' +
                '<div style="padding: 8px;">' +
                    '<select name="foto_kategori[]" class="field-input" style="padding: 5px 8px; font-size: 11.5px; margin-bottom: 6px;">' +
                        '<option value="Peti Jenazah & Penyegelan">Peti Jenazah &amp; Penyegelan</option>' +
                        '<option value="Dokumen Persyaratan RS / Formalin">Dokumen Persyaratan RS / Formalin</option>' +
                        '<option value="Pemeriksaan Kargo Bandara">Pemeriksaan Kargo Bandara</option>' +
                        '<option value="Dokumentasi Umum Lapangan">Dokumentasi Umum Lapangan</option>' +
                    '</select>' +
                    '<input type="hidden" name="foto_latitudes[]" value="' + latVal + '">' +
                    '<input type="hidden" name="foto_longitudes[]" value="' + lngVal + '">' +
                    '<button type="button" data-idx="' + idx + '" style="width:100%; background:#fff1f2; color:#be123c; border:1px solid #fecdd3; border-radius:6px; padding:4px; font-size:11px; font-weight:700; cursor:pointer;">Hapus Foto</button>' +
                '</div>';
            card.querySelector('button').addEventListener('click', function() {
                var removeIdx = parseInt(this.getAttribute('data-idx'));
                var next = new DataTransfer();
                Array.from(photoTransfer.files).forEach(function(f, i) {
                    if (i !== removeIdx) next.items.add(f);
                });
                photoTransfer = next;
                renderPhotoPreviews();
            });
            photoPreviewGrid.appendChild(card);
        });
    }

    photoPicker.addEventListener('change', function() {
        Array.from(this.files || []).forEach(function(f) {
            if (f.type.startsWith('image/')) {
                photoTransfer.items.add(f);
            }
        });
        this.value = '';
        renderPhotoPreviews();
    });

    // 5. AJAX Submit with Official Public Modal & Fallback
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
