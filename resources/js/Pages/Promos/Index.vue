<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { today, getLocalTimeZone } from '@internationalized/date';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import { AppAlertDialog, AppBadge, AppButton, AppDataTable, AppDatePicker, AppSelect, AppSwitch } from '@/Components/UI';
import { Percent, Plus, Pencil, Trash2, Check, X } from '@lucide/vue';

const props = defineProps({
  promos: { type: Array, default: () => [] },
  branches: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  serviceTypes: { type: Array, default: () => [] },
});

const showModal = ref(false);
const editingPromo = ref(null);
const pendingDelete = ref(null);
const isDeleting = ref(false);
const togglingId = ref(null);

const todayLocal = () => today(getLocalTimeZone()).toString();

const discountTypeOptions = [
  { value: 'percentage', label: 'Persentase (%)' },
  { value: 'fixed', label: 'Nominal Rupiah (Rp)' },
];

const form = useForm({
  name: '',
  description: '',
  discount_type: 'percentage',
  discount_value: 10,
  max_discount_amount: '',
  min_order_amount: 0,
  apply_to_all_branches: true,
  branch_ids: [],
  apply_to_all_categories: true,
  category_ids: [],
  apply_to_all_service_types: true,
  service_type_ids: [],
  start_date: todayLocal(),
  end_date: todayLocal(),
  is_active: true,
});

const openCreate = () => {
  editingPromo.value = null;
  form.reset();
  form.clearErrors();
  form.start_date = todayLocal();
  form.end_date = todayLocal();
  showModal.value = true;
};

const openEdit = (p) => {
  editingPromo.value = p;
  form.clearErrors();
  form.name = p.name;
  form.description = p.description || '';
  form.discount_type = p.discount_type;
  form.discount_value = Number(p.discount_value);
  form.max_discount_amount = p.max_discount_amount ? Number(p.max_discount_amount) : '';
  form.min_order_amount = Number(p.min_order_amount || 0);
  form.apply_to_all_branches = Boolean(p.apply_to_all_branches);
  form.branch_ids = (p.branches || []).map((b) => b.id);
  form.apply_to_all_categories = Boolean(p.apply_to_all_categories);
  form.category_ids = (p.categories || []).map((c) => c.id);
  form.apply_to_all_service_types = p.apply_to_all_service_types === undefined ? true : Boolean(p.apply_to_all_service_types);
  form.service_type_ids = (p.service_types || []).map((s) => s.id);
  form.start_date = p.start_date;
  form.end_date = p.end_date;
  form.is_active = Boolean(p.is_active);
  showModal.value = true;
};

const toggleId = (arr, id) => {
  const idx = arr.indexOf(id);
  if (idx >= 0) arr.splice(idx, 1);
  else arr.push(id);
};

const submit = () => {
  if (form.processing) return;
  if (editingPromo.value) {
    form.put(`/promos/${editingPromo.value.id}`, { onSuccess: () => { showModal.value = false; } });
  } else {
    form.post('/promos', { onSuccess: () => { showModal.value = false; } });
  }
};

const toggleActive = (id) => {
  if (togglingId.value === id) return;
  togglingId.value = id;
  router.post(`/promos/${id}/toggle-active`, {}, {
    preserveScroll: true,
    onFinish: () => { togglingId.value = null; },
  });
};

const confirmDelete = () => {
  if (!pendingDelete.value || isDeleting.value) return;
  isDeleting.value = true;
  router.delete(`/promos/${pendingDelete.value.id}`, {
    preserveScroll: true,
    onFinish: () => {
      isDeleting.value = false;
      pendingDelete.value = null;
    },
  });
};

const columns = [
  { key: 'name', label: 'Nama Promo Event' },
  { key: 'discount', label: 'Diskon' },
  { key: 'scope', label: 'Cabang & Kategori' },
  { key: 'period', label: 'Periode Aktif' },
  { key: 'status', label: 'Status', align: 'center' },
  { key: 'actions', label: 'Aksi', align: 'right' },
];

const formatDate = (str) => new Date(str).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
const formatRp = (val) => `Rp ${Number(val || 0).toLocaleString('id-ID')}`;

const runtimeBadge = (status) => {
  if (status === 'berjalan') return { variant: 'emerald', label: 'Berjalan' };
  if (status === 'terjadwal') return { variant: 'indigo', label: 'Terjadwal' };
  if (status === 'berakhir') return { variant: 'slate', label: 'Berakhir' };
  return { variant: 'rose', label: 'Nonaktif' };
};
</script>

<template>
  <TenantLayout>
    <Head title="Promo Event & Diskon" />

    <div class="w-full max-w-7xl mx-auto space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Percent class="w-5 h-5 text-indigo-600" />
            <span>Promo Event &amp; Diskon</span>
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">Kelola diskon musiman per cabang dan multi-kategori cucian (maksimal 1 promo aktif per cabang).</p>
        </div>
        <AppButton variant="primary" size="md" :icon="Plus" @click="openCreate">
          Buat Promo Event
        </AppButton>
      </div>

      <AppDataTable
        :columns="columns"
        :rows="promos"
        empty-title="Belum ada Promo Event"
        empty-description="Buat promo musiman (misal: Promo Natal) untuk cabang dan kategori tertentu."
      >
        <template #cell-name="{ row: p }">
          <div>
            <div class="font-semibold text-slate-800 text-xs sm:text-sm">{{ p.name }}</div>
            <div v-if="p.description" class="text-[11px] text-slate-400">{{ p.description }}</div>
          </div>
        </template>

        <template #cell-discount="{ row: p }">
          <div class="space-y-0.5 tabular-nums">
            <AppBadge variant="indigo" size="sm">
              {{ p.discount_type === 'percentage' ? `${Number(p.discount_value)}%` : formatRp(p.discount_value) }}
            </AppBadge>
            <div v-if="p.max_discount_amount" class="text-[10px] text-slate-400">Maks {{ formatRp(p.max_discount_amount) }}</div>
          </div>
        </template>

        <template #cell-scope="{ row: p }">
          <div class="space-y-1 text-[11px]">
            <div class="text-slate-700 font-medium">
              Cabang: <span class="text-slate-500 font-normal">{{ p.apply_to_all_branches ? 'Semua Cabang' : (p.branches || []).map(b => b.name).join(', ') || '-' }}</span>
            </div>
            <div class="text-slate-700 font-medium">
              Kategori: <span class="text-slate-500 font-normal">{{ p.apply_to_all_categories ? 'Semua Kategori' : (p.categories || []).map(c => c.name).join(', ') || '-' }}</span>
            </div>
            <div class="text-slate-700 font-medium">
              Proses: <span class="text-slate-500 font-normal">{{ p.apply_to_all_service_types !== false ? 'Semua Proses' : (p.service_types || []).map(s => s.name).join(', ') || '-' }}</span>
            </div>
          </div>
        </template>

        <template #cell-period="{ row: p }">
          <div class="space-y-1">
            <div class="text-xs text-slate-600 tabular-nums whitespace-nowrap">{{ formatDate(p.start_at) }} – {{ formatDate(p.end_at) }}</div>
            <AppBadge :variant="runtimeBadge(p.runtime_status).variant" size="sm">{{ runtimeBadge(p.runtime_status).label }}</AppBadge>
          </div>
        </template>

        <template #cell-status="{ row: p }">
          <div class="inline-flex items-center justify-center gap-2">
            <AppSwitch :model-value="Boolean(p.is_active)" :disabled="togglingId === p.id" @update:model-value="toggleActive(p.id)" />
            <span class="text-[11px] font-medium hidden sm:inline-block w-14 text-left" :class="p.is_active ? 'text-slate-700' : 'text-slate-400'">
              {{ p.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>
        </template>

        <template #cell-actions="{ row: p }">
          <div class="inline-flex items-center justify-end gap-1.5">
            <button @click="openEdit(p)" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 flex items-center justify-center cursor-pointer" title="Edit">
              <Pencil class="w-4 h-4" />
            </button>
            <button @click="pendingDelete = p" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-500 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200 flex items-center justify-center cursor-pointer" title="Hapus">
              <Trash2 class="w-4 h-4" />
            </button>
          </div>
        </template>
      </AppDataTable>
    </div>

    <!-- Modal Create / Edit Promo -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
      <div class="bg-white rounded-3xl max-w-xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
          <h3 class="text-sm sm:text-base font-semibold text-slate-800">{{ editingPromo ? `Edit Promo: ${editingPromo.name}` : 'Buat Promo Event Baru' }}</h3>
          <button @click="showModal = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 cursor-pointer"><X class="w-5 h-5" /></button>
        </div>

        <form @submit.prevent="submit" class="p-6 overflow-y-auto space-y-4 text-xs">
          <div>
            <label class="block font-medium text-slate-700 mb-1">Nama Promo Event</label>
            <input v-model="form.name" required placeholder="Contoh: Promo Natal 2026" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]" />
            <div v-if="form.errors.name" class="text-rose-500 text-[11px] mt-1">{{ form.errors.name }}</div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-medium text-slate-700 mb-1">Tanggal Mulai</label>
              <AppDatePicker v-model="form.start_date" trigger-class="w-full min-h-[44px]" />
              <div v-if="form.errors.start_date" class="text-rose-500 text-[11px] mt-1">{{ form.errors.start_date }}</div>
            </div>
            <div>
              <label class="block font-medium text-slate-700 mb-1">Tanggal Berakhir</label>
              <AppDatePicker v-model="form.end_date" trigger-class="w-full min-h-[44px]" />
              <div v-if="form.errors.end_date" class="text-rose-500 text-[11px] mt-1">{{ form.errors.end_date }}</div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-medium text-slate-700 mb-1">Tipe Diskon</label>
              <AppSelect v-model="form.discount_type" :options="discountTypeOptions" trigger-class="w-full min-h-[44px]" />
            </div>
            <div>
              <label class="block font-medium text-slate-700 mb-1">{{ form.discount_type === 'percentage' ? 'Besar Diskon (%)' : 'Potongan (Rp)' }}</label>
              <input v-model.number="form.discount_value" type="number" step="0.01" min="0.01" required inputmode="decimal" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm tabular-nums min-h-[44px]" />
              <div v-if="form.errors.discount_value" class="text-rose-500 text-[11px] mt-1">{{ form.errors.discount_value }}</div>
            </div>
            <div v-if="form.discount_type === 'percentage'">
              <label class="block font-medium text-slate-700 mb-1">Maks Potongan (Rp)</label>
              <input v-model="form.max_discount_amount" type="number" min="0" placeholder="Opsional" inputmode="numeric" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm tabular-nums min-h-[44px]" />
            </div>
            <div>
              <label class="block font-medium text-slate-700 mb-1">Min. Belanja (Rp)</label>
              <input v-model.number="form.min_order_amount" type="number" min="0" inputmode="numeric" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm tabular-nums min-h-[44px]" />
            </div>
          </div>

          <!-- Branch Scope -->
          <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="font-semibold text-slate-700">Berlaku di Semua Cabang</span>
              <AppSwitch v-model="form.apply_to_all_branches" />
            </div>
            <div v-if="!form.apply_to_all_branches" class="flex flex-wrap gap-2 pt-1">
              <button
                v-for="b in branches"
                :key="b.id"
                type="button"
                @click="toggleId(form.branch_ids, b.id)"
                class="px-3 py-1.5 rounded-xl border text-xs font-medium inline-flex items-center gap-1.5 cursor-pointer"
                :class="form.branch_ids.includes(b.id) ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200'"
              >
                <Check v-if="form.branch_ids.includes(b.id)" class="w-3.5 h-3.5" />
                <span>{{ b.name }}</span>
              </button>
            </div>
            <div v-if="form.errors.branch_ids" class="text-rose-500 text-[11px]">{{ form.errors.branch_ids }}</div>
          </div>

          <!-- Category Scope -->
          <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="font-semibold text-slate-700">Berlaku di Semua Kategori Layanan</span>
              <AppSwitch v-model="form.apply_to_all_categories" />
            </div>
            <div v-if="!form.apply_to_all_categories" class="flex flex-wrap gap-2 pt-1">
              <button
                v-for="c in categories"
                :key="c.id"
                type="button"
                @click="toggleId(form.category_ids, c.id)"
                class="px-3 py-1.5 rounded-xl border text-xs font-medium inline-flex items-center gap-1.5 cursor-pointer"
                :class="form.category_ids.includes(c.id) ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200'"
              >
                <Check v-if="form.category_ids.includes(c.id)" class="w-3.5 h-3.5" />
                <span>{{ c.name }}</span>
              </button>
            </div>
            <div v-if="form.errors.category_ids" class="text-rose-500 text-[11px]">{{ form.errors.category_ids }}</div>
          </div>

          <!-- Service Type Scope -->
          <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="font-semibold text-slate-700">Berlaku di Semua Proses Layanan</span>
              <AppSwitch v-model="form.apply_to_all_service_types" />
            </div>
            <div v-if="!form.apply_to_all_service_types" class="flex flex-wrap gap-2 pt-1">
              <button
                v-for="s in serviceTypes"
                :key="s.id"
                type="button"
                @click="toggleId(form.service_type_ids, s.id)"
                class="px-3 py-1.5 rounded-xl border text-xs font-medium inline-flex items-center gap-1.5 cursor-pointer"
                :class="form.service_type_ids.includes(s.id) ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200'"
              >
                <Check v-if="form.service_type_ids.includes(s.id)" class="w-3.5 h-3.5" />
                <span>{{ s.name }}</span>
              </button>
            </div>
            <div v-if="form.errors.service_type_ids" class="text-rose-500 text-[11px]">{{ form.errors.service_type_ids }}</div>
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
            <AppButton variant="secondary" size="md" :disabled="form.processing" @click="showModal = false">Batal</AppButton>
            <AppButton type="submit" variant="primary" size="md" :loading="form.processing">Simpan Promo</AppButton>
          </div>
        </form>
      </div>
    </div>

    <AppAlertDialog
      :open="!!pendingDelete"
      variant="danger"
      title="Hapus Promo Event?"
      :description="`Promo '${pendingDelete?.name}' akan dihapus permanen. Nota transaksi lama tidak akan berubah.`"
      confirm-text="Ya, Hapus"
      :loading="isDeleting"
      @close="!isDeleting && (pendingDelete = null)"
      @confirm="confirmDelete"
    />
  </TenantLayout>
</template>
