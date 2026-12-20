<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import CentralLayout from '@/Layouts/CentralLayout.vue';
import { AppAlertDialog, AppButton } from '@/Components/UI';
import { Layers, Plus, Pencil, Trash2, Check, X } from '@lucide/vue';

const props = defineProps({
  plans: { type: Array, default: () => [] },
  available_modules: { type: Array, default: () => [] },
  available_features: { type: Array, default: () => [] },
});

const showModal = ref(false);
const editingPlan = ref(null);
const pendingDelete = ref(null);
const isDeleting = ref(false);

const form = useForm({
  code: '',
  name: '',
  description: '',
  price_monthly: 50000,
  max_branches: 1,
  max_users: 3,
  allowed_modules: ['pos', 'orders', 'customers', 'packages', 'shifts', 'staff', 'settings'],
  allowed_features: [],
  is_active: true,
  sort_order: 0,
});

const openCreate = () => {
  editingPlan.value = null;
  form.reset();
  form.clearErrors();
  form.allowed_modules = ['pos', 'orders', 'customers', 'packages', 'shifts', 'staff', 'settings'];
  form.allowed_features = [];
  form.is_active = true;
  showModal.value = true;
};

const openEdit = (plan) => {
  editingPlan.value = plan;
  form.clearErrors();
  form.code = plan.code;
  form.name = plan.name;
  form.description = plan.description || '';
  form.price_monthly = plan.price_monthly;
  form.max_branches = plan.max_branches;
  form.max_users = plan.max_users;
  form.allowed_modules = [...(plan.allowed_modules || [])];
  form.allowed_features = [...(plan.allowed_features || [])];
  form.is_active = Boolean(plan.is_active);
  form.sort_order = plan.sort_order || 0;
  showModal.value = true;
};

const toggleArrayItem = (arr, code) => {
  const idx = arr.indexOf(code);
  if (idx >= 0) arr.splice(idx, 1);
  else arr.push(code);
};

const submit = () => {
  if (form.processing) return;
  if (editingPlan.value) {
    form.put(`/superadmin/plans/${editingPlan.value.id}`, {
      onSuccess: () => { showModal.value = false; },
    });
  } else {
    form.post('/superadmin/plans', {
      onSuccess: () => { showModal.value = false; },
    });
  }
};

const confirmDelete = () => {
  if (!pendingDelete.value || isDeleting.value) return;
  isDeleting.value = true;
  router.delete(`/superadmin/plans/${pendingDelete.value.id}`, {
    onFinish: () => {
      isDeleting.value = false;
      pendingDelete.value = null;
    },
  });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
</script>

<template>
  <CentralLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
          <h1 class="text-2xl font-black text-white flex items-center gap-2.5">
            <Layers class="w-6 h-6 text-indigo-400" />
            <span>Paket &amp; Modul SaaS Dinamis</span>
          </h1>
          <p class="text-xs text-slate-400 mt-0.5">Atur batas cabang, jumlah karyawan, modul, dan fitur opsional per paket langganan.</p>
        </div>
        <AppButton variant="primary" size="md" :icon="Plus" @click="openCreate">
          Tambah Paket Baru
        </AppButton>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div
          v-for="p in plans"
          :key="p.id"
          class="bg-slate-900 border rounded-3xl p-5 flex flex-col justify-between space-y-4 shadow-xl"
          :class="p.is_active ? 'border-slate-800' : 'border-rose-900/60 opacity-75'"
        >
          <div class="space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <div class="flex items-center gap-2">
                  <h3 class="text-lg font-bold text-white">{{ p.name }}</h3>
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-mono uppercase bg-slate-800 text-indigo-300 border border-slate-700">{{ p.code }}</span>
                </div>
                <p class="text-xs text-slate-400 mt-1">{{ p.description || 'Tanpa deskripsi' }}</p>
              </div>
              <span class="px-2 py-0.5 rounded-lg text-[10px] font-semibold border shrink-0" :class="p.is_active ? 'bg-emerald-950 text-emerald-300 border-emerald-800' : 'bg-rose-950 text-rose-300 border-rose-800'">
                {{ p.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>

            <div class="text-2xl font-bold text-white tabular-nums">
              {{ formatCurrency(p.price_monthly) }}<span class="text-xs font-normal text-slate-400"> / bulan</span>
            </div>

            <div class="grid grid-cols-2 gap-2 p-3 rounded-2xl bg-slate-950 border border-slate-800 text-xs">
              <div>
                <div class="text-[10px] text-slate-500 uppercase font-semibold">Maks Cabang</div>
                <div class="font-bold text-indigo-300 tabular-nums">{{ p.max_branches >= 9999 ? 'Unlimited' : p.max_branches }}</div>
              </div>
              <div>
                <div class="text-[10px] text-slate-500 uppercase font-semibold">Maks User</div>
                <div class="font-bold text-emerald-300 tabular-nums">{{ p.max_users >= 9999 ? 'Unlimited' : p.max_users }}</div>
              </div>
            </div>

            <div class="space-y-1.5">
              <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Modul Aktif ({{ p.allowed_modules.length }})</div>
              <div class="flex flex-wrap gap-1.5">
                <span
                  v-for="mod in p.allowed_modules"
                  :key="mod"
                  class="px-2 py-0.5 rounded-lg text-[10px] font-medium bg-indigo-950/80 text-indigo-200 border border-indigo-800/70"
                >
                  {{ mod }}
                </span>
              </div>
            </div>

            <div v-if="p.allowed_features?.length" class="space-y-1.5">
              <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Fitur Tambahan</div>
              <div class="flex flex-wrap gap-1.5">
                <span
                  v-for="feat in p.allowed_features"
                  :key="feat"
                  class="px-2 py-0.5 rounded-lg text-[10px] font-medium bg-emerald-950/80 text-emerald-300 border border-emerald-800/70"
                >
                  {{ feat }}
                </span>
              </div>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-800 flex items-center justify-between gap-2">
            <span class="text-[11px] text-slate-400 tabular-nums">{{ p.tenants_count }} Tenant aktif</span>
            <div class="flex items-center gap-1.5">
              <button @click="openEdit(p)" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 cursor-pointer" title="Edit Paket">
                <Pencil class="w-4 h-4" />
              </button>
              <button
                v-if="p.tenants_count === 0"
                @click="pendingDelete = p"
                class="p-2 rounded-xl bg-slate-800 hover:bg-rose-950 text-rose-400 border border-slate-700 hover:border-rose-800 cursor-pointer"
                title="Hapus Paket"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Create / Edit Plan Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
          <h3 class="text-base font-bold text-white">{{ editingPlan ? `Edit Paket: ${editingPlan.name}` : 'Buat Paket SaaS Baru' }}</h3>
          <button @click="showModal = false" class="text-slate-400 hover:text-white p-1 cursor-pointer"><X class="w-5 h-5" /></button>
        </div>
        <form @submit.prevent="submit" class="p-6 overflow-y-auto space-y-4 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Kode Paket (Slug)</label>
              <input v-model="form.code" :disabled="!!editingPlan" required placeholder="mis: pro_laundry" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono disabled:opacity-50" />
              <div v-if="form.errors.code" class="text-rose-400 text-[11px] mt-1">{{ form.errors.code }}</div>
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Nama Tampilan Paket</label>
              <input v-model="form.name" required placeholder="Pro Laundry" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Harga / Bulan (Rp)</label>
              <input v-model.number="form.price_monthly" type="number" min="0" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white tabular-nums" />
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Maks Cabang (9999 = Unl.)</label>
              <input v-model.number="form.max_branches" type="number" min="1" max="9999" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white tabular-nums" />
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Maks User/Karyawan</label>
              <input v-model.number="form.max_users" type="number" min="1" max="9999" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white tabular-nums" />
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-300 mb-1">Deskripsi Singkat</label>
            <input v-model="form.description" placeholder="Keterangan target pengguna paket..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white" />
          </div>

          <div>
            <label class="block font-semibold text-slate-300 mb-2">Modul yang Dibuka</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
              <button
                v-for="mod in available_modules"
                :key="mod.code"
                type="button"
                @click="toggleArrayItem(form.allowed_modules, mod.code)"
                class="px-3 py-2 rounded-xl border text-left flex items-center gap-2 transition-colors cursor-pointer"
                :class="form.allowed_modules.includes(mod.code) ? 'bg-indigo-600/20 border-indigo-500 text-white' : 'bg-slate-950 border-slate-800 text-slate-400'"
              >
                <span class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0" :class="form.allowed_modules.includes(mod.code) ? 'bg-indigo-600 border-indigo-500 text-white' : 'border-slate-700'">
                  <Check v-if="form.allowed_modules.includes(mod.code)" class="w-3 h-3" />
                </span>
                <span class="truncate">{{ mod.label }}</span>
              </button>
            </div>
            <div v-if="form.errors.allowed_modules" class="text-rose-400 text-[11px] mt-1">{{ form.errors.allowed_modules }}</div>
          </div>

          <div>
            <label class="block font-semibold text-slate-300 mb-2">Fitur Opsional yang Diizinkan</label>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
              <button
                v-for="feat in available_features"
                :key="feat.code"
                type="button"
                @click="toggleArrayItem(form.allowed_features, feat.code)"
                class="px-3 py-2 rounded-xl border text-left flex items-center gap-2 transition-colors cursor-pointer"
                :class="form.allowed_features.includes(feat.code) ? 'bg-emerald-600/20 border-emerald-500 text-white' : 'bg-slate-950 border-slate-800 text-slate-400'"
              >
                <span class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0" :class="form.allowed_features.includes(feat.code) ? 'bg-emerald-600 border-emerald-500 text-white' : 'border-slate-700'">
                  <Check v-if="form.allowed_features.includes(feat.code)" class="w-3 h-3" />
                </span>
                <span class="truncate">{{ feat.label }}</span>
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-slate-800">
            <label class="inline-flex items-center gap-2 cursor-pointer text-slate-300">
              <input v-model="form.is_active" type="checkbox" class="rounded border-slate-700 bg-slate-950 text-indigo-600" />
              <span>Paket Aktif (Tersedia untuk Tenant)</span>
            </label>
            <div class="flex items-center gap-2">
              <AppButton variant="ghost" size="sm" class="text-slate-400 hover:text-white hover:bg-slate-800" @click="showModal = false">Batal</AppButton>
              <AppButton type="submit" variant="primary" size="sm" :loading="form.processing">Simpan Paket</AppButton>
            </div>
          </div>
        </form>
      </div>
    </div>

    <AppAlertDialog
      :open="!!pendingDelete"
      variant="danger"
      title="Hapus Paket SaaS?"
      :description="`Paket '${pendingDelete?.name}' akan dihapus permanen.`"
      confirm-text="Ya, Hapus"
      :loading="isDeleting"
      @close="!isDeleting && (pendingDelete = null)"
      @confirm="confirmDelete"
    />
  </CentralLayout>
</template>
