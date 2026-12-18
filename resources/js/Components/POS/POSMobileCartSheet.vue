<script setup>
import { ShoppingBag } from '@lucide/vue';
import CartDrawer from '@/Components/POS/CartDrawer.vue';

defineProps({
  open: { type: Boolean, default: false },
  totalQty: { type: Number, default: 0 },
  grandTotal: { type: Number, default: 0 },
  shiftBlocked: { type: Boolean, default: false },
});

const emit = defineEmits(['open', 'close', 'select-customer', 'checkout', 'edit-item']);

const formatCurrency = (val) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
</script>

<template>
  <!-- Mobile Floating Bottom Bar for Cart -->
  <div class="lg:hidden fixed bottom-0 left-0 right-0 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-2 z-40 pointer-events-none">
    <button
      type="button"
      @click="emit('open')"
      :disabled="totalQty <= 0"
      class="pointer-events-auto w-full h-13 rounded-2xl bg-indigo-600 disabled:bg-slate-300 text-white font-bold px-5 flex items-center justify-between shadow-lg shadow-indigo-200 active:scale-98 transition-all cursor-pointer"
    >
      <div class="flex items-center gap-3">
        <ShoppingBag class="w-5 h-5" />
        <span class="text-sm font-semibold tabular-nums">{{ totalQty }} Item</span>
      </div>
      <div class="text-base font-bold tabular-nums">{{ formatCurrency(grandTotal) }}</div>
    </button>
  </div>

  <!-- Mobile Drawer Modal -->
  <div v-if="open" class="lg:hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex flex-col justify-end" @click.self="emit('close')">
    <div class="bg-white rounded-t-3xl max-h-[85vh] h-full flex flex-col shadow-2xl">
      <div class="p-3 flex justify-center border-b border-slate-100">
        <button type="button" aria-label="Tutup keranjang" @click="emit('close')" class="w-12 h-1.5 rounded-full bg-slate-300 cursor-pointer"></button>
      </div>
      <div class="flex-1 overflow-hidden">
        <CartDrawer
          :shift-blocked="shiftBlocked"
          @select-customer="() => { emit('close'); emit('select-customer'); }"
          @checkout="() => { emit('close'); emit('checkout'); }"
          @edit-item="(idx) => { emit('close'); emit('edit-item', idx); }"
        />
      </div>
    </div>
  </div>
</template>
