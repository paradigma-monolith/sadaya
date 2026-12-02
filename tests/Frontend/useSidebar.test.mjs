import test from 'node:test';
import assert from 'node:assert/strict';
import { useSidebar } from '../../resources/js/composables/useSidebar.js';

test('setAllMenusOpen expands and collapses all section keys and submenus cleanly', () => {
  const { openSections, openSubMenus, setAllMenusOpen } = useSidebar();

  const sections = ['Surveilans & Penindakan', 'Alat Angkut & Barang', 'Kesehatan Lingkungan'];
  const subMenus = ['TANGKAP'];

  setAllMenusOpen(sections, subMenus, true, false);
  for (const key of sections) {
    assert.equal(openSections.value[key], true);
  }
  assert.equal(openSubMenus.value.TANGKAP, true);

  setAllMenusOpen(sections, subMenus, false, false);
  for (const key of sections) {
    assert.equal(openSections.value[key], false);
  }
  assert.equal(openSubMenus.value.TANGKAP, false);
});
