<script setup>
import { computed, reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { toast } from 'vue-sonner';
import {
  Activity,
  AlertTriangle,
  ClipboardList,
  HeartPulse,
  Save,
  ShieldCheck,
  Stethoscope,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  config: { type: Object, required: true },
  riskFactorDefinitions: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const buildInitialRiskFactors = (source = {}) => {
  const result = {};
  for (const key of props.config?.fields?.risk_factors || []) {
    result[key] = Boolean(source?.[key]);
  }
  return result;
};

const todayStr = () => new Date().toISOString().slice(0, 10);

const form = reactive({
  wilker: '',
  tanggal: todayStr(),
  nama_kapal: '',
  nama: '',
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
  faktor_resiko: {},
  terapi: '',
  edukasi: false,
  vaksin_yf: false,
  vaksin_mm: false,
  rujuk: '',
  sks: false,
  sklt: false,
  sktlt: false,
  siaos: false,
  ambulans: false,
  keterangan: '',
  dokter: '',
  perawat: '',
});

const errors = reactive({});
const processing = reactive({ value: false });

const clearErrors = () => {
  for (const key of Object.keys(errors)) {
    delete errors[key];
  }
};

watch(
  () => [props.open, props.record, props.config?.key],
  ([isOpen]) => {
    if (!isOpen) return;
    clearErrors();
    const r = props.record;
    const defaultWilker =
      r?.wilker ||
      props.wilkerOptions?.[0]?.nama ||
      'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)';

    Object.assign(form, {
      wilker: defaultWilker,
      tanggal: r?.tanggal || todayStr(),
      nama_kapal: r?.nama_kapal || '',
      nama: r?.nama || '',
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
      faktor_resiko: buildInitialRiskFactors(r?.faktor_resiko || {}),
      terapi: r?.terapi || '',
      edukasi: Boolean(r?.edukasi),
      vaksin_yf: Boolean(r?.vaksin_yf),
      vaksin_mm: Boolean(r?.vaksin_mm),
      rujuk: r?.rujuk || '',
      sks: Boolean(r?.sks),
      sklt: Boolean(r?.sklt),
      sktlt: Boolean(r?.sktlt),
      siaos: Boolean(r?.siaos),
      ambulans: Boolean(r?.ambulans),
      keterangan: r?.keterangan || '',
      dokter: r?.dokter || '',
      perawat: r?.perawat || '',
    });
  },
  { immediate: true }
);

const activeFields = computed(() => props.config?.fields || {});
const activePengendalian = computed(() => activeFields.value?.pengendalian || {});
const hasRiskFactors = computed(
  () => (activeFields.value?.risk_factors || []).length > 0
);

const submit = () => {
  clearErrors();
  processing.value = true;

  const baseUrl = `/kesehatan-orang/${props.config.slug}`;
  const isEdit = Boolean(props.record?.id);
  const url = isEdit ? `${baseUrl}/${props.record.id}` : baseUrl;
  const method = isEdit ? 'put' : 'post';

  router[method](url, { ...form }, {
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
      <form @submit.prevent="submit" class="p-5 space-y-5 max-h-[75vh] overflow-y-auto text-xs">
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

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Usia</label>
                <input
                  v-model="form.usia"
                  type="text"
                  placeholder="cth: 35 Tahun"
                  class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
                />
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
            </div>

            <div v-if="activeFields.jenis_pasien">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Jenis Pasien
              </label>
              <select
                v-model="form.jenis_pasien"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              >
                <option value="">-- Pilih Kategori --</option>
                <option v-for="opt in activeFields.jenis_pasien_options" :key="opt" :value="opt">
                  {{ opt }}
                </option>
              </select>
            </div>

            <div v-if="activeFields.penumpang_rute">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Penumpang Rute
              </label>
              <input
                v-model="form.penumpang_rute"
                type="text"
                placeholder="Contoh: BDO-CGK / KJT-KSA"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              />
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

            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Alamat / Domisili</label>
              <input
                v-model="form.alamat"
                type="text"
                placeholder="Alamat lengkap pasien"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
              />
            </div>

            <div v-if="activeFields.sinkarkes_url" class="sm:col-span-2 lg:col-span-3">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Tautan Dokumen SINKARKES (Opsional)
              </label>
              <input
                v-model="form.sinkarkes_url"
                type="text"
                placeholder="https://sinkarkes.kemkes.go.id/sert_kekarantinaan_kesehatan/..."
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 font-mono"
              />
            </div>
          </div>
        </div>

        <!-- Section 2: Pemeriksaan Tanda Vital & Keluhan -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800/30 p-4 space-y-3.5">
          <div class="flex items-center gap-2 text-xs font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">
            <Activity class="w-4 h-4" />
            <span>Pemeriksaan Tanda Vital, Keluhan &amp; Diagnosis</span>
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
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Diagnosis</label>
              <textarea
                v-model="form.diagnosis"
                rows="2"
                placeholder="Diagnosis medis"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              ></textarea>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Kode ICD-10</label>
              <input
                v-model="form.icd_10"
                type="text"
                placeholder="Contoh: J06.9 / R51"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono"
              />
            </div>
          </div>
        </div>

        <!-- Section 3: Faktor Resiko (Dynamic from LIst menu) -->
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
            <label v-if="activePengendalian.sks" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer">
              <input v-model="form.sks" type="checkbox" class="rounded text-[#005851]" />
              <span class="font-medium">SKS</span>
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

        <!-- Section 5: Petugas -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4">
          <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider mb-3">
            <Stethoscope class="w-4 h-4 text-[#005851] dark:text-[#4fd1c5]" />
            <span>Petugas Pemeriksa</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Dokter</label>
              <input v-model="form.dokter" type="text" placeholder="Nama Dokter Pemeriksa" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Perawat</label>
              <input v-model="form.perawat" type="text" placeholder="Nama Perawat Pemeriksa" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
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
