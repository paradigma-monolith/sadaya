<script setup>
import { computed } from 'vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { FileOutput, FileWarning, Printer, Stethoscope, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const pdfUrl = computed(() =>
  props.record?.id ? `/kesehatan-orang/form-rujukan/${props.record.id}/pdf` : null
);
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="record ? `Detail ${record.registration_no}` : 'Detail Form Rujukan'"
    maxWidth="max-w-3xl"
    @close="emit('close')"
  >
    <div
      v-if="record"
      class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden"
    >
      <div
        class="px-5 py-4 text-white flex items-center justify-between gap-3"
        :class="
          record.jenis_formulir === 'penolakan'
            ? 'bg-gradient-to-r from-rose-700 to-rose-600'
            : 'bg-gradient-to-r from-[#004640] to-[#005851]'
        "
      >
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
            <component :is="record.jenis_formulir === 'penolakan' ? FileWarning : FileOutput" class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold truncate">
              {{
                record.jenis_formulir === 'penolakan'
                  ? 'Surat Pernyataan Menolak Rujukan'
                  : 'Surat Rujukan Pasien'
              }}
            </h2>
            <p class="text-[11px] text-white/85 truncate">
              {{ record.nomor_surat || record.registration_no }} &bull; {{ record.wilker }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <a
            v-if="pdfUrl"
            :href="pdfUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Cetak PDF</span>
          </a>
          <button
            type="button"
            @click="emit('close')"
            aria-label="Tutup detail rujukan"
            title="Tutup"
            class="p-1.5 rounded-lg hover:bg-white/15 text-white/80 hover:text-white cursor-pointer"
          >
            <X class="w-4 h-4" />
          </button>
        </div>
      </div>

      <div class="p-5 max-h-[75vh] overflow-y-auto space-y-4 text-xs">
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-1.5">
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 border-b border-slate-200 dark:border-slate-700 pb-2">
            <span>Kode Faskes: <strong class="font-mono text-slate-700 dark:text-slate-200">{{ record.kode_faskes }}</strong></span>
            <span>{{ record.tempat_surat }}, {{ record.tanggal_surat }}</span>
          </div>

          <div v-if="record.jenis_formulir === 'rujukan'" class="pt-1">
            <span class="text-slate-500">Kepada Yth TS Dokter:</span>
            <strong class="ml-1 text-slate-800 dark:text-slate-100">{{ record.faskes_tujuan || 'Rumah Sakit / Puskesmas / Klinik' }}</strong>
          </div>
          <div v-else class="pt-1">
            <span class="px-2.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[11px]">MENOLAK DIRUJUK</span>
            <span class="ml-2 text-slate-600 dark:text-slate-300">
              Selaku <strong>{{ record.hubungan_pernyataan }}</strong> &bull; Penandatangan: <strong>{{ record.nama_penandatangan || record.nama_pasien }}</strong>
            </span>
          </div>
        </div>

        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/30 grid grid-cols-1 sm:grid-cols-2 gap-2">
          <div><span class="text-slate-500">Nama Pasien:</span> <strong>{{ record.nama_pasien }}</strong></div>
          <div><span class="text-slate-500">NIK:</span> <strong class="font-mono">{{ record.nik || '-' }}</strong></div>
          <div><span class="text-slate-500">Tgl Lahir / JK:</span> <strong>{{ record.tanggal_lahir || '-' }} ({{ record.usia || '-' }}) / {{ record.jenis_kelamin || '-' }}</strong></div>
          <div><span class="text-slate-500">No. HP:</span> <strong class="font-mono">{{ record.no_hp || '-' }}</strong></div>
          <div><span class="text-slate-500">Pekerjaan:</span> {{ record.pekerjaan || '-' }}</div>
          <div><span class="text-slate-500">Alamat:</span> {{ record.alamat || '-' }}</div>
        </div>

        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/30 space-y-2">
          <div v-if="record.hasil_pemeriksaan">
            <strong>Hasil Anamnesa / Fisik / Penunjang:</strong>
            <p class="text-slate-600 dark:text-slate-300 mt-0.5">{{ record.hasil_pemeriksaan }}</p>
          </div>
          <div v-if="record.permintaan_bantuan">
            <strong>Mohon Bantuan Pemeriksaan &amp; Pengendalian:</strong>
            <p class="text-slate-600 dark:text-slate-300 mt-0.5">{{ record.permintaan_bantuan }}</p>
          </div>
          <div>
            <strong>Diagnosa Kerja:</strong>
            <span v-if="record.icd_10" class="font-mono font-bold mx-1">[{{ record.icd_10 }}]</span>
            <span>{{ record.diagnosa_kerja || '-' }}</span>
          </div>
          <div v-if="record.terapi_diberikan">
            <strong>Terapi yang Telah Diberikan:</strong>
            <p class="text-slate-600 dark:text-slate-300 mt-0.5">{{ record.terapi_diberikan }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 text-center">
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200 flex items-center justify-center gap-1 mb-1">
              <Stethoscope class="w-3.5 h-3.5 text-[#005851]" />
              <span>Dokter Pemeriksa</span>
            </div>
            <div class="h-16 flex items-center justify-center">
              <img v-if="record.ttd_dokter" :src="record.ttd_dokter" alt="TTD Dokter" class="max-h-14 object-contain" />
              <span v-else class="text-[11px] text-slate-400 italic">Tanpa tanda tangan digital</span>
            </div>
            <div class="font-bold mt-1">{{ record.dokter_pemeriksa || '-' }}</div>
            <div class="text-[10.5px] font-mono text-slate-500">NIP. {{ record.nip_dokter || '-' }}</div>
          </div>

          <div
            v-if="record.jenis_formulir === 'penolakan'"
            class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 text-center"
          >
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1">Yang Membuat Pernyataan</div>
            <div class="h-16 flex items-center justify-center">
              <img v-if="record.ttd_pembuat_pernyataan" :src="record.ttd_pembuat_pernyataan" alt="TTD Pembuat Pernyataan" class="max-h-14 object-contain" />
              <span v-else class="text-[11px] text-slate-400 italic">Tanpa tanda tangan digital</span>
            </div>
            <div class="font-bold mt-1">{{ record.nama_penandatangan || record.nama_pasien }}</div>
            <div class="text-[10.5px] text-slate-500">({{ record.hubungan_pernyataan }})</div>
          </div>
        </div>
      </div>
    </div>
  </ClinicalModal>
</template>
