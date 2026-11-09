<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
  orderData: {
    type: Object,
    default: () => ({}),
  },
});

const page = usePage();

const trx = computed(() => props.orderData?.transaction || {});
const details = computed(() => props.orderData?.details || []);
const customer = computed(() => props.orderData?.customer || {});
const configs = computed(() => props.orderData?.configs || page.props.configs || {});
const activeBranch = computed(() => page.props.active_branch || {});
const cashierName = computed(() => page.props.auth?.user?.name || 'Kasir');

const formatNumber = (val) => new Intl.NumberFormat('id-ID').format(val || 0);
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

const formatDate = (val) => {
  if (!val) return '-';
  const d = new Date(val);
  return d.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const formatQty = (val) => {
  const num = Number(val);
  return Number.isInteger(num) ? num : num.toFixed(2);
};
</script>

<template>
  <Teleport to="body">
    <div v-if="orderData && trx.invoice_code" id="thermal-receipt-slip" class="hidden print:block">
      <!-- Header Toko -->
      <div class="text-center pb-2 border-b border-dashed border-black">
        <div class="font-bold text-sm tracking-wide uppercase">{{ configs.company_name || 'IS LAUNDRY' }}</div>
        <div v-if="configs.company_tagline" class="text-[10px] italic">{{ configs.company_tagline }}</div>
        <div v-if="activeBranch.address || configs.company_address" class="text-[10px] mt-0.5 leading-tight">{{ activeBranch.address || configs.company_address }}</div>
        <div v-if="activeBranch.phone || configs.company_phone" class="text-[10px]">Telp: {{ activeBranch.phone || configs.company_phone }}</div>
      </div>

      <!-- Metadata Transaksi -->
      <div class="py-1.5 border-b border-dashed border-black space-y-0.5 text-[10px]">
        <div class="flex justify-between">
          <span>No. Nota:</span>
          <span class="font-bold">{{ trx.invoice_code }}</span>
        </div>
        <div class="flex justify-between">
          <span>Tgl Masuk:</span>
          <span>{{ formatDate(trx.entry_date) }}</span>
        </div>
        <div v-if="trx.deadline" class="flex justify-between">
          <span>Est. Selesai:</span>
          <span class="font-bold">{{ formatDate(trx.deadline) }}</span>
        </div>
        <div class="flex justify-between">
          <span>Pelanggan:</span>
          <span class="font-bold">{{ customer.name || trx.customer_name || 'Pelanggan Umum' }}</span>
        </div>
        <div v-if="customer.phone || trx.customer_phone" class="flex justify-between">
          <span>No. Telp:</span>
          <span>{{ customer.phone || trx.customer_phone }}</span>
        </div>
        <div class="flex justify-between">
          <span>Kasir:</span>
          <span>{{ cashierName }}</span>
        </div>
        <div v-if="trx.perfume_name" class="flex justify-between">
          <span>Parfum:</span>
          <span>🌸 {{ trx.perfume_name }}</span>
        </div>
        <div v-if="trx.total_pieces > 0" class="flex justify-between">
          <span>Total Pcs:</span>
          <span>{{ trx.total_pieces }} Pcs</span>
        </div>
        <div v-if="trx.rack_location" class="flex justify-between">
          <span>Lokasi Rak:</span>
          <span>{{ trx.rack_location }}</span>
        </div>
      </div>

      <!-- Rincian Layanan / Items -->
      <div class="py-1.5 border-b border-dashed border-black text-[10px] space-y-1">
        <div v-for="(item, idx) in details" :key="idx" class="space-y-0.5">
          <div class="font-semibold">{{ item.package_name || item.name }}</div>
          <div class="flex justify-between text-slate-700">
            <span>{{ formatQty(item.qty) }} {{ item.unit_name || 'kg' }} x {{ formatNumber(item.price) }}</span>
            <span class="font-medium text-black">Rp {{ formatNumber(item.subtotal) }}</span>
          </div>
        </div>
      </div>

      <!-- Kalkulasi & Diskon -->
      <div class="py-1.5 border-b border-dashed border-black space-y-0.5 text-[10px]">
        <div class="flex justify-between">
          <span>Subtotal:</span>
          <span>Rp {{ formatNumber(trx.subtotal_normal || trx.grand_total) }}</span>
        </div>
        <div v-if="Number(trx.discount_total) > 0" class="flex justify-between font-bold">
          <span>{{ trx.benefit_description || 'Diskon / Promo' }}:</span>
          <span>-Rp {{ formatNumber(trx.discount_total) }}</span>
        </div>
        <div class="flex justify-between font-bold text-xs pt-1 border-t border-black">
          <span>TOTAL TAGIHAN:</span>
          <span>{{ formatCurrency(trx.grand_total) }}</span>
        </div>
      </div>

      <!-- Status Pembayaran -->
      <div class="py-1.5 border-b border-dashed border-black text-[10px] space-y-0.5">
        <div class="text-center font-bold text-xs uppercase tracking-wider py-0.5">
          {{ trx.payment_status === 'lunas' ? '*** LUNAS ***' : (trx.payment_status === 'dp' ? '*** SEBAGIAN (DP) ***' : '*** BAYAR SAAT AMBIL ***') }}
        </div>
        <template v-if="trx.payment_status === 'lunas'">
          <div class="flex justify-between">
            <span>Uang Diterima:</span>
            <span>Rp {{ formatNumber(orderData.amount_paid || trx.grand_total) }}</span>
          </div>
          <div v-if="Number(orderData.change) > 0" class="flex justify-between">
            <span>Kembalian:</span>
            <span>Rp {{ formatNumber(orderData.change) }}</span>
          </div>
        </template>
        <template v-else-if="trx.payment_status === 'dp'">
          <div class="flex justify-between">
            <span>DP Diterima:</span>
            <span>Rp {{ formatNumber(orderData.amount_paid) }}</span>
          </div>
          <div class="flex justify-between font-bold">
            <span>Sisa Tagihan:</span>
            <span>{{ formatCurrency(trx.remaining_balance) }}</span>
          </div>
        </template>
        <template v-else>
          <div class="flex justify-between font-bold">
            <span>Sisa Tagihan:</span>
            <span>{{ formatCurrency(trx.grand_total) }}</span>
          </div>
        </template>
      </div>

      <!-- Catatan & Footer Struk -->
      <div class="pt-2 text-[9px] text-center leading-normal space-y-1">
        <div class="font-bold">TERIMA KASIH ATAS KUNJUNGAN ANDA!</div>
        <div class="text-slate-600">
          Barang tidak diambil >30 hari di luar tanggung jawab kami. Klaim komplain max 1x24 jam wajib menyertakan nota asli ini.
        </div>
        <div class="text-[8px] text-slate-400 pt-0.5">Powered by Smart Laundry POS</div>
      </div>
    </div>
  </Teleport>
</template>

