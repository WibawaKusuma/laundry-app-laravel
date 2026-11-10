<script setup>
import { ref, computed, watch } from 'vue';
import { X, Search, UserPlus, UserCheck, UserX, Phone, Check, Loader2 } from '@lucide/vue';
import { useToast } from '@/composables/useToast';
import { formatPhone } from '@/utils/formatters';

const toast = useToast();

const props = defineProps({
  show: Boolean,
  customers: { type: Array, default: () => [] },
  selectedCustomerId: { type: [Number, String, null], default: null },
});

const emit = defineEmits(['close', 'select']);

const searchQuery = ref('');
const isCreatingNew = ref(false);
const isSearching = ref(false);
const serverResults = ref(null);
let searchDebounce = null;

const newCustomer = ref({ name: '', phone: '', address: '', customer_type: 'umum' });

const displayCustomers = computed(() => {
  if (serverResults.value !== null) return serverResults.value;
  const q = searchQuery.value.toLowerCase().trim();
  if (!q) return props.customers;
  return props.customers.filter(c => (c.name || '').toLowerCase().includes(q) || (c.phone || '').toLowerCase().includes(q));
});

watch(searchQuery, (newVal) => {
  clearTimeout(searchDebounce);
  const q = newVal.trim();
  if (!q) {
    serverResults.value = null;
    isSearching.value = false;
    return;
  }

  searchDebounce = setTimeout(async () => {
    isSearching.value = true;
    try {
      const res = await fetch(`/pos/customers/search?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
      if (res.ok) serverResults.value = await res.json();
    } catch (e) {
      console.error('Failed to search customers:', e);
    } finally {
      isSearching.value = false;
    }
  }, 250);
});

const handleSelect = (cust) => {
  emit('select', cust);
  emit('close');
  isCreatingNew.value = false;
  searchQuery.value = '';
  serverResults.value = null;
};

const handleSelectGuest = () => {
  handleSelect({ id: null, name: 'Pelanggan Umum', phone: '', customer_type: 'umum', member_points: 0 });
};

const openCreateWithSearch = () => {
  isCreatingNew.value = true;
  newCustomer.value.name = searchQuery.value.trim();
};

const handleCreateAndSelect = () => {
  if (!newCustomer.value.name.trim()) {
    toast.warning('Nama pelanggan wajib diisi!');
    return;
  }
  handleSelect({
    id: null,
    name: newCustomer.value.name.trim(),
    phone: newCustomer.value.phone.trim(),
    address: newCustomer.value.address.trim(),
    customer_type: newCustomer.value.customer_type,
    member_points: 0,
  });
  newCustomer.value = { name: '', phone: '', address: '', customer_type: 'umum' };
};
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden flex flex-col max-h-[90vh] border border-slate-100">
      <!-- Header -->
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
        <div>
          <h3 class="font-semibold text-slate-800 text-base sm:text-lg">Pilih Pelanggan</h3>
          <p class="text-xs text-slate-500 font-medium">Cari member atau daftarkan pelanggan baru</p>
        </div>
        <button 
          @click="$emit('close')" 
          class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
        >
          <X class="w-5 h-5 sm:w-6 sm:h-6" />
        </button>
      </div>

      <!-- Quick Action: Guest vs Add Mode -->
      <div class="p-4 border-b border-slate-100 bg-white flex items-center gap-2">
        <button
          @click="handleSelectGuest"
          class="flex-1 py-2.5 px-3 rounded-xl border border-slate-200 hover:border-indigo-400 text-xs font-medium text-slate-700 hover:bg-slate-50 flex items-center justify-center gap-1.5 transition-colors min-h-[44px] cursor-pointer"
        >
          <UserCheck class="w-4 h-4 text-indigo-600" />
          <span>Pelanggan Umum (Guest)</span>
        </button>
        <button
          @click="isCreatingNew = !isCreatingNew"
          class="py-2.5 px-3 rounded-xl border text-xs font-medium flex items-center justify-center gap-1.5 transition-colors min-h-[44px] cursor-pointer"
          :class="isCreatingNew ? 'bg-indigo-600 text-white border-indigo-600' : 'border-indigo-200 text-indigo-600 bg-indigo-50 hover:bg-indigo-100'"
        >
          <UserPlus class="w-4 h-4" />
          <span>{{ isCreatingNew ? 'Batal Tambah' : 'Tambah Baru' }}</span>
        </button>
      </div>

      <!-- Quick Add New Customer Form -->
      <div v-if="isCreatingNew" class="p-4 bg-indigo-50/50 border-b border-indigo-100 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <input 
            v-model="newCustomer.name"
            type="text" 
            placeholder="Nama Lengkap *"
            class="px-3 py-2 bg-white rounded-xl border border-slate-200 text-xs font-medium focus:border-indigo-500"
          />
          <input 
            v-model="newCustomer.phone"
            type="tel" 
            placeholder="No. WhatsApp (08xxx)"
            class="px-3 py-2 bg-white rounded-xl border border-slate-200 text-xs font-medium focus:border-indigo-500"
          />
        </div>
        <div class="grid grid-cols-3 gap-2 items-center">
          <select 
            v-model="newCustomer.customer_type"
            class="col-span-1 px-3 py-2 bg-white rounded-xl border border-slate-200 text-xs font-medium"
          >
            <option value="umum">Umum</option>
            <option value="mitra">Mitra B2B</option>
          </select>
          <button 
            @click="handleCreateAndSelect"
            class="col-span-2 py-2 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs shadow-xs shadow-indigo-200 flex items-center justify-center gap-1 min-h-[38px] cursor-pointer"
          >
            <Check class="w-4 h-4" />
            <span>Simpan & Pilih</span>
          </button>
        </div>
      </div>

      <!-- Search Input -->
      <div class="p-4 border-b border-slate-100">
        <div class="relative">
          <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama atau no. telepon member..." 
            class="w-full pl-10 pr-10 py-2.5 bg-slate-50 rounded-xl border border-slate-200 text-xs sm:text-sm font-medium focus:outline-hidden focus:border-indigo-500"
          />
          <Loader2 v-if="isSearching" class="w-4 h-4 animate-spin text-indigo-600 absolute right-3.5 top-1/2 -translate-y-1/2" />
        </div>
      </div>

      <!-- Customer List (Anchored Height: Zero Layout Shift) -->
      <div class="p-4 space-y-2 overflow-y-auto h-[360px]">
        <!-- Actionable Empty State -->
        <div v-if="displayCustomers.length === 0" class="h-full flex flex-col items-center justify-center text-center p-6 space-y-3">
          <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
            <UserX class="w-6 h-6" />
          </div>
          <div>
            <p class="text-sm font-semibold text-slate-700">Pelanggan tidak ditemukan</p>
            <p class="text-xs text-slate-400 mt-0.5 max-w-[240px]">Tidak ada member yang cocok dengan "{{ searchQuery }}"</p>
          </div>
          <button
            v-if="searchQuery"
            type="button"
            @click="openCreateWithSearch"
            class="px-4 py-2 rounded-xl bg-indigo-50 border border-indigo-200/80 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer"
          >
            <UserPlus class="w-3.5 h-3.5" />
            <span>Daftarkan "{{ searchQuery }}"</span>
          </button>
        </div>

        <!-- Customer Rows -->
        <div
          v-for="c in displayCustomers"
          :key="c.id"
          @click="handleSelect(c)"
          class="p-3.5 rounded-2xl border border-slate-200/80 hover:border-indigo-400 hover:bg-indigo-50/30 transition-all cursor-pointer flex items-center justify-between min-h-[58px]"
          :class="selectedCustomerId === c.id ? 'bg-indigo-50 border-indigo-400' : 'bg-white'"
        >
          <div class="min-w-0 pr-3">
            <div class="flex items-center gap-2">
              <span class="font-semibold text-slate-800 text-sm truncate">{{ c.name }}</span>
              <span 
                class="text-[10px] font-medium uppercase tracking-wider px-2 py-0.5 rounded-full shrink-0"
                :class="(c.customer_type || c.type) === 'mitra' ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100'"
              >
                {{ c.customer_type || c.type || 'umum' }}
              </span>
            </div>
            <div class="text-xs text-slate-500 font-mono tabular-nums flex items-center gap-1.5 mt-0.5">
              <Phone class="w-3 h-3 text-slate-400 shrink-0" />
              <span>{{ formatPhone(c.phone) }}</span>
            </div>
          </div>

          <div class="text-right shrink-0">
            <span class="text-xs font-bold text-indigo-600 block tabular-nums">{{ c.member_points || 0 }} Poin</span>
            <span class="text-[10px] text-slate-400 font-normal">Saldo Member</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>