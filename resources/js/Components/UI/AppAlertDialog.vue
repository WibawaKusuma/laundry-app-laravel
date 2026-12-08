<script setup>
import { computed } from 'vue';
import {
  AlertDialogRoot,
  AlertDialogPortal,
  AlertDialogOverlay,
  AlertDialogContent,
  AlertDialogTitle,
  AlertDialogDescription,
  AlertDialogCancel,
  AlertDialogAction,
} from 'reka-ui';
import { AlertTriangle, Info, Trash2 } from '@lucide/vue';
import AppButton from './AppButton.vue';
import { cn } from '@/lib/utils';

const props = defineProps({
  open: { type: Boolean, default: undefined },
  show: { type: Boolean, default: false }, // backwards-compatible alias
  title: { type: String, default: 'Konfirmasi Aksi' },
  description: { type: String, default: '' },
  message: { type: String, default: 'Apakah Anda yakin ingin melanjutkan aksi ini?' },
  confirmText: { type: String, default: 'Ya, Lanjutkan' },
  cancelText: { type: String, default: 'Batal' },
  variant: { type: String, default: 'danger' }, // danger | warning | primary
  loading: { type: Boolean, default: false },
  isConfirming: { type: Boolean, default: false },
  contentClass: { type: String, default: '' },
});

const emit = defineEmits(['update:open', 'close', 'confirm']);

const isOpen = computed(() => (props.open !== undefined ? props.open : props.show));
const isBusy = computed(() => props.loading || props.isConfirming);
const bodyText = computed(() => props.description || props.message);

const handleOpenChange = (val) => {
  if (!val && isBusy.value) return;
  emit('update:open', val);
  if (!val) emit('close');
};

const iconBoxClass = computed(() => {
  if (props.variant === 'danger') return 'bg-rose-50 text-rose-600 border border-rose-100';
  if (props.variant === 'primary') return 'bg-indigo-50 text-indigo-600 border border-indigo-100';
  return 'bg-amber-50 text-amber-600 border border-amber-100';
});

const confirmButtonVariant = computed(() => {
  if (props.variant === 'danger') return 'danger';
  return 'primary';
});
</script>

<template>
  <AlertDialogRoot :open="isOpen" @update:open="handleOpenChange">
    <AlertDialogPortal>
      <AlertDialogOverlay
        class="fixed inset-0 z-[90] bg-slate-900/50 backdrop-blur-xs data-[state=open]:animate-in data-[state=closed]:animate-out"
      />
      <AlertDialogContent
        :class="cn(
          'fixed left-1/2 top-1/2 z-[91] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2',
          'rounded-2xl border border-slate-200/90 bg-white p-6 shadow-2xl outline-hidden',
          contentClass
        )"
      >
        <div class="text-center space-y-4">
          <div class="w-12 h-12 rounded-2xl mx-auto flex items-center justify-center" :class="iconBoxClass">
            <Info v-if="variant === 'primary'" class="w-6 h-6" />
            <Trash2 v-else-if="variant === 'danger'" class="w-6 h-6" />
            <AlertTriangle v-else class="w-6 h-6" />
          </div>

          <div class="space-y-1.5">
            <AlertDialogTitle class="text-base sm:text-lg font-bold text-slate-900">
              {{ title }}
            </AlertDialogTitle>
            <AlertDialogDescription class="text-xs sm:text-sm text-slate-500 leading-relaxed">
              <slot name="description">{{ bodyText }}</slot>
            </AlertDialogDescription>
          </div>

          <div class="flex items-center gap-2.5 pt-2">
            <AlertDialogCancel as-child>
              <AppButton
                variant="secondary"
                class="flex-1"
                :disabled="isBusy"
                @click="handleOpenChange(false)"
              >
                {{ cancelText }}
              </AppButton>
            </AlertDialogCancel>
            <AlertDialogAction as-child>
              <AppButton
                :variant="confirmButtonVariant"
                class="flex-1"
                :loading="isBusy"
                @click.prevent="emit('confirm')"
              >
                {{ confirmText }}
              </AppButton>
            </AlertDialogAction>
          </div>
        </div>
      </AlertDialogContent>
    </AlertDialogPortal>
  </AlertDialogRoot>
</template>
