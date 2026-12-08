<script setup>
import { X, Sparkles, Check, ArrowRight, ShieldCheck, HelpCircle } from '@lucide/vue';

defineProps({
  show: Boolean,
  currentPlan: {
    type: String,
    default: 'starter',
  },
  currentUsage: {
    type: Number,
    default: 1,
  },
  maxBranches: {
    type: Number,
    default: 1,
  },
});

defineEmits(['close']);

const plans = [
  {
    name: 'Starter',
    key: 'starter',
    price: 'Rp 99.000',
    period: '/bulan',
    limit: 'Maks. 1 Cabang',
    features: ['1 Outlet Operasional', 'POS Kasir & Cetak Struk', 'Manajemen Pelanggan', 'Laporan Omzet Cabang'],
    current: true,
  },
  {
    name: 'Bisnis',
    key: 'bisnis',
    price: 'Rp 249.000',
    period: '/bulan',
    limit: 'Hingga 5 Cabang',
    popular: true,
    features: ['Hingga 5 Outlet Cabang', 'Konsolidasi Laporan Keuangan', 'Manajemen Karyawan per Cabang', 'Hak Akses Modular Karyawan', 'Prioritas Dukungan Teknis'],
  },
  {
    name: 'Enterprise',
    key: 'enterprise',
    price: 'Rp 499.000',
    period: '/bulan',
    limit: 'Cabang Tanpa Batas',
    features: ['Unlimited Outlet Cabang', 'Custom Domain Laundry Anda', 'WhatsApp Notifikasi Otomatis', 'Dedicated Account Manager'],
  },
];
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
      <!-- Header -->
      <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Sparkles class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Tingkatkan Paket Langganan</h3>
            <p class="text-xs text-slate-500">Buka kuota cabang lebih banyak untuk ekspansi bisnis laundry Anda</p>
          </div>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-200/50 cursor-pointer"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Plan Cards Grid -->
      <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
          <div 
            v-for="p in plans" 
            :key="p.key"
            class="rounded-2xl p-4 border transition-all flex flex-col justify-between relative"
            :class="[
              p.key === currentPlan 
                ? 'bg-slate-50 border-slate-300' 
                : (p.popular ? 'bg-indigo-50/50 border-indigo-200 shadow-sm' : 'bg-white border-slate-200')
            ]"
          >
            <span 
              v-if="p.popular" 
              class="absolute -top-2.5 right-3 px-2 py-0.5 rounded-full bg-indigo-600 text-white font-semibold text-[9px] uppercase tracking-wider"
            >
              Rekomendasi
            </span>

            <div>
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ p.name }}</span>
                <span 
                  v-if="p.key === currentPlan" 
                  class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 uppercase"
                >
                  Aktif
                </span>
              </div>

              <div class="mt-2">
                <span class="text-lg font-semibold text-slate-900 tabular-nums">{{ p.price }}</span>
                <span class="text-[11px] text-slate-400">{{ p.period }}</span>
              </div>
              <div class="text-xs font-bold text-indigo-600 mt-0.5">{{ p.limit }}</div>

              <div class="mt-3 pt-3 border-t border-slate-200/60 space-y-1.5">
                <div v-for="f in p.features" :key="f" class="flex items-start gap-1.5 text-[11px] text-slate-600">
                  <Check class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5" />
                  <span>{{ f }}</span>
                </div>
              </div>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-200/60">
              <button 
                v-if="p.key === currentPlan" 
                disabled 
                class="w-full py-2 rounded-xl bg-slate-200 text-slate-500 text-xs font-bold text-center cursor-not-allowed"
              >
                Paket Anda Saat Ini
              </button>
              <a 
                v-else
                href="https://wa.me/6281234567890?text=Halo%20Admin%20Smart%20Laundry,%20saya%20ingin%20upgrade%20paket%20ke%20" 
                target="_blank"
                class="w-full py-2 rounded-xl text-center text-xs font-semibold transition-all block cursor-pointer"
                :class="p.popular ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'"
              >
                Pilih {{ p.name }}
              </a>
            </div>
          </div>
        </div>

        <!-- Help Banner -->
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs">
          <div class="flex items-center gap-2.5">
            <HelpCircle class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="text-slate-600">Butuh konsultasi kustomisasi paket multi-cabang untuk waralaba Anda?</span>
          </div>
          <a 
            href="https://wa.me/6281234567890?text=Konsultasi%20Paket%20SaaS%20Laundry" 
            target="_blank" 
            class="text-indigo-600 font-bold hover:underline shrink-0"
          >
            Hubungi Tim Sales
          </a>
        </div>
      </div>
    </div>
  </div>
</template>
