<script setup>
import { ref, computed, watch, onMounted, onUnmounted, defineAsyncComponent } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
  filterWestJavaFlights,
  filterJavaVessels,
  formatAltitudeFt,
  formatSpeedKmh,
  formatKnots,
  formatSeenMinutesAgo,
  getHeadingCardinal,
} from './flightRadarUtils';
import {
  Globe,
  Box,
  RotateCw,
  MapPin,
  Compass,
  Plane,
  Ship,
  RefreshCw,
  Search,
  Crosshair,
  ArrowUpRight,
  CheckCircle2,
  Navigation,
  AlertCircle,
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
let pollTimer = null;

const activeMapLayer = ref('auto');
const mapCenter = ref([107.68, -6.74]);
const mapZoom = ref(8.05);
const mapPitch = ref(25);
const mapBearing = ref(0);
const isOrbiting = ref(false);
const isNodeCardMinimized = ref(false);

// Radar Mode ('flights' | 'vessels')
const activeRadarTab = ref('flights');

// Live West Java ADS-B Flight Radar state
const flights = ref([]);
const flightStats = ref({ total: 0, near_wilker: 0, transit: 0 });
const flightProvider = ref('adsb.fi');
const flightFetchedAt = ref('');
const flightError = ref('');
const isLoadingFlights = ref(false);
const activeZoneFilter = ref('all');
const searchFlight = ref('');
const selectedFlightHex = ref('');

// Live Sunda Strait & Java Sea AIS Vessel Radar state
const vessels = ref([]);
const vesselStats = ref({ total: 0, west_java_corridor: 0, java_sea: 0 });
const vesselProvider = ref('AISStream');
const vesselFetchedAt = ref('');
const vesselError = ref('');
const isLoadingVessels = ref(false);
const activeVesselZoneFilter = ref('all');
const searchVessel = ref('');
const selectedVesselMmsi = ref('');

const autoRefreshEnabled = ref(true);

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
  selectedFlightHex.value = '';
  selectedVesselMmsi.value = '';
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

const fetchFlights = async (forceRefresh = false) => {
  if (isLoadingFlights.value) return;
  isLoadingFlights.value = true;
  flightError.value = '';

  try {
    const url = forceRefresh ? '/dashboard/flight-radar?refresh=1' : '/dashboard/flight-radar';
    const res = await fetch(url, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);

    const data = await res.json();
    flights.value = Array.isArray(data.flights) ? data.flights : [];
    flightStats.value = data.stats || { total: flights.value.length, near_wilker: 0, transit: flights.value.length };
    flightProvider.value = data.provider || 'adsb.fi';
    flightFetchedAt.value = data.fetched_at || '';
    flightError.value = data.error || '';

    if (selectedFlightHex.value && !flights.value.some((f) => f.hex === selectedFlightHex.value)) {
      selectedFlightHex.value = '';
    }
  } catch {
    flightError.value = 'Gagal memuat data radar penerbangan Jawa Barat.';
  } finally {
    isLoadingFlights.value = false;
  }
};

const fetchVessels = async (forceCollect = false) => {
  if (isLoadingVessels.value) return;
  isLoadingVessels.value = true;
  vesselError.value = '';

  try {
    const url = forceCollect ? '/dashboard/vessel-radar?refresh=1' : '/dashboard/vessel-radar';
    const res = await fetch(url, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);

    const data = await res.json();
    vessels.value = Array.isArray(data.vessels) ? data.vessels : [];
    vesselStats.value = data.stats || { total: vessels.value.length, west_java_corridor: 0, java_sea: vessels.value.length };
    vesselProvider.value = data.provider || 'AISStream';
    vesselFetchedAt.value = data.fetched_at || '';
    vesselError.value = data.error || '';

    if (selectedVesselMmsi.value && !vessels.value.some((v) => v.mmsi === selectedVesselMmsi.value)) {
      selectedVesselMmsi.value = '';
    }
  } catch {
    vesselError.value = 'Gagal memuat data radar kapal AIS Laut Jawa.';
  } finally {
    isLoadingVessels.value = false;
  }
};

const refreshActiveRadar = () => {
  if (activeRadarTab.value === 'vessels') {
    fetchVessels(true);
  } else {
    fetchFlights(true);
  }
};

const isActiveLoading = computed(() =>
  activeRadarTab.value === 'vessels' ? isLoadingVessels.value : isLoadingFlights.value
);

const filteredFlights = computed(() => {
  return filterWestJavaFlights(flights.value, {
    zone: activeZoneFilter.value,
    query: searchFlight.value,
  });
});

const filteredVessels = computed(() => {
  return filterJavaVessels(vessels.value, {
    zone: activeVesselZoneFilter.value,
    query: searchVessel.value,
  });
});

const zoneFilterTabs = computed(() => [
  { id: 'all', label: `Semua (${flightStats.value.total || flights.value.length})` },
  { id: 'near_wilker', label: `Dekat BDO/KJT (${flightStats.value.near_wilker || 0})` },
  { id: 'transit', label: `Lintas (${flightStats.value.transit || 0})` },
]);

const vesselZoneFilterTabs = computed(() => [
  { id: 'all', label: `Semua (${vesselStats.value.total || vessels.value.length})` },
  { id: 'west_java_corridor', label: `Koridor Jabar (${vesselStats.value.west_java_corridor || 0})` },
  { id: 'java_sea', label: `Laut Jawa/Sunda (${vesselStats.value.java_sea || 0})` },
]);

const spotlightFlight = computed(() => {
  if (selectedFlightHex.value) {
    const exact = flights.value.find((f) => f.hex === selectedFlightHex.value);
    if (exact) return exact;
  }
  return filteredFlights.value[0] || flights.value[0] || null;
});

const spotlightVessel = computed(() => {
  if (selectedVesselMmsi.value) {
    const exact = vessels.value.find((v) => v.mmsi === selectedVesselMmsi.value);
    if (exact) return exact;
  }
  return filteredVessels.value[0] || vessels.value[0] || null;
});

const selectFlight = (flight, flyCamera = true) => {
  if (!flight) return;
  activeRadarTab.value = 'flights';
  selectedFlightHex.value = flight.hex;
  selectedVesselMmsi.value = '';
  if (flyCamera) {
    ensureMapMounted();
    if (mapComponentRef.value && Number.isFinite(Number(flight.lng)) && Number.isFinite(Number(flight.lat))) {
      mapComponentRef.value.flyTo([Number(flight.lng), Number(flight.lat)], 9.6, 25, 0);
    }
  }
};

const selectVessel = (vessel, flyCamera = true) => {
  if (!vessel) return;
  activeRadarTab.value = 'vessels';
  selectedVesselMmsi.value = vessel.mmsi;
  selectedFlightHex.value = '';
  if (flyCamera) {
    ensureMapMounted();
    if (mapComponentRef.value && Number.isFinite(Number(vessel.lng)) && Number.isFinite(Number(vessel.lat))) {
      mapComponentRef.value.flyTo([Number(vessel.lng), Number(vessel.lat)], 8.8, 25, 0);
    }
  }
};

const activeOfficeNode = computed(() => {
  return props.activeMapNode || props.bkkMapMarkers?.[0] || null;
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

  fetchFlights(false);
  fetchVessels(false);
  pollTimer = setInterval(() => {
    if (autoRefreshEnabled.value && (typeof document === 'undefined' || !document.hidden)) {
      fetchFlights(false);
      fetchVessels(false);
    }
  }, 45000);
});

onUnmounted(() => {
  if (mapObserver) {
    mapObserver.disconnect();
    mapObserver = null;
  }
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
  if (isOrbiting.value && mapComponentRef.value) {
    mapComponentRef.value.toggleOrbit();
  }
});

defineExpose({ flyToNode });
</script>

<template>
  <div class="bg-white dark:bg-[#00221F] rounded-xl border border-slate-200/90 dark:border-slate-700/90 shadow-[0_1px_2px_rgba(15,23,42,0.03)] overflow-hidden font-sans">
    <!-- Top Command Bar -->
    <div class="px-4 py-2.5 bg-[#004640] text-white flex flex-wrap items-center justify-between gap-2.5 border-b border-[#003B36]">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-md bg-[#00A99D] text-white flex items-center justify-center shrink-0">
          <Globe class="w-4 h-4" />
        </div>
        <div>
          <div class="flex flex-wrap items-center gap-1.5">
            <h2 class="text-xs sm:text-sm font-bold tracking-tight text-white">
              Peta Wilker &amp; Radar Lalu Lintas Udara / Laut
            </h2>
            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-semibold bg-[#002D29] text-[#99DFD6] border border-[#00A99D]/30">
              {{ flights.length }} PESAWAT
            </span>
            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-semibold bg-[#002D29] text-[#99CC33] border border-[#99CC33]/35">
              {{ vessels.length }} KAPAL
            </span>
          </div>
          <p class="text-[11px] text-slate-200/85">
            Pantauan gratis ADS-B Jawa Barat &amp; AIS Selat Sunda–Laut Jawa serta {{ bkkMapMarkers.length || 7 }} Wilker BKK Bandung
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

    <!-- Fly to Wilker Ribbon -->
    <div class="px-3.5 py-1.5 bg-slate-50 dark:bg-[#002D29] border-b border-slate-200 dark:border-[#003B36] text-slate-700 dark:text-white flex flex-wrap items-center justify-between gap-2 text-xs">
      <div class="flex flex-wrap items-center gap-1">
        <span class="text-[10px] font-mono font-semibold tracking-wider uppercase text-[#005851] dark:text-[#99CC33] mr-1 flex items-center gap-1">
          <MapPin class="w-3 h-3 text-[#00A99D] dark:text-[#99CC33]" />
          WILKER:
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

      <div class="text-[10px] font-medium text-slate-500 dark:text-slate-300 hidden xl:flex items-center gap-2.5">
        <span class="inline-flex items-center gap-1">
          <span class="w-2 h-2 rounded-full bg-amber-500"></span>
          Pesawat Area Bandara
        </span>
        <span class="inline-flex items-center gap-1">
          <span class="w-2 h-2 rounded-full bg-sky-500"></span>
          Lintas Jabar
        </span>
        <span class="inline-flex items-center gap-1">
          <span class="w-2 h-2 rounded-xs bg-teal-500"></span>
          Kapal AIS
        </span>
      </div>
    </div>

    <!-- Body: Map (Left) + Dual Radar Cockpit (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 lg:items-stretch divide-y lg:divide-y-0 lg:divide-x divide-slate-200 dark:divide-slate-800 bg-slate-100 dark:bg-[#00221F]">
      <!-- Left: WebGL Map with BKK Nodes + Live Flights + Live AIS Ships -->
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
            :flights="flights"
            :selectedFlightHex="selectedFlightHex"
            :vessels="vessels"
            :selectedVesselMmsi="selectedVesselMmsi"
            height="100%"
            @selectMarker="(m) => emit('select-office', m)"
            @selectFlight="(f) => selectFlight(f, false)"
            @selectVessel="(v) => selectVessel(v, false)"
            @mapMove="onCameraMove"
          />
          <div
            v-else
            class="w-full h-full flex flex-col items-center justify-center gap-2 text-center px-4 bg-[#F0FAF8] dark:bg-[#00221F] text-[#005851] dark:text-[#99DFD6]"
          >
            <Globe class="w-8 h-8 text-[#00A99D] animate-pulse" />
            <p class="text-xs font-semibold text-slate-800 dark:text-white">Peta Geospasial &amp; Radar Udara / Laut</p>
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

      <!-- Right Panel: Live Flight Radar & Java Sea Vessel AIS -->
      <div class="lg:col-span-5 2xl:col-span-4 bg-white dark:bg-[#0e1b19] text-slate-800 dark:text-slate-100 p-3.5 sm:p-4 flex flex-col justify-between gap-2.5">
        <!-- Top Mode Switcher + Actions -->
        <div class="space-y-2.5">
          <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80 dark:border-slate-800">
            <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-[#132623] border border-slate-200/80 dark:border-slate-800 text-[11px] font-semibold">
              <button
                type="button"
                @click="activeRadarTab = 'flights'"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md transition-colors cursor-pointer"
                :class="activeRadarTab === 'flights'
                  ? 'bg-[#005851] text-white shadow-2xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-[#005851]'"
              >
                <Plane class="w-3.5 h-3.5" />
                <span>Pesawat ({{ flights.length }})</span>
              </button>
              <button
                type="button"
                @click="activeRadarTab = 'vessels'"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md transition-colors cursor-pointer"
                :class="activeRadarTab === 'vessels'
                  ? 'bg-[#005851] text-white shadow-2xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-[#005851]'"
              >
                <Ship class="w-3.5 h-3.5" />
                <span>Kapal ({{ vessels.length }})</span>
              </button>
            </div>

            <div class="flex items-center gap-1 shrink-0">
              <button
                type="button"
                @click="autoRefreshEnabled = !autoRefreshEnabled"
                class="px-2 py-1 rounded-md text-[10px] font-semibold border transition-colors cursor-pointer"
                :class="autoRefreshEnabled
                  ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#5eead4] border-[#00A99D]/40'
                  : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                title="Aktifkan/jeda pembaruan otomatis tiap 45 detik"
              >
                {{ autoRefreshEnabled ? 'Live 45d' : 'Jeda' }}
              </button>
              <button
                type="button"
                @click="refreshActiveRadar"
                :disabled="isActiveLoading"
                :aria-label="activeRadarTab === 'vessels' ? 'Segarkan radar kapal laut AIS' : 'Segarkan radar penerbangan Jawa Barat'"
                :title="activeRadarTab === 'vessels' ? 'Tarik ulang data kapal AISStream (~24 dtk)' : 'Segarkan data penerbangan sekarang'"
                class="p-1.5 rounded-md bg-slate-50 dark:bg-slate-800 hover:bg-[#E6F7F5] dark:hover:bg-[#003B36] text-slate-600 dark:text-slate-200 border border-slate-200 dark:border-slate-700 cursor-pointer disabled:opacity-50"
              >
                <RefreshCw class="w-3.5 h-3.5" :class="isActiveLoading ? 'animate-spin text-[#00A99D]' : ''" />
              </button>
            </div>
          </div>

          <!-- ==================== TAB 1: FLIGHTS ==================== -->
          <template v-if="activeRadarTab === 'flights'">
            <div class="flex items-center justify-between text-[10.5px] text-slate-500 dark:text-slate-400">
              <span class="font-semibold text-slate-700 dark:text-slate-200">
                Flight Radar Jawa Barat
              </span>
              <span class="tabular-nums">
                Sumber: <strong class="font-mono text-[#005851] dark:text-[#5eead4]">{{ flightProvider }}</strong>
                <span v-if="flightFetchedAt"> &bull; {{ flightFetchedAt }}</span>
              </span>
            </div>

            <div class="space-y-1.5">
              <div class="flex flex-wrap items-center gap-1 text-[10.5px]">
                <button
                  v-for="tab in zoneFilterTabs"
                  :key="tab.id"
                  type="button"
                  @click="activeZoneFilter = tab.id"
                  class="px-2 py-0.5 rounded-md font-semibold transition-colors cursor-pointer border"
                  :class="activeZoneFilter === tab.id
                    ? 'bg-[#005851] text-white border-[#005851]'
                    : 'bg-slate-50 dark:bg-[#132623] text-slate-600 dark:text-slate-300 border-slate-200/80 dark:border-slate-800 hover:border-[#00A99D]'"
                >
                  {{ tab.label }}
                </button>
              </div>

              <div class="relative">
                <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input
                  v-model="searchFlight"
                  type="text"
                  placeholder="Cari callsign, PK-..., maskapai, tipe pesawat..."
                  class="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200 dark:border-slate-800 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#00A99D]"
                />
              </div>
            </div>

            <!-- Spotlight Flight -->
            <div
              v-if="spotlightFlight"
              class="rounded-lg bg-[#F4FBF9] dark:bg-[#002D29]/65 border border-[#00A99D]/30 p-2.5 space-y-2"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-[#005851] text-white font-mono text-[10.5px] font-bold">
                      {{ spotlightFlight.callsign }}
                    </span>
                    <span
                      v-if="spotlightFlight.registration"
                      class="px-1.5 py-0.5 rounded bg-white dark:bg-[#0e1b19] border border-slate-200 dark:border-slate-700 font-mono text-[10px] font-semibold text-slate-700 dark:text-slate-200"
                    >
                      {{ spotlightFlight.registration }}
                    </span>
                    <span
                      v-if="spotlightFlight.inspected_in_sadaya"
                      class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 text-[9.5px] font-semibold"
                    >
                      <CheckCircle2 class="w-2.5 h-2.5" />
                      Tercatat BKK
                    </span>
                  </div>
                  <p class="text-[11px] font-semibold text-slate-800 dark:text-slate-100 mt-1 truncate">
                    {{ spotlightFlight.airline || 'Penerbangan Sipil' }}
                    <span v-if="spotlightFlight.aircraft_desc || spotlightFlight.aircraft_type" class="text-slate-500 dark:text-slate-400 font-normal">
                      &bull; {{ spotlightFlight.aircraft_desc || spotlightFlight.aircraft_type }}
                    </span>
                  </p>
                </div>

                <span
                  class="px-1.5 py-0.5 rounded-full text-[9.5px] font-semibold shrink-0 border"
                  :class="spotlightFlight.phase === 'approach'
                    ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'
                    : 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60'"
                >
                  {{ spotlightFlight.phase_label }}
                </span>
              </div>

              <div class="grid grid-cols-3 gap-1.5 text-[10px] tabular-nums">
                <div class="rounded bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Ketinggian</span>
                  <strong class="text-slate-900 dark:text-white">{{ formatAltitudeFt(spotlightFlight.altitude_ft, spotlightFlight.on_ground) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Kecepatan</span>
                  <strong class="text-slate-900 dark:text-white">{{ formatSpeedKmh(spotlightFlight.ground_speed_kmh, spotlightFlight.ground_speed_kts) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Arah &amp; Jarak</span>
                  <strong class="text-[#005851] dark:text-[#5eead4]">
                    {{ spotlightFlight.track_deg }}&deg; {{ getHeadingCardinal(spotlightFlight.track_deg) }} &bull; {{ spotlightFlight.nearest_distance_km }} km {{ spotlightFlight.nearest_airport_code }}
                  </strong>
                </div>
              </div>

              <div class="flex items-center justify-between gap-2 pt-0.5 text-[10.5px]">
                <button
                  type="button"
                  @click="selectFlight(spotlightFlight, true)"
                  class="inline-flex items-center gap-1 font-semibold text-[#005851] dark:text-[#5eead4] hover:underline cursor-pointer"
                >
                  <Crosshair class="w-3 h-3" />
                  <span>Fokus di Peta</span>
                </button>
                <Link
                  :href="`/travel-consent/aircraft?aircraft_search=${encodeURIComponent(spotlightFlight.registration || spotlightFlight.callsign)}`"
                  class="inline-flex items-center gap-0.5 font-semibold text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#99CC33]"
                >
                  <span>Cek Sanitasi Pesawat</span>
                  <ArrowUpRight class="w-3 h-3" />
                </Link>
              </div>
            </div>
          </template>

          <!-- ==================== TAB 2: VESSELS (AIS) ==================== -->
          <template v-else>
            <div class="flex items-center justify-between text-[10.5px] text-slate-500 dark:text-slate-400">
              <span class="font-semibold text-slate-700 dark:text-slate-200">
                Radar Kapal AIS (Selat Sunda &amp; Laut Jawa)
              </span>
              <span class="tabular-nums">
                Sumber: <strong class="font-mono text-[#005851] dark:text-[#5eead4]">{{ vesselProvider }}</strong>
                <span v-if="vesselFetchedAt"> &bull; {{ vesselFetchedAt }}</span>
              </span>
            </div>

            <div class="space-y-1.5">
              <div class="flex flex-wrap items-center gap-1 text-[10.5px]">
                <button
                  v-for="tab in vesselZoneFilterTabs"
                  :key="tab.id"
                  type="button"
                  @click="activeVesselZoneFilter = tab.id"
                  class="px-2 py-0.5 rounded-md font-semibold transition-colors cursor-pointer border"
                  :class="activeVesselZoneFilter === tab.id
                    ? 'bg-[#005851] text-white border-[#005851]'
                    : 'bg-slate-50 dark:bg-[#132623] text-slate-600 dark:text-slate-300 border-slate-200/80 dark:border-slate-800 hover:border-[#00A99D]'"
                >
                  {{ tab.label }}
                </button>
              </div>

              <div class="relative">
                <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input
                  v-model="searchVessel"
                  type="text"
                  placeholder="Cari nama kapal, MMSI, IMO, tujuan..."
                  class="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200 dark:border-slate-800 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#00A99D]"
                />
              </div>
            </div>

            <!-- Spotlight Vessel -->
            <div
              v-if="spotlightVessel"
              class="rounded-lg bg-[#F4FBF9] dark:bg-[#002D29]/65 border border-[#00A99D]/30 p-2.5 space-y-2"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-[#005851] text-white font-mono text-[10.5px] font-bold">
                      {{ spotlightVessel.name }}
                    </span>
                    <span class="px-1.5 py-0.5 rounded bg-white dark:bg-[#0e1b19] border border-slate-200 dark:border-slate-700 font-mono text-[10px] font-semibold text-slate-700 dark:text-slate-200">
                      MMSI {{ spotlightVessel.mmsi }}
                    </span>
                    <span
                      v-if="spotlightVessel.inspected_in_sadaya"
                      class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 text-[9.5px] font-semibold"
                    >
                      <CheckCircle2 class="w-2.5 h-2.5" />
                      Tercatat BKK
                    </span>
                  </div>
                  <p class="text-[11px] font-semibold text-slate-800 dark:text-slate-100 mt-1 truncate">
                    {{ spotlightVessel.vessel_type }}
                    <span v-if="spotlightVessel.destination" class="text-slate-500 dark:text-slate-400 font-normal">
                      &bull; Tujuan: {{ spotlightVessel.destination }}
                    </span>
                  </p>
                </div>

                <span
                  class="px-1.5 py-0.5 rounded-full text-[9.5px] font-semibold shrink-0 border"
                  :class="spotlightVessel.in_west_java_corridor
                    ? 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60'
                    : 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60'"
                >
                  {{ spotlightVessel.zone_label }}
                </span>
              </div>

              <div class="grid grid-cols-3 gap-1.5 text-[10px] tabular-nums">
                <div class="rounded bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Kecepatan</span>
                  <strong class="text-slate-900 dark:text-white">{{ formatKnots(spotlightVessel.speed_kts) }} ({{ spotlightVessel.speed_kmh }} km/j)</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Haluan</span>
                  <strong class="text-slate-900 dark:text-white">{{ spotlightVessel.course_deg }}&deg; {{ getHeadingCardinal(spotlightVessel.course_deg) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0e1b19] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Pel. Terdekat</span>
                  <strong class="text-[#005851] dark:text-[#5eead4]">
                    {{ spotlightVessel.nearest_distance_km }} km {{ spotlightVessel.nearest_port_code }}
                  </strong>
                </div>
              </div>

              <div class="flex items-center justify-between gap-2 pt-0.5 text-[10.5px]">
                <button
                  type="button"
                  @click="selectVessel(spotlightVessel, true)"
                  class="inline-flex items-center gap-1 font-semibold text-[#005851] dark:text-[#5eead4] hover:underline cursor-pointer"
                >
                  <Crosshair class="w-3 h-3" />
                  <span>Fokus di Peta</span>
                </button>
                <Link
                  :href="`/travel-consent/ship?ship_search=${encodeURIComponent(spotlightVessel.name)}`"
                  class="inline-flex items-center gap-0.5 font-semibold text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#99CC33]"
                >
                  <span>Cek Sanitasi Kapal</span>
                  <ArrowUpRight class="w-3 h-3" />
                </Link>
              </div>
            </div>
          </template>
        </div>

        <!-- Scrollable List -->
        <div class="flex-1 min-h-0 flex flex-col">
          <!-- Flight List View -->
          <template v-if="activeRadarTab === 'flights'">
            <div v-if="flightError && flights.length === 0" class="rounded-lg border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-3 text-center space-y-2 my-auto">
              <AlertCircle class="w-5 h-5 text-amber-600 dark:text-amber-400 mx-auto" />
              <p class="text-[11px] text-amber-800 dark:text-amber-200">{{ flightError }}</p>
              <button
                type="button"
                @click="fetchFlights(true)"
                class="px-2.5 py-1 rounded-md bg-[#005851] text-white text-[11px] font-semibold cursor-pointer"
              >
                Coba Lagi
              </button>
            </div>

            <div v-else-if="isLoadingFlights && flights.length === 0" class="space-y-1.5 py-2">
              <div v-for="n in 4" :key="n" class="h-11 rounded-lg bg-slate-100 dark:bg-slate-800/70 animate-pulse"></div>
            </div>

            <div v-else-if="filteredFlights.length === 0" class="rounded-lg border border-dashed border-slate-200 dark:border-slate-700 p-4 text-center my-auto">
              <Plane class="w-5 h-5 text-slate-400 mx-auto mb-1" />
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Tidak ada pesawat yang cocok dengan filter di ruang udara Jawa Barat saat ini.
              </p>
            </div>

            <div v-else class="space-y-1 max-h-[225px] overflow-y-auto pr-0.5">
              <button
                v-for="flight in filteredFlights"
                :key="flight.hex || flight.callsign"
                type="button"
                @click="selectFlight(flight, true)"
                class="w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-left transition-colors cursor-pointer"
                :class="selectedFlightHex === flight.hex
                  ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 border-[#00A99D] text-[#004640] dark:text-white'
                  : 'bg-slate-50/75 dark:bg-[#132623] border-slate-200/75 dark:border-slate-800 hover:bg-white dark:hover:bg-[#18312d] text-slate-700 dark:text-slate-200'"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <div
                    class="w-6 h-6 rounded-md flex items-center justify-center shrink-0 border"
                    :class="flight.phase === 'approach'
                      ? 'bg-amber-50 border-amber-200 text-amber-600 dark:bg-amber-950/50 dark:border-amber-800 dark:text-amber-300'
                      : 'bg-sky-50 border-sky-200 text-sky-600 dark:bg-sky-950/50 dark:border-sky-800 dark:text-sky-300'"
                  >
                    <Navigation
                      class="w-3 h-3"
                      :style="{ transform: `rotate(${Number(flight.track_deg || 0)}deg)` }"
                    />
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <span class="font-mono text-[11px] font-bold text-slate-900 dark:text-white">
                        {{ flight.callsign }}
                      </span>
                      <span v-if="flight.registration" class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                        {{ flight.registration }}
                      </span>
                      <span v-if="flight.aircraft_type" class="text-[9.5px] px-1 rounded bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-mono">
                        {{ flight.aircraft_type }}
                      </span>
                    </div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                      {{ flight.airline || flight.aircraft_desc || 'Penerbangan Sipil' }} &bull; {{ flight.nearest_distance_km }} km ke {{ flight.nearest_airport_code }}
                    </div>
                  </div>
                </div>

                <div class="text-right font-mono tabular-nums shrink-0">
                  <div class="text-[10.5px] font-bold text-slate-800 dark:text-slate-100">
                    {{ formatAltitudeFt(flight.altitude_ft, flight.on_ground) }}
                  </div>
                  <div class="text-[9.5px] text-slate-500 dark:text-slate-400">
                    {{ formatSpeedKmh(flight.ground_speed_kmh, flight.ground_speed_kts) }}
                  </div>
                </div>
              </button>
            </div>
          </template>

          <!-- Vessel List View -->
          <template v-else>
            <div v-if="vesselError && vessels.length === 0" class="rounded-lg border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-3 text-center space-y-2 my-auto">
              <AlertCircle class="w-5 h-5 text-amber-600 dark:text-amber-400 mx-auto" />
              <p class="text-[11px] text-amber-800 dark:text-amber-200">{{ vesselError }}</p>
              <button
                type="button"
                @click="fetchVessels(true)"
                class="px-2.5 py-1 rounded-md bg-[#005851] text-white text-[11px] font-semibold cursor-pointer"
              >
                Tarik Data AIS
              </button>
            </div>

            <div v-else-if="isLoadingVessels && vessels.length === 0" class="space-y-1.5 py-2 text-center">
              <div v-for="n in 3" :key="n" class="h-11 rounded-lg bg-slate-100 dark:bg-slate-800/70 animate-pulse"></div>
              <p class="text-[10px] text-slate-400">Menghubungkan stream AISStream Laut Jawa (~20 detik)...</p>
            </div>

            <div v-else-if="filteredVessels.length === 0" class="rounded-lg border border-dashed border-slate-200 dark:border-slate-700 p-4 text-center my-auto space-y-1.5">
              <Ship class="w-5 h-5 text-slate-400 mx-auto" />
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Belum ada sinyal kapal AIS yang tertangkap oleh stasiun komunitas di area filter ini.
              </p>
              <p class="text-[10px] text-slate-400 dark:text-slate-500">
                Cakupan gratis AISStream bergantung pada receiver sukarelawan pesisir Laut Jawa.
              </p>
            </div>

            <div v-else class="space-y-1 max-h-[225px] overflow-y-auto pr-0.5">
              <button
                v-for="vessel in filteredVessels"
                :key="vessel.mmsi"
                type="button"
                @click="selectVessel(vessel, true)"
                class="w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border text-left transition-colors cursor-pointer"
                :class="selectedVesselMmsi === vessel.mmsi
                  ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 border-[#00A99D] text-[#004640] dark:text-white'
                  : 'bg-slate-50/75 dark:bg-[#132623] border-slate-200/75 dark:border-slate-800 hover:bg-white dark:hover:bg-[#18312d] text-slate-700 dark:text-slate-200'"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <div
                    class="w-6 h-6 rounded-md flex items-center justify-center shrink-0 border"
                    :class="vessel.in_west_java_corridor
                      ? 'bg-teal-50 border-teal-200 text-teal-600 dark:bg-teal-950/50 dark:border-teal-800 dark:text-teal-300'
                      : 'bg-indigo-50 border-indigo-200 text-indigo-600 dark:bg-indigo-950/50 dark:border-indigo-800 dark:text-indigo-300'"
                  >
                    <Navigation
                      class="w-3 h-3"
                      :style="{ transform: `rotate(${Number(vessel.course_deg || 0)}deg)` }"
                    />
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <span class="font-mono text-[11px] font-bold text-slate-900 dark:text-white truncate">
                        {{ vessel.name }}
                      </span>
                      <span class="text-[9.5px] font-mono text-slate-500 dark:text-slate-400">
                        {{ vessel.mmsi }}
                      </span>
                    </div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                      {{ vessel.vessel_type }} &bull; {{ vessel.nearest_distance_km }} km ke {{ vessel.nearest_port_code }} &bull; {{ formatSeenMinutesAgo(vessel.seen_ago_min) }}
                    </div>
                  </div>
                </div>

                <div class="text-right font-mono tabular-nums shrink-0">
                  <div class="text-[10.5px] font-bold text-slate-800 dark:text-slate-100">
                    {{ formatKnots(vessel.speed_kts) }}
                  </div>
                  <div class="text-[9.5px] text-slate-500 dark:text-slate-400">
                    {{ vessel.course_deg }}&deg; {{ getHeadingCardinal(vessel.course_deg) }}
                  </div>
                </div>
              </button>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>
