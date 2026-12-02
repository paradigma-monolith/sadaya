<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import HybridNavbar from '../../../Components/HybridNavbar.vue';
import BaseChart from '../../../Components/BaseChart.vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import {
  Award,
  BarChart3,
  Building2,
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
  Smile,
  Star,
  TrendingUp,
  Users,
} from 'lucide-vue-next';

const props = defineProps({
  skm: {
    type: Object,
    required: true,
  },
  active_tab: {
    type: String,
    default: 'rekap',
  },
});

const currentTab = ref(props.active_tab || 'rekap');
const showDetailModal = ref(false);
const selectedRespondent = ref(null);

const filterForm = reactive({
  tanggal_awal: props.skm?.filters?.tanggal_awal || '2026-01-01',
  tanggal_akhir: props.skm?.filters?.tanggal_akhir || new Date().toISOString().slice(0, 10),
  unit_kerja: props.skm?.filters?.unit_kerja || '',
  search: props.skm?.filters?.search || '',
});

watch(
  () => props.skm?.filters,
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
  { id: 'rekap', label: 'Analitik & Rekap SKM', icon: BarChart3, count: '9 Unsur' },
  { id: 'responden', label: 'Data Responden', icon: Users, count: props.skm?.respondents?.total ?? 0 },
  { id: 'krisan', label: 'Kritik, Saran & Petugas', icon: MessageSquare, count: props.skm?.summary?.krisan_count ?? 0 },
]);

const formatNumber = (val) => new Intl.NumberFormat('id-ID').format(Number(val || 0));
const formatFixed = (val, digits = 3) => Number(val || 0).toFixed(digits);

const mutuBadgeClass = (mutu) => {
  if (mutu === 'A') return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60';
  if (mutu === 'B') return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60';
  if (mutu === 'C') return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60';
  if (mutu === 'D') return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60';
  return 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
};

const applyFilters = (page = 1) => {
  router.get(
    '/layanan-publik/skm',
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

const switchTab = (tabId) => {
  currentTab.value = tabId;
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
  return qs ? `/layanan-publik/skm/export?${qs}` : '/layanan-publik/skm/export';
});

const openRespondentDetail = (item) => {
  selectedRespondent.value = item;
  showDetailModal.value = true;
};

// Charts
const unsurBarOption = computed(() => {
  const scores = props.skm?.unsur_scores || [];
  return {
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
    },
    grid: { top: 18, left: 42, right: 20, bottom: 26 },
    xAxis: {
      type: 'category',
      data: scores.map((u) => u.no),
      axisLabel: { fontSize: 11, fontWeight: 600, color: '#475569' },
      axisLine: { lineStyle: { color: '#cbd5e1' } },
    },
    yAxis: {
      type: 'value',
      min: 60,
      max: 100,
      axisLabel: { fontSize: 11, color: '#64748b' },
      splitLine: { lineStyle: { color: '#e2e8f0', type: 'dashed' } },
    },
    series: [
      {
        name: 'Indeks Konversi',
        type: 'bar',
        barMaxWidth: 28,
        itemStyle: {
          borderRadius: [6, 6, 0, 0],
          color: (params) => {
            const val = Number(params.value || 0);
            if (val >= 88.31) return '#00A99D';
            if (val >= 76.61) return '#0284c7';
            return '#d97706';
          },
        },
        data: scores.map((u) => Number(u.indeks_konversi || 0)),
      },
    ],
  };
});

const monthlyTrendOption = computed(() => {
  const trend = props.skm?.monthly_trend || [];
  return {
    tooltip: { trigger: 'axis' },
    grid: { top: 18, left: 42, right: 16, bottom: 28 },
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
        name: 'Responden SKM',
        type: 'line',
        smooth: 0.3,
        symbol: 'circle',
        symbolSize: 7,
        lineStyle: { width: 2.5, color: '#0284c7' },
        itemStyle: { color: '#0284c7' },
        areaStyle: { color: 'rgba(2, 132, 199, 0.10)' },
        data: trend.map((m) => Number(m.count || 0)),
      },
    ],
  };
});

const breakdownCards = computed(() => {
  const b = props.skm?.breakdowns || {};
  const maxOf = (rows) => Math.max(1, ...((rows || []).map((r) => Number(r.count || 0))));
  const sumOf = (rows) => Math.max(1, (rows || []).reduce((acc, r) => acc + Number(r.count || 0), 0));

  const defs = [
    { key: 'tempat_pelayanan', title: 'Tempat Pelayanan', subtitle: 'Distribusi 7 Unit Kerja', accent: 'bg-[#00A99D]' },
    { key: 'jenis_kelamin', title: 'Jenis Kelamin', subtitle: 'Komposisi Responden', accent: 'bg-sky-500' },
    { key: 'pendidikan', title: 'Pendidikan Terakhir', subtitle: 'Profil Tingkat Pendidikan', accent: 'bg-indigo-500' },
    { key: 'pekerjaan', title: 'Pekerjaan Responden', subtitle: 'Latar Belakang Profesi', accent: 'bg-emerald-500' },
    { key: 'jenis_layanan', title: 'Jenis Layanan', subtitle: 'Layanan yang Dinilai', accent: 'bg-teal-600' },
    { key: 'jenis_pengguna_layanan', title: 'Jenis Pengguna Layanan', subtitle: 'Kategori Penerima Layanan', accent: 'bg-amber-500' },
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
  <Head title="Survey Kepuasan Masyarakat (SKM) • Layanan Publik & ZI • BKK Bandung" />

  <HybridNavbar mode="inertia" currentRoute="layanan-publik-skm">
    <main class="clinical-main">
      <!-- ==================== HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0">
            <Smile class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Survey Kepuasan Masyarakat (SKM)
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/35">
                <Award class="w-3 h-3 text-sky-300" />
                <span>Layanan Publik &amp; ZI</span>
              </span>
              <span
                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-mono font-semibold border"
                :class="skm.source === 'live'
                  ? 'bg-emerald-500/20 text-emerald-200 border-emerald-400/35'
                  : 'bg-amber-500/20 text-amber-200 border-amber-400/35'"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="skm.source === 'live' ? 'bg-emerald-400 animate-pulse' : 'bg-amber-300'"></span>
                <span>{{ skm.source === 'live' ? 'Terhubung Database SUKMA' : 'Snapshot Data Lokal' }}</span>
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Indeks Kepuasan Masyarakat 9 Unsur Pelayanan (PermenpanRB No. 14/2017), Evaluasi Petugas &amp; Aspirasi Pengguna Layanan BKK Kelas I Bandung.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a
            href="https://sukma.bkkbandung.net/get-responden/skm"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors"
          >
            <span>Portal SUKMA</span>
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
              <option v-for="u in skm.units" :key="u.id" :value="String(u.id)">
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
          <button type="button" @click="resetFilters" class="clinical-btn-secondary" title="Reset Filter" aria-label="Reset Filter SKM">
            <RotateCcw class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>

      <!-- ==================== EXECUTIVE KPI CARDS ==================== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Nilai SKM Unit Pelayanan
            </span>
            <span
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border"
              :class="mutuBadgeClass(skm.summary.ikm_mutu)"
            >
              <CheckCircle2 class="w-3 h-3" />
              <span>Mutu {{ skm.summary.ikm_mutu }} &bull; {{ skm.summary.ikm_kategori }}</span>
            </span>
          </div>
          <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold text-[#005851] dark:text-[#4fd1c5] clinical-num">
              {{ formatFixed(skm.summary.ikm_score, 3) }}
            </span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
              (Tertimbang: {{ formatFixed(skm.summary.total_tertimbang, 3) }})
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Skala Konversi PermenpanRB No. 14/2017 (0 &ndash; 100)
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Jumlah Responden SKM
            </span>
            <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center">
              <Users class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline justify-between gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ formatNumber(skm.summary.total_responden) }}
            </span>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 clinical-num">
              IPAK: {{ formatNumber(skm.summary.total_ipak) }}
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Pengguna jasa yang mengisi survei pada periode terpilih
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Capaian Unsur Pelayanan
            </span>
            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
              <TrendingUp class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="space-y-1 text-xs">
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500 dark:text-slate-400 truncate">
                Tertinggi: <strong class="text-emerald-700 dark:text-emerald-400">{{ skm.summary.highest_unsur?.no || '-' }}</strong>
              </span>
              <span class="font-bold text-slate-900 dark:text-slate-100 clinical-num">
                {{ formatFixed(skm.summary.highest_unsur?.indeks_konversi || 0, 2) }}
              </span>
            </div>
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500 dark:text-slate-400 truncate">
                Prioritas: <strong class="text-amber-700 dark:text-amber-400">{{ skm.summary.lowest_unsur?.no || '-' }}</strong>
              </span>
              <span class="font-bold text-slate-900 dark:text-slate-100 clinical-num">
                {{ formatFixed(skm.summary.lowest_unsur?.indeks_konversi || 0, 2) }}
              </span>
            </div>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
            {{ skm.summary.lowest_unsur?.unsur || 'Evaluasi unsur pelayanan' }}
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Aspirasi &amp; Rating Petugas
            </span>
            <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
              <Star class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="flex items-baseline gap-3">
            <div>
              <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
                {{ formatNumber(skm.summary.krisan_count) }}
              </span>
              <span class="text-[11px] text-slate-500 dark:text-slate-400 ml-1">Masukan</span>
            </div>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 clinical-num">
            Penilaian Petugas Terekam: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(skm.summary.rating_count) }}</strong>
          </div>
        </div>
      </div>

      <!-- ==================== MULTI-TAB NAVIGATION ==================== -->
      <div class="clinical-tabs" role="tablist" aria-label="Kategori Survei Kepuasan Masyarakat">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-selected="currentTab === tab.id"
          @click="switchTab(tab.id)"
          class="clinical-tab"
          :class="currentTab === tab.id ? 'clinical-tab-active' : 'clinical-tab-inactive'"
        >
          <component :is="tab.icon" class="w-3.5 h-3.5" />
          <span>{{ tab.label }}</span>
          <span
            class="px-1.5 py-0.2 rounded text-[10px] font-mono clinical-num"
            :class="currentTab === tab.id
              ? 'bg-white/20 text-white'
              : 'bg-white/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
          >
            {{ typeof tab.count === 'number' ? formatNumber(tab.count) : tab.count }}
          </span>
        </button>
      </div>

      <!-- ==================== TAB 1: ANALITIK & REKAP SKM ==================== -->
      <div v-if="currentTab === 'rekap'" class="space-y-3">
        <!-- Charts Row -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
          <section class="clinical-surface p-4 xl:col-span-7 flex flex-col gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Indeks Konversi Per Unsur Pelayanan (U1 &ndash; U9)
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Perbandingan capaian mutu per unsur berdasarkan PermenpanRB No. 14 Tahun 2017.
              </p>
            </div>
            <BaseChart :option="unsurBarOption" height="230px" />
          </section>

          <section class="clinical-surface p-4 xl:col-span-5 flex flex-col gap-2">
            <div>
              <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                Tren Partisipasi Responden Bulanan
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Jumlah pengisian survei SKM per bulan pada rentang tanggal filter.
              </p>
            </div>
            <BaseChart :option="monthlyTrendOption" height="230px" />
          </section>
        </div>

        <!-- Nilai Aktual NRR U1-U9 & Tabel Interval PermenpanRB -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-3">
          <section class="clinical-surface p-4 xl:col-span-8 flex flex-col gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                  Nilai Aktual Kepuasan Masyarakat &amp; NRR Per Unsur
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  Rekapitulasi total skor, Nilai Rata-Rata (NRR), NRR Tertimbang (&times; 0,11), dan Indeks Konversi (&times; 25).
                </p>
              </div>
              <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 border border-[#99DFD6] dark:border-[#00A99D]/40">
                <span class="text-[11px] font-semibold text-[#005851] dark:text-[#4fd1c5]">SKM Unit:</span>
                <span class="text-sm font-bold text-[#005851] dark:text-[#4fd1c5] clinical-num">{{ formatFixed(skm.summary.ikm_score, 3) }}</span>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border" :class="mutuBadgeClass(skm.summary.ikm_mutu)">
                  {{ skm.summary.ikm_kategori }}
                </span>
              </div>
            </div>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
              <table class="w-full text-xs border-collapse">
                <thead>
                  <tr class="bg-[#004640] text-white text-[11px]">
                    <th class="text-center font-semibold px-2.5 py-2 w-12">Kode</th>
                    <th class="text-left font-semibold px-3 py-2">Unsur Pelayanan</th>
                    <th class="text-right font-semibold px-2.5 py-2 clinical-num">Total Nilai</th>
                    <th class="text-right font-semibold px-2.5 py-2 clinical-num">NRR</th>
                    <th class="text-right font-semibold px-2.5 py-2 clinical-num">Tertimbang</th>
                    <th class="text-right font-semibold px-2.5 py-2 clinical-num">Konversi</th>
                    <th class="text-center font-semibold px-2.5 py-2">Mutu</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-for="u in skm.unsur_scores" :key="u.no" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                    <td class="text-center px-2.5 py-2 font-bold text-[#005851] dark:text-[#4fd1c5]">
                      {{ u.no }}
                    </td>
                    <td class="px-3 py-2">
                      <div class="font-semibold text-slate-800 dark:text-slate-100">{{ u.unsur }}</div>
                      <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ u.question }}</div>
                    </td>
                    <td class="text-right px-2.5 py-2 clinical-num text-slate-700 dark:text-slate-300">
                      {{ formatNumber(u.total_nilai) }}
                    </td>
                    <td class="text-right px-2.5 py-2 clinical-num font-semibold text-slate-800 dark:text-slate-200">
                      {{ formatFixed(u.nrr, 3) }}
                    </td>
                    <td class="text-right px-2.5 py-2 clinical-num text-slate-600 dark:text-slate-300">
                      {{ formatFixed(u.nrr_tertimbang, 3) }}
                    </td>
                    <td class="text-right px-2.5 py-2 clinical-num font-bold text-slate-900 dark:text-slate-100">
                      {{ formatFixed(u.indeks_konversi, 2) }}
                    </td>
                    <td class="text-center px-2.5 py-2">
                      <span class="inline-flex items-center justify-center w-6 h-6 rounded-md text-[11px] font-bold border" :class="mutuBadgeClass(u.mutu)">
                        {{ u.mutu }}
                      </span>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr class="bg-emerald-50/80 dark:bg-emerald-950/40 border-t-2 border-emerald-200 dark:border-emerald-800 font-bold">
                    <td colspan="4" class="px-3 py-2.5 text-xs text-[#005851] dark:text-[#4fd1c5]">
                      SKM UNIT PELAYANAN (AKUMULASI 9 UNSUR)
                    </td>
                    <td class="text-right px-2.5 py-2.5 text-xs clinical-num text-[#005851] dark:text-[#4fd1c5]">
                      {{ formatFixed(skm.summary.total_tertimbang, 3) }}
                    </td>
                    <td class="text-right px-2.5 py-2.5 text-sm clinical-num text-[#005851] dark:text-[#4fd1c5]">
                      {{ formatFixed(skm.summary.ikm_score, 3) }}
                    </td>
                    <td class="text-center px-2.5 py-2.5">
                      <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border" :class="mutuBadgeClass(skm.summary.ikm_mutu)">
                        {{ skm.summary.ikm_mutu }}
                      </span>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </section>

          <!-- Tabel Konversi Mutu Pelayanan -->
          <section class="clinical-surface p-4 xl:col-span-4 flex flex-col justify-between gap-3">
            <div class="space-y-3">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                  Pedoman Kategori Mutu Pelayanan
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                  Nilai Interval (NI) &amp; Nilai Interval Konversi (NIK) PermenpanRB No. 14 Tahun 2017.
                </p>
              </div>

              <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
                <table class="w-full text-[11px] border-collapse">
                  <thead>
                    <tr class="bg-slate-50 dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                      <th class="text-center font-semibold px-2 py-2">Nilai</th>
                      <th class="text-left font-semibold px-2 py-2">Interval (NI)</th>
                      <th class="text-left font-semibold px-2 py-2">Konversi (NIK)</th>
                      <th class="text-center font-semibold px-2 py-2">Mutu</th>
                      <th class="text-left font-semibold px-2 py-2">Kinerja Unit</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <tr
                      v-for="row in skm.conversion_scale"
                      :key="row.nilai"
                      :class="row.mutu === skm.summary.ikm_mutu ? 'bg-[#E6F7F5]/80 dark:bg-[#00A99D]/15 font-semibold' : ''"
                    >
                      <td class="text-center px-2 py-2 clinical-num text-slate-800 dark:text-slate-200">{{ row.nilai }}</td>
                      <td class="px-2 py-2 clinical-num text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ row.interval }}</td>
                      <td class="px-2 py-2 clinical-num text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ row.konversi }}</td>
                      <td class="text-center px-2 py-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded text-[10px] font-bold border" :class="mutuBadgeClass(row.mutu)">
                          {{ row.mutu }}
                        </span>
                      </td>
                      <td class="px-2 py-2 text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ row.kinerja }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="rounded-xl bg-slate-50/90 dark:bg-[#16202a] border border-slate-200/80 dark:border-slate-800 p-3 text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
              <div class="font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                <Building2 class="w-3.5 h-3.5 text-[#00A99D]" />
                <span>Metodologi Penghitungan SUKMA</span>
              </div>
              <p class="leading-relaxed">
                Setiap unsur dinilai pada skala <strong>1 &ndash; 4</strong>, kemudian dikalikan bobot nilai rata-rata tertimbang <strong>0,11</strong> dan faktor konversi <strong>25</strong> untuk memperoleh Indeks Kepuasan Masyarakat (IKM).
              </p>
            </div>
          </section>
        </div>

        <!-- 6 Breakdown Panels -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
          <section v-for="card in breakdownCards" :key="card.key" class="clinical-surface p-4 flex flex-col gap-3">
            <div>
              <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ card.title }}</h3>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ card.subtitle }}</p>
            </div>

            <div v-if="card.rows.length" class="space-y-2 max-h-64 overflow-y-auto pr-1">
              <div v-for="(item, idx) in card.rows" :key="idx" class="space-y-1">
                <div class="flex items-center justify-between gap-2 text-xs">
                  <span class="text-slate-700 dark:text-slate-200 truncate" :title="item.label">
                    {{ item.label }}
                  </span>
                  <span class="font-semibold text-slate-900 dark:text-slate-100 clinical-num shrink-0">
                    {{ formatNumber(item.count) }}
                    <span class="text-[10px] font-normal text-slate-400 ml-0.5">
                      ({{ Math.round((item.count / card.total) * 100) }}%)
                    </span>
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
            <div v-else class="text-xs text-slate-400 italic py-4 text-center">
              Belum ada data pada filter ini
            </div>
          </section>
        </div>
      </div>

      <!-- ==================== TAB 2: DATA RESPONDEN ==================== -->
      <section v-else-if="currentTab === 'responden'" class="clinical-surface p-4 flex flex-col gap-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
              Daftar Responden Survei Kepuasan Masyarakat
            </h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Menampilkan {{ formatNumber(skm.respondents.from) }} &ndash; {{ formatNumber(skm.respondents.to) }} dari {{ formatNumber(skm.respondents.total) }} responden.
            </p>
          </div>
        </div>

        <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-xs border-collapse">
            <thead>
              <tr class="bg-slate-50 dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border-b border-slate-200/80 dark:border-slate-800 text-[11px]">
                <th class="text-left font-semibold px-3 py-2">Tanggal &amp; Unit</th>
                <th class="text-left font-semibold px-3 py-2">Responden</th>
                <th class="text-left font-semibold px-3 py-2">Profil</th>
                <th class="text-left font-semibold px-3 py-2">Layanan &amp; Pengguna</th>
                <th class="text-center font-semibold px-3 py-2 clinical-num">Rata-Rata</th>
                <th class="text-right font-semibold px-3 py-2">Detail</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="item in skm.respondents.data" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-3 py-2.5 whitespace-nowrap">
                  <div class="font-semibold text-slate-800 dark:text-slate-200 clinical-num">{{ item.tanggal }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400 max-w-[190px] truncate" :title="item.unit_kerja">
                    {{ item.unit_kerja }}
                  </div>
                </td>
                <td class="px-3 py-2.5">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">{{ item.nama }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ item.no_hp }} &bull; {{ item.email }}</div>
                </td>
                <td class="px-3 py-2.5 text-[11px] text-slate-600 dark:text-slate-300">
                  <div>{{ item.jenis_kelamin }} &bull; {{ item.pendidikan }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ item.pekerjaan }}</div>
                </td>
                <td class="px-3 py-2.5">
                  <div class="text-slate-800 dark:text-slate-200 font-medium max-w-[240px] truncate" :title="item.jenis_layanan">
                    {{ item.jenis_layanan }}
                  </div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400 max-w-[240px] truncate" :title="item.jenis_pengguna">
                    {{ item.jenis_pengguna }}
                  </div>
                </td>
                <td class="text-center px-3 py-2.5">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] border border-[#99DFD6] dark:border-[#00A99D]/40 clinical-num">
                    {{ formatFixed(item.rata_rata, 2) }} / 4.00
                  </span>
                </td>
                <td class="text-right px-3 py-2.5 whitespace-nowrap">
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
              <tr v-if="!skm.respondents.data.length">
                <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                  {{ skm.source === 'snapshot'
                    ? 'Daftar individu responden hanya tersedia saat terhubung langsung ke database SUKMA di server.'
                    : 'Tidak ada data responden SKM yang sesuai dengan filter.' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination Controls -->
        <div v-if="skm.respondents.last_page > 1" class="flex items-center justify-between gap-2 pt-1">
          <span class="text-xs text-slate-500 dark:text-slate-400 clinical-num">
            Halaman {{ skm.respondents.current_page }} dari {{ skm.respondents.last_page }}
          </span>
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              :disabled="skm.respondents.current_page <= 1"
              @click="applyFilters(skm.respondents.current_page - 1)"
              class="clinical-btn-secondary disabled:opacity-40 disabled:cursor-not-allowed"
              aria-label="Halaman Sebelumnya"
              title="Halaman Sebelumnya"
            >
              <ChevronLeft class="w-3.5 h-3.5" />
              <span>Sebelumnya</span>
            </button>
            <button
              type="button"
              :disabled="skm.respondents.current_page >= skm.respondents.last_page"
              @click="applyFilters(skm.respondents.current_page + 1)"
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

      <!-- ==================== TAB 3: KRITIK, SARAN & PENILAIAN PETUGAS ==================== -->
      <div v-else class="grid grid-cols-1 xl:grid-cols-12 gap-3">
        <!-- Rekap Rating Petugas -->
        <section class="clinical-surface p-4 xl:col-span-6 flex flex-col gap-3">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
              Rekapitulasi Penilaian Petugas Layanan
            </h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Akumulasi rating bintang (1 &ndash; 5) dari pengguna layanan di seluruh unit kerja.
            </p>
          </div>

          <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
            <table class="w-full text-xs border-collapse">
              <thead>
                <tr class="bg-slate-50 dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border-b border-slate-200/80 dark:border-slate-800 text-[11px]">
                  <th class="text-left font-semibold px-3 py-2">Nama Petugas</th>
                  <th class="text-right font-semibold px-2 py-2 clinical-num">Responden</th>
                  <th class="text-right font-semibold px-2 py-2 clinical-num">5★</th>
                  <th class="text-right font-semibold px-2 py-2 clinical-num">4★</th>
                  <th class="text-right font-semibold px-2 py-2 clinical-num">&le;3★</th>
                  <th class="text-right font-semibold px-3 py-2 clinical-num">Skor</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="o in skm.officer_ratings" :key="o.id_data_pegawai" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                  <td class="px-3 py-2 font-semibold text-slate-800 dark:text-slate-100">
                    {{ o.nama_pegawai }}
                  </td>
                  <td class="text-right px-2 py-2 clinical-num text-slate-700 dark:text-slate-300">
                    {{ formatNumber(o.jumlah_responden) }}
                  </td>
                  <td class="text-right px-2 py-2 clinical-num text-emerald-700 dark:text-emerald-400">
                    {{ formatNumber(o.bintang_5) }}
                  </td>
                  <td class="text-right px-2 py-2 clinical-num text-sky-700 dark:text-sky-400">
                    {{ formatNumber(o.bintang_4) }}
                  </td>
                  <td class="text-right px-2 py-2 clinical-num text-slate-500 dark:text-slate-400">
                    {{ formatNumber(o.bintang_3 + o.bintang_2 + o.bintang_1) }}
                  </td>
                  <td class="text-right px-3 py-2 clinical-num">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60">
                      <Star class="w-3 h-3 fill-current" />
                      <span>{{ formatFixed(o.rata_rata, 2) }}</span>
                    </span>
                  </td>
                </tr>
                <tr v-if="!skm.officer_ratings.length">
                  <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Belum ada data penilaian petugas pada periode ini.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Kritik & Saran -->
        <section class="clinical-surface p-4 xl:col-span-6 flex flex-col gap-3">
          <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
              Kritik &amp; Saran Pengunjung Layanan
            </h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Masukan tertulis terbaru dari responden SKM (maksimal 50 entri terbaru).
            </p>
          </div>

          <div class="space-y-2.5 max-h-[520px] overflow-y-auto pr-1">
            <div
              v-for="k in skm.krisan_list"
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
              <div class="text-[10px] font-semibold text-[#005851] dark:text-[#4fd1c5]">
                {{ k.unit_kerja }}
              </div>
              <div v-if="k.kritik && k.kritik !== '-'" class="text-xs text-slate-700 dark:text-slate-200">
                <span class="font-semibold text-rose-700 dark:text-rose-400">Kritik:</span> {{ k.kritik }}
              </div>
              <div v-if="k.saran && k.saran !== '-'" class="text-xs text-slate-700 dark:text-slate-200">
                <span class="font-semibold text-emerald-700 dark:text-emerald-400">Saran:</span> {{ k.saran }}
              </div>
            </div>

            <div v-if="!skm.krisan_list.length" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
              Belum ada kritik &amp; saran tertulis pada filter ini.
            </div>
          </div>
        </section>
      </div>
    </main>

    <!-- ==================== MODAL DETAIL JAWABAN RESPONDEN ==================== -->
    <ClinicalModal
      :open="showDetailModal"
      :title="`Detail Kuisioner SKM — ${selectedRespondent?.nama || 'Responden'}`"
      :description="`${selectedRespondent?.unit_kerja || '-'} • ${selectedRespondent?.tanggal || ''}`"
      maxWidth="max-w-2xl"
      @close="showDetailModal = false"
    >
      <div v-if="selectedRespondent" class="space-y-3 mt-1">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-[#16202a] border border-slate-200/80 dark:border-slate-800 text-[11px]">
          <div>
            <span class="text-slate-500 dark:text-slate-400 block">Pendidikan</span>
            <strong class="text-slate-800 dark:text-slate-200">{{ selectedRespondent.pendidikan }}</strong>
          </div>
          <div>
            <span class="text-slate-500 dark:text-slate-400 block">Pekerjaan</span>
            <strong class="text-slate-800 dark:text-slate-200">{{ selectedRespondent.pekerjaan }}</strong>
          </div>
          <div>
            <span class="text-slate-500 dark:text-slate-400 block">Petugas Terbaik</span>
            <strong class="text-emerald-700 dark:text-emerald-400">{{ selectedRespondent.petugas_terbaik }}</strong>
          </div>
          <div>
            <span class="text-slate-500 dark:text-slate-400 block">Perlu Perbaikan</span>
            <strong class="text-slate-800 dark:text-slate-200">{{ selectedRespondent.petugas_kurang }}</strong>
          </div>
        </div>

        <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-lg">
          <table class="w-full text-xs border-collapse">
            <thead>
              <tr class="bg-[#004640] text-white text-[11px]">
                <th class="text-center px-2.5 py-2 w-12">Kode</th>
                <th class="text-left px-3 py-2">Unsur Pelayanan</th>
                <th class="text-left px-3 py-2">Jawaban Responden</th>
                <th class="text-center px-2.5 py-2 clinical-num">Nilai</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="ans in selectedRespondent.answers" :key="ans.kode">
                <td class="text-center px-2.5 py-2 font-bold text-[#005851] dark:text-[#4fd1c5]">{{ ans.kode }}</td>
                <td class="px-3 py-2 text-slate-800 dark:text-slate-200">{{ ans.unsur }}</td>
                <td class="px-3 py-2 text-slate-600 dark:text-slate-300">{{ ans.label || '-' }}</td>
                <td class="text-center px-2.5 py-2 font-bold clinical-num text-slate-900 dark:text-slate-100">{{ ans.nilai }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="selectedRespondent.kritik || selectedRespondent.saran" class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs space-y-1">
          <div v-if="selectedRespondent.kritik"><strong>Kritik:</strong> {{ selectedRespondent.kritik }}</div>
          <div v-if="selectedRespondent.saran"><strong>Saran:</strong> {{ selectedRespondent.saran }}</div>
        </div>

        <div class="flex justify-end pt-1">
          <button type="button" @click="showDetailModal = false" class="clinical-btn-secondary">
            Tutup
          </button>
        </div>
      </div>
    </ClinicalModal>
  </HybridNavbar>
</template>
