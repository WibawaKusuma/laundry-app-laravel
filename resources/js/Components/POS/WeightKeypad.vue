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
  initialPieceCount: {
    type: [Number, String],
    default: 0,
  },
  isEditing: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close', 'confirm']);

const qtyString = ref('0');
const pieceCount = ref(0);
const notes = ref('');

const isConfirming = ref(false);

const isValidQty = computed(() => {
  const val = parseFloat(qtyString.value);
  return !isNaN(val) && val > 0;
});

watch(() => props.show, (val) => {
  if (val) {
    isConfirming.value = false;
    qtyString.value = props.isEditing ? String(props.initialQty ?? '0') : '0';
    pieceCount.value = props.isEditing ? (Number(props.initialPieceCount) || 0) : 0;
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
  if (!isValidQty.value || isConfirming.value) return;
  isConfirming.value = true;
  const finalQty = parseFloat(qtyString.value);
  emit('confirm', {
    package: props.pkg,
    qty: finalQty,
    piece_count: parseInt(pieceCount.value, 10) || 0,
    notes: notes.value,
  });
  emit('close');
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md sm:max-w-2xl w-full max-h-[92vh] flex flex-col border border-slate-100 overflow-hidden transition-all duration-200">
      <!-- Modal Header -->
      <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 shrink-0">
        <div class="min-w-0 pr-2">
          <div class="flex items-center gap-2">
            <span class="text-[10px] sm:text-xs font-medium uppercase tracking-wider px-2 py-0.5 rounded-md" :class="isEditing ? 'text-amber-800 bg-amber-100 border border-amber-200' : 'text-indigo-600 bg-indigo-50'">
              {{ isEditing ? 'Ubah Pesanan' : (pkg?.category?.name || pkg?.category_name || 'Layanan') }}
            </span>
            <span v-if="pkg?.unit_name" class="text-xs text-slate-400 font-normal">
              / {{ pkg.unit_name }}
            </span>
          </div>
          <h3 class="font-semibold text-slate-800 text-base sm:text-lg mt-0.5 truncate">
            {{ pkg?.name }}
          </h3>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer shrink-0"
        >
          <X class="w-5 h-5 sm:w-6 sm:h-6" />
        </button>
      </div>

      <!-- Modal Body (Two columns on tablet landscape/sm+, single column on mobile) -->
      <div class="flex-1 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 min-h-0">
        <!-- Left Column: Display, Presets, Notes & (Landscape Confirm Button) -->
        <div class="p-3.5 sm:p-5 flex flex-col justify-between space-y-3 sm:space-y-3.5 bg-white">
          <!-- Quantity Display Box -->
          <div class="flex flex-col items-center justify-center p-2.5 sm:p-3 rounded-2xl bg-slate-50/80 border border-slate-100">
            <div class="text-[10px] font-medium text-slate-400 uppercase tracking-wider mb-0.5">JUMLAH / BOBOT</div>
            <div class="flex items-baseline justify-center">
              <span class="text-3xl sm:text-4xl font-semibold text-slate-900 tracking-tight">{{ qtyString }}</span>
              <span class="text-xs sm:text-sm font-normal text-slate-400 ml-1.5">{{ pkg?.unit_name || 'kg' }}</span>
            </div>
          </div>

          <!-- Quick Presets -->
          <div>
            <div class="text-[10px] font-medium text-slate-400 uppercase tracking-wider mb-1 px-1">Tambah Cepat</div>
            <div class="grid grid-cols-4 gap-1.5">
              <button 
                v-for="preset in [0.5, 1.0, 2.0, 5.0]" 
                :key="preset"
                type="button"
                @click="addPreset(preset)"
                class="py-1.5 px-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 font-medium text-xs flex items-center justify-center gap-0.5 transition-colors min-h-[36px] cursor-pointer"
              >
                <Plus class="w-3 h-3" />
                <span>{{ preset }}</span>
              </button>
            </div>
          </div>

          <!-- Item Piece Count (Pcs) -->
          <div>
            <div class="text-[10px] font-medium text-slate-400 uppercase tracking-wider mb-1 px-1">Jumlah Potong (Pcs)</div>
            <input 
              v-model.number="pieceCount" 
              type="number"
              inputmode="numeric"
              min="0"
              placeholder="Misal: 12 potong"
              class="w-full px-3 py-1.5 text-xs sm:text-sm rounded-xl border border-slate-200 focus:outline-hidden focus:border-indigo-500 transition-colors"
            />
          </div>

          <!-- Item Notes Input -->
          <div>
            <div class="text-[10px] font-medium text-slate-400 uppercase tracking-wider mb-1 px-1">Catatan Khusus</div>
            <input 
              v-model="notes" 
              type="text" 
              placeholder="Misal: Baju putih dipisah..."
              class="w-full px-3 py-1.5 text-xs sm:text-sm rounded-xl border border-slate-200 focus:outline-hidden focus:border-indigo-500 transition-colors"
            />
          </div>

          <!-- Confirm Button inside Left Column for Tablet Landscape (hidden on mobile) -->
          <div class="hidden sm:block pt-1">
            <button 
              type="button"
              @click="handleConfirm"
              :disabled="!isValidQty || isConfirming"
              class="w-full h-11 sm:h-12 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-400 disabled:border disabled:border-slate-200 disabled:shadow-none disabled:cursor-not-allowed text-white font-semibold text-sm shadow-xs shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
            >
              <span>{{ isEditing ? 'Simpan Perubahan' : 'Tambah ke Keranjang' }}</span>
            </button>
          </div>
        </div>

        <!-- Right Column: Numpad Keypad -->
        <div class="p-3 sm:p-4 bg-slate-50/50 flex flex-col justify-center">
          <div class="grid grid-cols-3 gap-1.5 sm:gap-2">
            <button 
              v-for="n in [1, 2, 3, 4, 5, 6, 7, 8, 9]" 
              :key="n"
              type="button"
              @click="appendNumber(n)"
              class="h-11 sm:h-13 rounded-2xl bg-white border border-slate-200/90 text-slate-700 font-medium text-lg sm:text-xl shadow-2xs hover:bg-indigo-50 hover:border-indigo-300 active:scale-95 transition-all flex items-center justify-center cursor-pointer"
            >
              {{ n }}
            </button>
            <button 
              type="button"
              @click="appendNumber('.')"
              class="h-11 sm:h-13 rounded-2xl bg-white border border-slate-200/90 text-slate-700 font-medium text-lg sm:text-xl shadow-2xs hover:bg-slate-100 active:scale-95 transition-all flex items-center justify-center cursor-pointer"
            >
              .
            </button>
            <button 
              type="button"
              @click="appendNumber(0)"
              class="h-11 sm:h-13 rounded-2xl bg-white border border-slate-200/90 text-slate-700 font-medium text-lg sm:text-xl shadow-2xs hover:bg-indigo-50 hover:border-indigo-300 active:scale-95 transition-all flex items-center justify-center cursor-pointer"
            >
              0
            </button>
            <button 
              type="button"
              @click="backspace"
              class="h-11 sm:h-13 rounded-2xl bg-slate-100/90 border border-slate-200/80 text-slate-500 shadow-2xs hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 active:scale-95 transition-all flex items-center justify-center cursor-pointer"
              title="Hapus"
            >
              <Delete class="w-5 h-5 sm:w-6 sm:h-6" />
            </button>
          </div>
        </div>
      </div>

      <!-- Action Confirmation Button for Mobile (hidden on sm+) -->
      <div class="sm:hidden p-3 border-t border-slate-100 bg-white shrink-0">
        <button 
          type="button"
          @click="handleConfirm"
          :disabled="!isValidQty || isConfirming"
          class="w-full h-11 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-400 disabled:border disabled:border-slate-200 disabled:shadow-none disabled:cursor-not-allowed text-white font-semibold text-sm shadow-xs shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
        >
          <span>{{ isEditing ? 'Simpan Perubahan' : 'Tambah ke Keranjang' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>