/**
 * Pure formatting and filtering helpers for live West Java ADS-B flight radar data.
 */

const CARDINAL_HEADINGS = ['U', 'TL', 'T', 'TG', 'S', 'BD', 'B', 'BL'];

/**
 * Filter live West Java flights by airspace zone ('all' | 'near_wilker' | 'transit')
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

    if (!needle) return true;

    const haystack = [
      flight.callsign,
      flight.registration,
      flight.airline,
      flight.aircraft_type,
      flight.aircraft_desc,
      flight.nearest_airport_code,
      flight.nearest_airport_name,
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
 * Convert a 0..359 track degree into an 8-wind Indonesian compass direction.
 */
export const getHeadingCardinal = (trackDeg = 0) => {
  const num = Number(trackDeg);
  const norm = Number.isFinite(num) ? ((num % 360) + 360) % 360 : 0;
  return CARDINAL_HEADINGS[Math.round(norm / 45) % 8];
};

/**
 * Filter live AIS vessels by corridor zone ('all' | 'west_java_corridor' | 'java_sea')
 * and search query across ship name, MMSI, IMO, destination, or nearest port.
 */
export const filterJavaVessels = (vessels = [], { zone = 'all', query = '' } = {}) => {
  const list = Array.isArray(vessels) ? vessels : [];
  const needle = String(query || '').trim().toLowerCase();

  return list.filter((vessel) => {
    if (!vessel) return false;

    const inCorridor = Boolean(vessel.in_west_java_corridor);
    if (zone === 'west_java_corridor' && !inCorridor) return false;
    if (zone === 'java_sea' && inCorridor) return false;

    if (!needle) return true;

    const haystack = [
      vessel.name,
      vessel.mmsi,
      vessel.imo,
      vessel.callsign,
      vessel.destination,
      vessel.vessel_type,
      vessel.nearest_port_code,
      vessel.nearest_port_name,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();

    return haystack.includes(needle);
  });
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
