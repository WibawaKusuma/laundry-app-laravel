<script setup>
import { Store, Phone, MapPin, Users, ArrowRightLeft, Check, Edit3 } from '@lucide/vue';

defineProps({
  branch: {
    type: Object,
    required: true,
  },
  isActiveBranch: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['switch', 'edit']);
</script>

<template>
  <div 
    class="bg-white rounded-3xl border p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between"
    :class="isActiveBranch ? 'border-indigo-400 ring-4 ring-indigo-500/10' : 'border-slate-200/80'"
  >
    <div class="space-y-3.5">
      <div class="flex items-start justify-between">
        <div class="flex items-center gap-3">
          <div 
            class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0"
            :class="isActiveBranch ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-300' : 'bg-indigo-50 text-indigo-600'"
          >
            <Store class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-800 text-base leading-tight">{{ branch.name }}</h3>
            <span class="text-[11px] font-mono text-slate-400">/{{ branch.slug }}</span>
          </div>
        </div>
        
        <div class="flex items-center gap-1.5">
          <span 
            v-if="isActiveBranch"
            class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center gap-1"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-pulse"></span>
            Outlet Aktif
          </span>
          <span 
            v-else
            class="px-2.5 py-1 rounded-full text-[10px] font-bold border"
            :class="branch.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
          >
            {{ branch.is_active ? 'Aktif' : 'Nonaktif' }}
          </span>
        </div>
      </div>

      <div class="space-y-2 text-xs text-slate-600 pt-3 border-t border-slate-100">
        <div class="flex items-center gap-2">
          <Phone class="w-3.5 h-3.5 text-slate-400 shrink-0" />
          <span class="font-medium text-slate-700">{{ branch.phone || '-' }}</span>
        </div>
        <div class="flex items-start gap-2">
          <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" />
          <span class="line-clamp-2 text-slate-500">{{ branch.address || '-' }}</span>
        </div>
        <div class="flex items-center gap-2">
          <Users class="w-3.5 h-3.5 text-slate-400 shrink-0" />
          <span class="font-medium text-slate-700">{{ branch.staff_count || 0 }} Karyawan Terdaftar</span>
        </div>
      </div>
    </div>

    <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2">
      <div 
        v-if="isActiveBranch"
        class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-xs font-bold flex items-center gap-1.5 min-h-[42px] select-none"
      >
        <Check class="w-3.5 h-3.5" />
        <span>Sedang Digunakan</span>
      </div>
      <button 
        v-else
        @click="$emit('switch', branch.id)" 
        class="px-3.5 py-2 rounded-xl bg-slate-50 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 text-xs font-bold transition-all flex items-center gap-1.5 min-h-[42px] cursor-pointer"
      >
        <ArrowRightLeft class="w-3.5 h-3.5 text-slate-400" />
        <span>Buka Cabang Ini</span>
      </button>
      <button 
        @click="$emit('edit', branch)" 
        class="px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 border border-slate-200 text-xs font-bold transition-colors min-h-[42px] flex items-center gap-1.5 cursor-pointer"
      >
        <Edit3 class="w-3.5 h-3.5 text-slate-400" />
        <span>Edit</span>
      </button>
    </div>
  </div>
</template>
