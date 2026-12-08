<script setup>
import { ref, computed } from 'vue';
import { useCart } from '@/composables/useCart';
import { AppAlertDialog } from '@/Components/UI';
import { User, Plus, Trash2, Edit3, ShoppingBag, Sparkles, Loader2, CreditCard } from '@lucide/vue';

const { 
  items, customer, useReward, isCalculating, subtotalNormal, discountTotal,
  grandTotal, benefitDescription, totalQty, totalPieces, canClaimReward,
  removeItem, restoreItem, clearCart 
} = useCart();

defineProps({
  shiftBlocked: { type: Boolean, default: false },
});

defineEmits(['select-customer', 'checkout', 'edit-item']);

const showClearConfirm = ref(false);

const handleRemoveItem = (idx) => {
  const itemToDelete = items.value[idx];
  if (!itemToDelete) return;
  const itemClone = JSON.parse(JSON.stringify(itemToDelete));
  const removedIndex = idx;
  const itemName = itemToDelete.package?.name || 'Layanan';
  removeItem(idx);
  if (window.$toast) {
    window.$toast({
      title: 'Item Dihapus',
      message: itemName,
      type: 'warning',
      duration: 5000,
      action: {
        label: 'Batalkan',
        onClick: () => restoreItem(removedIndex, itemClone),
      },
    });
  }
};

const handleConfirmClear = () => {
  clearCart();
  showClearConfirm.value = false;
};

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
    <div class="p-3.5 sm:p-4 border-b border-slate-100 bg-slate-50/70">
      <button
        v-if="!customer.name"
        type="button"
        @click="$emit('select-customer')"
        class="w-full py-2.5 px-3.5 rounded-xl border border-dashed border-indigo-300 bg-indigo-50/60 hover:bg-indigo-50 text-indigo-700 flex items-center justify-between gap-2 transition-colors min-h-[44px] cursor-pointer"
      >
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
            <User class="w-4 h-4" />
          </div>
          <div class="text-left min-w-0">
            <div class="text-xs font-semibold text-indigo-800 truncate">Pilih / Tambah Pelanggan <span class="text-rose-500">*</span></div>
            <div class="text-[11px] text-indigo-500 font-normal truncate">Wajib diisi sebelum pembayaran</div>
          </div>
        </div>
        <span class="w-8 h-8 rounded-lg bg-white text-indigo-700 border border-indigo-200 shadow-2xs flex items-center justify-center shrink-0">
          <Plus class="w-4 h-4" />
        </span>
      </button>

      <div v-else class="flex items-center justify-between">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
            <User class="w-4 h-4" />
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="font-semibold text-slate-800 text-sm truncate">{{ customer.name }}</span>
              <span 
                class="text-[9px] font-medium uppercase tracking-wider px-1.5 py-0.5 rounded-md shrink-0"
                :class="customer.type === 'mitra' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
              >
                {{ customer.type }}
              </span>
            </div>
            <div class="text-[11px] text-slate-500 font-normal truncate font-mono tabular-nums">
              <span v-if="customer.phone">{{ customer.phone }}</span>
              <span v-else>{{ customer.type === 'mitra' ? 'Mitra B2B / Villa' : 'Tanpa No. HP' }}</span>
            </div>
          </div>
        </div>

        <button 
          @click="$emit('select-customer')"
          class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1.5 rounded-lg transition-colors min-h-[34px] flex items-center shrink-0 ml-2 cursor-pointer"
        >
          Ganti
        </button>
      </div>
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
        class="p-3 sm:p-3.5 rounded-2xl bg-slate-50/90 border border-slate-200/90 hover:border-slate-300 transition-all flex flex-col gap-2 relative shadow-2xs"
      >
        <!-- Top: Service Name + Piece Count + Note (Full Width) -->
        <div>
          <div class="flex items-center gap-1.5 flex-wrap">
            <h4 class="font-semibold text-slate-800 text-sm leading-snug break-words">
              {{ item.package.name }}
            </h4>
            <span v-if="item.piece_count > 0" class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100">
              {{ item.piece_count }} pcs
            </span>
          </div>
          <!-- Note if present -->
          <div v-if="item.notes" class="text-[11px] text-amber-800 font-medium bg-amber-50 border border-amber-200/80 px-2 py-0.5 rounded-md mt-1 inline-block max-w-full break-words">
            📝 {{ item.notes }}
          </div>
        </div>

        <!-- Bottom Row: Price Calculation & Subtotal on left, Action Buttons on right -->
        <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between gap-2">
          <!-- Price Calculation & Subtotal -->
          <div class="min-w-0">
            <div class="text-xs text-slate-500 font-medium">
              <span class="font-medium text-slate-800">{{ item.qty }} {{ item.package.unit?.name || item.package.unit_name || 'Item' }}</span>
              <span> × {{ formatCurrency(item.price) }}</span>
            </div>
            <div class="text-sm font-bold text-indigo-600 mt-0.5">
              {{ formatCurrency(Number(item.qty) * Number(item.price)) }}
            </div>
          </div>

          <!-- Ghost Icon Action Buttons: Modern Neutral with Semantic Hover -->
          <div class="flex items-center gap-1 shrink-0">
            <!-- Edit Button: Neutral Slate -> Indigo on Hover -->
            <button 
              type="button"
              @click="$emit('edit-item', idx)"
              class="w-8 h-8 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 active:scale-90 transition-all flex items-center justify-center cursor-pointer"
              title="Ubah Bobot atau Catatan"
            >
              <Edit3 class="w-4 h-4 stroke-[2]" />
            </button>

            <!-- Delete Button: Neutral Slate -> Rose on Hover -->
            <button 
              type="button"
              @click="handleRemoveItem(idx)"
              class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 active:scale-90 transition-all flex items-center justify-center cursor-pointer"
              title="Hapus Layanan"
            >
              <Trash2 class="w-4 h-4 stroke-[2]" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Footer Summary -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50 space-y-2.5">
      <div class="flex items-center justify-between text-xs text-slate-500">
        <span>Total Bobot & Pcs:</span>
        <span class="font-medium text-slate-700">
          {{ totalQty }} item<span v-if="totalPieces > 0"> ({{ totalPieces }} pcs)</span>
        </span>
      </div>

      <div class="flex items-center justify-between text-xs text-slate-500">
        <span>Subtotal Normal:</span>
        <span class="font-medium text-slate-700">{{ formatCurrency(subtotalNormal) }}</span>
      </div>

      <!-- Active Benefit / Promo Badge -->
      <div v-if="discountTotal > 0" class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
        <div class="flex items-center gap-1.5 min-w-0">
          <Sparkles class="w-4 h-4 text-emerald-600 shrink-0" />
          <span class="text-[11px] font-bold text-emerald-800 truncate">{{ benefitDescription }}</span>
        </div>
        <span class="text-xs font-semibold text-emerald-700 shrink-0 ml-2 tabular-nums">-{{ formatCurrency(discountTotal) }}</span>
      </div>

      <!-- Grand Total -->
      <div class="flex items-center justify-between pt-2 border-t border-slate-200">
        <div class="flex items-center gap-2">
          <span class="font-bold text-slate-800 text-sm">Total Tagihan:</span>
          <Loader2 v-if="isCalculating" class="w-4 h-4 text-indigo-500 animate-spin" />
        </div>
        <span class="font-bold text-lg sm:text-xl text-indigo-600 tracking-tight">{{ formatCurrency(grandTotal) }}</span>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center gap-2 pt-1">
        <button 
          v-if="items.length > 0"
          type="button"
          @click="showClearConfirm = true"
          class="h-11 w-11 rounded-xl border border-slate-200 text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors flex items-center justify-center shrink-0 cursor-pointer"
          title="Kosongkan Keranjang"
        >
          <Trash2 class="w-4 h-4" />
        </button>

        <button 
          id="btn-checkout"
          type="button"
          @click="$emit('checkout')"
          :disabled="items.length === 0 || shiftBlocked"
          class="flex-1 h-11 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white disabled:bg-slate-100 disabled:text-slate-400 disabled:border disabled:border-slate-200 disabled:shadow-none disabled:cursor-not-allowed font-semibold text-xs sm:text-sm shadow-xs shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
        >
          <CreditCard class="w-4 h-4 shrink-0" />
          <span>{{ shiftBlocked ? 'Buka Shift Terlebih Dahulu' : 'Proses Pembayaran' }}</span>
        </button>
      </div>
    </div>

    <!-- Confirmation Dialog for Clearing Entire Cart -->
    <AppAlertDialog
      :open="showClearConfirm"
      title="Kosongkan Keranjang?"
      description="Seluruh item layanan di dalam keranjang kasir akan dihapus."
      confirm-text="Ya, Kosongkan"
      cancel-text="Batal"
      variant="danger"
      @close="showClearConfirm = false"
      @confirm="handleConfirmClear"
    />
  </div>
</template>