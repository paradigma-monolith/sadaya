<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import BaseChart from '../../Components/BaseChart.vue';
import PaginationBar from '../../Components/PaginationBar.vue';
import RujukanFormModal from './components/RujukanFormModal.vue';
import RujukanDetailModal from './components/RujukanDetailModal.vue';
import { useConfirm } from '../../composables/useConfirm';
import { toast } from 'vue-sonner';
import {
  Activity,
  BarChart3,
  Download,
  Edit3,
  Eye,
  FileCheck2,
  FileOutput,
  FileText,
  FileWarning,
  Filter,
  HeartPulse,
  Plus,
  Printer,
  RotateCcw,
  Search,
  Ship,
  Stethoscope,
  Trash2,
  UserCheck,
} from 'lucide-vue-next';

const props = defineProps({
  filters: { type: Object, default: () => ({}) },
  summary: { type: Object, default: () => ({}) },
  records: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  recentPelatukPatients: { type: Array, default: () => [] },
  hubunganOptions: { type: Array, default: () => [] },
});

const { confirm: confirmDialog } = useConfirm();

const showFormModal = ref(false);
const initialFormMode = ref('rujukan');
const editingRecord = ref(null);
const showDetailModal = ref(false);
const detailRecord = ref(null);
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
  jenis_formulir: props.filters?.jenis_formulir || '',
  bulan: props.filters?.bulan || '',
  search: props.filters?.search || '',
  per_page: Number(props.filters?.per_page || 15),
});

watch(
  () => props.filters,
  (val) => {
    filters.wilker = val?.wilker || '';
    filters.jenis_formulir = val?.jenis_formulir || '';
    filters.bulan = val?.bulan || '';
    filters.search = val?.search || '';
    filters.per_page = Number(val?.per_page || 15);
  }
);

const applyFilters = () => {
  router.get(
    '/kesehatan-orang/form-rujukan',
    {
      ...(filters.wilker ? { wilker: filters.wilker } : {}),
      ...(filters.jenis_formulir ? { jenis_formulir: filters.jenis_formulir } : {}),
      ...(filters.bulan ? { bulan: filters.bulan } : {}),
      ...(filters.search ? { search: filters.search } : {}),
      ...(filters.per_page !== 15 ? { per_page: filters.per_page } : {}),
    },
    { preserveState: true, preserveScroll: true }
  );
};

const resetFilters = () => {
  filters.wilker = '';
  filters.jenis_formulir = '';
  filters.bulan = '';
  filters.search = '';
  filters.per_page = 15;
  router.get('/kesehatan-orang/form-rujukan', {}, { preserveState: true, preserveScroll: true });
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filters.wilker) params.set('wilker', filters.wilker);
  if (filters.jenis_formulir) params.set('jenis_formulir', filters.jenis_formulir);
  if (filters.bulan) params.set('bulan', filters.bulan);
  if (filters.search) params.set('search', filters.search);
  const qs = params.toString();
  return `/kesehatan-orang/form-rujukan/export${qs ? `?${qs}` : ''}`;
});

const openCreate = (mode = 'rujukan') => {
  editingRecord.value = null;
  initialFormMode.value = mode;
  showFormModal.value = true;
};

const openEdit = (item) => {
  editingRecord.value = item;
  initialFormMode.value = item?.jenis_formulir || 'rujukan';
  showFormModal.value = true;
};

const openDetail = (item) => {
  detailRecord.value = item;
  showDetailModal.value = true;
};

const handleDelete = async (item) => {
  const accepted = await confirmDialog({
    title: 'Hapus Dokumen Form Rujukan?',
    message: `Dokumen "${item.nama_pasien}" (${item.nomor_surat || item.registration_no}) akan dihapus dari daftar aktif.`,
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal',
    type: 'danger',
  });
  if (!accepted) return;

  router.delete(`/kesehatan-orang/form-rujukan/${item.id}`, {
    preserveScroll: true,
    onSuccess: () => toast.success(`Dokumen ${item.registration_no} berhasil dihapus.`),
    onError: () => toast.error('Gagal menghapus dokumen.'),
  });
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
        name: 'Jumlah Dokumen',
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
        name: 'Total Surat',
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
  <Head title="PELATUK • Form Rujukan • Kesehatan Orang • BKK Bandung" />

  <HybridNavbar mode="inertia" currentRoute="kesehatan-orang.form-rujukan.index">
    <main class="clinical-main space-y-4">
      <!-- Enterprise Header Bar -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0 shadow-xs">
            <FileOutput class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold tracking-wider uppercase bg-[#99CC33] text-[#00332E]">
                PELATUK
              </span>
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Form Rujukan &amp; Pernyataan Menolak Rujukan
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/35">
                <HeartPulse class="w-3 h-3 text-rose-400" />
                <span>Kode Faskes: 32731200001</span>
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Penerbitan Surat Rujukan ke RS/Puskesmas/Klinik dan Surat Pernyataan Penolakan Rujukan Pasien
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

          <a
            :href="exportUrl"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition cursor-pointer"
          >
            <Download class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>Export Excel</span>
          </a>

          <button
            type="button"
            @click="openCreate('penolakan')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
          >
            <FileWarning class="w-3.5 h-3.5" />
            <span>Menolak Rujukan</span>
          </button>

          <button
            type="button"
            @click="openCreate('rujukan')"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold transition cursor-pointer shadow-xs"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Buat Form Rujukan</span>
          </button>
        </div>
      </div>

      <!-- Quick Sub-Menu Tabs (matching PELATUK tabs) -->
      <div class="flex flex-wrap items-center gap-1.5 bg-white dark:bg-slate-900 p-1.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
        <Link
          v-for="tab in SUB_MENUS"
          :key="tab.slug"
          :href="`/kesehatan-orang/pelatuk?tab=${tab.slug}`"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition"
          :class="
            tab.slug === 'form-rujukan'
              ? 'bg-[#005851] text-white shadow-xs'
              : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'
          "
        >
          <component :is="tab.icon" class="w-3.5 h-3.5" />
          <span>{{ tab.label }}</span>
        </Link>
      </div>

      <!-- KPI Summary Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Total Dokumen
            </span>
            <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center">
              <FileText class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ summary.total_filtered ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Total basis data: {{ summary.total_all ?? 0 }}
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Surat Rujukan
            </span>
            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
              <FileOutput class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 clinical-num">
            {{ summary.rujukan_count ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Rujukan ke RS / Puskesmas / Klinik
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Menolak Rujukan
            </span>
            <div class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center">
              <FileWarning class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-rose-600 dark:text-rose-400 clinical-num">
            {{ summary.penolakan_count ?? 0 }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Pernyataan penolakan rujukan bertanda tangan
          </div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Cakupan Wilker
            </span>
            <div class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center">
              <Stethoscope class="w-3.5 h-3.5" />
            </div>
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ (summary.by_wilker || []).length }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            Unit / pos menerbitkan rujukan
          </div>
        </div>
      </div>

      <!-- Optional Charts -->
      <div v-if="showCharts" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
            Distribusi per Wilayah Kerja
          </h3>
          <BaseChart :option="wilkerChartOption" height="250px" />
        </div>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-xs">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
            Tren Bulanan Surat Rujukan &amp; Penolakan
          </h3>
          <BaseChart :option="monthChartOption" height="250px" />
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
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Jenis Formulir</label>
            <select
              v-model="filters.jenis_formulir"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            >
              <option value="">Semua Formulir</option>
              <option value="rujukan">Form Rujukan</option>
              <option value="penolakan">Menolak Rujukan</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Bulan Surat</label>
            <input
              v-model="filters.bulan"
              type="month"
              class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-800 dark:text-slate-100"
            />
          </div>

          <div class="lg:col-span-2">
            <label class="block font-semibold text-slate-600 dark:text-slate-300 mb-1">Pencarian Cepat</label>
            <div class="relative">
              <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                v-model="filters.search"
                type="text"
                placeholder="Nama pasien, NIK, nomor surat, faskes, diagnosa..."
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
                <th class="px-3.5 py-3 font-bold">Nomor &amp; Tanggal</th>
                <th class="px-3.5 py-3 font-bold">Jenis Formulir</th>
                <th class="px-3.5 py-3 font-bold">Pasien &amp; NIK</th>
                <th class="px-3.5 py-3 font-bold">Tujuan / Pernyataan</th>
                <th class="px-3.5 py-3 font-bold">Diagnosa Kerja &amp; Dokter</th>
                <th class="px-3.5 py-3 font-bold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-if="!records?.data || records.data.length === 0">
                <td colspan="6" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                  Belum ada dokumen Form Rujukan atau Pernyataan Menolak Rujukan.
                </td>
              </tr>

              <tr
                v-for="item in records.data"
                :key="item.id"
                class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition"
              >
                <td class="px-3.5 py-3 whitespace-nowrap">
                  <div class="font-mono text-[11px] font-bold text-[#005851] dark:text-[#4fd1c5]">
                    {{ item.nomor_surat || item.registration_no }}
                  </div>
                  <div class="text-slate-700 dark:text-slate-200 font-semibold mt-0.5">
                    {{ item.tanggal_surat }}
                  </div>
                  <div class="text-[11px] text-slate-500 max-w-[175px] truncate">
                    {{ item.wilker }}
                  </div>
                </td>

                <td class="px-3.5 py-3 whitespace-nowrap">
                  <span
                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-bold border"
                    :class="
                      item.jenis_formulir === 'penolakan'
                        ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300'
                    "
                  >
                    <component :is="item.jenis_formulir === 'penolakan' ? FileWarning : FileOutput" class="w-3 h-3" />
                    <span>{{ item.jenis_formulir === 'penolakan' ? 'Menolak Rujukan' : 'Surat Rujukan' }}</span>
                  </span>
                </td>

                <td class="px-3.5 py-3">
                  <div class="font-bold text-slate-900 dark:text-white">{{ item.nama_pasien }}</div>
                  <div class="text-[11px] text-slate-500 font-mono">
                    {{ item.nik ? `NIK: ${item.nik}` : 'NIK: -' }}
                  </div>
                  <div class="text-[11px] text-slate-500 mt-0.5">
                    {{ item.jenis_kelamin || '-' }} &bull; {{ item.usia || '-' }}
                  </div>
                </td>

                <td class="px-3.5 py-3 max-w-xs">
                  <div v-if="item.jenis_formulir === 'rujukan'">
                    <div class="font-semibold text-slate-800 dark:text-slate-100">
                      {{ item.faskes_tujuan || 'RS / Puskesmas / Klinik' }}
                    </div>
                    <div v-if="item.permintaan_bantuan" class="text-[11px] text-slate-500 line-clamp-1">
                      {{ item.permintaan_bantuan }}
                    </div>
                  </div>
                  <div v-else>
                    <div class="font-semibold text-rose-700 dark:text-rose-300">
                      Pembuat: {{ item.nama_penandatangan || item.nama_pasien }}
                    </div>
                    <div class="text-[11px] text-slate-500">
                      Selaku: {{ item.hubungan_pernyataan || 'diri saya sendiri' }}
                    </div>
                  </div>
                </td>

                <td class="px-3.5 py-3 max-w-xs">
                  <div class="font-medium text-slate-700 dark:text-slate-200 line-clamp-2">
                    <span v-if="item.icd_10" class="font-mono font-bold mr-1">[{{ item.icd_10 }}]</span>
                    {{ item.diagnosa_kerja || '-' }}
                  </div>
                  <div class="text-[11px] text-slate-500 mt-0.5">
                    Dr: {{ item.dokter_pemeriksa || '-' }}
                  </div>
                </td>

                <td class="px-3.5 py-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1">
                    <button
                      type="button"
                      @click="openDetail(item)"
                      aria-label="Lihat detail surat rujukan"
                      title="Lihat Detail"
                      class="p-1.5 rounded-lg text-slate-600 hover:text-[#005851] hover:bg-[#E6F7F5] dark:text-slate-300 dark:hover:bg-slate-800 cursor-pointer"
                    >
                      <Eye class="w-4 h-4" />
                    </button>
                    <a
                      :href="`/kesehatan-orang/form-rujukan/${item.id}/pdf`"
                      target="_blank"
                      rel="noopener noreferrer"
                      aria-label="Cetak PDF surat"
                      title="Cetak PDF"
                      class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-slate-800"
                    >
                      <Printer class="w-4 h-4" />
                    </a>
                    <button
                      type="button"
                      @click="openEdit(item)"
                      aria-label="Edit dokumen"
                      title="Edit Dokumen"
                      class="p-1.5 rounded-lg text-sky-600 hover:bg-sky-50 dark:text-sky-400 dark:hover:bg-slate-800 cursor-pointer"
                    >
                      <Edit3 class="w-4 h-4" />
                    </button>
                    <button
                      type="button"
                      @click="handleDelete(item)"
                      aria-label="Hapus dokumen"
                      title="Hapus Dokumen"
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
          <PaginationBar :meta="records" noun="dokumen" />
        </div>
      </div>
    </main>

    <RujukanFormModal
      :open="showFormModal"
      :record="editingRecord"
      :wilkerOptions="wilkerOptions"
      :dokterOptions="dokterOptions"
      :recentPelatukPatients="recentPelatukPatients"
      :hubunganOptions="hubunganOptions"
      :initialMode="initialFormMode"
      @close="showFormModal = false"
    />

    <RujukanDetailModal
      :open="showDetailModal"
      :record="detailRecord"
      @close="showDetailModal = false"
    />
  </HybridNavbar>
</template>
