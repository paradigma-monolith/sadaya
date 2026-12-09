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
import { resolveTravelConsentPhotoUrl } from '../utils/photoUrl';
import { buildPublicUrl } from '../../../utils/qrPoster';
import {
  Plane,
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
    default: () => ({ search: '', kesimpulan: '', status: '' }),
  },
  stats: {
    type: Object,
    required: true,
  },
});

const { formatDate } = useDate();

const searchInput = ref(props.filters.search || '');
const selectedKesimpulan = ref(props.filters.kesimpulan || '');
const selectedStatus = ref(props.filters.status || '');

watch(
  () => props.filters,
  (next) => {
    searchInput.value = next?.search || '';
    selectedKesimpulan.value = next?.kesimpulan || '';
    selectedStatus.value = next?.status || '';
  },
  { deep: true }
);

const handleFilter = () => {
  debouncedFilter.cancel();
  router.get('/travel-consent', {
    tab: 'aircraft',
    aircraft_search: searchInput.value || undefined,
    aircraft_kesimpulan: selectedKesimpulan.value || undefined,
    aircraft_status: selectedStatus.value || undefined,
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
  selectedKesimpulan.value = '';
  selectedStatus.value = '';
  router.get('/travel-consent', { tab: 'aircraft' }, { preserveState: true, preserveScroll: true, replace: true });
};

const activeInspection = ref(null);
const showDetailModal = ref(false);
const selectedPhotoModal = ref(null);
const showShareModal = ref(false);
const shareTarget = ref(null);
const shareFormMode = ref(false);

const shareUrl = computed(() => {
  if (shareFormMode.value) {
    return buildPublicUrl('/travelconsent/public_aircraft');
  }
  if (!shareTarget.value) return '';
  return buildPublicUrl(`/travelconsent/pdf/${shareTarget.value.registration_no}`);
});

const shareTitle = computed(() =>
  shareFormMode.value
    ? 'Link & QR Form Publik Inspeksi Pesawat'
    : 'Link Publik Hasil Dokumen'
);

const shareSubtitle = computed(() =>
  shareFormMode.value
    ? 'Bagikan atau cetak QR Code ini agar petugas maskapai / inspeksi dapat mengisi Form Kelaikan Sanitasi Pesawat tanpa login.'
    : 'Dapat diakses publik tanpa login untuk melihat & membagikan dokumen.'
);

const shareMetaRows = computed(() => {
  if (shareFormMode.value) {
    return [
      {
        label: 'Form Tujuan',
        value: 'Inspeksi Sanitasi Pesawat (Travel Consent)',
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
      label: 'Pesawat / Maskapai',
      value: `${shareTarget.value.pemilik} • ${shareTarget.value.tanda_kebangsaan}`,
      valueClass: 'font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[240px]',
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
  kesimpulan: 'layak',
  tindakan: '',
  catatan_rekomendasi: '',
});

const openDetail = async (item) => {
  activeInspection.value = item;
  statusForm.value = {
    status: item.status || 'submitted',
    kesimpulan: item.kesimpulan || 'layak',
    tindakan: item.tindakan || '',
    catatan_rekomendasi: item.catatan_rekomendasi || '',
  };
  showDetailModal.value = true;

  if (item?.id && (item.petugas_kabin_ttd === undefined || item.petugas_bkk_ttd === undefined)) {
    try {
      const res = await fetch(`/aircraft-inspections/${item.id}`, {
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        const json = await res.json();
        if (json?.data && activeInspection.value?.id === item.id) {
          activeInspection.value = { ...item, ...json.data };
        }
      }
    } catch {
      // keep summary fields if detail fetch fails
    }
  }
};

const closeDetail = () => {
  showDetailModal.value = false;
  activeInspection.value = null;
};

const isSubmittingStatus = ref(false);

const submitStatusUpdate = () => {
  if (!activeInspection.value || isSubmittingStatus.value) return;
  isSubmittingStatus.value = true;
  router.put(`/aircraft-inspections/${activeInspection.value.id}/status`, statusForm.value, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`Status inspeksi ${activeInspection.value?.registration_no || ''} diperbarui`);
      closeDetail();
    },
    onError: () => {
      toast.error('Gagal menyimpan perubahan status inspeksi');
    },
    onFinish: () => {
      isSubmittingStatus.value = false;
    },
  });
};

const { confirmDialog } = useConfirm();

const deleteInspection = async (id, regNo) => {
  const ok = await confirmDialog({
    title: 'Hapus Data Inspeksi Pesawat?',
    message: `Apakah Anda yakin ingin menghapus data inspeksi ${regNo}?`,
    confirmText: 'Ya, Hapus',
    variant: 'danger',
  });
  if (ok) {
    router.delete(`/aircraft-inspections/${id}`, {
      preserveScroll: true,
      onSuccess: () => toast.success(`Data inspeksi ${regNo} dihapus`),
      onError: () => toast.error('Gagal menghapus data inspeksi'),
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
          <h2 class="text-sm font-bold text-slate-900 tracking-tight flex items-center gap-1.5">
            <Plane class="w-4 h-4 text-[#00A99D]" />
            <span>Data Inspeksi Sanitasi Pesawat</span>
          </h2>
          <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#E6F7F5] text-[#005851]">
            Alat Angkut Udara
          </span>
        </div>
        <p class="text-[11px] text-slate-500 mt-0.5">
          Manajemen &amp; verifikasi Travel Consent dan Aircraft Sanitation Inspection Check List.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 shrink-0">
        <button
          type="button"
          class="clinical-btn-secondary"
          title="Bagikan Link & Cetak QR Code Form Publik Pesawat"
          @click="openShareFormModal"
        >
          <QrCode class="w-3.5 h-3.5 text-[#005851]" />
          <span>QR Form Publik</span>
        </button>

        <a
          href="/travelconsent/public_aircraft"
          target="_blank"
          class="clinical-btn-primary"
        >
          <Plus class="w-3.5 h-3.5" />
          <span>Form Publik Pesawat ↗</span>
        </a>

        <a
          :href="`/aircraft-inspections/export?format=xlsx${selectedKesimpulan ? '&kesimpulan=' + encodeURIComponent(selectedKesimpulan) : ''}${selectedStatus ? '&status=' + encodeURIComponent(selectedStatus) : ''}`"
          class="clinical-btn-secondary"
          title="Unduh Spreadsheet Excel"
        >
          <FileSpreadsheet class="w-3.5 h-3.5 text-[#005851]" />
          <span>Ekspor Excel</span>
        </a>
      </div>
    </div>

    <!-- Live Metric Cards Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>TOTAL INSPEKSI</span>
          <Plane class="w-3.5 h-3.5 text-[#00A99D]" />
        </div>
        <div class="text-xl font-bold text-slate-900 mt-1 font-mono clinical-num">
          {{ stats.total }}
        </div>
        <div class="text-[11px] text-slate-400">Semua maskapai</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>LAYAK TERBANG</span>
          <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" />
        </div>
        <div class="text-xl font-bold text-[#005851] mt-1 font-mono clinical-num">
          {{ stats.layak_count }}
        </div>
        <div class="text-[11px] text-emerald-700 clinical-num">
          {{ stats.compliance_rate }}% Kelaikan
        </div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>TIDAK LAYAK</span>
          <AlertTriangle class="w-3.5 h-3.5 text-rose-500" />
        </div>
        <div class="text-xl font-bold text-rose-600 mt-1 font-mono clinical-num">
          {{ stats.tidak_layak_count }}
        </div>
        <div class="text-[11px] text-rose-600">Perlu tindakan</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>DISINSEKSI</span>
          <ShieldCheck class="w-3.5 h-3.5 text-amber-500" />
        </div>
        <div class="text-xl font-bold text-amber-600 mt-1 font-mono clinical-num">
          {{ stats.need_action_count }}
        </div>
        <div class="text-[11px] text-amber-600">Penyehatan pesawat</div>
      </div>

      <div class="clinical-kpi col-span-2 sm:col-span-1">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>HARI INI</span>
          <FileCheck class="w-3.5 h-3.5 text-[#00A99D]" />
        </div>
        <div class="text-xl font-bold text-slate-900 mt-1 font-mono clinical-num">
          {{ stats.today_count }}
        </div>
        <div class="text-[11px] text-orange-400 mt-0.5">Real-time update</div>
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
          placeholder="Cari maskapai, no registrasi, petugas..."
          class="clinical-input w-full pl-9 pr-3"
        />
      </div>

      <div class="flex items-center gap-2 w-full md:w-auto flex-wrap">
        <select
          v-model="selectedKesimpulan"
          @change="handleFilter"
          class="clinical-input w-auto"
        >
          <option value="">Semua Kelaikan</option>
          <option value="layak">Layak Bebas Serangga</option>
          <option value="tidak_layak">Tidak Layak (Tindakan)</option>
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
          v-if="searchInput || selectedKesimpulan || selectedStatus"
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
          :key="`mob-${item.id}`"
          class="p-3.5 space-y-2.5 text-xs"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="font-mono font-bold text-[#005851] dark:text-[#4fd1c5]">{{ item.registration_no }}</div>
              <div class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ item.pemilik }} ({{ item.tanda_kebangsaan }})</div>
              <div class="text-[11px] text-slate-500">Kabin: {{ item.petugas_kabin_nama }}</div>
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
            <span>{{ formatDate(item.tanggal) }} &bull; {{ item.waktu }} WIB</span>
            <span
              class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold border inline-flex items-center gap-1"
              :class="item.kesimpulan === 'layak'
                ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                : 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'"
            >
              <component :is="item.kesimpulan === 'layak' ? CheckCircle2 : XCircle" class="w-3 h-3" />
              <span>{{ item.kesimpulan === 'layak' ? 'Layak' : 'Tidak Layak' }}</span>
            </span>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <span v-if="item.tindakan" class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
              {{ item.tindakan.replace('_', ' ') }}
            </span>
            <span v-else class="text-[11px] text-slate-400">Tindakan: Nihil</span>

            <div class="inline-flex items-center gap-1">
              <button
                type="button"
                @click="openShareModal(item)"
                class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                title="Salin / Lihat Link Publik Dokumen"
                :aria-label="`Salin tautan publik ${item.registration_no}`"
              >
                <Link2 class="w-4 h-4" />
              </button>
              <button
                type="button"
                @click="openDetail(item)"
                class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 dark:hover:text-sky-400 hover:bg-sky-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                title="Lihat Detail & Verifikasi"
                :aria-label="`Detail inspeksi ${item.registration_no}`"
              >
                <Eye class="w-4 h-4" />
              </button>
              <a
                :href="`/aircraft-inspections/${item.id}/pdf`"
                class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors"
                title="Unduh Berkas PDF Resmi"
                :aria-label="`Unduh PDF ${item.registration_no}`"
              >
                <Download class="w-4 h-4" />
              </a>
              <button
                type="button"
                @click="deleteInspection(item.id, item.registration_no)"
                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                title="Hapus Data"
                :aria-label="`Hapus inspeksi ${item.registration_no}`"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>

        <div v-if="inspections.data.length === 0" class="px-5 py-12 text-center text-slate-400">
          <Plane class="w-8 h-8 mx-auto mb-2 opacity-50" />
          <p class="font-medium text-xs">Belum ada data inspeksi yang sesuai dengan filter.</p>
        </div>
      </div>

      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50/90 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
              <th class="px-4 py-2.5">No. Registrasi</th>
              <th class="px-4 py-2.5">Pemilik / Maskapai</th>
              <th class="px-4 py-2.5">Tanda Reg</th>
              <th class="px-4 py-2.5">Waktu Inspeksi</th>
              <th class="px-4 py-2.5">Kelaikan Sanitasi</th>
              <th class="px-4 py-2.5">Tindakan</th>
              <th class="px-4 py-2.5">Status</th>
              <th class="px-4 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="item in inspections.data"
              :key="item.id"
              class="hover:bg-[#F4FBF9] transition-colors"
            >
              <td class="px-4 py-2.5 font-mono font-bold text-[#005851] whitespace-nowrap">
                {{ item.registration_no }}
              </td>

              <td class="px-4 py-2.5 font-medium text-slate-800">
                <div class="font-semibold">{{ item.pemilik }}</div>
                <div class="text-[11px] text-slate-400">Petugas Kabin: {{ item.petugas_kabin_nama }}</div>
              </td>

              <td class="px-4 py-2.5 font-mono text-slate-700">
                <div class="font-bold">{{ item.tanda_kebangsaan }}</div>
                <div v-if="item.foto_dokumentasi && item.foto_dokumentasi.length" class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-sans font-medium bg-sky-50 text-sky-700 border border-sky-200" title="Foto geotagging dilampirkan">
                  <Camera class="w-3 h-3 text-sky-600" />
                  <span>{{ item.foto_dokumentasi.length }} Foto</span>
                </div>
              </td>

              <td class="px-5 py-4 text-slate-600 dark:text-slate-400 whitespace-nowrap">
                <div>{{ formatDate(item.tanggal) }}</div>
                <div class="text-[10.5px] font-mono text-slate-400">{{ item.waktu }} WIB</div>
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
                <span
                  class="px-2.5 py-1 rounded-full text-[11px] font-semibold border inline-flex items-center gap-1.5"
                  :class="item.kesimpulan === 'layak'
                    ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                    : 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'"
                >
                  <component :is="item.kesimpulan === 'layak' ? CheckCircle2 : XCircle" class="w-3.5 h-3.5" />
                  <span>{{ item.kesimpulan === 'layak' ? 'Layak' : 'Tidak Layak' }}</span>
                </span>
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
                <span
                  v-if="item.tindakan"
                  class="px-2 py-0.5 rounded-lg text-[10.5px] font-semibold uppercase bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800"
                >
                  {{ item.tindakan.replace('_', ' ') }}
                </span>
                <span v-else class="text-slate-400 text-[11px]">Nihil</span>
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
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

              <td class="px-5 py-4 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="openShareModal(item)"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Salin / Lihat Link Publik Dokumen"
                  >
                    <Link2 class="w-4 h-4" />
                  </button>

                  <button
                    type="button"
                    @click="openDetail(item)"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 dark:hover:text-sky-400 hover:bg-sky-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Lihat Detail & Verifikasi"
                  >
                    <Eye class="w-4 h-4" />
                  </button>

                  <a
                    :href="`/aircraft-inspections/${item.id}/pdf`"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition-colors"
                    title="Unduh Berkas PDF Resmi"
                  >
                    <Download class="w-4 h-4" />
                  </a>

                  <button
                    type="button"
                    @click="deleteInspection(item.id, item.registration_no)"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    title="Hapus Data"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="inspections.data.length === 0">
              <td colspan="8" class="px-5 py-12 text-center text-slate-400">
                <Plane class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p class="font-medium">Belum ada data inspeksi yang sesuai dengan filter.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar
        :meta="inspections"
        noun="inspeksi pesawat"
        activeClass="bg-orange-500 text-slate-950 border-orange-500 font-bold"
      />
    </div>

    <!-- Detail & Verification Modal -->
    <ClinicalModal
      :open="Boolean(showDetailModal && activeInspection)"
      :title="`Lembar Hasil Inspeksi • ${activeInspection?.registration_no || ''}`"
      max-width="max-w-3xl"
      overlay-class="z-50 bg-slate-950/80 backdrop-blur-sm"
      @close="closeDetail"
    >
      <div v-if="activeInspection" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-h-[90vh] overflow-hidden flex flex-col shadow-2xl">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-sky-100 dark:bg-sky-950 text-sky-600 dark:text-sky-400 flex items-center justify-center font-bold">
              <Plane class="w-5 h-5" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900 dark:text-white">
                Lembar Hasil Inspeksi &bull; {{ activeInspection.registration_no }}
              </h3>
              <div class="text-xs text-slate-500">
                {{ activeInspection.pemilik }} &bull; Reg: {{ activeInspection.tanda_kebangsaan }}
              </div>
            </div>
          </div>
          <button
            type="button"
            @click="closeDetail"
            aria-label="Tutup modal detail inspeksi pesawat"
            title="Tutup"
            class="p-2 rounded-xl text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
          >
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="p-6 overflow-y-auto space-y-6 text-xs">
          <div class="p-2 sm:p-3 bg-white rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xs">
            <img
              src="/storage/images/Kop_BKK_bandung.png"
              alt="Kop Balai Kekarantinaan Kesehatan Bandung"
              class="w-full h-auto object-contain block mx-auto"
              onerror="this.onerror=null;this.src='/images/Kop_BKK_bandung.png';"
            />
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 dark:bg-slate-950 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
            <div>
              <div class="text-slate-400">Tanggal &amp; Waktu</div>
              <div class="font-bold text-slate-800 dark:text-slate-200">{{ formatDate(activeInspection.tanggal) }} ({{ activeInspection.waktu }} WIB)</div>
            </div>
            <div>
              <div class="text-slate-400">Kelaikan Sanitasi</div>
              <div class="font-bold" :class="activeInspection.kesimpulan === 'layak' ? 'text-emerald-600' : 'text-rose-600'">
                {{ activeInspection.kesimpulan.toUpperCase() }}
              </div>
            </div>
            <div>
              <div class="text-slate-400">Tindakan Penyehatan</div>
              <div class="font-bold text-slate-800 dark:text-slate-200">{{ activeInspection.tindakan ? activeInspection.tindakan.toUpperCase() : 'NIHIL' }}</div>
            </div>
            <div>
              <div class="text-slate-400">Status Dokumen</div>
              <div class="font-mono font-bold uppercase text-sky-600">{{ activeInspection.status }}</div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50 text-center">
              <div class="text-slate-500 font-semibold mb-2">Petugas Kabin (Cabin Crew)</div>
              <div class="h-24 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center justify-center overflow-hidden mb-2">
                <img
                  v-if="activeInspection.petugas_kabin_ttd && activeInspection.petugas_kabin_ttd.startsWith('data:image')"
                  :src="activeInspection.petugas_kabin_ttd"
                  class="max-h-20 max-w-full object-contain"
                />
                <span v-else class="text-slate-400 text-xs italic">(Tertanda digital)</span>
              </div>
              <div class="font-bold text-slate-900 dark:text-white">{{ activeInspection.petugas_kabin_nama }}</div>
            </div>

            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50 text-center">
              <div class="text-slate-500 font-semibold mb-2">Petugas BKK Bandung</div>
              <div class="h-24 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center justify-center overflow-hidden mb-2">
                <img
                  v-if="activeInspection.petugas_bkk_ttd && activeInspection.petugas_bkk_ttd.startsWith('data:image')"
                  :src="activeInspection.petugas_bkk_ttd"
                  class="max-h-20 max-w-full object-contain"
                />
                <span v-else class="text-slate-400 text-xs italic">(Tertanda digital)</span>
              </div>
              <div class="font-bold text-slate-900 dark:text-white">{{ activeInspection.petugas_bkk_nama }}</div>
            </div>
          </div>

          <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/40 space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <div class="flex items-center gap-2 font-bold text-slate-900 dark:text-white">
                <Camera class="w-4 h-4 text-sky-600" />
                <span>Dokumentasi Foto Geotagging Lapangan</span>
                <span v-if="activeInspection.foto_dokumentasi && activeInspection.foto_dokumentasi.length" class="text-xs font-semibold px-2 py-0.5 rounded-full bg-sky-100 dark:bg-sky-950 text-sky-700 dark:text-sky-300">
                  {{ activeInspection.foto_dokumentasi.length }} Berkas
                </span>
              </div>

              <div v-if="activeInspection.latitude && activeInspection.longitude">
                <a
                  :href="`https://www.google.com/maps?q=${activeInspection.latitude},${activeInspection.longitude}`"
                  target="_blank"
                  class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 transition-colors"
                >
                  <MapPin class="w-3.5 h-3.5 text-emerald-600" />
                  <span>{{ Number(activeInspection.latitude).toFixed(6) }}, {{ Number(activeInspection.longitude).toFixed(6) }} (Peta ↗)</span>
                </a>
              </div>
            </div>

            <div v-if="activeInspection.lokasi_geotag" class="text-xs text-slate-500">
              Lokasi: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ activeInspection.lokasi_geotag }}</span>
            </div>

            <div v-if="activeInspection.foto_dokumentasi && activeInspection.foto_dokumentasi.length" class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2">
              <div
                v-for="(foto, fIdx) in activeInspection.foto_dokumentasi"
                :key="fIdx"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-2xs group flex flex-col"
              >
                <div
                  class="relative h-32 w-full bg-slate-950 cursor-pointer overflow-hidden"
                  @click="selectedPhotoModal = foto"
                  title="Klik untuk melihat foto resolusi penuh"
                >
                  <img
                    :src="resolveTravelConsentPhotoUrl(foto)"
                    :alt="foto.category || 'Dokumentasi Lapangan'"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                  />
                  <div v-if="foto.latitude && foto.longitude" class="absolute bottom-0 inset-x-0 bg-slate-950/85 text-[9.5px] font-mono text-white px-2 py-0.5 truncate pointer-events-none">
                    {{ Number(foto.latitude).toFixed(5) }}, {{ Number(foto.longitude).toFixed(5) }}
                  </div>
                </div>
                <div class="p-2.5 flex flex-col gap-1 flex-grow">
                  <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800/60 truncate">
                    {{ foto.category || 'Dokumentasi Lapangan' }}
                  </span>
                  <div v-if="foto.captured_at" class="text-[10px] text-slate-400">
                    {{ new Date(foto.captured_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="text-xs text-slate-400 italic py-4 text-center bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-200 dark:border-slate-800">
              Belum ada foto dokumentasi geotagging yang diunggah pada inspeksi ini.
            </div>
          </div>

          <div class="p-5 rounded-2xl border border-sky-200 dark:border-sky-900 bg-sky-50/40 dark:bg-sky-950/20 space-y-4">
            <div class="font-bold text-sm text-sky-900 dark:text-sky-200 flex items-center gap-2">
              <ShieldCheck class="w-4 h-4 text-sky-600" />
              <span>Panel Verifikasi &amp; Approval Karantina</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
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
                <label class="block text-slate-600 dark:text-slate-400 mb-1 font-semibold">Kelaikan Sanitasi:</label>
                <select v-model="statusForm.kesimpulan" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white">
                  <option value="layak">Layak Bebas Serangga</option>
                  <option value="tidak_layak">Tidak Layak</option>
                </select>
              </div>

              <div>
                <label class="block text-slate-600 dark:text-slate-400 mb-1 font-semibold">Tindakan Penyehatan:</label>
                <select v-model="statusForm.tindakan" class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white">
                  <option value="">Tidak Perlu</option>
                  <option value="disinseksi">Disinseksi</option>
                  <option value="fumigasi">Fumigasi</option>
                  <option value="disinfeksi">Disinfeksi</option>
                  <option value="general_cleaning">General Cleaning</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-slate-600 dark:text-slate-400 mb-1 font-semibold">Catatan / Rekomendasi Resmi BKK:</label>
              <input
                v-model="statusForm.catatan_rekomendasi"
                type="text"
                placeholder="Tambahkan catatan hasil verifikasi..."
                class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white"
              />
            </div>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
          <a
            :href="`/aircraft-inspections/${activeInspection.id}/pdf`"
            class="px-4 py-2 rounded-xl font-semibold text-xs text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors flex items-center gap-1.5"
          >
            <Download class="w-4 h-4 text-emerald-500" />
            <span>Unduh Berkas PDF</span>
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
      :title="selectedPhotoModal?.category || 'Dokumentasi Lapangan'"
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
            :src="resolveTravelConsentPhotoUrl(selectedPhotoModal)"
            :alt="selectedPhotoModal.category"
            class="max-h-[75vh] w-auto max-w-full object-contain"
          />
        </div>

        <div class="pt-3 px-2 flex flex-wrap items-center justify-between gap-2 text-xs text-white">
          <div class="font-bold">
            {{ selectedPhotoModal.category || 'Dokumentasi Lapangan' }}
          </div>
          <div v-if="selectedPhotoModal.latitude && selectedPhotoModal.longitude" class="font-mono text-sky-400">
            Lat: {{ Number(selectedPhotoModal.latitude).toFixed(6) }}, Lng: {{ Number(selectedPhotoModal.longitude).toFixed(6) }}
          </div>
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

