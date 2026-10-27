<script setup>
import { ref, computed, watch } from 'vue';
import { X, Delete, Plus } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  pkg: {
    type: Object,
    default: null,
  },
  initialQty: {
    type: [Number, String],
    default: 0,
  },
  initialNotes: {
    type: String,
    default: '',
  },
  isEditing: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close', 'confirm']);

const qtyString = ref('0');
const notes = ref('');

const isValidQty = computed(() => {
  const val = parseFloat(qtyString.value);
  return !isNaN(val) && val > 0;
});

watch(() => props.show, (val) => {
  if (val) {
    qtyString.value = props.isEditing ? String(props.initialQty ?? '0') : '0';
    notes.value = props.isEditing ? (props.initialNotes || '') : '';
  }
});

const appendNumber = (num) => {
  if (qtyString.value === '0' && num !== '.') {
    qtyString.value = String(num);
  } else {
    if (num === '.' && qtyString.value.includes('.')) return;
    qtyString.value += String(num);
  }
};

const backspace = () => {
  if (qtyString.value.length > 1) {
    qtyString.value = qtyString.value.slice(0, -1);
  } else {
    qtyString.value = '0';
  }
};

const clearInput = () => {
  qtyString.value = '0';
};

const addPreset = (val) => {
  const current = parseFloat(qtyString.value) || 0;
  qtyString.value = (current + val).toString();
};

const handleConfirm = () => {
  if (!isValidQty.value) return;
  const finalQty = parseFloat(qtyString.value);
  emit('confirm', {
    package: props.pkg,
    qty: finalQty,
    notes: notes.value,
  });
  emit('close');
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col max-h-[95vh] border border-slate-100">
      <!-- Modal Header -->
      <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded-md" :class="isEditing ? 'text-amber-800 bg-amber-100 border border-amber-200' : 'text-indigo-600 bg-indigo-50'">
            {{ isEditing ? 'Ubah Pesanan' : (pkg?.category?.name || pkg?.category_name || 'Layanan') }}
          </span>
          <h3 class="font-extrabold text-slate-800 text-lg sm:text-xl mt-1">
            {{ pkg?.name }}
          </h3>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center"
        >
          <X class="w-6 h-6" />
        </button>
      </div>

      <!-- Quantity Display -->
      <div class="p-4 sm:p-5 flex flex-col items-center justify-center bg-white border-b border-slate-100">
        <div class="text-xs font-semibold text-slate-400 mb-1">JUMLAH / BOBOT</div>
        <div class="flex items-baseline justify-center">
          <span class="text-4xl sm:text-5xl font-black text-slate-900 tracking-tight">{{ qtyString }}</span>
        </div>

        <!-- Quick Presets -->
        <div class="flex items-center gap-2 mt-4">
          <button 
            v-for="preset in [0.5, 1.0, 2.0, 5.0]" 
            :key="preset"
            @click="addPreset(preset)"
            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 font-bold text-xs flex items-center gap-1 transition-colors min-h-[36px]"
          >
            <Plus class="w-3 h-3" />
            <span>{{ preset }}</span>
          </button>
        </div>
      </div>

      <!-- Numpad Keypad -->
      <div class="p-4 bg-slate-50/70 grid grid-cols-3 gap-2">
        <button 
          v-for="n in [1, 2, 3, 4, 5, 6, 7, 8, 9]" 
          :key="n"
          @click="appendNumber(n)"
          class="h-14 rounded-2xl bg-white border border-slate-200 text-slate-800 font-extrabold text-2xl shadow-xs hover:bg-indigo-50 hover:border-indigo-300 active:scale-95 transition-all flex items-center justify-center"
        >
          {{ n }}
        </button>
        <button 
          @click="appendNumber('.')"
          class="h-14 rounded-2xl bg-white border border-slate-200 text-slate-800 font-extrabold text-2xl shadow-xs hover:bg-slate-100 active:scale-95 transition-all flex items-center justify-center"
        >
          .
        </button>
        <button 
          @click="appendNumber(0)"
          class="h-14 rounded-2xl bg-white border border-slate-200 text-slate-800 font-extrabold text-2xl shadow-xs hover:bg-indigo-50 hover:border-indigo-300 active:scale-95 transition-all flex items-center justify-center"
        >
          0
        </button>
        <button 
          @click="backspace"
          class="h-14 rounded-2xl bg-rose-50 border border-rose-100 text-rose-600 font-bold text-lg shadow-xs hover:bg-rose-100 active:scale-95 transition-all flex items-center justify-center"
        >
          <Delete class="w-6 h-6" />
        </button>
      </div>

      <!-- Item Notes Input -->
      <div class="px-4 py-2 bg-white">
        <input 
          v-model="notes" 
          type="text" 
          placeholder="Catatan khusus (misal: Baju putih dipisah)..."
          class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:outline-hidden focus:border-indigo-500"
        />
      </div>

      <!-- Action Confirmation Button -->
      <div class="p-4 border-t border-slate-100 bg-white">
        <button 
          type="button"
          @click="handleConfirm"
          :disabled="!isValidQty"
          class="w-full h-12 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:shadow-none disabled:cursor-not-allowed text-white font-bold text-base shadow-lg shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
        >
          <span>{{ isEditing ? 'Simpan Perubahan' : 'Tambahkan ke Keranjang' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>