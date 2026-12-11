/**
 * Pure user-preference and effective-configuration helpers for FloatingChat.
 */

export const LIVE_CHAT_PREFS_STORAGE_KEY = 'sadaya:live_chat_prefs:v1';

export const DEFAULT_USER_CHAT_PREFS = {
  muted: null, // null = follow global sound_default_enabled; boolean = explicit override
  expanded: false,
  showTimestamps: 'default', // 'default' | 'show' | 'hide'
  enterToSend: true,
};

export const DEFAULT_SERVER_CHAT_CONFIG = {
  enabled: true,
  allow_send: true,
  allow_personal_chat: true,
  show_online_users: true,
  allow_attachments: true,
  allow_stickers: true,
  max_attachment_mb: 5,
  allowed_roles: [],
  title: 'Komunikasi Wilker BKK',
  channel_label: 'chat-channel',
  welcome_title: 'Koordinasi Induk & 6 Wilker BKK',
  welcome_message:
    'Pesan disiarkan instan ke seluruh petugas BKK Kelas I Bandung melalui Laravel Reverb.',
  history_limit: 50,
  max_message_length: 1000,
  polling_interval_sec: 4,
  show_timestamps: true,
  sound_default_enabled: true,
  can_view: true,
  can_send: true,
  can_moderate: false,
};

/**
 * Safely parse stored user Live Chat preferences, applying clean defaults.
 */
export function normalizeUserChatPrefs(raw) {
  if (!raw || typeof raw !== 'object') {
    return { ...DEFAULT_USER_CHAT_PREFS };
  }

  const ts = ['default', 'show', 'hide'].includes(raw.showTimestamps)
    ? raw.showTimestamps
    : 'default';

  return {
    muted: typeof raw.muted === 'boolean' ? raw.muted : null,
    expanded: Boolean(raw.expanded),
    showTimestamps: ts,
    enterToSend: typeof raw.enterToSend === 'boolean' ? raw.enterToSend : true,
  };
}

export function loadUserChatPrefs(storage = typeof localStorage !== 'undefined' ? localStorage : null) {
  if (!storage || typeof storage.getItem !== 'function') {
    return { ...DEFAULT_USER_CHAT_PREFS };
  }

  try {
    const raw = storage.getItem(LIVE_CHAT_PREFS_STORAGE_KEY);
    if (!raw) return { ...DEFAULT_USER_CHAT_PREFS };
    return normalizeUserChatPrefs(JSON.parse(raw));
  } catch {
    return { ...DEFAULT_USER_CHAT_PREFS };
  }
}

export function saveUserChatPrefs(prefs, storage = typeof localStorage !== 'undefined' ? localStorage : null) {
  const normalized = normalizeUserChatPrefs(prefs);
  if (!storage || typeof storage.setItem !== 'function') {
    return normalized;
  }

  try {
    storage.setItem(LIVE_CHAT_PREFS_STORAGE_KEY, JSON.stringify(normalized));
  } catch {
    // Ignore storage quota or private-mode failures
  }

  return normalized;
}

/**
 * Merge server config and personal preferences into resolved widget behavior.
 */
export function resolveEffectiveChatConfig(serverConfig, userPrefs) {
  const server = { ...DEFAULT_SERVER_CHAT_CONFIG, ...(serverConfig || {}) };
  const prefs = normalizeUserChatPrefs(userPrefs);

  const isMuted =
    prefs.muted !== null ? prefs.muted : !Boolean(server.sound_default_enabled);

  const showTimestamps =
    prefs.showTimestamps === 'show'
      ? true
      : prefs.showTimestamps === 'hide'
        ? false
        : Boolean(server.show_timestamps);

  const pollSec = Math.max(3, Math.min(60, Number(server.polling_interval_sec) || 4));
  const maxMessageLength = Math.max(
    100,
    Math.min(2000, Number(server.max_message_length) || 1000)
  );
  const maxAttachmentMb = Math.max(
    1,
    Math.min(20, Number(server.max_attachment_mb) || 5)
  );

  return {
    ...server,
    isMuted,
    showTimestamps,
    isExpanded: prefs.expanded,
    enterToSend: prefs.enterToSend,
    pollingIntervalMs: pollSec * 1000,
    maxMessageLength,
    maxAttachmentMb,
  };
}

/**
 * Filter active staff contact list by presence/thread scope and search query.
 */
export function filterChatContacts(contacts = [], filterMode = 'all', query = '') {
  const list = Array.isArray(contacts) ? contacts : [];
  const mode = String(filterMode || 'all').toLowerCase();
  const q = String(query || '').trim().toLowerCase();

  return list.filter((contact) => {
    if (!contact) return false;
    if (mode === 'online' && !contact.is_online) {
      return false;
    }
    if (mode === 'dm' && !(Number(contact.unread_count) > 0 || contact.last_message)) {
      return false;
    }
    if (!q) return true;
    return (
      String(contact.name || '').toLowerCase().includes(q) ||
      String(contact.jabatan || '').toLowerCase().includes(q) ||
      String(contact.tim_kerja || '').toLowerCase().includes(q) ||
      String(contact.lokasi_penempatan || '').toLowerCase().includes(q)
    );
  });
}
