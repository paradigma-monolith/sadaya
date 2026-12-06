import test from 'node:test';
import assert from 'node:assert/strict';
import {
  parseInspectorNames,
  formatInspectorNames,
  filterDukEmployees,
  syncInspectorTtdEntries,
} from '../../resources/js/Pages/SanitasiLingkungan/utils.js';

test('parseInspectorNames splits semicolon or pipe without breaking title commas', () => {
  const parsed = parseInspectorNames('SIRA ELKO, S.K.M, M.K.M.; LISDA DARYATI | WARTONI, SKM, MPH');
  assert.deepEqual(parsed, [
    'SIRA ELKO, S.K.M, M.K.M.',
    'LISDA DARYATI',
    'WARTONI, SKM, MPH',
  ]);
  assert.deepEqual(parseInspectorNames(''), []);
  assert.deepEqual(parseInspectorNames(null), []);
});

test('formatInspectorNames joins inspector entries cleanly with semicolon', () => {
  const formatted = formatInspectorNames([
    { nama: 'SIRA ELKO, S.K.M, M.K.M.', nip: '198304062008121003', ttd: '' },
    { nama: 'LISDA DARYATI', nip: '199005252012122001', ttd: '' },
  ]);
  assert.equal(formatted, 'SIRA ELKO, S.K.M, M.K.M.; LISDA DARYATI');
});

test('filterDukEmployees filters by name or NIP while excluding already selected inspectors', () => {
  const duk = [
    { id_data_pegawai: 35, nama: 'SIRA ELKO, S.K.M, M.K.M.', nip: '198304062008121003' },
    { id_data_pegawai: 63, nama: 'LISDA DARYATI', nip: '199005252012122001' },
    { id_data_pegawai: 4, nama: 'WARTONI, SKM, MPH', nip: '197606191999031001' },
  ];

  const byNip = filterDukEmployees(duk, '19900525', []);
  assert.equal(byNip.length, 1);
  assert.equal(byNip[0].nama, 'LISDA DARYATI');

  const remaining = filterDukEmployees(duk, '', ['LISDA DARYATI']);
  assert.equal(remaining.length, 2);
  assert.ok(remaining.every((row) => row.nama !== 'LISDA DARYATI'));
});

test('syncInspectorTtdEntries keeps each inspector TTD isolated when adding or removing', () => {
  const duk = [
    { id_data_pegawai: 35, nama: 'SIRA ELKO, S.K.M, M.K.M.', nip: '198304062008121003' },
    { id_data_pegawai: 63, nama: 'LISDA DARYATI', nip: '199005252012122001' },
  ];

  const initial = [
    { id_data_pegawai: 35, nama: 'SIRA ELKO, S.K.M, M.K.M.', nip: '198304062008121003', ttd: 'data:image/png;base64,AAA' },
  ];
  const withSecond = syncInspectorTtdEntries(initial, 'LISDA DARYATI', duk);
  assert.equal(withSecond.length, 2);
  assert.equal(withSecond[0].ttd, 'data:image/png;base64,AAA');
  assert.equal(withSecond[1].nama, 'LISDA DARYATI');
  assert.equal(withSecond[1].nip, '199005252012122001');
  assert.equal(withSecond[1].ttd, '');
});
