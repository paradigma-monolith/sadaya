<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useGlobalFeeds } from '@/composables/useGlobalFeeds';
import {
  loadUserChatPrefs,
  saveUserChatPrefs,
  resolveEffectiveChatConfig,
  filterChatContacts,
  DEFAULT_USER_CHAT_PREFS,
} from '@/utils/liveChatPrefs';
import {
  CHAT_STICKERS,
  getChatSticker,
  formatAttachmentSize,
} from '@/utils/chatStickers';
import {
  ArrowLeft,
  CheckCheck,
  Download,
  ExternalLink,
  FileText,
  Lock,
  Maximize2,
  MessageSquare,
  Minimize2,
  Paperclip,
  Radio,
  RotateCw,
  Search,
  Send,
  Settings,
  Smile,
  Sparkles,
  Trash2,
  Users,
  Volume2,
  VolumeX,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  mode: {
    type: String,
    default: 'inertia',
  },
});

const prefix = computed(() => {
  if (typeof window !== 'undefined' && window.location.pathname.includes('/hybridlaravel/public')) {
    return '/hybridlaravel/public';
  }
  return '';
});

const getUrl = (path) => `${prefix.value}${path}`;

// Safely resolve active authenticated user & Inertia shared liveChat config
const page = (() => {
  try {
    return usePage();
  } catch {
    return null;
  }
})();

const currentUser = computed(() => {
  if (page?.props?.auth?.user) return page.props.auth.user;
  return typeof window !== 'undefined' && window.authUser ? window.authUser : null;
});

const {
  chatMessages: messages,
  chatUnreadCount: unreadCount,
  chatWsConnected: wsConnected,
  chatSettings: fetchedChatSettings,
  chatContacts: contacts,
  chatOnlineCount: onlineCount,
  chatUnreadDmTotal: unreadDmTotal,
  ensureChatLoaded,
  ensureChatEchoListener,
  ensurePrivateChatEchoListener,
  unregisterPrivateChatEchoHandler,
  ensureChatContactsLoaded,
  sendChatHeartbeat,
} = useGlobalFeeds();

// User personal preferences persisted in localStorage
const userPrefs = ref(loadUserChatPrefs());

const effectiveConfig = computed(() => {
  const sharedConfig = page?.props?.liveChat || null;
  const latestConfig = fetchedChatSettings.value || sharedConfig || {};
  return resolveEffectiveChatConfig(latestConfig, userPrefs.value);
});

const isWidgetVisible = computed(() => effectiveConfig.value.can_view !== false);
const isChatEnabled = computed(() => Boolean(effectiveConfig.value.enabled));
const canUserSend = computed(() => Boolean(effectiveConfig.value.can_send));
const canModerate = computed(() => Boolean(effectiveConfig.value.can_moderate));
const showOnlineUsers = computed(() => Boolean(effectiveConfig.value.show_online_users));
const allowPersonalChat = computed(() => Boolean(effectiveConfig.value.allow_personal_chat));
const allowAttachments = computed(() => Boolean(effectiveConfig.value.allow_attachments));
const allowStickers = computed(() => Boolean(effectiveConfig.value.allow_stickers));
const totalUnreadBadge = computed(() => unreadCount.value + unreadDmTotal.value);

// Chat UI State
const isOpen = ref(false);
const activeRoomTab = ref('public'); // 'public' | 'contacts'
const showPrefsPanel = ref(false);
const showStickerPicker = ref(false);
const activeStickerGroup = ref('koordinasi'); // 'koordinasi' | 'ekspresi'
const inputMessage = ref('');
const selectedFile = ref(null);
const selectedFilePreview = ref('');
const fileInputRef = ref(null);
const isSending = ref(false);
const deletingId = ref(null);
const sendError = ref('');
const messagesContainer = ref(null);

const visibleStickers = computed(() =>
  CHAT_STICKERS.filter((s) => s.group === activeStickerGroup.value)
);

// Contacts & Personal 1-on-1 DM State
const contactFilterMode = ref('all'); // 'all' | 'online' | 'dm'
const contactSearchQuery = ref('');
const activePeer = ref(null);
const dmMessages = ref([]);
const isLoadingDm = ref(false);

let pollTimer = null;
let heartbeatTimer = null;

const filteredContacts = computed(() =>
  filterChatContacts(contacts.value, contactFilterMode.value, contactSearchQuery.value)
);

const activeMessages = computed(() =>
  activeRoomTab.value === 'contacts' && activePeer.value ? dmMessages.value : messages.value
);

const updatePref = (patch) => {
  userPrefs.value = saveUserChatPrefs({ ...userPrefs.value, ...patch });
};

const resetUserPrefs = () => {
  userPrefs.value = saveUserChatPrefs({ ...DEFAULT_USER_CHAT_PREFS });
};

const toggleMute = () => {
  updatePref({ muted: !effectiveConfig.value.isMuted });
};

const toggleExpanded = () => {
  updatePref({ expanded: !effectiveConfig.value.isExpanded });
};

const getCsrfToken = () => {
  if (typeof document !== 'undefined') {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
      return meta.getAttribute('content') || '';
    }
  }
  return '';
};

const playChime = () => {
  if (effectiveConfig.value.isMuted || typeof window === 'undefined') return;
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    const ctx = new AudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = 'sine';
    osc.frequency.setValueAtTime(587.33, ctx.currentTime);
    osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.12);

    gain.gain.setValueAtTime(0.12, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start();
    osc.stop(ctx.currentTime + 0.35);
  } catch {}
};

const scrollToBottom = () => {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
  });
};

const toggleChat = () => {
  isOpen.value = !isOpen.value;
  if (isOpen.value) {
    if (activeRoomTab.value === 'public') {
      unreadCount.value = 0;
    }
    scrollToBottom();
    if (showOnlineUsers.value || allowPersonalChat.value) {
      ensureChatContactsLoaded(prefix.value, { force: true });
    }
    startPolling();
  } else {
    showPrefsPanel.value = false;
    showStickerPicker.value = false;
    stopPolling();
  }
};

const switchRoomTab = (tab) => {
  activeRoomTab.value = tab;
  showStickerPicker.value = false;
  sendError.value = '';
  if (tab === 'public') {
    unreadCount.value = 0;
    scrollToBottom();
  } else if (showOnlineUsers.value || allowPersonalChat.value) {
    ensureChatContactsLoaded(prefix.value, { force: true });
    if (activePeer.value) {
      scrollToBottom();
    }
  }
};

const fetchMessages = async (silent = false, force = !silent) => {
  if (!isWidgetVisible.value) return;

  if (activeRoomTab.value === 'contacts' && activePeer.value) {
    await fetchDirectThread(activePeer.value.id, silent);
    return;
  }

  const prevLen = messages.value.length;
  const lastId = prevLen > 0 ? messages.value[prevLen - 1]?.id : null;
  await ensureChatLoaded(prefix.value, { force });
  const nextLen = messages.value.length;
  const nextLastId = nextLen > 0 ? messages.value[nextLen - 1]?.id : null;

  if (nextLastId !== lastId || prevLen === 0) {
    scrollToBottom();
    if (silent && nextLen > prevLen && (!isOpen.value || activeRoomTab.value !== 'public')) {
      unreadCount.value++;
      playChime();
    }
  }
};

const fetchDirectThread = async (peerId, silent = false) => {
  if (!peerId || !allowPersonalChat.value) return;
  if (!silent) {
    isLoadingDm.value = true;
  }

  try {
    const prevLastId = dmMessages.value.length > 0 ? dmMessages.value[dmMessages.value.length - 1]?.id : null;
    const res = await fetch(getUrl(`/chat/messages?peer_id=${peerId}`), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });

    if (res.ok) {
      const json = await res.json();
      if (json.peer) {
        activePeer.value = json.peer;
      }
      if (Array.isArray(json.data)) {
        dmMessages.value = json.data;
        const nextLastId = dmMessages.value.length > 0 ? dmMessages.value[dmMessages.value.length - 1]?.id : null;
        if (nextLastId !== prevLastId || !silent) {
          scrollToBottom();
        }
      }
      if (typeof json.unread_dm_total === 'number') {
        unreadDmTotal.value = json.unread_dm_total;
      }
      if (typeof json.online_count === 'number') {
        onlineCount.value = json.online_count;
      }
      // Clear local unread counter for this contact
      contacts.value = contacts.value.map((c) =>
        c.id === peerId ? { ...c, unread_count: 0 } : c
      );
    }
  } catch {
    // Keep existing stream on transient error
  } finally {
    if (!silent) {
      isLoadingDm.value = false;
    }
  }
};

const openPersonalChat = async (contact) => {
  if (!contact || !allowPersonalChat.value) return;
  activeRoomTab.value = 'contacts';
  activePeer.value = contact;
  dmMessages.value = [];
  sendError.value = '';
  await fetchDirectThread(contact.id, false);
};

const closePersonalThread = () => {
  activePeer.value = null;
  dmMessages.value = [];
  sendError.value = '';
  ensureChatContactsLoaded(prefix.value, { force: true });
};

const startPolling = () => {
  stopPolling();
  const intervalMs = effectiveConfig.value.pollingIntervalMs || 4000;
  pollTimer = setInterval(() => {
    if (!isOpen.value || !isWidgetVisible.value) return;
    if (activeRoomTab.value === 'contacts') {
      if (activePeer.value) {
        fetchDirectThread(activePeer.value.id, true);
      } else {
        ensureChatContactsLoaded(prefix.value, { force: true });
      }
    } else {
      fetchMessages(true, true);
    }
  }, intervalMs);
};

const stopPolling = () => {
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
};

watch(
  () => effectiveConfig.value.pollingIntervalMs,
  () => {
    if (isOpen.value) {
      startPolling();
    }
  }
);

const handleComposerEnter = () => {
  if (effectiveConfig.value.enterToSend) {
    sendMessage();
  }
};

const clearSelectedFile = () => {
  if (selectedFilePreview.value && typeof URL !== 'undefined') {
    URL.revokeObjectURL(selectedFilePreview.value);
  }
  selectedFile.value = null;
  selectedFilePreview.value = '';
  if (fileInputRef.value) {
    fileInputRef.value.value = '';
  }
};

const attachFile = (file) => {
  if (!file || !allowAttachments.value) return;
  const maxBytes = (effectiveConfig.value.maxAttachmentMb || 5) * 1024 * 1024;
  if (file.size > maxBytes) {
    sendError.value = `Ukuran file maksimal ${effectiveConfig.value.maxAttachmentMb || 5} MB.`;
    return;
  }

  clearSelectedFile();
  sendError.value = '';
  selectedFile.value = file;
  if (file.type?.startsWith('image/') && typeof URL !== 'undefined') {
    selectedFilePreview.value = URL.createObjectURL(file);
  }
};

const onFileSelected = (event) => {
  const file = event?.target?.files?.[0];
  if (file) attachFile(file);
};

const onPasteFile = (event) => {
  if (!allowAttachments.value) return;
  const items = event?.clipboardData?.items;
  if (!items) return;
  for (const item of items) {
    if (item.kind === 'file') {
      const file = item.getAsFile();
      if (file) {
        attachFile(file);
        event.preventDefault();
        break;
      }
    }
  }
};

const triggerFilePicker = () => {
  if (!allowAttachments.value || isSending.value) return;
  fileInputRef.value?.click();
};

const formatPreviewLabel = (msgPayload) => {
  const txt = String(msgPayload?.message || '').trim();
  if (txt) return txt;
  if (msgPayload?.sticker_code) return '[Sticker]';
  if (msgPayload?.attachment?.name) return `[File: ${msgPayload.attachment.name}]`;
  return '';
};

const sendSticker = async (sticker) => {
  if (!sticker || !allowStickers.value || !canUserSend.value || isSending.value) return;
  showStickerPicker.value = false;
  await sendMessage('', sticker.code);
};

const sendMessage = async (textToSend = null, stickerCode = null) => {
  const content = (typeof textToSend === 'string' ? textToSend : inputMessage.value).trim();
  const hasFile = Boolean(selectedFile.value) && !stickerCode;
  if ((!content && !stickerCode && !hasFile) || isSending.value || !canUserSend.value) return;

  const targetRecipientId =
    activeRoomTab.value === 'contacts' && activePeer.value ? activePeer.value.id : null;

  if (targetRecipientId && !allowPersonalChat.value) return;

  isSending.value = true;
  sendError.value = '';

  try {
    const token = getCsrfToken();
    let res;

    if (hasFile) {
      const formData = new FormData();
      if (content) formData.append('message', content);
      if (targetRecipientId) formData.append('recipient_id', String(targetRecipientId));
      formData.append('attachment', selectedFile.value);

      res = await fetch(getUrl('/chat/messages'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-CSRF-TOKEN': token,
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
        },
        body: formData,
      });
    } else {
      const bodyPayload = {};
      if (content) bodyPayload.message = content;
      if (stickerCode) bodyPayload.sticker_code = stickerCode;
      if (targetRecipientId) bodyPayload.recipient_id = targetRecipientId;

      res = await fetch(getUrl('/chat/messages'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
        },
        body: JSON.stringify(bodyPayload),
      });
    }

    if (res.ok) {
      const data = await res.json();
      if (data.message) {
        if (targetRecipientId) {
          if (!dmMessages.value.some((m) => m.id === data.message.id)) {
            dmMessages.value.push(data.message);
            scrollToBottom();
          }
          contacts.value = contacts.value.map((c) =>
            c.id === targetRecipientId
              ? {
                  ...c,
                  last_message: formatPreviewLabel(data.message),
                  last_message_from_me: true,
                  last_message_at: data.message.created_at,
                }
              : c
          );
        } else if (!messages.value.some((m) => m.id === data.message.id)) {
          messages.value.push(data.message);
          scrollToBottom();
        }
      }
      if (!stickerCode) {
        inputMessage.value = '';
        clearSelectedFile();
      }
    } else {
      if (res.status === 401) {
        sendError.value = 'Sesi login telah berakhir. Silakan login kembali.';
      } else if (res.status === 403) {
        const errData = await res.json().catch(() => null);
        sendError.value = errData?.message || 'Anda tidak memiliki hak akses untuk mengirim chat.';
      } else {
        const errorData = await res.json().catch(() => null);
        sendError.value = errorData?.message || `Gagal mengirim pesan (HTTP ${res.status}).`;
      }
    }
  } catch {
    sendError.value = 'Koneksi terputus. Silakan coba beberapa saat lagi.';
  } finally {
    isSending.value = false;
  }
};

const deleteMessage = async (msgId) => {
  if (!canModerate.value || deletingId.value) return;
  deletingId.value = msgId;

  try {
    const res = await fetch(getUrl(`/chat/messages/${msgId}`), {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
    });
    if (res.ok) {
      messages.value = messages.value.filter((m) => m.id !== msgId);
      dmMessages.value = dmMessages.value.filter((m) => m.id !== msgId);
    } else {
      sendError.value = 'Gagal menghapus pesan dari riwayat Live Chat.';
    }
  } catch {
    sendError.value = 'Koneksi gagal saat menghapus pesan.';
  } finally {
    deletingId.value = null;
  }
};

const onIncomingPersonalEvent = (event) => {
  if (!isWidgetVisible.value || !allowPersonalChat.value) return;
  const senderId = Number(event.user_id);

  const viewingThisThread =
    isOpen.value &&
    activeRoomTab.value === 'contacts' &&
    activePeer.value &&
    Number(activePeer.value.id) === senderId;

  if (viewingThisThread) {
    if (!dmMessages.value.some((m) => m.id === event.id)) {
      dmMessages.value.push(event);
      scrollToBottom();
    }
    fetchDirectThread(senderId, true);
  } else {
    unreadDmTotal.value++;
    playChime();
    if (isOpen.value && activeRoomTab.value === 'contacts') {
      ensureChatContactsLoaded(prefix.value, { force: true });
    }
  }
};

const contactDotClass = (contact) => {
  if (contact.is_online) return 'bg-emerald-500';
  if (contact.status === 'recent') return 'bg-amber-400';
  return 'bg-slate-400';
};

onMounted(() => {
  if (!isWidgetVisible.value) return;

  ensureChatLoaded(prefix.value);

  ensureChatEchoListener((event) => {
    if (!isWidgetVisible.value) return;
    if (!isOpen.value || activeRoomTab.value !== 'public') {
      unreadCount.value++;
    } else {
      scrollToBottom();
    }
    if (event.user_id !== currentUser.value?.id) {
      playChime();
    }
  });

  if (currentUser.value?.id) {
    ensurePrivateChatEchoListener(currentUser.value.id, onIncomingPersonalEvent);
  }

  heartbeatTimer = setInterval(() => {
    if (typeof document !== 'undefined' && document.hidden) return;
    if (!isWidgetVisible.value) return;
    sendChatHeartbeat(prefix.value, getCsrfToken());
  }, 25000);
});

onUnmounted(() => {
  stopPolling();
  clearSelectedFile();
  if (heartbeatTimer) {
    clearInterval(heartbeatTimer);
    heartbeatTimer = null;
  }
  unregisterPrivateChatEchoHandler(onIncomingPersonalEvent);
});
</script>

<template>
  <div v-if="isWidgetVisible" class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-50 font-sans">
    <transition
      enter-active-class="transition-all duration-300 ease-out"
      enter-from-class="opacity-0 translate-y-6 scale-95 origin-bottom-right"
      enter-to-class="opacity-100 translate-y-0 scale-100 origin-bottom-right"
      leave-active-class="transition-all duration-200 ease-in"
      leave-from-class="opacity-100 translate-y-0 scale-100 origin-bottom-right"
      leave-to-class="opacity-0 translate-y-6 scale-95 origin-bottom-right"
    >
      <div
        v-if="isOpen"
        class="mb-3 bg-white dark:bg-[#111820] border border-slate-200/90 dark:border-slate-700/90 rounded-2xl shadow-2xl shadow-slate-900/10 dark:shadow-black/50 flex flex-col overflow-hidden transition-all duration-200"
        :class="effectiveConfig.isExpanded
          ? 'w-[calc(100vw-2rem)] sm:w-[460px] max-w-[460px] h-[min(620px,calc(100vh-100px))]'
          : 'w-[calc(100vw-2rem)] sm:w-[380px] max-w-[380px] h-[min(530px,calc(100vh-100px))]'"
      >
        <!-- Chat Header -->
        <div class="px-4 py-2.5 bg-white dark:bg-[#111820] border-b border-slate-100 dark:border-slate-800 flex items-center justify-between font-sans">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="relative shrink-0">
              <div class="w-8 h-8 rounded-full bg-[#005851] flex items-center justify-center text-white shadow-xs">
                <MessageSquare class="w-4 h-4" />
              </div>
              <span
                class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white dark:ring-[#111820]"
                :class="!isChatEnabled ? 'bg-rose-500' : (wsConnected ? 'bg-[#99CC33]' : 'bg-[#00A99D]')"
                :title="!isChatEnabled ? 'Live Chat Nonaktif' : (wsConnected ? 'Reverb WebSocket Aktif' : 'Polling Synced')"
              ></span>
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-1.5">
                <span class="text-xs font-bold text-[#005851] dark:text-[#4fd1c5] tracking-tight font-heading truncate">
                  {{ effectiveConfig.title }}
                </span>
                <span
                  v-if="!isChatEnabled"
                  class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-800 shrink-0"
                >
                  Nonaktif
                </span>
              </div>
              <div class="text-[10px] text-slate-400 dark:text-slate-500 flex items-center gap-1.5 truncate">
                <span class="inline-flex items-center gap-1 truncate">
                  <Radio class="w-2.5 h-2.5 text-[#00A99D] shrink-0" />
                  <strong class="text-slate-600 dark:text-slate-300">{{ effectiveConfig.channel_label }}</strong>
                </span>
                <span v-if="showOnlineUsers" class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold shrink-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                  <span>{{ onlineCount }} online</span>
                </span>
              </div>
            </div>
          </div>

          <!-- Window Controls -->
          <div class="flex items-center gap-0.5 text-slate-400 shrink-0">
            <button
              type="button"
              @click="toggleMute"
              class="p-1.5 rounded-lg hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
              :aria-label="effectiveConfig.isMuted ? 'Bunyikan nada' : 'Bisukan nada'"
              :title="effectiveConfig.isMuted ? 'Bunyikan nada' : 'Bisukan nada'"
            >
              <VolumeX v-if="effectiveConfig.isMuted" class="w-3.5 h-3.5 text-rose-500" />
              <Volume2 v-else class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" />
            </button>

            <button
              type="button"
              @click="showPrefsPanel = !showPrefsPanel"
              class="p-1.5 rounded-lg hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
              :class="showPrefsPanel ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#5eead4]' : ''"
              aria-label="Pengaturan Live Chat"
              title="Pengaturan Live Chat"
            >
              <Settings class="w-3.5 h-3.5" />
            </button>

            <button
              type="button"
              @click="activeRoomTab === 'contacts' && !activePeer ? ensureChatContactsLoaded(prefix, { force: true }) : fetchMessages()"
              class="p-1.5 rounded-lg hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
              aria-label="Perbarui riwayat chat"
              title="Perbarui"
            >
              <RotateCw class="w-3.5 h-3.5" />
            </button>

            <button
              type="button"
              @click="toggleExpanded"
              class="p-1.5 rounded-lg hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
              :aria-label="effectiveConfig.isExpanded ? 'Perkecil jendela' : 'Perbesar jendela'"
              :title="effectiveConfig.isExpanded ? 'Perkecil jendela' : 'Perbesar jendela'"
            >
              <Minimize2 v-if="effectiveConfig.isExpanded" class="w-3.5 h-3.5" />
              <Maximize2 v-else class="w-3.5 h-3.5" />
            </button>

            <button
              type="button"
              @click="toggleChat"
              class="p-1.5 rounded-lg hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
              aria-label="Tutup obrolan"
              title="Tutup obrolan"
            >
              <X class="w-3.5 h-3.5" />
            </button>
          </div>
        </div>

        <!-- Room Switcher (Ruang Umum vs Petugas Online & Chat Personal) -->
        <div
          v-if="showOnlineUsers || allowPersonalChat"
          class="px-3 py-1.5 bg-slate-50/80 dark:bg-[#0d141b] border-b border-slate-100 dark:border-slate-800 grid grid-cols-2 gap-1.5 text-[11px]"
        >
          <button
            type="button"
            @click="switchRoomTab('public')"
            class="inline-flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg font-semibold transition-colors cursor-pointer"
            :class="activeRoomTab === 'public'
              ? 'bg-[#005851] text-white shadow-xs'
              : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-800'"
          >
            <Radio class="w-3 h-3" />
            <span>Ruang Umum</span>
            <span
              v-if="unreadCount > 0 && activeRoomTab !== 'public'"
              class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-rose-500 text-white tabular-nums"
            >
              {{ unreadCount }}
            </span>
          </button>

          <button
            type="button"
            @click="switchRoomTab('contacts')"
            class="inline-flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg font-semibold transition-colors cursor-pointer"
            :class="activeRoomTab === 'contacts'
              ? 'bg-[#005851] text-white shadow-xs'
              : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-800'"
          >
            <Users class="w-3 h-3" />
            <span>{{ allowPersonalChat ? 'Personal' : 'Online' }}</span>
            <span
              v-if="showOnlineUsers"
              class="px-1.5 py-0.2 rounded-full text-[9px] font-mono font-bold tabular-nums"
              :class="activeRoomTab === 'contacts'
                ? 'bg-white/20 text-white'
                : 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'"
            >
              {{ onlineCount }}
            </span>
            <span
              v-if="unreadDmTotal > 0"
              class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-rose-500 text-white tabular-nums"
            >
              {{ unreadDmTotal }}
            </span>
          </button>
        </div>

        <!-- Inline Personal Preferences Drawer -->
        <div
          v-if="showPrefsPanel"
          class="px-4 py-3 bg-slate-50 dark:bg-[#0f1720] border-b border-slate-200 dark:border-slate-800 text-[11px] space-y-2.5"
        >
          <div class="flex items-center justify-between">
            <span class="font-bold text-slate-800 dark:text-slate-100">Preferensi Tampilan Anda</span>
            <button
              type="button"
              @click="resetUserPrefs"
              class="text-[10.5px] font-semibold text-[#005851] dark:text-[#5eead4] hover:underline cursor-pointer"
            >
              Reset Preferensi
            </button>
          </div>

          <div class="grid grid-cols-2 gap-2">
            <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-700 cursor-pointer">
              <span class="text-slate-700 dark:text-slate-300">Nada Pesan</span>
              <input
                type="checkbox"
                :checked="!effectiveConfig.isMuted"
                @change="updatePref({ muted: !$event.target.checked })"
                class="rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
            </label>

            <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-700 cursor-pointer">
              <span class="text-slate-700 dark:text-slate-300">Enter Kirim</span>
              <input
                type="checkbox"
                :checked="effectiveConfig.enterToSend"
                @change="updatePref({ enterToSend: $event.target.checked })"
                class="rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
            </label>
          </div>

          <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-white dark:bg-[#111820] border border-slate-200 dark:border-slate-700">
            <span class="text-slate-700 dark:text-slate-300">Stempel Waktu</span>
            <select
              :value="userPrefs.showTimestamps"
              @change="updatePref({ showTimestamps: $event.target.value })"
              class="bg-transparent text-[11px] font-semibold text-[#005851] dark:text-[#5eead4] focus:outline-none cursor-pointer"
            >
              <option value="default">Ikuti Admin</option>
              <option value="show">Tampilkan</option>
              <option value="hide">Sembunyikan</option>
            </select>
          </div>

          <div v-if="canModerate" class="pt-1 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <span class="text-[10.5px] text-slate-500 dark:text-slate-400">Kontrol Global &amp; Hak Akses</span>
            <Link
              href="/manajemen-user?tab=live-chat"
              class="inline-flex items-center gap-1 text-[11px] font-bold text-[#005851] dark:text-[#5eead4] hover:underline"
            >
              <span>Kelola Pengaturan</span>
              <ExternalLink class="w-3 h-3" />
            </Link>
          </div>
        </div>

        <!-- ==================== CONTACTS / ONLINE DIRECTORY ==================== -->
        <div
          v-if="activeRoomTab === 'contacts' && !activePeer"
          class="flex-1 flex flex-col overflow-hidden bg-white dark:bg-[#0b1116]"
        >
          <!-- Search & Filter Bar -->
          <div class="p-3 border-b border-slate-100 dark:border-slate-800 space-y-2">
            <div class="relative">
              <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                v-model="contactSearchQuery"
                type="text"
                placeholder="Cari nama petugas, Tim Kerja, atau Wilker..."
                class="w-full pl-8 pr-7 py-1.5 rounded-lg bg-slate-50 dark:bg-[#132623] border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-[#00A99D]"
              />
              <button
                v-if="contactSearchQuery"
                type="button"
                @click="contactSearchQuery = ''"
                aria-label="Hapus pencarian petugas"
                title="Hapus pencarian"
                class="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 text-slate-400 hover:text-slate-700 cursor-pointer"
              >
                <X class="w-3 h-3" />
              </button>
            </div>

            <div class="flex flex-wrap items-center gap-1 text-[10.5px]">
              <button
                type="button"
                @click="contactFilterMode = 'all'"
                class="px-2 py-0.5 rounded-md font-semibold border cursor-pointer"
                :class="contactFilterMode === 'all'
                  ? 'bg-[#005851] text-white border-[#005851]'
                  : 'bg-slate-50 dark:bg-[#132623] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
              >
                Semua ({{ contacts.length }})
              </button>
              <button
                v-if="showOnlineUsers"
                type="button"
                @click="contactFilterMode = 'online'"
                class="px-2 py-0.5 rounded-md font-semibold border cursor-pointer inline-flex items-center gap-1"
                :class="contactFilterMode === 'online'
                  ? 'bg-[#005851] text-white border-[#005851]'
                  : 'bg-slate-50 dark:bg-[#132623] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>Online ({{ onlineCount }})</span>
              </button>
              <button
                v-if="allowPersonalChat"
                type="button"
                @click="contactFilterMode = 'dm'"
                class="px-2 py-0.5 rounded-md font-semibold border cursor-pointer"
                :class="contactFilterMode === 'dm'
                  ? 'bg-[#005851] text-white border-[#005851]'
                  : 'bg-slate-50 dark:bg-[#132623] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
              >
                Riwayat DM
              </button>
            </div>
          </div>

          <!-- Contact List -->
          <div class="flex-1 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/80">
            <div v-if="filteredContacts.length === 0" class="py-10 px-4 text-center text-xs text-slate-400">
              <Users class="w-7 h-7 mx-auto mb-2 text-slate-300 dark:text-slate-700" />
              <p class="font-medium text-slate-600 dark:text-slate-300">Tidak ada petugas yang cocok.</p>
              <p class="text-[10.5px] mt-0.5">Ubah filter atau kata kunci pencarian.</p>
            </div>

            <button
              v-for="contact in filteredContacts"
              :key="contact.id"
              type="button"
              :disabled="!allowPersonalChat"
              @click="allowPersonalChat && openPersonalChat(contact)"
              class="w-full px-3.5 py-2.5 flex items-start gap-2.5 text-left transition-colors"
              :class="allowPersonalChat
                ? 'hover:bg-slate-50 dark:hover:bg-[#13202a] cursor-pointer'
                : 'opacity-90 cursor-default'"
            >
              <div class="relative shrink-0 mt-0.5">
                <img
                  :src="contact.avatar_url || 'https://ui-avatars.com/api/?name=Petugas&background=005851&color=fff'"
                  :alt="contact.name"
                  class="w-8 h-8 rounded-full object-cover border border-slate-200 dark:border-slate-700"
                />
                <span
                  v-if="showOnlineUsers"
                  class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white dark:ring-[#0b1116]"
                  :class="contactDotClass(contact)"
                  :title="contact.last_seen_label"
                ></span>
              </div>

              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                    {{ contact.name }}
                  </span>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <span
                      v-if="contact.unread_count > 0"
                      class="px-1.5 py-0.2 rounded-full text-[9.5px] font-bold bg-rose-500 text-white tabular-nums"
                    >
                      {{ contact.unread_count }}
                    </span>
                    <span v-else-if="contact.last_message_at" class="text-[9.5px] font-mono text-slate-400">
                      {{ contact.last_message_at }}
                    </span>
                  </div>
                </div>

                <div class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">
                  <span v-if="showOnlineUsers" :class="contact.is_online ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : ''">
                    {{ contact.last_seen_label }}
                  </span>
                  <span v-if="showOnlineUsers && (contact.lokasi_penempatan || contact.jabatan)"> &bull; </span>
                  <span>{{ contact.lokasi_penempatan || contact.jabatan || contact.tim_kerja || 'BKK Bandung' }}</span>
                </div>

                <p v-if="contact.last_message" class="text-[11px] text-slate-600 dark:text-slate-300 truncate mt-0.5">
                  <span v-if="contact.last_message_from_me" class="text-slate-400">Anda: </span>{{ contact.last_message }}
                </p>
              </div>
            </button>
          </div>
        </div>

        <!-- ==================== CHAT STREAM (PUBLIC OR PERSONAL DM) ==================== -->
        <template v-else>
          <!-- Active Personal DM Peer Bar -->
          <div
            v-if="activeRoomTab === 'contacts' && activePeer"
            class="px-3 py-2 bg-[#E6F7F5]/60 dark:bg-[#003B36]/40 border-b border-[#99DFD6]/50 dark:border-slate-800 flex items-center justify-between gap-2"
          >
            <div class="flex items-center gap-2 min-w-0">
              <button
                type="button"
                @click="closePersonalThread"
                aria-label="Kembali ke daftar petugas"
                title="Kembali ke daftar petugas"
                class="p-1 rounded-lg hover:bg-white/80 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-pointer shrink-0"
              >
                <ArrowLeft class="w-4 h-4" />
              </button>
              <div class="relative shrink-0">
                <img
                  :src="activePeer.avatar_url || 'https://ui-avatars.com/api/?name=Petugas&background=005851&color=fff'"
                  :alt="activePeer.name"
                  class="w-7 h-7 rounded-full object-cover border border-slate-200 dark:border-slate-700"
                />
                <span
                  v-if="showOnlineUsers"
                  class="absolute -bottom-0.5 -right-0.5 w-2 h-2 rounded-full ring-1 ring-white dark:ring-[#111820]"
                  :class="contactDotClass(activePeer)"
                ></span>
              </div>
              <div class="min-w-0">
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ activePeer.name }}</div>
                <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">
                  <span v-if="showOnlineUsers">{{ activePeer.last_seen_label }}</span>
                  <span v-if="showOnlineUsers && activePeer.lokasi_penempatan"> &bull; </span>
                  <span v-if="activePeer.lokasi_penempatan">{{ activePeer.lokasi_penempatan }}</span>
                </div>
              </div>
            </div>
            <span class="px-1.5 py-0.5 rounded bg-white/80 dark:bg-[#111820] text-[9.5px] font-bold text-[#005851] dark:text-[#5eead4] shrink-0">
              Personal
            </span>
          </div>

          <!-- Messages Stream Body -->
          <div
            ref="messagesContainer"
            class="flex-1 overflow-y-auto p-4 space-y-3 text-xs bg-white dark:bg-[#0b1116] scroll-smooth"
          >
            <!-- Disabled Notice for Admin -->
            <div
              v-if="!isChatEnabled"
              class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-[11px] text-rose-700 dark:text-rose-200 flex items-center justify-between gap-2"
            >
              <span>Fitur Live Chat saat ini nonaktif untuk petugas.</span>
              <Link
                v-if="canModerate"
                href="/manajemen-user?tab=live-chat"
                class="font-bold underline shrink-0"
              >
                Aktifkan
              </Link>
            </div>

            <!-- Intro Beacon Card (Public Room Only) -->
            <div
              v-if="activeRoomTab === 'public'"
              class="p-3 rounded-xl bg-[#E6F7F5]/50 dark:bg-[#00A99D]/10 border border-[#99DFD6]/60 dark:border-[#00A99D]/30 text-[11px] text-slate-600 dark:text-slate-300 font-sans"
            >
              <div class="flex items-start gap-2">
                <Sparkles class="w-4 h-4 text-[#00A99D] flex-shrink-0 mt-0.5" />
                <div>
                  <p class="font-bold text-[#005851] dark:text-[#4fd1c5]">{{ effectiveConfig.welcome_title }}</p>
                  <p class="text-slate-500 dark:text-slate-400 text-[10px] mt-0.5 leading-relaxed">
                    {{ effectiveConfig.welcome_message }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Loading DM State -->
            <div v-if="isLoadingDm && activeRoomTab === 'contacts'" class="py-10 text-center text-xs text-slate-400">
              Memuat percakapan personal...
            </div>

            <!-- Empty State -->
            <div v-else-if="activeMessages.length === 0" class="py-12 text-center text-slate-400">
              <MessageSquare class="w-8 h-8 mx-auto mb-2 text-slate-300 dark:text-slate-700" />
              <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Belum ada obrolan.</p>
              <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">
                {{ activePeer ? `Mulai chat personal dengan ${activePeer.name}!` : 'Kirim pesan pertama Anda kepada tim wilker!' }}
              </p>
            </div>

            <!-- Messages Stream -->
            <div
              v-for="msg in activeMessages"
              :key="msg.id"
              class="group flex items-end gap-2"
              :class="msg.user_id === currentUser?.id ? 'justify-end' : 'justify-start'"
            >
              <img
                v-if="msg.user_id !== currentUser?.id"
                :src="msg.user_avatar || 'https://ui-avatars.com/api/?name=Petugas&background=0f172a&color=fff'"
                :alt="msg.user_name"
                class="w-6 h-6 rounded-full object-cover border border-slate-200 dark:border-slate-700 flex-shrink-0 mb-1"
              />

              <button
                v-if="canModerate && msg.user_id === currentUser?.id"
                type="button"
                :disabled="deletingId === msg.id"
                @click="deleteMessage(msg.id)"
                aria-label="Hapus pesan ini"
                title="Hapus pesan"
                class="opacity-0 group-hover:opacity-100 focus:opacity-100 p-1 rounded text-slate-400 hover:text-rose-500 transition-opacity cursor-pointer"
              >
                <Trash2 class="w-3 h-3" />
              </button>

              <div
                class="max-w-[78%] rounded-2xl px-3.5 py-2 transition-all font-sans"
                :class="msg.user_id === currentUser?.id
                  ? 'bg-[#00A99D] text-white rounded-br-xs shadow-xs'
                  : 'bg-slate-100 dark:bg-[#16202a] text-slate-800 dark:text-slate-100 rounded-bl-xs border border-slate-200/60 dark:border-slate-700'"
              >
                <div
                  v-if="msg.user_id !== currentUser?.id && activeRoomTab === 'public'"
                  class="text-[10px] font-bold text-slate-900 dark:text-white mb-0.5 flex items-center gap-1"
                >
                  <span>{{ msg.user_name }}</span>
                </div>

                <!-- Sticker Rendering -->
                <div
                  v-if="msg.sticker_code && getChatSticker(msg.sticker_code)"
                  class="flex flex-col items-center py-1 px-2 rounded-xl"
                  :class="msg.user_id === currentUser?.id ? 'bg-white/15' : 'bg-white dark:bg-[#0f1720]'"
                >
                  <span class="text-4xl leading-none select-none">{{ getChatSticker(msg.sticker_code).emoji }}</span>
                  <span
                    class="mt-1 text-[10px] font-bold tracking-tight"
                    :class="msg.user_id === currentUser?.id ? 'text-white' : 'text-[#005851] dark:text-[#5eead4]'"
                  >
                    {{ getChatSticker(msg.sticker_code).label }}
                  </span>
                </div>

                <!-- File Attachment Rendering -->
                <div v-if="msg.attachment" class="mt-1 mb-1">
                  <a
                    v-if="msg.attachment.is_image"
                    :href="getUrl(msg.attachment.url)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block overflow-hidden rounded-xl border border-black/10 dark:border-white/10"
                    :title="`Lihat ${msg.attachment.name}`"
                  >
                    <img
                      :src="getUrl(msg.attachment.url)"
                      :alt="msg.attachment.name"
                      class="max-h-44 w-full object-cover bg-slate-900/5 hover:opacity-95 transition-opacity"
                    />
                  </a>

                  <a
                    v-else
                    :href="getUrl(msg.attachment.url)"
                    target="_blank"
                    rel="noopener noreferrer"
                    download
                    class="flex items-center gap-2 px-2.5 py-2 rounded-xl border transition-colors"
                    :class="msg.user_id === currentUser?.id
                      ? 'bg-white/15 hover:bg-white/25 border-white/25 text-white'
                      : 'bg-white dark:bg-[#0f1720] hover:bg-slate-50 dark:hover:bg-[#192633] border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100'"
                  >
                    <FileText class="w-4 h-4 shrink-0" />
                    <div class="min-w-0 flex-1">
                      <div class="text-[11px] font-semibold truncate">{{ msg.attachment.name }}</div>
                      <div class="text-[9.5px] opacity-80 font-mono">{{ formatAttachmentSize(msg.attachment.size) }}</div>
                    </div>
                    <Download class="w-3.5 h-3.5 shrink-0 opacity-85" />
                  </a>
                </div>

                <p v-if="msg.message" class="text-[12px] leading-relaxed break-words whitespace-pre-wrap">
                  {{ msg.message }}
                </p>

                <div
                  v-if="effectiveConfig.showTimestamps"
                  class="flex items-center justify-end gap-1 mt-1 text-[9px] font-mono"
                  :class="msg.user_id === currentUser?.id ? 'text-[#E6F7F5]' : 'text-slate-400'"
                >
                  <span>{{ msg.created_at || 'now' }}</span>
                  <CheckCheck v-if="msg.user_id === currentUser?.id" class="w-3 h-3 text-white" />
                </div>
              </div>

              <button
                v-if="canModerate && msg.user_id !== currentUser?.id"
                type="button"
                :disabled="deletingId === msg.id"
                @click="deleteMessage(msg.id)"
                aria-label="Hapus pesan ini"
                title="Hapus pesan"
                class="opacity-0 group-hover:opacity-100 focus:opacity-100 p-1 rounded text-slate-400 hover:text-rose-500 transition-opacity cursor-pointer"
              >
                <Trash2 class="w-3 h-3" />
              </button>
            </div>
          </div>

          <!-- Send Error Alert Banner -->
          <div
            v-if="sendError"
            class="px-3 py-1.5 bg-rose-50 dark:bg-rose-950/60 border-t border-rose-200 dark:border-rose-800 text-[11px] text-rose-700 dark:text-rose-200 flex items-center justify-between gap-2"
          >
            <div class="flex items-center gap-1.5 flex-1">
              <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
              <span>{{ sendError }}</span>
            </div>
            <button
              type="button"
              @click="sendError = ''"
              aria-label="Tutup pesan error"
              title="Tutup pesan error"
              class="text-rose-500 hover:text-rose-800 dark:hover:text-rose-300 p-0.5 rounded cursor-pointer"
            >
              <X class="w-3.5 h-3.5" />
            </button>
          </div>

          <!-- Sticker Picker Popover -->
          <div
            v-if="showStickerPicker && allowStickers && canUserSend"
            class="px-3 py-2.5 bg-slate-50 dark:bg-[#0f1720] border-t border-slate-200 dark:border-slate-800 space-y-2"
          >
            <div class="flex items-center justify-between gap-2 text-[10.5px]">
              <div class="inline-flex items-center gap-1">
                <button
                  type="button"
                  @click="activeStickerGroup = 'koordinasi'"
                  class="px-2 py-0.5 rounded-md font-semibold cursor-pointer"
                  :class="activeStickerGroup === 'koordinasi'
                    ? 'bg-[#005851] text-white'
                    : 'bg-white dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700'"
                >
                  Koordinasi BKK
                </button>
                <button
                  type="button"
                  @click="activeStickerGroup = 'ekspresi'"
                  class="px-2 py-0.5 rounded-md font-semibold cursor-pointer"
                  :class="activeStickerGroup === 'ekspresi'
                    ? 'bg-[#005851] text-white'
                    : 'bg-white dark:bg-[#16202a] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700'"
                >
                  Ekspresi
                </button>
              </div>
              <button
                type="button"
                @click="showStickerPicker = false"
                aria-label="Tutup panel sticker"
                title="Tutup panel sticker"
                class="p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer"
              >
                <X class="w-3.5 h-3.5" />
              </button>
            </div>

            <div class="grid grid-cols-3 gap-1.5 max-h-40 overflow-y-auto pr-0.5">
              <button
                v-for="st in visibleStickers"
                :key="st.code"
                type="button"
                @click="sendSticker(st)"
                class="flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-[#16202a] hover:bg-[#E6F7F5] dark:hover:bg-[#003B36] border border-slate-200/80 dark:border-slate-700 hover:border-[#00A99D] transition-colors cursor-pointer"
              >
                <span class="text-2xl leading-none">{{ st.emoji }}</span>
                <span class="mt-1 text-[9.5px] font-semibold text-slate-700 dark:text-slate-200 truncate w-full text-center">
                  {{ st.label }}
                </span>
              </button>
            </div>
          </div>

          <!-- Selected File Attachment Preview -->
          <div
            v-if="selectedFile && canUserSend"
            class="px-3 py-2 bg-[#E6F7F5]/60 dark:bg-[#003B36]/40 border-t border-[#99DFD6]/60 dark:border-slate-800 flex items-center justify-between gap-2 text-[11px]"
          >
            <div class="flex items-center gap-2 min-w-0">
              <img
                v-if="selectedFilePreview"
                :src="selectedFilePreview"
                :alt="selectedFile.name"
                class="w-9 h-9 rounded-lg object-cover border border-slate-200 dark:border-slate-700 shrink-0"
              />
              <div
                v-else
                class="w-9 h-9 rounded-lg bg-white dark:bg-[#16202a] border border-slate-200 dark:border-slate-700 flex items-center justify-center text-[#005851] dark:text-[#5eead4] shrink-0"
              >
                <FileText class="w-4 h-4" />
              </div>
              <div class="min-w-0">
                <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ selectedFile.name }}</div>
                <div class="text-[10px] text-slate-500 dark:text-slate-400 font-mono">
                  {{ formatAttachmentSize(selectedFile.size) }}
                </div>
              </div>
            </div>
            <button
              type="button"
              @click="clearSelectedFile"
              aria-label="Hapus lampiran terpilih"
              title="Batalkan file"
              class="p-1 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-white/70 dark:hover:bg-slate-800 cursor-pointer shrink-0"
            >
              <X class="w-3.5 h-3.5" />
            </button>
          </div>

          <!-- Chat Input Footer -->
          <div
            v-if="!canUserSend"
            class="px-3 py-2.5 bg-slate-50 dark:bg-[#0f1720] border-t border-slate-200/80 dark:border-slate-800 flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400"
          >
            <Lock class="w-3.5 h-3.5 text-amber-500 shrink-0" />
            <span>
              {{ !isChatEnabled
                ? 'Live Chat dinonaktifkan oleh Administrator.'
                : !effectiveConfig.allow_send
                  ? 'Mode Siaran — hanya Admin yang dapat mengirim pesan.'
                  : 'Pengiriman pesan dibatasi untuk role tertentu.' }}
            </span>
          </div>

          <form
            v-else
            @submit.prevent="sendMessage()"
            class="p-2 bg-white dark:bg-[#111820] border-t border-slate-200/80 dark:border-slate-800 flex items-center gap-1 font-sans"
          >
            <input
              ref="fileInputRef"
              type="file"
              accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip"
              class="hidden"
              @change="onFileSelected"
            />

            <button
              v-if="allowAttachments"
              type="button"
              :disabled="isSending"
              @click="triggerFilePicker"
              aria-label="Lampirkan file atau foto"
              :title="`Lampirkan file/foto (maks ${effectiveConfig.maxAttachmentMb} MB)`"
              class="p-1.5 rounded-lg text-slate-500 dark:text-slate-400 hover:text-[#005851] dark:hover:text-[#5eead4] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer shrink-0 disabled:opacity-40"
            >
              <Paperclip class="w-4 h-4" />
            </button>

            <button
              v-if="allowStickers"
              type="button"
              :disabled="isSending"
              @click="showStickerPicker = !showStickerPicker"
              aria-label="Pilih sticker Live Chat"
              title="Kirim sticker"
              class="p-1.5 rounded-lg transition-colors cursor-pointer shrink-0 disabled:opacity-40"
              :class="showStickerPicker
                ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/20 text-[#005851] dark:text-[#5eead4]'
                : 'text-slate-500 dark:text-slate-400 hover:text-[#005851] dark:hover:text-[#5eead4] hover:bg-slate-100 dark:hover:bg-slate-800'"
            >
              <Smile class="w-4 h-4" />
            </button>

            <input
              v-model="inputMessage"
              type="text"
              :maxlength="effectiveConfig.maxMessageLength"
              :placeholder="activePeer
                ? `Kirim pesan ke ${activePeer.name}...`
                : (effectiveConfig.enterToSend ? 'Ketik pesan (Enter)...' : 'Ketik pesan lalu klik Kirim...')"
              class="flex-1 min-w-0 clinical-input px-2.5 py-1.5"
              :disabled="isSending"
              @paste="onPasteFile"
              @keydown.enter.exact.prevent="handleComposerEnter()"
            />

            <button
              type="submit"
              :disabled="(!inputMessage.trim() && !selectedFile) || isSending"
              class="clinical-btn-primary shrink-0 disabled:opacity-40 disabled:cursor-not-allowed"
            >
              <span v-if="isSending" class="w-3 h-3 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <Send v-else class="w-3.5 h-3.5" />
              <span class="hidden sm:inline">Kirim</span>
            </button>
          </form>
        </template>
      </div>
    </transition>

    <!-- Floating Toggle Pill -->
    <div class="flex justify-end font-sans">
      <button
        type="button"
        @click="toggleChat"
        class="group relative flex items-center gap-2 px-3 py-1.5 rounded-full bg-white dark:bg-[#111820] hover:bg-[#E6F7F5]/60 dark:hover:bg-[#16202a] text-slate-900 dark:text-slate-100 border border-slate-200/90 dark:border-slate-700 hover:border-[#00A99D]/60 shadow-md transition-colors cursor-pointer"
        :class="isOpen ? 'ring-2 ring-[#005851] dark:ring-[#00A99D] ring-offset-1 dark:ring-offset-[#0b1116]' : ''"
        title="Buka Live Chat Reverb"
      >
        <div class="relative flex items-center justify-center w-6 h-6 rounded-full bg-[#005851] text-white">
          <MessageSquare class="w-3.5 h-3.5" />
          <span
            class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full ring-1 ring-white dark:ring-[#111820]"
            :class="!isChatEnabled ? 'bg-rose-500' : (wsConnected ? 'bg-[#99CC33]' : 'bg-[#00A99D]')"
          ></span>
        </div>

        <div class="text-left pr-0.5">
          <span class="block text-[11px] font-bold text-slate-900 dark:text-slate-100 tracking-tight leading-tight">
            Live Chat
          </span>
          <span
            class="block text-[9px] font-mono leading-none font-medium"
            :class="!isChatEnabled ? 'text-rose-500' : 'text-emerald-700 dark:text-[#4fd1c5]'"
          >
            {{ !isChatEnabled
              ? 'Nonaktif'
              : (showOnlineUsers && onlineCount > 0
                ? `${onlineCount} online`
                : (wsConnected ? 'Reverb Active' : 'Online')) }}
          </span>
        </div>

        <span
          v-if="totalUnreadBadge > 0"
          class="ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-rose-500 text-white tabular-nums"
        >
          {{ totalUnreadBadge > 9 ? '9+' : totalUnreadBadge }}
        </span>
      </button>
    </div>
  </div>
</template>
