<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { KeyRound, X, Eye, EyeOff, Check, Lock } from '@lucide/vue';

defineProps({
  show: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close']);

const showCurrentPass = ref(false);
const showNewPass = ref(false);
const showConfirmPass = ref(false);

const form = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const submit = () => {
  form.put('/profile/password', {
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
      emit('close');
    },
  });
};

const handleClose = () => {
  form.reset();
  form.clearErrors();
  emit('close');
};
</script>

<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs animate-in fade-in duration-150"
    >
      <div
        class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-100 flex flex-col relative animate-in zoom-in-95 duration-150"
      >
        <!-- Close Button -->
        <button
          type="button"
          @click="handleClose"
          class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-100 transition-colors cursor-pointer"
        >
          <X class="w-4 h-4" />
        </button>

        <!-- Header -->
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-100">
            <KeyRound class="w-5 h-5 stroke-[2.2]" />
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-semibold text-slate-800">Ubah Password</h3>
            <p class="text-xs text-slate-500 font-medium">Perbarui kata sandi akun Anda</p>
          </div>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit" class="space-y-3.5">
          <!-- Password Saat Ini -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Password Saat Ini</label>
            <div class="relative">
              <input
                v-model="form.current_password"
                :type="showCurrentPass ? 'text' : 'password'"
                placeholder="Masukkan password saat ini"
                class="w-full px-3 py-2.5 rounded-xl border text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all pr-10"
                :class="form.errors.current_password ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200'"
                required
              />
              <button
                type="button"
                @click="showCurrentPass = !showCurrentPass"
                class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                <EyeOff v-if="showCurrentPass" class="w-4 h-4" />
                <Eye v-else class="w-4 h-4" />
              </button>
            </div>
            <p v-if="form.errors.current_password" class="text-[11px] text-rose-500 font-medium mt-1">
              {{ form.errors.current_password }}
            </p>
          </div>

          <!-- Password Baru -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru</label>
            <div class="relative">
              <input
                v-model="form.password"
                :type="showNewPass ? 'text' : 'password'"
                placeholder="Minimal 6 karakter"
                class="w-full px-3 py-2.5 rounded-xl border text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all pr-10"
                :class="form.errors.password ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200'"
                required
              />
              <button
                type="button"
                @click="showNewPass = !showNewPass"
                class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                <EyeOff v-if="showNewPass" class="w-4 h-4" />
                <Eye v-else class="w-4 h-4" />
              </button>
            </div>
            <p v-if="form.errors.password" class="text-[11px] text-rose-500 font-medium mt-1">
              {{ form.errors.password }}
            </p>
          </div>

          <!-- Konfirmasi Password Baru -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Ulangi Password Baru</label>
            <div class="relative">
              <input
                v-model="form.password_confirmation"
                :type="showConfirmPass ? 'text' : 'password'"
                placeholder="Ketik ulang password baru"
                class="w-full px-3 py-2.5 rounded-xl border text-xs focus:ring-2 focus:ring-indigo-500 focus:outline-none transition-all pr-10"
                :class="form.errors.password_confirmation ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200'"
                required
              />
              <button
                type="button"
                @click="showConfirmPass = !showConfirmPass"
                class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
              >
                <EyeOff v-if="showConfirmPass" class="w-4 h-4" />
                <Eye v-else class="w-4 h-4" />
              </button>
            </div>
          </div>

          <!-- Buttons -->
          <div class="grid grid-cols-2 gap-2.5 pt-2">
            <button
              type="button"
              @click="handleClose"
              class="h-11 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 active:scale-95 transition-all cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="form.processing"
              class="h-11 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white font-bold text-xs shadow-md shadow-indigo-200 active:scale-95 transition-all cursor-pointer flex items-center justify-center gap-1.5"
            >
              <Check class="w-4 h-4" />
              <span>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
