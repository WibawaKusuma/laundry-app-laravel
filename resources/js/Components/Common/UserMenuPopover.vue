<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import { 
  Crown, ChevronsUpDown, LogOut, Building2, Sliders, 
  CheckCircle2, Sparkles, X, ChevronRight, User
} from '@lucide/vue';

const props = defineProps({
  user: {
    type: Object,
    required: true,
  },
  tenant: {
    type: Object,
    required: true,
  },
  branch: {
    type: Object,
    required: true,
  },
  isCollapsed: {
    type: Boolean,
    default: false,
  },
  isOwner: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['logout']);

const isOpen = ref(false);
const popoverRef = ref(null);

const toggleOpen = () => {
  isOpen.value = !isOpen.value;
};

const closePopover = () => {
  isOpen.value = false;
};

const handleClickOutside = (event) => {
  if (popoverRef.value && !popoverRef.value.contains(event.target)) {
    closePopover();
  }
};

onMounted(() => {
  window.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  window.removeEventListener('click', handleClickOutside);
});
</script>

<template>
  <div ref="popoverRef" class="relative">
    <!-- Popover Card (Floats directly above the footer) -->
    <Teleport to="body" :disabled="!isCollapsed">
      <div
        v-if="isOpen"
        class="bg-white rounded-3xl p-4 shadow-[0_20px_50px_rgba(15,23,42,0.18)] border border-slate-200/90 text-slate-800 z-[999] animate-in fade-in zoom-in-95 duration-150"
        :class="[
          isCollapsed 
            ? 'fixed left-20 bottom-4 w-76 ml-2' 
            : 'absolute bottom-full left-2 right-2 mb-2'
        ]"
      >
        <!-- Header User Info -->
        <div class="flex items-start justify-between pb-3 border-b border-slate-100">
          <div class="min-w-0 pr-2">
            <div class="text-xs font-black text-slate-900 truncate">
              {{ user.name }}
            </div>
            <div class="text-[11px] text-slate-500 font-medium truncate mt-0.5">
              {{ user.email || `${user.role}@${tenant.brand_name?.toLowerCase().replace(/\s+/g, '')}.id` }}
            </div>
          </div>
          <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 shrink-0">
            {{ user.role }}
          </span>
        </div>

        <!-- Subscription / Plan Info Card -->
        <div class="my-3 p-3 rounded-2xl bg-gradient-to-br from-indigo-50/90 via-purple-50/50 to-slate-50 border border-indigo-100/90">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5">
              <Crown class="w-4 h-4 text-indigo-600" />
              <span class="text-xs font-black text-indigo-950 uppercase tracking-tight">
                {{ tenant.package_plan }} Plan
              </span>
            </div>
            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full">
              <CheckCircle2 class="w-3 h-3 text-emerald-600" />
              <span>Aktif</span>
            </span>
          </div>

          <div class="mt-2 pt-2 border-t border-indigo-100/70 flex items-center justify-between text-[11px] text-slate-600 font-medium">
            <span>Cabang Terpilih:</span>
            <span class="font-bold text-slate-800">{{ branch.name }}</span>
          </div>
        </div>

        <!-- Quick Links (Only for Owner) -->
        <div v-if="isOwner" class="space-y-1 mb-2.5">
          <Link
            href="/branches"
            @click="closePopover"
            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-indigo-600 transition-colors"
          >
            <div class="flex items-center gap-2">
              <Building2 class="w-4 h-4 text-slate-400" />
              <span>Kelola Cabang</span>
            </div>
            <ChevronRight class="w-3.5 h-3.5 text-slate-400" />
          </Link>

          <Link
            href="/settings/services"
            @click="closePopover"
            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-indigo-600 transition-colors"
          >
            <div class="flex items-center gap-2">
              <Sliders class="w-4 h-4 text-slate-400" />
              <span>Pengaturan Layanan</span>
            </div>
            <ChevronRight class="w-3.5 h-3.5 text-slate-400" />
          </Link>
        </div>

        <!-- Logout Action Button -->
        <div class="pt-2 border-t border-slate-100">
          <button
            type="button"
            @click="emit('logout')"
            class="w-full py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-xs flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
          >
            <LogOut class="w-4 h-4" />
            <span>Keluar dari Akun</span>
          </button>
        </div>
      </div>
    </Teleport>

    <!-- Trigger Button in Sidebar Footer -->
    <!-- Expanded State: Full Width Profile + Plan Card -->
    <button
      v-if="!isCollapsed"
      type="button"
      @click.stop="toggleOpen"
      class="w-full p-2.5 rounded-2xl hover:bg-slate-100/90 active:scale-98 transition-all flex items-center justify-between text-left cursor-pointer group border border-transparent hover:border-slate-200/60"
    >
      <div class="min-w-0 flex-1 pr-1">
        <div class="text-xs font-black text-slate-900 truncate tracking-tight group-hover:text-indigo-600 transition-colors">
          {{ user.name }}
        </div>
        <div class="flex items-center gap-1.5 mt-0.5">
          <span class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200/80">
            <Crown class="w-3 h-3 text-indigo-500" />
            <span>{{ tenant.package_plan }} Plan</span>
          </span>
        </div>
      </div>
      <div 
        class="text-slate-400 group-hover:text-slate-600 transition-transform duration-200 shrink-0"
        :class="{ 'rotate-180': isOpen }"
      >
        <ChevronsUpDown class="w-4 h-4" />
      </div>
    </button>

    <!-- Collapsed State: Single Centered Plan Trigger -->
    <div v-else class="flex justify-center">
      <button
        type="button"
        @click.stop="toggleOpen"
        class="w-11 h-11 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 flex items-center justify-center transition-all cursor-pointer border border-indigo-200/80 active:scale-95 shadow-2xs group"
        :title="`${user.name} • ${tenant.package_plan} Plan (Klik untuk detail)`"
      >
        <Crown class="w-5 h-5 text-indigo-600 group-hover:scale-110 transition-transform" />
      </button>
    </div>
  </div>
</template>
