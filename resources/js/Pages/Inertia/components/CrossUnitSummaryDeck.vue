<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
  ArrowUpRight,
  Bug,
  ClipboardCheck,
  HeartPulse,
  Trees,
} from 'lucide-vue-next';

const props = defineProps({
  unitSummary: {
    type: Object,
    default: () => ({}),
  },
});

const cards = computed(() => {
  const ko = props.unitSummary?.kesehatan_orang || {};
  const san = props.unitSummary?.sanitasi || {};
  const siv = props.unitSummary?.sivera || {};
  const ber = props.unitSummary?.berhias || {};

  return [
    {
      key: 'kesehatan-orang',
      title: 'Kesehatan Orang',
      subtitle: 'PELATUK, Komorbid & Skrining',
      href: '/kesehatan-orang/pelatuk',
      icon: HeartPulse,
      value: Number(ko.total || 0),
      unit: 'layanan',
      badge: `${Number(ko.komorbid || 0)} Komorbid • ${Number(ko.skrining || 0)} Skrining`,
      badgeClass: 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300',
      footerLeft: `${Number(ko.rujukan || 0)} Rujukan`,
      footerRight: Number(ko.skrining_unfit || 0) > 0 ? `${ko.skrining_unfit} Unfit` : 'Normal',
      footerRightClass: Number(ko.skrining_unfit || 0) > 0
        ? 'text-rose-600 dark:text-rose-400 font-semibold'
        : 'text-emerald-600 dark:text-emerald-400 font-semibold',
      iconWrapClass: 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300',
    },
    {
      key: 'sanitasi-lingkungan',
      title: 'Sanitasi Lingkungan',
      subtitle: 'Inspeksi TPP, SAB & HSBU',
      href: '/sanitasi-lingkungan',
      icon: Trees,
      value: Number(san.total || 0),
      unit: 'inspeksi',
      badge: `TPP ${Number(san.tpp || 0)} • SAB ${Number(san.sab || 0)}`,
      badgeClass: 'bg-teal-50 dark:bg-teal-950/50 text-[#005851] dark:text-[#5eead4]',
      footerLeft: `HSBU: ${Number(san.hsbu || 0)}`,
      footerRight: 'Lingkungan Pelabuhan & Bandara',
      footerRightClass: 'text-slate-500 dark:text-slate-400',
      iconWrapClass: 'bg-teal-50 dark:bg-teal-950/50 text-[#005851] dark:text-[#5eead4]',
    },
    {
      key: 'sivera',
      title: 'Pengendalian Vektor',
      subtitle: 'Surveilans SIVERA',
      href: '/sivera',
      icon: Bug,
      value: Number(siv.total || 0),
      unit: 'survei',
      badge: `${Number(siv.compliance_pct || 0)}% Baku Mutu`,
      badgeClass: 'bg-lime-50 dark:bg-lime-950/40 text-[#557A18] dark:text-[#bef264]',
      footerLeft: `${Number(siv.memenuhi_syarat || 0)} Memenuhi Syarat`,
      footerRight: `${Math.max(0, Number(siv.total || 0) - Number(siv.memenuhi_syarat || 0))} Tindak Lanjut`,
      footerRightClass: Number(siv.total || 0) > Number(siv.memenuhi_syarat || 0)
        ? 'text-amber-700 dark:text-amber-300 font-semibold'
        : 'text-slate-500 dark:text-slate-400',
      iconWrapClass: 'bg-lime-50 dark:bg-lime-950/40 text-[#557A18] dark:text-[#bef264]',
    },
    {
      key: 'berhias',
      title: 'BERHIAS & ZI',
      subtitle: 'Kebersihan & Kerapian Kantor',
      href: '/layanan-publik/berhias',
      icon: ClipboardCheck,
      value: Number(ber.total || 0),
      unit: 'audit',
      badge: `Rata-rata ${Number(ber.avg_nilai || 0).toFixed(1)}%`,
      badgeClass: Number(ber.avg_nilai || 0) >= 90
        ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300'
        : 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300',
      footerLeft: `${Number(ber.target_tercapai || 0)} Lulus (>=90%)`,
      footerRight: `${Number(ber.open_follow_ups || 0)} RTL Terbuka`,
      footerRightClass: Number(ber.open_follow_ups || 0) > 0
        ? 'text-amber-700 dark:text-amber-300 font-semibold'
        : 'text-emerald-600 dark:text-emerald-400 font-semibold',
      iconWrapClass: 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300',
    },
  ];
});
</script>

<template>
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 font-sans">
    <Link
      v-for="card in cards"
      :key="card.key"
      :href="card.href"
      class="group rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-[#111820] hover:border-[#00A99D]/70 hover:-translate-y-0.5 hover:shadow-md transition-all duration-200 p-3 flex flex-col justify-between gap-2"
    >
      <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
          <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0" :class="card.iconWrapClass">
            <component :is="card.icon" class="w-3.5 h-3.5" />
          </div>
          <div class="min-w-0">
            <div class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate flex items-center gap-1">
              <span>{{ card.title }}</span>
              <ArrowUpRight class="w-3 h-3 text-slate-400 group-hover:text-[#00A99D] transition-colors shrink-0" />
            </div>
            <div class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">{{ card.subtitle }}</div>
          </div>
        </div>
        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold tabular-nums shrink-0" :class="card.badgeClass">
          {{ card.badge }}
        </span>
      </div>

      <div class="flex items-baseline justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
        <div class="font-mono tabular-nums">
          <span class="text-lg font-bold text-slate-900 dark:text-white">{{ card.value.toLocaleString('id-ID') }}</span>
          <span class="text-[10.5px] text-slate-400 dark:text-slate-500 ml-1">{{ card.unit }}</span>
        </div>
        <div class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">
          <span class="font-medium">{{ card.footerLeft }}</span> &bull;
          <span :class="card.footerRightClass">{{ card.footerRight }}</span>
        </div>
      </div>
    </Link>
  </div>
</template>
