/**
 * Curated BKK operational & expressive Live Chat stickers synced with App\Support\ChatStickerCatalog.
 */

export const CHAT_STICKERS = [
  { code: 'siap-laksana', group: 'koordinasi', emoji: '🫡', label: 'Siap Laksana', tone: 'teal' },
  { code: 'dokumen-clear', group: 'koordinasi', emoji: '📋', label: 'Dokumen Lengkap', tone: 'emerald' },
  { code: 'pesawat-clear', group: 'koordinasi', emoji: '✈️', label: 'Pesawat Clear', tone: 'sky' },
  { code: 'kapal-sandar', group: 'koordinasi', emoji: '🚢', label: 'Kapal Sandar', tone: 'teal' },
  { code: 'siaga-medis', group: 'koordinasi', emoji: '🩺', label: 'Siaga Medis', tone: 'indigo' },
  { code: 'cek-lapangan', group: 'koordinasi', emoji: '📍', label: 'Cek Lapangan', tone: 'amber' },
  { code: 'mohon-pantau', group: 'koordinasi', emoji: '👀', label: 'Mohon Pantau', tone: 'amber' },
  { code: 'on-the-way', group: 'koordinasi', emoji: '🚑', label: 'Dalam Perjalanan', tone: 'sky' },
  { code: 'urgent-cek', group: 'koordinasi', emoji: '🚨', label: 'Urgent / Segera', tone: 'rose' },

  { code: 'selesai-baik', group: 'ekspresi', emoji: '✅', label: 'Selesai Baik', tone: 'emerald' },
  { code: 'terima-kasih', group: 'ekspresi', emoji: '🙏', label: 'Terima Kasih', tone: 'teal' },
  { code: 'ok-sip', group: 'ekspresi', emoji: '👌', label: 'Oke Sip!', tone: 'emerald' },
  { code: 'jempol', group: 'ekspresi', emoji: '👍', label: 'Mantap', tone: 'sky' },
  { code: 'tepuk-tangan', group: 'ekspresi', emoji: '👏', label: 'Apresiasi', tone: 'amber' },
  { code: 'semangat', group: 'ekspresi', emoji: '💪', label: 'Semangat Tim', tone: 'indigo' },
  { code: 'salam-sehat', group: 'ekspresi', emoji: '💚', label: 'Salam Sehat', tone: 'emerald' },
  { code: 'kopi-siaga', group: 'ekspresi', emoji: '☕', label: 'Piket Siaga', tone: 'amber' },
  { code: 'target-tercapai', group: 'ekspresi', emoji: '🎯', label: 'Target Tercapai', tone: 'teal' },
];

const STICKER_MAP = new Map(CHAT_STICKERS.map((s) => [s.code, s]));

export function getChatSticker(code) {
  if (!code) return null;
  return STICKER_MAP.get(String(code)) || null;
}

export function formatAttachmentSize(bytes) {
  const num = Number(bytes || 0);
  if (!Number.isFinite(num) || num <= 0) return '0 B';
  if (num < 1024) return `${num} B`;
  if (num < 1024 * 1024) return `${Math.round(num / 1024)} KB`;
  return `${(num / (1024 * 1024)).toFixed(1)} MB`;
}
