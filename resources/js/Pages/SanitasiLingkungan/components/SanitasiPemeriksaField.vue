<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import SignatureCanvasBox from '../../ShipSurveillance/components/SignatureCanvasBox.vue';
import { filterDukEmployees, syncInspectorTtdEntries } from '../utils';
import { ChevronDown, Search, Trash2, Users } from 'lucide-vue-next';

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => [],
  },
  dukPegawai: {
    type: Array,
    default: () => [],
  },
  pemeriksaOptions: {
    type: Array,
    default: () => [],
  },
  label: {
    type: String,
    default: 'Petugas Pemeriksa Karantina (DUK)',
  },
});

const emit = defineEmits(['update:modelValue']);

const containerRef = ref(null);
const searchQuery = ref('');
const isDropdownOpen = ref(false);

const mergedDukSource = computed(() => {
  if (props.dukPegawai && props.dukPegawai.length > 0) {
    return props.dukPegawai;
  }
  return (props.pemeriksaOptions || []).map((nama) => ({
    id_data_pegawai: null,
    nama,
    nip: '',
  }));
});

const selectedNames = computed(() =>
  (props.modelValue || []).map((item) => item?.nama).filter(Boolean)
);

const availableOptions = computed(() =>
  filterDukEmployees(mergedDukSource.value, searchQuery.value, selectedNames.value)
);

const totalRemaining = computed(() =>
  filterDukEmployees(mergedDukSource.value, '', selectedNames.value).length
);

const selectInspector = (nama) => {
  const chosen = String(nama || '').trim();
  if (!chosen) return;
  const next = syncInspectorTtdEntries(props.modelValue, chosen, mergedDukSource.value);
  emit('update:modelValue', next);
  searchQuery.value = '';
  isDropdownOpen.value = false;
};

const selectFirstAvailable = () => {
  if (availableOptions.value.length > 0) {
    selectInspector(availableOptions.value[0].nama);
  }
};

const toggleDropdown = () => {
  isDropdownOpen.value = !isDropdownOpen.value;
};

const handleOutsideClick = (event) => {
  if (containerRef.value && !containerRef.value.contains(event.target)) {
    isDropdownOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener('mousedown', handleOutsideClick);
});

onUnmounted(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
});

const removeInspector = (idx) => {
  const next = [...(props.modelValue || [])];
  next.splice(idx, 1);
  emit('update:modelValue', next);
};

const updateInspectorTtd = (idx, dataUrl) => {
  const next = (props.modelValue || []).map((entry, i) =>
    i === idx ? { ...entry, ttd: dataUrl } : entry
  );
  emit('update:modelValue', next);
};
</script>

<template>
  <div class="space-y-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 p-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <Users class="w-4 h-4 text-[#00A99D]" />
        <label class="text-xs font-bold text-slate-800 dark:text-slate-100">
          {{ label }}
        </label>
      </div>
      <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
        {{ (modelValue || []).length }} petugas dipilih &bull; DUK ({{ totalRemaining }} tersedia)
      </span>
    </div>

    <!-- Single Searchable DUK Combobox Dropdown -->
    <div ref="containerRef" class="relative">
      <div class="relative flex items-center">
        <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 pointer-events-none" />
        <input
          v-model="searchQuery"
          type="text"
          :placeholder="`-- Pilih atau ketik nama / NIP petugas dari DUK (${totalRemaining} tersedia) --`"
          class="w-full pl-9 pr-9 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
          @focus="isDropdownOpen = true"
          @input="isDropdownOpen = true"
          @keydown.enter.prevent="selectFirstAvailable"
          @keydown.escape="isDropdownOpen = false"
        />
        <button
          type="button"
          aria-label="Buka atau tutup daftar petugas DUK"
          title="Tampilkan daftar DUK"
          class="absolute right-2 p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer"
          @click="toggleDropdown"
        >
          <ChevronDown
            class="w-4 h-4 transition-transform duration-150"
            :class="isDropdownOpen ? 'rotate-180' : ''"
          />
        </button>
      </div>

      <div
        v-if="isDropdownOpen"
        class="absolute left-0 right-0 z-30 mt-1.5 max-h-60 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0D1419] shadow-xl divide-y divide-slate-100 dark:divide-slate-800"
      >
        <button
          v-for="peg in availableOptions"
          :key="`${peg.id_data_pegawai || peg.nama}`"
          type="button"
          class="w-full text-left px-3.5 py-2 text-xs hover:bg-[#E6F7F5] dark:hover:bg-[#00A99D]/15 flex items-center justify-between gap-2 transition-colors cursor-pointer"
          @mousedown.prevent="selectInspector(peg.nama)"
        >
          <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ peg.nama }}</span>
          <span v-if="peg.nip" class="text-[10px] font-mono text-slate-500 dark:text-slate-400 shrink-0">
            NIP. {{ peg.nip }}
          </span>
        </button>

        <div
          v-if="availableOptions.length === 0"
          class="px-3.5 py-3 text-center text-[11px] text-slate-500 dark:text-slate-400"
        >
          Tidak ada pegawai DUK yang cocok dengan pencarian "{{ searchQuery }}".
        </div>
      </div>
    </div>

    <div
      v-if="(modelValue || []).length === 0"
      class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-3 text-center text-[11px] text-slate-500 dark:text-slate-400 bg-white dark:bg-slate-950/60"
    >
      Pilih minimal 1 Petugas Pemeriksa Karantina dari daftar DUK di atas. Setiap petugas akan dibuatkan kolom tanda tangan terpisah.
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3">
      <div
        v-for="(entry, idx) in modelValue"
        :key="`${entry.nama}-${idx}`"
        class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0D1419] p-3 space-y-2 shadow-2xs"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="px-1.5 py-0.5 rounded bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#4fd1c5] text-[10px] font-bold">
                Petugas {{ idx + 1 }}
              </span>
              <span v-if="entry.nip" class="text-[10px] font-mono text-slate-500 dark:text-slate-400">
                NIP. {{ entry.nip }}
              </span>
            </div>
            <div class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1 truncate" :title="entry.nama">
              {{ entry.nama }}
            </div>
          </div>
          <button
            type="button"
            aria-label="Hapus petugas pemeriksa"
            title="Hapus petugas"
            class="p-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 shrink-0 cursor-pointer"
            @click="removeInspector(idx)"
          >
            <Trash2 class="w-3.5 h-3.5" />
          </button>
        </div>

        <SignatureCanvasBox
          :model-value="entry.ttd || ''"
          :label="`Tanda Tangan Petugas ${idx + 1}`"
          :subtitle="entry.nama"
          @update:model-value="(val) => updateInspectorTtd(idx, val)"
        />
      </div>
    </div>
  </div>
</template>
