<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import PaginationBar from '../../Components/PaginationBar.vue';
import UserFormModal from './components/UserFormModal.vue';
import RoleMatrixModal from './components/RoleMatrixModal.vue';
import DukSyncModal from './components/DukSyncModal.vue';
import { useConfirm } from '../../composables/useConfirm';
import {
  CheckCircle2,
  Download,
  Edit3,
  Layers,
  Lock,
  Plus,
  Power,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  ShieldPlus,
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
});

const page = usePage();
const { confirmDialog } = useConfirm();
const activeTab = ref('users');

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
    .replace('Tim Kerja Pengawasan Faktor Risiko ', '')
    .replace('Tim Kerja ', '');
};

const rolesHoldingModule = (moduleKey) => {
  return props.roles.filter((r) => r.name === 'Super Admin' || (r.modules_view || []).includes(moduleKey));
};
</script>

<template>
  <Head title="Manajemen User & Role Akses Tim Kerja - SADAYA" />

  <HybridNavbar mode="inertia" currentRoute="manajemen-user">
    <main class="clinical-main">
      <!-- Header -->
      <div class="clinical-header flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-lg bg-[#002B27] border border-[#00A99D]/50 text-[#99CC33] flex items-center justify-center shrink-0">
            <UserCog class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                Manajemen User &amp; Role Akses per Modul (Tim Kerja)
              </h1>
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#002B27] border border-[#99CC33]/40 text-[10px] font-semibold text-[#99CC33]">
                <Lock class="w-3 h-3" />
                Super Admin: {{ designated_super_admin.name }} ({{ designated_super_admin.nip }})
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 mt-0.5">
              Kontrol terpusat akun pegawai BKK Kelas I Bandung, pembagian akses modul per Tim Kerja, dan sinkronisasi DUK.
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button
            type="button"
            @click="showDukModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-semibold transition-colors cursor-pointer"
          >
            <RefreshCw class="w-3.5 h-3.5 text-[#99CC33]" />
            <span>Sinkronisasi DUK</span>
          </button>

          <a
            :href="exportUrl"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-semibold transition-colors"
          >
            <Download class="w-3.5 h-3.5" />
            <span>Export Excel</span>
          </a>

          <button
            type="button"
            @click="openCreateUser"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#00A99D] hover:bg-[#008f85] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>Tambah User</span>
          </button>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <div class="clinical-kpi-card">
          <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            <span>Total Akun User</span>
            <Users class="w-4 h-4 text-[#005851]" />
          </div>
          <div class="mt-1.5 flex items-baseline gap-2">
            <span class="text-xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ stats.total_users }}</span>
            <span class="text-[11px] text-emerald-600 font-semibold">{{ stats.active_users }} aktif</span>
            <span v-if="stats.inactive_users" class="text-[11px] text-rose-500 font-semibold">&bull; {{ stats.inactive_users }} nonaktif</span>
          </div>
        </div>

        <div class="clinical-kpi-card">
          <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            <span>Terpetakan Tim Kerja</span>
            <UserCheck class="w-4 h-4 text-teal-600" />
          </div>
          <div class="mt-1.5 flex items-baseline gap-2">
            <span class="text-xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ stats.tim_mapped }}</span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">pegawai DUK / Simply</span>
          </div>
        </div>

        <div class="clinical-kpi-card">
          <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            <span>Super Admin</span>
            <ShieldCheck class="w-4 h-4 text-amber-600" />
          </div>
          <div class="mt-1.5 flex items-baseline gap-2">
            <span class="text-xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ stats.super_admins }}</span>
            <span class="text-[11px] text-amber-700 dark:text-amber-400 font-semibold truncate">Utama: {{ designated_super_admin.nip }}</span>
          </div>
        </div>

        <div class="clinical-kpi-card">
          <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            <span>Role &amp; Modul Terkelola</span>
            <Layers class="w-4 h-4 text-indigo-600" />
          </div>
          <div class="mt-1.5 flex items-baseline gap-2">
            <span class="text-xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ stats.roles_count }} Role</span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">&bull; {{ stats.modules_count }} Modul SADAYA</span>
          </div>
        </div>
      </div>

      <!-- Navigation Tabs -->
      <div class="clinical-tabs sm:inline-flex mb-4">
        <button
          type="button"
          @click="activeTab = 'users'"
          class="clinical-tab-btn"
          :class="activeTab === 'users' ? 'clinical-tab-btn-active' : ''"
        >
          <Users class="w-3.5 h-3.5" />
          <span>Daftar Pegawai &amp; User ({{ users.total }})</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'roles'"
          class="clinical-tab-btn"
          :class="activeTab === 'roles' ? 'clinical-tab-btn-active' : ''"
        >
          <ShieldCheck class="w-3.5 h-3.5" />
          <span>Matriks Role &amp; Tim Kerja ({{ roles.length }})</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'modules'"
          class="clinical-tab-btn"
          :class="activeTab === 'modules' ? 'clinical-tab-btn-active' : ''"
        >
          <Layers class="w-3.5 h-3.5" />
          <span>Direktori Modul SADAYA ({{ modules_catalog.length }})</span>
        </button>
      </div>

      <!-- TAB 1: USERS -->
      <div v-if="activeTab === 'users'" class="space-y-3">
        <!-- Quick Tim Kerja Filter Chips -->
        <div class="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            @click="resetFilters"
            class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer"
            :class="
              filterForm.tim_kerja === ''
                ? 'bg-[#005851] text-white border-[#005851]'
                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50'
            "
          >
            Semua Tim ({{ stats.total_users }})
          </button>

          <button
            v-for="tim in tim_kerja_options"
            :key="tim"
            type="button"
            @click="selectTimFilter(tim)"
            class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer"
            :class="
              filterForm.tim_kerja === tim
                ? 'bg-[#005851] text-white border-[#005851]'
                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50'
            "
          >
            {{ shortTimLabel(tim) }} ({{ tim_counts[tim] || 0 }})
          </button>

          <button
            type="button"
            @click="selectTimFilter('__unassigned__')"
            class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer"
            :class="
              filterForm.tim_kerja === '__unassigned__'
                ? 'bg-amber-600 text-white border-amber-600'
                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-700 hover:bg-slate-50'
            "
          >
            Belum Ditetapkan ({{ tim_counts['Belum Ditetapkan'] || 0 }})
          </button>
        </div>

        <!-- Filter Bar -->
        <div class="clinical-surface p-3">
          <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-end">
            <div class="lg:col-span-2">
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Nama / NIP / Jabatan</label>
              <div class="relative">
                <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input
                  v-model="filterForm.search"
                  type="text"
                  placeholder="Cari Mohamad Dahlan Fazhry, NIP, email..."
                  class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]"
                />
              </div>
            </div>

            <div>
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Filter Role</label>
              <select v-model="filterForm.role" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs">
                <option value="">Semua Role</option>
                <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.name }}</option>
              </select>
            </div>

            <div>
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Penempatan</label>
              <select v-model="filterForm.lokasi_penempatan" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs">
                <option value="">Semua Lokasi</option>
                <option v-for="lok in lokasi_options" :key="lok" :value="lok">{{ lok }}</option>
              </select>
            </div>

            <div>
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
              <select v-model="filterForm.status" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs">
                <option value="">Semua Status</option>
                <option value="Aktif">Aktif</option>
                <option value="Nonaktif">Nonaktif</option>
              </select>
            </div>

            <div class="flex items-center gap-1.5">
              <button type="submit" class="flex-1 px-3 py-1.5 rounded-lg bg-[#005851] hover:bg-[#00443e] text-white text-xs font-bold cursor-pointer">
                Terapkan
              </button>
              <button type="button" @click="resetFilters" title="Reset filter" class="p-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer">
                <RotateCcw class="w-3.5 h-3.5" />
              </button>
            </div>
          </form>
        </div>

        <!-- Users Table -->
        <div class="clinical-surface overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                  <th class="px-3.5 py-2.5">Pegawai &amp; NIP</th>
                  <th class="px-3.5 py-2.5">Tim Kerja &amp; Wilker</th>
                  <th class="px-3.5 py-2.5">Role Akses</th>
                  <th class="px-3.5 py-2.5">Akses Modul</th>
                  <th class="px-3.5 py-2.5">Status</th>
                  <th class="px-3.5 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr
                  v-for="u in users.data"
                  :key="u.id"
                  class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors"
                  :class="{ 'bg-amber-50/40 dark:bg-amber-950/10': u.is_protected_super_admin }"
                >
                  <td class="px-3.5 py-2.5 align-top">
                    <div class="flex items-start gap-2.5">
                      <img :src="u.avatar_url" :alt="u.name" class="w-8 h-8 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0" />
                      <div class="min-w-0">
                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                          <span>{{ u.name }}</span>
                          <span
                            v-if="u.is_protected_super_admin"
                            class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 text-[9px] font-extrabold border border-amber-300 dark:border-amber-700"
                          >
                            <Lock class="w-2.5 h-2.5" />
                            UTAMA
                          </span>
                        </div>
                        <div class="text-[11px] font-mono text-slate-600 dark:text-slate-300">
                          {{ u.nip || u.username || '-' }}
                          <span v-if="u.golongan" class="text-slate-400">({{ u.golongan }})</span>
                        </div>
                        <div v-if="u.jabatan" class="text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-xs">
                          {{ u.jabatan }}
                        </div>
                        <div class="text-[10px] text-slate-400 truncate max-w-xs">
                          {{ u.email || '-' }} <span v-if="u.phone">&bull; {{ u.phone }}</span>
                        </div>
                      </div>
                    </div>
                  </td>

                  <td class="px-3.5 py-2.5 align-top">
                    <div class="font-semibold text-slate-800 dark:text-slate-200 max-w-[230px]">
                      {{ u.tim_kerja || 'Belum Ditetapkan' }}
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                      {{ u.lokasi_penempatan || '-' }}
                    </div>
                  </td>

                  <td class="px-3.5 py-2.5 align-top">
                    <div class="flex flex-wrap gap-1 max-w-[220px]">
                      <span
                        v-for="rName in u.roles"
                        :key="rName"
                        class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] border"
                        :class="roleBadgeClass(rName)"
                      >
                        {{ rName }}
                      </span>
                      <span v-if="!u.roles || !u.roles.length" class="text-[11px] text-slate-400 italic">
                        Tanpa Role
                      </span>
                    </div>
                  </td>

                  <td class="px-3.5 py-2.5 align-top">
                    <div v-if="u.is_super_admin" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[10px] font-bold">
                      <ShieldCheck class="w-3 h-3" />
                      Semua Modul ({{ modules_catalog.length }}/{{ modules_catalog.length }})
                    </div>
                    <div v-else class="space-y-1 max-w-[260px]">
                      <div class="text-[10px] font-bold text-slate-600 dark:text-slate-300">
                        {{ u.allowed_modules.length }} / {{ modules_catalog.length }} Modul Aktif
                      </div>
                      <div class="flex flex-wrap gap-1">
                        <span
                          v-for="mKey in u.allowed_modules.slice(0, 4)"
                          :key="mKey"
                          class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[10px]"
                          :title="moduleLabelMap[mKey] || mKey"
                        >
                          {{ mKey }}
                        </span>
                        <span
                          v-if="u.allowed_modules.length > 4"
                          class="px-1.5 py-0.5 rounded bg-teal-50 dark:bg-teal-950/50 text-[#005851] dark:text-teal-300 text-[10px] font-bold"
                          :title="u.allowed_modules.map((k) => moduleLabelMap[k] || k).join(', ')"
                        >
                          +{{ u.allowed_modules.length - 4 }}
                        </span>
                      </div>
                    </div>
                  </td>

                  <td class="px-3.5 py-2.5 align-top">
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

                  <td class="px-3.5 py-2.5 align-top text-right">
                    <div class="inline-flex items-center gap-1">
                      <button
                        type="button"
                        @click="openEditUser(u)"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-700 dark:text-slate-200 text-[11px] font-semibold cursor-pointer"
                        title="Edit Role & Akses Modul"
                      >
                        <Edit3 class="w-3 h-3 text-[#005851]" />
                        <span>Atur Akses</span>
                      </button>

                      <button
                        v-if="!u.is_protected_super_admin && u.id !== currentAuthUserId"
                        type="button"
                        @click="toggleUserStatus(u)"
                        class="p-1.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-600 dark:text-slate-300 cursor-pointer"
                        :title="u.status_pegawai_aktif === 'Nonaktif' ? 'Aktifkan User' : 'Nonaktifkan User'"
                      >
                        <Power class="w-3.5 h-3.5" :class="u.status_pegawai_aktif === 'Nonaktif' ? 'text-emerald-600' : 'text-amber-600'" />
                      </button>

                      <button
                        v-if="!u.is_protected_super_admin && u.id !== currentAuthUserId"
                        type="button"
                        @click="deleteUser(u)"
                        class="p-1.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-rose-50 text-rose-600 cursor-pointer"
                        title="Hapus User"
                      >
                        <Trash2 class="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </td>
                </tr>

                <tr v-if="!users.data.length">
                  <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-500">
                    Tidak ada user yang cocok dengan filter pencarian.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="p-3 border-t border-slate-100 dark:border-slate-800">
            <PaginationBar :meta="users" noun="user" />
          </div>
        </div>
      </div>

      <!-- TAB 2: ROLE MATRIX -->
      <div v-else-if="activeTab === 'roles'" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="text-xs text-slate-600 dark:text-slate-300">
            Klik <strong>Edit Matriks Modul</strong> pada salah satu Role Tim Kerja untuk mengatur modul mana yang dapat dilihat atau dikelola oleh anggota tim tersebut.
          </p>
          <button
            type="button"
            @click="openCreateRole"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#005851] hover:bg-[#00443e] text-white text-xs font-bold cursor-pointer"
          >
            <ShieldPlus class="w-3.5 h-3.5" />
            <span>Buat Role Kustom</span>
          </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
          <div
            v-for="r in roles"
            :key="r.id"
            class="clinical-surface p-4 flex flex-col justify-between gap-3"
          >
            <div class="space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2 py-0.5 rounded-md text-xs border" :class="roleBadgeClass(r.name)">
                      {{ r.name }}
                    </span>
                    <span class="text-[11px] font-mono text-slate-500">
                      {{ r.users_count }} user
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    {{ r.description }}
                  </p>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                  <button
                    v-if="r.name !== 'Super Admin'"
                    type="button"
                    @click="openEditRole(r)"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-[#005851] hover:bg-[#00443e] text-white text-[11px] font-semibold cursor-pointer"
                  >
                    <Edit3 class="w-3 h-3" />
                    <span>Edit Matriks Modul</span>
                  </button>
                  <button
                    v-if="r.is_system && r.name !== 'Super Admin'"
                    type="button"
                    @click="resetRoleDefaults(r)"
                    class="p-1.5 rounded-md border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 cursor-pointer"
                    title="Pulihkan hak akses default Tim Kerja"
                  >
                    <RotateCcw class="w-3.5 h-3.5" />
                  </button>
                  <button
                    v-if="!r.is_system"
                    type="button"
                    @click="deleteRole(r)"
                    class="p-1.5 rounded-md border border-slate-200 dark:border-slate-700 text-rose-600 hover:bg-rose-50 cursor-pointer"
                    title="Hapus Role Kustom"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                  Modul Diizinkan ({{ r.name === 'Super Admin' ? modules_catalog.length : r.modules_view.length }} / {{ modules_catalog.length }})
                </div>
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="mKey in r.modules_view"
                    :key="mKey"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border"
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

      <!-- TAB 3: MODULES DIRECTORY -->
      <div v-else class="space-y-3">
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
                  <th class="px-4 py-2">Nama Modul &amp; Route</th>
                  <th class="px-4 py-2">Penanggung Jawab Tim Kerja</th>
                  <th class="px-4 py-2">Role yang Memiliki Akses</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr v-for="mod in group.items" :key="mod.key" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                  <td class="px-4 py-2.5">
                    <div class="font-bold text-slate-900 dark:text-white">{{ mod.label }}</div>
                    <div class="text-[11px] font-mono text-slate-400">{{ mod.route }} &bull; key: {{ mod.key }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ mod.description }}</div>
                  </td>
                  <td class="px-4 py-2.5 text-slate-700 dark:text-slate-300 font-medium">
                    {{ mod.tim_kerja }}
                  </td>
                  <td class="px-4 py-2.5">
                    <div class="flex flex-wrap gap-1">
                      <span
                        v-for="r in rolesHoldingModule(mod.key)"
                        :key="r.id"
                        class="px-2 py-0.5 rounded text-[10px] border"
                        :class="roleBadgeClass(r.name)"
                      >
                        {{ r.name }}
                      </span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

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
