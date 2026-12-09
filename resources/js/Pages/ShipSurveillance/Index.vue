<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import DataKedatanganTab from './tabs/DataKedatanganTab.vue';
import PemeriksaanKapalTab from './tabs/PemeriksaanKapalTab.vue';
import LaporanKinerjaTab from './tabs/LaporanKinerjaTab.vue';
import ZonaMerahTab from './tabs/ZonaMerahTab.vue';
import SurveillanceModals from './components/SurveillanceModals.vue';
import BoardingInspectionModal from './components/BoardingInspectionModal.vue';
import SharePublicModal from '../TravelConsent/components/SharePublicModal.vue';
import { formatNumber } from './utils/formatters';
import { buildPublicUrl } from '../../utils/qrPoster';
import {
  Ship,
  Anchor,
  Download,
  ExternalLink,
  Layers,
  FileBarChart,
  ChevronDown,
  Globe,
  UploadCloud,
  Flag,
  ClipboardCheck,
  Plus,
  QrCode,
} from 'lucide-vue-next';

const props = defineProps({
  active_tab: {
    type: String,
    default: 'data',
  },
  surveillances: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  ports: {
    type: Array,
    default: () => [],
  },
  summary: {
    type: Object,
    default: () => ({}),
  },
  pnbp_per_pelabuhan: {
    type: Array,
    default: () => [],
  },
  top_verifikators: {
    type: Array,
    default: () => [],
  },
  kpi_targets: {
    type: Object,
    default: () => ({}),
  },
  quarantine_questions: {
    type: Object,
    default: () => ({}),
  },
  red_zones_data: {
    type: Object,
    default: () => ({ countries: [], summary: { total: 0, red_count: 0, safe_count: 0 }, logs: [] }),
  },
  boarding_data: {
    type: Object,
    default: () => ({
      inspections: { data: [], total: 0 },
      filters: {},
      stats: { total: 0, dokumen_kesehatan: 0, hygiene_sanitasi: 0, obat_p3k: 0, kutu_busuk: 0 },
      arrival_options: [],
    }),
  },
});

const VALID_TABS = ['data', 'pemeriksaan', 'laporan', 'red-zones'];
const activeTab = ref(VALID_TABS.includes(props.active_tab) ? props.active_tab : 'data');

watch(
  () => props.active_tab,
  (nextTab) => {
    if (VALID_TABS.includes(nextTab)) {
      activeTab.value = nextTab;
    }
  }
);

const switchTab = (tab) => {
  if (!VALID_TABS.includes(tab)) return;
  activeTab.value = tab;
  if (typeof window !== 'undefined') {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
  }
};

// Keep Red Zones state reactive so tab count stays synced immediately
const redZonesState = ref(
  props.red_zones_data || { countries: [], summary: { total: 0, red_count: 0, safe_count: 0 }, logs: [] }
);

watch(
  () => props.red_zones_data,
  (nextData) => {
    if (nextData) {
      redZonesState.value = nextData;
    }
  }
);

const tabs = computed(() => [
  {
    id: 'data',
    label: 'Data Kedatangan',
    icon: Layers,
    count: formatNumber(props.summary?.total_kapal ?? props.surveillances?.total ?? 0),
    accent: 'default',
  },
  {
    id: 'pemeriksaan',
    label: 'Pemeriksaan Kapal (4 Form)',
    icon: ClipboardCheck,
    count: formatNumber(props.boarding_data?.stats?.total ?? 0),
    accent: 'default',
  },
  {
    id: 'laporan',
    label: 'Laporan & Analitik Kinerja',
    icon: FileBarChart,
    count: `${props.pnbp_per_pelabuhan?.length || 0} Wilker`,
    accent: 'default',
  },
  {
    id: 'red-zones',
    label: 'Zona Merah (PDF)',
    icon: UploadCloud,
    count: redZonesState.value?.summary?.red_count || 0,
    accent: 'rose',
  },
]);

const exportCsvUrl = computed(() => {
  const params = new URLSearchParams();
  if (props.filters?.pelabuhan) params.set('pelabuhan', props.filters.pelabuhan);
  if (props.filters?.kategori) params.set('kategori', props.filters.kategori);
  if (props.filters?.kresiko) params.set('kresiko', props.filters.kresiko);
  if (props.filters?.status) params.set('status', props.filters.status);
  const qs = params.toString();
  return qs ? `/ship-surveillance/export/csv?${qs}` : '/ship-surveillance/export/csv';
});

// Shared Modal States
const activeItem = ref(null);
const showDetailModal = ref(false);
const showVerifyModal = ref(false);
const verifyTarget = ref(null);

const openDetailModal = (item) => {
  activeItem.value = item;
  showDetailModal.value = true;
};

const closeDetailModal = () => {
  activeItem.value = null;
  showDetailModal.value = false;
};

const openVerifyModal = (item) => {
  verifyTarget.value = item;
  showVerifyModal.value = true;
};

const closeVerifyModal = () => {
  verifyTarget.value = null;
  showVerifyModal.value = false;
};

// Boarding Inspection Modal State (4 Formulir TANGKAP)
const showBoardingModal = ref(false);
const editingBoarding = ref(null);
const prefillArrival = ref(null);
const initialBoardingType = ref('dokumen_kesehatan');

const openCreateBoarding = (opts = {}) => {
  editingBoarding.value = null;
  prefillArrival.value = opts?.arrival || (opts?.nama_kapal ? opts : null);
  initialBoardingType.value = opts?.formType || 'dokumen_kesehatan';
  showBoardingModal.value = true;
};

const openEditBoarding = (record) => {
  editingBoarding.value = record;
  prefillArrival.value = null;
  initialBoardingType.value = record?.form_type || 'dokumen_kesehatan';
  showBoardingModal.value = true;
};

const closeBoardingModal = () => {
  showBoardingModal.value = false;
  editingBoarding.value = null;
  prefillArrival.value = null;
};

// Portal Pelayanan TANGKAP Dropdown State
const showPortalDropdown = ref(false);
const portalDropdownRef = ref(null);
const showQrShareModal = ref(false);
const qrShareData = ref({
  title: 'Portal Self-Assessment Karantina Kapal (TANGKAP)',
  subtitle: 'Bagikan atau cetak QR Code ini agar agen kapal / nakhoda dapat mengisi formulir TANGKAP tanpa login.',
  path: '/ship-surveillance/portal',
  formName: 'Portal Utama TANGKAP',
});

const qrShareUrl = computed(() => buildPublicUrl(qrShareData.value.path));
const qrShareMetaRows = computed(() => [
  {
    label: 'Layanan Publik',
    value: qrShareData.value.formName,
    valueClass: 'font-semibold text-teal-600 dark:text-teal-400',
  },
]);

const openTangkapQr = (item) => {
  qrShareData.value = item;
  showPortalDropdown.value = false;
  showQrShareModal.value = true;
};

const handleDocumentClick = (e) => {
  if (portalDropdownRef.value && !portalDropdownRef.value.contains(e.target)) {
    showPortalDropdown.value = false;
  }
};

onMounted(() => {
  if (typeof document !== 'undefined') {
    document.addEventListener('click', handleDocumentClick);
  }
});

onUnmounted(() => {
  if (typeof document !== 'undefined') {
    document.removeEventListener('click', handleDocumentClick);
  }
});
</script>

<template>
  <Head title="Pengawasan Kedatangan Kapal (TANGKAP) &bull; BKK Bandung" />

  <HybridNavbar mode="inertia" currentRoute="ship-surveillance">
    <main class="clinical-main">

      <!-- ==================== HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-lg bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0">
            <Anchor class="w-4 h-4" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-[15px] font-bold tracking-tight text-white">
                Pengawasan Kedatangan Kapal (TANGKAP)
              </h1>
              <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/80 text-[#99DFD6] border border-[#00A99D]/30">
                Kekarantinaan Pelabuhan
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Self-Assessment Maritime Declaration of Health, Skoring Faktor Risiko, Verifikasi Sandar &amp; Estimasi PNBP.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
          <!-- Input 4 Form Pemeriksaan Kapal -->
          <button
            type="button"
            @click="openCreateBoarding()"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#99CC33]/40 bg-[#002B27] hover:bg-[#003b36] text-xs font-semibold text-[#99CC33] transition-colors cursor-pointer"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Pemeriksaan Kapal</span>
          </button>

          <!-- Export CSV -->
          <a
            :href="exportCsvUrl"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors"
          >
            <Download class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>Export CSV</span>
          </a>

          <!-- QR Portal TANGKAP -->
          <button
            type="button"
            @click="openTangkapQr({
              title: 'Portal Utama TANGKAP (Karantina Kapal)',
              subtitle: 'Bagikan atau cetak QR Code ini agar agen kapal atau nakhoda dapat mengakses portal TANGKAP tanpa login.',
              path: '/ship-surveillance/portal',
              formName: 'Portal Pilihan Formulir Kedatangan Kapal',
            })"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-emerald-300/40 bg-emerald-950/50 hover:bg-emerald-950/75 text-emerald-100 text-xs font-semibold transition-colors cursor-pointer"
            title="Tampilkan & Cetak QR Code Portal TANGKAP"
          >
            <QrCode class="w-3.5 h-3.5" />
            <span>QR TANGKAP</span>
          </button>

          <!-- Portal Pelayanan Dropdown (TANGKAP) -->
          <div ref="portalDropdownRef" class="relative inline-flex items-center">
            <a
              href="/ship-surveillance/portal"
              target="_blank"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-l-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold transition-colors cursor-pointer"
              title="Buka Portal Self-Assessment TANGKAP"
            >
              <ExternalLink class="w-3.5 h-3.5" />
              <span>Portal TANGKAP</span>
            </a>
            <button
              type="button"
              @click="showPortalDropdown = !showPortalDropdown"
              class="px-2 py-1.5 rounded-r-lg bg-[#009388] hover:bg-[#007e74] text-white text-xs border-l border-white/20 transition-colors flex items-center justify-center cursor-pointer"
              title="Pilih Formulir Spesifik"
              aria-label="Pilih Formulir Spesifik Portal TANGKAP"
            >
              <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': showPortalDropdown }" />
            </button>

            <div
              v-if="showPortalDropdown"
              class="absolute right-0 top-full mt-1.5 w-68 bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-700/90 rounded-xl shadow-xl z-50 p-1.5 space-y-0.5 text-slate-800 dark:text-slate-100"
            >
              <div class="px-2.5 py-1 text-[10px] font-mono uppercase text-slate-400 dark:text-slate-500 tracking-wider">
                Portal Karantina Kesehatan (TANGKAP)
              </div>

              <div class="flex items-center gap-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800/70 transition-colors pr-1">
                <a
                  href="/ship-surveillance/portal"
                  target="_blank"
                  @click="showPortalDropdown = false"
                  class="flex-1 min-w-0 flex items-start gap-2 p-2 text-xs text-slate-700 dark:text-slate-200 group"
                >
                  <div class="w-6 h-6 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                    <Globe class="w-3.5 h-3.5" />
                  </div>
                  <div class="min-w-0">
                    <div class="font-semibold text-slate-900 dark:text-slate-100 group-hover:text-[#00A99D] transition-colors">
                      Portal Utama TANGKAP ↗
                    </div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 line-clamp-1">
                      Pilihan formulir kedatangan kapal
                    </div>
                  </div>
                </a>
                <button
                  type="button"
                  title="Cetak QR Code Portal Utama TANGKAP"
                  aria-label="Cetak QR Code Portal Utama TANGKAP"
                  class="p-1.5 rounded-md text-slate-400 hover:text-[#005851] hover:bg-emerald-50 dark:hover:bg-emerald-950/50 cursor-pointer shrink-0"
                  @click.stop="openTangkapQr({
                    title: 'Portal Utama TANGKAP (Karantina Kapal)',
                    subtitle: 'Bagikan atau cetak QR Code ini agar agen kapal atau nakhoda dapat memilih formulir TANGKAP tanpa login.',
                    path: '/ship-surveillance/portal',
                    formName: 'Portal Utama TANGKAP',
                  })"
                >
                  <QrCode class="w-4 h-4" />
                </button>
              </div>

              <div class="flex items-center gap-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800/70 transition-colors pr-1">
                <a
                  href="/ship-surveillance/assessment/domestic"
                  target="_blank"
                  @click="showPortalDropdown = false"
                  class="flex-1 min-w-0 flex items-start gap-2 p-2 text-xs text-slate-700 dark:text-slate-200 group"
                >
                  <div class="w-6 h-6 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                    <Flag class="w-3.5 h-3.5" />
                  </div>
                  <div class="min-w-0">
                    <div class="font-semibold text-slate-900 dark:text-slate-100 group-hover:text-[#00A99D] transition-colors">
                      Kapal Dari Dalam Negeri ↗
                    </div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 line-clamp-1">
                      Formulir self-assessment rute domestik
                    </div>
                  </div>
                </a>
                <button
                  type="button"
                  title="Cetak QR Code Form Kapal Dalam Negeri"
                  aria-label="Cetak QR Code Form Kapal Dalam Negeri"
                  class="p-1.5 rounded-md text-slate-400 hover:text-[#005851] hover:bg-emerald-50 dark:hover:bg-emerald-950/50 cursor-pointer shrink-0"
                  @click.stop="openTangkapQr({
                    title: 'Self-Assessment Kapal Dalam Negeri (TANGKAP)',
                    subtitle: 'Scan QR Code ini untuk mengisi Formulir Kedatangan Kapal Rute Domestik tanpa login.',
                    path: '/ship-surveillance/assessment/domestic',
                    formName: 'Form Domestik TANGKAP',
                  })"
                >
                  <QrCode class="w-4 h-4" />
                </button>
              </div>

              <div class="flex items-center gap-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800/70 transition-colors pr-1">
                <a
                  href="/ship-surveillance/assessment/international"
                  target="_blank"
                  @click="showPortalDropdown = false"
                  class="flex-1 min-w-0 flex items-start gap-2 p-2 text-xs text-slate-700 dark:text-slate-200 group"
                >
                  <div class="w-6 h-6 rounded-md bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                    <Ship class="w-3.5 h-3.5" />
                  </div>
                  <div class="min-w-0">
                    <div class="font-semibold text-slate-900 dark:text-slate-100 group-hover:text-[#00A99D] transition-colors">
                      Ship Arriving from Abroad ↗
                    </div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 line-clamp-1">
                      Form English kapal luar negeri (TANGKAP)
                    </div>
                  </div>
                </a>
                <button
                  type="button"
                  title="Cetak QR Code Ship Arriving from Abroad"
                  aria-label="Cetak QR Code Ship Arriving from Abroad"
                  class="p-1.5 rounded-md text-slate-400 hover:text-[#005851] hover:bg-emerald-50 dark:hover:bg-emerald-950/50 cursor-pointer shrink-0"
                  @click.stop="openTangkapQr({
                    title: 'Ship Arriving from Abroad (TANGKAP)',
                    subtitle: 'Scan this QR Code to submit International Ship Quarantine Self-Assessment without login.',
                    path: '/ship-surveillance/assessment/international',
                    formName: 'International Form (English)',
                  })"
                >
                  <QrCode class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== MULTI-TAB NAVIGATION ==================== -->
      <div class="clinical-tabs">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          @click="switchTab(tab.id)"
          class="clinical-tab"
          :class="activeTab === tab.id ? 'clinical-tab-active' : 'clinical-tab-inactive'"
        >
          <component :is="tab.icon" class="w-3.5 h-3.5" />
          <span>{{ tab.label }}</span>
          <span
            class="px-1.5 py-0.2 rounded text-[10px] font-mono clinical-num"
            :class="activeTab === tab.id
              ? 'bg-white/20 text-white'
              : tab.accent === 'rose'
                ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300'
                : 'bg-white/70 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
          >
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- ==================== TAB CONTENTS ==================== -->
      <DataKedatanganTab
        v-show="activeTab === 'data'"
        :surveillances="surveillances"
        :filters="filters"
        :ports="ports"
        @open-detail="openDetailModal"
        @open-verify="openVerifyModal"
        @open-inspect="(item) => openCreateBoarding({ arrival: item })"
      />

      <PemeriksaanKapalTab
        v-show="activeTab === 'pemeriksaan'"
        :boarding-data="boarding_data"
        :ports="ports"
        @open-create="openCreateBoarding"
        @open-edit="openEditBoarding"
      />

      <LaporanKinerjaTab
        v-show="activeTab === 'laporan'"
        :summary="summary"
        :pnbp-per-pelabuhan="pnbp_per_pelabuhan"
        :top-verifikators="top_verifikators"
        :kpi-targets="kpi_targets"
        :filters="filters"
      />

      <ZonaMerahTab
        v-show="activeTab === 'red-zones'"
        v-model="redZonesState"
      />

    </main>

    <!-- Modals -->
    <SurveillanceModals
      :show-detail-modal="showDetailModal"
      :active-item="activeItem"
      :quarantine-questions="quarantine_questions"
      :show-verify-modal="showVerifyModal"
      :verify-target="verifyTarget"
      @close-detail="closeDetailModal"
      @open-verify="openVerifyModal"
      @close-verify="closeVerifyModal"
    />

    <BoardingInspectionModal
      :open="showBoardingModal"
      :editing-record="editingBoarding"
      :prefill-arrival="prefillArrival"
      :initial-form-type="initialBoardingType"
      :arrival-options="boarding_data.arrival_options"
      :ports="ports"
      @close="closeBoardingModal"
    />

    <SharePublicModal
      :show="showQrShareModal"
      :title="qrShareData.title"
      :subtitle="qrShareData.subtitle"
      :url="qrShareUrl"
      :meta-rows="qrShareMetaRows"
      accent="teal"
      @close="showQrShareModal = false"
    />
  </HybridNavbar>
</template>
