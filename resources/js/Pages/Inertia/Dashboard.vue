<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick, defineAsyncComponent } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useSidebar } from '@/composables/useSidebar';
import { useTheme } from '@/composables/useTheme';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import BaseChart from '../../Components/BaseChart.vue';
import DashboardKpiDeck from './components/DashboardKpiDeck.vue';
import {
  DASHBOARD_VIEW_MODE_V2_STORAGE_KEY,
  getIndonesianTimeGreeting,
  getUserFirstName,
  sanitizeDashboardViewMode,
} from './components/dashboardTelemetryUtils';

const GeospatialDeck = defineAsyncComponent(() => import('./components/GeospatialDeck.vue'));
const SinkarkesSection = defineAsyncComponent(() => import('./components/SinkarkesSection.vue'));
const RadarTelemetryDeck = defineAsyncComponent(() => import('./components/RadarTelemetryDeck.vue'));
const LiveFeedSection = defineAsyncComponent(() => import('./components/LiveFeedSection.vue'));
import {
  Plane,
  Ship,
  Clock,
  RefreshCw,
  Globe,
  ChartColumn,
  ChartLine,
  Check,
  BarChart3,
  Radar,
} from 'lucide-vue-next';

const props = defineProps({
  generated_at: {
    type: String,
    default: '',
  },
  period: {
    type: Object,
    default: () => ({ days: 30, start: '', end: '' }),
  },
  kpi: {
    type: Object,
    default: () => ({
      total: 0,
      period_count: 0,
      prev_count: 0,
      growth: 0,
      today: 0,
      pending: 0,
      approved: 0,
      verified: 0,
      rejected: 0,
      compliance_rate: 0,
      ships_with_risk: 0,
      ship_total: 0,
      completion_rate: 0,
    }),
  },
  modules: {
    type: Array,
    default: () => [],
  },
  status_breakdown: {
    type: Array,
    default: () => [],
  },
  aircraft_stats: {
    type: Object,
    default: () => ({ total: 0, layak: 0, tidak_layak: 0, tindakan: [] }),
  },
  ship_stats: {
    type: Object,
    default: () => ({ total: 0, sscec: 0, sscc: 0, ships_with_risk: 0, top_risk_areas: [], jenis_kapal: [] }),
  },
  medical_stats: {
    type: Object,
    default: () => ({ total: 0, alat: 0, obat: 0, embarkasi: [] }),
  },
  tangkap_stats: {
    type: Object,
    default: () => ({ total: 0, period: 0, pending: 0, risk_red: 0, risk_yellow: 0 }),
  },
  trend: {
    type: Object,
    default: () => ({ dates: [], iso: [], aircraft: [], ship: [], alat: [], obat: [], total: [] }),
  },
  offices: {
    type: Array,
    default: () => [],
  },
  unassigned: {
    type: Number,
    default: 0,
  },
  recent_inspections: {
    type: Array,
    default: () => [],
  },
  recent_activities: {
    type: Array,
    default: () => [],
  },
  recent_logins: {
    type: Array,
    default: () => [],
  },
  users: {
    type: Object,
    default: () => ({ total: 0, roles: 0, activities: 0 }),
  },
  bkk_offices: {
    type: Array,
    default: () => [],
  },
  sinkarkes: {
    type: Object,
    default: () => ({
      year: 2026,
      wilker: 'all',
      is_consolidated: true,
      wilker_options: [],
      kpi: {},
      matrix: [],
      traffic_chart: {},
      document_chart: [],
      wilker_comparison: [],
      health_chart: {},
      environment_chart: {},
      summary_table: { items: [], monthly_totals: {}, total_year: 0, section_totals: {} },
      wilker_summary: { items: [], monthly_totals: {}, total_year: 0 },
    }),
  },
  metrics: {
    type: Object,
    default: () => ({}),
  },
});

const loadSavedViewMode = () => {
  try {
    if (typeof window !== 'undefined') {
      return sanitizeDashboardViewMode(window.localStorage.getItem(DASHBOARD_VIEW_MODE_V2_STORAGE_KEY));
    }
  } catch (e) {}
  return 'all';
};

const dashboardViewMode = ref(loadSavedViewMode()); // 'all' | 'sinkarkes' | 'geospatial' | 'analytics'

watch(dashboardViewMode, (mode) => {
  try {
    if (typeof window !== 'undefined') {
      window.localStorage.setItem(DASHBOARD_VIEW_MODE_V2_STORAGE_KEY, sanitizeDashboardViewMode(mode));
    }
  } catch (e) {}
});

const liveTraffic = ref({
  flightsTotal: 0,
  flightsIntl: 0,
  flightsDomestic: 0,
  flightsNear: 0,
  vesselsTotal: 0,
  vesselsAis: 0,
  vesselsMdh: 0,
  vesselsHighRisk: 0,
  updatedAt: '',
});

const handleTrafficUpdated = (summary) => {
  if (summary && typeof summary === 'object') {
    liveTraffic.value = { ...liveTraffic.value, ...summary };
  }
};

const inertiaPage = usePage();
const authUser = computed(() => inertiaPage?.props?.auth?.user || null);
const operatorFirstName = computed(() => getUserFirstName(authUser.value?.name, 'Petugas'));
const operatorRole = computed(() => authUser.value?.roles?.[0] || 'Petugas');
const currentHour = ref(new Date().getHours());
const operatorGreeting = computed(() => getIndonesianTimeGreeting(currentHour.value));

const liveFeedWrapRef = ref(null);
const liveFeedSectionRef = ref(null);
const pendingFocusToSubmitted = ref(false);

const scrollToLiveFeed = async () => {
  if (dashboardViewMode.value === 'sinkarkes') {
    dashboardViewMode.value = 'all';
  }
  await nextTick();
  liveFeedWrapRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

const jumpToPendingInspections = async () => {
  selectedModuleKey.value = 'all';
  if (dashboardViewMode.value === 'sinkarkes') {
    dashboardViewMode.value = 'all';
  }
  await nextTick();
  if (liveFeedSectionRef.value) {
    liveFeedSectionRef.value.focusPendingInspections?.();
    liveFeedWrapRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  } else {
    pendingFocusToSubmitted.value = true;
  }
};

watch(liveFeedSectionRef, (inst) => {
  if (inst && pendingFocusToSubmitted.value) {
    pendingFocusToSubmitted.value = false;
    inst.focusPendingInspections?.();
    nextTick(() => {
      liveFeedWrapRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }
});

const isRefreshing = ref(false);
const refreshData = () => {
  isRefreshing.value = true;
  router.reload({
    onFinish: () => {
      isRefreshing.value = false;
    },
  });
};

const { isCollapsed } = useSidebar();
const { isDark } = useTheme();
watch(isCollapsed, () => {
  [50, 120, 200, 280, 350].forEach((delay) => {
    setTimeout(() => {
      window.dispatchEvent(new Event('resize'));
    }, delay);
  });
});

// ---------------------------------------------------------------------------
// Offices & Interactive Map (CENTERPIECE HERO)
// ---------------------------------------------------------------------------
const officesList = computed(() => {
  if (props.offices && props.offices.length > 0) return props.offices;
  if (props.bkk_offices && props.bkk_offices.length > 0) return props.bkk_offices;
  return [];
});

const selectedOffice = ref(null);
const searchOffice = ref('');
const activeOfficeFilter = ref('all'); // 'all' | 'udara' | 'laut'

onMounted(() => {
  if (officesList.value.length > 0) {
    selectedOffice.value = officesList.value[0];
  }
});

const geospatialDeckRef = ref(null);

const bkkMapMarkers = computed(() => {
  const shortCodes = ['BDG', 'BDO', 'CBN', 'IDM', 'KJT', 'PTB', 'PLR'];
  return officesList.value.map((o, idx) => {
    const lat = Number(o.lat);
    const lng = Number(o.lng);
    const totalOps = o.total !== undefined ? o.total : (o.daily_ops || 0);

    return {
      ...o,
      id: `bkk-node-${o.no}`,
      flag: o.code ? o.code.split('-')[1] || shortCodes[idx] : shortCodes[idx],
      shortCode: o.code ? o.code.split('-')[1] || shortCodes[idx] : shortCodes[idx],
      title: o.name,
      shortTitle: o.short_name || o.name,
      lng,
      lat,
      coordinates: [lng, lat],
      location: o.address,
      status: 'AKTIF',
      zoom: o.is_hq ? 12.6 : 12.0,
      pitch: 45,
      bearing: 0,
      popupRows: [
        { label: 'Tipe / Moda', value: `${o.type} (${o.moda})` },
        { label: 'Total Layanan', value: `${totalOps} Dokumen`, color: '#00A99D' },
        { label: 'Terakhir Aktif', value: o.last_human || 'Belum ada', color: '#005851' },
      ],
    };
  });
});

const activeMapNode = computed(() => {
  const currentNo = selectedOffice.value?.no || 1;
  return bkkMapMarkers.value.find((m) => m.no === currentNo) || bkkMapMarkers.value[0];
});

const selectOffice = (office) => {
  selectedOffice.value = office;
  const target = bkkMapMarkers.value.find((m) => m.no === office.no);
  if (target) {
    geospatialDeckRef.value?.flyToNode(target);
  }
};

const filteredOffices = computed(() => {
  let list = officesList.value;
  if (activeOfficeFilter.value === 'udara') {
    list = list.filter((o) => o.is_hq || o.category === 'udara' || o.moda.toLowerCase().includes('udara') || o.moda.toLowerCase().includes('bandara'));
  } else if (activeOfficeFilter.value === 'laut') {
    list = list.filter((o) => o.category === 'laut' || o.moda.toLowerCase().includes('laut') || o.moda.toLowerCase().includes('pelabuhan'));
  }

  const q = searchOffice.value.trim().toLowerCase();
  if (!q) return list;
  return list.filter((o) =>
    (o.name && o.name.toLowerCase().includes(q)) ||
    (o.short_name && o.short_name.toLowerCase().includes(q)) ||
    (o.address && o.address.toLowerCase().includes(q)) ||
    (o.zone && o.zone.toLowerCase().includes(q)) ||
    (o.code && o.code.toLowerCase().includes(q))
  );
});

// Max office total for relative workload bar calculation
const maxOfficeTotal = computed(() => {
  const totals = officesList.value.map(o => o.total || 0);
  return Math.max(...totals, 1);
});

// ---------------------------------------------------------------------------
// Service Modules Quick Filter & Details
// ---------------------------------------------------------------------------
const selectedModuleKey = ref('all'); // 'all' | 'aircraft' | 'ship' | 'alat' | 'obat' | 'jenazah'

// ---------------------------------------------------------------------------
// Multi-Series ECharts Trend Chart
// ---------------------------------------------------------------------------
const trendViewMode = ref('line'); // 'line' | 'bar'
const seriesVisibility = ref({
  total: true,
  aircraft: true,
  ship: true,
  alat: false,
  obat: false,
});

const toggleSeries = (key) => {
  seriesVisibility.value[key] = !seriesVisibility.value[key];
};

const trendChartOption = computed(() => {
  const dark = isDark.value;
  const dates = props.trend?.dates?.length ? props.trend.dates : ['1', '2', '3'];
  const seriesConfig = [
    {
      key: 'total',
      name: 'Total',
      color: dark ? '#5eead4' : '#005851', // High-contrast Teal on Dark / Deep Teal on Light
      data: props.trend?.total || [],
      lineWidth: 2.5,
      area: true,
      areaColor: dark
        ? ['rgba(94, 234, 212, 0.22)', 'rgba(94, 234, 212, 0.0)']
        : ['rgba(0, 169, 157, 0.25)', 'rgba(0, 169, 157, 0.0)'],
    },
    {
      key: 'aircraft',
      name: 'Pesawat',
      color: '#00A99D', // Kemenkes Turquoise Utama
      data: props.trend?.aircraft || [],
      lineWidth: 2.0,
      area: false,
    },
    {
      key: 'ship',
      name: 'Kapal',
      color: dark ? '#38bdf8' : '#007D74', // Distinct Cyan on Dark / Medium Teal on Light
      data: props.trend?.ship || [],
      lineWidth: 2.0,
      area: false,
    },
    {
      key: 'alat',
      name: 'Alkes',
      color: '#7CA622', // Kemenkes Hijau Kuning / Lime Dark
      data: props.trend?.alat || [],
      lineWidth: 1.8,
      area: false,
    },
    {
      key: 'obat',
      name: 'Obat',
      color: '#E11D48', // Harmonized Alert/Rose Accent
      data: props.trend?.obat || [],
      lineWidth: 1.8,
      area: false,
    },
  ];

  const series = [];
  seriesConfig.forEach((cfg) => {
    if (!seriesVisibility.value[cfg.key]) return;

    series.push({
      name: cfg.name,
      type: trendViewMode.value,
      smooth: 0.3,
      symbol: 'circle',
      symbolSize: 6,
      showSymbol: false,
      data: cfg.data,
      itemStyle: { color: cfg.color, borderRadius: [4, 4, 0, 0] },
      lineStyle: { width: cfg.lineWidth, color: cfg.color },
      areaStyle:
        trendViewMode.value === 'line' && cfg.area
          ? {
              color: {
                type: 'linear',
                x: 0,
                y: 0,
                x2: 0,
                y2: 1,
                colorStops: [
                  { offset: 0, color: cfg.areaColor[0] },
                  { offset: 1, color: cfg.areaColor[1] },
                ],
              },
            }
          : undefined,
    });
  });

  return {
    backgroundColor: 'transparent',
    tooltip: {
      trigger: 'axis',
      backgroundColor: '#003B36',
      borderColor: '#00A99D',
      borderWidth: 1,
      padding: [10, 14],
      textStyle: { color: '#f8fafc', fontSize: 11, fontFamily: 'Segoe UI, sans-serif' },
      extraCssText: 'box-shadow: 0 12px 25px -4px rgba(0, 0, 0, 0.4); border-radius: 10px;',
      axisPointer: {
        type: 'line',
        lineStyle: { color: '#00A99D', width: 1.5, type: 'dashed' },
      },
    },
    grid: {
      top: 24,
      right: 18,
      bottom: 22,
      left: 32,
    },
    xAxis: {
      type: 'category',
      data: dates,
      boundaryGap: trendViewMode.value === 'bar',
      axisLine: { lineStyle: { color: dark ? '#334155' : '#e2e8f0' } },
      axisTick: { show: false },
      axisLabel: { color: dark ? '#94a3b8' : '#64748b', fontSize: 10, fontWeight: 500 },
    },
    yAxis: {
      type: 'value',
      minInterval: 1,
      splitLine: { lineStyle: { color: dark ? 'rgba(148, 163, 184, 0.12)' : '#f1f5f9', type: 'solid' } },
      axisLabel: { color: dark ? '#94a3b8' : '#64748b', fontSize: 10 },
    },
    series,
  };
});

// (Feed filter & SINKARKES analytics moved into LiveFeedSection.vue & SinkarkesSection.vue)

// ---------------------------------------------------------------------------
// LIVE OPERATOR CLOCK
// ---------------------------------------------------------------------------
const liveTimeStr = ref('');

let telemetryTimer = null;
const updateLiveClock = () => {
  const now = new Date();
  currentHour.value = now.getHours();
  liveTimeStr.value = now.toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false,
  }) + ' WIB';
};

onMounted(() => {
  updateLiveClock();
  telemetryTimer = setInterval(updateLiveClock, 1000);
});

onUnmounted(() => {
  if (telemetryTimer) {
    clearInterval(telemetryTimer);
    telemetryTimer = null;
  }
});

// (wilkerRadarOption & modaReadinessRadarOption moved into RadarTelemetryDeck.vue)

</script>

<template>
  <Head title="Pusat Komando Surveilans — BKK Kelas I Bandung" />

  <HybridNavbar mode="inertia" currentRoute="dashboard">
    <main class="w-full max-w-[1680px] mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-14 space-y-5 transition-all duration-200">
      <!-- ========================================================================= -->
      <!-- CLEAN ENTERPRISE WORKSPACE HEADER                                         -->
      <!-- ========================================================================= -->
      <header class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-1">
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-teal-600/10 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 border border-teal-600/20">
              <Radar class="w-4 h-4" />
            </span>
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-white truncate">
              Pusat Komando Surveilans Udara &amp; Maritim
            </h1>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 dark:border-emerald-900/70 bg-emerald-50 dark:bg-emerald-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
              <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
              <span>{{ officesList.length || 7 }} Wilker Aktif</span>
            </span>
          </div>

          <p class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-2 pl-10">
            <span>{{ operatorGreeting }}, <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ operatorFirstName }}</strong> ({{ operatorRole }})</span>
            <span class="text-slate-300 dark:text-slate-700">&bull;</span>
            <span>BKK Kelas I Bandung</span>
            <span class="text-slate-300 dark:text-slate-700">&bull;</span>
            <span class="inline-flex items-center gap-1 font-mono tabular-nums text-slate-600 dark:text-slate-300">
              <Clock class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
              {{ liveTimeStr || generated_at }}
            </span>
          </p>
        </div>

        <!-- Right: Segmented Workspace Mode Controls + Refresh -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <nav
            aria-label="Mode tampilan dashboard"
            class="inline-flex items-center rounded-xl border border-slate-200/90 dark:border-slate-800 bg-slate-100/90 dark:bg-slate-900/80 p-1 text-xs font-semibold"
          >
            <button
              type="button"
              @click="dashboardViewMode = 'all'"
              :class="dashboardViewMode === 'all'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="px-3 py-1.5 rounded-lg transition-all cursor-pointer"
            >
              Command Center
            </button>
            <button
              type="button"
              @click="dashboardViewMode = 'geospatial'"
              :class="dashboardViewMode === 'geospatial'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="px-3 py-1.5 rounded-lg transition-all cursor-pointer inline-flex items-center gap-1.5"
            >
              <Globe class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
              <span>Fokus Radar</span>
            </button>
            <button
              type="button"
              @click="dashboardViewMode = 'analytics'"
              :class="dashboardViewMode === 'analytics'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="px-3 py-1.5 rounded-lg transition-all cursor-pointer inline-flex items-center gap-1.5"
            >
              <ChartLine class="w-3.5 h-3.5 text-sky-600 dark:text-sky-400" />
              <span>Analitik</span>
            </button>
            <button
              type="button"
              @click="dashboardViewMode = 'sinkarkes'"
              :class="dashboardViewMode === 'sinkarkes'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="px-3 py-1.5 rounded-lg transition-all cursor-pointer inline-flex items-center gap-1.5"
            >
              <BarChart3 class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
              <span>SINKARKES</span>
            </button>
          </nav>

          <button
            type="button"
            @click="refreshData"
            :disabled="isRefreshing"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#0d141b] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/80 shadow-xs transition-colors cursor-pointer disabled:opacity-50"
            title="Sinkronisasi data telemetri terkini"
          >
            <RefreshCw class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" :class="{ 'animate-spin': isRefreshing }" />
            <span class="hidden sm:inline">{{ isRefreshing ? 'Memuat...' : 'Sinkron' }}</span>
          </button>
        </div>
      </header>

      <!-- ========================================================================= -->
      <!-- 1. UNIFIED 5-COLUMN EXECUTIVE TELEMETRY RIBBON                            -->
      <!-- ========================================================================= -->
      <DashboardKpiDeck
        v-if="dashboardViewMode === 'all' || dashboardViewMode === 'analytics'"
        :selected-module-key="selectedModuleKey"
        :kpi="kpi"
        :aircraft-stats="aircraft_stats"
        :ship-stats="ship_stats"
        :medical-stats="medical_stats"
        :tangkap-stats="tangkap_stats"
        :live-traffic="liveTraffic"
        @jump-pending="jumpToPendingInspections"
        @filter-module="(key) => (selectedModuleKey = selectedModuleKey === key ? 'all' : key)"
      />

      <!-- ========================================================================= -->
      <!-- 2. IMMERSIVE SITUATION ROOM: LIVE AIR & MARITIME RADAR MAP                -->
      <!-- ========================================================================= -->
      <GeospatialDeck
        v-if="dashboardViewMode === 'all' || dashboardViewMode === 'geospatial'"
        ref="geospatialDeckRef"
        :selected-office-id="selectedOffice?.no"
        :active-module-filter="selectedModuleKey"
        :offices="officesList"
        :bkk-offices="bkk_offices"
        :unassigned="unassigned"
        :aircraft-stats="aircraft_stats"
        :ship-stats="ship_stats"
        :medical-stats="medical_stats"
        :tangkap-stats="tangkap_stats"
        @select-office="selectOffice"
        @jump-pending="jumpToPendingInspections"
        @traffic-updated="handleTrafficUpdated"
      />

      <!-- MULTI-RADAR & WILKER TELEMETRY DECK (Dedicated Analytics Mode) -->
      <RadarTelemetryDeck
        v-if="dashboardViewMode === 'analytics'"
        :offices-list="officesList"
        :filtered-offices="filteredOffices"
        :selected-office="selectedOffice"
        :max-office-total="maxOfficeTotal"
        v-model:active-office-filter="activeOfficeFilter"
        v-model:search-office="searchOffice"
        :sinkarkes="sinkarkes"
        :kpi="kpi"
        :ship-stats="ship_stats"
        :medical-stats="medical_stats"
        @select-office="selectOffice"
      />

      <!-- ========================================================================= -->
      <!-- 3. CONSOLIDATED ANALYTICS ROW (8/4 Split)                                 -->
      <!-- ========================================================================= -->
      <div v-if="dashboardViewMode === 'all' || dashboardViewMode === 'analytics'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 font-sans">
        <!-- Left 8 Cols: 30-Day Surveillance Trend -->
        <div class="lg:col-span-8 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#0d141b] shadow-sm p-5 flex flex-col justify-between">
          <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
              <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                  <ChartLine class="w-4 h-4 text-teal-600 dark:text-teal-400" />
                  <span>Tren Pengawasan 30 Hari Terakhir</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                  Periode {{ period?.start }} s.d. {{ period?.end }}
                </p>
              </div>

              <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
                <button
                  type="button"
                  @click="trendViewMode = 'line'"
                  class="p-1.5 rounded-lg transition-all cursor-pointer"
                  :class="trendViewMode === 'line' ? 'bg-white dark:bg-slate-800 text-teal-600 dark:text-teal-400 shadow-xs' : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                  aria-label="Tampilkan grafik garis"
                  title="Grafik Garis"
                >
                  <ChartLine class="w-3.5 h-3.5" />
                </button>
                <button
                  type="button"
                  @click="trendViewMode = 'bar'"
                  class="p-1.5 rounded-lg transition-all cursor-pointer"
                  :class="trendViewMode === 'bar' ? 'bg-white dark:bg-slate-800 text-teal-600 dark:text-teal-400 shadow-xs' : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                  aria-label="Tampilkan grafik batang"
                  title="Grafik Batang"
                >
                  <ChartColumn class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>

            <div class="-mx-2">
              <BaseChart :option="trendChartOption" height="235px" />
            </div>
          </div>

          <!-- Series Filter Pills -->
          <div class="pt-3 mt-2 border-t border-slate-100 dark:border-slate-800/80 flex flex-wrap items-center gap-3 text-xs">
            <button type="button" @click="toggleSeries('total')" class="inline-flex items-center gap-1.5 cursor-pointer">
              <span class="w-3.5 h-3.5 rounded flex items-center justify-center text-white" :class="seriesVisibility.total ? 'bg-[#005851]' : 'bg-slate-200 dark:bg-slate-700'">
                <Check class="w-2.5 h-2.5 stroke-[3]" />
              </span>
              <span :class="seriesVisibility.total ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500'">Total ({{ kpi.total }})</span>
            </button>

            <button type="button" @click="toggleSeries('aircraft')" class="inline-flex items-center gap-1.5 cursor-pointer">
              <span class="w-3.5 h-3.5 rounded flex items-center justify-center text-white" :class="seriesVisibility.aircraft ? 'bg-[#00A99D]' : 'bg-slate-200 dark:bg-slate-700'">
                <Check class="w-2.5 h-2.5 stroke-[3]" />
              </span>
              <span :class="seriesVisibility.aircraft ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500'">Pesawat ({{ aircraft_stats.total }})</span>
            </button>

            <button type="button" @click="toggleSeries('ship')" class="inline-flex items-center gap-1.5 cursor-pointer">
              <span class="w-3.5 h-3.5 rounded flex items-center justify-center text-white" :class="seriesVisibility.ship ? 'bg-[#0284c7]' : 'bg-slate-200 dark:bg-slate-700'">
                <Check class="w-2.5 h-2.5 stroke-[3]" />
              </span>
              <span :class="seriesVisibility.ship ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500'">Kapal ({{ ship_stats.total }})</span>
            </button>

            <button type="button" @click="toggleSeries('alat')" class="inline-flex items-center gap-1.5 cursor-pointer">
              <span class="w-3.5 h-3.5 rounded flex items-center justify-center text-white" :class="seriesVisibility.alat ? 'bg-[#7CA622]' : 'bg-slate-200 dark:bg-slate-700'">
                <Check class="w-2.5 h-2.5 stroke-[3]" />
              </span>
              <span :class="seriesVisibility.alat ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500'">Alkes ({{ medical_stats.alat }})</span>
            </button>

            <button type="button" @click="toggleSeries('obat')" class="inline-flex items-center gap-1.5 cursor-pointer">
              <span class="w-3.5 h-3.5 rounded flex items-center justify-center text-white" :class="seriesVisibility.obat ? 'bg-[#E11D48]' : 'bg-slate-200 dark:bg-slate-700'">
                <Check class="w-2.5 h-2.5 stroke-[3]" />
              </span>
              <span :class="seriesVisibility.obat ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-500'">Obat ({{ medical_stats.obat }})</span>
            </button>
          </div>
        </div>

        <!-- Right 4 Cols: Consolidated IHR Compliance, Risk Matrix & SINKARKES Entry -->
        <div class="lg:col-span-4 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#0d141b] shadow-sm p-5 flex flex-col justify-between gap-4">
          <div class="space-y-4">
            <!-- Sanitasi Pesawat Summary -->
            <div>
              <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                  <Plane class="w-3.5 h-3.5 text-teal-600 dark:text-teal-400" />
                  <span>Sanitasi Pesawat</span>
                </h3>
                <span class="text-xs font-mono font-semibold text-teal-700 dark:text-teal-300">
                  {{ aircraft_stats.layak }} Layak &bull; {{ aircraft_stats.tidak_layak }} Tindakan
                </span>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div
                  v-for="act in aircraft_stats.tindakan"
                  :key="act.key"
                  class="px-3 py-2 rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 flex items-center justify-between text-xs"
                >
                  <span class="text-slate-600 dark:text-slate-300 font-medium truncate">{{ act.label }}</span>
                  <span class="font-bold text-slate-900 dark:text-white font-mono ml-2">{{ act.count }}</span>
                </div>
              </div>
            </div>

            <!-- Risiko Sanitasi Kapal -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800/80">
              <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                  <Ship class="w-3.5 h-3.5 text-sky-600 dark:text-sky-400" />
                  <span>Faktor Risiko Kapal (IHR)</span>
                </h3>
                <span class="text-xs font-mono font-semibold text-amber-600 dark:text-amber-400">
                  {{ ship_stats.ships_with_risk }} / {{ ship_stats.total }}
                </span>
              </div>
              <div v-if="ship_stats.top_risk_areas && ship_stats.top_risk_areas.length > 0" class="space-y-1.5">
                <div
                  v-for="(area, idx) in ship_stats.top_risk_areas.slice(0, 3)"
                  :key="idx"
                  class="flex items-center justify-between px-3 py-1.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/60 dark:border-amber-900/50 text-xs"
                >
                  <span class="font-medium text-slate-800 dark:text-slate-100 truncate">{{ area.name }}</span>
                  <span class="font-bold text-amber-700 dark:text-amber-300 shrink-0 ml-2 font-mono">{{ area.count }}</span>
                </div>
              </div>
              <p v-else class="text-xs text-slate-500 dark:text-slate-400 italic">
                Nihil temuan risiko pada seluruh 32 area pemeriksaan kapal.
              </p>
            </div>
          </div>

          <!-- Compact SINKARKES Link Strip -->
          <div
            v-if="dashboardViewMode === 'all'"
            class="pt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                SINKARKES {{ sinkarkes?.year || 2026 }}
              </p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                Kepatuhan {{ sinkarkes?.kpi?.compliance_rate || 0 }}% &bull; {{ Number(sinkarkes?.kpi?.total_documents || 0).toLocaleString('id-ID') }} dok
              </p>
            </div>
            <button
              type="button"
              @click="dashboardViewMode = 'sinkarkes'"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-teal-600 dark:hover:bg-teal-500 text-white text-xs font-semibold cursor-pointer transition-colors shrink-0"
            >
              <BarChart3 class="w-3.5 h-3.5" />
              <span>Buka</span>
            </button>
          </div>
        </div>
      </div>

      <SinkarkesSection v-if="dashboardViewMode === 'sinkarkes'" :sinkarkes="sinkarkes" />

      <!-- ========================================================================= -->
      <!-- 4. ENTERPRISE LIVE FEED & AUDIT TRAIL                                     -->
      <!-- ========================================================================= -->
      <div
        v-if="dashboardViewMode === 'all' || dashboardViewMode === 'analytics'"
        ref="liveFeedWrapRef"
        class="scroll-mt-16"
      >
        <LiveFeedSection
          ref="liveFeedSectionRef"
          :recent-inspections="recent_inspections"
          :recent-activities="recent_activities"
          :recent-logins="recent_logins"
          :selected-module-key="selectedModuleKey"
          :users="users"
          @filter-module="(key) => (selectedModuleKey = selectedModuleKey === key ? 'all' : key)"
          @clear-module-filter="selectedModuleKey = 'all'"
        />
      </div>
    </main>
  </HybridNavbar>
</template>

<style scoped>
@keyframes shimmer-glide {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(200%);
  }
}

.shimmer-bar {
  position: relative;
  overflow: hidden;
}

.shimmer-bar::after {
  content: '';
  position: absolute;
  inset: 0;
  width: 50%;
  background: linear-gradient(
    90deg,
    transparent,
    rgba(255, 255, 255, 0.45),
    transparent
  );
  animation: shimmer-glide 2.6s ease-in-out infinite;
}
</style>
