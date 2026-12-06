<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{{ $title }}</title>
  <style>
    body {
      font-family: Arial, Helvetica, sans-serif;
      font-size: 11px;
      line-height: 1.4;
      color: #1e293b;
      margin: 15px 20px;
    }
    .header-table {
      width: 100%;
      border-bottom: 2px solid #005851;
      padding-bottom: 10px;
      margin-bottom: 15px;
    }
    .title {
      text-align: center;
      font-size: 14px;
      font-weight: bold;
      color: #005851;
      text-transform: uppercase;
      margin-bottom: 4px;
    }
    .subtitle {
      text-align: center;
      font-size: 10px;
      color: #64748b;
      margin-bottom: 15px;
    }
    .info-table {
      width: 100%;
      margin-bottom: 15px;
      border-collapse: collapse;
    }
    .info-table td {
      padding: 3px 6px;
      vertical-align: top;
    }
    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 15px;
    }
    .data-table th, .data-table td {
      border: 1px solid #cbd5e1;
      padding: 6px 8px;
    }
    .data-table th {
      background-color: #f1f5f9;
      color: #0f172a;
      font-weight: bold;
      text-align: left;
    }
    .badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 4px;
      font-weight: bold;
      font-size: 10px;
      color: #fff;
    }
    .badge-success { background-color: #10b981; }
    .badge-warning { background-color: #f59e0b; }
    .badge-danger { background-color: #ef4444; }
    .footer-table {
      width: 100%;
      margin-top: 24px;
      border-collapse: collapse;
    }
    .signature-cell {
      width: 50%;
      text-align: center;
      vertical-align: top;
      padding: 8px 10px 14px 10px;
    }
    .sig-img-wrap {
      height: 54px;
      margin: 4px auto;
      text-align: center;
    }
    .sig-img-wrap img {
      max-height: 50px;
      max-width: 165px;
    }
  </style>
</head>
<body>

  @if(!empty($kop))
    <div style="width: 100%; text-align: center; margin-bottom: 15px;">
      <img src="{{ $kop }}" style="width: 100%; max-height: 110px;" alt="Kop Surat">
    </div>
  @else
    <table class="header-table">
      <tr>
        <td style="width: 100%; text-align: center;">
          <div style="font-size: 13px; font-weight: bold; color: #005851; text-transform: uppercase;">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</div>
          <div style="font-size: 15px; font-weight: 800; color: #00A99D; text-transform: uppercase;">BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG</div>
          <div style="font-size: 9px; color: #64748b; margin-top: 2px;">Sistem Informasi Satu Pintu Sadaya &bull; Substansi Pengendalian Risiko Lingkungan (PRL)</div>
        </td>
      </tr>
    </table>
  @endif

  <div class="title">{{ $title }}</div>
  <div class="subtitle">Nomor Registrasi Sistem: PRL-{{ strtoupper($type) }}-{{ str_pad($item->id, 5, '0', STR_PAD_LEFT) }}</div>

  <table class="info-table">
    <tr>
      <td style="width: 25%; font-weight: bold;">Wilayah Kerja</td>
      <td style="width: 2%;">:</td>
      <td style="width: 73%;">{{ $item->wilker ?: '-' }}</td>
    </tr>
    <tr>
      <td style="font-weight: bold;">Tanggal Inspeksi</td>
      <td>:</td>
      <td>{{ $item->tanggal_inspeksi ? $item->tanggal_inspeksi->translatedFormat('d F Y') : '-' }}</td>
    </tr>
    <tr>
      <td style="font-weight: bold;">Nama Sarana / Gedung</td>
      <td>:</td>
      <td style="font-weight: bold; color: #005851;">{{ $item->nama_tpp ?? ($item->nama_sab ?? ($item->nama_gedung ?? '-')) }}</td>
    </tr>
    <tr>
      <td style="font-weight: bold;">Penanggung Jawab</td>
      <td>:</td>
      <td>{{ $item->penanggung_jawab_tpp ?? ($item->penanggung_jawab_sab ?? ($item->penanggung_jawab_hsbu ?? '-')) }}</td>
    </tr>
    @if(isset($item->sumber_air_sab))
    <tr>
      <td style="font-weight: bold;">Sumber Air / Kapasitas</td>
      <td>:</td>
      <td>{{ $item->sumber_air_sab }} (Kapasitas: {{ $item->kapasitas_penampungan_sab }} L)</td>
    </tr>
    @endif
    <tr>
      <td style="font-weight: bold;">Petugas Pemeriksa</td>
      <td>:</td>
      <td>{{ $item->nama_pemeriksa ?: 'Petugas Sanitasi BKK Kelas I Bandung' }}</td>
    </tr>
  </table>

  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 50%;">Indikator Penilaian Sanitasi</th>
        <th style="width: 25%; text-align: center;">Hasil Skor</th>
        <th style="width: 25%; text-align: center;">Tingkat Risiko</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <strong>Hasil Evaluasi Higiene Sanitasi</strong><br>
          <span style="font-size: 10px; color: #64748b;">
            @if($type === 'tpp')
              Kategori Usaha: {{ $item->sec_c_keterangan ?: 'Standar' }} &bull; Nilai Lalu: {{ $item->sec_d_nilai_inspeksi_sebelumnya }}
            @elseif($type === 'sab')
              Checklist Perlindungan Fisik & Kualitas Sanitasi Sarana
            @else
              Checklist Higiene Bangunan, Penyehatan Ruang, Vektor & Limbah
            @endif
          </span>
        </td>
        <td style="text-align: center; font-size: 14px; font-weight: bold;">
          {{ $item->hasil ?? ($item->total ?? 0) }}
        </td>
        <td style="text-align: center;">
          @php
            $risk = $item->tingkat_risiko ?: 'Rendah';
            $badgeClass = match($risk) {
              'Rendah' => 'badge-success',
              'Sedang' => 'badge-warning',
              default => 'badge-danger',
            };
          @endphp
          <span class="badge {{ $badgeClass }}">{{ strtoupper($risk) }}</span>
        </td>
      </tr>
    </tbody>
  </table>

  @if(!empty($item->kesimpulan))
  <div style="margin-bottom: 10px;">
    <strong>Kesimpulan Pemeriksaan:</strong>
    <p style="margin: 3px 0; padding: 6px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px;">
      {{ $item->kesimpulan }}
    </p>
  </div>
  @endif

  @if(!empty($item->saran_rencana_tindakan))
  <div style="margin-bottom: 15px;">
    <strong>Saran / Rencana Tindak Lanjut:</strong>
    <p style="margin: 3px 0; padding: 6px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px;">
      {{ $item->saran_rencana_tindakan }}
    </p>
  </div>
  @endif

  @php
    $resolvedInspectors = !empty($inspectors) && is_array($inspectors)
      ? array_values($inspectors)
      : app(\App\Services\PrlDukService::class)->buildPdfInspectors($item);
    $inspectorChunks = array_chunk($resolvedInspectors, 2);
    $placeDate = 'Ditetapkan di: ' . ($item->wilker ?: 'Bandung') . ' • Tanggal: ' . ($item->tanggal_inspeksi ? $item->tanggal_inspeksi->translatedFormat('d F Y') : date('d F Y'));
  @endphp

  <table class="footer-table">
    @if(count($resolvedInspectors) === 1)
      @php $single = $resolvedInspectors[0]; @endphp
      <tr>
        <td style="width: 50%;"></td>
        <td class="signature-cell">
          <div>Ditetapkan di: {{ $item->wilker ?: 'Bandung' }}</div>
          <div>Tanggal: {{ $item->tanggal_inspeksi ? $item->tanggal_inspeksi->translatedFormat('d F Y') : date('d F Y') }}</div>
          <div style="margin-top: 10px; font-weight: bold;">Petugas Pemeriksa Sanitasi,</div>
          <div class="sig-img-wrap">
            @if(!empty($single['ttd']))
              <img src="{{ $single['ttd'] }}" alt="TTD {{ $single['nama'] }}">
            @endif
          </div>
          <div style="font-weight: bold; text-decoration: underline;">{{ $single['nama'] ?: 'Petugas BKK Kelas I Bandung' }}</div>
          @if(!empty($single['nip']))
            <div style="font-size: 9px; color: #334155;">NIP. {{ $single['nip'] }}</div>
          @endif
          <div style="font-size: 9px; color: #64748b;">Balai Kekarantinaan Kesehatan Kelas I Bandung</div>
        </td>
      </tr>
    @else
      <tr>
        <td colspan="2" style="text-align: center; padding-bottom: 10px; font-size: 10.5px;">
          {{ $placeDate }}
        </td>
      </tr>
      @foreach($inspectorChunks as $chunkIdx => $pair)
        <tr>
          @foreach($pair as $posIdx => $ins)
            @php $globalNo = ($chunkIdx * 2) + $posIdx + 1; @endphp
            <td class="signature-cell">
              <div style="font-weight: bold;">Petugas Pemeriksa Sanitasi {{ $globalNo }},</div>
              <div class="sig-img-wrap">
                @if(!empty($ins['ttd']))
                  <img src="{{ $ins['ttd'] }}" alt="TTD {{ $ins['nama'] }}">
                @endif
              </div>
              <div style="font-weight: bold; text-decoration: underline;">{{ $ins['nama'] }}</div>
              @if(!empty($ins['nip']))
                <div style="font-size: 9px; color: #334155;">NIP. {{ $ins['nip'] }}</div>
              @endif
              <div style="font-size: 9px; color: #64748b;">Balai Kekarantinaan Kesehatan Kelas I Bandung</div>
            </td>
          @endforeach
          @if(count($pair) === 1)
            <td style="width: 50%;"></td>
          @endif
        </tr>
      @endforeach
    @endif
  </table>

</body>
</html>

