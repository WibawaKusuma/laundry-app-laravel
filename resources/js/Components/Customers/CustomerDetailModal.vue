<script setup>
import { ref, watch } from 'vue';
import { X, Phone, MapPin, Layers, User } from '@lucide/vue';
import WhatsAppIcon from '@/Components/Icons/WhatsAppIcon.vue';

const props = defineProps({ show: Boolean, customerId: Number });
defineEmits(['close']);

const loading = ref(false);
const detailData = ref(null);

watch(() => props.customerId, async (id) => {
  if (!id) return;
  loading.value = true;
  detailData.value = null;
  try {
    const res = await fetch(`/customers/${id}`);
    detailData.value = await res.json();
  } catch (e) {
    console.error('Failed to load customer details', e);
  } finally {
    loading.value = false;
  }
}, { immediate: true });

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const getWaLink = (phone) => {
  if (!phone) return '#';
  const clean = phone.replace(/[^0-9]/g, '');
  return `https://wa.me/${clean.startsWith('0') ? '62' + clean.slice(1) : (clean.startsWith('8') ? '62' + clean : clean)}`;
};

const getStatusBadge = (status) => {
  const s = String(status || '').toLowerCase();
  if (s === 'selesai' || s === 'diambil') return 'bg-emerald-50 text-emerald-700 border-emerald-200/60';
  if (s === 'cuci' || s === 'kering' || s === 'proses') return 'bg-sky-50 text-sky-700 border-sky-200/60';
  if (s === 'setrika') return 'bg-indigo-50 text-indigo-700 border-indigo-200/60';
  return s === 'batal' ? 'bg-rose-50 text-rose-700 border-rose-200/60' : 'bg-amber-50 text-amber-700 border-amber-200/60';
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-100 flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95 duration-150">
      
      <!-- Top Header -->
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50/80 border border-indigo-100/60 text-indigo-600 flex items-center justify-center shrink-0">
            <User class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-800 text-sm leading-tight">Detail Profil Pelanggan</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Informasi kontak, cabang asal, dan riwayat transaksi pelanggan</p>
          </div>
        </div>
        <button @click="$emit('close')" class="p-2 text-slate-400 hover:text-slate-700 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer" title="Tutup">
          <X class="w-4 h-4" />
        </button>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="p-16 flex flex-col items-center justify-center gap-3 text-slate-400">
        <div class="w-7 h-7 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
        <span class="text-xs font-semibold text-slate-500">Memuat profil pelanggan...</span>
      </div>

      <!-- Content -->
      <div v-else-if="detailData" class="p-6 overflow-y-auto space-y-5">
        
        <!-- Elegant Hero Profile Card -->
        <div class="bg-gradient-to-br from-slate-50 to-slate-100/60 rounded-2xl p-4 sm:p-5 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-2">
            <div class="flex items-center gap-2">
              <h2 class="text-base font-semibold text-slate-900">{{ detailData.customer.name }}</h2>
              <span class="text-[10px] font-medium px-2 py-0.5 rounded-md uppercase tracking-wider border" :class="detailData.customer.customer_type === 'mitra' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200/80'">
                {{ detailData.customer.customer_type }}
              </span>
              <span class="text-[10px] font-medium px-2 py-0.5 rounded-full" :class="detailData.customer.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60' : 'bg-slate-200/80 text-slate-600'">
                {{ detailData.customer.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
              <span class="flex items-center gap-1.5 font-mono tabular-nums"><Phone class="w-3.5 h-3.5 text-slate-400" /><span>{{ detailData.customer.phone || '-' }}</span></span>
              <span v-if="detailData.customer.address" class="flex items-center gap-1.5 text-slate-500 font-normal">
                <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" /><span class="truncate max-w-[240px]">{{ detailData.customer.address }}</span>
              </span>
            </div>
          </div>

          <!-- Quick WhatsApp Action -->
          <div class="flex items-center gap-2.5 shrink-0">
            <a v-if="detailData.customer.phone && detailData.customer.phone !== '0'" :href="getWaLink(detailData.customer.phone)" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white text-xs font-semibold shadow-xs shadow-emerald-200 transition-all cursor-pointer">
              <WhatsAppIcon className="w-4 h-4 fill-white" /><span>WhatsApp</span>
            </a>
          </div>
        </div>

        <!-- Header Riwayat Transaksi -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div class="flex items-center gap-2 text-xs font-semibold text-slate-800">
            <Layers class="w-4 h-4 text-indigo-600" />
            <span>Riwayat Transaksi</span>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600 font-medium tabular-nums">
              {{ detailData.transactions?.length || 0 }}
            </span>
          </div>
          <span class="text-[11px] text-slate-400 font-normal hidden sm:inline">15 aktivitas terbaru</span>
        </div>

        <!-- Riwayat Transaksi -->
        <div class="space-y-2">
          <div class="overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-xs text-left">
              <thead class="bg-slate-50/80 text-[10px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                <tr>
                  <th class="py-2.5 px-3">Invoice</th>
                  <th class="py-2.5 px-3">Tanggal</th>
                  <th class="py-2.5 px-3">Status</th>
                  <th class="py-2.5 px-3">Pembayaran</th>
                  <th class="py-2.5 px-3 text-right">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-medium">
                <tr v-for="tx in detailData.transactions" :key="tx.id" class="hover:bg-slate-50/60 transition-colors">
                  <td class="py-2.5 px-3">
                    <span class="font-mono text-[11px] font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md tabular-nums">{{ tx.invoice_code }}</span>
                  </td>
                  <td class="py-2.5 px-3 text-slate-500 text-[11px] font-normal tabular-nums">{{ tx.entry_date?.slice(0, 10) }}</td>
                  <td class="py-2.5 px-3">
                    <span class="px-2 py-0.5 rounded-md font-medium text-[10px] border capitalize" :class="getStatusBadge(tx.status)">{{ tx.status }}</span>
                  </td>
                  <td class="py-2.5 px-3">
                    <span v-if="String(tx.payment_status).toLowerCase() === 'lunas'" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Lunas</span>
                    </span>
                    <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200/60">
                      <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span><span>Belum Lunas</span>
                    </span>
                  </td>
                  <td class="py-2.5 px-3 text-right font-semibold text-slate-800 tabular-nums">{{ formatCurrency(tx.grand_total) }}</td>
                </tr>
                <tr v-if="!detailData.transactions?.length">
                  <td colspan="5" class="py-10 text-center text-slate-400 text-xs font-normal">Belum ada riwayat transaksi untuk pelanggan ini</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
