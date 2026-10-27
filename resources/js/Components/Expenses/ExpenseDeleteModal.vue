<script setup>
import { AlertTriangle } from '@lucide/vue';

defineProps({
  show: Boolean,
  expense: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-sm w-full shadow-2xl p-6 text-center animate-in fade-in zoom-in-95 duration-150">
      <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4">
        <AlertTriangle class="w-6 h-6" />
      </div>
      <h3 class="font-bold text-slate-800 text-base">Hapus Catatan Pengeluaran?</h3>
      <p class="text-xs text-slate-500 mt-1 mb-5">
        Pengeluaran <span class="font-bold text-slate-700">"{{ expense?.description }}"</span> senilai <span class="font-bold text-rose-600">Rp {{ Number(expense?.amount || 0).toLocaleString('id-ID') }}</span> akan dihapus permanen.
      </p>
      <div class="flex gap-2.5 justify-center">
        <button 
          type="button" 
          @click="emit('close')" 
          class="px-4 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold min-h-[44px] transition-colors cursor-pointer"
        >
          Batal
        </button>
        <button 
          type="button" 
          @click="emit('confirm')" 
          class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold min-h-[44px] shadow-sm shadow-rose-200 transition-all cursor-pointer"
        >
          Ya, Hapus
        </button>
      </div>
    </div>
  </div>
</template>
