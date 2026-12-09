<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import SearchableSelect from '../../../Components/SearchableSelect.vue';
import SignatureCanvasBox from '../../ShipSurveillance/components/SignatureCanvasBox.vue';
import { ICD10_OPTIONS } from '../../../data/icd10Options';
import { toast } from 'vue-sonner';
import {
  Building2,
  ClipboardList,
  FileOutput,
  FileWarning,
  Save,
  ShieldAlert,
  Stethoscope,
  UserCheck,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  recentPelatukPatients: { type: Array, default: () => [] },
  hubunganOptions: { type: Array, default: () => ['diri saya sendiri', 'suami', 'istri', 'anak', 'wali'] },
  initialMode: { type: String, default: 'rujukan' },
});

const emit = defineEmits(['close']);

const todayStr = () => new Date().toISOString().slice(0, 10);

const computeAgeFromBirthDate = (birthDateStr, refDateStr) => {
  if (!birthDateStr) return '';
  const dob = new Date(`${birthDateStr}T00:00:00`);
  const ref = refDateStr ? new Date(`${refDateStr}T00:00:00`) : new Date();
  if (Number.isNaN(dob.getTime()) || Number.isNaN(ref.getTime()) || dob > ref) return '';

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

const selectedPatientId = ref('');
const formScrollRef = ref(null);
const errors = reactive({});
const processing = reactive({ value: false });

const form = reactive({
  jenis_formulir: 'rujukan',
  kesehatan_orang_record_id: '',
  wilker: '',
  kode_faskes: '32731200001',
  nomor_surat: '',
  tempat_surat: 'Bandung',
  tanggal_surat: todayStr(),
  faskes_tujuan: '',
  nama_pasien: '',
  nik: '',
  tanggal_lahir: '',
  usia: '',
  jenis_kelamin: 'L',
  pekerjaan: '',
  alamat: '',
  no_hp: '',
  hasil_pemeriksaan: '',
  permintaan_bantuan: '',
  icd_10: '',
  diagnosa_kerja: '',
  terapi_diberikan: '',
  hubungan_pernyataan: 'diri saya sendiri',
  nama_penandatangan: '',
  ttd_pembuat_pernyataan: '',
  dokter_pemeriksa: '',
  nip_dokter: '',
  ttd_dokter: '',
});

const clearErrors = () => {
  for (const key of Object.keys(errors)) {
    delete errors[key];
  }
};

watch(
  () => [props.open, props.record, props.initialMode],
  async ([isOpen]) => {
    if (!isOpen) return;
    clearErrors();

    const r = props.record;
    selectedPatientId.value = r?.kesehatan_orang_record_id ? String(r.kesehatan_orang_record_id) : '';
    const defaultWilker =
      r?.wilker ||
      props.wilkerOptions?.[0]?.nama ||
      'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)';

    Object.assign(form, {
      jenis_formulir: r?.jenis_formulir || props.initialMode || 'rujukan',
      kesehatan_orang_record_id: r?.kesehatan_orang_record_id ? String(r.kesehatan_orang_record_id) : '',
      wilker: defaultWilker,
      kode_faskes: r?.kode_faskes || '32731200001',
      nomor_surat: r?.nomor_surat || '',
      tempat_surat: r?.tempat_surat || 'Bandung',
      tanggal_surat: r?.tanggal_surat || todayStr(),
      faskes_tujuan: r?.faskes_tujuan || '',
      nama_pasien: r?.nama_pasien || '',
      nik: r?.nik || '',
      tanggal_lahir: r?.tanggal_lahir || '',
      usia: r?.usia || '',
      jenis_kelamin: r?.jenis_kelamin || 'L',
      pekerjaan: r?.pekerjaan || '',
      alamat: r?.alamat || '',
      no_hp: r?.no_hp || '',
      hasil_pemeriksaan: r?.hasil_pemeriksaan || '',
      permintaan_bantuan: r?.permintaan_bantuan || '',
      icd_10: r?.icd_10 || '',
      diagnosa_kerja: r?.diagnosa_kerja || '',
      terapi_diberikan: r?.terapi_diberikan || '',
      hubungan_pernyataan: r?.hubungan_pernyataan || 'diri saya sendiri',
      nama_penandatangan: r?.nama_penandatangan || '',
      ttd_pembuat_pernyataan: r?.ttd_pembuat_pernyataan || '',
      dokter_pemeriksa: r?.dokter_pemeriksa || '',
      nip_dokter: r?.nip_dokter || '',
      ttd_dokter: r?.ttd_dokter || '',
    });

    await nextTick();
    if (formScrollRef.value) {
      formScrollRef.value.scrollTop = 0;
    }
  },
  { immediate: true }
);

watch(
  () => [form.tanggal_lahir, form.tanggal_surat],
  ([dob, refDate]) => {
    if (dob) {
      form.usia = computeAgeFromBirthDate(dob, refDate);
    }
  }
);

watch(
  () => [form.hubungan_pernyataan, form.nama_pasien],
  ([hubungan, nama]) => {
    if (hubungan === 'diri saya sendiri' && (!form.nama_penandatangan || form.nama_penandatangan === nama)) {
      form.nama_penandatangan = nama;
    }
  }
);

const computedAgeDisplay = computed(() => {
  if (form.tanggal_lahir) {
    return computeAgeFromBirthDate(form.tanggal_lahir, form.tanggal_surat) || '-';
  }
  return form.usia || 'Pilih tanggal lahir';
});

const patientOptions = computed(() =>
  (props.recentPelatukPatients || []).map((p) => ({
    ...p,
    idStr: String(p.id),
  }))
);

const onPatientSelected = (opt) => {
  if (!opt) {
    form.kesehatan_orang_record_id = '';
    return;
  }
  form.kesehatan_orang_record_id = String(opt.id);
  if (opt.wilker) form.wilker = opt.wilker;
  if (opt.nama) form.nama_pasien = opt.nama;
  if (opt.tanggal_lahir) form.tanggal_lahir = opt.tanggal_lahir;
  if (opt.usia) form.usia = opt.usia;
  if (opt.jenis_kelamin) form.jenis_kelamin = opt.jenis_kelamin;
  if (opt.alamat) form.alamat = opt.alamat;
  if (opt.hasil_pemeriksaan) form.hasil_pemeriksaan = opt.hasil_pemeriksaan;
  if (opt.icd_10) form.icd_10 = opt.icd_10;
  if (opt.diagnosis) form.diagnosa_kerja = opt.diagnosis;
  if (opt.terapi) form.terapi_diberikan = opt.terapi;
  if (opt.rujuk && !form.faskes_tujuan) form.faskes_tujuan = opt.rujuk;
  if (opt.dokter) {
    form.dokter_pemeriksa = opt.dokter;
    const matchDoc = (props.dokterOptions || []).find(
      (d) => d.nama?.toLowerCase() === String(opt.dokter).toLowerCase()
    );
    if (matchDoc?.nip) form.nip_dokter = matchDoc.nip;
  }
  if (form.hubungan_pernyataan === 'diri saya sendiri' && opt.nama) {
    form.nama_penandatangan = opt.nama;
  }
  toast.success(`Data pasien "${opt.nama}" dimuat ke formulir.`);
};

const onIcd10Select = (opt) => {
  if (opt?.diagnosis) {
    form.diagnosa_kerja = opt.diagnosis;
  }
};

const onDoctorSelect = (opt) => {
  if (opt?.nip) {
    form.nip_dokter = opt.nip;
  }
};

const submit = () => {
  clearErrors();
  processing.value = true;

  const isEdit = Boolean(props.record?.id);
  const url = isEdit
    ? `/kesehatan-orang/form-rujukan/${props.record.id}`
    : '/kesehatan-orang/form-rujukan';

  const payload = {
    ...form,
    kesehatan_orang_record_id: form.kesehatan_orang_record_id ? Number(form.kesehatan_orang_record_id) : null,
  };

  if (isEdit) {
    router.put(url, payload, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success(`Dokumen ${props.record.registration_no} berhasil diperbarui.`);
        emit('close');
      },
      onError: (err) => {
        Object.assign(errors, err);
        toast.error('Mohon periksa kembali isian yang ditandai merah.');
      },
      onFinish: () => {
        processing.value = false;
      },
    });
  } else {
    router.post(url, payload, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Dokumen Form Rujukan berhasil disimpan.');
        emit('close');
      },
      onError: (err) => {
        Object.assign(errors, err);
        toast.error('Mohon periksa kembali isian yang ditandai merah.');
      },
      onFinish: () => {
        processing.value = false;
      },
    });
  }
};
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="record ? `Edit Dokumen ${record.registration_no}` : 'Input Form Rujukan / Penolakan Rujukan'"
    maxWidth="max-w-4xl"
    :closeOnOutside="false"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
            <FileOutput class="w-5 h-5 text-[#99CC33]" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold truncate">
              {{
                form.jenis_formulir === 'penolakan'
                  ? 'Surat Pernyataan Menolak Rujukan'
                  : 'Formulir Rujukan Pasien — BKK Kelas I Bandung'
              }}
            </h2>
            <p class="text-[11px] text-teal-100/85 truncate">
              Kode Faskes. {{ form.kode_faskes || '32731200001' }} &bull; Dapat dicetak ke PDF resmi dengan tanda tangan digital
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="emit('close')"
          aria-label="Tutup form rujukan"
          title="Tutup"
          class="p-1.5 rounded-lg hover:bg-white/15 text-teal-100 hover:text-white transition cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Form Body -->
      <form ref="formScrollRef" @submit.prevent="submit" class="p-5 space-y-4 max-h-[78vh] overflow-y-auto text-xs">
        <!-- Switch Mode & Quick Patient Pull -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Jenis Formulir</label>
            <div class="grid grid-cols-2 gap-2">
              <button
                type="button"
                @click="form.jenis_formulir = 'rujukan'"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border font-bold cursor-pointer"
                :class="
                  form.jenis_formulir === 'rujukan'
                    ? 'bg-[#005851] text-white border-[#005851]'
                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-600'
                "
              >
                <FileOutput class="w-3.5 h-3.5" />
                <span>Form Rujukan</span>
              </button>
              <button
                type="button"
                @click="form.jenis_formulir = 'penolakan'"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border font-bold cursor-pointer"
                :class="
                  form.jenis_formulir === 'penolakan'
                    ? 'bg-rose-600 text-white border-rose-600'
                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-600'
                "
              >
                <FileWarning class="w-3.5 h-3.5" />
                <span>Menolak Rujukan</span>
              </button>
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
              Ambil Data dari Pasien PELATUK (Opsional)
            </label>
            <SearchableSelect
              v-model="selectedPatientId"
              :options="patientOptions"
              valueKey="idStr"
              labelKey="label"
              subtitleKey="diagnosis"
              :searchKeys="['nama', 'registration_no', 'rujuk', 'diagnosis']"
              :allowCustom="false"
              placeholder="Cari pasien PELATUK untuk isi otomatis..."
              @select="onPatientSelected"
            />
          </div>
        </div>

        <!-- Surat Metadata -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800/30 p-4 space-y-3">
          <div class="flex items-center gap-2 text-xs font-bold text-[#005851] dark:text-[#4fd1c5] uppercase tracking-wider">
            <Building2 class="w-4 h-4" />
            <span>Kop Unit Kesehatan &amp; Nomor Surat</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Induk / Wilker / Pos Kesehatan <span class="text-rose-500">*</span>
              </label>
              <select
                v-model="form.wilker"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              >
                <option v-for="w in wilkerOptions" :key="w.kode" :value="w.nama">
                  {{ w.nama }}
                </option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Kode Faskes</label>
              <input v-model="form.kode_faskes" type="text" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Tanggal Surat <span class="text-rose-500">*</span>
              </label>
              <input v-model="form.tanggal_surat" type="date" required class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>

            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Nomor Surat</label>
              <input
                v-model="form.nomor_surat"
                type="text"
                placeholder="Kosongkan untuk nomor otomatis (KO-RJ-...)"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Tempat</label>
              <input v-model="form.tempat_surat" type="text" placeholder="Bandung" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>

            <div v-if="form.jenis_formulir === 'rujukan'">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                RS / Puskesmas / Klinik Tujuan
              </label>
              <input
                v-model="form.faskes_tujuan"
                type="text"
                placeholder="Cth: RSHS Bandung / RS Immanuel"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              />
            </div>
          </div>
        </div>

        <!-- Identitas Pasien / Penandatangan -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3">
          <div class="flex items-center gap-2 text-xs font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">
            <UserCheck class="w-4 h-4" />
            <span>{{ form.jenis_formulir === 'penolakan' ? 'Identitas Pasien & Yang Membuat Pernyataan' : 'Identitas Pasien Rujukan' }}</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Nama Pasien <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="form.nama_pasien"
                type="text"
                required
                placeholder="Nama lengkap pasien"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              />
              <p v-if="errors.nama_pasien" class="text-[11px] text-rose-500 mt-1">{{ errors.nama_pasien }}</p>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">NIK</label>
              <input
                v-model="form.nik"
                type="text"
                placeholder="16 digit NIK"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Lahir &amp; Usia</label>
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
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Kelamin</label>
              <select v-model="form.jenis_kelamin" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900">
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Pekerjaan</label>
              <input v-model="form.pekerjaan" type="text" placeholder="Pekerjaan pasien" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">No. Handphone / Telepon</label>
              <input v-model="form.no_hp" type="text" placeholder="08xxxxxxxxxx" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono" />
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Alamat</label>
              <input v-model="form.alamat" type="text" placeholder="Alamat lengkap pasien" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900" />
            </div>
          </div>

          <!-- Extra Fields Specific to Menolak Rujukan -->
          <div
            v-if="form.jenis_formulir === 'penolakan'"
            class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200 dark:border-slate-700"
          >
            <div>
              <label class="block font-semibold text-rose-700 dark:text-rose-300 mb-1">
                Selaku Hubungan dalam Pernyataan
              </label>
              <select
                v-model="form.hubungan_pernyataan"
                class="w-full px-3 py-2 rounded-lg border border-rose-300 dark:border-rose-700 bg-white dark:bg-slate-900 font-semibold"
              >
                <option v-for="h in hubunganOptions" :key="h" :value="h">
                  {{ h }}
                </option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-rose-700 dark:text-rose-300 mb-1">
                Nama Yang Membuat Pernyataan
              </label>
              <input
                v-model="form.nama_penandatangan"
                type="text"
                placeholder="Nama penandatangan pernyataan penolakan"
                class="w-full px-3 py-2 rounded-lg border border-rose-300 dark:border-rose-700 bg-white dark:bg-slate-900"
              />
            </div>

            <div class="sm:col-span-2 rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/30 p-3 text-rose-800 dark:text-rose-200 text-[11px] leading-relaxed">
              <div class="font-extrabold flex items-center gap-1.5 mb-1">
                <ShieldAlert class="w-4 h-4" />
                <span>PERNYATAAN: MENOLAK DIRUJUK</span>
              </div>
              Menyatakan dengan sesungguhnya selaku <strong>{{ form.hubungan_pernyataan }}</strong> telah mendapatkan penjelasan tentang penyakit dan rencana rujukan oleh dokter BKK, menyatakan <strong>MENOLAK DIRUJUK</strong>. Segala akibat dan resiko yang akan terjadi menjadi tanggung jawab kami.
            </div>
          </div>
        </div>

        <!-- Klinis & Diagnosa -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800/30 p-4 space-y-3">
          <div class="flex items-center gap-2 text-xs font-bold text-[#005851] dark:text-[#4fd1c5] uppercase tracking-wider">
            <ClipboardList class="w-4 h-4" />
            <span>{{ form.jenis_formulir === 'rujukan' ? 'Hasil Pemeriksaan, Diagnosa Kerja & Terapi' : 'Diagnosa Terkait Penolakan Rujukan' }}</span>
          </div>

          <div v-if="form.jenis_formulir === 'rujukan'" class="space-y-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Hasil Anamnesa / Pemeriksaan Fisik / Pemeriksaan Penunjang
              </label>
              <textarea
                v-model="form.hasil_pemeriksaan"
                rows="3"
                placeholder="Ringkasan keluhan, TTV, dan temuan pemeriksaan fisik/penunjang..."
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              ></textarea>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Mohon Bantuan Pemeriksaan dan Pengendalian Lebih Lanjut
              </label>
              <input
                v-model="form.permintaan_bantuan"
                type="text"
                placeholder="Cth: Pemeriksaan spesialis / lab penunjang / rawat inap / tatalaksana lanjutan"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Kode ICD-10 (Opsional)</label>
              <SearchableSelect
                v-model="form.icd_10"
                :options="ICD10_OPTIONS"
                remoteUrl="/kesehatan-orang/icd10-search"
                valueKey="code"
                labelKey="label"
                :searchKeys="['code', 'diagnosis', 'label']"
                :uppercaseValue="true"
                placeholder="Cari kode ICD-10 / diagnosa..."
                @select="onIcd10Select"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Diagnosa Kerja</label>
              <input
                v-model="form.diagnosa_kerja"
                type="text"
                placeholder="Diagnosa kerja / indikasi rujukan"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
              />
            </div>
          </div>

          <div v-if="form.jenis_formulir === 'rujukan'">
            <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">Terapi yang Telah Diberikan</label>
            <textarea
              v-model="form.terapi_diberikan"
              rows="2"
              placeholder="Obat dan tindakan awal yang sudah diberikan sebelum dirujuk"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900"
            ></textarea>
          </div>
        </div>

        <!-- Dokter Pemeriksa & Tanda Tangan -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3">
          <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider">
            <Stethoscope class="w-4 h-4 text-[#005851] dark:text-[#4fd1c5]" />
            <span>Dokter Pemeriksa &amp; Tanda Tangan</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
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
                placeholder="Cari nama atau jabatan Dokter..."
                @select="onDoctorSelect"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">NIP Dokter</label>
              <input
                v-model="form.nip_dokter"
                type="text"
                placeholder="Terisi otomatis saat memilih Dokter DUK"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 font-mono"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
            <SignatureCanvasBox
              v-model="form.ttd_dokter"
              label="Tanda Tangan Dokter Pemeriksa"
              :subtitle="form.dokter_pemeriksa || 'Dokter Pemeriksa'"
            />

            <SignatureCanvasBox
              v-if="form.jenis_formulir === 'penolakan'"
              v-model="form.ttd_pembuat_pernyataan"
              label="Tanda Tangan Yang Membuat Pernyataan"
              :subtitle="form.nama_penandatangan || form.nama_pasien || 'Pasien / Wali'"
            />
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
            <span>{{ processing.value ? 'Menyimpan...' : record ? 'Simpan Perubahan' : 'Simpan Dokumen' }}</span>
          </button>
        </div>
      </form>
    </div>
  </ClinicalModal>
</template>
