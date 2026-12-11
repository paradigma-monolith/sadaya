import test from 'node:test';
import assert from 'node:assert/strict';
import {
  BERHIAS_CRITERIA,
  BERHIAS_OFFICE_OPTIONS,
  BERHIAS_TARGET_PERCENT,
  createDefaultChecklist,
  calculateBerhiasSummary,
  validateBerhiasChecklist,
  summarizeFollowUps,
} from '../../resources/js/utils/berhiasUtils.js';

test('BERHIAS_CRITERIA matches all 10 official inspection criteria and target is 90%', () => {
  assert.equal(BERHIAS_TARGET_PERCENT, 90);
  assert.equal(BERHIAS_CRITERIA.length, 10);
  assert.equal(BERHIAS_CRITERIA[0].no, 1);
  assert.equal(BERHIAS_CRITERIA[0].aspek, 'Lantai dan jalur berjalan');
  assert.equal(BERHIAS_CRITERIA[9].no, 10);
  assert.equal(BERHIAS_CRITERIA[9].aspek, 'Keselamatan dan kerapian umum');
});

test('calculateBerhiasSummary excludes TB criteria and computes percentage accurately', () => {
  const checklist = createDefaultChecklist();
  // 8 criteria = 2 (16 pts), 1 criterion = 1 (1 pt), 1 criterion = TB (excluded)
  checklist[0].skor = '2';
  checklist[1].skor = '2';
  checklist[2].skor = '2';
  checklist[3].skor = '2';
  checklist[4].skor = '2';
  checklist[5].skor = '2';
  checklist[6].skor = '2';
  checklist[7].skor = '2';
  checklist[8].skor = '1';
  checklist[9].skor = 'TB';
  checklist[9].catatan = 'Tidak ada panel khusus di ruang arsip luar';

  const summary = calculateBerhiasSummary(checklist);
  assert.equal(summary.kriteria_berlaku, 9);
  assert.equal(summary.skor_diperoleh, 17);
  assert.equal(summary.skor_maksimum, 18);
  assert.equal(summary.nilai_persen, 94.44);
  assert.equal(summary.target_tercapai, true);
});

test('calculateBerhiasSummary handles all-TB and below-90% thresholds safely', () => {
  const allTb = createDefaultChecklist().map((item) => ({
    ...item,
    skor: 'TB',
    catatan: 'Area renovasi',
  }));
  const zeroSummary = calculateBerhiasSummary(allTb);
  assert.equal(zeroSummary.kriteria_berlaku, 0);
  assert.equal(zeroSummary.skor_maksimum, 0);
  assert.equal(zeroSummary.nilai_persen, 0);
  assert.equal(zeroSummary.target_tercapai, false);

  const partial = createDefaultChecklist().map((item, idx) => ({
    ...item,
    skor: idx < 8 ? '2' : '0',
  }));
  const partialSummary = calculateBerhiasSummary(partial);
  assert.equal(partialSummary.kriteria_berlaku, 10);
  assert.equal(partialSummary.skor_diperoleh, 16);
  assert.equal(partialSummary.skor_maksimum, 20);
  assert.equal(partialSummary.nilai_persen, 80);
  assert.equal(partialSummary.target_tercapai, false);
});

test('validateBerhiasChecklist requires catatan reason when score is TB', () => {
  const checklist = createDefaultChecklist();
  checklist[5].skor = 'TB';
  checklist[5].catatan = '   ';

  const errors = validateBerhiasChecklist(checklist);
  assert.equal(errors.length, 1);
  assert.equal(errors[0].no, 6);

  checklist[5].catatan = 'Area pos tidak memiliki pantry';
  assert.deepEqual(validateBerhiasChecklist(checklist), []);
});

test('summarizeFollowUps counts open, in-progress, and done follow-up rows', () => {
  const counts = summarizeFollowUps([
    { kriteria_area: '4. Tempat sampah', tindakan_perbaikan: 'Tambah tempat sampah', status: 'Belum ditindaklanjuti' },
    { kriteria_area: '7. Toilet', tindakan_perbaikan: 'Isi ulang sabun', status: 'Dalam proses' },
    { kriteria_area: '8. Ventilasi', tindakan_perbaikan: 'Servis exhaust', status: 'Selesai' },
  ]);

  assert.deepEqual(counts, {
    total: 3,
    belum: 1,
    proses: 1,
    selesai: 1,
    terbuka: 2,
  });
});

test('BERHIAS_OFFICE_OPTIONS includes Induk and Wilker entries', () => {
  assert.equal(BERHIAS_OFFICE_OPTIONS.length, 7);
  assert.equal(BERHIAS_OFFICE_OPTIONS.filter((o) => o.is_induk).length, 1);
  assert.equal(BERHIAS_OFFICE_OPTIONS.filter((o) => !o.is_induk).length, 6);
});
