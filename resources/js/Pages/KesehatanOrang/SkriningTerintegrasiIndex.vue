<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import BaseChart from '../../Components/BaseChart.vue';
import PaginationBar from '../../Components/PaginationBar.vue';
import SharePublicModal from '../TravelConsent/components/SharePublicModal.vue';
import SkriningFormModal from './components/SkriningFormModal.vue';
import SkriningDetailModal from './components/SkriningDetailModal.vue';
import { useConfirm } from '../../composables/useConfirm';
import { toast } from 'vue-sonner';
import {
  Activity,
  AlertTriangle,
  BarChart3,
  CheckCircle2,
  ClipboardCheck,
  Download,
  Edit3,
  ExternalLink,
  Eye,
  Filter,
  Link2,
  Plus,
  Printer,
  RotateCcw,
  Search,
  ShieldAlert,
  Trash2,
} from 'lucide-vue-next';

const props = defineProps({
  filters: { type: Object, default: () => ({}) },
  summary: { type: Object, default: () => ({}) },
  records: { type: Object, required: true },
  formSchema: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  publicFormPath: { type: String, default: '/skrining-terintegrasi' },
});

const { confirm: confirmDialog } = useConfirm();

const showFormModal = ref(false);
const editingRecord = ref(null);
const showDetailModal = ref(false);
const detailRecord = ref(null);
const showShareModal = ref(false);
const showCharts = ref(false);

const filters = reactive({
  wilker: props.filters?.wilker || '',
  bulan: props.filters?.bulan || '',
  kesimpulan: props.filters?.kesimpulan || '',
  search: props.filters?.search || '',
  per_page: Number(props.filters?.per_page || 15),
});

watch(
  () => props.filters,
  (val) => {
    filters.wilker = val?.wilker || '';
    filters.bulan = val?.bulan || '';
    filters.kesimpulan = val?.kesimpulan || '';
    filters.search = val?.search || '';
    filters.per_page = Number(val?.per_page || 15);
  }
);

const applyFilters = () => {
  router.get(
    '/kesehatan-orang/skrining-terintegrasi',
    {
      ...(filters.wilker ? { wilker: filters.wilker } : {}),
      ...(filters.bulan ? { bulan: filters.bulan } : {}),
      ...(filters.kesimpulan ? { kesimpulan: filters.kesimpulan } : {}),
      ...(filters.search ? { search: filters.search } : {}),
      ...(filters.per_page !== 15 ? { per_page: filters.per_page } : {}),
    },
    { preserveState: true, preserveScroll: true }
  );
};

const resetFilters = () => {
  filters.wilker = '';
  filters.bulan = '';
  filters.kesimpulan = '';
  filters.search = '';
  filters.per_page = 15;
  router.get('/kesehatan-orang/skrining-terintegrasi', {}, { preserveState: true, preserveScroll: true });
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filters.wilker) params.set('wilker', filters.wilker);
  if (filters.bulan) params.set('bulan', filters.bulan);
  if (filters.kesimpulan) params.set('kesimpulan', filters.kesimpulan);
  if (filters.search) params.set('search', filters.search);
  const qs = params.toString();
  return `/kesehatan-orang/skrining-terintegrasi/export${qs ? `?${qs}` : ''}`;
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
    value: 'Skrining Kesehatan Terintegrasi (Tanpa Login)',
    valueClass: 'font-semibold text-teal-600 dark:text-teal-400',
  },
  ...(filters.wilker
    ? [
        {
          label: 'Wilker Terpilih',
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
  editingRecord.value = item;
  showFormModal.value = true;
};

const openDetail = (item) => {
  detailRecord.value = item;
  showDetailModal.value = true;
};

const handleDelete = async (item) => {
  const ok = await confirmDialog({
    title: 'Hapus Data Skrining Terintegrasi?',
    message: `Data atas nama "${item.nama_lengkap}" (${item.registration_no}) akan dihapus dari daftar aktif.`,
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal',
    variant: 'danger',
  });
  if (!ok) return;

  router.delete(`/kesehatan-orang/skrining-terintegrasi/${item.id}`, {
    preserveScroll: true,
    onSuccess: () => toast.success(`Data ${item.registration_no} berhasil dihapus.`),
    onError: () => toast.error('Gagal menghapus data Skrining Terintegrasi.'),
  });
};

const countTbYa = (item) =>
  (props.formSchema.skrining_tb || []).filter((q) => item?.skrining_tb?.[q.key]?.jawaban === 'Ya').length;

const countHivYa = (item) => {
  const utama = item?.skrining_hiv?.utama || item?.skrining_hiv || {};
  return (props.formSchema.skrining_hiv_utama || []).filter((q) => utama?.[q.key]?.jawaban === 'Ya').length;
};

const conclusionBadgeClass = (kesimpulan) => {
  switch (kesimpulan) {
    case 'FIT':
      return 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-900/50 dark:text-emerald-200';
    case 'FIT WITH NOTE':
      return 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/50 dark:text-amber-200';
    case 'UNFIT':
      return 'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-900/50 dark:text-rose-200';
    default:
      return 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-800 dark:text-slate-300';
  }
};

const wilkerChartOption = computed(() => {
  const rows = props.summary?.by_wilker || [];
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 10, right: 20, top: 20, bottom: 20, containLabel: true },
    xAxis: { type: 'value', allowDecimals: false },
    yAxis: {
      type: 'category',
      inverse: true,
      data: rows.map((r) => r.name),
      axisLabel: { width: 150, overflow: 'truncate', fontSize: 11 },
    },
    series: [
      {
        name: 'Jumlah Peserta',
        type: 'bar',
        data: rows.map((r) => r.total),
        itemStyle: { color: '#005851', borderRadius: [0, 6, 6, 0] },
        barMaxWidth: 20,
      },
    ],
  };
});

const monthChartOption = computed(() => {
  const rows = props.summary?.by_month || [];
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 10, right: 16, top: 24, bottom: 24, containLabel: true },
    xAxis: { type: 'category', data: rows.map((r) => r.label), axisLabel: { fontSize: 11 } },
    yAxis: { type: 'value', allowDecimals: false },
    series: [
      {
        name: 'Total Pemeriksaan',
        type: 'bar',
        data: rows.map((r) => r.total),
        itemStyle: { color: '#0284c7', borderRadius: [6, 6, 0, 0] },
        barMaxWidth: 28,
      },
    ],
  };
});
</script>

<template>
  <Head title="Kesehatan Orang — Skrining Terintegrasi" />

  <HybridNavbar mode="inertia" currentRoute="kesehatan-orang.skrining-terintegrasi.index">
    <main class="clinical-main space-y-4">
      <!-- Enterprise Header Bar -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0 shadow-xs">
            <ClipboardCheck class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold tracking-wider uppercase bg-[#99CC33] text-[#00332E]">
                SKRINING TERINTEGRASI
              </span>
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Pemeriksaan Kesehatan Terintegrasi
              </h1>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Penjamah Makanan, Faktor Risiko PTM, TB, HIV-AIDS, Kesehatan Jiwa Dewasa, Faktor Resiko Hati &amp; Pemeriksaan Fisik
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button
            type="button"
            @click="showShareModal = true"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-emerald-300/40 bg-emerald-950/50 hover:bg-emerald-950/75 text-xs font-semibold text-emerald-100 transition cursor-pointer"
          >
            <Link2 class="w-3.5 h-3.5" />
            <span>Link Publik</span>
          </button>

          <a
            :href="publicFormPath"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition"
          >
            <ExternalLink class="w-3.5 h-3.5" />
            <span>Buka Form Publik</span>
          </a>

          <button
            type="button"
            @click="showCharts = !showCharts"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition cursor-pointer"
          >
            <BarChart3 class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>{{ showCharts ? 'Sembunyikan Grafik' : 'Statistik & Grafik' }}</span>
          </button>

          <a
            :href="exportUrl"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition cursor-pointer"
          >
            <Download class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>Export Excel</span>
          </a>

          <button
            type="button"
            @click="openCreate"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold transition cursor-pointer shadow-xs"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Tambah Skrining</span>
          </button>
        </div>
      </div>

      <!-- KPI Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Total Skrining
            </span>
            <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center">
              <Activity class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ summary.total_filtered ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Total basis data: {{ summary.total_all ?? 0 }} • Penjamah: {{ summary.penjamah_count ?? 0 }}
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Kesimpulan FIT
            </span>
            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
              <CheckCircle2 class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 clinical-num">
            {{ summary.fit_count ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Fit With Note: {{ summary.fit_with_note_count ?? 0 }} • Unfit: {{ summary.unfit_count ?? 0 }}
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Temuan Gejala TB
            </span>
            <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
              <AlertTriangle class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ summary.tb_risk_count ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Peserta dengan &ge; 1 jawaban Ya pada Skrining TB
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Risiko HIV / Rujukan
            </span>
            <div class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center">
              <ShieldAlert class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ summary.hiv_risk_count ?? 0 }} / {{ summary.rujukan_count ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Risiko HIV (&ge;3 Ya / Reaktif) &bull; Dirujuk ke Fasyankes
          </div>
        </div>
      </div>

      <!-- Optional Charts -->
      <div v-if="showCharts" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
            Distribusi per Wilker / Lokasi
          </h3>
          <BaseChart :option="wilkerChartOption" height="260px" />
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
            Tren Bulanan Pemeriksaan Terintegrasi
          </h3>
          <BaseChart :option="monthChartOption" height="260px" />
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs">
        <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-xs">
          <div>
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Wilker / Pos</label>
            <select
              v-model="filters.wilker"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            >
              <option value="">Semua Wilker</option>
              <option v-for="w in wilkerOptions" :key="w.kode" :value="w.nama">
                {{ w.nama }}
              </option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Bulan Periksa</label>
            <input
              v-model="filters.bulan"
              type="month"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            />
          </div>

          <div>
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Kesimpulan</label>
            <select
              v-model="filters.kesimpulan"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            >
              <option value="">Semua Status</option>
              <option v-for="opt in formSchema.kesimpulan_options" :key="opt" :value="opt">
                {{ opt }}
              </option>
            </select>
          </div>

          <div class="lg:col-span-2">
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Pencarian Cepat</label>
            <div class="relative">
              <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                v-model="filters.search"
                type="text"
                placeholder="Nama, No. KTP, Tempat, Diagnosa, ICD-10, Dokter..."
                class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
              />
            </div>
          </div>

          <div class="flex items-center gap-2">
            <button
              type="submit"
              class="flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#005851] hover:bg-[#004640] text-white font-semibold cursor-pointer"
            >
              <Filter class="w-3.5 h-3.5" />
              <span>Filter</span>
            </button>
            <button
              type="button"
              @click="resetFilters"
              aria-label="Reset filter"
              title="Reset Filter"
              class="p-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-pointer"
            >
              <RotateCcw class="w-4 h-4" />
            </button>
          </div>
        </form>
      </div>

      <!-- Data Table -->
      <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
              <tr>
                <th class="px-3.5 py-3 font-bold">Registrasi &amp; Tanggal</th>
                <th class="px-3.5 py-3 font-bold">Identitas Peserta</th>
                <th class="px-3.5 py-3 font-bold">Fisik &amp; Lab</th>
                <th class="px-3.5 py-3 font-bold">Temuan &amp; Diagnosa</th>
                <th class="px-3.5 py-3 font-bold">Kesimpulan &amp; Dokter</th>
                <th class="px-3.5 py-3 font-bold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-if="!records?.data || records.data.length === 0">
                <td colspan="6" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                  Belum ada data Skrining Terintegrasi yang tercatat untuk filter ini.
                </td>
              </tr>

              <tr
                v-for="item in records.data"
                :key="item.id"
                class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition"
              >
                <td class="px-3.5 py-3 whitespace-nowrap">
                  <div class="font-mono text-[11px] font-bold text-[#005851] dark:text-[#4fd1c5]">
                    {{ item.registration_no }}
                  </div>
                  <div class="text-slate-700 dark:text-slate-200 font-semibold mt-0.5">
                    {{ item.tanggal_periksa }}
                  </div>
                  <div class="text-[11px] text-slate-500 max-w-[180px] truncate" :title="item.tempat">
                    {{ item.tempat }}
                  </div>
                </td>

                <td class="px-3.5 py-3">
                  <div class="font-bold text-slate-900 dark:text-white">{{ item.nama_lengkap }}</div>
                  <div class="text-[11px] text-slate-500 font-mono">
                    {{ item.no_ktp ? `NIK: ${item.no_ktp}` : 'NIK: -' }}
                  </div>
                  <div class="text-[11px] text-slate-500 mt-0.5">
                    {{ item.jenis_kelamin || '-' }} &bull; {{ item.usia || '-' }}
                    <span
                      v-if="item.is_penjamah_makanan"
                      class="ml-1 px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-200 text-[10px] font-semibold"
                    >
                      Penjamah
                    </span>
                  </div>
                </td>

                <td class="px-3.5 py-3 whitespace-nowrap text-[11px] text-slate-600 dark:text-slate-300">
                  <div>TD: <strong>{{ item.tekanan_darah || '-' }}</strong> &bull; T: <strong>{{ item.suhu || '-' }}</strong></div>
                  <div>GDS: <strong>{{ item.gula_darah || '-' }}</strong> &bull; Kol: <strong>{{ item.kolesterol || '-' }}</strong></div>
                  <div>HIV: <strong>{{ item.rapid_hiv || '-' }}</strong></div>
                </td>

                <td class="px-3.5 py-3 max-w-xs">
                  <div class="flex flex-wrap gap-1 mb-1">
                    <span
                      v-if="countTbYa(item) > 0"
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300"
                    >
                      TB: {{ countTbYa(item) }} Ya
                    </span>
                    <span
                      v-if="countHivYa(item) >= 3"
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300"
                    >
                      HIV: {{ countHivYa(item) }} Ya
                    </span>
                    <span
                      v-if="item.icd_10"
                      class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-200"
                    >
                      {{ item.icd_10 }}
                    </span>
                  </div>
                  <div class="text-slate-700 dark:text-slate-200 line-clamp-2">
                    {{ item.diagnosa_medis || 'Tidak ada catatan diagnosa' }}
                  </div>
                </td>

                <td class="px-3.5 py-3 whitespace-nowrap">
                  <span
                    class="inline-block px-2.5 py-0.5 rounded-full text-[10.5px] font-bold border"
                    :class="conclusionBadgeClass(item.kesimpulan)"
                  >
                    {{ item.kesimpulan || '-' }}
                  </span>
                  <div class="text-[11px] text-slate-500 mt-1 max-w-[160px] truncate">
                    Dr: {{ item.dokter_pemeriksa || '-' }}
                  </div>
                </td>

                <td class="px-3.5 py-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1">
                    <button
                      type="button"
                      @click="openDetail(item)"
                      aria-label="Lihat detail skrining"
                      title="Lihat Detail"
                      class="p-1.5 rounded-lg text-slate-600 hover:text-[#005851] hover:bg-[#E6F7F5] dark:text-slate-300 dark:hover:bg-slate-800 cursor-pointer"
                    >
                      <Eye class="w-4 h-4" />
                    </button>
                    <a
                      :href="`/kesehatan-orang/skrining-terintegrasi/${item.id}/pdf`"
                      target="_blank"
                      rel="noopener noreferrer"
                      aria-label="Cetak PDF formulir"
                      title="Cetak PDF"
                      class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-slate-800"
                    >
                      <Printer class="w-4 h-4" />
                    </a>
                    <button
                      type="button"
                      @click="openEdit(item)"
                      aria-label="Edit skrining"
                      title="Edit Data"
                      class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 dark:text-sky-400 dark:hover:bg-slate-800 cursor-pointer"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      @click="handleDelete(item)"
                      aria-label="Hapus skrining"
                      title="Hapus Data"
                      class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800 cursor-pointer"
                    >
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
          <PaginationBar :meta="records" noun="skrining" />
        </div>
      </div>
    </main>

    <SkriningFormModal
      :open="showFormModal"
      :record="editingRecord"
      :formSchema="formSchema"
      :wilkerOptions="wilkerOptions"
      :dokterOptions="dokterOptions"
      @close="showFormModal = false"
    />

    <SkriningDetailModal
      :open="showDetailModal"
      :record="detailRecord"
      :formSchema="formSchema"
      @close="showDetailModal = false"
    />

    <SharePublicModal
      :show="showShareModal"
      title="Link Pengisian Publik Skrining Terintegrasi"
      subtitle="Bagikan tautan ini ke petugas Wilker atau peserta pemeriksaan untuk mengisi Formulir Pemeriksaan Kesehatan Terintegrasi tanpa login."
      :url="publicShareUrl"
      :meta-rows="shareMetaRows"
      accent="teal"
      @close="showShareModal = false"
    />
  </HybridNavbar>
</template>
