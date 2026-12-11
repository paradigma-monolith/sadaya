<script setup>
import { Head } from '@inertiajs/vue3';
import BerhiasFormBody from './components/BerhiasFormBody.vue';
import { Award, ClipboardCheck, ShieldCheck } from 'lucide-vue-next';

defineProps({
  target_percent: {
    type: Number,
    default: 90,
  },
  area_options: {
    type: Array,
    default: () => [],
  },
});

const handleKopError = (event) => {
  if (event?.target && !event.target.dataset.fallbackApplied) {
    event.target.dataset.fallbackApplied = '1';
    event.target.src = '/images/Kop_BKK_bandung.png';
  }
};
</script>

<template>
  <Head title="Form Publik Pemeriksaan BERHIAS" />

  <div class="min-h-screen bg-[#f4f7f9] dark:bg-[#0b1116] text-slate-900 dark:text-slate-100 py-3 sm:py-8 px-2.5 sm:px-6 overflow-x-hidden">
    <div class="max-w-5xl mx-auto space-y-3 sm:space-y-4">
      <div class="rounded-xl sm:rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0D1419] shadow-sm overflow-hidden">
        <div class="bg-white px-3 sm:px-6 pt-3 sm:pt-4 pb-2.5 sm:pb-3 border-b border-slate-200">
          <img
            src="/storage/images/Kop_BKK_bandung.png"
            alt="Kop Surat Balai Kekarantinaan Kesehatan Kelas I Bandung"
            class="w-full max-h-24 sm:max-h-44 object-contain mx-auto"
            @error="handleKopError"
          />
        </div>

        <div class="px-3.5 sm:px-5 py-3.5 sm:py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 border-b border-[#00A99D]/30">
          <div class="flex items-start sm:items-center gap-2.5 sm:gap-3 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 mt-0.5 sm:mt-0">
              <ClipboardCheck class="w-4 h-4 sm:w-5 sm:h-5 text-[#99DFD6]" />
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <h1 class="text-sm sm:text-base font-bold tracking-tight leading-snug">
                  Formulir Pemeriksaan Kebersihan &amp; Kerapian Kantor (BERHIAS)
                </h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/20 text-emerald-100 border border-emerald-400/35">
                  <ShieldCheck class="w-3 h-3" />
                  <span>Form Publik</span>
                </span>
              </div>
              <p class="text-[11px] text-emerald-100/90 mt-1 sm:mt-0.5 leading-snug">
                Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; 10 Kriteria Penilaian Otomatis &amp; Tindak Lanjut
              </p>
            </div>
          </div>

          <div class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full text-[10.5px] sm:text-[11px] font-mono font-semibold bg-[#002B27]/90 text-[#99DFD6] border border-[#00A99D]/40 shrink-0 self-start sm:self-center">
            <Award class="w-3.5 h-3.5 text-sky-300" />
            <span>Target Minimal {{ target_percent }}%</span>
          </div>
        </div>

        <BerhiasFormBody
          :active="true"
          :area-options="area_options"
          submit-url="/travelconsent/submit_berhias"
          submit-label="Kirim Pemeriksaan BERHIAS"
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
