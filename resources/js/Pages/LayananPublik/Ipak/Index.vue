<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import HybridNavbar from '../../../Components/HybridNavbar.vue';
import BaseChart from '../../../Components/BaseChart.vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import {
  Award,
  BarChart3,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Download,
  ExternalLink,
  Eye,
  Filter,
  MessageSquare,
  RotateCcw,
  Search,
  ShieldCheck,
  TrendingUp,
  Users,
} from 'lucide-vue-next';

const props = defineProps({
  ipak: {
    type: Object,
    required: true,
  },
  active_tab: {
    type: String,
    default: 'rekap',
  },
});

const currentTab = ref(props.active_tab || 'rekap');
const respondentViewMode = ref('table'); // 'table' | 'lke'
const showDetailModal = ref(false);
const selectedRespondent = ref(null);

const filterForm = reactive({
  tanggal_awal: props.ipak?.filters?.tanggal_awal || '2026-01-01',
  tanggal_akhir: props.ipak?.filters?.tanggal_akhir || new Date().toISOString().slice(0, 10),
  unit_kerja: props.ipak?.filters?.unit_kerja || '',
  search: props.ipak?.filters?.search || '',
});

watch(
  () => props.ipak?.filters,
  (next) => {
    if (!next) return;
    filterForm.tanggal_awal = next.tanggal_awal || '2026-01-01';
    filterForm.tanggal_akhir = next.tanggal_akhir || new Date().toISOString().slice(0, 10);
    filterForm.unit_kerja = next.unit_kerja || '';
    filterForm.search = next.search || '';
  },
  { deep: true }
);

watch(
  () => props.active_tab,
  (val) => {
    if (val) currentTab.value = val;
  }
);

const tabs = computed(() => [
  { id: 'rekap', label: 'Analitik & Indikator LKE', icon: BarChart3, count: '13 Butir' },
  { id: 'responden', label: 'Responden & Matriks LKE', icon: Users, count: props.ipak?.respondents?.total ?? 0 },
  { id: 'krisan', label: 'Kritik & Saran IPAK', icon: MessageSquare, count: props.ipak?.summary?.krisan_count ?? 0 },
]);

const formatNumber = (val) => new Intl.NumberFormat('id-ID').format(Number(val || 0));
const formatFixed = (val, digits = 2) => Number(val || 0).toFixed(digits);

const applyFilters = (page = 1) => {
  router.get(
    '/layanan-publik/ipak',
    {
      tab: currentTab.value,
      tanggal_awal: filterForm.tanggal_awal,
      tanggal_akhir: filterForm.tanggal_akhir,
      unit_kerja: filterForm.unit_kerja || undefined,
      search: filterForm.search.trim() || undefined,
      page: page > 1 ? page : undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
};

const applyDatePreset = (preset) => {
  const now = new Date();
  const todayStr = now.toISOString().slice(0, 10);
  if (preset === 'year') {
    filterForm.tanggal_awal = `${now.getFullYear()}-01-01`;
    filterForm.tanggal_akhir = todayStr;
  } else if (preset === 'month') {
    filterForm.tanggal_awal = `${todayStr.slice(0, 8)}01`;
    filterForm.tanggal_akhir = todayStr;
  } else if (preset === '30d') {
    const past = new Date(now);
    past.setDate(past.getDate() - 30);
    filterForm.tanggal_awal = past.toISOString().slice(0, 10);
    filterForm.tanggal_akhir = todayStr;
  }
  applyFilters(1);
};

const resetFilters = () => {
  const todayStr = new Date().toISOString().slice(0, 10);
  filterForm.tanggal_awal = '2026-01-01';
  filterForm.tanggal_akhir = todayStr;
  filterForm.unit_kerja = '';
  filterForm.search = '';
  applyFilters(1);
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filterForm.tanggal_awal) params.set('tanggal_awal', filterForm.tanggal_awal);
  if (filterForm.tanggal_akhir) params.set('tanggal_akhir', filterForm.tanggal_akhir);
  if (filterForm.unit_kerja) params.set('unit_kerja', filterForm.unit_kerja);
  if (filterForm.search.trim()) params.set('search', filterForm.search.trim());
  const qs = params.toString();
  return qs ? `/layanan-publik/ipak/export?${qs}` : '/layanan-publik/ipak/export';
});

const openRespondentDetail = (item) => {
  selectedRespondent.value = item;
  showDetailModal.value = true;
};

const p1Questions = computed(() => (props.ipak?.questions || []).filter((q) => q.group === 'p1'));
const p2Questions = computed(() => (props.ipak?.questions || []).filter((q) => q.group === 'p2'));

const getRespondentLkeWeight = (resp, kode, defaultWeight) => {
  const ans = (resp.answers || []).find((a) => a.kode === kode);
  if (!ans) return 0;
  return Number(ans.nilai || 0) > 0 ? Number(defaultWeight || 0) : 0;
};

const getRespondentGroupLkeTotal = (resp, groupQuestions) => {
  return groupQuestions.reduce((sum, q) => sum + getRespondentLkeWeight(resp, q.kode, q.nilai_default), 0);
};

// Charts
const itemChartOption = computed(() => {
  const items = props.ipak?.item_scores || [];
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { top: 18, left: 42, right: 16, bottom: 32 },
    xAxis: {
      type: 'category',
      data: items.map((i) => i.kode),
      axisLabel: { fontSize: 10, fontWeight: 600, color: '#475569' },
      axisLine: { lineStyle: { color: '#cbd5e1' } },
    },
    yAxis: {
      type: 'value',
      min: 60,
      max: 100,
      axisLabel: { fontSize: 11, color: '#64748b', formatter: '{value}%' },
      splitLine: { lineStyle: { color: '#e2e8f0', type: 'dashed' } },
    },
    series: [
      {
        name: 'Indeks Persepsi Aktual (%)',
        type: 'bar',
        barMaxWidth: 24,
        itemStyle: {
          borderRadius: [5, 5, 0, 0],
          color: (params) => {
            const item = items[params.dataIndex];
            return item?.group === 'p1' ? '#00A99D' : '#0284c7';
          },
        },
        data: items.map((i) => Number(i.indeks_persen || 0)),
      },
    ],
  };
});

const monthlyTrendOption = computed(() => {
  const trend = props.ipak?.monthly_trend || [];
  return {
    tooltip: { trigger: 'axis' },
    grid: { top: 18, left: 40, right: 16, bottom: 28 },
    xAxis: {
      type: 'category',
      data: trend.map((m) => m.label),
      axisLabel: { fontSize: 10, color: '#64748b' },
      axisLine: { lineStyle: { color: '#cbd5e1' } },
    },
    yAxis: {
      type: 'value',
      axisLabel: { fontSize: 11, color: '#64748b' },
      splitLine: { lineStyle: { color: '#e2e8f0', type: 'dashed' } },
    },
    series: [
      {
        name: 'Responden IPAK',
        type: 'bar',
        barMaxWidth: 32,
        itemStyle: { borderRadius: [6, 6, 0, 0], color: '#10b981' },
        data: trend.map((m) => Number(m.count || 0)),
      },
    ],
  };
});

const breakdownCards = computed(() => {
  const b = props.ipak?.breakdowns || {};
  const maxOf = (rows) => Math.max(1, ...((rows || []).map((r) => Number(r.count || 0))));
  const sumOf = (rows) => Math.max(1, (rows || []).reduce((acc, r) => acc + Number(r.count || 0), 0));

  const defs = [
    { key: 'tempat_pelayanan', title: 'Tempat Pelayanan', subtitle: 'Distribusi Unit Kerja', accent: 'bg-emerald-500' },
    { key: 'jenis_kelamin', title: 'Jenis Kelamin', subtitle: 'Perempuan vs Laki-Laki', accent: 'bg-sky-500' },
    { key: 'pendidikan', title: 'Pendidikan Terakhir', subtitle: 'Profil Pendidikan Responden', accent: 'bg-indigo-500' },
    { key: 'pekerjaan', title: 'Pekerjaan Responden', subtitle: 'Latar Belakang Profesi', accent: 'bg-[#00A99D]' },
    { key: 'jenis_layanan', title: 'Jenis Layanan', subtitle: 'Layanan yang Dinilai', accent: 'bg-teal-600' },
    { key: 'jenis_pengguna_layanan', title: 'Jenis Pengguna Layanan', subtitle: 'Kategori Pengguna', accent: 'bg-amber-500' },
  ];

  return defs.map((d) => {
    const rows = b[d.key] || [];
    return {
      ...d,
      rows,
      max: maxOf(rows),
      total: sumOf(rows),
    };
  });
});
</script>

<template>
  <Head title="Survei IPAK &amp; Kualitas Pelayanan • Layanan Publik &amp; ZI • BKK Bandung" />

  <HybridNavbar mode="inertia" currentRoute="layanan-publik-ipak">
    <main class="clinical-main">
      <!-- ==================== HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0">
            <ShieldCheck class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Survei Persepsi Anti Korupsi &amp; Kualitas Pelayanan (IPAK)
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/35">
                <Award class="w-3 h-3 text-sky-300" />
                <span>Layanan Publik &amp; ZI</span>
              </span>
              <span
                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-mono font-semibold border"
                :class="ipak.source === 'live'
                  ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/35'
                  : 'bg-amber-500/20 text-amber-200 border-amber-400/35'"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="ipak.source === 'live' ? 'bg-emerald-400 animate-pulse' : 'bg-amber-300'"></span>
                <span>{{ ipak.source === 'live' ? 'Terhubung Database SUKMA' : 'Snapshot Data Lokal' }}</span>
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Evaluasi Zona Integritas LKE (P1-1 s.d. P1-5 Anti Korupsi &amp; P2-1 s.d. P2-8 Kualitas Pelayanan Publik) terhubung langsung dengan database SUKMA.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a
            href="https://sukma.bkkbandung.net/get-responden/ipak"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors"
          >
            <span>Portal SUKMA IPAK</span>
            <ExternalLink class="w-3.5 h-3.5 text-[#99DFD6]" />
          </a>

          <a
            :href="exportUrl"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold transition-colors shadow-xs"
          >
            <Download class="w-3.5 h-3.5" />
            <span>Export Excel (.xlsx)</span>
          </a>
        </div>
      </div>

      <!-- ==================== FILTER TOOLBAR ==================== -->
      <div class="clinical-surface p-3 flex flex-col lg:flex-row lg:items-end justify-between gap-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 flex-1">
          <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
              Dari Tanggal
            </label>
            <input v-model="filterForm.tanggal_awal" type="date" class="clinical-input w-full px-2.5 py-1.5" />
          </div>
          <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
              Sampai Tanggal
            </label>
            <input v-model="filterForm.tanggal_akhir" type="date" class="clinical-input w-full px-2.5 py-1.5" />
          </div>
          <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
              Lokasi Pelayanan (Wilker)
            </label>
            <select v-model="filterForm.unit_kerja" class="clinical-input w-full px-2.5 py-1.5">
              <option value="">Semua Lokasi Pelayanan</option>
              <option v-for="u in ipak.units" :key="u.id" :value="String(u.id)">
                {{ u.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
              Cari Responden / Layanan / Masukan
            </label>
            <div class="relative">
              <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                v-model="filterForm.search"
                type="text"
                placeholder="Nama, layanan, kritik/saran..."
                @keydown.enter.prevent="applyFilters(1)"
                class="clinical-input w-full pl-8 pr-2.5 py-1.5"
              />
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
          <button
            type="button"
            @click="applyDatePreset('year')"
            class="px-2 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
          >
            Tahun 2026
          </button>
          <button
            type="button"
            @click="applyDatePreset('month')"
            class="px-2 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
          >
            Bulan Ini
          </button>
          <button
            type="button"
            @click="applyDatePreset('30d')"
            class="px-2 py-1.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
          >
            30 Hari
          </button>
          <button type="button" @click="applyFilters(1)" class="clinical-btn-primary">
            <Filter class="w-3.5 h-3.5" />
            <span>Terapkan</span>
          </button>
          <button type="button" @click="resetFilters" class="clinical-btn-secondary" title="Reset Filter IPAK" aria-label="Reset Filter IPAK">
            <RotateCcw class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>

      <!-- ==================== 4 EXECUTIVE KPI CARDS ==================== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Total Pengguna Layanan
            </span>
            <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center">
              <Users class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ formatNumber(ipak.summary.total_responden) }}
            </span>
            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 clinical-num">
              P: {{ formatNumber(ipak.summary.perempuan) }} &bull; L: {{ formatNumber(ipak.summary.laki_laki) }}
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Responden survei IPAK terverifikasi pada periode filter
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Persepsi Anti Korupsi (P1)
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60 clinical-num">
              LKE {{ formatFixed(ipak.groups.p1.lke_nilai, 2) }} / 4.00
            </span>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-[#005851] dark:text-[#4fd1c5] clinical-num">
              {{ formatFixed(ipak.groups.p1.indeks_persen, 2) }}%
            </span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
              Skala 4: {{ formatFixed(ipak.groups.p1.indeks_skala_4, 3) }}
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
            Bobot LKE: {{ formatFixed(ipak.groups.p1.lke_bobot, 2) }} / {{ formatFixed(ipak.groups.p1.default_total, 2) }} ({{ formatFixed(ipak.groups.p1.lke_persentase, 1) }}%)
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Kualitas Pelayanan Publik (P2)
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60 clinical-num">
              LKE {{ formatFixed(ipak.groups.p2.lke_nilai, 2) }} / 4.00
            </span>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-sky-700 dark:text-sky-400 clinical-num">
              {{ formatFixed(ipak.groups.p2.indeks_persen, 2) }}%
            </span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
              Skala 4: {{ formatFixed(ipak.groups.p2.indeks_skala_4, 3) }}
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
            Bobot LKE: {{ formatFixed(ipak.groups.p2.lke_bobot, 2) }} / {{ formatFixed(ipak.groups.p2.default_total, 2) }} ({{ formatFixed(ipak.groups.p2.lke_persentase, 1) }}%)
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Indeks Gabungan ZI
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
              <CheckCircle2 class="w-3 h-3" />
              <span>LKE {{ formatFixed(ipak.summary.combined_lke, 2) }}</span>
            </span>
          </div>
          <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ formatFixed(ipak.summary.combined_skala_4, 3) }}
            </span>
            <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
              ({{ formatFixed(ipak.summary.combined_persen, 2) }}%)
            </span>
          </div>
          <div class="text-[11px] font-medium text-slate-600 dark:text-slate-300 truncate" :title="ipak.summary.predikat">
            {{ ipak.summary.predikat }}
          </div>
        </div>
      </div>

      <!-- ==================== MULTI-TAB NAVIGATION ==================== -->
      <div class="clinical-tabs" role="tablist" aria-label="Kategori Survei IPAK">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-selected="currentTab === tab.id"
          @click="currentTab = tab.id"
          class="clinical-tab"
          :class="currentTab === tab.id ? 'clinical-tab-active' : 'clinical-tab-inactive'"
        >
          <component :is="tab.icon" class="w-3.5 h-3.5" />
          <span>{{ tab.label }}</span>
          <span
            class="px-1.5 py-0.2 rounded text-[10px] font-mono clinical-num"
            :class="currentTab === tab.id ? 'bg-white/20 text-white' : 'bg-white/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
          >
            {{ typeof tab.count === 'number' ? formatNumber(tab.count) : tab.count }}
          </span>
        </button>
      </div>

      <!-- ==================== TAB 1: ANALITIK & INDIKATOR LKE ==================== -->
      <div v-if="currentTab === 'rekap'" class="space-y-3">
        <!-- Charts Row -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
          <section class="clinical-surface p-4 xl:col-span-7 flex flex-col gap-2">
            <div class="flex items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                  Capaian 13 Indikator IPAK &amp; Kualitas Pelayanan
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  Hijau Teal: P1-1 s.d. P1-5 (Persepsi Anti Korupsi) &bull; Biru: P2-1 s.d. P2-8 (Kualitas Pelayanan Publik).
                </p>
              </div>
              <TrendingUp class="w-4 h-4 text-[#00A99D] shrink-0" />
            </div>
            <BaseChart :option="itemChartOption" height="230px" />
          </section>

          <section class="clinical-surface p-4 xl:col-span-5 flex flex-col gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Tren Responden IPAK Bulanan
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Jumlah responden survei IPAK per bulan pada rentang tanggal aktif.
              </p>
            </div>
            <BaseChart :option="monthlyTrendOption" height="230px" />
          </section>
        </div>

        <!-- 13 Indikator Table (Bobot LKE + Skor Aktual) -->
        <section class="clinical-surface p-4 flex flex-col gap-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Rincian Nilai Bobot LKE &amp; Skor Aktual Per Indikator
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Sinkron dengan formula LKE SUKMA (Jumlah, Nilai Bobot, Nilai LKE skala 4, Persentase Bobot) serta indeks aktual skala Likert 1&ndash;6.
              </p>
            </div>
          </div>

          <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
            <table class="w-full text-xs border-collapse">
              <thead>
                <tr class="bg-[#004640] text-white text-[11px]">
                  <th class="text-center font-semibold px-2.5 py-2 w-16">Kode</th>
                  <th class="text-left font-semibold px-3 py-2">Dimensi</th>
                  <th class="text-left font-semibold px-3 py-2">Indikator &amp; Pernyataan</th>
                  <th class="text-right font-semibold px-2.5 py-2 clinical-num">Bobot Default</th>
                  <th class="text-right font-semibold px-2.5 py-2 clinical-num">Jumlah LKE</th>
                  <th class="text-right font-semibold px-2.5 py-2 clinical-num">Nilai Bobot</th>
                  <th class="text-right font-semibold px-2.5 py-2 clinical-num">Nilai LKE</th>
                  <th class="text-right font-semibold px-2.5 py-2 clinical-num">% Bobot</th>
                  <th class="text-right font-semibold px-3 py-2 clinical-num">Skor Aktual</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="item in ipak.item_scores" :key="item.kode" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                  <td class="text-center px-2.5 py-2 font-bold">
                    <span
                      class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border"
                      :class="item.group === 'p1'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60'
                        : 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60'"
                    >
                      {{ item.kode }}
                    </span>
                  </td>
                  <td class="px-3 py-2 whitespace-nowrap text-[11px] font-medium text-slate-700 dark:text-slate-300">
                    {{ item.kategori }}
                  </td>
                  <td class="px-3 py-2">
                    <div class="font-semibold text-slate-800 dark:text-slate-100">{{ item.short }}</div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ item.pertanyaan }}</div>
                  </td>
                  <td class="text-right px-2.5 py-2 clinical-num text-slate-700 dark:text-slate-300">{{ formatFixed(item.nilai_default, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num text-slate-700 dark:text-slate-300">{{ formatFixed(item.lke_jumlah, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num font-semibold text-slate-800 dark:text-slate-200">{{ formatFixed(item.lke_bobot, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num font-bold text-[#005851] dark:text-[#4fd1c5]">{{ formatFixed(item.lke_nilai, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num text-slate-700 dark:text-slate-300">{{ formatFixed(item.lke_persentase, 2) }}%</td>
                  <td class="text-right px-3 py-2 clinical-num">
                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ formatFixed(item.indeks_skala_4, 3) }}</span>
                    <span class="text-[10px] text-slate-400 ml-1">({{ formatFixed(item.indeks_persen, 1) }}%)</span>
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr class="bg-amber-50/70 dark:bg-amber-950/25 font-bold border-t-2 border-amber-200 dark:border-amber-800">
                  <td colspan="3" class="px-3 py-2 text-slate-900 dark:text-slate-100">TOTAL PERSEPSI ANTI KORUPSI (P1-1 s.d. P1-5)</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p1.default_total, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p1.lke_jumlah, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p1.lke_bobot, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num text-[#005851] dark:text-[#4fd1c5]">{{ formatFixed(ipak.groups.p1.lke_nilai, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p1.lke_persentase, 2) }}%</td>
                  <td class="text-right px-3 py-2 clinical-num">{{ formatFixed(ipak.groups.p1.indeks_skala_4, 3) }}</td>
                </tr>
                <tr class="bg-amber-50/70 dark:bg-amber-950/25 font-bold border-t border-amber-200/70 dark:border-amber-800/60">
                  <td colspan="3" class="px-3 py-2 text-slate-900 dark:text-slate-100">TOTAL KUALITAS PELAYANAN PUBLIK (P2-1 s.d. P2-8)</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p2.default_total, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p2.lke_jumlah, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p2.lke_bobot, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num text-sky-700 dark:text-sky-400">{{ formatFixed(ipak.groups.p2.lke_nilai, 2) }}</td>
                  <td class="text-right px-2.5 py-2 clinical-num">{{ formatFixed(ipak.groups.p2.lke_persentase, 2) }}%</td>
                  <td class="text-right px-3 py-2 clinical-num">{{ formatFixed(ipak.groups.p2.indeks_skala_4, 3) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </section>

        <!-- 6 Breakdown Panels -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
          <section v-for="card in breakdownCards" :key="card.key" class="clinical-surface p-4 flex flex-col gap-3">
            <div>
              <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ card.title }}</h3>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ card.subtitle }}</p>
            </div>

            <div v-if="card.rows.length" class="space-y-2 max-h-56 overflow-y-auto pr-1">
              <div v-for="(item, idx) in card.rows" :key="idx" class="space-y-1">
                <div class="flex items-center justify-between gap-2 text-xs">
                  <span class="text-slate-700 dark:text-slate-200 truncate" :title="item.label">{{ item.label }}</span>
                  <span class="font-semibold text-slate-900 dark:text-slate-100 clinical-num shrink-0">
                    {{ formatNumber(item.count) }}
                    <span class="text-[10px] font-normal text-slate-400 ml-0.5">({{ Math.round((item.count / card.total) * 100) }}%)</span>
                  </span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="card.accent"
                    :style="{ width: `${Math.max(item.count > 0 ? 4 : 0, Math.round((item.count / card.max) * 100))}%` }"
                  ></div>
                </div>
              </div>
            </div>
            <div v-else class="text-xs text-slate-400 italic py-4 text-center">Belum ada data pada filter ini</div>
          </section>
        </div>
      </div>

      <!-- ==================== TAB 2: RESPONDEN & MATRIKS LKE ==================== -->
      <section v-else-if="currentTab === 'responden'" class="clinical-surface p-4 flex flex-col gap-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
              Responden &amp; Matriks Penilaian LKE IPAK
            </h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Menampilkan {{ formatNumber(ipak.respondents.from) }} &ndash; {{ formatNumber(ipak.respondents.to) }} dari {{ formatNumber(ipak.respondents.total) }} responden.
            </p>
          </div>

          <div class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 p-0.5 rounded-lg self-start sm:self-auto">
            <button
              type="button"
              @click="respondentViewMode = 'table'"
              class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer"
              :class="respondentViewMode === 'table'
                ? 'bg-white dark:bg-[#111820] text-[#005851] dark:text-[#4fd1c5] shadow-xs'
                : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
            >
              Tabel Responden
            </button>
            <button
              type="button"
              @click="respondentViewMode = 'lke'"
              class="px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer"
              :class="respondentViewMode === 'lke'
                ? 'bg-white dark:bg-[#111820] text-[#005851] dark:text-[#4fd1c5] shadow-xs'
                : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
            >
              Matriks LKE (P1 &amp; P2)
            </button>
          </div>
        </div>

        <!-- Mode A: Clean Respondent List -->
        <div v-if="respondentViewMode === 'table'" class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-xs border-collapse">
            <thead>
              <tr class="bg-slate-50 dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border-b border-slate-200/80 dark:border-slate-800 text-[11px]">
                <th class="text-left font-semibold px-3 py-2">Tanggal &amp; Unit</th>
                <th class="text-left font-semibold px-3 py-2">Responden</th>
                <th class="text-left font-semibold px-3 py-2">Profil</th>
                <th class="text-left font-semibold px-3 py-2">Layanan</th>
                <th class="text-center font-semibold px-3 py-2 clinical-num">Rata-Rata (0&ndash;1)</th>
                <th class="text-right font-semibold px-3 py-2">Detail</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="item in ipak.respondents.data" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-3 py-2.5 whitespace-nowrap">
                  <div class="font-semibold text-slate-800 dark:text-slate-200 clinical-num">{{ item.tanggal }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400 max-w-[190px] truncate">{{ item.unit_kerja }}</div>
                </td>
                <td class="px-3 py-2.5">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">{{ item.nama }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ item.no_hp }}</div>
                </td>
                <td class="px-3 py-2.5 text-[11px] text-slate-600 dark:text-slate-300">
                  <div>{{ item.jenis_kelamin }} &bull; {{ item.pendidikan }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ item.pekerjaan }}</div>
                </td>
                <td class="px-3 py-2.5">
                  <div class="text-slate-800 dark:text-slate-200 font-medium max-w-[230px] truncate">{{ item.jenis_layanan }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400 max-w-[230px] truncate">{{ item.jenis_pengguna }}</div>
                </td>
                <td class="text-center px-3 py-2.5">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] border border-[#99DFD6] dark:border-[#00A99D]/40 clinical-num">
                    {{ formatFixed(item.rata_rata, 2) }} ({{ Math.round(item.rata_rata * 100) }}%)
                  </span>
                </td>
                <td class="text-right px-3 py-2.5">
                  <button
                    type="button"
                    @click="openRespondentDetail(item)"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-[#E6F7F5] text-slate-700 hover:text-[#005851] dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-[#00A99D]/20 dark:hover:text-[#4fd1c5] transition-colors cursor-pointer"
                  >
                    <Eye class="w-3.5 h-3.5" />
                    <span>Detail</span>
                  </button>
                </td>
              </tr>
              <tr v-if="!ipak.respondents.data.length">
                <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                  {{ ipak.source === 'snapshot'
                    ? 'Daftar individu responden hanya tersedia saat terhubung langsung ke database SUKMA di server.'
                    : 'Tidak ada data responden IPAK pada filter ini.' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mode B: LKE Matrix View matching Excel reference -->
        <div v-else class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-[11px] border-collapse">
            <thead>
              <tr class="bg-sky-100/80 dark:bg-sky-950/50 text-slate-900 dark:text-slate-100 border-b border-slate-200 dark:border-slate-700">
                <th rowspan="2" class="px-2 py-2 border-r border-slate-200 dark:border-slate-700 text-center">No</th>
                <th rowspan="2" class="px-2.5 py-2 border-r border-slate-200 dark:border-slate-700 text-left">Responden</th>
                <th :colspan="p1Questions.length" class="px-2 py-1.5 border-r border-slate-200 dark:border-slate-700 text-center font-bold">Persepsi Anti Korupsi</th>
                <th rowspan="2" class="px-2 py-2 border-r border-slate-200 dark:border-slate-700 text-center font-bold">Total</th>
                <th :colspan="p2Questions.length" class="px-2 py-1.5 border-r border-slate-200 dark:border-slate-700 text-center font-bold">Kualitas Pelayanan Publik</th>
                <th rowspan="2" class="px-2 py-2 text-center font-bold">Total</th>
              </tr>
              <tr class="bg-sky-50/70 dark:bg-sky-950/30 text-slate-700 dark:text-slate-200 border-b border-slate-200 dark:border-slate-700">
                <th v-for="q in p1Questions" :key="q.kode" class="px-1.5 py-1 border-r border-slate-200/70 dark:border-slate-700 text-center clinical-num">
                  <div>{{ q.kode }}</div>
                  <div class="text-[9px] text-slate-400">({{ q.nilai_default }})</div>
                </th>
                <th v-for="q in p2Questions" :key="q.kode" class="px-1.5 py-1 border-r border-slate-200/70 dark:border-slate-700 text-center clinical-num">
                  <div>{{ q.kode }}</div>
                  <div class="text-[9px] text-slate-400">({{ q.nilai_default }})</div>
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="(item, idx) in ipak.respondents.data" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-2 py-1.5 text-center clinical-num border-r border-slate-200/60 dark:border-slate-800">{{ idx + 1 }}</td>
                <td class="px-2.5 py-1.5 font-medium text-slate-800 dark:text-slate-200 border-r border-slate-200/60 dark:border-slate-800 whitespace-nowrap">
                  R{{ idx + 1 }} &bull; {{ item.nama }}
                </td>
                <td v-for="q in p1Questions" :key="`${item.id}-${q.kode}`" class="px-1.5 py-1.5 text-center clinical-num border-r border-slate-200/60 dark:border-slate-800">
                  {{ formatFixed(getRespondentLkeWeight(item, q.kode, q.nilai_default), 1) }}
                </td>
                <td class="px-2 py-1.5 text-center clinical-num font-bold text-[#005851] dark:text-[#4fd1c5] border-r border-slate-200/60 dark:border-slate-800">
                  {{ formatFixed(getRespondentGroupLkeTotal(item, p1Questions), 1) }}
                </td>
                <td v-for="q in p2Questions" :key="`${item.id}-${q.kode}`" class="px-1.5 py-1.5 text-center clinical-num border-r border-slate-200/60 dark:border-slate-800">
                  {{ formatFixed(getRespondentLkeWeight(item, q.kode, q.nilai_default), 1) }}
                </td>
                <td class="px-2 py-1.5 text-center clinical-num font-bold text-sky-700 dark:text-sky-400">
                  {{ formatFixed(getRespondentGroupLkeTotal(item, p2Questions), 1) }}
                </td>
              </tr>
              <tr v-if="!ipak.respondents.data.length">
                <td :colspan="4 + p1Questions.length + p2Questions.length" class="px-4 py-8 text-center text-xs text-slate-500">
                  Belum ada data matriks LKE pada filter ini.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="ipak.respondents.last_page > 1" class="flex items-center justify-between gap-2 pt-1">
          <span class="text-xs text-slate-500 dark:text-slate-400 clinical-num">
            Halaman {{ ipak.respondents.current_page }} dari {{ ipak.respondents.last_page }}
          </span>
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              :disabled="ipak.respondents.current_page <= 1"
              @click="applyFilters(ipak.respondents.current_page - 1)"
              class="clinical-btn-secondary disabled:opacity-40 disabled:cursor-not-allowed"
              aria-label="Halaman Sebelumnya"
              title="Halaman Sebelumnya"
            >
              <ChevronLeft class="w-3.5 h-3.5" />
              <span>Sebelumnya</span>
            </button>
            <button
              type="button"
              :disabled="ipak.respondents.current_page >= ipak.respondents.last_page"
              @click="applyFilters(ipak.respondents.current_page + 1)"
              class="clinical-btn-secondary disabled:opacity-40 disabled:cursor-not-allowed"
              aria-label="Halaman Berikutnya"
              title="Halaman Berikutnya"
            >
              <span>Berikutnya</span>
              <ChevronRight class="w-3.5 h-3.5" />
            </button>
          </div>
        </div>
      </section>

      <!-- ==================== TAB 3: KRITIK & SARAN IPAK ==================== -->
      <section v-else class="clinical-surface p-4 flex flex-col gap-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
            Kritik &amp; Saran Pengguna Layanan (IPAK)
          </h2>
          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Aspirasi dan masukan integritas pelayanan dari responden IPAK.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
          <div
            v-for="k in ipak.krisan_list"
            :key="k.id"
            class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-[#16202a] p-3 space-y-1.5"
          >
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <div class="font-bold text-slate-800 dark:text-slate-100">
                {{ k.nama }}
                <span class="font-normal text-slate-500 dark:text-slate-400">&bull; {{ k.jenis_layanan }}</span>
              </div>
              <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ k.tanggal }}</span>
            </div>
            <div class="text-[10px] font-semibold text-[#005851] dark:text-[#4fd1c5]">{{ k.unit_kerja }}</div>
            <div v-if="k.kritik && k.kritik !== '-'" class="text-xs text-slate-700 dark:text-slate-200">
              <span class="font-semibold text-rose-700 dark:text-rose-400">Kritik:</span> {{ k.kritik }}
            </div>
            <div v-if="k.saran && k.saran !== '-'" class="text-xs text-slate-700 dark:text-slate-200">
              <span class="font-semibold text-emerald-700 dark:text-emerald-400">Saran:</span> {{ k.saran }}
            </div>
          </div>

          <div v-if="!ipak.krisan_list.length" class="md:col-span-2 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
            Belum ada kritik dan saran tertulis pada survei IPAK di periode ini.
          </div>
        </div>
      </section>
    </main>

    <!-- ==================== MODAL DETAIL JAWABAN IPAK ==================== -->
    <ClinicalModal
      :open="showDetailModal"
      :title="`Detail Kuisioner IPAK — ${selectedRespondent?.nama || 'Responden'}`"
      :description="`${selectedRespondent?.unit_kerja || '-'} • ${selectedRespondent?.tanggal || ''}`"
      maxWidth="max-w-2xl"
      @close="showDetailModal = false"
    >
      <div v-if="selectedRespondent" class="space-y-3 mt-1">
        <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-xs border-collapse">
            <thead>
              <tr class="bg-[#004640] text-white text-[11px]">
                <th class="text-center px-2.5 py-2 w-16">Kode</th>
                <th class="text-left px-3 py-2">Pernyataan Indikator</th>
                <th class="text-center px-2.5 py-2 clinical-num">Pilihan (1&ndash;6)</th>
                <th class="text-center px-2.5 py-2 clinical-num">Skor (0&ndash;1)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="ans in selectedRespondent.answers" :key="ans.kode">
                <td class="text-center px-2.5 py-2 font-bold text-[#005851] dark:text-[#4fd1c5]">{{ ans.kode }}</td>
                <td class="px-3 py-2 text-slate-800 dark:text-slate-200">{{ ans.unsur }}</td>
                <td class="text-center px-2.5 py-2 text-slate-600 dark:text-slate-300">{{ ans.label || '-' }}</td>
                <td class="text-center px-2.5 py-2 font-bold clinical-num text-slate-900 dark:text-slate-100">{{ formatFixed(ans.nilai, 2) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex justify-end pt-1">
          <button type="button" @click="showDetailModal = false" class="clinical-btn-secondary">Tutup</button>
        </div>
      </div>
    </ClinicalModal>
  </HybridNavbar>
</template>
