import { ref } from 'vue';
import { isReverbEnabled } from '@/utils/reverbConfig';

const FEED_TTL_MS = 30000;

// Shared singleton notification state across Inertia page transitions
const notifications = ref([]);
const unreadCount = ref(0);
const isLoadingNotifications = ref(false);
let notificationsLastFetchedAt = 0;
let notificationsInFlight = null;
let subscribedNotificationUserId = null;
const notificationToastHandlers = new Set();

// Shared singleton chat state across Inertia page transitions
const chatMessages = ref([]);
const chatUnreadCount = ref(0);
const chatWsConnected = ref(false);
const chatSettings = ref(null);
const chatContacts = ref([]);
const chatOnlineCount = ref(0);
const chatUnreadDmTotal = ref(0);
let chatLastFetchedAt = 0;
let chatInFlight = null;
let chatContactsLastFetchedAt = 0;
let chatContactsInFlight = null;
let chatChannelSubscribed = false;
let chatPrivateUserId = null;
const chatPrivateMessageHandlers = new Set();

/**
 * Fetch notifications with TTL cache + single in-flight deduplication so Inertia navigations
 * never trigger redundant /notifications XHR bursts on every page transition.
 */
export async function ensureNotificationsLoaded(userId, prefix = '', { force = false } = {}) {
    if (!userId || typeof fetch !== 'function') return;

    const now = Date.now();
    if (!force && notificationsLastFetchedAt > 0 && now - notificationsLastFetchedAt < FEED_TTL_MS) {
        return;
    }

    if (notificationsInFlight) {
        return notificationsInFlight;
    }

    if (notifications.value.length === 0) {
        isLoadingNotifications.value = true;
    }

    notificationsInFlight = (async () => {
        try {
            const res = await fetch(`${prefix}/notifications`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                unreadCount.value = data.unread_count || 0;
                notifications.value = data.notifications || [];
                notificationsLastFetchedAt = Date.now();
            }
        } catch {
            // Silent fallback when offline or unauthenticated
        } finally {
            isLoadingNotifications.value = false;
            notificationsInFlight = null;
        }
    })();

    return notificationsInFlight;
}

/**
 * Subscribe once per authenticated user to private Reverb notification events.
 */
export async function ensureNotificationEchoListener(userId, onNewNotification) {
    if (onNewNotification) {
        notificationToastHandlers.add(onNewNotification);
    }

    if (!userId || subscribedNotificationUserId === userId || typeof window === 'undefined' || !isReverbEnabled()) {
        return;
    }

    try {
        const { getEcho } = await import('../echo.js');
        const echoInstance = getEcho();
        if (!echoInstance) return;

        subscribedNotificationUserId = userId;
        echoInstance.private(`App.Models.User.${userId}`).notification((notification) => {
            unreadCount.value++;
            notifications.value.unshift({
                id: notification.id,
                data: {
                    title: notification.title,
                    message: notification.message,
                    type: notification.type || 'info',
                    action_url: notification.action_url || null,
                    time: 'baru saja',
                },
                read_at: null,
                created_at: new Date().toISOString(),
            });
            notificationsLastFetchedAt = Date.now();
            notificationToastHandlers.forEach((cb) => cb(notification));
        });
    } catch {
        // Reverb disabled or unavailable
    }
}

export function unregisterNotificationToastHandler(cb) {
    notificationToastHandlers.delete(cb);
}

/**
 * Fetch chat messages with TTL cache + single in-flight deduplication across page switches.
 */
export async function ensureChatLoaded(prefix = '', { force = false } = {}) {
    if (typeof fetch !== 'function') return;

    const now = Date.now();
    if (!force && chatLastFetchedAt > 0 && now - chatLastFetchedAt < FEED_TTL_MS) {
        return;
    }

    if (chatInFlight) {
        return chatInFlight;
    }

    chatInFlight = (async () => {
        try {
            const res = await fetch(`${prefix}/chat/messages`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const json = await res.json();
                if (json.settings && typeof json.settings === 'object') {
                    chatSettings.value = json.settings;
                }
                if (typeof json.online_count === 'number') {
                    chatOnlineCount.value = json.online_count;
                }
                if (typeof json.unread_dm_total === 'number') {
                    chatUnreadDmTotal.value = json.unread_dm_total;
                }
                if (json.data && Array.isArray(json.data)) {
                    chatMessages.value = json.data;
                    chatLastFetchedAt = Date.now();
                }
            } else if (res.status === 403) {
                const json = await res.json().catch(() => null);
                if (json?.settings && typeof json.settings === 'object') {
                    chatSettings.value = json.settings;
                }
            }
        } catch {
            // Silent fallback
        } finally {
            chatInFlight = null;
        }
    })();

    return chatInFlight;
}

/**
 * Subscribe once to global 'chat-channel' across page navigations without leaving/re-joining on unmount.
 */
export async function ensureChatEchoListener(onIncomingMessage) {
    if (chatChannelSubscribed || typeof window === 'undefined' || !isReverbEnabled()) {
        return;
    }

    try {
        const { getEcho } = await import('../echo.js');
        const echoInstance = getEcho();
        if (!echoInstance) return;

        chatChannelSubscribed = true;
        chatWsConnected.value = true;
        echoInstance.channel('chat-channel').listen('.chat.message', (event) => {
            if (event.recipient_id) return;
            if (!chatMessages.value.some((m) => m.id === event.id)) {
                chatMessages.value.push({
                    id: event.id,
                    user_id: event.user_id,
                    recipient_id: null,
                    user_name: event.user_name,
                    user_avatar: event.user_avatar,
                    message: event.message || '',
                    sticker_code: event.sticker_code || null,
                    attachment: event.attachment || null,
                    created_at: event.created_at,
                });
                chatLastFetchedAt = Date.now();
                onIncomingMessage?.(event);
            }
        });
    } catch {
        // Reverb disabled or unavailable
    }
}

/**
 * Subscribe once to authenticated user's private channel for real-time 1-on-1 personal messages.
 */
export async function ensurePrivateChatEchoListener(userId, onPersonalMessage) {
    if (onPersonalMessage) {
        chatPrivateMessageHandlers.add(onPersonalMessage);
    }

    if (!userId || chatPrivateUserId === userId || typeof window === 'undefined' || !isReverbEnabled()) {
        return;
    }

    try {
        const { getEcho } = await import('../echo.js');
        const echoInstance = getEcho();
        if (!echoInstance) return;

        chatPrivateUserId = userId;
        echoInstance.private(`App.Models.User.${userId}`).listen('.chat.message', (event) => {
            if (!event.recipient_id) return;
            chatPrivateMessageHandlers.forEach((cb) => cb(event));
        });
    } catch {
        // Reverb disabled or unavailable
    }
}

export function unregisterPrivateChatEchoHandler(cb) {
    chatPrivateMessageHandlers.delete(cb);
}

/**
 * Fetch active contacts directory with online status and unread DM counters.
 */
export async function ensureChatContactsLoaded(prefix = '', { force = false } = {}) {
    if (typeof fetch !== 'function') return;

    const now = Date.now();
    if (!force && chatContactsLastFetchedAt > 0 && now - chatContactsLastFetchedAt < 10000) {
        return;
    }

    if (chatContactsInFlight) {
        return chatContactsInFlight;
    }

    chatContactsInFlight = (async () => {
        try {
            const res = await fetch(`${prefix}/chat/contacts`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const json = await res.json();
                if (Array.isArray(json.contacts)) {
                    chatContacts.value = json.contacts;
                }
                if (typeof json.online_count === 'number') {
                    chatOnlineCount.value = json.online_count;
                }
                if (typeof json.unread_dm_total === 'number') {
                    chatUnreadDmTotal.value = json.unread_dm_total;
                }
                if (json.settings && typeof json.settings === 'object') {
                    chatSettings.value = json.settings;
                }
                chatContactsLastFetchedAt = Date.now();
            }
        } catch {
            // Silent fallback
        } finally {
            chatContactsInFlight = null;
        }
    })();

    return chatContactsInFlight;
}

/**
 * Send lightweight presence heartbeat and update online + unread DM counters.
 */
export async function sendChatHeartbeat(prefix = '', csrfToken = '') {
    if (typeof fetch !== 'function') return;
    try {
        const res = await fetch(`${prefix}/chat/heartbeat`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
        });
        if (res.ok) {
            const json = await res.json();
            if (typeof json.online_count === 'number') {
                chatOnlineCount.value = json.online_count;
            }
            if (typeof json.unread_dm_total === 'number') {
                chatUnreadDmTotal.value = json.unread_dm_total;
            }
            if (json.settings && typeof json.settings === 'object') {
                chatSettings.value = json.settings;
            }
        }
    } catch {
        // Silent fallback
    }
}

export function useGlobalFeeds() {
    return {
        notifications,
        unreadCount,
        isLoadingNotifications,
        chatMessages,
        chatUnreadCount,
        chatWsConnected,
        chatSettings,
        chatContacts,
        chatOnlineCount,
        chatUnreadDmTotal,
        ensureNotificationsLoaded,
        ensureNotificationEchoListener,
        unregisterNotificationToastHandler,
        ensureChatLoaded,
        ensureChatEchoListener,
        ensurePrivateChatEchoListener,
        unregisterPrivateChatEchoHandler,
        ensureChatContactsLoaded,
        sendChatHeartbeat,
    };
}
