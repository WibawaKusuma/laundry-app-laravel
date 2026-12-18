<script setup>
import { AppButton, AppSwitch } from '@/Components/UI';
import { Coins, Lock, Unlock } from '@lucide/vue';

defineProps({
  isOwner: { type: Boolean, default: false },
  requireOpenShift: { type: Boolean, default: false },
  isTogglingRequire: { type: Boolean, default: false },
  hasOpenShift: { type: Boolean, default: false },
  isStaleShift: { type: Boolean, default: false },
  staleOpenedDate: { type: String, default: null },
});

const emit = defineEmits(['toggle-require', 'open-shift', 'close-shift']);
</script>

<template>
  <!-- Header & Action Button -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
        <Coins class="w-5 h-5 text-indigo-600" />
        <span>Shift Kasir &amp; Rekonsiliasi Kas</span>
      </h1>
      <p class="text-xs text-slate-500 mt-1">Kontrol modal kas awal laci, penerimaan tunai, dan pencegahan selisih kas</p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
      <div v-if="isOwner" class="flex items-center gap-2.5 px-3.5 py-2 bg-white border border-slate-200 rounded-xl shadow-2xs">
        <span class="text-xs font-medium text-slate-700">Wajib Buka Shift</span>
        <AppSwitch
          :model-value="Boolean(requireOpenShift)"
          :disabled="isTogglingRequire"
          @update:model-value="emit('toggle-require')"
        />
        <span class="text-[11px] font-medium" :class="requireOpenShift ? 'text-indigo-600' : 'text-slate-400'">
          {{ requireOpenShift ? 'Aktif' : 'Nonaktif' }}
        </span>
      </div>

      <AppButton
        v-if="!hasOpenShift"
        variant="primary"
        size="md"
        :icon="Unlock"
        class="h-11 rounded-xl"
        @click="emit('open-shift')"
      >
        Buka Shift Kasir Baru
      </AppButton>
      <AppButton
        v-else
        variant="secondary"
        size="md"
        :icon="Lock"
        class="h-11 rounded-xl bg-slate-900 hover:bg-slate-800 text-white border-slate-900"
        @click="emit('close-shift')"
      >
        Tutup Shift &amp; Rekonsiliasi Kas
      </AppButton>
    </div>
  </div>

  <!-- Stale Shift Warning Banner -->
  <div v-if="hasOpenShift && isStaleShift" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="text-xs sm:text-sm text-rose-800 font-medium">
      <span class="font-bold">Shift tanggal {{ staleOpenedDate }} masih terbuka!</span>
      Hitung uang fisik di laci sekarang, tutup shift kemarin, lalu buka shift baru untuk hari ini.
    </div>
    <AppButton variant="danger" size="sm" class="shrink-0" @click="emit('close-shift')">
      Tutup Shift Sekarang
    </AppButton>
  </div>
</template>
