<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import SearchableSelect from '../../../Components/SearchableSelect.vue';
import { toast } from 'vue-sonner';
import {
  Building2,
  ChevronDown,
  ChevronUp,
  Save,
  ShieldAlert,
  Stethoscope,
  Syringe,
  User,
} from 'lucide-vue-next';

const props = defineProps({
  record: { type: Object, default: null },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  komorbidFlags: { type: Object, default: () => ({}) },
  statusVaksinOptions: { type: Array, default: () => ['LAIK VAKSIN', 'TUNDA VAKSIN', 'TIDAK LAIK VAKSIN', 'MENUNGGU VERIFIKASI'] },
  jenisVaksinSuggestions: { type: Array, default: () => [] },
  tujuanNegaraSuggestions: { type: Array, default: () => ['ARAB SAUDI', 'NON ARAB SAUDI'] },
  pemberianObatSuggestions: { type: Array, default: () => [] },
  initialWilker: { type: String, default: '' },
  isPublic: { type: Boolean, default: false },
  submitUrl: { type: String, default: '/kesehatan-orang/komorbid' },
  submitLabel: { type: String, default: 'Simpan Data Komorbid' },
  showCancel: { type: Boolean, default: true },
  scrollable: { type: Boolean, default: true },
  showManageMedicines: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'saved', 'manage-medicines']);

const todayStr = () => new Date().toISOString().slice(0, 10);

const formScrollRef = ref(null);
const showMedicalSection = ref(!props.isPublic);
const processing = ref(false);
const serverErrors = ref({});
const clientError = ref('');

const computeAgeFromDob = (dobStr, refDateStr) => {
  if (!dobStr) return null;
  const dob = new Date(`${dobStr}T00:00:00`);
  const ref = refDateStr ? new Date(`${refDateStr}T00:00:00`) : new Date();
  if (Number.isNaN(dob.getTime()) || Number.isNaN(ref.getTime()) || dob > ref) return null;

  let years = ref.getFullYear() - dob.getFullYear();
  let months = ref.getMonth() - dob.getMonth();
  if (ref.getDate() < dob.getDate()) months -= 1;
  if (months < 0) {
    years -= 1;
    months += 12;
  }

  if (years >= 1) return { umur: years, satuan: 'Tahun' };
  return { umur: Math.max(1, months), satuan: 'Bulan' };
};

const form = reactive({
  wilker: '',
  tanggal: todayStr(),
  nama: '',
  jenis_kelamin: 'L',
  tanggal_lahir: '',
  umur: '',
  satuan_umur: 'Tahun',
  jenis_vaksin: 'MENINGITIS, IPV',
  tujuan_negara: 'ARAB SAUDI',
  suhu_gt_37_5: false,
  asma: false,
  ht: false,
  dm: false,
  jantung: false,
  autoimun: false,
  ginjal: false,
  tb: false,
  riwayat_penyakit_lainnya: '',
  terapi_obat_dikonsumsi: '',
  sistol: '',
  diastol: '',
  heart_rate: '',
  rr: '',
  spo2: '',
  gds: '',
  pemeriksaan_lainnya: '',
  edukasi: !props.isPublic,
  pemberian_obat: '',
  keterangan_lainnya: '',
  rujukan: false,
  status_vaksin: props.isPublic ? 'MENUNGGU VERIFIKASI' : 'LAIK VAKSIN',
  dokter_penanggung_jawab: '',
  catatan_verifikasi: '',
});

const resetFromRecord = (rec) => {
  serverErrors.value = {};
  clientError.value = '';
  const defaultWilker =
    props.initialWilker ||
    rec?.wilker ||
    props.wilkerOptions?.[0]?.nama ||
    'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)';

  if (!rec) {
    form.wilker = defaultWilker;
    form.tanggal = todayStr();
    form.nama = '';
    form.jenis_kelamin = 'L';
    form.tanggal_lahir = '';
    form.umur = '';
    form.satuan_umur = 'Tahun';
    form.jenis_vaksin = 'MENINGITIS, IPV';
    form.tujuan_negara = 'ARAB SAUDI';
    form.suhu_gt_37_5 = false;
    form.asma = false;
    form.ht = false;
    form.dm = false;
    form.jantung = false;
    form.autoimun = false;
    form.ginjal = false;
    form.tb = false;
    form.riwayat_penyakit_lainnya = '';
    form.terapi_obat_dikonsumsi = '';
    form.sistol = '';
    form.diastol = '';
    form.heart_rate = '';
    form.rr = '';
    form.spo2 = '';
    form.gds = '';
    form.pemeriksaan_lainnya = '';
    form.edukasi = !props.isPublic;
    form.pemberian_obat = '';
    form.keterangan_lainnya = '';
    form.rujukan = false;
    form.status_vaksin = props.isPublic ? 'MENUNGGU VERIFIKASI' : 'LAIK VAKSIN';
    form.dokter_penanggung_jawab = '';
    form.catatan_verifikasi = '';
    return;
  }

  form.wilker = rec.wilker || defaultWilker;
  form.tanggal = rec.tanggal || todayStr();
  form.nama = rec.nama || '';
  form.jenis_kelamin = rec.jenis_kelamin || 'L';
  form.tanggal_lahir = rec.tanggal_lahir || '';
  form.umur = rec.umur ?? '';
  form.satuan_umur = rec.satuan_umur || 'Tahun';
  form.jenis_vaksin = rec.jenis_vaksin || '';
  form.tujuan_negara = rec.tujuan_negara || '';
  form.suhu_gt_37_5 = Boolean(rec.suhu_gt_37_5);
  form.asma = Boolean(rec.asma);
  form.ht = Boolean(rec.ht);
  form.dm = Boolean(rec.dm);
  form.jantung = Boolean(rec.jantung);
  form.autoimun = Boolean(rec.autoimun);
  form.ginjal = Boolean(rec.ginjal);
  form.tb = Boolean(rec.tb);
  form.riwayat_penyakit_lainnya = rec.riwayat_penyakit_lainnya || '';
  form.terapi_obat_dikonsumsi = rec.terapi_obat_dikonsumsi || '';
  form.sistol = rec.sistol ?? '';
  form.diastol = rec.diastol ?? '';
  form.heart_rate = rec.heart_rate ?? '';
  form.rr = rec.rr ?? '';
  form.spo2 = rec.spo2 ?? '';
  form.gds = rec.gds || '';
  form.pemeriksaan_lainnya = rec.pemeriksaan_lainnya || '';
  form.edukasi = Boolean(rec.edukasi);
  form.pemberian_obat = rec.pemberian_obat || '';
  form.keterangan_lainnya = rec.keterangan_lainnya || '';
  form.rujukan = Boolean(rec.rujukan);
  form.status_vaksin = rec.status_vaksin || 'LAIK VAKSIN';
  form.dokter_penanggung_jawab = rec.dokter_penanggung_jawab || '';
  form.catatan_verifikasi = rec.catatan_verifikasi || '';
};

watch(() => props.record, resetFromRecord, { immediate: true });

watch(
  () => [form.tanggal_lahir, form.tanggal],
  ([dob, refDate]) => {
    if (!dob) return;
    const calc = computeAgeFromDob(dob, refDate);
    if (calc) {
      form.umur = calc.umur;
      form.satuan_umur = calc.satuan;
    }
  }
);

const selectedVaccines = computed(() =>
  String(form.jenis_vaksin || '')
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean)
);

const toggleVaccine = (vaksin) => {
  const current = [...selectedVaccines.value];
  const idx = current.findIndex((item) => item.toUpperCase() === vaksin.toUpperCase());
  if (idx >= 0) {
    current.splice(idx, 1);
  } else {
    current.push(vaksin);
  }
  form.jenis_vaksin = current.join(', ');
};

const isVaccineSelected = (vaksin) =>
  selectedVaccines.value.some((item) => item.toUpperCase() === vaksin.toUpperCase());

const activeFlagCount = computed(() =>
  Object.keys(props.komorbidFlags || {}).filter((k) => Boolean(form[k])).length
);

const medicineSelectOptions = computed(() =>
  (props.pemberianObatSuggestions || []).map((item) =>
    typeof item === 'string'
      ? { nama: item, kategori: '' }
      : { nama: item?.nama || '', kategori: item?.kategori || '' }
  )
);

const scrollToTop = () => {
  if (formScrollRef.value) {
    formScrollRef.value.scrollTop = 0;
  }
};

defineExpose({ scrollToTop });

const submit = () => {
  clientError.value = '';
  serverErrors.value = {};

  if (!form.wilker || !form.tanggal || !String(form.nama || '').trim()) {
    clientError.value = 'Poliklinik/Wilker, Tanggal Pemeriksaan, dan Nama Lengkap wajib diisi.';
    scrollToTop();
    return;
  }

  processing.value = true;

  const payload = {
    wilker: form.wilker,
    tanggal: form.tanggal,
    nama: String(form.nama).trim(),
    jenis_kelamin: form.jenis_kelamin || null,
    tanggal_lahir: form.tanggal_lahir || null,
    umur: form.umur !== '' && form.umur !== null ? Number(form.umur) : null,
    satuan_umur: form.satuan_umur || 'Tahun',
    jenis_vaksin: form.jenis_vaksin || null,
    tujuan_negara: form.tujuan_negara || null,
    suhu_gt_37_5: Boolean(form.suhu_gt_37_5),
    asma: Boolean(form.asma),
    ht: Boolean(form.ht),
    dm: Boolean(form.dm),
    jantung: Boolean(form.jantung),
    autoimun: Boolean(form.autoimun),
    ginjal: Boolean(form.ginjal),
    tb: Boolean(form.tb),
    riwayat_penyakit_lainnya: form.riwayat_penyakit_lainnya || null,
    terapi_obat_dikonsumsi: form.terapi_obat_dikonsumsi || null,
    sistol: form.sistol !== '' && form.sistol !== null ? Number(form.sistol) : null,
    diastol: form.diastol !== '' && form.diastol !== null ? Number(form.diastol) : null,
    heart_rate: form.heart_rate !== '' && form.heart_rate !== null ? Number(form.heart_rate) : null,
    rr: form.rr !== '' && form.rr !== null ? Number(form.rr) : null,
    spo2: form.spo2 !== '' && form.spo2 !== null ? Number(form.spo2) : null,
    gds: form.gds || null,
    pemeriksaan_lainnya: form.pemeriksaan_lainnya || null,
    edukasi: Boolean(form.edukasi),
    pemberian_obat: form.pemberian_obat || null,
    keterangan_lainnya: form.keterangan_lainnya || null,
    rujukan: Boolean(form.rujukan),
    status_vaksin: form.status_vaksin || null,
    dokter_penanggung_jawab: form.dokter_penanggung_jawab || null,
    catatan_verifikasi: form.catatan_verifikasi || null,
  };

  const onSuccess = () => {
    processing.value = false;
    toast.success(props.record ? 'Data komorbid diperbarui.' : 'Data skrining komorbid berhasil dikirim.');
    emit('saved');
  };

  const onError = (err) => {
    processing.value = false;
    serverErrors.value = err || {};
    toast.error('Periksa kembali isian formulir.');
  };

  if (props.record?.id) {
    router.put(`/kesehatan-orang/komorbid/${props.record.id}`, payload, {
      preserveScroll: true,
      onSuccess,
      onError,
    });
  } else {
    router.post(props.submitUrl, payload, {
      preserveScroll: true,
      onSuccess,
      onError,
    });
  }
};
</script>

<template>
  <form class="flex flex-col" @submit.prevent="submit">
    <div
      ref="formScrollRef"
      class="p-4 sm:p-6 space-y-5"
      :class="scrollable ? 'max-h-[76vh] overflow-y-auto' : ''"
    >
      <div
        v-if="clientError"
        class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 px-4 py-3 text-xs text-rose-700 dark:text-rose-300 font-medium"
      >
        {{ clientError }}
      </div>

      <!-- SECTION 1: POLIKLINIK & IDENTITAS -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-[#0D1419] p-4 space-y-4">
        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#005851] dark:text-[#66D1C6]">
          <User class="w-4 h-4" />
          <span>I. Lokasi Poliklinik, Identitas &amp; Rencana Vaksinasi</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
          <div class="md:col-span-2">
            <label for="komorbid-wilker" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Poliklinik / Wilayah Kerja <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
              <Building2 class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <select
                id="komorbid-wilker"
                v-model="form.wilker"
                required
                class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              >
                <option v-for="w in wilkerOptions" :key="w.nama" :value="w.nama">
                  {{ w.nama }}
                </option>
              </select>
            </div>
            <p v-if="serverErrors.wilker" class="text-xs text-rose-500 mt-1">{{ serverErrors.wilker }}</p>
          </div>

          <div>
            <label for="komorbid-tanggal" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Tanggal Kunjungan <span class="text-rose-500">*</span>
            </label>
            <input
              id="komorbid-tanggal"
              v-model="form.tanggal"
              type="date"
              required
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
            <p v-if="serverErrors.tanggal" class="text-xs text-rose-500 mt-1">{{ serverErrors.tanggal }}</p>
          </div>

          <div class="md:col-span-2">
            <label for="komorbid-nama" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Nama Lengkap Peserta / Calon Jemaah <span class="text-rose-500">*</span>
            </label>
            <input
              id="komorbid-nama"
              v-model="form.nama"
              type="text"
              required
              placeholder="Contoh: BUDI SANTOSO"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none uppercase"
            />
            <p v-if="serverErrors.nama" class="text-xs text-rose-500 mt-1">{{ serverErrors.nama }}</p>
          </div>

          <div>
            <label for="komorbid-jk" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Jenis Kelamin
            </label>
            <select
              id="komorbid-jk"
              v-model="form.jenis_kelamin"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            >
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>

          <div>
            <label for="komorbid-dob" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Tanggal Lahir (Opsional)
            </label>
            <input
              id="komorbid-dob"
              v-model="form.tanggal_lahir"
              type="date"
              :max="todayStr()"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>

          <div class="grid grid-cols-2 gap-2">
            <div>
              <label for="komorbid-umur" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Umur
              </label>
              <input
                id="komorbid-umur"
                v-model="form.umur"
                type="number"
                step="0.5"
                min="0"
                max="150"
                placeholder="55"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
            <div>
              <label for="komorbid-satuan" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Satuan
              </label>
              <select
                id="komorbid-satuan"
                v-model="form.satuan_umur"
                class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              >
                <option value="Tahun">Tahun</option>
                <option value="Bulan">Bulan</option>
              </select>
            </div>
          </div>

          <div>
            <label for="komorbid-tujuan" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Tujuan Negara
            </label>
            <input
              id="komorbid-tujuan"
              v-model="form.tujuan_negara"
              type="text"
              list="komorbid-tujuan-list"
              placeholder="ARAB SAUDI / NON ARAB SAUDI"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none uppercase"
            />
            <datalist id="komorbid-tujuan-list">
              <option v-for="item in tujuanNegaraSuggestions" :key="item" :value="item" />
            </datalist>
          </div>
        </div>

        <div>
          <label for="komorbid-vaksin" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
            Jenis Vaksin yang Diajukan / Diberikan
          </label>
          <div class="flex flex-wrap gap-1.5 mb-2">
            <button
              v-for="v in jenisVaksinSuggestions"
              :key="v"
              type="button"
              class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer"
              :class="isVaccineSelected(v)
                ? 'bg-[#00A99D] text-white border-[#00A99D]'
                : 'bg-white dark:bg-[#111820] text-slate-600 dark:text-slate-300 border-slate-300 dark:border-slate-600 hover:border-[#00A99D]'"
              @click="toggleVaccine(v)"
            >
              <Syringe class="w-3 h-3 inline mr-1 -mt-0.5" />
              {{ v }}
            </button>
          </div>
          <input
            id="komorbid-vaksin"
            v-model="form.jenis_vaksin"
            type="text"
            placeholder="Contoh: MENINGITIS, IPV"
            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none uppercase"
          />
        </div>
      </div>

      <!-- SECTION 2: SKRINING SUHU & 8 KOMORBID -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#0D1419] p-4 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">
            <ShieldAlert class="w-4 h-4" />
            <span>II. Skrining Suhu &amp; Riwayat Komorbid</span>
          </div>
          <span
            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
            :class="activeFlagCount > 0
              ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800'
              : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'"
          >
            {{ activeFlagCount }} Indikator YA
          </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          <button
            v-for="(label, key) in komorbidFlags"
            :key="key"
            type="button"
            class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border text-left transition-all cursor-pointer"
            :class="form[key]
              ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-400 dark:border-rose-700 text-rose-800 dark:text-rose-200 shadow-xs'
              : 'bg-slate-50/70 dark:bg-[#111820] border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-slate-300'"
            @click="form[key] = !form[key]"
          >
            <span class="text-xs font-semibold leading-tight">{{ label }}</span>
            <span
              class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
              :class="form[key] ? 'bg-rose-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
            >
              {{ form[key] ? 'YA' : 'TIDAK' }}
            </span>
          </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
          <div>
            <label for="komorbid-riwayat-lain" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Riwayat Penyakit Lainnya (Opsional)
            </label>
            <textarea
              id="komorbid-riwayat-lain"
              v-model="form.riwayat_penyakit_lainnya"
              rows="2"
              placeholder="Contoh: Kolesterol, Asam Urat, Stroke, Riwayat Alergi Obat, Hamil..."
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>
          <div>
            <label for="komorbid-terapi-rutin" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Terapi / Obat yang Sedang Dikonsumsi (Opsional)
            </label>
            <textarea
              id="komorbid-terapi-rutin"
              v-model="form.terapi_obat_dikonsumsi"
              rows="2"
              placeholder="Contoh: Amlodipine 10mg, Candesartan 8mg, Metformin 500mg..."
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>
        </div>
      </div>

      <!-- SECTION 3: TTV, PENATALAKSANAAN & STATUS VAKSIN (COLLAPSIBLE ON PUBLIC) -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-[#0D1419] overflow-hidden">
        <div
          class="px-4 py-3 flex items-center justify-between gap-2 bg-slate-100/70 dark:bg-[#111820] border-b border-slate-200 dark:border-slate-700/80"
        >
          <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">
            <Stethoscope class="w-4 h-4" />
            <span>III. Pemeriksaan TTV, Penatalaksanaan &amp; Status Vaksin {{ isPublic ? '(Diisi Petugas/Dokter)' : '' }}</span>
          </div>
          <button
            v-if="isPublic"
            type="button"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-sky-300 dark:border-sky-700 bg-white dark:bg-[#0D1419] text-sky-700 dark:text-sky-300 cursor-pointer"
            @click="showMedicalSection = !showMedicalSection"
          >
            <span>{{ showMedicalSection ? 'Sembunyikan' : 'Isi Sekarang (Petugas)' }}</span>
            <ChevronUp v-if="showMedicalSection" class="w-3.5 h-3.5" />
            <ChevronDown v-else class="w-3.5 h-3.5" />
          </button>
        </div>

        <div v-if="showMedicalSection" class="p-4 space-y-4">
          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
            <div>
              <label for="komorbid-sistol" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Sistol (mmHg)
              </label>
              <input
                id="komorbid-sistol"
                v-model="form.sistol"
                type="number"
                min="40"
                max="350"
                placeholder="120"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
            <div>
              <label for="komorbid-diastol" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Diastol (mmHg)
              </label>
              <input
                id="komorbid-diastol"
                v-model="form.diastol"
                type="number"
                min="20"
                max="250"
                placeholder="80"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
            <div>
              <label for="komorbid-hr" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Heart Rate
              </label>
              <input
                id="komorbid-hr"
                v-model="form.heart_rate"
                type="number"
                min="20"
                max="250"
                placeholder="80"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
            <div>
              <label for="komorbid-rr" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                RR (x/mnt)
              </label>
              <input
                id="komorbid-rr"
                v-model="form.rr"
                type="number"
                min="5"
                max="80"
                placeholder="20"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
            <div>
              <label for="komorbid-spo2" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                SpO2 (%)
              </label>
              <input
                id="komorbid-spo2"
                v-model="form.spo2"
                type="number"
                min="40"
                max="100"
                placeholder="99"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
            <div>
              <label for="komorbid-gds" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                GDS (mg/dL)
              </label>
              <input
                id="komorbid-gds"
                v-model="form.gds"
                type="text"
                placeholder="140 / High"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
          </div>

          <div>
            <label for="komorbid-pemeriksaan-lain" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
              Pemeriksaan Lainnya (Tensi Ulang, Asam Urat, Kolesterol, dll)
            </label>
            <textarea
              id="komorbid-pemeriksaan-lain"
              v-model="form.pemeriksaan_lainnya"
              rows="2"
              placeholder="Contoh: TD ulang 15 menit 175/100 mmHg, Asam Urat 6.8 mg/dL..."
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-start">
            <div>
              <div class="flex items-center justify-between gap-2 mb-1">
                <span class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                  Pemberian Obat / Penatalaksanaan
                </span>
                <button
                  v-if="!isPublic && showManageMedicines"
                  type="button"
                  class="text-[11px] font-semibold text-[#005851] dark:text-[#66D1C6] hover:underline cursor-pointer"
                  @click="emit('manage-medicines')"
                >
                  Kelola Obat
                </button>
              </div>
              <SearchableSelect
                v-model="form.pemberian_obat"
                :options="medicineSelectOptions"
                valueKey="nama"
                labelKey="nama"
                subtitleKey="kategori"
                :searchKeys="['nama', 'kategori']"
                :allowCustom="true"
                :uppercaseValue="true"
                :dropUp="true"
                placeholder="Cari / pilih obat sering dipakai..."
              />
            </div>
            <div>
              <label for="komorbid-ket-lainnya" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Keterangan Lainnya (Obat / Penatalaksanaan)
              </label>
              <input
                id="komorbid-ket-lainnya"
                v-model="form.keterangan_lainnya"
                type="text"
                placeholder="Contoh: Istirahat 1 jam, kontrol hipertensi rutin..."
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3.5 items-end">
            <button
              type="button"
              class="flex items-center justify-between px-3 py-2.5 rounded-xl border cursor-pointer transition-colors"
              :class="form.edukasi
                ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-400 text-emerald-800 dark:text-emerald-200'
                : 'bg-white dark:bg-[#111820] border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300'"
              @click="form.edukasi = !form.edukasi"
            >
              <span class="text-xs font-semibold">Edukasi</span>
              <span class="text-[11px] font-bold">{{ form.edukasi ? 'TER EDUKASI' : 'TIDAK' }}</span>
            </button>

            <button
              type="button"
              class="flex items-center justify-between px-3 py-2.5 rounded-xl border cursor-pointer transition-colors"
              :class="form.rujukan
                ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-400 text-amber-800 dark:text-amber-200'
                : 'bg-white dark:bg-[#111820] border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300'"
              @click="form.rujukan = !form.rujukan"
            >
              <span class="text-xs font-semibold">Rujukan</span>
              <span class="text-[11px] font-bold">{{ form.rujukan ? 'DIRUJUK' : 'TIDAK DIRUJUK' }}</span>
            </button>

            <div>
              <label for="komorbid-status-vaksin" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Status Vaksin
              </label>
              <select
                id="komorbid-status-vaksin"
                v-model="form.status_vaksin"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm font-semibold text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              >
                <option v-for="st in statusVaksinOptions" :key="st" :value="st">{{ st }}</option>
              </select>
            </div>

            <div>
              <span class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Dokter Penanggung Jawab
              </span>
              <SearchableSelect
                v-if="(dokterOptions || []).length > 0"
                v-model="form.dokter_penanggung_jawab"
                :options="dokterOptions"
                valueKey="nama"
                labelKey="nama"
                subtitleKey="jabatan"
                :searchKeys="['nama', 'jabatan', 'nip']"
                :allowCustom="true"
                :dropUp="true"
                placeholder="Cari nama atau jabatan Dokter..."
              />
              <input
                v-else
                v-model="form.dokter_penanggung_jawab"
                type="text"
                placeholder="Nama Dokter..."
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
          </div>
        </div>

        <p v-else class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
          Jika Anda adalah calon peserta vaksinasi, langsung klik <strong>{{ submitLabel }}</strong> di bawah. Petugas Poliklinik BKK akan melengkapi hasil tensi, pemeriksaan medis &amp; kelayakan vaksinasi Anda.
        </p>
      </div>
    </div>

    <!-- FOOTER ACTIONS -->
    <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 dark:border-slate-700/80 bg-slate-50/90 dark:bg-[#111820] flex flex-wrap items-center justify-end gap-2.5">
      <button
        v-if="showCancel"
        type="button"
        class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
        @click="emit('cancel')"
      >
        Batal
      </button>
      <button
        type="submit"
        :disabled="processing"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#00A99D] hover:bg-[#008f84] disabled:opacity-60 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer"
      >
        <Save class="w-4 h-4" />
        <span>{{ processing ? 'Menyimpan...' : submitLabel }}</span>
      </button>
    </div>
  </form>
</template>
