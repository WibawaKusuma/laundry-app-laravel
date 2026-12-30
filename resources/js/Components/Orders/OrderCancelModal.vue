<script setup>
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import { AppButton } from '@/Components/UI';
import { useToast } from '@/composables/useToast';
import { X, Ban, AlertTriangle, RotateCcw } from '@lucide/vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  order: { type: Object, default: null },
});

const emit = defineEmits(['close', 'cancelled']);
const toast = useToast();

const reasonText = ref('');
const isSubmitting = ref(false);
const activeMode = ref('cancel'); // cancel | duplicate
const errorMessage = ref('');

watch(
  () => props.show,
  (open) => {
    if (open) {
      reasonText.value = '';
      errorMessage.value = '';
      activeMode.value = 'cancel';
    }
  },
  { immediate: true }
);

const hasPayment = computed(() => {
  if (!props.order) return false;
  return props.order.payment_status !== 'belum_lunas' || Number(props.order.paid_amount || 0) > 0;
});

const finalReason = computed(() => reasonText.value.trim());

const submitCancel = async (duplicateAfter = false) => {
  if (!props.order || isSubmitting.value) return;
  if (finalReason.value.length < 3) {
    errorMessage.value = 'Alasan pembatalan wajib diisi minimal 3 karakter.';
    return;
  }

  errorMessage.value = '';
  isSubmitting.value = true;
  activeMode.value = duplicateAfter ? 'duplicate' : 'cancel';

  try {
    const res = await axios.post(`/pos/transactions/${props.order.id}/cancel`, {
      reason: finalReason.value,
    });
    toast.success(res.data?.message || `Nota ${props.order.invoice_code} berhasil dibatalkan.`);
    emit('cancelled', { order: props.order, duplicateAfter, transaction: res.data?.transaction });
  } catch (err) {
    const msg = err?.response?.data?.message || 'Gagal membatalkan nota. Silakan coba lagi.';
    errorMessage.value = msg;
    toast.error(msg);
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div v-if="show && order" class="fixed inset-0 z-60 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-rose-50/60">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
            <Ban class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-semibold text-slate-800 text-sm sm:text-base">Batalkan Nota Order</h3>
            <p class="text-[11px] font-mono text-slate-500 tabular-nums">{{ order.invoice_code }}</p>
          </div>
        </div>
        <button
          type="button"
          :disabled="isSubmitting"
          @click="emit('close')"
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer disabled:opacity-50"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Body -->
      <div class="p-4 sm:p-5 space-y-4">
        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3 text-xs space-y-1">
          <div class="flex justify-between gap-2">
            <span class="text-slate-500">Pelanggan</span>
            <span class="font-semibold text-slate-800 text-right">{{ order.customer_name || 'Pelanggan Umum' }}</span>
          </div>
          <div class="flex justify-between gap-2">
            <span class="text-slate-500">Total Tagihan</span>
            <span class="font-semibold text-slate-900 tabular-nums">Rp {{ Number(order.grand_total || 0).toLocaleString('id-ID') }}</span>
          </div>
        </div>

        <div v-if="hasPayment" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] flex items-start gap-2">
          <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" />
          <span>Nota ini sudah memiliki pembayaran. Pembayaran di shift terbuka akan di-<strong>void</strong>, sedangkan shift yang sudah tutup akan dicatat sebagai <strong>refund</strong> di shift aktif.</span>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-medium text-slate-700">
            Alasan Pembatalan <span class="text-rose-500">*</span>
          </label>
          <textarea
            v-model="reasonText"
            rows="3"
            required
            placeholder="Contoh: Salah nama pelanggan, salah pilih paket Express, harusnya Reguler..."
            class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-rose-500 focus:border-rose-500 focus:outline-hidden resize-none"
          ></textarea>
        </div>

        <p v-if="errorMessage" class="text-xs text-rose-600 font-medium">{{ errorMessage }}</p>
      </div>

      <!-- Footer (Anchored) -->
      <div class="p-4 border-t border-slate-100 bg-slate-50 space-y-2 pb-[max(1rem,env(safe-area-inset-bottom))]">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <AppButton
            type="button"
            variant="danger"
            size="md"
            :icon="Ban"
            :loading="isSubmitting && activeMode === 'cancel'"
            :disabled="isSubmitting"
            @click="submitCancel(false)"
          >
            Batalkan Saja
          </AppButton>
          <AppButton
            type="button"
            variant="primary"
            size="md"
            :icon="RotateCcw"
            :loading="isSubmitting && activeMode === 'duplicate'"
            :disabled="isSubmitting"
            @click="submitCancel(true)"
          >
            Batalkan &amp; Input Ulang
          </AppButton>
        </div>
        <button
          type="button"
          :disabled="isSubmitting"
          @click="emit('close')"
          class="w-full h-10 rounded-xl text-xs font-medium text-slate-500 hover:bg-slate-200/60 transition-colors cursor-pointer disabled:opacity-50"
        >
          Kembali
        </button>
      </div>
    </div>
  </div>
</template>
