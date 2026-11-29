/**
 * Pure formatting, filtering, and radar geometry helpers for live West Java
 * ADS-B flights and Sunda Strait / Java Sea AIS + TANGKAP vessel tracking.
 */

const CARDINAL_HEADINGS = ['U', 'TL', 'T', 'TG', 'S', 'BD', 'B', 'BL'];
const EARTH_RADIUS_KM = 6371.0;

/**
 * Filter live West Java flights by scope/zone ('all' | 'near_wilker' | 'transit' | 'international' | 'domestic')
 * and free-text query across callsign, registration, airline, aircraft model, or airport.
 */
export const filterWestJavaFlights = (flights = [], { zone = 'all', query = '' } = {}) => {
  const list = Array.isArray(flights) ? flights : [];
  const needle = String(query || '').trim().toLowerCase();

  return list.filter((flight) => {
    if (!flight) return false;

    const isNear = flight.phase === 'approach' || flight.phase === 'ground';
    if (zone === 'near_wilker' && !isNear) return false;
    if (zone === 'transit' && isNear) return false;
    if (zone === 'international' && flight.scope !== 'international') return false;
    if (zone === 'domestic' && flight.scope === 'international') return false;

    if (!needle) return true;

    const haystack = [
      flight.callsign,
      flight.registration,
      flight.airline,
      flight.aircraft_type,
      flight.aircraft_desc,
      flight.nearest_airport_code,
      flight.nearest_airport_name,
      flight.scope_label,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();

    return haystack.includes(needle);
  });
};

/**
 * Filter live AIS and TANGKAP port vessels by zone/source
 * ('all' | 'ais_live' | 'port_mdh' | 'high_risk' | 'west_java_corridor' | 'java_sea')
 * and search query across ship name, MMSI, IMO, registration_no, origin, destination, or nearest port.
 */
export const filterJavaVessels = (vessels = [], { zone = 'all', query = '' } = {}) => {
  const list = Array.isArray(vessels) ? vessels : [];
  const needle = String(query || '').trim().toLowerCase();

  return list.filter((vessel) => {
    if (!vessel) return false;

    const sourceType = vessel.source_type || 'ais_live';
    const riskLevel = String(vessel.risk_level || '').toLowerCase();
    const isHighRisk = riskLevel === 'merah' || riskLevel === 'kuning' || riskLevel === 'high';
    const inCorridor = Boolean(vessel.in_west_java_corridor);

    if (zone === 'ais_live' && sourceType !== 'ais_live') return false;
    if (zone === 'port_mdh' && sourceType !== 'tangkap_mdh') return false;
    if (zone === 'high_risk' && !isHighRisk) return false;
    if (zone === 'west_java_corridor' && !inCorridor) return false;
    if (zone === 'java_sea' && inCorridor) return false;

    if (!needle) return true;

    const haystack = [
      vessel.name,
      vessel.mmsi,
      vessel.imo,
      vessel.registration_no,
      vessel.callsign,
      vessel.origin,
      vessel.destination,
      vessel.vessel_type,
      vessel.nearest_port_code,
      vessel.nearest_port_name,
      vessel.source_label,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();

    return haystack.includes(needle);
  });
};

/**
 * Format barometric altitude in feet or ground status cleanly in Indonesian.
 */
export const formatAltitudeFt = (altitudeFt, onGround = false) => {
  if (onGround) return 'Di Darat';
  const num = Number(altitudeFt || 0);
  if (!Number.isFinite(num) || num <= 0) return '-';
  return `${Math.round(num).toLocaleString('id-ID')} ft`;
};

/**
 * Format ground speed in km/h.
 */
export const formatSpeedKmh = (speedKmh, speedKts = 0) => {
  const kmh = Number(speedKmh || 0);
  if (Number.isFinite(kmh) && kmh > 0) {
    return `${Math.round(kmh).toLocaleString('id-ID')} km/j`;
  }
  const kts = Number(speedKts || 0);
  if (Number.isFinite(kts) && kts > 0) {
    return `${Math.round(kts * 1.852).toLocaleString('id-ID')} km/j`;
  }
  return '0 km/j';
};

/**
 * Format maritime vessel speed in knots.
 */
export const formatKnots = (speedKts = 0) => {
  const num = Number(speedKts || 0);
  if (!Number.isFinite(num) || num <= 0) return '0.0 kts';
  return `${num.toFixed(1)} kts`;
};

/**
 * Format age in minutes since last AIS report.
 */
export const formatSeenMinutesAgo = (mins = 0) => {
  const n = Math.max(0, Math.round(Number(mins || 0)));
  if (n <= 0) return 'Baru saja';
  return `${n} mnt lalu`;
};

/**
 * Convert a 0..359 track degree into an 8-wind Indonesian compass direction.
 */
export const getHeadingCardinal = (trackDeg = 0) => {
  const num = Number(trackDeg);
  const norm = Number.isFinite(num) ? ((num % 360) + 360) % 360 : 0;
  return CARDINAL_HEADINGS[Math.round(norm / 45) % 8];
};

/**
 * Project a geographic coordinate forward along bearingDeg for distanceKm using spherical Earth math.
 * Returns [lng, lat] for GeoJSON LineString compatibility.
 */
export const projectDestinationPoint = (lat, lng, bearingDeg = 0, distanceKm = 10) => {
  const lat1 = (Number(lat) * Math.PI) / 180;
  const lng1 = (Number(lng) * Math.PI) / 180;
  const brng = (Number(bearingDeg) * Math.PI) / 180;
  const d = Number(distanceKm) / EARTH_RADIUS_KM;

  const lat2 = Math.asin(
    Math.sin(lat1) * Math.cos(d) + Math.cos(lat1) * Math.sin(d) * Math.cos(brng)
  );
  const lng2 = lng1 + Math.atan2(
    Math.sin(brng) * Math.sin(d) * Math.cos(lat1),
    Math.cos(d) - Math.sin(lat1) * Math.sin(lat2)
  );

  return [
    Number(((lng2 * 180) / Math.PI).toFixed(6)),
    Number(((lat2 * 180) / Math.PI).toFixed(6)),
  ];
};

/**
 * Build closed GeoJSON polygon ring coordinates [[lng, lat], ...] for a geodesic circle of radiusKm.
 */
export const buildCirclePolygonCoords = (lat, lng, radiusKm, steps = 48) => {
  const ring = [];
  const count = Math.max(12, Number(steps) || 48);
  for (let i = 0; i <= count; i++) {
    const angle = (i / count) * 360;
    ring.push(projectDestinationPoint(lat, lng, angle, radiusKm));
  }
  return ring;
};

/**
 * Normalize a target lat/lng into a percentage position (xPct, yPct in [8..92]) inside the polar mini-radar scope
 * using exact spherical Haversine distance and true forward bearing.
 */
export const computePolarBlipPosition = (
  lat,
  lng,
  centerLat = -6.74,
  centerLng = 107.68,
  maxRangeKm = 180
) => {
  const numLat = Number(lat);
  const numLng = Number(lng);
  if (!Number.isFinite(numLat) || !Number.isFinite(numLng)) {
    return { xPct: 50, yPct: 50, distanceKm: 0, inRange: true };
  }

  const lat1 = (Number(centerLat) * Math.PI) / 180;
  const lat2 = (numLat * Math.PI) / 180;
  const dLat = lat2 - lat1;
  const dLng = ((numLng - Number(centerLng)) * Math.PI) / 180;
  const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;
  const distKm = 2 * EARTH_RADIUS_KM * Math.asin(Math.min(1, Math.sqrt(a)));
  const angle = Math.atan2(
    Math.sin(dLng) * Math.cos(lat2),
    Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng)
  );
  const inRange = distKm <= maxRangeKm;
  const clampedR = Math.min(43, (distKm / Math.max(1, maxRangeKm)) * 42);

  const rawX = 50 + clampedR * Math.sin(angle);
  const rawY = 50 - clampedR * Math.cos(angle);

  return {
    xPct: Number(Math.max(8, Math.min(92, rawX)).toFixed(2)),
    yPct: Number(Math.max(8, Math.min(92, rawY)).toFixed(2)),
    distanceKm: Math.round(distKm),
    inRange,
  };
};
