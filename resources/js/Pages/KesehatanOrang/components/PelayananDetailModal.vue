<script setup>
import { computed } from 'vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import { ExternalLink, FileText, HeartPulse, MapPin, X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  config: { type: Object, required: true },
  riskFactorDefinitions: { type: Object, required: true },
});

const emit = defineEmits(['close']);

const activeRisks = computed(() => {
  if (!props.record?.faktor_resiko) return [];
  return Object.entries(props.record.faktor_resiko)
    .filter(([, flagged]) => Boolean(flagged))
    .map(([key]) => props.riskFactorDefinitions[key] || key);
});

const activeControls = computed(() => {
  if (!props.record) return [];
  const items = [];
  const map = [
    ['edukasi', 'Edukasi / Penyuluhan'],
    ['vaksin_yf', 'Vaksin Yellow Fever (YF)'],
    ['vaksin_mm', 'Vaksin Meningitis (MM)'],
    ['sks', 'SKS'],
    ['sklt', 'SKLT'],
    ['sktlt', 'SKTLT / Tolak Berangkat'],
    ['siaos', 'SIAOS'],
    ['ambulans', 'Ambulans'],
  ];
  for (const [k, label] of map) {
    if (props.record[k]) items.push(label);
  }
  if (props.record.jenis_vaksin) {
    items.push(`Jenis Vaksin: ${props.record.jenis_vaksin}`);
  }
  return items;
});

const sinkarkesDocumentUrl = computed(
  () => props.record?.sinkarkes_dokumen?.url || props.record?.sinkarkes_url || ''
);

const mapsUrl = computed(() => {
  if (props.record?.latitude == null || props.record?.longitude == null) return '';
  return `https://www.google.com/maps?q=${props.record.latitude},${props.record.longitude}`;
});
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="record ? `Detail ${record.registration_no}` : 'Detail Pelayanan'"
    maxWidth="max-w-3xl"
    @close="emit('close')"
  >
    <div v-if="record" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden text-xs">
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
            <HeartPulse class="w-5 h-5 text-[#99CC33]" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold truncate">{{ record.nama }}</h2>
            <p class="text-[11px] text-teal-100/85 font-mono">
              {{ record.registration_no }} &bull; {{ record.wilker }} &bull; {{ record.tanggal }}
            </p>
          </div>
        </div>
        <button
          type="button"
          @click="emit('close')"
          class="p-1.5 rounded-lg hover:bg-white/15 text-teal-100 hover:text-white cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-slate-50 dark:bg-slate-800/40 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700">
          <div v-if="record.nama_kapal">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Nama Kapal</span>
            <p class="font-bold text-slate-900 dark:text-slate-100 mt-0.5">{{ record.nama_kapal }}</p>
          </div>
          <div>
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Tgl Lahir / Usia / Kelamin</span>
            <p class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">
              {{ record.tanggal_lahir ? `${record.tanggal_lahir} • ` : '' }}{{ record.usia || '-' }} &bull; {{ record.jenis_kelamin || '-' }}
            </p>
          </div>
          <div v-if="record.jenis_pasien">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Jenis Pasien</span>
            <p class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{{ record.jenis_pasien }}</p>
          </div>
          <div v-if="record.penumpang_rute">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Rute (IATA)</span>
            <p class="font-mono font-bold text-[#005851] dark:text-[#4fd1c5] mt-0.5">{{ record.penumpang_rute }}</p>
          </div>
          <div v-if="record.maskapai">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Maskapai</span>
            <p class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{{ record.maskapai }}</p>
          </div>
          <div class="col-span-2 sm:col-span-3">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Alamat</span>
            <p class="text-slate-800 dark:text-slate-200 mt-0.5">{{ record.alamat || '-' }}</p>
          </div>
        </div>

        <div class="grid grid-cols-5 gap-2 text-center">
          <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700">
            <div class="text-[10px] text-slate-500 font-semibold">TD</div>
            <div class="font-bold text-slate-900 dark:text-white mt-0.5">{{ record.td || '-' }}</div>
          </div>
          <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700">
            <div class="text-[10px] text-slate-500 font-semibold">Nadi</div>
            <div class="font-bold text-slate-900 dark:text-white mt-0.5">{{ record.nadi || '-' }}</div>
          </div>
          <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700">
            <div class="text-[10px] text-slate-500 font-semibold">RR</div>
            <div class="font-bold text-slate-900 dark:text-white mt-0.5">{{ record.rr || '-' }}</div>
          </div>
          <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700">
            <div class="text-[10px] text-slate-500 font-semibold">SpO2</div>
            <div class="font-bold text-slate-900 dark:text-white mt-0.5">{{ record.spo2 || '-' }}</div>
          </div>
          <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-700">
            <div class="text-[10px] text-slate-500 font-semibold">Suhu</div>
            <div class="font-bold text-slate-900 dark:text-white mt-0.5">{{ record.suhu || '-' }}</div>
          </div>
        </div>

        <div v-if="(record.pemeriksaan_fisik || []).length > 0" class="p-3.5 rounded-xl border border-sky-200 dark:border-sky-800/60 bg-sky-50/50 dark:bg-sky-950/20">
          <div class="text-[10px] font-bold uppercase text-sky-800 dark:text-sky-300 mb-2">
            Temuan Pemeriksaan Fisik
          </div>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="item in record.pemeriksaan_fisik"
              :key="item"
              class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-900/50 dark:text-sky-200"
            >
              {{ item }}
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Keluhan</span>
            <p class="mt-1 text-slate-800 dark:text-slate-100 whitespace-pre-line">{{ record.keluhan || '-' }}</p>
          </div>
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">Diagnosis</span>
            <p class="mt-1 text-slate-800 dark:text-slate-100 whitespace-pre-line">{{ record.diagnosis || '-' }}</p>
          </div>
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700">
            <span class="text-[10px] text-slate-500 uppercase font-semibold">ICD-10</span>
            <p class="mt-1 font-mono font-bold text-slate-800 dark:text-slate-100">{{ record.icd_10 || '-' }}</p>
          </div>
        </div>

        <div v-if="activeRisks.length > 0" class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/60 dark:bg-amber-950/20">
          <div class="text-[10px] font-bold uppercase text-amber-800 dark:text-amber-300 mb-2">
            Faktor Resiko Ditemukan
          </div>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="label in activeRisks"
              :key="label"
              class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-900/60 dark:text-amber-200"
            >
              {{ label }}
            </span>
          </div>
        </div>

        <div class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/15 space-y-2">
          <div class="text-[10px] font-bold uppercase text-emerald-800 dark:text-emerald-300">
            Pengendalian Faktor Resiko &amp; Tindak Lanjut
          </div>
          <p v-if="record.terapi"><strong class="text-slate-700 dark:text-slate-200">Terapi:</strong> {{ record.terapi }}</p>
          <p v-if="record.rujuk"><strong class="text-slate-700 dark:text-slate-200">Rujuk:</strong> {{ record.rujuk }}</p>
          <div v-if="activeControls.length > 0" class="flex flex-wrap gap-1.5 pt-1">
            <span
              v-for="ctrl in activeControls"
              :key="ctrl"
              class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-900/60 dark:text-emerald-200"
            >
              {{ ctrl }}
            </span>
          </div>
          <p v-if="record.keterangan" class="text-slate-600 dark:text-slate-300 pt-1">
            <strong>Keterangan:</strong> {{ record.keterangan }}
          </p>
        </div>

        <!-- Geotagging & Foto Lapangan -->
        <div
          v-if="(record.latitude != null && record.longitude != null) || record.lokasi_geotag || (record.foto_dokumentasi || []).length > 0"
          class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-2.5"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-[10px] font-bold uppercase text-slate-700 dark:text-slate-200">
              <MapPin class="w-3.5 h-3.5 text-emerald-600" />
              <span>Geotagging &amp; Dokumentasi Foto Lapangan</span>
            </div>
            <a
              v-if="mapsUrl"
              :href="mapsUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#005851] dark:text-[#4fd1c5] hover:underline"
            >
              <span>{{ record.latitude }}, {{ record.longitude }}</span>
              <ExternalLink class="w-3 h-3" />
            </a>
          </div>
          <p v-if="record.lokasi_geotag" class="text-[11px] text-slate-600 dark:text-slate-300">
            Lokasi: <strong>{{ record.lokasi_geotag }}</strong>
          </p>
          <div v-if="(record.foto_dokumentasi || []).length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
            <a
              v-for="(photo, pIdx) in record.foto_dokumentasi"
              :key="pIdx"
              :href="photo.url"
              target="_blank"
              rel="noopener noreferrer"
              class="block rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
            >
              <img :src="photo.url" :alt="photo.original_name || 'Foto Lapangan'" class="w-full h-24 object-cover" />
            </a>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200 dark:border-slate-700">
          <div class="text-slate-600 dark:text-slate-300">
            <span>Dokter: <strong>{{ record.dokter || '-' }}</strong></span>
            <span class="mx-2">&bull;</span>
            <span>Perawat: <strong>{{ record.perawat || '-' }}</strong></span>
          </div>
          <a
            v-if="sinkarkesDocumentUrl"
            :href="sinkarkesDocumentUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200 font-semibold"
          >
            <FileText class="w-3.5 h-3.5" />
            <span>{{ record.sinkarkes_dokumen?.original_name ? `Dokumen SINKARKES (${record.sinkarkes_dokumen.original_name})` : 'Buka Dokumen SINKARKES' }}</span>
            <ExternalLink class="w-3 h-3" />
          </a>
        </div>
      </div>
    </div>
  </ClinicalModal>
</template>
