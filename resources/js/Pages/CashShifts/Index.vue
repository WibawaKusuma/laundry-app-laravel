<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { 
  Coins, 
  ArrowDownRight, 
  ArrowUpRight, 
  Lock, 
  Unlock, 
  CheckCircle2, 
  AlertCircle, 
  X, 
  Clock 
} from '@lucide/vue';

const props = defineProps({
  open_shift: Object,
  live_stats: Object,
  history: Array,
});

const showOpenModal = ref(false);
const showCloseModal = ref(false);

const openForm = useForm({
  starting_cash: 100000,
  notes: '',
});

const closeForm = useForm({
  actual_cash: '',
  notes: '',
});

const handleOpenShift = () => {
  openForm.post('/shifts/open', {
    onSuccess: () => { showOpenModal.value = false; openForm.reset(); },
  });
};

const handleCloseShift = () => {
  if (!props.open_shift) return;
  closeForm.post(`/shifts/${props.open_shift.id}/close`, {
    onSuccess: () => { showCloseModal.value = false; closeForm.reset(); },
  });
};

const cashDiffLive = computed(() => {
  if (!props.live_stats || closeForm.actual_cash === '') return null;
  const actual = Number(closeForm.actual_cash || 0);
  const expected = Number(props.live_stats.expected_cash || 0);
  return actual - expected;
});
</script>

<template>
  <TenantLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Shift Kasir & Rekonsiliasi Kas</h1>
          <p class="text-sm text-slate-500 mt-1">Kontrol modal kas awal laci, penerimaan tunai, dan pencegahan selisih kas</p>
        </div>
        <div>
          <button 
            v-if="!open_shift"
            @click="showOpenModal = true"
            class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all active:scale-95 min-h-[48px] cursor-pointer"
          >
            <Unlock class="w-4 h-4" />
            <span>Buka Shift Kasir Baru</span>
          </button>
          <button 
            v-else
            @click="showCloseModal = true"
            class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-sm shadow-md shadow-rose-200 transition-all active:scale-95 min-h-[48px] cursor-pointer"
          >
            <Lock class="w-4 h-4" />
            <span>Tutup Shift & Rekonsiliasi Kas</span>
          </button>
        </div>
      </div>

      <!-- Active Shift Live Dashboard Card -->
      <div v-if="open_shift && live_stats" class="bg-linear-to-br from-indigo-900 to-slate-900 text-white rounded-3xl p-6 shadow-xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/10">
          <div class="flex items-center gap-3">
            <span class="flex h-3 w-3 relative">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
              <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500" />
            </span>
            <div>
              <span class="text-xs uppercase font-bold tracking-wider text-indigo-200">Shift Aktif</span>
              <h3 class="font-extrabold text-base">{{ open_shift.user?.name }}</h3>
            </div>
          </div>
          <div class="text-xs text-indigo-200 flex items-center gap-1.5 font-medium">
            <Clock class="w-4 h-4" />
            <span>Dibuka: {{ new Date(open_shift.opened_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}</span>
          </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div class="bg-white/10 rounded-2xl p-4 backdrop-blur-xs">
            <span class="text-[11px] font-bold uppercase text-indigo-200">Modal Kas Awal</span>
            <div class="text-lg font-black mt-1">Rp {{ Number(live_stats.starting_cash).toLocaleString('id-ID') }}</div>
          </div>
          <div class="bg-white/10 rounded-2xl p-4 backdrop-blur-xs">
            <span class="text-[11px] font-bold uppercase text-emerald-300">Penjualan Tunai (+)</span>
            <div class="text-lg font-black text-emerald-300 mt-1">Rp {{ Number(live_stats.cash_in).toLocaleString('id-ID') }}</div>
          </div>
          <div class="bg-white/10 rounded-2xl p-4 backdrop-blur-xs">
            <span class="text-[11px] font-bold uppercase text-rose-300">Pengeluaran Kas (-)</span>
            <div class="text-lg font-black text-rose-300 mt-1">Rp {{ Number(live_stats.cash_out).toLocaleString('id-ID') }}</div>
          </div>
          <div class="bg-emerald-500/20 border border-emerald-400/30 rounded-2xl p-4 backdrop-blur-xs">
            <span class="text-[11px] font-bold uppercase text-emerald-200">Kas Diharapkan di Laci</span>
            <div class="text-xl font-black text-white mt-1">Rp {{ Number(live_stats.expected_cash).toLocaleString('id-ID') }}</div>
          </div>
        </div>
      </div>

      <div v-else class="bg-white rounded-3xl p-8 border border-slate-200 text-center space-y-3">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
          <Lock class="w-7 h-7" />
        </div>
        <h3 class="font-extrabold text-slate-800 text-lg">Belum Ada Shift Kasir Aktif</h3>
        <p class="text-xs text-slate-500 max-w-sm mx-auto">
          Kasir disarankan membuka shift dan memasukkan modal kas awal untuk uang kembalian sebelum memulai transaksi.
        </p>
      </div>

      <!-- History Table -->
      <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-extrabold text-slate-900 text-sm">Riwayat Rekonsiliasi Shift Terakhir</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
              <tr>
                <th class="p-4">Waktu Buka / Tutup</th>
                <th class="p-4">Kasir</th>
                <th class="p-4">Modal Awal</th>
                <th class="p-4">Diharapkan</th>
                <th class="p-4">Kas Fisik</th>
                <th class="p-4">Selisih</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="sh in history" :key="sh.id" class="hover:bg-slate-50/70 transition-colors">
                <td class="p-4">
                  <div class="font-bold text-slate-800">{{ new Date(sh.opened_at).toLocaleDateString('id-ID') }}</div>
                  <div class="text-[11px] text-slate-400">
                    {{ new Date(sh.opened_at).toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) }} - 
                    {{ new Date(sh.closed_at).toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' }) }}
                  </div>
                </td>
                <td class="p-4 font-bold text-slate-800">{{ sh.user?.name }}</td>
                <td class="p-4 font-mono">Rp {{ Number(sh.starting_cash).toLocaleString('id-ID') }}</td>
                <td class="p-4 font-mono font-bold text-slate-900">Rp {{ Number(sh.expected_cash).toLocaleString('id-ID') }}</td>
                <td class="p-4 font-mono font-bold text-indigo-600">Rp {{ Number(sh.actual_cash).toLocaleString('id-ID') }}</td>
                <td class="p-4 font-mono">
                  <span 
                    class="px-2 py-0.5 rounded-full font-bold text-[11px]"
                    :class="Number(sh.cash_difference) === 0 ? 'bg-emerald-50 text-emerald-700' : Number(sh.cash_difference) > 0 ? 'bg-sky-50 text-sky-700' : 'bg-rose-50 text-rose-700'"
                  >
                    {{ Number(sh.cash_difference) >= 0 ? '+' : '' }}Rp {{ Number(sh.cash_difference).toLocaleString('id-ID') }}
                  </span>
                </td>
              </tr>
              <tr v-if="history.length === 0">
                <td colspan="6" class="p-8 text-center text-slate-400 italic">Belum ada riwayat shift yang ditutup</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Buka Shift -->
    <div v-if="showOpenModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <h3 class="font-extrabold text-slate-900 text-base">Buka Shift Kasir Baru</h3>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Modal Kas Awal di Laci (Rp)</label>
          <input v-model="openForm.starting_cash" type="number" min="0" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-lg font-black text-slate-900 min-h-[44px]" />
          <span class="text-[11px] text-slate-400 mt-1 block">Uang pecahan untuk kembalian pelanggan</span>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button @click="showOpenModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
          <button @click="handleOpenShift" :disabled="openForm.processing" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-extrabold cursor-pointer">Buka Shift</button>
        </div>
      </div>
    </div>

    <!-- Modal Tutup Shift -->
    <div v-if="showCloseModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <h3 class="font-extrabold text-slate-900 text-base">Tutup Shift & Hitung Kas</h3>
        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200 text-xs flex justify-between">
          <span class="text-slate-500">Kas Diharapkan di Laci</span>
          <span class="font-black text-slate-900">Rp {{ Number(live_stats?.expected_cash || 0).toLocaleString('id-ID') }}</span>
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Hasil Hitungan Kas Fisik (Rp)</label>
          <input v-model="closeForm.actual_cash" type="number" min="0" required placeholder="Ketik total uang di laci..." class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-lg font-black text-slate-900 min-h-[44px]" />
        </div>
        <div v-if="cashDiffLive !== null" class="text-xs p-3 rounded-2xl border" :class="cashDiffLive === 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : cashDiffLive > 0 ? 'bg-sky-50 border-sky-200 text-sky-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
          <div class="font-bold">Selisih Kas: {{ cashDiffLive >= 0 ? '+' : '' }}Rp {{ Number(cashDiffLive).toLocaleString('id-ID') }}</div>
          <span class="text-[11px]">{{ cashDiffLive === 0 ? 'Kas fisik pas sempurna!' : cashDiffLive > 0 ? 'Kelebihan kas di laci.' : 'Peringatan: Kas fisik kurang dari catatan!' }}</span>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button @click="showCloseModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
          <button @click="handleCloseShift" :disabled="closeForm.actual_cash === '' || closeForm.processing" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold cursor-pointer">Selesai & Tutup</button>
        </div>
      </div>
    </div>
  </TenantLayout>
</template>