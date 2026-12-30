<script setup>
import { ref, computed, watch } from 'vue';
import { AppPopover } from '@/Components/UI';
import { MoreHorizontal, Eye, MessageCircle, Printer, Ban } from '@lucide/vue';

const props = defineProps({
  order: { type: Object, required: true },
  receiptWaUrl: { type: String, default: null },
  readyWaUrl: { type: String, default: null },
  canCancel: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
  showViewDetail: { type: Boolean, default: false },
  lazyFetch: { type: Boolean, default: false },
  align: { type: String, default: 'start' },
});

const emit = defineEmits(['openDetail', 'printReceipt', 'openCancel']);
const open = ref(false);
const fetchedReceiptUrl = ref(null);
const fetchedReadyUrl = ref(null);
const isLoadingLinks = ref(false);

const effectiveReceiptUrl = computed(() => props.receiptWaUrl || fetchedReceiptUrl.value);
const effectiveReadyUrl = computed(() => props.readyWaUrl || fetchedReadyUrl.value);
const showReadyWa = computed(() => Boolean(effectiveReadyUrl.value) && !['selesai', 'batal'].includes(props.order?.status));
const hasPhone = computed(() => props.order?.customer_phone && props.order.customer_phone !== '-' && props.order.customer_phone !== '0');

watch(open, async (isOpen) => {
  if (!isOpen || !props.lazyFetch || !hasPhone.value || (effectiveReceiptUrl.value && effectiveReadyUrl.value)) return;
  isLoadingLinks.value = true;
  try {
    const res = await fetch(`/orders/${props.order.id}`, { headers: { Accept: 'application/json' } });
    if (res.ok) {
      const data = await res.json();
      fetchedReceiptUrl.value = data.receipt_wa_url || null;
      fetchedReadyUrl.value = data.ready_wa_url || null;
    }
  } catch (e) {
    console.error('Failed to lazy load WA links', e);
  } finally {
    isLoadingLinks.value = false;
  }
});

const onAction = (eventName) => {
  open.value = false;
  emit(eventName, props.order);
};
</script>

<template>
  <AppPopover v-model:open="open" :align="align" :side-offset="8" content-class="w-56 p-1.5 rounded-2xl shadow-xl border-slate-200/90">
    <template #trigger>
      <button
        type="button"
        title="Aksi Lainnya"
        class="transition-colors cursor-pointer shrink-0 select-none flex items-center justify-center border"
        :class="compact
          ? 'w-9 h-9 rounded-xl border-slate-200/80 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:border-slate-300'
          : 'h-11 px-3.5 rounded-xl border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium gap-2'"
      >
        <MoreHorizontal class="w-4 h-4 text-slate-600" />
        <span v-if="!compact">Lainnya</span>
      </button>
    </template>

    <div class="flex flex-col">
      <!-- Lihat Detail (khusus di list tabel) -->
      <button
        v-if="showViewDetail"
        type="button"
        @click="onAction('openDetail')"
        class="min-h-[44px] px-3 rounded-xl flex items-center gap-2.5 text-xs font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors cursor-pointer text-left w-full"
      >
        <Eye class="w-4 h-4 text-slate-800 shrink-0" />
        <span>Lihat Detail</span>
      </button>

      <!-- Kirim WA Nota -->
      <a
        v-if="effectiveReceiptUrl"
        :href="effectiveReceiptUrl"
        target="_blank"
        rel="noopener"
        @click="open = false"
        class="min-h-[44px] px-3 rounded-xl flex items-center gap-2.5 text-xs font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors"
      >
        <MessageCircle class="w-4 h-4 text-slate-800 shrink-0" />
        <span>Kirim WA Nota</span>
      </a>
      <div
        v-else-if="hasPhone && isLoadingLinks"
        class="min-h-[44px] px-3 rounded-xl flex items-center gap-2.5 text-xs font-medium text-slate-400 cursor-wait select-none"
      >
        <MessageCircle class="w-4 h-4 text-slate-300 shrink-0" />
        <span>Memuat link WA...</span>
      </div>

      <!-- Kirim WA Siap Ambil -->
      <a
        v-if="showReadyWa"
        :href="effectiveReadyUrl"
        target="_blank"
        rel="noopener"
        @click="open = false"
        class="min-h-[44px] px-3 rounded-xl flex items-center gap-2.5 text-xs font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors"
      >
        <MessageCircle class="w-4 h-4 text-slate-800 shrink-0" />
        <span>Kirim WA Siap Ambil</span>
      </a>

      <!-- Cetak Thermal -->
      <button
        type="button"
        @click="onAction('printReceipt')"
        class="min-h-[44px] px-3 rounded-xl flex items-center gap-2.5 text-xs font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors cursor-pointer text-left w-full"
      >
        <Printer class="w-4 h-4 text-slate-800 shrink-0" />
        <span>Cetak Thermal</span>
      </button>

      <!-- Destructive Action Separated at Bottom -->
      <template v-if="canCancel">
        <div class="border-t border-slate-100 my-1"></div>
        <button
          type="button"
          @click="onAction('openCancel')"
          class="min-h-[44px] px-3 rounded-xl flex items-center gap-2.5 text-xs font-medium text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer text-left w-full"
        >
          <Ban class="w-4 h-4 text-rose-600 shrink-0" />
          <span>Batalkan Order</span>
        </button>
      </template>
    </div>
  </AppPopover>
</template>
