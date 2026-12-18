<script setup>
import { Store, MapPin, Users, ArrowRightLeft, Check, Edit3 } from '@lucide/vue';
import { AppBadge, AppDataTable } from '@/Components/UI';
import WhatsAppIcon from '@/Components/Icons/WhatsAppIcon.vue';
import { formatPhone } from '@/utils/formatters';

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

const emit = defineEmits(['switch', 'edit']);

const columns = [
  { key: 'name', label: 'Cabang Outlet' },
  { key: 'phone', label: 'No. WhatsApp' },
  { key: 'address', label: 'Alamat Lokasi' },
  { key: 'staff', label: 'Karyawan', align: 'center' },
  { key: 'status', label: 'Status', align: 'center' },
  { key: 'actions', label: 'Aksi', align: 'right' },
];

const getWaLink = (phone) => {
  if (!phone) return '#';
  const clean = phone.replace(/[^0-9]/g, '');
  const normalized = clean.startsWith('0') ? '62' + clean.slice(1) : (clean.startsWith('8') ? '62' + clean : clean);
  return `https://wa.me/${normalized}`;
};
</script>

<template>
  <AppDataTable
    :columns="columns"
    :rows="branches"
    empty-title="Tidak ada cabang ditemukan"
    empty-description="Coba sesuaikan kata kunci pencarian Anda."
  >
    <template #cell-name="{ row: b }">
      <div class="flex items-center gap-3">
        <div
          class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
          :class="b.id === activeBranchId ? 'bg-indigo-600 text-white shadow-xs' : 'bg-indigo-50 text-indigo-600'"
        >
          <Store class="w-4.5 h-4.5" />
        </div>
        <div>
          <div class="font-semibold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5 flex-wrap">
            <span>{{ b.name }}</span>
            <AppBadge v-if="b.id === activeBranchId" variant="indigo" size="sm" dot pulse>
              Outlet Aktif
            </AppBadge>
          </div>
          <div class="text-[10px] text-slate-400 font-normal tabular-nums">ID: #{{ b.id }}</div>
        </div>
      </div>
    </template>

    <template #cell-phone="{ row: b }">
      <div class="flex items-center gap-2 whitespace-nowrap">
        <span class="font-medium text-slate-700 text-xs sm:text-sm tabular-nums">
          {{ b.phone ? formatPhone(b.phone) : '-' }}
        </span>
        <a
          v-if="b.phone && b.phone !== '0'"
          :href="getWaLink(b.phone)"
          target="_blank"
          class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:scale-105 transition-all inline-flex items-center justify-center shrink-0"
          title="Chat WhatsApp Cabang"
        >
          <WhatsAppIcon className="w-3.5 h-3.5 fill-emerald-600" />
        </a>
      </div>
    </template>

    <template #cell-address="{ row: b }">
      <div class="flex items-center gap-1.5 text-slate-500 max-w-xs">
        <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
        <span class="truncate">{{ b.address || '-' }}</span>
      </div>
    </template>

    <template #cell-staff="{ row: b }">
      <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 text-xs px-2.5 py-1 rounded-lg bg-slate-100 tabular-nums whitespace-nowrap">
        <Users class="w-3.5 h-3.5 text-slate-400 shrink-0" />
        <span>{{ b.staff_count || 0 }} Orang</span>
      </span>
    </template>

    <template #cell-status="{ row: b }">
      <AppBadge :variant="b.is_active ? 'emerald' : 'slate'" size="sm" dot>
        {{ b.is_active ? 'Aktif' : 'Nonaktif' }}
      </AppBadge>
    </template>

    <template #cell-actions="{ row: b }">
      <div class="inline-flex items-center gap-1.5">
        <span
          v-if="b.id === activeBranchId"
          class="h-8 sm:h-9 px-2.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-semibold inline-flex items-center gap-1 select-none whitespace-nowrap"
        >
          <Check class="w-3.5 h-3.5" />
          <span>Dipakai</span>
        </span>
        <button
          v-else
          type="button"
          @click="emit('switch', b.id)"
          class="h-8 sm:h-9 px-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-semibold transition-all inline-flex items-center gap-1 cursor-pointer"
        >
          <ArrowRightLeft class="w-3.5 h-3.5 text-indigo-500" />
          <span>Buka</span>
        </button>
        <button
          type="button"
          @click="emit('edit', b)"
          class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-400 hover:text-amber-600 hover:bg-amber-50 hover:border-amber-200 transition-all cursor-pointer inline-flex items-center justify-center"
          title="Edit Cabang"
        >
          <Edit3 class="w-4 h-4" />
        </button>
      </div>
    </template>
  </AppDataTable>
</template>
