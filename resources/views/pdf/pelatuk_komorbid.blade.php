<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kartu Skrining Komorbid Vaksinasi • {{ $record->registration_no }}</title>
  <style>
    @page { size: A4 portrait; margin: 14mm 16mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 10pt; line-height: 1.4; margin: 0; }
    .kop { width: 100%; margin-bottom: 10px; border-bottom: 2px solid #005851; padding-bottom: 6px; text-align: center; }
    .kop img { width: 100%; height: auto; display: block; margin: 0 auto; }
    .header-box { background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 6px; padding: 10px 14px; margin-bottom: 12px; }
    .header-box h1 { margin: 0; font-size: 13pt; color: #004640; letter-spacing: 0.3px; }
    .header-meta { margin-top: 4px; font-size: 9pt; color: #475569; }
    .badge { display: inline-block; padding: 3px 10px; border-radius: 99px; font-size: 8.5pt; font-weight: bold; white-space: nowrap; }
    .badge-laik { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .badge-tunda { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .badge-tidak { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    .badge-wait { background: #e0f2fe; color: #075985; border: 1px solid #7dd3fc; }
    .section-title { font-size: 9.5pt; font-weight: bold; color: #005851; text-transform: uppercase; letter-spacing: 0.4px; margin: 12px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    td, th { padding: 5px 8px; border: 1px solid #cbd5e1; vertical-align: top; font-size: 9.5pt; }
    th { background: #f8fafc; text-align: left; color: #334155; font-weight: bold; width: 28%; }
    .flag-grid td { width: 25%; text-align: center; }
    .flag-yes { background: #fef2f2; color: #b91c1c; font-weight: bold; }
    .flag-no { background: #f8fafc; color: #475569; }
    .ttv-table th { width: 16.6%; text-align: center; font-size: 8.5pt; }
    .ttv-table td { text-align: center; font-weight: bold; font-size: 10pt; }
    .sig-row { margin-top: 22px; width: 100%; border: none; }
    .sig-row td { border: none; width: 50%; text-align: center; padding: 6px; }
    .sig-space { height: 54px; }
    .footer-note { margin-top: 14px; font-size: 8pt; color: #64748b; text-align: center; border-top: 1px dashed #cbd5e1; padding-top: 6px; }
  </style>
</head>
<body>
  @php
    $kopCandidates = [
      public_path('storage/images/Kop_BKK_bandung.png'),
      public_path('images/Kop_BKK_bandung.png'),
      public_path('images/logo-kemenkes.png'),
    ];
    $kopBase64 = null;
    foreach ($kopCandidates as $candidate) {
      if (is_file($candidate)) {
        $ext = pathinfo($candidate, PATHINFO_EXTENSION) ?: 'png';
        $kopBase64 = 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($candidate));
        break;
      }
    }

    $status = strtoupper((string) ($record->status_vaksin ?: 'MENUNGGU VERIFIKASI'));
    $badgeClass = match (true) {
      str_contains($status, 'TIDAK LAIK') => 'badge-tidak',
      str_contains($status, 'TUNDA') => 'badge-tunda',
      str_contains($status, 'LAIK') => 'badge-laik',
      default => 'badge-wait',
    };
  @endphp

  @if($kopBase64)
    <div class="kop">
      <img src="{{ $kopBase64 }}" alt="Kop BKK Kelas I Bandung">
    </div>
  @endif

  <div class="header-box">
    <table style="border: none; margin: 0;">
      <tr>
        <td style="border: none; padding: 0;">
          <h1>REKAP SKRINING KOMORBID VAKSINASI</h1>
          <div class="header-meta">
            No. Registrasi: <strong>{{ $record->registration_no }}</strong> &bull;
            Poliklinik / Wilker: <strong>{{ $record->wilker }}</strong> &bull;
            Tanggal: <strong>{{ optional($record->tanggal)->format('d/m/Y') }}</strong>
          </div>
        </td>
        <td style="border: none; padding: 0; text-align: right; vertical-align: middle;">
          <span class="badge {{ $badgeClass }}">{{ $status }}</span>
        </td>
      </tr>
    </table>
  </div>

  <div class="section-title">I. Identitas &amp; Rencana Vaksinasi</div>
  <table>
    <tr>
      <th>Nama Lengkap</th>
      <td><strong>{{ $record->nama }}</strong></td>
      <th>Jenis Kelamin</th>
      <td>{{ $record->jenis_kelamin === 'L' ? 'Laki-laki' : ($record->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</td>
    </tr>
    <tr>
      <th>Umur</th>
      <td>{{ $record->umur_label ?: '-' }}@if($record->tanggal_lahir) (Lahir: {{ optional($record->tanggal_lahir)->format('d/m/Y') }})@endif</td>
      <th>Tujuan Negara</th>
      <td>{{ $record->tujuan_negara ?: '-' }}</td>
    </tr>
    <tr>
      <th>Jenis Vaksin</th>
      <td colspan="3"><strong>{{ $record->jenis_vaksin ?: '-' }}</strong></td>
    </tr>
  </table>

  <div class="section-title">II. Skrining Suhu &amp; Indikator Komorbid</div>
  <table class="flag-grid">
    <tr>
      <td class="{{ $record->suhu_gt_37_5 ? 'flag-yes' : 'flag-no' }}">Suhu &gt; 37,5°C<br>{{ $record->suhu_gt_37_5 ? 'YA' : 'TIDAK' }}</td>
      <td class="{{ $record->asma ? 'flag-yes' : 'flag-no' }}">Asma<br>{{ $record->asma ? 'YA' : 'TIDAK' }}</td>
      <td class="{{ $record->ht ? 'flag-yes' : 'flag-no' }}">Hipertensi (HT)<br>{{ $record->ht ? 'YA' : 'TIDAK' }}</td>
      <td class="{{ $record->dm ? 'flag-yes' : 'flag-no' }}">Diabetes (DM)<br>{{ $record->dm ? 'YA' : 'TIDAK' }}</td>
    </tr>
    <tr>
      <td class="{{ $record->jantung ? 'flag-yes' : 'flag-no' }}">Jantung<br>{{ $record->jantung ? 'YA' : 'TIDAK' }}</td>
      <td class="{{ $record->autoimun ? 'flag-yes' : 'flag-no' }}">Autoimun<br>{{ $record->autoimun ? 'YA' : 'TIDAK' }}</td>
      <td class="{{ $record->ginjal ? 'flag-yes' : 'flag-no' }}">Ginjal<br>{{ $record->ginjal ? 'YA' : 'TIDAK' }}</td>
      <td class="{{ $record->tb ? 'flag-yes' : 'flag-no' }}">Tuberkulosis (TB)<br>{{ $record->tb ? 'YA' : 'TIDAK' }}</td>
    </tr>
  </table>
  <table>
    <tr>
      <th>Riwayat Penyakit Lainnya</th>
      <td>{{ $record->riwayat_penyakit_lainnya ?: '-' }}</td>
    </tr>
    <tr>
      <th>Terapi / Obat yang Dikonsumsi</th>
      <td>{{ $record->terapi_obat_dikonsumsi ?: '-' }}</td>
    </tr>
  </table>

  <div class="section-title">III. Tanda-Tanda Vital &amp; Pemeriksaan Penunjang</div>
  <table class="ttv-table">
    <tr>
      <th>Sistol (mmHg)</th>
      <th>Diastol (mmHg)</th>
      <th>Heart Rate (x/mnt)</th>
      <th>RR (x/mnt)</th>
      <th>SpO2 (%)</th>
      <th>GDS (mg/dL)</th>
    </tr>
    <tr>
      <td>{{ $record->sistol ?? '-' }}</td>
      <td>{{ $record->diastol ?? '-' }}</td>
      <td>{{ $record->heart_rate ?? '-' }}</td>
      <td>{{ $record->rr ?? '-' }}</td>
      <td>{{ $record->spo2 ? $record->spo2.'%' : '-' }}</td>
      <td>{{ $record->gds ?: '-' }}</td>
    </tr>
  </table>
  @if($record->pemeriksaan_lainnya)
    <table>
      <tr>
        <th>Pemeriksaan Lainnya</th>
        <td>{{ $record->pemeriksaan_lainnya }}</td>
      </tr>
    </table>
  @endif

  <div class="section-title">IV. Edukasi, Penatalaksanaan &amp; Kesimpulan</div>
  <table>
    <tr>
      <th>Edukasi Kesehatan</th>
      <td>{{ $record->edukasi ? 'TER EDUKASI' : 'TIDAK TER EDUKASI' }}</td>
      <th>Rujukan</th>
      <td>{{ $record->rujukan ? 'DIRUJUK' : 'TIDAK DIRUJUK' }}</td>
    </tr>
    <tr>
      <th>Pemberian Obat / Penatalaksanaan</th>
      <td colspan="3">{{ $record->pemberian_obat ?: '-' }}</td>
    </tr>
    <tr>
      <th>Keterangan Lainnya</th>
      <td colspan="3">{{ $record->keterangan_lainnya ?: '-' }}</td>
    </tr>
    <tr>
      <th>Status Vaksin</th>
      <td><strong>{{ $status }}</strong></td>
      <th>Dokter Penanggung Jawab</th>
      <td>{{ $record->dokter_penanggung_jawab ?: '-' }}</td>
    </tr>
  </table>

  <table class="sig-row">
    <tr>
      <td>
        Peserta / Pasien / Wali,<br>
        <div class="sig-space"></div>
        <strong>( {{ $record->nama }} )</strong>
      </td>
      <td>
        Bandung, {{ optional($record->tanggal)->format('d/m/Y') }}<br>
        Dokter Penanggung Jawab,<br>
        <div class="sig-space"></div>
        <strong>( {{ $record->dokter_penanggung_jawab ?: '........................................' }} )</strong>
      </td>
    </tr>
  </table>

  <div class="footer-note">
    Dicetak dari Sistem Informasi SADAYA &bull; Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Sumber input: {{ strtoupper($record->source) }}
  </div>
</body>
</html>
