<script setup>
import { Head } from '@inertiajs/vue3';
import KomorbidFormBody from './components/KomorbidFormBody.vue';
import { HeartPulse, ShieldCheck } from 'lucide-vue-next';

defineProps({
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  komorbidFlags: { type: Object, default: () => ({}) },
  statusVaksinOptions: { type: Array, default: () => [] },
  jenisVaksinSuggestions: { type: Array, default: () => [] },
  tujuanNegaraSuggestions: { type: Array, default: () => [] },
  pemberianObatSuggestions: { type: Array, default: () => [] },
  initialWilker: { type: String, default: '' },
  submitUrl: { type: String, default: '/komorbid/submit' },
});

const handleKopError = (event) => {
  if (event?.target && !event.target.dataset.fallbackApplied) {
    event.target.dataset.fallbackApplied = '1';
    event.target.src = '/images/Kop_BKK_bandung.png';
  }
};
</script>

<template>
  <Head title="Form Publik Skrining Komorbid Vaksinasi" />

  <div class="min-h-screen bg-[#f4f7f9] dark:bg-[#0b1116] text-slate-900 dark:text-slate-100 py-3 sm:py-8 px-2.5 sm:px-6 overflow-x-hidden">
    <div class="max-w-5xl mx-auto space-y-3 sm:space-y-4">
      <div class="rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0D1419] shadow-sm overflow-hidden">
        <div class="bg-white px-3 sm:px-6 pt-3 sm:pt-4 pb-2.5 sm:pb-3 border-b border-slate-200">
          <img
            src="/storage/images/Kop_BKK_bandung.png"
            alt="Kop Surat Balai Kekarantinaan Kesehatan Kelas I Bandung"
            class="w-full max-h-24 sm:max-h-40 object-contain mx-auto"
            @error="handleKopError"
          />
        </div>

        <div class="px-3.5 sm:px-5 py-3.5 sm:py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b border-[#00A99D]/30">
          <div class="flex items-start sm:items-center gap-2.5 sm:gap-3 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
              <HeartPulse class="w-5 h-5 text-[#99DFD6]" />
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-sm sm:text-base font-bold tracking-tight leading-snug">
                  Formulir Skrining Komorbid Vaksinasi (PELATUK)
                </h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/20 text-emerald-100 border border-emerald-400/35">
                  <ShieldCheck class="w-3 h-3" />
                  <span>Link Publik</span>
                </span>
              </div>
              <p class="text-[11px] text-emerald-100/90 mt-0.5 leading-snug">
                Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Poliklinik Induk &amp; Seluruh Wilayah Kerja
              </p>
            </div>
          </div>
        </div>

        <KomorbidFormBody
          :wilker-options="wilkerOptions"
          :dokter-options="dokterOptions"
          :komorbid-flags="komorbidFlags"
          :status-vaksin-options="statusVaksinOptions"
          :jenis-vaksin-suggestions="jenisVaksinSuggestions"
          :tujuan-negara-suggestions="tujuanNegaraSuggestions"
          :pemberian-obat-suggestions="pemberianObatSuggestions"
          :initial-wilker="initialWilker"
          :is-public="true"
          :submit-url="submitUrl"
          submit-label="Kirim Data Skrining Komorbid"
          :show-cancel="false"
          :scrollable="false"
        />
      </div>

      <p class="text-center text-xs text-slate-500 dark:text-slate-400 pb-2">
        Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Sistem Informasi SADAYA
      </p>
    </div>
  </div>
</template>
