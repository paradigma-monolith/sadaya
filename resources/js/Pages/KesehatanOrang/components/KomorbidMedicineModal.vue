<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { useConfirm } from '../../../composables/useConfirm';
import { toast } from 'vue-sonner';
import {
  CheckCircle2,
  Edit3,
  Pill,
  Plus,
  RotateCcw,
  Save,
  Search,
  Trash2,
  X,
  XCircle,
} from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  medicines: { type: Array, default: () => [] },
  kategoriOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);
const { confirm: confirmDialog } = useConfirm();

const searchTerm = ref('');
const editingId = ref(null);
const processing = ref(false);
const errorMessage = ref('');

const form = reactive({
  nama: '',
  kategori: 'Antihipertensi',
  sort_order: 100,
  is_active: true,
});

const resetForm = () => {
  editingId.value = null;
  errorMessage.value = '';
  form.nama = '';
  form.kategori = props.kategoriOptions?.[0] || 'Antihipertensi';
  form.sort_order = 100;
  form.is_active = true;
};

watch(
  () => props.open,
  (val) => {
    if (val) {
      resetForm();
      searchTerm.value = '';
    }
  }
);

const filteredMedicines = computed(() => {
  const q = searchTerm.value.trim().toLowerCase();
  if (!q) return props.medicines || [];
  return (props.medicines || []).filter(
    (m) =>
      String(m.nama || '').toLowerCase().includes(q) ||
      String(m.kategori || '').toLowerCase().includes(q)
  );
});

const activeCount = computed(() => (props.medicines || []).filter((m) => m.is_active).length);

const startEdit = (item) => {
  editingId.value = item.id;
  errorMessage.value = '';
  form.nama = item.nama || '';
  form.kategori = item.kategori || '';
  form.sort_order = Number(item.sort_order ?? 100);
  form.is_active = Boolean(item.is_active);
};

const submitForm = () => {
  errorMessage.value = '';
  const cleanedName = String(form.nama || '').trim().toUpperCase();
  if (!cleanedName) {
    errorMessage.value = 'Nama obat / penatalaksanaan wajib diisi.';
    return;
  }

  processing.value = true;
  const payload = {
    nama: cleanedName,
    kategori: String(form.kategori || '').trim() || null,
    sort_order: Number(form.sort_order || 100),
    is_active: Boolean(form.is_active),
  };

  const opts = {
    preserveScroll: true,
    onSuccess: () => {
      processing.value = false;
      toast.success(editingId.value ? `Obat "${cleanedName}" diperbarui.` : `Obat "${cleanedName}" ditambahkan.`);
      resetForm();
    },
    onError: (errors) => {
      processing.value = false;
      errorMessage.value = errors?.nama || 'Gagal menyimpan data obat.';
      toast.error(errorMessage.value);
    },
  };

  if (editingId.value) {
    router.put(`/kesehatan-orang/komorbid/medicines/${editingId.value}`, payload, opts);
  } else {
    router.post('/kesehatan-orang/komorbid/medicines', payload, opts);
  }
};

const toggleActive = (item) => {
  router.put(
    `/kesehatan-orang/komorbid/medicines/${item.id}`,
    {
      nama: item.nama,
      kategori: item.kategori || null,
      sort_order: Number(item.sort_order ?? 100),
      is_active: !item.is_active,
    },
    {
      preserveScroll: true,
      onSuccess: () =>
        toast.success(`"${item.nama}" ${item.is_active ? 'dinonaktifkan' : 'diaktifkan'} pada dropdown.`),
    }
  );
};

const deleteMedicine = async (item) => {
  const ok = await confirmDialog({
    title: 'Hapus Obat dari Master?',
    message: `Obat "${item.nama}" akan dihapus dari daftar pilihan dropdown form Komorbid. Data rekap pasien yang sudah tersimpan tidak terpengaruh.`,
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal',
    variant: 'danger',
  });
  if (!ok) return;

  router.delete(`/kesehatan-orang/komorbid/medicines/${item.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`Obat "${item.nama}" dihapus.`);
      if (editingId.value === item.id) {
        resetForm();
      }
    },
  });
};
</script>

<template>
  <ClinicalModal
    :open="open"
    title="Manajemen Daftar Obat &amp; Penatalaksanaan Komorbid"
    max-width="max-w-4xl"
    overlay-class="z-[60] bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs"
    content-class="z-[60] max-h-[92vh] overflow-y-auto"
    @close="emit('close')"
  >
    <div class="bg-white dark:bg-[#111820] rounded-2xl border border-slate-200 dark:border-slate-700/80 overflow-hidden shadow-2xl">
      <!-- Header -->
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
            <Pill class="w-5 h-5 text-[#99DFD6]" />
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-bold leading-tight">
              Pengaturan &amp; Manajemen Daftar Obat Komorbid
            </h3>
            <p class="text-[11px] text-emerald-100/85">
              Kelola daftar obat yang sering digunakan pada dropdown pencarian Form Komorbid ({{ activeCount }} aktif dari {{ medicines.length }} item)
            </p>
          </div>
        </div>
        <button
          type="button"
          class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10 cursor-pointer"
          aria-label="Tutup manajemen obat"
          title="Tutup"
          @click="emit('close')"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div class="p-4 sm:p-5 space-y-4">
        <!-- Add / Edit Form -->
        <form
          class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-[#0D1419] p-3.5 space-y-3"
          @submit.prevent="submitForm"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-[#005851] dark:text-[#66D1C6]">
              {{ editingId ? 'Edit Item Obat' : 'Tambah Obat / Penatalaksanaan Baru' }}
            </span>
            <button
              v-if="editingId"
              type="button"
              class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer"
              @click="resetForm"
            >
              <RotateCcw class="w-3 h-3" />
              <span>Batal Edit</span>
            </button>
          </div>

          <div
            v-if="errorMessage"
            class="rounded-lg border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 px-3 py-2 text-xs text-rose-700 dark:text-rose-300 font-medium"
          >
            {{ errorMessage }}
          </div>

          <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
            <div class="md:col-span-5">
              <label for="med-nama" class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Nama Obat / Penatalaksanaan <span class="text-rose-500">*</span>
              </label>
              <input
                id="med-nama"
                v-model="form.nama"
                type="text"
                required
                placeholder="Contoh: AMLODIPIN 10 MG"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-xs font-semibold text-slate-800 dark:text-slate-100 uppercase outline-none focus:ring-2 focus:ring-[#00A99D]"
              />
            </div>

            <div class="md:col-span-3">
              <label for="med-kategori" class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Kategori
              </label>
              <input
                id="med-kategori"
                v-model="form.kategori"
                type="text"
                list="komorbid-med-kategori-list"
                placeholder="Antihipertensi"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-xs text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
              />
              <datalist id="komorbid-med-kategori-list">
                <option v-for="k in kategoriOptions" :key="k" :value="k" />
              </datalist>
            </div>

            <div class="md:col-span-2">
              <label for="med-sort" class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">
                Urutan
              </label>
              <input
                id="med-sort"
                v-model.number="form.sort_order"
                type="number"
                min="0"
                max="9999"
                class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#111820] text-xs text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
              />
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
              <button
                type="submit"
                :disabled="processing"
                class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#00A99D] hover:bg-[#008f84] disabled:opacity-60 text-white text-xs font-bold cursor-pointer"
              >
                <Save v-if="editingId" class="w-3.5 h-3.5" />
                <Plus v-else class="w-3.5 h-3.5" />
                <span>{{ editingId ? 'Update' : 'Tambah' }}</span>
              </button>
            </div>
          </div>
        </form>

        <!-- Search Filter -->
        <div class="relative">
          <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            v-model="searchTerm"
            type="text"
            placeholder="Cari obat atau kategori di daftar master..."
            class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0D1419] text-xs text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-[#00A99D]"
          />
        </div>

        <!-- Medicine Table -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 overflow-hidden max-h-[42vh] overflow-y-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead class="sticky top-0 bg-slate-50 dark:bg-[#0D1419] border-b border-slate-200 dark:border-slate-700/80 text-[10px] uppercase tracking-wider text-slate-500">
              <tr>
                <th class="py-2.5 px-3 font-bold w-14">Urut</th>
                <th class="py-2.5 px-3 font-bold">Nama Obat / Penatalaksanaan</th>
                <th class="py-2.5 px-3 font-bold">Kategori</th>
                <th class="py-2.5 px-3 font-bold text-center">Status Dropdown</th>
                <th class="py-2.5 px-3 font-bold text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="filteredMedicines.length === 0">
                <td colspan="5" class="py-8 text-center text-slate-500">
                  Tidak ada obat yang cocok dengan pencarian.
                </td>
              </tr>
              <tr
                v-for="item in filteredMedicines"
                :key="item.id"
                class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition-colors"
              >
                <td class="py-2 px-3 font-mono text-slate-500">{{ item.sort_order }}</td>
                <td class="py-2 px-3 font-bold text-slate-800 dark:text-slate-100">{{ item.nama }}</td>
                <td class="py-2 px-3 text-slate-600 dark:text-slate-300">{{ item.kategori || '-' }}</td>
                <td class="py-2 px-3 text-center">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border cursor-pointer transition-colors"
                    :class="item.is_active
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'
                      : 'bg-slate-100 text-slate-500 border-slate-300 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'"
                    :title="item.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan'"
                    @click="toggleActive(item)"
                  >
                    <CheckCircle2 v-if="item.is_active" class="w-3 h-3" />
                    <XCircle v-else class="w-3 h-3" />
                    <span>{{ item.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                  </button>
                </td>
                <td class="py-2 px-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1">
                    <button
                      type="button"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-teal-600 hover:bg-teal-50 dark:hover:bg-teal-950/50 cursor-pointer"
                      aria-label="Edit obat"
                      title="Edit"
                      @click="startEdit(item)"
                    >
                      <Edit3 class="w-3.5 h-3.5" />
                    </button>
                    <button
                      type="button"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 cursor-pointer"
                      aria-label="Hapus obat"
                      title="Hapus"
                      @click="deleteMedicine(item)"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </ClinicalModal>
</template>
