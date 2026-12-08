<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ChevronDown, Search, X } from 'lucide-vue-next';

const props = defineProps({
  modelValue: { type: String, default: '' },
  options: { type: Array, default: () => [] },
  remoteUrl: { type: String, default: '' },
  valueKey: { type: String, default: 'code' },
  labelKey: { type: String, default: 'label' },
  subtitleKey: { type: String, default: '' },
  searchKeys: { type: Array, default: () => ['code', 'label'] },
  placeholder: { type: String, default: 'Cari atau pilih...' },
  allowCustom: { type: Boolean, default: true },
  uppercaseValue: { type: Boolean, default: false },
  dropUp: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'select']);

const containerRef = ref(null);
const open = ref(false);
const query = ref('');
const remoteResults = ref([]);
const isSearchingRemote = ref(false);
let debounceTimer = null;
let abortController = null;

const allKnownOptions = computed(() =>
  props.remoteUrl && remoteResults.value.length > 0
    ? [...remoteResults.value, ...props.options]
    : props.options
);

const selectedOption = computed(() =>
  allKnownOptions.value.find(
    (opt) =>
      String(opt[props.valueKey] || '').toUpperCase() ===
      String(props.modelValue || '').toUpperCase()
  )
);

const displayText = computed(() => {
  if (open.value) return query.value;
  if (selectedOption.value) {
    return selectedOption.value[props.labelKey] || selectedOption.value[props.valueKey];
  }
  return props.modelValue || '';
});

watch(
  () => props.modelValue,
  (val) => {
    if (!open.value) {
      query.value = val || '';
    }
  },
  { immediate: true }
);

const localFilteredOptions = computed(() => {
  const term = query.value.trim().toLowerCase();
  if (!term) {
    return props.options.slice(0, 60);
  }
  return props.options
    .filter((opt) =>
      props.searchKeys.some((k) =>
        String(opt[k] || '').toLowerCase().includes(term)
      )
    )
    .slice(0, 60);
});

const filteredOptions = computed(() => {
  if (props.remoteUrl && query.value.trim().length >= 1) {
    return remoteResults.value.length > 0 ? remoteResults.value : localFilteredOptions.value;
  }
  return localFilteredOptions.value;
});

const fetchRemote = async (term) => {
  if (!props.remoteUrl) return;
  if (abortController) {
    abortController.abort();
  }
  abortController = new AbortController();
  isSearchingRemote.value = true;

  try {
    const res = await fetch(
      `${props.remoteUrl}?q=${encodeURIComponent(term)}&limit=60`,
      {
        headers: { Accept: 'application/json' },
        signal: abortController.signal,
      }
    );
    if (!res.ok) return;
    const data = await res.json();
    remoteResults.value = Array.isArray(data?.results) ? data.results : [];
  } catch (err) {
    if (err?.name !== 'AbortError') {
      remoteResults.value = [];
    }
  } finally {
    isSearchingRemote.value = false;
  }
};

watch(query, (val) => {
  if (!props.remoteUrl || !open.value) return;
  if (debounceTimer) clearTimeout(debounceTimer);
  const term = val.trim();
  if (!term) {
    remoteResults.value = [];
    isSearchingRemote.value = false;
    return;
  }
  debounceTimer = setTimeout(() => fetchRemote(term), 160);
});

const openDropdown = () => {
  open.value = true;
  query.value = '';
};

const pickOption = (opt) => {
  const rawVal = String(opt[props.valueKey] || '');
  const finalVal = props.uppercaseValue ? rawVal.toUpperCase() : rawVal;
  emit('update:modelValue', finalVal);
  emit('select', opt);
  query.value = finalVal;
  open.value = false;
};

const clearValue = () => {
  emit('update:modelValue', '');
  emit('select', null);
  query.value = '';
  remoteResults.value = [];
  open.value = false;
};

const onInputChange = (e) => {
  const val = e.target.value;
  query.value = val;
  if (!open.value) open.value = true;
  if (props.allowCustom) {
    const formatted = props.uppercaseValue ? val.trim().toUpperCase() : val.trim();
    emit('update:modelValue', formatted);
  }
};

const handleOutsideClick = (event) => {
  if (containerRef.value && !containerRef.value.contains(event.target)) {
    open.value = false;
  }
};

onMounted(() => document.addEventListener('mousedown', handleOutsideClick));
onBeforeUnmount(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
  if (debounceTimer) clearTimeout(debounceTimer);
  if (abortController) abortController.abort();
});
</script>

<template>
  <div ref="containerRef" class="relative">
    <div class="relative flex items-center">
      <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" />
      <input
        type="text"
        :value="displayText"
        :placeholder="placeholder"
        class="w-full pl-8 pr-12 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-[#00A99D]/40 focus:border-[#005851] outline-none"
        @focus="openDropdown"
        @input="onInputChange"
      />
      <button
        v-if="modelValue"
        type="button"
        title="Hapus pilihan"
        class="absolute right-7 p-1 text-slate-400 hover:text-rose-500 cursor-pointer"
        @click.stop="clearValue"
      >
        <X class="w-3.5 h-3.5" />
      </button>
      <button
        type="button"
        aria-label="Buka daftar pilihan"
        title="Buka daftar pilihan"
        class="absolute right-2 p-1 text-slate-400 hover:text-slate-600 cursor-pointer"
        @click.stop="open ? (open = false) : openDropdown()"
      >
        <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': open }" />
      </button>
    </div>

    <div
      v-if="open"
      class="absolute z-50 w-full max-h-60 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl divide-y divide-slate-100 dark:divide-slate-800 text-xs"
      :class="dropUp ? 'bottom-full mb-1' : 'mt-1'"
    >
      <div
        v-if="isSearchingRemote"
        class="px-3 py-2 text-[11px] text-[#005851] dark:text-[#4fd1c5] font-medium"
      >
        Mencari data...
      </div>
      <div
        v-else-if="filteredOptions.length === 0"
        class="px-3 py-2.5 text-[11px] text-slate-500 dark:text-slate-400"
      >
        Tidak ada data cocok{{ allowCustom && query ? ` — nilai "${uppercaseValue ? query.toUpperCase() : query}" akan dipakai` : '.' }}
      </div>
      <button
        v-for="(opt, idx) in filteredOptions"
        :key="`${opt[valueKey]}-${idx}`"
        type="button"
        class="w-full text-left px-3 py-2 hover:bg-[#E6F7F5] dark:hover:bg-[#00A99D]/20 transition flex items-start justify-between gap-2 cursor-pointer"
        :class="
          String(opt[valueKey] || '').toUpperCase() === String(modelValue || '').toUpperCase()
            ? 'bg-[#E6F7F5]/70 dark:bg-[#00A99D]/15 font-bold text-[#005851] dark:text-[#4fd1c5]'
            : 'text-slate-700 dark:text-slate-200'
        "
        @mousedown.prevent="pickOption(opt)"
      >
        <div class="min-w-0">
          <div class="leading-snug truncate">{{ opt[labelKey] || opt[valueKey] }}</div>
          <div
            v-if="subtitleKey && opt[subtitleKey]"
            class="text-[10.5px] font-normal text-slate-500 dark:text-slate-400 truncate mt-0.5"
          >
            {{ opt[subtitleKey] }}
          </div>
        </div>
      </button>
    </div>
  </div>
</template>
