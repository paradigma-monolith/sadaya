<script setup>
import { nextTick, ref, watch } from 'vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import KomorbidFormBody from './KomorbidFormBody.vue';
import { Activity, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
  komorbidFlags: { type: Object, default: () => ({}) },
  statusVaksinOptions: { type: Array, default: () => [] },
  jenisVaksinSuggestions: { type: Array, default: () => [] },
  tujuanNegaraSuggestions: { type: Array, default: () => [] },
  pemberianObatSuggestions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'manage-medicines']);
const bodyRef = ref(null);

watch(
  () => props.open,
  async (val) => {
    if (val) {
      await nextTick();
      bodyRef.value?.scrollToTop?.();
    }
  }
);
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="record ? `Edit Skrining Komorbid • ${record.registration_no}` : 'Tambah Data Komorbid Vaksinasi'"
    max-width="max-w-5xl"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-[#111820] rounded-2xl border border-slate-200 dark:border-slate-700/80 overflow-hidden shadow-2xl">
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
            <Activity class="w-5 h-5 text-[#99DFD6]" />
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-bold leading-tight">
              {{ record ? `Perbarui Data Komorbid (${record.registration_no})` : 'Tambah Data Komorbid Vaksinasi' }}
            </h3>
            <p class="text-[11px] text-emerald-100/85">
              PELATUK &bull; Rekap Skrining Komorbid Calon Peserta Vaksinasi
            </p>
          </div>
        </div>
        <button
          type="button"
          class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 cursor-pointer"
          aria-label="Tutup form komorbid"
          @click="emit('close')"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <KomorbidFormBody
        ref="bodyRef"
        :record="record"
        :wilker-options="wilkerOptions"
        :dokter-options="dokterOptions"
        :komorbid-flags="komorbidFlags"
        :status-vaksin-options="statusVaksinOptions"
        :jenis-vaksin-suggestions="jenisVaksinSuggestions"
        :tujuan-negara-suggestions="tujuanNegaraSuggestions"
        :pemberian-obat-suggestions="pemberianObatSuggestions"
        :submit-label="record ? 'Simpan Perubahan' : 'Simpan Data Komorbid'"
        :show-manage-medicines="true"
        @cancel="emit('close')"
        @saved="emit('close')"
        @manage-medicines="emit('manage-medicines')"
      />
    </div>
  </ClinicalModal>
</template>
