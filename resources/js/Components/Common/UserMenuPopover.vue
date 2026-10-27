<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { 
  ChevronsUpDown, LogOut, KeyRound, 
  Store, ChevronRight, User, ShieldCheck
} from '@lucide/vue';
import ChangePasswordModal from '@/Components/Common/ChangePasswordModal.vue';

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
const showPasswordModal = ref(false);
const popoverRef = ref(null);

const toggleOpen = () => {
  isOpen.value = !isOpen.value;
};

const closePopover = () => {
  isOpen.value = false;
};

const openPasswordModal = () => {
  closePopover();
  showPasswordModal.value = true;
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
            ? 'fixed left-20 bottom-4 w-72 ml-2' 
            : 'absolute bottom-full left-2 right-2 mb-2'
        ]"
      >
        <!-- Header User Identity -->
        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center font-black text-sm shrink-0 border border-indigo-100/80">
            {{ user.name?.charAt(0) || 'U' }}
          </div>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
              <span class="text-xs font-black text-slate-900 truncate">{{ user.name }}</span>
              <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-100 shrink-0">
                {{ user.role }}
              </span>
            </div>
            <div class="text-[11px] text-slate-500 font-medium truncate mt-0.5">
              {{ user.email || `${user.username || user.role}@${tenant.brand_name?.toLowerCase().replace(/\s+/g, '')}.id` }}
            </div>
          </div>
        </div>

        <!-- Branch / Outlet Badge -->
        <div class="my-2.5 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-[11px]">
          <div class="flex items-center gap-1.5 text-slate-500 font-medium">
            <Store class="w-3.5 h-3.5 text-slate-400" />
            <span>Cabang Aktif:</span>
          </div>
          <span class="font-bold text-slate-800 truncate ml-1">{{ branch.name }}</span>
        </div>

        <!-- Personal Account Action: Ubah Password -->
        <div class="py-1">
          <button
            type="button"
            @click="openPasswordModal"
            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-indigo-600 transition-colors cursor-pointer group"
          >
            <div class="flex items-center gap-2.5">
              <KeyRound class="w-4 h-4 text-slate-400 group-hover:text-indigo-600 transition-colors" />
              <span>Ubah Password Akun</span>
            </div>
            <ChevronRight class="w-3.5 h-3.5 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
          </button>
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
    <!-- Expanded State: Clean Profile Card without Package Info -->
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
        <div class="text-[11px] text-slate-500 font-medium truncate mt-0.5 flex items-center gap-1.5">
          <span class="font-bold text-indigo-600 uppercase text-[10px] tracking-wider">{{ user.role }}</span>
          <span class="text-slate-300">•</span>
          <span class="truncate">{{ branch.name }}</span>
        </div>
      </div>
      <div 
        class="text-slate-400 group-hover:text-slate-600 transition-transform duration-200 shrink-0"
        :class="{ 'rotate-180': isOpen }"
      >
        <ChevronsUpDown class="w-4 h-4" />
      </div>
    </button>

    <!-- Collapsed State: Single Centered User Profile Trigger -->
    <div v-else class="flex justify-center">
      <button
        type="button"
        @click.stop="toggleOpen"
        class="w-11 h-11 rounded-xl bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 flex items-center justify-center transition-all cursor-pointer border border-slate-200/80 active:scale-95 shadow-2xs group"
        :title="`${user.name} (${user.role}) • ${branch.name}`"
      >
        <User class="w-5 h-5 group-hover:scale-105 transition-transform" />
      </button>
    </div>

    <!-- Self-Service Change Password Modal -->
    <ChangePasswordModal
      :show="showPasswordModal"
      @close="showPasswordModal = false"
    />
  </div>
</template>
