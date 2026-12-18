<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { AppButton } from '@/Components/UI';
import TenantLogo from '@/Components/Icons/TenantLogo.vue';
import { CheckboxRoot, CheckboxIndicator } from 'reka-ui';
import { Lock, User, LogIn, AlertCircle, Eye, EyeOff, Check } from '@lucide/vue';

const page = usePage();
const tenant = computed(() => page.props.tenant || { brand_name: 'Smart Laundry', package_plan: 'starter' });
const flash = computed(() => page.props.flash || {});

const showPassword = ref(false);

const standardForm = useForm({
  username: '',
  password: '',
  remember: false,
});

const handleStandardLogin = () => {
  standardForm.post('/login');
};
</script>

<template>
  <div class="min-h-screen bg-linear-to-br from-slate-900 via-indigo-950 to-slate-900 flex flex-col items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-100">
      <!-- Header Banner -->
      <div class="p-6 text-center bg-linear-to-b from-indigo-50/70 to-white border-b border-slate-100">
        <TenantLogo class-name="w-14 h-14 mx-auto rounded-2xl bg-white p-1.5 border border-slate-200/80 shadow-md mb-3" />
        <h2 class="text-xl font-semibold text-slate-900 tracking-tight">{{ tenant.brand_name }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">Sistem Kasir & Operasional Multi-Cabang</p>
      </div>

      <!-- Flash Error -->
      <div v-if="flash.error" class="p-3 mx-6 mt-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
        <AlertCircle class="w-4 h-4 shrink-0 text-rose-500" />
        <span>{{ flash.error }}</span>
      </div>

      <!-- Login Form -->
      <div class="p-6 pt-5">
        <form @submit.prevent="handleStandardLogin" class="space-y-4">
          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1.5">Username</label>
            <div class="relative">
              <User class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input 
                v-model="standardForm.username" 
                type="text" 
                required 
                placeholder="Masukan Username..."
                class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
            <div class="relative">
              <Lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input 
                v-model="standardForm.password" 
                :type="showPassword ? 'text' : 'password'" 
                required 
                placeholder="••••••••"
                class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer"
              >
                <EyeOff v-if="showPassword" class="w-4 h-4" />
                <Eye v-else class="w-4 h-4" />
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between text-xs text-slate-600 pt-1">
            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
              <CheckboxRoot
                v-model="standardForm.remember"
                class="w-4 h-4 rounded-sm border border-slate-300 bg-white data-[state=checked]:bg-indigo-600 data-[state=checked]:border-indigo-600 flex items-center justify-center transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500"
              >
                <CheckboxIndicator class="text-white flex items-center justify-center">
                  <Check class="w-3 h-3 stroke-[3]" />
                </CheckboxIndicator>
              </CheckboxRoot>
              <span>Ingat Sesi Saya</span>
            </label>
          </div>

          <AppButton
            type="submit"
            variant="primary"
            size="md"
            :icon="LogIn"
            :loading="standardForm.processing"
            class="w-full h-12 shadow-md shadow-indigo-200"
          >
            Masuk Aplikasi
          </AppButton>
        </form>
      </div>
    </div>
  </div>
</template>