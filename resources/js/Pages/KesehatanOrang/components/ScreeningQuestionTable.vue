<script setup>
import { computed } from 'vue';

const props = defineProps({
  sectionCode: { type: String, required: true },
  title: { type: String, required: true },
  note: { type: String, default: '' },
  questions: { type: Array, required: true },
  modelValue: { type: Object, default: () => ({}) },
  accentClass: {
    type: String,
    default: 'bg-[#005851]/10 text-[#005851] dark:bg-[#00A99D]/20 dark:text-[#4fd1c5]',
  },
});

const emit = defineEmits(['update:modelValue']);

const yaCount = computed(() =>
  props.questions.filter((q) => props.modelValue?.[q.key]?.jawaban === 'Ya').length
);

const updateField = (qKey, field, value) => {
  const current = props.modelValue || {};
  const existing = current[qKey] && typeof current[qKey] === 'object' ? current[qKey] : {};
  emit('update:modelValue', {
    ...current,
    [qKey]: {
      ...existing,
      [field]: value,
    },
  });
};

const markAll = (answer) => {
  const next = { ...(props.modelValue || {}) };
  for (const q of props.questions) {
    const existing = next[q.key] && typeof next[q.key] === 'object' ? next[q.key] : {};
    next[q.key] = {
      ...existing,
      jawaban: answer,
    };
  }
  emit('update:modelValue', next);
};
</script>

<template>
  <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900/60 overflow-hidden">
    <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
      <div class="flex flex-wrap items-center gap-2">
        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold" :class="accentClass">
          {{ sectionCode }}.
        </span>
        <span class="font-bold text-xs text-slate-800 dark:text-slate-100">{{ title }}</span>
        <span v-if="note" class="text-[11px] text-slate-500 dark:text-slate-400 italic">
          ({{ note }})
        </span>
      </div>

      <div class="flex items-center gap-2 text-[11px]">
        <span
          class="px-2 py-0.5 rounded-full font-semibold"
          :class="
            yaCount > 0
              ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
              : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'
          "
        >
          {{ yaCount }} Ya / {{ questions.length }} Item
        </span>
        <button
          type="button"
          @click="markAll('Tidak')"
          class="px-2 py-0.5 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 font-semibold cursor-pointer"
          title="Set seluruh baris pada bagian ini ke Tidak"
        >
          Semua Tidak
        </button>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-xs border-collapse">
        <thead>
          <tr class="bg-slate-100/70 dark:bg-slate-800/40 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
            <th class="px-3 py-2 text-center w-10 font-bold">No</th>
            <th class="px-3 py-2 text-left font-bold">Pertanyaan</th>
            <th class="px-3 py-2 text-center w-16 font-bold">Ya</th>
            <th class="px-3 py-2 text-center w-16 font-bold">Tidak</th>
            <th class="px-3 py-2 text-left w-56 font-bold">Keterangan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          <tr
            v-for="q in questions"
            :key="q.key"
            class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
          >
            <td class="px-3 py-2 text-center font-semibold text-slate-500">{{ q.no }}.</td>
            <td class="px-3 py-2 text-slate-700 dark:text-slate-200">
              <div>{{ q.text }}</div>
              <!-- PTM Q1 Smoking Details -->
              <div
                v-if="q.has_smoking_detail && modelValue?.[q.key]?.jawaban === 'Ya'"
                class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2 p-2 rounded-lg bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/50"
              >
                <select
                  :value="modelValue?.[q.key]?.jenis_rokok || ''"
                  @change="updateField(q.key, 'jenis_rokok', $event.target.value)"
                  class="px-2 py-1 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-[11px]"
                >
                  <option value="">Jenis Rokok...</option>
                  <option value="Konvensional">Konvensional</option>
                  <option value="Elektrik">Elektrik</option>
                  <option value="Keduanya">Konvensional &amp; Elektrik</option>
                </select>
                <input
                  :value="modelValue?.[q.key]?.jangka_waktu || ''"
                  @input="updateField(q.key, 'jangka_waktu', $event.target.value)"
                  type="text"
                  placeholder="Jangka waktu (cth: 5 thn)"
                  class="px-2 py-1 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-[11px]"
                />
                <input
                  :value="modelValue?.[q.key]?.jumlah_per_hari || ''"
                  @input="updateField(q.key, 'jumlah_per_hari', $event.target.value)"
                  type="text"
                  placeholder="Jumlah/hari (btng)"
                  class="px-2 py-1 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-[11px]"
                />
              </div>
            </td>
            <td class="px-3 py-2 text-center">
              <input
                type="radio"
                :name="`${sectionCode}-${q.key}`"
                value="Ya"
                :checked="modelValue?.[q.key]?.jawaban === 'Ya'"
                @change="updateField(q.key, 'jawaban', 'Ya')"
                class="w-4 h-4 text-[#005851] cursor-pointer"
                :aria-label="`Ya untuk pertanyaan ${q.no}`"
              />
            </td>
            <td class="px-3 py-2 text-center">
              <input
                type="radio"
                :name="`${sectionCode}-${q.key}`"
                value="Tidak"
                :checked="modelValue?.[q.key]?.jawaban === 'Tidak'"
                @change="updateField(q.key, 'jawaban', 'Tidak')"
                class="w-4 h-4 text-slate-600 cursor-pointer"
                :aria-label="`Tidak untuk pertanyaan ${q.no}`"
              />
            </td>
            <td class="px-3 py-2">
              <input
                :value="modelValue?.[q.key]?.ket || ''"
                @input="updateField(q.key, 'ket', $event.target.value)"
                type="text"
                :placeholder="q.ket_placeholder || 'Catatan (opsional)'"
                class="w-full px-2 py-1 rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-[11px]"
              />
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
