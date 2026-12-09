import test from 'node:test';
import assert from 'node:assert/strict';
import { buildPublicUrl, generateQrDataUrl, generateQrSvg } from '../../resources/js/utils/qrPoster.js';

test('qrPoster utility generates SVG, PNG data URL, and resolves URLs', async () => {
  const url = 'https://sadaya.bkkbandung.net/skrining-terintegrasi';
  assert.equal(buildPublicUrl(url), url);
  assert.equal(buildPublicUrl('/komorbid'), '/komorbid');

  const dataUrl = await generateQrDataUrl(url, 240);
  assert.match(dataUrl, /^data:image\/png;base64,/);

  const svg = await generateQrSvg(url);
  assert.match(svg, /<svg[\s\S]*<\/svg>/);
});
