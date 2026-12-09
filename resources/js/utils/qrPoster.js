import QRCode from 'qrcode';

export const buildPublicUrl = (path) => {
  if (!path) return '';
  if (/^https?:\/\//i.test(path)) return path;
  return typeof window === 'undefined' ? path : `${window.location.origin}${path}`;
};

export const generateQrDataUrl = async (url, width = 640) => {
  if (!url) return '';
  return QRCode.toDataURL(url, {
    width,
    margin: 2,
    errorCorrectionLevel: 'M',
    color: {
      dark: '#0f172a',
      light: '#ffffff',
    },
  });
};

export const generateQrSvg = async (url) => {
  if (!url) return '';
  return QRCode.toString(url, {
    type: 'svg',
    margin: 2,
    errorCorrectionLevel: 'M',
    color: {
      dark: '#0f172a',
      light: '#ffffff',
    },
  });
};

export const downloadQrPng = async ({ url, filename = 'qrcode-layanan-publik.png' }) => {
  if (!url || typeof document === 'undefined') return;
  const dataUrl = await generateQrDataUrl(url, 960);
  const link = document.createElement('a');
  link.href = dataUrl;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

const escapeHtml = (value) =>
  String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

export const printQrPoster = async ({ title, subtitle, url, metaRows = [] }) => {
  if (!url || typeof document === 'undefined') return;

  const qrSvg = await generateQrSvg(url);
  const origin = window.location.origin || '';
  const kopPrimary = `${origin}/storage/images/Kop_BKK_bandung.png`;
  const kopFallback = `${origin}/images/Kop_BKK_bandung.png`;

  const metaHtml = (metaRows || [])
    .filter((r) => r && r.label && r.value)
    .map(
      (r) =>
        `<div class="meta-pill"><span class="meta-label">${escapeHtml(r.label)}:</span> <strong>${escapeHtml(r.value)}</strong></div>`
    )
    .join('');

  const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Cetak QR Code - ${escapeHtml(title || 'Layanan Publik BKK Bandung')}</title>
  <style>
    @page { size: A4 portrait; margin: 14mm 16mm; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif;
      color: #0f172a;
      background: #ffffff;
    }
    .poster {
      max-width: 178mm;
      margin: 0 auto;
      text-align: center;
    }
    .kop-wrap {
      width: 100%;
      border-bottom: 2.5px solid #005851;
      padding-bottom: 10px;
      margin-bottom: 18px;
    }
    .kop-wrap img {
      width: 100%;
      height: auto;
      display: block;
      margin: 0 auto;
    }
    .badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 999px;
      background: #e6f7f5;
      color: #005851;
      border: 1px solid #99dfd6;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      margin-bottom: 12px;
    }
    h1 {
      margin: 0 0 8px 0;
      font-size: 24px;
      line-height: 1.25;
      font-weight: 800;
      color: #004640;
    }
    .subtitle {
      margin: 0 auto 16px auto;
      max-width: 520px;
      font-size: 13px;
      line-height: 1.5;
      color: #475569;
    }
    .meta-row {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
      margin-bottom: 18px;
    }
    .meta-pill {
      display: inline-block;
      padding: 5px 12px;
      border-radius: 8px;
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      font-size: 11.5px;
      color: #1e293b;
    }
    .meta-label { color: #64748b; }
    .qr-card {
      display: inline-block;
      margin: 6px auto 16px auto;
      padding: 20px;
      border-radius: 20px;
      border: 2.5px solid #005851;
      background: #ffffff;
      box-shadow: 0 8px 24px rgba(0, 88, 81, 0.08);
    }
    .qr-svg {
      width: 270px;
      height: 270px;
      margin: 0 auto;
    }
    .qr-svg svg {
      width: 100%;
      height: 100%;
      display: block;
    }
    .scan-cta {
      margin-top: 12px;
      font-size: 13px;
      font-weight: 800;
      color: #005851;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }
    .instruction {
      margin: 0 auto 14px auto;
      max-width: 480px;
      font-size: 12.5px;
      color: #334155;
      line-height: 1.5;
    }
    .url-box {
      display: inline-block;
      max-width: 100%;
      padding: 8px 14px;
      border-radius: 10px;
      background: #f1f5f9;
      border: 1px solid #cbd5e1;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 11.5px;
      color: #0f172a;
      word-break: break-all;
    }
    .footer {
      margin-top: 24px;
      padding-top: 10px;
      border-top: 1px dashed #cbd5e1;
      font-size: 10.5px;
      color: #64748b;
    }
  </style>
</head>
<body>
  <div class="poster">
    <div class="kop-wrap">
      <img id="kopImg" src="${escapeHtml(kopPrimary)}" alt="Kop Balai Kekarantinaan Kesehatan Kelas I Bandung" />
    </div>
    <div class="badge">Layanan Publik Tanpa Login &bull; Scan QR Code</div>
    <h1>${escapeHtml(title || 'Formulir Layanan Publik')}</h1>
    ${subtitle ? `<p class="subtitle">${escapeHtml(subtitle)}</p>` : ''}
    ${metaHtml ? `<div class="meta-row">${metaHtml}</div>` : ''}
    <div class="qr-card">
      <div class="qr-svg">${qrSvg}</div>
      <div class="scan-cta">Scan Untuk Mengisi Formulir</div>
    </div>
    <p class="instruction">
      Arahkan kamera ponsel atau aplikasi pemindai QR ke kode di atas untuk membuka tautan formulir secara langsung.
    </p>
    <div class="url-box">${escapeHtml(url)}</div>
    <div class="footer">
      Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Sistem Informasi SADAYA
    </div>
  </div>
  <script>
    (function () {
      var img = document.getElementById('kopImg');
      var printed = false;
      function triggerPrint() {
        if (printed) return;
        printed = true;
        window.focus();
        window.print();
      }
      if (img) {
        img.addEventListener('error', function () {
          if (!img.dataset.fallback) {
            img.dataset.fallback = '1';
            img.src = '${escapeHtml(kopFallback)}';
          } else {
            triggerPrint();
          }
        });
        img.addEventListener('load', triggerPrint);
        if (img.complete && img.naturalWidth > 0) {
          triggerPrint();
        }
      }
      setTimeout(triggerPrint, 700);
    })();
  <\/script>
</body>
</html>`;

  const existingFrame = document.getElementById('sadaya-qr-print-frame');
  if (existingFrame) {
    existingFrame.remove();
  }

  const iframe = document.createElement('iframe');
  iframe.id = 'sadaya-qr-print-frame';
  iframe.style.position = 'fixed';
  iframe.style.right = '0';
  iframe.style.bottom = '0';
  iframe.style.width = '0';
  iframe.style.height = '0';
  iframe.style.border = '0';
  iframe.setAttribute('aria-hidden', 'true');
  document.body.appendChild(iframe);

  const doc = iframe.contentWindow?.document;
  if (!doc) {
    iframe.remove();
    return;
  }

  doc.open();
  doc.write(html);
  doc.close();
};
