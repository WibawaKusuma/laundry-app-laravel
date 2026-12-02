<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import ShiftKPICards from '@/Components/CashShifts/ShiftKPICards.vue';
import ShiftModals from '@/Components/CashShifts/ShiftModals.vue';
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
});

const showOpenModal = ref(false);
const showCloseModal = ref(false);

const formatRupiah = (val) => Number(val || 0).toLocaleString('id-ID');
</script>

<template>
  <TenantLayout>
    <Head title="Shift Kasir & Rekonsiliasi Kas" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
            <Coins class="w-5 h-5 text-indigo-600" />
            <span>Shift Kasir & Rekonsiliasi Kas</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Kontrol modal kas awal laci, penerimaan tunai, dan pencegahan selisih kas</p>
        </div>
        <div>
          <button 
            v-if="!open_shift"
            @click="showOpenModal = true"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[46px] cursor-pointer"
          >
            <Unlock class="w-4 h-4" />
            <span>Buka Shift Kasir Baru</span>
          </button>
          <button 
            v-else
            @click="showCloseModal = true"
            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-rose-200 transition-all min-h-[46px] cursor-pointer"
          >
            <Lock class="w-4 h-4" />
            <span>Tutup Shift & Rekonsiliasi Kas</span>
          </button>
        </div>
      </div>

      <!-- Stale Shift Warning Banner (Lupa Closing Kemarin) -->
      <div v-if="open_shift && is_stale_shift" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="text-xs sm:text-sm text-rose-800 font-medium">
          <span class="font-bold">Shift tanggal {{ stale_opened_date }} masih terbuka!</span>
          Hitung uang fisik di laci sekarang, tutup shift kemarin, lalu buka shift baru untuk hari ini.
        </div>
        <button
          @click="showCloseModal = true"
          class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shrink-0 cursor-pointer transition-colors"
        >
          Tutup Shift Sekarang
        </button>
      </div>

      <!-- If Shift is Active: Sleek Live Card -->
      <div v-if="open_shift && live_stats" class="bg-linear-to-br from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-6 shadow-xl border border-indigo-900/50 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/10">
          <div class="flex items-center gap-3">
            <span class="flex h-3 w-3 relative">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
              <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500" />
            </span>
            <div>
              <span class="text-[10px] uppercase font-bold tracking-wider text-indigo-300 block">Shift Kasir Aktif</span>
              <h3 class="font-extrabold text-base">{{ open_shift.user?.name }}</h3>
            </div>
          </div>
          <div class="text-xs text-indigo-200 flex items-center gap-1.5 font-medium bg-white/10 px-3 py-1.5 rounded-xl border border-white/10">
            <Clock class="w-4 h-4 text-emerald-400" />
            <span>Dibuka: {{ new Date(open_shift.opened_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }} WITA</span>
          </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
            <span class="text-[10px] font-bold uppercase text-indigo-200">Modal Kas Awal</span>
            <div class="text-lg font-black mt-1">Rp {{ formatRupiah(live_stats.starting_cash) }}</div>
          </div>
          <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
            <span class="text-[10px] font-bold uppercase text-emerald-300">Penjualan Tunai (+)</span>
            <div class="text-lg font-black text-emerald-400 mt-1">Rp {{ formatRupiah(live_stats.cash_in) }}</div>
          </div>
          <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
            <span class="text-[10px] font-bold uppercase text-rose-300">Pengeluaran Kas (-)</span>
            <div class="text-lg font-black text-rose-400 mt-1">Rp {{ formatRupiah(live_stats.cash_out) }}</div>
          </div>
          <div class="bg-emerald-500/20 border border-emerald-400/40 rounded-2xl p-4">
            <span class="text-[10px] font-bold uppercase text-emerald-200">Kas Wajib di Laci</span>
            <div class="text-xl font-black text-white mt-1">Rp {{ formatRupiah(live_stats.expected_cash) }}</div>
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

      <!-- History Table -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
          <h3 class="font-bold text-slate-900 text-xs uppercase tracking-wider">Riwayat Rekonsiliasi Shift Terakhir</h3>
          <span class="text-[11px] text-slate-400 font-medium">{{ history.length }} Data Tercatat</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
              <tr>
                <th class="p-4">Waktu Buka / Tutup</th>
                <th class="p-4">Kasir</th>
                <th class="p-4">Modal Awal</th>
                <th class="p-4">Diharapkan</th>
                <th class="p-4">Kas Fisik</th>
                <th class="p-4 text-center">Selisih</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="sh in history" :key="sh.id" class="hover:bg-slate-50/70 transition-colors">
                <!-- Waktu -->
                <td class="p-4">
                  <div class="font-bold text-slate-900 text-xs">{{ new Date(sh.opened_at).toLocaleDateString('id-ID') }}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">
                    {{ new Date(sh.opened_at).toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) }} - 
                    {{ new Date(sh.closed_at).toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) }}
                  </div>
                </td>

                <!-- Kasir -->
                <td class="p-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center shrink-0 text-xs">
                      {{ sh.user?.name?.charAt(0) || 'K' }}
                    </div>
                    <span class="font-bold text-slate-900 text-xs">{{ sh.user?.name }}</span>
                  </div>
                </td>

                <!-- Modal Awal -->
                <td class="p-4 font-mono font-medium text-slate-700">
                  Rp {{ formatRupiah(sh.starting_cash) }}
                </td>

                <!-- Diharapkan -->
                <td class="p-4 font-mono font-bold text-slate-900">
                  Rp {{ formatRupiah(sh.expected_cash) }}
                </td>

                <!-- Kas Fisik -->
                <td class="p-4 font-mono font-bold text-indigo-600">
                  Rp {{ formatRupiah(sh.actual_cash) }}
                </td>

                <!-- Selisih -->
                <td class="p-4 text-center">
                  <span 
                    class="inline-flex items-center px-2.5 py-1 rounded-full font-bold text-[10px] font-mono border"
                    :class="Number(sh.cash_difference) === 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (Number(sh.cash_difference) > 0 ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-rose-50 text-rose-700 border-rose-200')"
                  >
                    {{ Number(sh.cash_difference) >= 0 ? '+' : '' }}Rp {{ formatRupiah(sh.cash_difference) }}
                  </span>
                </td>
              </tr>

              <tr v-if="history.length === 0">
                <td colspan="6" class="p-8 text-center text-slate-400">
                  <Coins class="w-8 h-8 mx-auto text-slate-300 mb-2" />
                  <p class="font-bold text-xs text-slate-600">Belum ada riwayat shift yang ditutup</p>
                  <p class="text-[11px] mt-0.5">Catatan rekonsiliasi kas akan tersimpan secara otomatis setelah kasir menutup shift.</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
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