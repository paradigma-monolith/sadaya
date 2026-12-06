export const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const d = new Date(dateStr);
  return Number.isNaN(d.getTime())
    ? dateStr
    : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

export const getRiskBadgeClass = (risiko) => {
  if (!risiko) {
    return 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
  }
  const r = risiko.toLowerCase();
  if (r.includes('tidak memenuhi') || r.includes('di atas') || r.includes('tinggi') || r === 'tms') {
    return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800';
  }
  if (r.includes('sedang')) {
    return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800';
  }
  if (r.includes('rendah') || r.includes('memenuhi syarat') || r === 'ms') {
    return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800';
  }
  return 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
};

/**
 * Split multi-inspector strings on semicolon or pipe without breaking commas inside academic titles.
 */
export const parseInspectorNames = (raw) => {
  if (!raw) return [];
  return String(raw)
    .split(/[;|]/)
    .map((part) => part.trim())
    .filter((part) => part.length > 0 && !/^\d+$/.test(part));
};

export const formatInspectorNames = (entries = []) => {
  return (entries || [])
    .map((item) => (typeof item === 'string' ? item.trim() : String(item?.nama || '').trim()))
    .filter(Boolean)
    .join('; ');
};

export const filterDukEmployees = (dukList = [], query = '', excludedNames = []) => {
  const q = String(query || '').trim().toLowerCase();
  const excludedSet = new Set(
    (excludedNames || []).map((name) => String(name || '').trim().toLowerCase()).filter(Boolean)
  );

  return (dukList || []).filter((peg) => {
    const nama = String(peg?.nama || '').trim();
    const nip = String(peg?.nip || '').trim();
    if (!nama || excludedSet.has(nama.toLowerCase())) {
      return false;
    }
    if (!q) return true;
    return nama.toLowerCase().includes(q) || nip.toLowerCase().includes(q);
  });
};

export const syncInspectorTtdEntries = (currentEntries = [], selectedName = '', dukList = []) => {
  const nama = String(selectedName || '').trim();
  if (!nama) return [...(currentEntries || [])];

  const exists = (currentEntries || []).some(
    (item) => String(item?.nama || '').trim().toLowerCase() === nama.toLowerCase()
  );
  if (exists) return [...(currentEntries || [])];

  const dukMatch = (dukList || []).find(
    (peg) => String(peg?.nama || '').trim().toLowerCase() === nama.toLowerCase()
  );

  return [
    ...(currentEntries || []),
    {
      id_data_pegawai: dukMatch?.id_data_pegawai ?? null,
      nama: dukMatch?.nama || nama,
      nip: dukMatch?.nip || '',
      ttd: '',
    },
  ];
};
