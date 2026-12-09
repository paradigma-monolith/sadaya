<script setup>
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { Activity, Edit3, Printer, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  komorbidFlags: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['close', 'edit']);

const statusBadge = (status) => {
  const s = String(status || '').toUpperCase();
  if (s.includes('TIDAK LAIK')) return 'bg-rose-100 text-rose-700 border-rose-200';
  if (s.includes('TUNDA')) return 'bg-amber-100 text-amber-800 border-amber-200';
  if (s.includes('LAIK')) return 'bg-emerald-100 text-emerald-700 border-emerald-200';
  return 'bg-sky-100 text-sky-800 border-sky-200';
};
</script>

<template>
  <ClinicalModal
    :open="open && Boolean(record)"
    :title="`Detail Komorbid • ${record?.registration_no || ''}`"
    max-width="max-w-3xl"
    @close="emit('close')"
  >
    <div v-if="record" class="bg-white dark:bg-[#111820] rounded-2xl border border-slate-200 dark:border-slate-700/80 overflow-hidden shadow-2xl">
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
            <Activity class="w-5 h-5 text-[#99DFD6]" />
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold truncate">{{ record.nama }}</h3>
            <p class="text-[11px] font-mono text-emerald-100/85">
              {{ record.registration_no }} &bull; {{ record.wilker }}
            </p>
          </div>
        </div>
        <button
          type="button"
          class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 cursor-pointer"
          aria-label="Tutup detail komorbid"
          @click="emit('close')"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-200 dark:border-slate-700">
          <div class="space-y-0.5">
            <span class="text-slate-500">Tanggal Kunjungan:</span>
            <strong class="ml-1 text-slate-800 dark:text-slate-100">{{ record.tanggal }}</strong>
            <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
              Sumber: {{ record.source }}
            </span>
          </div>
          <span class="px-3 py-1 rounded-full text-xs font-bold border" :class="statusBadge(record.status_vaksin)">
            {{ record.status_vaksin || 'MENUNGGU VERIFIKASI' }}
          </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 dark:bg-[#0D1419] p-3.5 rounded-xl border border-slate-200 dark:border-slate-700/80">
          <div>
            <span class="text-[10px] uppercase text-slate-500 block">Jenis Kelamin</span>
            <strong class="text-slate-800 dark:text-slate-100">
              {{ record.jenis_kelamin === 'L' ? 'Laki-laki' : (record.jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
            </strong>
          </div>
          <div>
            <span class="text-[10px] uppercase text-slate-500 block">Umur</span>
            <strong class="text-slate-800 dark:text-slate-100">{{ record.umur_label || '-' }}</strong>
          </div>
          <div>
            <span class="text-[10px] uppercase text-slate-500 block">Jenis Vaksin</span>
            <strong class="text-slate-800 dark:text-slate-100">{{ record.jenis_vaksin || '-' }}</strong>
          </div>
          <div>
            <span class="text-[10px] uppercase text-slate-500 block">Tujuan Negara</span>
            <strong class="text-slate-800 dark:text-slate-100">{{ record.tujuan_negara || '-' }}</strong>
          </div>
        </div>

        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-2">
            Indikator Skrining Komorbid
          </span>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <div
              v-for="(label, key) in komorbidFlags"
              :key="key"
              class="px-2.5 py-2 rounded-lg border flex items-center justify-between"
              :class="record[key]
                ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 dark:border-rose-700 text-rose-800 dark:text-rose-200'
                : 'bg-slate-50 dark:bg-[#0D1419] border-slate-200 dark:border-slate-700 text-slate-500'"
            >
              <span class="font-medium">{{ label }}</span>
              <span class="font-bold">{{ record[key] ? 'YA' : 'TIDAK' }}</span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0D1419]">
            <span class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Riwayat Penyakit Lainnya</span>
            <p class="text-slate-800 dark:text-slate-100">{{ record.riwayat_penyakit_lainnya || '-' }}</p>
          </div>
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0D1419]">
            <span class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Terapi / Obat yang Dikonsumsi</span>
            <p class="text-slate-800 dark:text-slate-100">{{ record.terapi_obat_dikonsumsi || '-' }}</p>
          </div>
        </div>

        <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center">
          <div class="p-2 rounded-lg bg-slate-50 dark:bg-[#0D1419] border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 block">Sistol</span>
            <strong class="text-sm text-slate-800 dark:text-slate-100">{{ record.sistol ?? '-' }}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 dark:bg-[#0D1419] border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 block">Diastol</span>
            <strong class="text-sm text-slate-800 dark:text-slate-100">{{ record.diastol ?? '-' }}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 dark:bg-[#0D1419] border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 block">HR</span>
            <strong class="text-sm text-slate-800 dark:text-slate-100">{{ record.heart_rate ?? '-' }}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 dark:bg-[#0D1419] border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 block">RR</span>
            <strong class="text-sm text-slate-800 dark:text-slate-100">{{ record.rr ?? '-' }}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 dark:bg-[#0D1419] border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 block">SpO2</span>
            <strong class="text-sm text-slate-800 dark:text-slate-100">{{ record.spo2 ? `${record.spo2}%` : '-' }}</strong>
          </div>
          <div class="p-2 rounded-lg bg-slate-50 dark:bg-[#0D1419] border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 block">GDS</span>
            <strong class="text-sm text-slate-800 dark:text-slate-100">{{ record.gds || '-' }}</strong>
          </div>
        </div>

        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-[#0D1419] space-y-2">
          <div class="flex flex-wrap gap-4">
            <div><span class="text-slate-500">Edukasi:</span> <strong>{{ record.edukasi ? 'TER EDUKASI' : 'TIDAK' }}</strong></div>
            <div><span class="text-slate-500">Rujukan:</span> <strong>{{ record.rujukan ? 'DIRUJUK' : 'TIDAK DIRUJUK' }}</strong></div>
            <div><span class="text-slate-500">Dokter PJ:</span> <strong>{{ record.dokter_penanggung_jawab || '-' }}</strong></div>
          </div>
          <div><span class="text-slate-500">Pemeriksaan Lainnya:</span> <strong>{{ record.pemeriksaan_lainnya || '-' }}</strong></div>
          <div><span class="text-slate-500">Pemberian Obat / Penatalaksanaan:</span> <strong>{{ record.pemberian_obat || '-' }}</strong></div>
          <div v-if="record.keterangan_lainnya"><span class="text-slate-500">Keterangan Lainnya:</span> <strong>{{ record.keterangan_lainnya }}</strong></div>
        </div>
      </div>

      <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-[#111820] flex items-center justify-end gap-2">
        <a
          :href="`/kesehatan-orang/komorbid/${record.id}/pdf`"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800"
        >
          <Printer class="w-3.5 h-3.5" />
          <span>Cetak PDF A4</span>
        </a>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00A99D] hover:bg-[#008f84] text-white text-xs font-bold cursor-pointer"
          @click="emit('edit', record)"
        >
          <Edit3 class="w-3.5 h-3.5" />
          <span>Edit / Verifikasi</span>
        </button>
      </div>
    </div>
  </ClinicalModal>
</template>
