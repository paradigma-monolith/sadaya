<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Formulir Pemeriksaan Kesehatan Terintegrasi — {{ $record->registration_no }}</title>
  <style>
    @page {
      margin: 14mm 14mm 14mm 14mm;
    }
    body {
      font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
      font-size: 9.5px;
      color: #0f172a;
      line-height: 1.35;
    }
    .header-box {
      text-align: center;
      border-bottom: 2px solid #005851;
      padding-bottom: 6px;
      margin-bottom: 8px;
    }
    .header-title {
      font-size: 12px;
      font-weight: bold;
      color: #004640;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
    .header-sub {
      font-size: 10.5px;
      font-weight: bold;
      color: #1e293b;
      margin-top: 2px;
    }
    .reg-line {
      font-size: 8.5px;
      color: #475569;
      margin-top: 2px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 7px;
    }
    .meta-table td {
      padding: 2px 4px;
      font-size: 9px;
    }
    .section-title {
      background: #005851;
      color: #ffffff;
      font-weight: bold;
      padding: 3.5px 6px;
      font-size: 9.5px;
      margin-top: 6px;
      margin-bottom: 3px;
      text-transform: uppercase;
    }
    .data-table th, .data-table td {
      border: 1px solid #cbd5e1;
      padding: 3px 5px;
      vertical-align: top;
    }
    .data-table th {
      background: #f1f5f9;
      font-weight: bold;
      text-align: left;
      font-size: 8.5px;
    }
    .center {
      text-align: center !important;
    }
    .badge-ya {
      display: inline-block;
      padding: 1px 5px;
      font-weight: bold;
      color: #065f46;
      background: #d1fae5;
      border-radius: 3px;
    }
    .badge-tidak {
      display: inline-block;
      padding: 1px 5px;
      color: #475569;
      background: #f1f5f9;
      border-radius: 3px;
    }
    .conclusion-pill {
      display: inline-block;
      padding: 2px 8px;
      font-weight: bold;
      border: 1px solid #0f172a;
      border-radius: 4px;
      font-size: 9.5px;
    }
    .sig-table td {
      width: 50%;
      text-align: center;
      padding-top: 10px;
      vertical-align: top;
    }
    .sig-img {
      height: 55px;
      max-width: 160px;
      object-fit: contain;
    }
    .page-break {
      page-break-before: always;
    }
    .photo-box {
      border: 1px solid #cbd5e1;
      padding: 4px;
      margin-bottom: 6px;
    }
  </style>
</head>
<body>
  <div class="header-box">
    <div class="header-title">FORMULIR PEMERIKSAAN KESEHATAN TERINTEGRASI</div>
    <div class="header-sub">BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG</div>
    <div class="reg-line">No. Registrasi: <strong>{{ $record->registration_no }}</strong></div>
  </div>

  <table class="meta-table">
    <tr>
      <td style="width: 18%;"><strong>Tempat</strong></td>
      <td style="width: 34%;">: {{ $record->tempat }}{{ $record->wilker ? ' ('.$record->wilker.')' : '' }}</td>
      <td style="width: 18%;"><strong>Tanggal Periksa</strong></td>
      <td style="width: 30%;">: {{ optional($record->tanggal_periksa)->format('d/m/Y') }}</td>
    </tr>
  </table>

  <div class="section-title">I. DATA UMUM</div>
  <table class="data-table">
    <tr>
      <th style="width: 24%;">1. No. KTP</th>
      <td style="width: 26%;">{{ $record->no_ktp ?: '-' }}</td>
      <th style="width: 22%;">6. Pendidikan</th>
      <td style="width: 28%;">{{ $record->pendidikan ?: '-' }}</td>
    </tr>
    <tr>
      <th>2. Nama Lengkap</th>
      <td><strong>{{ $record->nama_lengkap }}</strong></td>
      <th>7. Alamat Saat Ini</th>
      <td>{{ $record->alamat ?: '-' }}</td>
    </tr>
    <tr>
      <th>3. Tanggal Lahir / Usia</th>
      <td>{{ optional($record->tanggal_lahir)->format('d/m/Y') ?: '-' }}{{ $record->usia ? ' ('.$record->usia.')' : '' }}</td>
      <th>8. Status Pernikahan</th>
      <td>{{ $record->status_pernikahan ?: '-' }}</td>
    </tr>
    <tr>
      <th>4. Jenis Kelamin</th>
      <td>{{ $record->jenis_kelamin ?: '-' }}</td>
      <th>9. No Telepon</th>
      <td>{{ $record->no_telepon ?: '-' }}</td>
    </tr>
    <tr>
      <th>5. Pekerjaan (Detail)</th>
      <td colspan="3">{{ $record->pekerjaan ?: '-' }}{{ $record->is_penjamah_makanan ? ' (Penjamah Makanan)' : '' }}</td>
    </tr>
  </table>

  <div class="section-title">II. ANAMNESA DAN PEMERIKSAAN</div>
  <table class="data-table">
    <tr>
      <th style="width: 32%;">1. Riwayat Kesehatan Sekarang</th>
      <td>{{ $record->riwayat_kesehatan_sekarang ?: '-' }}</td>
    </tr>
    <tr>
      <th>2. Riwayat Kesehatan Dahulu</th>
      <td>{{ $record->riwayat_kesehatan_dahulu ?: '-' }}</td>
    </tr>
    <tr>
      <th>3. Riwayat Penyakit Keluarga</th>
      <td>{{ $record->riwayat_penyakit_keluarga ?: '-' }}</td>
    </tr>
    <tr>
      <th>4. Obat-obatan Rutin Diminum</th>
      <td>{{ $record->obat_rutin ?: '-' }}</td>
    </tr>
  </table>

  @php
    $renderAnswer = function ($entry) {
        $ans = is_array($entry) ? ($entry['jawaban'] ?? '') : '';
        $ket = is_array($entry) ? trim((string) ($entry['ket'] ?? '')) : '';
        return [$ans, $ket];
    };
  @endphp

  <div class="section-title">A. Penjamah Makanan {{ $record->is_penjamah_makanan ? '(Aktif Diisi)' : '(Bukan Penjamah Makanan)' }}</div>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="center">No</th>
        <th style="width: 63%;">Pertanyaan</th>
        <th style="width: 7%;" class="center">Ya</th>
        <th style="width: 7%;" class="center">Tidak</th>
        <th style="width: 18%;">Ket</th>
      </tr>
    </thead>
    <tbody>
      @foreach($schema['penjamah_makanan'] as $q)
        @php
          $entry = $record->penjamah_makanan[$q['key']] ?? [];
          [$ans, $ket] = $renderAnswer($entry);
        @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ $ket ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">B. Faktor Risiko PTM</div>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="center">No</th>
        <th style="width: 55%;">Pertanyaan</th>
        <th style="width: 7%;" class="center">Ya</th>
        <th style="width: 7%;" class="center">Tidak</th>
        <th style="width: 26%;">Ket</th>
      </tr>
    </thead>
    <tbody>
      @foreach($schema['faktor_risiko_ptm'] as $q)
        @php
          $entry = $record->faktor_risiko_ptm[$q['key']] ?? [];
          [$ans, $ket] = $renderAnswer($entry);
          $extraParts = [];
          if ($q['key'] === 'q1' && is_array($entry)) {
              if (! empty($entry['jenis_rokok'])) $extraParts[] = $entry['jenis_rokok'];
              if (! empty($entry['jangka_waktu'])) $extraParts[] = 'Durasi: '.$entry['jangka_waktu'];
              if (! empty($entry['jumlah_per_hari'])) $extraParts[] = $entry['jumlah_per_hari'].' btng/hr';
          }
          if ($ket !== '') $extraParts[] = $ket;
        @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ ! empty($extraParts) ? implode(' • ', $extraParts) : '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">C. Skrining TB</div>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="center">No</th>
        <th style="width: 63%;">Pertanyaan</th>
        <th style="width: 7%;" class="center">Ya</th>
        <th style="width: 7%;" class="center">Tidak</th>
        <th style="width: 18%;">Ket</th>
      </tr>
    </thead>
    <tbody>
      @foreach($schema['skrining_tb'] as $q)
        @php [$ans, $ket] = $renderAnswer($record->skrining_tb[$q['key']] ?? []); @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ $ket ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">D. Skrining HIV-AIDS</div>
  @php
    $hivUtama = $record->skrining_hiv['utama'] ?? ($record->skrining_hiv ?? []);
    $hivLanjutan = $record->skrining_hiv['lanjutan'] ?? [];
    $hivYaCount = collect($hivUtama)->where('jawaban', 'Ya')->count();
  @endphp
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="center">No</th>
        <th style="width: 63%;">Pertanyaan Utama</th>
        <th style="width: 7%;" class="center">Ya</th>
        <th style="width: 7%;" class="center">Tidak</th>
        <th style="width: 18%;">Ket</th>
      </tr>
    </thead>
    <tbody>
      @foreach($schema['skrining_hiv_utama'] as $q)
        @php [$ans, $ket] = $renderAnswer($hivUtama[$q['key']] ?? []); @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ $ket ?: '-' }}</td>
        </tr>
      @endforeach
      <tr>
        <th colspan="5">Pertanyaan Lanjutan (Jika Jawaban "Ya" &ge; 3 — Tercatat: {{ $hivYaCount }} "Ya")</th>
      </tr>
      @foreach($schema['skrining_hiv_lanjutan'] as $q)
        @php [$ans, $ket] = $renderAnswer($hivLanjutan[$q['key']] ?? []); @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ $ket ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">E. Skrining Kesehatan Jiwa Dewasa</div>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="center">No</th>
        <th style="width: 63%;">Pertanyaan</th>
        <th style="width: 7%;" class="center">Ya</th>
        <th style="width: 7%;" class="center">Tidak</th>
        <th style="width: 18%;">Ket</th>
      </tr>
    </thead>
    <tbody>
      @foreach($schema['skrining_jiwa'] as $q)
        @php [$ans, $ket] = $renderAnswer($record->skrining_jiwa[$q['key']] ?? []); @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ $ket ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">F. Faktor Resiko Hati</div>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="center">No</th>
        <th style="width: 63%;">Pertanyaan</th>
        <th style="width: 7%;" class="center">Ya</th>
        <th style="width: 7%;" class="center">Tidak</th>
        <th style="width: 18%;">Ket</th>
      </tr>
    </thead>
    <tbody>
      @foreach($schema['faktor_resiko_hati'] as $q)
        @php [$ans, $ket] = $renderAnswer($record->faktor_resiko_hati[$q['key']] ?? []); @endphp
        <tr>
          <td class="center">{{ $q['no'] }}</td>
          <td>{{ $q['text'] }}</td>
          <td class="center">{{ $ans === 'Ya' ? '✓' : '' }}</td>
          <td class="center">{{ $ans === 'Tidak' ? '✓' : '' }}</td>
          <td>{{ $ket ?: '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">G. Pemeriksaan Fisik</div>
  <table class="data-table">
    <tr>
      <th style="width: 22%;">1. Tekanan Darah</th>
      <td style="width: 28%;">{{ $record->tekanan_darah ? $record->tekanan_darah.' mmHg' : '-' }}</td>
      <th style="width: 22%;">6. Gula Darah</th>
      <td style="width: 28%;">{{ $record->gula_darah ? $record->gula_darah.' mg/dl' : '-' }}</td>
    </tr>
    <tr>
      <th>2. Suhu</th>
      <td>{{ $record->suhu ? $record->suhu.' °C' : '-' }}</td>
      <th>7. Asam Urat</th>
      <td>{{ $record->asam_urat ? $record->asam_urat.' mg/dl' : '-' }}</td>
    </tr>
    <tr>
      <th>3. Tinggi Badan</th>
      <td>{{ $record->tinggi_badan ? $record->tinggi_badan.' Cm' : '-' }}</td>
      <th>8. Kolesterol</th>
      <td>{{ $record->kolesterol ? $record->kolesterol.' mg/dl' : '-' }}</td>
    </tr>
    <tr>
      <th>4. Berat Badan</th>
      <td>{{ $record->berat_badan ? $record->berat_badan.' Kg' : '-' }}</td>
      <th>9. Rapid HIV</th>
      <td><strong>{{ $record->rapid_hiv ?: '-' }}</strong></td>
    </tr>
    <tr>
      <th>5. Lingkar Perut</th>
      <td colspan="3">{{ $record->lingkar_perut ? $record->lingkar_perut.' Cm' : '-' }}</td>
    </tr>
    <tr>
      <th colspan="4">10. Personal Hygiene</th>
    </tr>
    @foreach($schema['personal_hygiene'] as $field)
      <tr>
        <th colspan="2">{{ $field['label'] }}</th>
        <td colspan="2">{{ $record->personal_hygiene[$field['key']] ?? '-' }}</td>
      </tr>
    @endforeach
    <tr>
      <th colspan="4">11. Pemeriksaan Fisik</th>
    </tr>
    @foreach($schema['pemeriksaan_fisik_detail'] as $field)
      <tr>
        <th colspan="2">{{ $field['label'] }}</th>
        <td colspan="2">{{ $record->pemeriksaan_fisik_detail[$field['key']] ?? '-' }}</td>
      </tr>
    @endforeach
  </table>

  <table class="data-table">
    <tr>
      <th style="width: 28%;">DIAGNOSA MEDIS (ICD-10)</th>
      <td>
        @if($record->icd_10)
          <strong>[{{ $record->icd_10 }}]</strong>
        @endif
        {{ $record->diagnosa_medis ?: '-' }}
      </td>
    </tr>
    <tr>
      <th>KESIMPULAN</th>
      <td><span class="conclusion-pill">{{ $record->kesimpulan ?: '-' }}</span></td>
    </tr>
    <tr>
      <th>RUJUKAN</th>
      <td>
        {{ $record->rujukan_status ?: 'TIDAK' }}
        @if($record->rujukan_status === 'YA' && $record->rujukan_keterangan)
          ({{ $record->rujukan_keterangan }})
        @endif
      </td>
    </tr>
    <tr>
      <th>RESEP OBAT</th>
      <td>
        @php $resep = array_values(array_filter($record->resep_obat ?? [])); @endphp
        @if(! empty($resep))
          @foreach($resep as $idx => $item)
            <div>{{ $idx + 1 }}. {{ $item }}</div>
          @endforeach
        @else
          -
        @endif
      </td>
    </tr>
  </table>

  <table class="sig-table">
    <tr>
      <td>
        <div>Mengetahui,</div>
        <div><strong>Yang Diperiksa</strong></div>
        <div style="height: 60px; margin: 6px 0;">
          @if($record->ttd_yang_diperiksa)
            <img src="{{ $record->ttd_yang_diperiksa }}" class="sig-img" alt="TTD Yang Diperiksa" />
          @endif
        </div>
        <div>( <strong>{{ $record->nama_lengkap }}</strong> )</div>
      </td>
      <td>
        <div>&nbsp;</div>
        <div><strong>Dokter Pemeriksa</strong></div>
        <div style="height: 60px; margin: 6px 0;">
          @if($record->ttd_dokter)
            <img src="{{ $record->ttd_dokter }}" class="sig-img" alt="TTD Dokter Pemeriksa" />
          @endif
        </div>
        <div>( <strong>{{ $record->dokter_pemeriksa ?: '....................................' }}</strong> )</div>
      </td>
    </tr>
  </table>

  @if(! empty($photoImages))
    <div class="page-break"></div>
    <div class="section-title">Lampiran Dokumentasi Foto &amp; Geotagging GPS</div>
    <p style="font-size: 9px; margin-bottom: 6px;">
      Koordinat: {{ $record->latitude ?? '-' }}, {{ $record->longitude ?? '-' }}
      @if($record->lokasi_geotag) &bull; Lokasi: {{ $record->lokasi_geotag }} @endif
    </p>
    @foreach($photoImages as $img)
      <div class="photo-box">
        <img src="{{ $img['dataUri'] }}" style="max-width: 100%; max-height: 240px; display: block; margin: 0 auto;" alt="Dokumentasi Lapangan" />
      </div>
    @endforeach
  @endif
</body>
</html>
