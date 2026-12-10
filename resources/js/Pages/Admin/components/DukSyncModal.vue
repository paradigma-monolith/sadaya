<script setup>
import { useForm } from '@inertiajs/vue3';
import { RefreshCw, Upload, ShieldCheck, X } from 'lucide-vue-next';

const props = defineProps({
  show: Boolean,
});

const emit = defineEmits(['close']);

const form = useForm({
  overwrite_existing_roles: true,
  prune_non_duk: true,
  duk_file: null,
});

const handleFileChange = (e) => {
  form.duk_file = e.target.files?.[0] || null;
};

const submit = () => {
  form.post('/manajemen-user/sync-duk', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
      emit('close');
    },
  });
};
</script>

<template>
  <Teleport to="body">
    <div v-if="show" @click.self="emit('close')" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 bg-[#004640] text-white flex items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-[#002B27] border border-[#00A99D]/50 text-[#99CC33] flex items-center justify-center shrink-0">
              <RefreshCw class="w-4 h-4" />
            </div>
            <div>
              <h2 class="text-sm font-bold">Sinkronisasi Pegawai DUK &amp; Tim Kerja</h2>
              <p class="text-[11px] text-emerald-100/80">Impor atau perbarui akun &amp; penugasan Tim Kerja dari DUK</p>
            </div>
          </div>
          <button type="button" @click="emit('close')" aria-label="Tutup" class="p-1.5 rounded-lg hover:bg-white/10 text-white/80 hover:text-white cursor-pointer">
            <X class="w-4 h-4" />
          </button>
        </div>

        <form @submit.prevent="submit" class="p-5 space-y-4">
          <div class="p-3 rounded-lg bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-900 dark:text-emerald-200 space-y-1">
            <div class="font-bold flex items-center gap-1.5">
              <ShieldCheck class="w-4 h-4 text-[#005851] dark:text-teal-400" />
              Sumber Data Master DUK Desember 2026 (96 Pegawai)
            </div>
            <p class="text-[11px] leading-relaxed">
              Secara default, sinkronisasi akan memetakan 96 pegawai BKK Kelas I Bandung ke role masing-masing <strong>Tim Kerja</strong> dan memastikan <strong>Mohamad Dahlan Fazhry (199404082022031001)</strong> memiliki akses penuh sebagai <strong>Super Admin</strong>.
            </p>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
              Unggah File Excel DUK Terbaru (Opsional)
            </label>
            <label class="flex items-center justify-center gap-2 px-4 py-3 rounded-lg border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-[#00A99D] bg-slate-50/70 dark:bg-slate-800/40 text-xs text-slate-600 dark:text-slate-300 cursor-pointer transition-colors">
              <Upload class="w-4 h-4 text-[#005851]" />
              <span>{{ form.duk_file ? form.duk_file.name : 'Kosongkan untuk memakai DUK Desember 2026 bawaan, atau pilih .xlsx' }}</span>
              <input type="file" accept=".xlsx,.xls" @change="handleFileChange" class="hidden" />
            </label>
            <p v-if="form.errors.duk_file" class="text-[11px] text-rose-600 mt-1">{{ form.errors.duk_file }}</p>
          </div>

          <label class="flex items-start gap-2.5 p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs cursor-pointer">
            <input v-model="form.overwrite_existing_roles" type="checkbox" class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]" />
            <div>
              <div class="font-bold text-slate-800 dark:text-slate-100">Timpa role existing menjadi role Tim Kerja DUK</div>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Selaraskan seluruh akun non-Super Admin ke role Tim Kerja sesuai kolom Tim Kerja pada DUK.
              </p>
            </div>
          </label>

          <label class="flex items-start gap-2.5 p-3 rounded-lg bg-rose-50/60 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/50 text-xs cursor-pointer">
            <input v-model="form.prune_non_duk" type="checkbox" class="mt-0.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500" />
            <div>
              <div class="font-bold text-slate-800 dark:text-slate-100">Hanya simpan user yang masuk DUK (hapus akun non-DUK)</div>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Hapus akun lama/pensiun/generik di luar daftar DUK agar daftar pengguna hanya berisi 96 pegawai aktif DUK.
              </p>
            </div>
          </label>

          <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
            <button type="button" @click="emit('close')" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 cursor-pointer">
              Batal
            </button>
            <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#005851] hover:bg-[#00443e] text-white text-xs font-bold disabled:opacity-50 cursor-pointer">
              <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': form.processing }" />
              {{ form.processing ? 'Menyinkronkan...' : 'Jalankan Sinkronisasi DUK' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
