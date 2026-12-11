<script setup>
import { Camera, X } from 'lucide-vue-next';

defineProps({
  criterionNo: { type: Number, required: true },
  labelPrefix: { type: String, default: 'kriteria' },
  existingPhotos: { type: Array, default: () => [] },
  newPreviews: { type: Array, default: () => [] },
});

const emit = defineEmits(['select', 'remove-existing', 'remove-new']);

const onChange = (event) => {
  const files = Array.from(event.target?.files || []);
  if (files.length > 0) {
    emit('select', files);
  }
  if (event.target) {
    event.target.value = '';
  }
};
</script>

<template>
  <div class="space-y-1.5">
    <div class="flex flex-wrap items-center gap-2">
      <label
        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-[#0D1419] hover:border-[#00A99D] text-[11px] font-semibold text-slate-700 dark:text-slate-200 cursor-pointer transition"
      >
        <Camera class="w-3.5 h-3.5 text-[#00A99D] shrink-0" />
        <span>Upload Foto</span>
        <input
          type="file"
          multiple
          accept="image/jpeg,image/png,image/jpg,image/webp"
          class="hidden"
          :aria-label="`Upload foto ${labelPrefix} ${criterionNo}`"
          @change="onChange"
        />
      </label>

      <span
        v-if="existingPhotos.length + newPreviews.length > 0"
        class="text-[10.5px] font-medium text-[#005851] dark:text-[#4fd1c5]"
      >
        {{ existingPhotos.length + newPreviews.length }} foto terlampir
      </span>
    </div>

    <div
      v-if="existingPhotos.length > 0 || newPreviews.length > 0"
      class="flex flex-wrap gap-1.5"
    >
      <div
        v-for="(photo, idx) in existingPhotos"
        :key="`k-${criterionNo}-exist-${idx}`"
        class="relative w-14 h-12 rounded-md overflow-hidden border border-slate-300 dark:border-slate-600 shrink-0"
      >
        <img
          :src="photo.url"
          :alt="photo.original_name || `Foto ${labelPrefix} ${criterionNo}`"
          class="w-full h-full object-cover"
        />
        <button
          type="button"
          aria-label="Hapus foto tersimpan"
          title="Hapus foto"
          class="absolute top-0.5 right-0.5 p-0.5 rounded-full bg-rose-600 text-white cursor-pointer"
          @click="emit('remove-existing', idx)"
        >
          <X class="w-2.5 h-2.5" />
        </button>
      </div>

      <div
        v-for="(src, idx) in newPreviews"
        :key="`k-${criterionNo}-new-${idx}`"
        class="relative w-14 h-12 rounded-md overflow-hidden border border-[#00A99D] shrink-0"
      >
        <img
          :src="src"
          :alt="`Preview foto ${labelPrefix} ${criterionNo}`"
          class="w-full h-full object-cover"
        />
        <button
          type="button"
          aria-label="Batalkan foto terpilih"
          title="Hapus foto"
          class="absolute top-0.5 right-0.5 p-0.5 rounded-full bg-rose-600 text-white cursor-pointer"
          @click="emit('remove-new', idx)"
        >
          <X class="w-2.5 h-2.5" />
        </button>
      </div>
    </div>
  </div>
</template>
