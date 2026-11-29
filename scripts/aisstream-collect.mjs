#!/usr/bin/env node
import fs from 'fs';
import path from 'path';
import tls from 'tls';
import crypto from 'crypto';
import dns from 'dns';

dns.setDefaultResultOrder('ipv4first');

const args = process.argv.slice(2);
const getArg = (prefix, fallback) => {
  const hit = args.find((a) => a.startsWith(prefix));
  return hit ? hit.slice(prefix.length) : fallback;
};

const apiKey = (process.env.AISSTREAM_API_KEY || '').trim();
const durationSec = Math.max(10, Math.min(55, Number(getArg('--duration=', '28')) || 28));
const outPath = path.resolve(getArg('--out=', 'storage/app/ais_java_vessels.json'));

if (!apiKey) {
  console.error(JSON.stringify({ ok: false, error: 'AISSTREAM_API_KEY missing' }));
  process.exit(1);
}

const existingMap = new Map();
const nowSec = Math.floor(Date.now() / 1000);
const maxAgeSec = 1800; // Retain rolling 30-minute vessel state across collections

try {
  if (fs.existsSync(outPath)) {
    const prev = JSON.parse(fs.readFileSync(outPath, 'utf8'));
    if (Array.isArray(prev?.vessels)) {
      for (const v of prev.vessels) {
        if (v?.mmsi && Number(v.updated_unix || 0) >= nowSec - maxAgeSec) {
          existingMap.set(String(v.mmsi), v);
        }
      }
    }
  }
} catch {
  // ignore corrupted previous cache
}

const isValidAisCoord = (lat, lng) => (
  Number.isFinite(lat)
  && Number.isFinite(lng)
  && Math.abs(lat) <= 90
  && Math.abs(lng) <= 180
  && !(Math.abs(lat) < 0.0001 && Math.abs(lng) < 0.0001)
);

const isWithinIndonesianWaters = (lat, lng) => {
  if (!isValidAisCoord(lat, lng)) return false;
  if (lat < -11.20 || lat > 6.20 || lng < 94.80 || lng > 141.02) return false;
  // Exclude Singapore harbor & straits enclave
  if (lat >= 1.23 && lat <= 1.48 && lng >= 103.58 && lng <= 104.10) return false;
  // Exclude Peninsular Malaysia
  if ((lat >= 1.35 && lat <= 6.30 && lng >= 100.0 && lng <= 104.40) || (lat >= 4.40 && lat <= 6.30 && lng >= 99.50 && lng <= 100.0)) return false;
  // Exclude Sarawak / Brunei / Sabah
  if ((lat >= 1.45 && lng >= 110.10 && lng <= 114.95 && (lng < 114.20 || lat >= 3.20)) || (lat >= 4.25 && lng >= 114.95 && lng <= 119.50)) return false;
  // Exclude Southern Philippines (keeps Pulau Miangas)
  if (lat >= 4.65 && lng >= 119.20 && lng <= 126.30) return false;
  // Exclude Timor-Leste
  if (lat >= -9.50 && lat <= -8.10 && lng >= 125.05 && lng <= 127.35) return false;
  return true;
};

const mergeVessel = (mmsi, patch) => {
  const cur = existingMap.get(mmsi) || { mmsi };
  const nowUnix = Math.floor(Date.now() / 1000);
  existingMap.set(mmsi, {
    ...cur,
    ...patch,
    mmsi,
    position_unix: patch.position_unix || cur.position_unix || nowUnix,
    updated_unix: patch.position_unix || cur.position_unix || nowUnix,
  });
};

const extractVesselPatch = (msg) => {
  const meta = msg?.MetaData || {};
  const mmsi = String(meta.MMSI || meta.MMSI_String || '').trim();
  if (!mmsi) return null;

  const existing = existingMap.get(mmsi);
  const patch = {};
  const metaName = String(meta.ShipName || '').trim();
  if (metaName) patch.name = metaName;

  const type = msg?.MessageType;
  const body = msg?.Message?.[type] || {};
  const isPositionReport = (
    type === 'PositionReport'
    || type === 'StandardClassBPositionReport'
    || type === 'ExtendedClassBPositionReport'
  );

  if (isPositionReport) {
    const bodyLat = Number(body.Latitude);
    const bodyLng = Number(body.Longitude);
    const metaLat = Number(meta.latitude);
    const metaLng = Number(meta.longitude);

    if (isValidAisCoord(bodyLat, bodyLng)) {
      patch.lat = Number(bodyLat.toFixed(6));
      patch.lng = Number(bodyLng.toFixed(6));
      patch.position_unix = Math.floor(Date.now() / 1000);
    } else if (isValidAisCoord(metaLat, metaLng)) {
      patch.lat = Number(metaLat.toFixed(6));
      patch.lng = Number(metaLng.toFixed(6));
      patch.position_unix = Math.floor(Date.now() / 1000);
    }

    if (Number.isFinite(Number(body.Sog)) && Number(body.Sog) < 102.3) {
      patch.speed_kts = Number(Number(body.Sog).toFixed(1));
    }
    if (Number.isFinite(Number(body.Cog)) && Number(body.Cog) < 360) {
      patch.course_deg = Math.round(((Number(body.Cog) % 360) + 360) % 360);
    }
    if (Number.isFinite(Number(body.TrueHeading)) && Number(body.TrueHeading) < 360) {
      patch.heading_deg = Math.round(Number(body.TrueHeading));
    }
    if (Number.isFinite(Number(body.NavigationalStatus))) {
      patch.nav_status = Number(body.NavigationalStatus);
    }
    if (typeof body.Name === 'string' && body.Name.trim()) {
      patch.name = body.Name.trim();
    }
  } else if (!existing || !isValidAisCoord(Number(existing.lat), Number(existing.lng))) {
    const metaLat = Number(meta.latitude);
    const metaLng = Number(meta.longitude);
    if (isValidAisCoord(metaLat, metaLng)) {
      patch.lat = Number(metaLat.toFixed(6));
      patch.lng = Number(metaLng.toFixed(6));
    }
  }

  if (type === 'ShipStaticData') {
    if (typeof body.Name === 'string' && body.Name.trim()) patch.name = body.Name.trim();
    if (typeof body.CallSign === 'string' && body.CallSign.trim()) patch.callsign = body.CallSign.trim();
    if (Number.isFinite(Number(body.ImoNumber)) && Number(body.ImoNumber) > 0) patch.imo = String(body.ImoNumber);
    if (typeof body.Destination === 'string' && body.Destination.trim()) {
      patch.destination = body.Destination.replace(/@+/g, '').trim();
    }
    if (Number.isFinite(Number(body.Type))) patch.ship_type_code = Number(body.Type);
  }

  return { mmsi, patch };
};

let finished = false;
let upgraded = false;
let recvBuf = Buffer.alloc(0);
let msgCount = 0;

const finishAndSave = (errMsg = null) => {
  if (finished) return;
  finished = true;
  try { sock.destroy(); } catch {}

  const vessels = [...existingMap.values()].filter((v) =>
    isWithinIndonesianWaters(Number(v.lat), Number(v.lng))
  );

  fs.mkdirSync(path.dirname(outPath), { recursive: true });
  fs.writeFileSync(
    outPath,
    JSON.stringify(
      {
        provider: 'AISStream',
        collected_unix: Math.floor(Date.now() / 1000),
        messages_received: msgCount,
        error: errMsg,
        vessels,
      },
      null,
      2
    )
  );

  console.log(JSON.stringify({ ok: !errMsg, messages: msgCount, vessels: vessels.length, error: errMsg }));
  process.exit(0);
};

const sendWsFrame = (sockRef, text) => {
  const payload = Buffer.from(text, 'utf8');
  const mask = crypto.randomBytes(4);
  let header;
  if (payload.length < 126) {
    header = Buffer.from([0x81, 0x80 | payload.length]);
  } else {
    header = Buffer.alloc(4);
    header[0] = 0x81;
    header[1] = 0x80 | 126;
    header.writeUInt16BE(payload.length, 2);
  }
  const masked = Buffer.alloc(payload.length);
  for (let i = 0; i < payload.length; i++) masked[i] = payload[i] ^ mask[i % 4];
  sockRef.write(Buffer.concat([header, mask, masked]));
};

const sock = tls.connect(443, 'stream.aisstream.io', { servername: 'stream.aisstream.io' }, () => {
  const wsKey = crypto.randomBytes(16).toString('base64');
  sock.write(
    'GET /v0/stream HTTP/1.1\r\n' +
    'Host: stream.aisstream.io\r\n' +
    'Upgrade: websocket\r\n' +
    'Connection: Upgrade\r\n' +
    `Sec-WebSocket-Key: ${wsKey}\r\n` +
    'Sec-WebSocket-Version: 13\r\n\r\n'
  );
});

sock.on('data', (chunk) => {
  recvBuf = Buffer.concat([recvBuf, chunk]);
  if (!upgraded) {
    const hdrEnd = recvBuf.indexOf('\r\n\r\n');
    if (hdrEnd === -1) return;
    const statusLine = recvBuf.slice(0, hdrEnd).toString().split('\r\n')[0] || '';
    if (!statusLine.includes('101')) {
      finishAndSave(`Handshake ditolak: ${statusLine}`);
      return;
    }
    recvBuf = recvBuf.slice(hdrEnd + 4);
    upgraded = true;

    // 4-sector bounding boxes covering all sovereign Indonesian archipelagic waters (Sabang to Merauke)
    sendWsFrame(
      sock,
      JSON.stringify({
        APIKey: apiKey,
        BoundingBoxes: [
          [[-6.5, 94.8], [6.0, 105.5]],    // Sumatera, Selat Malaka, Kepri, Natuna
          [[-11.2, 104.5], [-4.5, 119.5]], // Selat Sunda, Laut Jawa, Kalimantan, Bali, NTB
          [[-11.2, 119.5], [5.6, 131.0]],  // Selat Makassar, Sulawesi, NTT, Laut Banda, Maluku
          [[-11.0, 131.0], [1.5, 141.02]], // Papua Barat, Laut Arafura, Jayapura, Merauke
        ],
      })
    );
  }

  while (upgraded && recvBuf.length >= 2) {
    const b1 = recvBuf[0];
    const b2 = recvBuf[1];
    let len = b2 & 0x7f;
    let offset = 2;
    if (len === 126) {
      if (recvBuf.length < 4) break;
      len = recvBuf.readUInt16BE(2);
      offset = 4;
    } else if (len === 127) {
      if (recvBuf.length < 10) break;
      len = Number(recvBuf.readBigUInt64BE(2));
      offset = 10;
    }
    if (recvBuf.length < offset + len) break;

    const payload = recvBuf.slice(offset, offset + len);
    recvBuf = recvBuf.slice(offset + len);
    const opcode = b1 & 0x0f;

    if (opcode === 8) {
      finishAndSave(null);
      return;
    }
    if (opcode === 1 || opcode === 2) {
      msgCount++;
      try {
        const parsed = JSON.parse(payload.toString('utf8'));
        if (parsed?.error || parsed?.Error) {
          finishAndSave(String(parsed.error || parsed.Error));
          return;
        }
        const extracted = extractVesselPatch(parsed);
        if (extracted) {
          mergeVessel(extracted.mmsi, extracted.patch);
        }
      } catch {
        // skip malformed packet
      }
    }
  }
});

sock.on('error', (err) => finishAndSave(err.message));
setTimeout(() => finishAndSave(null), durationSec * 1000);
