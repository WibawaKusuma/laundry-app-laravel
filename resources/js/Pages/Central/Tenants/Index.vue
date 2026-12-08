<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import CentralLayout from '@/Layouts/CentralLayout.vue';
import { AppAlertDialog } from '@/Components/UI';
import { Plus, Building2, Globe, Shield, Power, Sparkles, ExternalLink, X } from '@lucide/vue';

const props = defineProps({ tenants: Array, plans: Array });
const showCreate = ref(false);
const showPlan = ref(false);
const activeTenant = ref(null);
const pendingToggleTenant = ref(null);

const form = useForm({
  brand_name: '', slug: '', domain: '', plan: 'starter',
  owner_name: '', owner_username: '', owner_password: '',
});
const planForm = useForm({ plan: 'starter' });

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

const toggleActive = (t) => {
  pendingToggleTenant.value = t;
};

const confirmToggleActive = () => {
  if (!pendingToggleTenant.value) return;
  const id = pendingToggleTenant.value.id;
  pendingToggleTenant.value = null;
  router.post(`/superadmin/tenants/${id}/toggle-active`);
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
        <button @click="showCreate = true" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/30 min-h-[44px] cursor-pointer">
          <Plus class="w-4 h-4" /> Provisioning Brand Baru
        </button>
      </div>

      <!-- Tenants Table -->
      <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-950/60 text-slate-400 font-bold uppercase tracking-wider border-b border-slate-800">
              <tr>
                <th class="p-4">Brand Laundry</th>
                <th class="p-4">Domain / URL Akses</th>
                <th class="p-4">Paket & Quota</th>
                <th class="p-4">Status DB</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60 font-medium">
              <tr v-for="t in tenants" :key="t.id" class="hover:bg-slate-800/30 transition-colors">
                <td class="p-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center font-black text-indigo-400">
                      {{ t.name?.charAt(0) || 'L' }}
                    </div>
                    <div>
                      <div class="font-bold text-white text-sm">{{ t.name }}</div>
                      <div class="text-[11px] text-slate-500 font-mono">ID: {{ t.id }}</div>
                    </div>
                  </div>
                </td>
                <td class="p-4">
                  <div v-for="d in t.domains" :key="d.id" class="flex items-center gap-1.5">
                    <Globe class="w-3.5 h-3.5 text-indigo-400 shrink-0" />
                    <a :href="'http://' + d.domain" target="_blank" class="text-indigo-300 hover:underline font-mono inline-flex items-center gap-1">
                      {{ d.domain }} <ExternalLink class="w-3 h-3 text-slate-500" />
                    </a>
                  </div>
                </td>
                <td class="p-4">
                  <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border"
                      :class="t.plan === 'enterprise' ? 'bg-purple-950 text-purple-300 border-purple-800' : (t.plan === 'bisnis' ? 'bg-indigo-950 text-indigo-300 border-indigo-800' : 'bg-sky-950 text-sky-300 border-sky-800')">
                      {{ t.plan }}
                    </span>
                    <span class="text-slate-400 text-[11px]">Max {{ t.max_branches >= 9999 ? 'Unlimited' : t.max_branches }} Cabang</span>
                  </div>
                </td>
                <td class="p-4">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold border"
                    :class="t.is_active ? 'bg-emerald-950/80 text-emerald-300 border-emerald-800' : 'bg-rose-950/80 text-rose-300 border-rose-800'">
                    <span class="w-1.5 h-1.5 rounded-full" :class="t.is_active ? 'bg-emerald-400' : 'bg-rose-400'"></span>
                    {{ t.is_active ? 'Active' : 'Suspended' }}
                  </span>
                </td>
                <td class="p-4 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <button @click="openPlan(t)" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition-all min-h-[36px] cursor-pointer">
                      Ubah Paket
                    </button>
                    <button @click="toggleActive(t)" class="p-2 rounded-lg border text-xs font-bold transition-all min-h-[36px] min-w-[36px] cursor-pointer flex items-center justify-center"
                      :class="t.is_active ? 'border-rose-800/80 text-rose-400 hover:bg-rose-950/50' : 'border-emerald-800/80 text-emerald-400 hover:bg-emerald-950/50'"
                      :title="t.is_active ? 'Tangguhkan Tenant' : 'Aktifkan Tenant'">
                      <Power class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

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
            <div>
              <label class="block font-bold text-slate-300 mb-1">Paket SaaS</label>
              <select v-model="form.plan" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-medium focus:border-indigo-500 outline-none">
                <option v-for="p in plans" :key="p.value" :value="p.value">{{ p.label }}</option>
              </select>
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
              <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-xl text-slate-400 hover:text-white font-bold cursor-pointer">Batal</button>
              <button type="submit" :disabled="form.processing" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-bold shadow-lg shadow-indigo-600/30 cursor-pointer">
                {{ form.processing ? 'Sedang Provisioning DB...' : 'Buat Database & Tenant' }}
              </button>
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
              <label class="block font-bold text-slate-300 mb-1">Pilih Paket Langganan Baru</label>
              <select v-model="planForm.plan" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-medium focus:border-indigo-500 outline-none">
                <option v-for="p in plans" :key="p.value" :value="p.value">{{ p.label }}</option>
              </select>
            </div>
            <div class="flex justify-end gap-2">
              <button type="button" @click="showPlan = false" class="px-3 py-2 text-slate-400 hover:text-white font-bold cursor-pointer">Batal</button>
              <button type="submit" :disabled="planForm.processing" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl shadow-lg cursor-pointer">
                Simpan Perubahan
              </button>
            </div>
          </form>
        </div>
      </div>

      <AppAlertDialog
        :open="!!pendingToggleTenant"
        :variant="pendingToggleTenant?.is_active ? 'warning' : 'primary'"
        :title="pendingToggleTenant?.is_active ? 'Tangguhkan Tenant?' : 'Aktifkan Tenant?'"
        :description="`Yakin ingin ${pendingToggleTenant?.is_active ? 'menangguhkan' : 'mengaktifkan'} tenant &quot;${pendingToggleTenant?.name}&quot;?`"
        :confirm-text="pendingToggleTenant?.is_active ? 'Ya, Tangguhkan' : 'Ya, Aktifkan'"
        @close="pendingToggleTenant = null"
        @confirm="confirmToggleActive"
      />
    </div>
  </CentralLayout>
</template>