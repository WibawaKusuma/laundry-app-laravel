<script setup>
import OrderStatusBadge from './OrderStatusBadge.vue';
import { MapPin, Flower2 } from '@lucide/vue';

defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
});

defineEmits(['openDetail']);
</script>

<template>
  <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[11px]">
          <tr>
            <th class="p-3.5">Nota</th>
            <th class="p-3.5">Pelanggan</th>
            <th class="p-3.5">Layanan</th>
            <th class="p-3.5">Rak & Parfum</th>
            <th class="p-3.5">Deadline</th>
            <th class="p-3.5">Status</th>
            <th class="p-3.5">Tagihan</th>
            <th class="p-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr 
            v-for="order in orders" 
            :key="order.id" 
            @click="$emit('openDetail', order)"
            class="hover:bg-slate-50/80 cursor-pointer transition-colors"
          >
            <td class="p-3.5 font-mono font-semibold text-slate-700 tracking-tight whitespace-nowrap">{{ order.invoice_code }}</td>
            <td class="p-3.5">
              <div class="font-semibold text-slate-800">{{ order.customer_name || 'Umum' }}</div>
              <div class="text-[11px] text-slate-400">{{ order.customer_phone || '-' }}</div>
            </td>
            <td class="p-3.5 max-w-xs truncate text-slate-600">
              <div class="truncate font-normal">
                <span v-for="(it, i) in order.items || []" :key="i">
                  {{ it.qty }} {{ it.unit_name }} {{ it.package_name }}{{ i < order.items.length - 1 ? ', ' : '' }}
                </span>
              </div>
              <div v-if="order.total_pieces > 0" class="text-[10px] text-indigo-600 font-medium mt-0.5">
                Total: {{ order.total_pieces }} Pcs
              </div>
            </td>
            <td class="p-3.5">
              <div v-if="order.rack_location" class="font-medium text-amber-800 text-[11px] flex items-center gap-1">
                <MapPin class="w-3 h-3 text-amber-600" />
                <span>{{ order.rack_location }}</span>
              </div>
              <div v-else class="text-slate-400 text-[11px]">-</div>
              <div v-if="order.perfume_name" class="text-[10px] text-purple-700 mt-0.5 font-normal flex items-center gap-1">
                <Flower2 class="w-3 h-3 text-purple-600" />
                <span>{{ order.perfume_name }}</span>
              </div>
            </td>
            <td class="p-3.5 text-slate-600 font-normal">{{ new Date(order.deadline).toLocaleDateString('id-ID') }}</td>
            <td class="p-3.5"><OrderStatusBadge :status="order.status" size="sm" /></td>
            <td class="p-3.5 font-semibold text-slate-900">
              Rp {{ Number(order.grand_total).toLocaleString('id-ID') }}
              <span 
                v-if="order.payment_status === 'lunas'" 
                class="block text-[10px] font-medium text-emerald-600"
              >
                LUNAS
              </span>
              <span 
                v-else-if="Number(order.remaining_balance) < Number(order.grand_total) && Number(order.remaining_balance) > 0" 
                class="block text-[10px] text-amber-700 font-medium"
              >
                DP (Sisa Rp {{ Number(order.remaining_balance).toLocaleString('id-ID') }})
              </span>
              <span 
                v-else 
                class="block text-[10px] text-rose-600 font-medium"
              >
                BELUM LUNAS
              </span>
            </td>
            <td class="p-3.5 text-right">
              <button class="px-3 py-1.5 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 font-medium text-xs transition-colors min-h-[36px] cursor-pointer">
                Detail
              </button>
            </td>
          </tr>
          <tr v-if="orders.length === 0">
            <td colspan="8" class="p-8 text-center text-slate-400 italic">
              Tidak ada data order sesuai filter
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>