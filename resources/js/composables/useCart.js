import { ref, computed } from 'vue';

const items = ref([]);
const customer = ref({
  id: null,
  name: 'Pelanggan Umum',
  phone: '',
  type: 'umum',
  member_points: 0,
});
const notes = ref('');

export function useCart() {
  const isFootwearItem = (pkg) => {
    const catName = (pkg.category?.name || pkg.category_name || '').toLowerCase();
    const pkgName = (pkg.name || '').toLowerCase();
    return catName.includes('sepatu') || pkgName.includes('sepatu') || catName.includes('footwear');
  };

  const hasFootwear = computed(() => items.value.some(i => isFootwearItem(i.package)));
  const hasGarment = computed(() => items.value.some(i => !isFootwearItem(i.package)));
  const hasFootwearConflict = computed(() => hasFootwear.value && hasGarment.value);

  const subtotal = computed(() => {
    return items.value.reduce((acc, item) => acc + (Number(item.price) * Number(item.qty)), 0);
  });

  const totalQty = computed(() => {
    return items.value.reduce((acc, item) => acc + Number(item.qty), 0);
  });

  const addItem = (pkg, qty = 1, itemNotes = '') => {
    const isNewFootwear = isFootwearItem(pkg);

    // Business Invariant: Strictly no mixing footwear and garments
    if (isNewFootwear && hasGarment.value) {
      throw new Error('Nota sepatu wajib terpisah dari pakaian/kiloan!');
    }
    if (!isNewFootwear && hasFootwear.value) {
      throw new Error('Nota pakaian/kiloan tidak boleh dicampur dengan sepatu!');
    }

    const existingIndex = items.value.findIndex(i => i.package.id === pkg.id);
    if (existingIndex > -1) {
      items.value[existingIndex].qty = Number(items.value[existingIndex].qty) + Number(qty);
    } else {
      items.value.push({
        package: pkg,
        qty: Number(qty),
        price: Number(pkg.price),
        notes: itemNotes,
        is_footwear: isNewFootwear,
      });
    }
  };

  const removeItem = (index) => {
    if (index >= 0 && index < items.value.length) {
      items.value.splice(index, 1);
    }
  };

  const updateQty = (index, qty) => {
    if (index >= 0 && index < items.value.length) {
      const val = Number(qty);
      if (val <= 0) {
        items.value.splice(index, 1);
      } else {
        items.value[index].qty = val;
      }
    }
  };

  const setCustomer = (custData) => {
    customer.value = {
      id: custData.id || null,
      name: custData.name || 'Pelanggan Umum',
      phone: custData.phone || '',
      type: custData.type || 'umum',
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
  };

  const clearCart = () => {
    items.value = [];
    notes.value = '';
    resetCustomer();
  };

  return {
    items,
    customer,
    notes,
    subtotal,
    totalQty,
    hasFootwear,
    hasGarment,
    hasFootwearConflict,
    addItem,
    removeItem,
    updateQty,
    setCustomer,
    resetCustomer,
    clearCart,
  };
}