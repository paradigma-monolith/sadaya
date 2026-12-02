import test from 'node:test';
import assert from 'node:assert/strict';
import {
  buildSurveyExportUrl,
  detectSurveyDatePreset,
  formatLocalDate,
  getSurveyDateRange,
} from '../../resources/js/composables/useSukmaSurveyFilters.js';

test('formatLocalDate formats local calendar date without timezone shift', () => {
  const sample = new Date(2026, 11, 2, 0, 15, 0); // Dec 2, 2026 00:15 local
  assert.equal(formatLocalDate(sample), '2026-12-02');
});

test('getSurveyDateRange & detectSurveyDatePreset resolve year, month, 30d, and custom ranges', () => {
  const now = new Date(2026, 11, 2, 14, 0, 0);

  const yearRange = getSurveyDateRange('year', now);
  assert.deepEqual(yearRange, { tanggal_awal: '2026-01-01', tanggal_akhir: '2026-12-02' });
  assert.equal(detectSurveyDatePreset(yearRange.tanggal_awal, yearRange.tanggal_akhir, now), 'year');

  const monthRange = getSurveyDateRange('month', now);
  assert.deepEqual(monthRange, { tanggal_awal: '2026-12-01', tanggal_akhir: '2026-12-02' });
  assert.equal(detectSurveyDatePreset(monthRange.tanggal_awal, monthRange.tanggal_akhir, now), 'month');

  const thirtyDays = getSurveyDateRange('30d', now);
  assert.deepEqual(thirtyDays, { tanggal_awal: '2026-11-02', tanggal_akhir: '2026-12-02' });
  assert.equal(detectSurveyDatePreset(thirtyDays.tanggal_awal, thirtyDays.tanggal_akhir, now), '30d');

  assert.equal(detectSurveyDatePreset('2026-05-01', '2026-05-31', now), null);
});

test('buildSurveyExportUrl serializes active filters cleanly', () => {
  assert.equal(
    buildSurveyExportUrl('/layanan-publik/ipak', {
      tanggal_awal: '2026-11-01',
      tanggal_akhir: '2026-11-30',
      unit_kerja: '13',
      search: ' vaksin ',
    }),
    '/layanan-publik/ipak/export?tanggal_awal=2026-11-01&tanggal_akhir=2026-11-30&unit_kerja=13&search=vaksin'
  );

  assert.equal(
    buildSurveyExportUrl('/layanan-publik/skm', {
      tanggal_awal: '',
      tanggal_akhir: '',
      unit_kerja: '',
      search: '   ',
    }),
    '/layanan-publik/skm/export'
  );
});
