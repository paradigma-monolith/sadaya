<script setup>
import { computed } from 'vue';
import {
  Plane,
  Ship,
  ShieldCheck,
  Clock,
  AlertTriangle,
  ArrowUpRight,
} from 'lucide-vue-next';

const props = defineProps({
  selectedModuleKey: { type: String, default: null },
  kpi: { type: Object, default: () => ({}) },
  aircraftStats: { type: Object, default: () => ({}) },
  shipStats: { type: Object, default: () => ({}) },
  medicalStats: { type: Object, default: () => ({}) },
  tangkapStats: { type: Object, default: () => ({}) },
  liveTraffic: {
    type: Object,
    default: () => ({
      flightsTotal: 0,
      flightsIntl: 0,
      flightsDomestic: 0,
      flightsNear: 0,
      vesselsTotal: 0,
      vesselsAis: 0,
      vesselsMdh: 0,
      vesselsHighRisk: 0,
    }),
  },
});

const emit = defineEmits(['jump-pending', 'filter-module']);

const totalPending = computed(() =>
  Number(props.kpi?.pending || 0) + Number(props.tangkapStats?.pending || 0)
);

const totalRiskFlags = computed(() =>
  Number(props.shipStats?.ships_with_risk || 0) +
  Number(props.tangkapStats?.risk_red || 0) +
  Number(props.tangkapStats?.risk_yellow || 0)
);

const totalDocuments = computed(() =>
  Number(props.kpi?.total || 0) + Number(props.tangkapStats?.total || 0)
);
</script>

<template>
  <section
    aria-label="Ringkasan Telemetri Eksekutif"
    class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#0d141b] shadow-sm overflow-hidden"
  >
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 dark:divide-slate-800/80">
      <!-- 1. Radar Udara Live -->
      <button
        type="button"
        @click="emit('filter-module', 'aircraft')"
        :class="selectedModuleKey === 'aircraft' ? 'bg-teal-50/60 dark:bg-teal-950/20' : 'hover:bg-slate-50/80 dark:hover:bg-slate-900/40'"
        class="text-left p-5 transition-colors flex flex-col justify-between gap-3 group"
      >
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
            Radar Udara (ADS-B)
          </span>
          <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400">
            <Plane :size="16" />
          </span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900 dark:text-white font-mono">
            {{ liveTraffic.flightsTotal }}
          </span>
          <span class="text-xs font-medium text-teal-600 dark:text-teal-400">
            {{ liveTraffic.flightsNear }} Wilker
          </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800/70">
          <span>Intl {{ liveTraffic.flightsIntl }} &bull; Dom {{ liveTraffic.flightsDomestic }}</span>
          <span class="font-mono text-slate-600 dark:text-slate-300">{{ Number(aircraftStats.total || 0) }} izin</span>
        </div>
      </button>

      <!-- 2. Radar Maritim AIS + TANGKAP -->
      <button
        type="button"
        @click="emit('filter-module', 'ship')"
        :class="selectedModuleKey === 'ship' ? 'bg-sky-50/60 dark:bg-sky-950/20' : 'hover:bg-slate-50/80 dark:hover:bg-slate-900/40'"
        class="text-left p-5 transition-colors flex flex-col justify-between gap-3 group"
      >
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
            Radar Laut &amp; TANGKAP
          </span>
          <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400">
            <Ship :size="16" />
          </span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900 dark:text-white font-mono">
            {{ liveTraffic.vesselsTotal }}
          </span>
          <span class="text-xs font-medium text-sky-600 dark:text-sky-400">
            {{ liveTraffic.vesselsAis }} AIS &bull; {{ liveTraffic.vesselsMdh }} MDH
          </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800/70">
          <span>TANGKAP: {{ Number(tangkapStats.total || 0).toLocaleString('id-ID') }} kapal</span>
          <span class="font-mono text-slate-600 dark:text-slate-300">{{ Number(shipStats.total || 0) }} SSCEC</span>
        </div>
      </button>

      <!-- 3. Dokumen & Kepatuhan -->
      <div class="p-5 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
            Dokumen &amp; Kepatuhan
          </span>
          <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
            <ShieldCheck :size="16" />
          </span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-2xl lg:text-3xl font-bold tracking-tight text-slate-900 dark:text-white font-mono">
            {{ totalDocuments.toLocaleString('id-ID') }}
          </span>
          <span class="rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 font-mono">
            {{ Number(kpi.compliance_rate || 0) }}% laik
          </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800/70">
          <span>30 hari terakhir: {{ Number(kpi.period_total || 0) }}</span>
          <span class="font-mono text-slate-600 dark:text-slate-300">Alkes/Obat: {{ Number(medicalStats.total || 0) }}</span>
        </div>
      </div>

      <!-- 4. Antrean Verifikasi -->
      <button
        type="button"
        @click="emit('jump-pending')"
        class="text-left p-5 hover:bg-amber-50/40 dark:hover:bg-amber-950/15 transition-colors flex flex-col justify-between gap-3 group"
      >
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
            Antrean Verifikasi
          </span>
          <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400">
            <Clock :size="16" />
          </span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-2xl lg:text-3xl font-bold tracking-tight font-mono" :class="totalPending > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white'">
            {{ totalPending.toLocaleString('id-ID') }}
          </span>
          <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-600 dark:text-amber-400 group-hover:underline">
            <span>Tinjau</span>
            <ArrowUpRight :size="13" />
          </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800/70">
          <span>Travel Consent: {{ Number(kpi.pending || 0) }}</span>
          <span class="font-mono text-slate-600 dark:text-slate-300">TANGKAP: {{ Number(tangkapStats.pending || 0) }}</span>
        </div>
      </button>

      <!-- 5. Status Risiko Karantina -->
      <div class="p-5 flex flex-col justify-between gap-3 sm:col-span-2 xl:col-span-1">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
            Atensi Risiko Kesehatan
          </span>
          <span
            :class="totalRiskFlags > 0
              ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400'
              : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
            class="inline-flex h-8 w-8 items-center justify-center rounded-xl"
          >
            <AlertTriangle :size="16" />
          </span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-2xl lg:text-3xl font-bold tracking-tight font-mono" :class="totalRiskFlags > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white'">
            {{ totalRiskFlags }}
          </span>
          <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
            {{ liveTraffic.vesselsHighRisk }} di peta
          </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800/70">
          <span>Merah: {{ Number(tangkapStats.risk_red || 0) }} &bull; Kuning: {{ Number(tangkapStats.risk_yellow || 0) }}</span>
          <span class="font-mono text-slate-600 dark:text-slate-300">Faktor: {{ Number(shipStats.ships_with_risk || 0) }}</span>
        </div>
      </div>
    </div>
  </section>
</template>
