<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import TenantLogo from '@/Components/Icons/TenantLogo.vue';
import { AppBadge, AppButton, AppSwitch } from '@/Components/UI';
import { Store, Upload, ShieldCheck, Calendar, Save } from '@lucide/vue';

const props = defineProps({
  configs: { type: Object, default: () => ({}) },
  plan: { type: Object, default: () => ({}) },
  subscription: { type: Object, default: () => ({}) },
});

const allowedFeatures = computed(() => props.plan?.allowed_features || []);
const canExpenses = computed(() => allowedFeatures.value.includes('expenses'));
const canPoints = computed(() => allowedFeatures.value.includes('points'));

const logoPreview = ref(props.configs?.brand_logo_url || null);

const form = useForm({
  company_name: props.configs?.company_name || '',
  receipt_footer: props.configs?.receipt_footer || '',
  enable_expenses: props.configs?.enable_expenses === '1' || props.configs?.enable_expenses === 1,
  enable_point_system: props.configs?.enable_point_system === '1' || props.configs?.enable_point_system === 1,
  logo: null,
});

const onLogoChange = (e) => {
  const file = e.target.files?.[0];
  if (!file) return;
  form.logo = file;
  logoPreview.value = URL.createObjectURL(file);
};

const submit = () => {
  if (form.processing) return;
  form.post('/settings/brand', {
    forceFormData: true,
    preserveScroll: true,
  });
};
</script>

<template>
  <TenantLayout>
    <Head title="Profil Brand & Pengaturan Toko" />

    <div class="w-full max-w-4xl mx-auto space-y-6">
      <div>
        <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
          <Store class="w-5 h-5 text-indigo-600" />
          <span>Profil Brand &amp; Pengaturan Toko</span>
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">Sesuaikan identitas brand pada struk &amp; aplikasi serta kelola saklar fitur toko.</p>
      </div>

      <!-- Subscription Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 shrink-0">
            <ShieldCheck class="w-5 h-5" />
          </div>
          <div>
            <div class="flex items-center gap-2">
              <span class="text-sm font-semibold text-slate-800">Paket {{ plan?.name || 'Starter' }}</span>
              <AppBadge :variant="subscription?.is_expired ? 'rose' : (subscription?.is_expiring_soon ? 'amber' : 'emerald')" size="sm">
                {{ subscription?.is_expired ? 'Expired' : (subscription?.is_expiring_soon ? `Sisa ${subscription.days_remaining} hari` : 'Aktif') }}
              </AppBadge>
            </div>
            <div class="text-xs text-slate-500 mt-0.5 tabular-nums">
              Kuota: {{ plan?.max_branches >= 9999 ? 'Unlimited' : plan?.max_branches }} Cabang · {{ plan?.max_users >= 9999 ? 'Unlimited' : plan?.max_users }} Karyawan
            </div>
          </div>
        </div>
        <div class="text-xs text-slate-500 flex items-center gap-1.5 tabular-nums">
          <Calendar class="w-4 h-4 text-slate-400" />
          <span>Berlaku s/d: <strong class="text-slate-700">{{ subscription?.expires_at || '-' }}</strong></span>
        </div>
      </div>

      <form @submit.prevent="submit" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
        <!-- Brand Logo & Name -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 pb-5 border-b border-slate-100">
          <div class="w-16 h-16 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
            <img v-if="logoPreview" :src="logoPreview" alt="Preview Logo" class="w-full h-full object-contain p-1" />
            <TenantLogo v-else class-name="w-14 h-14 p-1" />
          </div>
          <div class="space-y-1.5">
            <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-medium text-slate-700 cursor-pointer transition-colors">
              <Upload class="w-3.5 h-3.5" />
              <span>Unggah Logo Brand</span>
              <input type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="onLogoChange" />
            </label>
            <p class="text-[11px] text-slate-400">PNG, JPG, atau WEBP maksimal 2MB. Ditampilkan di sidebar &amp; halaman login.</p>
            <div v-if="form.errors.logo" class="text-rose-500 text-[11px]">{{ form.errors.logo }}</div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1.5">Nama Brand / Usaha Laundry</label>
            <input
              v-model="form.company_name"
              type="text"
              required
              placeholder="Contoh: IS Laundry"
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
            />
            <div v-if="form.errors.company_name" class="text-rose-500 text-[11px] mt-1">{{ form.errors.company_name }}</div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan Footer Struk &amp; Nota WA</label>
            <input
              v-model="form.receipt_footer"
              type="text"
              placeholder="Contoh: Terima kasih telah mencuci di tempat kami"
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
            />
          </div>
        </div>

        <!-- Feature Toggles -->
        <div class="pt-3 border-t border-slate-100 space-y-3">
          <h3 class="text-sm font-semibold text-slate-800">Saklar Fitur Operasional</h3>

          <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
            <div>
              <div class="text-xs font-semibold text-slate-800 flex items-center gap-2">
                <span>Catat Pengeluaran Operasional</span>
                <AppBadge v-if="!canExpenses" variant="slate" size="sm">Tidak termasuk di paket</AppBadge>
              </div>
              <p class="text-[11px] text-slate-500 mt-0.5">Aktifkan pencatatan biaya harian cabang dan pemotongan laci kasir.</p>
            </div>
            <AppSwitch v-model="form.enable_expenses" :disabled="!canExpenses" />
          </div>

          <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
            <div>
              <div class="text-xs font-semibold text-slate-800 flex items-center gap-2">
                <span>Sistem Poin Member &amp; Reward</span>
                <AppBadge v-if="!canPoints" variant="slate" size="sm">Tidak termasuk di paket</AppBadge>
              </div>
              <p class="text-[11px] text-slate-500 mt-0.5">Pelanggan mendapatkan poin otomatis dari transaksi lunas untuk ditukar reward.</p>
            </div>
            <AppSwitch v-model="form.enable_point_system" :disabled="!canPoints" />
          </div>
        </div>

        <div class="flex justify-end pt-2">
          <AppButton type="submit" variant="primary" size="md" :icon="Save" :loading="form.processing">
            Simpan Pengaturan
          </AppButton>
        </div>
      </form>
    </div>
  </TenantLayout>
</template>
