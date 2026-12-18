<script setup>
import { Link } from '@inertiajs/vue3';
import { AlertCircle } from '@lucide/vue';

defineProps({
  requireOpenShift: { type: Boolean, default: false },
  hasOpenShift: { type: Boolean, default: true },
  isStaleShift: { type: Boolean, default: false },
  staleOpenedDate: { type: String, default: null },
});
</script>

<template>
  <template v-if="requireOpenShift">
    <div v-if="!hasOpenShift" class="shrink-0 px-3.5 py-2.5 rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2 text-amber-800 text-xs font-medium min-w-0">
        <AlertCircle class="w-4 h-4 text-amber-600 shrink-0" />
        <span class="truncate">Shift kasir belum dibuka. Buka shift agar uang masuk tercatat di laci kasir.</span>
      </div>
      <Link href="/shifts" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shrink-0 transition-colors">
        Buka Shift
      </Link>
    </div>
    <div v-else-if="isStaleShift" class="shrink-0 px-3.5 py-2.5 rounded-2xl bg-rose-50 border border-rose-200 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2 text-rose-800 text-xs font-medium min-w-0">
        <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
        <span class="truncate">Shift tanggal {{ staleOpenedDate }} belum ditutup. Tutup shift kemarin sebelum memulai transaksi hari ini.</span>
      </div>
      <Link href="/shifts" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shrink-0 transition-colors">
        Tutup Shift
      </Link>
    </div>
  </template>
</template>
