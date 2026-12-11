<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
  AlertTriangle,
  ArrowLeft,
  Check,
  CheckCircle2,
  ClipboardCheck,
  Copy,
  FilePlus2,
  Printer,
  QrCode,
} from 'lucide-vue-next';
import { printQrPoster } from '../../../utils/qrPoster';

const props = defineProps({
  inspection: {
    type: Object,
    required: true,
  },
  target_percent: {
    type: Number,
    default: 90,
  },
  public_form_url: {
    type: String,
    default: '/travelconsent/public_berhias',
  },
  pdf_url: {
    type: String,
    required: true,
  },
});

const copied = ref(false);

const currentUrl = computed(() => {
  if (typeof window !== 'undefined') {
    return window.location.href;
  }
  return `/travelconsent/receipt_berhias/${props.inspection.registration_no}`;
});

const scoreBadge = (skor) => {
  if (skor === '2') return { label: '2 - Memenuhi', cls: 'bg-emerald-100 text-emerald-800 border-emerald-300' };
  if (skor === '1') return { label: '1 - Perbaikan Ringan', cls: 'bg-amber-100 text-amber-800 border-amber-300' };
  if (skor === '0') return { label: '0 - Tidak Memenuhi', cls: 'bg-rose-100 text-rose-800 border-rose-300' };
  return { label: 'TB - Tidak Berlaku', cls: 'bg-slate-200 text-slate-700 border-slate-300' };
};

const copyReceiptLink = async () => {
  try {
    await navigator.clipboard.writeText(currentUrl.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    const input = document.getElementById('berhias-receipt-link');
    if (input) {
      input.select();
      document.execCommand('copy');
      copied.value = true;
      setTimeout(() => {
        copied.value = false;
      }, 2000);
    }
  }
};

const handleKopError = (event) => {
  if (event?.target && !event.target.dataset.fallbackApplied) {
    event.target.dataset.fallbackApplied = '1';
    event.target.src = '/images/Kop_BKK_bandung.png';
  }
};

const printReceiptQr = () => {
  printQrPoster({
    title: `Bukti Pemeriksaan BERHIAS • ${props.inspection.registration_no}`,
    subtitle: 'Scan QR Code ini untuk membuka ringkasan & PDF A4 resmi Pemeriksaan BERHIAS.',
    url: currentUrl.value,
    metaRows: [
      { label: 'Gedung / Area', value: props.inspection.gedung_area || '-' },
      { label: 'Nilai', value: `${Number(props.inspection.nilai_persen || 0).toFixed(2)}%` },
    ],
  });
};
</script>

<template>
  <Head :title="`Bukti Pemeriksaan BERHIAS • ${inspection.registration_no}`" />

  <div class="min-h-screen bg-[#f4f7f9] dark:bg-[#0b1116] text-slate-900 dark:text-slate-100 py-3 sm:py-8 px-2.5 sm:px-6 overflow-x-hidden">
    <div class="max-w-4xl mx-auto space-y-3 sm:space-y-4">
      <!-- Top Action Bar -->
      <div class="no-print bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl p-3 sm:p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <Link
            :href="public_form_url"
            class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0"
            title="Isi Formulir Baru"
          >
            <ArrowLeft class="w-4 h-4" />
          </Link>
          <div class="min-w-0">
            <span class="text-[10px] font-bold uppercase tracking-wider text-[#00A99D] block">
              Bukti Pemeriksaan Publik BERHIAS
            </span>
            <span class="font-mono text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate block">
              {{ inspection.registration_no }}
            </span>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <div class="flex items-center gap-1.5 bg-slate-50 dark:bg-[#111820] border border-slate-200 dark:border-slate-700 rounded-xl px-2.5 py-1.5 flex-1 sm:flex-initial">
            <input
              id="berhias-receipt-link"
              type="text"
              readonly
              :value="currentUrl"
              class="bg-transparent text-[11px] font-mono text-slate-700 dark:text-slate-200 w-full sm:w-52 select-all outline-none"
              @click="$event.target.select()"
            />
            <button
              type="button"
              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold shrink-0 cursor-pointer"
              @click="copyReceiptLink"
            >
              <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-400" />
              <Copy v-else class="w-3.5 h-3.5" />
              <span>{{ copied ? 'Tersalin' : 'Salin' }}</span>
            </button>
          </div>

          <button
            type="button"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold cursor-pointer"
            @click="printReceiptQr"
          >
            <QrCode class="w-3.5 h-3.5 text-[#005851]" />
            <span>Cetak QR</span>
          </button>

          <a
            :href="pdf_url"
            target="_blank"
            rel="noopener noreferrer"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#005851] hover:bg-[#004640] text-white text-xs font-semibold shadow-xs"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Unduh / Cetak PDF A4</span>
          </a>
        </div>
      </div>

      <!-- Official Summary Card -->
      <div class="bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="bg-white px-4 sm:px-6 pt-4 pb-3 border-b border-slate-200">
          <img
            src="/storage/images/Kop_BKK_bandung.png"
            alt="Kop Surat Balai Kekarantinaan Kesehatan Kelas I Bandung"
            class="w-full max-h-36 object-contain mx-auto"
            @error="handleKopError"
          />
        </div>

        <div class="p-4 sm:p-6 space-y-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
            <div class="flex items-start gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-[#005851]/10 text-[#005851] dark:text-[#4fd1c5] flex items-center justify-center shrink-0">
                <ClipboardCheck class="w-5 h-5" />
              </div>
              <div>
                <h1 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white tracking-tight">
                  Laporan Pemeriksaan Kebersihan &amp; Kerapian Kantor (BERHIAS)
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                  No. Registrasi: <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ inspection.registration_no }}</span>
                </p>
              </div>
            </div>

            <span
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border self-start sm:self-center"
              :class="inspection.target_tercapai
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-700'
                : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-700'"
            >
              <CheckCircle2 v-if="inspection.target_tercapai" class="w-4 h-4" />
              <AlertTriangle v-else class="w-4 h-4" />
              <span>Target &ge; {{ target_percent }}%: {{ inspection.target_tercapai ? 'Tercapai' : 'Belum Tercapai' }}</span>
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-3">
              <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Instansi / Unit</div>
              <div class="font-bold text-slate-900 dark:text-slate-100 mt-0.5">{{ inspection.nama_instansi }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-3">
              <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Gedung / Area</div>
              <div class="font-bold text-slate-900 dark:text-slate-100 mt-0.5">{{ inspection.gedung_area }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-3">
              <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Pemeriksa</div>
              <div class="font-bold text-slate-900 dark:text-slate-100 mt-0.5">{{ inspection.nama_pemeriksa }}</div>
              <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ inspection.jabatan_pemeriksa || '-' }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] p-3">
              <div class="text-[10px] uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400">Waktu &amp; Periode</div>
              <div class="font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                {{ inspection.tanggal_pemeriksaan }} {{ inspection.pukul_pemeriksaan || '' }}
              </div>
              <div class="text-[11px] text-slate-500 dark:text-slate-400">
                {{ inspection.periode_triwulan }} &bull; Ke-{{ inspection.pemeriksaan_ke }}
              </div>
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3">
              <div class="text-[11px] text-slate-500 dark:text-slate-400">Kriteria Berlaku</div>
              <div class="text-lg font-bold text-slate-900 dark:text-white clinical-num">{{ inspection.kriteria_berlaku }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3">
              <div class="text-[11px] text-slate-500 dark:text-slate-400">Skor Diperoleh</div>
              <div class="text-lg font-bold text-slate-900 dark:text-white clinical-num">{{ inspection.skor_diperoleh }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3">
              <div class="text-[11px] text-slate-500 dark:text-slate-400">Skor Maksimum</div>
              <div class="text-lg font-bold text-slate-900 dark:text-white clinical-num">{{ inspection.skor_maksimum }}</div>
            </div>
            <div class="rounded-xl bg-[#E6F7F5] dark:bg-[#00A99D]/15 border border-[#99DFD6] dark:border-[#00A99D]/40 p-3">
              <div class="text-[11px] text-[#005851] dark:text-[#4fd1c5] font-semibold">Nilai Akhir</div>
              <div class="text-lg font-bold text-[#004640] dark:text-white clinical-num">
                {{ Number(inspection.nilai_persen || 0).toFixed(2) }}%
              </div>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 overflow-hidden">
            <div class="md:hidden divide-y divide-slate-200 dark:divide-slate-800">
              <div
                v-for="row in inspection.checklist || []"
                :key="`m-${row.no}`"
                class="p-3.5 space-y-2"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="font-semibold text-xs text-slate-900 dark:text-slate-100">
                    {{ row.no }}. {{ row.aspek }}
                  </div>
                  <span
                    class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-semibold border shrink-0"
                    :class="scoreBadge(row.skor).cls"
                  >
                    {{ scoreBadge(row.skor).label }}
                  </span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                  {{ row.indikator }}
                </p>
                <div v-if="row.catatan" class="text-[11px] text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-[#111820] rounded-lg px-2.5 py-1.5 border border-slate-200/80 dark:border-slate-700">
                  Catatan: {{ row.catatan }}
                </div>
                <div v-if="(row.fotos || []).length > 0" class="flex flex-wrap gap-1.5 pt-0.5">
                  <a
                    v-for="(photo, pIdx) in row.fotos"
                    :key="pIdx"
                    :href="photo.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block w-16 h-12 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
                  >
                    <img :src="photo.url" :alt="photo.original_name || `Foto #${row.no}`" class="w-full h-full object-cover" />
                  </a>
                </div>
              </div>
            </div>

            <div class="hidden md:block overflow-x-auto">
              <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                <thead class="bg-slate-50 dark:bg-slate-900/70">
                  <tr>
                    <th class="px-3 py-2 text-center w-10">No</th>
                    <th class="px-3 py-2 text-left">Aspek Penilaian</th>
                    <th class="px-3 py-2 text-left w-44">Skor</th>
                    <th class="px-3 py-2 text-left">Catatan / Temuan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-for="row in inspection.checklist || []" :key="row.no">
                    <td class="px-3 py-2 text-center font-bold clinical-num">{{ row.no }}</td>
                    <td class="px-3 py-2">
                      <div class="font-semibold text-slate-900 dark:text-slate-100">{{ row.aspek }}</div>
                      <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ row.indikator }}</div>
                    </td>
                    <td class="px-3 py-2">
                      <span
                        class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                        :class="scoreBadge(row.skor).cls"
                      >
                        {{ scoreBadge(row.skor).label }}
                      </span>
                    </td>
                    <td class="px-3 py-2 text-slate-700 dark:text-slate-300 space-y-1.5">
                      <div>{{ row.catatan || '-' }}</div>
                      <div v-if="(row.fotos || []).length > 0" class="flex flex-wrap gap-1.5">
                        <a
                          v-for="(photo, pIdx) in row.fotos"
                          :key="pIdx"
                          :href="photo.url"
                          target="_blank"
                          rel="noopener noreferrer"
                          class="block w-16 h-12 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
                        >
                          <img :src="photo.url" :alt="photo.original_name || `Foto #${row.no}`" class="w-full h-full object-cover" />
                        </a>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div v-if="(inspection.follow_ups || []).length > 0" class="space-y-2">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
              Rencana Tindak Lanjut Temuan
            </h2>
            <div class="space-y-2">
              <div
                v-for="(fu, idx) in inspection.follow_ups"
                :key="idx"
                class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#111820] px-3.5 py-2.5 space-y-2 text-xs"
              >
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ fu.kriteria_area || '-' }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                      {{ fu.tindakan_perbaikan || '-' }} &bull; PIC: {{ fu.penanggung_jawab || '-' }}
                    </div>
                  </div>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200">
                    {{ fu.status }}
                  </span>
                </div>
                <div v-if="(fu.fotos || []).length > 0" class="flex flex-wrap gap-1.5">
                  <a
                    v-for="(photo, pIdx) in fu.fotos"
                    :key="pIdx"
                    :href="photo.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block w-16 h-12 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
                  >
                    <img :src="photo.url" :alt="photo.original_name || `Foto Tindak Lanjut #${idx + 1}`" class="w-full h-full object-cover" />
                  </a>
                </div>
              </div>
            </div>
          </div>

          <div v-if="(inspection.foto_dokumentasi || []).length > 0" class="space-y-2">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
              Dokumentasi Foto
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
              <a
                v-for="(photo, idx) in inspection.foto_dokumentasi"
                :key="idx"
                :href="photo.url"
                target="_blank"
                rel="noopener noreferrer"
                class="block rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
              >
                <img :src="photo.url" :alt="photo.original_name || 'Foto BERHIAS'" class="w-full h-28 object-cover" />
              </a>
            </div>
          </div>

          <div class="no-print pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <Link
              :href="public_form_url"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#111820] hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200"
            >
              <FilePlus2 class="w-3.5 h-3.5 text-[#00A99D]" />
              <span>Isi Formulir BERHIAS Baru</span>
            </Link>

            <a
              :href="pdf_url"
              target="_blank"
              rel="noopener noreferrer"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl bg-[#005851] hover:bg-[#004640] text-white text-xs font-semibold"
            >
              <Printer class="w-3.5 h-3.5" />
              <span>Unduh / Cetak PDF A4</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
