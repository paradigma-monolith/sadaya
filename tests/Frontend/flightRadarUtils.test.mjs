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
  projectDestinationPoint,
  buildCirclePolygonCoords,
  computePolarBlipPosition,
} from '../../resources/js/Pages/Inertia/components/flightRadarUtils.js';

const sampleFlights = [
  {
    hex: '8A026E',
    callsign: 'GIA172',
    registration: 'PK-GFM',
    scope: 'domestic',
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
    hex: '76CD01',
    callsign: 'SIA952',
    registration: '9V-SJH',
    scope: 'international',
    airline: 'Singapore Airlines',
    aircraft_type: 'A359',
    aircraft_desc: 'AIRBUS A-350-900',
    nearest_airport_code: 'KJT',
    nearest_airport_name: 'BIJB Kertajati',
    phase: 'transit',
    altitude_ft: 33000,
    ground_speed_kmh: 880,
  },
];

const sampleVessels = [
  {
    mmsi: '525110773',
    name: 'KSM 22',
    imo: '9876543',
    source_type: 'ais_live',
    risk_level: 'normal',
    vessel_type: 'Kargo',
    destination: 'PATIMBAN',
    nearest_port_code: 'PTB',
    in_west_java_corridor: true,
  },
  {
    mmsi: 'MDH-99',
    name: 'MV SAMUDERA RAYA',
    registration_no: 'BKK-MDH-TEST-99',
    source_type: 'tangkap_mdh',
    risk_level: 'merah',
    vessel_type: 'Luar_negeri',
    origin: 'Singapura',
    nearest_port_code: 'PTB',
    in_west_java_corridor: true,
  },
];

test('filterWestJavaFlights filters by airspace zone, domestic/international scope, and query', () => {
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'all' }).length, 2);
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'near_wilker' }).length, 1);
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'transit' }).length, 1);
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'international' }).length, 1);
  assert.equal(filterWestJavaFlights(sampleFlights, { zone: 'domestic' }).length, 1);

  const byReg = filterWestJavaFlights(sampleFlights, { query: '9V-SJH' });
  assert.equal(byReg.length, 1);
  assert.equal(byReg[0].callsign, 'SIA952');

  const byAirline = filterWestJavaFlights(sampleFlights, { query: 'garuda' });
  assert.equal(byAirline.length, 1);
  assert.equal(byAirline[0].hex, '8A026E');
});

test('filterJavaVessels filters by source type, risk level, and search query', () => {
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'all' }).length, 2);
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'ais_live' }).length, 1);
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'port_mdh' }).length, 1);
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'high_risk' }).length, 1);
  assert.equal(filterJavaVessels(sampleVessels, { zone: 'west_java_corridor' }).length, 2);

  const byDest = filterJavaVessels(sampleVessels, { query: 'patimban' });
  assert.equal(byDest.length, 1);
  assert.equal(byDest[0].mmsi, '525110773');

  const byOrigin = filterJavaVessels(sampleVessels, { query: 'singapura' });
  assert.equal(byOrigin.length, 1);
  assert.equal(byOrigin[0].mmsi, 'MDH-99');
});

test('flightRadarUtils projects coordinates, circle polygons, and polar blips accurately', () => {
  const projected = projectDestinationPoint(-6.9, 107.6, 90, 50);
  assert.equal(projected.length, 2);
  assert.ok(projected[0] > 107.9 && projected[0] < 108.2);
  assert.ok(Math.abs(projected[1] - -6.9) < 0.05);

  const ring = buildCirclePolygonCoords(-6.9, 107.6, 25, 24);
  assert.equal(ring.length, 25);
  assert.deepEqual(ring[0], ring[ring.length - 1]);

  const centerBlip = computePolarBlipPosition(-6.74, 107.68, -6.74, 107.68, 175);
  assert.equal(centerBlip.xPct, 50);
  assert.equal(centerBlip.yPct, 50);

  const clampedEdge = computePolarBlipPosition(-9.0, 115.0, -6.74, 107.68, 175);
  assert.ok(clampedEdge.xPct >= 8 && clampedEdge.xPct <= 92);
  assert.ok(clampedEdge.yPct >= 8 && clampedEdge.yPct <= 92);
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
