<script setup>
import { ref, computed } from 'vue';
import {
  Activity,
  FileCheck2,
  LogIn,
  Search,
  ExternalLink,
  Plane,
  Ship,
  Stethoscope,
  Pill,
  FileText,
  X,
} from 'lucide-vue-next';
import { getDashboardModuleLabel } from './dashboardTelemetryUtils';

const props = defineProps({
  selectedModuleKey: { type: String, default: 'all' },
  recentInspections: { type: Array, default: () => [] },
  recentActivities: { type: Array, default: () => [] },
  recentLogins: { type: Array, default: () => [] },
  users: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['clear-module-filter', 'filter-module']);

const feedTab = ref('inspections'); // 'inspections' | 'activities' | 'logins'
const feedSearch = ref('');
const feedStatusFilter = ref('all'); // 'all' | 'submitted' | 'approved'

const focusPendingInspections = () => {
  feedTab.value = 'inspections';
  feedStatusFilter.value = 'submitted';
};

defineExpose({
  focusPendingInspections,
});

const moduleQuickPills = [
  { key: 'all', label: 'Semua' },
  { key: 'aircraft', label: 'Pesawat' },
  { key: 'ship', label: 'Kapal' },
  { key: 'alat', label: 'Alkes' },
  { key: 'obat', label: 'Obat P3K' },
  { key: 'jenazah', label: 'Jenazah' },
];

const filteredInspections = computed(() => {
  const q = feedSearch.value.trim().toLowerCase();
  return (props.recentInspections || []).filter((item) => {
    if (props.selectedModuleKey && props.selectedModuleKey !== 'all' && item.module !== props.selectedModuleKey) {
      return false;
    }
    if (feedStatusFilter.value !== 'all' && item.status !== feedStatusFilter.value) {
      return false;
    }
    if (!q) return true;
    return [
      item.registration_no,
      item.subject,
      item.officer,
      item.office,
      item.module_label,
    ]
      .filter(Boolean)
      .some((val) => String(val).toLowerCase().includes(q));
  });
});

const moduleIcon = (mod) => {
  if (mod === 'aircraft') return Plane;
  if (mod === 'ship') return Ship;
  if (mod === 'alat') return Stethoscope;
  if (mod === 'obat') return Pill;
  return FileText;
};

const statusBadgeClass = (status) => {
  if (status === 'approved') return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-900/70';
  if (status === 'verified') return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-900/70';
  if (status === 'rejected') return 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-900/70';
  return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900/70';
};
</script>

<template>
  <section
    id="dashboard-live-feed"
    class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#0d141b] shadow-sm overflow-hidden"
  >
    <!-- Clean Toolbar Header -->
    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800/80 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
      <div class="flex flex-wrap items-center gap-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900 dark:text-white">
            Log Pemeriksaan &amp; Audit Sistem
          </h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Riwayat pengajuan izin kekarantinaan, jejak aktivitas petugas, dan sesi login ({{ Number(users.total || 0) }} akun)
          </p>
        </div>

        <span
          v-if="selectedModuleKey && selectedModuleKey !== 'all'"
          class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300"
        >
          <span>Filter: {{ getDashboardModuleLabel(selectedModuleKey) }}</span>
          <button
            type="button"
            @click="emit('clear-module-filter')"
            title="Hapus Filter Modul"
            aria-label="Hapus Filter Modul"
            class="hover:text-teal-900 dark:hover:text-white"
          >
            <X :size="12" />
          </button>
        </span>
      </div>

      <!-- Tab Switcher -->
      <div class="inline-flex items-center gap-1 rounded-xl bg-slate-100 dark:bg-slate-900 p-1 self-start lg:self-auto">
        <button
          type="button"
          @click="feedTab = 'inspections'"
          :class="feedTab === 'inspections'
            ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
          class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all"
        >
          <FileCheck2 :size="13" />
          <span>Pemeriksaan ({{ recentInspections.length }})</span>
        </button>
        <button
          type="button"
          @click="feedTab = 'activities'"
          :class="feedTab === 'activities'
            ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
          class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all"
        >
          <Activity :size="13" />
          <span>Audit Trail ({{ recentActivities.length }})</span>
        </button>
        <button
          type="button"
          @click="feedTab = 'logins'"
          :class="feedTab === 'logins'
            ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-xs'
            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
          class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all"
        >
          <LogIn :size="13" />
          <span>Login ({{ recentLogins.length }})</span>
        </button>
      </div>
    </div>

    <!-- Inspections Filter Strip -->
    <div
      v-if="feedTab === 'inspections'"
      class="px-4 sm:px-5 py-3 bg-slate-50/70 dark:bg-slate-900/40 border-b border-slate-100 dark:border-slate-800/70 flex flex-col md:flex-row md:items-center md:justify-between gap-3"
    >
      <div class="flex flex-wrap items-center gap-1.5">
        <button
          v-for="pill in moduleQuickPills"
          :key="pill.key"
          type="button"
          @click="pill.key === 'all' ? emit('clear-module-filter') : emit('filter-module', pill.key)"
          :class="(pill.key === 'all' && (!selectedModuleKey || selectedModuleKey === 'all')) || selectedModuleKey === pill.key
            ? 'bg-slate-900 text-white dark:bg-teal-600 dark:text-white'
            : 'bg-white dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'"
          class="rounded-lg px-2.5 py-1 text-xs font-medium transition-colors"
        >
          {{ pill.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="relative flex-1 md:w-56">
          <Search :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            v-model="feedSearch"
            type="text"
            placeholder="Cari no reg, kapal/pesawat, wilker..."
            class="w-full rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 pl-9 pr-3 py-1.5 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none"
          />
        </div>
        <select
          v-model="feedStatusFilter"
          aria-label="Filter status verifikasi"
          class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-teal-500 focus:outline-none"
        >
          <option value="all">Semua Status</option>
          <option value="submitted">Menunggu Verifikasi</option>
          <option value="approved">Disetujui</option>
        </select>
      </div>
    </div>

    <!-- Tab Body -->
    <div class="p-4 sm:p-5">
      <!-- TAB 1: INSPECTIONS TABLE -->
      <div v-if="feedTab === 'inspections'">
        <div v-if="filteredInspections.length === 0" class="py-10 text-center text-xs text-slate-500 dark:text-slate-400">
          Tidak ada catatan pemeriksaan yang sesuai filter saat ini.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-slate-100 dark:border-slate-800 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                <th class="pb-3 pr-4">Modul</th>
                <th class="pb-3 pr-4">Objek &amp; Registrasi</th>
                <th class="pb-3 pr-4 hidden sm:table-cell">Wilker / Pos</th>
                <th class="pb-3 pr-4 hidden md:table-cell">Petugas</th>
                <th class="pb-3 pr-4">Status</th>
                <th class="pb-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70 text-xs">
              <tr
                v-for="(item, idx) in filteredInspections"
                :key="`${item.registration_no}-${idx}`"
                class="hover:bg-slate-50/80 dark:hover:bg-slate-900/40 transition-colors"
              >
                <td class="py-3 pr-4 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200">
                    <component :is="moduleIcon(item.module)" :size="14" class="text-teal-600 dark:text-teal-400" />
                    <span>{{ item.module_label }}</span>
                  </span>
                </td>
                <td class="py-3 pr-4">
                  <div class="font-semibold text-slate-900 dark:text-white">{{ item.subject }}</div>
                  <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    {{ item.registration_no }} &bull; {{ item.date }}
                  </div>
                </td>
                <td class="py-3 pr-4 hidden sm:table-cell text-slate-600 dark:text-slate-300">
                  {{ item.office }}
                </td>
                <td class="py-3 pr-4 hidden md:table-cell text-slate-600 dark:text-slate-300">
                  {{ item.officer }}
                </td>
                <td class="py-3 pr-4 whitespace-nowrap">
                  <span :class="statusBadgeClass(item.status)" class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold">
                    {{ item.status_label }}
                  </span>
                </td>
                <td class="py-3 text-right whitespace-nowrap">
                  <a
                    :href="item.url"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1 text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                  >
                    <span>Buka</span>
                    <ExternalLink :size="11" />
                  </a>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 2: AUDIT TRAIL -->
      <div v-else-if="feedTab === 'activities'" class="space-y-2.5">
        <div
          v-for="act in recentActivities"
          :key="act.id"
          class="flex items-start justify-between gap-3 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-900/40 px-4 py-3"
        >
          <div class="min-w-0">
            <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">
              {{ act.causer_name }}
              <span class="font-normal text-slate-500 dark:text-slate-400">&mdash; {{ act.description }}</span>
            </p>
            <p class="text-[11px] font-mono text-slate-400 mt-0.5">
              {{ act.subject_type }} &bull; {{ act.event }}
            </p>
          </div>
          <span class="text-[11px] text-slate-500 dark:text-slate-400 shrink-0">{{ act.created_at }}</span>
        </div>
      </div>

      <!-- TAB 3: LOGINS -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div
          v-for="lh in recentLogins"
          :key="lh.id"
          class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-900/40 px-4 py-3"
        >
          <div class="min-w-0">
            <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ lh.user_name }}</p>
            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 truncate">
              {{ lh.ip_address }} &bull; {{ lh.device || 'Web Browser' }}
            </p>
          </div>
          <div class="text-right shrink-0">
            <span class="inline-block rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
              {{ lh.status || 'Berhasil' }}
            </span>
            <p class="text-[11px] text-slate-400 mt-0.5">{{ lh.login_at }}</p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
