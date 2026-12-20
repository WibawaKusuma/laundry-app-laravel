<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import CentralLayout from '@/Layouts/CentralLayout.vue';
import { AppAlertDialog, AppButton, AppDataTable, AppSelect } from '@/Components/UI';
import { Plus, Building2, Globe, Shield, Power, Sparkles, ExternalLink, X, CalendarPlus, Copy, Check } from '@lucide/vue';

const tenantColumns = [
  { key: 'brand', label: 'Brand Laundry', class: 'text-slate-400', cellClass: 'text-slate-200' },
  { key: 'domains', label: 'Domain / URL Akses', class: 'text-slate-400' },
  { key: 'plan', label: 'Paket & Kuota', class: 'text-slate-400' },
  { key: 'status', label: 'Status & Masa Aktif', class: 'text-slate-400' },
  { key: 'actions', label: 'Aksi', align: 'right', class: 'text-slate-400' },
];

const durationOptions = [
  { value: 'trial_14', label: 'Trial 14 Hari' },
  { value: '1_month', label: '1 Bulan' },
  { value: '3_months', label: '3 Bulan' },
  { value: '6_months', label: '6 Bulan' },
  { value: '12_months', label: '12 Bulan (1 Tahun)' },
];

const extendMonthOptions = [
  { value: 1, label: '+1 Bulan' },
  { value: 3, label: '+3 Bulan' },
  { value: 6, label: '+6 Bulan' },
  { value: 12, label: '+12 Bulan (1 Tahun)' },
];

const page = usePage();
const props = defineProps({ tenants: Array, plans: Array });
const showCreate = ref(false);
const showPlan = ref(false);
const showExtend = ref(false);
const activeTenant = ref(null);
const pendingToggleTenant = ref(null);
const isToggling = ref(false);
const credsModal = ref(null);
const copiedWa = ref(false);

watch(
  () => page.props.flash?.provisioned_credentials,
  (val) => {
    if (val) {
      credsModal.value = val;
      copiedWa.value = false;
    }
  },
  { immediate: true }
);

const form = useForm({
  brand_name: '', slug: '', domain: '', plan: 'starter', duration: '1_month',
  owner_name: '', owner_username: '', owner_password: '',
});
const planForm = useForm({ plan: 'starter' });
const extendForm = useForm({ months: 1, expires_at: '' });

const onNameChange = () => {
  const clean = form.brand_name.toLowerCase().replace(/[^a-z0-9]/g, '');
  form.slug = clean;
  form.domain = clean ? `${clean}.localhost:8000` : '';
};

const submitCreate = () => {
  form.post('/superadmin/tenants', {
    onSuccess: () => { showCreate.value = false; form.reset(); },
  });
};

const openPlan = (t) => {
  activeTenant.value = t;
  planForm.plan = t.plan;
  showPlan.value = true;
};

const submitPlan = () => {
  if (!activeTenant.value) return;
  planForm.post(`/superadmin/tenants/${activeTenant.value.id}/plan`, {
    onSuccess: () => { showPlan.value = false; },
  });
};

const openExtend = (t) => {
  activeTenant.value = t;
  extendForm.months = 1;
  extendForm.expires_at = '';
  showExtend.value = true;
};

const submitExtend = () => {
  if (!activeTenant.value || extendForm.processing) return;
  extendForm.post(`/superadmin/tenants/${activeTenant.value.id}/extend`, {
    onSuccess: () => { showExtend.value = false; },
  });
};

const waMessageText = computed(() => {
  if (!credsModal.value) return '';
  const c = credsModal.value;
  return [
    `Halo Kak, akun aplikasi *${c.brand_name}* sudah aktif!`,
    ``,
    `Link Login: http://${c.domain}/login`,
    `Paket: ${c.plan} (Aktif s/d ${c.expires_at})`,
    `Username: ${c.username}`,
    `Password: ${c.password}`,
    ``,
    `Demi keamanan, silakan langsung ganti password setelah login pertama ya.`,
  ].join('\n');
});

const copyWaMessage = async () => {
  try {
    await navigator.clipboard.writeText(waMessageText.value);
    copiedWa.value = true;
    setTimeout(() => { copiedWa.value = false; }, 2500);
  } catch {}
};

const toggleActive = (t) => {
  pendingToggleTenant.value = t;
};

const confirmToggleActive = () => {
  if (!pendingToggleTenant.value || isToggling.value) return;
  const id = pendingToggleTenant.value.id;
  isToggling.value = true;
  router.post(`/superadmin/tenants/${id}/toggle-active`, {}, {
    preserveScroll: true,
    onFinish: () => {
      isToggling.value = false;
      pendingToggleTenant.value = null;
    },
  });
};
</script>

<template>
  <CentralLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
          <h1 class="text-2xl font-black text-white">Manajemen Brand & Tenant SaaS</h1>
          <p class="text-xs text-slate-400">Kelola database-per-brand, alokasi domain, dan status langganan.</p>
        </div>
        <AppButton variant="primary" size="md" :icon="Plus" @click="showCreate = true">
          Provisioning Brand Baru
        </AppButton>
      </div>

      <!-- Tenants Table -->
      <AppDataTable
        :columns="tenantColumns"
        :rows="tenants || []"
        wrapper-class="bg-slate-900 border-slate-800 shadow-xl"
        header-class="bg-slate-950/60 border-b border-slate-800"
        body-class="divide-slate-800/60 font-medium"
        row-class="hover:bg-slate-800/30"
        empty-title="Belum ada tenant"
        empty-description="Tambahkan brand laundry baru untuk memulai."
      >
        <template #cell-brand="{ row: t }">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center font-semibold text-indigo-400">
              {{ t.name?.charAt(0) || 'L' }}
            </div>
            <div>
              <div class="font-semibold text-white text-sm">{{ t.name }}</div>
              <div class="text-[11px] text-slate-500 font-mono">ID: {{ t.id }}</div>
            </div>
          </div>
        </template>

        <template #cell-domains="{ row: t }">
          <div v-for="d in t.domains" :key="d.id" class="flex items-center gap-1.5">
            <Globe class="w-3.5 h-3.5 text-indigo-400 shrink-0" />
            <a :href="'http://' + d.domain" target="_blank" class="text-indigo-300 hover:underline font-mono inline-flex items-center gap-1">
              {{ d.domain }} <ExternalLink class="w-3 h-3 text-slate-500" />
            </a>
          </div>
        </template>

        <template #cell-plan="{ row: t }">
          <div class="space-y-1">
            <div class="flex items-center gap-2">
              <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-semibold uppercase tracking-wider border"
                :class="t.plan === 'enterprise' ? 'bg-purple-950 text-purple-300 border-purple-800' : (t.plan === 'bisnis' ? 'bg-indigo-950 text-indigo-300 border-indigo-800' : 'bg-sky-950 text-sky-300 border-sky-800')">
                {{ t.plan_name || t.plan }}
              </span>
            </div>
            <div class="text-slate-400 text-[11px] tabular-nums">
              Cabang: <span class="text-slate-200 font-semibold">{{ t.branches_count ?? 0 }}</span>/{{ t.max_branches >= 9999 ? '∞' : t.max_branches }}
              · User: <span class="text-slate-200 font-semibold">{{ t.users_count ?? 0 }}</span>/{{ t.max_users >= 9999 ? '∞' : t.max_users }}
            </div>
          </div>
        </template>

        <template #cell-status="{ row: t }">
          <div class="space-y-1">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-[10px] font-semibold border"
              :class="!t.is_active ? 'bg-rose-950/80 text-rose-300 border-rose-800' : (t.subscription_status?.is_expired ? 'bg-rose-950/80 text-rose-300 border-rose-800' : (t.subscription_status?.is_expiring_soon ? 'bg-amber-950/80 text-amber-300 border-amber-800' : 'bg-emerald-950/80 text-emerald-300 border-emerald-800'))">
              <span class="w-1.5 h-1.5 rounded-full" :class="!t.is_active || t.subscription_status?.is_expired ? 'bg-rose-400' : (t.subscription_status?.is_expiring_soon ? 'bg-amber-400' : 'bg-emerald-400')"></span>
              {{ !t.is_active ? 'Suspended' : (t.subscription_status?.is_expired ? 'Expired' : (t.subscription_status?.is_expiring_soon ? `Sisa ${t.subscription_status.days_remaining}h` : 'Active')) }}
            </span>
            <div v-if="t.subscription_expires_at" class="text-[10px] text-slate-500 font-mono tabular-nums">
              Exp: {{ t.subscription_expires_at }}
            </div>
          </div>
        </template>

        <template #cell-actions="{ row: t }">
          <div class="inline-flex items-center gap-1.5">
            <AppButton variant="secondary" size="xs" class="bg-slate-800 border-slate-700 text-slate-200 hover:bg-slate-700" @click="openExtend(t)" title="Perpanjang Langganan">
              <CalendarPlus class="w-3.5 h-3.5 mr-1" /> Perpanjang
            </AppButton>
            <AppButton variant="secondary" size="xs" class="bg-slate-800 border-slate-700 text-slate-200 hover:bg-slate-700" @click="openPlan(t)">
              Ubah Paket
            </AppButton>
            <button @click="toggleActive(t)" class="p-2 rounded-lg border text-xs font-semibold transition-all min-h-[36px] min-w-[36px] cursor-pointer flex items-center justify-center"
              :class="t.is_active ? 'border-rose-800/80 text-rose-400 hover:bg-rose-950/50' : 'border-emerald-800/80 text-emerald-400 hover:bg-emerald-950/50'"
              :title="t.is_active ? 'Tangguhkan Tenant' : 'Aktifkan Tenant'">
              <Power class="w-4 h-4" />
            </button>
          </div>
        </template>
      </AppDataTable>

      <!-- Create Modal -->
      <div v-if="showCreate" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-lg p-6 space-y-4 shadow-2xl">
          <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-base font-black text-white flex items-center gap-2">
              <Sparkles class="w-4 h-4 text-indigo-400" /> Provisioning Brand Laundry Baru
            </h3>
            <button @click="showCreate = false" class="text-slate-400 hover:text-white p-1 cursor-pointer"><X class="w-5 h-5" /></button>
          </div>
          <form @submit.prevent="submitCreate" class="space-y-3 text-xs">
            <div>
              <label class="block font-bold text-slate-300 mb-1">Nama Brand</label>
              <input v-model="form.brand_name" @input="onNameChange" required placeholder="Contoh: Kilau Express" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-medium focus:border-indigo-500 outline-none" />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-bold text-slate-300 mb-1">Slug / Tenant ID</label>
                <input v-model="form.slug" required placeholder="kilauexpress" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono text-[11px] focus:border-indigo-500 outline-none" />
              </div>
              <div>
                <label class="block font-bold text-slate-300 mb-1">Domain Host</label>
                <input v-model="form.domain" required placeholder="kilau.localhost:8000" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono text-[11px] focus:border-indigo-500 outline-none" />
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-300 mb-1">Paket SaaS</label>
                <AppSelect
                  v-model="form.plan"
                  :options="plans"
                  size="sm"
                  trigger-class="bg-slate-950 border-slate-800 text-white"
                />
              </div>
              <div>
                <label class="block font-semibold text-slate-300 mb-1">Durasi Awal</label>
                <AppSelect
                  v-model="form.duration"
                  :options="durationOptions"
                  size="sm"
                  trigger-class="bg-slate-950 border-slate-800 text-white"
                />
              </div>
            </div>
            <div class="p-3 bg-slate-950/80 rounded-xl border border-slate-800 space-y-2">
              <span class="text-[11px] font-bold text-indigo-400 uppercase tracking-wider block">Akun Owner Brand Pertama</span>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="text-[10px] text-slate-400">Nama Owner</label>
                  <input v-model="form.owner_name" required placeholder="Bpk. Hendra" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2.5 py-1.5 text-white outline-none" />
                </div>
                <div>
                  <label class="text-[10px] text-slate-400">Username Owner</label>
                  <input v-model="form.owner_username" required placeholder="hendraowner" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2.5 py-1.5 text-white outline-none" />
                </div>
              </div>
              <div>
                <label class="text-[10px] text-slate-400">Password Owner</label>
                <input v-model="form.owner_password" type="password" required placeholder="Minimal 6 karakter" class="w-full bg-slate-900 border border-slate-800 rounded-lg px-2.5 py-1.5 text-white outline-none" />
              </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
              <AppButton variant="ghost" size="sm" class="text-slate-400 hover:text-white hover:bg-slate-800" @click="showCreate = false">Batal</AppButton>
              <AppButton type="submit" variant="primary" size="sm" :loading="form.processing">
                Buat Database &amp; Tenant
              </AppButton>
            </div>
          </form>
        </div>
      </div>

      <!-- Plan Update Modal -->
      <div v-if="showPlan" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-sm p-6 space-y-4 shadow-2xl">
          <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-black text-white">Ubah Paket: {{ activeTenant?.name }}</h3>
            <button @click="showPlan = false" class="text-slate-400 hover:text-white p-1 cursor-pointer"><X class="w-5 h-5" /></button>
          </div>
          <form @submit.prevent="submitPlan" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Pilih Paket Langganan Baru</label>
              <AppSelect
                v-model="planForm.plan"
                :options="plans"
                size="sm"
                trigger-class="bg-slate-950 border-slate-800 text-white"
              />
            </div>
            <div class="flex justify-end gap-2">
              <AppButton variant="ghost" size="sm" class="text-slate-400 hover:text-white hover:bg-slate-800" @click="showPlan = false">Batal</AppButton>
              <AppButton type="submit" variant="primary" size="sm" :loading="planForm.processing">
                Simpan Perubahan
              </AppButton>
            </div>
          </form>
        </div>
      </div>

      <!-- Extend Subscription Modal -->
      <div v-if="showExtend" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-sm p-6 space-y-4 shadow-2xl">
          <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-black text-white">Perpanjang: {{ activeTenant?.name }}</h3>
            <button @click="showExtend = false" class="text-slate-400 hover:text-white p-1 cursor-pointer"><X class="w-5 h-5" /></button>
          </div>
          <form @submit.prevent="submitExtend" class="space-y-4 text-xs">
            <div class="text-slate-400">
              Masa aktif saat ini: <strong class="text-white font-mono">{{ activeTenant?.subscription_expires_at || '-' }}</strong>
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Tambah Durasi</label>
              <AppSelect
                v-model="extendForm.months"
                :options="extendMonthOptions"
                size="sm"
                trigger-class="bg-slate-950 border-slate-800 text-white"
              />
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Atau Set Tanggal Kedaluwarsa Manual</label>
              <input v-model="extendForm.expires_at" type="date" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white" />
            </div>
            <div class="flex justify-end gap-2">
              <AppButton variant="ghost" size="sm" class="text-slate-400 hover:text-white hover:bg-slate-800" @click="showExtend = false">Batal</AppButton>
              <AppButton type="submit" variant="primary" size="sm" :loading="extendForm.processing">
                Perpanjang Sekarang
              </AppButton>
            </div>
          </form>
        </div>
      </div>

      <!-- Provisioned Credentials WA Copy Modal -->
      <div v-if="credsModal" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl">
          <div class="flex justify-between items-center pb-2 border-b border-slate-800">
            <h3 class="text-sm font-black text-emerald-400">Tenant Siap! Salin Pesan WA</h3>
            <button @click="credsModal = null" class="text-slate-400 hover:text-white p-1 cursor-pointer"><X class="w-5 h-5" /></button>
          </div>
          <pre class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-xs whitespace-pre-wrap font-sans leading-relaxed">{{ waMessageText }}</pre>
          <div class="flex justify-end gap-2">
            <AppButton variant="ghost" size="sm" class="text-slate-400 hover:text-white hover:bg-slate-800" @click="credsModal = null">Tutup</AppButton>
            <AppButton variant="primary" size="sm" :icon="copiedWa ? Check : Copy" @click="copyWaMessage">
              {{ copiedWa ? 'Tersalin!' : 'Salin Pesan WA' }}
            </AppButton>
          </div>
        </div>
      </div>

      <AppAlertDialog
        :open="!!pendingToggleTenant"
        :variant="pendingToggleTenant?.is_active ? 'warning' : 'primary'"
        :title="pendingToggleTenant?.is_active ? 'Tangguhkan Tenant?' : 'Aktifkan Tenant?'"
        :description="`Yakin ingin ${pendingToggleTenant?.is_active ? 'menangguhkan' : 'mengaktifkan'} tenant &quot;${pendingToggleTenant?.name}&quot;?`"
        :confirm-text="pendingToggleTenant?.is_active ? 'Ya, Tangguhkan' : 'Ya, Aktifkan'"
        :loading="isToggling"
        @close="!isToggling && (pendingToggleTenant = null)"
        @confirm="confirmToggleActive"
      />
    </div>
  </CentralLayout>
</template>