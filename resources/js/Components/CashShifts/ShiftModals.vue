<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { 
  X, Unlock, Lock, Coins, Check, AlertCircle, 
  ArrowUpRight, ArrowDownRight, Scale 
} from '@lucide/vue';

const props = defineProps({
  showOpen: Boolean,
  showClose: Boolean,
  openShift: Object,
  liveStats: Object,
});

const emit = defineEmits(['closeOpen', 'closeClose']);

// Open Form
const openForm = useForm({
  starting_cash: '',
  notes: '',
});

const quickPresets = [0, 50000, 100000, 150000, 200000];

watch(() => props.showOpen, (val) => {
  if (val) openForm.reset();
});

const submitOpen = () => {
  openForm.post('/shifts/open', {
    preserveScroll: true,
    onSuccess: () => {
      emit('closeOpen');
      openForm.reset();
    },
  });
};

// Close Form
const closeForm = useForm({
  actual_cash: '',
  notes: '',
});

watch(() => props.showClose, (val) => {
  if (val) closeForm.reset();
});

const cashDiffLive = computed(() => {
  if (!props.liveStats || closeForm.actual_cash === '') return null;
  const actual = Number(closeForm.actual_cash || 0);
  const expected = Number(props.liveStats.expected_cash || 0);
  return actual - expected;
});

const submitClose = () => {
  if (!props.openShift) return;
  closeForm.post(`/shifts/${props.openShift.id}/close`, {
    preserveScroll: true,
    onSuccess: () => {
      emit('closeClose');
      closeForm.reset();
    },
  });
};

const formatRupiah = (val) => Number(val || 0).toLocaleString('id-ID');
</script>

<template>
  <!-- Modal Buka Shift Kasir Baru -->
  <div v-if="showOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
            <Unlock class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Buka Shift Kasir Baru</h3>
            <p class="text-xs text-slate-500">Hitung dan masukkan modal kas awal untuk kembalian</p>
          </div>
        </div>
        <button @click="$emit('closeOpen')" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-200/50 cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <form @submit.prevent="submitOpen" class="p-6 space-y-4">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">
            Modal Kas Awal di Laci <span class="text-rose-500">*</span>
            <span v-if="openForm.starting_cash !== ''" class="text-[10px] text-indigo-600 font-bold ml-1.5 tabular-nums">(Rp {{ formatRupiah(openForm.starting_cash) }})</span>
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">Rp</span>
            <input 
              v-model="openForm.starting_cash"
              type="number" 
              min="0"
              step="1"
              placeholder="Hitung & masukkan uang fisik di laci..."
              required
              class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 tabular-nums focus:bg-white focus:border-indigo-500 min-h-[44px]"
            />
          </div>
          <!-- Quick presets -->
          <div class="flex flex-wrap gap-1.5 mt-2">
            <button 
              v-for="p in quickPresets" 
              :key="p"
              type="button" 
              @click="openForm.starting_cash = p"
              class="px-2.5 py-1 rounded-lg text-[10px] font-bold border transition-colors cursor-pointer tabular-nums"
              :class="openForm.starting_cash !== '' && Number(openForm.starting_cash) === p ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
            >
              Rp {{ formatRupiah(p) }}
            </button>
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan / Keterangan (Opsional)</label>
          <input 
            v-model="openForm.notes"
            type="text" 
            placeholder="Contoh: Pecahan kecil 5rb dan 10rb lengkap..."
            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 min-h-[44px]"
          />
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
          <button type="button" @click="$emit('closeOpen')" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors min-h-[44px] cursor-pointer">
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="openForm.processing"
            class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-200 transition-all min-h-[44px] cursor-pointer disabled:opacity-50"
          >
            <Check class="w-4 h-4" />
            <span>{{ openForm.processing ? 'Membuka...' : 'Buka Shift Sekarang' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Tutup Shift & Rekonsiliasi Kas -->
  <div v-if="showClose" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
            <Lock class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Tutup Shift & Rekonsiliasi Kas</h3>
            <p class="text-xs text-slate-500">Hitung total uang fisik di laci kasir saat ini</p>
          </div>
        </div>
        <button @click="$emit('closeClose')" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-200/50 cursor-pointer">
          <X class="w-5 h-5" />
        </button>
      </div>

      <form @submit.prevent="submitClose" class="p-6 space-y-4">
        <!-- Expected Cash Highlight Card -->
        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 flex items-center justify-between">
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Uang Kas Wajib Ada di Laci</span>
            <span class="text-xs text-slate-500">Modal Awal + Tunai Masuk - Pengeluaran</span>
          </div>
          <span class="text-base font-semibold text-slate-900 tabular-nums">
            Rp {{ formatRupiah(liveStats?.expected_cash) }}
          </span>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">
            Hasil Hitungan Uang Fisik (Rp) <span class="text-rose-500">*</span>
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">Rp</span>
            <input 
              v-model="closeForm.actual_cash"
              type="number" 
              min="0"
              required
              placeholder="Ketik jumlah uang fisik di laci..."
              class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-rose-500 min-h-[44px]"
              autofocus
            />
          </div>
        </div>

        <!-- Live Variance Indicator -->
        <div 
          v-if="cashDiffLive !== null" 
          class="p-3.5 rounded-2xl border flex items-center gap-3"
          :class="cashDiffLive === 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : (cashDiffLive > 0 ? 'bg-sky-50 border-sky-200 text-sky-800' : 'bg-rose-50 border-rose-200 text-rose-800')"
        >
          <Check v-if="cashDiffLive === 0" class="w-5 h-5 text-emerald-600 shrink-0" />
          <ArrowUpRight v-else-if="cashDiffLive > 0" class="w-5 h-5 text-sky-600 shrink-0" />
          <AlertCircle v-else class="w-5 h-5 text-rose-600 shrink-0" />
          <div>
            <div class="text-xs font-bold">
              Selisih Kas: {{ cashDiffLive >= 0 ? '+' : '' }}Rp {{ formatRupiah(cashDiffLive) }}
            </div>
            <div class="text-[11px] opacity-80">
              {{ cashDiffLive === 0 ? 'Kas fisik pas sempurna dengan sistem!' : (cashDiffLive > 0 ? 'Terdapat kelebihan kas di laci kasir.' : 'Peringatan: Uang fisik kurang dari catatan sistem!') }}
            </div>
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Penutupan Shift</label>
          <input 
            v-model="closeForm.notes"
            type="text" 
            placeholder="Keterangan kondisi kas atau alasan jika ada selisih..."
            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:border-rose-500 min-h-[44px]"
          />
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
          <button type="button" @click="$emit('closeClose')" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors min-h-[44px] cursor-pointer">
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="closeForm.actual_cash === '' || closeForm.processing"
            class="inline-flex items-center gap-2 px-6 py-2.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-md shadow-rose-200 transition-all min-h-[44px] cursor-pointer disabled:opacity-50"
          >
            <Lock class="w-4 h-4" />
            <span>{{ closeForm.processing ? 'Menutup...' : 'Tutup Shift Kasir' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
