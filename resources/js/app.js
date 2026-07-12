const sidebar = document.getElementById('app-sidebar');
const backdrop = document.getElementById('sidebar-backdrop');

const openSidebar = () => {
    sidebar?.classList.remove('-translate-x-full');
    backdrop?.classList.remove('hidden');
};

const closeSidebar = () => {
    sidebar?.classList.add('-translate-x-full');
    backdrop?.classList.add('hidden');
};

document.querySelectorAll('[data-sidebar-open]').forEach((button) => {
    button.addEventListener('click', openSidebar);
});

document.querySelectorAll('[data-sidebar-close]').forEach((button) => {
    button.addEventListener('click', closeSidebar);
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) {
        return;
    }

    const form = event.target;
    const submitter = event.submitter instanceof HTMLButtonElement ? event.submitter : null;
    const buttons = submitter ? [submitter] : Array.from(form.querySelectorAll('button[type="submit"]'));

    form.setAttribute('aria-busy', 'true');

    buttons.forEach((button) => {
        if (button.dataset.noLoading === 'true') {
            return;
        }

        button.disabled = true;
        button.dataset.originalHtml = button.innerHTML;
        button.classList.add('is-loading');
        button.innerHTML = `
            <span class="action-spinner" aria-hidden="true"></span>
            <span>${escapeHtml(button.dataset.loadingLabel || 'Memproses...')}</span>
        `;
    });
});

const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const escapeHtml = (value) =>
    String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

document.querySelectorAll('[data-transaction-cart-form]').forEach((form) => {
    const customerData = JSON.parse(form.dataset.customers ?? '{}');
    const packageData = JSON.parse(form.dataset.packages ?? '{}');
    const initialCart = JSON.parse(form.dataset.initialCart ?? '[]');
    const customerSelect = form.querySelector('[data-cart-customer]');
    const categorySelect = form.querySelector('[data-cart-category]');
    const serviceTypeSelect = form.querySelector('[data-cart-service-type]');
    const packageSelect = form.querySelector('[data-cart-package]');
    const qtyInput = form.querySelector('[data-cart-qty]');
    const notesInput = form.querySelector('[data-cart-notes]');
    const addButton = form.querySelector('[data-cart-add]');
    const memberPoints = form.querySelector('[data-cart-member-points]');
    const hiddenInputs = form.querySelector('[data-cart-hidden-inputs]');
    const tableBody = form.querySelector('[data-cart-table-body]');
    const cardList = form.querySelector('[data-cart-card-list]');
    const packagePreview = form.querySelector('[data-cart-package-preview]');
    const grandTotalTargets = form.querySelectorAll('[data-cart-grand-total]');
    const cartCountTargets = form.querySelectorAll('[data-cart-count]');
    let recentlyAddedIndex = null;
    let cart = initialCart
        .filter((item) => packageData[String(item.packageId)])
        .map((item) => ({
            packageId: String(item.packageId),
            qty: Number.parseFloat(item.qty) || 0,
            notes: String(item.notes ?? ''),
        }))
        .filter((item) => item.qty > 0);

    const lineSubtotal = (item) => {
        const selectedPackage = packageData[item.packageId];

        return selectedPackage ? Math.round(Number(selectedPackage.price) * item.qty) : 0;
    };

    const pulseFieldError = (field) => {
        if (!field) {
            return;
        }

        field.classList.remove('cart-field-error');
        window.requestAnimationFrame(() => {
            field.classList.add('cart-field-error');
            window.setTimeout(() => field.classList.remove('cart-field-error'), 450);
        });
    };

    const renderHiddenInputs = () => {
        if (!hiddenInputs) {
            return;
        }

        hiddenInputs.innerHTML = cart
            .map(
                (item, index) => `
                    <input type="hidden" name="items[${index}][laundry_package_id]" value="${escapeHtml(item.packageId)}">
                    <input type="hidden" name="items[${index}][qty]" value="${escapeHtml(item.qty)}">
                    <input type="hidden" name="items[${index}][customer_notes]" value="${escapeHtml(item.notes)}">
                `,
            )
            .join('');
    };

    const renderCart = () => {
        const grandTotal = cart.reduce((total, item) => total + lineSubtotal(item), 0);

        renderHiddenInputs();

        grandTotalTargets.forEach((target) => {
            target.textContent = currencyFormatter.format(grandTotal);
            target.classList.remove('cart-total-pulse');
            window.requestAnimationFrame(() => target.classList.add('cart-total-pulse'));
        });

        cartCountTargets.forEach((target) => {
            target.textContent = cart.length;
        });

        if (tableBody) {
            tableBody.innerHTML =
                cart.length === 0
                    ? '<tr><td colspan="6" class="bg-slate-100 px-4 py-8 text-center text-sm text-slate-500">Keranjang Masih Kosong</td></tr>'
                    : cart
                          .map((item, index) => {
                              const selectedPackage = packageData[item.packageId];

                              return `
                                <tr>
                                    <td class="px-4 py-4 text-sm font-semibold text-slate-700">${index + 1}</td>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-slate-950">${escapeHtml(selectedPackage.name)}</p>
                                        <p class="mt-1 text-sm text-slate-500">${escapeHtml(selectedPackage.category)} / ${escapeHtml(selectedPackage.serviceType)}</p>
                                        ${
                                            item.notes
                                                ? `<p class="mt-1 text-sm text-slate-500">${escapeHtml(item.notes)}</p>`
                                                : ''
                                        }
                                    </td>
                                    <td class="px-4 py-4 text-sm text-slate-700">${currencyFormatter.format(selectedPackage.price)}</td>
                                    <td class="px-4 py-4 text-sm text-slate-700">${item.qty} ${escapeHtml(selectedPackage.unitCode ?? selectedPackage.unit ?? '')}</td>
                                    <td class="px-4 py-4 text-sm font-semibold text-slate-950">${currencyFormatter.format(lineSubtotal(item))}</td>
                                    <td class="px-4 py-4 text-right">
                                        <button type="button" data-cart-remove="${index}" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-100">Hapus</button>
                                    </td>
                                </tr>
                            `;
                          })
                          .join('');
        }

        if (cardList) {
            cardList.innerHTML =
                cart.length === 0
                    ? '<div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">Keranjang masih kosong.</div>'
                    : cart
                          .map((item, index) => {
                              const selectedPackage = packageData[item.packageId];

                              return `
                                <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm ${index === recentlyAddedIndex ? 'cart-item-enter' : ''}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="truncate font-semibold text-slate-950">${escapeHtml(selectedPackage.name)}</h3>
                                            <p class="mt-1 text-sm text-slate-500">${escapeHtml(selectedPackage.category)} / ${escapeHtml(selectedPackage.serviceType)}</p>
                                        </div>
                                        <button type="button" data-cart-remove="${index}" class="shrink-0 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-100">Hapus</button>
                                    </div>
                                    <div class="mt-4 grid grid-cols-3 gap-2 text-sm">
                                        <div class="rounded-lg bg-slate-50 p-3">
                                            <p class="text-xs text-slate-500">Harga</p>
                                            <p class="mt-1 font-semibold">${currencyFormatter.format(selectedPackage.price)}</p>
                                        </div>
                                        <div class="rounded-lg bg-slate-50 p-3">
                                            <p class="text-xs text-slate-500">Qty</p>
                                            <p class="mt-1 font-semibold">${item.qty} ${escapeHtml(selectedPackage.unitCode ?? selectedPackage.unit ?? '')}</p>
                                        </div>
                                        <div class="rounded-lg bg-slate-50 p-3">
                                            <p class="text-xs text-slate-500">Subtotal</p>
                                            <p class="mt-1 font-semibold">${currencyFormatter.format(lineSubtotal(item))}</p>
                                        </div>
                                    </div>
                                    ${
                                        item.notes
                                            ? `<p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">${escapeHtml(item.notes)}</p>`
                                            : ''
                                    }
                                </article>
                            `;
                          })
                          .join('');
        }

        if (recentlyAddedIndex !== null) {
            window.setTimeout(() => {
                recentlyAddedIndex = null;
            }, 450);
        }
    };

    const filterPackages = () => {
        const categoryId = categorySelect?.value ?? '';
        const serviceTypeId = serviceTypeSelect?.value ?? '';
        let selectedStillVisible = false;

        packageSelect?.querySelectorAll('option').forEach((option) => {
            if (!option.value) {
                return;
            }

            const visible =
                (!categoryId || option.dataset.categoryId === categoryId) &&
                (!serviceTypeId || option.dataset.serviceTypeId === serviceTypeId);

            option.hidden = !visible;

            if (visible && option.selected) {
                selectedStillVisible = true;
            }
        });

        if (packageSelect && packageSelect.value && !selectedStillVisible) {
            packageSelect.value = '';
        }
    };

    const updateMemberPoints = () => {
        if (!memberPoints) {
            return;
        }

        const selectedCustomer = customerData[customerSelect?.value ?? ''];

        if (!selectedCustomer) {
            memberPoints.textContent = 'Pilih pelanggan untuk melihat info poin member.';
            return;
        }

        memberPoints.textContent = `${selectedCustomer.name} memiliki ${selectedCustomer.points} poin member.`;
    };

    const updatePackagePreview = () => {
        if (!packagePreview) {
            return;
        }

        const selectedPackage = packageData[packageSelect?.value ?? ''];

        if (!selectedPackage) {
            packagePreview.textContent = 'Pilih paket untuk melihat harga.';
            return;
        }

        packagePreview.innerHTML = `
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-slate-950">${escapeHtml(selectedPackage.name)}</p>
                    <p class="mt-1 text-sm text-slate-500">${escapeHtml(selectedPackage.category)} / ${escapeHtml(selectedPackage.serviceType)}</p>
                </div>
                <p class="text-sm font-semibold text-blue-800">${currencyFormatter.format(selectedPackage.price)} / ${escapeHtml(selectedPackage.unitCode ?? selectedPackage.unit ?? 'unit')}</p>
            </div>
        `;
    };

    addButton?.addEventListener('click', () => {
        const packageId = packageSelect?.value ?? '';
        const selectedPackage = packageData[packageId];
        const qty = Number.parseFloat(qtyInput?.value ?? '0') || 0;

        if (!selectedPackage || qty <= 0) {
            const invalidField = !selectedPackage ? packageSelect : qtyInput;

            pulseFieldError(invalidField);
            invalidField?.focus();
            return;
        }

        cart.push({
            packageId,
            qty,
            notes: String(notesInput?.value ?? '').trim(),
        });
        recentlyAddedIndex = cart.length - 1;

        if (packageSelect) {
            packageSelect.value = '';
        }

        if (qtyInput) {
            qtyInput.value = '';
        }

        if (notesInput) {
            notesInput.value = '';
        }

        renderCart();
        updatePackagePreview();

        if (addButton) {
            addButton.classList.remove('cart-add-success');
            window.requestAnimationFrame(() => addButton.classList.add('cart-add-success'));
        }
    });

    form.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-cart-remove]');

        if (!removeButton) {
            return;
        }

        cart = cart.filter((_, index) => index !== Number(removeButton.dataset.cartRemove));
        renderCart();
    });

    categorySelect?.addEventListener('change', filterPackages);
    serviceTypeSelect?.addEventListener('change', filterPackages);
    customerSelect?.addEventListener('change', updateMemberPoints);
    packageSelect?.addEventListener('change', updatePackagePreview);

    filterPackages();
    updateMemberPoints();
    updatePackagePreview();
    renderCart();
});
