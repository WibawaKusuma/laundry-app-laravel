<script setup>
import { ref, computed } from 'vue';
import OrderStatusBadge from './OrderStatusBadge.vue';
import OrderPaymentHistory from './OrderPaymentHistory.vue';
import OrderStatusTimeline from './OrderStatusTimeline.vue';
import { AppBadge } from '@/Components/UI';
import { formatPhone } from '@/utils/formatters';
import {
  X, CreditCard, AlertCircle, Phone, MapPin,
  ListFilter, History, Flower2, Shirt, Ban
} from '@lucide/vue';

const props = defineProps({ show: Boolean, order: Object, readyWaUrl: String, receiptWaUrl: String });
const emit = defineEmits(['close', 'updateStatus', 'openPay']);
const activeTab = ref('items'), newRackLocation = ref(''), isEditingRack = ref(false);
const isPaid = computed(() => props.order?.payment_status === 'lunas');

const steps = [
  { key: 'antrian', label: '1. Sedang Proses', activeMatches: ['antrian', 'cuci', 'kering', 'setrika', 'siap_ambil'] },
  { key: 'selesai', label: '2. Sudah Diambil', activeMatches: ['selesai'] },
];

const isStepActive = (step) => step.activeMatches.includes(props.order?.status);

const canChangeTo = (targetKey) => (!props.order || props.order.status === 'batal' || (props.order.status === 'selesai' && targetKey !== 'selesai')) ? false : true;
const handleStepClick = (targetKey) => targetKey === 'selesai' && !isPaid.value ? emit('openPay', props.order) : emit('updateStatus', props.order, targetKey);
const handleSaveRack = () => { if (!newRackLocation.value) return; emit('updateStatus', props.order, props.order.status, { rack_location: newRackLocation.value }); isEditingRack.value = false; };
const formatDate = (d) => d ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(d)) : '-';
</script>

<template>
  <div v-if="show && order" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div>
          <div class="flex items-center gap-2">
            <h3 class="font-semibold text-slate-800 text-base sm:text-lg font-mono tracking-tight">{{ order.invoice_code }}</h3>
            <OrderStatusBadge :status="order.status" size="sm" />
          </div>
          <p class="text-xs text-slate-500 mt-0.5">{{ order.branch_name }}</p>
        </div>
        <button @click="emit('close')" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Scrollable Body -->
      <div class="p-4 sm:p-6 overflow-y-auto space-y-4 flex-1">
        <!-- Cancellation Audit Banner -->
        <div v-if="order.status === 'batal'" class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
          <div class="font-semibold flex items-center gap-1.5">
            <Ban class="w-4 h-4 text-rose-600" />
            <span>Nota ini telah dibatalkan</span>
          </div>
          <p><strong>Alasan:</strong> {{ order.cancel_reason || '-' }}</p>
          <p class="text-[11px] text-rose-700/90 tabular-nums">
            Oleh: <strong>{{ order.cancelled_by_name || '-' }}</strong> · {{ formatDate(order.cancelled_at) }}
          </p>
        </div>

        <!-- Customer & Attributes Card -->
        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3.5 space-y-3">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold">
                {{ order.customer_name?.charAt(0) || 'U' }}
              </div>
              <div>
                <div class="flex items-center gap-2">
                  <span class="font-semibold text-slate-800 text-sm">{{ order.customer_name || 'Pelanggan Umum' }}</span>
                  <span class="text-[10px] uppercase font-medium px-1.5 py-0.5 rounded-sm bg-slate-200 text-slate-700">
                    {{ order.customer_type || 'umum' }}
                  </span>
                </div>
                <div class="text-xs text-slate-500 flex items-center gap-1 mt-0.5 tabular-nums">
                  <Phone class="w-3.5 h-3.5" />
                  <span>{{ formatPhone(order.customer_phone) || '-' }}</span>
                </div>
              </div>
            </div>
            <AppBadge :variant="isPaid ? 'emerald' : 'rose'" size="lg" dot>
              {{ isPaid ? 'LUNAS' : (Number(order.remaining_balance) < Number(order.grand_total) ? 'SEBAGIAN (DP)' : 'BELUM LUNAS') }}
            </AppBadge>
          </div>

          <!-- Badges Bar: Perfume, Pieces, Rack Location -->
          <div class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 flex-wrap">
              <span v-if="order.perfume_name" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 font-medium">
                <Flower2 class="w-3.5 h-3.5 text-purple-600" />
                <span>{{ order.perfume_name }}</span>
              </span>
              <span v-if="order.total_pieces > 0" class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 font-medium">
                <Shirt class="w-3.5 h-3.5 text-sky-600" />
                <span>{{ order.total_pieces }} Pcs</span>
              </span>
            </div>

            <!-- Rack Location with Quick Edit -->
            <div class="flex items-center gap-1.5 text-xs">
              <MapPin class="w-3.5 h-3.5 text-amber-600" />
              <div v-if="!isEditingRack" class="flex items-center gap-1">
                <span class="font-semibold text-slate-800">{{ order.rack_location || 'Belum di rak' }}</span>
                <button @click="isEditingRack = true; newRackLocation = order.rack_location || '';" class="text-indigo-600 hover:underline text-[11px] font-semibold ml-1 cursor-pointer">
                  Ubah
                </button>
              </div>
              <div v-else class="flex items-center gap-1">
                <input v-model="newRackLocation" placeholder="Rak A-1..." class="px-2 py-0.5 text-xs rounded-md border border-slate-300 w-24" />
                <button @click="handleSaveRack" class="px-2 py-0.5 bg-indigo-600 text-white rounded-md text-xs font-semibold cursor-pointer">Simpan</button>
                <button @click="isEditingRack = false" class="text-slate-400 text-xs cursor-pointer">Batal</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Workflow Stepper Progression (2-Stage) -->
        <div>
          <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Status Cucian</h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <button 
              v-for="step in steps" 
              :key="step.key"
              @click="handleStepClick(step.key)"
              :disabled="!canChangeTo(step.key) || isStepActive(step)"
              class="p-3 rounded-xl border text-center transition-all flex flex-col items-center justify-center min-h-[48px] cursor-pointer"
              :class="[
                isStepActive(step) 
                  ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs font-semibold' 
                  : canChangeTo(step.key)
                    ? 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 font-medium'
                    : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60'
              ]"
            >
              <span class="text-xs font-semibold">{{ step.label }}</span>
            </button>
          </div>
          <p v-if="!isPaid" class="text-xs text-rose-600 mt-2 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5" />
            <span>Nota harus <strong>Lunas</strong> sebelum diserahkan ke pelanggan (Selesai). Sisa: Rp {{ Number(order.remaining_balance || order.grand_total).toLocaleString('id-ID') }}</span>
          </p>
        </div>

        <!-- Tab Navigation: Layanan, Pembayaran, Timeline -->
        <div class="flex items-center gap-1 border-b border-slate-200 pb-1">
          <button @click="activeTab = 'items'" class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer" :class="activeTab === 'items' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 font-medium'">
            <ListFilter class="w-3.5 h-3.5" />
            <span>Rincian Layanan</span>
          </button>
          <button @click="activeTab = 'payments'" class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer" :class="activeTab === 'payments' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 font-medium'">
            <CreditCard class="w-3.5 h-3.5" />
            <span>Riwayat Bayar ({{ (order.payments || []).length }})</span>
          </button>
          <button @click="activeTab = 'timeline'" class="px-3 py-1.5 rounded-lg text-xs transition-colors flex items-center gap-1.5 cursor-pointer" :class="activeTab === 'timeline' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 font-medium'">
            <History class="w-3.5 h-3.5" />
            <span>Log Operator ({{ (order.status_logs || []).length }})</span>
          </button>
        </div>

        <!-- Anchored Tab Content Area (Zero Layout Shift) -->
        <div class="min-h-[176px]">
          <!-- Tab 1: Itemized Breakdown -->
          <div v-if="activeTab === 'items'" class="space-y-3">
            <div class="border border-slate-200 rounded-2xl overflow-hidden divide-y divide-slate-100">
              <div v-for="(item, idx) in order.items || []" :key="idx" class="p-3 flex items-center justify-between text-xs gap-3">
                <div class="min-w-0">
                  <div class="flex items-center flex-wrap gap-1.5">
                    <span class="font-semibold text-slate-800">{{ item.qty }} {{ item.unit_name }} - {{ item.package_name }}</span>
                    <span v-if="item.service_type_name_snapshot" class="text-[10px] font-medium px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200">
                      {{ item.service_type_name_snapshot }}<template v-if="item.duration_hours_snapshot"> · {{ item.duration_hours_snapshot }}j</template>
                    </span>
                    <span v-if="item.piece_count > 0" class="text-[10px] font-medium px-1.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100">
                      {{ item.piece_count }} pcs
                    </span>
                  </div>
                  <p v-if="item.customer_notes" class="text-slate-400 italic text-[11px] mt-0.5">Catatan: {{ item.customer_notes }}</p>
                </div>
                <span class="font-semibold text-slate-900 tabular-nums shrink-0">Rp {{ Number(item.line_total ?? item.subtotal).toLocaleString('id-ID') }}</span>
              </div>
            </div>

            <!-- Total Breakdown Snapshot -->
            <div class="space-y-1.5 pt-2 border-t border-slate-100 text-xs tabular-nums">
              <div class="flex justify-between text-slate-600">
                <span>Subtotal Normal</span>
                <span>Rp {{ Number(order.subtotal_normal || 0).toLocaleString('id-ID') }}</span>
              </div>
              <div v-if="Number(order.discount_total) > 0" class="flex justify-between text-emerald-600 font-medium">
                <span>{{ order.promo_name_snapshot ? `Diskon (${order.promo_name_snapshot})` : 'Diskon' }}</span>
                <span>- Rp {{ Number(order.discount_total).toLocaleString('id-ID') }}</span>
              </div>
              <div class="flex justify-between text-base font-semibold text-slate-900 pt-1 border-t border-slate-200">
                <span>Total Tagihan</span>
                <span>Rp {{ Number(order.grand_total || 0).toLocaleString('id-ID') }}</span>
              </div>
            </div>
          </div>

          <!-- Tab 2: Payments History -->
          <OrderPaymentHistory v-else-if="activeTab === 'payments'" :order="order" :payments="order.payments || []" @openPay="emit('openPay', order)" />

          <!-- Tab 3: Status Logs Timeline -->
          <OrderStatusTimeline v-else-if="activeTab === 'timeline'" :logs="order.status_logs || []" />
        </div>
      </div>

      <!-- Clean 1-Row Anchored Modal Footer -->
      <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2 pb-[max(1rem,env(safe-area-inset-bottom))]">
        <button
          type="button"
          @click="emit('close')"
          class="h-11 px-5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-medium cursor-pointer shrink-0"
        >
          Tutup
        </button>
        <button
          v-if="!isPaid && order.status !== 'batal'"
          @click="emit('openPay', order)"
          class="h-11 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold inline-flex items-center gap-2 shadow-sm transition-colors cursor-pointer shrink-0"
        >
          <CreditCard class="w-4 h-4" />
          <span>{{ Number(order.remaining_balance) < Number(order.grand_total) ? 'Pelunasan & Ambil' : 'Bayar & Ambil' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>