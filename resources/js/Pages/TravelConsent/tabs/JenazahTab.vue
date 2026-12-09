<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { useDate } from '../../../composables/useDate';
import { useConfirm } from '@/composables/useConfirm';
import { useDebouncedFn } from '@/composables/useDebouncedFn';
import SharePublicModal from '../components/SharePublicModal.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import ClinicalModal from '@/Components/ClinicalModal.vue';
import { buildPublicUrl } from '../../../utils/qrPoster';
import {
  ClipboardCheck,
  ShieldCheck,
  AlertTriangle,
  FileCheck,
  Search,
  Download,
  Eye,
  CheckCircle2,
  XCircle,
  Plus,
  Trash2,
  X,
  FileSpreadsheet,
  Camera,
  MapPin,
  Link2,
  QrCode,
} from 'lucide-vue-next';

const props = defineProps({
  inspections: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({ search: '', pemetian: '', jenis_muatan: '', status: '' }),
  },
  stats: {
    type: Object,
    required: true,
  },
  documentItems: {
    type: Object,
    default: () => ({
      surat_kematian_rs: 'Surat Keterangan Penyebab Kematian Dari RS',
      surat_formalin: 'Surat Keterangan Pengawetan Jenazah Dengan Formalin',
      surat_krematorium: 'Surat Keterangan Dari Krematorium Untuk Abu Jenazah',
      surat_pemindahan_kerangka: 'Surat Keterangan Pemindahan Untuk Kerangka Jenazah',
      surat_kepolisian: 'Surat Keterangan Kepolisian',
    }),
  },
});

const { formatDate } = useDate();

const JENIS_MUATAN_MAP = {
  jenazah: 'Jenazah',
  abu_jenazah: 'Abu Jenazah',
  kerangka_jenazah: 'Kerangka Jenazah',
};

const formatJenisMuatan = (val) => JENIS_MUATAN_MAP[val] || 'Jenazah';

const countAdaDocs = (item) => {
  const docs = item?.kelengkapan_dokumen;
  if (!docs || typeof docs !== 'object') return 0;
  return Object.keys(props.documentItems).filter((k) => docs[k]?.status === 'ada').length;
};

const searchInput = ref(props.filters.search || '');
const selectedPemetian = ref(props.filters.pemetian || '');
const selectedJenisMuatan = ref(props.filters.jenis_muatan || '');
const selectedStatus = ref(props.filters.status || '');

watch(
  () => props.filters,
  (next) => {
    searchInput.value = next?.search || '';
    selectedPemetian.value = next?.pemetian || '';
    selectedJenisMuatan.value = next?.jenis_muatan || '';
    selectedStatus.value = next?.status || '';
  },
  { deep: true }
);

const handleFilter = () => {
  debouncedFilter.cancel();
  router.get('/barang', {
    search: searchInput.value || undefined,
    pemetian: selectedPemetian.value || undefined,
    jenis_muatan: selectedJenisMuatan.value || undefined,
    status: selectedStatus.value || undefined,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const debouncedFilter = useDebouncedFn(handleFilter, 350);

watch(searchInput, (val) => {
  if ((val || '') !== (props.filters?.search || '')) {
    debouncedFilter();
  }
});

const resetFilter = () => {
  debouncedFilter.cancel();
  searchInput.value = '';
  selectedPemetian.value = '';
  selectedJenisMuatan.value = '';
  selectedStatus.value = '';
  router.get('/barang', {}, { preserveState: true, preserveScroll: true, replace: true });
};

const exportQueryUrl = computed(() => {
  const params = new URLSearchParams({ format: 'xlsx' });
  if (selectedPemetian.value) params.set('pemetian', selectedPemetian.value);
  if (selectedJenisMuatan.value) params.set('jenis_muatan', selectedJenisMuatan.value);
  if (selectedStatus.value) params.set('status', selectedStatus.value);
  if (searchInput.value) params.set('search', searchInput.value);
  return `/jenazah-inspections/export?${params.toString()}`;
});

const activeInspection = ref(null);
const showDetailModal = ref(false);
const selectedPhotoModal = ref(null);
const showShareModal = ref(false);
const shareTarget = ref(null);
const shareFormMode = ref(false);

const shareUrl = computed(() => {
  if (shareFormMode.value) {
    return buildPublicUrl('/travelconsent/public_jenazah');
  }
  if (!shareTarget.value) return '';
  return buildPublicUrl(`/travelconsent/pdf_jenazah/${shareTarget.value.registration_no}`);
});

const shareTitle = computed(() =>
  shareFormMode.value
    ? 'Link & QR Form Publik Izin Angkut Jenazah'
    : 'Link Publik Checklist PDF Resmi'
);

const shareSubtitle = computed(() =>
  shareFormMode.value
    ? 'Bagikan atau cetak QR Code ini agar keluarga / pengelola pengiriman jenazah dapat mengisi Form Izin Angkut Jenazah tanpa login.'
    : 'Dapat diakses publik tanpa login untuk melihat & mengunduh lembar checklist A4 resmi.'
);

const shareMetaRows = computed(() => {
  if (shareFormMode.value) {
    return [
      {
        label: 'Form Tujuan',
        value: 'Checklist Izin Angkut Jenazah / Abu / Kerangka',
        valueClass: 'font-semibold text-emerald-600 dark:text-emerald-400',
      },
    ];
  }
  if (!shareTarget.value) return [];
  return [
    {
      label: 'Nomor Registrasi',
      value: shareTarget.value.registration_no,
      valueClass: 'font-mono font-bold text-emerald-600 dark:text-emerald-400',
    },
    {
      label: 'Nama & Rute',
      value: `${shareTarget.value.nama} (${shareTarget.value.berangkat_dari} → ${shareTarget.value.tujuan_ke})`,
      valueClass: 'font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[250px]',
    },
  ];
});

const openShareFormModal = () => {
  shareTarget.value = null;
  shareFormMode.value = true;
  showShareModal.value = true;
};

const openShareModal = (item) => {
  shareFormMode.value = false;
  shareTarget.value = item;
  showShareModal.value = true;
};

const statusForm = ref({
  status: 'approved',
  pemetian_memenuhi_syarat: 'ya',
  catatan_rekomendasi: '',
});

const openDetail = (item) => {
  activeInspection.value = item;
  statusForm.value = {
    status: item.status || 'submitted',
    pemetian_memenuhi_syarat: item.pemetian_memenuhi_syarat || 'ya',
    catatan_rekomendasi: item.catatan_rekomendasi || '',
  };
  showDetailModal.value = true;
};

const closeDetail = () => {
  showDetailModal.value = false;
  activeInspection.value = null;
};

const isSubmittingStatus = ref(false);

const submitStatusUpdate = () => {
  if (!activeInspection.value || isSubmittingStatus.value) return;
  isSubmittingStatus.value = true;
  router.put(`/jenazah-inspections/${activeInspection.value.id}/status`, statusForm.value, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`Status checklist ${activeInspection.value?.registration_no || ''} diperbarui`);
      closeDetail();
    },
    onError: () => {
      toast.error('Gagal menyimpan perubahan status verifikasi');
    },
    onFinish: () => {
      isSubmittingStatus.value = false;
    },
  });
};

const { confirmDialog } = useConfirm();

const deleteInspection = async (id, regNo) => {
  const ok = await confirmDialog({
    title: 'Hapus Data Izin Angkut Jenazah?',
    message: `Apakah Anda yakin ingin menghapus data checklist ${regNo}?`,
    confirmText: 'Ya, Hapus',
    variant: 'danger',
  });
  if (ok) {
    router.delete(`/jenazah-inspections/${id}`, {
      preserveScroll: true,
      onSuccess: () => toast.success(`Data ${regNo} dihapus`),
      onError: () => toast.error('Gagal menghapus data'),
    });
  }
};
</script>

<template>
  <div class="space-y-3">
    <!-- Tab Action Header -->
    <div class="clinical-surface flex flex-col md:flex-row md:items-center justify-between gap-3 px-4 py-3">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 tracking-tight flex items-center gap-1.5">
            <ClipboardCheck class="w-4 h-4 text-[#00A99D]" />
            <span>Checklist Dokumen Persyaratan Izin Angkut Jenazah</span>
          </h2>
          <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
            Jenazah &bull; Abu &bull; Kerangka
          </span>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
          Pemeriksaan kelengkapan 5 dokumen persyaratan, kelaikan pemetian jenazah, dan penerbitan lembar checklist PDF A4 resmi.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 shrink-0">
        <button
          type="button"
          class="clinical-btn-secondary"
          title="Bagikan Link & Cetak QR Code Form Publik Jenazah"
          @click="openShareFormModal"
        >
          <QrCode class="w-3.5 h-3.5 text-[#005851]" />
          <span>QR Form Publik</span>
        </button>

        <a
          href="/travelconsent/public_jenazah"
          target="_blank"
          class="clinical-btn-primary"
        >
          <Plus class="w-3.5 h-3.5" />
          <span>Form Publik Jenazah ↗</span>
        </a>

        <a
          :href="exportQueryUrl"
          class="clinical-btn-secondary"
          title="Unduh Spreadsheet Excel"
        >
          <FileSpreadsheet class="w-3.5 h-3.5 text-[#005851] dark:text-[#4fd1c5]" />
          <span>Ekspor Excel</span>
        </a>
      </div>
    </div>

    <!-- Live Metric Cards Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>TOTAL CHECKLIST</span>
          <ClipboardCheck class="w-3.5 h-3.5 text-[#00A99D]" />
        </div>
        <div class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1 font-mono clinical-num">
          {{ stats.total }}
        </div>
        <div class="text-[11px] text-slate-400">Jenazah, abu &amp; kerangka</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>PETI MEMENUHI</span>
          <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" />
        </div>
        <div class="text-xl font-bold text-[#005851] dark:text-emerald-400 mt-1 font-mono clinical-num">
          {{ stats.memenuhi_count }}
        </div>
        <div class="text-[11px] text-emerald-700 dark:text-emerald-400">Layak angkut</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>TIDAK MEMENUHI</span>
          <AlertTriangle class="w-3.5 h-3.5 text-rose-500" />
        </div>
        <div class="text-xl font-bold text-rose-600 mt-1 font-mono clinical-num">
          {{ stats.tidak_memenuhi_count }}
        </div>
        <div class="text-[11px] text-rose-600">Perlu pemetian ulang</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>PENYAKIT MENULAR</span>
          <ShieldCheck class="w-3.5 h-3.5 text-amber-500" />
        </div>
        <div class="text-xl font-bold text-amber-600 mt-1 font-mono clinical-num">
          {{ stats.menular_count }}
        </div>
        <div class="text-[11px] text-amber-600">Pengawasan khusus</div>
      </div>

      <div class="clinical-kpi col-span-2 sm:col-span-1">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>HARI INI</span>
          <FileCheck class="w-3.5 h-3.5 text-[#00A99D]" />
        </div>
        <div class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1 font-mono clinical-num">
          {{ stats.today_count }}
        </div>
        <div class="text-[11px] text-orange-500 mt-0.5">Pemeriksaan hari ini</div>
      </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="clinical-surface p-3 flex flex-col md:flex-row items-center justify-between gap-2.5">
      <div class="relative w-full md:w-80">
        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input
          v-model="searchInput"
          @keyup.enter="handleFilter"
          type="text"
          placeholder="Cari nama, NIK, no reg, rute, petugas..."
          class="clinical-input w-full pl-9 pr-3"
        />
      </div>

      <div class="flex items-center gap-2 w-full md:w-auto flex-wrap">
        <select
          v-model="selectedJenisMuatan"
          @change="handleFilter"
          class="clinical-input w-auto"
        >
          <option value="">Semua Muatan</option>
          <option value="jenazah">Jenazah</option>
          <option value="abu_jenazah">Abu Jenazah</option>
          <option value="kerangka_jenazah">Kerangka Jenazah</option>
        </select>

        <select
          v-model="selectedPemetian"
          @change="handleFilter"
          class="clinical-input w-auto"
        >
          <option value="">Semua Pemetian</option>
          <option value="ya">Peti Memenuhi Syarat</option>
          <option value="tidak">Belum Memenuhi Syarat</option>
        </select>

        <select
          v-model="selectedStatus"
          @change="handleFilter"
          class="clinical-input w-auto"
        >
          <option value="">Semua Status</option>
          <option value="submitted">Submitted (Menunggu)</option>
          <option value="verified">Verified</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </select>

        <button
          type="button"
          @click="handleFilter"
          class="clinical-btn-primary py-1.5 px-3"
        >
          Terapkan
        </button>

        <button
          v-if="searchInput || selectedPemetian || selectedJenisMuatan || selectedStatus"
          type="button"
          @click="resetFilter"
          class="clinical-btn-secondary py-1.5 px-2.5"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Main Inspections Table Container -->
    <div class="clinical-surface overflow-hidden">
      <!-- Mobile Card View -->
      <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
        <div
          v-for="item in inspections.data"
          :key="`mob-jnz-${item.id}`"
          class="p-3.5 space-y-2.5 text-xs"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="font-mono font-bold text-[#005851] dark:text-[#4fd1c5]">{{ item.registration_no }}</div>
              <div class="font-semibold text-slate-900 dark:text-slate-100 truncate">
                {{ item.nama }} ({{ item.jenis_kelamin }})
              </div>
              <div class="text-[11px] text-slate-500">
                {{ formatJenisMuatan(item.jenis_muatan) }} &bull; {{ item.berangkat_dari }} &rarr; {{ item.tujuan_ke }}
              </div>
            </div>
            <span
              class="px-2 py-0.5 rounded-full text-[10px] font-mono font-medium uppercase border shrink-0"
              :class="{
                'bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800': item.status === 'approved',
                'bg-sky-50 dark:bg-sky-950 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800': item.status === 'verified',
                'bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800': item.status === 'submitted',
                'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800': item.status === 'rejected'
              }"
            >
              {{ item.status }}
            </span>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
            <span>{{ formatDate(item.tanggal_pemeriksaan) }} &bull; {{ countAdaDocs(item) }}/5 Dokumen</span>
            <span
              class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold border inline-flex items-center gap-1"
              :class="item.pemetian_memenuhi_syarat === 'ya'
                ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                : 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'"
            >
              <component :is="item.pemetian_memenuhi_syarat === 'ya' ? CheckCircle2 : XCircle" class="w-3 h-3" />
              <span>Peti: {{ item.pemetian_memenuhi_syarat === 'ya' ? 'Memenuhi' : 'Tidak' }}</span>
            </span>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <span class="text-[11px] text-slate-500 truncate">Pemeriksa: {{ item.petugas_pemeriksa_nama }}</span>

            <div class="inline-flex items-center gap-1">
              <button
                type="button"
                @click="openShareModal(item)"
                class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                title="Salin / Lihat Link Publik PDF"
                :aria-label="`Salin tautan publik ${item.registration_no}`"
              >
                <Link2 class="w-4 h-4" />
              </button>
              <button
                type="button"
                @click="openDetail(item)"
                class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 dark:hover:text-sky-400 hover:bg-sky-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                title="Lihat Detail & Verifikasi"
                :aria-label="`Detail checklist ${item.registration_no}`"
              >
                <Eye class="w-4 h-4" />
              </button>
              <a
                :href="`/jenazah-inspections/${item.id}/pdf`"
                class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors"
                title="Unduh PDF A4 Resmi"
                :aria-label="`Unduh PDF ${item.registration_no}`"
              >
                <Download class="w-4 h-4" />
              </a>
              <button
                type="button"
                @click="deleteInspection(item.id, item.registration_no)"
                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                title="Hapus Data"
                :aria-label="`Hapus checklist ${item.registration_no}`"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>

        <div v-if="inspections.data.length === 0" class="px-5 py-12 text-center text-slate-400">
          <ClipboardCheck class="w-8 h-8 mx-auto mb-2 opacity-50" />
          <p class="font-medium text-xs">Belum ada data izin angkut jenazah yang sesuai dengan filter.</p>
        </div>
      </div>

      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
              <th class="px-4 py-2.5">No. Registrasi</th>
              <th class="px-4 py-2.5">Data Jenazah</th>
              <th class="px-4 py-2.5">Rute Pengangkutan</th>
              <th class="px-4 py-2.5">Sebab Kematian</th>
              <th class="px-4 py-2.5">Dokumen &amp; Peti</th>
              <th class="px-4 py-2.5">Pemeriksaan</th>
              <th class="px-4 py-2.5">Status</th>
              <th class="px-4 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr
              v-for="item in inspections.data"
              :key="item.id"
              class="hover:bg-[#F4FBF9] dark:hover:bg-slate-800/50 transition-colors"
            >
              <td class="px-4 py-3 whitespace-nowrap">
                <div class="font-mono font-bold text-[#005851] dark:text-[#4fd1c5]">{{ item.registration_no }}</div>
                <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                  {{ formatJenisMuatan(item.jenis_muatan) }}
                </span>
              </td>

              <td class="px-4 py-3 text-slate-800 dark:text-slate-100">
                <div class="font-semibold">{{ item.nama }} ({{ item.jenis_kelamin }})</div>
                <div class="text-[11px] text-slate-400 font-mono">
                  NIK: {{ item.nik || '-' }} &bull; {{ item.kebangsaan || 'Indonesia' }}
                </div>
              </td>

              <td class="px-4 py-3 text-slate-700 dark:text-slate-200">
                <div class="font-semibold">{{ item.berangkat_dari }}</div>
                <div class="text-[11px] text-slate-500">&rarr; {{ item.tujuan_ke }}</div>
              </td>

              <td class="px-4 py-3">
                <span
                  class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold border inline-block"
                  :class="item.sebab_kematian === 'penyakit_menular'
                    ? 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                    : 'bg-teal-50 dark:bg-teal-950/70 text-teal-700 dark:text-teal-300 border-teal-200 dark:border-teal-800'"
                >
                  {{ item.sebab_kematian === 'penyakit_menular' ? 'Penyakit Menular' : 'Bukan Menular' }}
                </span>
                <div v-if="item.sebab_kematian_keterangan" class="text-[11px] text-slate-500 mt-0.5 truncate max-w-[160px]" :title="item.sebab_kematian_keterangan">
                  Ket: {{ item.sebab_kematian_keterangan }}
                </div>
              </td>

              <td class="px-4 py-3 whitespace-nowrap">
                <div class="flex items-center gap-1.5">
                  <span
                    class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold border inline-flex items-center gap-1"
                    :class="item.pemetian_memenuhi_syarat === 'ya'
                      ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                      : 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'"
                  >
                    <component :is="item.pemetian_memenuhi_syarat === 'ya' ? CheckCircle2 : XCircle" class="w-3 h-3" />
                    <span>Peti: {{ item.pemetian_memenuhi_syarat === 'ya' ? 'YA' : 'TIDAK' }}</span>
                  </span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 font-mono">
                  {{ countAdaDocs(item) }} / 5 Dokumen Ada
                </div>
              </td>

              <td class="px-4 py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                <div>{{ formatDate(item.tanggal_pemeriksaan) }}</div>
                <div class="text-[11px] text-slate-400 truncate max-w-[140px]">{{ item.petugas_pemeriksa_nama }}</div>
                <div v-if="item.foto_dokumentasi && item.foto_dokumentasi.length" class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-sky-50 dark:bg-sky-950 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                  <Camera class="w-3 h-3" />
                  <span>{{ item.foto_dokumentasi.length }} Foto</span>
                </div>
              </td>

              <td class="px-4 py-3 whitespace-nowrap">
                <span
                  class="px-2.5 py-1 rounded-full text-[10.5px] font-mono font-medium uppercase border"
                  :class="{
                    'bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800': item.status === 'approved',
                    'bg-sky-50 dark:bg-sky-950 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800': item.status === 'verified',
                    'bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800': item.status === 'submitted',
                    'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800': item.status === 'rejected'
                  }"
                >
                  {{ item.status }}
                </span>
              </td>

              <td class="px-4 py-3 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="openShareModal(item)"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Salin / Lihat Link Publik PDF"
                    :aria-label="`Salin tautan publik ${item.registration_no}`"
                  >
                    <Link2 class="w-4 h-4" />
                  </button>

                  <button
                    type="button"
                    @click="openDetail(item)"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 dark:hover:text-sky-400 hover:bg-sky-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Lihat Detail & Verifikasi"
                    :aria-label="`Lihat detail ${item.registration_no}`"
                  >
                    <Eye class="w-4 h-4" />
                  </button>

                  <a
                    :href="`/jenazah-inspections/${item.id}/pdf`"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors"
                    title="Unduh Berkas PDF A4 Resmi"
                    :aria-label="`Unduh PDF ${item.registration_no}`"
                  >
                    <Download class="w-4 h-4" />
                  </a>

                  <button
                    type="button"
                    @click="deleteInspection(item.id, item.registration_no)"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Hapus Data"
                    :aria-label="`Hapus ${item.registration_no}`"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="inspections.data.length === 0">
              <td colspan="8" class="px-5 py-12 text-center text-slate-400">
                <ClipboardCheck class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p class="font-medium">Belum ada data izin angkut jenazah yang sesuai dengan filter.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar
        :meta="inspections"
        noun="checklist izin angkut jenazah"
        activeClass="bg-orange-500 text-slate-950 border-orange-500 font-bold"
      />
    </div>

    <!-- Detail & Verification Modal -->
    <ClinicalModal
      :open="Boolean(showDetailModal && activeInspection)"
      :title="`Checklist Izin Angkut Jenazah • ${activeInspection?.registration_no || ''}`"
      max-width="max-w-3xl"
      overlay-class="z-50 bg-slate-950/80 backdrop-blur-sm"
      @close="closeDetail"
    >
      <div v-if="activeInspection" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-h-[90vh] overflow-hidden flex flex-col shadow-2xl">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold">
              <ClipboardCheck class="w-5 h-5" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900 dark:text-white">
                Checklist Izin Angkut {{ formatJenisMuatan(activeInspection.jenis_muatan) }} &bull; {{ activeInspection.registration_no }}
              </h3>
              <div class="text-xs text-slate-500">
                {{ activeInspection.nama }} &bull; {{ activeInspection.berangkat_dari }} &rarr; {{ activeInspection.tujuan_ke }}
              </div>
            </div>
          </div>
          <button
            type="button"
            @click="closeDetail"
            aria-label="Tutup modal detail izin angkut jenazah"
            title="Tutup"
            class="p-2 rounded-xl text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
          >
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="p-6 overflow-y-auto space-y-5 text-xs">
          <div class="p-2 sm:p-3 bg-white rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xs">
            <img
              src="/storage/images/Kop_BKK_bandung.png"
              alt="Kop Balai Kekarantinaan Kesehatan Bandung"
              class="w-full h-auto object-contain block mx-auto"
              onerror="this.onerror=null;this.src='/images/Kop_BKK_bandung.png';"
            />
          </div>

          <!-- Data Umum -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
            <div>
              <div class="text-slate-400">Nama Lengkap &amp; Kelamin</div>
              <div class="font-bold text-slate-900 dark:text-slate-100">{{ activeInspection.nama }} ({{ activeInspection.jenis_kelamin }})</div>
            </div>
            <div>
              <div class="text-slate-400">NIK &amp; Kebangsaan</div>
              <div class="font-semibold text-slate-800 dark:text-slate-200">{{ activeInspection.nik || '-' }} &bull; {{ activeInspection.kebangsaan || 'Indonesia' }}</div>
            </div>
            <div>
              <div class="text-slate-400">Tanggal Lahir</div>
              <div class="font-semibold text-slate-800 dark:text-slate-200">{{ activeInspection.tanggal_lahir ? formatDate(activeInspection.tanggal_lahir) : '-' }}</div>
            </div>
            <div>
              <div class="text-slate-400">Tempat Meninggal</div>
              <div class="font-semibold text-slate-800 dark:text-slate-200">{{ activeInspection.tempat_meninggal || '-' }}</div>
            </div>
            <div>
              <div class="text-slate-400">Alamat Terakhir</div>
              <div class="font-semibold text-slate-800 dark:text-slate-200">{{ activeInspection.alamat_terakhir || '-' }}</div>
            </div>
            <div>
              <div class="text-slate-400">Sebab Kematian</div>
              <div class="font-bold" :class="activeInspection.sebab_kematian === 'penyakit_menular' ? 'text-rose-600' : 'text-teal-600'">
                {{ activeInspection.sebab_kematian === 'penyakit_menular' ? 'Penyakit Menular' : 'Bukan Penyakit Menular' }}
                <span v-if="activeInspection.sebab_kematian_keterangan" class="font-normal text-slate-500">({{ activeInspection.sebab_kematian_keterangan }})</span>
              </div>
            </div>
            <div>
              <div class="text-slate-400">Berangkat Dari</div>
              <div class="font-bold text-slate-800 dark:text-slate-200">{{ activeInspection.berangkat_dari }}</div>
            </div>
            <div>
              <div class="text-slate-400">Tujuan Ke</div>
              <div class="font-bold text-slate-800 dark:text-slate-200">{{ activeInspection.tujuan_ke }}</div>
            </div>
          </div>

          <!-- Kelengkapan 5 Dokumen -->
          <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-100 dark:bg-slate-800/80 font-bold text-slate-800 dark:text-slate-100 uppercase tracking-wide text-[11px]">
              Kelengkapan Dokumen Persyaratan
            </div>
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 text-[11px] text-slate-500">
                  <th class="px-3 py-2 w-10 text-center">No</th>
                  <th class="px-3 py-2">Dokumen</th>
                  <th class="px-3 py-2 w-28 text-center">Status</th>
                  <th class="px-3 py-2 w-32 text-center">Tanggal Dokumen</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="(label, key, idx) in documentItems" :key="key">
                  <td class="px-3 py-2 text-center font-mono">{{ idx + 1 }}</td>
                  <td class="px-3 py-2 font-medium text-slate-800 dark:text-slate-200">{{ label }}</td>
                  <td class="px-3 py-2 text-center">
                    <span
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                      :class="activeInspection.kelengkapan_dokumen?.[key]?.status === 'ada'
                        ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'
                        : 'bg-slate-100 dark:bg-slate-800 text-slate-500'"
                    >
                      {{ activeInspection.kelengkapan_dokumen?.[key]?.status === 'ada' ? 'ADA' : 'TIDAK ADA' }}
                    </span>
                  </td>
                  <td class="px-3 py-2 text-center font-mono text-slate-600 dark:text-slate-400">
                    {{ activeInspection.kelengkapan_dokumen?.[key]?.tanggal_dokumen ? formatDate(activeInspection.kelengkapan_dokumen[key].tanggal_dokumen) : '-' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pemetian & Tanda Tangan Pemeriksa -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/50 flex flex-col justify-between">
              <div>
                <div class="text-slate-500 font-semibold mb-2">Pemetian Jenazah</div>
                <div
                  class="px-3 py-2 rounded-xl font-bold text-sm inline-flex items-center gap-2"
                  :class="activeInspection.pemetian_memenuhi_syarat === 'ya'
                    ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800'
                    : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800'"
                >
                  <component :is="activeInspection.pemetian_memenuhi_syarat === 'ya' ? CheckCircle2 : XCircle" class="w-4 h-4" />
                  <span>{{ activeInspection.pemetian_memenuhi_syarat === 'ya' ? 'YA — Memenuhi Syarat' : 'TIDAK — Belum Memenuhi Syarat' }}</span>
                </div>
              </div>
              <div class="mt-3 text-[11px] text-slate-500">
                Tempat &amp; Tanggal: <strong class="text-slate-800 dark:text-slate-200">{{ activeInspection.kota_pemeriksaan || 'Bandung' }}, {{ formatDate(activeInspection.tanggal_pemeriksaan) }}</strong>
              </div>
            </div>

            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/50 text-center">
              <div class="text-slate-500 font-semibold mb-2">Petugas Pemeriksa BKK</div>
              <div class="h-24 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center justify-center overflow-hidden mb-2">
                <img
                  v-if="activeInspection.petugas_pemeriksa_ttd && activeInspection.petugas_pemeriksa_ttd.startsWith('data:image')"
                  :src="activeInspection.petugas_pemeriksa_ttd"
                  alt="Tanda tangan petugas pemeriksa"
                  class="max-h-20 max-w-full object-contain"
                />
                <span v-else class="text-slate-400 text-xs italic">(Tertanda digital)</span>
              </div>
              <div class="font-bold text-slate-900 dark:text-white">{{ activeInspection.petugas_pemeriksa_nama }}</div>
              <div v-if="activeInspection.petugas_pemeriksa_nip" class="text-[11px] font-mono text-slate-500">NIP. {{ activeInspection.petugas_pemeriksa_nip }}</div>
            </div>
          </div>

          <!-- Dokumentasi Foto Geotagging -->
          <div v-if="(activeInspection.foto_dokumentasi && activeInspection.foto_dokumentasi.length) || (activeInspection.latitude && activeInspection.longitude)" class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/40 space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <div class="flex items-center gap-2 font-bold text-slate-900 dark:text-white">
                <Camera class="w-4 h-4 text-sky-600" />
                <span>Dokumentasi Foto &amp; Geotagging</span>
              </div>
              <a
                v-if="activeInspection.latitude && activeInspection.longitude"
                :href="`https://www.google.com/maps?q=${activeInspection.latitude},${activeInspection.longitude}`"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
              >
                <MapPin class="w-3.5 h-3.5 text-emerald-600" />
                <span>{{ Number(activeInspection.latitude).toFixed(6) }}, {{ Number(activeInspection.longitude).toFixed(6) }} (Peta ↗)</span>
              </a>
            </div>

            <div v-if="activeInspection.foto_dokumentasi && activeInspection.foto_dokumentasi.length" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
              <div
                v-for="(foto, fIdx) in activeInspection.foto_dokumentasi"
                :key="fIdx"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden cursor-pointer"
                @click="selectedPhotoModal = foto"
              >
                <img
                  :src="foto.url || ('/storage/' + foto.path)"
                  :alt="foto.category || 'Dokumentasi'"
                  class="w-full h-28 object-cover"
                />
                <div class="p-2 text-[10.5px] font-semibold text-slate-700 dark:text-slate-300 truncate">
                  {{ foto.category || 'Dokumentasi Pemeriksaan' }}
                </div>
              </div>
            </div>
          </div>

          <!-- Panel Verifikasi -->
          <div class="p-5 rounded-2xl border border-sky-200 dark:border-sky-900 bg-sky-50/40 dark:bg-sky-950/20 space-y-4">
            <div class="font-bold text-sm text-sky-900 dark:text-sky-200 flex items-center gap-2">
              <ShieldCheck class="w-4 h-4 text-sky-600" />
              <span>Panel Verifikasi &amp; Persetujuan Karantina</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-slate-600 dark:text-slate-400 mb-1 font-semibold">Status Persetujuan:</label>
                <select v-model="statusForm.status" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white">
                  <option value="submitted">Submitted</option>
                  <option value="verified">Verified</option>
                  <option value="approved">Approved</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>

              <div>
                <label class="block text-slate-600 dark:text-slate-400 mb-1 font-semibold">Kelaikan Peti Jenazah:</label>
                <select v-model="statusForm.pemetian_memenuhi_syarat" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white">
                  <option value="ya">YA — Memenuhi Syarat</option>
                  <option value="tidak">TIDAK — Belum Memenuhi Syarat</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-slate-600 dark:text-slate-400 mb-1 font-semibold">Catatan Verifikasi BKK:</label>
              <input
                v-model="statusForm.catatan_rekomendasi"
                type="text"
                placeholder="Tambahkan catatan verifikasi izin angkut jenazah..."
                class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white"
              />
            </div>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
          <a
            :href="`/jenazah-inspections/${activeInspection.id}/pdf`"
            class="px-4 py-2 rounded-xl font-semibold text-xs text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors flex items-center gap-1.5"
          >
            <Download class="w-4 h-4 text-emerald-500" />
            <span>Unduh PDF A4 Resmi</span>
          </a>

          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="closeDetail"
              class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
            >
              Tutup
            </button>
            <button
              type="button"
              :disabled="isSubmittingStatus"
              @click="submitStatusUpdate"
              class="px-4 py-2 rounded-xl text-xs font-bold text-slate-950 bg-orange-500 hover:bg-orange-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors shadow-sm cursor-pointer"
            >
              {{ isSubmittingStatus ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
          </div>
        </div>
      </div>
    </ClinicalModal>

    <!-- Lightbox Photo Modal -->
    <ClinicalModal
      :open="Boolean(selectedPhotoModal)"
      :title="selectedPhotoModal?.category || 'Dokumentasi Pemeriksaan'"
      max-width="max-w-4xl"
      overlay-class="z-[60] bg-slate-950/85 backdrop-blur-md"
      content-class="z-[60] max-h-[92vh] overflow-y-auto"
      @close="selectedPhotoModal = null"
    >
      <div
        v-if="selectedPhotoModal"
        class="relative w-full max-h-[90vh] bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden p-3 shadow-2xl flex flex-col"
      >
        <button
          type="button"
          @click="selectedPhotoModal = null"
          aria-label="Tutup tampilan foto"
          title="Tutup"
          class="absolute top-4 right-4 z-20 p-2 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-white transition-colors cursor-pointer"
        >
          <X class="w-5 h-5" />
        </button>

        <div class="overflow-hidden rounded-2xl flex items-center justify-center bg-black/60 max-h-[75vh]">
          <img
            :src="selectedPhotoModal.url || ('/storage/' + selectedPhotoModal.path)"
            :alt="selectedPhotoModal.category || 'Foto Dokumentasi'"
            class="max-h-[75vh] w-auto max-w-full object-contain"
          />
        </div>
      </div>
    </ClinicalModal>

    <SharePublicModal
      :show="showShareModal && (shareFormMode || Boolean(shareTarget))"
      :title="shareTitle"
      :subtitle="shareSubtitle"
      :url="shareUrl"
      :meta-rows="shareMetaRows"
      accent="emerald"
      @close="showShareModal = false"
    />
  </div>
</template>
