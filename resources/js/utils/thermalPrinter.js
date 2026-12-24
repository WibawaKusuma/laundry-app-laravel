import { useToast } from '@/composables/useToast';
import { escapeHtml } from '@/utils/formatters';

/**
 * Dedicated Thermal Receipt Printer Helper
 * Uses an isolated hidden iframe to guarantee 100% reliable 1-page 58mm/80mm thermal receipt printing,
 * avoiding any layout bleed or blank pages from the main Vue application tree.
 */
export function printThermalReceipt(orderData, configs = {}, activeBranch = {}, cashierName = 'Kasir') {
  if (!orderData || !orderData.transaction) {
    useToast().error('Data transaksi tidak ditemukan untuk dicetak.');
    return;
  }

  const trx = orderData.transaction;
  const details = orderData.details || [];
  const customer = orderData.customer || {};
  const cfg = orderData.configs || configs || {};
  const branch = activeBranch || {};

  const formatNumber = (val) => new Intl.NumberFormat('id-ID').format(val || 0);
  const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
  
  const formatDate = (val) => {
    if (!val) return '-';
    const d = new Date(val);
    return d.toLocaleDateString('id-ID', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const formatQty = (val) => {
    const num = Number(val);
    return Number.isInteger(num) ? num : num.toFixed(2);
  };

  const storeName = cfg.company_name || 'SMART LAUNDRY';
  const storeTagline = cfg.company_tagline ? `<div class="italic">${escapeHtml(cfg.company_tagline)}</div>` : '';
  const storeAddress = (branch.address || cfg.company_address) ? `<div>${escapeHtml(branch.address || cfg.company_address)}</div>` : '';
  const storePhone = (branch.phone || cfg.company_phone) ? `<div>Telp: ${escapeHtml(branch.phone || cfg.company_phone)}</div>` : '';

  let itemsHtml = '';
  details.forEach(item => {
    const name = item.package_name || item.name || 'Layanan';
    const qty = formatQty(item.qty);
    const unit = item.unit_name || 'kg';
    const price = formatNumber(item.price);
    const subtotal = formatNumber(item.subtotal);
    const pcs = item.piece_count ? ` (${escapeHtml(item.piece_count)} pcs)` : '';
    const notes = item.customer_notes ? `<div style="font-size: 9px; font-style: italic; color: #444;">Catatan: ${escapeHtml(item.customer_notes)}</div>` : '';
    itemsHtml += `
      <div style="margin-bottom: 4px;">
        <div style="font-weight: bold;">${escapeHtml(name)}${pcs}</div>
        <div style="display: flex; justify-content: space-between;">
          <span>${qty} ${escapeHtml(unit)} x ${price}</span>
          <span>Rp ${subtotal}</span>
        </div>
        ${notes}
      </div>
    `;
  });

  const discountHtml = Number(trx.discount_total) > 0 ? `
    <div style="display: flex; justify-content: space-between; font-weight: bold;">
      <span>${escapeHtml(trx.promo_name_snapshot || trx.benefit_description || 'Diskon')}:</span>
      <span>-Rp ${formatNumber(trx.discount_total)}</span>
    </div>
  ` : '';

  let paymentHtml = '';
  if (trx.payment_status === 'lunas') {
    paymentHtml = `
      <div style="text-align: center; font-weight: bold; margin: 4px 0;">*** LUNAS ***</div>
      <div style="display: flex; justify-content: space-between;">
        <span>Uang Diterima:</span>
        <span>Rp ${formatNumber(orderData.amount_paid || trx.grand_total)}</span>
      </div>
      ${Number(orderData.change) > 0 ? `
      <div style="display: flex; justify-content: space-between;">
        <span>Kembalian:</span>
        <span>Rp ${formatNumber(orderData.change)}</span>
      </div>` : ''}
    `;
  } else if (trx.payment_status === 'dp') {
    paymentHtml = `
      <div style="text-align: center; font-weight: bold; margin: 4px 0;">*** SEBAGIAN (DP) ***</div>
      <div style="display: flex; justify-content: space-between;">
        <span>DP Diterima:</span>
        <span>Rp ${formatNumber(orderData.amount_paid)}</span>
      </div>
      <div style="display: flex; justify-content: space-between; font-weight: bold;">
        <span>Sisa Tagihan:</span>
        <span>${formatCurrency(trx.remaining_balance)}</span>
      </div>
    `;
  } else {
    paymentHtml = `
      <div style="text-align: center; font-weight: bold; margin: 4px 0;">*** BAYAR SAAT AMBIL ***</div>
      <div style="display: flex; justify-content: space-between; font-weight: bold;">
        <span>Sisa Tagihan:</span>
        <span>${formatCurrency(trx.grand_total)}</span>
      </div>
    `;
  }

  const html = `<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Struk - ${escapeHtml(trx.invoice_code || 'Nota')}</title>
  <style>
    @page {
      margin: 0;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    html, body {
      background: #ffffff;
      color: #000000;
    }
    body {
      width: 58mm;
      max-width: 58mm;
      margin: 0 auto;
      padding: 3mm 4mm;
      font-family: 'Courier New', Courier, monospace;
      font-size: 11px;
      line-height: 1.35;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .text-center { text-align: center; }
    .divider {
      border-bottom: 1px dashed #000000;
      margin: 4px 0;
    }
    .row {
      display: flex;
      justify-content: space-between;
    }
    .bold {
      font-weight: bold;
    }
    .italic {
      font-style: italic;
    }
  </style>
</head>
<body>
  <div class="text-center" style="padding-bottom: 4px;">
    <div class="bold" style="font-size: 13px; letter-spacing: 0.5px;">${escapeHtml(storeName)}</div>
    ${storeTagline}
    ${storeAddress}
    ${storePhone}
  </div>

  <div class="divider"></div>

  <div style="font-size: 10px; line-height: 1.4;">
    <div class="row"><span>No. Nota:</span><span class="bold">${escapeHtml(trx.invoice_code || '-')}</span></div>
    <div class="row"><span>Tgl Masuk:</span><span>${formatDate(trx.entry_date)}</span></div>
    ${trx.deadline ? `<div class="row"><span>Est. Selesai:</span><span class="bold">${formatDate(trx.deadline)}</span></div>` : ''}
    <div class="row"><span>Pelanggan:</span><span class="bold">${escapeHtml(customer.name || trx.customer_name || 'Pelanggan Umum')}</span></div>
    ${(customer.phone || trx.customer_phone) ? `<div class="row"><span>No. Telp:</span><span>${escapeHtml(customer.phone || trx.customer_phone)}</span></div>` : ''}
    <div class="row"><span>Kasir:</span><span>${escapeHtml(cashierName)}</span></div>
    ${trx.total_pieces > 0 ? `<div class="row"><span>Total Pcs:</span><span>${escapeHtml(trx.total_pieces)} Pcs</span></div>` : ''}
    ${trx.rack_location ? `<div class="row"><span>Lokasi Rak:</span><span>${escapeHtml(trx.rack_location)}</span></div>` : ''}
  </div>

  <div class="divider"></div>

  <div style="font-size: 10px;">
    ${itemsHtml}
  </div>

  <div class="divider"></div>

  <div style="font-size: 10px; line-height: 1.4;">
    <div class="row">
      <span>Subtotal:</span>
      <span>Rp ${formatNumber(trx.subtotal_normal || trx.grand_total)}</span>
    </div>
    ${discountHtml}
    <div class="row bold" style="font-size: 12px; padding-top: 3px; border-top: 1px solid #000000; margin-top: 2px;">
      <span>TOTAL TAGIHAN:</span>
      <span>${formatCurrency(trx.grand_total)}</span>
    </div>
  </div>

  <div class="divider"></div>

  <div style="font-size: 10px; line-height: 1.4;">
    ${paymentHtml}
  </div>

  <div class="divider"></div>

  <div class="text-center" style="font-size: 9px; line-height: 1.3; padding-top: 2px;">
    <div class="bold">TERIMA KASIH ATAS KUNJUNGAN ANDA!</div>
    <div style="margin-top: 3px; color: #333333;">
      Barang tidak diambil lebih dari 30 hari di luar tanggung jawab kami. Klaim komplain max 1x24 jam dan wajib membawa nota ini.
    </div>
    ${cfg.receipt_footer ? `<div style="margin-top: 3px; color: #333333;">${escapeHtml(cfg.receipt_footer)}</div>` : ''}
  </div>
</body>
</html>`;

  // Create isolated invisible iframe with actual dimensions so layout viewport initializes
  const iframe = document.createElement('iframe');
  iframe.style.position = 'fixed';
  iframe.style.top = '0';
  iframe.style.left = '0';
  iframe.style.width = '400px';
  iframe.style.height = '600px';
  iframe.style.border = '0';
  iframe.style.opacity = '0';
  iframe.style.pointerEvents = 'none';
  iframe.style.zIndex = '-9999';
  iframe.setAttribute('aria-hidden', 'true');
  document.body.appendChild(iframe);

  const doc = iframe.contentWindow.document;
  doc.open();
  doc.write(html);
  doc.close();

  const triggerPrint = () => {
    try {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
    } catch (e) {
      console.error('Print trigger error:', e);
    }
  };

  const cleanup = () => {
    setTimeout(() => {
      if (document.body.contains(iframe)) {
        document.body.removeChild(iframe);
      }
    }, 1000);
  };

  iframe.contentWindow.onafterprint = cleanup;
  // Fallback cleanup in case onafterprint doesn't fire
  setTimeout(cleanup, 60000);

  // Give browser a short moment to layout styles and fonts
  setTimeout(triggerPrint, 250);
}
