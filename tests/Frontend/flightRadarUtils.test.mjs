import test from 'node:test';
import assert from 'node:assert/strict';
import {
  filterWestJavaFlights,
  filterJavaVessels,
  formatAltitudeFt,
  formatSpeedKmh,
  formatKnots,
  formatSeenMinutesAgo,
  getHeadingCardinal,
} from '../../resources/js/Pages/Inertia/components/flightRadarUtils.js';

const sampleFlights = [
  {
    hex: '8A026E',
    callsign: 'GIA172',
    registration: 'PK-GFM',
    airline: 'Garuda Indonesia',
    aircraft_type: 'B738',
    aircraft_desc: 'BOEING 737-800',
    nearest_airport_code: 'BDO',
    nearest_airport_name: 'Bandara Husein Sastranegara',
    phase: 'approach',
    altitude_ft: 4500,
    ground_speed_kmh: 390,
  },
  {
    hex: '8A0AB8',
    callsign: 'TNU151',
    registration: 'PK-TLM',
    airline: 'TransNusa',
    aircraft_type: 'A321',
    aircraft_desc: 'AIRBUS A-321',
    nearest_airport_code: 'KJT',
    nearest_airport_name: 'BIJB Kertajati',
    phase: 'transit',
    altitude_ft: 29000,
    ground_speed_kmh: 780,
  },
];

const sampleVessels = [
  {
    mmsi: '525110773',
    name: 'KSM 22',
    imo: '9876543',
    vessel_type: 'Kargo',
    destination: 'PATIMBAN',
    nearest_port_code: 'PTB',
    in_west_java_corridor: true,
  },
  {
    mmsi: '525209006',
    name: 'MV NUSANTARA',
    vessel_type: 'Tanker',
    destination: 'SEMARANG',
    nearest_port_code: 'CBN',
    in_west_java_corridor: false,
  },
];

test('filterWestJavaFlights filters by airspace zone and search query', () => {
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'all' }).length, 2);
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'near_wilker' }).length, 1);
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'transit' }).length, 1);

  const byReg = filterWestJavaFlights(sampleFlights, { query: 'PK-TLM' });
  assert.equal(byReg.length, 1);
  assert.equal(byReg[0].callsign, 'TNU151');

  const byAirline = filterWestJavaFlights(sampleFlights, { query: 'garuda' });
  assert.equal(byAirline.length, 1);
  assert.equal(byAirline[0].hex, '8A026E');
});

test('filterJavaVessels filters by maritime corridor and search query', () => {
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'all' }).length, 2);
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'west_java_corridor' }).length, 1);
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'java_sea' }).length, 1);

  const byDest = filterJavaVessels(sampleVessels, { query: 'patimban' });
  assert.equal(byDest.length, 1);
  assert.equal(byDest[0].mmsi, '525110773');
});

test('flightRadarUtils formats altitude, speed, knots, age, and heading cardinal cleanly', () => {
  assert.equal(formatAltitudeFt(0, true), 'Di Darat');
  assert.equal(formatAltitudeFt(13800, false), '13.800 ft');
  assert.equal(formatSpeedKmh(540, 290), '540 km/j');
  assert.equal(formatSpeedKmh(0, 200), '370 km/j');
  assert.equal(formatKnots(12.34), '12.3 kts');
  assert.equal(formatSeenMinutesAgo(0), 'Baru saja');
  assert.equal(formatSeenMinutesAgo(4), '4 mnt lalu');
  assert.equal(getHeadingCardinal(0), 'U');
  assert.equal(getHeadingCardinal(90), 'T');
  assert.equal(getHeadingCardinal(225), 'BD');
  assert.equal(getHeadingCardinal(355), 'U');
});
