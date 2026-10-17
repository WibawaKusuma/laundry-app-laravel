<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { 
  Wallet, 
  Plus, 
  Calendar, 
  Tag, 
  Trash2, 
  X, 
  TrendingDown, 
  Receipt 
} from '@lucide/vue';

const props = defineProps({
  expenses: Object,
  categories: Array,
  summary: Object,
  filters: Object,
});

const showModal = ref(false);
const activeMonth = ref(props.filters.month || '');
const activeCategory = ref(props.filters.category || '');

const form = useForm({
  expense_date: new Date().toISOString().slice(0, 10),
  category: props.categories[0] || 'Operasional',
  description: '',
  amount: '',
  notes: '',
});

const applyFilters = () => {
  router.get('/expenses', {
    month: activeMonth.value || undefined,
    category: activeCategory.value || undefined,
  }, { preserveState: true, replace: true });
};

const submitForm = () => {
  form.post('/expenses', {
    onSuccess: () => {
      showModal.value = false;
      form.reset();
      form.expense_date = new Date().toISOString().slice(0, 10);
    },
  });
};

const handleDelete = (id) => {
  if (confirm('Yakin ingin menghapus catatan pengeluaran ini?')) {
    router.delete(`/expenses/${id}`);
  }
};
</script>

<template>
  <TenantLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pengeluaran Operasional</h1>
          <p class="text-sm text-slate-500 mt-1">Pencatatan biaya harian cabang (deterjen, plastik, utilitas & operasional)</p>
        </div>
        <button 
          @click="showModal = true"
          class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-md shadow-indigo-200 transition-all active:scale-95 min-h-[48px] cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>+ Catat Pengeluaran</span>
        </button>
      </div>

      <!-- Stat Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-2xs flex items-center justify-between">
          <div>
            <span class="text-xs font-extrabold uppercase text-slate-400">Total Pengeluaran Bulan Ini</span>
            <div class="text-2xl font-black text-slate-900 mt-1">
              Rp {{ Number(summary.total_month || 0).toLocaleString('id-ID') }}
            </div>
            <span class="text-xs text-slate-500 mt-0.5 block">Periode {{ summary.current_month }}</span>
          </div>
          <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center">
            <TrendingDown class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-2xs flex items-center justify-between">
          <div>
            <span class="text-xs font-extrabold uppercase text-slate-400">Pengeluaran Hari Ini</span>
            <div class="text-2xl font-black text-slate-900 mt-1">
              Rp {{ Number(summary.total_today || 0).toLocaleString('id-ID') }}
            </div>
            <span class="text-xs text-slate-500 mt-0.5 block">Update hari ini</span>
          </div>
          <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
            <Receipt class="w-6 h-6" />
          </div>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs flex flex-wrap gap-3 items-center justify-between">
        <div class="flex items-center gap-2">
          <input 
            v-model="activeMonth" 
            type="month" 
            @change="applyFilters"
            class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-white min-h-[40px]"
          />
          <select 
            v-model="activeCategory" 
            @change="applyFilters"
            class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-white min-h-[40px]"
          >
            <option value="">Semua Kategori</option>
            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
          </select>
        </div>
      </div>

      <!-- Expense Table -->
      <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
              <tr>
                <th class="p-4">Tanggal</th>
                <th class="p-4">Kategori</th>
                <th class="p-4">Deskripsi</th>
                <th class="p-4">Dicatat Oleh</th>
                <th class="p-4">Nominal</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="exp in expenses.data" :key="exp.id" class="hover:bg-slate-50/70 transition-colors">
                <td class="p-4 font-bold text-slate-800">{{ exp.expense_date }}</td>
                <td class="p-4">
                  <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ exp.category }}
                  </span>
                </td>
                <td class="p-4 font-medium text-slate-900">
                  <div>{{ exp.description }}</div>
                  <div v-if="exp.notes" class="text-[11px] text-slate-400 italic mt-0.5">{{ exp.notes }}</div>
                </td>
                <td class="p-4 text-slate-600">{{ exp.user?.name || '-' }}</td>
                <td class="p-4 font-extrabold text-slate-900 text-sm">
                  Rp {{ Number(exp.amount).toLocaleString('id-ID') }}
                </td>
                <td class="p-4 text-right">
                  <button 
                    @click="handleDelete(exp.id)" 
                    class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all cursor-pointer"
                    title="Hapus Pengeluaran"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </td>
              </tr>
              <tr v-if="expenses.data.length === 0">
                <td colspan="6" class="p-8 text-center text-slate-400 italic">
                  Belum ada pengeluaran dicatat pada periode ini
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Catat Pengeluaran -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
          <h3 class="font-extrabold text-slate-900 text-base">Catat Pengeluaran Baru</h3>
          <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitForm" class="p-5 space-y-3.5">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Tanggal</label>
              <input v-model="form.expense_date" type="date" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kategori</label>
              <select v-model="form.category" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 bg-white min-h-[44px]">
                <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Deskripsi / Keperluan</label>
            <input v-model="form.description" type="text" required placeholder="Contoh: Beli sabun cair 5 liter" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nominal Biaya (Rp)</label>
            <input v-model="form.amount" type="number" min="1" required placeholder="Contoh: 75000" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-extrabold text-slate-900 focus:ring-2 focus:ring-indigo-500 min-h-[44px]" />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Catatan Tambahan (Opsional)</label>
            <textarea v-model="form.notes" rows="2" placeholder="Nama toko, nomor nota bon, dll..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500" />
          </div>

          <div class="pt-2 flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold min-h-[44px]">Batal</button>
            <button type="submit" :disabled="form.processing" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold min-h-[44px] shadow-sm shadow-indigo-200 cursor-pointer">
              {{ form.processing ? 'Menyimpan...' : 'Simpan Pengeluaran' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </TenantLayout>
</template>