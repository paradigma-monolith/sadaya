<script setup>
import { computed, onMounted, ref } from 'vue';
import {
  AlertCircle,
  ChevronDown,
  ChevronUp,
  ExternalLink,
  Newspaper,
  Plane,
  RefreshCw,
  Search,
  Ship,
  X,
} from 'lucide-vue-next';
import { filterTransportNews } from './dashboardTelemetryUtils';

const items = ref([]);
const counts = ref({ all: 0, udara: 0, kapal: 0 });
const fetchedAt = ref('');
const provider = ref('Bing & Google News ID (RSS)');
const errorMessage = ref('');
const isLoading = ref(false);
const activeCategory = ref('all'); // 'all' | 'udara' | 'kapal'
const searchQuery = ref('');
const isCollapsed = ref(false);
const brokenImages = ref({});

const categoryTabs = computed(() => [
  { id: 'all', label: 'Semua', count: counts.value.all || items.value.length },
  { id: 'udara', label: 'Pesawat & Bandara', count: counts.value.udara || 0, icon: Plane },
  { id: 'kapal', label: 'Kapal & Pelabuhan', count: counts.value.kapal || 0, icon: Ship },
]);

const filteredItems = computed(() =>
  filterTransportNews(items.value, activeCategory.value, searchQuery.value)
);

const categoryBadgeClass = (cat) => {
  if (cat === 'udara') {
    return 'bg-sky-600/90 text-white border-sky-400/50 backdrop-blur-xs';
  }
  return 'bg-[#005851]/90 text-white border-[#00A99D]/60 backdrop-blur-xs';
};

const categoryFallbackGradient = (cat) => {
  if (cat === 'udara') {
    return 'bg-gradient-to-br from-sky-900 via-slate-800 to-indigo-950';
  }
  return 'bg-gradient-to-br from-[#003B36] via-[#005851] to-slate-900';
};

const categoryShortLabel = (cat) => {
  if (cat === 'udara') return 'Pesawat & Bandara';
  return 'Kapal & Pelabuhan';
};

const markImageBroken = (id) => {
  brokenImages.value = { ...brokenImages.value, [id]: true };
};

const hasPreviewImage = (article) =>
  Boolean(article?.image_url) && !brokenImages.value[article.id];

const fetchNews = async (forceRefresh = false) => {
  if (isLoading.value) return;
  isLoading.value = true;
  errorMessage.value = '';

  try {
    const url = forceRefresh ? '/dashboard/transport-news?refresh=1' : '/dashboard/transport-news';
    const res = await fetch(url, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);

    const data = await res.json();
    items.value = Array.isArray(data.items) ? data.items : [];
    brokenImages.value = {};
    counts.value = data.counts || {
      all: items.value.length,
      udara: items.value.filter((i) => i.category === 'udara').length,
      kapal: items.value.filter((i) => i.category === 'kapal').length,
    };
    fetchedAt.value = data.fetched_at || '';
    provider.value = data.provider || 'Bing & Google News ID (RSS)';
    errorMessage.value = data.error || '';
  } catch {
    errorMessage.value = 'Gagal memuat feed berita pesawat, bandara, dan kapal.';
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => {
  fetchNews(false);
});
</script>

<template>
  <section class="clinical-surface overflow-hidden font-sans">
    <!-- Header Bar -->
    <div class="px-4 py-2.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex items-center gap-2 min-w-0">
        <div class="w-7 h-7 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#5eead4] flex items-center justify-center shrink-0">
          <Newspaper class="w-4 h-4" />
        </div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-1.5">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-slate-100 tracking-tight truncate">
              Feed Berita Pesawat, Bandara &amp; Kapal
            </h3>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#5eead4] tabular-nums">
              {{ filteredItems.length }} berita
            </span>
          </div>
          <p class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">
            {{ provider }}<span v-if="fetchedAt"> &bull; Diperbarui {{ fetchedAt }}</span>
          </p>
        </div>
      </div>

      <div class="flex items-center gap-1.5 shrink-0">
        <button
          type="button"
          :disabled="isLoading"
          @click="fetchNews(true)"
          class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-[#132623] hover:bg-[#E6F7F5] dark:hover:bg-[#003B36] border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 cursor-pointer disabled:opacity-50"
          title="Segarkan berita transportasi terkini"
        >
          <RefreshCw class="w-3 h-3" :class="isLoading ? 'animate-spin text-[#00A99D]' : 'text-[#00A99D]'" />
          <span>{{ isLoading ? 'Memuat...' : 'Segarkan' }}</span>
        </button>

        <button
          type="button"
          @click="isCollapsed = !isCollapsed"
          :aria-label="isCollapsed ? 'Tampilkan feed berita' : 'Sembunyikan feed berita'"
          :title="isCollapsed ? 'Tampilkan' : 'Sembunyikan'"
          class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
        >
          <ChevronDown v-if="isCollapsed" class="w-3.5 h-3.5" />
          <ChevronUp v-else class="w-3.5 h-3.5" />
          <span class="hidden sm:inline">{{ isCollapsed ? 'Tampilkan' : 'Lipat' }}</span>
        </button>
      </div>
    </div>

    <div v-if="!isCollapsed" class="p-3.5 space-y-3">
      <!-- Category Pills & Search -->
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
          <button
            v-for="tab in categoryTabs"
            :key="tab.id"
            type="button"
            @click="activeCategory = tab.id"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer"
            :class="activeCategory === tab.id
              ? 'bg-[#005851] text-white border-[#005851]'
              : 'bg-slate-50 dark:bg-[#132623] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-[#00A99D]'"
          >
            <component v-if="tab.icon" :is="tab.icon" class="w-3 h-3" />
            <span>{{ tab.label }}</span>
            <span class="text-[10px] font-mono opacity-80 tabular-nums">({{ tab.count }})</span>
          </button>
        </div>

        <div class="relative w-full sm:w-64">
          <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari berita maskapai, bandara, kapal..."
            class="w-full pl-8 pr-7 py-1.5 rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#00A99D]"
          />
          <button
            v-if="searchQuery"
            type="button"
            @click="searchQuery = ''"
            aria-label="Hapus pencarian berita"
            title="Hapus pencarian"
            class="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer"
          >
            <X class="w-3 h-3" />
          </button>
        </div>
      </div>

      <!-- Loading Skeleton -->
      <div v-if="isLoading && items.length === 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <div v-for="n in 6" :key="n" class="h-56 rounded-xl bg-slate-100 dark:bg-slate-800/70 animate-pulse"></div>
      </div>

      <!-- Error State -->
      <div
        v-else-if="errorMessage && items.length === 0"
        class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/70 dark:bg-amber-950/30 p-4 text-center space-y-2"
      >
        <AlertCircle class="w-5 h-5 text-amber-600 dark:text-amber-400 mx-auto" />
        <p class="text-xs text-amber-800 dark:text-amber-200">{{ errorMessage }}</p>
        <button
          type="button"
          @click="fetchNews(true)"
          class="px-3 py-1 rounded-lg bg-[#005851] text-white text-xs font-semibold cursor-pointer"
        >
          Coba Muat Ulang
        </button>
      </div>

      <!-- Empty Filter State -->
      <div
        v-else-if="filteredItems.length === 0"
        class="rounded-xl border border-dashed border-slate-200 dark:border-slate-700 p-6 text-center text-xs text-slate-500 dark:text-slate-400 space-y-2"
      >
        <p>Tidak ada berita yang cocok dengan kategori atau kata kunci pencarian.</p>
        <button
          v-if="activeCategory !== 'all' || searchQuery"
          type="button"
          @click="activeCategory = 'all'; searchQuery = ''"
          class="px-2.5 py-1 rounded-lg bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#5eead4] font-semibold cursor-pointer"
        >
          Tampilkan Semua Berita
        </button>
      </div>

      <!-- News Grid with Visual Preview Header -->
      <div v-else class="max-h-[480px] overflow-y-auto pr-1 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <a
          v-for="article in filteredItems"
          :key="article.id"
          :href="article.link"
          target="_blank"
          rel="noopener noreferrer"
          class="group rounded-xl overflow-hidden border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#111820] hover:border-[#00A99D] shadow-xs hover:shadow-md flex flex-col justify-between transition-all"
        >
          <div>
            <!-- Image Preview / Stylized Visual Fallback -->
            <div class="relative h-36 w-full overflow-hidden bg-slate-900">
              <img
                v-if="hasPreviewImage(article)"
                :src="article.image_url"
                :alt="article.title"
                loading="lazy"
                referrerpolicy="no-referrer"
                @error="markImageBroken(article.id)"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              />
              <div
                v-else
                class="w-full h-full flex items-center justify-center relative"
                :class="categoryFallbackGradient(article.category)"
              >
                <Plane
                  v-if="article.category === 'udara'"
                  class="w-14 h-14 text-white/15 group-hover:scale-110 transition-transform duration-300"
                />
                <Ship
                  v-else
                  class="w-14 h-14 text-white/15 group-hover:scale-110 transition-transform duration-300"
                />
              </div>

              <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/15 to-transparent pointer-events-none"></div>

              <div class="absolute top-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                <span
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[9.5px] font-bold uppercase tracking-wide shadow-xs"
                  :class="categoryBadgeClass(article.category)"
                >
                  <Plane v-if="article.category === 'udara'" class="w-2.5 h-2.5" />
                  <Ship v-else class="w-2.5 h-2.5" />
                  <span>{{ categoryShortLabel(article.category) }}</span>
                </span>
              </div>

              <div class="absolute bottom-2 left-2.5 right-2.5 flex items-center justify-between gap-2 text-[10px] text-white/95">
                <span class="font-semibold truncate drop-shadow-xs">{{ article.source }}</span>
                <span class="font-mono tabular-nums shrink-0 text-white/85 drop-shadow-xs" :title="article.published_label">
                  {{ article.published_human }}
                </span>
              </div>
            </div>

            <!-- Headline & Summary -->
            <div class="p-3 space-y-1.5">
              <h4 class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 leading-snug line-clamp-2 group-hover:text-[#005851] dark:group-hover:text-[#5eead4] transition-colors">
                {{ article.title }}
              </h4>
              <p
                v-if="article.summary"
                class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed line-clamp-2"
              >
                {{ article.summary }}
              </p>
            </div>
          </div>

          <div class="px-3 pb-2.5 pt-1.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[10.5px]">
            <span class="text-slate-400 dark:text-slate-500 truncate">{{ article.published_label }}</span>
            <span class="inline-flex items-center gap-0.5 text-[#005851] dark:text-[#5eead4] font-semibold shrink-0">
              <span>Baca Berita</span>
              <ExternalLink class="w-3 h-3" />
            </span>
          </div>
        </a>
      </div>
    </div>
  </section>
</template>
