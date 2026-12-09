<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { toast } from 'vue-sonner';
import { FileSpreadsheet, Upload, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  wilkerOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const file = ref(null);
const wilker = ref('');
const replaceExisting = ref(false);
const processing = ref(false);

const onFileChange = (e) => {
  file.value = e.target.files?.[0] || null;
};

const submitImport = () => {
  if (!file.value) {
    toast.error('Pilih file Excel (.xlsx/.xls) terlebih dahulu.');
    return;
  }

  processing.value = true;
  router.post(
    '/kesehatan-orang/komorbid/import',
    {
      file: file.value,
      wilker: wilker.value || null,
      replace_existing: replaceExisting.value,
    },
    {
      forceFormData: true,
      onSuccess: () => {
        processing.value = false;
        file.value = null;
        emit('close');
        toast.success('Import workbook Komorbid berhasil.');
      },
      onError: () => {
        processing.value = false;
        toast.error('Gagal mengimpor file Excel. Pastikan format sesuai template.');
      },
    }
  );
};
</script>

<template>
  <ClinicalModal :open="open" title="Import Excel Rekap Komorbid Vaksinasi" max-width="max-w-lg" @close="emit('close')">
    <div class="bg-white dark:bg-[#111820] rounded-2xl border border-slate-200 dark:border-slate-700/80 overflow-hidden shadow-xl">
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <FileSpreadsheet class="w-5 h-5 text-[#99DFD6]" />
          <div>
            <h3 class="text-sm font-bold">Import Excel Komorbid Vaksinasi</h3>
            <p class="text-[11px] text-emerald-100/85">Mendukung multi-sheet Induk Bandung &amp; seluruh Wilker</p>
          </div>
        </div>
        <button
          type="button"
          class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 cursor-pointer"
          aria-label="Tutup dialog import"
          @click="emit('close')"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <form class="p-5 space-y-4" @submit.prevent="submitImport">
        <div>
          <label for="komorbid-import-file" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
            File Workbook Excel (.xlsx / .xls) <span class="text-rose-500">*</span>
          </label>
          <input
            id="komorbid-import-file"
            type="file"
            accept=".xlsx,.xls"
            required
            class="w-full text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:bg-[#00A99D]/15 file:text-[#00695C] dark:file:text-[#66D1C6] file:font-semibold hover:file:bg-[#00A99D]/25 cursor-pointer"
            @change="onFileChange"
          />
        </div>

        <div>
          <label for="komorbid-import-wilker" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
            Default Wilker (jika sheet tidak bernama Wilker standar)
          </label>
          <select
            id="komorbid-import-wilker"
            v-model="wilker"
            class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100"
          >
            <option value="">Deteksi otomatis dari nama sheet Excel</option>
            <option v-for="w in wilkerOptions" :key="w.nama" :value="w.nama">{{ w.nama }}</option>
          </select>
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
          <input v-model="replaceExisting" type="checkbox" class="rounded border-slate-300 text-[#00A99D] focus:ring-[#00A99D]" />
          <span>Hapus data hasil import Excel sebelumnya sebelum impor ulang</span>
        </label>

        <div class="pt-2 flex justify-end gap-2">
          <button
            type="button"
            class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer"
            @click="emit('close')"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="processing"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#00A99D] hover:bg-[#008f84] disabled:opacity-60 text-white text-xs font-bold cursor-pointer"
          >
            <Upload class="w-3.5 h-3.5" />
            <span>{{ processing ? 'Mengimpor...' : 'Mulai Import' }}</span>
          </button>
        </div>
      </form>
    </div>
  </ClinicalModal>
</template>
