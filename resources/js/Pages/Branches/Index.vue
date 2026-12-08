<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import BranchKPICards from '@/Components/Branches/BranchKPICards.vue';
import BranchTable from '@/Components/Branches/BranchTable.vue';
import BranchModal from '@/Components/Branches/BranchModal.vue';
import PlanUpgradeModal from '@/Components/Branches/PlanUpgradeModal.vue';
import { Store, Plus, Search, Sparkles, ArrowRight } from '@lucide/vue';

const props = defineProps({
  branches: {
    type: Array,
    default: () => [],
  },
  plan_info: {
    type: Object,
    default: () => ({}),
  },
  active_branch_id: {
    type: [Number, String],
    default: null,
  },
});

const searchQuery = ref('');
const showModal = ref(false);
const showUpgradeModal = ref(false);
const editingBranch = ref(null);

const filteredBranches = computed(() => {
  if (!searchQuery.value) return props.branches;
  const q = searchQuery.value.toLowerCase();
  return props.branches.filter((b) => 
    b.name?.toLowerCase().includes(q) ||
    b.slug?.toLowerCase().includes(q) ||
    b.address?.toLowerCase().includes(q) ||
    b.phone?.toLowerCase().includes(q)
  );
});

const openCreateModal = () => {
  editingBranch.value = null;
  showModal.value = true;
};

const openEditModal = (b) => {
  editingBranch.value = b;
  showModal.value = true;
};

const handleSwitchBranch = (branchId) => {
  router.post('/branches/switch', { branch_id: branchId }, { preserveScroll: true });
};
</script>

<template>
  <TenantLayout>
    <Head title="Manajemen Multi-Cabang" />

    <div class="space-y-6 w-full max-w-7xl mx-auto">
      <!-- Header & Action Button -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="text-lg sm:text-xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <Store class="w-5 h-5 text-indigo-600" />
            <span>Manajemen Cabang</span>
          </h1>
          <p class="text-xs text-slate-500 mt-1">Kelola direktori outlet cabang, penugasan staf, dan kuota paket SaaS Anda</p>
        </div>
        <div class="flex items-center gap-2.5">
          <button 
            @click="showUpgradeModal = true"
            class="h-11 px-4 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-xs sm:text-sm rounded-xl transition-all inline-flex items-center justify-center gap-2 cursor-pointer shrink-0"
          >
            <Sparkles class="w-4 h-4 text-indigo-600" />
            <span>Upgrade Kuota</span>
          </button>
          
          <button 
            v-if="plan_info.can_add"
            @click="openCreateModal"
            class="h-11 px-4 sm:px-5 bg-indigo-600 hover:bg-indigo-700 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs shadow-indigo-200 transition-all inline-flex items-center justify-center gap-2 cursor-pointer shrink-0"
          >
            <Plus class="w-4 h-4" />
            <span>Tambah Cabang Baru</span>
          </button>
          <button 
            v-else
            @click="showUpgradeModal = true"
            class="h-11 px-4 sm:px-5 bg-slate-900 hover:bg-slate-800 active:scale-98 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs transition-all inline-flex items-center justify-center gap-2 cursor-pointer shrink-0"
          >
            <Plus class="w-4 h-4 text-amber-400" />
            <span>Tambah Cabang Baru</span>
          </button>
        </div>
      </div>

      <!-- KPI Summary Cards (Identical Compact Rhythm to Customers & Staff) -->
      <BranchKPICards 
        :branches-count="branches.length" 
        :plan-info="plan_info" 
      />

      <!-- Quota Notice / SaaS Plan Widget -->
      <div 
        v-if="!plan_info.can_add" 
        class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs"
      >
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0">
            <Sparkles class="w-4 h-4 text-amber-300" />
          </div>
          <div>
            <div class="text-xs font-bold text-slate-900 flex items-center gap-2">
              <span>Batas Kuota Cabang Tercapai (Paket {{ plan_info.plan?.toUpperCase() }})</span>
              <span class="px-2 py-0.2 rounded-full text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                Maks. {{ plan_info.max_branches }} Cabang
              </span>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5">
              Anda telah menggunakan {{ plan_info.active_count }} dari {{ plan_info.max_branches }} kuota cabang. Upgrade ke Paket Bisnis untuk membuka hingga 5 cabang.
            </p>
          </div>
        </div>
        <button 
          @click="showUpgradeModal = true" 
          class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95 shrink-0 cursor-pointer"
        >
          <span>Tingkatkan Kuota Outlet</span>
          <ArrowRight class="w-3.5 h-3.5" />
        </button>
      </div>

      <!-- Realtime Search Bar -->
      <div class="bg-white p-3 rounded-xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5" />
          <input 
            v-model="searchQuery"
            type="text" 
            placeholder="Cari nama cabang outlet, alamat, atau no. telepon/WA..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 min-h-[40px]"
          />
        </div>
      </div>

      <!-- Branch Data Table Component -->
      <BranchTable 
        :branches="filteredBranches"
        :active-branch-id="active_branch_id"
        @switch="handleSwitchBranch"
        @edit="openEditModal"
      />
    </div>

    <!-- Modal Form Tambah / Edit Cabang -->
    <BranchModal 
      :show="showModal" 
      :branch="editingBranch" 
      @close="showModal = false" 
    />

    <!-- Modal Upgrade Kuota SaaS -->
    <PlanUpgradeModal 
      :show="showUpgradeModal"
      :current-plan="plan_info.plan"
      :current-usage="plan_info.active_count"
      :max-branches="plan_info.max_branches"
      @close="showUpgradeModal = false"
    />
  </TenantLayout>
</template>