<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useGlobalFeeds } from '@/composables/useGlobalFeeds';
import {
  loadUserChatPrefs,
  saveUserChatPrefs,
  resolveEffectiveChatConfig,
  DEFAULT_USER_CHAT_PREFS,
} from '@/utils/liveChatPrefs';
import {
  MessageSquare,
  Send,
  X,
  Minimize2,
  Maximize2,
  Radio,
  Sparkles,
  CheckCheck,
  Volume2,
  VolumeX,
  RotateCw,
  Settings,
  Trash2,
  Lock,
  ExternalLink,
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
  ensureChatLoaded,
  ensureChatEchoListener,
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

// Chat UI State
const isOpen = ref(false);
const showPrefsPanel = ref(false);
const inputMessage = ref('');
const isSending = ref(false);
const deletingId = ref(null);
const sendError = ref('');
const messagesContainer = ref(null);
let pollTimer = null;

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

// Retrieve CSRF token from document meta tag if available
const getCsrfToken = () => {
  if (typeof document !== 'undefined') {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
      return meta.getAttribute('content') || '';
    }
  }
  return '';
};

// Play a synthesized chime using Web Audio API
const playChime = () => {
  if (effectiveConfig.value.isMuted || typeof window === 'undefined') return;
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    const ctx = new AudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = 'sine';
    osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
    osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.12); // A5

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
    unreadCount.value = 0;
    scrollToBottom();
    startPolling();
  } else {
    showPrefsPanel.value = false;
    stopPolling();
  }
};

// Fetch latest chat history (uses shared TTL cache unless forced / polling)
const fetchMessages = async (silent = false, force = !silent) => {
  if (!isWidgetVisible.value) return;
  const prevLen = messages.value.length;
  const lastId = prevLen > 0 ? messages.value[prevLen - 1]?.id : null;
  await ensureChatLoaded(prefix.value, { force });
  const nextLen = messages.value.length;
  const nextLastId = nextLen > 0 ? messages.value[nextLen - 1]?.id : null;

  if (nextLastId !== lastId || prevLen === 0) {
    scrollToBottom();
    if (silent && nextLen > prevLen && !isOpen.value) {
      unreadCount.value++;
      playChime();
    }
  }
};

// Start background interval polling when chat is open as fallback
const startPolling = () => {
  stopPolling();
  const intervalMs = effectiveConfig.value.pollingIntervalMs || 4000;
  pollTimer = setInterval(() => {
    if (isOpen.value && isWidgetVisible.value) {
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

// Send message via POST /chat/messages
const sendMessage = async (textToSend = null) => {
  const content = (typeof textToSend === 'string' ? textToSend : inputMessage.value).trim();
  if (!content || isSending.value || !canUserSend.value) return;

  isSending.value = true;
  sendError.value = '';

  try {
    const token = getCsrfToken();
    const res = await fetch(getUrl('/chat/messages'), {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
      body: JSON.stringify({ message: content }),
    });

    if (res.ok) {
      const data = await res.json();
      if (data.message && !messages.value.some((m) => m.id === data.message.id)) {
        messages.value.push(data.message);
        scrollToBottom();
      }
      inputMessage.value = '';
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

// Delete individual message (Admin / Super Admin moderation)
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
    } else {
      sendError.value = 'Gagal menghapus pesan dari riwayat Live Chat.';
    }
  } catch {
    sendError.value = 'Koneksi gagal saat menghapus pesan.';
  } finally {
    deletingId.value = null;
  }
};

onMounted(() => {
  if (!isWidgetVisible.value) return;

  ensureChatLoaded(prefix.value);

  ensureChatEchoListener((event) => {
    if (!isWidgetVisible.value) return;
    if (!isOpen.value) {
      unreadCount.value++;
    } else {
      scrollToBottom();
    }
    if (event.user_id !== currentUser.value?.id) {
      playChime();
    }
  });
});

onUnmounted(() => {
  stopPolling();
});
</script>

<template>
  <!-- Fixed Floating Chat Container strictly positioned at Bottom-Right -->
  <div v-if="isWidgetVisible" class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-50 font-sans">
    <!-- Expanded Chat Window Panel -->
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
          ? 'w-[calc(100vw-2rem)] sm:w-[460px] max-w-[460px] h-[min(600px,calc(100vh-100px))]'
          : 'w-[calc(100vw-2rem)] sm:w-[370px] max-w-[370px] h-[min(510px,calc(100vh-100px))]'"
      >
        <!-- Chat Header -->
        <div class="px-4 py-3 bg-white dark:bg-[#111820] border-b border-slate-100 dark:border-slate-800 flex items-center justify-between font-sans">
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
              <div class="text-[10px] text-slate-400 dark:text-slate-500 flex items-center gap-1 truncate">
                <Radio class="w-2.5 h-2.5 text-[#00A99D] shrink-0" />
                <span class="truncate">Channel: <strong class="text-slate-600 dark:text-slate-300">{{ effectiveConfig.channel_label }}</strong></span>
              </div>
            </div>
          </div>

          <!-- Window Controls -->
          <div class="flex items-center gap-0.5 text-slate-400 shrink-0">
            <!-- Mute Toggle -->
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

            <!-- User Chat Preferences Toggle -->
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

            <!-- Refresh Messages -->
            <button
              type="button"
              @click="fetchMessages()"
              class="p-1.5 rounded-lg hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
              aria-label="Perbarui riwayat chat"
              title="Perbarui riwayat"
            >
              <RotateCw class="w-3.5 h-3.5" />
            </button>

            <!-- Expand / Minimize -->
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

            <!-- Close Chat -->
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

        <!-- Chat Stream Body -->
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

          <!-- Intro Beacon Card -->
          <div class="p-3 rounded-xl bg-[#E6F7F5]/50 dark:bg-[#00A99D]/10 border border-[#99DFD6]/60 dark:border-[#00A99D]/30 text-[11px] text-slate-600 dark:text-slate-300 font-sans">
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

          <!-- Empty State -->
          <div v-if="messages.length === 0" class="py-12 text-center text-slate-400">
            <MessageSquare class="w-8 h-8 mx-auto mb-2 text-slate-300 dark:text-slate-700" />
            <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Belum ada obrolan.</p>
            <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">Kirim pesan pertama Anda kepada tim wilker!</p>
          </div>

          <!-- Messages Stream -->
          <div
            v-for="msg in messages"
            :key="msg.id"
            class="group flex items-end gap-2"
            :class="msg.user_id === currentUser?.id ? 'justify-end' : 'justify-start'"
          >
            <!-- Other User Avatar -->
            <img
              v-if="msg.user_id !== currentUser?.id"
              :src="msg.user_avatar || 'https://ui-avatars.com/api/?name=Petugas&background=0f172a&color=fff'"
              :alt="msg.user_name"
              class="w-6 h-6 rounded-full object-cover border border-slate-200 dark:border-slate-700 flex-shrink-0 mb-1"
            />

            <!-- Moderator Delete Control (left side for outgoing) -->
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

            <!-- Message Bubble -->
            <div
              class="max-w-[78%] rounded-2xl px-3.5 py-2 transition-all font-sans"
              :class="msg.user_id === currentUser?.id
                ? 'bg-[#00A99D] text-white rounded-br-xs shadow-xs'
                : 'bg-slate-100 dark:bg-[#16202a] text-slate-800 dark:text-slate-100 rounded-bl-xs border border-slate-200/60 dark:border-slate-700'"
            >
              <div
                v-if="msg.user_id !== currentUser?.id"
                class="text-[10px] font-bold text-slate-900 dark:text-white mb-0.5 flex items-center gap-1"
              >
                <span>{{ msg.user_name }}</span>
              </div>

              <p class="text-[12px] leading-relaxed break-words whitespace-pre-wrap">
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

            <!-- Moderator Delete Control (right side for incoming) -->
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
          class="p-2 bg-white dark:bg-[#111820] border-t border-slate-200/80 dark:border-slate-800 flex items-center gap-1.5 font-sans"
        >
          <input
            v-model="inputMessage"
            type="text"
            :maxlength="effectiveConfig.maxMessageLength"
            :placeholder="effectiveConfig.enterToSend ? 'Ketik pesan koordinasi (Enter)...' : 'Ketik pesan koordinasi lalu klik Kirim...'"
            class="flex-1 clinical-input px-2.5 py-1.5"
            :disabled="isSending"
            @keydown.enter.exact.prevent="handleComposerEnter()"
          />

          <button
            type="submit"
            :disabled="!inputMessage.trim() || isSending"
            class="clinical-btn-primary disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <span v-if="isSending" class="w-3 h-3 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <Send v-else class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Kirim</span>
          </button>
        </form>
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
            {{ !isChatEnabled ? 'Nonaktif' : (wsConnected ? 'Reverb Active' : 'Online') }}
          </span>
        </div>

        <span
          v-if="unreadCount > 0"
          class="ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-rose-500 text-white tabular-nums"
        >
          {{ unreadCount > 9 ? '9+' : unreadCount }}
        </span>
      </button>
    </div>
  </div>
</template>
