<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Check, CheckCircle2, Copy, HeartPulse, Printer, QrCode } from 'lucide-vue-next';
import { printQrPoster } from '../../utils/qrPoster';

const props = defineProps({
  record: { type: Object, required: true },
  komorbidFlags: { type: Object, default: () => ({}) },
  public_form_url: { type: String, default: '/komorbid' },
  pdf_url: { type: String, required: true },
});

const copied = ref(false);

const currentUrl = computed(() =>
  typeof window !== 'undefined' ? window.location.href : `/komorbid/receipt/${props.record.registration_no}`
);

const copyLink = async () => {
  try {
    await navigator.clipboard.writeText(currentUrl.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    copied.value = false;
  }
};

const printReceiptQr = () => {
  printQrPoster({
    title: `Bukti Skrining Komorbid • ${props.record.registration_no}`,
    subtitle: 'Scan QR Code ini untuk membuka kembali bukti skrining komorbid vaksinasi peserta.',
    url: currentUrl.value,
    metaRows: [
      { label: 'Nama Peserta', value: props.record.nama },
      { label: 'Poliklinik / Wilker', value: props.record.wilker },
    ],
  });
};

const statusBadge = computed(() => {
  const s = String(props.record?.status_vaksin || '').toUpperCase();
  if (s.includes('TIDAK LAIK')) return 'bg-rose-100 text-rose-800 border-rose-300';
  if (s.includes('TUNDA')) return 'bg-amber-100 text-amber-800 border-amber-300';
  if (s.includes('LAIK')) return 'bg-emerald-100 text-emerald-800 border-emerald-300';
  return 'bg-sky-100 text-sky-800 border-sky-300';
});

const handleKopError = (event) => {
  if (event?.target && !event.target.dataset.fallbackApplied) {
    event.target.dataset.fallbackApplied = '1';
    event.target.src = '/images/Kop_BKK_bandung.png';
  }
};
</script>

<template>
  <Head :title="`Bukti Skrining Komorbid • ${record.registration_no}`" />

  <div class="min-h-screen bg-[#f4f7f9] dark:bg-[#0b1116] text-slate-900 dark:text-slate-100 py-4 sm:py-8 px-3 sm:px-6">
    <div class="max-w-4xl mx-auto space-y-4">
      <div class="bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 sm:p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <Link
            :href="public_form_url"
            class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
            title="Isi Formulir Baru"
          >
            <ArrowLeft class="w-4 h-4" />
          </Link>
          <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-[#00A99D] block">
              Bukti Skrining Komorbid Vaksinasi
            </span>
            <span class="font-mono text-sm font-bold">{{ record.registration_no }}</span>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            @click="copyLink"
          >
            <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-500" />
            <Copy v-else class="w-3.5 h-3.5" />
            <span>{{ copied ? 'Tersalin' : 'Salin Link Bukti' }}</span>
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            @click="printReceiptQr"
          >
            <QrCode class="w-3.5 h-3.5 text-[#005851]" />
            <span>Cetak QR</span>
          </button>
          <a
            :href="pdf_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs font-bold"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Cetak PDF A4</span>
          </a>
          <Link
            :href="public_form_url"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00A99D] hover:bg-[#008f84] text-white text-xs font-bold"
          >
            <span>Isi Baru</span>
          </Link>
        </div>
      </div>

      <div class="bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        <div class="bg-white px-4 pt-4 pb-3 border-b border-slate-200">
          <img
            src="/storage/images/Kop_BKK_bandung.png"
            alt="Kop Surat BKK Bandung"
            class="w-full max-h-36 object-contain mx-auto"
            @error="handleKopError"
          />
        </div>

        <div class="p-5 sm:p-6 space-y-5 text-xs">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl p-4">
            <div class="flex items-start gap-3">
              <CheckCircle2 class="w-6 h-6 text-emerald-600 shrink-0 mt-0.5" />
              <div>
                <h1 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                  Data Skrining Komorbid Berhasil Tercatat
                </h1>
                <p class="text-slate-600 dark:text-slate-300 mt-0.5">
                  Tunjukkan nomor registrasi ini kepada petugas Poliklinik BKK Kelas I Bandung saat pemeriksaan vaksinasi.
                </p>
              </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold border self-start sm:self-center shrink-0" :class="statusBadge">
              {{ record.status_vaksin || 'MENUNGGU VERIFIKASI' }}
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 bg-slate-50 dark:bg-[#111820] p-4 rounded-xl border border-slate-200 dark:border-slate-700/80">
            <div>
              <span class="text-[10px] uppercase text-slate-500 block">Nama Peserta</span>
              <strong class="text-sm text-slate-900 dark:text-white">{{ record.nama }}</strong>
            </div>
            <div>
              <span class="text-[10px] uppercase text-slate-500 block">Poliklinik / Wilker</span>
              <strong>{{ record.wilker }}</strong>
            </div>
            <div>
              <span class="text-[10px] uppercase text-slate-500 block">Tanggal Kunjungan</span>
              <strong>{{ record.tanggal }}</strong>
            </div>
            <div>
              <span class="text-[10px] uppercase text-slate-500 block">Jenis Kelamin / Umur</span>
              <strong>
                {{ record.jenis_kelamin === 'L' ? 'Laki-laki' : (record.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                <span v-if="record.umur_label"> ({{ record.umur_label }})</span>
              </strong>
            </div>
            <div>
              <span class="text-[10px] uppercase text-slate-500 block">Jenis Vaksin</span>
              <strong>{{ record.jenis_vaksin || '-' }}</strong>
            </div>
            <div>
              <span class="text-[10px] uppercase text-slate-500 block">Tujuan Negara</span>
              <strong>{{ record.tujuan_negara || '-' }}</strong>
            </div>
          </div>

          <div>
            <div class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">
              <HeartPulse class="w-4 h-4 text-rose-500" />
              <span>Hasil Skrining Komorbid</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
              <div
                v-for="(label, key) in komorbidFlags"
                :key="key"
                class="px-3 py-2 rounded-lg border flex items-center justify-between"
                :class="record[key]
                  ? 'bg-rose-50 border-rose-300 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-200'
                  : 'bg-slate-50 border-slate-200 text-slate-500 dark:bg-[#111820] dark:border-slate-700'"
              >
                <span>{{ label }}</span>
                <strong>{{ record[key] ? 'YA' : 'TIDAK' }}</strong>
              </div>
            </div>
          </div>

          <div v-if="record.riwayat_penyakit_lainnya || record.terapi_obat_dikonsumsi" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700">
              <span class="text-[10px] uppercase text-slate-500 block mb-1">Riwayat Penyakit Lainnya</span>
              <strong>{{ record.riwayat_penyakit_lainnya || '-' }}</strong>
            </div>
            <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700">
              <span class="text-[10px] uppercase text-slate-500 block mb-1">Terapi / Obat Dikonsumsi</span>
              <strong>{{ record.terapi_obat_dikonsumsi || '-' }}</strong>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
