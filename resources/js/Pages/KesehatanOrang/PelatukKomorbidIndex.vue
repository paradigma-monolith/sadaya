<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import BaseChart from '../../Components/BaseChart.vue';
import PaginationBar from '../../Components/PaginationBar.vue';
import SharePublicModal from '../TravelConsent/components/SharePublicModal.vue';
import KomorbidFormModal from './components/KomorbidFormModal.vue';
import KomorbidDetailModal from './components/KomorbidDetailModal.vue';
import KomorbidImportModal from './components/KomorbidImportModal.vue';
import { useConfirm } from '../../composables/useConfirm';
import { toast } from 'vue-sonner';
import {
  Activity,
  AlertTriangle,
  BarChart3,
  CheckCircle2,
  Clock,
  Download,
  Edit3,
  ExternalLink,
  Eye,
  FileCheck2,
  FileOutput,
  Filter,
  HeartPulse,
  Link2,
  Plus,
  Printer,
  RotateCcw,
  Search,
  Ship,
  Stethoscope,
  Trash2,
  Upload,
  UserCheck,
} from 'lucide-vue-next';

const props = defineProps({
  filters: { type: Object, default: () => ({}) },
  summary: { type: Object, default: () => ({}) },
  records: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  komorbidFlags: { type: Object, default: () => ({}) },
  statusVaksinOptions: { type: Array, default: () => [] },
  jenisVaksinSuggestions: { type: Array, default: () => [] },
  tujuanNegaraSuggestions: { type: Array, default: () => [] },
  pemberianObatSuggestions: { type: Array, default: () => [] },
  publicFormPath: { type: String, default: '/komorbid' },
});

const { confirm: confirmDialog } = useConfirm();

const showFormModal = ref(false);
const editingRecord = ref(null);
const showDetailModal = ref(false);
const detailRecord = ref(null);
const showImportModal = ref(false);
const showShareModal = ref(false);
const showCharts = ref(false);

const SUB_MENUS = [
  { slug: 'abk', label: 'ABK', icon: Ship },
  { slug: 'berobat-penumpang', label: 'Berobat Penumpang', icon: Stethoscope },
  { slug: 'berobat-non-penumpang', label: 'Berobat Non Penumpang', icon: UserCheck },
  { slug: 'sks-sklt-siaos', label: 'SKS SKLT SIAOS', icon: FileCheck2 },
  { slug: 'form-rujukan', label: 'Form Rujukan', icon: FileOutput },
  { slug: 'komorbid', label: 'Komorbid', icon: Activity },
];

const filters = reactive({
  wilker: props.filters?.wilker || '',
  status_vaksin: props.filters?.status_vaksin || '',
  komorbid: props.filters?.komorbid || '',
  source: props.filters?.source || '',
  bulan: props.filters?.bulan || '',
  search: props.filters?.search || '',
  per_page: Number(props.filters?.per_page || 15),
});

watch(
  () => props.filters,
  (val) => {
    filters.wilker = val?.wilker || '';
    filters.status_vaksin = val?.status_vaksin || '';
    filters.komorbid = val?.komorbid || '';
    filters.source = val?.source || '';
    filters.bulan = val?.bulan || '';
    filters.search = val?.search || '';
    filters.per_page = Number(val?.per_page || 15);
  }
);

const applyFilters = () => {
  router.get(
    '/kesehatan-orang/komorbid',
    {
      ...(filters.wilker ? { wilker: filters.wilker } : {}),
      ...(filters.status_vaksin ? { status_vaksin: filters.status_vaksin } : {}),
      ...(filters.komorbid ? { komorbid: filters.komorbid } : {}),
      ...(filters.source ? { source: filters.source } : {}),
      ...(filters.bulan ? { bulan: filters.bulan } : {}),
      ...(filters.search ? { search: filters.search } : {}),
      ...(filters.per_page !== 15 ? { per_page: filters.per_page } : {}),
    },
    { preserveState: true, preserveScroll: true }
  );
};

const resetFilters = () => {
  filters.wilker = '';
  filters.status_vaksin = '';
  filters.komorbid = '';
  filters.source = '';
  filters.bulan = '';
  filters.search = '';
  filters.per_page = 15;
  router.get('/kesehatan-orang/komorbid', {}, { preserveState: true, preserveScroll: true });
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filters.wilker) params.set('wilker', filters.wilker);
  if (filters.status_vaksin) params.set('status_vaksin', filters.status_vaksin);
  if (filters.komorbid) params.set('komorbid', filters.komorbid);
  if (filters.source) params.set('source', filters.source);
  if (filters.bulan) params.set('bulan', filters.bulan);
  if (filters.search) params.set('search', filters.search);
  const qs = params.toString();
  return `/kesehatan-orang/komorbid/export${qs ? `?${qs}` : ''}`;
});

const publicShareUrl = computed(() => {
  const basePath = filters.wilker
    ? `${props.publicFormPath}?wilker=${encodeURIComponent(filters.wilker)}`
    : props.publicFormPath;
  return typeof window === 'undefined' ? basePath : `${window.location.origin}${basePath}`;
});

const shareMetaRows = computed(() => [
  {
    label: 'Form Tujuan',
    value: 'Skrining Komorbid Vaksinasi (Tanpa Login)',
    valueClass: 'font-semibold text-teal-600 dark:text-teal-400',
  },
  ...(filters.wilker
    ? [
        {
          label: 'Poliklinik Terpilih',
          value: filters.wilker,
          valueClass: 'font-semibold text-slate-800 dark:text-slate-200',
        },
      ]
    : []),
]);

const openCreate = () => {
  editingRecord.value = null;
  showFormModal.value = true;
};

const openEdit = (item) => {
  showDetailModal.value = false;
  editingRecord.value = item;
  showFormModal.value = true;
};

const openDetail = (item) => {
  detailRecord.value = item;
  showDetailModal.value = true;
};

const deleteRecord = async (item) => {
  const confirmed = await confirmDialog({
    title: 'Hapus Data Komorbid?',
    message: `Hapus data ${item.registration_no} atas nama ${item.nama}? Data dapat dipulihkan admin database bila diperlukan.`,
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal',
    variant: 'danger',
  });
  if (!confirmed) return;

  router.delete(`/kesehatan-orang/komorbid/${item.id}`, {
    preserveScroll: true,
    onSuccess: () => toast.success(`Data ${item.registration_no} berhasil dihapus.`),
  });
};

const statusBadgeClass = (status) => {
  const s = String(status || '').toUpperCase();
  if (s.includes('TIDAK LAIK')) return 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800';
  if (s.includes('TUNDA')) return 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
  if (s.includes('LAIK')) return 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800';
  return 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800';
};

const komorbidChartOption = computed(() => {
  const list = props.summary?.komorbid_counts || [];
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 10, right: 16, top: 18, bottom: 10, containLabel: true },
    xAxis: { type: 'value', minInterval: 1 },
    yAxis: {
      type: 'category',
      inverse: true,
      data: list.map((x) => x.name),
      axisLabel: { fontSize: 11 },
    },
    series: [
      {
        name: 'Jumlah Kasus',
        type: 'bar',
        barWidth: 16,
        itemStyle: { color: '#00A99D', borderRadius: [0, 6, 6, 0] },
        data: list.map((x) => x.count),
      },
    ],
  };
});

const wilkerChartOption = computed(() => {
  const list = props.summary?.by_wilker || [];
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 10, right: 16, top: 18, bottom: 10, containLabel: true },
    xAxis: { type: 'value', minInterval: 1 },
    yAxis: {
      type: 'category',
      inverse: true,
      data: list.map((x) => x.name),
      axisLabel: { fontSize: 10, width: 150, overflow: 'truncate' },
    },
    series: [
      {
        name: 'Jumlah Peserta',
        type: 'bar',
        barWidth: 16,
        itemStyle: { color: '#0284c7', borderRadius: [0, 6, 6, 0] },
        data: list.map((x) => x.count),
      },
    ],
  };
});
</script>

<template>
  <Head title="PELATUK • Komorbid Vaksinasi" />

  <HybridNavbar current-route="kesehatan-orang.komorbid">
    <div class="p-4 sm:p-6 max-w-[1600px] mx-auto space-y-5">
      <!-- ==================== HEADER ==================== -->
      <div class="rounded-2xl bg-gradient-to-r from-[#004640] via-[#005851] to-[#006A60] text-white p-5 sm:p-6 shadow-md border border-[#00A99D]/30">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
          <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
              <HeartPulse class="w-6 h-6 text-[#99DFD6]" />
            </div>
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-lg sm:text-xl font-bold tracking-tight">PELATUK &bull; Rekap Komorbid Vaksinasi</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-white/15 border border-white/25 text-emerald-100">
                  Poliklinik Induk &amp; Seluruh Wilker
                </span>
              </div>
              <p class="text-xs sm:text-sm text-emerald-100/85 mt-1">
                Pemantauan faktor komorbid calon peserta vaksinasi (Meningitis, IPV, Yellow Fever, Influenza) serta form link pengisian publik tanpa login.
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-emerald-300/40 bg-emerald-950/50 hover:bg-emerald-950/75 text-emerald-100 text-xs font-semibold transition-colors cursor-pointer"
              @click="showShareModal = true"
            >
              <Link2 class="w-3.5 h-3.5" />
              <span>Link Publik</span>
            </button>
            <a
              :href="publicFormPath"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-white/20 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors"
            >
              <ExternalLink class="w-3.5 h-3.5" />
              <span>Buka Form Publik</span>
            </a>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-white/20 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors cursor-pointer"
              @click="showCharts = !showCharts"
            >
              <BarChart3 class="w-3.5 h-3.5" />
              <span>{{ showCharts ? 'Tutup Grafik' : 'Grafik' }}</span>
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-white/20 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors cursor-pointer"
              @click="showImportModal = true"
            >
              <Upload class="w-3.5 h-3.5" />
              <span>Import Excel</span>
            </button>
            <a
              :href="exportUrl"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-white/20 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors"
            >
              <Download class="w-3.5 h-3.5" />
              <span>Export Excel</span>
            </a>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00A99D] hover:bg-[#009186] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer"
              @click="openCreate"
            >
              <Plus class="w-4 h-4" />
              <span>Tambah Komorbid</span>
            </button>
          </div>
        </div>

        <!-- 6-TAB PELATUK SWITCHER -->
        <div class="mt-4 pt-4 border-t border-white/15 flex flex-wrap gap-2">
          <Link
            v-for="tab in SUB_MENUS"
            :key="tab.slug"
            :href="`/kesehatan-orang/pelatuk?tab=${tab.slug}`"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all"
            :class="tab.slug === 'komorbid'
              ? 'bg-white text-[#004640] shadow-xs'
              : 'bg-white/10 text-emerald-100 hover:bg-white/20'"
          >
            <component :is="tab.icon" class="w-3.5 h-3.5" />
            <span>{{ tab.label }}</span>
          </Link>
        </div>
      </div>

      <!-- ==================== KPI SUMMARY ==================== -->
      <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] p-4 shadow-2xs">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Tersaring</span>
          <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ summary.filtered_count ?? 0 }}</div>
          <span class="text-[11px] text-slate-500">Total keseluruhan: {{ summary.total_records ?? 0 }}</span>
        </div>
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50/50 dark:bg-emerald-950/20 p-4">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Laik Vaksin</span>
            <CheckCircle2 class="w-4 h-4 text-emerald-600" />
          </div>
          <div class="text-2xl font-bold text-emerald-800 dark:text-emerald-300 mt-1">{{ summary.laik_count ?? 0 }}</div>
        </div>
        <div class="rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/50 dark:bg-amber-950/20 p-4">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Tunda / Tidak Laik</span>
            <AlertTriangle class="w-4 h-4 text-amber-600" />
          </div>
          <div class="text-2xl font-bold text-amber-800 dark:text-amber-300 mt-1">
            {{ (summary.tunda_count ?? 0) + (summary.tidak_laik_count ?? 0) }}
          </div>
        </div>
        <div class="rounded-xl border border-sky-200 dark:border-sky-800/70 bg-sky-50/50 dark:bg-sky-950/20 p-4">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-700 dark:text-sky-400">Input Publik / Menunggu</span>
            <Clock class="w-4 h-4 text-sky-600" />
          </div>
          <div class="text-2xl font-bold text-sky-800 dark:text-sky-300 mt-1">{{ summary.menunggu_count ?? 0 }}</div>
          <span class="text-[11px] text-sky-700/80 dark:text-sky-400/80">Total via Link Publik: {{ summary.public_count ?? 0 }}</span>
        </div>
        <div class="rounded-xl border border-rose-200 dark:border-rose-800/70 bg-rose-50/50 dark:bg-rose-950/20 p-4">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-400">Dirujuk</span>
            <Activity class="w-4 h-4 text-rose-600" />
          </div>
          <div class="text-2xl font-bold text-rose-800 dark:text-rose-300 mt-1">{{ summary.rujukan_count ?? 0 }}</div>
        </div>
      </div>

      <!-- ==================== CHARTS ==================== -->
      <div v-if="showCharts" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] p-4">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
            Distribusi Indikator Komorbid
          </h3>
          <BaseChart :option="komorbidChartOption" height="260px" />
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] p-4">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
            Sebaran Peserta Komorbid Per Poliklinik / Wilker
          </h3>
          <BaseChart :option="wilkerChartOption" height="260px" />
        </div>
      </div>

      <!-- ==================== FILTER TOOLBAR ==================== -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] p-3.5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
          <label for="f-kmb-search" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
            Cari Nama / Reg / Vaksin / Dokter
          </label>
          <div class="relative">
            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
            <input
              id="f-kmb-search"
              v-model="filters.search"
              type="text"
              placeholder="Cari peserta komorbid..."
              class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
              @keyup.enter="applyFilters"
            />
          </div>
        </div>

        <div class="w-52">
          <label for="f-kmb-wilker" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
            Poliklinik / Wilker
          </label>
          <select
            id="f-kmb-wilker"
            v-model="filters.wilker"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua Poliklinik/Wilker</option>
            <option v-for="w in wilkerOptions" :key="w.nama" :value="w.nama">{{ w.nama }}</option>
          </select>
        </div>

        <div class="w-40">
          <label for="f-kmb-status" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
            Status Vaksin
          </label>
          <select
            id="f-kmb-status"
            v-model="filters.status_vaksin"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua Status</option>
            <option v-for="s in statusVaksinOptions" :key="s" :value="s">{{ s }}</option>
          </select>
        </div>

        <div class="w-40">
          <label for="f-kmb-flag" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
            Indikator Komorbid
          </label>
          <select
            id="f-kmb-flag"
            v-model="filters.komorbid"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua Komorbid</option>
            <option v-for="(label, key) in komorbidFlags" :key="key" :value="key">{{ label }}</option>
          </select>
        </div>

        <div class="w-32">
          <label for="f-kmb-source" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
            Sumber
          </label>
          <select
            id="f-kmb-source"
            v-model="filters.source"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua</option>
            <option value="public">Form Publik</option>
            <option value="internal">Input Admin</option>
            <option value="import">Import Excel</option>
          </select>
        </div>

        <div class="w-36">
          <label for="f-kmb-bulan" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
            Bulan
          </label>
          <input
            id="f-kmb-bulan"
            v-model="filters.bulan"
            type="month"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          />
        </div>

        <div class="flex items-center gap-1.5">
          <button
            type="button"
            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs font-semibold cursor-pointer"
            @click="applyFilters"
          >
            <Filter class="w-3.5 h-3.5" />
            <span>Filter</span>
          </button>
          <button
            type="button"
            title="Reset Filter"
            aria-label="Reset Filter"
            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            @click="resetFilters"
          >
            <RotateCcw class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>

      <!-- ==================== DATA TABLE ==================== -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 dark:bg-[#0D1419] border-b border-slate-200 dark:border-slate-700/80 text-[10px] uppercase tracking-wider text-slate-500">
                <th class="py-3 px-3.5 font-bold">No. Reg &amp; Tanggal</th>
                <th class="py-3 px-3.5 font-bold">Nama Peserta</th>
                <th class="py-3 px-3.5 font-bold">Poliklinik / Wilker</th>
                <th class="py-3 px-3.5 font-bold">Vaksin &amp; Tujuan</th>
                <th class="py-3 px-3.5 font-bold">Faktor Komorbid</th>
                <th class="py-3 px-3.5 font-bold">TTV &amp; GDS</th>
                <th class="py-3 px-3.5 font-bold">Status Vaksin</th>
                <th class="py-3 px-3.5 font-bold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="!records.data || records.data.length === 0">
                <td colspan="8" class="py-12 text-center text-slate-500">
                  Belum ada data skrining komorbid. Klik <strong>Tambah Komorbid</strong>, <strong>Import Excel</strong>, atau bagikan <strong>Link Publik</strong>.
                </td>
              </tr>
              <tr
                v-for="item in records.data"
                :key="item.id"
                class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition-colors"
              >
                <td class="py-3 px-3.5 whitespace-nowrap">
                  <div class="font-mono font-bold text-[#00695C] dark:text-[#66D1C6]">{{ item.registration_no }}</div>
                  <div class="text-[11px] text-slate-500 mt-0.5">{{ item.tanggal }}</div>
                  <span
                    class="inline-block mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold uppercase"
                    :class="item.source === 'public'
                      ? 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
                      : (item.source === 'import' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300')"
                  >
                    {{ item.source === 'public' ? 'Publik' : (item.source === 'import' ? 'Excel' : 'Internal') }}
                  </span>
                </td>
                <td class="py-3 px-3.5">
                  <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                  <div class="text-[11px] text-slate-500">
                    {{ item.jenis_kelamin === 'L' ? 'Laki-laki' : (item.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                    <span v-if="item.umur_label"> &bull; {{ item.umur_label }}</span>
                  </div>
                </td>
                <td class="py-3 px-3.5 max-w-[200px]">
                  <div class="font-medium text-slate-700 dark:text-slate-200">{{ item.wilker }}</div>
                  <div v-if="item.dokter_penanggung_jawab" class="text-[11px] text-slate-500 truncate">
                    PJ: {{ item.dokter_penanggung_jawab }}
                  </div>
                </td>
                <td class="py-3 px-3.5">
                  <div class="font-semibold text-slate-800 dark:text-slate-100">{{ item.jenis_vaksin || '-' }}</div>
                  <div class="text-[11px] text-slate-500">{{ item.tujuan_negara || '-' }}</div>
                </td>
                <td class="py-3 px-3.5 max-w-[220px]">
                  <div class="flex flex-wrap gap-1">
                    <span
                      v-for="flag in (item.komorbid_list || [])"
                      :key="flag"
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800"
                    >
                      {{ flag }}
                    </span>
                    <span v-if="!item.komorbid_list || item.komorbid_list.length === 0" class="text-slate-400">
                      Tidak ada flag
                    </span>
                  </div>
                  <div v-if="item.riwayat_penyakit_lainnya" class="text-[11px] text-slate-500 mt-1 line-clamp-1" :title="item.riwayat_penyakit_lainnya">
                    {{ item.riwayat_penyakit_lainnya }}
                  </div>
                </td>
                <td class="py-3 px-3.5 whitespace-nowrap">
                  <div v-if="item.sistol || item.diastol" class="font-mono font-semibold text-slate-800 dark:text-slate-100">
                    TD {{ item.sistol || '?' }}/{{ item.diastol || '?' }}
                  </div>
                  <div class="text-[11px] text-slate-500">
                    <span v-if="item.heart_rate">HR {{ item.heart_rate }}</span>
                    <span v-if="item.spo2"> &bull; SpO2 {{ item.spo2 }}%</span>
                    <span v-if="item.gds"> &bull; GDS {{ item.gds }}</span>
                  </div>
                  <span v-if="!item.sistol && !item.diastol && !item.heart_rate && !item.gds" class="text-slate-400">-</span>
                </td>
                <td class="py-3 px-3.5 whitespace-nowrap">
                  <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border" :class="statusBadgeClass(item.status_vaksin)">
                    {{ item.status_vaksin || 'MENUNGGU VERIFIKASI' }}
                  </span>
                  <div v-if="item.rujukan" class="text-[10px] font-bold text-amber-600 mt-1">DIRUJUK</div>
                </td>
                <td class="py-3 px-3.5 whitespace-nowrap text-right">
                  <div class="inline-flex items-center gap-1">
                    <button
                      type="button"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-950/50 cursor-pointer"
                      title="Lihat Detail"
                      @click="openDetail(item)"
                    >
                      <Eye class="w-4 h-4" />
                    </button>
                    <a
                      :href="`/kesehatan-orang/komorbid/${item.id}/pdf`"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/50"
                      title="Cetak PDF A4"
                    >
                      <Printer class="w-4 h-4" />
                    </a>
                    <button
                      type="button"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-teal-600 hover:bg-teal-50 dark:hover:bg-teal-950/50 cursor-pointer"
                      title="Edit / Verifikasi"
                      @click="openEdit(item)"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 cursor-pointer"
                      title="Hapus"
                      @click="deleteRecord(item)"
                    >
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar
          v-if="records.total > 0"
          :links="records.links"
          :from="records.from"
          :to="records.to"
          :total="records.total"
          :per-page="filters.per_page"
          @update:per-page="(n) => { filters.per_page = n; applyFilters(); }"
        />
      </div>
    </div>

    <!-- MODALS -->
    <KomorbidFormModal
      :open="showFormModal"
      :record="editingRecord"
      :wilker-options="wilkerOptions"
      :dokter-options="dokterOptions"
      :komorbid-flags="komorbidFlags"
      :status-vaksin-options="statusVaksinOptions"
      :jenis-vaksin-suggestions="jenisVaksinSuggestions"
      :tujuan-negara-suggestions="tujuanNegaraSuggestions"
      :pemberian-obat-suggestions="pemberianObatSuggestions"
      @close="showFormModal = false"
    />

    <KomorbidDetailModal
      :open="showDetailModal"
      :record="detailRecord"
      :komorbid-flags="komorbidFlags"
      @close="showDetailModal = false"
      @edit="openEdit"
    />

    <KomorbidImportModal
      :open="showImportModal"
      :wilker-options="wilkerOptions"
      @close="showImportModal = false"
    />

    <SharePublicModal
      :show="showShareModal"
      title="Link Pengisian Publik Komorbid Vaksinasi"
      subtitle="Bagikan tautan ini ke petugas Wilker atau calon peserta vaksinasi untuk mengisi skrining komorbid tanpa login."
      :url="publicShareUrl"
      :meta-rows="shareMetaRows"
      accent="teal"
      @close="showShareModal = false"
    />
  </HybridNavbar>
</template>
