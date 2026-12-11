<script setup>
import ClinicalModal from '../../../../Components/ClinicalModal.vue';
import BerhiasFormBody from './BerhiasFormBody.vue';
import { ClipboardCheck, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  editingItem: { type: Object, default: null },
  areaOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'saved']);

const handleSaved = () => {
  emit('saved');
  emit('close');
};
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="editingItem ? `Edit Pemeriksaan BERHIAS (${editingItem.registration_no})` : 'Formulir Pemeriksaan Kebersihan & Kerapian Kantor BERHIAS'"
    description="Instrumen pemeriksaan, penilaian 10 kriteria, dokumentasi foto, pengesahan digital, dan pemantauan tindak lanjut."
    max-width="max-w-5xl"
    content-class="z-50"
    :close-on-outside="false"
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
              {{ editingItem ? `Edit Pemeriksaan BERHIAS (${editingItem.registration_no})` : 'Formulir Pemeriksaan Kebersihan & Kerapian Kantor BERHIAS' }}
            </h2>
            <p class="text-[11px] text-emerald-100/90 truncate">
              Instrumen pemeriksaan 10 kriteria, penilaian otomatis (target minimal 90%), dokumentasi &amp; tindak lanjut
            </p>
          </div>
        </div>
        <button
          type="button"
          aria-label="Tutup formulir pemeriksaan BERHIAS"
          title="Tutup"
          class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors shrink-0 cursor-pointer"
          @click="emit('close')"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <BerhiasFormBody
        :active="open"
        :editing-item="editingItem"
        :area-options="areaOptions"
        @cancel="emit('close')"
        @saved="handleSaved"
      />
    </div>
  </ClinicalModal>
</template>
