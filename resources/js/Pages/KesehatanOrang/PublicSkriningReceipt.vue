<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Check, CheckCircle2, Copy, Printer, QrCode } from 'lucide-vue-next';
import { printQrPoster } from '../../utils/qrPoster';

const props = defineProps({
  record: { type: Object, required: true },
  formSchema: { type: Object, required: true },
  public_form_url: { type: String, default: '/skrining-terintegrasi' },
  pdf_url: { type: String, required: true },
});

const copied = ref(false);

const currentUrl = computed(() =>
  typeof window !== 'undefined'
    ? window.location.href
    : `/skrining-terintegrasi/receipt/${props.record.registration_no}`
);

const copyLink = async () => {
  try {
    await navigator.clipboard.writeText(currentUrl.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    copied.value = false;
  }
};

const printReceiptQr = () => {
  printQrPoster({
    title: `Bukti Skrining Terintegrasi • ${props.record.registration_no}`,
    subtitle: 'Scan QR Code ini untuk membuka kembali bukti pemeriksaan kesehatan terintegrasi peserta.',
    url: currentUrl.value,
    metaRows: [
      { label: 'Nama Peserta', value: props.record.nama_lengkap },
      { label: 'Wilker / Tempat', value: props.record.wilker || props.record.tempat },
    ],
  });
};

const tbYaCount = computed(() =>
  (props.formSchema?.skrining_tb || []).filter((q) => props.record?.skrining_tb?.[q.key]?.jawaban === 'Ya').length
);

const hivYaCount = computed(() => {
  const utama = props.record?.skrining_hiv?.utama || props.record?.skrining_hiv || {};
  return (props.formSchema?.skrining_hiv_utama || []).filter((q) => utama?.[q.key]?.jawaban === 'Ya').length;
});

const jiwaYaCount = computed(() =>
  (props.formSchema?.skrining_jiwa || []).filter((q) => props.record?.skrining_jiwa?.[q.key]?.jawaban === 'Ya').length
);

const statusBadge = computed(() => {
  const s = String(props.record?.kesimpulan || '').toUpperCase();
  if (s === 'FIT') return 'bg-emerald-100 text-emerald-800 border-emerald-300';
  if (s === 'FIT WITH NOTE') return 'bg-amber-100 text-amber-800 border-amber-300';
  if (s === 'UNFIT') return 'bg-rose-100 text-rose-800 border-rose-300';
  return 'bg-sky-100 text-sky-800 border-sky-300';
});

const handleKopError = (event) => {
  if (event?.target && !event.target.dataset.fallbackApplied) {
    event.target.dataset.fallbackApplied = '1';
    event.target.src = '/images/Kop_BKK_bandung.png';
  }
};
</script>

<template>
  <Head :title="`Bukti Skrining Terintegrasi • ${record.registration_no}`" />

  <div class="min-h-screen bg-[#f4f7f9] dark:bg-[#0b1116] text-slate-900 dark:text-slate-100 py-4 sm:py-8 px-3 sm:px-6">
    <div class="max-w-4xl mx-auto space-y-4">
      <div class="bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 sm:p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <Link
            :href="public_form_url"
            class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
            title="Isi Formulir Baru"
          >
            <ArrowLeft class="w-4 h-4" />
          </Link>
          <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-[#00A99D] block">
              Bukti Skrining Kesehatan Terintegrasi
            </span>
            <span class="font-mono text-sm font-bold">{{ record.registration_no }}</span>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            @click="copyLink"
          >
            <Check v-if="copied" class="w-3.5 h-3.5 text-emerald-500" />
            <Copy v-else class="w-3.5 h-3.5" />
            <span>{{ copied ? 'Tersalin' : 'Salin Link Bukti' }}</span>
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            @click="printReceiptQr"
          >
            <QrCode class="w-3.5 h-3.5 text-[#005851]" />
            <span>Cetak QR</span>
          </button>
          <a
            :href="pdf_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#005851] hover:bg-[#004640] text-white text-xs font-bold"
          >
            <Printer class="w-3.5 h-3.5" />
            <span>Cetak PDF A4</span>
          </a>
          <Link
            :href="public_form_url"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#00A99D] hover:bg-[#008f84] text-white text-xs font-bold"
          >
            <span>Isi Baru</span>
          </Link>
        </div>
      </div>

      <div class="bg-white dark:bg-[#0D1419] border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        <div class="bg-white px-4 pt-4 pb-3 border-b border-slate-200">
          <img
            src="/storage/images/Kop_BKK_bandung.png"
            alt="Kop Surat BKK Bandung"
            class="w-full max-h-36 object-contain mx-auto"
            @error="handleKopError"
          />
        </div>

        <div class="p-5 sm:p-6 space-y-5 text-xs">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl p-4">
            <div class="flex items-start gap-3">
              <CheckCircle2 class="w-6 h-6 text-emerald-600 shrink-0 mt-0.5" />
              <div>
                <h1 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                  Data Skrining Terintegrasi Berhasil Tercatat
                </h1>
                <p class="text-slate-600 dark:text-slate-300 mt-0.5">
                  Tunjukkan nomor registrasi ini kepada petugas Poliklinik BKK Kelas I Bandung untuk verifikasi dan pemeriksaan lanjutan bila diperlukan.
                </p>
              </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold border self-start sm:self-center shrink-0" :class="statusBadge">
              {{ record.kesimpulan || 'MENUNGGU VERIFIKASI PETUGAS' }}
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
            <div>
              <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold block">Nama Lengkap &amp; NIK</span>
              <span class="font-bold text-sm text-slate-900 dark:text-white">{{ record.nama_lengkap }}</span>
              <div class="font-mono text-[11px] text-slate-500 mt-0.5">NIK: {{ record.no_ktp }}</div>
            </div>
            <div>
              <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold block">Wilayah Kerja / Tempat &amp; Tanggal</span>
              <span class="font-semibold text-slate-800 dark:text-slate-100">{{ record.wilker || record.tempat }}</span>
              <div class="text-[11px] text-slate-500 mt-0.5">
                {{ record.tempat }} &bull; {{ record.tanggal_periksa }}
              </div>
            </div>
            <div>
              <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold block">Usia / Jenis Kelamin / Pekerjaan</span>
              <span class="font-medium text-slate-800 dark:text-slate-100">
                {{ record.usia || '-' }} &bull; {{ record.jenis_kelamin || '-' }}
              </span>
              <div v-if="record.pekerjaan" class="text-[11px] text-slate-500 mt-0.5">{{ record.pekerjaan }}</div>
            </div>
            <div>
              <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold block">Kategori &amp; No. Telepon</span>
              <span class="font-medium text-slate-800 dark:text-slate-100">
                {{ record.is_penjamah_makanan ? 'Penjamah Makanan' : 'Peserta Umum' }}
              </span>
              <div v-if="record.no_telepon" class="text-[11px] font-mono text-slate-500 mt-0.5">{{ record.no_telepon }}</div>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
            <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold block">Ringkasan Jawaban Kuesioner</span>
            <div class="flex flex-wrap gap-2">
              <span class="px-2.5 py-1 rounded-full text-xs font-bold border bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800">
                Gejala TB: {{ tbYaCount }} Ya
              </span>
              <span class="px-2.5 py-1 rounded-full text-xs font-bold border bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800">
                Risiko HIV: {{ hivYaCount }} Ya
              </span>
              <span class="px-2.5 py-1 rounded-full text-xs font-bold border bg-violet-50 text-violet-800 border-violet-200 dark:bg-violet-950/40 dark:text-violet-300 dark:border-violet-800">
                Kesehatan Jiwa: {{ jiwaYaCount }} Ya
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
