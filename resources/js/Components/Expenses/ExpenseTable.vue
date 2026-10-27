<script setup>
import { Link } from '@inertiajs/vue3';
import { Receipt, Trash2, Calendar, User } from '@lucide/vue';

defineProps({
  expenses: {
    type: Object,
    required: true,
  },
});

defineEmits(['delete']);

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const parts = String(dateStr).slice(0, 10).split('-');
  if (parts.length === 3) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return `${parts[2]} ${months[parseInt(parts[1], 10) - 1]} ${parts[0]}`;
  }
  return dateStr;
};

const getCategoryClass = (cat) => {
  const c = String(cat).toLowerCase();
  if (c.includes('deterjen') || c.includes('pewangi') || c.includes('kimia')) return 'bg-indigo-50 text-indigo-700 border-indigo-200';
  if (c.includes('listrik') || c.includes('air') || c.includes('utilitas') || c.includes('wifi') || c.includes('gas')) return 'bg-sky-50 text-sky-700 border-sky-200';
  if (c.includes('gaji') || c.includes('bonus')) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
  if (c.includes('rawat') || c.includes('mesin') || c.includes('maintenance')) return 'bg-amber-50 text-amber-700 border-amber-200';
  return 'bg-slate-100 text-slate-700 border-slate-200';
};
</script>

<template>
  <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
          <tr>
            <th class="p-4">Tanggal</th>
            <th class="p-4">Kategori</th>
            <th class="p-4">Deskripsi / Keperluan</th>
            <th class="p-4">Dicatat Oleh</th>
            <th class="p-4 text-right">Nominal Biaya</th>
            <th class="p-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-medium">
          <tr v-for="exp in expenses.data" :key="exp.id" class="hover:bg-slate-50/70 transition-colors">
            <!-- Tanggal -->
            <td class="p-4 font-bold text-slate-800 whitespace-nowrap">
              <div class="flex items-center gap-1.5">
                <Calendar class="w-3.5 h-3.5 text-slate-400" />
                <span>{{ formatDate(exp.expense_date) }}</span>
              </div>
            </td>

            <!-- Kategori -->
            <td class="p-4 whitespace-nowrap">
              <span 
                class="px-2.5 py-1 rounded-full text-[10px] font-bold border inline-block"
                :class="getCategoryClass(exp.category)"
              >
                {{ exp.category }}
              </span>
            </td>

            <!-- Deskripsi & Catatan -->
            <td class="p-4 text-slate-800 max-w-xs">
              <div class="font-bold text-slate-900 text-xs">{{ exp.description }}</div>
              <div v-if="exp.notes" class="text-[10px] text-slate-400 italic mt-0.5">{{ exp.notes }}</div>
            </td>

            <!-- Dicatat Oleh -->
            <td class="p-4 text-slate-600 whitespace-nowrap">
              <div class="flex items-center gap-1.5">
                <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 font-bold text-[10px] flex items-center justify-center">
                  {{ exp.user?.name ? exp.user.name.charAt(0) : 'U' }}
                </div>
                <span class="text-xs font-medium text-slate-700">{{ exp.user?.name || '-' }}</span>
              </div>
            </td>

            <!-- Nominal -->
            <td class="p-4 font-black text-rose-600 text-xs text-right whitespace-nowrap">
              Rp {{ Number(exp.amount).toLocaleString('id-ID') }}
            </td>

            <!-- Aksi -->
            <td class="p-4 text-right whitespace-nowrap">
              <button 
                @click="$emit('delete', exp)" 
                class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer inline-flex items-center justify-center min-h-[36px] min-w-[36px]"
                title="Hapus Catatan"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </td>
          </tr>

          <!-- Empty State -->
          <tr v-if="!expenses.data || expenses.data.length === 0">
            <td colspan="6" class="p-12 text-center text-slate-400">
              <Receipt class="w-9 h-9 mx-auto text-slate-300 mb-2" />
              <p class="font-bold text-xs text-slate-700">Belum ada pengeluaran dicatat</p>
              <p class="text-[11px] text-slate-400 mt-0.5">Catatan biaya operasional untuk filter ini masih kosong.</p>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="expenses.links && expenses.links.length > 3" class="px-6 py-4 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between">
      <div class="text-[11px] text-slate-500 font-medium">
        Menampilkan {{ expenses.from || 0 }} - {{ expenses.to || 0 }} dari {{ expenses.total }} entri
      </div>
      <div class="flex items-center gap-1">
        <Link 
          v-for="(link, i) in expenses.links" 
          :key="i"
          :href="link.url || '#'"
          class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all min-h-[32px] flex items-center justify-center"
          :class="[
            link.active ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-200',
            !link.url ? 'opacity-30 pointer-events-none' : ''
          ]"
          v-html="link.label"
          preserve-scroll
        />
      </div>
    </div>
  </div>
</template>
