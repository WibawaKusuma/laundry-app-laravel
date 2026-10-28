import { ref, computed, watch } from 'vue';

const items = ref([]);
const customer = ref({
  id: null,
  name: 'Pelanggan Umum',
  phone: '',
  type: 'umum',
  member_points: 0,
});
const useReward = ref(false);
const notes = ref('');
const isCalculating = ref(false);

const liveCalculation = ref({
  subtotal_normal: 0,
  discount_total: 0,
  grand_total: 0,
  benefit_type: null,
  benefit_description: null,
  reward_points_used: 0,
  can_earn_points: false,
});

let debounceTimer = null;

const isFootwearItem = (pkg) => {
  const catName = (pkg.category?.name || pkg.category_name || '').toLowerCase();
  const pkgName = (pkg.name || '').toLowerCase();
  const unitName = (pkg.unit?.name || pkg.unit_name || '').toLowerCase();
  return catName.includes('sepatu') || pkgName.includes('sepatu') || unitName.includes('pasang');
};

const runLiveCalculation = async () => {
  if (items.value.length === 0) {
    liveCalculation.value = {
      subtotal_normal: 0,
      discount_total: 0,
      grand_total: 0,
      benefit_type: null,
      benefit_description: null,
      reward_points_used: 0,
      can_earn_points: false,
    };
    return;
  }

  isCalculating.value = true;
  try {
    const payloadItems = items.value.map(i => ({
      package_id: i.package.id,
      name: i.package.name,
      price: i.price,
      qty: i.qty,
      unit_name: i.package.unit?.name || i.package.unit_name || 'Item',
      category_name: i.package.category?.name || i.package.category_name || 'Layanan',
    }));

    const response = await fetch('/pos/calculate', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({
        items: payloadItems,
        customer_id: customer.value.id,
        use_reward: useReward.value,
      }),
    });

    if (response.ok) {
      const data = await response.json();
      liveCalculation.value = data;
    }
  } catch (err) {
    console.error('Error in live calculation:', err);
  } finally {
    isCalculating.value = false;
  }
};

const triggerDebouncedCalculation = () => {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    runLiveCalculation();
  }, 150);
};

// Auto-recalculate whenever items or useReward or customer changes
watch(items, () => triggerDebouncedCalculation(), { deep: true });
watch(useReward, () => triggerDebouncedCalculation());
watch(() => customer.value.id, () => {
  // If customer doesn't have enough points, reset useReward
  if ((customer.value.member_points || 0) < 8) {
    useReward.value = false;
  }
  triggerDebouncedCalculation();
});

export function useCart() {
  const hasFootwear = computed(() => items.value.some(i => isFootwearItem(i.package)));
  const hasGarment = computed(() => items.value.some(i => !isFootwearItem(i.package)));
  const hasFootwearConflict = computed(() => hasFootwear.value && hasGarment.value);

  const localSubtotal = computed(() => {
    return items.value.reduce((acc, item) => acc + (Number(item.price) * Number(item.qty)), 0);
  });

  const subtotalNormal = computed(() => {
    return liveCalculation.value.subtotal_normal || localSubtotal.value;
  });

  const discountTotal = computed(() => {
    return liveCalculation.value.discount_total || 0;
  });

  const grandTotal = computed(() => {
    return (liveCalculation.value.grand_total > 0) ? liveCalculation.value.grand_total : subtotalNormal.value;
  });

  const benefitDescription = computed(() => {
    return liveCalculation.value.benefit_description;
  });

  const benefitType = computed(() => {
    return liveCalculation.value.benefit_type;
  });

  const totalQty = computed(() => items.value.reduce((acc, item) => acc + Number(item.qty), 0));
  const totalPieces = computed(() => items.value.reduce((acc, item) => acc + (parseInt(item.piece_count, 10) || 0), 0));

  const canClaimReward = computed(() => {
    const isMitra = (customer.value.type || 'umum') === 'mitra';
    const hasEnoughPoints = (customer.value.member_points || 0) >= 8;
    const hasKiloan = items.value.some(i => {
      const u = (i.package.unit?.name || i.package.unit_name || '').toLowerCase();
      const n = (i.package.name || '').toLowerCase();
      return u.includes('kg') && n.includes('cuci komplit') && !n.includes('express');
    });
    return !isMitra && hasEnoughPoints && hasKiloan;
  });

  const addItem = (pkg, qty = 1, itemNotes = '', pieceCount = 0) => {
    const isNewFootwear = isFootwearItem(pkg);

    if (isNewFootwear && hasGarment.value) {
      throw new Error('Nota alas kaki/sepatu wajib dibuat terpisah dan tidak boleh dicampur dengan pakaian/kiloan!');
    }
    if (!isNewFootwear && hasFootwear.value) {
      throw new Error('Nota pakaian/kiloan tidak boleh dicampur dengan sepatu!');
    }

    const existingIndex = items.value.findIndex(i => i.package.id === pkg.id);
    if (existingIndex > -1) {
      items.value[existingIndex].qty = Number(items.value[existingIndex].qty) + Number(qty);
      items.value[existingIndex].piece_count = (parseInt(items.value[existingIndex].piece_count, 10) || 0) + (parseInt(pieceCount, 10) || 0);
    } else {
      items.value.push({
        package: pkg,
        qty: Number(qty),
        piece_count: parseInt(pieceCount, 10) || 0,
        price: Number(pkg.price),
        notes: itemNotes,
        is_footwear: isNewFootwear,
      });
    }
  };

  const removeItem = (index) => {
    if (index >= 0 && index < items.value.length) items.value.splice(index, 1);
  };

  const restoreItem = (index, item) => {
    if (!item) return;
    const targetIdx = Math.min(Math.max(0, index), items.value.length);
    items.value.splice(targetIdx, 0, item);
  };

  const updateItem = (index, { qty, piece_count, notes: itemNotes }) => {
    if (index >= 0 && index < items.value.length) {
      const val = Number(qty);
      if (val <= 0) {
        items.value.splice(index, 1);
      } else {
        items.value[index].qty = val;
        if (piece_count !== undefined) items.value[index].piece_count = parseInt(piece_count, 10) || 0;
        if (itemNotes !== undefined) items.value[index].notes = itemNotes;
      }
    }
  };

  const updateQty = (index, qty) => updateItem(index, { qty });

  const setCustomer = (custData) => {
    customer.value = {
      id: custData.id || null,
      name: custData.name || 'Pelanggan Umum',
      phone: custData.phone || '',
      type: custData.customer_type || custData.type || 'umum',
      member_points: Number(custData.member_points || 0),
    };
  };

  const resetCustomer = () => {
    customer.value = {
      id: null,
      name: 'Pelanggan Umum',
      phone: '',
      type: 'umum',
      member_points: 0,
    };
    useReward.value = false;
  };

  const clearCart = () => {
    items.value = [];
    notes.value = '';
    resetCustomer();
  };

  return {
    items,
    customer,
    useReward,
    notes,
    isCalculating,
    subtotalNormal,
    discountTotal,
    grandTotal,
    benefitDescription,
    benefitType,
    totalQty,
    totalPieces,
    canClaimReward,
    hasFootwear,
    hasGarment,
    hasFootwearConflict,
    addItem,
    updateItem,
    removeItem,
    restoreItem,
    updateQty,
    setCustomer,
    resetCustomer,
    clearCart,
    refreshCalculation: runLiveCalculation,
  };
}