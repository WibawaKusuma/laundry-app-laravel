<script setup>
import { Link } from '@inertiajs/vue3';
import { AppBadge, AppDataTable } from '@/Components/UI';
import { Trash2, Calendar } from '@lucide/vue';

defineProps({
  expenses: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['delete']);

const columns = [
  { key: 'date', label: 'Tanggal' },
  { key: 'category', label: 'Kategori' },
  { key: 'description', label: 'Deskripsi / Keperluan' },
  { key: 'user', label: 'Dicatat Oleh' },
  { key: 'amount', label: 'Nominal Biaya', align: 'right' },
  { key: 'actions', label: 'Aksi', align: 'right' },
];

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const parts = String(dateStr).slice(0, 10).split('-');
  if (parts.length === 3) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return `${parts[2]} ${months[parseInt(parts[1], 10) - 1]} ${parts[0]}`;
  }
  return dateStr;
};

const getCategoryVariant = (cat) => {
  const c = String(cat).toLowerCase();
  if (c.includes('deterjen') || c.includes('pewangi') || c.includes('kimia')) return 'indigo';
  if (c.includes('listrik') || c.includes('air') || c.includes('utilitas') || c.includes('wifi') || c.includes('gas')) return 'sky';
  if (c.includes('gaji') || c.includes('bonus')) return 'emerald';
  if (c.includes('rawat') || c.includes('mesin') || c.includes('maintenance')) return 'amber';
  return 'slate';
};
</script>

<template>
  <AppDataTable
    :columns="columns"
    :rows="expenses.data || []"
    empty-title="Belum ada pengeluaran dicatat"
    empty-description="Catatan biaya operasional untuk filter ini masih kosong."
  >
    <template #cell-date="{ row: exp }">
      <div class="flex items-center gap-1.5 font-semibold text-slate-800 whitespace-nowrap tabular-nums">
        <Calendar class="w-3.5 h-3.5 text-slate-400" />
        <span>{{ formatDate(exp.expense_date) }}</span>
      </div>
    </template>

    <template #cell-category="{ row: exp }">
      <AppBadge :variant="getCategoryVariant(exp.category)" size="sm">
        {{ exp.category }}
      </AppBadge>
    </template>

    <template #cell-description="{ row: exp }">
      <div class="max-w-xs">
        <div class="font-semibold text-slate-800 text-xs sm:text-sm">{{ exp.description }}</div>
        <div v-if="exp.notes" class="text-[11px] text-slate-400 italic mt-0.5">{{ exp.notes }}</div>
      </div>
    </template>

    <template #cell-user="{ row: exp }">
      <div class="flex items-center gap-1.5 whitespace-nowrap">
        <div class="w-6 h-6 rounded-md bg-slate-100 text-slate-600 font-semibold text-[10px] flex items-center justify-center">
          {{ exp.user?.name ? exp.user.name.charAt(0) : 'U' }}
        </div>
        <span class="text-xs font-medium text-slate-700">{{ exp.user?.name || '-' }}</span>
      </div>
    </template>

    <template #cell-amount="{ row: exp }">
      <span class="font-semibold text-rose-600 text-xs sm:text-sm whitespace-nowrap tabular-nums">
        Rp {{ Number(exp.amount).toLocaleString('id-ID') }}
      </span>
    </template>

    <template #cell-actions="{ row: exp }">
      <button
        type="button"
        @click="emit('delete', exp)"
        class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition-all cursor-pointer inline-flex items-center justify-center"
        title="Hapus Catatan"
      >
        <Trash2 class="w-4 h-4" />
      </button>
    </template>

    <template v-if="expenses.links && expenses.links.length > 3" #footer>
      <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
        <div class="text-[11px] text-slate-500 font-normal">
          Menampilkan {{ expenses.from || 0 }} - {{ expenses.to || 0 }} dari {{ expenses.total }} entri
        </div>
        <div class="flex items-center gap-1 flex-wrap">
          <Link
            v-for="(link, i) in expenses.links"
            :key="i"
            :href="link.url || '#'"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all min-h-[32px] flex items-center justify-center"
            :class="[
              link.active ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-white',
              !link.url ? 'opacity-40 pointer-events-none' : ''
            ]"
            v-html="link.label"
            preserve-scroll
          />
        </div>
      </div>
    </template>
  </AppDataTable>
</template>
