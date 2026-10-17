<script setup>
import { computed } from 'vue';
import { useCart } from '@/composables/useCart';
import { 
  User, 
  Trash2, 
  Plus, 
  Minus, 
  ShoppingBag, 
  Sparkles, 
  AlertTriangle 
} from '@lucide/vue';

const { 
  items, 
  customer, 
  subtotal, 
  totalQty, 
  hasFootwearConflict, 
  removeItem, 
  updateQty, 
  clearCart 
} = useCart();

defineEmits(['select-customer', 'checkout']);

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};
</script>

<template>
  <div class="bg-white rounded-3xl border border-slate-200 shadow-sm flex flex-col h-full overflow-hidden">
    <!-- Header: Customer Bar -->
    <div class="p-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
          <User class="w-5 h-5" />
        </div>
        <div>
          <div class="flex items-center gap-2">
            <span class="font-extrabold text-slate-800 text-sm sm:text-base">{{ customer.name }}</span>
            <span 
              class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
              :class="customer.type === 'mitra' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
            >
              {{ customer.type }}
            </span>
          </div>
          <div class="text-xs text-slate-500 font-medium">
            <span v-if="customer.phone">{{ customer.phone }} • </span>
            <span class="text-indigo-600 font-bold">{{ customer.member_points }} Poin Member</span>
          </div>
        </div>
      </div>

      <button 
        @click="$emit('select-customer')"
        class="text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-3 py-2 rounded-xl transition-colors min-h-[40px] flex items-center"
      >
        Ganti
      </button>
    </div>

    <!-- Footwear Conflict Invariant Alert -->
    <div v-if="hasFootwearConflict" class="p-3 bg-rose-50 border-b border-rose-200 flex items-center gap-2 text-rose-800 text-xs font-bold">
      <AlertTriangle class="w-5 h-5 text-rose-600 shrink-0" />
      <span>Perhatian: Sepatu dan Pakaian tidak boleh digabung dalam 1 nota!</span>
    </div>

    <!-- Cart Item List -->
    <div class="flex-1 overflow-y-auto p-4 space-y-3">
      <div v-if="items.length === 0" class="h-full flex flex-col items-center justify-center text-center p-6 text-slate-400">
        <div class="w-16 h-16 rounded-3xl bg-slate-100 flex items-center justify-center text-slate-300 mb-3">
          <ShoppingBag class="w-8 h-8" />
        </div>
        <p class="font-bold text-slate-600 text-sm">Keranjang masih kosong</p>
        <p class="text-xs text-slate-400 mt-1 max-w-[200px]">Pilih layanan laundry di sebelah kiri untuk memulai pesanan.</p>
      </div>

      <div 
        v-for="(item, idx) in items" 
        :key="item.package.id"
        class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3"
      >
        <div class="flex-1 min-w-0">
          <div class="font-bold text-slate-800 text-sm truncate">{{ item.package.name }}</div>
          <div class="text-xs text-slate-500 font-medium">
            {{ formatCurrency(item.price) }} / {{ item.package.unit?.symbol || 'Unit' }}
          </div>
          <div v-if="item.notes" class="text-[11px] text-amber-700 font-semibold bg-amber-50 px-2 py-0.5 rounded mt-1 inline-block">
            📝 {{ item.notes }}
          </div>
        </div>

        <!-- Quantity Stepper -->
        <div class="flex items-center gap-2">
          <button 
            @click="updateQty(idx, item.qty - (item.package.unit?.symbol === 'Kg' ? 0.5 : 1))"
            class="w-8 h-8 rounded-lg bg-white border border-slate-300 text-slate-700 flex items-center justify-center hover:bg-slate-100 active:scale-95 transition-all"
          >
            <Minus class="w-3.5 h-3.5" />
          </button>
          <span class="font-extrabold text-slate-800 text-sm min-w-[32px] text-center">
            {{ item.qty }}
          </span>
          <button 
            @click="updateQty(idx, item.qty + (item.package.unit?.symbol === 'Kg' ? 0.5 : 1))"
            class="w-8 h-8 rounded-lg bg-white border border-slate-300 text-slate-700 flex items-center justify-center hover:bg-slate-100 active:scale-95 transition-all"
          >
            <Plus class="w-3.5 h-3.5" />
          </button>
          <button 
            @click="removeItem(idx)"
            class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors ml-1"
          >
            <Trash2 class="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>

    <!-- Order Footer Summary -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50 space-y-3">
      <div class="flex items-center justify-between text-xs text-slate-500">
        <span>Total Item / Bobot:</span>
        <span class="font-bold text-slate-800">{{ totalQty }} item</span>
      </div>

      <div class="flex items-center justify-between pt-2 border-t border-slate-200">
        <span class="font-bold text-slate-700 text-sm">Estimasi Total:</span>
        <span class="font-black text-xl text-indigo-600">{{ formatCurrency(subtotal) }}</span>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center gap-2 pt-1">
        <button 
          v-if="items.length > 0"
          @click="clearCart"
          class="p-3 rounded-xl border border-slate-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors min-h-[48px] flex items-center justify-center"
          title="Kosongkan Keranjang"
        >
          <Trash2 class="w-5 h-5" />
        </button>

        <button 
          @click="$emit('checkout')"
          :disabled="items.length === 0 || hasFootwearConflict"
          class="flex-1 h-12 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-extrabold text-sm sm:text-base shadow-lg shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all"
        >
          <Sparkles class="w-5 h-5" />
          <span>Proses Pembayaran</span>
        </button>
      </div>
    </div>
  </div>
</template>