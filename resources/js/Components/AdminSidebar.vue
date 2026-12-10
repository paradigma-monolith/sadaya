<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, router as inertiaRouter } from '@inertiajs/vue3';
import { 
  LayoutDashboard, 
  History, 
  User as UserIcon, 
  LogOut, 
  ChevronDown,
  ChevronsDown,
  ChevronsUp,
  ClipboardCheck,
  X,
  ShieldCheck,
  FileSpreadsheet,
  Ship,
  Plane,
  Package,
  ExternalLink,
  Database,
  Leaf,
  Bug,
  CalendarDays,
  ShieldAlert,
  HeartPulse,
  Award,
  Syringe,
  Smile,
  Stethoscope,
  UserCog
} from 'lucide-vue-next';
import { useSidebar } from '@/composables/useSidebar';
import { getUserInitials } from '@/utils/userAvatar';

const props = defineProps({
  mode: {
    type: String,
    default: 'inertia',
  },
  currentRoute: {
    type: String,
    default: '',
  },
});

const prefix = computed(() => {
  if (typeof window !== 'undefined' && window.location.pathname.includes('/hybridlaravel/public')) {
    return '/hybridlaravel/public';
  }
  return '';
});

const getUrl = (path) => `${prefix.value}${path}`;

// Safely resolve active authenticated user
const currentUser = computed(() => {
  try {
    const page = usePage();
    return page?.props?.auth?.user || null;
  } catch (e) {
    return (typeof window !== 'undefined' && window.authUser) ? window.authUser : null;
  }
});

const avatarLoadError = ref(false);
const userInitials = computed(() => getUserInitials(currentUser.value?.name, 'AD'));

// Synchronized persistent sidebar state via composable
const {
  isOpen,
  isCollapsed,
  openSections,
  openSubMenus,
  setSectionOpen,
  setSubMenuOpen,
  setAllMenusOpen,
  toggleCollapse,
  closeMobile,
} = useSidebar();

const handleNavClick = (targetPath, isExternal, e) => {
  if (typeof window !== 'undefined' && window.innerWidth < 1024) {
    closeMobile();
  }
  if (isExternal || !targetPath) return;

  if (!targetPath.startsWith('/docs') && !targetPath.startsWith('/pulse') && !targetPath.startsWith('/travelconsent')) {
    try {
      if (inertiaRouter && typeof inertiaRouter.visit === 'function') {
        if (e) e.preventDefault();
        inertiaRouter.visit(getUrl(targetPath));
        return;
      }
    } catch (err) {}
  }
};

let prefetchTimer = null;

const schedulePrefetchRoute = (targetPath, isExternal = false, isActive = false) => {
  if (isExternal || isActive || !targetPath) return;
  if (targetPath.startsWith('/docs') || targetPath.startsWith('/pulse') || targetPath.startsWith('/travelconsent')) {
    return;
  }
  if (typeof inertiaRouter?.prefetch !== 'function') return;

  if (prefetchTimer) clearTimeout(prefetchTimer);
  prefetchTimer = setTimeout(() => {
    try {
      inertiaRouter.prefetch(getUrl(targetPath), {}, { cacheFor: '15s' });
    } catch {}
  }, 75);
};

const cancelPrefetchRoute = () => {
  if (prefetchTimer) {
    clearTimeout(prefetchTimer);
    prefetchTimer = null;
  }
};

const handleLogout = () => {
  window.location.href = getUrl('/logout');
};

const hoveredTooltip = ref(null);
const transitionsReady = ref(false);

const showCollapsedTooltip = (label, e) => {
  if (!isCollapsed.value || !e?.currentTarget) return;
  const rect = e.currentTarget.getBoundingClientRect();
  hoveredTooltip.value = {
    label,
    top: rect.top + rect.height / 2,
    left: rect.right + 10,
  };
};

const hideCollapsedTooltip = () => {
  hoveredTooltip.value = null;
};

const getSectionKey = (section) => section.key || section.title;

const isSectionOpen = (section) => {
  if (section.collapsible === false) return true;
  const key = getSectionKey(section);
  if (openSections.value[key] !== undefined) {
    return !!openSections.value[key];
  }
  return !!(section.items && section.items.some(i => i.active || (i.children && i.children.some(c => c.active))));
};

const toggleSection = (section) => {
  const key = getSectionKey(section);
  setSectionOpen(key, !isSectionOpen(section), true);
};

const isSubMenuOpen = (item) => {
  if (openSubMenus.value[item.name] !== undefined) {
    return !!openSubMenus.value[item.name];
  }
  return !!(item.children && item.children.some(c => c.active));
};

const toggleSubMenu = (item) => {
  setSubMenuOpen(item.name, !isSubMenuOpen(item), true);
};

onMounted(() => {
  if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
    window.requestAnimationFrame(() => {
      transitionsReady.value = true;
    });
  } else {
    transitionsReady.value = true;
  }
});

const activePath = computed(() => {
  try {
    const pageUrl = usePage()?.url;
    if (pageUrl) return pageUrl.split('?')[0];
  } catch (e) {}
  return typeof window !== 'undefined' ? window.location.pathname : '';
});

const allowedModules = computed(() => {
  const mods = currentUser.value?.allowed_modules;
  return Array.isArray(mods) ? mods : null;
});

const isSuperAdminUser = computed(() => {
  if (currentUser.value?.is_super_admin) return true;
  const roles = currentUser.value?.roles || [];
  return Array.isArray(roles) && roles.includes('Super Admin');
});

const canAccessModule = (moduleKey) => {
  if (!moduleKey) return true;
  if (isSuperAdminUser.value) return true;
  if (!allowedModules.value) return true;
  return allowedModules.value.includes(moduleKey);
};

const navSections = computed(() => {
  const currentPath = activePath.value;

  const rawSections = [
    {
      key: 'menu-utama',
      title: 'MENU UTAMA',
      collapsible: false,
      items: [
        {
          name: 'Dashboard Utama',
          moduleKey: 'dashboard',
          path: '/dashboard',
          url: getUrl('/dashboard'),
          icon: LayoutDashboard,
          iconColor: 'text-[#00A99D]',
          active: (
            props.currentRoute === 'dashboard' || 
            props.currentRoute === 'home' || 
            props.currentRoute === 'sinkarkes-dashboard' ||
            currentPath.endsWith('/dashboard') ||
            currentPath === '/'
          ),
        },
      ],
    },
    {
      key: 'Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan',
      title: 'Surveilans & Penindakan',
      fullTitle: 'Tim Kerja Surveilans dan Penindakan Pelanggaran Kekarantinaan Kesehatan',
      icon: ShieldAlert,
      iconColor: 'text-amber-600',
      collapsible: true,
      items: [
        {
          name: 'Form Input SINKARKES',
          moduleKey: 'sinkarkes',
          path: '/sinkarkes',
          url: getUrl('/sinkarkes'),
          icon: FileSpreadsheet,
          iconColor: 'text-[#005851]',
          active: props.currentRoute === 'sinkarkes' || (currentPath.includes('/sinkarkes') && !currentPath.includes('/sinkarkes/dashboard') && !currentPath.includes('/sinkarkes-daily')),
        },
        {
          name: 'Rekap Harian Kapal & Pesawat',
          moduleKey: 'sinkarkes-daily',
          path: '/sinkarkes-daily',
          url: getUrl('/sinkarkes-daily'),
          icon: CalendarDays,
          iconColor: 'text-teal-600',
          active: props.currentRoute === 'sinkarkes-daily' || currentPath.includes('/sinkarkes-daily'),
        },
      ],
    },
    {
      key: 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
      title: 'Alat Angkut & Barang',
      fullTitle: 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Alat Angkut dan Barang',
      icon: Ship,
      iconColor: 'text-cyan-600',
      collapsible: true,
      items: [
        {
          name: 'TANGKAP',
          path: '/ship-surveillance',
          url: getUrl('/ship-surveillance'),
          icon: Ship,
          iconColor: 'text-[#00A99D]',
          active:
            props.currentRoute?.startsWith('travel-consent') ||
            props.currentRoute === 'aircraft-inspections' ||
            props.currentRoute === 'aircraft-index' ||
            props.currentRoute === 'ship-inspections' ||
            props.currentRoute === 'flight-medical-alat' ||
            props.currentRoute === 'flight-medical-obat' ||
            props.currentRoute === 'ship-surveillance' ||
            props.currentRoute === 'barang' ||
            props.currentRoute === 'jenazah-inspections' ||
            currentPath.includes('/travel-consent') ||
            currentPath.includes('/aircraft-inspections') ||
            currentPath.includes('/ship-inspections') ||
            currentPath.includes('/flight-medical-inspections') ||
            currentPath.includes('/ship-surveillance') ||
            currentPath.includes('/barang') ||
            currentPath.includes('/jenazah-inspections'),
          children: [
            {
              name: 'Pesawat',
              moduleKey: 'travel-consent',
              path: '/travel-consent',
              url: getUrl('/travel-consent'),
              icon: Plane,
              iconColor: 'text-sky-600',
              active:
                props.currentRoute?.startsWith('travel-consent') ||
                props.currentRoute === 'aircraft-inspections' ||
                props.currentRoute === 'aircraft-index' ||
                props.currentRoute === 'ship-inspections' ||
                props.currentRoute === 'flight-medical-alat' ||
                props.currentRoute === 'flight-medical-obat' ||
                currentPath.includes('/travel-consent') ||
                currentPath.includes('/aircraft-inspections') ||
                currentPath.includes('/ship-inspections') ||
                currentPath.includes('/flight-medical-inspections'),
            },
            {
              name: 'Kapal',
              moduleKey: 'ship-surveillance',
              path: '/ship-surveillance',
              url: getUrl('/ship-surveillance'),
              icon: Ship,
              iconColor: 'text-[#00A99D]',
              active:
                props.currentRoute === 'ship-surveillance' ||
                currentPath.includes('/ship-surveillance'),
            },
            {
              name: 'Barang',
              moduleKey: 'barang',
              path: '/barang',
              url: getUrl('/barang'),
              icon: Package,
              iconColor: 'text-indigo-600',
              active:
                props.currentRoute === 'barang' ||
                props.currentRoute === 'jenazah-inspections' ||
                currentPath.includes('/barang') ||
                currentPath.includes('/jenazah-inspections'),
            },
          ],
        },
      ],
    },
    {
      key: 'TIM KERJA PENGAWASAN FAKTOR RISIKO KESEHATAN LINGKUNGAN',
      title: 'Kesehatan Lingkungan',
      fullTitle: 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Lingkungan',
      icon: Leaf,
      iconColor: 'text-emerald-600',
      collapsible: true,
      items: [
        {
          name: 'Sanitasi Lingkungan',
          moduleKey: 'sanitasi-lingkungan',
          path: '/sanitasi-lingkungan',
          url: getUrl('/sanitasi-lingkungan'),
          icon: ClipboardCheck,
          iconColor: 'text-emerald-600',
          active: props.currentRoute?.startsWith('sanitasi') || props.currentRoute === 'prl' || currentPath.includes('/sanitasi-lingkungan') || (currentPath.includes('/prl') && !currentPath.includes('/prl/sivera')),
        },
        {
          name: 'SIVERA (Vektor & Reservoar)',
          moduleKey: 'sivera',
          path: '/sivera',
          url: getUrl('/sivera'),
          icon: Bug,
          iconColor: 'text-rose-500',
          active: props.currentRoute === 'sivera' || props.currentRoute === 'prl-sivera' || currentPath.includes('/sivera') || currentPath.includes('/prl/sivera'),
        },
      ],
    },
    {
      key: 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
      title: 'Kesehatan Orang',
      fullTitle: 'Tim Kerja Pengawasan Faktor Risiko Kesehatan Orang',
      icon: HeartPulse,
      iconColor: 'text-rose-600',
      collapsible: true,
      items: [
        {
          name: 'PELATUK',
          moduleKey: 'pelatuk',
          path: '/kesehatan-orang/pelatuk',
          url: getUrl('/kesehatan-orang/pelatuk'),
          icon: Stethoscope,
          iconColor: 'text-teal-600',
          active:
            (props.currentRoute?.startsWith('kesehatan-orang.') &&
              !props.currentRoute?.includes('stok-vaksin') &&
              !props.currentRoute?.includes('skrining-terintegrasi')) ||
            currentPath.includes('/kesehatan-orang/pelatuk') ||
            currentPath.includes('/kesehatan-orang/abk') ||
            currentPath.includes('/kesehatan-orang/berobat-') ||
            currentPath.includes('/kesehatan-orang/sks-sklt-siaos') ||
            currentPath.includes('/kesehatan-orang/form-rujukan') ||
            currentPath.includes('/kesehatan-orang/komorbid'),
        },
        {
          name: 'Skrining Terintegrasi',
          moduleKey: 'skrining-terintegrasi',
          path: '/kesehatan-orang/skrining-terintegrasi',
          url: getUrl('/kesehatan-orang/skrining-terintegrasi'),
          icon: ClipboardCheck,
          iconColor: 'text-sky-600',
          active:
            props.currentRoute?.startsWith('kesehatan-orang.skrining-terintegrasi') ||
            currentPath.includes('/kesehatan-orang/skrining-terintegrasi'),
        },
        {
          name: 'Stok Vaksin',
          moduleKey: 'stok-vaksin',
          path: '/kesehatan-orang/stok-vaksin',
          url: getUrl('/kesehatan-orang/stok-vaksin'),
          icon: Syringe,
          iconColor: 'text-rose-600',
          active:
            props.currentRoute === 'kesehatan-orang-stok-vaksin' ||
            props.currentRoute === 'kesehatan-orang.stok-vaksin' ||
            currentPath.includes('/kesehatan-orang/stok-vaksin'),
        },
      ],
    },
    {
      key: 'Tim Kerja Layanan Publik dan Zona Integritas',
      title: 'Layanan Publik & ZI',
      fullTitle: 'Tim Kerja Layanan Publik dan Zona Integritas',
      icon: Award,
      iconColor: 'text-sky-600',
      collapsible: true,
      items: [
        {
          name: 'Pemeriksaan BERHIAS',
          moduleKey: 'berhias',
          path: '/layanan-publik/berhias',
          url: getUrl('/layanan-publik/berhias'),
          icon: ClipboardCheck,
          iconColor: 'text-teal-600',
          active:
            props.currentRoute === 'layanan-publik-berhias' ||
            currentPath.includes('/layanan-publik/berhias'),
        },
        {
          name: 'Survei Kepuasan Masyarakat',
          moduleKey: 'skm',
          path: '/layanan-publik/skm',
          url: getUrl('/layanan-publik/skm'),
          icon: Smile,
          iconColor: 'text-sky-600',
          active:
            props.currentRoute === 'layanan-publik-skm' ||
            currentPath.includes('/layanan-publik/skm'),
        },
        {
          name: 'Survei IPAK & Kualitas',
          moduleKey: 'ipak',
          path: '/layanan-publik/ipak',
          url: getUrl('/layanan-publik/ipak'),
          icon: ShieldCheck,
          iconColor: 'text-emerald-600',
          active:
            props.currentRoute === 'layanan-publik-ipak' ||
            currentPath.includes('/layanan-publik/ipak'),
        },
      ],
    },
    {
      title: 'TATA KELOLA & KEAMANAN',
      icon: ShieldCheck,
      iconColor: 'text-slate-600',
      collapsible: true,
      items: [
        {
          name: 'Manajemen User & Role',
          moduleKey: 'user-management',
          path: '/manajemen-user',
          url: getUrl('/manajemen-user'),
          icon: UserCog,
          iconColor: 'text-[#005851]',
          active: props.currentRoute === 'manajemen-user' || currentPath.includes('/manajemen-user'),
        },
        {
          name: 'Audit Trail Logs',
          moduleKey: 'audit-logs',
          path: '/audit-logs',
          url: getUrl('/audit-logs'),
          icon: History,
          iconColor: 'text-slate-600',
          active: props.currentRoute === 'audit' || currentPath.includes('/audit-logs'),
        },
        {
          name: 'Profil & Keamanan',
          path: '/profile',
          url: getUrl('/profile'),
          icon: UserIcon,
          iconColor: 'text-slate-600',
          active: props.currentRoute === 'profile' || currentPath.includes('/profile'),
        },
        {
          name: 'Pusat Import Database',
          moduleKey: 'database-import',
          path: '/database-import',
          url: getUrl('/database-import'),
          icon: Database,
          iconColor: 'text-indigo-600',
          active: props.currentRoute === 'database-import' || currentPath.includes('/database-import'),
        },
      ],
    },
  ];

  return rawSections
    .map((sec) => {
      const filteredItems = (sec.items || [])
        .map((item) => {
          if (item.children && item.children.length) {
            const visibleChildren = item.children.filter((child) => canAccessModule(child.moduleKey));
            if (!visibleChildren.length) return null;
            return {
              ...item,
              path: visibleChildren[0].path,
              url: visibleChildren[0].url,
              children: visibleChildren,
            };
          }
          return canAccessModule(item.moduleKey) ? item : null;
        })
        .filter(Boolean);

      return {
        ...sec,
        items: filteredItems,
        _hadRawItems: (sec.items || []).length > 0,
      };
    })
    .filter((sec) => !sec._hadRawItems || sec.items.length > 0);
});

// Synchronize active section & submenu before initial paint (prevents mount open/close flicker)
navSections.value.forEach((sec) => {
  if (!sec.items) return;
  const secKey = getSectionKey(sec);
  const secHasActive = sec.items.some(i => i.active || (i.children && i.children.some(c => c.active)));
  if (secHasActive) {
    setSectionOpen(secKey, true, false);
  }
  sec.items.forEach((item) => {
    if (item.children && item.children.some(c => c.active)) {
      setSubMenuOpen(item.name, true, false);
    }
  });
});

const collapsibleSections = computed(() =>
  navSections.value.filter(sec => sec.collapsible !== false)
);

const subMenuItems = computed(() =>
  collapsibleSections.value.flatMap(sec => sec.items || []).filter(item => item.children && item.children.length)
);

const areAllMenusOpen = computed(() =>
  collapsibleSections.value.every(isSectionOpen) && subMenuItems.value.every(isSubMenuOpen)
);

const areAllMenusClosed = computed(() =>
  collapsibleSections.value.every(sec => !isSectionOpen(sec)) && subMenuItems.value.every(item => !isSubMenuOpen(item))
);

const expandAllMenus = () => {
  setAllMenusOpen(
    collapsibleSections.value.map(getSectionKey),
    subMenuItems.value.map(item => item.name),
    true,
    true
  );
};

const collapseAllMenus = () => {
  setAllMenusOpen(
    collapsibleSections.value.map(getSectionKey),
    subMenuItems.value.map(item => item.name),
    false,
    true
  );
};
</script>

<template>
  <div>
    <!-- Backdrop (shown ONLY on mobile when drawer is open) -->
    <transition
      enter-active-class="transition-opacity duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div 
        v-if="isOpen" 
        @click="closeMobile"
        class="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-2xs lg:hidden"
      ></div>
    </transition>

    <!-- Sidebar Aside Element (Clean White Theme matching Reference Image 2) -->
    <aside
      class="fixed top-0 bottom-0 left-0 z-40 bg-white dark:bg-[#111820] border-r border-slate-200/90 dark:border-slate-800 flex flex-col transition-all duration-200 font-sans shadow-xl lg:shadow-none"
      :class="[
        isOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isCollapsed ? 'w-[60px]' : 'w-64 max-w-[85vw]',
      ]"
    >
      <!-- Sidebar Header -->
      <div
        class="h-12 border-b border-slate-200/90 dark:border-slate-800 flex items-center shrink-0"
        :class="isCollapsed ? 'justify-center px-2' : 'justify-between px-3.5'"
      >
        <a
          :href="getUrl('/')"
          @click="handleNavClick('/', false, $event)"
          class="flex items-center gap-2 overflow-hidden group cursor-pointer"
          :class="isCollapsed ? 'justify-center' : ''"
          title="Kementerian Kesehatan RI • BKK Kelas I Bandung"
        >
          <img 
            :src="getUrl('/images/LOGO KARANTINA.png')" 
            alt="Logo Karantina Kesehatan" 
            class="h-7 w-auto max-w-[30px] object-contain flex-shrink-0 transition-transform group-hover:scale-105"
            onerror="this.onerror=null;this.src='/storage/images/LOGO KARANTINA.png';"
          />

          <div v-if="!isCollapsed" class="transition-opacity duration-200 min-w-0 leading-tight">
            <span class="block text-[13px] font-bold text-slate-900 dark:text-slate-100 tracking-tight group-hover:text-[#00A99D] transition-colors truncate">
              BKK Kelas I Bandung
            </span>
            <span class="block text-[10px] text-slate-500 dark:text-slate-400 font-medium truncate">
              Kementerian Kesehatan RI
            </span>
          </div>
        </a>

        <!-- Mobile Close Button Only (Desktop uses the single toggle button in Top Navbar) -->
        <button
          type="button"
          @click="closeMobile"
          class="lg:hidden p-1 rounded-md text-slate-400 hover:text-slate-800 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer shrink-0"
          title="Tutup Navigasi"
        >
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Navigation Links Container -->
      <div @scroll="hideCollapsedTooltip" class="flex-1 overflow-y-auto px-2.5 py-2.5 space-y-2">
        <div v-for="(section, sIndex) in navSections" :key="sIndex" class="space-y-0.5">
          <!-- Collapsed Mode Thin Divider -->
          <div v-if="isCollapsed && section.items?.length" class="h-[1px] bg-slate-100 dark:bg-slate-800 my-1.5 mx-1"></div>
          <template v-else-if="isCollapsed"></template>

          <!-- Non-collapsible Section Header (e.g. MENU UTAMA) -->
          <div 
            v-else-if="section.collapsible === false" 
            class="px-2 pt-1 pb-0.5 flex items-center justify-between gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 leading-snug"
          >
            <span>{{ section.title }}</span>
            <div v-if="getSectionKey(section) === 'menu-utama'" class="flex items-center gap-0.5">
              <button
                type="button"
                @click="expandAllMenus"
                :disabled="areAllMenusOpen"
                class="p-1 rounded text-slate-400 hover:text-[#005851] hover:bg-[#E6F7F5]/70 dark:hover:text-[#4fd1c5] dark:hover:bg-[#00A99D]/15 disabled:opacity-35 disabled:cursor-not-allowed transition-colors cursor-pointer"
                title="Buka semua menu"
                aria-label="Buka semua menu sidebar"
              >
                <ChevronsDown class="w-3.5 h-3.5" />
              </button>
              <button
                type="button"
                @click="collapseAllMenus"
                :disabled="areAllMenusClosed"
                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50/70 dark:hover:text-rose-400 dark:hover:bg-rose-950/30 disabled:opacity-35 disabled:cursor-not-allowed transition-colors cursor-pointer"
                title="Tutup semua menu"
                aria-label="Tutup semua menu sidebar"
              >
                <ChevronsUp class="w-3.5 h-3.5" />
              </button>
            </div>
          </div>

          <!-- Collapsible Section Dropdown Button -->
          <button
            v-else
            type="button"
            @click="toggleSection(section)"
            class="w-full flex items-center justify-between px-2 py-1.5 rounded-md text-[10px] font-bold uppercase tracking-wider transition-colors cursor-pointer group text-left select-none"
            :class="[
              isSectionOpen(section) 
                ? 'bg-slate-50 dark:bg-slate-800/70 text-slate-800 dark:text-slate-200' 
                : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-50/70 dark:hover:bg-slate-800/50'
            ]"
            :title="`${section.fullTitle || section.title} (Klik untuk ${isSectionOpen(section) ? 'menutup' : 'membuka'})`"
          >
            <div class="flex items-center gap-1.5 min-w-0 flex-1 pr-1">
              <component 
                v-if="section.icon"
                :is="section.icon"
                class="w-3.5 h-3.5 shrink-0 transition-colors"
                :class="section.iconColor || 'text-slate-500 dark:text-slate-400'"
              />
              <span class="leading-snug font-bold truncate text-slate-700 dark:text-slate-300 group-hover:text-slate-900 dark:group-hover:text-white">{{ section.title }}</span>
              <span 
                v-if="section.items && section.items.some(i => i.active)"
                class="w-1.5 h-1.5 rounded-full bg-[#00A99D] shrink-0"
                title="Bagian ini berisi menu yang sedang aktif"
              ></span>
            </div>
            <div class="flex items-center gap-1 shrink-0 ml-1">
              <span 
                v-if="section.items?.length"
                class="text-[9px] font-semibold px-1.5 py-0.2 rounded-full bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-slate-300/80 dark:group-hover:bg-slate-700 transition-colors tabular-nums"
              >
                {{ section.items.length }}
              </span>
              <ChevronDown 
                class="w-3 h-3 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-transform duration-200 shrink-0"
                :class="isSectionOpen(section) ? 'rotate-180 text-slate-700 dark:text-slate-200' : ''"
              />
            </div>
          </button>

          <!-- Section Links Container with transition and indentation -->
          <transition
            :enter-active-class="transitionsReady ? 'transition-all duration-200 ease-out overflow-hidden' : ''"
            :enter-from-class="transitionsReady ? 'max-h-0 opacity-0 -translate-y-1' : ''"
            :enter-to-class="transitionsReady ? 'max-h-[600px] opacity-100 translate-y-0' : ''"
            :leave-active-class="transitionsReady ? 'transition-all duration-150 ease-in overflow-hidden' : ''"
            :leave-from-class="transitionsReady ? 'max-h-[600px] opacity-100 translate-y-0' : ''"
            :leave-to-class="transitionsReady ? 'max-h-0 opacity-0 -translate-y-1' : ''"
          >
            <div 
              v-show="isCollapsed || isSectionOpen(section)"
              :class="[
                !isCollapsed && section.collapsible !== false 
                  ? 'ml-2 pl-2 border-l border-slate-200/80 dark:border-slate-800 space-y-0.5 mt-0.5' 
                  : 'space-y-0.5'
              ]"
            >
              <div
                v-if="!isCollapsed && !(section.items && section.items.length)"
                class="px-2.5 py-1.5 text-[11px] italic text-slate-400 dark:text-slate-500 select-none"
              >
                Halaman belum tersedia
              </div>
              <template v-for="(item, iIndex) in section.items" :key="iIndex">
                <!-- Dropdown Item with Submenu Children (Expanded Mode) -->
                <div v-if="item.children && item.children.length && !isCollapsed" class="space-y-0.5">
                  <button
                    type="button"
                    @click="toggleSubMenu(item)"
                    class="w-full flex items-center justify-between rounded-md text-xs transition-colors group relative cursor-pointer px-2.5 py-1.5 text-left select-none"
                    :class="[
                      (item.active || item.children.some(c => c.active))
                        ? 'bg-[#E6F7F5]/90 dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] font-semibold'
                        : 'text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#4fd1c5] hover:bg-slate-50 dark:hover:bg-slate-800/60 font-medium'
                    ]"
                  >
                    <!-- Left Active Indicator Bar -->
                    <span v-if="item.active || item.children.some(c => c.active)" class="absolute left-0 top-1 bottom-1 w-[3px] bg-[#00A99D] rounded-r-full"></span>

                    <div class="flex items-center gap-2 min-w-0 flex-1">
                      <component 
                        :is="item.icon" 
                        class="w-3.5 h-3.5 flex-shrink-0 transition-transform"
                        :class="(item.active || item.children.some(c => c.active)) ? item.iconColor : `${item.iconColor} opacity-80 group-hover:opacity-100`"
                      />
                      <span class="leading-snug break-words whitespace-normal text-[12px]">{{ item.name }}</span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                      <span class="text-[9px] font-semibold px-1.5 py-0.2 rounded-full bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums">
                        {{ item.children.length }}
                      </span>
                      <ChevronDown 
                        class="w-3 h-3 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-transform duration-200"
                        :class="isSubMenuOpen(item) ? 'rotate-180 text-emerald-700 dark:text-[#4fd1c5]' : ''"
                      />
                    </div>
                  </button>

                  <!-- Indented Submenu Items -->
                  <transition
                    :enter-active-class="transitionsReady ? 'transition-all duration-200 ease-out overflow-hidden' : ''"
                    :enter-from-class="transitionsReady ? 'max-h-0 opacity-0 -translate-y-1' : ''"
                    :enter-to-class="transitionsReady ? 'max-h-[300px] opacity-100 translate-y-0' : ''"
                    :leave-active-class="transitionsReady ? 'transition-all duration-150 ease-in overflow-hidden' : ''"
                    :leave-from-class="transitionsReady ? 'max-h-[300px] opacity-100 translate-y-0' : ''"
                    :leave-to-class="transitionsReady ? 'max-h-0 opacity-0 -translate-y-1' : ''"
                  >
                    <div v-show="isSubMenuOpen(item)" class="ml-2.5 pl-2 border-l border-emerald-200/80 dark:border-emerald-800/50 space-y-0.5 my-0.5">
                      <a
                        v-for="(child, cIndex) in item.children"
                        :key="cIndex"
                        :href="child.url"
                        @click="cancelPrefetchRoute(); handleNavClick(child.path, false, $event)"
                        @mouseenter="schedulePrefetchRoute(child.path, false, child.active)"
                        @mouseleave="cancelPrefetchRoute"
                        class="flex items-center gap-2 px-2 py-1 rounded-md text-[11px] transition-colors group relative cursor-pointer"
                        :class="[
                          child.active
                            ? 'bg-[#E6F7F5]/90 dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] font-semibold'
                            : 'text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#4fd1c5] hover:bg-slate-50 dark:hover:bg-slate-800/60 font-medium'
                        ]"
                      >
                        <span v-if="child.active" class="w-1.5 h-1.5 rounded-full bg-[#00A99D] shrink-0"></span>
                        <component 
                          :is="child.icon" 
                          class="w-3.5 h-3.5 flex-shrink-0"
                          :class="child.active ? child.iconColor : `${child.iconColor} opacity-75 group-hover:opacity-100`"
                        />
                        <span class="leading-tight break-words whitespace-normal">{{ child.name }}</span>
                      </a>
                    </div>
                  </transition>
                </div>

                <!-- Single Link Item (or when collapsed) -->
                <a
                  v-else
                  :href="item.url"
                  :target="item.external ? '_blank' : '_self'"
                  :rel="item.external ? 'noopener noreferrer' : null"
                  @click="cancelPrefetchRoute(); hideCollapsedTooltip(); handleNavClick(item.path, item.external, $event)"
                  @mouseenter="showCollapsedTooltip(item.name, $event); schedulePrefetchRoute(item.path, item.external, item.active)"
                  @mouseleave="hideCollapsedTooltip(); cancelPrefetchRoute()"
                  class="flex items-start rounded-md text-[12px] transition-colors group relative cursor-pointer"
                  :class="[
                    isCollapsed ? 'justify-center py-2 px-1.5' : 'gap-2 px-2.5 py-1.5',
                    item.active 
                      ? 'bg-[#E6F7F5]/90 dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#4fd1c5] font-semibold'
                      : 'text-slate-600 dark:text-slate-300 hover:text-[#005851] dark:hover:text-[#4fd1c5] hover:bg-slate-50 dark:hover:bg-slate-800/60 font-medium'
                  ]"
                >
                  <!-- Left Active Indicator Bar -->
                  <span v-if="item.active" class="absolute left-0 top-1 bottom-1 w-[3px] bg-[#00A99D] rounded-r-full"></span>

                  <component 
                    :is="item.icon" 
                    class="w-4 h-4 flex-shrink-0 transition-transform mt-0.5"
                    :class="item.active ? item.iconColor : `${item.iconColor} opacity-80 group-hover:opacity-100`"
                  />

                  <!-- Label -->
                  <div v-if="!isCollapsed" class="flex-1 flex items-start justify-between min-w-0">
                    <span class="leading-snug break-words whitespace-normal">{{ item.name }}</span>
                    <div v-if="item.badge || item.external" class="flex items-center gap-1 shrink-0 ml-1 mt-0.5">
                      <span 
                        v-if="item.badge" 
                        class="px-1.5 py-0.2 text-[9px] font-semibold rounded bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#4fd1c5] border border-[#99DFD6]/80 dark:border-[#00A99D]/40 uppercase tracking-wider"
                      >
                        {{ item.badge }}
                      </span>
                      <ExternalLink 
                        v-if="item.external" 
                        class="w-3 h-3 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200" 
                      />
                    </div>
                  </div>
                </a>
              </template>
            </div>
          </transition>
        </div>
      </div>

      <!-- Sidebar Footer: User Profile & Quick Logout -->
      <div class="p-2.5 border-t border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0d141b] shrink-0">
        <div class="flex items-center gap-2" :class="isCollapsed ? 'justify-center' : 'justify-between'">
          <a 
            :href="getUrl('/profile')"
            @click="handleNavClick('/profile', false, $event)"
            class="flex items-center gap-2 overflow-hidden group cursor-pointer"
            :title="isCollapsed ? (currentUser?.name || 'Profil Akun') : ''"
          >
            <img
              v-if="currentUser?.avatar_url && !avatarLoadError"
              :src="currentUser.avatar_url"
              :alt="currentUser?.name || 'User'"
              @error="avatarLoadError = true"
              class="w-7 h-7 rounded-full object-cover border border-slate-200 dark:border-slate-700 flex-shrink-0"
            />
            <span
              v-else
              class="w-7 h-7 rounded-full bg-gradient-to-br from-[#005851] to-[#00A99D] text-white text-[10.5px] font-bold tracking-tight flex items-center justify-center border border-[#00A99D]/40 flex-shrink-0 select-none"
              aria-hidden="true"
            >
              {{ userInitials }}
            </span>
            <div v-if="!isCollapsed" class="overflow-hidden text-left leading-tight">
              <span class="block text-xs font-semibold text-slate-800 dark:text-slate-100 group-hover:text-slate-950 dark:group-hover:text-white truncate">
                {{ currentUser?.name || 'Administrator' }}
              </span>
              <span class="block text-[10px] text-[#005851] dark:text-[#4fd1c5] font-medium truncate">
                {{ currentUser?.roles?.[0] || 'Superadmin' }}
              </span>
            </div>
          </a>

          <button
            v-if="!isCollapsed"
            type="button"
            @click="handleLogout"
            class="p-1.5 rounded-md text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition-colors cursor-pointer"
            title="Keluar dari sesi"
          >
            <LogOut class="w-4 h-4" />
          </button>
        </div>
      </div>

    </aside>

    <!-- Floating Collapsed Tooltip via Teleport (never clipped by overflow-y-auto) -->
    <Teleport to="body">
      <div
        v-if="isCollapsed && hoveredTooltip"
        class="fixed z-[80] -translate-y-1/2 px-2.5 py-1 bg-slate-900 dark:bg-slate-800 text-white text-[11px] font-medium rounded-md shadow-xl border border-slate-700 whitespace-nowrap pointer-events-none"
        :style="{ top: `${hoveredTooltip.top}px`, left: `${hoveredTooltip.left}px` }"
      >
        {{ hoveredTooltip.label }}
      </div>
    </Teleport>
  </div>
</template>
