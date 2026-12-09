<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>
    {{ $record->jenis_formulir === \App\Models\PelatukRujukan::JENIS_PENOLAKAN ? 'Surat Pernyataan Menolak Rujukan' : 'Surat Rujukan Pasien' }}
    — {{ $record->registration_no }}
  </title>
  @php
    $logoPath = null;
    foreach ([
        public_path('images/Logo BKK Bandung.png'),
        public_path('images/LOGO KEMENKES & KARANTINA.png'),
        public_path('images/logokemenkes.png'),
        public_path('storage/images/logokemenkes.png'),
    ] as $candidate) {
        if (file_exists($candidate)) {
            $logoPath = $candidate;
            break;
        }
    }
    $logoBase64 = $logoPath
        ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
        : null;

    $tanggalFormatted = $record->tanggal_surat
        ? \Carbon\Carbon::parse($record->tanggal_surat)->locale('id')->translatedFormat('d F Y')
        : '...... / ...... / 20......';
    $lahirFormatted = $record->tanggal_lahir
        ? \Carbon\Carbon::parse($record->tanggal_lahir)->format('d/m/Y')
        : '-';
    $jkFormatted = $record->jenis_kelamin === 'L' ? 'Laki-laki (L)' : ($record->jenis_kelamin === 'P' ? 'Perempuan (P)' : ($record->jenis_kelamin ?: 'L / P'));
  @endphp
  <style>
    @page {
      margin: 16mm 18mm 16mm 18mm;
      size: A4 portrait;
    }
    body {
      font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
      font-size: 10.5px;
      color: #0f172a;
      line-height: 1.45;
    }
    .header-table {
      width: 100%;
      border-collapse: collapse;
      border-bottom: 2.5px solid #005851;
      margin-bottom: 10px;
    }
    .header-table td {
      vertical-align: middle;
      padding-bottom: 8px;
    }
    .logo-cell {
      width: 78px;
    }
    .logo-cell img {
      width: 68px;
      height: auto;
      display: block;
    }
    .agency-title {
      font-size: 13px;
      font-weight: bold;
      color: #004640;
      letter-spacing: 0.3px;
      text-transform: uppercase;
    }
    .agency-sub {
      font-size: 11px;
      font-weight: bold;
      color: #1e293b;
      margin-top: 2px;
      text-transform: uppercase;
    }
    .agency-code {
      font-size: 10px;
      color: #334155;
      margin-top: 2px;
    }
    .nomor-line {
      font-size: 10.5px;
      font-weight: bold;
      margin-bottom: 14px;
      padding: 4px 0;
      border-bottom: 1px solid #cbd5e1;
    }
    .recipient-block {
      margin-bottom: 14px;
      line-height: 1.5;
    }
    .field-table {
      width: 100%;
      border-collapse: collapse;
      margin: 10px 0 14px 0;
    }
    .field-table td {
      padding: 4px 4px;
      vertical-align: top;
      border-bottom: 1px dotted #cbd5e1;
    }
    .field-label {
      width: 36%;
      font-weight: 600;
    }
    .field-sep {
      width: 3%;
      text-align: center;
    }
    .field-val {
      width: 61%;
    }
    .refusal-banner {
      text-align: center;
      font-size: 14px;
      font-weight: bold;
      letter-spacing: 1px;
      padding: 10px 14px;
      margin: 14px 0;
      border: 2px solid #991b1b;
      color: #991b1b;
      background: #fef2f2;
    }
    .statement-text {
      text-align: justify;
      margin: 10px 0;
    }
    .sig-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 24px;
    }
    .sig-table td {
      width: 50%;
      text-align: center;
      vertical-align: top;
      padding: 4px 10px;
    }
    .sig-space {
      height: 68px;
      margin: 6px 0;
    }
    .sig-img {
      max-height: 62px;
      max-width: 180px;
      object-fit: contain;
    }
    .doc-footer {
      margin-top: 28px;
      font-size: 8.5px;
      color: #64748b;
      border-top: 1px solid #e2e8f0;
      padding-top: 5px;
    }
  </style>
</head>
<body>
  <!-- KOP HEADER RESMI BKK KELAS I BANDUNG -->
  <table class="header-table">
    <tr>
      @if($logoBase64)
        <td class="logo-cell">
          <img src="{{ $logoBase64 }}" alt="Logo BKK Bandung" />
        </td>
      @endif
      <td>
        <div class="agency-title">BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG</div>
        <div class="agency-sub">{{ strtoupper($record->wilker ?: 'INDUK / WILKER / POS KESEHATAN') }}</div>
        <div class="agency-code">Kode Faskes. {{ $record->kode_faskes ?: '32731200001' }}</div>
      </td>
    </tr>
  </table>

  <div class="nomor-line">
    Nomor : {{ $record->nomor_surat ?: $record->registration_no }}
  </div>

  @if($record->jenis_formulir === \App\Models\PelatukRujukan::JENIS_PENOLAKAN)
    <!-- SHEET 2: MENOLAK RUJUKAN -->
    <div style="text-align: center; font-weight: bold; font-size: 12px; text-decoration: underline; margin-bottom: 12px;">
      SURAT PERNYATAAN PENOLAKAN RUJUKAN
    </div>

    <p style="margin-bottom: 6px;">Yang bertanda tangan di bawah ini:</p>

    <table class="field-table">
      <tr>
        <td class="field-label">Nama</td>
        <td class="field-sep">:</td>
        <td class="field-val"><strong>{{ $record->nama_penandatangan ?: $record->nama_pasien }}</strong></td>
      </tr>
      @if($record->nama_penandatangan && $record->nama_penandatangan !== $record->nama_pasien)
        <tr>
          <td class="field-label">Nama Pasien</td>
          <td class="field-sep">:</td>
          <td class="field-val">{{ $record->nama_pasien }}</td>
        </tr>
      @endif
      @if($record->nik)
        <tr>
          <td class="field-label">NIK</td>
          <td class="field-sep">:</td>
          <td class="field-val">{{ $record->nik }}</td>
        </tr>
      @endif
      <tr>
        <td class="field-label">Tanggal Lahir / Jenis Kelamin</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $lahirFormatted }}{{ $record->usia ? ' ('.$record->usia.')' : '' }} &nbsp;&bull;&nbsp; {{ $jkFormatted }}</td>
      </tr>
      <tr>
        <td class="field-label">Pekerjaan</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->pekerjaan ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Alamat</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->alamat ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">No. Telepon</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->no_hp ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Diagnosa</td>
        <td class="field-sep">:</td>
        <td class="field-val">
          @if($record->icd_10) <strong>[{{ $record->icd_10 }}]</strong> @endif
          {{ $record->diagnosa_kerja ?: '-' }}
        </td>
      </tr>
    </table>

    <p class="statement-text">
      Menyatakan dengan sesungguhnya selaku
      <strong><u>{{ $record->hubungan_pernyataan ?: 'diri saya sendiri' }}</u></strong>*
      telah mendapatkan penjelasan tentang penyakit dan rencana rujukan oleh dokter BKK, menyatakan:
    </p>

    <div class="refusal-banner">MENOLAK DIRUJUK</div>

    <p class="statement-text">
      Segala akibat dan resiko yang akan terjadi menjadi tanggung jawab kami dan tidak akan memberikan tuntutan sesuai hukum yang berlaku.
      Persetujuan ini dibuat dengan penuh kesadaran dan tidak ada paksaan dari pihak manapun.
    </p>

    <table class="sig-table">
      <tr>
        <td>&nbsp;</td>
        <td>{{ $record->tempat_surat ?: 'Bandung' }}, {{ $tanggalFormatted }}</td>
      </tr>
      <tr>
        <td><strong>Dokter Pemeriksa</strong></td>
        <td><strong>Yang Membuat Pernyataan</strong></td>
      </tr>
      <tr>
        <td>
          <div class="sig-space">
            @if($record->ttd_dokter)
              <img src="{{ $record->ttd_dokter }}" class="sig-img" alt="TTD Dokter" />
            @endif
          </div>
          <div><strong><u>{{ $record->dokter_pemeriksa ?: '....................................' }}</u></strong></div>
          <div>NIP. {{ $record->nip_dokter ?: '........................' }}</div>
        </td>
        <td>
          <div class="sig-space">
            @if($record->ttd_pembuat_pernyataan)
              <img src="{{ $record->ttd_pembuat_pernyataan }}" class="sig-img" alt="TTD Pembuat Pernyataan" />
            @endif
          </div>
          <div><strong><u>{{ $record->nama_penandatangan ?: $record->nama_pasien }}</u></strong></div>
          <div>({{ ucfirst($record->hubungan_pernyataan ?: 'Pasien / Wali') }})</div>
        </td>
      </tr>
    </table>
  @else
    <!-- SHEET 1: FORM RUJUKAN -->
    <div class="recipient-block">
      <div>Kepada Yth TS Dokter</div>
      <div><strong>{{ $record->faskes_tujuan ?: 'Rumah Sakit / Puskesmas / Klinik' }}</strong></div>
      <div>di tempat</div>
    </div>

    <p style="margin-bottom: 6px;">
      Dengan Hormat,<br />
      Mohon pemeriksaan dan penanganan lebih lanjut pasien:
    </p>

    <table class="field-table">
      <tr>
        <td class="field-label">Nama</td>
        <td class="field-sep">:</td>
        <td class="field-val"><strong>{{ $record->nama_pasien }}</strong></td>
      </tr>
      <tr>
        <td class="field-label">NIK</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->nik ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Tanggal Lahir / Jenis Kelamin</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $lahirFormatted }}{{ $record->usia ? ' ('.$record->usia.')' : '' }} &nbsp;&bull;&nbsp; {{ $jkFormatted }}</td>
      </tr>
      <tr>
        <td class="field-label">Pekerjaan</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->pekerjaan ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Alamat</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->alamat ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Hasil anamnesa / pemeriksaan fisik / pemeriksaan penunjang</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->hasil_pemeriksaan ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Mohon bantuan pemeriksaan dan pengendalian lebih lanjut</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->permintaan_bantuan ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">No. Handphone</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->no_hp ?: '-' }}</td>
      </tr>
      <tr>
        <td class="field-label">Diagnosa Kerja</td>
        <td class="field-sep">:</td>
        <td class="field-val">
          @if($record->icd_10) <strong>[{{ $record->icd_10 }}]</strong> @endif
          {{ $record->diagnosa_kerja ?: '-' }}
        </td>
      </tr>
      <tr>
        <td class="field-label">Terapi yang telah diberikan</td>
        <td class="field-sep">:</td>
        <td class="field-val">{{ $record->terapi_diberikan ?: '-' }}</td>
      </tr>
    </table>

    <p style="margin-top: 12px;">
      Demikian atas bantuannya, kami ucapkan terima kasih.
    </p>

    <table class="sig-table">
      <tr>
        <td></td>
        <td>
          <div>{{ $record->tempat_surat ?: 'Bandung' }}, {{ $tanggalFormatted }}</div>
          <div style="margin-top: 2px;"><strong>Dokter Pemeriksa</strong></div>
          <div class="sig-space">
            @if($record->ttd_dokter)
              <img src="{{ $record->ttd_dokter }}" class="sig-img" alt="TTD Dokter" />
            @endif
          </div>
          <div><strong><u>{{ $record->dokter_pemeriksa ?: '....................................' }}</u></strong></div>
          <div>NIP. {{ $record->nip_dokter ?: '........................' }}</div>
        </td>
      </tr>
    </table>
  @endif

  <div class="doc-footer">
    No. Registrasi Sistem SADAYA: {{ $record->registration_no }} &bull; Balai Kekarantinaan Kesehatan Kelas I Bandung
  </div>
</body>
</html>
