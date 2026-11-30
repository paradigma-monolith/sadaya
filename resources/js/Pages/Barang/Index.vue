<script setup>
import { Head } from '@inertiajs/vue3';
import HybridNavbar from '../../Components/HybridNavbar.vue';
import JenazahTab from '../TravelConsent/tabs/JenazahTab.vue';
import { Package } from 'lucide-vue-next';

defineProps({
  jenazah: {
    type: Object,
    required: true,
  },
});
</script>

<template>
  <Head title="BARANG (TANGKAP) • Izin Angkut Jenazah • BKK Bandung" />

  <HybridNavbar mode="inertia" currentRoute="barang">
    <main class="clinical-main">
      <!-- ==================== HEADER BAR ==================== -->
      <div class="clinical-header flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-lg bg-[#002B27] border border-[#00A99D]/40 text-[#99CC33] flex items-center justify-center shrink-0">
            <Package class="w-4 h-4" />
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-sm sm:text-[15px] font-bold tracking-tight text-white">
                Pengawasan Barang (TANGKAP) — Izin Angkut Jenazah
              </h1>
              <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-[#002B27]/80 text-[#99DFD6] border border-[#00A99D]/30">
                Jenazah &bull; Abu &bull; Kerangka
              </span>
            </div>
            <p class="text-[11px] text-slate-200/85 truncate mt-0.5">
              Checklist dokumen persyaratan izin angkut jenazah, abu jenazah, dan kerangka jenazah beserta penerbitan PDF A4 resmi.
            </p>
          </div>
        </div>
      </div>

      <!-- ==================== KONTEN IZIN ANGKUT JENAZAH ==================== -->
      <JenazahTab
        :inspections="jenazah.inspections"
        :filters="jenazah.filters"
        :stats="jenazah.stats"
        :document-items="jenazah.document_items"
      />
    </main>
  </HybridNavbar>
</template>
