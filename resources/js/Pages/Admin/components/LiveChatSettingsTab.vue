<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useConfirm } from '../../../composables/useConfirm';
import {
  Bell,
  Clock,
  Lock,
  MessageSquare,
  Paperclip,
  Power,
  Radio,
  RotateCcw,
  Save,
  ShieldCheck,
  Sliders,
  Smile,
  Trash2,
  Users,
} from 'lucide-vue-next';

const props = defineProps({
  settings: { type: Object, required: true },
  stats: { type: Object, default: () => ({ total_messages: 0, last_message_at: null }) },
  roles: { type: Array, default: () => [] },
});

const { confirmDialog } = useConfirm();
const isResetting = ref(false);
const isClearing = ref(false);

const buildFormState = (src = {}) => ({
  enabled: src.enabled ?? true,
  allow_send: src.allow_send ?? true,
  allow_personal_chat: src.allow_personal_chat ?? true,
  show_online_users: src.show_online_users ?? true,
  allow_attachments: src.allow_attachments ?? true,
  allow_stickers: src.allow_stickers ?? true,
  allowed_roles: Array.isArray(src.allowed_roles) ? [...src.allowed_roles] : [],
  title: src.title || 'Komunikasi Wilker BKK',
  channel_label: src.channel_label || 'chat-channel',
  welcome_title: src.welcome_title || 'Koordinasi Induk & 6 Wilker BKK',
  welcome_message:
    src.welcome_message ||
    'Pesan disiarkan instan ke seluruh petugas BKK Kelas I Bandung melalui Laravel Reverb.',
  history_limit: Number(src.history_limit ?? 50),
  max_message_length: Number(src.max_message_length ?? 1000),
  max_attachment_mb: Number(src.max_attachment_mb ?? 5),
  polling_interval_sec: Number(src.polling_interval_sec ?? 4),
  show_timestamps: src.show_timestamps ?? true,
  sound_default_enabled: src.sound_default_enabled ?? true,
});

const form = useForm(buildFormState(props.settings));

watch(
  () => props.settings,
  (next) => {
    if (!next) return;
    const mapped = buildFormState(next);
    Object.keys(mapped).forEach((key) => {
      form[key] = mapped[key];
    });
  },
  { deep: true }
);

const toggleAllowedRole = (roleName) => {
  const idx = form.allowed_roles.indexOf(roleName);
  if (idx >= 0) {
    form.allowed_roles.splice(idx, 1);
  } else {
    form.allowed_roles.push(roleName);
  }
};

const clearRoleRestrictions = () => {
  form.allowed_roles = [];
};

const roleRestrictionSummary = computed(() => {
  if (!form.enabled) return 'Live Chat nonaktif untuk seluruh pegawai (kecuali kontrol Admin).';
  if (!form.allow_send) return 'Mode Siaran Admin (hanya Admin/Super Admin dapat mengirim pesan).';
  if (form.allowed_roles.length === 0) return 'Semua pegawai aktif yang login dapat mengirim pesan.';
  return `Terbatas pada ${form.allowed_roles.length} role terpilih (+ Admin/Super Admin).`;
});

const saveSettings = () => {
  form.put('/manajemen-user/live-chat/settings', {
    preserveScroll: true,
  });
};

const handleResetDefaults = async () => {
  const ok = await confirmDialog({
    title: 'Reset Pengaturan Live Chat?',
    message: 'Seluruh pengaturan tampilan, batas pesan, dan pembatasan role akan dikembalikan ke konfigurasi bawaan.',
    confirmText: 'Ya, Reset Default',
    cancelText: 'Batal',
    variant: 'warning',
  });
  if (!ok) return;

  isResetting.value = true;
  router.post(
    '/manajemen-user/live-chat/settings/reset',
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        isResetting.value = false;
      },
    }
  );
};

const handleClearHistory = async () => {
  const total = Number(props.stats?.total_messages || 0);
  const ok = await confirmDialog({
    title: 'Hapus Seluruh Riwayat Live Chat?',
    message:
      total > 0
        ? `Sebanyak ${total} pesan tersimpan di database akan dihapus permanen dan tidak dapat dipulihkan.`
        : 'Bersihkan seluruh riwayat pesan Live Chat di database?',
    confirmText: 'Hapus Permanen',
    cancelText: 'Batal',
    variant: 'danger',
  });
  if (!ok) return;

  isClearing.value = true;
  router.delete('/manajemen-user/live-chat/history', {
    preserveScroll: true,
    onFinish: () => {
      isClearing.value = false;
    },
  });
};
</script>

<template>
  <form @submit.prevent="saveSettings" class="space-y-4">
    <!-- Top Status & Action Banner -->
    <div class="clinical-surface p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="flex items-start gap-3">
        <div
          class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
          :class="form.enabled
            ? 'bg-[#E6F7F5] dark:bg-[#00A99D]/15 text-[#005851] dark:text-[#5eead4]'
            : 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400'"
        >
          <MessageSquare class="w-5 h-5" />
        </div>
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
              Pengaturan Global Fitur Live Chat
            </h2>
            <span
              class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide"
              :class="form.enabled
                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'
                : 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800'"
            >
              {{ form.enabled ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
          <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
            {{ roleRestrictionSummary }}
            <span v-if="settings.updated_at" class="ml-1.5 text-slate-400">
              &bull; Terakhir diperbarui {{ settings.updated_at }}<span v-if="settings.updated_by"> oleh {{ settings.updated_by }}</span>
            </span>
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button
          type="button"
          :disabled="isResetting || form.processing"
          @click="handleResetDefaults"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111820] hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer disabled:opacity-50"
        >
          <RotateCcw class="w-3.5 h-3.5 text-slate-500" />
          <span>Reset Default</span>
        </button>

        <button
          type="submit"
          :disabled="form.processing"
          class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-[#005851] hover:bg-[#00443e] text-white text-xs font-semibold shadow-xs cursor-pointer disabled:opacity-50"
        >
          <Save class="w-3.5 h-3.5" />
          <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}</span>
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
      <!-- Left Column: Access & Mode Controls -->
      <div class="lg:col-span-7 space-y-4">
        <section class="clinical-surface p-4 space-y-4">
          <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-2.5">
            <ShieldCheck class="w-4 h-4 text-[#00A99D]" />
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
              Ketersediaan &amp; Hak Akses Pengiriman
            </h3>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Master Enable Switch -->
            <label
              class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
              :class="form.enabled
                ? 'border-[#00A99D]/60 bg-[#E6F7F5]/40 dark:bg-[#00A99D]/10'
                : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0d141b]'"
            >
              <input
                v-model="form.enabled"
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
              <div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <Power class="w-3.5 h-3.5 text-[#00A99D]" />
                  <span>Aktifkan Fitur Live Chat</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Jika dimatikan, widget Live Chat disembunyikan untuk seluruh petugas non-admin.
                </p>
              </div>
            </label>

            <!-- Allow Send vs Read-Only Mode -->
            <label
              class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
              :class="form.allow_send
                ? 'border-[#00A99D]/60 bg-[#E6F7F5]/40 dark:bg-[#00A99D]/10'
                : 'border-amber-300 dark:border-amber-800 bg-amber-50/60 dark:bg-amber-950/25'"
            >
              <input
                v-model="form.allow_send"
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
              <div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <Lock class="w-3.5 h-3.5 text-amber-500" />
                  <span>Izinkan Petugas Mengirim Pesan</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Matikan untuk mengaktifkan <strong>Mode Siaran</strong> (hanya Admin/Super Admin bisa menulis).
                </p>
              </div>
            </label>

            <!-- Online Users Presence Toggle -->
            <label
              class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
              :class="form.show_online_users
                ? 'border-[#00A99D]/60 bg-[#E6F7F5]/40 dark:bg-[#00A99D]/10'
                : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0d141b]'"
            >
              <input
                v-model="form.show_online_users"
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
              <div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <Users class="w-3.5 h-3.5 text-[#00A99D]" />
                  <span>Tampilkan Petugas Online</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Menampilkan daftar petugas yang sedang aktif &amp; indikator status Online di jendela Live Chat.
                </p>
              </div>
            </label>

            <!-- Personal 1-on-1 Chat Toggle -->
            <label
              class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
              :class="form.allow_personal_chat
                ? 'border-[#00A99D]/60 bg-[#E6F7F5]/40 dark:bg-[#00A99D]/10'
                : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0d141b]'"
            >
              <input
                v-model="form.allow_personal_chat"
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
              <div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <MessageSquare class="w-3.5 h-3.5 text-[#00A99D]" />
                  <span>Izinkan Chat Personal (1-on-1)</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Memungkinkan petugas mengirim pesan pribadi langsung ke rekan kerja tertentu.
                </p>
              </div>
            </label>

            <!-- File Upload Toggle -->
            <label
              class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
              :class="form.allow_attachments
                ? 'border-[#00A99D]/60 bg-[#E6F7F5]/40 dark:bg-[#00A99D]/10'
                : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0d141b]'"
            >
              <input
                v-model="form.allow_attachments"
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
              <div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <Paperclip class="w-3.5 h-3.5 text-[#00A99D]" />
                  <span>Izinkan Upload File &amp; Foto</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Petugas dapat melampirkan foto dokumentasi, PDF, Excel, Word, atau ZIP di ruang umum &amp; DM.
                </p>
              </div>
            </label>

            <!-- Sticker Toggle -->
            <label
              class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
              :class="form.allow_stickers
                ? 'border-[#00A99D]/60 bg-[#E6F7F5]/40 dark:bg-[#00A99D]/10'
                : 'border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0d141b]'"
            >
              <input
                v-model="form.allow_stickers"
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
              <div>
                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <Smile class="w-3.5 h-3.5 text-[#00A99D]" />
                  <span>Izinkan Kirim Sticker</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                  Menyediakan paket sticker koordinasi BKK &amp; ekspresi cepat langsung dari kotak chat.
                </p>
              </div>
            </label>
          </div>

          <!-- Role Restriction Matrix -->
          <div class="space-y-2 pt-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                <Users class="w-3.5 h-3.5 text-[#00A99D]" />
                <span>Pembatasan Role Pengirim Pesan</span>
              </div>
              <button
                v-if="form.allowed_roles.length > 0"
                type="button"
                @click="clearRoleRestrictions"
                class="text-[11px] font-semibold text-[#005851] dark:text-[#5eead4] hover:underline cursor-pointer"
              >
                Izinkan Semua Role
              </button>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Kosongkan pilihan jika seluruh pegawai aktif boleh mengirim pesan. Admin &amp; Super Admin selalu memiliki akses penuh.
            </p>
            <div class="flex flex-wrap gap-1.5 pt-1">
              <button
                v-for="role in roles"
                :key="role.id || role.name"
                type="button"
                @click="toggleAllowedRole(role.name)"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer"
                :class="form.allowed_roles.includes(role.name)
                  ? 'bg-[#005851] text-white border-[#005851]'
                  : 'bg-slate-50 dark:bg-[#132623] text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-[#00A99D]'"
              >
                <span>{{ role.label || role.name }}</span>
              </button>
            </div>
          </div>
        </section>

        <!-- Identity & Welcome Banner -->
        <section class="clinical-surface p-4 space-y-3">
          <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-2.5">
            <Radio class="w-4 h-4 text-[#00A99D]" />
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
              Identitas &amp; Pesan Sambutan Ruang Chat
            </h3>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                Judul Header Widget
              </label>
              <input
                v-model="form.title"
                type="text"
                maxlength="80"
                required
                class="w-full clinical-input px-3 py-1.5 text-xs"
              />
              <p v-if="form.errors.title" class="text-[11px] text-rose-500 mt-1">{{ form.errors.title }}</p>
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                Label Channel
              </label>
              <input
                v-model="form.channel_label"
                type="text"
                maxlength="50"
                required
                class="w-full clinical-input px-3 py-1.5 text-xs font-mono"
              />
              <p v-if="form.errors.channel_label" class="text-[11px] text-rose-500 mt-1">{{ form.errors.channel_label }}</p>
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
              Judul Kartu Sambutan
            </label>
            <input
              v-model="form.welcome_title"
              type="text"
              maxlength="100"
              required
              class="w-full clinical-input px-3 py-1.5 text-xs"
            />
          </div>

          <div>
            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
              Isi Pesan Sambutan / Panduan
            </label>
            <textarea
              v-model="form.welcome_message"
              rows="2"
              maxlength="300"
              required
              class="w-full clinical-input px-3 py-1.5 text-xs"
            ></textarea>
          </div>
        </section>
      </div>

      <!-- Right Column: Performance Limits, Defaults, Moderation -->
      <div class="lg:col-span-5 space-y-4">
        <section class="clinical-surface p-4 space-y-3">
          <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-2.5">
            <Sliders class="w-4 h-4 text-[#00A99D]" />
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
              Batas Pesan, Performa &amp; Tampilan Bawaan
            </h3>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
              <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                Riwayat (10–200)
              </label>
              <input
                v-model.number="form.history_limit"
                type="number"
                min="10"
                max="200"
                required
                class="w-full clinical-input px-2.5 py-1.5 text-xs tabular-nums"
              />
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                Maks. Karakter
              </label>
              <input
                v-model.number="form.max_message_length"
                type="number"
                min="100"
                max="2000"
                step="50"
                required
                class="w-full clinical-input px-2.5 py-1.5 text-xs tabular-nums"
              />
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                Maks. File (MB)
              </label>
              <input
                v-model.number="form.max_attachment_mb"
                type="number"
                min="1"
                max="20"
                required
                class="w-full clinical-input px-2.5 py-1.5 text-xs tabular-nums"
              />
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">
                Polling (3–60 dtk)
              </label>
              <input
                v-model.number="form.polling_interval_sec"
                type="number"
                min="3"
                max="60"
                required
                class="w-full clinical-input px-2.5 py-1.5 text-xs tabular-nums"
              />
            </div>
          </div>

          <div class="space-y-2 pt-1">
            <label class="flex items-center justify-between p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/40">
              <div class="flex items-center gap-2">
                <Clock class="w-3.5 h-3.5 text-[#00A99D]" />
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                  Tampilkan Stempel Waktu Pesan
                </span>
              </div>
              <input
                v-model="form.show_timestamps"
                type="checkbox"
                class="rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
            </label>

            <label class="flex items-center justify-between p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/40">
              <div class="flex items-center gap-2">
                <Bell class="w-3.5 h-3.5 text-[#00A99D]" />
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                  Aktifkan Nada Notifikasi Bawaan
                </span>
              </div>
              <input
                v-model="form.sound_default_enabled"
                type="checkbox"
                class="rounded border-slate-300 text-[#005851] focus:ring-[#00A99D]"
              />
            </label>
          </div>
        </section>

        <!-- Moderation & Cleanup -->
        <section class="clinical-surface p-4 space-y-3 border border-rose-200/70 dark:border-rose-900/50">
          <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
            <div class="flex items-center gap-2">
              <Trash2 class="w-4 h-4 text-rose-500" />
              <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                Moderasi &amp; Riwayat Pesan
              </h3>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 tabular-nums">
              {{ stats.total_messages || 0 }} pesan
            </span>
          </div>

          <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
            Admin &amp; Super Admin dapat menghapus pesan satu per satu langsung dari jendela Live Chat, atau membersihkan seluruh riwayat percakapan di sini.
            <span v-if="stats.last_message_at" class="block mt-1 text-slate-600 dark:text-slate-300 font-medium">
              Pesan terakhir tercatat: {{ stats.last_message_at }}
            </span>
          </p>

          <button
            type="button"
            :disabled="isClearing || !stats.total_messages"
            @click="handleClearHistory"
            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <Trash2 class="w-3.5 h-3.5" />
            <span>{{ isClearing ? 'Membersihkan...' : 'Hapus Semua Riwayat Chat' }}</span>
          </button>
        </section>
      </div>
    </div>
  </form>
</template>
