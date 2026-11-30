<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { useDate } from '../../../composables/useDate';
import { useConfirm } from '@/composables/useConfirm';
import { useDebouncedFn } from '@/composables/useDebouncedFn';
import PaginationBar from '@/Components/PaginationBar.vue';
import { BOARDING_FORM_TYPES, getFormTypeMeta } from '../utils/boardingSchemas';
import { withTabQuery } from '../utils/formatters';
import {
  ClipboardCheck,
  FileCheck,
  FileText,
  HeartPulse,
  Bug,
  ShieldCheck,
  Plus,
  Search,
  Download,
  Edit2,
  Trash2,
  FileSpreadsheet,
} from 'lucide-vue-next';

const props = defineProps({
  boardingData: {
    type: Object,
    required: true,
  },
  ports: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['open-create', 'open-edit']);

const { formatDate } = useDate();
const { confirmDialog } = useConfirm();

const inspections = computed(() => props.boardingData?.inspections || { data: [], total: 0 });
const stats = computed(() => props.boardingData?.stats || {
  total: 0,
  dokumen_kesehatan: 0,
  hygiene_sanitasi: 0,
  obat_p3k: 0,
  kutu_busuk: 0,
  izin_jenazah: 0,
});

const searchInput = ref(props.boardingData?.filters?.search || '');
const selectedFormType = ref(props.boardingData?.filters?.form_type || '');
const selectedPelabuhan = ref(props.boardingData?.filters?.pelabuhan || '');

watch(
  () => props.boardingData?.filters,
  (next) => {
    searchInput.value = next?.search || '';
    selectedFormType.value = next?.form_type || '';
    selectedPelabuhan.value = next?.pelabuhan || '';
  },
  { deep: true }
);

const applyFilter = () => {
  debouncedFilter.cancel();
  router.get('/ship-surveillance', {
    tab: 'pemeriksaan',
    b_search: searchInput.value || undefined,
    b_form_type: selectedFormType.value || undefined,
    b_pelabuhan: selectedPelabuhan.value || undefined,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const debouncedFilter = useDebouncedFn(applyFilter, 350);

watch(searchInput, (val) => {
  if ((val || '') !== (props.boardingData?.filters?.search || '')) {
    debouncedFilter();
  }
});

const resetFilter = () => {
  debouncedFilter.cancel();
  searchInput.value = '';
  selectedFormType.value = '';
  selectedPelabuhan.value = '';
  router.get('/ship-surveillance', { tab: 'pemeriksaan' }, { preserveState: true, preserveScroll: true, replace: true });
};

const exportUrl = computed(() => {
  const params = new URLSearchParams({ format: 'xlsx' });
  if (selectedFormType.value) params.set('form_type', selectedFormType.value);
  if (selectedPelabuhan.value) params.set('pelabuhan', selectedPelabuhan.value);
  if (searchInput.value) params.set('search', searchInput.value);
  return `/ship-surveillance/boarding-inspections/export?${params.toString()}`;
});

const deleteRecord = async (item) => {
  const ok = await confirmDialog({
    title: 'Hapus Hasil Pemeriksaan Kapal?',
    message: `Apakah Anda yakin ingin menghapus data ${item.registration_no} (${item.nama_kapal})?`,
    confirmText: 'Ya, Hapus',
    variant: 'danger',
  });
  if (ok) {
    router.delete(`/ship-surveillance/boarding-inspections/${item.id}`, {
      preserveScroll: true,
      onSuccess: () => toast.success(`Data ${item.registration_no} dihapus`),
      onError: () => toast.error('Gagal menghapus data pemeriksaan'),
    });
  }
};
</script>

<template>
  <div class="space-y-3">
    <!-- Action Header -->
    <div class="clinical-surface flex flex-col md:flex-row md:items-center justify-between gap-3 px-4 py-3">
      <div class="min-w-0">
        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
          <ClipboardCheck class="w-4 h-4 text-[#00A99D]" />
          <span>Pemeriksaan Lapangan Kapal TANGKAP (5 Formulir Terpadu)</span>
        </h2>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
          Supervisi Dokumen Kesehatan (PHQC/COP), Hygiene Sanitasi, Obat P3K &amp; ABK, Survey Kutu Busuk, dan Izin Angkut Jenazah beserta cetak PDF A4.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 shrink-0">
        <button
          type="button"
          @click="emit('open-create', { formType: selectedFormType || 'dokumen_kesehatan' })"
          class="clinical-btn-primary"
        >
          <Plus class="w-3.5 h-3.5" />
          <span>Input Pemeriksaan Kapal</span>
        </button>

        <a :href="exportUrl" class="clinical-btn-secondary" title="Unduh Rekap Excel">
          <FileSpreadsheet class="w-3.5 h-3.5 text-[#005851] dark:text-[#4fd1c5]" />
          <span>Ekspor Excel</span>
        </a>
      </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>TOTAL PEMERIKSAAN</span>
          <ClipboardCheck class="w-3.5 h-3.5 text-[#00A99D]" />
        </div>
        <div class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1 font-mono">{{ stats.total }}</div>
        <div class="text-[11px] text-slate-400">Semua 5 formulir</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>DOKUMEN (PHQC/COP)</span>
          <FileCheck class="w-3.5 h-3.5 text-sky-600" />
        </div>
        <div class="text-xl font-bold text-sky-700 dark:text-sky-400 mt-1 font-mono">{{ stats.dokumen_kesehatan }}</div>
        <div class="text-[11px] text-slate-400">Checklist Dokumen</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>HYGIENE SANITASI</span>
          <ShieldCheck class="w-3.5 h-3.5 text-emerald-600" />
        </div>
        <div class="text-xl font-bold text-emerald-700 dark:text-emerald-400 mt-1 font-mono">{{ stats.hygiene_sanitasi }}</div>
        <div class="text-[11px] text-slate-400">Observasi langsung</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>OBAT P3K &amp; ABK</span>
          <HeartPulse class="w-3.5 h-3.5 text-rose-600" />
        </div>
        <div class="text-xl font-bold text-rose-600 mt-1 font-mono">{{ stats.obat_p3k }}</div>
        <div class="text-[11px] text-slate-400">Sertifikat P3K</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>SURVEY KUTU BUSUK</span>
          <Bug class="w-3.5 h-3.5 text-amber-600" />
        </div>
        <div class="text-xl font-bold text-amber-600 mt-1 font-mono">{{ stats.kutu_busuk }}</div>
        <div class="text-[11px] text-slate-400">Visual Bed Bug</div>
      </div>

      <div class="clinical-kpi">
        <div class="flex items-center justify-between text-slate-500 text-[10px] font-mono font-semibold">
          <span>IZIN ANGKUT JENAZAH</span>
          <FileText class="w-3.5 h-3.5 text-indigo-600" />
        </div>
        <div class="text-xl font-bold text-indigo-600 dark:text-indigo-400 mt-1 font-mono">{{ stats.izin_jenazah ?? 0 }}</div>
        <div class="text-[11px] text-slate-400">Jenazah / Abu / Kerangka</div>
      </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="clinical-surface p-3 flex flex-col md:flex-row items-center justify-between gap-2.5">
      <div class="relative w-full md:w-80">
        <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input
          v-model="searchInput"
          @keyup.enter="applyFilter"
          type="text"
          placeholder="Cari nama kapal, reg, IMO, kapten, petugas..."
          class="clinical-input w-full pl-9 pr-3"
        />
      </div>

      <div class="flex items-center gap-2 w-full md:w-auto flex-wrap">
        <select v-model="selectedFormType" @change="applyFilter" class="clinical-input w-auto">
          <option value="">Semua Formulir</option>
          <option v-for="ft in BOARDING_FORM_TYPES" :key="ft.id" :value="ft.id">{{ ft.shortLabel }}</option>
        </select>

        <select v-model="selectedPelabuhan" @change="applyFilter" class="clinical-input w-auto">
          <option value="">Semua Pelabuhan Wilker</option>
          <option v-for="p in ports" :key="p" :value="p">{{ p }}</option>
        </select>

        <button
          v-if="searchInput || selectedFormType || selectedPelabuhan"
          type="button"
          @click="resetFilter"
          class="clinical-btn-secondary py-1.5 px-2.5"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Table Container -->
    <div class="clinical-surface overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
              <th class="px-4 py-2.5">No. Registrasi</th>
              <th class="px-4 py-2.5">Jenis Formulir</th>
              <th class="px-4 py-2.5">Kapal &amp; Ref TANGKAP</th>
              <th class="px-4 py-2.5">Rute / Pelabuhan</th>
              <th class="px-4 py-2.5">Tanggal &amp; Pemeriksa</th>
              <th class="px-4 py-2.5">Hasil Ringkas</th>
              <th class="px-4 py-2.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr
              v-for="item in inspections.data"
              :key="item.id"
              class="hover:bg-[#F4FBF9] dark:hover:bg-slate-800/40 transition-colors"
            >
              <td class="px-4 py-3 font-mono font-bold text-[#005851] dark:text-[#4fd1c5] whitespace-nowrap">
                {{ item.registration_no }}
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span :class="['px-2 py-0.5 rounded-full text-[10.5px] font-semibold border', getFormTypeMeta(item.form_type).badgeClass]">
                  {{ getFormTypeMeta(item.form_type).shortLabel }}
                </span>
              </td>
              <td class="px-4 py-3">
                <div class="font-bold text-slate-900 dark:text-white">{{ item.nama_kapal }}</div>
                <div v-if="item.form_type === 'izin_jenazah' && item.payload?.nama" class="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300">
                  Jenazah: {{ item.payload.nama }}
                </div>
                <div class="text-[11px] text-slate-500">
                  {{ item.bendera || '-' }} &bull; {{ item.besar_kapal_grt ? `${item.besar_kapal_grt} GT` : '-' }}
                  <span v-if="item.surveillance" class="font-mono text-[#00A99D]">
                    &bull; MDH: {{ item.surveillance.registration_no }}
                  </span>
                </div>
              </td>
              <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                <div>{{ item.pelabuhan_asal || '-' }}</div>
                <div class="text-[11px] text-[#00A99D] font-medium">&rarr; {{ item.pelabuhan_pemeriksaan || '-' }}</div>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <div class="font-medium text-slate-800 dark:text-slate-200">{{ formatDate(item.tanggal_diperiksa) }}</div>
                <div class="text-[11px] text-slate-500">{{ item.nama_pemeriksa }}</div>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700">
                  {{ item.hasil_ringkas || '-' }}
                </span>
              </td>
              <td class="px-4 py-3 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1">
                  <button
                    type="button"
                    @click="emit('open-edit', item)"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-slate-800 cursor-pointer"
                    title="Lihat / Edit Pemeriksaan"
                    :aria-label="`Edit ${item.registration_no}`"
                  >
                    <Edit2 class="w-4 h-4" />
                  </button>
                  <a
                    :href="`/ship-surveillance/boarding-inspections/${item.id}/pdf`"
                    target="_blank"
                    class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-800"
                    title="Cetak / Unduh PDF A4 Resmi"
                    :aria-label="`Unduh PDF ${item.registration_no}`"
                  >
                    <Download class="w-4 h-4" />
                  </a>
                  <button
                    type="button"
                    @click="deleteRecord(item)"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800 cursor-pointer"
                    title="Hapus Data"
                    :aria-label="`Hapus ${item.registration_no}`"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!inspections.data || inspections.data.length === 0">
              <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                <ClipboardCheck class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p class="font-medium">Belum ada data pemeriksaan kapal TANGKAP. Klik "Input Pemeriksaan Kapal" atau pilih kapal di tab Data Kedatangan.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <PaginationBar
        :meta="inspections"
        noun="pemeriksaan kapal"
        :transform-url="(url) => withTabQuery(url, 'pemeriksaan')"
      />
    </div>
  </div>
</template>
