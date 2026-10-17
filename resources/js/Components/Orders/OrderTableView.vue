<script setup>
import OrderStatusBadge from './OrderStatusBadge.vue';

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
        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
          <tr>
            <th class="p-3.5">Nota</th>
            <th class="p-3.5">Pelanggan</th>
            <th class="p-3.5">Layanan</th>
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
            <td class="p-3.5 font-mono font-bold text-slate-900">{{ order.invoice_code }}</td>
            <td class="p-3.5">
              <div class="font-bold text-slate-900">{{ order.customer_name || 'Umum' }}</div>
              <div class="text-[11px] text-slate-400">{{ order.customer_phone || '-' }}</div>
            </td>
            <td class="p-3.5 max-w-xs truncate text-slate-600">
              <span v-for="(it, i) in order.items || []" :key="i">
                {{ it.qty }} {{ it.unit_name }} {{ it.package_name }}{{ i < order.items.length - 1 ? ', ' : '' }}
              </span>
            </td>
            <td class="p-3.5 text-slate-600">{{ new Date(order.deadline).toLocaleDateString('id-ID') }}</td>
            <td class="p-3.5"><OrderStatusBadge :status="order.status" size="sm" /></td>
            <td class="p-3.5 font-bold text-slate-900">
              Rp {{ Number(order.grand_total).toLocaleString('id-ID') }}
              <span :class="order.payment_status === 'lunas' ? 'text-emerald-600' : 'text-rose-600'" class="block text-[10px]">
                {{ order.payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS' }}
              </span>
            </td>
            <td class="p-3.5 text-right">
              <button class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-600 font-bold hover:bg-indigo-100 min-h-[36px]">
                Detail
              </button>
            </td>
          </tr>
          <tr v-if="orders.length === 0">
            <td colspan="7" class="p-8 text-center text-slate-400 italic">
              Tidak ada data order sesuai filter
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>