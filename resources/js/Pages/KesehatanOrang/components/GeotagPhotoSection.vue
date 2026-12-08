<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { toast } from 'vue-sonner';
import {
  Camera,
  Crosshair,
  ImagePlus,
  Pencil,
  RefreshCw,
  ShieldCheck,
  Upload,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  latitude: { type: [Number, String, null], default: '' },
  longitude: { type: [Number, String, null], default: '' },
  lokasiGeotag: { type: String, default: '' },
  existingPhotos: { type: Array, default: () => [] },
  newPhotos: { type: Array, default: () => [] },
  selectedWilker: { type: Object, default: null },
  serviceLabel: { type: String, default: 'PELATUK' },
  patientName: { type: String, default: '' },
  isEditMode: { type: Boolean, default: false },
  modalOpen: { type: Boolean, default: false },
});

const emit = defineEmits([
  'update:latitude',
  'update:longitude',
  'update:lokasiGeotag',
  'addPhoto',
  'removeNewPhoto',
  'removeExistingPhoto',
]);

const DEFAULT_LAT = -6.8989;
const DEFAULT_LNG = 107.6108;
const DEFAULT_ADDRESS =
  'Jl. Cikapayang No.5, Tamansari, Kec. Bandung Wetan, Kota Bandung, Jawa Barat 40116';

const gpsStatus = ref('idle'); // 'idle' | 'detecting' | 'active' | 'manual'
const accuracy = ref(10);
const resolvedAddress = ref('');
const userEditedLokasi = ref(false);
const showManualCoordEdit = ref(false);
const isDragOver = ref(false);

// File inputs
const galleryInputRef = ref(null);
const cameraFallbackInputRef = ref(null);

// MapLibre refs
const mapContainerRef = ref(null);
let mapInstance = null;
let markerInstance = null;
let popupInstance = null;
let mapResizeObserver = null;
let reverseGeocodeTimer = null;
const reverseGeocodeCache = new Map();

// Live WebRTC Camera refs
const liveCameraOpen = ref(false);
const cameraVideoRef = ref(null);
const cameraCanvasRef = ref(null);
const liveClockText = ref('');
let cameraStream = null;
let currentFacingMode = 'environment';
let liveClockInterval = null;

const escapeHtml = (str) =>
  String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const activeCoords = computed(() => {
  const lat = Number(props.latitude);
  const lng = Number(props.longitude);
  if (Number.isFinite(lat) && Number.isFinite(lng) && String(props.latitude) !== '' && String(props.longitude) !== '') {
    return { lat, lng };
  }
  const wLat = Number(props.selectedWilker?.latitude);
  const wLng = Number(props.selectedWilker?.longitude);
  if (Number.isFinite(wLat) && Number.isFinite(wLng)) {
    return { lat: wLat, lng: wLng };
  }
  return { lat: DEFAULT_LAT, lng: DEFAULT_LNG };
});

const displayAddress = computed(() => {
  if (resolvedAddress.value) return resolvedAddress.value;
  if (props.lokasiGeotag) return props.lokasiGeotag;
  if (props.selectedWilker?.alamat) return props.selectedWilker.alamat;
  return DEFAULT_ADDRESS;
});

const formattedLat = computed(() => activeCoords.value.lat.toFixed(6));
const formattedLng = computed(() => activeCoords.value.lng.toFixed(6));

const gpsStatusText = computed(() => {
  if (gpsStatus.value === 'detecting') return 'Mencari sinyal GPS satelit...';
  if (gpsStatus.value === 'active') return `GPS Aktif • Terkunci (±${accuracy.value}m)`;
  return 'GPS Manual / Preset Lokasi';
});

const createMarkerElement = () => {
  const el = document.createElement('div');
  el.style.width = '30px';
  el.style.height = '42px';
  el.style.cursor = 'grab';
  el.innerHTML = `
    <svg width="30" height="42" viewBox="0 0 28 40" fill="none" xmlns="http://www.w3.org/2000/svg" style="filter: drop-shadow(0 3px 6px rgba(15,23,42,0.35));">
      <path d="M14 0C6.268 0 0 6.268 0 14C0 24.5 14 40 14 40C14 40 28 24.5 28 14C28 6.268 21.732 0 14 0Z" fill="#0284c7" stroke="#ffffff" stroke-width="2"/>
      <circle cx="14" cy="14" r="5.5" fill="#ffffff"/>
    </svg>
  `;
  return el;
};

const updateMapPopupContent = () => {
  if (!popupInstance) return;
  popupInstance.setHTML(`
    <div style="font-family: inherit; min-width: 190px; max-width: 240px; padding: 2px;">
      <div style="font-weight: 700; font-size: 12px; color: #0f172a; margin-bottom: 3px;">Lokasi Pelayanan ${escapeHtml(props.serviceLabel)}</div>
      <div style="font-size: 11px; color: #475569; line-height: 1.35;">${escapeHtml(displayAddress.value)}</div>
    </div>
  `);
};

const syncMapPosition = (lat, lng, shouldCenter = true) => {
  if (!mapInstance || !markerInstance) return;
  markerInstance.setLngLat([lng, lat]);
  updateMapPopupContent();
  if (shouldCenter) {
    mapInstance.easeTo({ center: [lng, lat], zoom: Math.max(mapInstance.getZoom(), 15), duration: 450 });
  }
};

const fetchReverseGeocode = (lat, lng) => {
  const key = `${lat.toFixed(4)},${lng.toFixed(4)}`;
  if (reverseGeocodeCache.has(key)) {
    const cached = reverseGeocodeCache.get(key);
    resolvedAddress.value = cached;
    if (!userEditedLokasi.value || !props.lokasiGeotag) {
      emit('update:lokasiGeotag', cached.length > 250 ? `${cached.slice(0, 247)}...` : cached);
    }
    updateMapPopupContent();
    return;
  }

  if (reverseGeocodeTimer) clearTimeout(reverseGeocodeTimer);
  reverseGeocodeTimer = setTimeout(async () => {
    try {
      const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;
      const res = await fetch(url, { headers: { 'Accept-Language': 'id,en;q=0.8' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data?.display_name) {
        reverseGeocodeCache.set(key, data.display_name);
        resolvedAddress.value = data.display_name;
        if (!userEditedLokasi.value || !props.lokasiGeotag) {
          const shortened =
            data.display_name.length > 250
              ? `${data.display_name.slice(0, 247)}...`
              : data.display_name;
          emit('update:lokasiGeotag', shortened);
        }
        updateMapPopupContent();
      }
    } catch {
      // Offline / network blocked fallback silently keeps Wilker address
    }
  }, 450);
};

const applyCoordinates = (lat, lng, acc = null, options = {}) => {
  const cleanLat = Number(Number(lat).toFixed(6));
  const cleanLng = Number(Number(lng).toFixed(6));
  if (!Number.isFinite(cleanLat) || !Number.isFinite(cleanLng)) return;

  if (acc !== null && Number.isFinite(Number(acc))) {
    accuracy.value = Math.max(1, Math.round(Number(acc)));
  }

  emit('update:latitude', cleanLat);
  emit('update:longitude', cleanLng);
  syncMapPosition(cleanLat, cleanLng, options.center !== false);

  if (!options.skipReverseGeocode) {
    fetchReverseGeocode(cleanLat, cleanLng);
  } else {
    updateMapPopupContent();
  }
};

const detectDeviceGps = (showNotice = true) => {
  gpsStatus.value = 'detecting';

  if (typeof navigator === 'undefined' || !navigator.geolocation) {
    gpsStatus.value = 'manual';
    const { lat, lng } = activeCoords.value;
    applyCoordinates(lat, lng, 25);
    if (showNotice) {
      toast.error('Peramban tidak mendukung deteksi GPS. Menggunakan koordinat preset lokasi.');
    }
    return;
  }

  navigator.geolocation.getCurrentPosition(
    (pos) => {
      gpsStatus.value = 'active';
      applyCoordinates(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
      if (showNotice) {
        toast.success(`Lokasi GPS terkunci (±${Math.round(pos.coords.accuracy)}m).`);
      }
    },
    () => {
      gpsStatus.value = 'manual';
      const { lat, lng } = activeCoords.value;
      accuracy.value = 25;
      applyCoordinates(lat, lng, 25);
      if (showNotice) {
        toast.warning('Izin lokasi belum aktif atau sinyal GPS lemah. Menggunakan titik preset Wilker.');
      }
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
  );
};

const initMiniMap = () => {
  if (!mapContainerRef.value) return;

  if (mapInstance) {
    mapInstance.remove();
    mapInstance = null;
    markerInstance = null;
    popupInstance = null;
  }

  const { lat, lng } = activeCoords.value;

  const osmStyle = {
    version: 8,
    sources: {
      'osm-tiles': {
        type: 'raster',
        tiles: [
          'https://a.tile.openstreetmap.org/{z}/{x}/{y}.png',
          'https://b.tile.openstreetmap.org/{z}/{x}/{y}.png',
          'https://c.tile.openstreetmap.org/{z}/{x}/{y}.png',
        ],
        tileSize: 256,
        attribution: '&copy; OpenStreetMap',
      },
    },
    layers: [
      {
        id: 'osm-tiles-layer',
        type: 'raster',
        source: 'osm-tiles',
        minzoom: 0,
        maxzoom: 19,
      },
    ],
  };

  const map = new maplibregl.Map({
    container: mapContainerRef.value,
    style: osmStyle,
    center: [lng, lat],
    zoom: 15,
    attributionControl: false,
  });

  map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');

  popupInstance = new maplibregl.Popup({
    offset: [0, -34],
    closeButton: true,
    closeOnClick: false,
    focusAfterOpen: false,
    maxWidth: '250px',
    className: 'pelatuk-geotag-popup',
  });
  updateMapPopupContent();

  markerInstance = new maplibregl.Marker({
    element: createMarkerElement(),
    anchor: 'bottom',
    draggable: true,
  })
    .setLngLat([lng, lat])
    .setPopup(popupInstance)
    .addTo(map);

  markerInstance.on('dragend', () => {
    const pos = markerInstance.getLngLat();
    gpsStatus.value = 'manual';
    applyCoordinates(pos.lat, pos.lng, 10, { center: false });
  });

  map.on('click', (e) => {
    gpsStatus.value = 'manual';
    applyCoordinates(e.lngLat.lat, e.lngLat.lng, 10, { center: false });
    if (!popupInstance.isOpen()) {
      markerInstance.togglePopup();
    }
  });

  map.on('load', () => {
    map.resize();
    if (!popupInstance.isOpen()) {
      markerInstance.togglePopup();
    }
  });

  mapInstance = map;

  if (!mapResizeObserver && typeof ResizeObserver !== 'undefined') {
    mapResizeObserver = new ResizeObserver(() => {
      if (mapInstance) mapInstance.resize();
    });
    mapResizeObserver.observe(mapContainerRef.value);
  }
};

const onLokasiInput = (e) => {
  userEditedLokasi.value = true;
  const val = e.target.value;
  resolvedAddress.value = val;
  emit('update:lokasiGeotag', val);
  updateMapPopupContent();
};

const extractExifGps = (buffer) => {
  try {
    const dv = new DataView(buffer);
    if (dv.getUint16(0, false) !== 0xffd8) return null;

    const length = dv.byteLength;
    let offset = 2;

    while (offset < length) {
      const marker = dv.getUint16(offset, false);
      offset += 2;

      if (marker === 0xffe1) {
        offset += 2; // app1Length
        const exifHeader = dv.getUint32(offset, false);
        if (exifHeader !== 0x45786966) return null;

        const tiffStart = offset + 6;
        const littleEndian = dv.getUint16(tiffStart, false) === 0x4949;
        const firstIfdOffset = dv.getUint32(tiffStart + 4, littleEndian);
        const ifdStart = tiffStart + firstIfdOffset;
        const numEntries = dv.getUint16(ifdStart, littleEndian);
        let gpsOffset = null;

        for (let i = 0; i < numEntries; i++) {
          const entryOffset = ifdStart + 2 + i * 12;
          const tag = dv.getUint16(entryOffset, littleEndian);
          if (tag === 0x8825) {
            gpsOffset = dv.getUint32(entryOffset + 8, littleEndian);
            break;
          }
        }

        if (!gpsOffset) return null;

        const gpsIfdStart = tiffStart + gpsOffset;
        const numGpsEntries = dv.getUint16(gpsIfdStart, littleEndian);
        let latRef = null;
        let lngRef = null;
        let latVal = null;
        let lngVal = null;

        const readRational = (valOffset) => {
          const num = dv.getUint32(tiffStart + valOffset, littleEndian);
          const den = dv.getUint32(tiffStart + valOffset + 4, littleEndian);
          return den !== 0 ? num / den : 0;
        };

        for (let j = 0; j < numGpsEntries; j++) {
          const gEntry = gpsIfdStart + 2 + j * 12;
          const gTag = dv.getUint16(gEntry, littleEndian);
          const gOffset = dv.getUint32(gEntry + 8, littleEndian);

          if (gTag === 1) latRef = String.fromCharCode(dv.getUint8(gEntry + 8));
          if (gTag === 2) {
            latVal =
              readRational(gOffset) +
              readRational(gOffset + 8) / 60 +
              readRational(gOffset + 16) / 3600;
          }
          if (gTag === 3) lngRef = String.fromCharCode(dv.getUint8(gEntry + 8));
          if (gTag === 4) {
            lngVal =
              readRational(gOffset) +
              readRational(gOffset + 8) / 60 +
              readRational(gOffset + 16) / 3600;
          }
        }

        if (latVal !== null && lngVal !== null && latRef && lngRef) {
          if (latRef.toUpperCase() === 'S') latVal = -latVal;
          if (lngRef.toUpperCase() === 'W') lngVal = -lngVal;
          return { latitude: latVal, longitude: lngVal };
        }
        return null;
      } else if ((marker & 0xff00) === 0xff00) {
        offset += dv.getUint16(offset, false);
      } else {
        break;
      }
    }
  } catch {
    return null;
  }
  return null;
};

const handleFiles = async (fileList) => {
  const files = Array.from(fileList || []);
  for (const file of files) {
    if (!file.type.startsWith('image/')) {
      toast.error(`Berkas ${file.name} bukan gambar yang didukung.`);
      continue;
    }
    if (file.size > 12 * 1024 * 1024) {
      toast.error(`Ukuran ${file.name} melebihi batas maksimal 12MB.`);
      continue;
    }

    let exifGps = null;
    try {
      const buf = await file.arrayBuffer();
      exifGps = extractExifGps(buf);
    } catch {
      exifGps = null;
    }

    const photoLat = exifGps ? exifGps.latitude : activeCoords.value.lat;
    const photoLng = exifGps ? exifGps.longitude : activeCoords.value.lng;
    const photoAcc = exifGps ? 5 : accuracy.value;

    const now = new Date();
    const timestamp =
      now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) +
      ' ' +
      now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    emit('addPhoto', {
      file,
      previewUrl: URL.createObjectURL(file),
      latitude: photoLat,
      longitude: photoLng,
      accuracy: photoAcc,
      timestamp,
      address: displayAddress.value,
    });
  }
};

const onFileInputChange = (e) => {
  if (e.target?.files?.length) {
    handleFiles(e.target.files);
    e.target.value = '';
  }
};

const onDropFiles = (e) => {
  isDragOver.value = false;
  if (e.dataTransfer?.files?.length) {
    handleFiles(e.dataTransfer.files);
  }
};

// WebRTC Live Camera
const updateLiveCameraClock = () => {
  const now = new Date();
  liveClockText.value =
    now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) +
    ' ' +
    now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
};

const stopCameraStream = () => {
  if (cameraStream) {
    cameraStream.getTracks().forEach((t) => t.stop());
    cameraStream = null;
  }
  if (liveClockInterval) {
    clearInterval(liveClockInterval);
    liveClockInterval = null;
  }
};

const startCameraStream = async () => {
  stopCameraStream();
  updateLiveCameraClock();
  liveClockInterval = setInterval(updateLiveCameraClock, 1000);

  const constraints = {
    video: {
      facingMode: { ideal: currentFacingMode },
      width: { ideal: 1920 },
      height: { ideal: 1080 },
    },
    audio: false,
  };

  try {
    cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
  } catch {
    try {
      cameraStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
    } catch {
      toast.warning('Kamera live tidak dapat diakses. Membuka pemilih berkas kamera...');
      closeLiveCamera();
      cameraFallbackInputRef.value?.click();
      return;
    }
  }

  await nextTick();
  if (cameraVideoRef.value && cameraStream) {
    cameraVideoRef.value.srcObject = cameraStream;
    try {
      await cameraVideoRef.value.play();
    } catch {
      // Autoplay fallback handled by muted playsinline
    }
  }
};

const openLiveCamera = () => {
  if (typeof navigator === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
    toast.info('Browser tidak mendukung kamera live WebRTC. Membuka dialog kamera...');
    cameraFallbackInputRef.value?.click();
    return;
  }
  liveCameraOpen.value = true;
  startCameraStream();
};

const closeLiveCamera = () => {
  liveCameraOpen.value = false;
  stopCameraStream();
};

const switchCameraFacing = () => {
  currentFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';
  startCameraStream();
};

const snapPhotoFromLiveCamera = () => {
  const video = cameraVideoRef.value;
  const canvas = cameraCanvasRef.value;
  if (!video || !canvas || !video.videoWidth) {
    toast.warning('Kamera belum siap, mohon tunggu sesaat...');
    return;
  }

  canvas.width = video.videoWidth;
  canvas.height = video.videoHeight;
  const ctx = canvas.getContext('2d');
  ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

  const fontSize = Math.max(14, Math.round(canvas.height * 0.024));
  const addressFontSize = Math.max(10, Math.round(fontSize * 0.65));
  const padding = Math.max(16, Math.round(canvas.width * 0.02));
  const bannerHeight = Math.max(92, Math.round(canvas.height * 0.165));

  ctx.fillStyle = 'rgba(15, 23, 42, 0.88)';
  ctx.fillRect(0, canvas.height - bannerHeight, canvas.width, bannerHeight);

  ctx.font = `bold ${fontSize}px sans-serif`;
  ctx.fillStyle = '#ffffff';
  ctx.fillText(
    `BKK BANDUNG • ${String(props.serviceLabel || 'PELATUK').toUpperCase()}`,
    padding,
    canvas.height - bannerHeight + fontSize * 1.25
  );

  ctx.font = `bold ${fontSize * 0.82}px monospace`;
  ctx.fillStyle = '#38bdf8';
  ctx.fillText(
    `Lat: ${formattedLat.value}, Lng: ${formattedLng.value} (±${accuracy.value}m)`,
    padding,
    canvas.height - bannerHeight + fontSize * 2.35
  );

  ctx.font = `${fontSize * 0.78}px monospace`;
  ctx.fillStyle = '#cbd5e1';
  const subjectSuffix = props.patientName ? ` • ${props.patientName}` : '';
  ctx.fillText(
    `${new Date().toLocaleString('id-ID')}${subjectSuffix}`,
    padding,
    canvas.height - bannerHeight + fontSize * 3.4
  );

  ctx.font = `${addressFontSize}px sans-serif`;
  ctx.fillStyle = '#f1f5f9';
  const addrRaw = displayAddress.value || 'Lokasi Pelayanan BKK Bandung';
  const maxAddrWidth = canvas.width - padding * 2;
  const words = addrRaw.split(' ');
  let currentLine = '';
  let startY = canvas.height - bannerHeight + fontSize * 4.35;
  const lineHeight = addressFontSize * 1.35;
  let renderedLines = 0;

  for (let n = 0; n < words.length; n++) {
    const testLine = `${currentLine}${words[n]} `;
    if (ctx.measureText(testLine).width > maxAddrWidth && n > 0) {
      ctx.fillText(currentLine.trim(), padding, startY);
      currentLine = `${words[n]} `;
      startY += lineHeight;
      renderedLines++;
      if (renderedLines >= 1) {
        let remaining = words.slice(n).join(' ');
        while (ctx.measureText(`${remaining}...`).width > maxAddrWidth && remaining.length > 0) {
          remaining = remaining.slice(0, -1);
        }
        currentLine = `${remaining}... `;
        break;
      }
    } else {
      currentLine = testLine;
    }
  }
  if (currentLine.trim().length > 0) {
    ctx.fillText(currentLine.trim(), padding, startY);
  }

  canvas.toBlob(
    (blob) => {
      if (!blob) return;
      const file = new File([blob], `pelatuk_snap_${Date.now()}.jpg`, { type: 'image/jpeg' });
      handleFiles([file]);
      closeLiveCamera();
      toast.success('Foto geotagging berhasil dijepret.');
    },
    'image/jpeg',
    0.92
  );
};

const initializeWhenOpened = async () => {
  await nextTick();
  userEditedLokasi.value = Boolean(props.isEditMode && props.lokasiGeotag);
  resolvedAddress.value = props.lokasiGeotag || props.selectedWilker?.alamat || '';

  initMiniMap();

  const hasSavedCoords =
    props.isEditMode &&
    props.latitude !== '' &&
    props.latitude !== null &&
    props.longitude !== '' &&
    props.longitude !== null;

  if (hasSavedCoords) {
    gpsStatus.value = 'manual';
    accuracy.value = 10;
    const lat = Number(props.latitude);
    const lng = Number(props.longitude);
    syncMapPosition(lat, lng, true);
    if (!props.lokasiGeotag) {
      fetchReverseGeocode(lat, lng);
    }
  } else {
    detectDeviceGps(false);
  }
};

// Lifecycle & sync watchers
watch(
  () => props.modalOpen,
  (isOpen) => {
    if (!isOpen) {
      closeLiveCamera();
      return;
    }
    initializeWhenOpened();
  }
);

watch(
  () => props.selectedWilker,
  (wilker) => {
    if (!wilker || !props.modalOpen) return;
    if (gpsStatus.value !== 'active' && !props.isEditMode) {
      const wLat = Number(wilker.latitude);
      const wLng = Number(wilker.longitude);
      if (Number.isFinite(wLat) && Number.isFinite(wLng)) {
        resolvedAddress.value = wilker.alamat || '';
        applyCoordinates(wLat, wLng, 25, { skipReverseGeocode: Boolean(wilker.alamat) });
        if (!userEditedLokasi.value && wilker.alamat) {
          emit('update:lokasiGeotag', wilker.alamat);
        }
      }
    }
  }
);

watch(
  () => [props.latitude, props.longitude],
  ([newLat, newLng]) => {
    const lat = Number(newLat);
    const lng = Number(newLng);
    if (Number.isFinite(lat) && Number.isFinite(lng) && String(newLat) !== '' && String(newLng) !== '') {
      syncMapPosition(lat, lng, false);
    }
  }
);

onMounted(() => {
  if (props.modalOpen) {
    initializeWhenOpened();
  }
});

onBeforeUnmount(() => {
  closeLiveCamera();
  if (reverseGeocodeTimer) clearTimeout(reverseGeocodeTimer);
  if (mapResizeObserver) {
    mapResizeObserver.disconnect();
    mapResizeObserver = null;
  }
  if (mapInstance) {
    mapInstance.remove();
    mapInstance = null;
  }
});
</script>

<template>
  <div class="rounded-2xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900/70 p-4 sm:p-5 space-y-4">
    <!-- Header Bar -->
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <div class="flex items-center gap-2 text-slate-900 dark:text-slate-100 font-bold text-sm">
          <Camera class="w-4 h-4 text-sky-600 shrink-0" />
          <span>Dokumentasi Foto Lapangan &amp; Geotagging GPS</span>
        </div>
        <p class="text-[11.5px] text-slate-500 dark:text-slate-400 mt-0.5">
          Bukti foto pelayanan kesehatan &amp; pemeriksaan lapangan. Koordinat GPS terekam otomatis.
        </p>
      </div>

      <div
        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[11px] font-bold border transition-colors"
        :class="
          gpsStatus === 'active'
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
            : gpsStatus === 'detecting'
              ? 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30'
              : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'
        "
      >
        <span
          class="w-2 h-2 rounded-full"
          :class="
            gpsStatus === 'active'
              ? 'bg-emerald-500 animate-pulse'
              : gpsStatus === 'detecting'
                ? 'bg-sky-500 animate-ping'
                : 'bg-slate-400'
          "
        />
        <span>{{ gpsStatusText }}</span>
      </div>
    </div>

    <!-- Sensor GPS & Interactive Mini-Map Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- Box 1: Coordinates & Location Information -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-800/50 p-3.5 flex flex-col justify-between gap-3">
        <div class="space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
              <span class="font-bold text-xs text-slate-800 dark:text-slate-100">Koordinat Geotagging (WGS84)</span>
              <button
                type="button"
                @click="showManualCoordEdit = !showManualCoordEdit"
                class="p-1 rounded hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                title="Ubah koordinat secara manual"
              >
                <Pencil class="w-3 h-3" />
              </button>
            </div>

            <button
              type="button"
              @click="detectDeviceGps(true)"
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/40 text-[11px] font-bold transition cursor-pointer"
            >
              <Crosshair class="w-3.5 h-3.5" />
              <span>Perbarui GPS</span>
            </button>
          </div>

          <!-- Monospace Coord Display -->
          <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-lg bg-sky-50/90 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 font-mono text-xs font-bold text-sky-700 dark:text-sky-300">
            <span>Lat: {{ formattedLat }} &bull; Lng: {{ formattedLng }}</span>
            <span class="text-[10.5px] px-2 py-0.5 rounded bg-sky-100 dark:bg-sky-900/70 text-sky-700 dark:text-sky-200 font-semibold">
              Akurasi: &plusmn; {{ accuracy }}m
            </span>
          </div>

          <!-- Optional Manual Lat/Lng Inputs -->
          <div v-if="showManualCoordEdit" class="grid grid-cols-2 gap-2">
            <input
              :value="latitude"
              @input="gpsStatus = 'manual'; applyCoordinates($event.target.value, activeCoords.lng, 10)"
              type="number"
              step="0.000001"
              placeholder="Latitude"
              class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono text-[11px]"
            />
            <input
              :value="longitude"
              @input="gpsStatus = 'manual'; applyCoordinates(activeCoords.lat, $event.target.value, 10)"
              type="number"
              step="0.000001"
              placeholder="Longitude"
              class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono text-[11px]"
            />
          </div>

          <!-- Reverse-Geocoded Address Box -->
          <div class="flex items-start gap-2 px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900/80 border border-dashed border-slate-300 dark:border-slate-600 text-[11px] text-slate-600 dark:text-slate-300 leading-snug">
            <span class="shrink-0 text-xs leading-none mt-0.5">&#x1F3E0;</span>
            <span class="break-words">{{ displayAddress }}</span>
          </div>

          <!-- Editable Location Label -->
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
              Keterangan / Lokasi Bandara / Pelabuhan / Wilker:
            </label>
            <input
              :value="lokasiGeotag"
              @input="onLokasiInput"
              type="text"
              placeholder="Contoh: Klinik Pelabuhan Cirebon / Pos Terminal Bandara Husein Sastranegara"
              class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500"
            />
          </div>
        </div>

        <div class="flex items-center gap-1.5 text-[10.5px] text-slate-500 dark:text-slate-400">
          <ShieldCheck class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
          <span>Setiap foto yang diunggah akan otomatis tersemat stempel geotagging koordinat ini.</span>
        </div>
      </div>

      <!-- Box 2: Interactive Location Mini-Map -->
      <div class="rounded-xl border border-slate-300 dark:border-slate-600 overflow-hidden relative bg-slate-200 dark:bg-slate-800 min-h-[215px]">
        <div ref="mapContainerRef" class="w-full h-full min-h-[215px]" />
      </div>
    </div>

    <!-- Action Toolbar: Live Camera & Gallery Picker -->
    <div class="flex flex-wrap items-center gap-2.5">
      <button
        type="button"
        @click="openLiveCamera"
        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-sky-700 hover:from-sky-700 hover:to-sky-800 text-white text-xs font-bold shadow-sm transition cursor-pointer"
      >
        <Camera class="w-4 h-4" />
        <span>Ambil Foto via Kamera (Live)</span>
      </button>

      <button
        type="button"
        @click="galleryInputRef?.click()"
        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-600 text-xs font-bold transition cursor-pointer"
      >
        <ImagePlus class="w-4 h-4 text-slate-600 dark:text-slate-300" />
        <span>Pilih Berkas Foto (Galeri)</span>
      </button>

      <input
        ref="cameraFallbackInputRef"
        type="file"
        accept="image/*"
        capture="environment"
        class="hidden"
        @change="onFileInputChange"
      />
      <input
        ref="galleryInputRef"
        type="file"
        accept="image/jpeg,image/png,image/jpg,image/webp"
        multiple
        class="hidden"
        @change="onFileInputChange"
      />
    </div>

    <!-- Drag & Drop Upload Zone -->
    <div
      @click="galleryInputRef?.click()"
      @dragover.prevent="isDragOver = true"
      @dragleave.prevent="isDragOver = false"
      @drop.prevent="onDropFiles"
      class="rounded-2xl border-2 border-dashed px-4 py-6 text-center transition cursor-pointer"
      :class="
        isDragOver
          ? 'border-sky-500 bg-sky-50/80 dark:bg-sky-950/30'
          : 'border-slate-300 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-800/40 hover:border-sky-500 hover:bg-sky-50/40 dark:hover:bg-slate-800/70'
      "
    >
      <Upload class="w-8 h-8 mx-auto text-slate-400 mb-2" />
      <div class="font-bold text-slate-800 dark:text-slate-100 text-xs">
        Seret &amp; letakkan foto dokumentasi di sini
      </div>
      <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
        Mendukung format JPG, PNG, WEBP (Maksimal 12MB per berkas foto).
      </div>
    </div>

    <!-- Photo Preview Gallery Grid -->
    <div
      v-if="existingPhotos.length > 0 || newPhotos.length > 0"
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5"
    >
      <!-- Existing saved photos -->
      <div
        v-for="(photo, idx) in existingPhotos"
        :key="`exist-${idx}`"
        class="relative rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 overflow-hidden shadow-sm flex flex-col"
      >
        <button
          type="button"
          @click="emit('removeExistingPhoto', idx)"
          title="Hapus foto ini"
          class="absolute top-2 right-2 z-10 w-6 h-6 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center shadow cursor-pointer"
        >
          <X class="w-3.5 h-3.5" />
        </button>

        <div class="relative h-40 bg-slate-900 overflow-hidden">
          <img :src="photo.url" :alt="photo.original_name || 'Foto Lapangan'" class="w-full h-full object-cover" />
          <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/95 via-slate-950/75 to-transparent px-2.5 pt-4 pb-1.5 text-white font-mono text-[9.5px] leading-snug pointer-events-none">
            <div class="font-bold">BKK BANDUNG &bull; {{ serviceLabel.toUpperCase() }}</div>
            <div v-if="photo.latitude != null && photo.longitude != null" class="text-sky-300">
              Lat: {{ Number(photo.latitude).toFixed(6) }}, Lng: {{ Number(photo.longitude).toFixed(6) }}
            </div>
            <div v-else class="text-sky-300">
              Lat: {{ formattedLat }}, Lng: {{ formattedLng }}
            </div>
            <div class="text-[8.5px] text-slate-200 truncate">
              {{ displayAddress }}
            </div>
          </div>
        </div>

        <div class="px-3 py-2 flex items-center justify-between gap-2 text-[11px] bg-white dark:bg-slate-900">
          <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">
            {{ photo.original_name || `Foto ${idx + 1}` }}
          </span>
          <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-semibold shrink-0">
            Tersimpan
          </span>
        </div>
      </div>

      <!-- Newly added photos -->
      <div
        v-for="(item, idx) in newPhotos"
        :key="`new-${idx}`"
        class="relative rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-slate-900 overflow-hidden shadow-sm flex flex-col"
      >
        <button
          type="button"
          @click="emit('removeNewPhoto', idx)"
          title="Hapus foto ini"
          class="absolute top-2 right-2 z-10 w-6 h-6 rounded-full bg-rose-600/90 hover:bg-rose-700 text-white flex items-center justify-center shadow cursor-pointer"
        >
          <X class="w-3.5 h-3.5" />
        </button>

        <div class="relative h-40 bg-slate-900 overflow-hidden">
          <img :src="item.previewUrl" :alt="item.file?.name || 'Preview Foto'" class="w-full h-full object-cover" />
          <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/95 via-slate-950/75 to-transparent px-2.5 pt-4 pb-1.5 text-white font-mono text-[9.5px] leading-snug pointer-events-none">
            <div class="font-bold">BKK BANDUNG &bull; {{ serviceLabel.toUpperCase() }}</div>
            <div class="text-sky-300">
              Lat: {{ Number(item.latitude).toFixed(6) }}, Lng: {{ Number(item.longitude).toFixed(6) }} (&plusmn;{{ item.accuracy }}m)
            </div>
            <div class="text-slate-300">{{ item.timestamp }}</div>
            <div class="text-[8.5px] text-slate-200 truncate">{{ item.address }}</div>
          </div>
        </div>

        <div class="px-3 py-2 flex items-center justify-between gap-2 text-[11px] bg-white dark:bg-slate-900">
          <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">
            {{ item.file?.name || `Foto Baru ${idx + 1}` }}
          </span>
          <span class="px-1.5 py-0.5 rounded bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 text-[10px] font-bold shrink-0">
            Siap Unggah
          </span>
        </div>
      </div>
    </div>

    <!-- Empty Notice -->
    <div
      v-else
      class="text-center py-5 px-4 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/30 text-slate-400 dark:text-slate-500 text-xs"
    >
      Belum ada foto dokumentasi yang dilampirkan. Klik tombol <strong>Ambil Foto via Kamera (Live)</strong> atau <strong>Pilih Berkas Foto (Galeri)</strong> di atas untuk menambahkan bukti dokumentasi pelayanan.
    </div>

    <!-- WebRTC Live Camera Modal -->
    <ClinicalModal
      :open="liveCameraOpen"
      :title="`Kamera Live Geotagging • ${serviceLabel}`"
      maxWidth="max-w-xl"
      overlayClass="z-[70] bg-slate-950/90 backdrop-blur-sm"
      contentClass="z-[70] max-h-[95vh] overflow-y-auto"
      :closeOnOutside="false"
      @close="closeLiveCamera"
    >
      <div class="w-full rounded-2xl bg-slate-900 border border-slate-700 overflow-hidden shadow-2xl flex flex-col">
        <div class="px-4 py-3 flex items-center justify-between border-b border-slate-800 text-white">
          <div class="flex items-center gap-2 text-xs font-bold">
            <Camera class="w-4 h-4 text-sky-400" />
            <span>Kamera Live Geotagging &bull; {{ serviceLabel }}</span>
          </div>
          <button
            type="button"
            @click="closeLiveCamera"
            aria-label="Tutup kamera live"
            title="Tutup kamera"
            class="p-1 rounded-lg hover:bg-slate-800 text-slate-400 hover:text-white cursor-pointer"
          >
            <X class="w-4 h-4" />
          </button>
        </div>

        <div class="relative w-full h-80 sm:h-96 bg-black overflow-hidden">
          <video ref="cameraVideoRef" autoplay playsinline muted class="w-full h-full object-cover" />
          <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 via-black/45 to-transparent px-4 py-3 text-white font-mono text-[11px] leading-snug pointer-events-none">
            <div class="font-bold">BKK BANDUNG &bull; {{ serviceLabel.toUpperCase() }}</div>
            <div class="text-sky-300">Lat: {{ formattedLat }}, Lng: {{ formattedLng }} (&plusmn;{{ accuracy }}m)</div>
            <div class="text-slate-300">{{ liveClockText }}</div>
            <div class="text-[10px] text-slate-200 truncate">{{ displayAddress }}</div>
          </div>
        </div>

        <div class="px-5 py-4 bg-slate-900 flex items-center justify-between gap-3">
          <button
            type="button"
            @click="switchCameraFacing"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 text-xs font-semibold cursor-pointer"
          >
            <RefreshCw class="w-3.5 h-3.5" />
            <span>Putar Kamera</span>
          </button>

          <button
            type="button"
            @click="snapPhotoFromLiveCamera"
            title="Jepret Foto Sekarang"
            class="w-16 h-16 rounded-full bg-white hover:bg-sky-50 border-4 border-sky-500 shadow-lg flex items-center justify-center transition active:scale-95 cursor-pointer"
          >
            <span class="w-6 h-6 rounded-full bg-sky-600" />
          </button>

          <button
            type="button"
            @click="closeLiveCamera"
            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 text-xs font-semibold cursor-pointer"
          >
            Selesai
          </button>
        </div>
      </div>
    </ClinicalModal>
    <canvas ref="cameraCanvasRef" class="hidden" />
  </div>
</template>

<style>
.pelatuk-geotag-popup .maplibregl-popup-content {
  border-radius: 10px;
  padding: 10px 24px 10px 12px;
  box-shadow: 0 10px 25px rgba(15, 23, 42, 0.22);
  border: 1px solid #e2e8f0;
}

.pelatuk-geotag-popup .maplibregl-popup-close-button {
  font-size: 16px;
  color: #64748b;
  padding: 2px 6px;
}
</style>
