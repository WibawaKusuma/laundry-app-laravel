<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { 
  CheckCircle2, AlertCircle, AlertTriangle, Info, X, ArrowUpRight, RotateCcw 
} from '@lucide/vue';

const page = usePage();
const toasts = ref([]);

const typeConfig = {
  success: {
    title: 'Berhasil',
    icon: CheckCircle2,
    badgeBg: 'bg-emerald-50 text-emerald-600 border-emerald-200/80',
    dot: 'bg-emerald-500',
    bar: 'bg-emerald-500',
  },
  error: {
    title: 'Terjadi Kesalahan',
    icon: AlertCircle,
    badgeBg: 'bg-rose-50 text-rose-600 border-rose-200/80',
    dot: 'bg-rose-500',
    bar: 'bg-rose-500',
  },
  warning: {
    title: 'Peringatan',
    icon: AlertTriangle,
    badgeBg: 'bg-amber-50 text-amber-600 border-amber-200/80',
    dot: 'bg-amber-500',
    bar: 'bg-amber-500',
  },
  info: {
    title: 'Informasi',
    icon: Info,
    badgeBg: 'bg-indigo-50 text-indigo-600 border-indigo-200/80',
    dot: 'bg-indigo-500',
    bar: 'bg-indigo-500',
  },
};

const removeToast = (id) => {
  const index = toasts.value.findIndex((t) => t.id === id);
  if (index !== -1) {
    if (toasts.value[index].timer) clearTimeout(toasts.value[index].timer);
    toasts.value.splice(index, 1);
  }
};

const handleActionClick = (toast) => {
  if (toast.action?.onClick) toast.action.onClick();
  removeToast(toast.id);
};

const addToast = ({ message, type = 'success', title = null, action = null, duration = 4200 }) => {
  if (!message) return;

  // Cek duplikasi pesan yang persis sama dalam rentang waktu singkat
  const existing = toasts.value.find((t) => t.message === message && t.type === type);
  if (existing) {
    existing.timestamp = Date.now();
    return;
  }

  const id = Date.now() + Math.random().toString(36).substring(2, 6);
  const cfg = typeConfig[type] || typeConfig.success;

  const toastItem = {
    id,
    title: title || cfg.title,
    message,
    type: typeConfig[type] ? type : 'success',
    action,
    duration,
  };

  toastItem.timer = setTimeout(() => {
    removeToast(id);
  }, duration);

  // Batasi maksimal 4 notifikasi bertumpuk agar tidak memadati layar
  if (toasts.value.length >= 4) {
    const oldest = toasts.value.shift();
    if (oldest?.timer) clearTimeout(oldest.timer);
  }

  toasts.value.push(toastItem);
};

// Watcher untuk Inertia flash message
watch(
  () => [page.props.flash?.success, page.props.flash?.error, page.props.flash?.warning, page.props.flash?.info],
  ([s, e, w, i]) => {
    if (s) addToast({ message: s, type: 'success' });
    if (e) addToast({ message: e, type: 'error' });
    if (w) addToast({ message: w, type: 'warning' });
    if (i) addToast({ message: i, type: 'info' });
  },
  { deep: true, immediate: true }
);

let unbindSuccess = null;
let customEventHandler = null;

onMounted(() => {
  unbindSuccess = router.on('success', (event) => {
    const flash = event.detail.page?.props?.flash;
    if (flash?.success) addToast({ message: flash.success, type: 'success' });
    if (flash?.error) addToast({ message: flash.error, type: 'error' });
    if (flash?.warning) addToast({ message: flash.warning, type: 'warning' });
    if (flash?.info) addToast({ message: flash.info, type: 'info' });
  });

  // Handler custom event window agar komponen Vue lain bisa memanggil window.$toast(...) atau useToast()
  customEventHandler = (e) => {
    if (typeof e.detail === 'string') {
      addToast({ message: e.detail });
    } else if (e.detail?.message) {
      addToast(e.detail);
    }
  };

  window.addEventListener('toast', customEventHandler);
  window.$toast = (detail) => {
    if (typeof detail === 'string') addToast({ message: detail });
    else if (detail?.message) addToast(detail);
  };
});

onUnmounted(() => {
  if (unbindSuccess) unbindSuccess();
  if (customEventHandler) window.removeEventListener('toast', customEventHandler);
  toasts.value.forEach((t) => t.timer && clearTimeout(t.timer));
});
</script>

<template>
  <div class="fixed top-4 right-4 z-[9999] flex flex-col gap-2.5 pointer-events-none max-w-md w-full px-3 sm:px-0">
    <TransitionGroup
      enter-active-class="transition-all duration-350 ease-out"
      enter-from-class="opacity-0 translate-x-8 translate-y-[-8px] scale-95"
      enter-to-class="opacity-100 translate-x-0 translate-y-0 scale-100"
      leave-active-class="transition-all duration-250 ease-in"
      leave-from-class="opacity-100 translate-x-0 scale-100 max-h-36"
      leave-to-class="opacity-0 translate-x-12 scale-90 max-h-0 mb-0 py-0"
    >
      <div
        v-for="toast in toasts"
        :key="toast.id"
        class="pointer-events-auto bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_12px_30px_rgba(15,23,42,0.12),0_2px_8px_rgba(15,23,42,0.06)] border border-slate-200/90 p-3 sm:p-3.5 flex items-center gap-3 relative overflow-hidden transition-all duration-200 hover:shadow-xl hover:border-slate-300"
      >
        <!-- Icon Badge -->
        <div
          class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border shadow-2xs"
          :class="typeConfig[toast.type]?.badgeBg"
        >
          <component :is="typeConfig[toast.type]?.icon || CheckCircle2" class="w-4.5 h-4.5 stroke-[2.2]" />
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="typeConfig[toast.type]?.dot"></span>
            <span class="text-xs font-bold text-slate-900 tracking-tight truncate">{{ toast.title }}</span>
          </div>
          <p class="text-xs text-slate-500 font-medium truncate mt-0.5">
            {{ toast.message }}
          </p>
        </div>

        <!-- Inline Action Button (e.g. Batalkan / Undo) -->
        <button
          v-if="toast.action"
          type="button"
          @click="handleActionClick(toast)"
          class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl font-bold text-xs bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white shadow-sm shadow-indigo-200 transition-all cursor-pointer"
        >
          <RotateCcw v-if="toast.action.label?.toLowerCase().includes('batal') || toast.action.label?.toLowerCase().includes('undo')" class="w-3.5 h-3.5 stroke-[2.5]" />
          <ArrowUpRight v-else class="w-3.5 h-3.5" />
          <span>{{ toast.action.label || 'Lihat' }}</span>
        </button>

        <!-- Close Button -->
        <button
          type="button"
          @click="removeToast(toast.id)"
          class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100 transition-colors shrink-0 cursor-pointer"
          title="Tutup Notifikasi"
        >
          <X class="w-4 h-4" />
        </button>

        <!-- Dynamic Progress Bar Timer -->
        <div
          class="absolute bottom-0 left-0 h-0.5 w-full toast-progress opacity-70"
          :class="typeConfig[toast.type]?.bar"
          :style="{ animationDuration: `${toast.duration}ms` }"
        ></div>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
@keyframes toastShrink {
  from {
    width: 100%;
  }
  to {
    width: 0%;
  }
}

.toast-progress {
  animation: toastShrink linear forwards;
}
</style>
