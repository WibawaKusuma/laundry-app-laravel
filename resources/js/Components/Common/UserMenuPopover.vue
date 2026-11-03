<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
  ChevronsUpDown, LogOut, KeyRound, 
  Store, ChevronRight, User, Check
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
  availableBranches: {
    type: Array,
    default: () => [],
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

const cleanBranchName = (name) => (name || '').replace(/^(cabang|outlet)\s+/i, '').trim() || 'Utama';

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

const handleSwitchBranch = (branchId) => {
  if (branchId !== props.branch.id) {
    router.post('/branches/switch', { branch_id: branchId }, {
      preserveScroll: true,
      onSuccess: () => closePopover(),
    });
  }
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
            ? 'fixed left-16 bottom-4 w-76 ml-2' 
            : 'absolute bottom-full left-0 right-0 mb-2'
        ]"
      >
        <!-- Header User Identity (Clean non-bold name) -->
        <div class="flex items-start justify-between pb-3 border-b border-slate-100">
          <div class="min-w-0 pr-2">
            <div class="text-sm font-normal text-slate-800 tracking-tight break-words">
              {{ user.name }}
            </div>
            <div class="text-[11px] text-slate-500 font-normal truncate mt-0.5">
              {{ user.email || `${user.username || user.role}@islaundry.id` }}
            </div>
          </div>
          <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
            {{ user.role }}
          </span>
        </div>

        <!-- Branch Section: Switcher for Owner, Info for Cashier -->
        <div class="my-3">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1 mb-1.5">
            {{ isOwner && availableBranches.length > 1 ? 'Pilih Cabang Aktif' : 'Cabang Bertugas' }}
          </div>

          <!-- Multi-branch Switcher for Owner -->
          <div v-if="isOwner && availableBranches.length > 1" class="space-y-1">
            <button
              v-for="b in availableBranches"
              :key="b.id"
              type="button"
              @click="handleSwitchBranch(b.id)"
              class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-normal transition-all cursor-pointer"
              :class="b.id === branch.id 
                ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/80 shadow-2xs font-medium' 
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent'"
            >
              <div class="flex items-center gap-2 min-w-0">
                <Store class="w-4 h-4 shrink-0" :class="b.id === branch.id ? 'text-indigo-600' : 'text-slate-400'" />
                <span class="truncate">{{ cleanBranchName(b.name) }}</span>
              </div>
              <Check v-if="b.id === branch.id" class="w-4 h-4 text-indigo-600 shrink-0 ml-1.5" />
            </button>
          </div>

          <!-- Static Branch Card for Cashier or Single Branch -->
          <div v-else class="px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
            <Store class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="text-xs font-normal text-slate-800 truncate">{{ cleanBranchName(branch.name) }}</span>
          </div>
        </div>

        <!-- Personal Account Action: Ubah Password -->
        <div class="pt-1 pb-2 border-t border-slate-100">
          <button
            type="button"
            @click="openPasswordModal"
            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-normal text-slate-700 hover:bg-slate-100 hover:text-indigo-600 transition-colors cursor-pointer group"
          >
            <div class="flex items-center gap-2.5">
              <KeyRound class="w-4 h-4 text-slate-400 group-hover:text-indigo-600 transition-colors" />
              <span>Ubah Password</span>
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
        <div class="text-xs font-normal text-slate-800 truncate tracking-tight">
          {{ user.name }}
        </div>
        <div class="text-[11px] text-slate-500 font-normal truncate mt-0.5 flex items-center gap-1.5">
          <span class="font-bold text-indigo-600 uppercase text-[10px] tracking-wider">{{ user.role }}</span>
          <span class="text-slate-300">•</span>
          <span class="truncate text-slate-700">{{ cleanBranchName(branch.name) }}</span>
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
        :title="`${user.name} (${user.role}) • ${cleanBranchName(branch.name)} (Klik untuk opsi akun)`"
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
