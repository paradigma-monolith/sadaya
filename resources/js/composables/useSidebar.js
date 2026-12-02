import { ref } from 'vue';

const readJsonStorage = (key, fallback = {}) => {
  if (typeof window === 'undefined' || typeof localStorage === 'undefined') {
    return { ...fallback };
  }
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return { ...fallback };
    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === 'object' ? { ...fallback, ...parsed } : { ...fallback };
  } catch {
    return { ...fallback };
  }
};

const writeJsonStorage = (key, value) => {
  if (typeof localStorage === 'undefined') return;
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {}
};

const isOpen = ref(false); // Mobile drawer open state
const isCollapsed = ref(false); // Desktop compact width state
const openSections = ref(readJsonStorage('sadaya_sidebar_sections', {}));
const openSubMenus = ref(readJsonStorage('sadaya_sidebar_submenus', { TANGKAP: true }));

if (typeof window !== 'undefined' && typeof localStorage !== 'undefined') {
  const savedCollapsed = localStorage.getItem('hybrid_sidebar_collapsed');
  if (savedCollapsed !== null) {
    isCollapsed.value = savedCollapsed === 'true';
  }
}

export function useSidebar() {
  const toggleCollapse = () => {
    isCollapsed.value = !isCollapsed.value;
    if (typeof localStorage !== 'undefined') {
      localStorage.setItem('hybrid_sidebar_collapsed', isCollapsed.value.toString());
    }
  };

  const setSectionOpen = (key, value, persist = true) => {
    openSections.value[key] = !!value;
    if (persist) {
      writeJsonStorage('sadaya_sidebar_sections', openSections.value);
    }
  };

  const setSubMenuOpen = (name, value, persist = true) => {
    openSubMenus.value[name] = !!value;
    if (persist) {
      writeJsonStorage('sadaya_sidebar_submenus', openSubMenus.value);
    }
  };

  const setAllMenusOpen = (sectionKeys = [], subMenuNames = [], value = true, persist = true) => {
    const target = !!value;
    const nextSections = { ...openSections.value };
    for (const key of sectionKeys) {
      if (key) nextSections[key] = target;
    }
    openSections.value = nextSections;

    const nextSubMenus = { ...openSubMenus.value };
    for (const name of subMenuNames) {
      if (name) nextSubMenus[name] = target;
    }
    openSubMenus.value = nextSubMenus;

    if (persist) {
      writeJsonStorage('sadaya_sidebar_sections', openSections.value);
      writeJsonStorage('sadaya_sidebar_submenus', openSubMenus.value);
    }
  };

  const toggleOpen = () => {
    isOpen.value = !isOpen.value;
  };

  const closeMobile = () => {
    isOpen.value = false;
  };

  const openMobile = () => {
    isOpen.value = true;
  };

  return {
    isOpen,
    isCollapsed,
    openSections,
    openSubMenus,
    setSectionOpen,
    setSubMenuOpen,
    setAllMenusOpen,
    toggleCollapse,
    toggleOpen,
    closeMobile,
    openMobile,
  };
}
