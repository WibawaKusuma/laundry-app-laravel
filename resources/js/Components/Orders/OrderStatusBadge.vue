<script setup>
import { computed } from 'vue';
import { AppBadge } from '@/Components/UI';
import {
  Clock,
  Waves,
  Wind,
  Sparkles,
  PackageCheck,
  CheckCircle2,
  Ban,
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
  antrian: { label: 'Proses (Antrian)', icon: Clock, variant: 'amber' },
  cuci: { label: 'Proses (Cuci)', icon: Waves, variant: 'sky' },
  kering: { label: 'Proses (Kering)', icon: Wind, variant: 'cyan' },
  setrika: { label: 'Proses (Setrika)', icon: Sparkles, variant: 'purple' },
  siap_ambil: { label: 'Siap Diambil', icon: PackageCheck, variant: 'indigo' },
  selesai: { label: 'Sudah Diambil', icon: CheckCircle2, variant: 'emerald' },
  batal: { label: 'Dibatalkan', icon: Ban, variant: 'rose' },
};

const current = computed(() => {
  const key = props.status?.toLowerCase() || 'antrian';
  return statusMap[key] || { label: props.status, icon: Clock, variant: 'slate' };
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
  <AppBadge :variant="current.variant" :size="size" class="shadow-2xs">
    <component :is="current.icon" :class="iconSize" class="shrink-0" />
    <span>{{ current.label }}</span>
  </AppBadge>
</template>