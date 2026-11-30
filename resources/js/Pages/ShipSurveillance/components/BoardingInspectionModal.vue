<script setup>
import { ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import ClinicalModal from '@/Components/ClinicalModal.vue';
import SignatureCanvasBox from './SignatureCanvasBox.vue';
import {
  BOARDING_FORM_TYPES,
  DOKUMEN_KESEHATAN_ROWS,
  HYGIENE_GROUPS,
  OBAT_P3K_ROWS,
  KUTU_BUSUK_ITEMS,
  KUTU_BUSUK_LOKASI_OPTIONS,
  JENAZAH_MUATAN_OPTIONS,
  JENAZAH_DOCUMENT_ITEMS,
  createDefaultPayload,
} from '../utils/boardingSchemas';
import {
  Ship,
  X,
  ClipboardCheck,
  MapPin,
  Camera,
  CheckCheck,
  Plus,
  Trash2,
} from 'lucide-vue-next';

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  editingRecord: {
    type: Object,
    default: null,
  },
  prefillArrival: {
    type: Object,
    default: null,
  },
  initialFormType: {
    type: String,
    default: 'dokumen_kesehatan',
  },
  arrivalOptions: {
    type: Array,
    default: () => [],
  },
  ports: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['close']);

const page = usePage();
const todayStr = new Date().toISOString().slice(0, 10);

const form = ref({
  ship_health_surveillance_id: '',
  form_type: 'dokumen_kesehatan',
  nama_kapal: '',
  bendera: 'Indonesia',
  besar_kapal_grt: 0,
  tanda_pendaftaran_imo: '',
  pemilik_kapal: '',
  agen_kapal: '',
  nama_kapten: '',
  pelabuhan_asal: '',
  pelabuhan_tujuan: '',
  pelabuhan_pemeriksaan: 'Wilayah Kerja Indramayu',
  tanggal_tiba: todayStr,
  tanggal_tujuan: '',
  tanggal_diperiksa: todayStr,
  jam_diperiksa: new Date().toTimeString().slice(0, 5),
  abk_asing: 0,
  abk_ri: 0,
  penumpang_asing: 0,
  penumpang_ri: 0,
  kota_pemeriksaan: 'Indramayu',
  nama_pemeriksa: '',
  nip_pemeriksa: '',
  ttd_pemeriksa: '',
  ttd_nahkoda: '',
  latitude: -6.3276,
  longitude: 108.3249,
  lokasi_geotag: '',
  payload: createDefaultPayload('dokumen_kesehatan'),
});

const selectedFiles = ref([]);
const isSubmitting = ref(false);

const applyArrivalData = (arrival) => {
  if (!arrival) return;
  form.value.ship_health_surveillance_id = arrival.id;
  form.value.nama_kapal = arrival.nama_kapal || form.value.nama_kapal;
  form.value.bendera = arrival.origin_country || form.value.bendera || 'Indonesia';
  form.value.besar_kapal_grt = arrival.gross_tonnage ?? form.value.besar_kapal_grt;
  form.value.pelabuhan_asal = arrival.datang_dari || form.value.pelabuhan_asal;
  form.value.pelabuhan_pemeriksaan = arrival.pelabuhan || form.value.pelabuhan_pemeriksaan;
  form.value.pelabuhan_tujuan = arrival.pelabuhan || form.value.pelabuhan_tujuan;
  form.value.tanggal_tiba = arrival.tanggal_kedatangan || form.value.tanggal_tiba;
  form.value.abk_ri = arrival.jml_crew ?? form.value.abk_ri;
  form.value.lokasi_geotag = arrival.pelabuhan || form.value.lokasi_geotag;
  if (form.value.form_type === 'obat_p3k' && form.value.payload?.kesehatan_abk) {
    form.value.payload.kesehatan_abk.jml_abk = arrival.jml_crew || 0;
    form.value.payload.kesehatan_abk.abk_sehat = arrival.jml_crew || 0;
  }
  if (form.value.form_type === 'izin_jenazah' && form.value.payload) {
    if (!form.value.payload.berangkat_dari) {
      form.value.payload.berangkat_dari = arrival.datang_dari || '';
    }
    if (!form.value.payload.tujuan_ke) {
      form.value.payload.tujuan_ke = arrival.pelabuhan || '';
    }
  }
};

const initFormState = () => {
  selectedFiles.value = [];
  const defaultOfficer = page?.props?.auth?.user?.name || '';

  if (props.editingRecord) {
    const rec = props.editingRecord;
    const basePayload = createDefaultPayload(rec.form_type, (rec.abk_asing || 0) + (rec.abk_ri || 0));
    const mergedPayload = { ...basePayload, ...(rec.payload || {}) };
    if (rec.form_type === 'izin_jenazah') {
      mergedPayload.kelengkapan_dokumen = {
        ...basePayload.kelengkapan_dokumen,
        ...(rec.payload?.kelengkapan_dokumen || {}),
      };
    }
    form.value = {
      ship_health_surveillance_id: rec.ship_health_surveillance_id || '',
      form_type: rec.form_type,
      nama_kapal: rec.nama_kapal || '',
      bendera: rec.bendera || '',
      besar_kapal_grt: rec.besar_kapal_grt || 0,
      tanda_pendaftaran_imo: rec.tanda_pendaftaran_imo || '',
      pemilik_kapal: rec.pemilik_kapal || '',
      agen_kapal: rec.agen_kapal || '',
      nama_kapten: rec.nama_kapten || '',
      pelabuhan_asal: rec.pelabuhan_asal || '',
      pelabuhan_tujuan: rec.pelabuhan_tujuan || '',
      pelabuhan_pemeriksaan: rec.pelabuhan_pemeriksaan || 'Wilayah Kerja Indramayu',
      tanggal_tiba: rec.tanggal_tiba || '',
      tanggal_tujuan: rec.tanggal_tujuan || '',
      tanggal_diperiksa: rec.tanggal_diperiksa || todayStr,
      jam_diperiksa: rec.jam_diperiksa || '',
      abk_asing: rec.abk_asing || 0,
      abk_ri: rec.abk_ri || 0,
      penumpang_asing: rec.penumpang_asing || 0,
      penumpang_ri: rec.penumpang_ri || 0,
      kota_pemeriksaan: rec.kota_pemeriksaan || 'Indramayu',
      nama_pemeriksa: rec.nama_pemeriksa || defaultOfficer,
      nip_pemeriksa: rec.nip_pemeriksa || '',
      ttd_pemeriksa: rec.ttd_pemeriksa || '',
      ttd_nahkoda: rec.ttd_nahkoda || '',
      latitude: rec.latitude ?? -6.3276,
      longitude: rec.longitude ?? 108.3249,
      lokasi_geotag: rec.lokasi_geotag || '',
      payload: mergedPayload,
    };
    return;
  }

  const targetType = props.initialFormType || 'dokumen_kesehatan';
  const crewCount = props.prefillArrival?.jml_crew || 0;
  form.value = {
    ship_health_surveillance_id: '',
    form_type: targetType,
    nama_kapal: '',
    bendera: 'Indonesia',
    besar_kapal_grt: 0,
    tanda_pendaftaran_imo: '',
    pemilik_kapal: '',
    agen_kapal: '',
    nama_kapten: '',
    pelabuhan_asal: '',
    pelabuhan_tujuan: '',
    pelabuhan_pemeriksaan: props.ports?.[0] || 'Wilayah Kerja Indramayu',
    tanggal_tiba: todayStr,
    tanggal_tujuan: '',
    tanggal_diperiksa: todayStr,
    jam_diperiksa: new Date().toTimeString().slice(0, 5),
    abk_asing: 0,
    abk_ri: 0,
    penumpang_asing: 0,
    penumpang_ri: 0,
    kota_pemeriksaan: 'Indramayu',
    nama_pemeriksa: defaultOfficer,
    nip_pemeriksa: '',
    ttd_pemeriksa: '',
    ttd_nahkoda: '',
    latitude: -6.3276,
    longitude: 108.3249,
    lokasi_geotag: props.ports?.[0] || 'Wilayah Kerja Indramayu',
    payload: createDefaultPayload(targetType, crewCount),
  };

  if (props.prefillArrival) {
    applyArrivalData(props.prefillArrival);
  }
};

watch(
  () => [props.open, props.editingRecord, props.prefillArrival, props.initialFormType],
  ([isOpen]) => {
    if (isOpen) {
      initFormState();
    }
  }
);

const switchFormType = (type) => {
  if (props.editingRecord) return;
  form.value.form_type = type;
  const totalCrew = Number(form.value.abk_asing || 0) + Number(form.value.abk_ri || 0);
  const nextPayload = createDefaultPayload(type, totalCrew);
  if (type === 'izin_jenazah') {
    nextPayload.berangkat_dari = form.value.pelabuhan_asal || '';
    nextPayload.tujuan_ke = form.value.pelabuhan_tujuan || form.value.pelabuhan_pemeriksaan || '';
  }
  form.value.payload = nextPayload;
};

const onSelectArrival = (idVal) => {
  const found = props.arrivalOptions.find((a) => String(a.id) === String(idVal));
  if (found) {
    applyArrivalData(found);
  }
};

const detectDeviceGps = () => {
  if (typeof navigator === 'undefined' || !navigator.geolocation) {
    toast.error('Peramban tidak mendukung deteksi GPS.');
    return;
  }
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      form.value.latitude = Number(pos.coords.latitude.toFixed(6));
      form.value.longitude = Number(pos.coords.longitude.toFixed(6));
      toast.success('Titik koordinat GPS perangkat diperbarui.');
    },
    () => toast.error('Gagal mengambil GPS perangkat. Pastikan izin lokasi aktif.'),
    { enableHighAccuracy: true, timeout: 8000 }
  );
};

const handleFilePick = (e) => {
  const files = Array.from(e.target.files || []).filter((f) => f.type.startsWith('image/'));
  selectedFiles.value = [...selectedFiles.value, ...files];
  e.target.value = '';
};

const removePickedFile = (idx) => {
  selectedFiles.value.splice(idx, 1);
};

// Smart helpers for rapid officer filling
const markAllHygieneV = () => {
  HYGIENE_GROUPS.forEach((g) => {
    g.items.forEach((it) => {
      form.value.payload.pengamatan[it.key].nilai = 'V';
    });
  });
};

const markAllObatMemenuhi = () => {
  OBAT_P3K_ROWS.filter((r) => !r.header).forEach((r) => {
    form.value.payload.items[r.key] = {
      jumlah: 'cukup',
      exp_date: 'ya',
      kondisi: 'baik',
      petunjuk: 'ada',
    };
  });
};

const markAllKutuNihil = () => {
  KUTU_BUSUK_ITEMS.forEach((it) => {
    form.value.payload.items[it.no].ditemukan = 'tidak';
  });
};

const addMuatanRow = () => {
  form.value.payload.muatan_rows.push({ bongkar: '', muat: '', pemilik: '' });
};

const removeMuatanRow = (idx) => {
  if (form.value.payload.muatan_rows.length > 1) {
    form.value.payload.muatan_rows.splice(idx, 1);
  }
};

const submitForm = () => {
  if (!form.value.nama_kapal.trim() || !form.value.nama_pemeriksa.trim()) {
    toast.error('Nama Kapal dan Nama Petugas Pemeriksa wajib diisi.');
    return;
  }

  if (form.value.form_type === 'izin_jenazah' && !form.value.payload?.nama?.trim()) {
    toast.error('Nama Lengkap Jenazah / Abu / Kerangka wajib diisi.');
    return;
  }

  if (form.value.form_type === 'dokumen_kesehatan' && form.value.payload?.petugas_pemeriksa?.[0]) {
    if (!form.value.payload.petugas_pemeriksa[0].nama) {
      form.value.payload.petugas_pemeriksa[0].nama = form.value.nama_pemeriksa;
      form.value.payload.petugas_pemeriksa[0].nip = form.value.nip_pemeriksa;
    }
  }

  isSubmitting.value = true;
  const fd = new FormData();
  Object.entries(form.value).forEach(([k, v]) => {
    if (k === 'payload') {
      fd.append('payload', JSON.stringify(v));
    } else if (v !== null && v !== undefined && v !== '') {
      fd.append(k, v);
    }
  });

  selectedFiles.value.forEach((file) => {
    fd.append('foto_dokumentasi[]', file);
    fd.append(
      'foto_kategori[]',
      form.value.form_type === 'izin_jenazah'
        ? 'Peti Jenazah & Dokumen Persyaratan'
        : `Dokumentasi ${form.value.form_type}`
    );
  });

  const isEdit = Boolean(props.editingRecord?.id);
  const url = isEdit
    ? `/ship-surveillance/boarding-inspections/${props.editingRecord.id}`
    : '/ship-surveillance/boarding-inspections';

  if (isEdit) {
    fd.append('_method', 'PUT');
  }

  router.post(url, fd, {
    preserveScroll: true,
    forceFormData: true,
    onSuccess: () => {
      toast.success(isEdit ? 'Data pemeriksaan kapal diperbarui' : 'Formulir pemeriksaan kapal TANGKAP tersimpan');
      emit('close');
    },
    onError: (errors) => {
      const firstErr = Object.values(errors || {})[0];
      toast.error(firstErr || 'Gagal menyimpan formulir pemeriksaan kapal');
    },
    onFinish: () => {
      isSubmitting.value = false;
    },
  });
};
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="editingRecord ? `Edit Pemeriksaan Kapal • ${editingRecord.registration_no}` : 'Input Formulir Pemeriksaan Kapal (TANGKAP)'"
    max-width="max-w-5xl"
    overlay-class="z-50 bg-slate-950/75 backdrop-blur-sm"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-[#111820] rounded-2xl w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden">
      <!-- Header -->
      <div class="px-5 py-3.5 bg-[#004640] text-white flex items-center justify-between border-b border-emerald-950/30">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
            <ClipboardCheck class="w-4 h-4 text-[#99CC33]" />
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold truncate">
              {{ editingRecord ? `Edit Pemeriksaan • ${editingRecord.registration_no}` : 'Formulir Pemeriksaan Lapangan Kapal TANGKAP' }}
            </h3>
            <p class="text-[11px] text-emerald-100/80 truncate">
              Supervisi Dokumen Kesehatan, Hygiene Sanitasi, Obat P3K &amp; ABK, Survey Kutu Busuk, serta Izin Angkut Jenazah
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="emit('close')"
          aria-label="Tutup modal pemeriksaan kapal"
          title="Tutup"
          class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Body -->
      <div class="p-5 overflow-y-auto space-y-5 text-xs">
        <!-- Form Selector + Auto-fill from MDH Arrival -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800">
          <div>
            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1.5">
              Tautkan dengan Kedatangan Kapal TANGKAP (Auto-fill Identitas):
            </label>
            <select
              v-model="form.ship_health_surveillance_id"
              @change="onSelectArrival(form.ship_health_surveillance_id)"
              class="clinical-input w-full"
            >
              <option value="">-- Input Manual / Tidak Ditautkan --</option>
              <option v-for="arr in arrivalOptions" :key="arr.id" :value="arr.id">
                {{ arr.nama_kapal }} ({{ arr.registration_no }} • {{ arr.pelabuhan }})
              </option>
            </select>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1.5">
              Jenis Formulir Pemeriksaan:
            </label>
            <div class="grid grid-cols-2 gap-1.5">
              <button
                v-for="(ft, idx) in BOARDING_FORM_TYPES"
                :key="ft.id"
                type="button"
                :disabled="Boolean(editingRecord)"
                @click="switchFormType(ft.id)"
                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border text-left transition cursor-pointer disabled:cursor-not-allowed"
                :class="[
                  idx === BOARDING_FORM_TYPES.length - 1 && BOARDING_FORM_TYPES.length % 2 === 1 ? 'col-span-2' : '',
                  form.form_type === ft.id
                    ? 'bg-[#005851] text-white border-[#005851]'
                    : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-[#00A99D]',
                ]"
              >
                {{ ft.shortLabel }}
              </button>
            </div>
          </div>
        </div>

        <!-- Identitas Umum Kapal -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
          <div class="px-4 py-2 bg-slate-100 dark:bg-slate-800/70 font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
            <Ship class="w-3.5 h-3.5 text-[#00A99D]" />
            <span>Identitas Umum Kapal &amp; Pelayaran</span>
          </div>
          <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Nama Kapal *</label>
              <input v-model="form.nama_kapal" type="text" placeholder="Contoh: MT. DDELPHINUS 12" class="clinical-input w-full" required />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Nama Kapten / Master</label>
              <input v-model="form.nama_kapten" type="text" placeholder="CAPT. LE VAN DUAN" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Bendera</label>
              <input v-model="form.bendera" type="text" placeholder="Indonesia / Panama" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Besar Kapal (GRT / GT)</label>
              <input v-model.number="form.besar_kapal_grt" type="number" min="0" class="clinical-input w-full font-mono" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Tanda Pendaftaran / IMO</label>
              <input v-model="form.tanda_pendaftaran_imo" type="text" placeholder="9359375" class="clinical-input w-full font-mono" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Pemilik Kapal</label>
              <input v-model="form.pemilik_kapal" type="text" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Agen Kapal</label>
              <input v-model="form.agen_kapal" type="text" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Pelabuhan Pemeriksaan</label>
              <input v-model="form.pelabuhan_pemeriksaan" list="tangkapPortList" type="text" class="clinical-input w-full" />
              <datalist id="tangkapPortList">
                <option v-for="p in ports" :key="p" :value="p" />
              </datalist>
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Pelabuhan Asal</label>
              <input v-model="form.pelabuhan_asal" type="text" placeholder="PENGERANG, MALAYSIA" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Pelabuhan Tujuan</label>
              <input v-model="form.pelabuhan_tujuan" type="text" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Tanggal Tiba</label>
              <input v-model="form.tanggal_tiba" type="date" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Tgl &amp; Jam Diperiksa *</label>
              <div class="flex gap-1.5">
                <input v-model="form.tanggal_diperiksa" type="date" class="clinical-input flex-1" required />
                <input v-model="form.jam_diperiksa" type="time" class="clinical-input w-24" />
              </div>
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">ABK Asing / RI</label>
              <div class="flex gap-1.5">
                <input v-model.number="form.abk_asing" type="number" min="0" placeholder="Asing" class="clinical-input w-1/2" />
                <input v-model.number="form.abk_ri" type="number" min="0" placeholder="RI" class="clinical-input w-1/2" />
              </div>
            </div>
            <div>
              <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Penumpang Asing / RI</label>
              <div class="flex gap-1.5">
                <input v-model.number="form.penumpang_asing" type="number" min="0" placeholder="Asing" class="clinical-input w-1/2" />
                <input v-model.number="form.penumpang_ri" type="number" min="0" placeholder="RI" class="clinical-input w-1/2" />
              </div>
            </div>
          </div>
        </div>

        <!-- ==================== FORM 1: DOKUMEN KESEHATAN KAPAL ==================== -->
        <div v-if="form.form_type === 'dokumen_kesehatan'" class="space-y-4">
          <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2 bg-sky-50 dark:bg-sky-950/40 font-bold text-sky-900 dark:text-sky-200">
              B. Checklist Dokumen Kesehatan &amp; Fasilitas Medik Kapal (Poin 1 – 13)
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-[11px]">
                    <th class="px-3 py-2 w-10 text-center">No</th>
                    <th class="px-3 py-2">Jenis Dokumen &amp; Rincian</th>
                    <th class="px-3 py-2 w-36 text-center">Kondisi</th>
                    <th class="px-3 py-2 w-56">Keterangan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <template v-for="row in DOKUMEN_KESEHATAN_ROWS" :key="row.key">
                    <tr v-if="row.headerOnly" class="bg-slate-100/70 dark:bg-slate-800/50 font-bold">
                      <td class="px-3 py-2 text-center">{{ row.no }}</td>
                      <td colspan="3" class="px-3 py-2">{{ row.label }}</td>
                    </tr>
                    <tr v-else>
                      <td class="px-3 py-2 text-center font-mono">{{ row.no }}</td>
                      <td class="px-3 py-2 space-y-1.5">
                        <div class="font-semibold text-slate-800 dark:text-slate-100">{{ row.label }}</div>
                        <div v-if="row.hasMeta" class="grid grid-cols-1 sm:grid-cols-3 gap-1.5">
                          <input
                            v-model="form.payload.dokumen[row.key].tempat_terbit"
                            type="text"
                            placeholder="Tempat terbit"
                            class="clinical-input py-1 px-2 text-[11px]"
                          />
                          <input
                            v-model="form.payload.dokumen[row.key].tanggal_terbit"
                            type="date"
                            title="Tanggal terbit"
                            class="clinical-input py-1 px-2 text-[11px]"
                          />
                          <input
                            v-if="row.hasExp"
                            v-model="form.payload.dokumen[row.key].berlaku_sd"
                            type="date"
                            title="Berlaku s.d."
                            class="clinical-input py-1 px-2 text-[11px]"
                          />
                        </div>
                        <div v-if="row.subToggle" class="flex items-center gap-3 text-[11px]">
                          <label v-for="opt in row.subToggle" :key="opt" class="inline-flex items-center gap-1 cursor-pointer">
                            <input
                              type="radio"
                              :name="`sub_${row.key}`"
                              :value="opt"
                              v-model="form.payload.dokumen[row.key].kondisi_berlaku"
                            />
                            <span>{{ opt }}</span>
                          </label>
                        </div>
                      </td>
                      <td class="px-3 py-2 text-center">
                        <div class="inline-flex items-center gap-2">
                          <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" :name="`doc_${row.key}`" value="ada" v-model="form.payload.dokumen[row.key].status" />
                            <span>Ada</span>
                          </label>
                          <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" :name="`doc_${row.key}`" value="tidak_ada" v-model="form.payload.dokumen[row.key].status" />
                            <span>Tidak</span>
                          </label>
                        </div>
                      </td>
                      <td class="px-3 py-2">
                        <input
                          v-model="form.payload.dokumen[row.key].keterangan"
                          type="text"
                          placeholder="Alasan bila tidak ada / ket."
                          class="clinical-input w-full py-1 px-2 text-[11px]"
                        />
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
            <div>
              <div class="font-bold text-slate-800 dark:text-slate-100 mb-2">C. Rekomendasi Penerbitan:</div>
              <div class="flex gap-3">
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="phqc" v-model="form.payload.rekomendasi_dokumen" />
                  <span class="font-bold">DITERBITKAN PHQC</span>
                </label>
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="cop" v-model="form.payload.rekomendasi_dokumen" />
                  <span class="font-bold">DITERBITKAN COP</span>
                </label>
              </div>
            </div>
            <div class="space-y-1.5">
              <div class="font-bold text-slate-800 dark:text-slate-100">Tim Petugas Pemeriksa (Opsional hingga 3):</div>
              <div v-for="(pt, pIdx) in form.payload.petugas_pemeriksa" :key="pIdx" class="flex gap-2">
                <input v-model="pt.nama" type="text" :placeholder="`Nama Petugas ${pIdx + 1}`" class="clinical-input w-1/2 py-1 px-2 text-[11px]" />
                <input v-model="pt.nip" type="text" :placeholder="`NIP Petugas ${pIdx + 1}`" class="clinical-input w-1/2 py-1 px-2 text-[11px]" />
              </div>
            </div>
          </div>
        </div>

        <!-- ==================== FORM 2: HYGIENE SANITASI KAPAL ==================== -->
        <div v-else-if="form.form_type === 'hygiene_sanitasi'" class="space-y-4">
          <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2 bg-emerald-50 dark:bg-emerald-950/40 font-bold text-emerald-900 dark:text-emerald-200 flex items-center justify-between">
              <span>III. Pengamatan Hygiene Sanitasi Kapal (V = Sesuai, X = Tidak Sesuai)</span>
              <button type="button" @click="markAllHygieneV" class="clinical-btn-secondary py-1 px-2.5 text-[11px]">
                <CheckCheck class="w-3.5 h-3.5" />
                <span>Tandai Semua V</span>
              </button>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-[11px]">
                    <th class="px-3 py-2 w-10 text-center">No</th>
                    <th class="px-3 py-2">Pengamatan Yang Dilakukan</th>
                    <th class="px-3 py-2 w-28 text-center">Nilai (V / X)</th>
                    <th class="px-3 py-2 w-60">Keterangan / Remarks</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <template v-for="grp in HYGIENE_GROUPS" :key="grp.no">
                    <tr class="bg-slate-100/70 dark:bg-slate-800/50 font-bold">
                      <td class="px-3 py-2 text-center">{{ grp.no }}</td>
                      <td colspan="3" class="px-3 py-2">{{ grp.title }}</td>
                    </tr>
                    <tr v-for="it in grp.items" :key="it.key">
                      <td class="px-3 py-2"></td>
                      <td class="px-3 py-2">{{ it.label }}</td>
                      <td class="px-3 py-2 text-center">
                        <div class="inline-flex gap-3 font-bold">
                          <label class="inline-flex items-center gap-1 cursor-pointer text-emerald-700">
                            <input type="radio" :name="`hyg_${it.key}`" value="V" v-model="form.payload.pengamatan[it.key].nilai" />
                            <span>V</span>
                          </label>
                          <label class="inline-flex items-center gap-1 cursor-pointer text-rose-600">
                            <input type="radio" :name="`hyg_${it.key}`" value="X" v-model="form.payload.pengamatan[it.key].nilai" />
                            <span>X</span>
                          </label>
                        </div>
                      </td>
                      <td class="px-3 py-2">
                        <input v-model="form.payload.pengamatan[it.key].keterangan" type="text" placeholder="Keterangan..." class="clinical-input w-full py-1 px-2 text-[11px]" />
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
              <div class="font-bold mb-2">Kesimpulan Hasil Observasi:</div>
              <div class="flex gap-3">
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="baik" v-model="form.payload.kesimpulan" />
                  <span class="font-bold text-emerald-700">BAIK (Good)</span>
                </label>
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="tidak_baik" v-model="form.payload.kesimpulan" />
                  <span class="font-bold text-rose-600">TIDAK BAIK (Not Good)</span>
                </label>
              </div>
            </div>

            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 space-y-2">
              <div class="flex items-center justify-between">
                <span class="font-bold">IV. Muatan / Cargo:</span>
                <button type="button" @click="addMuatanRow" class="clinical-btn-secondary py-1 px-2 text-[11px]">
                  <Plus class="w-3 h-3" />
                  <span>Tambah Baris</span>
                </button>
              </div>
              <div v-for="(mr, mIdx) in form.payload.muatan_rows" :key="mIdx" class="flex items-center gap-1.5">
                <input v-model="mr.bongkar" type="text" placeholder="Bongkar / Jml" class="clinical-input w-1/3 py-1 px-2 text-[11px]" />
                <input v-model="mr.muat" type="text" placeholder="Muat / Jml" class="clinical-input w-1/3 py-1 px-2 text-[11px]" />
                <input v-model="mr.pemilik" type="text" placeholder="Pemilik Barang" class="clinical-input w-1/3 py-1 px-2 text-[11px]" />
                <button
                  v-if="form.payload.muatan_rows.length > 1"
                  type="button"
                  @click="removeMuatanRow(mIdx)"
                  aria-label="Hapus baris muatan"
                  class="p-1 text-rose-500 cursor-pointer"
                >
                  <Trash2 class="w-3.5 h-3.5" />
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- ==================== FORM 3: OBAT P3K & KESEHATAN ABK ==================== -->
        <div v-else-if="form.form_type === 'obat_p3k'" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50">
            <div>
              <div class="font-bold mb-1.5">1. Tempat Penyimpanan (Box of Medicine):</div>
              <div class="flex gap-4">
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                  <input type="radio" value="ada" v-model="form.payload.tempat_penyimpanan" />
                  <span>Ada / Yes</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                  <input type="radio" value="tidak" v-model="form.payload.tempat_penyimpanan" />
                  <span>Tidak / No</span>
                </label>
              </div>
            </div>
            <div>
              <div class="font-bold mb-1.5">2. Kondisi Tempat Box Obat:</div>
              <div class="flex flex-wrap gap-3">
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                  <input type="checkbox" v-model="form.payload.box_obat.protect_from_light" />
                  <span>Tidak Terkena Sinar Matahari</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                  <input type="checkbox" v-model="form.payload.box_obat.easy_to_reach" />
                  <span>Mudah Dijangkau</span>
                </label>
              </div>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2 bg-rose-50 dark:bg-rose-950/40 font-bold text-rose-900 dark:text-rose-200 flex items-center justify-between">
              <span>3. Daftar Obat dan Alat Kesehatan (Poin a – i)</span>
              <button type="button" @click="markAllObatMemenuhi" class="clinical-btn-secondary py-1 px-2.5 text-[11px]">
                <CheckCheck class="w-3.5 h-3.5" />
                <span>Tandai Semua Memenuhi</span>
              </button>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-[11px]">
                    <th class="px-3 py-2 w-10 text-center">No</th>
                    <th class="px-3 py-2">Jenis Obat / Alat Kesehatan</th>
                    <th class="px-3 py-2 text-center">Jumlah</th>
                    <th class="px-3 py-2 text-center">Exp Date</th>
                    <th class="px-3 py-2 text-center">Kondisi</th>
                    <th class="px-3 py-2 text-center">Petunjuk</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <template v-for="or in OBAT_P3K_ROWS" :key="`${or.code}_${or.label}`">
                    <tr v-if="or.header" class="bg-slate-100/70 dark:bg-slate-800/50 font-bold">
                      <td class="px-3 py-1.5 text-center">{{ or.code }}</td>
                      <td colspan="5" class="px-3 py-1.5">{{ or.label }}</td>
                    </tr>
                    <tr v-else>
                      <td class="px-3 py-1.5 text-center">{{ or.code }}</td>
                      <td class="px-3 py-1.5">{{ or.label }}</td>
                      <td class="px-3 py-1.5 text-center">
                        <select v-model="form.payload.items[or.key].jumlah" class="clinical-input py-1 px-1.5 text-[11px] w-24">
                          <option value="cukup">Cukup</option>
                          <option value="tidak">Tidak</option>
                        </select>
                      </td>
                      <td class="px-3 py-1.5 text-center">
                        <select v-model="form.payload.items[or.key].exp_date" class="clinical-input py-1 px-1.5 text-[11px] w-20">
                          <option value="ya">Ya (Aman)</option>
                          <option value="tidak">Exp</option>
                        </select>
                      </td>
                      <td class="px-3 py-1.5 text-center">
                        <select v-model="form.payload.items[or.key].kondisi" class="clinical-input py-1 px-1.5 text-[11px] w-20">
                          <option value="baik">Baik</option>
                          <option value="tidak">Rusak</option>
                        </select>
                      </td>
                      <td class="px-3 py-1.5 text-center">
                        <select v-model="form.payload.items[or.key].petunjuk" class="clinical-input py-1 px-1.5 text-[11px] w-20">
                          <option value="ada">Ada</option>
                          <option value="tidak">Tidak</option>
                        </select>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
            <div>
              <div class="font-bold mb-1.5">B. Kesehatan ABK (Total / Sehat / Sakit):</div>
              <div class="grid grid-cols-3 gap-1.5">
                <input v-model.number="form.payload.kesehatan_abk.jml_abk" type="number" min="0" placeholder="Total" class="clinical-input py-1 px-2" />
                <input v-model.number="form.payload.kesehatan_abk.abk_sehat" type="number" min="0" placeholder="Sehat" class="clinical-input py-1 px-2" />
                <input v-model.number="form.payload.kesehatan_abk.abk_sakit" type="number" min="0" placeholder="Sakit" class="clinical-input py-1 px-2" />
              </div>
            </div>
            <div>
              <div class="font-bold mb-1.5">Penumpang (Total / Sehat / Sakit) &amp; Vaksinasi:</div>
              <div class="grid grid-cols-3 gap-1.5 mb-1.5">
                <input v-model.number="form.payload.kesehatan_abk.jml_penumpang" type="number" min="0" placeholder="Total" class="clinical-input py-1 px-2" />
                <input v-model.number="form.payload.kesehatan_abk.penumpang_sehat" type="number" min="0" placeholder="Sehat" class="clinical-input py-1 px-2" />
                <input v-model.number="form.payload.kesehatan_abk.penumpang_sakit" type="number" min="0" placeholder="Sakit" class="clinical-input py-1 px-2" />
              </div>
              <select v-model="form.payload.kesehatan_abk.vaccination" class="clinical-input py-1 px-2 w-full">
                <option value="ada">Vaccination Document: Ada / Yes</option>
                <option value="tidak">Vaccination Document: Tidak / No</option>
              </select>
            </div>
            <div>
              <div class="font-bold mb-1.5">C. Rekomendasi Sertifikat P3K:</div>
              <div class="space-y-1.5">
                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="diterbitkan" v-model="form.payload.rekomendasi_p3k" />
                  <span class="font-bold text-emerald-700">Diterbitkan Sertifikat P3K</span>
                </label>
                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="tidak_diterbitkan" v-model="form.payload.rekomendasi_p3k" />
                  <span class="font-bold text-rose-600">Tidak Diterbitkan Sertifikat P3K</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- ==================== FORM 4: SURVEY VISUAL KUTU BUSUK ==================== -->
        <div v-else-if="form.form_type === 'kutu_busuk'" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50">
            <div>
              <label class="block font-bold mb-1">Kategori Lokasi:</label>
              <select v-model="form.payload.kategori_lokasi" class="clinical-input w-full">
                <option value="kapal">Kapal</option>
                <option value="pesawat">Pesawat</option>
                <option value="rumah_bangunan">Rumah / Bangunan</option>
              </select>
            </div>
            <div>
              <label class="block font-bold mb-1">Area Lokasi Spesifik:</label>
              <select v-model="form.payload.lokasi_spesifik" class="clinical-input w-full">
                <option v-for="loc in KUTU_BUSUK_LOKASI_OPTIONS" :key="loc" :value="loc">{{ loc }}</option>
              </select>
            </div>
            <div>
              <label class="block font-bold mb-1">Item Yang Diperiksa:</label>
              <input v-model="form.payload.item_yang_diperiksa" type="text" class="clinical-input w-full" />
            </div>
            <div class="md:col-span-3">
              <div class="font-bold mb-1.5">Tanda Keberadaan Kutu Busuk:</div>
              <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" v-model="form.payload.tanda_keberadaan.telur" /> Telur</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" v-model="form.payload.tanda_keberadaan.darah" /> Darah</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" v-model="form.payload.tanda_keberadaan.feses" /> Feses</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" v-model="form.payload.tanda_keberadaan.kulit" /> Kulit</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" v-model="form.payload.tanda_keberadaan.kutu_hidup" /> Kutu Hidup</label>
                <label class="inline-flex items-center gap-1.5"><input type="checkbox" v-model="form.payload.tanda_keberadaan.orang_digigit" /> Orang Digigit</label>
              </div>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2 bg-amber-50 dark:bg-amber-950/40 font-bold text-amber-900 dark:text-amber-200 flex items-center justify-between">
              <span>Checklist 23 Item Survey Visual Kutu Busuk (Bed Bug)</span>
              <button type="button" @click="markAllKutuNihil" class="clinical-btn-secondary py-1 px-2.5 text-[11px]">
                <CheckCheck class="w-3.5 h-3.5" />
                <span>Tandai Semua Tidak Ditemukan</span>
              </button>
            </div>
            <div class="overflow-x-auto max-h-72 overflow-y-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-[11px]">
                    <th class="px-3 py-2 w-10 text-center">No</th>
                    <th class="px-3 py-2">Item Pemeriksaan</th>
                    <th class="px-3 py-2 w-36 text-center">Ditemukan</th>
                    <th class="px-3 py-2 w-56">Keterangan / Jumlah</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-for="ki in KUTU_BUSUK_ITEMS" :key="ki.no">
                    <td class="px-3 py-1.5 text-center font-mono">{{ ki.no }}</td>
                    <td class="px-3 py-1.5">{{ ki.label }}</td>
                    <td class="px-3 py-1.5 text-center">
                      <div class="inline-flex gap-3">
                        <label class="inline-flex items-center gap-1 cursor-pointer text-rose-600 font-semibold">
                          <input type="radio" :name="`kb_${ki.no}`" value="ya" v-model="form.payload.items[ki.no].ditemukan" />
                          <span>Ya</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer text-emerald-700 font-semibold">
                          <input type="radio" :name="`kb_${ki.no}`" value="tidak" v-model="form.payload.items[ki.no].ditemukan" />
                          <span>Tidak</span>
                        </label>
                      </div>
                    </td>
                    <td class="px-3 py-1.5">
                      <input v-model="form.payload.items[ki.no].keterangan" type="text" placeholder="Jumlah / lokasi..." class="clinical-input w-full py-1 px-2 text-[11px]" />
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label class="block font-bold mb-1">Hasil Survey:</label>
              <textarea v-model="form.payload.hasil" rows="2" class="clinical-input w-full" />
            </div>
            <div>
              <label class="block font-bold mb-1">Rekomendasi dan Tindakan:</label>
              <textarea v-model="form.payload.rekomendasi_tindakan" rows="2" class="clinical-input w-full" />
            </div>
          </div>
        </div>

        <!-- ==================== FORM 5: CHECKLIST IZIN ANGKUT JENAZAH ==================== -->
        <div v-else-if="form.form_type === 'izin_jenazah'" class="space-y-4">
          <!-- Jenis Pengangkutan & Data Umum Jenazah -->
          <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2 bg-indigo-50 dark:bg-indigo-950/40 font-bold text-indigo-900 dark:text-indigo-200 flex items-center justify-between">
              <span>1. Data Umum Jenazah / Abu Jenazah / Kerangka Jenazah</span>
              <span class="text-[10.5px] font-normal text-indigo-700 dark:text-indigo-300">Checklist Persyaratan Izin Angkut</span>
            </div>
            <div class="p-4 space-y-3">
              <div>
                <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Jenis Pengangkutan *</label>
                <div class="flex flex-wrap gap-2">
                  <label
                    v-for="jm in JENAZAH_MUATAN_OPTIONS"
                    :key="jm.value"
                    class="flex items-center gap-2 px-3 py-1.5 rounded-lg border cursor-pointer bg-white dark:bg-slate-800"
                    :class="form.payload.jenis_muatan === jm.value ? 'border-indigo-500 ring-1 ring-indigo-500/40' : 'border-slate-200 dark:border-slate-700'"
                  >
                    <input type="radio" :value="jm.value" v-model="form.payload.jenis_muatan" />
                    <span class="font-semibold">{{ jm.label }}</span>
                  </label>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Nama Lengkap Jenazah *</label>
                  <input v-model="form.payload.nama" type="text" placeholder="Nama lengkap sesuai identitas / RS" class="clinical-input w-full" required />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Kebangsaan</label>
                  <input v-model="form.payload.kebangsaan" type="text" placeholder="Indonesia" class="clinical-input w-full" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">NIK / Nomor Paspor</label>
                  <input v-model="form.payload.nik" type="text" placeholder="16 digit NIK atau Paspor" class="clinical-input w-full font-mono" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Tanggal Lahir</label>
                  <input v-model="form.payload.tanggal_lahir" type="date" class="clinical-input w-full" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Jenis Kelamin</label>
                  <div class="flex gap-3 pt-1">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                      <input type="radio" value="L" v-model="form.payload.jenis_kelamin" />
                      <span>Laki-laki (L)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                      <input type="radio" value="P" v-model="form.payload.jenis_kelamin" />
                      <span>Perempuan (P)</span>
                    </label>
                  </div>
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Tempat Meninggal</label>
                  <input v-model="form.payload.tempat_meninggal" type="text" placeholder="Rumah Sakit / Lokasi" class="clinical-input w-full" />
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Alamat Terakhir</label>
                  <input v-model="form.payload.alamat_terakhir" type="text" placeholder="Alamat domisili terakhir almarhum/ah" class="clinical-input w-full" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Berangkat Dari</label>
                  <input v-model="form.payload.berangkat_dari" type="text" placeholder="Pelabuhan / Kota asal" class="clinical-input w-full" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Tujuan Ke</label>
                  <input v-model="form.payload.tujuan_ke" type="text" placeholder="Pelabuhan / Kota tujuan" class="clinical-input w-full" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 dark:text-slate-400 mb-1">Sebab Kematian</label>
                  <div class="flex flex-wrap gap-3 mb-1.5">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                      <input type="radio" value="bukan_penyakit_menular" v-model="form.payload.sebab_kematian" />
                      <span>Bukan Penyakit Menular</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-rose-600">
                      <input type="radio" value="penyakit_menular" v-model="form.payload.sebab_kematian" />
                      <span>Penyakit Menular</span>
                    </label>
                  </div>
                  <input v-model="form.payload.sebab_kematian_keterangan" type="text" placeholder="Ket: Diagnosis / keterangan penyebab" class="clinical-input w-full py-1 px-2 text-[11px]" />
                </div>
              </div>
            </div>
          </div>

          <!-- Kelengkapan 5 Dokumen Persyaratan -->
          <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2 bg-indigo-50 dark:bg-indigo-950/40 font-bold text-indigo-900 dark:text-indigo-200">
              2. Kelengkapan Dokumen Persyaratan Izin Angkut Jenazah (5 Dokumen)
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 text-[11px]">
                    <th class="px-3 py-2 w-10 text-center">No</th>
                    <th class="px-3 py-2">Dokumen Persyaratan</th>
                    <th class="px-3 py-2 w-40 text-center">Status</th>
                    <th class="px-3 py-2 w-48">Tanggal Dokumen</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-for="(doc, dIdx) in JENAZAH_DOCUMENT_ITEMS" :key="doc.key">
                    <td class="px-3 py-2 text-center font-mono">{{ dIdx + 1 }}</td>
                    <td class="px-3 py-2 font-medium text-slate-800 dark:text-slate-100">{{ doc.label }}</td>
                    <td class="px-3 py-2 text-center">
                      <div class="inline-flex gap-3">
                        <label class="inline-flex items-center gap-1 cursor-pointer text-emerald-700 font-semibold">
                          <input type="radio" :name="`jnz_doc_${doc.key}`" value="ada" v-model="form.payload.kelengkapan_dokumen[doc.key].status" />
                          <span>Ada</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer text-rose-600 font-semibold">
                          <input type="radio" :name="`jnz_doc_${doc.key}`" value="tidak_ada" v-model="form.payload.kelengkapan_dokumen[doc.key].status" />
                          <span>Tidak Ada</span>
                        </label>
                      </div>
                    </td>
                    <td class="px-3 py-2">
                      <input
                        v-model="form.payload.kelengkapan_dokumen[doc.key].tanggal_dokumen"
                        type="date"
                        class="clinical-input w-full py-1 px-2 text-[11px]"
                      />
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Pemetian Jenazah & Catatan Rekomendasi -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
            <div>
              <div class="font-bold text-slate-800 dark:text-slate-100 mb-2">3. Kelaikan Pemetian Jenazah / Wadah:</div>
              <div class="flex flex-col sm:flex-row gap-2.5">
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="ya" v-model="form.payload.pemetian_memenuhi_syarat" />
                  <span class="font-bold text-emerald-700">YA — Memenuhi Syarat</span>
                </label>
                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer bg-white dark:bg-slate-800">
                  <input type="radio" value="tidak" v-model="form.payload.pemetian_memenuhi_syarat" />
                  <span class="font-bold text-rose-600">TIDAK — Belum Memenuhi</span>
                </label>
              </div>
            </div>
            <div>
              <label class="block font-bold mb-1">Catatan / Rekomendasi Pemeriksaan:</label>
              <textarea
                v-model="form.payload.catatan_rekomendasi"
                rows="2"
                placeholder="Catatan kelengkapan dokumen atau penyegelan peti..."
                class="clinical-input w-full"
              />
            </div>
          </div>
        </div>

        <!-- Geotagging & Upload Foto Opsional + TTD Nahkoda & Petugas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
          <div class="space-y-2">
            <div class="flex items-center justify-between">
              <span class="font-bold flex items-center gap-1.5 text-slate-800 dark:text-slate-100">
                <MapPin class="w-3.5 h-3.5 text-emerald-600" />
                <span>Geotagging Lokasi Pemeriksaan</span>
              </span>
              <button type="button" @click="detectDeviceGps" class="clinical-btn-secondary py-1 px-2 text-[11px]">
                Deteksi GPS Perangkat
              </button>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <input v-model="form.latitude" type="number" step="0.000001" placeholder="Latitude" class="clinical-input font-mono" />
              <input v-model="form.longitude" type="number" step="0.000001" placeholder="Longitude" class="clinical-input font-mono" />
            </div>
            <input v-model="form.lokasi_geotag" type="text" placeholder="Lokasi dermaga / pelabuhan" class="clinical-input w-full" />
          </div>

          <div class="space-y-2">
            <label class="font-bold flex items-center gap-1.5 text-slate-800 dark:text-slate-100">
              <Camera class="w-3.5 h-3.5 text-sky-600" />
              <span>Foto Dokumentasi Lapangan (Opsional)</span>
            </label>
            <input type="file" multiple accept="image/*" @change="handleFilePick" class="clinical-input w-full py-1.5" />
            <div v-if="selectedFiles.length" class="flex flex-wrap gap-1.5">
              <span
                v-for="(f, idx) in selectedFiles"
                :key="idx"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[11px]"
              >
                <span class="truncate max-w-[140px]">{{ f.name }}</span>
                <button type="button" @click="removePickedFile(idx)" aria-label="Hapus foto terpilih" class="text-rose-600 font-bold cursor-pointer">&times;</button>
              </span>
            </div>
          </div>
        </div>

        <!-- Pengesahan & TTD Nahkoda + Petugas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="space-y-3">
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block font-semibold mb-1">Kota Pemeriksaan</label>
                <input v-model="form.kota_pemeriksaan" type="text" class="clinical-input w-full" />
              </div>
              <div>
                <label class="block font-semibold mb-1">Nama Nahkoda / Master</label>
                <input v-model="form.nama_kapten" type="text" class="clinical-input w-full" />
              </div>
            </div>
            <SignatureCanvasBox v-model="form.ttd_nahkoda" label="Tanda Tangan Nahkoda / Master" subtitle="Opsional" />
          </div>

          <div class="space-y-3">
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block font-semibold mb-1">Nama Petugas Pemeriksa *</label>
                <input v-model="form.nama_pemeriksa" type="text" required class="clinical-input w-full" />
              </div>
              <div>
                <label class="block font-semibold mb-1">NIP Petugas</label>
                <input v-model="form.nip_pemeriksa" type="text" class="clinical-input w-full" />
              </div>
            </div>
            <SignatureCanvasBox v-model="form.ttd_pemeriksa" label="Tanda Tangan Petugas Pemeriksa BKK" subtitle="Wajib diisi saat pemeriksaan lapangan" />
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/70 flex items-center justify-end gap-2">
        <button type="button" @click="emit('close')" class="clinical-btn-secondary py-2 px-4">
          Batal
        </button>
        <button
          type="button"
          :disabled="isSubmitting"
          @click="submitForm"
          class="clinical-btn-primary py-2 px-5 disabled:opacity-50"
        >
          {{ isSubmitting ? 'Menyimpan...' : (editingRecord ? 'Simpan Perubahan' : 'Simpan Pemeriksaan & Siapkan PDF') }}
        </button>
      </div>
    </div>
  </ClinicalModal>
</template>
