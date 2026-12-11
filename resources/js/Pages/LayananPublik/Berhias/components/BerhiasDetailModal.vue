<script setup>
import ClinicalModal from '../../../../Components/ClinicalModal.vue';
import { Printer, CheckCircle2, AlertTriangle, Calendar, MapPin, User, ClipboardCheck, ExternalLink, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  item: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const getScoreBadgeClass = (skor) => {
  const s = String(skor ?? '');
  if (s === '2') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
  if (s === '1') return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
  if (s === '0') return 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
  return 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200';
};
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="item ? `Detail Pemeriksaan BERHIAS — ${item.registration_no}` : 'Detail Pemeriksaan BERHIAS'"
    :description="item ? `${item.gedung_area} • ${item.periode_triwulan}` : ''"
    max-width="max-w-4xl"
    content-class="z-50"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-h-[92vh] overflow-hidden flex flex-col shadow-2xl">
      <div class="px-5 py-3.5 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3 shrink-0 border-b border-[#00A99D]/30">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
            <ClipboardCheck class="w-4 h-4 text-[#99DFD6]" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm font-bold tracking-tight truncate">
              {{ item ? `Detail Pemeriksaan BERHIAS — ${item.registration_no}` : 'Detail Pemeriksaan BERHIAS' }}
            </h2>
            <p class="text-[11px] text-emerald-100/90 truncate">
              {{ item ? `${item.gedung_area} • ${item.periode_triwulan}` : '' }}
            </p>
          </div>
        </div>
        <button
          type="button"
          aria-label="Tutup detail pemeriksaan BERHIAS"
          title="Tutup"
          class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors shrink-0 cursor-pointer"
          @click="emit('close')"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div v-if="item" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 bg-white dark:bg-[#0D1419]">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 bg-slate-50 dark:bg-[#111820] space-y-1">
          <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
            <MapPin class="w-3.5 h-3.5 text-[#00A99D]" />
            <span>Area &amp; Instansi</span>
          </div>
          <div class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ item.gedung_area }}</div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ item.nama_instansi }}</div>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 bg-slate-50 dark:bg-[#111820] space-y-1">
          <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
            <Calendar class="w-3.5 h-3.5 text-[#00A99D]" />
            <span>Waktu &amp; Periode</span>
          </div>
          <div class="text-xs font-bold text-slate-900 dark:text-slate-100">
            {{ item.tanggal_pemeriksaan }} {{ item.pukul_pemeriksaan ? `• ${item.pukul_pemeriksaan}` : '' }}
          </div>
          <div class="text-[11px] text-slate-500 dark:text-slate-400">
            {{ item.periode_triwulan }} (Pemeriksaan ke-{{ item.pemeriksaan_ke }})
          </div>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 bg-slate-50 dark:bg-[#111820] space-y-1">
          <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
            <User class="w-3.5 h-3.5 text-[#00A99D]" />
            <span>Pemeriksa &amp; Capaian</span>
          </div>
          <div class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ item.nama_pemeriksa }}</div>
          <div class="flex items-center gap-1.5 text-xs font-bold">
            <span class="text-[#005851] dark:text-[#4fd1c5] clinical-num">{{ Number(item.nilai_persen).toFixed(2) }}%</span>
            <span
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold"
              :class="item.target_tercapai ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'"
            >
              <CheckCircle2 v-if="item.target_tercapai" class="w-3 h-3" />
              <AlertTriangle v-else class="w-3 h-3" />
              {{ item.target_tercapai ? 'Target >= 90% Tercapai' : 'Belum Tercapai' }}
            </span>
          </div>
        </div>
      </div>

      <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-3.5 py-2 bg-slate-100 dark:bg-slate-900/80 text-xs font-bold text-slate-800 dark:text-slate-100">
          Hasil Penilaian 10 Kriteria ({{ item.skor_diperoleh }} / {{ item.skor_maksimum }} poin • {{ item.kriteria_berlaku }} kriteria berlaku)
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
            <thead class="bg-slate-50 dark:bg-slate-900/60">
              <tr>
                <th class="px-3 py-2 text-center w-10">No</th>
                <th class="px-3 py-2 text-left">Aspek Pemeriksaan</th>
                <th class="px-3 py-2 text-center w-16">Skor</th>
                <th class="px-3 py-2 text-left">Catatan / Temuan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-for="row in item.checklist || []" :key="row.no">
                <td class="px-3 py-2 text-center font-semibold clinical-num">{{ row.no }}</td>
                <td class="px-3 py-2">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">{{ row.aspek }}</div>
                  <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ row.indikator }}</div>
                </td>
                <td class="px-3 py-2 text-center">
                  <span class="px-2 py-0.5 rounded font-bold text-[11px]" :class="getScoreBadgeClass(row.skor)">
                    {{ row.skor }}
                  </span>
                </td>
                <td class="px-3 py-2 text-[11px] text-slate-600 dark:text-slate-300 space-y-1.5">
                  <div>{{ row.catatan || '-' }}</div>
                  <div v-if="(row.fotos || []).length > 0" class="flex flex-wrap gap-1.5">
                    <a
                      v-for="(photo, pIdx) in row.fotos"
                      :key="pIdx"
                      :href="photo.url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="block w-14 h-11 rounded overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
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

      <div v-if="(item.follow_ups || []).length > 0" class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 space-y-2">
        <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Rencana Tindak Lanjut Temuan</div>
        <div class="space-y-1.5">
          <div
            v-for="(fu, idx) in item.follow_ups"
            :key="idx"
            class="rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700/70 px-3 py-2 text-xs space-y-2"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <div class="font-semibold text-slate-900 dark:text-slate-100">{{ fu.kriteria_area || '-' }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                  {{ fu.tindakan_perbaikan || '-' }} • PIC: {{ fu.penanggung_jawab || '-' }}
                </div>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200">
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
                class="block w-14 h-11 rounded overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
              >
                <img :src="photo.url" :alt="photo.original_name || `Foto Tindak Lanjut #${idx + 1}`" class="w-full h-full object-cover" />
              </a>
            </div>
          </div>
        </div>
      </div>

      <div v-if="(item.foto_dokumentasi || []).length > 0" class="space-y-2">
        <div class="text-xs font-bold text-slate-800 dark:text-slate-100">Dokumentasi Foto</div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          <a
            v-for="(photo, idx) in item.foto_dokumentasi"
            :key="idx"
            :href="photo.url"
            target="_blank"
            rel="noopener noreferrer"
            class="block rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
          >
            <img :src="photo.url" :alt="photo.original_name || 'Foto BERHIAS'" class="w-full h-28 object-cover" />
          </a>
        </div>
      </div>
      </div>

      <div class="px-5 py-3 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-[#111820] flex flex-wrap items-center justify-between gap-2 shrink-0">
        <div class="flex flex-wrap items-center gap-2">
          <a
            v-if="item"
            :href="`/layanan-publik/berhias/${item.id}/pdf`"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs font-semibold"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Cetak / Unduh PDF Resmi</span>
          </a>
          <a
            v-if="item"
            :href="`/travelconsent/receipt_berhias/${item.registration_no}`"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 text-emerald-800 dark:text-emerald-200 text-xs font-semibold"
          >
            <ExternalLink class="w-3.5 h-3.5" />
            <span>Halaman Bukti Publik</span>
          </a>
        </div>
        <button
          type="button"
          class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer ml-auto"
          @click="emit('close')"
        >
          Tutup
        </button>
      </div>
    </div>
  </ClinicalModal>
</template>
