<script setup>
import { computed } from 'vue';

const props = defineProps({
  packages: {
    type: Array,
    default: () => [],
  },
});

defineEmits(['select-package']);

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};

const getSpeedBadge = (pkg) => {
  const nameLower = (pkg.name || '').toLowerCase();
  const dur = Number(pkg.duration_hours || 0);

  if (dur <= 6 || nameLower.includes('express')) {
    return {
      label: dur > 0 && dur <= 6 ? `Express ${dur}j` : 'Express',
      classes: 'bg-amber-50 text-amber-700 border-amber-200/90',
    };
  }
  if (dur === 24 || nameLower.includes('satu hari')) {
    return {
      label: '1 Hari (24j)',
      classes: 'bg-sky-50 text-sky-700 border-sky-200/90',
    };
  }
  if (dur > 0 && dur <= 48) {
    return {
      label: `${dur} Jam`,
      classes: 'bg-slate-100 text-slate-600 border-slate-200',
    };
  }
  if (dur > 48) {
    const days = Math.round(dur / 24);
    return {
      label: `${days} Hari`,
      classes: 'bg-purple-50 text-purple-700 border-purple-200/90',
    };
  }
  return null;
};

const getCategoryBadgeClass = (categoryName) => {
  const cat = (categoryName || '').toLowerCase();
  if (cat.includes('antar')) return 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
  if (cat.includes('khusus')) return 'bg-purple-50 text-purple-700 border-purple-200/80';
  if (cat.includes('bayi')) return 'bg-rose-50 text-rose-700 border-rose-200/80';
  return 'bg-indigo-50 text-indigo-700 border-indigo-200/80'; // Outlet / default
};
</script>

<template>
  <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3 sm:gap-3.5">
    <div
      v-for="pkg in packages"
      :key="pkg.id"
      @click="$emit('select-package', pkg)"
      class="group bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/90 hover:border-indigo-400 hover:shadow-md transition-all duration-150 cursor-pointer flex flex-col justify-between select-none relative overflow-hidden active:scale-[0.98] min-h-[135px]"
    >
      <!-- Top Meta Info (Category Tag + Duration/Speed Tag) -->
      <div>
        <div class="flex items-center justify-between gap-1.5 mb-2">
          <!-- Category Badge -->
          <span 
            class="text-[10px] sm:text-[11px] font-medium uppercase tracking-wider px-2 py-0.5 rounded-md border shrink-0"
            :class="getCategoryBadgeClass(pkg.category_name)"
          >
            {{ pkg.category_name || 'Layanan' }}
          </span>

          <!-- Duration / Speed Badge -->
          <span 
            v-if="getSpeedBadge(pkg)"
            class="text-[10px] sm:text-[11px] font-normal px-1.5 py-0.5 rounded-md border shrink-0"
            :class="getSpeedBadge(pkg)?.classes"
          >
            {{ getSpeedBadge(pkg)?.label }}
          </span>
        </div>

        <!-- Service Name -->
        <h4 class="font-semibold text-slate-800 text-sm leading-snug group-hover:text-indigo-600 transition-colors line-clamp-2">
          {{ pkg.name }}
        </h4>
      </div>

      <!-- Bottom: Price + Unit -->
      <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-baseline gap-1">
        <span class="font-semibold text-slate-900 group-hover:text-indigo-600 transition-colors text-sm">
          {{ formatCurrency(pkg.price) }}
        </span>
        <span class="text-xs font-normal text-slate-400">
          / {{ pkg.unit_name || 'item' }}
        </span>
      </div>
    </div>
  </div>
</template>