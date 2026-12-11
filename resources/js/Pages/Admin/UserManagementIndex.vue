<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import PaginationBar from '../../Components/PaginationBar.vue';
import UserFormModal from './components/UserFormModal.vue';
import RoleMatrixModal from './components/RoleMatrixModal.vue';
import DukSyncModal from './components/DukSyncModal.vue';
import LiveChatSettingsTab from './components/LiveChatSettingsTab.vue';
import { useConfirm } from '../../composables/useConfirm';
import { getUserInitials } from '../../utils/userAvatar';
import {
  CheckCircle2,
  Download,
  Edit3,
  Eye,
  Filter,
  Layers,
  LayoutGrid,
  Lock,
  Mail,
  MapPin,
  MessageSquare,
  Minus,
  Phone,
  Plus,
  Power,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  ShieldPlus,
  Table as TableIcon,
  Trash2,
  UserCheck,
  UserCog,
  Users,
  XCircle,
} from 'lucide-vue-next';

const props = defineProps({
  users: { type: Object, required: true },
  roles: { type: Array, default: () => [] },
  modules_catalog: { type: Array, default: () => [] },
  tim_kerja_options: { type: Array, default: () => [] },
  lokasi_options: { type: Array, default: () => [] },
  tim_counts: { type: Object, default: () => ({}) },
  designated_super_admin: { type: Object, default: () => ({}) },
  stats: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
  live_chat_settings: { type: Object, default: () => ({}) },
  live_chat_stats: { type: Object, default: () => ({}) },
  initial_tab: { type: String, default: 'users' },
});

const page = usePage();
const { confirmDialog } = useConfirm();
const activeTab = ref(props.initial_tab || 'users'); // 'users' | 'roles' | 'modules' | 'live-chat'
const roleViewMode = ref('matrix'); // 'matrix' | 'cards'
const avatarErrors = ref({});

const filterForm = reactive({
  search: props.filters.search || '',
  tim_kerja: props.filters.tim_kerja || '',
  role: props.filters.role || '',
  lokasi_penempatan: props.filters.lokasi_penempatan || '',
  status: props.filters.status || '',
  per_page: props.filters.per_page || 25,
});

const showUserModal = ref(false);
const editingUser = ref(null);
const showRoleModal = ref(false);
const editingRole = ref(null);
const showDukModal = ref(false);

const currentAuthUserId = computed(() => page.props?.auth?.user?.id || null);
const unassignedCount = computed(() => Number(props.tim_counts?.['Belum Ditetapkan'] || 0));

const applyFilters = () => {
  router.get('/manajemen-user', filterForm, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const resetFilters = () => {
  filterForm.search = '';
  filterForm.tim_kerja = '';
  filterForm.role = '';
  filterForm.lokasi_penempatan = '';
  filterForm.status = '';
  filterForm.per_page = 25;
  applyFilters();
};

const selectTimFilter = (tim) => {
  filterForm.tim_kerja = filterForm.tim_kerja === tim ? '' : tim;
  applyFilters();
};

const hasActiveFilters = computed(() =>
  Boolean(
    filterForm.search ||
      filterForm.tim_kerja ||
      filterForm.role ||
      filterForm.lokasi_penempatan ||
      filterForm.status
  )
);

const openCreateUser = () => {
  editingUser.value = null;
  showUserModal.value = true;
};

const openEditUser = (u) => {
  editingUser.value = u;
  showUserModal.value = true;
};

const openCreateRole = () => {
  editingRole.value = null;
  showRoleModal.value = true;
};

const openEditRole = (r) => {
  editingRole.value = r;
  showRoleModal.value = true;
};

const toggleUserStatus = async (u) => {
  const nextLabel = u.status_pegawai_aktif === 'Nonaktif' ? 'Aktifkan' : 'Nonaktifkan';
  const ok = await confirmDialog({
    title: `${nextLabel} Akun Pegawai`,
    message: `Apakah Anda yakin ingin ${nextLabel.toLowerCase()} akun ${u.name}?`,
    confirmText: `Ya, ${nextLabel}`,
    variant: u.status_pegawai_aktif === 'Nonaktif' ? 'info' : 'warning',
  });
  if (!ok) return;

  router.patch(`/manajemen-user/users/${u.id}/toggle-status`, {}, { preserveScroll: true });
};

const deleteUser = async (u) => {
  const ok = await confirmDialog({
    title: 'Hapus Akun User',
    message: `Akun ${u.name} (${u.nip || u.username || u.email}) akan dihapus permanen. Lanjutkan?`,
    confirmText: 'Hapus Akun',
    variant: 'danger',
  });
  if (!ok) return;

  router.delete(`/manajemen-user/users/${u.id}`, { preserveScroll: true });
};

const resetRoleDefaults = async (r) => {
  const ok = await confirmDialog({
    title: 'Pulihkan Hak Akses Default',
    message: `Kembalikan matriks modul role "${r.name}" ke setelan awal Tim Kerja?`,
    confirmText: 'Pulihkan Default',
    variant: 'warning',
  });
  if (!ok) return;

  router.post(`/manajemen-user/roles/${r.id}/reset-defaults`, {}, { preserveScroll: true });
};

const deleteRole = async (r) => {
  const ok = await confirmDialog({
    title: 'Hapus Role Kustom',
    message: `Role "${r.name}" akan dihapus dari sistem. Lanjutkan?`,
    confirmText: 'Hapus Role',
    variant: 'danger',
  });
  if (!ok) return;

  router.delete(`/manajemen-user/roles/${r.id}`, { preserveScroll: true });
};

const exportUrl = computed(() => {
  const params = new URLSearchParams();
  if (filterForm.search) params.set('search', filterForm.search);
  if (filterForm.tim_kerja) params.set('tim_kerja', filterForm.tim_kerja);
  if (filterForm.role) params.set('role', filterForm.role);
  const qs = params.toString();
  return `/manajemen-user/export${qs ? `?${qs}` : ''}`;
});

const moduleLabelMap = computed(() => {
  const map = {};
  props.modules_catalog.forEach((m) => {
    map[m.key] = m.label;
  });
  return map;
});

const groupedCatalog = computed(() => {
  const groups = new Map();
  props.modules_catalog.forEach((mod) => {
    if (!groups.has(mod.section)) {
      groups.set(mod.section, []);
    }
    groups.get(mod.section).push(mod);
  });
  return Array.from(groups.entries()).map(([section, items]) => ({ section, items }));
});

const roleBadgeClass = (roleName) => {
  if (roleName === 'Super Admin') {
    return 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-200 border-amber-300 dark:border-amber-700 font-bold';
  }
  if (roleName === 'Kepala BKK Bandung') {
    return 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-800 dark:text-indigo-200 border-indigo-200 dark:border-indigo-700 font-semibold';
  }
  if (roleName === 'Admin') {
    return 'bg-cyan-50 dark:bg-cyan-950/50 text-cyan-800 dark:text-cyan-200 border-cyan-200 dark:border-cyan-700 font-semibold';
  }
  if (roleName.startsWith('Tim Kerja')) {
    return 'bg-emerald-50 dark:bg-emerald-950/50 text-[#005851] dark:text-emerald-300 border-emerald-200 dark:border-emerald-800 font-semibold';
  }
  return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700';
};

const shortTimLabel = (tim) => {
  return String(tim || '')
    .replace('Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan', 'Surveilans & Penindakan')
    .replace('Tim Kerja Pengawasan Faktor Risiko Kesehatan ', '')
    .replace('Tim Kerja Layanan Publik dan Zona Integritas', 'Layanan Publik & ZI')
    .replace('Tim Kerja ', '');
};

const shortRoleHeader = (role) => {
  if (role.name === 'Super Admin') return 'Super Admin';
  if (role.name === 'Kepala BKK Bandung') return 'Kepala BKK';
  return shortTimLabel(role.name);
};

const rolesHoldingModule = (moduleKey) => {
  return props.roles.filter((r) => r.name === 'Super Admin' || (r.modules_view || []).includes(moduleKey));
};

const matrixRoles = computed(() =>
  props.roles.filter((r) => r.name !== 'Staff')
);

const roleCapabilityFor = (role, moduleKey) => {
  if (role.name === 'Super Admin' || (role.modules_manage || []).includes(moduleKey)) {
    return 'manage';
  }
  if ((role.modules_view || []).includes(moduleKey)) {
    return 'view';
  }
  return 'none';
};

const hasRealAvatar = (u) =>
  u.avatar_url && !String(u.avatar_url).includes('ui-avatars.com') && !avatarErrors.value[u.id];

const markAvatarError = (userId) => {
  avatarErrors.value = { ...avatarErrors.value, [userId]: true };
};
</script>

<template>
  <Head title="Manajemen User & Role Akses Tim Kerja - SADAYA" />

  <HybridNavbar mode="inertia" currentRoute="manajemen-user">
    <main class="clinical-main">
      <!-- ==================== HEADER ==================== -->
      <div class="clinical-header flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-[#002B27] border border-[#00A99D]/50 text-[#99CC33] flex items-center justify-center shrink-0">
            <UserCog class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-[15px] font-bold text-white tracking-tight">
                Manajemen User &amp; Role Akses per Modul
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#002B27] border border-[#99CC33]/40 text-[10px] font-semibold text-[#99CC33]">
                <Lock class="w-2.5 h-2.5" />
                Super Admin: {{ designated_super_admin.name }} ({{ designated_super_admin.nip }})
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 mt-0.5 leading-snug">
              Kendali akun pegawai aktif DUK, pemetaan role Tim Kerja ke menu operasional SADAYA, dan matriks hak akses modul.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button
            type="button"
            @click="showDukModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#00A99D]/45 bg-[#002B27]/85 hover:bg-[#002B27] text-[#99DFD6] text-xs font-semibold transition-colors cursor-pointer"
          >
            <RefreshCw class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>Sinkronisasi DUK</span>
          </button>

          <a
            :href="exportUrl"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-white/15 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition-colors"
          >
            <Download class="w-3.5 h-3.5 text-[#99DFD6]" />
            <span>Export Excel</span>
          </a>

          <button
            type="button"
            @click="openCreateUser"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#009388] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Tambah User</span>
          </button>
        </div>
      </div>

      <!-- ==================== 4 KPI CARDS ==================== -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Total Pegawai DUK
            </span>
            <Users class="w-4 h-4 text-[#00A99D]" />
          </div>
          <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ stats.total_users }}</span>
            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">{{ stats.active_users }} aktif</span>
            <span v-if="stats.inactive_users" class="text-[11px] font-semibold text-rose-500">&bull; {{ stats.inactive_users }} nonaktif</span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Akun pegawai aktif terdaftar pada DUK</div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Terpetakan Tim Kerja
            </span>
            <UserCheck class="w-4 h-4 text-emerald-600" />
          </div>
          <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ stats.tim_mapped }}</span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">dari {{ stats.total_users }} pegawai</span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Role otomatis mengikuti unit Tim Kerja DUK</div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Super Admin Utama
            </span>
            <ShieldCheck class="w-4 h-4 text-amber-500" />
          </div>
          <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ stats.super_admins }}</span>
            <span class="text-[11px] font-mono font-semibold text-amber-700 dark:text-amber-400 truncate">{{ designated_super_admin.nip }}</span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ designated_super_admin.name }}</div>
        </div>

        <div class="clinical-kpi flex flex-col justify-between gap-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Role &amp; Modul Terkelola
            </span>
            <Layers class="w-4 h-4 text-indigo-500" />
          </div>
          <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100 clinical-num">{{ stats.roles_count }} Role</span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">&bull; {{ stats.modules_count }} Modul</span>
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">Kendali akses Lihat vs Kelola per modul</div>
        </div>
      </div>

      <!-- ==================== TAB NAVIGATION ==================== -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="clinical-tabs sm:inline-flex">
          <button
            type="button"
            @click="activeTab = 'users'"
            class="clinical-tab"
            :class="activeTab === 'users' ? 'clinical-tab-active' : 'clinical-tab-inactive'"
          >
            <Users class="w-3.5 h-3.5" />
            <span>Daftar Pegawai DUK ({{ users.total }})</span>
          </button>

          <button
            type="button"
            @click="activeTab = 'roles'"
            class="clinical-tab"
            :class="activeTab === 'roles' ? 'clinical-tab-active' : 'clinical-tab-inactive'"
          >
            <ShieldCheck class="w-3.5 h-3.5" />
            <span>Matriks Role &amp; Tim Kerja ({{ roles.length }})</span>
          </button>

          <button
            type="button"
            @click="activeTab = 'modules'"
            class="clinical-tab"
            :class="activeTab === 'modules' ? 'clinical-tab-active' : 'clinical-tab-inactive'"
          >
            <Layers class="w-3.5 h-3.5" />
            <span>Direktori Modul SADAYA ({{ modules_catalog.length }})</span>
          </button>

          <button
            type="button"
            @click="activeTab = 'live-chat'"
            class="clinical-tab"
            :class="activeTab === 'live-chat' ? 'clinical-tab-active' : 'clinical-tab-inactive'"
          >
            <MessageSquare class="w-3.5 h-3.5" />
            <span>Pengaturan Live Chat</span>
          </button>
        </div>

        <div v-if="activeTab === 'roles'" class="flex items-center gap-2">
          <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111820] p-0.5">
            <button
              type="button"
              @click="roleViewMode = 'matrix'"
              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer"
              :class="roleViewMode === 'matrix' ? 'bg-[#005851] text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
            >
              <TableIcon class="w-3 h-3" />
              <span>Tabel Matriks</span>
            </button>
            <button
              type="button"
              @click="roleViewMode = 'cards'"
              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold transition-colors cursor-pointer"
              :class="roleViewMode === 'cards' ? 'bg-[#005851] text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
            >
              <LayoutGrid class="w-3 h-3" />
              <span>Kartu Detail</span>
            </button>
          </div>

          <button
            type="button"
            @click="openCreateRole"
            class="clinical-btn-primary"
          >
            <ShieldPlus class="w-3.5 h-3.5" />
            <span>Buat Role Kustom</span>
          </button>
        </div>
      </div>

      <!-- ==================== TAB 1: DAFTAR PEGAWAI DUK ==================== -->
      <div v-if="activeTab === 'users'" class="space-y-3">
        <!-- Filter Toolbar -->
        <div class="clinical-surface p-3.5 space-y-3">
          <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
            <div class="lg:col-span-4">
              <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                Cari Pegawai / NIP / Email / Jabatan
              </label>
              <div class="relative">
                <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input
                  v-model="filterForm.search"
                  type="text"
                  placeholder="Cari nama pegawai, 18 digit NIP, atau jabatan..."
                  class="clinical-input w-full pl-8 pr-3 py-1.5"
                />
              </div>
            </div>

            <div class="lg:col-span-3">
              <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                Filter Role Akses
              </label>
              <select v-model="filterForm.role" @change="applyFilters" class="clinical-input w-full px-2.5 py-1.5">
                <option value="">Semua Role</option>
                <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.name }}</option>
              </select>
            </div>

            <div class="lg:col-span-2">
              <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                Penempatan
              </label>
              <select v-model="filterForm.lokasi_penempatan" @change="applyFilters" class="clinical-input w-full px-2.5 py-1.5">
                <option value="">Semua Wilker</option>
                <option v-for="lok in lokasi_options" :key="lok" :value="lok">{{ lok }}</option>
              </select>
            </div>

            <div class="lg:col-span-1">
              <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                Status
              </label>
              <select v-model="filterForm.status" @change="applyFilters" class="clinical-input w-full px-2 py-1.5">
                <option value="">Semua</option>
                <option value="Aktif">Aktif</option>
                <option value="Nonaktif">Nonaktif</option>
              </select>
            </div>

            <div class="lg:col-span-2 flex items-center gap-1.5">
              <button type="submit" class="clinical-btn-primary flex-1">
                <Filter class="w-3.5 h-3.5" />
                <span>Terapkan</span>
              </button>
              <button
                v-if="hasActiveFilters"
                type="button"
                @click="resetFilters"
                aria-label="Reset semua filter"
                title="Reset semua filter"
                class="clinical-btn-secondary px-2"
              >
                <RotateCcw class="w-3.5 h-3.5" />
              </button>
            </div>
          </form>

          <!-- Tim Kerja Segmented Strip -->
          <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-1.5">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-1">Tim Kerja:</span>
            <button
              type="button"
              @click="resetFilters"
              class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer"
              :class="
                filterForm.tim_kerja === ''
                  ? 'bg-[#005851] text-white border-[#005851] shadow-2xs'
                  : 'bg-slate-50 dark:bg-[#16202a] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800'
              "
            >
              Semua ({{ stats.total_users }})
            </button>

            <button
              v-for="tim in tim_kerja_options"
              :key="tim"
              type="button"
              @click="selectTimFilter(tim)"
              class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer"
              :class="
                filterForm.tim_kerja === tim
                  ? 'bg-[#005851] text-white border-[#005851] shadow-2xs'
                  : 'bg-slate-50 dark:bg-[#16202a] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800'
              "
              :title="tim"
            >
              {{ shortTimLabel(tim) }}
              <span class="opacity-75 font-mono">({{ tim_counts[tim] || 0 }})</span>
            </button>

            <button
              v-if="unassignedCount > 0"
              type="button"
              @click="selectTimFilter('__unassigned__')"
              class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer"
              :class="
                filterForm.tim_kerja === '__unassigned__'
                  ? 'bg-amber-600 text-white border-amber-600'
                  : 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800'
              "
            >
              Belum Ditetapkan ({{ unassignedCount }})
            </button>
          </div>
        </div>

        <!-- Pegawai Table -->
        <div class="clinical-surface overflow-hidden">
          <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs font-bold text-slate-800 dark:text-slate-100">
              Daftar Akun Pegawai ({{ users.from || 0 }}–{{ users.to || 0 }} dari {{ users.total }})
            </div>
            <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
              <span>Tampilkan:</span>
              <select v-model.number="filterForm.per_page" @change="applyFilters" class="clinical-input px-2 py-1 text-[11px]">
                <option :value="15">15 / hal</option>
                <option :value="25">25 / hal</option>
                <option :value="50">50 / hal</option>
                <option :value="100">100 / hal</option>
              </select>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50/90 dark:bg-[#0d1419] border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                  <th class="px-4 py-2.5">Pegawai &amp; Identitas</th>
                  <th class="px-4 py-2.5">Tim Kerja &amp; Wilker</th>
                  <th class="px-4 py-2.5">Role Akses</th>
                  <th class="px-4 py-2.5">Hak Akses Modul</th>
                  <th class="px-4 py-2.5 text-center">Status</th>
                  <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                <tr
                  v-for="u in users.data"
                  :key="u.id"
                  class="hover:bg-slate-50/80 dark:hover:bg-slate-800/35 transition-colors"
                  :class="{ 'bg-amber-50/35 dark:bg-amber-950/15': u.is_protected_super_admin }"
                >
                  <td class="px-4 py-3 align-top">
                    <div class="flex items-start gap-3">
                      <img
                        v-if="hasRealAvatar(u)"
                        :src="u.avatar_url"
                        :alt="u.name"
                        @error="markAvatarError(u.id)"
                        class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0"
                      />
                      <div
                        v-else
                        class="w-9 h-9 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 border"
                        :class="
                          u.is_protected_super_admin
                            ? 'bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 border-amber-300 dark:border-amber-700'
                            : 'bg-[#E6F7F5] dark:bg-[#002B27] text-[#005851] dark:text-[#99DFD6] border-[#99DFD6] dark:border-[#00A99D]/40'
                        "
                      >
                        {{ getUserInitials(u.name, 'PG') }}
                      </div>

                      <div class="min-w-0 space-y-0.5">
                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                          <span>{{ u.name }}</span>
                          <span
                            v-if="u.is_protected_super_admin"
                            class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 text-[9px] font-extrabold border border-amber-300 dark:border-amber-700"
                          >
                            <Lock class="w-2.5 h-2.5" />
                            SUPER ADMIN UTAMA
                          </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                          <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">
                            {{ u.nip || u.username || '-' }}
                          </span>
                          <span
                            v-if="u.golongan"
                            class="px-1.5 py-0.2 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-semibold"
                          >
                            {{ u.golongan }}
                          </span>
                        </div>

                        <div v-if="u.jabatan" class="text-[11px] text-slate-600 dark:text-slate-400 truncate max-w-[260px]" :title="u.jabatan">
                          {{ u.jabatan }}
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 text-[10px] text-slate-400 pt-0.5">
                          <span v-if="u.email" class="inline-flex items-center gap-1 truncate max-w-[200px]" :title="u.email">
                            <Mail class="w-2.5 h-2.5 shrink-0" />
                            {{ u.email }}
                          </span>
                          <span v-if="u.phone" class="inline-flex items-center gap-1 font-mono">
                            <Phone class="w-2.5 h-2.5 shrink-0" />
                            {{ u.phone }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </td>

                  <td class="px-4 py-3 align-top">
                    <div class="font-semibold text-slate-800 dark:text-slate-200 max-w-[240px] leading-snug">
                      {{ u.tim_kerja || 'Belum Ditetapkan' }}
                    </div>
                    <div class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 text-[10px] font-medium">
                      <MapPin class="w-2.5 h-2.5 text-[#00A99D]" />
                      <span>{{ u.lokasi_penempatan || '-' }}</span>
                    </div>
                  </td>

                  <td class="px-4 py-3 align-top">
                    <div class="flex flex-wrap gap-1 max-w-[230px]">
                      <span
                        v-for="rName in u.roles"
                        :key="rName"
                        class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] border leading-tight"
                        :class="roleBadgeClass(rName)"
                      >
                        {{ rName }}
                      </span>
                      <span v-if="!u.roles || !u.roles.length" class="text-[11px] text-slate-400 italic">
                        Tanpa Role
                      </span>
                    </div>
                    <div v-if="u.direct_permissions && u.direct_permissions.length" class="mt-1 text-[10px] text-indigo-600 dark:text-indigo-400 font-semibold">
                      +{{ u.direct_permissions.length }} izin khusus
                    </div>
                  </td>

                  <td class="px-4 py-3 align-top">
                    <div
                      v-if="u.is_super_admin"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-800 text-[11px] font-bold"
                    >
                      <ShieldCheck class="w-3.5 h-3.5 text-amber-600" />
                      <span>Akses Penuh ({{ modules_catalog.length }}/{{ modules_catalog.length }})</span>
                    </div>
                    <div v-else class="space-y-1.5 max-w-[260px]">
                      <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-bold text-[#005851] dark:text-[#99DFD6]">
                          {{ u.allowed_modules.length }} / {{ modules_catalog.length }} Modul
                        </span>
                      </div>
                      <div class="flex flex-wrap gap-1">
                        <span
                          v-for="mKey in u.allowed_modules.slice(0, 4)"
                          :key="mKey"
                          class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[10px] font-medium border border-slate-200/70 dark:border-slate-700"
                          :title="moduleLabelMap[mKey] || mKey"
                        >
                          {{ mKey }}
                        </span>
                        <span
                          v-if="u.allowed_modules.length > 4"
                          class="px-1.5 py-0.5 rounded bg-[#E6F7F5] dark:bg-[#002B27] text-[#005851] dark:text-[#99DFD6] text-[10px] font-bold border border-[#99DFD6]/60"
                          :title="u.allowed_modules.map((k) => moduleLabelMap[k] || k).join(', ')"
                        >
                          +{{ u.allowed_modules.length - 4 }}
                        </span>
                      </div>
                    </div>
                  </td>

                  <td class="px-4 py-3 align-top text-center">
                    <span
                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border"
                      :class="
                        u.status_pegawai_aktif === 'Nonaktif'
                          ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                          : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                      "
                    >
                      <component :is="u.status_pegawai_aktif === 'Nonaktif' ? XCircle : CheckCircle2" class="w-3 h-3" />
                      {{ u.status_pegawai_aktif || 'Aktif' }}
                    </span>
                  </td>

                  <td class="px-4 py-3 align-top text-right">
                    <div class="inline-flex items-center gap-1">
                      <button
                        type="button"
                        @click="openEditUser(u)"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#16202a] hover:bg-[#E6F7F5] dark:hover:bg-slate-800 hover:border-[#00A99D] text-slate-700 dark:text-slate-200 text-[11px] font-semibold transition-colors cursor-pointer"
                        title="Edit Profil, Tim Kerja & Akses Modul"
                      >
                        <Edit3 class="w-3 h-3 text-[#005851] dark:text-[#99DFD6]" />
                        <span>Atur Akses</span>
                      </button>

                      <button
                        v-if="!u.is_protected_super_admin && u.id !== currentAuthUserId"
                        type="button"
                        @click="toggleUserStatus(u)"
                        class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#16202a] hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer transition-colors"
                        :aria-label="u.status_pegawai_aktif === 'Nonaktif' ? `Aktifkan ${u.name}` : `Nonaktifkan ${u.name}`"
                        :title="u.status_pegawai_aktif === 'Nonaktif' ? 'Aktifkan User' : 'Nonaktifkan User'"
                      >
                        <Power class="w-3.5 h-3.5" :class="u.status_pegawai_aktif === 'Nonaktif' ? 'text-emerald-600' : 'text-amber-600'" />
                      </button>

                      <button
                        v-if="!u.is_protected_super_admin && u.id !== currentAuthUserId"
                        type="button"
                        @click="deleteUser(u)"
                        class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#16202a] hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-600 cursor-pointer transition-colors"
                        :aria-label="`Hapus ${u.name}`"
                        title="Hapus User"
                      >
                        <Trash2 class="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </td>
                </tr>

                <tr v-if="!users.data.length">
                  <td colspan="6" class="px-4 py-12 text-center text-xs text-slate-500">
                    Tidak ada pegawai DUK yang cocok dengan filter pencarian.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
            <PaginationBar :meta="users" noun="pegawai" />
          </div>
        </div>
      </div>

      <!-- ==================== TAB 2: MATRIKS ROLE & TIM KERJA ==================== -->
      <div v-else-if="activeTab === 'roles'" class="space-y-3">
        <!-- Matrix Table View -->
        <div v-if="roleViewMode === 'matrix'" class="clinical-surface overflow-hidden">
          <div class="px-4 py-3 bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="text-xs font-bold text-slate-900 dark:text-white">
                Matriks Perbandingan Akses Modul per Role &amp; Tim Kerja
              </h2>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Klik nama Role di header kolom untuk mengatur hak akses Lihat / Kelola modul bagi Tim Kerja tersebut.
              </p>
            </div>
            <div class="flex items-center gap-3 text-[11px]">
              <span class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-300 font-semibold">
                <CheckCircle2 class="w-3.5 h-3.5" /> Penuh (Lihat + Kelola)
              </span>
              <span class="inline-flex items-center gap-1 text-sky-700 dark:text-sky-300 font-semibold">
                <Eye class="w-3.5 h-3.5" /> Lihat Saja
              </span>
              <span class="inline-flex items-center gap-1 text-slate-400">
                <Minus class="w-3.5 h-3.5" /> Tidak Diizinkan
              </span>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 dark:bg-[#0d1419] border-b border-slate-200 dark:border-slate-800 text-[10px]">
                  <th class="px-3.5 py-2.5 font-bold uppercase tracking-wider text-slate-500 sticky left-0 z-10 bg-slate-50 dark:bg-[#0d1419] min-w-[230px] border-r border-slate-200 dark:border-slate-800">
                    Modul &amp; Seksi Menu
                  </th>
                  <th
                    v-for="r in matrixRoles"
                    :key="r.id"
                    class="px-2.5 py-2 text-center min-w-[110px] align-bottom"
                  >
                    <button
                      v-if="r.name !== 'Super Admin'"
                      type="button"
                      @click="openEditRole(r)"
                      class="w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#16202a] hover:border-[#00A99D] hover:bg-[#E6F7F5]/60 transition-colors cursor-pointer text-center"
                      :title="`Edit Matriks ${r.name}`"
                    >
                      <div class="font-bold text-slate-800 dark:text-slate-100 leading-tight">{{ shortRoleHeader(r) }}</div>
                      <div class="text-[9px] font-mono text-[#005851] dark:text-[#99DFD6] mt-0.5">{{ r.users_count }} user &bull; Edit</div>
                    </button>
                    <div
                      v-else
                      class="px-2 py-1.5 rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 text-center"
                    >
                      <div class="font-bold leading-tight">Super Admin</div>
                      <div class="text-[9px] font-mono mt-0.5">{{ r.users_count }} user &bull; Penuh</div>
                    </div>
                  </th>
                </tr>
              </thead>

              <tbody>
                <template v-for="group in groupedCatalog" :key="group.section">
                  <tr class="bg-slate-100/80 dark:bg-slate-800/70 border-y border-slate-200/80 dark:border-slate-800">
                    <td
                      :colspan="matrixRoles.length + 1"
                      class="px-3.5 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300"
                    >
                      {{ group.section }}
                    </td>
                  </tr>
                  <tr
                    v-for="mod in group.items"
                    :key="mod.key"
                    class="border-b border-slate-100 dark:border-slate-800/70 hover:bg-slate-50/70 dark:hover:bg-slate-800/30"
                  >
                    <td class="px-3.5 py-2 sticky left-0 z-10 bg-white dark:bg-[#111820] border-r border-slate-200 dark:border-slate-800">
                      <div class="font-semibold text-slate-800 dark:text-slate-100">{{ mod.label }}</div>
                      <div class="text-[10px] font-mono text-slate-400">{{ mod.route }}</div>
                    </td>

                    <td
                      v-for="r in matrixRoles"
                      :key="`${mod.key}-${r.id}`"
                      class="px-2.5 py-2 text-center"
                    >
                      <span
                        v-if="roleCapabilityFor(r, mod.key) === 'manage'"
                        class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                        title="Akses Penuh (Lihat & Kelola)"
                      >
                        <CheckCircle2 class="w-3.5 h-3.5" />
                      </span>
                      <span
                        v-else-if="roleCapabilityFor(r, mod.key) === 'view'"
                        class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800"
                        title="Lihat / Baca Saja"
                      >
                        <Eye class="w-3.5 h-3.5" />
                      </span>
                      <span
                        v-else
                        class="inline-flex items-center justify-center w-6 h-6 text-slate-300 dark:text-slate-700"
                        title="Tidak Diizinkan"
                      >
                        <Minus class="w-3.5 h-3.5" />
                      </span>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Detailed Role Cards View -->
        <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-3">
          <div
            v-for="r in roles"
            :key="r.id"
            class="clinical-surface p-4 flex flex-col justify-between gap-3"
          >
            <div class="space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-md text-xs border" :class="roleBadgeClass(r.name)">
                      {{ r.name }}
                    </span>
                    <span class="text-[11px] font-mono text-slate-500">
                      {{ r.users_count }} user
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 leading-snug">
                    {{ r.description }}
                  </p>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                  <button
                    v-if="r.name !== 'Super Admin'"
                    type="button"
                    @click="openEditRole(r)"
                    class="clinical-btn-primary px-2.5 py-1 text-[11px]"
                  >
                    <Edit3 class="w-3 h-3" />
                    <span>Edit Matriks</span>
                  </button>
                  <button
                    v-if="r.is_system && r.name !== 'Super Admin'"
                    type="button"
                    @click="resetRoleDefaults(r)"
                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer"
                    aria-label="Pulihkan default role"
                    title="Pulihkan hak akses default Tim Kerja"
                  >
                    <RotateCcw class="w-3.5 h-3.5" />
                  </button>
                  <button
                    v-if="!r.is_system"
                    type="button"
                    @click="deleteRole(r)"
                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-rose-600 hover:bg-rose-50 cursor-pointer"
                    aria-label="Hapus role kustom"
                    title="Hapus Role Kustom"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                  Modul Diizinkan ({{ r.name === 'Super Admin' ? modules_catalog.length : r.modules_view.length }} / {{ modules_catalog.length }})
                </div>
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="mKey in r.modules_view"
                    :key="mKey"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border"
                    :class="
                      r.modules_manage.includes(mKey)
                        ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                        : 'bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 border-sky-200 dark:border-sky-800'
                    "
                  >
                    {{ moduleLabelMap[mKey] || mKey }}
                    <span class="opacity-65">({{ r.modules_manage.includes(mKey) ? 'Kelola' : 'Lihat' }})</span>
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== TAB 3: DIREKTORI MODUL SADAYA ==================== -->
      <div v-else-if="activeTab === 'modules'" class="space-y-3">
        <div
          v-for="group in groupedCatalog"
          :key="group.section"
          class="clinical-surface overflow-hidden"
        >
          <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
            {{ group.section }}
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="border-b border-slate-100 dark:border-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                  <th class="px-4 py-2.5">Nama Modul &amp; Route</th>
                  <th class="px-4 py-2.5">Penanggung Jawab Tim Kerja</th>
                  <th class="px-4 py-2.5">Role yang Memiliki Akses</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="mod in group.items" :key="mod.key" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                  <td class="px-4 py-3">
                    <div class="font-bold text-slate-900 dark:text-white">{{ mod.label }}</div>
                    <div class="text-[11px] font-mono text-slate-400">{{ mod.route }} &bull; key: {{ mod.key }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ mod.description }}</div>
                  </td>
                  <td class="px-4 py-3 text-slate-700 dark:text-slate-300 font-semibold">
                    {{ mod.tim_kerja }}
                  </td>
                  <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1">
                      <span
                        v-for="r in rolesHoldingModule(mod.key)"
                        :key="r.id"
                        class="px-2 py-0.5 rounded-md text-[10px] border"
                        :class="roleBadgeClass(r.name)"
                      >
                        {{ shortRoleHeader(r) }}
                      </span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ==================== TAB 4: PENGATURAN LIVE CHAT ==================== -->
      <LiveChatSettingsTab
        v-else-if="activeTab === 'live-chat'"
        :settings="live_chat_settings"
        :stats="live_chat_stats"
        :roles="roles"
      />

      <!-- Modals -->
      <UserFormModal
        :show="showUserModal"
        :user="editingUser"
        :roles="roles"
        :modules-catalog="modules_catalog"
        :tim-kerja-options="tim_kerja_options"
        :lokasi-options="lokasi_options"
        @close="showUserModal = false"
      />

      <RoleMatrixModal
        :show="showRoleModal"
        :role="editingRole"
        :modules-catalog="modules_catalog"
        @close="showRoleModal = false"
      />

      <DukSyncModal
        :show="showDukModal"
        @close="showDukModal = false"
      />
    </main>
  </HybridNavbar>
</template>
