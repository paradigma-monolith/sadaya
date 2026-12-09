<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import SearchableSelect from '../../../Components/SearchableSelect.vue';
import GeotagPhotoSection from './GeotagPhotoSection.vue';
import {
  IATA_ROUTE_OPTIONS,
  buildRouteString,
  parseRoutePair,
} from '../../../data/iataRoutes';
import { ICD10_OPTIONS } from '../../../data/icd10Options';
import { toast } from 'vue-sonner';
import {
  Activity,
  AlertTriangle,
  ClipboardList,
  ExternalLink,
  FileText,
  HeartPulse,
  Plus,
  Save,
  ShieldCheck,
  Stethoscope,
  Upload,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  config: { type: Object, required: true },
  riskFactorDefinitions: { type: Object, required: true },
  pemeriksaanFisikOptions: { type: Array, default: () => [] },
  jenisVaksinOptions: { type: Array, default: () => [] },
  wilkerOptions: { type: Array, default: () => [] },
  petugasOptions: { type: Object, default: () => ({ dokter: [], perawat: [] }) },
});

const emit = defineEmits(['close']);

const todayStr = () => new Date().toISOString().slice(0, 10);

const buildInitialRiskFactors = (source = {}) => {
  const result = {};
  for (const key of props.config?.fields?.risk_factors || []) {
    result[key] = Boolean(source?.[key]);
  }
  return result;
};

const computeAgeFromBirthDate = (birthDateStr, refDateStr) => {
  if (!birthDateStr) return '';
  const dob = new Date(`${birthDateStr}T00:00:00`);
  const ref = refDateStr ? new Date(`${refDateStr}T00:00:00`) : new Date();
  if (Number.isNaN(dob.getTime()) || Number.isNaN(ref.getTime()) || dob > ref) {
    return '';
  }

  let years = ref.getFullYear() - dob.getFullYear();
  let months = ref.getMonth() - dob.getMonth();
  let days = ref.getDate() - dob.getDate();

  if (days < 0) {
    months -= 1;
    const prevMonthLastDay = new Date(ref.getFullYear(), ref.getMonth(), 0).getDate();
    days += prevMonthLastDay;
  }
  if (months < 0) {
    years -= 1;
    months += 12;
  }

  if (years >= 1) return `${years} Tahun`;
  if (months >= 1) return `${months} Bulan`;
  return `${Math.max(0, days)} Hari`;
};

const form = reactive({
  wilker: '',
  tanggal: todayStr(),
  nama_kapal: '',
  nama: '',
  tanggal_lahir: '',
  usia: '',
  jenis_kelamin: 'Pria',
  alamat: '',
  jenis_pasien: '',
  penumpang_rute: '',
  maskapai: '',
  sinkarkes_url: '',
  td: '',
  nadi: '',
  rr: '',
  spo2: '',
  suhu: '',
  keluhan: '',
  diagnosis: '',
  icd_10: '',
  pemeriksaan_fisik: [],
  faktor_resiko: {},
  terapi: '',
  edukasi: false,
  vaksin_yf: false,
  vaksin_mm: false,
  jenis_vaksin: '',
  rujuk: '',
  sks: false,
  sklt: false,
  sktlt: false,
  siaos: false,
  ambulans: false,
  keterangan: '',
  dokter: '',
  perawat: '',
  latitude: '',
  longitude: '',
  lokasi_geotag: '',
});

const routePair = reactive({
  asal: '',
  tujuan: '',
});

const selectedPhysicalOption = ref('');
const formScrollRef = ref(null);
const existingPhotos = ref([]);
const newPhotos = ref([]);
const sinkarkesFile = ref(null);
const existingSinkarkesDoc = ref(null);
const removeSinkarkesDoc = ref(false);
const errors = reactive({});
const processing = reactive({ value: false });

const clearErrors = () => {
  for (const key of Object.keys(errors)) {
    delete errors[key];
  }
};

const revokeNewPreviews = () => {
  newPhotos.value.forEach((item) => {
    if (item?.previewUrl) URL.revokeObjectURL(item.previewUrl);
  });
  newPhotos.value = [];
};

onBeforeUnmount(revokeNewPreviews);

watch(
  () => [props.open, props.record, props.config?.key],
  async ([isOpen]) => {
    if (!isOpen) return;
    clearErrors();
    revokeNewPreviews();
    selectedPhysicalOption.value = '';
    sinkarkesFile.value = null;
    existingSinkarkesDoc.value = r?.sinkarkes_dokumen || null;
    removeSinkarkesDoc.value = false;

    const r = props.record;
    const defaultWilker =
      r?.wilker ||
      props.wilkerOptions?.[0]?.nama ||
      'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)';

    const parsedPair = parseRoutePair(r?.penumpang_rute || '');
    routePair.asal = parsedPair.asal;
    routePair.tujuan = parsedPair.tujuan;

    Object.assign(form, {
      wilker: defaultWilker,
      tanggal: r?.tanggal || todayStr(),
      nama_kapal: r?.nama_kapal || '',
      nama: r?.nama || '',
      tanggal_lahir: r?.tanggal_lahir || '',
      usia: r?.usia || '',
      jenis_kelamin: r?.jenis_kelamin || 'Pria',
      alamat: r?.alamat || '',
      jenis_pasien:
        r?.jenis_pasien || props.config?.fields?.jenis_pasien_options?.[0] || '',
      penumpang_rute: r?.penumpang_rute || '',
      maskapai: r?.maskapai || '',
      sinkarkes_url: r?.sinkarkes_url || '',
      td: r?.td || '',
      nadi: r?.nadi || '',
      rr: r?.rr || '',
      spo2: r?.spo2 || '',
      suhu: r?.suhu || '',
      keluhan: r?.keluhan || '',
      diagnosis: r?.diagnosis || '',
      icd_10: r?.icd_10 || '',
      pemeriksaan_fisik: Array.isArray(r?.pemeriksaan_fisik) ? [...r.pemeriksaan_fisik] : [],
      faktor_resiko: buildInitialRiskFactors(r?.faktor_resiko || {}),
      terapi: r?.terapi || '',
      edukasi: Boolean(r?.edukasi),
      vaksin_yf: Boolean(r?.vaksin_yf),
      vaksin_mm: Boolean(r?.vaksin_mm),
      jenis_vaksin: r?.jenis_vaksin || '',
      rujuk: r?.rujuk || '',
      sks: Boolean(r?.sks),
      sklt: Boolean(r?.sklt),
      sktlt: Boolean(r?.sktlt),
      siaos: Boolean(r?.siaos),
      ambulans: Boolean(r?.ambulans),
      keterangan: r?.keterangan || '',
      dokter: r?.dokter || '',
      perawat: r?.perawat || '',
      latitude: r?.latitude ?? '',
      longitude: r?.longitude ?? '',
      lokasi_geotag: r?.lokasi_geotag || '',
    });

    existingPhotos.value = Array.isArray(r?.foto_dokumentasi) ? [...r.foto_dokumentasi] : [];
    await nextTick();
    if (formScrollRef.value) {
      formScrollRef.value.scrollTop = 0;
    }
  },
  { immediate: true }
);

watch(
  () => [form.tanggal_lahir, form.tanggal],
  ([birthDate, refDate]) => {
    if (birthDate) {
      form.usia = computeAgeFromBirthDate(birthDate, refDate);
    }
  }
);

watch(
  () => [routePair.asal, routePair.tujuan],
  ([asal, tujuan]) => {
    form.penumpang_rute = buildRouteString(asal, tujuan);
  }
);

const computedAgeDisplay = computed(() => {
  if (form.tanggal_lahir) {
    return computeAgeFromBirthDate(form.tanggal_lahir, form.tanggal) || '-';
  }
  return form.usia || 'Pilih tanggal lahir';
});

const activeFields = computed(() => props.config?.fields || {});
const activePengendalian = computed(() => activeFields.value?.pengendalian || {});
const hasRiskFactors = computed(
  () => (activeFields.value?.risk_factors || []).length > 0
);

const jenisPasienDropdownOptions = computed(() => {
  const opts = [...(activeFields.value?.jenis_pasien_options || [])];
  if (form.jenis_pasien && !opts.includes(form.jenis_pasien)) {
    opts.push(form.jenis_pasien);
  }
  return opts;
});

const jenisVaksinDropdownOptions = computed(() =>
  (props.jenisVaksinOptions || []).map((name) => ({
    value: name,
    label: name,
  }))
);

const handleSinkarkesFileSelect = (e) => {
  const file = e.target?.files?.[0] || null;
  if (file) {
    if (file.size > 10 * 1024 * 1024) {
      toast.error('Ukuran Dokumen SINKARKES maksimal 10MB.');
      e.target.value = '';
      return;
    }
    sinkarkesFile.value = file;
    removeSinkarkesDoc.value = false;
  }
  if (e.target) {
    e.target.value = '';
  }
};

const clearSinkarkesSelection = () => {
  if (sinkarkesFile.value) {
    sinkarkesFile.value = null;
  } else {
    existingSinkarkesDoc.value = null;
    form.sinkarkes_url = '';
    removeSinkarkesDoc.value = true;
  }
};

const onIcd10Select = (opt) => {
  if (opt?.diagnosis) {
    form.diagnosis = opt.diagnosis;
  }
};

const addPhysicalFinding = (val = null) => {
  const item = String(val ?? selectedPhysicalOption.value ?? '').trim();
  if (!item) return;
  if (!form.pemeriksaan_fisik.includes(item)) {
    form.pemeriksaan_fisik.push(item);
  }
  selectedPhysicalOption.value = '';
};

const removePhysicalFinding = (idx) => {
  form.pemeriksaan_fisik.splice(idx, 1);
};

const selectedWilkerObj = computed(
  () =>
    (props.wilkerOptions || []).find((w) => w.nama === form.wilker) ||
    props.wilkerOptions?.[0] ||
    null
);

const addNewPhoto = (item) => {
  if (item) {
    newPhotos.value.push(item);
  }
};

const removeExistingPhoto = (idx) => {
  existingPhotos.value.splice(idx, 1);
};

const removeNewPhoto = (idx) => {
  const url = newPhotos.value[idx]?.previewUrl;
  if (url) URL.revokeObjectURL(url);
  newPhotos.value.splice(idx, 1);
};

const submit = () => {
  clearErrors();
  processing.value = true;

  const baseUrl = `/kesehatan-orang/${props.config.slug}`;
  const isEdit = Boolean(props.record?.id);
  const url = isEdit ? `${baseUrl}/${props.record.id}` : baseUrl;

  const fd = new FormData();
  if (isEdit) {
    fd.append('_method', 'PUT');
    fd.append(
      'retained_photos',
      JSON.stringify(existingPhotos.value.map((p) => p.path).filter(Boolean))
    );
  }

  const scalarFields = [
    'wilker',
    'tanggal',
    'nama_kapal',
    'nama',
    'tanggal_lahir',
    'usia',
    'jenis_kelamin',
    'alamat',
    'jenis_pasien',
    'penumpang_rute',
    'maskapai',
    'sinkarkes_url',
    'td',
    'nadi',
    'rr',
    'spo2',
    'suhu',
    'keluhan',
    'diagnosis',
    'icd_10',
    'terapi',
    'jenis_vaksin',
    'rujuk',
    'keterangan',
    'dokter',
    'perawat',
    'latitude',
    'longitude',
    'lokasi_geotag',
  ];

  for (const key of scalarFields) {
    const val = form[key];
    if (val !== null && val !== undefined && String(val) !== '') {
      fd.append(key, String(val));
    }
  }

  const boolFields = [
    'edukasi',
    'vaksin_yf',
    'vaksin_mm',
    'sks',
    'sklt',
    'sktlt',
    'siaos',
    'ambulans',
  ];
  for (const key of boolFields) {
    fd.append(key, form[key] ? '1' : '0');
  }

  fd.append('faktor_resiko', JSON.stringify(form.faktor_resiko || {}));
  fd.append('pemeriksaan_fisik', JSON.stringify(form.pemeriksaan_fisik || []));

  for (const item of newPhotos.value) {
    if (item?.file) {
      fd.append('foto_dokumentasi[]', item.file);
    }
  }

  if (sinkarkesFile.value) {
    fd.append('sinkarkes_dokumen', sinkarkesFile.value);
  } else if (removeSinkarkesDoc.value) {
    fd.append('remove_sinkarkes_dokumen', '1');
  }

  router.post(url, fd, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(
        isEdit
          ? `Data ${props.record.registration_no} berhasil diperbarui.`
          : `Data ${props.config.short_title} berhasil disimpan.`
      );
      emit('close');
    },
    onError: (err) => {
      Object.assign(errors, err);
      toast.error('Mohon periksa kembali isian formulir yang ditandai merah.');
    },
    onFinish: () => {
      processing.value = false;
    },
  });
};
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="record ? `Edit ${config.short_title}` : `Input ${config.short_title}`"
    maxWidth="max-w-4xl"
    :closeOnOutside="false"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
      <!-- Modal Header -->
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
            <HeartPulse class="w-5 h-5 text-[#99CC33]" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold truncate">
              {{ record ? `Perbarui Data ${config.short_title}` : `Tambah Data ${config.title}` }}
            </h2>
            <p class="text-[11px] text-teal-100/85 truncate">
              {{ record ? `No. Registrasi: ${record.registration_no}` : config.subtitle }}
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="emit('close')"
          class="p-1.5 rounded-lg hover:bg-white/15 text-teal-100 hover:text-white transition cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Form Body -->
      <form ref="formScrollRef" @submit.prevent="submit" class="p-5 space-y-5 max-h-[76vh] overflow-y-auto text-xs">
        <!-- Section 1: Wilker & Identitas -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3.5">
          <div class="flex items-center gap-2 text-xs font-bold text-[#005851] dark:text-[#4fd1c5] uppercase tracking-wider">
            <ClipboardList class="w-4 h-4" />
            <span>Identitas Pasien &amp; Unit Pelayanan</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Wilayah Kerja / Pos <span class="text-rose-500">*</span>
              </label>
              <select
                v-model="form.wilker"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D]/40 focus:border-[#005851]"
              >
                <option v-for="w in wilkerOptions" :key="w.kode" :value="w.nama">
                  {{ w.nama }}
                </option>
              </select>
              <p v-if="errors.wilker" class="text-[11px] text-rose-500 mt-1">{{ errors.wilker }}</p>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Tanggal Pelayanan <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.tanggal"
                type="date"
                required
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D]/40 focus:border-[#005851]"
              />
              <p v-if="errors.tanggal" class="text-[11px] text-rose-500 mt-1">{{ errors.tanggal }}</p>
            </div>

            <div v-if="activeFields.nama_kapal">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Nama Kapal
              </label>
              <input
                v-model="form.nama_kapal"
                type="text"
                placeholder="Contoh: MT. BITUMEN SHOURI"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D]/40 focus:border-[#005851]"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Nama Lengkap <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.nama"
                type="text"
                required
                placeholder="Nama pasien / ABK / pelaku perjalanan"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D]/40 focus:border-[#005851]"
              />
              <p v-if="errors.nama" class="text-[11px] text-rose-500 mt-1">{{ errors.nama }}</p>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Tanggal Lahir &amp; Usia Otomatis
              </label>
              <div class="flex items-center gap-2">
                <input
                  v-model="form.tanggal_lahir"
                  type="date"
                  :max="todayStr()"
                  class="flex-1 min-w-0 px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
                />
                <span
                  class="px-2.5 py-2 rounded-lg text-[11px] font-bold whitespace-nowrap border"
                  :class="
                    form.tanggal_lahir || form.usia
                      ? 'bg-[#E6F7F5] text-[#005851] border-[#99DFD6] dark:bg-[#00A99D]/20 dark:text-[#4fd1c5] dark:border-[#00A99D]/40'
                      : 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
                  "
                >
                  {{ computedAgeDisplay }}
                </span>
              </div>
              <p v-if="errors.tanggal_lahir" class="text-[11px] text-rose-500 mt-1">{{ errors.tanggal_lahir }}</p>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Kelamin</label>
              <select
                v-model="form.jenis_kelamin"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              >
                <option value="Pria">Pria</option>
                <option value="Wanita">Wanita</option>
              </select>
            </div>

            <div v-if="activeFields.jenis_pasien">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Jenis Pasien
              </label>
              <select
                v-model="form.jenis_pasien"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              >
                <option value="" v-if="jenisPasienDropdownOptions.length > 1">-- Pilih Kategori --</option>
                <option v-for="opt in jenisPasienDropdownOptions" :key="opt" :value="opt">
                  {{ opt }}
                </option>
              </select>
            </div>

            <div v-if="activeFields.penumpang_rute" class="sm:col-span-2 lg:col-span-2">
              <div class="flex items-center justify-between mb-1">
                <label class="font-semibold text-slate-700 dark:text-slate-200">
                  Penumpang Rute (Asal &rarr; Tujuan IATA)
                </label>
                <span
                  v-if="form.penumpang_rute"
                  class="px-2 py-0.5 rounded bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#4fd1c5] font-mono text-[10.5px] font-bold"
                >
                  Disimpan: {{ form.penumpang_rute }}
                </span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <SearchableSelect
                  v-model="routePair.asal"
                  :options="IATA_ROUTE_OPTIONS"
                  valueKey="code"
                  labelKey="label"
                  :searchKeys="['code', 'city', 'name', 'country', 'label']"
                  :uppercaseValue="true"
                  placeholder="Asal: cari kota / kode IATA (cth: BDO)..."
                />
                <SearchableSelect
                  v-model="routePair.tujuan"
                  :options="IATA_ROUTE_OPTIONS"
                  valueKey="code"
                  labelKey="label"
                  :searchKeys="['code', 'city', 'name', 'country', 'label']"
                  :uppercaseValue="true"
                  placeholder="Tujuan: cari kota / kode IATA (cth: CGK, SIN)..."
                />
              </div>
            </div>

            <div v-if="activeFields.maskapai">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Maskapai
              </label>
              <input
                v-model="form.maskapai"
                type="text"
                placeholder="Contoh: WINGS AIR / CITILINK / JET"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              />
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Alamat / Domisili</label>
              <input
                v-model="form.alamat"
                type="text"
                placeholder="Alamat lengkap pasien"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              />
            </div>

            <div v-if="activeFields.sinkarkes_url" class="sm:col-span-2 lg:col-span-3 space-y-2">
              <label class="block font-semibold text-slate-700 dark:text-slate-200">
                Upload Dokumen SINKARKES (Opsional)
              </label>

              <div class="flex flex-wrap items-center gap-2.5">
                <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-dashed border-[#00A99D]/60 bg-[#E6F7F5]/60 dark:bg-[#00A99D]/10 hover:bg-[#d3f2ee] dark:hover:bg-[#00A99D]/20 text-[#005851] dark:text-[#4fd1c5] text-xs font-semibold cursor-pointer transition">
                  <Upload class="w-4 h-4" />
                  <span>{{ sinkarkesFile ? 'Ganti File Dokumen' : existingSinkarkesDoc || form.sinkarkes_url ? 'Unggah Pengganti Dokumen' : 'Pilih Dokumen (PDF/JPG/PNG/WebP, Maks 10MB)' }}</span>
                  <input
                    type="file"
                    accept=".pdf,application/pdf,image/jpeg,image/png,image/jpg,image/webp"
                    class="hidden"
                    @change="handleSinkarkesFileSelect"
                  />
                </label>

                <div
                  v-if="sinkarkesFile"
                  class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-sky-700 dark:text-sky-300 text-[11px] font-semibold"
                >
                  <FileText class="w-3.5 h-3.5 shrink-0" />
                  <span class="max-w-[260px] truncate">{{ sinkarkesFile.name }}</span>
                  <button
                    type="button"
                    @click="clearSinkarkesSelection"
                    aria-label="Batalkan dokumen SINKARKES"
                    title="Batalkan dokumen"
                    class="text-rose-500 hover:text-rose-700 cursor-pointer"
                  >
                    <X class="w-3.5 h-3.5" />
                  </button>
                </div>

                <div
                  v-else-if="existingSinkarkesDoc || form.sinkarkes_url"
                  class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-[11px] font-semibold"
                >
                  <FileText class="w-3.5 h-3.5 shrink-0" />
                  <a
                    :href="existingSinkarkesDoc?.url || form.sinkarkes_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 hover:underline max-w-[260px] truncate"
                  >
                    <span class="truncate">{{ existingSinkarkesDoc?.original_name || 'Lihat Dokumen SINKARKES Tersimpan' }}</span>
                    <ExternalLink class="w-3 h-3 shrink-0" />
                  </a>
                  <button
                    type="button"
                    @click="clearSinkarkesSelection"
                    aria-label="Hapus dokumen SINKARKES"
                    title="Hapus dokumen"
                    class="text-rose-500 hover:text-rose-700 cursor-pointer"
                  >
                    <X class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
              <p v-if="errors.sinkarkes_dokumen" class="text-[11px] text-rose-500">{{ errors.sinkarkes_dokumen }}</p>
            </div>
          </div>
        </div>

        <!-- Section 2: Pemeriksaan Tanda Vital, Pemeriksaan Fisik & Keluhan/Diagnosis -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800/30 p-4 space-y-3.5">
          <div class="flex items-center gap-2 text-xs font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">
            <Activity class="w-4 h-4" />
            <span>Pemeriksaan Tanda Vital, Fisik, Keluhan &amp; Diagnosis</span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">TD (mmHg)</label>
              <input v-model="form.td" type="text" placeholder="120/80" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Nadi (x/mnt)</label>
              <input v-model="form.nadi" type="text" placeholder="80" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">RR (x/mnt)</label>
              <input v-model="form.rr" type="text" placeholder="20" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">SpO2 (%)</label>
              <input v-model="form.spo2" type="text" placeholder="98" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Suhu (°C)</label>
              <input v-model="form.suhu" type="text" placeholder="36.5" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
          </div>

          <!-- Pemeriksaan Fisik (khusus ABK) -->
          <div
            v-if="activeFields.pemeriksaan_fisik"
            class="rounded-lg border border-sky-200 dark:border-sky-800/60 bg-sky-50/50 dark:bg-sky-950/20 p-3 space-y-2"
          >
            <label class="block font-bold text-sky-800 dark:text-sky-300 text-[11px] uppercase tracking-wider">
              Pemeriksaan Fisik (Pilih Temuan Klinis)
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
              <select
                v-model="selectedPhysicalOption"
                @change="addPhysicalFinding()"
                class="flex-1 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              >
                <option value="">-- Pilih temuan pemeriksaan fisik --</option>
                <option
                  v-for="opt in pemeriksaanFisikOptions"
                  :key="opt"
                  :value="opt"
                >
                  {{ opt }}
                </option>
              </select>
              <button
                type="button"
                @click="addPhysicalFinding()"
                class="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold cursor-pointer"
              >
                <Plus class="w-3.5 h-3.5" />
                <span>Tambah</span>
              </button>
            </div>
            <div v-if="form.pemeriksaan_fisik.length > 0" class="flex flex-wrap gap-1.5 pt-1">
              <span
                v-for="(item, idx) in form.pemeriksaan_fisik"
                :key="item"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-900/50 dark:text-sky-200 font-semibold text-[11px]"
              >
                <span>{{ item }}</span>
                <button
                  type="button"
                  class="text-sky-700 dark:text-sky-300 hover:text-rose-600 cursor-pointer"
                  @click="removePhysicalFinding(idx)"
                >
                  <X class="w-3 h-3" />
                </button>
              </span>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Keluhan</label>
              <textarea
                v-model="form.keluhan"
                rows="2"
                placeholder="Keluhan utama atau T.A.K"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              ></textarea>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Kode ICD-10
              </label>
              <SearchableSelect
                v-model="form.icd_10"
                :options="ICD10_OPTIONS"
                remoteUrl="/kesehatan-orang/icd10-search"
                valueKey="code"
                labelKey="label"
                :searchKeys="['code', 'diagnosis', 'label']"
                :uppercaseValue="true"
                placeholder="Cari 10.400+ kode ICD-10 / diagnosis..."
                @select="onIcd10Select"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Diagnosis</label>
              <textarea
                v-model="form.diagnosis"
                rows="2"
                placeholder="Terisi otomatis saat ICD-10 dipilih (dapat disesuaikan)"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              ></textarea>
            </div>
          </div>
        </div>

        <!-- Section 3: Faktor Resiko -->
        <div
          v-if="hasRiskFactors"
          class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/20 p-4 space-y-3"
        >
          <div class="flex items-center gap-2 text-xs font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider">
            <AlertTriangle class="w-4 h-4" />
            <span>Faktor Resiko yang Ditemukan</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
            <label
              v-for="rfKey in activeFields.risk_factors"
              :key="rfKey"
              class="flex items-center gap-2 px-3 py-2 rounded-lg border border-amber-200/80 dark:border-amber-800/50 bg-white dark:bg-slate-900/80 cursor-pointer hover:border-amber-400 transition"
            >
              <input
                v-model="form.faktor_resiko[rfKey]"
                type="checkbox"
                class="rounded text-amber-600 focus:ring-amber-500"
              />
              <span class="text-[11px] font-medium text-slate-700 dark:text-slate-200">
                {{ riskFactorDefinitions[rfKey] || rfKey }}
              </span>
            </label>
          </div>
        </div>

        <!-- Section 4: Pengendalian Faktor Resiko -->
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/15 p-4 space-y-3.5">
          <div class="flex items-center gap-2 text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">
            <ShieldCheck class="w-4 h-4" />
            <span>Pengendalian Faktor Resiko</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div v-if="activePengendalian.terapi">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Terapi yang Diberikan</label>
              <textarea
                v-model="form.terapi"
                rows="2"
                placeholder="Nama obat / tindakan medis"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              ></textarea>
            </div>
            <div v-if="activePengendalian.rujuk">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Rujuk / Fasilitas Rujukan</label>
              <input
                v-model="form.rujuk"
                type="text"
                placeholder="Kosongkan jika tidak dirujuk, atau isi nama RS"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              />
            </div>
          </div>

          <div class="flex flex-wrap gap-2">
            <label v-if="activePengendalian.edukasi" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.edukasi" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">Edukasi / Penyuluhan</span>
            </label>
            <label v-if="activePengendalian.vaksin_yf" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.vaksin_yf" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">Vaksin Yellow Fever (YF)</span>
            </label>
            <label v-if="activePengendalian.vaksin_mm" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.vaksin_mm" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">Vaksin Meningitis (MM)</span>
            </label>
            <label v-if="activePengendalian.sklt" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.sklt" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">SKLT (Laik Terbang)</span>
            </label>
            <label v-if="activePengendalian.sktlt" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.sktlt" type="checkbox" class="rounded text-rose-600" />
              <span class="font-medium text-rose-700 dark:text-rose-300">SKTLT / Tolak Berangkat</span>
            </label>
            <label v-if="activePengendalian.siaos" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.siaos" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">SIAOS</span>
            </label>
            <label v-if="activePengendalian.ambulans" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.ambulans" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">Ambulans</span>
            </label>
          </div>

          <div v-if="activePengendalian.jenis_vaksin" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Jenis Vaksin yang Diberikan (Opsional)
              </label>
              <SearchableSelect
                v-model="form.jenis_vaksin"
                :options="jenisVaksinDropdownOptions"
                valueKey="value"
                labelKey="label"
                :searchKeys="['label']"
                :allowCustom="true"
                placeholder="Pilih atau cari jenis vaksin (cth: Yellow Fever, Meningitis)..."
              />
            </div>
          </div>

          <div v-if="activePengendalian.keterangan">
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Keterangan Tambahan</label>
            <input
              v-model="form.keterangan"
              type="text"
              placeholder="Catatan tindak lanjut / rawat jalan klinik / keterangan lain"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            />
          </div>
        </div>

        <!-- Section 5: Dokumentasi Foto Lapangan & Geotagging GPS (TANGKAP-style) -->
        <GeotagPhotoSection
          :latitude="form.latitude"
          :longitude="form.longitude"
          :lokasiGeotag="form.lokasi_geotag"
          :existingPhotos="existingPhotos"
          :newPhotos="newPhotos"
          :selectedWilker="selectedWilkerObj"
          :serviceLabel="config.short_title || 'PELATUK'"
          :patientName="form.nama"
          :isEditMode="Boolean(record?.id)"
          :modalOpen="open"
          @update:latitude="form.latitude = $event"
          @update:longitude="form.longitude = $event"
          @update:lokasiGeotag="form.lokasi_geotag = $event"
          @addPhoto="addNewPhoto"
          @removeNewPhoto="removeNewPhoto"
          @removeExistingPhoto="removeExistingPhoto"
        />

        <!-- Section 6: Petugas -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4">
          <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-3">
            <Stethoscope class="w-4 h-4 text-[#005851] dark:text-[#4fd1c5]" />
            <span>Petugas Pemeriksa</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Dokter</label>
              <SearchableSelect
                v-model="form.dokter"
                :options="petugasOptions?.dokter || []"
                valueKey="nama"
                labelKey="nama"
                subtitleKey="jabatan"
                :searchKeys="['nama', 'jabatan', 'nip']"
                :allowCustom="true"
                :dropUp="true"
                placeholder="Cari nama atau jabatan Dokter..."
              />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Perawat</label>
              <SearchableSelect
                v-model="form.perawat"
                :options="petugasOptions?.perawat || []"
                valueKey="nama"
                labelKey="nama"
                subtitleKey="jabatan"
                :searchKeys="['nama', 'jabatan', 'nip']"
                :allowCustom="true"
                :dropUp="true"
                placeholder="Cari nama atau jabatan Perawat..."
              />
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
          <button
            type="button"
            @click="emit('close')"
            class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="processing.value"
            class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-[#005851] hover:bg-[#004640] text-white font-semibold shadow-sm disabled:opacity-60 cursor-pointer"
          >
            <Save class="w-4 h-4" />
            <span>{{ processing.value ? 'Menyimpan...' : record ? 'Simpan Perubahan' : 'Simpan Data' }}</span>
          </button>
        </div>
      </form>
    </div>
  </ClinicalModal>
</template>
