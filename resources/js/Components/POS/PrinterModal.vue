<script setup>
import { ref } from 'vue';
import { X, Printer, Bluetooth, CheckCircle2, AlertCircle, Play, Loader2 } from '@lucide/vue';
import { useBluetoothPrinter } from '@/utils/escpos';
import { useToast } from '@/composables/useToast';

const toast = useToast();

defineProps({
  show: Boolean,
});

defineEmits(['close']);

const { isSupported, isConnected, printerName, isPrinting, connect, disconnect, printBase64 } = useBluetoothPrinter();
const paperWidth = ref(58);
const isConnecting = ref(false);

const handleConnect = async () => {
  isConnecting.value = true;
  try {
    await connect();
  } catch (err) {
    if (err.name !== 'NotFoundError') {
      toast.error('Gagal menghubungkan printer: ' + err.message);
    }
  } finally {
    isConnecting.value = false;
  }
};

const handleTestPrint = async () => {
  // Simple ESC/POS Test Ticket
  const ESC = '\x1b';
  const GS = '\x1d';
  const divLine = '--------------------------------\n';
  
  let ticket = ESC + '@'; // init
  ticket += ESC + 'a\x01'; // center
  ticket += ESC + '!\x30' + 'TEST PRINT' + '\n' + ESC + '!\x00';
  ticket += 'Smart Laundry POS\n';
  ticket += ESC + 'a\x00'; // left
  ticket += divLine;
  ticket += 'Status   : OK / SIAP DIGUNAKAN\n';
  ticket += 'Koneksi  : Web Bluetooth BLE\n';
  ticket += 'Kertas   : ' + paperWidth.value + ' mm\n';
  ticket += 'Waktu    : ' + new Date().toLocaleString('id-ID') + '\n';
  ticket += divLine;
  ticket += ESC + 'a\x01'; // center
  ticket += 'Printer Berfungsi Normal!\n\n\n';
  ticket += GS + 'V\x41\x10'; // cut

  const base64 = btoa(ticket);
  await printBase64(base64);
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden flex flex-col border border-slate-100">
      <!-- Header -->
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
            <Printer class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-semibold text-slate-800 text-base">Pengaturan Printer Kasir</h3>
            <p class="text-xs text-slate-500 font-medium">Thermal Struk Bluetooth & USB</p>
          </div>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
        >
          <X class="w-5 h-5 sm:w-6 sm:h-6" />
        </button>
      </div>

      <div class="p-5 space-y-4">
        <!-- Bluetooth Support Alert -->
        <div v-if="!isSupported" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5">
          <AlertCircle class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
          <div>
            <span class="font-semibold block">Web Bluetooth Tidak Didukung</span>
            Gunakan Google Chrome atau Microsoft Edge di Android/PC untuk mencetak langsung via Bluetooth.
          </div>
        </div>

        <!-- Connection Status Card -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div 
              class="w-10 h-10 rounded-2xl flex items-center justify-center"
              :class="isConnected ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500'"
            >
              <Bluetooth class="w-5 h-5" />
            </div>
            <div>
              <div class="flex items-center gap-1.5">
                <span class="text-xs font-semibold text-slate-800">{{ isConnected ? printerName : 'Belum Terhubung' }}</span>
                <span 
                  class="w-2 h-2 rounded-full"
                  :class="isConnected ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"
                ></span>
              </div>
              <span class="text-[11px] text-slate-500 font-normal">{{ isConnected ? 'Siap Cetak' : 'Klik tombol di bawah untuk menyambung' }}</span>
            </div>
          </div>

          <button 
            v-if="isConnected" 
            @click="disconnect"
            class="px-3 py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium cursor-pointer"
          >
            Putus
          </button>
        </div>

        <!-- Paper Size Option -->
        <div>
          <label class="text-[10px] font-medium text-slate-400 uppercase tracking-wider block mb-2">Ukuran Kertas Thermal</label>
          <div class="grid grid-cols-2 gap-2">
            <button
              @click="paperWidth = 58"
              class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer"
              :class="paperWidth === 58 ? 'bg-indigo-50 border-indigo-500 text-indigo-700 shadow-xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
            >
              <span>58 mm (Standar)</span>
            </button>
            <button
              @click="paperWidth = 80"
              class="py-2.5 px-3 rounded-xl border text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 min-h-[44px] cursor-pointer"
              :class="paperWidth === 80 ? 'bg-indigo-50 border-indigo-500 text-indigo-700 shadow-xs' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
            >
              <span>80 mm (Besar)</span>
            </button>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-2 pt-2">
          <button
            v-if="!isConnected"
            @click="handleConnect"
            :disabled="!isSupported || isConnecting"
            class="w-full h-11 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-100 disabled:text-slate-400 disabled:border disabled:border-slate-200 text-white font-semibold text-sm shadow-xs shadow-indigo-200 flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
          >
            <Loader2 v-if="isConnecting" class="w-5 h-5 animate-spin" />
            <template v-else>
              <Bluetooth class="w-5 h-5" />
              <span>Cari & Hubungkan Printer</span>
            </template>
          </button>

          <button
            @click="handleTestPrint"
            :disabled="isPrinting"
            class="w-full h-11 rounded-xl bg-slate-800 hover:bg-slate-900 disabled:bg-slate-100 disabled:text-slate-400 text-white font-semibold text-sm shadow-xs flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer"
          >
            <Loader2 v-if="isPrinting" class="w-5 h-5 animate-spin" />
            <template v-else>
              <Play class="w-4 h-4 text-emerald-400" />
              <span>Uji Cetak (Test Print)</span>
            </template>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>