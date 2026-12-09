<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import BaseChart from '../../Components/BaseChart.vue';
import PaginationBar from '../../Components/PaginationBar.vue';
import PelayananFormModal from './components/PelayananFormModal.vue';
import PelayananDetailModal from './components/PelayananDetailModal.vue';
import PelayananImportModal from './components/PelayananImportModal.vue';
import { useConfirm } from '../../composables/useConfirm';
import { toast } from 'vue-sonner';
import {
  Activity,
  AlertTriangle,
  Ambulance,
  BarChart3,
  Download,
  Edit3,
  Eye,
  FileCheck2,
  FileOutput,
  FileSpreadsheet,
  Filter,
  HeartPulse,
  Plus,
  RotateCcw,
  Search,
  Ship,
  Stethoscope,
  Syringe,
  Trash2,
  Upload,
  UserCheck,
} from 'lucide-vue-next';

const props = defineProps({
  kategori: { type: String, required: true },
  config: { type: Object, required: true },
  riskFactorDefinitions: { type: Object, required: true },
  pemeriksaanFisikOptions: { type: Array, default: () => [] },
  jenisVaksinOptions: { type: Array, default: () => [] },
  wilkerOptions: { type: Array, default: () => [] },
  petugasOptions: { type: Object, default: () => ({ dokter: [], perawat: [] }) },
  filters: { type: Object, default: () => ({}) },
  summary: { type: Object, default: () => ({}) },
  records: { type: Object, required: true },
});

const { confirm: confirmDialog } = useConfirm();

const showFormModal = ref(false);
const editingRecord = ref(null);
const showDetailModal = ref(false);
const detailRecord = ref(null);
const showImportModal = ref(false);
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
  bulan: props.filters?.bulan || '',
  search: props.filters?.search || '',
  per_page: Number(props.filters?.per_page || 15),
});

watch(
  () => props.filters,
  (val) => {
    filters.wilker = val?.wilker || '';
    filters.bulan = val?.bulan || '';
    filters.search = val?.search || '';
    filters.per_page = Number(val?.per_page || 15);
  }
);

const applyFilters = () => {
  router.get(
    '/kesehatan-orang/pelatuk',
    {
      tab: props.config.slug,
      ...(filters.wilker ? { wilker: filters.wilker } : {}),
      ...(filters.bulan ? { bulan: filters.bulan } : {}),
      ...(filters.search ? { search: filters.search } : {}),
      ...(filters.per_page !== 15 ? { per_page: filters.per_page } : {}),
    },
    { preserveState: true, preserveScroll: true }
  );
};

const resetFilters = () => {
  filters.wilker = '';
  filters.bulan = '';
  filters.search = '';
  filters.per_page = 15;
  router.get(
    '/kesehatan-orang/pelatuk',
    { tab: props.config.slug },
    { preserveState: true, preserveScroll: true }
  );
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filters.wilker) params.set('wilker', filters.wilker);
  if (filters.bulan) params.set('bulan', filters.bulan);
  if (filters.search) params.set('search', filters.search);
  const qs = params.toString();
  return `/kesehatan-orang/${props.config.slug}/export${qs ? `?${qs}` : ''}`;
});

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
  const accepted = await confirmDialog({
    title: 'Hapus Data Pelayanan?',
    message: `Apakah Anda yakin ingin menghapus data ${item.nama} (${item.registration_no})?`,
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal',
    type: 'danger',
  });
  if (!accepted) return;

  router.delete(`/kesehatan-orang/${props.config.slug}/${item.id}`, {
    preserveScroll: true,
    onSuccess: () => toast.success(`Data ${item.registration_no} berhasil dihapus.`),
    onError: () => toast.error('Gagal menghapus data.'),
  });
};

const countRiskFlags = (item) => {
  if (!item?.faktor_resiko) return 0;
  return Object.values(item.faktor_resiko).filter(Boolean).length;
};

const getActiveControlBadges = (item) => {
  const badges = [];
  if (item.sks) badges.push({ label: 'SKS', cls: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300' });
  if (item.sklt) badges.push({ label: 'SKLT', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' });
  if (item.sktlt) badges.push({ label: 'Tolak Berangkat', cls: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' });
  if (item.siaos) badges.push({ label: 'SIAOS', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300' });
  if (item.ambulans) badges.push({ label: 'Ambulans', cls: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' });
  if (item.vaksin_yf) badges.push({ label: 'Vaksin YF', cls: 'bg-lime-50 text-lime-700 border-lime-200 dark:bg-lime-950/40 dark:text-lime-300' });
  if (item.vaksin_mm) badges.push({ label: 'Vaksin MM', cls: 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300' });
  if (item.jenis_vaksin) badges.push({ label: `Vaksin: ${item.jenis_vaksin}`, cls: 'bg-cyan-50 text-cyan-700 border-cyan-200 dark:bg-cyan-950/40 dark:text-cyan-300' });
  if (item.edukasi) badges.push({ label: 'Edukasi', cls: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300' });
  return badges;
};

const wilkerChartOption = computed(() => {
  const rows = props.summary?.by_wilker || [];
  return {
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: 12, right: 16, top: 20, bottom: 24, containLabel: true },
    xAxis: {
      type: 'category',
      data: rows.map((r) => r.wilker.replace('Balai Kekarantinaan Kesehatan Kelas I ', 'Induk ').replace('Wilayah Kerja ', 'Wilker ').replace('POS Bandara ', 'Pos ')),
      axisLabel: { fontSize: 10, rotate: rows.length > 3 ? 15 : 0 },
    },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
      {
        name: 'Jumlah Layanan',
        type: 'bar',
        barMaxWidth: 36,
        itemStyle: { color: '#005851', borderRadius: [6, 6, 0, 0] },
        data: rows.map((r) => r.count),
      },
    ],
  };
});

const monthChartOption = computed(() => {
  const rows = props.summary?.by_month || [];
  return {
    tooltip: { trigger: 'axis' },
    grid: { left: 12, right: 16, top: 20, bottom: 24, containLabel: true },
    xAxis: {
      type: 'category',
      data: rows.map((r) => r.bulan),
      axisLabel: { fontSize: 10 },
    },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
      {
        name: 'Tren Bulanan',
        type: 'line',
        smooth: true,
        symbolSize: 8,
        itemStyle: { color: '#00A99D' },
        areaStyle: { color: 'rgba(0, 169, 157, 0.14)' },
        data: rows.map((r) => r.count),
      },
    ],
  };
});

const headerIconComponent = computed(() => {
  return SUB_MENUS.find((m) => m.slug === props.config.slug)?.icon || HeartPulse;
});
</script>

<template>
  <Head :title="`PELATUK • ${config.short_title} • Kesehatan Orang • BKK Bandung`" />

  <HybridNavbar mode="inertia" currentRoute="kesehatan-orang.pelatuk">
    <main class="clinical-main space-y-4">
      <!-- ==================== ENTERPRISE HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0 shadow-xs">
            <component :is="headerIconComponent" class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold tracking-wider uppercase bg-[#99CC33] text-[#00332E]">
                PELATUK
              </span>
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                {{ config.title }}
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/35">
                <HeartPulse class="w-3 h-3 text-rose-400" />
                <span>Kesehatan Orang</span>
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              {{ config.subtitle }}
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button
            type="button"
            @click="showCharts = !showCharts"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition cursor-pointer"
          >
            <BarChart3 class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>{{ showCharts ? 'Sembunyikan Grafik' : 'Grafik Rekap' }}</span>
          </button>

          <button
            type="button"
            @click="showImportModal = true"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition cursor-pointer"
          >
            <Upload class="w-3.5 h-3.5 text-sky-300" />
            <span>Impor Excel</span>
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
            <span>Tambah Data</span>
          </button>
        </div>
      </div>

      <!-- ==================== QUICK SUB-MENU TABS ==================== -->
      <div class="flex flex-wrap items-center gap-1.5 bg-white dark:bg-slate-900 p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <Link
          v-for="tab in SUB_MENUS"
          :key="tab.slug"
          :href="`/kesehatan-orang/pelatuk?tab=${tab.slug}`"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition"
          :class="
            config.slug === tab.slug
              ? 'bg-[#005851] text-white shadow-xs'
              : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'
          "
        >
          <component :is="tab.icon" class="w-3.5 h-3.5" />
          <span>{{ tab.label }}</span>
        </Link>
      </div>

      <!-- ==================== KPI SUMMARY CARDS ==================== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Total Data {{ config.short_title }}
            </span>
            <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center">
              <Activity class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ summary.total_filtered ?? 0 }}
          </div>
          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Total keseluruhan tersimpan: <strong>{{ summary.total_all ?? 0 }}</strong>
          </p>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              {{ config.fields.risk_factors?.length ? 'Faktor Resiko Ditemukan' : 'Pasien Dirujuk (RS)' }}
            </span>
            <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 flex items-center justify-center">
              <AlertTriangle class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ config.fields.risk_factors?.length ? (summary.risk_detected ?? 0) : (summary.rujuk_count ?? 0) }}
          </div>
          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Kasus rujukan tercatat: <strong>{{ summary.rujuk_count ?? 0 }}</strong>
          </p>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              {{
                kategori === 'abk'
                  ? 'Vaksinasi YF / MM'
                  : kategori === 'sks_sklt_siaos'
                  ? 'Penerbitan SKLT'
                  : 'Edukasi & Penyuluhan'
              }}
            </span>
            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
              <component :is="kategori === 'abk' ? Syringe : FileCheck2" class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{
              kategori === 'abk'
                ? (summary.vaksin_count ?? 0)
                : kategori === 'sks_sklt_siaos'
                ? (summary.sklt_count ?? 0)
                : (summary.edukasi_count ?? 0)
            }}
          </div>
          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            {{
              kategori === 'sks_sklt_siaos'
                ? `SKTLT / Tolak Berangkat: ${summary.sktlt_count ?? 0}`
                : 'Tindak lanjut pengendalian layanan'
            }}
          </p>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              {{ kategori === 'sks_sklt_siaos' ? 'Layanan SIAOS & Ambulans' : 'Sebaran Wilayah Kerja' }}
            </span>
            <div class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-400 flex items-center justify-center">
              <Ambulance class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{
              kategori === 'sks_sklt_siaos'
                ? `${summary.siaos_count ?? 0} / ${summary.ambulans_count ?? 0}`
                : (summary.by_wilker?.length ?? 0)
            }}
          </div>
          <p class="text-[11px] text-slate-500 dark:text-slate-400">
            {{ kategori === 'sks_sklt_siaos' ? 'SIAOS / Evakuasi Ambulans' : 'Unit / Wilker melaporkan data' }}
          </p>
        </div>
      </div>

      <!-- ==================== OPTIONAL CHARTS PANEL ==================== -->
      <div v-if="showCharts" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
          <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-2">
            Distribusi Layanan per Wilker / Pos
          </h3>
          <BaseChart :option="wilkerChartOption" height="240px" />
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
          <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100 mb-2">
            Tren Pelayanan Bulanan
          </h3>
          <BaseChart :option="monthChartOption" height="240px" />
        </div>
      </div>

      <!-- ==================== FILTER TOOLBAR ==================== -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
        <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-end text-xs">
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Wilker / Pos</label>
            <select
              v-model="filters.wilker"
              @change="applyFilters"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            >
              <option value="">Semua Wilker / Pos</option>
              <option v-for="w in wilkerOptions" :key="w.kode" :value="w.nama">
                {{ w.nama }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Bulan</label>
            <input
              v-model="filters.bulan"
              type="month"
              @change="applyFilters"
              class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            />
          </div>

          <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Cari Data</label>
            <div class="relative">
              <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                v-model="filters.search"
                type="text"
                placeholder="Nama pasien, kapal, rute, maskapai, diagnosis, dokter..."
                class="w-full pl-8 pr-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
              />
            </div>
          </div>

          <div class="flex items-center gap-2">
            <button
              type="submit"
              class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#005851] hover:bg-[#004640] text-white font-semibold cursor-pointer"
            >
              <Filter class="w-3.5 h-3.5" />
              <span>Filter</span>
            </button>
            <button
              type="button"
              @click="resetFilters"
              class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
              title="Reset Filter"
            >
              <RotateCcw class="w-3.5 h-3.5" />
            </button>
          </div>
        </form>
      </div>

      <!-- ==================== DATA TABLE ==================== -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wider text-slate-600 dark:text-slate-300">
                <th class="px-3.5 py-3 font-bold">Tanggal &amp; Wilker</th>
                <th v-if="config.fields.nama_kapal" class="px-3.5 py-3 font-bold">Nama Kapal</th>
                <th class="px-3.5 py-3 font-bold">Pasien</th>
                <th v-if="config.fields.jenis_pasien || config.fields.penumpang_rute || config.fields.maskapai" class="px-3.5 py-3 font-bold">
                  Rute / Jenis Pasien
                </th>
                <th class="px-3.5 py-3 font-bold">Tanda Vital</th>
                <th class="px-3.5 py-3 font-bold">Keluhan &amp; Diagnosis</th>
                <th class="px-3.5 py-3 font-bold">Pengendalian &amp; Faktor Resiko</th>
                <th class="px-3.5 py-3 font-bold">Petugas</th>
                <th class="px-3.5 py-3 font-bold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-if="!records.data || records.data.length === 0">
                <td colspan="9" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                  <FileSpreadsheet class="w-9 h-9 mx-auto mb-2 text-slate-300 dark:text-slate-600" />
                  <p class="font-semibold text-slate-700 dark:text-slate-200">
                    Belum ada data {{ config.short_title }}
                  </p>
                  <p class="text-[11px] mt-1">
                    Klik <strong>Tambah Data</strong> untuk mencatat pelayanan baru atau gunakan <strong>Impor Excel</strong>.
                  </p>
                </td>
              </tr>

              <tr
                v-for="item in records.data"
                :key="item.id"
                class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors"
              >
                <td class="px-3.5 py-3 whitespace-nowrap">
                  <div class="font-bold text-slate-900 dark:text-slate-100">{{ item.tanggal }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ item.wilker }}</div>
                  <div class="text-[10px] font-mono text-[#005851] dark:text-[#4fd1c5] mt-0.5">{{ item.registration_no }}</div>
                </td>

                <td v-if="config.fields.nama_kapal" class="px-3.5 py-3">
                  <div class="font-semibold text-slate-800 dark:text-slate-100">{{ item.nama_kapal || '-' }}</div>
                </td>

                <td class="px-3.5 py-3">
                  <div class="font-bold text-slate-900 dark:text-slate-100">{{ item.nama }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ item.usia || '-' }} &bull; {{ item.jenis_kelamin || '-' }}
                  </div>
                  <div v-if="item.alamat" class="text-[11px] text-slate-400 truncate max-w-[180px]" :title="item.alamat">
                    {{ item.alamat }}
                  </div>
                </td>

                <td v-if="config.fields.jenis_pasien || config.fields.penumpang_rute || config.fields.maskapai" class="px-3.5 py-3">
                  <div v-if="item.jenis_pasien" class="font-semibold text-slate-800 dark:text-slate-200">
                    {{ item.jenis_pasien }}
                  </div>
                  <div v-if="item.penumpang_rute" class="text-[11px] text-[#005851] dark:text-[#4fd1c5] font-medium">
                    Rute: {{ item.penumpang_rute }}
                  </div>
                  <div v-if="item.maskapai" class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ item.maskapai }}
                  </div>
                </td>

                <td class="px-3.5 py-3 whitespace-nowrap text-[11px] text-slate-600 dark:text-slate-300 font-mono">
                  <div>TD: {{ item.td || '-' }} | N: {{ item.nadi || '-' }}</div>
                  <div>RR: {{ item.rr || '-' }} | SpO2: {{ item.spo2 || '-' }} | T: {{ item.suhu || '-' }}</div>
                </td>

                <td class="px-3.5 py-3 max-w-[240px]">
                  <div class="text-slate-800 dark:text-slate-200 line-clamp-2" :title="item.keluhan">
                    {{ item.keluhan || '-' }}
                  </div>
                  <div v-if="item.diagnosis || item.icd_10" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                    <span>{{ item.diagnosis || '-' }}</span>
                    <span v-if="item.icd_10" class="ml-1 font-mono text-sky-700 dark:text-sky-400">[{{ item.icd_10 }}]</span>
                  </div>
                  <div v-if="(item.pemeriksaan_fisik || []).length > 0" class="flex flex-wrap gap-1 mt-1">
                    <span
                      v-for="pf in item.pemeriksaan_fisik"
                      :key="pf"
                      class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 text-[10px] font-semibold"
                    >
                      {{ pf }}
                    </span>
                  </div>
                </td>

                <td class="px-3.5 py-3">
                  <div class="flex flex-wrap gap-1">
                    <span
                      v-if="countRiskFlags(item) > 0"
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-900/50 dark:text-amber-200"
                    >
                      {{ countRiskFlags(item) }} Faktor Resiko
                    </span>
                    <span
                      v-for="badge in getActiveControlBadges(item)"
                      :key="badge.label"
                      class="px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                      :class="badge.cls"
                    >
                      {{ badge.label }}
                    </span>
                    <span
                      v-if="item.rujuk"
                      class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300"
                    >
                      Rujuk: {{ item.rujuk }}
                    </span>
                    <span
                      v-if="(item.foto_dokumentasi || []).length > 0"
                      class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300"
                    >
                      {{ item.foto_dokumentasi.length }} Foto
                    </span>
                    <span
                      v-if="item.latitude != null && item.longitude != null"
                      class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300"
                    >
                      GPS
                    </span>
                  </div>
                  <div v-if="item.terapi" class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-1">
                    Tx: {{ item.terapi }}
                  </div>
                </td>

                <td class="px-3.5 py-3 whitespace-nowrap text-[11px] text-slate-600 dark:text-slate-300">
                  <div>Dr: {{ item.dokter || '-' }}</div>
                  <div>Prw: {{ item.perawat || '-' }}</div>
                </td>

                <td class="px-3.5 py-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1">
                    <button
                      type="button"
                      @click="openDetail(item)"
                      class="p-1.5 rounded-lg text-slate-600 hover:text-[#005851] hover:bg-[#E6F7F5] dark:text-slate-300 dark:hover:bg-slate-800 cursor-pointer"
                      title="Lihat Detail"
                    >
                      <Eye class="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      @click="openEdit(item)"
                      class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 dark:text-sky-400 dark:hover:bg-slate-800 cursor-pointer"
                      title="Edit Data"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      @click="handleDelete(item)"
                      class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800 cursor-pointer"
                      title="Hapus Data"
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
          <PaginationBar :meta="records" noun="pelayanan" />
        </div>
      </div>
    </main>

    <PelayananFormModal
      :open="showFormModal"
      :record="editingRecord"
      :config="config"
      :riskFactorDefinitions="riskFactorDefinitions"
      :pemeriksaanFisikOptions="pemeriksaanFisikOptions"
      :jenisVaksinOptions="jenisVaksinOptions"
      :wilkerOptions="wilkerOptions"
      :petugasOptions="petugasOptions"
      @close="showFormModal = false"
    />

    <PelayananDetailModal
      :open="showDetailModal"
      :record="detailRecord"
      :config="config"
      :riskFactorDefinitions="riskFactorDefinitions"
      @close="showDetailModal = false"
    />

    <PelayananImportModal
      :open="showImportModal"
      :config="config"
      :wilkerOptions="wilkerOptions"
      @close="showImportModal = false"
    />
  </HybridNavbar>
</template>
