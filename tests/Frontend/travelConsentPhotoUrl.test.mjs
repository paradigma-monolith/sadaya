import test from 'node:test';
import assert from 'node:assert/strict';
import { resolveTravelConsentPhotoUrl } from '../../resources/js/Pages/TravelConsent/utils/photoUrl.js';

test('resolveTravelConsentPhotoUrl resolves relative Simply and Sadaya storage paths', () => {
  assert.equal(
    resolveTravelConsentPhotoUrl('uploads/travel_consent/geotagging/1793002619_abc.jpeg'),
    '/storage/uploads/travel_consent/geotagging/1793002619_abc.jpeg'
  );
  assert.equal(
    resolveTravelConsentPhotoUrl({ path: 'uploads/travel_consent/geotagging/1794296511_xyz.jpg' }),
    '/storage/uploads/travel_consent/geotagging/1794296511_xyz.jpg'
  );
  assert.equal(
    resolveTravelConsentPhotoUrl({ url: '/storage/aircraft_inspections/photo.jpg', path: 'aircraft_inspections/photo.jpg' }),
    '/storage/aircraft_inspections/photo.jpg'
  );
  assert.equal(
    resolveTravelConsentPhotoUrl('inspections/ships/test.png'),
    '/storage/inspections/ships/test.png'
  );
  assert.equal(
    resolveTravelConsentPhotoUrl('https://simply.bkkbandung.net/uploads/travel_consent/geotagging/a.jpg'),
    'https://simply.bkkbandung.net/uploads/travel_consent/geotagging/a.jpg'
  );
  assert.equal(resolveTravelConsentPhotoUrl(''), '');
  assert.equal(resolveTravelConsentPhotoUrl(null), '');
});
