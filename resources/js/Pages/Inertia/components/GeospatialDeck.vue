<script setup>
import { ref, computed, watch, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { Link } from '@inertiajs/vue3';
import { computeRadarVectorMetrics } from './radarTelemetryUtils';
import {
  Globe,
  Box,
  RotateCw,
  MapPin,
  Building2,
  CheckCircle2,
  Clock3,
  FileText,
  Plane,
  Ship,
  Stethoscope,
  Pill,
  FileCheck2,
  BarChart3,
  ArrowUpRight,
  Compass,
} from 'lucide-vue-next';

const BaseMap = defineAsyncComponent(() => import('../../../Components/BaseMap.vue'));

const props = defineProps({
  bkkMapMarkers: { type: Array, default: () => [] },
  selectedOffice: { type: Object, default: null },
  activeMapNode: { type: Object, default: null },
  sinkarkes: { type: Object, default: () => ({}) },
  maxOfficeTotal: { type: Number, default: 1 },
});

const emit = defineEmits(['select-office', 'jump-pending']);

const mapComponentRef = ref(null);
const mapViewportRef = ref(null);
const shouldMountMap = ref(false);
let mapObserver = null;

const activeMapLayer = ref('auto');
const mapCenter = ref([107.68, -6.74]);
const mapZoom = ref(8.05);
const mapPitch = ref(25);
const mapBearing = ref(0);
const isOrbiting = ref(false);
const isNodeCardMinimized = ref(false);
const activeModaFilter = ref('all'); // 'all' | 'udara' | 'laut'

const ensureMapMounted = () => {
  shouldMountMap.value = true;
  if (mapObserver) {
    mapObserver.disconnect();
    mapObserver = null;
  }
};

const switchMapLayer = (layerKey) => {
  activeMapLayer.value = layerKey;
};

const onCameraMove = (cam) => {
  mapCenter.value = [Number(cam.lng), Number(cam.lat)];
  mapZoom.value = Number(cam.zoom);
  mapPitch.value = Number(cam.pitch);
  mapBearing.value = Number(cam.bearing);
};

const resetGlobalView = () => {
  mapComponentRef.value?.resetView();
};

const toggle3DPitch = () => {
  mapComponentRef.value?.toggle3DPitch();
};

const toggleOrbit = () => {
  if (mapComponentRef.value) {
    isOrbiting.value = mapComponentRef.value.toggleOrbit();
  }
};

const flyToNode = (target) => {
  ensureMapMounted();
  isNodeCardMinimized.value = false;
  if (target && mapComponentRef.value) {
    mapComponentRef.value.flyTo(
      [target.lng, target.lat],
      target.zoom || 12.2,
      target.pitch || 45,
      target.bearing || 0
    );
  }
};

const isAirNode = (node) => {
  const modaLower = `${node?.moda || ''} ${node?.type || ''}`.toLowerCase();
  return Boolean(node?.is_hq) || modaLower.includes('udara') || modaLower.includes('bandara');
};

const isSeaNode = (node) => {
  const modaLower = `${node?.moda || ''} ${node?.type || ''}`.toLowerCase();
  return !node?.is_hq && (modaLower.includes('laut') || modaLower.includes('pelabuhan'));
};

const modaFilterTabs = computed(() => {
  const markers = props.bkkMapMarkers || [];
  return [
    { id: 'all', label: `Semua (${markers.length})` },
    { id: 'udara', label: `Udara (${markers.filter(isAirNode).length})` },
    { id: 'laut', label: `Laut (${markers.filter(isSeaNode).length})` },
  ];
});

const filteredMarkers = computed(() => {
  const markers = [...(props.bkkMapMarkers || [])];
  const filtered = markers.filter((node) => {
    if (activeModaFilter.value === 'udara') return isAirNode(node);
    if (activeModaFilter.value === 'laut') return isSeaNode(node);
    return true;
  });
  return filtered.sort((a, b) => Number(b.total || 0) - Number(a.total || 0));
});

const activeOfficeNode = computed(() => {
  return props.activeMapNode || props.bkkMapMarkers?.[0] || null;
});

const activeMetrics = computed(() => {
  if (!activeOfficeNode.value) return null;
  return computeRadarVectorMetrics(
    activeOfficeNode.value,
    props.sinkarkes,
    props.maxOfficeTotal,
    props.bkkMapMarkers
  );
});

const approvalRatePct = computed(() => {
  const total = Number(activeMetrics.value?.totalDocs || 0);
  if (total <= 0) return 0;
  return Math.min(100, Math.round((Number(activeMetrics.value?.approved || 0) / total) * 100));
});

const moduleBreakdown = computed(() => {
  const m = activeMetrics.value;
  if (!m) return [];
  const total = Math.max(1, Number(m.totalDocs || 0));
  return [
    {
      key: 'aircraft',
      label: 'Sanitasi Pesawat',
      count: m.aircraft,
      pct: Math.round((m.aircraft / total) * 100),
      href: '/travel-consent/aircraft',
      icon: Plane,
      barClass: 'bg-[#00A99D]',
      badgeClass: 'bg-[#E6F7F5] text-[#005851] dark:bg-[#00A99D]/20 dark:text-[#5eead4]',
    },
    {
      key: 'ship',
      label: 'Sanitasi Kapal',
      count: m.ship,
      pct: Math.round((m.ship / total) * 100),
      href: '/travel-consent/ship',
      icon: Ship,
      barClass: 'bg-[#007D74]',
      badgeClass: 'bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300',
    },
    {
      key: 'alat',
      label: 'Alkes Pesawat',
      count: m.alat,
      pct: Math.round((m.alat / total) * 100),
      href: '/travel-consent/alat',
      icon: Stethoscope,
      barClass: 'bg-[#7CA622]',
      badgeClass: 'bg-lime-50 text-lime-700 dark:bg-lime-950/50 dark:text-lime-300',
    },
    {
      key: 'obat',
      label: 'Obat P3K',
      count: m.obat,
      pct: Math.round((m.obat / total) * 100),
      href: '/travel-consent/obat',
      icon: Pill,
      barClass: 'bg-amber-500',
      badgeClass: 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
    },
    {
      key: 'jenazah',
      label: 'Izin Jenazah',
      count: m.jenazah,
      pct: Math.round((m.jenazah / total) * 100),
      href: '/travel-consent/jenazah',
      icon: FileCheck2,
      barClass: 'bg-indigo-500',
      badgeClass: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300',
    },
  ];
});

const sinkarkesFallbackCompliance = computed(() => {
  const val = Number(props.sinkarkes?.kpi?.compliance_rate || 0);
  return Number.isFinite(val) ? val : 0;
});

watch(
  () => props.selectedOffice?.no,
  (no) => {
    if (!no) return;
    ensureMapMounted();
    isNodeCardMinimized.value = false;
  }
);

onMounted(() => {
  if (typeof IntersectionObserver !== 'undefined' && mapViewportRef.value) {
    mapObserver = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          ensureMapMounted();
        }
      },
      { rootMargin: '150px' }
    );
    mapObserver.observe(mapViewportRef.value);
  } else {
    shouldMountMap.value = true;
  }
});

onUnmounted(() => {
  if (mapObserver) {
    mapObserver.disconnect();
    mapObserver = null;
  }
  if (isOrbiting.value && mapComponentRef.value) {
    mapComponentRef.value.toggleOrbit();
  }
});

defineExpose({ flyToNode });
</script>

<template>
  <div class="bg-white dark:bg-[#00221F] rounded-xl border border-slate-200/90 dark:border-slate-700/90 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden font-sans">
    <!-- Centerpiece Top Command Bar -->
    <div class="px-4 py-2.5 bg-[#004640] text-white flex flex-wrap items-center justify-between gap-2.5 border-b border-[#003B36]">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-md bg-[#00A99D] text-white flex items-center justify-center shrink-0">
          <Globe class="w-4 h-4" />
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h2 class="text-xs sm:text-sm font-bold tracking-tight text-white">
              Peta Geospasial &amp; Kinerja Wilayah Kerja
            </h2>
            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-semibold bg-[#002D29] text-[#99DFD6] border border-[#00A99D]/30">
              {{ bkkMapMarkers.length || 7 }} LOKASI
            </span>
          </div>
          <p class="text-[11px] text-slate-200/85">
            Kantor Induk Bandung &amp; {{ Math.max(0, (bkkMapMarkers.length || 7) - 1) }} Wilayah Kerja Pelabuhan / Bandara di Jawa Barat
          </p>
        </div>
      </div>

      <!-- Controls: Map Layer Switcher & Camera Actions -->
      <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <div class="inline-flex items-center p-0.5 rounded-md bg-[#002D29] border border-white/15 text-[10px] font-semibold">
          <button
            type="button"
            @click="switchMapLayer('auto')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer"
            :class="activeMapLayer === 'auto' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
            title="Ikuti tema Terang / Gelap"
          >
            Auto
          </button>
          <button
            type="button"
            @click="switchMapLayer('osm')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer"
            :class="activeMapLayer === 'osm' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
          >
            OSM
          </button>
          <button
            type="button"
            @click="switchMapLayer('hot')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer"
            :class="activeMapLayer === 'hot' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
          >
            Humanitarian
          </button>
          <button
            type="button"
            @click="switchMapLayer('osmde')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer"
            :class="activeMapLayer === 'osmde' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
          >
            Topografi
          </button>
        </div>

        <div class="flex items-center gap-1">
          <button
            type="button"
            @click="resetGlobalView"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer border border-white/15"
            title="Reset tampilan seluruh Jawa Barat"
          >
            <Globe class="w-3 h-3 text-[#99CC33]" />
            <span>Global</span>
          </button>
          <button
            type="button"
            @click="toggle3DPitch"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold border transition-colors cursor-pointer"
            :class="mapPitch > 25
              ? 'bg-[#00A99D] text-white border-[#00A99D]'
              : 'bg-white/10 hover:bg-white/20 text-white border-white/15'"
          >
            <Box class="w-3 h-3" />
            <span>3D</span>
          </button>
          <button
            type="button"
            @click="toggleOrbit"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold border transition-colors cursor-pointer"
            :class="isOrbiting
              ? 'bg-[#00A99D] text-white border-[#00A99D]'
              : 'bg-white/10 hover:bg-white/20 text-white border-white/15'"
          >
            <RotateCw class="w-3 h-3" :class="isOrbiting ? 'animate-spin' : ''" />
            <span>Orbit</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Fly to Node Ribbon -->
    <div class="px-3.5 py-1.5 bg-slate-50 dark:bg-[#002D29] border-b border-slate-200 dark:border-[#003B36] text-slate-700 dark:text-white flex flex-wrap items-center justify-between gap-2 text-xs">
      <div class="flex flex-wrap items-center gap-1">
        <span class="text-[10px] font-mono font-semibold tracking-wider uppercase text-[#005851] dark:text-[#99CC33] mr-1 flex items-center gap-1">
          <MapPin class="w-3 h-3 text-[#00A99D] dark:text-[#99CC33]" />
          LOKASI:
        </span>
        <button
          v-for="node in bkkMapMarkers"
          :key="node.id"
          type="button"
          :aria-pressed="selectedOffice?.no === node.no"
          @click="emit('select-office', node)"
          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] transition-colors cursor-pointer border"
          :class="selectedOffice?.no === node.no
            ? 'bg-[#00A99D] text-white border-[#00A99D] font-bold shadow-xs'
            : 'bg-white dark:bg-[#003B36]/80 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-[#004D44] hover:bg-[#E6F7F5] dark:hover:bg-[#005851] hover:border-[#00A99D]/60 dark:hover:text-white'"
        >
          <span class="text-[9px] font-mono font-bold" :class="selectedOffice?.no === node.no ? 'text-white' : 'text-[#007B72] dark:text-[#99CC33]'">
            {{ node.shortCode }}
          </span>
          <span>{{ node.shortTitle.replace('Wilker ', '').replace('Induk ', '') }}</span>
          <span
            v-if="node.total > 0"
            class="text-[9px] font-semibold px-1 rounded font-mono tabular-nums"
            :class="selectedOffice?.no === node.no ? 'bg-[#003B36] text-[#99CC33]' : 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#E6F7F5]'"
          >
            {{ node.total }}
          </span>
        </button>
      </div>

      <div class="text-[10px] font-medium text-slate-500 dark:text-slate-300 hidden xl:flex items-center gap-1.5">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
        <span>Klik lokasi pada peta untuk melihat detail kinerja</span>
      </div>
    </div>

    <!-- Centerpiece Body: Map (Left) + Clean Wilker Performance Profile (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 lg:items-stretch divide-y lg:divide-y-0 lg:divide-x divide-slate-200 dark:divide-slate-800 bg-slate-100 dark:bg-[#00221F]">
      <!-- Large WebGL Map Area -->
      <div
        ref="mapViewportRef"
        class="lg:col-span-7 2xl:col-span-8 relative min-w-0 bg-slate-100 dark:bg-[#00221F] overflow-hidden h-[340px] sm:h-[400px] lg:h-auto lg:min-h-[500px]"
      >
        <div class="w-full h-full lg:absolute lg:inset-0">
          <BaseMap
            v-if="shouldMountMap"
            ref="mapComponentRef"
            :initialCenter="[107.68, -6.74]"
            :initialZoom="8.05"
            :initialPitch="25"
            :initialBearing="0"
            :styleType="activeMapLayer"
            :markers="bkkMapMarkers"
            height="100%"
            @selectMarker="(m) => emit('select-office', m)"
            @mapMove="onCameraMove"
          />
          <div
            v-else
            class="w-full h-full flex flex-col items-center justify-center gap-2 text-center px-4 bg-[#F0FAF8] dark:bg-[#00221F] text-[#005851] dark:text-[#99DFD6]"
          >
            <Globe class="w-8 h-8 text-[#00A99D] animate-pulse" />
            <p class="text-xs font-semibold text-slate-800 dark:text-white">Peta Geospasial Wilayah Kerja Jawa Barat</p>
            <button
              type="button"
              @click="ensureMapMounted"
              class="px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold cursor-pointer"
            >
              Muat Peta Interaktif
            </button>
          </div>
        </div>

        <!-- Compact Coordinate Badge -->
        <div class="hidden sm:block absolute top-3 left-3 z-20 rounded-lg bg-white/92 dark:bg-[#00221F]/92 backdrop-blur-sm border border-slate-200/90 dark:border-[#00A99D]/35 px-2.5 py-1.5 shadow-sm text-[10px] font-mono text-slate-700 dark:text-slate-200 pointer-events-none tabular-nums">
          <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1 font-bold text-[#005851] dark:text-[#5eead4]">
              <Compass class="w-3 h-3 text-[#00A99D]" />
              {{ mapCenter[1].toFixed(4) }}, {{ mapCenter[0].toFixed(4) }}
            </span>
            <span class="text-slate-300 dark:text-slate-600">|</span>
            <span>{{ mapZoom.toFixed(1) }}x &bull; {{ mapPitch }}&deg;</span>
          </div>
        </div>

        <!-- Floating Active Wilker Pin Card on Map -->
        <div
          v-if="activeOfficeNode"
          class="absolute bottom-2.5 right-2.5 sm:bottom-3 sm:right-3 z-20 rounded-lg bg-white/95 dark:bg-[#00221F]/95 backdrop-blur-sm border border-slate-200/90 dark:border-[#00A99D]/45 shadow-lg transition-all duration-200 text-slate-800 dark:text-white"
          :class="isNodeCardMinimized ? 'w-48 sm:w-52 px-2.5 py-1.5' : 'w-60 sm:w-[272px] px-2.5 sm:px-3 py-2 sm:py-2.5'"
        >
          <div class="flex items-start justify-between gap-1.5">
            <div class="flex items-start gap-2 min-w-0">
              <div class="w-7 h-7 rounded-md bg-[#00A99D] text-white flex items-center justify-center text-[11px] font-mono font-bold shrink-0 mt-0.5">
                {{ activeOfficeNode.shortCode }}
              </div>
              <div class="min-w-0">
                <h4
                  class="text-xs font-bold text-slate-900 dark:text-white leading-snug"
                  :class="isNodeCardMinimized ? 'truncate' : 'line-clamp-2'"
                >
                  {{ activeOfficeNode.title }}
                </h4>
                <p v-if="!isNodeCardMinimized" class="text-[10px] text-[#007B72] dark:text-[#99CC33] truncate font-mono mt-0.5 font-semibold">
                  {{ activeOfficeNode.type }} &bull; {{ activeOfficeNode.moda }}
                </p>
              </div>
            </div>
            <button
              type="button"
              @click="isNodeCardMinimized = !isNodeCardMinimized"
              :aria-label="isNodeCardMinimized ? 'Perluas kartu lokasi wilker' : 'Perkecil kartu lokasi wilker'"
              :title="isNodeCardMinimized ? 'Perluas detail' : 'Perkecil detail'"
              class="w-5 h-5 rounded bg-slate-100 dark:bg-[#003B36] hover:bg-[#E6F7F5] dark:hover:bg-[#005851] text-slate-600 dark:text-slate-300 flex items-center justify-center text-xs leading-none cursor-pointer shrink-0 border border-slate-200/80 dark:border-transparent"
            >
              {{ isNodeCardMinimized ? '+' : '−' }}
            </button>
          </div>

          <template v-if="!isNodeCardMinimized">
            <div class="grid grid-cols-2 gap-1.5 pt-2 mt-2 border-t border-slate-100 dark:border-[#003B36] text-[10px] font-mono tabular-nums">
              <div class="p-1.5 rounded bg-slate-50 dark:bg-[#003B36]/80 border border-slate-200/80 dark:border-[#004D44]">
                <span class="text-[9px] text-slate-500 dark:text-slate-400 block uppercase">Total Dokumen</span>
                <span class="text-xs font-bold text-[#005851] dark:text-[#99CC33]">{{ activeOfficeNode.total || 0 }}</span>
              </div>
              <div class="p-1.5 rounded bg-slate-50 dark:bg-[#003B36]/80 border border-slate-200/80 dark:border-[#004D44]">
                <span class="text-[9px] text-slate-500 dark:text-slate-400 block uppercase">Aktivitas Terakhir</span>
                <span class="text-[11px] font-semibold text-slate-700 dark:text-[#E6F7F5] truncate block">{{ activeOfficeNode.last_human || 'Siaga Aktif' }}</span>
              </div>
            </div>
            <div class="mt-1.5 pt-1.5 border-t border-slate-100 dark:border-[#003B36] text-[10px] text-slate-600 dark:text-slate-300 line-clamp-2 leading-tight flex items-start gap-1">
              <MapPin class="w-3 h-3 text-[#00A99D] dark:text-[#99CC33] shrink-0 mt-0.5" />
              <span>{{ activeOfficeNode.address }}</span>
            </div>
          </template>
        </div>
      </div>

      <!-- Right Panel: Profil & Kinerja Wilker Terpilih -->
      <div class="lg:col-span-5 2xl:col-span-4 bg-white dark:bg-[#0e1b19] text-slate-800 dark:text-slate-100 p-3.5 sm:p-4 flex flex-col justify-between gap-3">
        <!-- 1. Header Profil Wilker Aktif -->
        <div v-if="activeOfficeNode && activeMetrics" class="space-y-3">
          <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-slate-200/80 dark:border-slate-800">
            <div class="flex items-start gap-2.5 min-w-0">
              <div class="w-9 h-9 rounded-lg bg-[#005851] text-white flex items-center justify-center shrink-0 shadow-2xs">
                <Building2 class="w-4 h-4 text-[#99CC33]" />
              </div>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="px-1.5 py-0.5 rounded bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#5eead4] font-mono text-[10px] font-bold">
                    {{ activeOfficeNode.shortCode }}
                  </span>
                  <h3 class="text-xs sm:text-[13px] font-bold text-slate-900 dark:text-white truncate">
                    {{ activeOfficeNode.shortTitle }}
                  </h3>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                  {{ activeOfficeNode.type }} &bull; {{ activeOfficeNode.moda }} &bull; {{ activeOfficeNode.zone }}
                </p>
              </div>
            </div>

            <button
              v-if="activeMetrics.pending > 0"
              type="button"
              @click="emit('jump-pending')"
              class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-700/60 text-amber-700 dark:text-amber-300 text-[10px] font-semibold shrink-0 cursor-pointer transition-colors"
              title="Lihat pengajuan menunggu verifikasi di tabel bawah"
            >
              <Clock3 class="w-3 h-3" />
              <span>{{ activeMetrics.pending }} Antre</span>
            </button>
            <span
              v-else
              class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-semibold shrink-0"
            >
              <CheckCircle2 class="w-3 h-3" />
              <span>Terverifikasi</span>
            </span>
          </div>

          <!-- 2. 3 Summary KPI Cards -->
          <div class="grid grid-cols-3 gap-2 tabular-nums">
            <div class="rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200/80 dark:border-slate-800 p-2.5">
              <div class="flex items-center justify-between text-[10px] font-medium text-slate-500 dark:text-slate-400">
                <span>Total Dokumen</span>
                <FileText class="w-3 h-3 text-[#00A99D]" />
              </div>
              <div class="mt-1 text-base font-extrabold text-slate-900 dark:text-white leading-none">
                {{ activeMetrics.totalDocs }}
              </div>
              <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400 truncate">
                +{{ activeMetrics.periodDocs }} dlm 30h ({{ activeMetrics.loadSharePct }}%)
              </div>
            </div>

            <div class="rounded-lg bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200/70 dark:border-emerald-800/40 p-2.5">
              <div class="flex items-center justify-between text-[10px] font-medium text-emerald-700 dark:text-emerald-300">
                <span>Disetujui</span>
                <CheckCircle2 class="w-3 h-3" />
              </div>
              <div class="mt-1 text-base font-extrabold text-emerald-800 dark:text-emerald-200 leading-none">
                {{ activeMetrics.approved }}
              </div>
              <div class="mt-1 text-[10px] text-emerald-700/80 dark:text-emerald-300/80 truncate">
                {{ approvalRatePct }}% selesai
              </div>
            </div>

            <div
              class="rounded-lg border p-2.5"
              :class="activeMetrics.pending > 0
                ? 'bg-amber-50/70 dark:bg-amber-950/25 border-amber-200 dark:border-amber-800/50'
                : 'bg-slate-50 dark:bg-[#132623] border-slate-200/80 dark:border-slate-800'"
            >
              <div
                class="flex items-center justify-between text-[10px] font-medium"
                :class="activeMetrics.pending > 0 ? 'text-amber-700 dark:text-amber-300' : 'text-slate-500 dark:text-slate-400'"
              >
                <span>Antrean Verif</span>
                <Clock3 class="w-3 h-3" />
              </div>
              <div
                class="mt-1 text-base font-extrabold leading-none"
                :class="activeMetrics.pending > 0 ? 'text-amber-700 dark:text-amber-200' : 'text-slate-900 dark:text-white'"
              >
                {{ activeMetrics.pending }}
              </div>
              <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400 truncate">
                {{ activeOfficeNode.last_human || 'Siaga aktif' }}
              </div>
            </div>
          </div>

          <!-- 3. Rincian Layanan Travel Consent di Wilker Ini -->
          <div class="rounded-lg bg-slate-50/80 dark:bg-[#132623] border border-slate-200/80 dark:border-slate-800 p-2.5">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-bold text-slate-800 dark:text-slate-100">
                Rincian Layanan Travel Consent
              </span>
              <Link
                href="/travel-consent"
                class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-[#005851] dark:text-[#5eead4] hover:underline"
              >
                <span>Buka Hub</span>
                <ArrowUpRight class="w-3 h-3" />
              </Link>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
              <Link
                v-for="mod in moduleBreakdown"
                :key="mod.key"
                :href="mod.href"
                class="group rounded-md bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 hover:border-[#00A99D] px-2 py-1.5 transition-colors"
              >
                <div class="flex items-center justify-between gap-1.5">
                  <span class="inline-flex items-center gap-1.5 min-w-0 text-[11px] font-medium text-slate-700 dark:text-slate-200">
                    <span class="w-5 h-5 rounded flex items-center justify-center shrink-0" :class="mod.badgeClass">
                      <component :is="mod.icon" class="w-3 h-3" />
                    </span>
                    <span class="truncate">{{ mod.label }}</span>
                  </span>
                  <span class="text-xs font-bold font-mono tabular-nums text-slate-900 dark:text-white shrink-0">
                    {{ mod.count }}
                  </span>
                </div>
                <div class="mt-1 h-1 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="mod.barClass"
                    :style="{ width: `${mod.count > 0 ? Math.max(8, mod.pct) : 0}%` }"
                  ></div>
                </div>
              </Link>
            </div>
          </div>

          <!-- 4. Ringkasan SINKARKES Wilker Ini -->
          <div class="rounded-lg bg-[#F4FBF9] dark:bg-[#002D29]/60 border border-[#00A99D]/25 px-3 py-2">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-1.5 text-[11px] font-bold text-[#005851] dark:text-[#5eead4]">
                <BarChart3 class="w-3.5 h-3.5 text-[#00A99D]" />
                <span>Pelaporan SINKARKES ({{ sinkarkes?.year || 2026 }})</span>
              </div>
              <span
                v-if="activeMetrics.sinkarkes.matched && activeMetrics.sinkarkes.compliancePercent !== null"
                class="px-1.5 py-0.5 rounded bg-white dark:bg-[#003B36] border border-[#00A99D]/30 text-[10px] font-mono font-bold text-[#005851] dark:text-[#99CC33] tabular-nums"
              >
                {{ activeMetrics.sinkarkes.compliancePercent }}% &bull; {{ activeMetrics.sinkarkes.filledMonths }}/12 bln
              </span>
              <span
                v-else
                class="px-1.5 py-0.5 rounded bg-white dark:bg-[#003B36] border border-[#00A99D]/30 text-[10px] font-mono font-bold text-[#005851] dark:text-[#99CC33] tabular-nums"
              >
                Balai {{ sinkarkesFallbackCompliance }}%
              </span>
            </div>

            <div
              v-if="activeMetrics.sinkarkes.matched"
              class="mt-2 grid grid-cols-4 gap-1.5 text-center tabular-nums"
            >
              <div class="rounded bg-white/85 dark:bg-[#0e1b19] px-1.5 py-1 border border-slate-200/70 dark:border-slate-800">
                <div class="text-[9px] text-slate-400">Angkut</div>
                <div class="text-[11px] font-bold text-slate-800 dark:text-slate-100">{{ activeMetrics.sinkarkes.alatAngkut.toLocaleString('id-ID') }}</div>
              </div>
              <div class="rounded bg-white/85 dark:bg-[#0e1b19] px-1.5 py-1 border border-slate-200/70 dark:border-slate-800">
                <div class="text-[9px] text-slate-400">Orang</div>
                <div class="text-[11px] font-bold text-slate-800 dark:text-slate-100">{{ activeMetrics.sinkarkes.orang.toLocaleString('id-ID') }}</div>
              </div>
              <div class="rounded bg-white/85 dark:bg-[#0e1b19] px-1.5 py-1 border border-slate-200/70 dark:border-slate-800">
                <div class="text-[9px] text-slate-400">Dokumen</div>
                <div class="text-[11px] font-bold text-slate-800 dark:text-slate-100">{{ activeMetrics.sinkarkes.dokumen.toLocaleString('id-ID') }}</div>
              </div>
              <div class="rounded bg-white/85 dark:bg-[#0e1b19] px-1.5 py-1 border border-slate-200/70 dark:border-slate-800">
                <div class="text-[9px] text-slate-400">UKP</div>
                <div class="text-[11px] font-bold text-slate-800 dark:text-slate-100">{{ activeMetrics.sinkarkes.layanan.toLocaleString('id-ID') }}</div>
              </div>
            </div>
            <p v-else class="mt-1 text-[10.5px] text-slate-600 dark:text-slate-300">
              Pusat konsolidasi pelaporan SINKARKES dari seluruh Wilayah Kerja BKK Kelas I Bandung.
            </p>
          </div>
        </div>

        <!-- 5. Pindah Cepat & Perbandingan Antar Wilker -->
        <div class="pt-2 border-t border-slate-200/80 dark:border-slate-800">
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
              Peringkat Beban Kerja Wilker
            </span>
            <div class="inline-flex items-center gap-1 text-[10px]">
              <button
                v-for="tab in modaFilterTabs"
                :key="tab.id"
                type="button"
                @click="activeModaFilter = tab.id"
                class="px-1.5 py-0.5 rounded font-semibold transition-colors cursor-pointer"
                :class="activeModaFilter === tab.id
                  ? 'bg-[#005851] text-white'
                  : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'"
              >
                {{ tab.label }}
              </button>
            </div>
          </div>

          <div class="space-y-1 max-h-[148px] overflow-y-auto pr-0.5">
            <button
              v-for="office in filteredMarkers"
              :key="`rank-${office.no}`"
              type="button"
              @click="emit('select-office', office)"
              class="w-full flex items-center justify-between gap-2 px-2 py-1 rounded-md text-left border transition-colors cursor-pointer"
              :class="selectedOffice?.no === office.no
                ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 border-[#00A99D] text-[#004640] dark:text-white'
                : 'bg-slate-50/70 dark:bg-[#132623] border-slate-200/70 dark:border-slate-800 hover:bg-white dark:hover:bg-[#18312d] text-slate-700 dark:text-slate-200'"
            >
              <div class="flex items-center gap-1.5 min-w-0 flex-1">
                <span class="font-mono text-[9.5px] font-bold px-1 py-0.2 rounded bg-white dark:bg-[#0e1b19] text-[#005851] dark:text-[#5eead4] border border-slate-200/80 dark:border-slate-700 shrink-0">
                  {{ office.shortCode }}
                </span>
                <span class="text-[11px] font-medium truncate">{{ office.shortTitle }}</span>
                <span
                  v-if="(office.pending || 0) > 0"
                  class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"
                  :title="`${office.pending} menunggu verifikasi`"
                ></span>
              </div>

              <div class="flex items-center gap-2 shrink-0 w-24">
                <div class="flex-1 h-1.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                  <div
                    class="h-full rounded-full bg-[#00A99D]"
                    :style="{ width: `${office.total > 0 ? Math.max(8, Math.round((office.total / Math.max(1, maxOfficeTotal)) * 100)) : 0}%` }"
                  ></div>
                </div>
                <span class="text-[11px] font-mono font-bold tabular-nums w-7 text-right">
                  {{ office.total || 0 }}
                </span>
              </div>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
