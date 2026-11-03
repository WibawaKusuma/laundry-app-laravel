<script setup>
import { computed } from 'vue';
import { 
  Clock, 
  Waves, 
  Wind, 
  Sparkles, 
  PackageCheck, 
  CheckCircle2, 
  Ban 
} from '@lucide/vue';

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
  size: {
    type: String,
    default: 'md', // sm, md, lg
  },
});

const statusMap = {
  antrian: {
    label: 'Antrian',
    icon: Clock,
    classes: 'bg-slate-100 text-slate-700 border-slate-200',
    dot: 'bg-slate-400',
  },
  cuci: {
    label: 'Mencuci',
    icon: Waves,
    classes: 'bg-blue-50 text-blue-700 border-blue-200',
    dot: 'bg-blue-500',
  },
  kering: {
    label: 'Pengeringan',
    icon: Wind,
    classes: 'bg-cyan-50 text-cyan-700 border-cyan-200',
    dot: 'bg-cyan-500',
  },
  setrika: {
    label: 'Setrika & Lipat',
    icon: Sparkles,
    classes: 'bg-purple-50 text-purple-700 border-purple-200',
    dot: 'bg-purple-500',
  },
  siap_ambil: {
    label: 'Siap Ambil',
    icon: PackageCheck,
    classes: 'bg-amber-50 text-amber-800 border-amber-200 ring-1 ring-amber-300',
    dot: 'bg-amber-500',
  },
  selesai: {
    label: 'Selesai (Diambil)',
    icon: CheckCircle2,
    classes: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    dot: 'bg-emerald-500',
  },
  batal: {
    label: 'Dibatalkan',
    icon: Ban,
    classes: 'bg-rose-50 text-rose-700 border-rose-200',
    dot: 'bg-rose-500',
  },
};

const current = computed(() => {
  const key = props.status?.toLowerCase() || 'antrian';
  return statusMap[key] || {
    label: props.status,
    icon: Clock,
    classes: 'bg-slate-100 text-slate-700 border-slate-200',
    dot: 'bg-slate-400',
  };
});

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'text-[11px] px-2 py-0.5 gap-1 font-medium';
    case 'lg':
      return 'text-sm px-3.5 py-1.5 gap-2 font-semibold';
    default:
      return 'text-xs px-2.5 py-1 gap-1.5 font-medium';
  }
});

const iconSize = computed(() => {
  switch (props.size) {
    case 'sm': return 'w-3 h-3';
    case 'lg': return 'w-4 h-4';
    default: return 'w-3.5 h-3.5';
  }
});
</script>

<template>
  <span 
    class="inline-flex items-center rounded-full border shadow-2xs font-medium transition-all"
    :class="[current.classes, sizeClasses]"
  >
    <component :is="current.icon" :class="iconSize" class="shrink-0" />
    <span>{{ current.label }}</span>
  </span>
</template>