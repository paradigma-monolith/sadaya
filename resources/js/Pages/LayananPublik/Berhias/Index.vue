<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import HybridNavbar from '../../../Components/HybridNavbar.vue';
import BaseChart from '../../../Components/BaseChart.vue';
import PaginationBar from '../../../Components/PaginationBar.vue';
import BerhiasFormModal from './components/BerhiasFormModal.vue';
import BerhiasDetailModal from './components/BerhiasDetailModal.vue';
import SharePublicModal from '../../TravelConsent/components/SharePublicModal.vue';
import { BERHIAS_FOLLOWUP_STATUSES } from '../../../utils/berhiasUtils';
import { buildPublicUrl } from '../../../utils/qrPoster';
import { useConfirm } from '../../../composables/useConfirm';
import {
  Award,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  ClipboardCheck,
  Download,
  Edit3,
  ExternalLink,
  Eye,
  Filter,
  Link2,
  ListChecks,
  Plus,
  Printer,
  QrCode,
  RotateCcw,
  Search,
  Sparkles,
  Trash2,
} from 'lucide-vue-next';

const props = defineProps({
  berhias: {
    type: Object,
    required: true,
  },
  active_tab: {
    type: String,
    default: 'daftar',
  },
});

const { confirm } = useConfirm();
const currentTab = ref(props.active_tab || 'daftar');
const showFormModal = ref(false);
const editingItem = ref(null);
const showDetailModal = ref(false);
const detailItem = ref(null);
const publicFormPath = '/travelconsent/public_berhias';
const showShareModal = ref(false);
const shareTarget = ref(null);
const shareFormMode = ref(false);

const shareUrl = computed(() => {
  if (shareFormMode.value) {
    return buildPublicUrl(publicFormPath);
  }
  if (!shareTarget.value) return '';
  return buildPublicUrl(`/travelconsent/receipt_berhias/${shareTarget.value.registration_no}`);
});

const shareTitle = computed(() =>
  shareFormMode.value
    ? 'Link & QR Form Publik Pemeriksaan BERHIAS'
    : 'Link Publik Bukti Pemeriksaan BERHIAS'
);

const shareSubtitle = computed(() =>
  shareFormMode.value
    ? 'Bagikan tautan atau cetak QR Code ini agar petugas dapat mengisi checklist BERHIAS (10 Kriteria) tanpa login.'
    : 'Dapat diakses publik tanpa login untuk melihat ringkasan & mencetak PDF A4 resmi.'
);

const shareMetaRows = computed(() => {
  if (shareFormMode.value) {
    return [
      {
        label: 'Form Tujuan',
        value: 'Pemeriksaan Kebersihan & Kerapian Kantor (BERHIAS)',
        valueClass: 'font-semibold text-teal-600 dark:text-teal-400',
      },
    ];
  }
  if (!shareTarget.value) return [];
  const item = shareTarget.value;
  return [
    {
      label: 'Nomor Registrasi',
      value: item.registration_no,
      valueClass: 'font-mono font-bold text-emerald-600 dark:text-emerald-400',
    },
    {
      label: 'Gedung / Area',
      value: `${item.gedung_area} (${Number(item.nilai_persen || 0).toFixed(2)}%)`,
      valueClass: 'font-semibold text-slate-800 dark:text-slate-200 truncate max-w-[260px]',
    },
  ];
});

const openShareFormModal = () => {
  shareTarget.value = null;
  shareFormMode.value = true;
  showShareModal.value = true;
};

const openShareReceiptModal = (item) => {
  shareFormMode.value = false;
  shareTarget.value = item;
  showShareModal.value = true;
};

watch(
  () => props.active_tab,
  (val) => {
    if (val) currentTab.value = val;
  }
);

const filters = reactive({
  periode: props.berhias?.filters?.periode || '',
  gedung_area: props.berhias?.filters?.gedung_area || '',
  target: props.berhias?.filters?.target || '',
  search: props.berhias?.filters?.search || '',
});

const applyFilters = () => {
  router.get(
    '/layanan-publik/berhias',
    {
      tab: currentTab.value,
      ...(filters.periode ? { periode: filters.periode } : {}),
      ...(filters.gedung_area ? { gedung_area: filters.gedung_area } : {}),
      ...(filters.target ? { target: filters.target } : {}),
      ...(filters.search ? { search: filters.search } : {}),
    },
    { preserveState: true, preserveScroll: true, replace: true }
  );
};

const resetFilters = () => {
  filters.periode = '';
  filters.gedung_area = '';
  filters.target = '';
  filters.search = '';
  applyFilters();
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filters.periode) params.set('periode', filters.periode);
  if (filters.gedung_area) params.set('gedung_area', filters.gedung_area);
  if (filters.target) params.set('target', filters.target);
  if (filters.search) params.set('search', filters.search);
  const qs = params.toString();
  return `/layanan-publik/berhias/export${qs ? `?${qs}` : ''}`;
});

const openCreateModal = () => {
  editingItem.value = null;
  showFormModal.value = true;
};

const openEditModal = (item) => {
  editingItem.value = item;
  showFormModal.value = true;
};

const openDetailModal = (item) => {
  detailItem.value = item;
  showDetailModal.value = true;
};

const handleDelete = async (item) => {
  const ok = await confirm({
    title: `Hapus Pemeriksaan ${item.registration_no}?`,
    description: `Data pemeriksaan area "${item.gedung_area}" (${item.periode_triwulan}) akan dihapus dari daftar aktif.`,
    confirmLabel: 'Hapus Data',
    variant: 'danger',
  });
  if (!ok) return;

  router.delete(`/layanan-publik/berhias/${item.id}`, {
    preserveScroll: true,
  });
};

const updateFollowUpStatus = (fuItem, newStatus) => {
  router.patch(
    `/layanan-publik/berhias/${fuItem.inspection_id}/follow-up`,
    {
      index: fuItem.index,
      status: newStatus,
      tanggal_selesai: newStatus === 'Selesai'
        ? (fuItem.tanggal_selesai || new Date().toISOString().slice(0, 10))
        : null,
    },
    { preserveScroll: true }
  );
};

const showAreaChart = ref(true);

const computeAreaChartHeight = (count) => `${Math.max(136, count * 25 + 34)}px`;

const buildAreaChartOption = (items) => {
  const labels = items.map((i) => i.gedung_area);
  const values = items.map((i) => Number(i.avg_nilai || 0));

  return {
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      confine: true,
    },
    grid: { left: 8, right: 42, top: 8, bottom: 18, containLabel: true },
    xAxis: {
      type: 'value',
      min: 0,
      max: 100,
      axisLabel: { formatter: '{value}%', fontSize: 10 },
    },
    yAxis: {
      type: 'category',
      inverse: true,
      data: labels,
      axisLabel: { width: 175, overflow: 'truncate', fontSize: 11 },
    },
    series: [
      {
        name: 'Rata-rata Nilai BERHIAS',
        type: 'bar',
        barMaxWidth: 14,
        data: values.map((v) => ({
          value: v,
          itemStyle: { color: v >= 90 ? '#059669' : '#d97706', borderRadius: [0, 4, 4, 0] },
        })),
        label: { show: true, position: 'right', formatter: '{c}%', fontSize: 10.5 },
      },
    ],
  };
};

const areaChartColumns = computed(() => {
  const items = props.berhias?.area_summary || [];
  if (items.length <= 6) {
    return [
      {
        key: 'all',
        option: buildAreaChartOption(items),
        height: computeAreaChartHeight(items.length),
      },
    ];
  }

  const mid = Math.ceil(items.length / 2);
  const leftItems = items.slice(0, mid);
  const rightItems = items.slice(mid);
  const sharedHeight = computeAreaChartHeight(leftItems.length);

  return [
    {
      key: 'left',
      option: buildAreaChartOption(leftItems),
      height: sharedHeight,
    },
    {
      key: 'right',
      option: buildAreaChartOption(rightItems),
      height: sharedHeight,
    },
  ];
});
</script>

<template>
  <Head title="Pemeriksaan BERHIAS — Alat Angkut & Barang" />

  <HybridNavbar mode="inertia" currentRoute="layanan-publik-berhias">
    <main class="clinical-main">
      <!-- ==================== HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0">
            <ClipboardCheck class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Pemeriksaan Kebersihan &amp; Kerapian Kantor (BERHIAS)
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/35">
                <Award class="w-3 h-3 text-sky-300" />
                <span>Alat Angkut &amp; Barang</span>
              </span>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/35">
                Target Minimal 90%
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Instrumen pemeriksaan 10 kriteria BERHIAS, rekapitulasi nilai otomatis, dokumentasi foto, pengesahan, dan tindak lanjut temuan.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-300/40 bg-emerald-950/50 hover:bg-emerald-950/75 text-emerald-100 text-xs font-semibold transition-colors cursor-pointer"
            @click="openShareFormModal"
          >
            <QrCode class="w-3.5 h-3.5" />
            <span>QR Form Publik</span>
          </button>
          <a
            :href="publicFormPath"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#00A99D]/45 bg-[#002B27]/80 hover:bg-[#002B27] text-[#99DFD6] text-xs font-semibold transition-colors"
            title="Buka formulir publik BERHIAS di tab baru"
          >
            <ExternalLink class="w-3.5 h-3.5" />
            <span>Form Publik</span>
          </a>
          <a
            :href="exportUrl"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors"
          >
            <Download class="w-3.5 h-3.5 text-[#99DFD6]" />
            <span>Export Excel (.xlsx)</span>
          </a>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold transition-colors shadow-xs cursor-pointer"
            @click="openCreateModal"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Tambah Pemeriksaan BERHIAS</span>
          </button>
        </div>
      </div>

      <!-- ==================== FILTER TOOLBAR ==================== -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] p-3.5 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Cari No. Reg / Area / Pemeriksa
          </label>
          <div class="relative">
            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
            <input
              v-model="filters.search"
              type="text"
              placeholder="Cari pemeriksaan BERHIAS..."
              class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
              @keyup.enter="applyFilters"
            />
          </div>
        </div>

        <div class="w-44">
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Periode / TW
          </label>
          <select
            v-model="filters.periode"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua Periode</option>
            <option v-for="p in berhias.filter_options.periods" :key="p" :value="p">{{ p }}</option>
          </select>
        </div>

        <div class="w-56">
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Gedung / Area
          </label>
          <select
            v-model="filters.gedung_area"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua Gedung / Area</option>
            <option v-for="a in berhias.filter_options.areas" :key="a" :value="a">{{ a }}</option>
          </select>
        </div>

        <div class="w-44">
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Capaian Target 90%
          </label>
          <select
            v-model="filters.target"
            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
            @change="applyFilters"
          >
            <option value="">Semua Status</option>
            <option value="tercapai">Tercapai (&ge; 90%)</option>
            <option value="belum">Belum Tercapai (&lt; 90%)</option>
          </select>
        </div>

        <div class="flex items-center gap-1.5">
          <button
            type="button"
            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs font-semibold cursor-pointer"
            @click="applyFilters"
          >
            <Filter class="w-3.5 h-3.5" />
            <span>Terapkan</span>
          </button>
          <button
            type="button"
            aria-label="Reset filter BERHIAS"
            title="Reset filter"
            class="p-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            @click="resetFilters"
          >
            <RotateCcw class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>

      <!-- ==================== 4 KPI CARDS ==================== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Total Pemeriksaan
            </span>
            <ClipboardCheck class="w-4 h-4 text-[#00A99D]" />
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ berhias.summary.total_inspections }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Formulir BERHIAS tercatat sesuai filter</div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Rata-rata Nilai BERHIAS
            </span>
            <Sparkles class="w-4 h-4 text-emerald-500" />
          </div>
          <div class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
            {{ Number(berhias.summary.avg_nilai || 0).toFixed(2) }}%
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Ambang target minimal Zona Integritas: 90%</div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Capaian Target &ge; 90%
            </span>
            <CheckCircle2 class="w-4 h-4 text-emerald-500" />
          </div>
          <div class="flex items-baseline justify-between">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ berhias.summary.target_tercapai_count }}
            </span>
            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 clinical-num">
              {{ berhias.summary.target_tercapai_rate }}% lulus
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Inspeksi memenuhi target BERHIAS</div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Tindak Lanjut Temuan
            </span>
            <ListChecks class="w-4 h-4 text-amber-500" />
          </div>
          <div class="flex items-baseline justify-between">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">
              {{ berhias.summary.open_follow_ups }}
            </span>
            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 clinical-num">
              {{ berhias.summary.done_follow_ups }} selesai
            </span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Temuan terbuka vs sudah ditindaklanjuti</div>
        </div>
      </div>

      <!-- ==================== AREA SUMMARY CHART ==================== -->
      <div v-if="(berhias.area_summary || []).length > 0" class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] px-3.5 py-2.5">
        <div class="flex items-center justify-between gap-2" :class="showAreaChart ? 'mb-1.5' : ''">
          <div class="flex items-center gap-2 min-w-0">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 truncate">
              Capaian Rata-rata Nilai BERHIAS per Gedung / Area
            </h2>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0">
              {{ berhias.area_summary.length }} area
            </span>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 shrink-0 cursor-pointer"
            @click="showAreaChart = !showAreaChart"
          >
            <ChevronUp v-if="showAreaChart" class="w-3.5 h-3.5" />
            <ChevronDown v-else class="w-3.5 h-3.5" />
            <span>{{ showAreaChart ? 'Sembunyikan' : 'Tampilkan' }}</span>
          </button>
        </div>

        <div
          v-if="showAreaChart"
          :class="[
            'max-h-[220px] overflow-y-auto pr-1 grid gap-3',
            areaChartColumns.length > 1 ? 'grid-cols-1 lg:grid-cols-2' : 'grid-cols-1',
          ]"
        >
          <div v-for="col in areaChartColumns" :key="col.key" class="min-w-0">
            <BaseChart :option="col.option" :height="col.height" />
          </div>
        </div>
      </div>

      <!-- ==================== TABS ==================== -->
      <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-slate-700/80 pb-2">
        <button
          type="button"
          :class="[
            'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
            currentTab === 'daftar'
              ? 'bg-[#005851] text-white'
              : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'
          ]"
          @click="currentTab = 'daftar'"
        >
          <ClipboardCheck class="w-3.5 h-3.5" />
          <span>Daftar Pemeriksaan BERHIAS ({{ berhias.inspections.total || 0 }})</span>
        </button>
        <button
          type="button"
          :class="[
            'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
            currentTab === 'tindak-lanjut'
              ? 'bg-[#005851] text-white'
              : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'
          ]"
          @click="currentTab = 'tindak-lanjut'"
        >
          <ListChecks class="w-3.5 h-3.5" />
          <span>Pemantauan Tindak Lanjut ({{ (berhias.follow_ups || []).length }})</span>
        </button>
      </div>

      <!-- ==================== TAB: DAFTAR PEMERIKSAAN ==================== -->
      <div v-if="currentTab === 'daftar'" class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700/80 text-xs">
            <thead class="bg-slate-50 dark:bg-slate-900/70">
              <tr>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">No. Reg &amp; Tanggal</th>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">Gedung / Area &amp; Periode</th>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">Pemeriksa</th>
                <th class="px-3.5 py-2.5 text-center font-semibold text-slate-600 dark:text-slate-300">Skor</th>
                <th class="px-3.5 py-2.5 text-center font-semibold text-slate-600 dark:text-slate-300">Nilai &amp; Target</th>
                <th class="px-3.5 py-2.5 text-right font-semibold text-slate-600 dark:text-slate-300">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="item in berhias.inspections.data || []" :key="item.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                <td class="px-3.5 py-2.5">
                  <div class="font-mono font-bold text-[#005851] dark:text-[#4fd1c5]">{{ item.registration_no }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ item.tanggal_pemeriksaan }} {{ item.pukul_pemeriksaan ? `• ${item.pukul_pemeriksaan}` : '' }}
                  </div>
                </td>
                <td class="px-3.5 py-2.5">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">{{ item.gedung_area }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ item.periode_triwulan }} &bull; Pemeriksaan ke-{{ item.pemeriksaan_ke }}
                  </div>
                </td>
                <td class="px-3.5 py-2.5">
                  <div class="font-medium text-slate-800 dark:text-slate-200">{{ item.nama_pemeriksa }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ item.jabatan_pemeriksa || '-' }}</div>
                </td>
                <td class="px-3.5 py-2.5 text-center clinical-num">
                  <div class="font-bold text-slate-800 dark:text-slate-100">{{ item.skor_diperoleh }} / {{ item.skor_maksimum }}</div>
                  <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ item.kriteria_berlaku }} kriteria berlaku</div>
                </td>
                <td class="px-3.5 py-2.5 text-center">
                  <div class="font-bold text-sm clinical-num text-slate-900 dark:text-slate-100">
                    {{ Number(item.nilai_persen).toFixed(2) }}%
                  </div>
                  <span
                    class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold"
                    :class="item.target_tercapai ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'"
                  >
                    {{ item.target_tercapai ? 'Tercapai' : 'Belum Tercapai' }}
                  </span>
                </td>
                <td class="px-3.5 py-2.5">
                  <div class="flex items-center justify-end gap-1.5">
                    <button
                      type="button"
                      aria-label="Lihat detail pemeriksaan"
                      title="Lihat detail"
                      class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#00A99D] cursor-pointer"
                      @click="openDetailModal(item)"
                    >
                      <Eye class="w-3.5 h-3.5" />
                    </button>
                    <button
                      type="button"
                      aria-label="Bagikan link publik bukti pemeriksaan"
                      title="Link Publik Bukti"
                      class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-emerald-600 dark:text-emerald-400 hover:border-emerald-500 cursor-pointer"
                      @click="openShareReceiptModal(item)"
                    >
                      <Link2 class="w-3.5 h-3.5" />
                    </button>
                    <a
                      :href="`/layanan-publik/berhias/${item.id}/pdf`"
                      target="_blank"
                      rel="noopener noreferrer"
                      title="Cetak PDF Resmi"
                      class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-sky-600 dark:text-sky-400 hover:border-sky-500"
                    >
                      <Printer class="w-3.5 h-3.5" />
                    </a>
                    <button
                      type="button"
                      aria-label="Edit pemeriksaan BERHIAS"
                      title="Edit data"
                      class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-amber-600 dark:text-amber-400 hover:border-amber-500 cursor-pointer"
                      @click="openEditModal(item)"
                    >
                      <Edit3 class="w-3.5 h-3.5" />
                    </button>
                    <button
                      type="button"
                      aria-label="Hapus pemeriksaan BERHIAS"
                      title="Hapus data"
                      class="p-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 cursor-pointer"
                      @click="handleDelete(item)"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="(berhias.inspections.data || []).length === 0">
                <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                  Belum ada data pemeriksaan BERHIAS. Klik <strong>Tambah Pemeriksaan BERHIAS</strong> untuk mulai mencatat instrumen.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-700/80">
          <PaginationBar :meta="berhias.inspections" noun="pemeriksaan BERHIAS" />
        </div>
      </div>

      <!-- ==================== TAB: PEMANTAUAN TINDAK LANJUT ==================== -->
      <div v-else class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-[#111820] overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700/80 text-xs">
            <thead class="bg-slate-50 dark:bg-slate-900/70">
              <tr>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">No. Reg &amp; Area</th>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">Kriteria / Area &amp; Temuan</th>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">Tindakan Perbaikan</th>
                <th class="px-3.5 py-2.5 text-left font-semibold text-slate-600 dark:text-slate-300">Penanggung Jawab</th>
                <th class="px-3.5 py-2.5 text-center font-semibold text-slate-600 dark:text-slate-300">Target Tanggal</th>
                <th class="px-3.5 py-2.5 text-center font-semibold text-slate-600 dark:text-slate-300">Status Tindak Lanjut</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="(fu, idx) in berhias.follow_ups || []" :key="`${fu.inspection_id}-${idx}`">
                <td class="px-3.5 py-2.5">
                  <div class="font-mono font-bold text-[#005851] dark:text-[#4fd1c5]">{{ fu.registration_no }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ fu.gedung_area }}</div>
                </td>
                <td class="px-3.5 py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ fu.kriteria_area }}</td>
                <td class="px-3.5 py-2.5 text-slate-700 dark:text-slate-300 space-y-1.5">
                  <div>{{ fu.tindakan_perbaikan }}</div>
                  <div v-if="(fu.fotos || []).length > 0" class="flex flex-wrap gap-1.5">
                    <a
                      v-for="(photo, pIdx) in fu.fotos"
                      :key="pIdx"
                      :href="photo.url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="block w-12 h-9 rounded overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
                    >
                      <img :src="photo.url" :alt="photo.original_name || `Foto Tindak Lanjut #${idx + 1}`" class="w-full h-full object-cover" />
                    </a>
                  </div>
                </td>
                <td class="px-3.5 py-2.5 text-slate-700 dark:text-slate-300">{{ fu.penanggung_jawab }}</td>
                <td class="px-3.5 py-2.5 text-center clinical-num text-slate-600 dark:text-slate-300">{{ fu.target_tanggal || '-' }}</td>
                <td class="px-3.5 py-2.5 text-center">
                  <select
                    :value="fu.status"
                    class="rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] px-2 py-1 text-xs font-semibold text-slate-800 dark:text-slate-100"
                    @change="updateFollowUpStatus(fu, $event.target.value)"
                  >
                    <option v-for="st in BERHIAS_FOLLOWUP_STATUSES" :key="st" :value="st">{{ st }}</option>
                  </select>
                </td>
              </tr>

              <tr v-if="(berhias.follow_ups || []).length === 0">
                <td colspan="6" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                  Belum ada item rencana tindak lanjut temuan pada periode filter ini.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>

    <BerhiasFormModal
      :open="showFormModal"
      :editing-item="editingItem"
      :area-options="berhias.area_options || []"
      @close="showFormModal = false"
      @saved="editingItem = null"
    />

    <BerhiasDetailModal
      :open="showDetailModal"
      :item="detailItem"
      @close="showDetailModal = false"
    />

    <SharePublicModal
      :show="showShareModal && (shareFormMode || Boolean(shareTarget))"
      :title="shareTitle"
      :subtitle="shareSubtitle"
      :url="shareUrl"
      :meta-rows="shareMetaRows"
      accent="teal"
      @close="showShareModal = false"
    />
  </HybridNavbar>
</template>
