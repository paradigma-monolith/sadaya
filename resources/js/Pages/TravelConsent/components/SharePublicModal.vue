<script setup>
import { computed, ref, watch } from 'vue';
import { Link2, X, Check, Copy, ExternalLink, Printer, Download, QrCode } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import ClinicalModal from '@/Components/ClinicalModal.vue';
import { downloadQrPng, generateQrDataUrl, printQrPoster } from '@/utils/qrPoster';

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Link Publik Hasil Dokumen',
  },
  subtitle: {
    type: String,
    default: 'Dapat diakses publik tanpa login untuk melihat & membagikan dokumen.',
  },
  url: {
    type: String,
    default: '',
  },
  metaRows: {
    type: Array,
    default: () => [], // [{ label, value, valueClass }]
  },
  accent: {
    type: String,
    default: 'emerald', // 'emerald' | 'teal' | 'blue' | 'rose'
  },
});

const emit = defineEmits(['close']);
const copied = ref(false);
const qrDataUrl = ref('');

const refreshQrCode = async () => {
  if (!props.show || !props.url) {
    qrDataUrl.value = '';
    return;
  }
  try {
    qrDataUrl.value = await generateQrDataUrl(props.url, 480);
  } catch {
    qrDataUrl.value = '';
  }
};

watch(
  () => [props.show, props.url],
  ([isShown]) => {
    if (!isShown) {
      copied.value = false;
      return;
    }
    copied.value = false;
    refreshQrCode();
  },
  { immediate: true }
);

const qrDownloadFilename = computed(() => {
  const slug = String(props.title || 'qr-layanan-publik')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '');
  return `qr-${slug || 'layanan-publik'}.png`;
});

const handlePrintQr = async () => {
  await printQrPoster({
    title: props.title,
    subtitle: props.subtitle,
    url: props.url,
    metaRows: props.metaRows,
  });
};

const handleDownloadQr = async () => {
  await downloadQrPng({
    url: props.url,
    filename: qrDownloadFilename.value,
  });
  toast.success('Gambar QR Code berhasil diunduh.');
};

const ACCENT_CLASSES = {
  emerald: {
    iconWrap: 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400',
    inputRing: 'focus:ring-emerald-500',
    openBtn: 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/60 border-emerald-200 dark:border-emerald-800',
  },
  teal: {
    iconWrap: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
    inputRing: 'focus:ring-teal-500',
    openBtn: 'text-teal-700 dark:text-teal-400 bg-teal-50 hover:bg-teal-100 dark:bg-teal-950/60 dark:hover:bg-teal-900/60 border-teal-200 dark:border-teal-800',
  },
  blue: {
    iconWrap: 'bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400',
    inputRing: 'focus:ring-blue-500',
    openBtn: 'text-blue-700 dark:text-blue-400 bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/60 dark:hover:bg-blue-900/60 border-blue-200 dark:border-blue-800',
  },
  rose: {
    iconWrap: 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400',
    inputRing: 'focus:ring-rose-500',
    openBtn: 'text-rose-700 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/60 dark:hover:bg-rose-900/60 border-rose-200 dark:border-rose-800',
  },
};

const copyUrl = async () => {
  if (!props.url) return;
  try {
    await navigator.clipboard.writeText(props.url);
  } catch (e) {
    const input = document.createElement('input');
    input.value = props.url;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
  }
  copied.value = true;
  toast.success('Tautan publik disalin ke clipboard.');
  setTimeout(() => {
    copied.value = false;
  }, 2500);
};
</script>

<template>
  <ClinicalModal
    :open="show && Boolean(url)"
    :title="title"
    max-width="max-w-lg"
    overlay-class="z-50 bg-slate-950/70 backdrop-blur-xs"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-700/90 rounded-xl w-full overflow-hidden shadow-xl p-5 relative">
      <div class="flex items-start justify-between mb-3.5">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" :class="(ACCENT_CLASSES[accent] || ACCENT_CLASSES.emerald).iconWrap">
            <Link2 class="w-4 h-4" />
          </div>
          <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">
              {{ title }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
              {{ subtitle }}
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="emit('close')"
          aria-label="Tutup modal tautan publik"
          title="Tutup"
          class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div v-if="metaRows.length" class="bg-slate-50 dark:bg-[#16202a] rounded-lg p-3 mb-3.5 text-xs space-y-1.5 border border-slate-200 dark:border-slate-700/80">
        <div v-for="(row, idx) in metaRows" :key="idx" class="flex justify-between items-center gap-3">
          <span class="text-slate-500 dark:text-slate-400 shrink-0">{{ row.label }}:</span>
          <span :class="row.valueClass || 'font-medium text-slate-700 dark:text-slate-200 truncate max-w-[260px]'">
            {{ row.value }}
          </span>
        </div>
      </div>

      <div class="space-y-1.5 mb-3.5">
        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
          Tautan Dokumen Publik:
        </label>
        <div class="flex items-center gap-2">
          <input
            type="text"
            readonly
            :value="url"
            class="clinical-input flex-1 font-mono select-all"
            @focus="$event.target.select()"
          />
          <button
            type="button"
            @click="copyUrl"
            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 shrink-0 cursor-pointer text-white"
            :class="copied ? 'bg-emerald-600' : 'bg-[#005851] hover:bg-[#004640]'"
          >
            <component :is="copied ? Check : Copy" class="w-3.5 h-3.5" />
            <span>{{ copied ? 'Tersalin!' : 'Salin Link' }}</span>
          </button>
        </div>
      </div>

      <!-- QR Code Scan & Print Box -->
      <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-[#16202a] p-3.5 mb-4 flex flex-col sm:flex-row items-center gap-4">
        <div class="w-32 h-32 rounded-xl bg-white p-1.5 border border-slate-200 shadow-2xs shrink-0 flex items-center justify-center">
          <img
            v-if="qrDataUrl"
            :src="qrDataUrl"
            :alt="`QR Code ${title}`"
            class="w-full h-full object-contain"
          />
          <QrCode v-else class="w-10 h-10 text-slate-300" />
        </div>
        <div class="flex-1 min-w-0 text-center sm:text-left space-y-2">
          <div>
            <div class="text-xs font-bold text-slate-900 dark:text-white flex items-center justify-center sm:justify-start gap-1.5">
              <QrCode class="w-3.5 h-3.5 text-[#00A99D]" />
              <span>QR Code Siap Scan &amp; Cetak</span>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
              Cetak poster QR Code ini agar pengguna jasa dapat langsung memindai dengan kamera ponsel untuk membuka tautan.
            </p>
          </div>
          <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
            <button
              type="button"
              @click="handlePrintQr"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs font-semibold transition cursor-pointer shadow-xs"
            >
              <Printer class="w-3.5 h-3.5" />
              <span>Cetak QR Code</span>
            </button>
            <button
              type="button"
              @click="handleDownloadQr"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition cursor-pointer"
            >
              <Download class="w-3.5 h-3.5" />
              <span>Unduh PNG</span>
            </button>
          </div>
        </div>
      </div>

      <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
        <a
          :href="url"
          target="_blank"
          class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors inline-flex items-center gap-1.5"
          :class="(ACCENT_CLASSES[accent] || ACCENT_CLASSES.emerald).openBtn"
        >
          <ExternalLink class="w-3.5 h-3.5" />
          <span>Buka Dokumen</span>
        </a>
        <button
          type="button"
          @click="emit('close')"
          class="clinical-btn-secondary py-1.5 px-3"
        >
          Tutup
        </button>
      </div>
    </div>
  </ClinicalModal>
</template>

