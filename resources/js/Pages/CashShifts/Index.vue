<script setup>
import { ref, computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import ShiftKPICards from '@/Components/CashShifts/ShiftKPICards.vue';
import ShiftModals from '@/Components/CashShifts/ShiftModals.vue';
import CashShiftHeader from '@/Components/CashShifts/CashShiftHeader.vue';
import { AppBadge, AppDataTable } from '@/Components/UI';

const historyColumns = [
  { key: 'time', label: 'Waktu Buka / Tutup' },
  { key: 'cashier', label: 'Kasir' },
  { key: 'starting_cash', label: 'Modal Awal', align: 'right' },
  { key: 'expected_cash', label: 'Diharapkan', align: 'right' },
  { key: 'actual_cash', label: 'Kas Fisik', align: 'right' },
  { key: 'difference', label: 'Selisih', align: 'center' },
];
import { 
  Coins, Unlock, Lock, Clock, CheckCircle2, 
  ArrowUpRight, ArrowDownRight, User 
} from '@lucide/vue';

const props = defineProps({
  open_shift: Object,
  live_stats: Object,
  history: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({ total_closed: 0, perfect_count: 0, avg_starting: 0, net_difference: 0 }) },
  is_stale_shift: { type: Boolean, default: false },
  stale_opened_date: { type: String, default: null },
  require_open_shift: { type: Boolean, default: false },
});

const page = usePage();
const isOwner = computed(() => page.props.auth?.user?.role === 'owner');
const isTogglingRequire = ref(false);
const toggleRequireOpen = () => {
  if (isTogglingRequire.value) return;
  isTogglingRequire.value = true;
  router.post('/shifts/toggle-require', { require_open_shift: !props.require_open_shift }, {
    preserveScroll: true,
    onFinish: () => { isTogglingRequire.value = false; },
  });
};

const showOpenModal = ref(false);
const showCloseModal = ref(false);

const formatRupiah = (val) => Number(val || 0).toLocaleString('id-ID');
</script>

<template>
  <TenantLayout>
    <Head title="Shift Kasir & Rekonsiliasi Kas" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <CashShiftHeader
        :is-owner="isOwner"
        :require-open-shift="Boolean(require_open_shift)"
        :is-toggling-require="isTogglingRequire"
        :has-open-shift="Boolean(open_shift)"
        :is-stale-shift="Boolean(is_stale_shift)"
        :stale-opened-date="stale_opened_date"
        @toggle-require="toggleRequireOpen"
        @open-shift="showOpenModal = true"
        @close-shift="showCloseModal = true"
      />

      <!-- If Shift is Active: Compact Status Strip + 4 Standalone KPI Cards (Identical Rhythm) -->
      <div v-if="open_shift && live_stats" class="space-y-4">
        <div class="bg-white px-4 sm:px-5 py-3 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
          <div class="flex items-center gap-3">
            <span class="flex h-2.5 w-2.5 relative">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
              <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500" />
            </span>
            <div class="flex items-center gap-2">
              <h3 class="font-semibold text-slate-800 text-sm">{{ open_shift.user?.name }}</h3>
              <AppBadge variant="emerald" size="sm" dot pulse>Shift Aktif</AppBadge>
            </div>
          </div>
          <div class="text-xs text-slate-500 flex items-center gap-1.5 font-medium">
            <Clock class="w-3.5 h-3.5 text-slate-400" />
            <span class="tabular-nums">Dibuka {{ new Date(open_shift.opened_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }} WITA</span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          <div class="bg-white border border-slate-200/80 shadow-2xs rounded-2xl p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
              <Coins class="w-5 h-5" />
            </div>
            <div class="min-w-0">
              <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block">Modal Kas Awal</span>
              <div class="text-base sm:text-lg font-semibold text-slate-900 mt-0.5 tabular-nums truncate">Rp {{ formatRupiah(live_stats.starting_cash) }}</div>
            </div>
          </div>

          <div class="bg-white border border-slate-200/80 shadow-2xs rounded-2xl p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
              <ArrowUpRight class="w-5 h-5" />
            </div>
            <div class="min-w-0">
              <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block">Penjualan Tunai (+)</span>
              <div class="text-base sm:text-lg font-semibold text-emerald-600 mt-0.5 tabular-nums truncate">Rp {{ formatRupiah(live_stats.cash_in) }}</div>
            </div>
          </div>

          <div class="bg-white border border-slate-200/80 shadow-2xs rounded-2xl p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
              <ArrowDownRight class="w-5 h-5" />
            </div>
            <div class="min-w-0">
              <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block">Pengeluaran Kas (-)</span>
              <div class="text-base sm:text-lg font-semibold text-rose-600 mt-0.5 tabular-nums truncate">Rp {{ formatRupiah(live_stats.cash_out) }}</div>
            </div>
          </div>

          <div class="bg-white border border-indigo-200/80 shadow-2xs rounded-2xl p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
              <CheckCircle2 class="w-5 h-5" />
            </div>
            <div class="min-w-0">
              <span class="text-[10px] font-semibold uppercase tracking-wider text-indigo-600 block">Kas Wajib di Laci</span>
              <div class="text-base sm:text-lg font-semibold text-indigo-700 mt-0.5 tabular-nums truncate">Rp {{ formatRupiah(live_stats.expected_cash) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- If No Shift Active: KPI Cards + Clean Notice -->
      <div v-else class="space-y-4">
        <ShiftKPICards :summary="summary" />

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-4">
          <div class="flex items-center gap-4 text-center sm:text-left">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 mx-auto sm:mx-0">
              <Lock class="w-6 h-6" />
            </div>
            <div>
              <h3 class="font-bold text-slate-800 text-sm">Laci Kasir Saat Ini Sedang Tertutup</h3>
              <p class="text-xs text-slate-500 mt-0.5">Buka shift kasir baru dan masukkan modal awal sebelum memulai transaksi POS hari ini.</p>
            </div>
          </div>
          <button 
            @click="showOpenModal = true"
            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all cursor-pointer whitespace-nowrap min-h-[44px]"
          >
            Buka Shift Sekarang
          </button>
        </div>
      </div>

      <!-- History Table (Standardized AppDataTable) -->
      <AppDataTable
        :columns="historyColumns"
        :rows="history"
        empty-title="Belum ada riwayat shift yang ditutup"
        empty-description="Catatan rekonsiliasi kas akan tersimpan secara otomatis setelah kasir menutup shift."
      >
        <template #cell-time="{ row: sh }">
          <div class="font-semibold text-slate-800 text-xs tabular-nums">
            {{ new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(sh.opened_at)) }}
          </div>
          <div class="text-[11px] text-slate-400 mt-0.5 tabular-nums">
            {{ new Date(sh.opened_at).toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) }} -
            {{ new Date(sh.closed_at).toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) }}
          </div>
        </template>

        <template #cell-cashier="{ row: sh }">
          <div class="flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-700 font-semibold flex items-center justify-center shrink-0 text-xs">
              {{ sh.user?.name?.charAt(0) || 'K' }}
            </div>
            <span class="font-semibold text-slate-800 text-xs">{{ sh.user?.name }}</span>
          </div>
        </template>

        <template #cell-starting_cash="{ row: sh }">
          <span class="font-medium text-slate-700 tabular-nums whitespace-nowrap">Rp {{ formatRupiah(sh.starting_cash) }}</span>
        </template>

        <template #cell-expected_cash="{ row: sh }">
          <span class="font-semibold text-slate-800 tabular-nums whitespace-nowrap">Rp {{ formatRupiah(sh.expected_cash) }}</span>
        </template>

        <template #cell-actual_cash="{ row: sh }">
          <span class="font-semibold text-indigo-600 tabular-nums whitespace-nowrap">Rp {{ formatRupiah(sh.actual_cash) }}</span>
        </template>

        <template #cell-difference="{ row: sh }">
          <AppBadge
            :variant="Number(sh.cash_difference) === 0 ? 'emerald' : (Number(sh.cash_difference) > 0 ? 'sky' : 'rose')"
            size="sm"
            class="font-mono tabular-nums"
          >
            {{ Number(sh.cash_difference) >= 0 ? '+' : '' }}Rp {{ formatRupiah(sh.cash_difference) }}
          </AppBadge>
        </template>
      </AppDataTable>
    </div>

    <!-- Modals (Buka & Tutup Shift) -->
    <ShiftModals 
      :show-open="showOpenModal"
      :show-close="showCloseModal"
      :open-shift="open_shift"
      :live-stats="live_stats"
      @close-open="showOpenModal = false"
      @close-close="showCloseModal = false"
    />
  </TenantLayout>
</template>