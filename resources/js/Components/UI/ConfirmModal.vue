<script setup>
import AppAlertDialog from './AppAlertDialog.vue';

defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, default: 'Konfirmasi Aksi' },
  message: { type: String, default: 'Apakah Anda yakin ingin melanjutkan aksi ini?' },
  confirmText: { type: String, default: 'Ya, Lanjutkan' },
  cancelText: { type: String, default: 'Batal' },
  variant: { type: String, default: 'danger' },
  isConfirming: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
  <AppAlertDialog
    :open="show"
    :title="title"
    :description="message"
    :confirm-text="confirmText"
    :cancel-text="cancelText"
    :variant="variant"
    :loading="isConfirming"
    @close="emit('close')"
    @confirm="emit('confirm')"
  />
</template>
