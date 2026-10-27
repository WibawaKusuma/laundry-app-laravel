<script setup>
import { Store, MapPin, Users, ArrowRightLeft, Check, Edit3 } from '@lucide/vue';
import WhatsAppIcon from '@/Components/Icons/WhatsAppIcon.vue';

defineProps({
  branches: {
    type: Array,
    default: () => [],
  },
  activeBranchId: {
    type: [Number, String],
    default: null,
  },
});

defineEmits(['switch', 'edit']);

const getWaLink = (phone) => {
  if (!phone) return '#';
  const clean = phone.replace(/[^0-9]/g, '');
  const normalized = clean.startsWith('0') ? '62' + clean.slice(1) : (clean.startsWith('8') ? '62' + clean : clean);
  return `https://wa.me/${normalized}`;
};
</script>

<template>
  <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
          <tr>
            <th class="p-4">Cabang Outlet</th>
            <th class="p-4">No. WhatsApp</th>
            <th class="p-4">Alamat Lokasi</th>
            <th class="p-4 text-center">Karyawan</th>
            <th class="p-4 text-center">Status</th>
            <th class="p-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-medium">
          <tr v-for="b in branches" :key="b.id" class="hover:bg-slate-50/70 transition-colors">
            <!-- Name & Slug -->
            <td class="p-4">
              <div class="flex items-center gap-3">
                <div 
                  class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                  :class="b.id === activeBranchId ? 'bg-indigo-600 text-white shadow-xs' : 'bg-indigo-50 text-indigo-600'"
                >
                  <Store class="w-4.5 h-4.5" />
                </div>
                <div>
                  <div class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                    <span>{{ b.name }}</span>
                    <span 
                      v-if="b.id === activeBranchId" 
                      class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center gap-1"
                    >
                      <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-pulse"></span>
                      Outlet Aktif
                    </span>
                  </div>
                  <div class="text-[10px] font-mono text-slate-400">/{{ b.slug }}</div>
                </div>
              </div>
            </td>

            <!-- WhatsApp -->
            <td class="p-4">
              <div class="flex items-center gap-2">
                <span class="font-semibold text-slate-700">{{ b.phone || '-' }}</span>
                <a 
                  v-if="b.phone && b.phone !== '0'"
                  :href="getWaLink(b.phone)" 
                  target="_blank" 
                  class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:scale-105 transition-all inline-flex items-center justify-center"
                  title="Chat WhatsApp Cabang"
                >
                  <WhatsAppIcon className="w-3.5 h-3.5 fill-emerald-600" />
                </a>
              </div>
            </td>

            <!-- Address -->
            <td class="p-4 text-slate-500 max-w-xs truncate">
              <div class="flex items-center gap-1.5">
                <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                <span class="truncate">{{ b.address || '-' }}</span>
              </div>
            </td>

            <!-- Staff Count -->
            <td class="p-4 text-center">
              <span class="inline-flex items-center gap-1.5 font-bold text-slate-700 text-xs px-2.5 py-1 rounded-lg bg-slate-100">
                <Users class="w-3.5 h-3.5 text-slate-400" />
                {{ b.staff_count || 0 }} Orang
              </span>
            </td>

            <!-- Status -->
            <td class="p-4 text-center">
              <span 
                class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                :class="b.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
              >
                {{ b.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>

            <!-- Actions -->
            <td class="p-4 text-right">
              <div class="inline-flex items-center gap-1.5">
                <span 
                  v-if="b.id === activeBranchId" 
                  class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-bold inline-flex items-center gap-1 select-none"
                >
                  <Check class="w-3.5 h-3.5" />
                  <span>Aktif</span>
                </span>
                <button 
                  v-else
                  @click="$emit('switch', b.id)" 
                  class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold transition-all inline-flex items-center gap-1 cursor-pointer"
                >
                  <ArrowRightLeft class="w-3.5 h-3.5 text-indigo-500" />
                  <span>Buka</span>
                </button>
                <button 
                  @click="$emit('edit', b)" 
                  class="p-2 text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded-xl transition-colors cursor-pointer inline-flex items-center justify-center min-h-[36px] min-w-[36px]"
                  title="Edit Cabang"
                >
                  <Edit3 class="w-4 h-4" />
                </button>
              </div>
            </td>
          </tr>

          <tr v-if="branches.length === 0">
            <td colspan="6" class="p-8 text-center text-slate-400">
              <Store class="w-8 h-8 mx-auto text-slate-300 mb-2" />
              <p class="font-bold text-xs text-slate-600">Tidak ada cabang ditemukan</p>
              <p class="text-[11px] mt-0.5">Coba sesuaikan kata kunci pencarian Anda.</p>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
