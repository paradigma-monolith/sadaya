<script setup>
import { nextTick, ref, watch } from 'vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import SkriningFormBody from './SkriningFormBody.vue';
import { ClipboardCheck, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  formSchema: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
  dokterOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);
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
    :title="record ? `Edit Skrining Terintegrasi` : `Formulir Pemeriksaan Kesehatan Terintegrasi`"
    maxWidth="max-w-5xl"
    :closeOnOutside="false"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
            <ClipboardCheck class="w-5 h-5 text-[#99CC33]" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold truncate">
              {{ record ? `Perbarui Skrining Terintegrasi (${record.registration_no})` : 'Formulir Pemeriksaan Kesehatan Terintegrasi' }}
            </h2>
            <p class="text-[11px] text-teal-100/85 truncate">
              Balai Kekarantinaan Kesehatan Kelas I Bandung &bull; Penjamah Makanan, PTM, TB, HIV-AIDS, Jiwa &amp; Risiko Hati
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="emit('close')"
          aria-label="Tutup formulir"
          title="Tutup formulir"
          class="p-1.5 rounded-lg hover:bg-white/15 text-teal-100 hover:text-white transition cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <SkriningFormBody
        ref="bodyRef"
        :record="record"
        :form-schema="formSchema"
        :wilker-options="wilkerOptions"
        :dokter-options="dokterOptions"
        :active="open"
        :submit-label="record ? 'Simpan Perubahan' : 'Simpan Skrining'"
        @cancel="emit('close')"
        @saved="emit('close')"
      />
    </div>
  </ClinicalModal>
</template>
