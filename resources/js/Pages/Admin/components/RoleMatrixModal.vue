<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ShieldCheck, CheckSquare, Eye, Edit3, X } from 'lucide-vue-next';

const props = defineProps({
  show: Boolean,
  role: {
    type: Object,
    default: null,
  },
  modulesCatalog: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['close']);

const isCreate = computed(() => !props.role);

const form = useForm({
  name: '',
  modules_view: [],
  modules_manage: [],
});

watch(
  () => [props.show, props.role],
  ([visible]) => {
    if (!visible) return;
    form.clearErrors();
    if (props.role) {
      form.name = props.role.name || '';
      form.modules_view = [...(props.role.modules_view || [])];
      form.modules_manage = [...(props.role.modules_manage || [])];
    } else {
      form.name = '';
      form.modules_view = ['dashboard'];
      form.modules_manage = ['dashboard'];
    }
  },
  { immediate: true }
);

const groupedModules = computed(() => {
  const groups = new Map();
  props.modulesCatalog.forEach((mod) => {
    if (!groups.has(mod.section)) {
      groups.set(mod.section, []);
    }
    groups.get(mod.section).push(mod);
  });
  return Array.from(groups.entries()).map(([section, items]) => ({ section, items }));
});

const toggleView = (key, checked) => {
  const vSet = new Set(form.modules_view);
  const mSet = new Set(form.modules_manage);
  if (checked) {
    vSet.add(key);
  } else {
    vSet.delete(key);
    mSet.delete(key);
  }
  form.modules_view = Array.from(vSet);
  form.modules_manage = Array.from(mSet);
};

const toggleManage = (key, checked) => {
  const vSet = new Set(form.modules_view);
  const mSet = new Set(form.modules_manage);
  if (checked) {
    vSet.add(key);
    mSet.add(key);
  } else {
    mSet.delete(key);
  }
  form.modules_view = Array.from(vSet);
  form.modules_manage = Array.from(mSet);
};

const setSectionMode = (items, mode) => {
  const vSet = new Set(form.modules_view);
  const mSet = new Set(form.modules_manage);
  items.forEach((m) => {
    if (mode === 'manage') {
      vSet.add(m.key);
      mSet.add(m.key);
    } else if (mode === 'view') {
      vSet.add(m.key);
      mSet.delete(m.key);
    } else {
      vSet.delete(m.key);
      mSet.delete(m.key);
    }
  });
  form.modules_view = Array.from(vSet);
  form.modules_manage = Array.from(mSet);
};

const setAllOperational = () => {
  const vSet = new Set(form.modules_view);
  const mSet = new Set(form.modules_manage);
  props.modulesCatalog.forEach((m) => {
    if (!m.governance) {
      vSet.add(m.key);
      mSet.add(m.key);
    }
  });
  form.modules_view = Array.from(vSet);
  form.modules_manage = Array.from(mSet);
};

const clearAllModules = () => {
  form.modules_view = [];
  form.modules_manage = [];
};

const submit = () => {
  if (isCreate.value) {
    form.post('/manajemen-user/roles', {
      preserveScroll: true,
      onSuccess: () => emit('close'),
    });
  } else {
    form.put(`/manajemen-user/roles/${props.role.id}`, {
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
              <ShieldCheck class="w-4 h-4" />
            </div>
            <div class="min-w-0">
              <h2 class="text-sm font-bold truncate">
                {{ isCreate ? 'Buat Role Akses Baru per Modul' : `Matriks Akses Modul — ${role.name}` }}
              </h2>
              <p class="text-[11px] text-emerald-100/80 truncate">
                Centang izin Lihat (baca/export) dan Kelola (input/edit/hapus) per modul SADAYA.
              </p>
            </div>
          </div>
          <button type="button" @click="emit('close')" aria-label="Tutup" class="p-1.5 rounded-lg hover:bg-white/10 text-white/80 hover:text-white cursor-pointer">
            <X class="w-4 h-4" />
          </button>
        </div>

        <form @submit.prevent="submit" class="flex-1 overflow-y-auto p-5 space-y-4">
          <div v-if="isCreate">
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Nama Role *</label>
            <input
              v-model="form.name"
              type="text"
              required
              placeholder="Contoh: Koordinator Pos Wilayah Kerja Kertajati"
              class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs focus:border-[#00A99D] focus:ring-1 focus:ring-[#00A99D]"
            />
            <p v-if="form.errors.name" class="text-[11px] text-rose-600 mt-1">{{ form.errors.name }}</p>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
            <div class="text-xs text-slate-600 dark:text-slate-300 font-semibold">
              Aktif: <span class="text-[#005851] dark:text-teal-400 font-bold">{{ form.modules_view.length }}</span> Lihat &bull;
              <span class="text-emerald-700 dark:text-emerald-400 font-bold">{{ form.modules_manage.length }}</span> Kelola
            </div>
            <div class="flex items-center gap-1.5">
              <button type="button" @click="setAllOperational" class="px-2.5 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-semibold hover:bg-emerald-100 cursor-pointer">
                Pilih Semua Operasional
              </button>
              <button type="button" @click="clearAllModules" class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold hover:bg-slate-200 cursor-pointer">
                Kosongkan Semua
              </button>
            </div>
          </div>

          <div class="space-y-3">
            <div
              v-for="group in groupedModules"
              :key="group.section"
              class="rounded-lg border border-slate-200 dark:border-slate-800 overflow-hidden"
            >
              <div class="px-3.5 py-2 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                  {{ group.section }}
                </span>
                <div class="flex items-center gap-1.5 text-[10px]">
                  <button type="button" @click="setSectionMode(group.items, 'manage')" class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[#005851] dark:text-teal-300 font-semibold hover:bg-teal-50 cursor-pointer">
                    Penuh Seksi
                  </button>
                  <button type="button" @click="setSectionMode(group.items, 'view')" class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-sky-700 dark:text-sky-300 font-semibold hover:bg-sky-50 cursor-pointer">
                    Lihat Saja
                  </button>
                  <button type="button" @click="setSectionMode(group.items, 'none')" class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-500 font-semibold hover:bg-slate-100 cursor-pointer">
                    Kosongkan
                  </button>
                </div>
              </div>

              <div class="divide-y divide-slate-100 dark:divide-slate-800">
                <div
                  v-for="mod in group.items"
                  :key="mod.key"
                  class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/70 dark:hover:bg-slate-800/30"
                >
                  <div class="min-w-0">
                    <div class="flex items-center gap-2">
                      <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ mod.label }}</span>
                      <span class="text-[10px] font-mono text-slate-400">{{ mod.route }}</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ mod.description }}</p>
                  </div>

                  <div class="flex items-center gap-4 shrink-0 text-xs">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                      <input
                        type="checkbox"
                        :checked="form.modules_view.includes(mod.key)"
                        @change="toggleView(mod.key, $event.target.checked)"
                        class="rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                      />
                      <Eye class="w-3.5 h-3.5 text-sky-600" />
                      <span class="font-medium text-slate-700 dark:text-slate-300">Lihat</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                      <input
                        type="checkbox"
                        :checked="form.modules_manage.includes(mod.key)"
                        @change="toggleManage(mod.key, $event.target.checked)"
                        class="rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
                      />
                      <Edit3 class="w-3.5 h-3.5 text-emerald-600" />
                      <span class="font-medium text-slate-700 dark:text-slate-300">Kelola</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
            <button type="button" @click="emit('close')" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 cursor-pointer">
              Batal
            </button>
            <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#005851] hover:bg-[#00443e] text-white text-xs font-bold disabled:opacity-50 cursor-pointer">
              <CheckSquare class="w-3.5 h-3.5" />
              {{ form.processing ? 'Menyimpan...' : isCreate ? 'Simpan Role Baru' : 'Simpan Matriks Modul' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
