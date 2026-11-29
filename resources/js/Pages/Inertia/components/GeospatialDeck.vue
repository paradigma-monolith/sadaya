<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import BaseMap from '@/Components/BaseMap.vue';
import {
  Plane,
  Ship,
  Radar,
  RefreshCw,
  Search,
  MapPin,
  Crosshair,
  Maximize2,
  Minimize2,
  Compass,
  Navigation,
  Building2,
  Anchor,
  AlertTriangle,
  ExternalLink,
  X,
  RotateCw,
  Layers,
} from 'lucide-vue-next';
import {
  filterWestJavaFlights,
  filterJavaVessels,
  formatAltitudeFt,
  formatSpeedKmh,
  formatKnots,
  formatSeenMinutesAgo,
  getHeadingCardinal,
  computePolarBlipPosition,
} from './flightRadarUtils';

const props = defineProps({
  selectedOfficeId: { type: [Number, String, null], default: null },
  activeModuleFilter: { type: String, default: null },
  offices: { type: Array, default: () => [] },
  bkkOffices: { type: Array, default: () => [] },
  unassigned: { type: Number, default: 0 },
  aircraftStats: { type: Object, default: () => ({}) },
  shipStats: { type: Object, default: () => ({}) },
  medicalStats: { type: Object, default: () => ({}) },
  tangkapStats: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['select-office', 'jump-pending', 'traffic-updated']);

const baseMapRef = ref(null);
const mapStyle = ref('auto');
const is3D = ref(false);
const isOrbit = ref(false);
const isFullscreen = ref(false);
const showPolarScope = ref(false);
const mapTelemetry = ref({ lng: 107.65, lat: -6.78, zoom: 7.4 });

// Radar layers visibility
const showFlights = ref(true);
const showVessels = ref(true);
const showRangeRings = ref(true);
const showHeadingVectors = ref(true);

// Live radar feeds
const flights = ref([]);
const flightStats = ref({ total: 0, international: 0, domestic: 0, near_wilker: 0, transit: 0, matched_sadaya: 0 });
const flightProvider = ref('adsb.fi');
const flightUpdatedAt = ref('');
const flightLoading = ref(false);
const flightError = ref('');

const vessels = ref([]);
const vesselStats = ref({ total: 0, ais_live: 0, port_mdh: 0, west_java_corridor: 0, java_sea: 0, high_risk: 0 });
const vesselProvider = ref('AISStream');
const vesselConfigured = ref(true);
const vesselUpdatedAt = ref('');
const vesselLoading = ref(false);
const vesselError = ref('');

// Inspector drawer state
const activeTab = ref('flights'); // 'flights' | 'vessels' | 'wilker'
const flightQuery = ref('');
const flightZone = ref('all'); // 'all' | 'near_wilker' | 'international' | 'domestic'
const selectedFlightHex = ref('');

const vesselQuery = ref('');
const vesselZone = ref('all'); // 'all' | 'ais_live' | 'port_mdh' | 'high_risk'
const selectedVesselMmsi = ref('');

const wilkerFilter = ref('all'); // 'all' | 'udara' | 'laut'

let refreshTimer = null;

// Sync inspector tab when user clicks a module pill on dashboard
watch(() => props.activeModuleFilter, (mod) => {
  if (mod === 'ship' || mod === 'tangkap') {
    activeTab.value = 'vessels';
  } else if (mod === 'aircraft' || mod === 'alat' || mod === 'obat') {
    activeTab.value = 'flights';
  }
});

const emitTrafficSummary = () => {
  emit('traffic-updated', {
    flightsTotal: Number(flightStats.value.total || flights.value.length || 0),
    flightsIntl: Number(flightStats.value.international || 0),
    flightsDomestic: Number(flightStats.value.domestic || 0),
    flightsNear: Number(flightStats.value.near_wilker || 0),
    vesselsTotal: Number(vesselStats.value.total || vessels.value.length || 0),
    vesselsAis: Number(vesselStats.value.ais_live || 0),
    vesselsMdh: Number(vesselStats.value.port_mdh || 0),
    vesselsHighRisk: Number(vesselStats.value.high_risk || 0),
    updatedAt: flightUpdatedAt.value || vesselUpdatedAt.value || '',
  });
};

const fetchFlightRadar = async (forceRefresh = false) => {
  flightLoading.value = true;
  flightError.value = '';
  try {
    const url = forceRefresh ? '/dashboard/flight-radar?refresh=1' : '/dashboard/flight-radar';
    const res = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const data = await res.json();
    flights.value = Array.isArray(data.flights) ? data.flights : [];
    flightStats.value = data.stats || flightStats.value;
    flightProvider.value = data.provider || 'ADS-B Live';
    flightUpdatedAt.value = data.fetched_at || '';
    if (data.error) flightError.value = data.error;
  } catch (err) {
    flightError.value = 'Gagal memuat radar udara.';
  } finally {
    flightLoading.value = false;
    emitTrafficSummary();
  }
};

const fetchVesselRadar = async (forceRefresh = false) => {
  vesselLoading.value = true;
  vesselError.value = '';
  try {
    const url = forceRefresh ? '/dashboard/vessel-radar?refresh=1' : '/dashboard/vessel-radar';
    const res = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const data = await res.json();
    vessels.value = Array.isArray(data.vessels) ? data.vessels : [];
    vesselStats.value = data.stats || vesselStats.value;
    vesselProvider.value = data.provider || 'AISStream + TANGKAP';
    vesselConfigured.value = data.configured !== false;
    vesselUpdatedAt.value = data.fetched_at || '';
    if (data.error) vesselError.value = data.error;
  } catch (err) {
    vesselError.value = 'Gagal memuat radar maritim.';
  } finally {
    vesselLoading.value = false;
    emitTrafficSummary();
  }
};

const refreshAllRadars = () => {
  fetchFlightRadar(true);
  fetchVesselRadar(true);
};

// Filtered lists
const filteredFlights = computed(() =>
  filterWestJavaFlights(flights.value, { zone: flightZone.value, query: flightQuery.value })
);

const filteredVessels = computed(() =>
  filterJavaVessels(vessels.value, { zone: vesselZone.value, query: vesselQuery.value })
);

const wilkerList = computed(() => {
  const source = Array.isArray(props.offices) && props.offices.length > 0 ? props.offices : props.bkkOffices;
  return (source || []).filter((o) => {
    if (wilkerFilter.value === 'all') return true;
    return o.category === wilkerFilter.value || (wilkerFilter.value === 'udara' && o.is_hq);
  });
});

// Unified map markers from Wilker / Offices
const mapMarkers = computed(() => {
  const source = Array.isArray(props.offices) && props.offices.length > 0 ? props.offices : props.bkkOffices;
  return (source || [])
    .filter((o) => Number.isFinite(Number(o.lat)) && Number.isFinite(Number(o.lng)))
    .map((o) => {
      const code = String(o.code || '').split('-')[1] || o.short_name?.slice(0, 3)?.toUpperCase() || `W${o.no}`;
      return {
        id: `wilker-${o.no}`,
        no: o.no,
        is_hq: Boolean(o.is_hq),
        short_code: code,
        name: o.name,
        short_name: o.short_name || o.name,
        type: o.type || o.moda,
        address: o.address,
        status: o.status || 'ONLINE',
        coordinates: [Number(o.lng), Number(o.lat)],
        popupRows: [
          { label: 'Total Dokumen', value: `${Number(o.total || 0)} dok` },
          { label: 'Antrean Verif', value: `${Number(o.pending || 0)} berkas`, color: Number(o.pending || 0) > 0 ? '#f59e0b' : '#10b981' },
          { label: 'Disetujui', value: `${Number(o.approved || 0)} selesai` },
        ],
      };
    });
});

const selectedFlight = computed(() =>
  flights.value.find((f) => String(f.hex) === String(selectedFlightHex.value)) || null
);

const selectedVessel = computed(() =>
  vessels.value.find((v) => String(v.mmsi) === String(selectedVesselMmsi.value)) || null
);

// Mini Polar Radar blips
const polarBlips = computed(() => {
  const airBlips = (showFlights.value ? flights.value.slice(0, 28) : []).map((f) => {
    const pos = computePolarBlipPosition(f.lat, f.lng, -6.78, 107.65, 190);
    return {
      key: `air-${f.hex}`,
      kind: 'flight',
      label: f.callsign || f.hex,
      xPct: pos.xPct,
      yPct: pos.yPct,
      isSelected: String(selectedFlightHex.value) === String(f.hex),
      item: f,
    };
  });

  const seaBlips = (showVessels.value ? vessels.value.slice(0, 28) : []).map((v) => {
    const pos = computePolarBlipPosition(v.lat, v.lng, -6.78, 107.65, 230);
    return {
      key: `sea-${v.mmsi}`,
      kind: 'vessel',
      label: v.name || v.mmsi,
      xPct: pos.xPct,
      yPct: pos.yPct,
      isSelected: String(selectedVesselMmsi.value) === String(v.mmsi),
      item: v,
    };
  });

  return [...airBlips, ...seaBlips];
});

// Interaction handlers
const focusFlight = (flight) => {
  if (!flight) return;
  selectedFlightHex.value = String(flight.hex || '');
  selectedVesselMmsi.value = '';
  activeTab.value = 'flights';
  if (baseMapRef.value && Number.isFinite(Number(flight.lng)) && Number.isFinite(Number(flight.lat))) {
    baseMapRef.value.flyTo([Number(flight.lng), Number(flight.lat)], 10.5, is3D.value ? 45 : 15, 0);
  }
};

const focusVessel = (vessel) => {
  if (!vessel) return;
  selectedVesselMmsi.value = String(vessel.mmsi || '');
  selectedFlightHex.value = '';
  activeTab.value = 'vessels';
  if (baseMapRef.value && Number.isFinite(Number(vessel.lng)) && Number.isFinite(Number(vessel.lat))) {
    baseMapRef.value.flyTo([Number(vessel.lng), Number(vessel.lat)], 10.2, is3D.value ? 45 : 15, 0);
  }
};

const focusOffice = (office) => {
  if (!office) return;
  emit('select-office', office);
  if (baseMapRef.value && Number.isFinite(Number(office.lng)) && Number.isFinite(Number(office.lat))) {
    baseMapRef.value.flyTo([Number(office.lng), Number(office.lat)], 11.4, is3D.value ? 45 : 18, 0);
  }
};

const handleMapMarkerSelect = (marker) => {
  const office = (props.offices || []).find((o) => Number(o.no) === Number(marker?.no));
  if (office) {
    emit('select-office', office);
    activeTab.value = 'wilker';
  }
};

const clearSelectedTarget = () => {
  selectedFlightHex.value = '';
  selectedVesselMmsi.value = '';
};

const handleMapStyleChange = (style) => {
  mapStyle.value = style;
  baseMapRef.value?.setStyle(style);
};

const handleFitAll = () => {
  baseMapRef.value?.fitAllMarkers({ top: 70, bottom: 50, left: 45, right: 45 });
};

const handleToggle3D = () => {
  is3D.value = baseMapRef.value ? baseMapRef.value.toggle3DPitch() : !is3D.value;
};

const handleToggleOrbit = () => {
  isOrbit.value = baseMapRef.value ? baseMapRef.value.toggleOrbit() : !isOrbit.value;
};

const handleMapMove = (coords) => {
  if (coords) mapTelemetry.value = coords;
};

const styleChoices = [
  { id: 'auto', label: 'Otomatis' },
  { id: 'light', label: 'Terang' },
  { id: 'dark', label: 'Malam' },
  { id: 'voyager', label: 'Jalan' },
  { id: 'satellite', label: 'Satelit' },
];

onMounted(() => {
  fetchFlightRadar(false);
  fetchVesselRadar(false);
  refreshTimer = setInterval(() => {
    fetchFlightRadar(false);
    fetchVesselRadar(false);
  }, 40000);
});

onUnmounted(() => {
  if (refreshTimer) clearInterval(refreshTimer);
});
</script>

<template>
  <section
    :class="isFullscreen
      ? 'fixed inset-3 z-50 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0d141b] shadow-2xl overflow-hidden flex flex-col'
      : 'rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#0d141b] shadow-sm overflow-hidden'"
  >
    <div :class="isFullscreen ? 'grid grid-cols-1 lg:grid-cols-12 flex-1 min-h-0' : 'grid grid-cols-1 lg:grid-cols-12'">
      <!-- LEFT: Full-Bleed WebGL Situation Map (8/9 cols) -->
      <div
        :class="isFullscreen
          ? 'lg:col-span-8 xl:col-span-9 relative min-h-[420px] h-full bg-slate-100 dark:bg-[#081016]'
          : 'lg:col-span-8 xl:col-span-9 relative h-[540px] lg:h-[600px] bg-slate-100 dark:bg-[#081016]'"
      >
        <BaseMap
          ref="baseMapRef"
          :markers="mapMarkers"
          :flights="flights"
          :selected-flight-hex="selectedFlightHex"
          :vessels="vessels"
          :selected-vessel-mmsi="selectedVesselMmsi"
          :show-flights="showFlights"
          :show-vessels="showVessels"
          :show-range-rings="showRangeRings"
          :show-heading-vectors="showHeadingVectors"
          :style-type="mapStyle"
          :initial-center="[107.68, -6.72]"
          :initial-zoom="7.4"
          :initial-pitch="18"
          height="100%"
          @select-marker="handleMapMarkerSelect"
          @select-flight="focusFlight"
          @select-vessel="focusVessel"
          @map-move="handleMapMove"
        >
          <template #overlay>
            <!-- TOP FLOATING HUD BAR -->
            <div class="pointer-events-none absolute top-3 left-3 right-14 z-20 flex flex-wrap items-center justify-between gap-2">
              <!-- Live Traffic & Layer Controls -->
              <div class="pointer-events-auto flex flex-wrap items-center gap-1.5">
                <!-- Live Status Badge + Manual Refresh -->
                <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-white/90 dark:bg-slate-900/85 backdrop-blur-md px-3 py-1.5 shadow-sm">
                  <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                  </span>
                  <span class="text-[11px] font-bold tracking-wider uppercase text-slate-800 dark:text-slate-100">
                    Situational Radar
                  </span>
                  <span class="hidden sm:inline text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    {{ flightUpdatedAt || vesselUpdatedAt || 'Syncing' }}
                  </span>
                  <button
                    type="button"
                    @click="refreshAllRadars"
                    :disabled="flightLoading || vesselLoading"
                    title="Segarkan Data Radar Udara & Laut"
                    aria-label="Segarkan Data Radar Udara & Laut"
                    class="ml-0.5 inline-flex items-center justify-center h-6 w-6 rounded-lg text-slate-600 hover:text-teal-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-teal-400 dark:hover:bg-slate-800 transition-colors disabled:opacity-40"
                  >
                    <RefreshCw :size="13" :class="{ 'animate-spin': flightLoading || vesselLoading }" />
                  </button>
                </div>

                <!-- Layer Toggles -->
                <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-white/90 dark:bg-slate-900/85 backdrop-blur-md p-1 shadow-sm">
                  <button
                    type="button"
                    @click="showFlights = !showFlights"
                    :class="showFlights
                      ? 'bg-teal-600 text-white shadow-xs'
                      : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-all"
                  >
                    <Plane :size="12" />
                    <span>Udara</span>
                    <span class="font-mono text-[10px] opacity-90">{{ flights.length }}</span>
                  </button>
                  <button
                    type="button"
                    @click="showVessels = !showVessels"
                    :class="showVessels
                      ? 'bg-sky-600 text-white shadow-xs'
                      : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-all"
                  >
                    <Ship :size="12" />
                    <span>Laut</span>
                    <span class="font-mono text-[10px] opacity-90">{{ vessels.length }}</span>
                  </button>
                  <button
                    type="button"
                    @click="showRangeRings = !showRangeRings"
                    title="Tampilkan Radius Surveilans 45km"
                    aria-label="Tampilkan Radius Surveilans 45km"
                    :class="showRangeRings
                      ? 'bg-slate-800 text-white dark:bg-slate-700'
                      : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="hidden md:inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition-all"
                  >
                    <Layers :size="12" />
                    <span>Radius</span>
                  </button>
                  <button
                    type="button"
                    @click="showHeadingVectors = !showHeadingVectors"
                    title="Tampilkan Vektor Arah Gerak"
                    aria-label="Tampilkan Vektor Arah Gerak"
                    :class="showHeadingVectors
                      ? 'bg-slate-800 text-white dark:bg-slate-700'
                      : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="hidden md:inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition-all"
                  >
                    <Navigation :size="12" />
                    <span>Vektor</span>
                  </button>
                </div>
              </div>

              <!-- Map Basemap Style + Camera Toolbar -->
              <div class="pointer-events-auto flex items-center gap-1.5">
                <div class="hidden sm:inline-flex items-center gap-0.5 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-white/90 dark:bg-slate-900/85 backdrop-blur-md p-1 shadow-sm">
                  <button
                    v-for="s in styleChoices"
                    :key="s.id"
                    type="button"
                    @click="handleMapStyleChange(s.id)"
                    :class="mapStyle === s.id
                      ? 'bg-slate-900 text-white dark:bg-teal-600 dark:text-white'
                      : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="rounded-lg px-2 py-1 text-[11px] font-semibold transition-colors"
                  >
                    {{ s.label }}
                  </button>
                </div>

                <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-white/90 dark:bg-slate-900/85 backdrop-blur-md p-1 shadow-sm">
                  <button
                    type="button"
                    @click="handleFitAll"
                    title="Bingkai Seluruh Wilker Jawa Barat"
                    aria-label="Bingkai Seluruh Wilker Jawa Barat"
                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                  >
                    <Crosshair :size="12" />
                    <span class="hidden xl:inline">Bingkai</span>
                  </button>
                  <button
                    type="button"
                    @click="handleToggle3D"
                    title="Mode Kemiringan 3D"
                    aria-label="Mode Kemiringan 3D"
                    :class="is3D ? 'bg-teal-600 text-white' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="rounded-lg px-2 py-1 text-[11px] font-bold transition-colors"
                  >
                    3D
                  </button>
                  <button
                    type="button"
                    @click="handleToggleOrbit"
                    title="Putar Orbit Kamera"
                    aria-label="Putar Orbit Kamera"
                    :class="isOrbit ? 'bg-teal-600 text-white' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="inline-flex items-center justify-center h-6 w-6 rounded-lg transition-colors"
                  >
                    <RotateCw :size="12" :class="{ 'animate-spin': isOrbit }" />
                  </button>
                  <button
                    type="button"
                    @click="isFullscreen = !isFullscreen"
                    :title="isFullscreen ? 'Keluar Layar Penuh' : 'Perluas Radar Layar Penuh'"
                    :aria-label="isFullscreen ? 'Keluar Layar Penuh' : 'Perluas Radar Layar Penuh'"
                    class="inline-flex items-center justify-center h-6 w-6 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                  >
                    <Minimize2 v-if="isFullscreen" :size="12" />
                    <Maximize2 v-else :size="12" />
                  </button>
                </div>
              </div>
            </div>

            <!-- BOTTOM-LEFT: MINI RADAR SCOPE DRAWER + COORDS -->
            <div class="pointer-events-none absolute bottom-10 left-3 z-20 flex flex-col items-start gap-2">
              <div
                v-if="showPolarScope"
                class="pointer-events-auto w-44 h-44 rounded-2xl border border-slate-700/80 bg-slate-950/90 backdrop-blur-md p-2 shadow-2xl relative overflow-hidden"
              >
                <div class="flex items-center justify-between text-[10px] font-mono text-teal-400 mb-1 px-1">
                  <span>POLAR SCOPE</span>
                  <span>190KM</span>
                </div>
                <div class="relative w-32 h-32 mx-auto rounded-full border border-teal-500/35 bg-teal-950/30">
                  <div class="absolute inset-4 rounded-full border border-teal-500/20"></div>
                  <div class="absolute inset-8 rounded-full border border-teal-500/20"></div>
                  <div class="absolute left-1/2 top-0 bottom-0 w-px bg-teal-500/20"></div>
                  <div class="absolute top-1/2 left-0 right-0 h-px bg-teal-500/20"></div>
                  <button
                    v-for="blip in polarBlips"
                    :key="blip.key"
                    type="button"
                    @click="blip.kind === 'flight' ? focusFlight(blip.item) : focusVessel(blip.item)"
                    :title="blip.label"
                    :aria-label="blip.label"
                    :style="{ left: `${blip.xPct}%`, top: `${blip.yPct}%` }"
                    :class="[
                      blip.kind === 'flight' ? 'bg-emerald-400' : 'bg-sky-400',
                      blip.isSelected ? 'ring-2 ring-white scale-150' : 'opacity-85 hover:opacity-100',
                    ]"
                    class="absolute -translate-x-1/2 -translate-y-1/2 w-2 h-2 rounded-full transition-transform"
                  ></button>
                </div>
              </div>

              <div class="pointer-events-auto inline-flex items-center gap-2 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-white/90 dark:bg-slate-900/85 backdrop-blur-md px-2.5 py-1 shadow-sm">
                <button
                  type="button"
                  @click="showPolarScope = !showPolarScope"
                  :class="showPolarScope ? 'text-teal-600 dark:text-teal-400 font-bold' : 'text-slate-600 dark:text-slate-300'"
                  class="inline-flex items-center gap-1 text-[11px] font-semibold hover:text-teal-600 transition-colors"
                >
                  <Radar :size="12" />
                  <span>{{ showPolarScope ? 'Tutup Scope' : 'Scope Polar' }}</span>
                </button>
                <span class="h-3 w-px bg-slate-300 dark:bg-slate-700"></span>
                <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                  {{ mapTelemetry.lat }}, {{ mapTelemetry.lng }} &bull; z{{ mapTelemetry.zoom }}
                </span>
              </div>
            </div>

            <!-- BOTTOM-RIGHT: SELECTED TARGET TELEMETRY CARD -->
            <div
              v-if="selectedFlight || selectedVessel"
              class="pointer-events-auto absolute bottom-3 right-3 z-20 w-72 rounded-2xl border border-slate-200/90 dark:border-slate-700/90 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md p-3.5 shadow-xl"
            >
              <div class="flex items-start justify-between gap-2 pb-2 mb-2 border-b border-slate-100 dark:border-slate-800">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <Plane v-if="selectedFlight" :size="14" class="text-teal-600 dark:text-teal-400 shrink-0" />
                    <Ship v-else :size="14" class="text-sky-600 dark:text-sky-400 shrink-0" />
                    <span class="font-bold text-sm text-slate-900 dark:text-white truncate">
                      {{ selectedFlight ? selectedFlight.callsign : selectedVessel.name }}
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                    {{ selectedFlight
                      ? `${selectedFlight.airline || 'Maskapai'} · ${selectedFlight.registration || selectedFlight.hex}`
                      : `${selectedVessel.vessel_type || 'Kapal'} · MMSI ${selectedVessel.mmsi}` }}
                  </p>
                </div>
                <button
                  type="button"
                  @click="clearSelectedTarget"
                  title="Tutup Detail Target"
                  aria-label="Tutup Detail Target"
                  class="rounded-lg p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                  <X :size="14" />
                </button>
              </div>

              <div v-if="selectedFlight" class="grid grid-cols-2 gap-2 text-xs">
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Ketinggian</span>
                  <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                    {{ formatAltitudeFt(selectedFlight.altitude_ft, selectedFlight.on_ground) }}
                  </span>
                </div>
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Kecepatan</span>
                  <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                    {{ formatSpeedKmh(selectedFlight.ground_speed_kmh || selectedFlight.speed_kmh, selectedFlight.ground_speed_kts) }}
                  </span>
                </div>
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Arah / Tipe</span>
                  <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                    {{ selectedFlight.track_deg }}&deg; {{ getHeadingCardinal(selectedFlight.track_deg) }} &bull; {{ selectedFlight.aircraft_type || '-' }}
                  </span>
                </div>
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Wilker Terdekat</span>
                  <span class="font-mono font-bold text-teal-700 dark:text-teal-300">
                    {{ selectedFlight.nearest_airport_code || '-' }} ({{ selectedFlight.nearest_distance_km ?? 0 }} km)
                  </span>
                </div>
              </div>

              <div v-else-if="selectedVessel" class="grid grid-cols-2 gap-2 text-xs">
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Kecepatan</span>
                  <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                    {{ formatKnots(selectedVessel.speed_kts) }}
                  </span>
                </div>
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Sumber Data</span>
                  <span class="font-bold text-sky-700 dark:text-sky-300 truncate block">
                    {{ selectedVessel.source_type === 'tangkap_mdh' ? 'MDH TANGKAP' : 'AIS Live' }}
                  </span>
                </div>
                <div class="col-span-2 rounded-lg bg-slate-50 dark:bg-slate-800/70 px-2.5 py-1.5">
                  <span class="block text-[10px] text-slate-500 dark:text-slate-400">Pelabuhan Terdekat / Tujuan</span>
                  <span class="font-semibold text-slate-800 dark:text-slate-100 block truncate">
                    Pel. {{ selectedVessel.nearest_port_code || '-' }} ({{ selectedVessel.nearest_distance_km ?? 0 }} km) &rarr; {{ selectedVessel.destination || 'Jawa Barat' }}
                  </span>
                </div>
              </div>
            </div>
          </template>
        </BaseMap>
      </div>

      <!-- RIGHT: Live Target Inspector Drawer (4/3 cols) -->
      <aside class="lg:col-span-4 xl:col-span-3 border-t lg:border-t-0 lg:border-l border-slate-200 dark:border-slate-800 flex flex-col h-[540px] lg:h-[600px] bg-white dark:bg-[#0d141b]">
        <!-- Segmented Drawer Switcher -->
        <div class="p-3 border-b border-slate-100 dark:border-slate-800/80 space-y-2.5 shrink-0">
          <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 dark:bg-slate-900 p-1">
            <button
              type="button"
              @click="activeTab = 'flights'"
              :class="activeTab === 'flights'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 px-2 text-xs font-semibold transition-all"
            >
              <Plane :size="13" class="text-teal-600 dark:text-teal-400" />
              <span>Udara</span>
              <span class="rounded-md bg-teal-50 dark:bg-teal-950/70 text-teal-700 dark:text-teal-300 px-1.5 py-0.5 text-[10px] font-mono font-bold">
                {{ flights.length }}
              </span>
            </button>
            <button
              type="button"
              @click="activeTab = 'vessels'"
              :class="activeTab === 'vessels'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 px-2 text-xs font-semibold transition-all"
            >
              <Ship :size="13" class="text-sky-600 dark:text-sky-400" />
              <span>Laut</span>
              <span class="rounded-md bg-sky-50 dark:bg-sky-950/70 text-sky-700 dark:text-sky-300 px-1.5 py-0.5 text-[10px] font-mono font-bold">
                {{ vessels.length }}
              </span>
            </button>
            <button
              type="button"
              @click="activeTab = 'wilker'"
              :class="activeTab === 'wilker'
                ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
              class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 px-2 text-xs font-semibold transition-all"
            >
              <Building2 :size="13" class="text-indigo-600 dark:text-indigo-400" />
              <span>Wilker</span>
              <span class="rounded-md bg-slate-200/70 dark:bg-slate-700 text-slate-700 dark:text-slate-200 px-1.5 py-0.5 text-[10px] font-mono font-bold">
                {{ offices.length || bkkOffices.length || 7 }}
              </span>
            </button>
          </div>

          <!-- Search + Filter Strip per Tab -->
          <template v-if="activeTab === 'flights'">
            <div class="relative">
              <Search :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                v-model="flightQuery"
                type="text"
                placeholder="Cari callsign, PK-..., maskapai..."
                class="w-full rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-900/70 pl-9 pr-3 py-1.5 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none"
              />
            </div>
            <div class="flex flex-wrap items-center gap-1">
              <button
                v-for="pill in [
                  { id: 'all', label: `Semua (${flights.length})` },
                  { id: 'near_wilker', label: `Wilker (${flightStats.near_wilker || 0})` },
                  { id: 'international', label: `Intl (${flightStats.international || 0})` },
                  { id: 'domestic', label: `Dom (${flightStats.domestic || 0})` },
                ]"
                :key="pill.id"
                type="button"
                @click="flightZone = pill.id"
                :class="flightZone === pill.id
                  ? 'bg-teal-600 text-white'
                  : 'bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-700'"
                class="rounded-lg px-2 py-1 text-[11px] font-medium transition-colors"
              >
                {{ pill.label }}
              </button>
            </div>
          </template>

          <template v-else-if="activeTab === 'vessels'">
            <div class="relative">
              <Search :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                v-model="vesselQuery"
                type="text"
                placeholder="Cari kapal, MMSI, IMO, pelabuhan..."
                class="w-full rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-900/70 pl-9 pr-3 py-1.5 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none"
              />
            </div>
            <div class="flex flex-wrap items-center gap-1">
              <button
                v-for="pill in [
                  { id: 'all', label: `Semua (${vessels.length})` },
                  { id: 'ais_live', label: `AIS (${vesselStats.ais_live || 0})` },
                  { id: 'port_mdh', label: `MDH (${vesselStats.port_mdh || 0})` },
                  { id: 'high_risk', label: `Risiko (${vesselStats.high_risk || 0})` },
                ]"
                :key="pill.id"
                type="button"
                @click="vesselZone = pill.id"
                :class="vesselZone === pill.id
                  ? 'bg-sky-600 text-white'
                  : 'bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-700'"
                class="rounded-lg px-2 py-1 text-[11px] font-medium transition-colors"
              >
                {{ pill.label }}
              </button>
            </div>
          </template>

          <template v-else>
            <div class="flex items-center justify-between gap-1">
              <div class="flex items-center gap-1">
                <button
                  v-for="wf in [
                    { id: 'all', label: 'Semua' },
                    { id: 'udara', label: 'Udara' },
                    { id: 'laut', label: 'Laut' },
                  ]"
                  :key="wf.id"
                  type="button"
                  @click="wilkerFilter = wf.id"
                  :class="wilkerFilter === wf.id
                    ? 'bg-slate-900 text-white dark:bg-teal-600'
                    : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                  class="rounded-lg px-2.5 py-1 text-[11px] font-medium transition-colors"
                >
                  {{ wf.label }}
                </button>
              </div>
              <span v-if="unassigned > 0" class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">
                {{ unassigned }} belum terpetakan
              </span>
            </div>
          </template>
        </div>

        <!-- Scrollable List Body -->
        <div class="flex-1 overflow-y-auto p-3 space-y-2">
          <!-- FLIGHTS LIST -->
          <template v-if="activeTab === 'flights'">
            <div v-if="flightError" class="rounded-xl border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-950/30 p-3 text-xs text-amber-800 dark:text-amber-200 flex items-center gap-2">
              <AlertTriangle :size="14" class="shrink-0" />
              <span>{{ flightError }}</span>
            </div>

            <div
              v-else-if="filteredFlights.length === 0"
              class="rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-6 text-center text-xs text-slate-500 dark:text-slate-400"
            >
              Tidak ada pesawat ADS-B yang cocok di sektor Jawa Barat saat ini.
            </div>

            <button
              v-for="flight in filteredFlights"
              :key="flight.hex"
              type="button"
              @click="focusFlight(flight)"
              :class="String(selectedFlightHex) === String(flight.hex)
                ? 'border-teal-500 bg-teal-50/70 dark:bg-teal-950/30 ring-1 ring-teal-500/40'
                : 'border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/40 hover:border-teal-300 dark:hover:border-teal-800'"
              class="w-full text-left rounded-xl border p-3 transition-all group"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <span class="font-mono font-bold text-xs text-slate-900 dark:text-white group-hover:text-teal-600 dark:group-hover:text-teal-400">
                      {{ flight.callsign }}
                    </span>
                    <span
                      :class="flight.scope === 'international'
                        ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300'
                        : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'"
                      class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
                    >
                      {{ flight.scope === 'international' ? 'Intl' : 'Dom' }}
                    </span>
                    <span v-if="flight.inspected_in_sadaya || flight.matched_sadaya" class="rounded bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300 px-1.5 py-0.5 text-[10px] font-bold">
                      SADAYA
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                    {{ flight.airline || 'Umum / Charter' }} &bull; {{ flight.aircraft_type || 'N/A' }} {{ flight.registration ? `(${flight.registration})` : '' }}
                  </p>
                </div>
                <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400 shrink-0">
                  {{ flight.nearest_airport_code || 'BDO' }} {{ flight.nearest_distance_km ?? 0 }}km
                </span>
              </div>

              <div class="mt-2 pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] font-mono text-slate-600 dark:text-slate-300">
                <span>{{ formatAltitudeFt(flight.altitude_ft, flight.on_ground) }}</span>
                <span>{{ formatSpeedKmh(flight.ground_speed_kmh || flight.speed_kmh, flight.ground_speed_kts) }}</span>
                <span class="inline-flex items-center gap-0.5 text-slate-500 dark:text-slate-400">
                  <Compass :size="11" />
                  {{ flight.track_deg }}&deg; {{ getHeadingCardinal(flight.track_deg) }}
                </span>
              </div>
            </button>
          </template>

          <!-- VESSELS LIST -->
          <template v-else-if="activeTab === 'vessels'">
            <div v-if="!vesselConfigured || vesselError" class="rounded-xl border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-950/30 p-3 text-xs text-amber-800 dark:text-amber-200 flex items-center gap-2">
              <AlertTriangle :size="14" class="shrink-0" />
              <span>{{ vesselError || 'AISStream belum dikonfigurasi.' }}</span>
            </div>

            <div
              v-if="filteredVessels.length === 0"
              class="rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-6 text-center text-xs text-slate-500 dark:text-slate-400"
            >
              Belum ada kapal sesuai filter di koridor Laut Jawa & Selat Sunda.
            </div>

            <button
              v-for="vessel in filteredVessels"
              :key="vessel.mmsi"
              type="button"
              @click="focusVessel(vessel)"
              :class="String(selectedVesselMmsi) === String(vessel.mmsi)
                ? 'border-sky-500 bg-sky-50/70 dark:bg-sky-950/30 ring-1 ring-sky-500/40'
                : 'border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/40 hover:border-sky-300 dark:hover:border-sky-800'"
              class="w-full text-left rounded-xl border p-3 transition-all group"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <span class="font-bold text-xs text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-400 truncate">
                      {{ vessel.name || `MMSI ${vessel.mmsi}` }}
                    </span>
                    <span
                      :class="vessel.source_type === 'tangkap_mdh'
                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'
                        : 'bg-sky-100 text-sky-700 dark:bg-sky-950/70 dark:text-sky-300'"
                      class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase shrink-0"
                    >
                      {{ vessel.source_type === 'tangkap_mdh' ? 'MDH' : 'AIS' }}
                    </span>
                    <span
                      v-if="vessel.risk_level === 'merah' || vessel.risk_level === 'kuning'"
                      :class="vessel.risk_level === 'merah'
                        ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300'
                        : 'bg-amber-100 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300'"
                      class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase shrink-0"
                    >
                      {{ vessel.risk_level }}
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                    {{ vessel.vessel_type || 'Kapal' }} &bull;
                    {{ vessel.source_type === 'tangkap_mdh' ? (vessel.origin || 'Pelabuhan Asal') : `Tujuan: ${vessel.destination || '-'}` }}
                  </p>
                </div>
                <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400 shrink-0">
                  {{ vessel.nearest_port_code || 'PTB' }} {{ vessel.nearest_distance_km ?? 0 }}km
                </span>
              </div>

              <div class="mt-2 pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] font-mono text-slate-600 dark:text-slate-300">
                <span v-if="vessel.source_type === 'tangkap_mdh'" class="inline-flex items-center gap-1">
                  <Anchor :size="11" class="text-emerald-500" />
                  Sandar &bull; {{ Number(vessel.gross_tonnage || 0).toLocaleString('id-ID') }} GT
                </span>
                <span v-else>{{ formatKnots(vessel.speed_kts) }}</span>
                <span class="text-slate-500 dark:text-slate-400">
                  {{ vessel.source_type === 'tangkap_mdh' ? (vessel.arrival_date || '-') : formatSeenMinutesAgo(vessel.seen_minutes_ago) }}
                </span>
              </div>
            </button>
          </template>

          <!-- WILKER LIST -->
          <template v-else>
            <div
              v-for="office in wilkerList"
              :key="office.no"
              @click="focusOffice(office)"
              :class="Number(selectedOfficeId) === Number(office.no)
                ? 'border-teal-500 bg-teal-50/70 dark:bg-teal-950/30 ring-1 ring-teal-500/40'
                : 'border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/40 hover:border-teal-300 dark:hover:border-teal-800'"
              class="cursor-pointer rounded-xl border p-3 transition-all"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <MapPin :size="13" class="text-teal-600 dark:text-teal-400 shrink-0" />
                    <span class="font-bold text-xs text-slate-900 dark:text-white truncate">
                      {{ office.short_name || office.name }}
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                    {{ office.type || office.moda }} &bull; {{ office.zone || 'Jawa Barat' }}
                  </p>
                </div>
                <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:text-slate-200">
                  {{ Number(office.total || 0) }} dok
                </span>
              </div>

              <div class="mt-2 pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px]">
                <span class="text-slate-500 dark:text-slate-400">
                  Disetujui: <strong class="text-emerald-600 dark:text-emerald-400 font-mono">{{ Number(office.approved || 0) }}</strong>
                </span>
                <button
                  v-if="Number(office.pending || 0) > 0"
                  type="button"
                  @click.stop="emit('jump-pending')"
                  class="inline-flex items-center gap-1 font-semibold text-amber-600 hover:text-amber-700 dark:text-amber-400"
                >
                  <span>{{ office.pending }} antrean</span>
                  <ExternalLink :size="10" />
                </button>
                <span v-else class="text-slate-400 font-mono text-[10px]">Bebas Antrean</span>
              </div>
            </div>
          </template>
        </div>

        <!-- Drawer Footer Status -->
        <div class="px-3 py-2 border-t border-slate-100 dark:border-slate-800/80 bg-slate-50/70 dark:bg-slate-900/50 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 shrink-0">
          <span class="truncate">
            {{ activeTab === 'flights'
              ? `Sumber: ${flightProvider}`
              : activeTab === 'vessels'
                ? `Sumber: ${vesselProvider}`
                : 'Cakupan: BKK Bandung + 6 Wilker' }}
          </span>
          <span class="font-mono font-semibold text-slate-700 dark:text-slate-300 shrink-0">
            {{ activeTab === 'flights'
              ? `${filteredFlights.length} target`
              : activeTab === 'vessels'
                ? `${filteredVessels.length} kapal`
                : `${wilkerList.length} pos` }}
          </span>
        </div>
      </aside>
    </div>
  </section>
</template>
