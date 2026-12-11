export const BERHIAS_TARGET_PERCENT = 90;

export const BERHIAS_CRITERIA = [
  {
    no: 1,
    aspek: 'Lantai dan jalur berjalan',
    indikator: 'Lantai bersih dan kering; tidak ada sampah, kabel, atau barang yang menghalangi jalur.',
  },
  {
    no: 2,
    aspek: 'Meja dan permukaan kerja',
    indikator: 'Meja, loket, dan permukaan bersama bersih; barang tertata dan tidak menumpuk hingga mengganggu pekerjaan.',
  },
  {
    no: 3,
    aspek: 'Dokumen dan barang',
    indikator:
      'Dokumen tersimpan pada tempatnya; informasi kedinasan/pribadi tidak dibiarkan terbuka atau tanpa pengawasan. Barang yang tidak diperlukan hanya dipindah/dibuang dengan persetujuan yang berwenang.',
  },
  {
    no: 4,
    aspek: 'Tempat sampah',
    indikator:
      'Sampah berada di tempatnya; tempat sampah tidak meluap dan area sekitarnya bersih. Sampah khusus ditangani sesuai aturan kantor.',
  },
  {
    no: 5,
    aspek: 'Ruang rapat dan area bersama',
    indikator: 'Kursi/peralatan dikembalikan setelah digunakan; meja bersih dan tidak ada barang tertinggal.',
  },
  {
    no: 6,
    aspek: 'Pantry/area makan',
    indikator:
      'Permukaan dan wastafel bersih; sisa makanan dibuang; peralatan dicuci/disimpan; tidak ada tumpahan atau bau.',
  },
  {
    no: 7,
    aspek: 'Toilet',
    indikator:
      'Lantai dan perlengkapan bersih; tidak ada sampah berserakan; sabun/kebutuhan dasar tersedia atau kekurangannya dilaporkan.',
  },
  {
    no: 8,
    aspek: 'Ventilasi, pencahayaan, dan bau',
    indikator: 'Sirkulasi dan pencahayaan memadai; tidak ada bau menyengat yang dibiarkan. Kerusakan dilaporkan.',
  },
  {
    no: 9,
    aspek: 'Peralatan dan fasilitas kantor',
    indikator:
      'Peralatan digunakan/disimpan dengan rapi; kerusakan, kebocoran, atau kebutuhan perbaikan dicatat dan dilaporkan.',
  },
  {
    no: 10,
    aspek: 'Keselamatan dan kerapian umum',
    indikator:
      'Jalur evakuasi, akses APAR, panel listrik, pintu keluar tidak terhalang; kabel/barang tersusun aman; tidak ada kondisi berbahaya yang dibiarkan.',
  },
];

export const BERHIAS_SCORE_OPTIONS = [
  { value: '2', label: '2 — Memenuhi', shortLabel: '2', badgeClass: 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700' },
  { value: '1', label: '1 — Perlu perbaikan ringan', shortLabel: '1', badgeClass: 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-700' },
  { value: '0', label: '0 — Tidak memenuhi', shortLabel: '0', badgeClass: 'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-700' },
  { value: 'TB', label: 'TB — Tidak berlaku', shortLabel: 'TB', badgeClass: 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600' },
];

export const BERHIAS_FOLLOWUP_STATUSES = [
  'Belum ditindaklanjuti',
  'Dalam proses',
  'Selesai',
];

export const BERHIAS_OFFICE_OPTIONS = [
  {
    kode: 'BKK-BDG-01',
    nama: 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)',
    nama_pendek: 'Induk BKK Bandung',
    tipe: 'Kantor Induk',
    is_induk: true,
  },
  {
    kode: 'POS-BDO-02',
    nama: 'POS Bandara Husen Sastranegara',
    nama_pendek: 'POS Bandara Husen',
    tipe: 'Pos Bandara',
    is_induk: false,
  },
  {
    kode: 'WLK-CBN-03',
    nama: 'Wilayah Kerja Cirebon',
    nama_pendek: 'Wilker Cirebon',
    tipe: 'Wilayah Kerja',
    is_induk: false,
  },
  {
    kode: 'WLK-IDM-04',
    nama: 'Wilayah Kerja Indramayu',
    nama_pendek: 'Wilker Indramayu',
    tipe: 'Wilayah Kerja',
    is_induk: false,
  },
  {
    kode: 'WLK-KJT-05',
    nama: 'Wilayah Kerja Kertajati',
    nama_pendek: 'Wilker Kertajati',
    tipe: 'Wilayah Kerja',
    is_induk: false,
  },
  {
    kode: 'WLK-PTB-06',
    nama: 'Wilayah Kerja Patimban',
    nama_pendek: 'Wilker Patimban',
    tipe: 'Wilayah Kerja',
    is_induk: false,
  },
  {
    kode: 'WLK-PLR-07',
    nama: 'Wilayah Kerja Pelabuharatu',
    nama_pendek: 'Wilker Pelabuharatu',
    tipe: 'Wilayah Kerja',
    is_induk: false,
  },
];

export const BERHIAS_AREA_SUGGESTIONS = BERHIAS_OFFICE_OPTIONS.map((item) => item.nama);

export function createDefaultChecklist() {
  return BERHIAS_CRITERIA.map((item) => ({
    no: item.no,
    aspek: item.aspek,
    indikator: item.indikator,
    skor: '2',
    catatan: '',
    fotos: [],
  }));
}

export function normalizeBerhiasScore(rawScore) {
  const val = String(rawScore ?? '').trim().toUpperCase();
  if (val === '2' || val === '1' || val === '0' || val === 'TB') {
    return val;
  }
  return '2';
}

export function calculateBerhiasSummary(checklist = []) {
  let kriteriaBerlaku = 0;
  let skorDiperoleh = 0;

  for (const row of checklist) {
    const score = normalizeBerhiasScore(row?.skor);
    if (score === 'TB') {
      continue;
    }
    kriteriaBerlaku += 1;
    skorDiperoleh += Number(score);
  }

  const skorMaksimum = kriteriaBerlaku * 2;
  const nilaiPersen = skorMaksimum > 0
    ? Number(((skorDiperoleh / skorMaksimum) * 100).toFixed(2))
    : 0;

  return {
    kriteria_berlaku: kriteriaBerlaku,
    skor_diperoleh: skorDiperoleh,
    skor_maksimum: skorMaksimum,
    nilai_persen: nilaiPersen,
    target_tercapai: kriteriaBerlaku > 0 && nilaiPersen >= BERHIAS_TARGET_PERCENT,
  };
}

export function validateBerhiasChecklist(checklist = []) {
  const errors = [];
  for (const row of checklist) {
    const score = normalizeBerhiasScore(row?.skor);
    const notes = String(row?.catatan ?? '').trim();
    if (score === 'TB' && !notes) {
      errors.push({
        no: row.no,
        aspek: row.aspek,
        message: `Alasan pada Catatan/temuan wajib diisi untuk kriteria #${row.no} (${row.aspek}) karena bernilai TB.`,
      });
    }
  }
  return errors;
}

export function summarizeFollowUps(followUps = []) {
  const summary = {
    total: 0,
    belum: 0,
    proses: 0,
    selesai: 0,
    terbuka: 0,
  };

  for (const item of followUps || []) {
    if (!item || (!item.kriteria_area && !item.tindakan_perbaikan)) {
      continue;
    }
    summary.total += 1;
    if (item.status === 'Selesai') {
      summary.selesai += 1;
    } else if (item.status === 'Dalam proses') {
      summary.proses += 1;
      summary.terbuka += 1;
    } else {
      summary.belum += 1;
      summary.terbuka += 1;
    }
  }

  return summary;
}

export function deriveTriwulanLabel(dateInput) {
  const date = dateInput ? new Date(dateInput) : new Date();
  if (Number.isNaN(date.getTime())) {
    const now = new Date();
    const q = Math.floor(now.getMonth() / 3) + 1;
    const roman = ['I', 'II', 'III', 'IV'][q - 1] || 'I';
    return `Triwulan ${roman} ${now.getFullYear()}`;
  }
  const q = Math.floor(date.getMonth() / 3) + 1;
  const roman = ['I', 'II', 'III', 'IV'][q - 1] || 'I';
  return `Triwulan ${roman} ${date.getFullYear()}`;
}
