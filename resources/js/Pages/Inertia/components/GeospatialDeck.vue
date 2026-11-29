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
  computePolarBlipPosition,
  projectDestinationPoint,
} from './flightRadarUtils';
import { computeRadarVectorMetrics } from './radarTelemetryUtils';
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
  Maximize2,
  Minimize2,
  Building2,
  Clock3,
  FileText,
  Anchor,
  Layers,
  BarChart3,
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
let flightPollTimer = null;
let vesselPollTimer = null;
let liveTickTimer = null;

const activeMapLayer = ref('dark'); // 'dark' | 'auto' | 'osm' | 'osmde'
const mapCenter = ref([107.68, -6.74]);
const mapZoom = ref(8.05);
const mapPitch = ref(25);
const mapBearing = ref(0);
const isOrbiting = ref(false);
const isNodeCardMinimized = ref(false);
const isFullscreen = ref(false);

// Interactive GIS radar overlays
const showFlights = ref(true);
const showVessels = ref(true);
const showHeadingVectors = ref(true);
const showRangeRings = ref(true);
const showMiniRadar = ref(true);
const isMiniRadarSweeping = ref(true);

// 3-Tab Tactical Intelligence Dock ('flights' | 'vessels' | 'wilker')
const activeRadarTab = ref('flights');

// Live West Java ADS-B Flight Radar state
const flights = ref([]);
const flightStats = ref({ total: 0, near_wilker: 0, transit: 0, international: 0, domestic: 0 });
const flightProvider = ref('adsb.fi');
const flightFetchedAt = ref('');
const flightError = ref('');
const isLoadingFlights = ref(false);
const activeZoneFilter = ref('all');
const searchFlight = ref('');
const selectedFlightHex = ref('');
const flightsFetchedAtMs = ref(Date.now());
const liveTickNowMs = ref(Date.now());

// Live Sunda Strait & Java Sea AIS + TANGKAP Port Vessels state
const vessels = ref([]);
const vesselStats = ref({ total: 0, ais_live: 0, port_mdh: 0, west_java_corridor: 0, java_sea: 0, high_risk: 0 });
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

const fitAllTraffic = (mode = 'all') => {
  ensureMapMounted();
  mapComponentRef.value?.fitTrafficBounds(mode);
};

const toggle3DPitch = () => {
  mapComponentRef.value?.toggle3DPitch();
};

const toggleOrbit = () => {
  if (mapComponentRef.value) {
    isOrbiting.value = mapComponentRef.value.toggleOrbit();
  }
};

const toggleFullscreen = () => {
  isFullscreen.value = !isFullscreen.value;
};

const handleKeydown = (e) => {
  if (e.key === 'Escape' && isFullscreen.value) {
    isFullscreen.value = false;
  }
};

watch(isFullscreen, () => {
  [50, 180, 320].forEach((delay) => {
    setTimeout(() => {
      mapComponentRef.value?.resizeMap();
    }, delay);
  });
});

const flyToNode = (target) => {
  ensureMapMounted();
  isNodeCardMinimized.value = false;
  if (target && mapComponentRef.value) {
    mapComponentRef.value.flyTo(
      [target.lng, target.lat],
      target.zoom || 12.0,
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
    flightsFetchedAtMs.value = Date.now();
    liveTickNowMs.value = Date.now();
    flightStats.value = data.stats || {
      total: flights.value.length,
      near_wilker: 0,
      transit: flights.value.length,
      international: 0,
      domestic: flights.value.length,
    };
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
    vesselStats.value = data.stats || {
      total: vessels.value.length,
      ais_live: 0,
      port_mdh: 0,
      west_java_corridor: 0,
      java_sea: vessels.value.length,
      high_risk: 0,
    };
    vesselProvider.value = data.provider || 'AISStream';
    vesselFetchedAt.value = data.fetched_at || '';
    vesselError.value = data.error || '';

    if (selectedVesselMmsi.value && !vessels.value.some((v) => v.mmsi === selectedVesselMmsi.value)) {
      selectedVesselMmsi.value = '';
    }
  } catch {
    vesselError.value = 'Gagal memuat data radar kapal laut & MDH pelabuhan.';
  } finally {
    isLoadingVessels.value = false;
  }
};

const refreshActiveRadar = () => {
  if (activeRadarTab.value === 'vessels') {
    fetchVessels(true);
  } else if (activeRadarTab.value === 'flights') {
    fetchFlights(true);
  } else {
    fetchFlights(true);
    fetchVessels(false);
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
  { id: 'near_wilker', label: `Area Bandara (${flightStats.value.near_wilker || 0})` },
  { id: 'international', label: `Asing (${flightStats.value.international || 0})` },
  { id: 'domestic', label: `Domestik (${flightStats.value.domestic || 0})` },
]);

const vesselZoneFilterTabs = computed(() => [
  { id: 'all', label: `Semua (${vesselStats.value.total || vessels.value.length})` },
  { id: 'ais_live', label: `AIS Live (${vesselStats.value.ais_live || 0})` },
  { id: 'port_mdh', label: `MDH (${vesselStats.value.port_mdh || 0})` },
  { id: 'high_risk', label: `Risiko (${vesselStats.value.high_risk || 0})` },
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
      mapComponentRef.value.flyTo([Number(flight.lng), Number(flight.lat)], 9.8, 25, 0);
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
      mapComponentRef.value.flyTo([Number(vessel.lng), Number(vessel.lat)], vessel.source_type === 'tangkap_mdh' ? 11.2 : 9.0, 25, 0);
    }
  }
};

const activeOfficeNode = computed(() => {
  return props.activeMapNode || props.bkkMapMarkers?.[0] || null;
});

const activeWilkerMetrics = computed(() => {
  if (!activeOfficeNode.value) return null;
  return computeRadarVectorMetrics(
    activeOfficeNode.value,
    props.sinkarkes,
    props.maxOfficeTotal,
    props.bkkMapMarkers
  );
});

const wilkerModules = computed(() => {
  const m = activeWilkerMetrics.value;
  if (!m) return [];
  const total = Math.max(1, Number(m.totalDocs || 0));
  return [
    { key: 'aircraft', label: 'Pesawat', count: m.aircraft, pct: Math.round((m.aircraft / total) * 100), href: '/travel-consent/aircraft', bar: 'bg-[#00A99D]' },
    { key: 'ship', label: 'Kapal', count: m.ship, pct: Math.round((m.ship / total) * 100), href: '/travel-consent/ship', bar: 'bg-sky-500' },
    { key: 'alat', label: 'Alkes', count: m.alat, pct: Math.round((m.alat / total) * 100), href: '/travel-consent/alat', bar: 'bg-[#7CA622]' },
    { key: 'obat', label: 'Obat P3K', count: m.obat, pct: Math.round((m.obat / total) * 100), href: '/travel-consent/obat', bar: 'bg-amber-500' },
    { key: 'jenazah', label: 'Jenazah', count: m.jenazah, pct: Math.round((m.jenazah / total) * 100), href: '/travel-consent/jenazah', bar: 'bg-indigo-500' },
  ];
});

// Smooth client-side geodesic projection for airborne aircraft between polls (capped at 18s)
const interpolatedFlights = computed(() => {
  const list = Array.isArray(flights.value) ? flights.value : [];
  if (!autoRefreshEnabled.value) return list;

  const elapsedSec = Math.min(18, Math.max(0, (liveTickNowMs.value - flightsFetchedAtMs.value) / 1000));
  if (elapsedSec < 1.5) return list;

  return list.map((f) => {
    const speedKmh = Number(f?.ground_speed_kmh || 0);
    if (!f || f.on_ground || speedKmh < 100 || !Number.isFinite(Number(f.lat)) || !Number.isFinite(Number(f.lng))) {
      return f;
    }
    const distKm = speedKmh * (elapsedSec / 3600);
    const [projLng, projLat] = projectDestinationPoint(Number(f.lat), Number(f.lng), Number(f.track_deg || 0), distKm);
    return {
      ...f,
      lat: projLat,
      lng: projLng,
    };
  });
});

const miniRadarRangeKm = computed(() =>
  Math.round(Math.max(40, Math.min(480, 260 * Math.pow(2, 7.4 - mapZoom.value))))
);

// Normalized polar mini-radar blips synced directly to current map viewport center & dynamic range
const miniRadarBlips = computed(() => {
  const cLat = Number(mapCenter.value?.[1] ?? -6.74);
  const cLng = Number(mapCenter.value?.[0] ?? 107.68);
  const rangeKm = miniRadarRangeKm.value;

  const air = showFlights.value
    ? (interpolatedFlights.value || []).slice(0, 35).map((f) => ({
        id: `air-${f.hex}`,
        kind: 'air',
        label: `${f.callsign || f.hex} (${f.nearest_distance_km ?? 0} km)`,
        isSelected: selectedFlightHex.value === f.hex,
        isAlert: f.phase === 'approach',
        item: f,
        ...computePolarBlipPosition(f.lat, f.lng, cLat, cLng, rangeKm),
      }))
    : [];

  const sea = showVessels.value
    ? (vessels.value || []).slice(0, 35).map((v) => ({
        id: `sea-${v.mmsi}`,
        kind: 'sea',
        label: `${v.name || v.mmsi} (${v.nearest_distance_km ?? 0} km)`,
        isSelected: selectedVesselMmsi.value === v.mmsi,
        isAlert: v.risk_level === 'merah' || v.risk_level === 'kuning',
        item: v,
        ...computePolarBlipPosition(v.lat, v.lng, cLat, cLng, rangeKm),
      }))
    : [];

  return [...air, ...sea];
});

const handleMiniRadarBlipClick = (blip) => {
  if (!blip?.item) return;
  if (blip.kind === 'air') {
    selectFlight(blip.item, true);
  } else {
    selectVessel(blip.item, true);
  }
};

watch(
  () => props.selectedOffice?.no,
  (no) => {
    if (!no) return;
    ensureMapMounted();
    isNodeCardMinimized.value = false;
  }
);

onMounted(() => {
  if (typeof window !== 'undefined') {
    window.addEventListener('keydown', handleKeydown);
  }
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
  flightPollTimer = setInterval(() => {
    if (autoRefreshEnabled.value && (typeof document === 'undefined' || !document.hidden)) {
      fetchFlights(false);
    }
  }, 15000);
  vesselPollTimer = setInterval(() => {
    if (autoRefreshEnabled.value && (typeof document === 'undefined' || !document.hidden)) {
      fetchVessels(false);
    }
  }, 30000);
  liveTickTimer = setInterval(() => {
    if (autoRefreshEnabled.value && (typeof document === 'undefined' || !document.hidden)) {
      liveTickNowMs.value = Date.now();
    }
  }, 3000);
});

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', handleKeydown);
  }
  if (mapObserver) {
    mapObserver.disconnect();
    mapObserver = null;
  }
  if (flightPollTimer) {
    clearInterval(flightPollTimer);
    flightPollTimer = null;
  }
  if (vesselPollTimer) {
    clearInterval(vesselPollTimer);
    vesselPollTimer = null;
  }
  if (liveTickTimer) {
    clearInterval(liveTickTimer);
    liveTickTimer = null;
  }
  if (isOrbiting.value && mapComponentRef.value) {
    mapComponentRef.value.toggleOrbit();
  }
});

defineExpose({ flyToNode });
</script>

<template>
  <div
    class="bg-white dark:bg-[#001d1a] overflow-hidden font-sans transition-all duration-200"
    :class="isFullscreen
      ? 'fixed inset-2 z-50 rounded-2xl border-2 border-[#00A99D] shadow-2xl flex flex-col'
      : 'rounded-xl border border-slate-200/90 dark:border-slate-700/90 shadow-sm'"
  >
    <!-- Top Tactical Toolbar -->
    <div class="px-3.5 py-2.5 bg-gradient-to-r from-[#002D29] via-[#003F39] to-[#004D45] text-white flex flex-wrap items-center justify-between gap-2 border-b border-[#005851]/80 shrink-0">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-8 h-8 rounded-lg bg-[#00A99D]/20 border border-[#00A99D]/50 text-[#5eead4] flex items-center justify-center shrink-0">
          <Compass class="w-4 h-4" />
        </div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-1.5">
            <h2 class="text-xs sm:text-sm font-bold tracking-tight text-white truncate">
              Pusat Radar &amp; Peta Surveilans Udara / Laut
            </h2>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-sky-500/20 text-sky-200 border border-sky-400/35 tabular-nums">
              {{ flights.length }} PESAWAT
            </span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/20 text-teal-200 border border-teal-400/35 tabular-nums">
              {{ vessels.length }} KAPAL
            </span>
          </div>
          <p class="text-[10.5px] text-teal-100/75 truncate">
            Koridor Ruang Udara Jawa Barat, Pelabuhan Wilker (BDO, KJT, PTB, CBN, IDM, PLR) &amp; Laut Jawa–Selat Sunda
          </p>
        </div>
      </div>

      <!-- Layer Presets, Overlays & Camera Controls -->
      <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
        <!-- Map Tile Switcher -->
        <div class="inline-flex items-center p-0.5 rounded-md bg-[#001F1C] border border-white/15 text-[10px] font-semibold">
          <button
            type="button"
            @click="switchMapLayer('dark')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer"
            :class="activeMapLayer === 'dark' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
            title="Mode peta taktis gelap"
          >
            Radar Gelap
          </button>
          <button
            type="button"
            @click="switchMapLayer('auto')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer"
            :class="activeMapLayer === 'auto' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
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
            @click="switchMapLayer('osmde')"
            class="px-2 py-0.5 rounded transition-colors cursor-pointer hidden sm:inline-block"
            :class="activeMapLayer === 'osmde' ? 'bg-[#00A99D] text-white' : 'text-slate-300 hover:text-white'"
          >
            Topografi
          </button>
        </div>

        <!-- GIS Layer Toggles -->
        <div class="inline-flex items-center gap-1 bg-[#001F1C] border border-white/15 rounded-md p-0.5 text-[10px] font-semibold">
          <button
            type="button"
            @click="showFlights = !showFlights"
            class="px-1.5 py-0.5 rounded cursor-pointer transition-colors"
            :class="showFlights ? 'bg-sky-500/80 text-white' : 'text-slate-400 hover:text-white'"
            title="Tampilkan / sembunyikan pesawat di peta"
          >
            Pesawat
          </button>
          <button
            type="button"
            @click="showVessels = !showVessels"
            class="px-1.5 py-0.5 rounded cursor-pointer transition-colors"
            :class="showVessels ? 'bg-teal-500/80 text-white' : 'text-slate-400 hover:text-white'"
            title="Tampilkan / sembunyikan kapal di peta"
          >
            Kapal
          </button>
          <button
            type="button"
            @click="showHeadingVectors = !showHeadingVectors"
            class="px-1.5 py-0.5 rounded cursor-pointer transition-colors"
            :class="showHeadingVectors ? 'bg-[#00A99D] text-white' : 'text-slate-400 hover:text-white'"
            title="Garis proyeksi arah haluan 5 menit"
          >
            Vektor
          </button>
          <button
            type="button"
            @click="showRangeRings = !showRangeRings"
            class="px-1.5 py-0.5 rounded cursor-pointer transition-colors"
            :class="showRangeRings ? 'bg-[#7CA622] text-white' : 'text-slate-400 hover:text-white'"
            title="Lingkaran radius pengawasan 25 & 50 km di tiap Wilker"
          >
            Radius
          </button>
        </div>

        <!-- Camera & Wallboard Controls -->
        <div class="flex items-center gap-1">
          <button
            type="button"
            @click="fitAllTraffic('all')"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[10.5px] font-semibold bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer border border-white/15"
            title="Bingkai seluruh pesawat, kapal, dan Wilker"
          >
            <Layers class="w-3 h-3 text-[#99CC33]" />
            <span class="hidden sm:inline">Bingkai</span>
          </button>
          <button
            type="button"
            @click="toggle3DPitch"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[10.5px] font-semibold border transition-colors cursor-pointer"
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
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[10.5px] font-semibold border transition-colors cursor-pointer hidden md:inline-flex"
            :class="isOrbiting
              ? 'bg-[#00A99D] text-white border-[#00A99D]'
              : 'bg-white/10 hover:bg-white/20 text-white border-white/15'"
          >
            <RotateCw class="w-3 h-3" :class="isOrbiting ? 'animate-spin' : ''" />
            <span>Orbit</span>
          </button>
          <button
            type="button"
            @click="toggleFullscreen"
            :aria-label="isFullscreen ? 'Keluar dari mode layar penuh peta' : 'Buka peta radar layar penuh'"
            :title="isFullscreen ? 'Keluar Layar Penuh (ESC)' : 'Mode Layar Penuh Command Center'"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[10.5px] font-semibold border transition-colors cursor-pointer"
            :class="isFullscreen
              ? 'bg-[#99CC33] text-[#002B27] border-[#99CC33]'
              : 'bg-white/10 hover:bg-white/20 text-white border-white/15'"
          >
            <Minimize2 v-if="isFullscreen" class="w-3.5 h-3.5" />
            <Maximize2 v-else class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>

    <!-- Main Cockpit Body: Large Map (8 Cols) + 3-Tab Tactical Dock (4 Cols) -->
    <div
      class="grid grid-cols-1 lg:grid-cols-12 lg:items-stretch divide-y lg:divide-y-0 lg:divide-x divide-slate-200 dark:divide-slate-800 bg-slate-900"
      :class="isFullscreen ? 'flex-1 min-h-0' : ''"
    >
      <!-- Left: WebGL Surveillance Map Canvas -->
      <div
        ref="mapViewportRef"
        class="lg:col-span-8 relative min-w-0 bg-[#0b151a] overflow-hidden"
        :class="isFullscreen ? 'h-[55vh] lg:h-full' : 'h-[400px] sm:h-[470px] lg:h-auto lg:min-h-[580px]'"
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
            :flights="interpolatedFlights"
            :selectedFlightHex="selectedFlightHex"
            :vessels="vessels"
            :selectedVesselMmsi="selectedVesselMmsi"
            :showFlights="showFlights"
            :showVessels="showVessels"
            :showRangeRings="showRangeRings"
            :showHeadingVectors="showHeadingVectors"
            height="100%"
            @selectMarker="(m) => emit('select-office', m)"
            @selectFlight="(f) => selectFlight(f, false)"
            @selectVessel="(v) => selectVessel(v, false)"
            @mapMove="onCameraMove"
          />
          <div
            v-else
            class="w-full h-full flex flex-col items-center justify-center gap-2 text-center px-4 bg-[#081a18] text-[#99DFD6]"
          >
            <Globe class="w-8 h-8 text-[#00A99D] animate-pulse" />
            <p class="text-xs font-semibold text-white">Peta Radar Geospasial Jawa Barat &amp; Laut Jawa</p>
            <button
              type="button"
              @click="ensureMapMounted"
              class="px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold cursor-pointer"
            >
              Muat Peta Radar
            </button>
          </div>
        </div>

        <!-- Top-Left Collapsible Animated Polar Radar Scope -->
        <div class="hidden sm:flex flex-col absolute top-3 left-3 z-20 rounded-xl bg-slate-950/88 backdrop-blur-md border border-[#00A99D]/55 shadow-xl text-white overflow-hidden">
          <div class="flex items-center justify-between gap-2 px-3 py-1.5 border-b border-white/10 text-[10px] font-mono">
            <span class="font-bold text-[#5eead4] flex items-center gap-1.5">
              <span
                class="w-1.5 h-1.5 rounded-full"
                :class="isMiniRadarSweeping ? 'bg-emerald-400 animate-pulse' : 'bg-slate-500'"
              ></span>
              RADAR JABAR
            </span>
            <div class="flex items-center gap-1">
              <button
                type="button"
                @click="isMiniRadarSweeping = !isMiniRadarSweeping"
                :aria-label="isMiniRadarSweeping ? 'Jeda sapuan radar' : 'Jalankan sapuan radar'"
                :title="isMiniRadarSweeping ? 'Jeda sapuan' : 'Aktifkan sapuan'"
                class="px-1.5 py-0.5 rounded text-[8.5px] font-bold tracking-wide transition-colors cursor-pointer"
                :class="isMiniRadarSweeping ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/35' : 'bg-slate-800 text-slate-400 border border-slate-700'"
              >
                {{ isMiniRadarSweeping ? 'LIVE' : 'PAUSE' }}
              </button>
              <button
                type="button"
                @click="showMiniRadar = !showMiniRadar"
                :aria-label="showMiniRadar ? 'Sembunyikan mini radar' : 'Tampilkan mini radar'"
                :title="showMiniRadar ? 'Perkecil' : 'Perluas'"
                class="text-slate-300 hover:text-white font-bold cursor-pointer px-1"
              >
                {{ showMiniRadar ? '−' : '+' }}
              </button>
            </div>
          </div>

          <div v-if="showMiniRadar" class="p-2.5 flex flex-col items-center gap-2">
            <div class="relative w-36 h-36 sm:w-40 sm:h-40 rounded-full bg-[#021917] border border-[#00A99D]/55 shadow-[inset_0_0_22px_rgba(0,169,157,0.22),0_0_16px_rgba(0,0,0,0.45)] overflow-hidden">
              <!-- Live Rotating Sweep Cone -->
              <div
                class="pointer-events-none absolute inset-0 rounded-full bkk-mini-radar-cone"
                :class="{ 'is-paused': !isMiniRadarSweeping }"
              ></div>

              <svg viewBox="0 0 100 100" class="relative z-10 w-full h-full">
                <!-- Degree Ticks Bezel & Range Rings -->
                <circle cx="50" cy="50" r="47.5" fill="none" stroke="rgba(94,234,212,0.38)" stroke-width="1.2" stroke-dasharray="0.8 3.15" />
                <circle cx="50" cy="50" r="15" fill="none" stroke="rgba(0,169,157,0.32)" stroke-width="0.6" />
                <circle cx="50" cy="50" r="30" fill="none" stroke="rgba(0,169,157,0.32)" stroke-width="0.6" stroke-dasharray="2 2" />
                <circle cx="50" cy="50" r="44" fill="none" stroke="rgba(0,169,157,0.45)" stroke-width="0.7" />
                <!-- Crosshairs -->
                <line x1="6" y1="50" x2="94" y2="50" stroke="rgba(0,169,157,0.22)" stroke-width="0.5" />
                <line x1="50" y1="6" x2="50" y2="94" stroke="rgba(0,169,157,0.22)" stroke-width="0.5" />
                <line x1="19" y1="19" x2="81" y2="81" stroke="rgba(0,169,157,0.12)" stroke-width="0.45" />
                <line x1="81" y1="19" x2="19" y2="81" stroke="rgba(0,169,157,0.12)" stroke-width="0.45" />
                <!-- Micro Cardinal Bearings -->
                <text x="50" y="10.5" text-anchor="middle" fill="rgba(153,223,214,0.75)" font-size="4.4" font-family="monospace" font-weight="bold">U</text>
                <text x="90" y="51.8" text-anchor="middle" fill="rgba(153,223,214,0.75)" font-size="4.4" font-family="monospace" font-weight="bold">T</text>
                <text x="50" y="93" text-anchor="middle" fill="rgba(153,223,214,0.75)" font-size="4.4" font-family="monospace" font-weight="bold">S</text>
                <text x="10" y="51.8" text-anchor="middle" fill="rgba(153,223,214,0.75)" font-size="4.4" font-family="monospace" font-weight="bold">B</text>
                <!-- Center HQ Pulse & Beacon -->
                <circle
                  cx="50"
                  cy="50"
                  r="4"
                  fill="none"
                  stroke="#99CC33"
                  stroke-width="0.8"
                  class="bkk-mini-radar-ping"
                  :class="{ 'is-paused': !isMiniRadarSweeping }"
                />
                <circle cx="50" cy="50" r="2.3" fill="#99CC33" />
                <!-- Interactive Target Blips -->
                <g
                  v-for="blip in miniRadarBlips"
                  :key="blip.id"
                  @click="handleMiniRadarBlipClick(blip)"
                  class="cursor-pointer"
                >
                  <title>{{ blip.label }}</title>
                  <circle
                    v-if="blip.isSelected || blip.isAlert"
                    :cx="blip.xPct"
                    :cy="blip.yPct"
                    :r="blip.isSelected ? 5.2 : 4.2"
                    fill="none"
                    :stroke="blip.isSelected ? '#99CC33' : (blip.kind === 'air' ? '#f59e0b' : '#ef4444')"
                    stroke-width="0.7"
                    class="bkk-mini-radar-halo"
                    :class="{ 'is-paused': !isMiniRadarSweeping }"
                  />
                  <circle
                    :cx="blip.xPct"
                    :cy="blip.yPct"
                    :r="blip.isSelected ? 3.1 : (blip.inRange === false ? 1.35 : 2.1)"
                    :fill-opacity="blip.isSelected || blip.inRange !== false ? 1 : 0.45"
                    :fill="blip.isSelected ? '#99CC33' : (blip.kind === 'air' ? (blip.isAlert ? '#f59e0b' : '#38bdf8') : (blip.isAlert ? '#ef4444' : '#2dd4bf'))"
                  />
                </g>
              </svg>
            </div>

            <div class="w-full space-y-1 pt-0.5 text-[9.5px] font-mono tabular-nums">
              <div class="flex items-center justify-between text-slate-300 px-0.5">
                <span class="inline-flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                  Udara: <strong class="text-white">{{ flights.length }}</strong>
                </span>
                <span class="inline-flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-teal-400"></span>
                  Laut: <strong class="text-white">{{ vessels.length }}</strong>
                </span>
              </div>
              <div class="flex items-center justify-between text-slate-400 px-0.5">
                <span>{{ mapCenter[1].toFixed(2) }}, {{ mapCenter[0].toFixed(2) }}</span>
                <span class="text-[#5eead4] font-semibold">{{ miniRadarRangeKm }}KM &bull; {{ mapZoom.toFixed(1) }}x</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Bottom-Left Floating Wilker Quick-Jump & Camera Focus Bar -->
        <div class="absolute bottom-8 left-2.5 sm:bottom-9 sm:left-3 z-20 flex flex-wrap items-center gap-1 max-w-[78%] pointer-events-auto">
          <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-lg bg-slate-950/80 backdrop-blur-md border border-white/15 shadow-md">
            <button
              v-for="node in bkkMapMarkers"
              :key="`map-pill-${node.id}`"
              type="button"
              @click="emit('select-office', node)"
              class="px-1.5 py-0.5 rounded text-[9.5px] font-mono font-bold transition-colors cursor-pointer"
              :class="selectedOffice?.no === node.no
                ? 'bg-[#00A99D] text-white'
                : 'text-slate-200 hover:bg-white/15'"
              :title="`${node.title} (${node.total || 0} dokumen)`"
            >
              {{ node.shortCode }}
            </button>
            <span class="w-px h-3.5 bg-white/15 mx-0.5"></span>
            <button
              type="button"
              @click="fitAllTraffic('flights')"
              class="px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-sky-500/20 hover:bg-sky-500/35 text-sky-200 cursor-pointer"
              title="Fokuskan kamera ke seluruh pesawat aktif"
            >
              Fokus Udara
            </button>
            <button
              type="button"
              @click="fitAllTraffic('vessels')"
              class="px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-teal-500/20 hover:bg-teal-500/35 text-teal-200 cursor-pointer"
              title="Fokuskan kamera ke seluruh kapal aktif"
            >
              Fokus Laut
            </button>
            <button
              type="button"
              @click="resetGlobalView"
              class="px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-white/10 hover:bg-white/20 text-slate-200 cursor-pointer"
              title="Reset fokus seluruh Jawa Barat"
            >
              Reset
            </button>
          </div>
        </div>

        <!-- Bottom-Right Floating Active Wilker Pin Card -->
        <div
          v-if="activeOfficeNode"
          class="hidden sm:block absolute bottom-2.5 right-2.5 sm:bottom-3 sm:right-3 z-20 rounded-lg bg-white/95 dark:bg-[#00221F]/95 backdrop-blur-sm border border-slate-200/90 dark:border-[#00A99D]/45 shadow-lg transition-all duration-200 text-slate-800 dark:text-white"
          :class="isNodeCardMinimized ? 'w-48 px-2.5 py-1.5' : 'w-64 px-3 py-2'"
        >
          <div class="flex items-start justify-between gap-1.5">
            <div class="flex items-start gap-2 min-w-0">
              <div class="w-6 h-6 rounded-md bg-[#00A99D] text-white flex items-center justify-center text-[10px] font-mono font-bold shrink-0 mt-0.5">
                {{ activeOfficeNode.shortCode }}
              </div>
              <div class="min-w-0">
                <h4 class="text-xs font-bold text-slate-900 dark:text-white leading-snug truncate">
                  {{ activeOfficeNode.shortTitle }}
                </h4>
                <p v-if="!isNodeCardMinimized" class="text-[10px] text-[#007B72] dark:text-[#99CC33] truncate font-mono font-semibold">
                  {{ activeOfficeNode.moda }} &bull; {{ activeOfficeNode.total || 0 }} dok
                </p>
              </div>
            </div>
            <button
              type="button"
              @click="isNodeCardMinimized = !isNodeCardMinimized"
              :aria-label="isNodeCardMinimized ? 'Perluas kartu lokasi wilker' : 'Perkecil kartu lokasi wilker'"
              :title="isNodeCardMinimized ? 'Perluas detail' : 'Perkecil detail'"
              class="w-5 h-5 rounded bg-slate-100 dark:bg-[#003B36] hover:bg-[#E6F7F5] dark:hover:bg-[#005851] text-slate-600 dark:text-slate-300 flex items-center justify-center text-xs leading-none cursor-pointer shrink-0"
            >
              {{ isNodeCardMinimized ? '+' : '−' }}
            </button>
          </div>
          <p v-if="!isNodeCardMinimized" class="mt-1.5 pt-1.5 border-t border-slate-100 dark:border-[#003B36] text-[10px] text-slate-600 dark:text-slate-300 line-clamp-2 leading-tight flex items-start gap-1">
            <MapPin class="w-3 h-3 text-[#00A99D] dark:text-[#99CC33] shrink-0 mt-0.5" />
            <span>{{ activeOfficeNode.address }}</span>
          </p>
        </div>
      </div>

      <!-- Right: 3-Tab Tactical Intelligence Dock (Udara / Laut / Wilker) -->
      <div
        class="lg:col-span-4 bg-white dark:bg-[#0b1715] text-slate-800 dark:text-slate-100 p-3.5 flex flex-col justify-between gap-2.5 min-h-0"
        :class="isFullscreen ? 'h-[45vh] lg:h-full overflow-hidden' : ''"
      >
        <div class="space-y-2.5 flex-1 min-h-0 flex flex-col">
          <!-- Mode Switcher & Polling Controls -->
          <div class="flex items-center justify-between gap-1.5 pb-2 border-b border-slate-200/80 dark:border-slate-800 shrink-0">
            <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-[#132623] border border-slate-200/80 dark:border-slate-800 text-[10.5px] font-semibold">
              <button
                type="button"
                @click="activeRadarTab = 'flights'"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-md transition-colors cursor-pointer"
                :class="activeRadarTab === 'flights'
                  ? 'bg-[#005851] text-white shadow-2xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-[#005851]'"
              >
                <Plane class="w-3 h-3" />
                <span>Udara ({{ flights.length }})</span>
              </button>
              <button
                type="button"
                @click="activeRadarTab = 'vessels'"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-md transition-colors cursor-pointer"
                :class="activeRadarTab === 'vessels'
                  ? 'bg-[#005851] text-white shadow-2xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-[#005851]'"
              >
                <Ship class="w-3 h-3" />
                <span>Laut ({{ vessels.length }})</span>
              </button>
              <button
                type="button"
                @click="activeRadarTab = 'wilker'"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-md transition-colors cursor-pointer"
                :class="activeRadarTab === 'wilker'
                  ? 'bg-[#005851] text-white shadow-2xs'
                  : 'text-slate-600 dark:text-slate-300 hover:text-[#005851]'"
              >
                <Building2 class="w-3 h-3" />
                <span>Wilker</span>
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
                title="Pembaruan otomatis tiap 45 detik"
              >
                {{ autoRefreshEnabled ? 'Live 45d' : 'Jeda' }}
              </button>
              <button
                type="button"
                @click="refreshActiveRadar"
                :disabled="isActiveLoading"
                :aria-label="activeRadarTab === 'vessels' ? 'Segarkan radar kapal laut' : 'Segarkan radar penerbangan'"
                title="Segarkan data radar sekarang"
                class="p-1.5 rounded-md bg-slate-50 dark:bg-slate-800 hover:bg-[#E6F7F5] dark:hover:bg-[#003B36] text-slate-600 dark:text-slate-200 border border-slate-200 dark:border-slate-700 cursor-pointer disabled:opacity-50"
              >
                <RefreshCw class="w-3.5 h-3.5" :class="isActiveLoading ? 'animate-spin text-[#00A99D]' : ''" />
              </button>
            </div>
          </div>

          <!-- ==================== TAB 1: UDARA (FLIGHT RADAR) ==================== -->
          <template v-if="activeRadarTab === 'flights'">
            <div class="flex items-center justify-between text-[10.5px] text-slate-500 dark:text-slate-400 shrink-0">
              <span class="font-semibold text-slate-700 dark:text-slate-200">Radar Penerbangan Jabar</span>
              <span class="tabular-nums">
                <strong class="font-mono text-[#005851] dark:text-[#5eead4]">{{ flightProvider }}</strong>
                <span v-if="flightFetchedAt"> &bull; {{ flightFetchedAt }}</span>
              </span>
            </div>

            <div class="space-y-1.5 shrink-0">
              <div class="flex flex-wrap items-center gap-1 text-[10px]">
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
                  placeholder="Cari callsign, PK-..., maskapai, asing..."
                  class="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200 dark:border-slate-800 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#00A99D]"
                />
              </div>
            </div>

            <!-- Spotlight Flight -->
            <div v-if="spotlightFlight" class="rounded-lg bg-[#F4FBF9] dark:bg-[#002D29]/65 border border-[#00A99D]/30 p-2.5 space-y-2 shrink-0">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-1">
                    <span class="px-1.5 py-0.5 rounded bg-[#005851] text-white font-mono text-[10px] font-bold">
                      {{ spotlightFlight.callsign }}
                    </span>
                    <span v-if="spotlightFlight.registration" class="px-1.5 py-0.5 rounded bg-white dark:bg-[#0b1715] border border-slate-200 dark:border-slate-700 font-mono text-[9.5px] font-semibold">
                      {{ spotlightFlight.registration }}
                    </span>
                    <span
                      class="px-1.5 py-0.5 rounded text-[9.5px] font-semibold border"
                      :class="spotlightFlight.scope === 'international'
                        ? 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800'
                        : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                    >
                      {{ spotlightFlight.scope_label || (spotlightFlight.scope === 'international' ? 'Internasional' : 'Domestik') }}
                    </span>
                    <span v-if="spotlightFlight.inspected_in_sadaya" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 text-[9.5px] font-semibold">
                      <CheckCircle2 class="w-2.5 h-2.5" />
                      BKK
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
                  class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold shrink-0 border"
                  :class="spotlightFlight.phase === 'approach'
                    ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'
                    : 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60'"
                >
                  {{ spotlightFlight.phase_label }}
                </span>
              </div>

              <div class="grid grid-cols-3 gap-1.5 text-[10px] tabular-nums">
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Ketinggian</span>
                  <strong class="text-slate-900 dark:text-white">{{ formatAltitudeFt(spotlightFlight.altitude_ft, spotlightFlight.on_ground) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Kecepatan</span>
                  <strong class="text-slate-900 dark:text-white">{{ formatSpeedKmh(spotlightFlight.ground_speed_kmh, spotlightFlight.ground_speed_kts) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Arah &amp; Jarak</span>
                  <strong class="text-[#005851] dark:text-[#5eead4]">
                    {{ spotlightFlight.track_deg }}&deg; {{ getHeadingCardinal(spotlightFlight.track_deg) }} &bull; {{ spotlightFlight.nearest_distance_km }}km {{ spotlightFlight.nearest_airport_code }}
                  </strong>
                </div>
              </div>

              <div class="flex items-center justify-between gap-2 pt-0.5 text-[10.5px]">
                <button type="button" @click="selectFlight(spotlightFlight, true)" class="inline-flex items-center gap-1 font-semibold text-[#005851] dark:text-[#5eead4] hover:underline cursor-pointer">
                  <Crosshair class="w-3 h-3" />
                  <span>Fokus di Peta</span>
                </button>
                <Link :href="`/travel-consent/aircraft?aircraft_search=${encodeURIComponent(spotlightFlight.registration || spotlightFlight.callsign)}`" class="inline-flex items-center gap-0.5 font-semibold text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#99CC33]">
                  <span>Sanitasi Pesawat</span>
                  <ArrowUpRight class="w-3 h-3" />
                </Link>
              </div>
            </div>

            <!-- Scrollable Flight List -->
            <div class="flex-1 min-h-0 flex flex-col">
              <div v-if="flightError && flights.length === 0" class="rounded-lg border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-3 text-center space-y-2 my-auto">
                <AlertCircle class="w-5 h-5 text-amber-600 dark:text-amber-400 mx-auto" />
                <p class="text-[11px] text-amber-800 dark:text-amber-200">{{ flightError }}</p>
                <button type="button" @click="fetchFlights(true)" class="px-2.5 py-1 rounded-md bg-[#005851] text-white text-[11px] font-semibold cursor-pointer">Coba Lagi</button>
              </div>
              <div v-else-if="isLoadingFlights && flights.length === 0" class="space-y-1.5 py-2">
                <div v-for="n in 4" :key="n" class="h-11 rounded-lg bg-slate-100 dark:bg-slate-800/70 animate-pulse"></div>
              </div>
              <div v-else-if="filteredFlights.length === 0" class="rounded-lg border border-dashed border-slate-200 dark:border-slate-700 p-4 text-center my-auto">
                <Plane class="w-5 h-5 text-slate-400 mx-auto mb-1" />
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tidak ada pesawat cocok dengan filter.</p>
              </div>
              <div v-else class="space-y-1 overflow-y-auto pr-0.5" :class="isFullscreen ? 'flex-1' : 'max-h-[260px]'">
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
                      <Navigation class="w-3 h-3" :style="{ transform: `rotate(${Number(flight.track_deg || 0)}deg)` }" />
                    </div>
                    <div class="min-w-0">
                      <div class="flex items-center gap-1">
                        <span class="font-mono text-[11px] font-bold text-slate-900 dark:text-white">{{ flight.callsign }}</span>
                        <span v-if="flight.registration" class="text-[9.5px] font-mono text-slate-500 dark:text-slate-400">{{ flight.registration }}</span>
                        <span v-if="flight.scope === 'international'" class="text-[8.5px] px-1 rounded bg-indigo-100 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 font-semibold">INTL</span>
                      </div>
                      <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                        {{ flight.airline || flight.aircraft_desc || 'Sipil' }} &bull; {{ flight.nearest_distance_km }}km {{ flight.nearest_airport_code }}
                      </div>
                    </div>
                  </div>
                  <div class="text-right font-mono tabular-nums shrink-0">
                    <div class="text-[10.5px] font-bold text-slate-800 dark:text-slate-100">{{ formatAltitudeFt(flight.altitude_ft, flight.on_ground) }}</div>
                    <div class="text-[9.5px] text-slate-500 dark:text-slate-400">{{ formatSpeedKmh(flight.ground_speed_kmh, flight.ground_speed_kts) }}</div>
                  </div>
                </button>
              </div>
            </div>
          </template>

          <!-- ==================== TAB 2: LAUT (AIS LIVE + TANGKAP MDH) ==================== -->
          <template v-else-if="activeRadarTab === 'vessels'">
            <div class="flex items-center justify-between text-[10.5px] text-slate-500 dark:text-slate-400 shrink-0">
              <span class="font-semibold text-slate-700 dark:text-slate-200">Radar AIS &amp; Kedatangan MDH</span>
              <span class="tabular-nums">
                <strong class="font-mono text-[#005851] dark:text-[#5eead4]">{{ vesselProvider }} + TANGKAP</strong>
                <span v-if="vesselFetchedAt"> &bull; {{ vesselFetchedAt }}</span>
              </span>
            </div>

            <div class="space-y-1.5 shrink-0">
              <div class="flex flex-wrap items-center gap-1 text-[10px]">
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
                  placeholder="Cari nama kapal, MMSI, asal, pelabuhan..."
                  class="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200 dark:border-slate-800 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#00A99D]"
                />
              </div>
            </div>

            <!-- Adaptive Spotlight Vessel Card -->
            <div v-if="spotlightVessel" class="rounded-lg bg-[#F4FBF9] dark:bg-[#002D29]/65 border border-[#00A99D]/30 p-2.5 space-y-2 shrink-0">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-1">
                    <span class="px-1.5 py-0.5 rounded bg-[#005851] text-white font-mono text-[10px] font-bold">
                      {{ spotlightVessel.name }}
                    </span>
                    <span class="px-1.5 py-0.5 rounded bg-white dark:bg-[#0b1715] border border-slate-200 dark:border-slate-700 font-mono text-[9.5px] font-semibold">
                      {{ spotlightVessel.source_type === 'tangkap_mdh' ? spotlightVessel.registration_no : `MMSI ${spotlightVessel.mmsi}` }}
                    </span>
                    <span
                      v-if="spotlightVessel.source_type === 'tangkap_mdh'"
                      class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase border"
                      :class="spotlightVessel.risk_level === 'merah'
                        ? 'bg-rose-100 text-rose-700 border-rose-300 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800'
                        : spotlightVessel.risk_level === 'kuning'
                        ? 'bg-amber-100 text-amber-700 border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800'
                        : 'bg-emerald-100 text-emerald-700 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800'"
                    >
                      {{ spotlightVessel.risk_level || 'hijau' }}
                    </span>
                  </div>
                  <p class="text-[11px] font-semibold text-slate-800 dark:text-slate-100 mt-1 truncate">
                    {{ spotlightVessel.vessel_type }}
                    <span v-if="spotlightVessel.source_type === 'tangkap_mdh' && spotlightVessel.origin" class="text-slate-500 dark:text-slate-400 font-normal">
                      &bull; Asal: {{ spotlightVessel.origin }}
                    </span>
                    <span v-else-if="spotlightVessel.destination" class="text-slate-500 dark:text-slate-400 font-normal">
                      &bull; Tujuan: {{ spotlightVessel.destination }}
                    </span>
                  </p>
                </div>

                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold shrink-0 border bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60">
                  {{ spotlightVessel.source_label || spotlightVessel.zone_label }}
                </span>
              </div>

              <div v-if="spotlightVessel.source_type === 'tangkap_mdh'" class="grid grid-cols-3 gap-1.5 text-[10px] tabular-nums">
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Tonase / ABK</span>
                  <strong class="text-slate-900 dark:text-white">{{ Number(spotlightVessel.gross_tonnage || 0).toLocaleString('id-ID') }} GT &bull; {{ spotlightVessel.crew_count || 0 }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Tgl Sandar</span>
                  <strong class="text-slate-900 dark:text-white truncate block">{{ spotlightVessel.arrival_date || '-' }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Pelabuhan</span>
                  <strong class="text-[#005851] dark:text-[#5eead4]">Pel. {{ spotlightVessel.nearest_port_code }}</strong>
                </div>
              </div>

              <div v-else class="grid grid-cols-3 gap-1.5 text-[10px] tabular-nums">
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Kecepatan</span>
                  <strong class="text-slate-900 dark:text-white">{{ formatKnots(spotlightVessel.speed_kts) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Haluan</span>
                  <strong class="text-slate-900 dark:text-white">{{ spotlightVessel.course_deg }}&deg; {{ getHeadingCardinal(spotlightVessel.course_deg) }}</strong>
                </div>
                <div class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 px-2 py-1">
                  <span class="text-[9px] text-slate-400 block">Pel. Terdekat</span>
                  <strong class="text-[#005851] dark:text-[#5eead4]">{{ spotlightVessel.nearest_distance_km }}km {{ spotlightVessel.nearest_port_code }}</strong>
                </div>
              </div>

              <div class="flex items-center justify-between gap-2 pt-0.5 text-[10.5px]">
                <button type="button" @click="selectVessel(spotlightVessel, true)" class="inline-flex items-center gap-1 font-semibold text-[#005851] dark:text-[#5eead4] hover:underline cursor-pointer">
                  <Crosshair class="w-3 h-3" />
                  <span>Fokus di Peta</span>
                </button>
                <div class="flex items-center gap-2.5">
                  <Link :href="`/ship-surveillance?search=${encodeURIComponent(spotlightVessel.name)}`" class="inline-flex items-center gap-0.5 font-semibold text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#99CC33]">
                    <span>TANGKAP</span>
                    <ArrowUpRight class="w-3 h-3" />
                  </Link>
                  <Link :href="`/travel-consent/ship?ship_search=${encodeURIComponent(spotlightVessel.name)}`" class="inline-flex items-center gap-0.5 font-semibold text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#99CC33]">
                    <span>Sanitasi</span>
                    <ArrowUpRight class="w-3 h-3" />
                  </Link>
                </div>
              </div>
            </div>

            <!-- Scrollable Vessel List -->
            <div class="flex-1 min-h-0 flex flex-col">
              <div v-if="vesselError && vessels.length === 0" class="rounded-lg border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-3 text-center space-y-2 my-auto">
                <AlertCircle class="w-5 h-5 text-amber-600 dark:text-amber-400 mx-auto" />
                <p class="text-[11px] text-amber-800 dark:text-amber-200">{{ vesselError }}</p>
                <button type="button" @click="fetchVessels(true)" class="px-2.5 py-1 rounded-md bg-[#005851] text-white text-[11px] font-semibold cursor-pointer">Tarik Data AIS</button>
              </div>
              <div v-else-if="isLoadingVessels && vessels.length === 0" class="space-y-1.5 py-2 text-center">
                <div v-for="n in 3" :key="n" class="h-11 rounded-lg bg-slate-100 dark:bg-slate-800/70 animate-pulse"></div>
              </div>
              <div v-else-if="filteredVessels.length === 0" class="rounded-lg border border-dashed border-slate-200 dark:border-slate-700 p-4 text-center my-auto">
                <Ship class="w-5 h-5 text-slate-400 mx-auto mb-1" />
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tidak ada kapal cocok dengan filter.</p>
              </div>
              <div v-else class="space-y-1 overflow-y-auto pr-0.5" :class="isFullscreen ? 'flex-1' : 'max-h-[260px]'">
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
                      :class="vessel.source_type === 'tangkap_mdh'
                        ? (vessel.risk_level === 'merah'
                          ? 'bg-rose-50 border-rose-200 text-rose-600 dark:bg-rose-950/50 dark:border-rose-800 dark:text-rose-300'
                          : vessel.risk_level === 'kuning'
                          ? 'bg-amber-50 border-amber-200 text-amber-600 dark:bg-amber-950/50 dark:border-amber-800 dark:text-amber-300'
                          : 'bg-emerald-50 border-emerald-200 text-emerald-600 dark:bg-emerald-950/50 dark:border-emerald-800 dark:text-emerald-300')
                        : 'bg-teal-50 border-teal-200 text-teal-600 dark:bg-teal-950/50 dark:border-teal-800 dark:text-teal-300'"
                    >
                      <Anchor v-if="vessel.source_type === 'tangkap_mdh'" class="w-3 h-3" />
                      <Navigation v-else class="w-3 h-3" :style="{ transform: `rotate(${Number(vessel.course_deg || 0)}deg)` }" />
                    </div>
                    <div class="min-w-0">
                      <div class="flex items-center gap-1">
                        <span class="font-mono text-[11px] font-bold text-slate-900 dark:text-white truncate">{{ vessel.name }}</span>
                        <span class="text-[9px] px-1 rounded font-mono bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0">
                          {{ vessel.source_type === 'tangkap_mdh' ? 'MDH' : 'AIS' }}
                        </span>
                      </div>
                      <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                        {{ vessel.source_type === 'tangkap_mdh' ? `${vessel.origin || '-'} → Pel. ${vessel.nearest_port_code}` : `${vessel.vessel_type} • ${vessel.nearest_distance_km}km ${vessel.nearest_port_code}` }}
                      </div>
                    </div>
                  </div>
                  <div class="text-right font-mono tabular-nums shrink-0">
                    <div v-if="vessel.source_type === 'tangkap_mdh'" class="text-[10px] font-bold uppercase" :class="vessel.risk_level === 'merah' ? 'text-rose-600 dark:text-rose-400' : vessel.risk_level === 'kuning' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'">
                      {{ vessel.risk_level }}
                    </div>
                    <div v-else class="text-[10.5px] font-bold text-slate-800 dark:text-slate-100">
                      {{ formatKnots(vessel.speed_kts) }}
                    </div>
                    <div class="text-[9.5px] text-slate-500 dark:text-slate-400">
                      {{ vessel.source_type === 'tangkap_mdh' ? (vessel.arrival_date || '-') : formatSeenMinutesAgo(vessel.seen_ago_min) }}
                    </div>
                  </div>
                </button>
              </div>
            </div>
          </template>

          <!-- ==================== TAB 3: WILKER (PROFILES & MODULES) ==================== -->
          <template v-else>
            <div v-if="activeOfficeNode && activeWilkerMetrics" class="space-y-2.5 flex-1 min-h-0 flex flex-col">
              <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-200/80 dark:border-slate-800 shrink-0">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-[#005851] text-white font-mono text-[10px] font-bold">{{ activeOfficeNode.shortCode }}</span>
                    <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ activeOfficeNode.shortTitle }}</h4>
                  </div>
                  <p class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ activeOfficeNode.moda }} &bull; {{ activeOfficeNode.zone }}</p>
                </div>
                <button
                  v-if="activeWilkerMetrics.pending > 0"
                  type="button"
                  @click="emit('jump-pending')"
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 text-[10px] font-semibold cursor-pointer shrink-0"
                >
                  <Clock3 class="w-3 h-3" />
                  <span>{{ activeWilkerMetrics.pending }} Antre</span>
                </button>
              </div>

              <div class="grid grid-cols-3 gap-1.5 text-[10px] tabular-nums shrink-0">
                <div class="rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200/80 dark:border-slate-800 p-2">
                  <span class="text-slate-400 flex items-center justify-between">Total <FileText class="w-3 h-3 text-[#00A99D]" /></span>
                  <strong class="text-sm font-extrabold text-slate-900 dark:text-white block mt-0.5">{{ activeWilkerMetrics.totalDocs }}</strong>
                </div>
                <div class="rounded-lg bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200/70 dark:border-emerald-800/40 p-2">
                  <span class="text-emerald-700 dark:text-emerald-300">Disetujui</span>
                  <strong class="text-sm font-extrabold text-emerald-800 dark:text-emerald-200 block mt-0.5">{{ activeWilkerMetrics.approved }}</strong>
                </div>
                <div class="rounded-lg bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/70 dark:border-amber-800/40 p-2">
                  <span class="text-amber-700 dark:text-amber-300">SINKARKES</span>
                  <strong class="text-sm font-extrabold text-slate-900 dark:text-white block mt-0.5">
                    {{ activeWilkerMetrics.sinkarkes.compliancePercent !== null ? `${activeWilkerMetrics.sinkarkes.compliancePercent}%` : `${sinkarkes?.kpi?.compliance_rate || 0}%` }}
                  </strong>
                </div>
              </div>

              <!-- Compact 5-Module Travel Consent Bars -->
              <div class="rounded-lg bg-slate-50/80 dark:bg-[#132623] border border-slate-200/80 dark:border-slate-800 p-2 space-y-1.5 shrink-0">
                <div class="flex items-center justify-between text-[10.5px] font-bold text-slate-700 dark:text-slate-200">
                  <span class="inline-flex items-center gap-1"><BarChart3 class="w-3.5 h-3.5 text-[#00A99D]" /> Rincian Travel Consent</span>
                  <Link href="/travel-consent" class="text-[10px] text-[#005851] dark:text-[#5eead4] hover:underline">Buka Hub</Link>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                  <Link
                    v-for="mod in wilkerModules"
                    :key="mod.key"
                    :href="mod.href"
                    class="rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-800 hover:border-[#00A99D] px-2 py-1"
                  >
                    <div class="flex items-center justify-between text-[10px]">
                      <span class="text-slate-600 dark:text-slate-300">{{ mod.label }}</span>
                      <strong class="font-mono text-slate-900 dark:text-white">{{ mod.count }}</strong>
                    </div>
                    <div class="mt-1 h-1 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                      <div class="h-full rounded-full" :class="mod.bar" :style="{ width: `${mod.count > 0 ? Math.max(8, mod.pct) : 0}%` }"></div>
                    </div>
                  </Link>
                </div>
              </div>

              <!-- 7-Wilker Switcher -->
              <div class="space-y-1 overflow-y-auto pr-0.5 flex-1" :class="isFullscreen ? '' : 'max-h-[195px]'">
                <button
                  v-for="office in bkkMapMarkers"
                  :key="`w-rank-${office.no}`"
                  type="button"
                  @click="emit('select-office', office)"
                  class="w-full flex items-center justify-between gap-2 px-2 py-1 rounded-md text-left border transition-colors cursor-pointer"
                  :class="selectedOffice?.no === office.no
                    ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 border-[#00A99D] text-[#004640] dark:text-white'
                    : 'bg-slate-50/70 dark:bg-[#132623] border-slate-200/70 dark:border-slate-800 hover:bg-white dark:hover:bg-[#18312d] text-slate-700 dark:text-slate-200'"
                >
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="font-mono text-[9.5px] font-bold px-1 rounded bg-white dark:bg-[#0b1715] border border-slate-200/80 dark:border-slate-700">{{ office.shortCode }}</span>
                    <span class="text-[11px] font-medium truncate">{{ office.shortTitle }}</span>
                  </div>
                  <span class="text-[11px] font-mono font-bold tabular-nums">{{ office.total || 0 }} dok</span>
                </button>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes bkk-mini-sweep-spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

@keyframes bkk-mini-hq-ping {
  0% {
    transform: scale(0.75);
    opacity: 0.9;
  }
  75% {
    transform: scale(4.8);
    opacity: 0;
  }
  100% {
    transform: scale(5);
    opacity: 0;
  }
}

@keyframes bkk-mini-halo-pulse {
  0%, 100% {
    transform: scale(0.95);
    opacity: 0.9;
  }
  50% {
    transform: scale(1.25);
    opacity: 0.35;
  }
}

.bkk-mini-radar-cone {
  background: conic-gradient(
    from 0deg,
    transparent 0deg,
    rgba(0, 169, 157, 0.02) 250deg,
    rgba(45, 212, 191, 0.22) 328deg,
    rgba(153, 204, 51, 0.55) 356deg,
    rgba(217, 249, 157, 0.92) 360deg
  );
  animation: bkk-mini-sweep-spin 3.6s linear infinite;
}

.bkk-mini-radar-ping {
  transform-origin: 50px 50px;
  animation: bkk-mini-hq-ping 2.8s cubic-bezier(0, 0, 0.2, 1) infinite;
}

.bkk-mini-radar-halo {
  transform-box: fill-box;
  transform-origin: center;
  animation: bkk-mini-halo-pulse 1.6s ease-in-out infinite;
}

.is-paused {
  animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
  .bkk-mini-radar-cone,
  .bkk-mini-radar-ping,
  .bkk-mini-radar-halo {
    animation: none;
  }
}
</style>
