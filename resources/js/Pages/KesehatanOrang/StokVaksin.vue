<script setup>
import { computed, reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import BaseChart from '../../Components/BaseChart.vue';
import ClinicalModal from '../../Components/ClinicalModal.vue';
import {
  AlertTriangle,
  Building2,
  Calendar,
  CheckCircle2,
  Download,
  HeartPulse,
  Package,
  Plus,
  RotateCcw,
  ShieldCheck,
  Syringe,
  TrendingUp,
  Wallet,
} from 'lucide-vue-next';

const VACCINE_META = [
  { key: 'MM', name: 'Meningokokus (MM)', tariff: 260000, color: '#84cc16', badgeClass: 'bg-lime-50 text-lime-700 border-lime-200 dark:bg-lime-950/50 dark:text-lime-300 dark:border-lime-800/60' },
  { key: 'YF', name: 'Yellow Fever (YF)', tariff: 300000, color: '#eab308', badgeClass: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60' },
  { key: 'FLU', name: 'Influenza (FLU)', tariff: 205000, color: '#64748b', badgeClass: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' },
  { key: 'IPV', name: 'Polio IPV (IPV)', tariff: 130000, color: '#f97316', badgeClass: 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800/60' },
];

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const BASE_MONTHLY_TRENDS = {
  MM: [1983, 1242, 295, 265, 695, 1245, 867, 1174, 1153, 1078, 96, 0],
  YF: [72, 57, 69, 89, 25, 13, 2, 71, 69, 61, 4, 0],
  FLU: [40, 2, 0, 0, 0, 0, 0, 55, 1, 0, 0, 0],
  IPV: [2085, 1367, 304, 284, 724, 880, 483, 1235, 951, 947, 97, 0],
};

const BASE_WILKER_LEDGER = [
  {
    key: 'BANDUNG',
    label: 'Bandung (Induk)',
    accent: 'bg-[#005851]',
    stokAwal: { MM: 2429, YF: 130, FLU: 0, IPV: 119 },
    penyaluran: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    penerimaan: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    pemakaian: { MM: 91, YF: 4, FLU: 0, IPV: 97 },
  },
  {
    key: 'CIREBON',
    label: 'Wilker Cirebon',
    accent: 'bg-cyan-700',
    stokAwal: { MM: 333, YF: 30, FLU: 0, IPV: 0 },
    penyaluran: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    penerimaan: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    pemakaian: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
  },
  {
    key: 'INDRAMAYU',
    label: 'Wilker Indramayu',
    accent: 'bg-lime-700',
    stokAwal: { MM: 359, YF: 11, FLU: 0, IPV: 0 },
    penyaluran: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    penerimaan: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    pemakaian: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
  },
  {
    key: 'PALABUHANRATU',
    label: 'Wilker Palabuhanratu',
    accent: 'bg-emerald-700',
    stokAwal: { MM: 407, YF: 14, FLU: 0, IPV: 0 },
    penyaluran: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    penerimaan: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    pemakaian: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
  },
  {
    key: 'KERTAJATI',
    label: 'Wilker Kertajati',
    accent: 'bg-amber-600',
    stokAwal: { MM: 354, YF: 18, FLU: 0, IPV: 0 },
    penyaluran: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    penerimaan: { MM: 0, YF: 0, FLU: 0, IPV: 0 },
    pemakaian: { MM: 5, YF: 0, FLU: 0, IPV: 0 },
  },
];

const BASE_OTHER_VACCINES = [
  {
    key: 'TYPHOID',
    name: 'Typhoid (Vaksin Lainnya)',
    available: 24,
    pnbpBaseUnits: 25,
    expiryDate: '09 Okt 2027',
    todayUsage: 1,
    monthUsage: 0,
    yearCapaian: 8,
    tariff: 205000,
    batchNo: 'TYP-2026-BKK1',
    note: 'Tersedia di unit layanan vaksinasi internasional',
  },
  {
    key: 'COVID19',
    name: 'COVID-19 (Vaksin Lainnya)',
    available: 0,
    pnbpBaseUnits: 0,
    expiryDate: '-',
    todayUsage: 0,
    monthUsage: 0,
    yearCapaian: 0,
    tariff: 0,
    batchNo: '-',
    note: 'Tidak ada stok aktif untuk periode November 2026',
  },
];

const cloneLedger = () => BASE_WILKER_LEDGER.map((w) => ({
  ...w,
  stokAwal: { ...w.stokAwal },
  penyaluran: { ...w.penyaluran },
  penerimaan: { ...w.penerimaan },
  pemakaian: { ...w.pemakaian },
}));

const cloneTrends = () => ({
  MM: [...BASE_MONTHLY_TRENDS.MM],
  YF: [...BASE_MONTHLY_TRENDS.YF],
  FLU: [...BASE_MONTHLY_TRENDS.FLU],
  IPV: [...BASE_MONTHLY_TRENDS.IPV],
});

const cloneOtherVaccines = () => BASE_OTHER_VACCINES.map((item) => ({ ...item }));

const wilkerLedger = ref(cloneLedger());
const monthlyTrends = ref(cloneTrends());
const otherVaccines = ref(cloneOtherVaccines());
const hasSimulationEdits = ref(false);

const selectedWilker = ref('ALL');
const selectedVaccineFilter = ref('ALL');
const selectedOtherKey = ref('TYPHOID');
const ledgerViewMode = ref('summary'); // 'summary' | 'matrix'

// Modal state (frontend simulation only)
const showMutationModal = ref(false);
const mutationForm = reactive({
  wilkerKey: 'BANDUNG',
  vaccineKey: 'MM',
  type: 'pemakaian', // 'pemakaian' | 'penerimaan' | 'penyaluran'
  qty: 1,
  note: '',
});
const mutationError = ref('');

const formatNumber = (val) => new Intl.NumberFormat('id-ID').format(Number(val || 0));
const formatRupiah = (val) => `Rp ${new Intl.NumberFormat('id-ID').format(Number(val || 0))}`;

const getStokAkhir = (wilker, vKey) => {
  return Math.max(
    0,
    (wilker.stokAwal[vKey] || 0)
      + (wilker.penerimaan[vKey] || 0)
      - (wilker.penyaluran[vKey] || 0)
      - (wilker.pemakaian[vKey] || 0)
  );
};

const filteredWilkers = computed(() => {
  if (selectedWilker.value === 'ALL') return wilkerLedger.value;
  return wilkerLedger.value.filter((w) => w.key === selectedWilker.value);
});

const filteredVaccineKeys = computed(() => {
  if (selectedVaccineFilter.value === 'ALL') return VACCINE_META.map((v) => v.key);
  return [selectedVaccineFilter.value];
});

const totalsByVaccine = computed(() => {
  const result = {};
  for (const meta of VACCINE_META) {
    const k = meta.key;
    let stokAwal = 0;
    let penyaluran = 0;
    let penerimaan = 0;
    let pemakaian = 0;
    let stokAkhir = 0;

    for (const w of filteredWilkers.value) {
      stokAwal += w.stokAwal[k] || 0;
      penyaluran += w.penyaluran[k] || 0;
      penerimaan += w.penerimaan[k] || 0;
      pemakaian += w.pemakaian[k] || 0;
      stokAkhir += getStokAkhir(w, k);
    }

    const yearTotal = (monthlyTrends.value[k] || []).reduce((acc, n) => acc + Number(n || 0), 0);
    const novUsage = monthlyTrends.value[k]?.[10] ?? pemakaian;

    result[k] = {
      ...meta,
      stokAwal,
      penyaluran,
      penerimaan,
      pemakaian,
      monthUsage: novUsage,
      yearTotal,
      stokAkhir,
      subtotalPnbp: stokAkhir * meta.tariff,
    };
  }
  return result;
});

const activeOtherVaccine = computed(() => {
  return otherVaccines.value.find((o) => o.key === selectedOtherKey.value) || otherVaccines.value[0];
});

const otherYearCapaianTotal = computed(() => {
  return otherVaccines.value.reduce((sum, o) => sum + Number(o.yearCapaian || 0), 0);
});

const pnbpRows = computed(() => {
  const rows = VACCINE_META.map((meta) => {
    const summary = totalsByVaccine.value[meta.key];
    return {
      key: meta.key,
      name: meta.name,
      stock: summary.stokAkhir,
      tariff: meta.tariff,
      subtotal: summary.subtotalPnbp,
      status: summary.stokAkhir === 0 ? 'empty' : summary.stokAkhir <= 25 ? 'low' : 'ok',
    };
  });

  const typhoid = otherVaccines.value.find((o) => o.key === 'TYPHOID');
  if (typhoid) {
    const tUnits = selectedWilker.value === 'ALL' ? typhoid.pnbpBaseUnits : 0;
    rows.push({
      key: 'TYPHOID',
      name: 'Typhoid (Vaksin Lainnya)',
      stock: tUnits,
      tariff: typhoid.tariff,
      subtotal: tUnits * typhoid.tariff,
      status: typhoid.available === 0 ? 'empty' : typhoid.available <= 25 ? 'low' : 'ok',
    });
  }

  return rows;
});

const totalEstimasiPnbp = computed(() => {
  return pnbpRows.value.reduce((sum, r) => sum + r.subtotal, 0);
});

const totalSisaStokUtama = computed(() => {
  return VACCINE_META.reduce((sum, m) => sum + totalsByVaccine.value[m.key].stokAkhir, 0);
});

const totalPemakaianHariIni = computed(() => {
  return VACCINE_META.reduce((sum, m) => sum + totalsByVaccine.value[m.key].pemakaian, 0);
});

const totalCapaianTahunIni = computed(() => {
  const mainYear = VACCINE_META.reduce((sum, m) => sum + totalsByVaccine.value[m.key].yearTotal, 0);
  return mainYear + otherYearCapaianTotal.value;
});

const chartOption = computed(() => ({
  tooltip: {
    trigger: 'axis',
    axisPointer: { type: 'cross' },
  },
  legend: {
    top: 0,
    icon: 'roundRect',
    itemWidth: 12,
    itemHeight: 8,
    textStyle: { fontSize: 11, color: '#475569' },
  },
  grid: {
    top: 34,
    left: 44,
    right: 16,
    bottom: 24,
  },
  xAxis: {
    type: 'category',
    boundaryGap: false,
    data: MONTHS,
    axisLabel: { fontSize: 11, color: '#64748b' },
    axisLine: { lineStyle: { color: '#cbd5e1' } },
  },
  yAxis: {
    type: 'value',
    axisLabel: { fontSize: 11, color: '#64748b' },
    splitLine: { lineStyle: { color: '#e2e8f0', type: 'dashed' } },
  },
  series: VACCINE_META.map((meta) => ({
    name: meta.key,
    type: 'line',
    smooth: 0.25,
    symbol: 'circle',
    symbolSize: 6,
    lineStyle: { width: 2.5, color: meta.color },
    itemStyle: { color: meta.color },
    data: monthlyTrends.value[meta.key],
  })),
}));

const summaryLedgerRows = computed(() => {
  const rows = [];
  for (const w of filteredWilkers.value) {
    for (const vKey of filteredVaccineKeys.value) {
      const meta = VACCINE_META.find((m) => m.key === vKey);
      const stokAkhir = getStokAkhir(w, vKey);
      rows.push({
        id: `${w.key}-${vKey}`,
        wilkerKey: w.key,
        wilkerLabel: w.label,
        vaccineKey: vKey,
        vaccineName: meta?.name || vKey,
        badgeClass: meta?.badgeClass || '',
        stokAwal: w.stokAwal[vKey] || 0,
        penerimaan: w.penerimaan[vKey] || 0,
        penyaluran: w.penyaluran[vKey] || 0,
        pemakaian: w.pemakaian[vKey] || 0,
        stokAkhir,
      });
    }
  }
  return rows;
});

const MATRIX_ROWS = [
  { key: 'stokAwal', label: 'Stok Awal' },
  { key: 'penyaluran', label: 'Penyaluran' },
  { key: 'penerimaan', label: 'Penerimaan' },
  { key: 'pemakaian', label: 'Pemakaian' },
  { key: 'stokAkhir', label: 'Stok Akhir', highlight: true },
];

const getMatrixCellValue = (wilker, rowKey, vKey) => {
  if (rowKey === 'stokAkhir') return getStokAkhir(wilker, vKey);
  return wilker[rowKey]?.[vKey] || 0;
};

const openMutationModal = (wilkerKey = 'BANDUNG', vaccineKey = 'MM') => {
  mutationForm.wilkerKey = wilkerKey;
  mutationForm.vaccineKey = vaccineKey;
  mutationForm.type = 'pemakaian';
  mutationForm.qty = 1;
  mutationForm.note = '';
  mutationError.value = '';
  showMutationModal.value = true;
};

const applySimulationMutation = () => {
  const qty = Number(mutationForm.qty);
  if (!Number.isFinite(qty) || qty <= 0) {
    mutationError.value = 'Jumlah dosis/vial harus lebih besar dari 0.';
    return;
  }

  const targetWilker = wilkerLedger.value.find((w) => w.key === mutationForm.wilkerKey);
  if (!targetWilker) return;

  const vKey = mutationForm.vaccineKey;
  const currentAvail = getStokAkhir(targetWilker, vKey);
  if ((mutationForm.type === 'pemakaian' || mutationForm.type === 'penyaluran') && qty > currentAvail) {
    mutationError.value = `Stok ${vKey} di ${targetWilker.label} tersisa ${currentAvail} vial/dosis.`;
    return;
  }

  targetWilker[mutationForm.type][vKey] = (targetWilker[mutationForm.type][vKey] || 0) + qty;
  if (mutationForm.type === 'pemakaian' && monthlyTrends.value[vKey]) {
    monthlyTrends.value[vKey][10] = (monthlyTrends.value[vKey][10] || 0) + qty;
  }

  hasSimulationEdits.value = true;
  showMutationModal.value = false;
};

const resetSimulation = () => {
  wilkerLedger.value = cloneLedger();
  monthlyTrends.value = cloneTrends();
  otherVaccines.value = cloneOtherVaccines();
  hasSimulationEdits.value = false;
};

const exportCsv = () => {
  const headers = ['Wilker', 'Vaksin', 'Stok Awal', 'Penerimaan', 'Penyaluran', 'Pemakaian', 'Stok Akhir'];
  const lines = [headers.join(',')];
  for (const row of summaryLedgerRows.value) {
    lines.push([
      `"${row.wilkerLabel}"`,
      row.vaccineKey,
      row.stokAwal,
      row.penerimaan,
      row.penyaluran,
      row.pemakaian,
      row.stokAkhir,
    ].join(','));
  }

  const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = 'stok-vaksin-bkk-bandung-nov-2026.csv';
  link.click();
  URL.revokeObjectURL(url);
};
</script>

<template>
  <Head title="Stok Vaksin • Kesehatan Orang • BKK Bandung" />

  <HybridNavbar mode="inertia" currentRoute="kesehatan-orang-stok-vaksin">
    <main class="clinical-main">
      <!-- ==================== ENTERPRISE HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0 shadow-xs">
            <Syringe class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Manajemen &amp; Surveilans Stok Vaksin
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/35">
                <HeartPulse class="w-3 h-3 text-rose-400" />
                <span>Kesehatan Orang</span>
              </span>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-amber-500/15 text-amber-200 border border-amber-400/30">
                <Calendar class="w-3 h-3" />
                <span>2 Nov 2026 • Front-End Preview</span>
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Pemantauan Stok Vial, Capaian Vaksinasi &amp; Estimasi PNBP Lintas Wilker.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <select
            v-model="selectedWilker"
            aria-label="Filter Wilayah Kerja"
            class="px-2.5 py-1.5 rounded-lg bg-[#002B27] text-slate-100 border border-[#00A99D]/40 text-xs font-medium focus:outline-none focus:border-[#99CC33] cursor-pointer"
          >
            <option value="ALL">Semua Wilker (5 Unit)</option>
            <option v-for="w in wilkerLedger" :key="w.key" :value="w.key">
              {{ w.label }}
            </option>
          </select>

          <button
            v-if="hasSimulationEdits"
            type="button"
            @click="resetSimulation"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-amber-300/40 bg-amber-500/15 hover:bg-amber-500/25 text-xs font-semibold text-amber-100 transition-colors cursor-pointer"
            title="Kembalikan data simulasi ke snapshot awal"
          >
            <RotateCcw class="w-3.5 h-3.5" />
            <span>Reset</span>
          </button>

          <button
            type="button"
            @click="exportCsv"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors cursor-pointer"
          >
            <Download class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>Export CSV</span>
          </button>

          <button
            type="button"
            @click="openMutationModal(selectedWilker === 'ALL' ? 'BANDUNG' : selectedWilker, 'MM')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold transition-colors cursor-pointer shadow-xs"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Catat Mutasi</span>
          </button>
        </div>
      </div>

      <!-- ==================== KPI SUMMARY CARDS ==================== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Sisa Stok Vaksin Utama
            </span>
            <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center">
              <Package class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ formatNumber(totalSisaStokUtama) }}
            </span>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60">
              FLU Kosong &bull; IPV Menipis
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num flex flex-wrap gap-x-2.5 gap-y-0.5">
            <span>MM: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalsByVaccine.MM.stokAkhir) }}</strong></span>
            <span>YF: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalsByVaccine.YF.stokAkhir) }}</strong></span>
            <span>FLU: <strong class="text-rose-600 dark:text-rose-400">{{ formatNumber(totalsByVaccine.FLU.stokAkhir) }}</strong></span>
            <span>IPV: <strong class="text-amber-600 dark:text-amber-400">{{ formatNumber(totalsByVaccine.IPV.stokAkhir) }}</strong></span>
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Pemakaian Periode Ini
            </span>
            <div class="w-7 h-7 rounded-lg bg-lime-50 dark:bg-lime-950/40 text-lime-700 dark:text-lime-400 flex items-center justify-center">
              <Syringe class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ formatNumber(totalPemakaianHariIni) }}
            </span>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
              Dosis Terpakai
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num flex flex-wrap gap-x-2.5">
            <span>MM: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalsByVaccine.MM.pemakaian) }}</strong></span>
            <span>YF: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalsByVaccine.YF.pemakaian) }}</strong></span>
            <span>FLU: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalsByVaccine.FLU.pemakaian) }}</strong></span>
            <span>IPV: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalsByVaccine.IPV.pemakaian) }}</strong></span>
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Capaian Vaksinasi 2026
            </span>
            <div class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-400 flex items-center justify-center">
              <TrendingUp class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ formatNumber(totalCapaianTahunIni) }}
            </span>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60">
              Jan &ndash; Nov 2026
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
            <span>Vaksin Utama: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(totalCapaianTahunIni - otherYearCapaianTotal) }}</strong></span>
            <span class="mx-1">&bull;</span>
            <span>Lainnya: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(otherYearCapaianTotal) }}</strong></span>
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Estimasi PNBP (Vaksin)
            </span>
            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
              <Wallet class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-lg sm:text-xl font-bold text-[#005851] dark:text-[#4fd1c5] clinical-num truncate">
              {{ formatRupiah(totalEstimasiPnbp) }}
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Valuasi dinamis berdasarkan sisa stok &amp; tarif layanan
          </div>
        </div>
      </div>

      <!-- ==================== SECTION 1: TREN BULANAN & VAKSIN LAINNYA ==================== -->
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
        <!-- Tren Vaksinasi Per Bulan -->
        <section class="clinical-surface p-4 xl:col-span-8 flex flex-col gap-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Tren Vaksinasi Per Bulan (Tahun 2026)
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Akumulasi bulanan jumlah vial/dosis vaksin MM, YF, FLU, dan IPV di seluruh layanan.
              </p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-200 self-start sm:self-auto">
              <TrendingUp class="w-3.5 h-3.5 text-[#00A99D]" />
              <span>Grafik Interaktif 12 Bulan</span>
            </span>
          </div>

          <BaseChart :option="chartOption" height="230px" />

          <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
            <table class="w-full text-[11px] border-collapse">
              <thead>
                <tr class="bg-slate-50 dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border-b border-slate-200/80 dark:border-slate-800">
                  <th class="text-left font-semibold px-2.5 py-1.5 sticky left-0 bg-slate-50 dark:bg-[#16202a]">Vaksin</th>
                  <th
                    v-for="(m, idx) in MONTHS"
                    :key="m"
                    class="text-right font-semibold px-2 py-1.5 clinical-num"
                    :class="idx === 10 ? 'bg-[#E6F7F5]/70 dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5]' : ''"
                  >
                    {{ m }}
                  </th>
                  <th class="text-right font-bold px-2.5 py-1.5 bg-slate-100/80 dark:bg-slate-800/70 clinical-num">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                <tr v-for="meta in VACCINE_META" :key="meta.key" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                  <td class="px-2.5 py-1.5 font-semibold text-slate-800 dark:text-slate-200 sticky left-0 bg-white dark:bg-[#111820] whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5">
                      <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: meta.color }"></span>
                      <span>{{ meta.key }}</span>
                    </span>
                  </td>
                  <td
                    v-for="(val, idx) in monthlyTrends[meta.key]"
                    :key="idx"
                    class="text-right px-2 py-1.5 clinical-num text-slate-700 dark:text-slate-300"
                    :class="idx === 10 ? 'bg-[#E6F7F5]/50 dark:bg-[#00A99D]/10 font-semibold text-[#005851] dark:text-[#4fd1c5]' : ''"
                  >
                    {{ formatNumber(val) }}
                  </td>
                  <td class="text-right px-2.5 py-1.5 font-bold clinical-num bg-slate-50/80 dark:bg-slate-800/40 text-slate-900 dark:text-slate-100">
                    {{ formatNumber(totalsByVaccine[meta.key].yearTotal) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Vaksin Lainnya & Status Kadaluarsa -->
        <section class="clinical-surface p-4 xl:col-span-4 flex flex-col justify-between gap-3">
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                  Jenis Vaksin Lainnya
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  Ketersediaan batch, FEFO kadaluarsa &amp; capaian 2026.
                </p>
              </div>
              <div class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 p-0.5 rounded-lg">
                <button
                  v-for="item in otherVaccines"
                  :key="item.key"
                  type="button"
                  @click="selectedOtherKey = item.key"
                  class="px-2 py-1 rounded-md text-[10px] font-semibold transition-colors cursor-pointer"
                  :class="selectedOtherKey === item.key
                    ? 'bg-[#005851] text-white shadow-xs'
                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
                >
                  {{ item.key }}
                </button>
              </div>
            </div>

            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#16202a] p-3 space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Vaksin Tersedia</div>
                  <div class="text-sm font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                    {{ activeOtherVaccine.key }} ({{ formatNumber(activeOtherVaccine.available) }} Dosis)
                  </div>
                </div>
                <span
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                  :class="activeOtherVaccine.available > 0
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60'
                    : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'"
                >
                  <CheckCircle2 v-if="activeOtherVaccine.available > 0" class="w-3 h-3" />
                  <span>{{ activeOtherVaccine.available > 0 ? 'Stok Aman' : 'Kosong' }}</span>
                </span>
              </div>

              <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-200/70 dark:border-slate-700/70 text-[11px]">
                <div>
                  <span class="text-slate-500 dark:text-slate-400 block">Kadaluarsa (FEFO)</span>
                  <strong class="text-slate-800 dark:text-slate-200 clinical-num">{{ activeOtherVaccine.expiryDate }}</strong>
                </div>
                <div>
                  <span class="text-slate-500 dark:text-slate-400 block">No. Batch</span>
                  <strong class="text-slate-800 dark:text-slate-200 font-mono">{{ activeOtherVaccine.batchNo }}</strong>
                </div>
                <div>
                  <span class="text-slate-500 dark:text-slate-400 block">Pemakaian Hari Ini</span>
                  <strong class="text-slate-800 dark:text-slate-200 clinical-num">{{ formatNumber(activeOtherVaccine.todayUsage) }} Dosis</strong>
                </div>
                <div>
                  <span class="text-slate-500 dark:text-slate-400 block">Pemakaian Bulan Ini</span>
                  <strong class="text-slate-800 dark:text-slate-200 clinical-num">{{ formatNumber(activeOtherVaccine.monthUsage) }} Dosis</strong>
                </div>
              </div>
            </div>

            <!-- Capaian Vaksin Lainnya 2026 -->
            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
              <div class="bg-[#004640] text-white px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider flex items-center justify-between">
                <span>Capaian Vaksin Lainnya 2026</span>
                <ShieldCheck class="w-3.5 h-3.5 text-[#99CC33]" />
              </div>
              <div class="grid grid-cols-3 divide-x divide-slate-200/80 dark:divide-slate-800 text-center bg-white dark:bg-[#111820]">
                <div class="p-2.5">
                  <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase">COVID-19</div>
                  <div class="text-base font-bold text-slate-800 dark:text-slate-100 clinical-num mt-0.5">
                    {{ formatNumber(otherVaccines[1]?.yearCapaian || 0) }}
                  </div>
                </div>
                <div class="p-2.5">
                  <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase">Typhoid</div>
                  <div class="text-base font-bold text-slate-800 dark:text-slate-100 clinical-num mt-0.5">
                    {{ formatNumber(otherVaccines[0]?.yearCapaian || 0) }}
                  </div>
                </div>
                <div class="p-2.5 bg-emerald-50/60 dark:bg-emerald-950/20">
                  <div class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase">Total</div>
                  <div class="text-base font-bold text-emerald-800 dark:text-emerald-300 clinical-num mt-0.5">
                    {{ formatNumber(otherYearCapaianTotal) }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Peringatan Early Warning Stok -->
          <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-3 flex items-start gap-2.5">
            <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div class="text-[11px] leading-relaxed text-amber-900 dark:text-amber-200">
              <strong class="block font-semibold">Early Warning Stok Vaksin</strong>
              <span>
                Stok <strong>FLU (0 vial)</strong> habis di seluruh wilker dan <strong>IPV ({{ formatNumber(totalsByVaccine.IPV.stokAkhir) }} vial)</strong> berada di bawah ambang aman (&le;25 vial).
              </span>
            </div>
          </div>
        </section>
      </div>

      <!-- ==================== SECTION 2: ESTIMASI PNBP & REKAP HARIAN WILKER ==================== -->
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
        <!-- Estimasi PNBP Vaksin -->
        <section class="clinical-surface p-4 xl:col-span-5 flex flex-col gap-3">
          <div class="flex items-center justify-between gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Estimasi PNBP (Dari Stok Vaksin)
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Proyeksi penerimaan negara bukan pajak dari sisa stok vaksin tersedia.
              </p>
            </div>
          </div>

          <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
            <table class="w-full text-xs border-collapse">
              <thead>
                <tr class="bg-[#004640] text-white text-[11px]">
                  <th class="text-left font-semibold px-3 py-2">Vaksin</th>
                  <th class="text-right font-semibold px-2.5 py-2">Sisa Stok</th>
                  <th class="text-right font-semibold px-2.5 py-2">Tarif PNBP</th>
                  <th class="text-right font-semibold px-3 py-2">Total Valuasi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="row in pnbpRows" :key="row.key" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                  <td class="px-3 py-2">
                    <div class="font-semibold text-slate-800 dark:text-slate-100">{{ row.key }}</div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ row.name }}</div>
                  </td>
                  <td class="text-right px-2.5 py-2 clinical-num font-semibold">
                    <span
                      :class="row.status === 'empty'
                        ? 'text-rose-600 dark:text-rose-400'
                        : row.status === 'low'
                          ? 'text-amber-600 dark:text-amber-400'
                          : 'text-slate-800 dark:text-slate-200'"
                    >
                      {{ formatNumber(row.stock) }}
                    </span>
                  </td>
                  <td class="text-right px-2.5 py-2 clinical-num text-slate-600 dark:text-slate-300 whitespace-nowrap">
                    {{ formatRupiah(row.tariff) }}
                  </td>
                  <td class="text-right px-3 py-2 clinical-num font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                    {{ formatRupiah(row.subtotal) }}
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr class="bg-emerald-50/80 dark:bg-emerald-950/40 border-t-2 border-emerald-200 dark:border-emerald-800">
                  <td colspan="3" class="px-3 py-2.5 text-xs font-bold text-[#005851] dark:text-[#4fd1c5]">
                    ESTIMASI TOTAL PNBP (Hanya Dari Vaksin)
                  </td>
                  <td class="text-right px-3 py-2.5 text-sm font-bold text-[#005851] dark:text-[#4fd1c5] clinical-num whitespace-nowrap">
                    {{ formatRupiah(totalEstimasiPnbp) }}
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        </section>

        <!-- Rekap Harian & Akumulasi Tahun -->
        <section class="clinical-surface p-4 xl:col-span-7 flex flex-col gap-3">
          <div class="flex items-center justify-between gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Pemakaian Harian per Wilker &amp; Konsolidasi Stok
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Ringkasan distribusi pemakaian hari ini per wilayah kerja serta total bulan &amp; tahun berjalan.
              </p>
            </div>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
              <Building2 class="w-3 h-3" />
              <span>{{ filteredWilkers.length }} Wilker</span>
            </span>
          </div>

          <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
            <table class="w-full text-xs border-collapse">
              <thead>
                <tr class="bg-[#005851] text-white text-[11px]">
                  <th class="text-left font-semibold px-3 py-2 w-24">Kelompok</th>
                  <th class="text-left font-semibold px-3 py-2">Keterangan / Wilker</th>
                  <th v-for="meta in VACCINE_META" :key="meta.key" class="text-right font-semibold px-3 py-2 clinical-num">
                    {{ meta.key }}
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr
                  v-for="(w, idx) in filteredWilkers"
                  :key="w.key"
                  class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                >
                  <td
                    v-if="idx === 0"
                    :rowspan="filteredWilkers.length"
                    class="px-3 py-2 font-bold text-[10px] uppercase tracking-wider text-emerald-800 dark:text-emerald-300 bg-emerald-50/80 dark:bg-emerald-950/30 border-r border-slate-200/70 dark:border-slate-800 align-middle text-center"
                  >
                    Hari Ini
                  </td>
                  <td class="px-3 py-1.5 font-medium text-slate-800 dark:text-slate-200">
                    {{ w.label }}
                  </td>
                  <td v-for="meta in VACCINE_META" :key="meta.key" class="text-right px-3 py-1.5 clinical-num text-slate-700 dark:text-slate-300">
                    {{ formatNumber(w.pemakaian[meta.key]) }}
                  </td>
                </tr>

                <!-- Total Summary Block -->
                <tr class="bg-amber-50/60 dark:bg-amber-950/20 font-semibold border-t-2 border-slate-200 dark:border-slate-700">
                  <td rowspan="4" class="px-3 py-2 font-bold text-[10px] uppercase tracking-wider text-amber-800 dark:text-amber-300 bg-amber-100/70 dark:bg-amber-950/40 border-r border-slate-200/70 dark:border-slate-800 align-middle text-center">
                    Total
                  </td>
                  <td class="px-3 py-1.5 text-slate-800 dark:text-slate-100">HARI INI</td>
                  <td v-for="meta in VACCINE_META" :key="meta.key" class="text-right px-3 py-1.5 clinical-num text-slate-900 dark:text-slate-100">
                    {{ formatNumber(totalsByVaccine[meta.key].pemakaian) }}
                  </td>
                </tr>
                <tr class="bg-amber-50/40 dark:bg-amber-950/15 font-semibold">
                  <td class="px-3 py-1.5 text-slate-800 dark:text-slate-100">BULAN INI (NOVEMBER)</td>
                  <td v-for="meta in VACCINE_META" :key="meta.key" class="text-right px-3 py-1.5 clinical-num text-slate-900 dark:text-slate-100">
                    {{ formatNumber(totalsByVaccine[meta.key].monthUsage) }}
                  </td>
                </tr>
                <tr class="bg-amber-50/40 dark:bg-amber-950/15 font-semibold">
                  <td class="px-3 py-1.5 text-slate-800 dark:text-slate-100">TAHUN 2026</td>
                  <td v-for="meta in VACCINE_META" :key="meta.key" class="text-right px-3 py-1.5 clinical-num text-slate-900 dark:text-slate-100">
                    {{ formatNumber(totalsByVaccine[meta.key].yearTotal) }}
                  </td>
                </tr>
                <tr class="bg-[#E6F7F5]/70 dark:bg-[#00A99D]/15 font-bold">
                  <td class="px-3 py-2 text-[#005851] dark:text-[#4fd1c5]">SISA STOK AKHIR</td>
                  <td v-for="meta in VACCINE_META" :key="meta.key" class="text-right px-3 py-2 clinical-num text-[#005851] dark:text-[#4fd1c5]">
                    {{ formatNumber(totalsByVaccine[meta.key].stokAkhir) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <!-- ==================== SECTION 3: MUTASI STOK PERIODE NOVEMBER 2026 ==================== -->
      <section class="clinical-surface p-4 flex flex-col gap-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
              Mutasi Stok Periode November 2026 per Wilayah Kerja
            </h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Rincian Stok Awal, Penyaluran, Penerimaan, Pemakaian, dan Stok Akhir pada seluruh unit layanan.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <!-- Vaccine Filter Pills -->
            <div v-if="ledgerViewMode === 'summary'" class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 p-0.5 rounded-lg">
              <button
                type="button"
                @click="selectedVaccineFilter = 'ALL'"
                class="px-2 py-1 rounded-md text-[10px] font-semibold transition-colors cursor-pointer"
                :class="selectedVaccineFilter === 'ALL'
                  ? 'bg-[#005851] text-white shadow-xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
              >
                Semua Vaksin
              </button>
              <button
                v-for="meta in VACCINE_META"
                :key="meta.key"
                type="button"
                @click="selectedVaccineFilter = meta.key"
                class="px-2 py-1 rounded-md text-[10px] font-semibold transition-colors cursor-pointer"
                :class="selectedVaccineFilter === meta.key
                  ? 'bg-[#005851] text-white shadow-xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
              >
                {{ meta.key }}
              </button>
            </div>

            <!-- View Mode Toggle -->
            <div class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 p-0.5 rounded-lg">
              <button
                type="button"
                @click="ledgerViewMode = 'summary'"
                class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer"
                :class="ledgerViewMode === 'summary'
                  ? 'bg-white dark:bg-[#111820] text-[#005851] dark:text-[#4fd1c5] shadow-xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
              >
                Tabel Terstruktur
              </button>
              <button
                type="button"
                @click="ledgerViewMode = 'matrix'"
                class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer"
                :class="ledgerViewMode === 'matrix'
                  ? 'bg-white dark:bg-[#111820] text-[#005851] dark:text-[#4fd1c5] shadow-xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
              >
                Matriks 5 Wilker
              </button>
            </div>
          </div>
        </div>

        <!-- View 1: Enterprise Structured Ledger Table -->
        <div v-if="ledgerViewMode === 'summary'" class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-xs border-collapse">
            <thead>
              <tr class="bg-slate-50 dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border-b border-slate-200/80 dark:border-slate-800 text-[11px]">
                <th class="text-left font-semibold px-3 py-2">Wilayah Kerja</th>
                <th class="text-left font-semibold px-3 py-2">Jenis Vaksin</th>
                <th class="text-right font-semibold px-3 py-2 clinical-num">Stok Awal</th>
                <th class="text-right font-semibold px-3 py-2 clinical-num">Penerimaan (+)</th>
                <th class="text-right font-semibold px-3 py-2 clinical-num">Penyaluran (-)</th>
                <th class="text-right font-semibold px-3 py-2 clinical-num">Pemakaian (-)</th>
                <th class="text-right font-semibold px-3 py-2 clinical-num">Stok Akhir</th>
                <th class="text-center font-semibold px-3 py-2">Status</th>
                <th class="text-right font-semibold px-3 py-2">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="row in summaryLedgerRows" :key="row.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-3 py-2 font-medium text-slate-800 dark:text-slate-200 whitespace-nowrap">
                  {{ row.wilkerLabel }}
                </td>
                <td class="px-3 py-2 whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold border" :class="row.badgeClass">
                    {{ row.vaccineKey }}
                  </span>
                  <span class="ml-1.5 text-[11px] text-slate-500 dark:text-slate-400">{{ row.vaccineName }}</span>
                </td>
                <td class="text-right px-3 py-2 clinical-num text-slate-700 dark:text-slate-300">{{ formatNumber(row.stokAwal) }}</td>
                <td class="text-right px-3 py-2 clinical-num text-emerald-700 dark:text-emerald-400">{{ formatNumber(row.penerimaan) }}</td>
                <td class="text-right px-3 py-2 clinical-num text-sky-700 dark:text-sky-400">{{ formatNumber(row.penyaluran) }}</td>
                <td class="text-right px-3 py-2 clinical-num text-amber-700 dark:text-amber-400">{{ formatNumber(row.pemakaian) }}</td>
                <td class="text-right px-3 py-2 clinical-num font-bold text-slate-900 dark:text-slate-100">{{ formatNumber(row.stokAkhir) }}</td>
                <td class="text-center px-3 py-2 whitespace-nowrap">
                  <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                    :class="row.stokAkhir === 0
                      ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60'
                      : row.stokAkhir <= 25
                        ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60'"
                  >
                    {{ row.stokAkhir === 0 ? 'Kosong' : row.stokAkhir <= 25 ? 'Menipis' : 'Tersedia' }}
                  </span>
                </td>
                <td class="text-right px-3 py-2 whitespace-nowrap">
                  <button
                    type="button"
                    @click="openMutationModal(row.wilkerKey, row.vaccineKey)"
                    class="px-2 py-1 rounded-md text-[10px] font-semibold bg-slate-100 hover:bg-[#E6F7F5] text-slate-700 hover:text-[#005851] dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-[#00A99D]/20 dark:hover:text-[#4fd1c5] transition-colors cursor-pointer"
                  >
                    Mutasi
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- View 2: Full 5-Wilker Grouped Matrix (Infographic Style) -->
        <div v-else class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-[11px] border-collapse">
            <thead>
              <tr>
                <th rowspan="2" class="text-left font-bold px-3 py-2 bg-slate-800 text-white border-r border-slate-700 sticky left-0 z-10 min-w-[115px]">
                  Keterangan
                </th>
                <th
                  v-for="w in filteredWilkers"
                  :key="w.key"
                  colspan="4"
                  class="text-center font-bold px-2 py-1.5 text-white border-r border-white/20 uppercase tracking-wider"
                  :class="w.accent"
                >
                  {{ w.key }}
                </th>
              </tr>
              <tr class="bg-slate-100 dark:bg-[#16202a] text-slate-700 dark:text-slate-200 border-b border-slate-200 dark:border-slate-800">
                <template v-for="w in filteredWilkers" :key="`${w.key}-sub`">
                  <th
                    v-for="meta in VACCINE_META"
                    :key="`${w.key}-${meta.key}`"
                    class="text-right font-semibold px-2 py-1 border-r border-slate-200/70 dark:border-slate-800 clinical-num min-w-[46px]"
                  >
                    {{ meta.key }}
                  </th>
                </template>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
              <tr
                v-for="mRow in MATRIX_ROWS"
                :key="mRow.key"
                :class="mRow.highlight ? 'bg-[#E6F7F5]/70 dark:bg-[#00A99D]/15 font-bold' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40'"
              >
                <td
                  class="px-3 py-2 font-semibold border-r border-slate-200/80 dark:border-slate-800 sticky left-0 whitespace-nowrap"
                  :class="mRow.highlight ? 'bg-[#d8f3ef] dark:bg-[#0a3633] text-[#005851] dark:text-[#4fd1c5]' : 'bg-white dark:bg-[#111820] text-slate-800 dark:text-slate-200'"
                >
                  {{ mRow.label }}
                </td>
                <template v-for="w in filteredWilkers" :key="`${w.key}-${mRow.key}`">
                  <td
                    v-for="meta in VACCINE_META"
                    :key="`${w.key}-${mRow.key}-${meta.key}`"
                    class="text-right px-2 py-2 border-r border-slate-200/60 dark:border-slate-800/70 clinical-num"
                    :class="mRow.highlight ? 'text-[#005851] dark:text-[#4fd1c5]' : 'text-slate-700 dark:text-slate-300'"
                  >
                    {{ formatNumber(getMatrixCellValue(w, mRow.key, meta.key)) }}
                  </td>
                </template>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>

    <!-- ==================== MODAL SIMULASI MUTASI STOK (FRONT-END ONLY) ==================== -->
    <ClinicalModal
      :open="showMutationModal"
      title="Catat Mutasi Stok Vaksin (Simulasi Front-End)"
      description="Perubahan hanya disimpan pada state browser saat ini (belum terhubung ke database)."
      maxWidth="max-w-md"
      @close="showMutationModal = false"
    >
      <form @submit.prevent="applySimulationMutation" class="space-y-3 mt-1">
        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
              Wilayah Kerja
            </label>
            <select v-model="mutationForm.wilkerKey" class="clinical-input w-full px-2.5 py-2">
              <option v-for="w in wilkerLedger" :key="w.key" :value="w.key">
                {{ w.label }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
              Jenis Vaksin
            </label>
            <select v-model="mutationForm.vaccineKey" class="clinical-input w-full px-2.5 py-2">
              <option v-for="meta in VACCINE_META" :key="meta.key" :value="meta.key">
                {{ meta.name }}
              </option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
              Jenis Mutasi
            </label>
            <select v-model="mutationForm.type" class="clinical-input w-full px-2.5 py-2">
              <option value="pemakaian">Pemakaian (-)</option>
              <option value="penerimaan">Penerimaan (+)</option>
              <option value="penyaluran">Penyaluran (-)</option>
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
              Jumlah (Vial / Dosis)
            </label>
            <input
              v-model.number="mutationForm.qty"
              type="number"
              min="1"
              required
              class="clinical-input w-full px-2.5 py-2 clinical-num"
            />
          </div>
        </div>

        <div>
          <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
            Keterangan / Referensi (Opsional)
          </label>
          <input
            v-model="mutationForm.note"
            type="text"
            placeholder="Contoh: Layanan Vaksinasi Jemaah / Permintaan Wilker"
            class="clinical-input w-full px-2.5 py-2"
          />
        </div>

        <div
          v-if="mutationError"
          class="p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-[11px] font-medium text-rose-700 dark:text-rose-300"
        >
          {{ mutationError }}
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/80 dark:border-slate-800">
          <button
            type="button"
            @click="showMutationModal = false"
            class="clinical-btn-secondary"
          >
            Batal
          </button>
          <button type="submit" class="clinical-btn-primary">
            Terapkan ke Tampilan
          </button>
        </div>
      </form>
    </ClinicalModal>
  </HybridNavbar>
</template>
