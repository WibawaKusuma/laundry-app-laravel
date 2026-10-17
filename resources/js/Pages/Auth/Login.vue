<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { 
  KeyRound, 
  Lock, 
  User, 
  Store, 
  LogIn, 
  AlertCircle, 
  Delete, 
  Sparkles 
} from '@lucide/vue';

const props = defineProps({
  cashiers: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();
const tenant = computed(() => page.props.tenant || { brand_name: 'Smart Laundry', package_plan: 'starter' });
const flash = computed(() => page.props.flash || {});

const mode = ref('standard'); // 'standard' | 'pin'
const selectedCashier = ref(props.cashiers[0]?.username || '');
const pinInput = ref('');

const standardForm = useForm({
  username: '',
  password: '',
  remember: false,
});

const pinForm = useForm({
  username: '',
  pin: '',
});

const handleStandardLogin = () => {
  standardForm.post('/login');
};

const handlePinDigit = (digit) => {
  if (pinInput.value.length < 6) {
    pinInput.value += digit;
  }
};

const handlePinBackspace = () => {
  pinInput.value = pinInput.value.slice(0, -1);
};

const handlePinLogin = () => {
  if (!selectedCashier.value || pinInput.value.length < 4) return;
  pinForm.username = selectedCashier.value;
  pinForm.pin = pinInput.value;
  pinForm.post('/login/pin', {
    onError: () => {
      pinInput.value = '';
    },
  });
};
</script>

<template>
  <div class="min-h-screen bg-linear-to-br from-slate-900 via-indigo-950 to-slate-900 flex flex-col items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-100">
      <!-- Header Banner -->
      <div class="p-6 text-center bg-linear-to-b from-indigo-50/70 to-white border-b border-slate-100">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-black text-2xl shadow-lg shadow-indigo-200 mb-3">
          {{ tenant.brand_name?.charAt(0) || 'L' }}
        </div>
        <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">{{ tenant.brand_name }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">Sistem Kasir & Operasional Multi-Cabang</p>
      </div>

      <!-- Flash Error -->
      <div v-if="flash.error" class="p-3 mx-6 mt-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
        <AlertCircle class="w-4 h-4 shrink-0 text-rose-500" />
        <span>{{ flash.error }}</span>
      </div>

      <!-- Mode Selector Tabs -->
      <div class="p-6 pt-4 space-y-5">
        <div class="grid grid-cols-2 p-1 bg-slate-100 rounded-2xl border border-slate-200/80">
          <button 
            type="button"
            @click="mode = 'standard'"
            class="py-2.5 text-xs font-bold rounded-xl transition-all min-h-[44px]"
            :class="mode === 'standard' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
          >
            Password
          </button>
          <button 
            type="button"
            @click="mode = 'pin'"
            class="py-2.5 text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-1.5 min-h-[44px]"
            :class="mode === 'pin' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
          >
            <KeyRound class="w-3.5 h-3.5" />
            <span>PIN Kasir</span>
          </button>
        </div>

        <!-- 1. Standard Username & Password Form -->
        <form v-if="mode === 'standard'" @submit.prevent="handleStandardLogin" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Username</label>
            <div class="relative">
              <User class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input 
                v-model="standardForm.username" 
                type="text" 
                required 
                placeholder="owner / admin / kasir"
                class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password</label>
            <div class="relative">
              <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input 
                v-model="standardForm.password" 
                type="password" 
                required 
                placeholder="••••••••"
                class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
              />
            </div>
          </div>

          <div class="flex items-center justify-between text-xs text-slate-600 pt-1">
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="standardForm.remember" type="checkbox" class="rounded-sm text-indigo-600 focus:ring-indigo-500" />
              <span>Ingat Sesi Saya</span>
            </label>
          </div>

          <button 
            type="submit" 
            :disabled="standardForm.processing"
            class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all flex items-center justify-center gap-2 min-h-[48px] cursor-pointer"
          >
            <LogIn class="w-4 h-4" />
            <span>{{ standardForm.processing ? 'Memproses...' : 'Masuk Aplikasi' }}</span>
          </button>
        </form>

        <!-- 2. Quick Cashier PIN Pad Form -->
        <div v-else class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Pilih Akun Kasir</label>
            <select 
              v-model="selectedCashier" 
              class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 bg-white min-h-[44px]"
            >
              <option v-for="c in cashiers" :key="c.id" :value="c.username">
                {{ c.name }} ({{ c.username }})
              </option>
            </select>
          </div>

          <!-- PIN Display Dots -->
          <div class="text-center py-2">
            <div class="flex justify-center gap-3">
              <span 
                v-for="i in 4" 
                :key="i"
                class="w-4 h-4 rounded-full border-2 transition-all"
                :class="pinInput.length >= i ? 'bg-indigo-600 border-indigo-600 scale-110' : 'border-slate-300 bg-slate-50'"
              />
            </div>
          </div>

          <!-- Numeric Keypad (Touch First) -->
          <div class="grid grid-cols-3 gap-2 max-w-[280px] mx-auto">
            <button 
              v-for="n in [1,2,3,4,5,6,7,8,9]" 
              :key="n" 
              type="button"
              @click="handlePinDigit(n.toString())"
              class="h-12 rounded-2xl bg-slate-100 hover:bg-indigo-50 text-slate-800 font-extrabold text-lg shadow-2xs active:scale-95 transition-all flex items-center justify-center cursor-pointer"
            >
              {{ n }}
            </button>
            <button 
              type="button" 
              @click="pinInput = ''" 
              class="h-12 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold text-xs active:scale-95 transition-all flex items-center justify-center"
            >
              Reset
            </button>
            <button 
              type="button" 
              @click="handlePinDigit('0')" 
              class="h-12 rounded-2xl bg-slate-100 hover:bg-indigo-50 text-slate-800 font-extrabold text-lg shadow-2xs active:scale-95 transition-all flex items-center justify-center cursor-pointer"
            >
              0
            </button>
            <button 
              type="button" 
              @click="handlePinBackspace" 
              class="h-12 rounded-2xl bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 active:scale-95 transition-all flex items-center justify-center"
            >
              <Delete class="w-5 h-5" />
            </button>
          </div>

          <button 
            type="button"
            @click="handlePinLogin"
            :disabled="pinInput.length < 4 || pinForm.processing"
            class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all flex items-center justify-center gap-2 min-h-[48px] cursor-pointer"
          >
            <span>{{ pinForm.processing ? 'Memeriksa...' : 'Buka Kunci Kasir' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>