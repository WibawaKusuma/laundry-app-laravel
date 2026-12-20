<script setup>
import { useForm } from '@inertiajs/vue3';
import { AppDatePicker, AppSelect } from '@/Components/UI';
import { X, Receipt, Tag, Calendar, DollarSign, FileText } from '@lucide/vue';

const props = defineProps({
  show: Boolean,
  categories: {
    type: Array,
    default: () => [],
  },
  paymentMethods: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['close']);

const getDefaultPaymentMethodId = () => {
  const cashMethod = props.paymentMethods.find(
    (pm) => pm.is_cash || /cash|tunai/i.test(String(pm.name || ''))
  );
  return cashMethod?.id ?? props.paymentMethods[0]?.id ?? 1;
};

const form = useForm({
  expense_date: new Date().toISOString().slice(0, 10),
  expense_category_id: props.categories[0]?.id ? String(props.categories[0].id) : '',
  payment_method_id: getDefaultPaymentMethodId(),
  description: '',
  amount: '',
  notes: '',
});

const quickPresets = [20000, 50000, 100000, 200000, 500000];

const setAmount = (val) => {
  form.amount = val;
};

const addAmount = (val) => {
  form.amount = (Number(form.amount) || 0) + val;
};

const closeModal = () => {
  form.reset();
  form.clearErrors();
  form.expense_date = new Date().toISOString().slice(0, 10);
  form.payment_method_id = getDefaultPaymentMethodId();
  emit('close');
};

const submit = () => {
  form.post('/expenses', {
    preserveScroll: true,
    onSuccess: () => closeModal(),
  });
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
      <!-- Header -->
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <Receipt class="w-5 h-5" />
          </div>
          <div>
            <h3 class="font-bold text-slate-800 text-base">Catat Pengeluaran Baru</h3>
            <p class="text-[11px] text-slate-400">Biaya harian dan operasional cabang</p>
          </div>
        </div>
        <button 
          type="button" 
          @click="closeModal" 
          class="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition-colors"
        >
          <X class="w-5 h-5" />
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="p-6 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <!-- Tanggal -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
              <Calendar class="w-3.5 h-3.5 text-slate-400" />
              <span>Tanggal</span>
            </label>
            <AppDatePicker
              v-model="form.expense_date"
              placeholder="Pilih tanggal"
              trigger-class="w-full min-h-[44px] rounded-xl bg-white px-3.5"
            />
            <div v-if="form.errors.expense_date" class="text-rose-500 text-[11px] mt-1">{{ form.errors.expense_date }}</div>
          </div>

          <!-- Kategori -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
              <Tag class="w-3.5 h-3.5 text-slate-400" />
              <span>Kategori</span>
            </label>
            <AppSelect
              v-model="form.expense_category_id"
              :options="categories.map(c => ({ value: String(c.id), label: c.name }))"
              placeholder="Pilih kategori"
              trigger-class="w-full"
            />
            <div v-if="form.errors.expense_category_id || form.errors.category" class="text-rose-500 text-[11px] mt-1">{{ form.errors.expense_category_id || form.errors.category }}</div>
          </div>
        </div>

        <!-- Deskripsi -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
            <FileText class="w-3.5 h-3.5 text-slate-400" />
            <span>Deskripsi / Keperluan</span>
          </label>
          <input 
            v-model="form.description" 
            type="text" 
            required 
            placeholder="Contoh: Beli sabun cair 5L, isi token listrik PLN, beli plastik..."
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
          />
          <div v-if="form.errors.description" class="text-rose-500 text-[11px] mt-1">{{ form.errors.description }}</div>
        </div>

        <!-- Nominal Biaya -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
            <DollarSign class="w-3.5 h-3.5 text-slate-400" />
            <span>Nominal Biaya (Rp)</span>
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
            <input 
              v-model="form.amount" 
              type="number" 
              min="1" 
              required 
              placeholder="0" 
              class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-200 text-base font-semibold tabular-nums text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[48px]"
            />
          </div>
          <div v-if="form.errors.amount" class="text-rose-500 text-[11px] mt-1">{{ form.errors.amount }}</div>

          <!-- Quick Presets -->
          <div class="flex items-center gap-1.5 flex-wrap mt-2">
            <span class="text-[11px] text-slate-400 mr-1">Pilihan Cepat:</span>
            <button 
              v-for="amt in quickPresets" 
              :key="amt" 
              type="button" 
              @click="setAmount(amt)"
              class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 text-xs font-medium tabular-nums transition-colors cursor-pointer"
            >
              {{ amt >= 1000 ? (amt / 1000) + 'k' : amt }}
            </button>
          </div>
        </div>

        <!-- Sumber Dana (Kas Laci vs Transfer) -->
        <div v-if="paymentMethods.length > 0">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Sumber Dana
          </label>
          <AppSelect
            v-model="form.payment_method_id"
            :options="paymentMethods"
            option-value="id"
            option-label="name"
            placeholder="Pilih sumber dana"
            trigger-class="w-full"
          />
        </div>

        <!-- Catatan Tambahan (Opsional) -->
        <div>
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
            Catatan Tambahan (Opsional)
          </label>
          <textarea 
            v-model="form.notes" 
            rows="2" 
            placeholder="Nomor struk/nota, nama toko/supplier, atau keterangan tambahan..."
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
          />
        </div>

        <!-- Buttons -->
        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
          <button 
            type="button" 
            @click="closeModal" 
            class="px-5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 text-xs font-bold min-h-[44px] transition-colors cursor-pointer"
          >
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="form.processing" 
            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold min-h-[44px] shadow-xs shadow-indigo-200 transition-all active:scale-95 disabled:opacity-50 cursor-pointer flex items-center gap-2"
          >
            <span v-if="form.processing">Menyimpan...</span>
            <span v-else>Simpan Pengeluaran</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
