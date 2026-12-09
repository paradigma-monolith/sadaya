<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import SearchableSelect from '../../../Components/SearchableSelect.vue';
import GeotagPhotoSection from './GeotagPhotoSection.vue';
import ScreeningQuestionTable from './ScreeningQuestionTable.vue';
import SignatureCanvasBox from '../../ShipSurveillance/components/SignatureCanvasBox.vue';
import { ICD10_OPTIONS } from '../../../data/icd10Options';
import { toast } from 'vue-sonner';
import {
  Activity,
  AlertTriangle,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  FileText,
  Pill,
  Plus,
  Save,
  ShieldAlert,
  Stethoscope,
  Trash2,
  UserCheck,
} from 'lucide-vue-next';

const props = defineProps({
  record: { type: Object, default: null },
  formSchema: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  initialWilker: { type: String, default: '' },
  isPublic: { type: Boolean, default: false },
  submitUrl: { type: String, default: '/kesehatan-orang/skrining-terintegrasi' },
  submitLabel: { type: String, default: 'Simpan Skrining' },
  showCancel: { type: Boolean, default: true },
  scrollable: { type: Boolean, default: true },
  active: { type: Boolean, default: true },
});

const emit = defineEmits(['cancel', 'saved']);

const todayStr = () => new Date().toISOString().slice(0, 10);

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
    days += new Date(ref.getFullYear(), ref.getMonth(), 0).getDate();
  }
  if (months < 0) {
    years -= 1;
    months += 12;
  }

  if (years >= 1) return `${years} Tahun`;
  if (months >= 1) return `${months} Bulan`;
  return `${Math.max(0, days)} Hari`;
};

const buildQuestionDefaults = (questions, existing = {}) => {
  const result = {};
  for (const q of questions || []) {
    const prev = existing?.[q.key];
    result[q.key] = {
      jawaban: prev?.jawaban || '',
      ket: prev?.ket || '',
      ...(q.has_smoking_detail
        ? {
            jenis_rokok: prev?.jenis_rokok || '',
            jangka_waktu: prev?.jangka_waktu || '',
            jumlah_per_hari: prev?.jumlah_per_hari || '',
          }
        : {}),
    };
  }
  return result;
};

const buildKeyedDefaults = (fields, existing = {}) => {
  const result = {};
  for (const f of fields || []) {
    result[f.key] = existing?.[f.key] ?? '';
  }
  return result;
};

const form = reactive({
  wilker: '',
  tempat: '',
  tanggal_periksa: todayStr(),
  no_ktp: '',
  nama_lengkap: '',
  tanggal_lahir: '',
  usia: '',
  jenis_kelamin: 'Laki-laki',
  pekerjaan: '',
  is_penjamah_makanan: false,
  pendidikan: '',
  alamat: '',
  status_pernikahan: '',
  no_telepon: '',
  riwayat_kesehatan_sekarang: '',
  riwayat_kesehatan_dahulu: '',
  riwayat_penyakit_keluarga: '',
  obat_rutin: '',
  penjamah_makanan: {},
  faktor_risiko_ptm: {},
  skrining_tb: {},
  skrining_hiv_utama: {},
  skrining_hiv_lanjutan: {},
  skrining_jiwa: {},
  faktor_resiko_hati: {},
  tekanan_darah: '',
  suhu: '',
  tinggi_badan: '',
  berat_badan: '',
  lingkar_perut: '',
  gula_darah: '',
  asam_urat: '',
  kolesterol: '',
  rapid_hiv: 'Non Reaktif',
  personal_hygiene: {},
  pemeriksaan_fisik_detail: {},
  icd_10: '',
  diagnosa_medis: '',
  kesimpulan: 'FIT',
  rujukan_status: 'TIDAK',
  rujukan_keterangan: '',
  resep_obat: ['', ''],
  dokter_pemeriksa: '',
  ttd_dokter: '',
  ttd_yang_diperiksa: '',
  latitude: '',
  longitude: '',
  lokasi_geotag: '',
});

const formScrollRef = ref(null);
const showMedicalSection = ref(!props.isPublic);
const existingPhotos = ref([]);
const newPhotos = ref([]);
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

const scrollToTop = () => {
  if (formScrollRef.value) {
    formScrollRef.value.scrollTop = 0;
  }
};

defineExpose({ scrollToTop });

watch(
  () => [props.active, props.record],
  async ([isActive]) => {
    if (!isActive) return;
    clearErrors();
    revokeNewPreviews();

    const r = props.record;
    const defaultWilker =
      r?.wilker ||
      props.initialWilker ||
      props.wilkerOptions?.[0]?.nama ||
      'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)';

    const hivRaw = r?.skrining_hiv || {};
    const hivUtamaRaw = hivRaw.utama || hivRaw;
    const hivLanjutanRaw = hivRaw.lanjutan || {};
    const resepArr = Array.isArray(r?.resep_obat) && r.resep_obat.length > 0 ? [...r.resep_obat] : ['', ''];
    if (resepArr.length === 1) resepArr.push('');

    Object.assign(form, {
      wilker: defaultWilker,
      tempat: r?.tempat || defaultWilker,
      tanggal_periksa: r?.tanggal_periksa || todayStr(),
      no_ktp: r?.no_ktp || '',
      nama_lengkap: r?.nama_lengkap || '',
      tanggal_lahir: r?.tanggal_lahir || '',
      usia: r?.usia || '',
      jenis_kelamin: r?.jenis_kelamin || 'Laki-laki',
      pekerjaan: r?.pekerjaan || '',
      is_penjamah_makanan: Boolean(r?.is_penjamah_makanan),
      pendidikan: r?.pendidikan || '',
      alamat: r?.alamat || '',
      status_pernikahan: r?.status_pernikahan || '',
      no_telepon: r?.no_telepon || '',
      riwayat_kesehatan_sekarang: r?.riwayat_kesehatan_sekarang || '',
      riwayat_kesehatan_dahulu: r?.riwayat_kesehatan_dahulu || '',
      riwayat_penyakit_keluarga: r?.riwayat_penyakit_keluarga || '',
      obat_rutin: r?.obat_rutin || '',
      penjamah_makanan: buildQuestionDefaults(props.formSchema.penjamah_makanan, r?.penjamah_makanan || {}),
      faktor_risiko_ptm: buildQuestionDefaults(props.formSchema.faktor_risiko_ptm, r?.faktor_risiko_ptm || {}),
      skrining_tb: buildQuestionDefaults(props.formSchema.skrining_tb, r?.skrining_tb || {}),
      skrining_hiv_utama: buildQuestionDefaults(props.formSchema.skrining_hiv_utama, hivUtamaRaw),
      skrining_hiv_lanjutan: buildQuestionDefaults(props.formSchema.skrining_hiv_lanjutan, hivLanjutanRaw),
      skrining_jiwa: buildQuestionDefaults(props.formSchema.skrining_jiwa, r?.skrining_jiwa || {}),
      faktor_resiko_hati: buildQuestionDefaults(props.formSchema.faktor_resiko_hati, r?.faktor_resiko_hati || {}),
      tekanan_darah: r?.tekanan_darah || '',
      suhu: r?.suhu || '',
      tinggi_badan: r?.tinggi_badan || '',
      berat_badan: r?.berat_badan || '',
      lingkar_perut: r?.lingkar_perut || '',
      gula_darah: r?.gula_darah || '',
      asam_urat: r?.asam_urat || '',
      kolesterol: r?.kolesterol || '',
      rapid_hiv: r?.rapid_hiv || (props.isPublic ? '' : 'Non Reaktif'),
      personal_hygiene: buildKeyedDefaults(props.formSchema.personal_hygiene, r?.personal_hygiene || {}),
      pemeriksaan_fisik_detail: buildKeyedDefaults(
        props.formSchema.pemeriksaan_fisik_detail,
        r?.pemeriksaan_fisik_detail || {}
      ),
      icd_10: r?.icd_10 || '',
      diagnosa_medis: r?.diagnosa_medis || '',
      kesimpulan: r?.kesimpulan ?? (props.isPublic ? '' : 'FIT'),
      rujukan_status: r?.rujukan_status || 'TIDAK',
      rujukan_keterangan: r?.rujukan_keterangan || '',
      resep_obat: resepArr,
      dokter_pemeriksa: r?.dokter_pemeriksa || '',
      ttd_dokter: r?.ttd_dokter || '',
      ttd_yang_diperiksa: r?.ttd_yang_diperiksa || '',
      latitude: r?.latitude ?? '',
      longitude: r?.longitude ?? '',
      lokasi_geotag: r?.lokasi_geotag || '',
    });

    existingPhotos.value = Array.isArray(r?.foto_dokumentasi) ? [...r.foto_dokumentasi] : [];
    await nextTick();
    scrollToTop();
  },
  { immediate: true }
);

watch(
  () => [form.tanggal_lahir, form.tanggal_periksa],
  ([dob, refDate]) => {
    if (dob) {
      form.usia = computeAgeFromBirthDate(dob, refDate);
    }
  }
);

const computedAgeDisplay = computed(() => {
  if (form.tanggal_lahir) {
    return computeAgeFromBirthDate(form.tanggal_lahir, form.tanggal_periksa) || '-';
  }
  return form.usia || 'Pilih tanggal lahir';
});

const computedImt = computed(() => {
  const tb = Number(form.tinggi_badan);
  const bb = Number(form.berat_badan);
  if (!Number.isFinite(tb) || !Number.isFinite(bb) || tb <= 40 || bb <= 5) return null;
  const heightM = tb / 100;
  const bmi = bb / (heightM * heightM);
  return bmi.toFixed(1);
});

const hivYaCount = computed(() =>
  (props.formSchema.skrining_hiv_utama || []).filter(
    (q) => form.skrining_hiv_utama?.[q.key]?.jawaban === 'Ya'
  ).length
);

const showHivFollowUp = computed(() => hivYaCount.value >= 3);

const selectedWilkerObj = computed(
  () =>
    (props.wilkerOptions || []).find((w) => w.nama === form.wilker) ||
    props.wilkerOptions?.[0] ||
    null
);

const onIcd10Select = (opt) => {
  if (opt?.diagnosis) {
    form.diagnosa_medis = opt.diagnosis;
  }
};

const fillNormalHygiene = () => {
  for (const f of props.formSchema.personal_hygiene || []) {
    form.personal_hygiene[f.key] = f.default_normal || 'Normal / Bersih';
  }
};

const fillNormalFisik = () => {
  for (const f of props.formSchema.pemeriksaan_fisik_detail || []) {
    form.pemeriksaan_fisik_detail[f.key] = f.default_normal || 'Dalam batas normal';
  }
};

const addResepRow = () => {
  form.resep_obat.push('');
};

const removeResepRow = (idx) => {
  if (form.resep_obat.length > 1) {
    form.resep_obat.splice(idx, 1);
  } else {
    form.resep_obat[0] = '';
  }
};

const addNewPhoto = (item) => {
  if (item) newPhotos.value.push(item);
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

  const isEdit = Boolean(props.record?.id);
  const url = isEdit
    ? `/kesehatan-orang/skrining-terintegrasi/${props.record.id}`
    : props.submitUrl;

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
    'tempat',
    'tanggal_periksa',
    'no_ktp',
    'nama_lengkap',
    'tanggal_lahir',
    'usia',
    'jenis_kelamin',
    'pekerjaan',
    'pendidikan',
    'alamat',
    'status_pernikahan',
    'no_telepon',
    'riwayat_kesehatan_sekarang',
    'riwayat_kesehatan_dahulu',
    'riwayat_penyakit_keluarga',
    'obat_rutin',
    'tekanan_darah',
    'suhu',
    'tinggi_badan',
    'berat_badan',
    'lingkar_perut',
    'gula_darah',
    'asam_urat',
    'kolesterol',
    'rapid_hiv',
    'icd_10',
    'diagnosa_medis',
    'kesimpulan',
    'rujukan_status',
    'rujukan_keterangan',
    'dokter_pemeriksa',
    'ttd_dokter',
    'ttd_yang_diperiksa',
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

  fd.append('is_penjamah_makanan', form.is_penjamah_makanan ? '1' : '0');
  fd.append('penjamah_makanan', JSON.stringify(form.penjamah_makanan || {}));
  fd.append('faktor_risiko_ptm', JSON.stringify(form.faktor_risiko_ptm || {}));
  fd.append('skrining_tb', JSON.stringify(form.skrining_tb || {}));
  fd.append(
    'skrining_hiv',
    JSON.stringify({
      utama: form.skrining_hiv_utama || {},
      lanjutan: showHivFollowUp.value ? form.skrining_hiv_lanjutan || {} : {},
    })
  );
  fd.append('skrining_jiwa', JSON.stringify(form.skrining_jiwa || {}));
  fd.append('faktor_resiko_hati', JSON.stringify(form.faktor_resiko_hati || {}));
  fd.append('personal_hygiene', JSON.stringify(form.personal_hygiene || {}));
  fd.append('pemeriksaan_fisik_detail', JSON.stringify(form.pemeriksaan_fisik_detail || {}));
  fd.append(
    'resep_obat',
    JSON.stringify((form.resep_obat || []).map((s) => String(s || '').trim()).filter(Boolean))
  );

  for (const item of newPhotos.value) {
    if (item?.file) {
      fd.append('foto_dokumentasi[]', item.file);
    }
  }

  router.post(url, fd, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(
        isEdit
          ? `Data ${props.record.registration_no} berhasil diperbarui.`
          : 'Data Skrining Terintegrasi berhasil disimpan.'
      );
      emit('saved');
    },
    onError: (err) => {
      Object.assign(errors, err);
      toast.error('Mohon periksa kembali isian formulir yang ditandai merah.');
      scrollToTop();
    },
    onFinish: () => {
      processing.value = false;
    },
  });
};
</script>

<template>
  <form @submit.prevent="submit" class="flex flex-col text-xs">
    <div
      ref="formScrollRef"
      class="p-4 sm:p-5 space-y-5"
      :class="scrollable ? 'max-h-[78vh] overflow-y-auto' : ''"
    >
      <!-- Lokasi & Tanggal -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
            Wilayah Kerja / Pos
          </label>
          <select
            v-model="form.wilker"
            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
          >
            <option v-for="w in wilkerOptions" :key="w.kode" :value="w.nama">
              {{ w.nama }}
            </option>
          </select>
        </div>

        <div>
          <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
            Tempat Pemeriksaan <span class="text-rose-500">*</span>
          </label>
          <input
            v-model="form.tempat"
            type="text"
            required
            placeholder="Contoh: Bandara Husein / Pelabuhan Patimban / Aula BKK"
            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
          />
          <p v-if="errors.tempat" class="text-[11px] text-rose-500 mt-1">{{ errors.tempat }}</p>
        </div>

        <div>
          <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
            Tanggal Periksa <span class="text-rose-500">*</span>
          </label>
          <input
            v-model="form.tanggal_periksa"
            type="date"
            required
            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
          />
          <p v-if="errors.tanggal_periksa" class="text-[11px] text-rose-500 mt-1">{{ errors.tanggal_periksa }}</p>
        </div>
      </div>

      <!-- I. DATA UMUM -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800/30 p-4 space-y-3.5">
        <div class="flex items-center gap-2 text-xs font-bold text-[#005851] dark:text-[#4fd1c5] uppercase tracking-wider">
          <UserCheck class="w-4 h-4" />
          <span>I. Data Umum</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
              1. No. KTP (NIK) <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.no_ktp"
              type="text"
              required
              maxlength="32"
              placeholder="16 digit NIK sesuai KTP"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono"
            />
            <p v-if="errors.no_ktp" class="text-[11px] text-rose-500 mt-1">{{ errors.no_ktp }}</p>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
              2. Nama Lengkap <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.nama_lengkap"
              type="text"
              required
              placeholder="Nama lengkap sesuai identitas"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            />
            <p v-if="errors.nama_lengkap" class="text-[11px] text-rose-500 mt-1">{{ errors.nama_lengkap }}</p>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">3. Tanggal Lahir &amp; Usia</label>
            <div class="flex items-center gap-2">
              <input
                v-model="form.tanggal_lahir"
                type="date"
                :max="todayStr()"
                class="flex-1 min-w-0 px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              />
              <span class="px-2.5 py-2 rounded-lg text-[11px] font-bold whitespace-nowrap border bg-[#E6F7F5] text-[#005851] border-[#99DFD6] dark:bg-[#00A99D]/20 dark:text-[#4fd1c5] dark:border-[#00A99D]/40">
                {{ computedAgeDisplay }}
              </span>
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">4. Jenis Kelamin</label>
            <select
              v-model="form.jenis_kelamin"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            >
              <option value="Laki-laki">Laki-laki</option>
              <option value="Perempuan">Perempuan</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">5. Pekerjaan (sebutkan detail)</label>
            <input
              v-model="form.pekerjaan"
              type="text"
              placeholder="Contoh: Koki / Karyawan Katering / ABK / Petugas Port"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            />
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">6. Pendidikan</label>
            <select
              v-model="form.pendidikan"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            >
              <option value="">-- Pilih Pendidikan --</option>
              <option value="SD">SD / Sederajat</option>
              <option value="SMP">SMP / Sederajat</option>
              <option value="SMA/SMK">SMA / SMK / Sederajat</option>
              <option value="Diploma (D1-D3)">Diploma (D1-D3)</option>
              <option value="Sarjana (D4/S1)">Sarjana (D4/S1)</option>
              <option value="Pascasarjana (S2/S3)">Pascasarjana (S2/S3)</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">8. Status Pernikahan</label>
            <select
              v-model="form.status_pernikahan"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            >
              <option value="">-- Pilih Status --</option>
              <option value="Belum Kawin">Belum Kawin</option>
              <option value="Kawin">Kawin</option>
              <option value="Cerai Hidup">Cerai Hidup</option>
              <option value="Cerai Mati">Cerai Mati</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">9. No Telepon</label>
            <input
              v-model="form.no_telepon"
              type="text"
              placeholder="08xxxxxxxxxx"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono"
            />
          </div>

          <div class="sm:col-span-2 lg:col-span-3">
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">7. Alamat (tempat tinggal saat ini)</label>
            <input
              v-model="form.alamat"
              type="text"
              placeholder="Alamat tempat tinggal saat ini"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            />
          </div>
        </div>
      </div>

      <!-- II. ANAMNESA DAN PEMERIKSAAN -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3">
        <div class="flex items-center gap-2 text-xs font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">
          <FileText class="w-4 h-4" />
          <span>II. Anamnesa dan Pemeriksaan</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">1. Riwayat Kesehatan Sekarang</label>
            <input v-model="form.riwayat_kesehatan_sekarang" type="text" placeholder="Keluhan atau kondisi kesehatan saat ini" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
          </div>
          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">2. Riwayat Kesehatan Dahulu</label>
            <input v-model="form.riwayat_kesehatan_dahulu" type="text" placeholder="Riwayat penyakit terdahulu / operasi" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
          </div>
          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">3. Riwayat Penyakit Keluarga</label>
            <input v-model="form.riwayat_penyakit_keluarga" type="text" placeholder="Riwayat hipertensi / DM / jantung / TB di keluarga" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
          </div>
          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">4. Obat-obatan yang Rutin Diminum</label>
            <input v-model="form.obat_rutin" type="text" placeholder="Nama obat rutin atau Tidak Ada" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
          </div>
        </div>
      </div>

      <!-- A. PENJAMAH MAKANAN -->
      <div class="space-y-2.5">
        <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 cursor-pointer">
          <div>
            <div class="font-bold text-slate-800 dark:text-slate-100">
              A. Peserta adalah Penjamah Makanan
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400">
              Tidak perlu dicentang bila bukan penjamah makanan (10 pertanyaan higiene sanitasi penjamah).
            </div>
          </div>
          <input
            v-model="form.is_penjamah_makanan"
            type="checkbox"
            class="w-5 h-5 rounded text-[#005851] cursor-pointer"
          />
        </label>

        <ScreeningQuestionTable
          v-if="form.is_penjamah_makanan"
          sectionCode="A"
          title="Penjamah Makanan"
          note="Khusus penjamah makanan"
          :questions="formSchema.penjamah_makanan"
          v-model="form.penjamah_makanan"
        />
      </div>

      <!-- B. FAKTOR RISIKO PTM -->
      <ScreeningQuestionTable
        sectionCode="B"
        title="Faktor Risiko PTM"
        note="wajib diisi"
        :questions="formSchema.faktor_risiko_ptm"
        v-model="form.faktor_risiko_ptm"
        accentClass="bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300"
      />

      <!-- C. SKRINING TB -->
      <ScreeningQuestionTable
        sectionCode="C"
        title="Skrining TB"
        note="wajib diisi"
        :questions="formSchema.skrining_tb"
        v-model="form.skrining_tb"
        accentClass="bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300"
      />

      <!-- D. SKRINING HIV-AIDS (dengan kondisi otomatis >= 3 Ya) -->
      <div class="space-y-3">
        <ScreeningQuestionTable
          sectionCode="D"
          title="Skrining HIV-AIDS"
          note="wajib diisi"
          :questions="formSchema.skrining_hiv_utama"
          v-model="form.skrining_hiv_utama"
          accentClass="bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300"
        />

        <div
          v-if="showHivFollowUp"
          class="rounded-xl border-2 border-rose-300 dark:border-rose-700 bg-rose-50/40 dark:bg-rose-950/20 p-3 space-y-2.5"
        >
          <div class="flex items-center gap-2 text-rose-700 dark:text-rose-300 font-bold text-xs">
            <ShieldAlert class="w-4 h-4 shrink-0" />
            <span>Jawaban "Ya" pada Bagian D berjumlah {{ hivYaCount }} (&ge; 3) — Lanjutkan Pertanyaan Gejala Lanjutan HIV-AIDS:</span>
          </div>
          <ScreeningQuestionTable
            sectionCode="D2"
            title="Pertanyaan Lanjutan HIV-AIDS"
            note='Wajib karena jawaban "Ya" >= 3'
            :questions="formSchema.skrining_hiv_lanjutan"
            v-model="form.skrining_hiv_lanjutan"
            accentClass="bg-rose-600 text-white"
          />
        </div>
        <div
          v-else
          class="px-3.5 py-2 rounded-lg border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/30 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-2"
        >
          <AlertTriangle class="w-3.5 h-3.5 text-slate-400 shrink-0" />
          <span>Pertanyaan lanjutan HIV-AIDS (6 item) akan terbuka otomatis apabila jawaban &ldquo;Ya&rdquo; pada Bagian D &ge; 3 (saat ini: {{ hivYaCount }} Ya).</span>
        </div>
      </div>

      <!-- E. SKRINING KESEHATAN JIWA DEWASA -->
      <ScreeningQuestionTable
        sectionCode="E"
        title="Skrining Kesehatan Jiwa Dewasa"
        note="4 pertanyaan SRQ"
        :questions="formSchema.skrining_jiwa"
        v-model="form.skrining_jiwa"
        accentClass="bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300"
      />

      <!-- F. FAKTOR RESIKO HATI -->
      <ScreeningQuestionTable
        sectionCode="F"
        title="Faktor Resiko Hati"
        note="Hepatitis B/C &amp; dislipidemia"
        :questions="formSchema.faktor_resiko_hati"
        v-model="form.faktor_resiko_hati"
        accentClass="bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300"
      />

      <!-- Geotagging & Foto Lapangan -->
      <GeotagPhotoSection
        :latitude="form.latitude"
        :longitude="form.longitude"
        :lokasiGeotag="form.lokasi_geotag"
        :existingPhotos="existingPhotos"
        :newPhotos="newPhotos"
        :selectedWilker="selectedWilkerObj"
        serviceLabel="SKRINING TERINTEGRASI"
        :patientName="form.nama_lengkap"
        :isEditMode="Boolean(record?.id)"
        :modalOpen="active"
        @update:latitude="form.latitude = $event"
        @update:longitude="form.longitude = $event"
        @update:lokasiGeotag="form.lokasi_geotag = $event"
        @addPhoto="addNewPhoto"
        @removeNewPhoto="removeNewPhoto"
        @removeExistingPhoto="removeExistingPhoto"
      />

      <!-- Tanda Tangan Yang Diperiksa -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3">
        <SignatureCanvasBox
          v-model="form.ttd_yang_diperiksa"
          label="Tanda Tangan Peserta / Yang Diperiksa"
          :subtitle="form.nama_lengkap || 'Nama Peserta'"
        />
      </div>

      <!-- BAGIAN KHUSUS PETUGAS / PEMERIKSA MEDIS (Bisa dilipat pada Form Publik) -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800/30 overflow-hidden">
        <button
          v-if="isPublic"
          type="button"
          class="w-full px-4 py-3 flex items-center justify-between gap-2 bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 text-left cursor-pointer"
          @click="showMedicalSection = !showMedicalSection"
        >
          <div>
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">
              <Stethoscope class="w-4 h-4" />
              <span>G. Pemeriksaan Fisik, Diagnosa Medis &amp; Dokter (Khusus Petugas BKK)</span>
            </div>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">
              Opsional bagi peserta mandiri — petugas Poliklinik/Wilker dapat mengisi langsung di bagian ini atau melengkapinya kemudian.
            </span>
          </div>
          <component :is="showMedicalSection ? ChevronUp : ChevronDown" class="w-4 h-4 text-slate-500 shrink-0" />
        </button>

        <div v-if="showMedicalSection" class="p-4 space-y-4">
          <!-- G. PEMERIKSAAN FISIK -->
          <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2 text-xs font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">
                <Activity class="w-4 h-4" />
                <span>G. Pemeriksaan Fisik &amp; Lab Sederhana</span>
              </div>
              <span
                v-if="computedImt"
                class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200 font-mono text-[11px] font-bold"
              >
                IMT: {{ computedImt }} kg/m&sup2;
              </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">1. Tekanan Darah (mmHg)</label>
                <input v-model="form.tekanan_darah" type="text" placeholder="120/80" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">2. Suhu (&deg;C)</label>
                <input v-model="form.suhu" type="text" placeholder="36.5" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">3. Tinggi Badan (Cm)</label>
                <input v-model="form.tinggi_badan" type="text" placeholder="170" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">4. Berat Badan (Kg)</label>
                <input v-model="form.berat_badan" type="text" placeholder="65" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">5. Lingkar Perut (Cm)</label>
                <input v-model="form.lingkar_perut" type="text" placeholder="82" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">6. Gula Darah (mg/dl)</label>
                <input v-model="form.gula_darah" type="text" placeholder="98" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">7. Asam Urat (mg/dl)</label>
                <input v-model="form.asam_urat" type="text" placeholder="5.2" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">8. Kolesterol (mg/dl)</label>
                <input v-model="form.kolesterol" type="text" placeholder="180" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
              </div>
              <div class="col-span-2 sm:col-span-1 lg:col-span-2">
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">9. Rapid HIV</label>
                <select
                  v-model="form.rapid_hiv"
                  class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold"
                >
                  <option value="">-- Belum Diperiksa --</option>
                  <option value="Non Reaktif">Non Reaktif</option>
                  <option value="Reaktif">Reaktif</option>
                </select>
              </div>
            </div>

            <!-- 10. Personal Hygiene & 11. Pemeriksaan Fisik Organ -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-200 dark:border-slate-700">
              <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="font-bold text-slate-800 dark:text-slate-100">10. Personal Hygiene</span>
                  <button
                    type="button"
                    @click="fillNormalHygiene"
                    class="px-2.5 py-1 rounded-md border border-[#00A99D]/40 bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] text-[10.5px] font-semibold hover:bg-[#d1f2ee] cursor-pointer"
                  >
                    Isi Kondisi Bersih/Normal
                  </button>
                </div>
                <div v-for="field in formSchema.personal_hygiene" :key="field.key">
                  <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-0.5">{{ field.label }}</label>
                  <input
                    v-model="form.personal_hygiene[field.key]"
                    type="text"
                    :placeholder="field.default_normal"
                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
                  />
                </div>
              </div>

              <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="font-bold text-slate-800 dark:text-slate-100">11. Pemeriksaan Fisik Organ</span>
                  <button
                    type="button"
                    @click="fillNormalFisik"
                    class="px-2.5 py-1 rounded-md border border-[#00A99D]/40 bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] text-[10.5px] font-semibold hover:bg-[#d1f2ee] cursor-pointer"
                  >
                    Isi Dalam Batas Normal
                  </button>
                </div>
                <div v-for="field in formSchema.pemeriksaan_fisik_detail" :key="field.key">
                  <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-0.5">{{ field.label }}</label>
                  <input
                    v-model="form.pemeriksaan_fisik_detail[field.key]"
                    type="text"
                    :placeholder="field.default_normal"
                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- DIAGNOSA, KESIMPULAN, RUJUKAN & RESEP OBAT -->
          <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3.5">
            <div class="flex items-center gap-2 text-xs font-bold text-[#005851] dark:text-[#4fd1c5] uppercase tracking-wider">
              <CheckCircle2 class="w-4 h-4" />
              <span>Diagnosa Medis (ICD-10), Kesimpulan, Rujukan &amp; Resep Obat</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                  Kode ICD-10 (Cari Kode / Nama Penyakit)
                </label>
                <SearchableSelect
                  v-model="form.icd_10"
                  :options="ICD10_OPTIONS"
                  :remoteUrl="isPublic ? '' : '/kesehatan-orang/icd10-search'"
                  valueKey="code"
                  labelKey="label"
                  :searchKeys="['code', 'diagnosis', 'label']"
                  :uppercaseValue="true"
                  placeholder="Ketik kode ICD-10 / nama penyakit (cth: Z00.0, E11.9)..."
                  @select="onIcd10Select"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Diagnosa Medis</label>
                <input
                  v-model="form.diagnosa_medis"
                  type="text"
                  placeholder="Terisi otomatis saat ICD-10 dipilih atau ketik manual"
                  class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Kesimpulan Akhir</label>
                <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Kesimpulan Akhir">
                  <button
                    v-for="opt in formSchema.kesimpulan_options"
                    :key="opt"
                    type="button"
                    role="radio"
                    :aria-checked="form.kesimpulan === opt"
                    @click="form.kesimpulan = form.kesimpulan === opt && isPublic ? '' : opt"
                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg border font-bold cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[#00A99D]"
                    :class="
                      form.kesimpulan === opt
                        ? opt === 'FIT'
                          ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                          : opt === 'FIT WITH NOTE'
                            ? 'bg-amber-500 text-white border-amber-500 shadow-xs'
                            : 'bg-rose-600 text-white border-rose-600 shadow-xs'
                        : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-800'
                    "
                  >
                    <span>{{ opt }}</span>
                  </button>
                </div>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Rujukan</label>
                <div class="flex flex-wrap items-center gap-2">
                  <select
                    v-model="form.rujukan_status"
                    class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-semibold"
                  >
                    <option value="TIDAK">TIDAK</option>
                    <option value="YA">YA</option>
                  </select>
                  <input
                    v-if="form.rujukan_status === 'YA'"
                    v-model="form.rujukan_keterangan"
                    type="text"
                    placeholder="Sebutkan FKTP / RS tujuan rujukan..."
                    class="flex-1 min-w-0 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
                  />
                </div>
              </div>
            </div>

            <!-- Resep Obat -->
            <div class="space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                  <Pill class="w-3.5 h-3.5 text-[#005851]" />
                  <span>Resep Obat</span>
                </span>
                <button
                  type="button"
                  @click="addResepRow"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-[11px] font-semibold cursor-pointer"
                >
                  <Plus class="w-3 h-3" />
                  <span>Tambah Baris Obat</span>
                </button>
              </div>
              <div class="space-y-1.5">
                <div
                  v-for="(item, idx) in form.resep_obat"
                  :key="idx"
                  class="flex items-center gap-2"
                >
                  <span class="w-6 text-right font-mono font-bold text-slate-500">{{ idx + 1 }}.</span>
                  <input
                    v-model="form.resep_obat[idx]"
                    type="text"
                    :placeholder="`Nama obat, dosis, aturan pakai baris ke-${idx + 1}`"
                    class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
                  />
                  <button
                    type="button"
                    @click="removeResepRow(idx)"
                    aria-label="Hapus baris resep"
                    title="Hapus baris resep"
                    class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Petugas & Tanda Tangan Dokter -->
          <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider">
              <Stethoscope class="w-4 h-4 text-[#005851] dark:text-[#4fd1c5]" />
              <span>Dokter Pemeriksa &amp; Tanda Tangan Dokter</span>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Dokter Pemeriksa</label>
              <SearchableSelect
                v-model="form.dokter_pemeriksa"
                :options="dokterOptions"
                valueKey="nama"
                labelKey="nama"
                subtitleKey="jabatan"
                :searchKeys="['nama', 'jabatan', 'nip']"
                :allowCustom="true"
                :dropUp="true"
                placeholder="Cari nama atau jabatan Dokter Pemeriksa..."
              />
            </div>

            <SignatureCanvasBox
              v-model="form.ttd_dokter"
              label="Tanda Tangan Dokter Pemeriksa"
              :subtitle="form.dokter_pemeriksa || 'Dokter Pemeriksa'"
            />
          </div>
        </div>

        <p v-else class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
          Peserta mandiri cukup mengisi identitas, anamnesa, kuesioner, foto/lokasi (opsional), dan tanda tangan peserta lalu klik <strong>{{ submitLabel }}</strong>. Bagian pemeriksaan fisik &amp; dokter akan dilengkapi petugas BKK.
        </p>
      </div>
    </div>

    <!-- Actions Footer -->
    <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-900 flex items-center justify-end gap-2">
      <button
        v-if="showCancel"
        type="button"
        @click="emit('cancel')"
        class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
      >
        Batal
      </button>
      <button
        type="submit"
        :disabled="processing.value"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#005851] hover:bg-[#004640] text-white font-semibold shadow-sm disabled:opacity-60 cursor-pointer"
      >
        <Save class="w-4 h-4" />
        <span>{{ processing.value ? 'Menyimpan...' : submitLabel }}</span>
      </button>
    </div>
  </form>
</template>
