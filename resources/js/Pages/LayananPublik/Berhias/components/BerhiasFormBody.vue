<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import SignatureCanvasBox from '../../../ShipSurveillance/components/SignatureCanvasBox.vue';
import BerhiasRowPhotoField from './BerhiasRowPhotoField.vue';
import {
  BERHIAS_FOLLOWUP_STATUSES,
  BERHIAS_OFFICE_OPTIONS,
  BERHIAS_SCORE_OPTIONS,
  calculateBerhiasSummary,
  createDefaultChecklist,
  deriveTriwulanLabel,
  normalizeBerhiasScore,
  validateBerhiasChecklist,
} from '../../../../utils/berhiasUtils';
import { formatLocalDate } from '../../../../composables/useSukmaSurveyFilters';
import {
  AlertTriangle,
  CheckCircle2,
  ClipboardCheck,
  FilePlus2,
  Plus,
  Save,
  Trash2,
} from 'lucide-vue-next';

const props = defineProps({
  active: { type: Boolean, default: true },
  editingItem: { type: Object, default: null },
  areaOptions: { type: Array, default: () => [] },
  submitUrl: { type: String, default: '' },
  submitLabel: { type: String, default: '' },
  cancelLabel: { type: String, default: 'Batal' },
  showCancel: { type: Boolean, default: true },
  scrollable: { type: Boolean, default: true },
});

const emit = defineEmits(['cancel', 'saved']);

const page = usePage();
const currentUserName = computed(() => page?.props?.auth?.user?.name || '');

const resolvedAreaOptions = computed(() => {
  const source = Array.isArray(props.areaOptions) && props.areaOptions.length > 0
    ? props.areaOptions
    : BERHIAS_OFFICE_OPTIONS;

  return source
    .map((item) => {
      if (typeof item === 'string') {
        const lower = item.toLowerCase();
        return {
          kode: item,
          nama: item,
          is_induk: lower.includes('induk'),
        };
      }
      return {
        kode: item?.kode || item?.nama || '',
        nama: item?.nama || '',
        is_induk: Boolean(item?.is_induk),
      };
    })
    .filter((item) => item.nama);
});

const indukAreaOptions = computed(() => resolvedAreaOptions.value.filter((item) => item.is_induk));
const wilkerAreaOptions = computed(() => resolvedAreaOptions.value.filter((item) => !item.is_induk));
const legacyAreaOption = computed(() => {
  const current = String(form.gedung_area || '').trim();
  if (!current) return '';
  const exists = resolvedAreaOptions.value.some((item) => item.nama === current);
  return exists ? '' : current;
});

const todayStr = () => formatLocalDate(new Date());
const nowTimeStr = () => {
  const now = new Date();
  return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
};

let nextFollowUpUid = 1;
const allocateFollowUpUid = () => `fu_${nextFollowUpUid++}`;

const createEmptyFollowUp = () => ({
  _uid: allocateFollowUpUid(),
  kriteria_area: '',
  tindakan_perbaikan: '',
  penanggung_jawab: '',
  target_tanggal: '',
  status: 'Belum ditindaklanjuti',
  tanggal_selesai: '',
  fotos: [],
});

const form = reactive({
  nama_instansi: 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
  gedung_area: '',
  tanggal_pemeriksaan: todayStr(),
  pukul_pemeriksaan: nowTimeStr(),
  nama_pemeriksa: '',
  jabatan_pemeriksa: '',
  periode_triwulan: deriveTriwulanLabel(new Date()),
  pemeriksaan_ke: 1,
  checklist: createDefaultChecklist(),
  follow_ups: [createEmptyFollowUp()],
  catatan_pemeriksa: '',
  dokumentasi_terlampir: 'Tidak',
  temuan_keselamatan: 'Tidak ada',
  ttd_pemeriksa_nama: '',
  ttd_pemeriksa_tanggal: todayStr(),
  ttd_pemeriksa_data: '',
  nama_koordinator: '',
  ttd_koordinator_tanggal: todayStr(),
  ttd_koordinator_data: '',
  nama_atasan: '',
  ttd_atasan_tanggal: '',
  ttd_atasan_data: '',
});

const legacyExistingPhotos = ref([]);
const rowNewFiles = reactive({});
const rowNewPreviews = reactive({});
const followUpNewFiles = reactive({});
const followUpNewPreviews = reactive({});
const clientError = ref('');
const serverErrors = ref({});
const isSubmitting = ref(false);

const clearPhotoMap = (filesMap, previewsMap) => {
  for (const key of Object.keys(previewsMap)) {
    (previewsMap[key] || []).forEach((url) => URL.revokeObjectURL(url));
    delete previewsMap[key];
  }
  for (const key of Object.keys(filesMap)) {
    delete filesMap[key];
  }
};

const clearChecklistNewPhotos = () => {
  clearPhotoMap(rowNewFiles, rowNewPreviews);
  clearPhotoMap(followUpNewFiles, followUpNewPreviews);
};

const resetStateFromItem = (item) => {
  clientError.value = '';
  serverErrors.value = {};
  clearChecklistNewPhotos();

  if (!item) {
    const today = todayStr();
    form.nama_instansi = 'Balai Kekarantinaan Kesehatan Kelas I Bandung';
    form.gedung_area = '';
    form.tanggal_pemeriksaan = today;
    form.pukul_pemeriksaan = nowTimeStr();
    form.nama_pemeriksa = currentUserName.value || '';
    form.jabatan_pemeriksa = '';
    form.periode_triwulan = deriveTriwulanLabel(today);
    form.pemeriksaan_ke = 1;
    form.checklist = createDefaultChecklist();
    form.follow_ups = [createEmptyFollowUp()];
    form.catatan_pemeriksa = '';
    form.dokumentasi_terlampir = 'Tidak';
    form.temuan_keselamatan = 'Tidak ada';
    form.ttd_pemeriksa_nama = currentUserName.value || '';
    form.ttd_pemeriksa_tanggal = today;
    form.ttd_pemeriksa_data = '';
    form.nama_koordinator = '';
    form.ttd_koordinator_tanggal = today;
    form.ttd_koordinator_data = '';
    form.nama_atasan = '';
    form.ttd_atasan_tanggal = '';
    form.ttd_atasan_data = '';
    legacyExistingPhotos.value = [];
    return;
  }

  form.nama_instansi = item.nama_instansi || 'Balai Kekarantinaan Kesehatan Kelas I Bandung';
  form.gedung_area = item.gedung_area || '';
  form.tanggal_pemeriksaan = item.tanggal_pemeriksaan || todayStr();
  form.pukul_pemeriksaan = item.pukul_pemeriksaan || '';
  form.nama_pemeriksa = item.nama_pemeriksa || '';
  form.jabatan_pemeriksa = item.jabatan_pemeriksa || '';
  form.periode_triwulan = item.periode_triwulan || deriveTriwulanLabel(item.tanggal_pemeriksaan);
  form.pemeriksaan_ke = Number(item.pemeriksaan_ke || 1);

  const defaults = createDefaultChecklist();
  const byNo = new Map((item.checklist || []).map((r) => [Number(r.no), r]));
  form.checklist = defaults.map((def) => {
    const found = byNo.get(def.no);
    return {
      ...def,
      skor: found ? normalizeBerhiasScore(found.skor) : '2',
      catatan: found?.catatan || '',
      fotos: Array.isArray(found?.fotos) ? [...found.fotos] : [],
    };
  });

  form.follow_ups = (item.follow_ups && item.follow_ups.length > 0)
    ? item.follow_ups.map((f) => ({
        _uid: allocateFollowUpUid(),
        kriteria_area: f.kriteria_area || '',
        tindakan_perbaikan: f.tindakan_perbaikan || '',
        penanggung_jawab: f.penanggung_jawab || '',
        target_tanggal: f.target_tanggal || '',
        status: f.status || 'Belum ditindaklanjuti',
        tanggal_selesai: f.tanggal_selesai || '',
        fotos: Array.isArray(f.fotos) ? [...f.fotos] : [],
      }))
    : [createEmptyFollowUp()];

  form.catatan_pemeriksa = item.catatan_pemeriksa || '';
  form.dokumentasi_terlampir = item.dokumentasi_terlampir || 'Tidak';
  form.temuan_keselamatan = item.temuan_keselamatan || 'Tidak ada';
  form.ttd_pemeriksa_nama = item.ttd_pemeriksa_nama || item.nama_pemeriksa || '';
  form.ttd_pemeriksa_tanggal = item.ttd_pemeriksa_tanggal || item.tanggal_pemeriksaan || todayStr();
  form.ttd_pemeriksa_data = item.ttd_pemeriksa_data || '';
  form.nama_koordinator = item.nama_koordinator || '';
  form.ttd_koordinator_tanggal = item.ttd_koordinator_tanggal || '';
  form.ttd_koordinator_data = item.ttd_koordinator_data || '';
  form.nama_atasan = item.nama_atasan || '';
  form.ttd_atasan_tanggal = item.ttd_atasan_tanggal || '';
  form.ttd_atasan_data = item.ttd_atasan_data || '';
  legacyExistingPhotos.value = Array.isArray(item.foto_dokumentasi) ? [...item.foto_dokumentasi] : [];
};

watch(
  () => [props.active, props.editingItem],
  ([isActive]) => {
    if (isActive) {
      resetStateFromItem(props.editingItem);
    }
  },
  { immediate: true }
);

const recap = computed(() => calculateBerhiasSummary(form.checklist));
const checklistErrors = computed(() => validateBerhiasChecklist(form.checklist));
const hasFindings = computed(() =>
  form.checklist.some((row) => row.skor === '0' || row.skor === '1')
);

const onTanggalChange = () => {
  if (!props.editingItem && form.tanggal_pemeriksaan) {
    form.periode_triwulan = deriveTriwulanLabel(form.tanggal_pemeriksaan);
    if (!form.ttd_pemeriksa_tanggal) {
      form.ttd_pemeriksa_tanggal = form.tanggal_pemeriksaan;
    }
  }
};

const addFollowUpRow = () => {
  form.follow_ups.push(createEmptyFollowUp());
};

const removeFollowUpRow = (idx) => {
  const removed = form.follow_ups[idx];
  if (removed?._uid) {
    (followUpNewPreviews[removed._uid] || []).forEach((url) => URL.revokeObjectURL(url));
    delete followUpNewPreviews[removed._uid];
    delete followUpNewFiles[removed._uid];
  }
  if (form.follow_ups.length <= 1) {
    form.follow_ups[0] = createEmptyFollowUp();
    return;
  }
  form.follow_ups.splice(idx, 1);
};

const syncFindingsToFollowUps = () => {
  const findings = form.checklist.filter((r) => r.skor === '0' || r.skor === '1');
  if (findings.length === 0) return;

  const existingKeys = new Set(
    form.follow_ups.map((f) => String(f.kriteria_area || '').trim())
  );

  const populated = form.follow_ups.filter(
    (f) =>
      f.kriteria_area.trim()
      || f.tindakan_perbaikan.trim()
      || (f.fotos && f.fotos.length > 0)
      || (followUpNewFiles[f._uid] && followUpNewFiles[f._uid].length > 0)
  );

  for (const row of findings) {
    const label = `${row.no}. ${row.aspek}${row.catatan ? ' — ' + row.catatan : ''}`;
    if (!existingKeys.has(label)) {
      populated.push({
        _uid: allocateFollowUpUid(),
        kriteria_area: label,
        tindakan_perbaikan: '',
        penanggung_jawab: '',
        target_tanggal: '',
        status: 'Belum ditindaklanjuti',
        tanggal_selesai: '',
        fotos: [],
      });
    }
  }

  form.follow_ups = populated.length > 0 ? populated : [createEmptyFollowUp()];
};

const appendPhotosToMap = (filesMap, previewsMap, key, files) => {
  if (!filesMap[key]) filesMap[key] = [];
  if (!previewsMap[key]) previewsMap[key] = [];
  for (const file of files) {
    filesMap[key].push(file);
    previewsMap[key].push(URL.createObjectURL(file));
  }
  form.dokumentasi_terlampir = 'Ya';
};

const removeNewPhotoFromMap = (filesMap, previewsMap, key, idx) => {
  const previews = previewsMap[key] || [];
  if (previews[idx]) URL.revokeObjectURL(previews[idx]);
  previews.splice(idx, 1);
  (filesMap[key] || []).splice(idx, 1);
};

const onRowPhotosSelected = (rowNo, files) => {
  appendPhotosToMap(rowNewFiles, rowNewPreviews, rowNo, files);
};

const removeRowExistingPhoto = (row, idx) => {
  if (Array.isArray(row.fotos)) {
    row.fotos.splice(idx, 1);
  }
};

const removeRowNewPhoto = (rowNo, idx) => {
  removeNewPhotoFromMap(rowNewFiles, rowNewPreviews, rowNo, idx);
};

const onFollowUpPhotosSelected = (uid, files) => {
  appendPhotosToMap(followUpNewFiles, followUpNewPreviews, uid, files);
};

const removeFollowUpExistingPhoto = (fu, idx) => {
  if (Array.isArray(fu.fotos)) {
    fu.fotos.splice(idx, 1);
  }
};

const removeFollowUpNewPhoto = (uid, idx) => {
  removeNewPhotoFromMap(followUpNewFiles, followUpNewPreviews, uid, idx);
};

const resolvedSubmitLabel = computed(() => {
  if (isSubmitting.value) return 'Menyimpan...';
  if (props.submitLabel) return props.submitLabel;
  return props.editingItem ? 'Simpan Perubahan' : 'Simpan Pemeriksaan BERHIAS';
});

const submitForm = () => {
  clientError.value = '';
  serverErrors.value = {};

  if (!form.nama_instansi.trim() || !form.gedung_area.trim() || !form.nama_pemeriksa.trim()) {
    clientError.value = 'Lengkapi Nama instansi/unit, Gedung/lantai/area, dan Nama pemeriksa pada Bagian A.';
    return;
  }

  if (checklistErrors.value.length > 0) {
    clientError.value = checklistErrors.value[0].message;
    return;
  }

  const fd = new FormData();
  if (props.editingItem) {
    fd.append('_method', 'PUT');
    fd.append('retained_photos', JSON.stringify(legacyExistingPhotos.value.map((p) => p.path).filter(Boolean)));
  }

  fd.append('nama_instansi', form.nama_instansi.trim());
  fd.append('gedung_area', form.gedung_area.trim());
  fd.append('tanggal_pemeriksaan', form.tanggal_pemeriksaan);
  fd.append('pukul_pemeriksaan', form.pukul_pemeriksaan || '');
  fd.append('nama_pemeriksa', form.nama_pemeriksa.trim());
  fd.append('jabatan_pemeriksa', form.jabatan_pemeriksa || '');
  fd.append('periode_triwulan', form.periode_triwulan.trim());
  fd.append('pemeriksaan_ke', String(form.pemeriksaan_ke || 1));
  const followUpsPayload = form.follow_ups.map((fu, idx) => ({
    upload_key: String(idx),
    kriteria_area: fu.kriteria_area,
    tindakan_perbaikan: fu.tindakan_perbaikan,
    penanggung_jawab: fu.penanggung_jawab,
    target_tanggal: fu.target_tanggal,
    status: fu.status,
    tanggal_selesai: fu.tanggal_selesai,
    fotos: Array.isArray(fu.fotos) ? fu.fotos : [],
  }));

  fd.append('checklist', JSON.stringify(form.checklist));
  fd.append('follow_ups', JSON.stringify(followUpsPayload));
  fd.append('catatan_pemeriksa', form.catatan_pemeriksa || '');
  fd.append('dokumentasi_terlampir', form.dokumentasi_terlampir);
  fd.append('temuan_keselamatan', form.temuan_keselamatan);
  fd.append('ttd_pemeriksa_nama', form.ttd_pemeriksa_nama || form.nama_pemeriksa);
  fd.append('ttd_pemeriksa_tanggal', form.ttd_pemeriksa_tanggal || '');
  fd.append('ttd_pemeriksa_data', form.ttd_pemeriksa_data || '');
  fd.append('nama_koordinator', form.nama_koordinator || '');
  fd.append('ttd_koordinator_tanggal', form.ttd_koordinator_tanggal || '');
  fd.append('ttd_koordinator_data', form.ttd_koordinator_data || '');
  fd.append('nama_atasan', form.nama_atasan || '');
  fd.append('ttd_atasan_tanggal', form.ttd_atasan_tanggal || '');
  fd.append('ttd_atasan_data', form.ttd_atasan_data || '');

  for (const row of form.checklist) {
    const files = rowNewFiles[row.no] || [];
    for (const file of files) {
      fd.append(`checklist_photos[${row.no}][]`, file);
    }
  }

  form.follow_ups.forEach((fu, idx) => {
    const files = followUpNewFiles[fu._uid] || [];
    for (const file of files) {
      fd.append(`follow_up_photos[${idx}][]`, file);
    }
  });

  const targetUrl = props.submitUrl
    || (props.editingItem ? `/layanan-publik/berhias/${props.editingItem.id}` : '/layanan-publik/berhias');

  isSubmitting.value = true;
  router.post(targetUrl, fd, {
    preserveScroll: true,
    onError: (errors) => {
      serverErrors.value = errors || {};
      clientError.value = Object.values(errors || {})[0] || 'Gagal menyimpan formulir BERHIAS.';
    },
    onSuccess: () => {
      emit('saved');
    },
    onFinish: () => {
      isSubmitting.value = false;
    },
  });
};
</script>

<template>
  <div :class="scrollable ? 'flex-1 min-h-0 flex flex-col' : 'flex flex-col'">
    <div
      :class="scrollable
        ? 'flex-1 overflow-y-auto p-3 sm:p-5 space-y-4 sm:space-y-5 bg-white dark:bg-[#0D1419]'
        : 'p-3 sm:p-6 space-y-4 sm:space-y-5 bg-white dark:bg-[#0D1419]'"
    >
      <div
        v-if="clientError || Object.keys(serverErrors).length > 0"
        class="rounded-xl border border-rose-300 dark:border-rose-700/80 bg-rose-50 dark:bg-rose-950/80 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200 flex items-start gap-2"
      >
        <AlertTriangle class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" />
        <div>{{ clientError }}</div>
      </div>

      <!-- SECTION A -->
      <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-3.5 sm:p-4 space-y-3">
        <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-700/70 pb-2">
          <ClipboardCheck class="w-4 h-4 text-[#00A99D] shrink-0" />
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
            A. Identitas Pemeriksaan
          </h3>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <div class="sm:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
              Nama instansi / unit <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.nama_instansi"
              type="text"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>

          <div class="sm:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
              Gedung / lantai / area <span class="text-rose-500">*</span>
            </label>
            <select
              v-model="form.gedung_area"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            >
              <option value="" disabled>Pilih Induk / Wilker...</option>
              <optgroup v-if="indukAreaOptions.length > 0" label="Induk">
                <option v-for="opt in indukAreaOptions" :key="opt.kode" :value="opt.nama">
                  {{ opt.nama }}
                </option>
              </optgroup>
              <optgroup v-if="wilkerAreaOptions.length > 0" label="Wilker">
                <option v-for="opt in wilkerAreaOptions" :key="opt.kode" :value="opt.nama">
                  {{ opt.nama }}
                </option>
              </optgroup>
              <optgroup v-if="legacyAreaOption" label="Data Sebelumnya">
                <option :value="legacyAreaOption">{{ legacyAreaOption }}</option>
              </optgroup>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-2.5 sm:contents">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                Tanggal periksa <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.tanggal_pemeriksaan"
                type="date"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 sm:px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
                @change="onTanggalChange"
              />
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                Pukul
              </label>
              <input
                v-model="form.pukul_pemeriksaan"
                type="time"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 sm:px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
          </div>

          <div class="grid grid-cols-3 gap-2.5 sm:contents">
            <div class="col-span-2 sm:col-span-1">
              <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                Periode / TW <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.periode_triwulan"
                type="text"
                placeholder="Contoh: Triwulan IV 2026"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                Periksa ke
              </label>
              <input
                v-model.number="form.pemeriksaan_ke"
                type="number"
                min="1"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 sm:px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
              />
            </div>
          </div>

          <div class="sm:col-span-1 lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
              Nama pemeriksa <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.nama_pemeriksa"
              type="text"
              placeholder="Nama lengkap petugas pemeriksa"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>

          <div class="sm:col-span-1 lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
              Jabatan pemeriksa
            </label>
            <input
              v-model="form.jabatan_pemeriksa"
              type="text"
              placeholder="Tim Kerja Layanan Publik & Zona Integritas / Umum"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-[#00A99D] outline-none"
            />
          </div>
        </div>
      </section>

      <!-- SECTION B -->
      <section class="rounded-xl border border-slate-200 dark:border-slate-700/80 overflow-hidden">
        <div class="bg-[#004640] text-white px-3.5 sm:px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider">B. Checklist Pemeriksaan BERHIAS (10 Kriteria)</h3>
            <p class="text-[11px] text-emerald-100/90 mt-0.5 leading-snug">
              Skor: <strong>2</strong> Memenuhi &bull; <strong>1</strong> Perlu perbaikan ringan &bull; <strong>0</strong> Tidak memenuhi &bull; <strong>TB</strong> Tidak berlaku (alasan wajib diisi).
            </p>
          </div>
          <div class="text-xs font-mono font-bold px-2.5 py-1 rounded bg-white/15 self-start sm:self-center shrink-0">
            Nilai Sementara: {{ recap.nilai_persen.toFixed(2) }}%
          </div>
        </div>

        <!-- Mobile Card Layout (< md) -->
        <div class="md:hidden divide-y divide-slate-200 dark:divide-slate-800 bg-white dark:bg-[#0F171E]">
          <div
            v-for="row in form.checklist"
            :key="`mobile-${row.no}`"
            class="p-3.5 space-y-2.5"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="flex items-start gap-2 min-w-0">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-[#005851]/10 dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#4fd1c5] font-bold text-xs shrink-0 clinical-num">
                  {{ row.no }}
                </span>
                <div class="min-w-0">
                  <div class="text-xs font-bold text-slate-900 dark:text-slate-100 leading-snug">
                    {{ row.aspek }}
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                    {{ row.indikator }}
                  </p>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-1.5">
              <button
                v-for="opt in BERHIAS_SCORE_OPTIONS"
                :key="`m-${row.no}-${opt.value}`"
                type="button"
                :class="[
                  'px-2.5 py-2 rounded-lg border text-left text-[11px] font-bold transition-all cursor-pointer flex items-center justify-between gap-1',
                  row.skor === opt.value
                    ? `${opt.badgeClass} ring-2 ring-offset-1 ring-[#00A99D] dark:ring-offset-[#0F171E]`
                    : 'bg-slate-50 dark:bg-[#0D1419] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'
                ]"
                @click="row.skor = opt.value"
              >
                <span class="truncate">{{ opt.label }}</span>
                <span class="font-mono text-[10px] opacity-80 shrink-0">{{ opt.shortLabel }}</span>
              </button>
            </div>

            <div class="space-y-2">
              <textarea
                v-model="row.catatan"
                rows="2"
                :placeholder="row.skor === 'TB' ? 'Wajib isi alasan mengapa Tidak Berlaku...' : 'Catatan kondisi / lokasi temuan (opsional)...'"
                :class="[
                  'w-full rounded-lg border px-3 py-2 text-xs bg-white dark:bg-[#0D1419] text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]',
                  row.skor === 'TB' && !row.catatan.trim()
                    ? 'border-rose-400 dark:border-rose-600'
                    : 'border-slate-300 dark:border-slate-600'
                ]"
              ></textarea>
              <BerhiasRowPhotoField
                :criterionNo="row.no"
                :existingPhotos="row.fotos || []"
                :newPreviews="rowNewPreviews[row.no] || []"
                @select="onRowPhotosSelected(row.no, $event)"
                @remove-existing="removeRowExistingPhoto(row, $event)"
                @remove-new="removeRowNewPhoto(row.no, $event)"
              />
            </div>
          </div>
        </div>

        <!-- Desktop Table Layout (>= md) -->
        <div class="hidden md:block overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700/80 text-xs">
            <thead class="bg-slate-50 dark:bg-slate-900/70">
              <tr>
                <th class="px-3 py-2 text-center font-semibold text-slate-600 dark:text-slate-300 w-10">No</th>
                <th class="px-3 py-2 text-left font-semibold text-slate-600 dark:text-slate-300 min-w-[260px]">Aspek &amp; Indikator Penilaian</th>
                <th class="px-3 py-2 text-left font-semibold text-slate-600 dark:text-slate-300 w-52">Skor</th>
                <th class="px-3 py-2 text-left font-semibold text-slate-600 dark:text-slate-300 min-w-[220px]">Catatan / Temuan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-[#0F171E]">
              <tr v-for="row in form.checklist" :key="row.no" class="align-top">
                <td class="px-3 py-2.5 text-center font-bold text-slate-700 dark:text-slate-200 clinical-num">
                  {{ row.no }}
                </td>
                <td class="px-3 py-2.5">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">{{ row.aspek }}</div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                    {{ row.indikator }}
                  </p>
                </td>
                <td class="px-3 py-2.5">
                  <div class="grid grid-cols-4 gap-1">
                    <button
                      v-for="opt in BERHIAS_SCORE_OPTIONS"
                      :key="opt.value"
                      type="button"
                      :title="opt.label"
                      :class="[
                        'px-2 py-1.5 rounded-md border text-[11px] font-bold transition-all cursor-pointer',
                        row.skor === opt.value
                          ? `${opt.badgeClass} ring-2 ring-offset-1 ring-[#00A99D] dark:ring-offset-[#0F171E]`
                          : 'bg-white dark:bg-[#0D1419] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-[#00A99D]'
                      ]"
                      @click="row.skor = opt.value"
                    >
                      {{ opt.shortLabel }}
                    </button>
                  </div>
                </td>
                <td class="px-3 py-2.5 space-y-2">
                  <textarea
                    v-model="row.catatan"
                    rows="2"
                    :placeholder="row.skor === 'TB' ? 'Wajib isi alasan mengapa Tidak Berlaku...' : 'Catatan kondisi / lokasi temuan...'"
                    :class="[
                      'w-full rounded-lg border px-2.5 py-1.5 text-[11px] bg-white dark:bg-[#0D1419] text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]',
                      row.skor === 'TB' && !row.catatan.trim()
                        ? 'border-rose-400 dark:border-rose-600'
                        : 'border-slate-300 dark:border-slate-600'
                    ]"
                  ></textarea>
                  <BerhiasRowPhotoField
                    :criterionNo="row.no"
                    :existingPhotos="row.fotos || []"
                    :newPreviews="rowNewPreviews[row.no] || []"
                    @select="onRowPhotosSelected(row.no, $event)"
                    @remove-existing="removeRowExistingPhoto(row, $event)"
                    @remove-new="removeRowNewPhoto(row.no, $event)"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- SECTION C -->
      <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
            C. Rekapitulasi Nilai Otomatis
          </h3>
          <span
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border"
            :class="recap.target_tercapai
              ? 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-700'
              : 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-700'"
          >
            <CheckCircle2 v-if="recap.target_tercapai" class="w-3.5 h-3.5" />
            <AlertTriangle v-else class="w-3.5 h-3.5" />
            Target minimal 90%: {{ recap.target_tercapai ? 'Tercapai' : 'Belum Tercapai' }}
          </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="rounded-lg bg-white dark:bg-[#0F171E] border border-slate-200 dark:border-slate-700/70 p-3 text-center">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Kriteria berlaku</div>
            <div class="text-lg font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ recap.kriteria_berlaku }}</div>
          </div>
          <div class="rounded-lg bg-white dark:bg-[#0F171E] border border-slate-200 dark:border-slate-700/70 p-3 text-center">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Skor diperoleh</div>
            <div class="text-lg font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ recap.skor_diperoleh }}</div>
          </div>
          <div class="rounded-lg bg-white dark:bg-[#0F171E] border border-slate-200 dark:border-slate-700/70 p-3 text-center">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Skor maksimum</div>
            <div class="text-lg font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ recap.skor_maksimum }}</div>
          </div>
          <div class="rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 border border-[#99DFD6] dark:border-[#00A99D]/40 p-3 text-center">
            <div class="text-[11px] text-[#005851] dark:text-[#4fd1c5] font-semibold">Nilai</div>
            <div class="text-lg font-bold text-[#004640] dark:text-white clinical-num">{{ recap.nilai_persen.toFixed(2) }}%</div>
          </div>
        </div>
      </section>

      <!-- SECTION D -->
      <section class="rounded-xl border border-slate-200 dark:border-slate-700/80 p-3.5 sm:p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
              D. Rencana Tindak Lanjut Temuan
            </h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Diisi apabila terdapat kriteria bernilai 0 atau 1 yang memerlukan perbaikan.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button
              v-if="hasFindings"
              type="button"
              class="inline-flex items-center justify-center gap-1 px-3 py-2 sm:py-1.5 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-200 text-xs sm:text-[11px] font-semibold hover:bg-amber-100 transition-colors cursor-pointer"
              @click="syncFindingsToFollowUps"
            >
              <FilePlus2 class="w-3.5 h-3.5" />
              <span>Tarik Otomatis dari Skor 0 / 1</span>
            </button>
            <button
              type="button"
              class="inline-flex items-center justify-center gap-1 px-3 py-2 sm:py-1.5 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs sm:text-[11px] font-semibold transition-colors cursor-pointer"
              @click="addFollowUpRow"
            >
              <Plus class="w-3.5 h-3.5" />
              <span>Tambah Baris</span>
            </button>
          </div>
        </div>

        <div class="space-y-2.5">
          <div
            v-for="(fu, idx) in form.follow_ups"
            :key="fu._uid || idx"
            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-3 grid grid-cols-1 md:grid-cols-12 gap-2.5 md:items-end"
          >
            <div class="md:hidden flex items-center justify-between border-b border-slate-200 dark:border-slate-700/70 pb-1.5">
              <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Tindak Lanjut #{{ idx + 1 }}</span>
              <button
                type="button"
                aria-label="Hapus baris tindak lanjut"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-rose-200 dark:border-rose-800 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/60 cursor-pointer"
                @click="removeFollowUpRow(idx)"
              >
                <Trash2 class="w-3 h-3" />
                <span>Hapus</span>
              </button>
            </div>
            <div class="md:col-span-3">
              <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Kriteria / area &amp; temuan</label>
              <input
                v-model="fu.kriteria_area"
                type="text"
                placeholder="Contoh: 4. Tempat sampah meluap"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
              />
            </div>
            <div class="md:col-span-3">
              <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Tindakan perbaikan</label>
              <input
                v-model="fu.tindakan_perbaikan"
                type="text"
                placeholder="Langkah perbaikan yang dilakukan"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
              />
            </div>
            <div class="md:col-span-2">
              <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Penanggung jawab</label>
              <input
                v-model="fu.penanggung_jawab"
                type="text"
                placeholder="PIC / Unit"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
              />
            </div>
            <div class="grid grid-cols-2 gap-2 md:contents">
              <div class="md:col-span-2">
                <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Status</label>
                <select
                  v-model="fu.status"
                  class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
                >
                  <option v-for="st in BERHIAS_FOLLOWUP_STATUSES" :key="st" :value="st">{{ st }}</option>
                </select>
              </div>
              <div class="md:col-span-2">
                <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Target tanggal</label>
                <div class="flex items-center gap-1.5">
                  <input
                    v-model="fu.target_tanggal"
                    type="date"
                    title="Target tanggal"
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
                  />
                  <button
                    type="button"
                    aria-label="Hapus baris tindak lanjut"
                    title="Hapus baris"
                    class="hidden md:inline-flex p-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/60 shrink-0 cursor-pointer"
                    @click="removeFollowUpRow(idx)"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            </div>
            <div class="md:col-span-12 pt-2 border-t border-slate-200/70 dark:border-slate-700/60 flex flex-col sm:flex-row sm:items-start gap-2 sm:gap-3">
              <span class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 sm:pt-1 shrink-0">
                Upload Foto Dokumentasi
              </span>
              <div class="flex-1 min-w-0">
                <BerhiasRowPhotoField
                  :criterion-no="idx + 1"
                  label-prefix="tindak lanjut"
                  :existing-photos="fu.fotos || []"
                  :new-previews="followUpNewPreviews[fu._uid] || []"
                  @select="onFollowUpPhotosSelected(fu._uid, $event)"
                  @remove-existing="removeFollowUpExistingPhoto(fu, $event)"
                  @remove-new="removeFollowUpNewPhoto(fu._uid, $event)"
                />
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION E -->
      <section class="rounded-xl border border-slate-200 dark:border-slate-700/80 p-3.5 sm:p-4 space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
          E. Catatan dan Dokumentasi
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div class="md:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
              Catatan pemeriksa / kendala
            </label>
            <textarea
              v-model="form.catatan_pemeriksa"
              rows="2"
              placeholder="Ringkasan kondisi ruangan, kendala operasional, atau rekomendasi..."
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-3 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
            ></textarea>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-1 gap-2.5">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                Foto terlampir
              </label>
              <select
                v-model="form.dokumentasi_terlampir"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
              >
                <option value="Tidak">Tidak</option>
                <option value="Ya">Ya</option>
              </select>
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                Temuan keselamatan
              </label>
              <select
                v-model="form.temuan_keselamatan"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
              >
                <option value="Tidak ada">Tidak ada</option>
                <option value="Ada">Ada</option>
              </select>
            </div>
          </div>
        </div>

      </section>

      <!-- SECTION F & G -->
      <section class="rounded-xl border border-slate-200 dark:border-slate-700/80 p-3.5 sm:p-4 space-y-3">
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
            F. Pernyataan dan Pengesahan
          </h3>
          <p class="text-[11px] italic text-slate-600 dark:text-slate-300 mt-0.5">
            &ldquo;Dengan ini hasil pemeriksaan dicatat sesuai kondisi nyata pada saat pemeriksaan.&rdquo;
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-3 space-y-2 bg-slate-50 dark:bg-[#111820]">
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200">1. Pemeriksa</div>
            <input
              v-model="form.ttd_pemeriksa_nama"
              type="text"
              placeholder="Nama lengkap pemeriksa"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
            />
            <input
              v-model="form.ttd_pemeriksa_tanggal"
              type="date"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
            />
            <SignatureCanvasBox v-model="form.ttd_pemeriksa_data" label="TTD Pemeriksa" />
          </div>

          <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-3 space-y-2 bg-slate-50 dark:bg-[#111820]">
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200">2. Koordinator / Penanggung Jawab Area</div>
            <input
              v-model="form.nama_koordinator"
              type="text"
              placeholder="Nama koordinator / PJ area"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
            />
            <input
              v-model="form.ttd_koordinator_tanggal"
              type="date"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
            />
            <SignatureCanvasBox v-model="form.ttd_koordinator_data" label="TTD Koordinator Area" />
          </div>

          <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-3 space-y-2 bg-slate-50 dark:bg-[#111820] md:col-span-2 lg:col-span-1">
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200">3. Mengetahui Atasan (bila diperlukan)</div>
            <input
              v-model="form.nama_atasan"
              type="text"
              placeholder="Nama atasan"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
            />
            <input
              v-model="form.ttd_atasan_tanggal"
              type="date"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs text-slate-800 dark:text-slate-100"
            />
            <SignatureCanvasBox v-model="form.ttd_atasan_data" label="TTD Atasan" />
          </div>
        </div>

        <div class="rounded-lg bg-slate-100 dark:bg-slate-800 px-3 py-2 text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">
          <strong>G. Pengingat Tindak Lanjut:</strong>
          Pemeriksaan berkala dilakukan minimal 1x per triwulan. Bila ada skor 0 atau 1, temuan dicatat pada Rencana Tindak Lanjut dan dipantau hingga selesai; apabila ditemukan kondisi tidak aman, segera koordinasikan ke koordinator atau unit pemeliharaan.
        </div>
      </section>
    </div>

    <div class="px-3.5 sm:px-5 py-3 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-[#111820] flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 shrink-0">
      <button
        v-if="showCancel"
        type="button"
        class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer text-center"
        @click="emit('cancel')"
      >
        {{ cancelLabel }}
      </button>
      <button
        type="button"
        :disabled="isSubmitting"
        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-lg bg-[#005851] hover:bg-[#004640] disabled:opacity-60 text-white text-xs font-semibold cursor-pointer shadow-xs"
        @click="submitForm"
      >
        <Save class="w-3.5 h-3.5" />
        <span>{{ resolvedSubmitLabel }}</span>
      </button>
    </div>
  </div>
</template>
