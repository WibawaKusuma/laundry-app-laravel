/**
 * Centralized formatting utilities for Laundry SaaS.
 * Follows financial ledger precision and clean human-readable standards.
 */

/**
 * Format number into clean Indonesian Rupiah (IDR).
 * Example: 45000 -> "Rp 45.000"
 */
export function formatCurrency(val) {
  const num = Number(val) || 0;
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(num);
}

/**
 * Format Indonesian telephone / WhatsApp number into 4-digit readable groups.
 * Example: "085792443445" -> "0857-9244-3445"
 * Example: "6285792443445" -> "0857-9244-3445"
 */
export function formatPhone(val) {
  if (!val || val === '-' || String(val).trim() === '') return '-';

  // Normalize leading 62 or +62 to 0
  let clean = String(val).replace(/\D/g, '');
  if (clean.startsWith('62')) {
    clean = '0' + clean.slice(2);
  }

  if (clean.length <= 4) return clean;
  if (clean.length <= 8) return `${clean.slice(0, 4)}-${clean.slice(4)}`;
  if (clean.length <= 12) return `${clean.slice(0, 4)}-${clean.slice(4, 8)}-${clean.slice(8)}`;
  return `${clean.slice(0, 4)}-${clean.slice(4, 8)}-${clean.slice(8, 12)}-${clean.slice(12)}`;
}

/**
 * Format laundry weight with consistent 2 decimal places.
 * Example: 8.5 -> "8.50 kg"
 */
export function formatWeight(val) {
  const num = Number(val) || 0;
  return `${num.toFixed(2)} kg`;
}

/**
 * Format item pieces count.
 * Example: 12 -> "12 Pcs"
 */
export function formatPieces(val) {
  const num = Number(val) || 0;
  return `${num} Pcs`;
}

/**
 * Format date string into Indonesian locale.
 * Example: "2026-11-11" -> "11 Nov 2026"
 */
export function formatDate(val, options = {}) {
  if (!val) return '-';
  try {
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    return new Intl.DateTimeFormat('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
      ...options,
    }).format(d);
  } catch {
    return String(val);
  }
}

/**
 * Escape teks sebelum disisipkan ke string HTML (mis. struk cetak), agar isian
 * seperti nama pelanggan tidak pernah dijalankan sebagai kode.
 */
export const escapeHtml = (val) => String(val ?? '').replace(
  /[&<>"']/g,
  (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])
);
