<script setup>
import { AlertTriangle, Info, X } from '@lucide/vue';
import AppButton from '@/Components/UI/AppButton.vue';

defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, default: 'Konfirmasi Aksi' },
  message: { type: String, default: 'Apakah Anda yakin ingin melanjutkan aksi ini?' },
  confirmText: { type: String, default: 'Ya, Lanjutkan' },
  cancelText: { type: String, default: 'Batal' },
  variant: { type: String, default: 'danger' }, // danger, warning, primary
  isConfirming: { type: Boolean, default: false },
});

defineEmits(['close', 'confirm']);
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div
      class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col border border-slate-100 animate-in fade-in zoom-in-95 duration-150"
    >
      <div class="p-6 text-center space-y-4">
        <!-- Icon Container -->
        <div
          class="w-14 h-14 rounded-2xl mx-auto flex items-center justify-center"
          :class="variant === 'danger' ? 'bg-rose-50 text-rose-600 border border-rose-100' : (variant === 'primary' ? 'bg-indigo-50 text-indigo-600 border border-indigo-100' : 'bg-amber-50 text-amber-600 border border-amber-100')"
        >
          <Info v-if="variant === 'primary'" class="w-7 h-7" />
          <AlertTriangle v-else class="w-7 h-7" />
        </div>

        <div>
          <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ title }}</h3>
          <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">{{ message }}</p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-2.5 pt-2">
          <AppButton
            variant="secondary"
            class="flex-1"
            :disabled="isConfirming"
            @click="$emit('close')"
          >
            {{ cancelText }}
          </AppButton>
          <AppButton
            :variant="variant === 'danger' ? 'danger' : 'primary'"
            class="flex-1"
            :loading="isConfirming"
            @click="$emit('confirm')"
          >
            {{ confirmText }}
          </AppButton>
        </div>
      </div>
    </div>
  </div>
</template>

