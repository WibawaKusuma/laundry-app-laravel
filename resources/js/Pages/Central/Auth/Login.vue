<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Shield, Lock, Mail, LogIn, AlertCircle, Eye, EyeOff } from '@lucide/vue';

const page = usePage();
const flash = computed(() => page.props.flash || {});
const showPassword = ref(false);

const form = useForm({
  email: '',
  password: '',
  remember: false,
});

const submit = () => {
  form.post('/superadmin/login');
};
</script>

<template>
  <div class="min-h-screen bg-slate-950 flex flex-col items-center justify-center p-4 font-sans text-slate-100">
    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6">
      <div class="text-center space-y-2">
        <div class="w-16 h-16 mx-auto rounded-3xl bg-linear-to-tr from-indigo-600 to-purple-600 text-white flex items-center justify-center shadow-lg shadow-indigo-500/20">
          <Shield class="w-8 h-8" />
        </div>
        <h1 class="text-2xl font-black tracking-tight text-white">Superadmin Portal</h1>
        <p class="text-xs text-slate-400">Pusat Manajemen Multi-Tenant SaaS Smart Laundry</p>
      </div>

      <!-- Flash Error -->
      <div v-if="flash.error" class="p-3 rounded-2xl bg-rose-950/80 border border-rose-800 text-rose-300 text-xs flex items-center gap-2">
        <AlertCircle class="w-4 h-4 shrink-0 text-rose-400" />
        <span>{{ flash.error }}</span>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Email Superadmin</label>
          <div class="relative">
            <Mail class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.email" 
              type="email" 
              required 
              placeholder="superadmin@smartlaundry.id" 
              class="w-full pl-10 pr-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white placeholder-slate-600 focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
            />
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Password</label>
          <div class="relative">
            <Lock class="w-4 h-4 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input 
              v-model="form.password" 
              :type="showPassword ? 'text' : 'password'" 
              required 
              placeholder="••••••••" 
              class="w-full pl-10 pr-11 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm text-white placeholder-slate-600 focus:ring-2 focus:ring-indigo-500 focus:outline-hidden min-h-[44px]"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
              :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
              class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg text-slate-400 hover:text-slate-200 hover:bg-slate-800 flex items-center justify-center transition-colors cursor-pointer"
            >
              <EyeOff v-if="showPassword" class="w-4 h-4" />
              <Eye v-else class="w-4 h-4" />
            </button>
          </div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-400">
          <label class="flex items-center gap-2 cursor-pointer">
            <input v-model="form.remember" type="checkbox" class="rounded-sm bg-slate-950 border-slate-800 text-indigo-600 focus:ring-indigo-500" />
            <span>Ingat Sesi Saya</span>
          </label>
        </div>

        <button 
          type="submit" 
          :disabled="form.processing"
          class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-sm shadow-lg shadow-indigo-600/30 transition-all flex items-center justify-center gap-2 min-h-[48px] cursor-pointer"
        >
          <LogIn class="w-4 h-4" />
          <span>{{ form.processing ? 'Memverifikasi...' : 'Masuk Portal SaaS' }}</span>
        </button>
      </form>
    </div>
  </div>
</template>