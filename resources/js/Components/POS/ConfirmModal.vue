<script setup>
import { AlertTriangle, Trash2, X } from '@lucide/vue';

defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Konfirmasi Tindakan',
  },
  message: {
    type: String,
    default: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
  },
  confirmText: {
    type: String,
    default: 'Ya, Lanjutkan',
  },
  cancelText: {
    type: String,
    default: 'Batal',
  },
  type: {
    type: String,
    default: 'danger', // danger | warning | info
  },
});

defineEmits(['close', 'confirm']);
</script>

<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs animate-in fade-in duration-150"
    >
      <div
        class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-100 flex flex-col items-center text-center relative animate-in zoom-in-95 duration-150"
      >
        <!-- Close button top right -->
        <button
          type="button"
          @click="$emit('close')"
          class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-100 transition-colors cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>

        <!-- Icon Badge -->
        <div
          class="w-12 h-12 rounded-2xl flex items-center justify-center mb-3"
          :class="type === 'danger' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600'"
        >
          <Trash2 v-if="type === 'danger'" class="w-6 h-6 stroke-[2.2]" />
          <AlertTriangle v-else class="w-6 h-6 stroke-[2.2]" />
        </div>

        <!-- Title & Description -->
        <h3 class="text-base font-semibold text-slate-800">
          {{ title }}
        </h3>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
          {{ message }}
        </p>

        <!-- Action Buttons -->
        <div class="grid grid-cols-2 gap-2.5 w-full mt-6">
          <button
            type="button"
            @click="$emit('close')"
            class="h-11 rounded-xl border border-slate-200 text-slate-700 font-semibold text-xs sm:text-sm hover:bg-slate-50 active:scale-95 transition-all cursor-pointer"
          >
            {{ cancelText }}
          </button>
          <button
            type="button"
            @click="$emit('confirm')"
            class="h-11 rounded-xl text-white font-semibold text-xs sm:text-sm shadow-xs active:scale-95 transition-all cursor-pointer"
            :class="type === 'danger' ? 'bg-rose-600 hover:bg-rose-700 shadow-rose-200' : 'bg-amber-600 hover:bg-amber-700 shadow-amber-200'"
          >
            {{ confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
