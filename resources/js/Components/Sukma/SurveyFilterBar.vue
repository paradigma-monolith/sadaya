<script setup>
import { Calendar, Loader2, MapPin, RotateCcw, Search, X } from 'lucide-vue-next';

const props = defineProps({
  filterForm: {
    type: Object,
    required: true,
  },
  units: {
    type: Array,
    default: () => [],
  },
  isFiltering: {
    type: Boolean,
    default: false,
  },
  activePreset: {
    type: String,
    default: null,
  },
  selectedUnitName: {
    type: String,
    default: '',
  },
  isCustomDateRange: {
    type: Boolean,
    default: false,
  },
  hasActiveFilters: {
    type: Boolean,
    default: false,
  },
  searchPlaceholder: {
    type: String,
    default: 'Nama, layanan, kritik/saran...',
  },
  resetAriaLabel: {
    type: String,
    default: 'Reset Filter Survei',
  },
});

const emit = defineEmits([
  'date-change',
  'unit-change',
  'search-input',
  'search-enter',
  'search-focus',
  'search-blur',
  'clear-search',
  'clear-unit',
  'preset',
  'reset',
]);

const presets = [
  { id: 'year', label: `Tahun ${new Date().getFullYear()}` },
  { id: 'month', label: 'Bulan Ini' },
  { id: '30d', label: '30 Hari' },
];
</script>

<template>
  <div class="clinical-surface p-3 flex flex-col gap-2.5">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-2.5">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 flex-1">
        <div>
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Dari Tanggal
          </label>
          <input
            v-model="filterForm.tanggal_awal"
            type="date"
            @change="emit('date-change')"
            class="clinical-input w-full px-2.5 py-1.5"
          />
        </div>
        <div>
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Sampai Tanggal
          </label>
          <input
            v-model="filterForm.tanggal_akhir"
            type="date"
            @change="emit('date-change')"
            class="clinical-input w-full px-2.5 py-1.5"
          />
        </div>
        <div>
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Lokasi Pelayanan (Wilker)
          </label>
          <select
            v-model="filterForm.unit_kerja"
            @change="emit('unit-change')"
            class="clinical-input w-full px-2.5 py-1.5"
            :class="filterForm.unit_kerja ? 'border-[#00A99D] ring-1 ring-[#00A99D]/25' : ''"
          >
            <option value="">Semua Lokasi Pelayanan</option>
            <option v-for="u in units" :key="u.id" :value="String(u.id)">
              {{ u.name }}
            </option>
          </select>
        </div>
        <div>
          <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
            Cari Responden / Layanan / Masukan
          </label>
          <div class="relative">
            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              v-model="filterForm.search"
              type="text"
              :placeholder="searchPlaceholder"
              @input="emit('search-input')"
              @focus="emit('search-focus')"
              @blur="emit('search-blur')"
              @keydown.enter.prevent="emit('search-enter')"
              class="clinical-input w-full pl-8 pr-7 py-1.5"
              :class="filterForm.search.trim() ? 'border-[#00A99D] ring-1 ring-[#00A99D]/25' : ''"
            />
            <button
              v-if="filterForm.search"
              type="button"
              @click="emit('clear-search')"
              class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer"
              title="Hapus kata kunci"
              aria-label="Hapus kata kunci pencarian"
            >
              <X class="w-3.5 h-3.5" />
            </button>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 shrink-0">
        <button
          v-for="preset in presets"
          :key="preset.id"
          type="button"
          @click="emit('preset', preset.id)"
          class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer"
          :class="activePreset === preset.id
            ? 'bg-[#00A99D] text-white border-[#00A99D] shadow-xs'
            : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border-transparent'"
        >
          {{ preset.label }}
        </button>

        <span
          class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors"
          :class="isFiltering
            ? 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60'
            : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'"
        >
          <Loader2 v-if="isFiltering" class="w-3.5 h-3.5 animate-spin" />
          <span v-else class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
          <span>{{ isFiltering ? 'Memfilter...' : 'Filter Aktif' }}</span>
        </span>

        <button
          type="button"
          @click="emit('reset')"
          :disabled="!hasActiveFilters && !isFiltering"
          class="clinical-btn-secondary disabled:opacity-45 disabled:cursor-not-allowed"
          title="Reset Semua Filter"
          :aria-label="resetAriaLabel"
        >
          <RotateCcw class="w-3.5 h-3.5" />
        </button>
      </div>
    </div>

    <!-- Active Filter Chips Strip -->
    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800/80 text-[11px]">
      <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mr-0.5">
          Filter Aktif:
        </span>

        <span
          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-medium clinical-num border"
          :class="isCustomDateRange
            ? 'bg-[#E6F7F5] text-[#005851] border-[#99DFD6] dark:bg-[#00A99D]/15 dark:text-[#4fd1c5] dark:border-[#00A99D]/40'
            : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
        >
          <Calendar class="w-3 h-3 opacity-80" />
          <span>{{ filterForm.tanggal_awal }} s.d. {{ filterForm.tanggal_akhir }}</span>
        </span>

        <span
          v-if="filterForm.unit_kerja"
          class="inline-flex items-center gap-1 pl-2 pr-1.5 py-0.5 rounded-md font-semibold bg-[#E6F7F5] text-[#005851] border border-[#99DFD6] dark:bg-[#00A99D]/15 dark:text-[#4fd1c5] dark:border-[#00A99D]/40"
        >
          <MapPin class="w-3 h-3 shrink-0" />
          <span>{{ selectedUnitName }}</span>
          <button
            type="button"
            @click="emit('clear-unit')"
            class="p-0.5 rounded hover:bg-[#00A99D]/20 cursor-pointer"
            title="Hapus filter lokasi pelayanan"
            aria-label="Hapus filter lokasi pelayanan"
          >
            <X class="w-3 h-3" />
          </button>
        </span>
        <span
          v-else
          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700"
        >
          <MapPin class="w-3 h-3 opacity-75" />
          <span>Semua Lokasi Pelayanan</span>
        </span>

        <span
          v-if="filterForm.search.trim()"
          class="inline-flex items-center gap-1 pl-2 pr-1.5 py-0.5 rounded-md font-semibold bg-sky-50 text-sky-800 border border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60"
        >
          <Search class="w-3 h-3 shrink-0" />
          <span>&ldquo;{{ filterForm.search.trim() }}&rdquo;</span>
          <span class="text-[10px] font-normal opacity-80">(Responden &amp; Masukan)</span>
          <button
            type="button"
            @click="emit('clear-search')"
            class="p-0.5 rounded hover:bg-sky-200/60 dark:hover:bg-sky-800/60 cursor-pointer"
            title="Hapus filter pencarian"
            aria-label="Hapus filter pencarian"
          >
            <X class="w-3 h-3" />
          </button>
        </span>
      </div>

      <button
        v-if="hasActiveFilters"
        type="button"
        @click="emit('reset')"
        class="text-[11px] font-semibold text-[#005851] hover:text-[#00A99D] dark:text-[#4fd1c5] hover:underline cursor-pointer shrink-0"
      >
        Reset ke Default
      </button>
    </div>
  </div>
</template>
