<script setup>
import { CheckCircle2, User, Clock, MapPin, FileText } from '@lucide/vue';
import OrderStatusBadge from './OrderStatusBadge.vue';

defineProps({
  logs: { type: Array, default: () => [] },
});

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(dateStr));
};
</script>

<template>
  <div class="space-y-3">
    <div v-if="logs && logs.length > 0" class="relative pl-6 space-y-4 before:content-[''] before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
      <div 
        v-for="log in logs" 
        :key="log.id" 
        class="relative flex flex-col gap-1 text-xs"
      >
        <!-- Timeline Marker Dot -->
        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-white border-2 border-indigo-600 flex items-center justify-center">
          <div class="w-2 h-2 rounded-full bg-indigo-600"></div>
        </div>

        <!-- Status Change Row -->
        <div class="flex items-center gap-2 flex-wrap">
          <OrderStatusBadge :status="log.to_status || log.new_status" size="sm" />
          <span v-if="log.from_status || log.old_status" class="text-slate-400 text-[11px]">
            (sebelumnya: <span class="font-medium text-slate-500">{{ log.from_status || log.old_status }}</span>)
          </span>
          <span class="text-slate-400 text-[11px] ml-auto flex items-center gap-1">
            <Clock class="w-3 h-3" />
            {{ formatDate(log.created_at) }}
          </span>
        </div>

        <!-- Operator & Details -->
        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5 text-[11px] space-y-1 text-slate-600">
          <div class="flex items-center gap-1.5 font-medium">
            <User class="w-3.5 h-3.5 text-slate-400" />
            <span>Operator: <strong class="text-slate-800">{{ log.operator_name || 'Sistem' }}</strong></span>
          </div>

          <div v-if="log.rack_location" class="flex items-center gap-1.5 text-amber-800">
            <MapPin class="w-3.5 h-3.5 text-amber-600" />
            <span>Lokasi Rak: <strong class="font-bold">{{ log.rack_location }}</strong></span>
          </div>

          <div v-if="log.notes" class="flex items-start gap-1.5 text-slate-500 italic">
            <FileText class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" />
            <span>"{{ log.notes }}"</span>
          </div>
        </div>
      </div>
    </div>

    <div v-else class="p-6 text-center text-slate-400 text-xs italic bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
      Belum ada rekaman riwayat timeline operator.
    </div>
  </div>
</template>
