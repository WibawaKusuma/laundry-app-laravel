<script setup>
import { computed } from 'vue';
import { 
  ShoppingBag, Kanban, Coins, Receipt, FileText, 
  Users, Tag, Sliders, UserCheck, Store, CheckSquare, Square, Shield 
} from '@lucide/vue';

const props = defineProps({
  modules: {
    type: Array,
    default: () => [],
  },
  modelValue: {
    type: Array,
    default: () => [],
  },
  role: {
    type: String,
    default: 'kasir',
  },
});

const emit = defineEmits(['update:modelValue']);

const iconMap = {
  ShoppingBag,
  Kanban,
  Coins,
  Receipt,
  FileText,
  Users,
  Tag,
  Sliders,
  UserCheck,
  Store,
};

const getIcon = (iconName) => iconMap[iconName] || ShoppingBag;

const isOwner = computed(() => props.role === 'owner');

const toggleModule = (code) => {
  if (isOwner.value) return;
  const current = [...props.modelValue];
  const idx = current.indexOf(code);
  if (idx > -1) {
    current.splice(idx, 1);
  } else {
    current.push(code);
  }
  emit('update:modelValue', current);
};

const selectAll = () => {
  if (isOwner.value) return;
  emit('update:modelValue', props.modules.map(m => m.code));
};

const deselectAll = () => {
  if (isOwner.value) return;
  emit('update:modelValue', []);
};

// Group modules by group
const groupedModules = computed(() => {
  const groups = {};
  props.modules.forEach(m => {
    const grp = m.group || 'Lainnya';
    if (!groups[grp]) groups[grp] = [];
    groups[grp].push(m);
  });
  return groups;
});
</script>

<template>
  <div class="space-y-3 pt-2 border-t border-slate-100">
    <div class="flex items-center justify-between">
      <div>
        <label class="text-xs font-semibold text-slate-800 block">Hak Akses Modul (Permissions)</label>
        <span class="text-[11px] text-slate-400 font-normal">Centang halaman & fitur yang diizinkan untuk dibuka</span>
      </div>
      <div v-if="!isOwner" class="flex items-center gap-2">
        <button 
          type="button" 
          @click="selectAll" 
          class="text-[11px] text-indigo-600 hover:text-indigo-800 font-medium hover:underline cursor-pointer"
        >
          Pilih Semua
        </button>
        <span class="text-slate-300">|</span>
        <button 
          type="button" 
          @click="deselectAll" 
          class="text-[11px] text-slate-400 hover:text-slate-600 font-medium cursor-pointer"
        >
          Kosongkan
        </button>
      </div>
    </div>

    <!-- Owner Notice -->
    <div v-if="isOwner" class="p-3.5 rounded-2xl bg-indigo-50/80 border border-indigo-100 flex items-center gap-2.5">
      <Shield class="w-4 h-4 text-indigo-600 shrink-0" />
      <span class="text-xs font-semibold text-indigo-900">
        Peran Owner memiliki akses penuh (100% bypass) ke seluruh modul sistem.
      </span>
    </div>

    <!-- Modules List by Group -->
    <div v-else class="space-y-4">
      <div v-for="(mods, groupName) in groupedModules" :key="groupName" class="space-y-2">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
          Grup {{ groupName }}
        </span>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <div 
            v-for="mod in mods" 
            :key="mod.code"
            @click="toggleModule(mod.code)"
            class="p-2.5 rounded-xl border transition-all cursor-pointer flex items-start gap-2.5 select-none"
            :class="[
              modelValue.includes(mod.code)
                ? 'bg-indigo-50/70 border-indigo-200 text-indigo-950 shadow-2xs'
                : 'bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50'
            ]"
          >
            <div 
              class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
              :class="modelValue.includes(mod.code) ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500'"
            >
              <component :is="getIcon(mod.icon)" class="w-4 h-4" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold truncate">{{ mod.name }}</span>
                <input 
                  type="checkbox" 
                  :checked="modelValue.includes(mod.code)"
                  class="rounded text-indigo-600 focus:ring-0 w-3.5 h-3.5 shrink-0 pointer-events-none"
                />
              </div>
              <p class="text-[10px] text-slate-400 leading-tight mt-0.5 line-clamp-1 font-normal">
                {{ mod.description }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
