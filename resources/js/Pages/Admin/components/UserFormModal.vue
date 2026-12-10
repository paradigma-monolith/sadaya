<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ShieldCheck, Lock, UserCheck, X, Sparkles, ChevronDown, ChevronUp } from 'lucide-vue-next';

const props = defineProps({
  show: Boolean,
  user: {
    type: Object,
    default: null,
  },
  roles: {
    type: Array,
    default: () => [],
  },
  modulesCatalog: {
    type: Array,
    default: () => [],
  },
  timKerjaOptions: {
    type: Array,
    default: () => [],
  },
  lokasiOptions: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['close']);

const showDirectOverrides = ref(false);

const form = useForm({
  name: '',
  nip: '',
  username: '',
  email: '',
  phone: '',
  tim_kerja: '',
  lokasi_penempatan: 'Induk BKK Bandung',
  jabatan: '',
  golongan: '',
  status_pegawai_aktif: 'Aktif',
  password: '',
  roles: [],
  direct_permissions: [],
});

const isEdit = computed(() => !!props.user);
const isProtectedSuperAdmin = computed(() => !!props.user?.is_protected_super_admin);

watch(
  () => [props.show, props.user],
  ([visible]) => {
    if (!visible) return;
    form.clearErrors();
    showDirectOverrides.value = false;

    if (props.user) {
      form.name = props.user.name || '';
      form.nip = props.user.nip || '';
      form.username = props.user.username || '';
      form.email = props.user.email || '';
      form.phone = props.user.phone || '';
      form.tim_kerja = props.user.tim_kerja || '';
      form.lokasi_penempatan = props.user.lokasi_penempatan || 'Induk BKK Bandung';
      form.jabatan = props.user.jabatan || '';
      form.golongan = props.user.golongan || '';
      form.status_pegawai_aktif = props.user.status_pegawai_aktif || 'Aktif';
      form.password = '';
      form.roles = [...(props.user.roles || [])];
      form.direct_permissions = [...(props.user.direct_permissions || [])];
      if (form.direct_permissions.length > 0) {
        showDirectOverrides.value = true;
      }
    } else {
      form.reset();
      form.lokasi_penempatan = 'Induk BKK Bandung';
      form.status_pegawai_aktif = 'Aktif';
      form.roles = [];
      form.direct_permissions = [];
    }
  },
  { immediate: true }
);

const applyRoleByTimKerja = () => {
  if (!form.tim_kerja) return;
  const matched = props.roles.find(
    (r) =>
      r.name.toLowerCase() === form.tim_kerja.toLowerCase() ||
      (r.tim_kerja && r.tim_kerja.toLowerCase() === form.tim_kerja.toLowerCase())
  );
  if (matched) {
    if (isProtectedSuperAdmin.value) {
      form.roles = Array.from(new Set(['Super Admin', matched.name]));
    } else {
      form.roles = [matched.name];
    }
  }
};

watch(
  () => form.tim_kerja,
  (newVal, oldVal) => {
    if (!isEdit.value && newVal && newVal !== oldVal && form.roles.length === 0) {
      applyRoleByTimKerja();
    }
  }
);

const toggleRole = (roleName) => {
  if (isProtectedSuperAdmin.value && roleName === 'Super Admin') {
    return;
  }
  const idx = form.roles.indexOf(roleName);
  if (idx >= 0) {
    form.roles.splice(idx, 1);
  } else {
    form.roles.push(roleName);
  }
};

const toggleDirectPerm = (permName, checked) => {
  const set = new Set(form.direct_permissions);
  if (checked) {
    set.add(permName);
    if (permName.endsWith('.manage')) {
      set.add(permName.replace(/\.manage$/, '.view'));
    }
  } else {
    set.delete(permName);
    if (permName.endsWith('.view')) {
      set.delete(permName.replace(/\.view$/, '.manage'));
    }
  }
  form.direct_permissions = Array.from(set);
};

const effectiveModulePreview = computed(() => {
  if (form.roles.includes('Super Admin')) {
    return props.modulesCatalog.map((m) => ({ ...m, mode: 'manage' }));
  }

  const viewSet = new Set();
  const manageSet = new Set();

  form.roles.forEach((roleName) => {
    const r = props.roles.find((x) => x.name === roleName);
    if (!r) return;
    (r.modules_view || []).forEach((k) => viewSet.add(k));
    (r.modules_manage || []).forEach((k) => {
      viewSet.add(k);
      manageSet.add(k);
    });
  });

  form.direct_permissions.forEach((p) => {
    const mView = p.match(/^module\.(.+)\.view$/);
    const mManage = p.match(/^module\.(.+)\.manage$/);
    if (mView) viewSet.add(mView[1]);
    if (mManage) {
      viewSet.add(mManage[1]);
      manageSet.add(mManage[1]);
    }
  });

  return props.modulesCatalog
    .filter((m) => viewSet.has(m.key))
    .map((m) => ({
      ...m,
      mode: manageSet.has(m.key) ? 'manage' : 'view',
    }));
});

const submit = () => {
  if (isEdit.value) {
    form.put(`/manajemen-user/users/${props.user.id}`, {
      preserveScroll: true,
      onSuccess: () => emit('close'),
    });
  } else {
    form.post('/manajemen-user/users', {
      preserveScroll: true,
      onSuccess: () => emit('close'),
    });
  }
};
</script>

<template>
  <Teleport to="body">
    <div v-if="show" @click.self="emit('close')" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
        <!-- Header -->
        <div class="px-5 py-3.5 bg-[#004640] text-white flex items-center justify-between gap-3 shrink-0">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-[#002B27] border border-[#00A99D]/50 text-[#99CC33] flex items-center justify-center shrink-0">
              <UserCheck class="w-4 h-4" />
            </div>
            <div class="min-w-0">
              <h2 class="text-sm font-bold truncate">
                {{ isEdit ? `Edit Akun & Role Akses — ${user.name}` : 'Tambah Akun Pegawai & Role Tim Kerja' }}
              </h2>
              <p class="text-[11px] text-emerald-100/80 truncate">
                Atur identitas pegawai, penempatan Tim Kerja, role akses, dan override izin per modul.
              </p>
            </div>
          </div>
          <button type="button" @click="emit('close')" aria-label="Tutup" class="p-1.5 rounded-lg hover:bg-white/10 text-white/80 hover:text-white transition-colors cursor-pointer">
            <X class="w-4 h-4" />
          </button>
        </div>

        <!-- Body -->
        <form @submit.prevent="submit" class="flex-1 overflow-y-auto p-5 space-y-5">
          <div v-if="isProtectedSuperAdmin" class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex items-start gap-2.5 text-xs text-amber-900 dark:text-amber-200">
            <Lock class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
            <div>
              <span class="font-bold">Super Admin Utama Dilindungi Sistem:</span> Role <strong>Super Admin</strong> dan status <strong>Aktif</strong> untuk Mohamad Dahlan Fazhry (199404082022031001) selalu dipertahankan agar kendali manajemen akses sistem tetap terjaga.
            </div>
          </div>

          <!-- Grid 1: Identitas -->
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2.5">
              I. Identitas &amp; Kredensial Login
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                <input v-model="form.name" type="text" required placeholder="Nama lengkap & gelar" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
                <p v-if="form.errors.name" class="text-[11px] text-rose-600 mt-0.5">{{ form.errors.name }}</p>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">NIP Baru</label>
                <input v-model="form.nip" type="text" placeholder="18 digit NIP" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-mono focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
                <p v-if="form.errors.nip" class="text-[11px] text-rose-600 mt-0.5">{{ form.errors.nip }}</p>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Username Login</label>
                <input v-model="form.username" type="text" placeholder="Kosongkan = sama dengan NIP" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-mono focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
                <p v-if="form.errors.username" class="text-[11px] text-rose-600 mt-0.5">{{ form.errors.username }}</p>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Email</label>
                <input v-model="form.email" type="email" placeholder="nama@kemkes.go.id" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
                <p v-if="form.errors.email" class="text-[11px] text-rose-600 mt-0.5">{{ form.errors.email }}</p>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">No. HP / WhatsApp</label>
                <input v-model="form.phone" type="text" placeholder="08..." class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-mono focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                  {{ isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi (Default = NIP)' }}
                </label>
                <input v-model="form.password" type="password" :placeholder="isEdit ? 'Isi hanya jika ingin reset password' : 'Minimal 6 karakter'" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
                <p v-if="form.errors.password" class="text-[11px] text-rose-600 mt-0.5">{{ form.errors.password }}</p>
              </div>
            </div>
          </div>

          <!-- Grid 2: Tim Kerja & Jabatan -->
          <div>
            <div class="flex items-center justify-between mb-2.5">
              <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                II. Unit Tim Kerja &amp; Penempatan
              </h3>
              <button
                v-if="form.tim_kerja"
                type="button"
                @click="applyRoleByTimKerja"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-teal-50 dark:bg-teal-950/50 text-[#005851] dark:text-teal-300 border border-teal-200 dark:border-teal-800 text-[11px] font-semibold hover:bg-teal-100 transition-colors cursor-pointer"
              >
                <Sparkles class="w-3 h-3" />
                Samakan Role dengan Tim Kerja
              </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Tim Kerja</label>
                <select v-model="form.tim_kerja" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]">
                  <option value="">— Belum Ditetapkan —</option>
                  <option v-for="t in timKerjaOptions" :key="t" :value="t">{{ t }}</option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Lokasi Penempatan</label>
                <select v-model="form.lokasi_penempatan" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]">
                  <option value="">— Pilih Lokasi —</option>
                  <option v-for="lok in lokasiOptions" :key="lok" :value="lok">{{ lok }}</option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Akun</label>
                <select
                  v-model="form.status_pegawai_aktif"
                  :disabled="isProtectedSuperAdmin"
                  class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs disabled:opacity-60 focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]"
                >
                  <option value="Aktif">Aktif</option>
                  <option value="Nonaktif">Nonaktif</option>
                </select>
              </div>
              <div class="sm:col-span-3">
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan</label>
                <input v-model="form.jabatan" type="text" placeholder="Contoh: Epidemiolog Kesehatan Ahli Muda / Dokter / Perawat" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Pangkat / Golongan</label>
                <input v-model="form.golongan" type="text" placeholder="Contoh: III/c" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]" />
              </div>
            </div>
          </div>

          <!-- Grid 3: Roles -->
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
              III. Penugasan Role Akses (Berdasarkan Tim Kerja)
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <label
                v-for="role in roles"
                :key="role.id"
                class="flex items-start gap-2.5 p-2.5 rounded-lg border text-xs transition-colors cursor-pointer"
                :class="
                  form.roles.includes(role.name)
                    ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#00A99D] text-slate-900 dark:text-slate-100'
                    : 'bg-slate-50/60 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100/70'
                "
              >
                <input
                  type="checkbox"
                  :checked="form.roles.includes(role.name)"
                  :disabled="isProtectedSuperAdmin && role.name === 'Super Admin'"
                  @change="toggleRole(role.name)"
                  class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
                />
                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-bold truncate">{{ role.name }}</span>
                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-white/80 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 shrink-0">
                      {{ role.name === 'Super Admin' ? 'Semua' : `${role.modules_view.length} Modul` }}
                    </span>
                  </div>
                  <p class="text-[10px] text-slate-500 dark:text-slate-400 line-clamp-1 mt-0.5">
                    {{ role.description }}
                  </p>
                </div>
              </label>
            </div>
          </div>

          <!-- Preview Effective Modules -->
          <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                <ShieldCheck class="w-3.5 h-3.5 text-[#00A99D]" />
                Pratinjau Modul yang Dapat Diakses ({{ effectiveModulePreview.length }} dari {{ modulesCatalog.length }} modul)
              </span>
            </div>
            <div v-if="effectiveModulePreview.length" class="flex flex-wrap gap-1.5">
              <span
                v-for="mod in effectiveModulePreview"
                :key="mod.key"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border"
                :class="
                  mod.mode === 'manage'
                    ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                    : 'bg-sky-50 dark:bg-sky-950/50 text-sky-800 dark:text-sky-300 border-sky-200 dark:border-sky-800'
                "
              >
                <span>{{ mod.label }}</span>
                <span class="opacity-70">({{ mod.mode === 'manage' ? 'Kelola' : 'Lihat' }})</span>
              </span>
            </div>
            <p v-else class="text-[11px] text-slate-500">
              Belum ada modul dipilih. Jika role dikosongkan, sistem akan memakai default Tim Kerja atau Staff.
            </p>
          </div>

          <!-- Optional Direct Per-Module Overrides -->
          <div class="border border-slate-200 dark:border-slate-700 rounded-lg overflow-hidden">
            <button
              type="button"
              @click="showDirectOverrides = !showDirectOverrides"
              class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800/60 flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer"
            >
              <span>IV. Override Izin Tambahan Khusus User Ini ({{ form.direct_permissions.length }} dipilih)</span>
              <component :is="showDirectOverrides ? ChevronUp : ChevronDown" class="w-4 h-4" />
            </button>
            <div v-if="showDirectOverrides" class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-64 overflow-y-auto">
              <div
                v-for="mod in modulesCatalog"
                :key="mod.key"
                class="flex items-center justify-between gap-2 p-2 rounded-md border border-slate-200 dark:border-slate-700 text-[11px]"
              >
                <div class="min-w-0">
                  <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ mod.label }}</div>
                  <div class="text-[10px] text-slate-500 truncate">{{ mod.section }}</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <label class="inline-flex items-center gap-1 cursor-pointer">
                    <input
                      type="checkbox"
                      :checked="form.direct_permissions.includes(`module.${mod.key}.view`)"
                      @change="toggleDirectPerm(`module.${mod.key}.view`, $event.target.checked)"
                      class="rounded border-slate-300 text-[#005851]"
                    />
                    <span>Lihat</span>
                  </label>
                  <label class="inline-flex items-center gap-1 cursor-pointer">
                    <input
                      type="checkbox"
                      :checked="form.direct_permissions.includes(`module.${mod.key}.manage`)"
                      @change="toggleDirectPerm(`module.${mod.key}.manage`, $event.target.checked)"
                      class="rounded border-slate-300 text-[#005851]"
                    />
                    <span>Kelola</span>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <!-- Footer -->
          <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
            <button type="button" @click="emit('close')" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">
              Batal
            </button>
            <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-[#005851] hover:bg-[#00443e] text-white text-xs font-bold disabled:opacity-50 transition-colors cursor-pointer">
              {{ form.processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Buat Akun User' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
