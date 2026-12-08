<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { toast } from 'vue-sonner';
import { FileSpreadsheet, Upload, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  config: { type: Object, required: true },
  wilkerOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const selectedFile = ref(null);
const defaultWilker = ref(props.wilkerOptions?.[0]?.nama || '');
const uploading = ref(false);

const onFileChange = (e) => {
  selectedFile.value = e.target.files?.[0] || null;
};

const submitImport = () => {
  if (!selectedFile.value) {
    toast.error('Silakan pilih file Excel (.xlsx/.xls) terlebih dahulu.');
    return;
  }

  uploading.value = true;
  router.post(
    `/kesehatan-orang/${props.config.slug}/import`,
    {
      file: selectedFile.value,
      default_wilker: defaultWilker.value || undefined,
    },
    {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        toast.success(`Impor data ${props.config.short_title} berhasil diproses.`);
        selectedFile.value = null;
        emit('close');
      },
      onError: () => {
        toast.error('Gagal mengimpor file Excel. Pastikan struktur header kolom sesuai format.');
      },
      onFinish: () => {
        uploading.value = false;
      },
    }
  );
};
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="`Impor Excel ${config.short_title}`"
    maxWidth="max-w-lg"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden text-xs">
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <FileSpreadsheet class="w-5 h-5 text-[#99CC33]" />
          <div>
            <h2 class="text-sm font-bold">Impor Data Excel ({{ config.short_title }})</h2>
            <p class="text-[11px] text-teal-100/85">Mendukung template PELATUK &amp; file export SADAYA (.xlsx)</p>
          </div>
        </div>
        <button type="button" @click="emit('close')" class="p-1.5 rounded-lg hover:bg-white/15 cursor-pointer">
          <X class="w-4 h-4" />
        </button>
      </div>

      <form @submit.prevent="submitImport" class="p-5 space-y-4">
        <div>
          <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
            Wilker Default (jika kolom Wilker tidak tertera di sheet)
          </label>
          <select
            v-model="defaultWilker"
            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100"
          >
            <option v-for="w in wilkerOptions" :key="w.kode" :value="w.nama">
              {{ w.nama }}
            </option>
          </select>
        </div>

        <div>
          <label class="block font-semibold text-slate-700 dark:text-slate-200 mb-1">
            Pilih File Excel (.xlsx / .xls) <span class="text-rose-500">*</span>
          </label>
          <input
            type="file"
            accept=".xlsx,.xls"
            @change="onFileChange"
            class="w-full px-3 py-2 rounded-lg border border-dashed border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800/40 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:bg-[#005851] file:text-white file:text-xs file:font-semibold"
          />
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
          <button
            type="button"
            @click="emit('close')"
            class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 font-semibold cursor-pointer"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="uploading"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#005851] hover:bg-[#004640] text-white font-semibold disabled:opacity-60 cursor-pointer"
          >
            <Upload class="w-4 h-4" />
            <span>{{ uploading ? 'Mengimpor...' : 'Mulai Impor' }}</span>
          </button>
        </div>
      </form>
    </div>
  </ClinicalModal>
</template>
