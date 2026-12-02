import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useDebouncedFn } from './useDebouncedFn.js';

export const DEFAULT_SURVEY_START_DATE = '2026-01-01';

/**
 * Format a Date instance as local YYYY-MM-DD (avoids UTC midnight shift in WIB).
 */
export function formatLocalDate(date = new Date()) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

/**
 * Compute start & end YYYY-MM-DD dates for a named preset or default range.
 */
export function getSurveyDateRange(preset = 'default', now = new Date()) {
  const todayStr = formatLocalDate(now);
  if (preset === 'year') {
    return {
      tanggal_awal: `${now.getFullYear()}-01-01`,
      tanggal_akhir: todayStr,
    };
  }
  if (preset === 'month') {
    return {
      tanggal_awal: `${todayStr.slice(0, 8)}01`,
      tanggal_akhir: todayStr,
    };
  }
  if (preset === '30d') {
    const past = new Date(now);
    past.setDate(past.getDate() - 30);
    return {
      tanggal_awal: formatLocalDate(past),
      tanggal_akhir: todayStr,
    };
  }
  return {
    tanggal_awal: DEFAULT_SURVEY_START_DATE,
    tanggal_akhir: todayStr,
  };
}

/**
 * Detect which preset matches the active date range, or null if custom.
 */
export function detectSurveyDatePreset(tanggalAwal, tanggalAkhir, now = new Date()) {
  for (const key of ['30d', 'month', 'year']) {
    const range = getSurveyDateRange(key, now);
    if (tanggalAwal === range.tanggal_awal && tanggalAkhir === range.tanggal_akhir) {
      return key;
    }
  }
  return null;
}

/**
 * Build export URL with active query parameters.
 */
export function buildSurveyExportUrl(routePath, filterForm) {
  const params = new URLSearchParams();
  if (filterForm.tanggal_awal) params.set('tanggal_awal', filterForm.tanggal_awal);
  if (filterForm.tanggal_akhir) params.set('tanggal_akhir', filterForm.tanggal_akhir);
  if (filterForm.unit_kerja) params.set('unit_kerja', filterForm.unit_kerja);
  if (filterForm.search && filterForm.search.trim()) params.set('search', filterForm.search.trim());
  const qs = params.toString();
  return qs ? `${routePath}/export?${qs}` : `${routePath}/export`;
}

/**
 * Reactive Inertia active filter manager for SUKMA SKM & IPAK dashboards.
 */
export function useSukmaSurveyFilters({ routePath, getServerFilters, getUnits, getCurrentTab }) {
  const todayStr = formatLocalDate(new Date());
  const initial = getServerFilters() || {};

  const filterForm = reactive({
    tanggal_awal: initial.tanggal_awal || DEFAULT_SURVEY_START_DATE,
    tanggal_akhir: initial.tanggal_akhir || todayStr,
    unit_kerja: initial.unit_kerja || '',
    search: initial.search || '',
  });

  const isFiltering = ref(false);
  const isSearchFocused = ref(false);

  watch(
    getServerFilters,
    (next) => {
      if (!next) return;
      filterForm.tanggal_awal = next.tanggal_awal || DEFAULT_SURVEY_START_DATE;
      filterForm.tanggal_akhir = next.tanggal_akhir || formatLocalDate(new Date());
      filterForm.unit_kerja = next.unit_kerja || '';
      if (!isSearchFocused.value) {
        filterForm.search = next.search || '';
      }
    },
    { deep: true }
  );

  const applyFilters = (page = 1) => {
    debouncedApply.cancel();

    router.get(
      routePath,
      {
        tab: getCurrentTab(),
        tanggal_awal: filterForm.tanggal_awal,
        tanggal_akhir: filterForm.tanggal_akhir,
        unit_kerja: filterForm.unit_kerja || undefined,
        search: filterForm.search.trim() || undefined,
        page: page > 1 ? page : undefined,
      },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
          isFiltering.value = true;
        },
        onFinish: () => {
          isFiltering.value = false;
        },
      }
    );
  };

  const debouncedApply = useDebouncedFn(() => applyFilters(1), 350);

  const onDateChange = () => {
    const isoDatePattern = /^\d{4}-\d{2}-\d{2}$/;
    if (!isoDatePattern.test(filterForm.tanggal_awal) || !isoDatePattern.test(filterForm.tanggal_akhir)) {
      return;
    }
    applyFilters(1);
  };

  const onUnitChange = () => {
    applyFilters(1);
  };

  const onSearchInput = () => {
    debouncedApply();
  };

  const flushSearch = () => {
    applyFilters(1);
  };

  const clearSearch = () => {
    filterForm.search = '';
    applyFilters(1);
  };

  const clearUnitKerja = () => {
    filterForm.unit_kerja = '';
    applyFilters(1);
  };

  const applyDatePreset = (preset) => {
    const range = getSurveyDateRange(preset, new Date());
    filterForm.tanggal_awal = range.tanggal_awal;
    filterForm.tanggal_akhir = range.tanggal_akhir;
    applyFilters(1);
  };

  const resetFilters = () => {
    const range = getSurveyDateRange('default', new Date());
    filterForm.tanggal_awal = range.tanggal_awal;
    filterForm.tanggal_akhir = range.tanggal_akhir;
    filterForm.unit_kerja = '';
    filterForm.search = '';
    applyFilters(1);
  };

  const activePreset = computed(() =>
    detectSurveyDatePreset(filterForm.tanggal_awal, filterForm.tanggal_akhir, new Date())
  );

  const isCustomDateRange = computed(() => {
    const defaults = getSurveyDateRange('default', new Date());
    return (
      filterForm.tanggal_awal !== defaults.tanggal_awal ||
      filterForm.tanggal_akhir !== defaults.tanggal_akhir
    );
  });

  const selectedUnitName = computed(() => {
    if (!filterForm.unit_kerja) return '';
    const match = (getUnits() || []).find((u) => String(u.id) === String(filterForm.unit_kerja));
    return match ? match.name : `Unit #${filterForm.unit_kerja}`;
  });

  const hasActiveFilters = computed(
    () =>
      isCustomDateRange.value ||
      Boolean(filterForm.unit_kerja) ||
      Boolean(filterForm.search.trim())
  );

  const exportUrl = computed(() => buildSurveyExportUrl(routePath, filterForm));

  return {
    filterForm,
    isFiltering,
    isSearchFocused,
    activePreset,
    isCustomDateRange,
    selectedUnitName,
    hasActiveFilters,
    exportUrl,
    applyFilters,
    onDateChange,
    onUnitChange,
    onSearchInput,
    flushSearch,
    clearSearch,
    clearUnitKerja,
    applyDatePreset,
    resetFilters,
  };
}
