<script setup>
import { ref, shallowRef, onMounted, onUnmounted, watch } from 'vue';
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import { useSidebar } from '@/composables/useSidebar';

const { isCollapsed, isOpen } = useSidebar();

const props = defineProps({
  markers: {
    type: Array,
    default: () => [],
  },
  flights: {
    type: Array,
    default: () => [],
  },
  selectedFlightHex: {
    type: String,
    default: '',
  },
  vessels: {
    type: Array,
    default: () => [],
  },
  selectedVesselMmsi: {
    type: String,
    default: '',
  },
  initialCenter: {
    type: Array,
    default: () => [106.8272, -6.1751], // Jakarta [lng, lat]
  },
  initialZoom: {
    type: Number,
    default: 3.5,
  },
  initialPitch: {
    type: Number,
    default: 35,
  },
  initialBearing: {
    type: Number,
    default: 0,
  },
  height: {
    type: String,
    default: '540px',
  },
  styleType: {
    type: String,
    default: 'osm', // 'auto' | 'dark' | 'light' | 'voyager' | 'osm'
  },
});

const emit = defineEmits(['selectMarker', 'selectFlight', 'selectVessel', 'mapMove', 'mapLoaded']);

const mapContainer = ref(null);
const mapInstance = shallowRef(null);
const currentStyleKey = ref('osm');
const activeMarkerId = ref(null);
let markerInstances = [];
let flightMarkerInstances = [];
let vesselMarkerInstances = [];
let resizeObserver = null;
let themeObserver = null;
let orbitInterval = null;

const escapeHtml = (val) => String(val ?? '')
  .replace(/&/g, '&amp;')
  .replace(/</g, '&lt;')
  .replace(/>/g, '&gt;')
  .replace(/"/g, '&quot;')
  .replace(/'/g, '&#39;');

// Helper to create reliable raster style specifications (Fast, zero glyph/worker network failures)
const createRasterStyle = (subdomains, tileTemplate, attribution, paint = {}) => ({
  version: 8,
  sources: {
    'raster-tiles': {
      type: 'raster',
      tiles: subdomains.map(s => tileTemplate.replace('{s}', s)),
      tileSize: 256,
      attribution: attribution || '&copy; OpenStreetMap contributors',
    },
  },
  layers: [
    {
      id: 'raster-tiles-layer',
      type: 'raster',
      source: 'raster-tiles',
      minzoom: 0,
      maxzoom: 20,
      paint,
    },
  ],
});

// Style definitions using 100% keyless OpenStreetMap raster tiles (Dark mode styled via canvas filter)
const STYLES = {
  osm: createRasterStyle(
    ['a', 'b', 'c'],
    'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png',
    '&copy; OpenStreetMap contributors'
  ),
  osmde: createRasterStyle(
    ['a', 'b', 'c'],
    'https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png',
    '&copy; OpenStreetMap contributors'
  ),
  hot: createRasterStyle(
    ['a', 'b', 'c'],
    'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
    '&copy; OpenStreetMap contributors'
  ),
  light: createRasterStyle(
    ['a', 'b', 'c'],
    'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png',
    '&copy; OpenStreetMap contributors'
  ),
  dark: createRasterStyle(
    ['a', 'b', 'c'],
    'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png',
    '&copy; OpenStreetMap contributors'
  ),
  voyager: createRasterStyle(
    ['a', 'b', 'c'],
    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    '&copy; OpenStreetMap contributors'
  ),
};

const isDarkMode = () => {
  if (typeof document === 'undefined') return false;
  return document.documentElement.classList.contains('dark');
};

const resolveStyle = (styleKey) => {
  if (styleKey === 'auto') {
    return isDarkMode() ? STYLES.dark : STYLES.osm;
  }
  return STYLES[styleKey] || STYLES.osm;
};

// Clear all markers from map canvas
const clearMarkers = () => {
  markerInstances.forEach(marker => marker.remove());
  markerInstances = [];
};

const clearFlightMarkers = () => {
  flightMarkerInstances.forEach(marker => marker.remove());
  flightMarkerInstances = [];
};

// Render live ADS-B aircraft markers rotated to their true track heading
const renderFlightMarkers = () => {
  if (!mapInstance.value) return;
  clearFlightMarkers();

  (props.flights || []).forEach((flight) => {
    const lat = Number(flight?.lat);
    const lng = Number(flight?.lng);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    const isSelected = Boolean(props.selectedFlightHex && flight.hex === props.selectedFlightHex);
    const isNearWilker = flight.phase === 'approach' || flight.phase === 'ground';
    const trackDeg = Number.isFinite(Number(flight.track_deg)) ? Number(flight.track_deg) : 0;
    const fillColor = isSelected ? '#99CC33' : (isNearWilker ? '#f59e0b' : '#0ea5e9');
    const strokeColor = isSelected ? '#003B36' : '#ffffff';

    const el = document.createElement('div');
    el.className = 'maplibre-flight-marker';
    el.style.cursor = 'pointer';
    el.style.zIndex = isSelected ? '30' : '22';

    const safeCallsign = escapeHtml(flight.callsign || flight.hex || 'FLT');
    const safeModel = escapeHtml(flight.aircraft_desc || flight.aircraft_type || 'Pesawat');
    const safeReg = escapeHtml(flight.registration || '-');
    const safeAirline = escapeHtml(flight.airline || 'Maskapai');
    const safePhase = escapeHtml(flight.phase_label || 'Lintas Udara');
    const safeAirport = escapeHtml(flight.nearest_airport_code || 'BDO');
    const altLabel = flight.on_ground ? 'Di Darat' : `${Number(flight.altitude_ft || 0).toLocaleString('id-ID')} ft`;
    const speedLabel = `${Number(flight.ground_speed_kmh || 0).toLocaleString('id-ID')} km/j`;

    el.innerHTML = `
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 26px; height: 26px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: ${isSelected ? 'rgba(0, 88, 81, 0.92)' : 'rgba(15, 23, 42, 0.72)'}; border: ${isSelected ? '2px solid #99CC33' : '1.5px solid rgba(255,255,255,0.85)'}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          <svg viewBox="0 0 24 24" width="15" height="15" style="transform: rotate(${trackDeg}deg); transition: transform 0.3s ease;">
            <path d="M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" fill="${fillColor}" stroke="${strokeColor}" stroke-width="0.6" />
          </svg>
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${isSelected ? '#005851' : 'rgba(15, 23, 42, 0.84)'}; color: ${isSelected ? '#d9f99d' : '#f8fafc'}; border: 1px solid ${isSelected ? '#99CC33' : 'rgba(255,255,255,0.22)'}; font-family: ui-monospace, monospace; font-size: 9px; font-weight: 700; line-height: 1.35; white-space: nowrap;">
          ${safeCallsign}
        </span>
      </div>
    `;

    const popup = new maplibregl.Popup({
      offset: 16,
      closeButton: true,
      closeOnClick: true,
      maxWidth: '225px',
      className: 'custom-maplibre-popup',
    }).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${safeCallsign}</span>
            <span>${safeAirline}</span>
          </div>
          <span class="bkk-popup-status">${safePhase}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Registrasi</span>
            <span class="bkk-popup-val">${safeReg}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tipe</span>
            <span class="bkk-popup-val">${safeModel}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Ketinggian / Kec</span>
            <span class="bkk-popup-val">${altLabel} &bull; ${speedLabel}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${flight.nearest_distance_km ?? 0} km dari ${safeAirport} (${trackDeg}&deg;)
          </div>
        </div>
      </div>
    `);

    const marker = new maplibregl.Marker({ element: el })
      .setLngLat([lng, lat])
      .setPopup(popup)
      .addTo(mapInstance.value);

    el.addEventListener('click', () => {
      emit('selectFlight', flight);
    });

    flightMarkerInstances.push(marker);
  });
};

const clearVesselMarkers = () => {
  vesselMarkerInstances.forEach(marker => marker.remove());
  vesselMarkerInstances = [];
};

// Render live AIS maritime vessel markers rotated to their course over ground
const renderVesselMarkers = () => {
  if (!mapInstance.value) return;
  clearVesselMarkers();

  (props.vessels || []).forEach((vessel) => {
    const lat = Number(vessel?.lat);
    const lng = Number(vessel?.lng);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    const isSelected = Boolean(props.selectedVesselMmsi && vessel.mmsi === props.selectedVesselMmsi);
    const isCorridor = Boolean(vessel.in_west_java_corridor);
    const courseDeg = Number.isFinite(Number(vessel.course_deg)) ? Number(vessel.course_deg) : 0;
    const fillColor = isSelected ? '#99CC33' : (isCorridor ? '#14b8a6' : '#6366f1');
    const strokeColor = isSelected ? '#003B36' : '#ffffff';

    const el = document.createElement('div');
    el.className = 'maplibre-vessel-marker';
    el.style.cursor = 'pointer';
    el.style.zIndex = isSelected ? '29' : '21';

    const safeName = escapeHtml(vessel.name || `Kapal ${vessel.mmsi}`);
    const safeMmsi = escapeHtml(vessel.mmsi || '-');
    const safeImo = escapeHtml(vessel.imo || '-');
    const safeType = escapeHtml(vessel.vessel_type || 'Kapal AIS');
    const safeDest = escapeHtml(vessel.destination || '-');
    const safePort = escapeHtml(vessel.nearest_port_code || 'PTB');
    const speedLabel = `${Number(vessel.speed_kts || 0).toFixed(1)} kts`;

    el.innerHTML = `
      <div style="display: flex; flex-direction: column; align-items: center; transform: translateY(-2px);">
        <div style="width: 24px; height: 24px; border-radius: 6px; display: flex; align-items: center; justify-content: center; background: ${isSelected ? '#005851' : 'rgba(15, 23, 42, 0.78)'}; border: ${isSelected ? '2px solid #99CC33' : '1.5px solid rgba(94, 234, 212, 0.85)'}; box-shadow: 0 2px 8px rgba(0,0,0,0.35);">
          <svg viewBox="0 0 24 24" width="13" height="13" style="transform: rotate(${courseDeg}deg); transition: transform 0.3s ease;">
            <path d="M12 2L19 20L12 16.5L5 20L12 2Z" fill="${fillColor}" stroke="${strokeColor}" stroke-width="1" />
          </svg>
        </div>
        <span style="margin-top: 2px; padding: 0 4px; border-radius: 4px; background: ${isSelected ? '#005851' : 'rgba(15, 23, 42, 0.84)'}; color: ${isSelected ? '#d9f99d' : '#99f6e4'}; border: 1px solid ${isSelected ? '#99CC33' : 'rgba(20, 184, 166, 0.45)'}; font-family: ui-monospace, monospace; font-size: 8.5px; font-weight: 700; line-height: 1.35; white-space: nowrap; max-width: 96px; overflow: hidden; text-overflow: ellipsis;">
          ${safeName}
        </span>
      </div>
    `;

    const popup = new maplibregl.Popup({
      offset: 16,
      closeButton: true,
      closeOnClick: true,
      maxWidth: '225px',
      className: 'custom-maplibre-popup',
    }).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${safeMmsi}</span>
            <span>${safeName}</span>
          </div>
          <span class="bkk-popup-status">${safeType}</span>
        </div>
        <div class="bkk-popup-rows">
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">IMO / Kec</span>
            <span class="bkk-popup-val">${safeImo} &bull; ${speedLabel}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Tujuan</span>
            <span class="bkk-popup-val">${safeDest}</span>
          </div>
          <div class="bkk-popup-addr">
            Terdekat: ${vessel.nearest_distance_km ?? 0} km ke Pel. ${safePort} (${courseDeg}&deg;)
          </div>
        </div>
      </div>
    `);

    const marker = new maplibregl.Marker({ element: el })
      .setLngLat([lng, lat])
      .setPopup(popup)
      .addTo(mapInstance.value);

    el.addEventListener('click', () => {
      emit('selectVessel', vessel);
    });

    vesselMarkerInstances.push(marker);
  });
};

// Render custom HTML Markers with glowing animated radar rings & interactive popups
const renderMarkers = () => {
  if (!mapInstance.value) return;
  clearMarkers();

  props.markers.forEach((node) => {
    if (!node.coordinates || node.coordinates.length < 2) return;

    // Marker DOM Element
    const el = document.createElement('div');
    el.className = 'maplibre-custom-marker';
    el.style.width = '38px';
    el.style.height = '38px';
    el.style.cursor = 'pointer';
    el.style.zIndex = '15';
    el.setAttribute('data-node-id', node.id);

    const isPrimary = Boolean(node.is_hq || node.no === 1 || node.id === 'jkt-01');
    const isSelected = activeMarkerId.value ? activeMarkerId.value === node.id : isPrimary;
    const badgeLabel = node.flag || node.short_code || node.shortCode || '📍';
    const ringColor = isPrimary ? '#00A99D' : '#99CC33';

    el.innerHTML = `
      <div class="bkk-radar-marker" style="position: relative; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center;">
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.75; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite; background-color: ${ringColor};"></span>
        <span style="position: absolute; width: 100%; height: 100%; border-radius: 9999px; opacity: 0.5; animation: maplibre-pulse-ping 1.8s cubic-bezier(0, 0, 0.2, 1) 0.7s infinite; border: 1.5px solid ${ringColor};"></span>
        <span style="position: absolute; width: 42px; height: 42px; border-radius: 9999px; border: 1.5px dashed ${isSelected ? '#99CC33' : 'rgba(0, 169, 157, 0.65)'}; animation: maplibre-radar-spin 6s linear infinite;"></span>
        <div style="position: relative; z-index: 10; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 9999px; box-shadow: 0 0 14px ${ringColor}, 0 4px 6px -1px rgba(0, 0, 0, 0.45); border: 2px solid ${isPrimary ? '#99CC33' : '#ffffff'}; background: ${isPrimary ? 'linear-gradient(135deg, #003B36, #00A99D)' : 'linear-gradient(135deg, #005851, #00A99D)'}; color: #ffffff; font-size: ${badgeLabel.length > 2 ? '9.5px' : '11px'}; font-family: monospace; font-weight: 900; cursor: pointer; transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);">
          ${badgeLabel}
        </div>
      </div>
    `;

    // Interactive Compact HTML Popup (theme-aware via CSS classes)
    const popup = new maplibregl.Popup({
      offset: 18,
      closeButton: true,
      closeOnClick: true,
      maxWidth: '215px',
      className: 'custom-maplibre-popup',
    }).setHTML(`
      <div class="bkk-map-popup">
        <div class="bkk-popup-hdr">
          <div class="bkk-popup-title">
            <span class="bkk-popup-badge">${badgeLabel}</span>
            <span>${node.short_name || node.name}</span>
          </div>
          <span class="bkk-popup-status">
            ${node.status || 'ONLINE'}
          </span>
        </div>
        <div class="bkk-popup-rows">
          ${Array.isArray(node.popupRows) && node.popupRows.length
            ? node.popupRows.map((row) => `
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">${row.label}</span>
            <span class="bkk-popup-val" ${row.color ? `style="color: ${row.color};"` : ''}>${row.value}</span>
          </div>`).join('')
            : `
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Peran: <strong class="bkk-popup-strong">${node.type || 'Wilker'}</strong></span>
            <span class="bkk-popup-ping">${node.ping || '4ms'}</span>
          </div>
          <div class="bkk-popup-row">
            <span class="bkk-popup-lbl">Throughput:</span>
            <span class="bkk-popup-val">${node.connections ? Number(node.connections).toLocaleString() : '1420'} req/s</span>
          </div>`}
          <div class="bkk-popup-addr">
            📍 ${node.address || node.location || ''}
          </div>
        </div>
      </div>
    `);

    const marker = new maplibregl.Marker({ element: el })
      .setLngLat(node.coordinates)
      .setPopup(popup)
      .addTo(mapInstance.value);

    el.addEventListener('click', () => {
      activeMarkerId.value = node.id;
      emit('selectMarker', node);
    });

    markerInstances.push(marker);
  });
};

const renderNetworkLines = (targetMap) => {
  const map = targetMap || mapInstance.value;
  if (!map || !props.markers || props.markers.length < 2) return;
  const hq = props.markers.find(m => m.is_hq || m.no === 1) || props.markers[0];
  if (!hq || !hq.coordinates) return;

  const features = props.markers
    .filter(m => m.id !== hq.id && m.coordinates && m.coordinates.length >= 2)
    .map(w => ({
      type: 'Feature',
      geometry: {
        type: 'LineString',
        coordinates: [hq.coordinates, w.coordinates],
      },
    }));

  if (map.getSource('bkk-wilker-links')) {
    map.getSource('bkk-wilker-links').setData({
      type: 'FeatureCollection',
      features,
    });
  } else {
    map.addSource('bkk-wilker-links', {
      type: 'geojson',
      data: {
        type: 'FeatureCollection',
        features,
      },
    });
    const isDarkCanvas = currentStyleKey.value === 'dark';
    if (!map.getLayer('bkk-wilker-links-glow')) {
      map.addLayer({
        id: 'bkk-wilker-links-glow',
        type: 'line',
        source: 'bkk-wilker-links',
        paint: {
          'line-color': isDarkCanvas ? '#2e6000' : '#99CC33',
          'line-width': 6,
          'line-opacity': isDarkCanvas ? 0.55 : 0.45,
          'line-blur': 2,
        },
      });
    }
    if (!map.getLayer('bkk-wilker-links-layer')) {
      map.addLayer({
        id: 'bkk-wilker-links-layer',
        type: 'line',
        source: 'bkk-wilker-links',
        paint: {
          'line-color': isDarkCanvas ? '#003b36' : '#00A99D',
          'line-width': 2.2,
          'line-dasharray': [3, 2],
          'line-opacity': 0.95,
        },
      });
    }
  }
};

const initMap = () => {
  if (!mapContainer.value) return;

  if (mapInstance.value) {
    mapInstance.value.remove();
    mapInstance.value = null;
  }

  const initialStyle = resolveStyle(props.styleType);
  currentStyleKey.value = props.styleType === 'auto' ? (isDarkMode() ? 'dark' : 'light') : props.styleType;

  const map = new maplibregl.Map({
    container: mapContainer.value,
    style: initialStyle,
    center: props.initialCenter,
    zoom: props.initialZoom,
    pitch: props.initialPitch,
    bearing: props.initialBearing,
    attributionControl: false,
  });

  // Controls
  map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-right');
  map.addControl(new maplibregl.FullscreenControl(), 'top-right');
  map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-left');

  map.on('load', () => {
    mapInstance.value = map;
    renderNetworkLines(map);
    renderMarkers();
    renderFlightMarkers();
    renderVesselMarkers();
    const center = map.getCenter();
    emit('mapMove', {
      lng: Number(center.lng.toFixed(4)),
      lat: Number(center.lat.toFixed(4)),
      zoom: Number(map.getZoom().toFixed(2)),
      pitch: Number(map.getPitch().toFixed(0)),
      bearing: Number(map.getBearing().toFixed(0)),
    });
    emit('mapLoaded', map);
  });

  map.on('move', () => {
    const center = map.getCenter();
    emit('mapMove', {
      lng: Number(center.lng.toFixed(4)),
      lat: Number(center.lat.toFixed(4)),
      zoom: Number(map.getZoom().toFixed(2)),
      pitch: Number(map.getPitch().toFixed(0)),
      bearing: Number(map.getBearing().toFixed(0)),
    });
  });

  mapInstance.value = map;
  // Render markers immediately
  renderMarkers();
  renderFlightMarkers();
  renderVesselMarkers();
};

// API Exposes for Parent Component
const flyTo = (coords, zoom = 12, pitch = 45, bearing = 0) => {
  if (!mapInstance.value) return;
  mapInstance.value.flyTo({
    center: coords,
    zoom,
    pitch,
    bearing,
    essential: true,
    speed: 1.2,
    curve: 1.4,
  });
};

const setStyle = (styleKey) => {
  if (!mapInstance.value) return;
  currentStyleKey.value = styleKey === 'auto' ? (isDarkMode() ? 'dark' : 'light') : styleKey;
  const style = resolveStyle(styleKey);
  mapInstance.value.setStyle(style);
  mapInstance.value.once('style.load', () => {
    renderMarkers();
    renderFlightMarkers();
    renderVesselMarkers();
    renderNetworkLines(mapInstance.value);
  });
};

const fitAllMarkers = (padding = { top: 45, bottom: 75, left: 50, right: 75 }) => {
  if (!mapInstance.value || !props.markers || props.markers.length === 0) return;
  const bounds = new maplibregl.LngLatBounds();
  props.markers.forEach((m) => {
    if (m.coordinates && m.coordinates.length >= 2) {
      bounds.extend(m.coordinates);
    }
  });
  if (!bounds.isEmpty()) {
    mapInstance.value.fitBounds(bounds, {
      padding,
      maxZoom: 10.5,
      pitch: 25,
      bearing: 0,
      duration: 900,
    });
  }
};

const resetView = () => {
  if (props.markers && props.markers.length > 0) {
    fitAllMarkers({ top: 45, bottom: 75, left: 50, right: 75 });
  } else {
    flyTo(props.initialCenter, props.initialZoom, props.initialPitch, props.initialBearing);
  }
};

const toggle3DPitch = () => {
  if (!mapInstance.value) return;
  const currentPitch = mapInstance.value.getPitch();
  const nextPitch = currentPitch > 20 ? 0 : 60;
  mapInstance.value.easeTo({ pitch: nextPitch, duration: 600 });
};

let isOrbiting = false;
const toggleOrbit = () => {
  if (!mapInstance.value) return false;
  if (isOrbiting) {
    if (orbitInterval) clearInterval(orbitInterval);
    orbitInterval = null;
    isOrbiting = false;
    return false;
  } else {
    isOrbiting = true;
    orbitInterval = setInterval(() => {
      if (!mapInstance.value) return;
      const currentBearing = mapInstance.value.getBearing();
      mapInstance.value.setBearing((currentBearing + 1) % 360);
    }, 50);
    return true;
  }
};

onMounted(() => {
  initMap();

  // ResizeObserver for clean auto-resizing
  if (typeof ResizeObserver !== 'undefined' && mapContainer.value) {
    resizeObserver = new ResizeObserver(() => {
      if (mapInstance.value) {
        mapInstance.value.resize();
      }
    });
    resizeObserver.observe(mapContainer.value);
  }

  // Theme Observer for Dark / Light Mode
  if (typeof MutationObserver !== 'undefined' && typeof document !== 'undefined') {
    themeObserver = new MutationObserver((mutations) => {
      for (const mutation of mutations) {
        if (mutation.attributeName === 'class' && props.styleType === 'auto') {
          const targetKey = isDarkMode() ? 'dark' : 'light';
          if (targetKey !== currentStyleKey.value) {
            setStyle('auto');
          }
          break;
        }
      }
    });
    themeObserver.observe(document.documentElement, { attributes: true });
  }
});

watch(() => props.markers, () => {
  renderMarkers();
  renderNetworkLines(mapInstance.value);
}, { deep: true });

watch(() => [props.flights, props.selectedFlightHex], () => {
  renderFlightMarkers();
}, { deep: true });

watch(() => [props.vessels, props.selectedVesselMmsi], () => {
  renderVesselMarkers();
}, { deep: true });

watch(() => props.styleType, (newVal) => {
  setStyle(newVal);
});

// Smoothly resize WebGL map canvas throughout the 300ms sidebar collapse/expand transition
watch([isCollapsed, isOpen], () => {
  [50, 120, 200, 280, 350].forEach((delay) => {
    setTimeout(() => {
      if (mapInstance.value) {
        mapInstance.value.resize();
      }
    }, delay);
  });
});

onUnmounted(() => {
  if (orbitInterval) {
    clearInterval(orbitInterval);
    orbitInterval = null;
  }
  if (resizeObserver) {
    resizeObserver.disconnect();
    resizeObserver = null;
  }
  if (themeObserver) {
    themeObserver.disconnect();
    themeObserver = null;
  }
  clearMarkers();
  clearFlightMarkers();
  clearVesselMarkers();
  if (mapInstance.value) {
    mapInstance.value.remove();
    mapInstance.value = null;
  }
});

defineExpose({
  getMapInstance: () => mapInstance.value,
  flyTo,
  setStyle,
  resetView,
  fitAllMarkers,
  toggle3DPitch,
  toggleOrbit,
  renderMarkers,
  renderNetworkLines,
});
</script>

<template>
  <div
    class="relative w-full h-full overflow-hidden bg-slate-100 dark:bg-[#0b151a]"
    :class="{ 'bkk-map-dark-canvas': currentStyleKey === 'dark' }"
  >
    <div ref="mapContainer" :style="{ height, width: '100%' }" class="w-full h-full"></div>
    <slot name="overlay"></slot>
  </div>
</template>

<style>
.bkk-map-dark-canvas .maplibregl-canvas {
  filter: invert(93%) hue-rotate(180deg) brightness(90%) contrast(106%) saturate(82%);
}

html.dark .maplibregl-ctrl-group {
  background: rgba(0, 34, 31, 0.92);
  border: 1px solid rgba(0, 169, 157, 0.4);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.45);
}

html.dark .maplibregl-ctrl-group button + button {
  border-top-color: rgba(0, 169, 157, 0.25);
}

html.dark .maplibregl-ctrl-group button:hover {
  background-color: rgba(0, 88, 81, 0.85);
}

html.dark .maplibregl-ctrl button .maplibregl-ctrl-icon {
  filter: invert(0.92) hue-rotate(180deg) brightness(1.05);
}

html.dark .maplibregl-ctrl-scale {
  background-color: rgba(0, 34, 31, 0.88);
  border-color: rgba(153, 223, 214, 0.75);
  color: #e6f7f5;
}

@keyframes maplibre-pulse-ping {
  0% {
    transform: scale(0.85);
    opacity: 0.85;
  }
  70% {
    transform: scale(2.35);
    opacity: 0;
  }
  100% {
    transform: scale(2.5);
    opacity: 0;
  }
}

@keyframes maplibre-radar-spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.bkk-radar-marker:hover > div {
  transform: scale(1.18);
}

.maplibregl-marker {
  position: absolute;
  top: 0;
  left: 0;
  pointer-events: auto;
  cursor: pointer;
  z-index: 10;
}

.custom-maplibre-popup .maplibregl-popup-content {
  border-radius: 0.75rem;
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 12px 24px -6px rgba(0, 0, 0, 0.22), 0 4px 10px -4px rgba(0, 0, 0, 0.14);
  padding: 0;
  border: 1px solid rgba(203, 213, 225, 0.9);
  backdrop-filter: blur(10px);
}
html.dark .custom-maplibre-popup .maplibregl-popup-content {
  background: rgba(15, 23, 32, 0.96);
  border-color: rgba(51, 65, 85, 0.9);
  box-shadow: 0 16px 32px -8px rgba(0, 0, 0, 0.65);
}
html.dark .custom-maplibre-popup .maplibregl-popup-tip {
  border-top-color: rgba(15, 23, 32, 0.96);
  border-bottom-color: rgba(15, 23, 32, 0.96);
}
.bkk-map-popup {
  padding: 8px 10px;
  font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
  color: #005851;
  min-width: 165px;
  max-width: 205px;
}
html.dark .bkk-map-popup {
  color: #e2e8f0;
}
.bkk-popup-hdr {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 5px;
  margin-bottom: 5px;
  padding-right: 14px;
}
html.dark .bkk-popup-hdr {
  border-bottom-color: #1e293b;
}
.bkk-popup-title {
  display: flex;
  align-items: center;
  gap: 5px;
  font-weight: 700;
  font-size: 10.5px;
  color: #0f172a;
  line-height: 1.2;
}
html.dark .bkk-popup-title {
  color: #f8fafc;
}
.bkk-popup-badge {
  font-family: 'JetBrains Mono', monospace;
  background: #E6F7F5;
  color: #005851;
  border: 1px solid #99DFD6;
  padding: 1px 4px;
  border-radius: 4px;
  font-size: 8.5px;
}
html.dark .bkk-popup-badge {
  background: rgba(0, 169, 157, 0.18);
  color: #5eead4;
  border-color: rgba(0, 169, 157, 0.45);
}
.bkk-popup-status {
  padding: 1px 5px;
  border-radius: 9999px;
  font-size: 8px;
  font-weight: 700;
  text-transform: uppercase;
  background-color: #E6F7F5;
  color: #005851;
  border: 1px solid #99DFD6;
  flex-shrink: 0;
}
html.dark .bkk-popup-status {
  background-color: rgba(0, 169, 157, 0.18);
  color: #4fd1c5;
  border-color: rgba(0, 169, 157, 0.4);
}
.bkk-popup-rows {
  font-size: 9.5px;
  color: #475569;
  display: flex;
  flex-direction: column;
  gap: 3px;
}
html.dark .bkk-popup-rows {
  color: #cbd5e1;
}
.bkk-popup-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 6px;
}
.bkk-popup-lbl {
  color: #64748b;
}
html.dark .bkk-popup-lbl {
  color: #94a3b8;
}
.bkk-popup-strong,
.bkk-popup-val {
  font-family: 'JetBrains Mono', monospace;
  font-weight: 700;
  color: #005851;
}
html.dark .bkk-popup-strong,
html.dark .bkk-popup-val {
  color: #5eead4;
}
.bkk-popup-ping {
  font-weight: 700;
  color: #00A99D;
}
.bkk-popup-addr {
  font-size: 8.5px;
  color: #64748b;
  margin-top: 2px;
  line-height: 1.3;
  border-top: 1px dashed #e2e8f0;
  padding-top: 4px;
}
html.dark .bkk-popup-addr {
  color: #94a3b8;
  border-top-color: #1e293b;
}
.maplibregl-popup-close-button {
  padding: 3px 6px;
  color: #64748b;
  font-size: 13px;
  line-height: 1;
}
.maplibregl-popup-close-button:hover {
  color: #0f172a;
}
html.dark .maplibregl-popup-close-button {
  color: #94a3b8;
}
html.dark .maplibregl-popup-close-button:hover {
  color: #ffffff;
}
</style>
