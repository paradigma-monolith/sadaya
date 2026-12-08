<script setup>
import { computed } from 'vue';
import ClinicalModal from '../../../Components/ClinicalModal.vue';
import {
  Activity,
  ClipboardCheck,
  ExternalLink,
  FileText,
  MapPin,
  Printer,
  Stethoscope,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  record: { type: Object, default: null },
  formSchema: { type: Object, required: true },
});

const emit = defineEmits(['close']);

const pdfUrl = computed(() =>
  props.record?.id
    ? `/kesehatan-orang/skrining-terintegrasi/${props.record.id}/pdf`
    : null
);

const mapsUrl = computed(() => {
  if (props.record?.latitude == null || props.record?.longitude == null) return null;
  return `https://www.google.com/maps?q=${props.record.latitude},${props.record.longitude}`;
});

const countYa = (rows, questions) =>
  (questions || []).filter((q) => rows?.[q.key]?.jawaban === 'Ya').length;

const hivUtama = computed(
  () => props.record?.skrining_hiv?.utama || props.record?.skrining_hiv || {}
);
const hivLanjutan = computed(() => props.record?.skrining_hiv?.lanjutan || {});

const conclusionBadgeClass = computed(() => {
  switch (props.record?.kesimpulan) {
    case 'FIT':
      return 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-900/50 dark:text-emerald-200';
    case 'FIT WITH NOTE':
      return 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/50 dark:text-amber-200';
    case 'UNFIT':
      return 'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-900/50 dark:text-rose-200';
    default:
      return 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300';
  }
});
</script>

<template>
  <ClinicalModal
    :open="open"
    :title="record ? `Detail Skrining Terintegrasi — ${record.nama_lengkap}` : 'Detail Skrining Terintegrasi'"
    maxWidth="max-w-4xl"
    @close="emit('close')"
  >
    <div
      v-if="record"
      class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden"
    >
      <div class="px-5 py-4 bg-gradient-to-r from-[#004640] to-[#005851] text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
            <ClipboardCheck class="w-5 h-5 text-[#99CC33]" />
          </div>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold truncate">{{ record.nama_lengkap }}</h2>
            <p class="text-[11px] text-teal-100/85 truncate">
              {{ record.registration_no }} &bull; {{ record.tempat }} &bull; {{ record.tanggal_periksa }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <a
            v-if="pdfUrl"
            :href="pdfUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold transition"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Cetak PDF</span>
          </a>
          <button
            type="button"
            @click="emit('close')"
            aria-label="Tutup detail skrining"
            title="Tutup"
            class="p-1.5 rounded-lg hover:bg-white/15 text-teal-100 hover:text-white cursor-pointer"
          >
            <X class="w-4 h-4" />
          </button>
        </div>
      </div>

      <div class="p-5 max-h-[75vh] overflow-y-auto space-y-4 text-xs">
        <!-- I. Data Umum & Kesimpulan -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-1.5">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">I. Data Umum</div>
            <div class="grid grid-cols-2 gap-x-2 gap-y-1">
              <span class="text-slate-500">No. KTP:</span>
              <span class="font-mono font-semibold">{{ record.no_ktp || '-' }}</span>
              <span class="text-slate-500">Tgl Lahir / Usia:</span>
              <span class="font-semibold">{{ record.tanggal_lahir || '-' }} ({{ record.usia || '-' }})</span>
              <span class="text-slate-500">Jenis Kelamin:</span>
              <span>{{ record.jenis_kelamin || '-' }}</span>
              <span class="text-slate-500">Pekerjaan:</span>
              <span>{{ record.pekerjaan || '-' }}{{ record.is_penjamah_makanan ? ' (Penjamah Makanan)' : '' }}</span>
              <span class="text-slate-500">Pendidikan:</span>
              <span>{{ record.pendidikan || '-' }}</span>
              <span class="text-slate-500">Status Nikah:</span>
              <span>{{ record.status_pernikahan || '-' }}</span>
              <span class="text-slate-500">No. Telepon:</span>
              <span>{{ record.no_telepon || '-' }}</span>
              <span class="text-slate-500">Alamat:</span>
              <span>{{ record.alamat || '-' }}</span>
            </div>
          </div>

          <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Hasil &amp; Kesimpulan</span>
              <span
                class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                :class="conclusionBadgeClass"
              >
                {{ record.kesimpulan || 'BELUM DITETAPKAN' }}
              </span>
            </div>
            <div class="space-y-1">
              <div><strong>Diagnosa Medis:</strong> {{ record.diagnosa_medis || '-' }}</div>
              <div v-if="record.icd_10"><strong>ICD-10:</strong> <span class="font-mono">{{ record.icd_10 }}</span></div>
              <div>
                <strong>Rujukan:</strong> {{ record.rujukan_status || 'TIDAK' }}
                <span v-if="record.rujukan_status === 'YA' && record.rujukan_keterangan">
                  ({{ record.rujukan_keterangan }})
                </span>
              </div>
              <div v-if="(record.resep_obat || []).length > 0">
                <strong>Resep Obat:</strong>
                <ul class="list-decimal list-inside text-slate-600 dark:text-slate-300 mt-0.5">
                  <li v-for="(item, idx) in record.resep_obat" :key="idx">{{ item }}</li>
                </ul>
              </div>
            </div>
          </div>
        </div>

        <!-- II. Anamnesa -->
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/30 space-y-1">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">II. Anamnesa &amp; Riwayat</div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div><strong>Riwayat Sekarang:</strong> {{ record.riwayat_kesehatan_sekarang || '-' }}</div>
            <div><strong>Riwayat Dahulu:</strong> {{ record.riwayat_kesehatan_dahulu || '-' }}</div>
            <div><strong>Riwayat Keluarga:</strong> {{ record.riwayat_penyakit_keluarga || '-' }}</div>
            <div><strong>Obat Rutin:</strong> {{ record.obat_rutin || '-' }}</div>
          </div>
        </div>

        <!-- Ringkasan A - F -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
          <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
            <div class="text-[10px] font-bold text-slate-500 uppercase">A. Penjamah</div>
            <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
              {{ record.is_penjamah_makanan ? `${countYa(record.penjamah_makanan, formSchema.penjamah_makanan)} / 10 Ya` : 'Bukan' }}
            </div>
          </div>
          <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
            <div class="text-[10px] font-bold text-slate-500 uppercase">B. Risiko PTM</div>
            <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
              {{ countYa(record.faktor_risiko_ptm, formSchema.faktor_risiko_ptm) }} / 9 Ya
            </div>
          </div>
          <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
            <div class="text-[10px] font-bold text-slate-500 uppercase">C. Skrining TB</div>
            <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
              {{ countYa(record.skrining_tb, formSchema.skrining_tb) }} / 7 Ya
            </div>
          </div>
          <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
            <div class="text-[10px] font-bold text-slate-500 uppercase">D. HIV-AIDS</div>
            <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
              {{ countYa(hivUtama, formSchema.skrining_hiv_utama) }} / 5 Ya
            </div>
            <div
              v-if="countYa(hivUtama, formSchema.skrining_hiv_utama) >= 3"
              class="text-[10px] text-rose-600 font-semibold"
            >
              Lanjutan: {{ countYa(hivLanjutan, formSchema.skrining_hiv_lanjutan) }} / 6 Ya
            </div>
          </div>
          <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
            <div class="text-[10px] font-bold text-slate-500 uppercase">E. Jiwa Dewasa</div>
            <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
              {{ countYa(record.skrining_jiwa, formSchema.skrining_jiwa) }} / 4 Ya
            </div>
          </div>
          <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40">
            <div class="text-[10px] font-bold text-slate-500 uppercase">F. Risiko Hati</div>
            <div class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
              {{ countYa(record.faktor_resiko_hati, formSchema.faktor_resiko_hati) }} / 6 Ya
            </div>
          </div>
        </div>

        <!-- G. Pemeriksaan Fisik & Lab -->
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/30 space-y-2.5">
          <div class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-sky-600">
            <Activity class="w-3.5 h-3.5" />
            <span>G. Pemeriksaan Fisik &amp; Laboratorium Sederhana</span>
          </div>
          <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
            <div><span class="text-slate-500">TD:</span> <strong>{{ record.tekanan_darah || '-' }}</strong></div>
            <div><span class="text-slate-500">Suhu:</span> <strong>{{ record.suhu || '-' }}</strong></div>
            <div><span class="text-slate-500">TB:</span> <strong>{{ record.tinggi_badan ? `${record.tinggi_badan} cm` : '-' }}</strong></div>
            <div><span class="text-slate-500">BB:</span> <strong>{{ record.berat_badan ? `${record.berat_badan} kg` : '-' }}</strong></div>
            <div><span class="text-slate-500">LP:</span> <strong>{{ record.lingkar_perut ? `${record.lingkar_perut} cm` : '-' }}</strong></div>
            <div><span class="text-slate-500">GDS:</span> <strong>{{ record.gula_darah ? `${record.gula_darah} mg/dl` : '-' }}</strong></div>
            <div><span class="text-slate-500">As. Urat:</span> <strong>{{ record.asam_urat ? `${record.asam_urat} mg/dl` : '-' }}</strong></div>
            <div><span class="text-slate-500">Kolesterol:</span> <strong>{{ record.kolesterol ? `${record.kolesterol} mg/dl` : '-' }}</strong></div>
            <div><span class="text-slate-500">Rapid HIV:</span> <strong>{{ record.rapid_hiv || '-' }}</strong></div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div>
              <div class="font-bold text-[11px] text-slate-700 dark:text-slate-200 mb-1">10. Personal Hygiene</div>
              <div v-for="f in formSchema.personal_hygiene" :key="f.key" class="text-[11px] text-slate-600 dark:text-slate-300">
                <span class="text-slate-500">{{ f.label }}:</span> {{ record.personal_hygiene?.[f.key] || '-' }}
              </div>
            </div>
            <div>
              <div class="font-bold text-[11px] text-slate-700 dark:text-slate-200 mb-1">11. Pemeriksaan Fisik</div>
              <div v-for="f in formSchema.pemeriksaan_fisik_detail" :key="f.key" class="text-[11px] text-slate-600 dark:text-slate-300">
                <span class="text-slate-500">{{ f.label }}:</span> {{ record.pemeriksaan_fisik_detail?.[f.key] || '-' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Geotagging & Foto -->
        <div
          v-if="(record.latitude != null && record.longitude != null) || record.lokasi_geotag || (record.foto_dokumentasi || []).length > 0"
          class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-2"
        >
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-[10px] font-bold uppercase text-slate-700 dark:text-slate-200">
              <MapPin class="w-3.5 h-3.5 text-emerald-600" />
              <span>Geotagging &amp; Dokumentasi Lapangan</span>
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
          <div v-if="(record.foto_dokumentasi || []).length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <a
              v-for="(photo, pIdx) in record.foto_dokumentasi"
              :key="pIdx"
              :href="photo.url"
              target="_blank"
              rel="noopener noreferrer"
              class="block rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 hover:border-[#00A99D]"
            >
              <img :src="photo.url" :alt="photo.original_name || 'Foto'" class="w-full h-24 object-cover" />
            </a>
          </div>
        </div>

        <!-- Signatures & Doctor -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center">
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1">Yang Diperiksa</div>
            <div class="h-16 flex items-center justify-center">
              <img
                v-if="record.ttd_yang_diperiksa"
                :src="record.ttd_yang_diperiksa"
                alt="TTD Yang Diperiksa"
                class="max-h-14 object-contain"
              />
              <span v-else class="text-[11px] text-slate-400 italic">Belum ada tanda tangan</span>
            </div>
            <div class="font-semibold text-xs mt-1">( {{ record.nama_lengkap }} )</div>
          </div>

          <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center">
            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1 flex items-center justify-center gap-1">
              <Stethoscope class="w-3.5 h-3.5 text-[#005851]" />
              <span>Dokter Pemeriksa</span>
            </div>
            <div class="h-16 flex items-center justify-center">
              <img
                v-if="record.ttd_dokter"
                :src="record.ttd_dokter"
                alt="TTD Dokter"
                class="max-h-14 object-contain"
              />
              <span v-else class="text-[11px] text-slate-400 italic">Belum ada tanda tangan</span>
            </div>
            <div class="font-semibold text-xs mt-1">( {{ record.dokter_pemeriksa || '-' }} )</div>
          </div>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-slate-200 dark:border-slate-700">
          <span class="text-[11px] text-slate-500 flex items-center gap-1">
            <FileText class="w-3.5 h-3.5" />
            <span>Formulir Pemeriksaan Kesehatan Terintegrasi — BKK Kelas I Bandung</span>
          </span>
          <a
            v-if="pdfUrl"
            :href="pdfUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#005851] hover:bg-[#004640] text-white font-semibold"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Buka PDF Formulir</span>
          </a>
        </div>
      </div>
    </div>
  </ClinicalModal>
</template>
