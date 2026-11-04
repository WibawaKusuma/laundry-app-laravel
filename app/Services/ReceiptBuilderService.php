<?php

namespace App\Services;

class ReceiptBuilderService
{
    /**
     * Normalisasi nomor telepon ke format internasional WhatsApp (628xxx).
     */
    public function formatWhatsAppPhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        }

        return $clean;
    }

    /**
     * Membangun teks nota WhatsApp berbasis Snapshot Terkunci.
     */
    public function buildWhatsAppText(object $transaction, array $details, array $configs): string
    {
        $companyName = strtoupper($configs['company_name'] ?? 'SMART LAUNDRY');
        $tagline = $configs['company_tagline'] ?? 'Bersih, Cepat, Rapi';
        $address = $configs['company_address'] ?? '';
        $phone = $configs['company_phone'] ?? '';

        $lines = [];
        $lines[] = "*=== {$companyName} ===*";
        if ($tagline) $lines[] = "_{$tagline}_";
        if ($address) $lines[] = "Alamat: {$address}";
        if ($phone) $lines[] = "Telp: {$phone}";
        $lines[] = "----------------------------------------";
        $lines[] = "No. Nota: *{$transaction->invoice_code}*";
        $lines[] = "Pelanggan: *" . ($transaction->customer_name ?? 'Pelanggan Umum') . "*";
        $lines[] = "Tgl Masuk: " . date('d/m/Y H:i', strtotime((string) $transaction->entry_date));
        if (!empty($transaction->deadline)) {
            $lines[] = "Est. Selesai: " . date('d/m/Y H:i', strtotime((string) $transaction->deadline));
        }

        // Additional Tracking Info
        $trackInfo = [];
        if (!empty($transaction->perfume_name)) {
            $trackInfo[] = "Parfum: *{$transaction->perfume_name}*";
        }
        if (!empty($transaction->total_pieces) && (int) $transaction->total_pieces > 0) {
            $trackInfo[] = "Total: *{$transaction->total_pieces} Pcs*";
        }
        if (!empty($transaction->rack_location)) {
            $trackInfo[] = "Rak: *{$transaction->rack_location}*";
        }
        if (!empty($trackInfo)) {
            $lines[] = implode(" | ", $trackInfo);
        }

        $lines[] = "----------------------------------------";
        $lines[] = "*RINCIAN PESANAN:*";

        foreach ($details as $d) {
            $qty = rtrim(rtrim(number_format((float) ($d->qty ?? $d['qty'] ?? 0), 2, '.', ''), '0'), '.');
            $unit = $d->unit_name ?? $d['unit_name'] ?? 'Item';
            $pkgName = $d->package_name ?? $d['package_name'] ?? 'Layanan';
            $price = number_format((float) ($d->price ?? $d['price'] ?? 0), 0, ',', '.');
            $subtotal = number_format((float) ($d->subtotal ?? $d['subtotal'] ?? 0), 0, ',', '.');
            $pcs = (int) ($d->piece_count ?? $d['piece_count'] ?? 0);
            $pcsStr = $pcs > 0 ? " ({$pcs} pcs)" : "";
            
            $itemLine = "• {$qty} {$unit}{$pcsStr} {$pkgName} @ Rp {$price} = Rp {$subtotal}";
            $notes = $d->customer_notes ?? $d['customer_notes'] ?? null;
            if (!empty($notes)) {
                $itemLine .= " _(Catatan: {$notes})_";
            }
            $lines[] = $itemLine;
        }

        $lines[] = "----------------------------------------";
        $lines[] = "Subtotal: Rp " . number_format((float) $transaction->subtotal_normal, 0, ',', '.');

        if ((float) $transaction->discount_total > 0) {
            $desc = $transaction->benefit_description ? " ({$transaction->benefit_description})" : "";
            $lines[] = "Diskon: -Rp " . number_format((float) $transaction->discount_total, 0, ',', '.') . $desc;
        }

        $grandTotal = number_format((float) $transaction->grand_total, 0, ',', '.');
        $lines[] = "*TOTAL TAGIHAN: Rp {$grandTotal}*";

        $statusBayar = strtoupper((string) ($transaction->payment_status ?? 'BELUM LUNAS'));
        $metode = strtoupper((string) ($transaction->payment_method_name ?? 'TUNAI'));
        $remBal = (float) ($transaction->remaining_balance ?? 0);

        if ($statusBayar === 'LUNAS') {
            $lines[] = "Status: *LUNAS ({$metode})* [V]";
        } elseif ($statusBayar === 'DP' || ($remBal > 0 && $remBal < (float) $transaction->grand_total)) {
            $dpPaid = number_format((float) $transaction->grand_total - $remBal, 0, ',', '.');
            $remFormatted = number_format($remBal, 0, ',', '.');
            $lines[] = "Status: *DP DIBAYAR: Rp {$dpPaid}*";
            $lines[] = "*SISA TAGIHAN: Rp {$remFormatted}* [!]";
        } else {
            $lines[] = "Status: *BELUM LUNAS (BAYAR SAAT AMBIL)* [!]";
        }

        $lines[] = "----------------------------------------";
        $lines[] = "Terima kasih telah mempercayakan laundry Anda kepada kami!";

        return implode("\n", $lines);
    }

    /**
     * Membangun direct link wa.me.
     */
    public function buildWhatsAppUrl(object $transaction, array $details, array $configs): ?string
    {
        $phone = $this->formatWhatsAppPhone($transaction->customer_phone ?? null);
        if (!$phone) {
            return null;
        }

        $text = $this->buildWhatsAppText($transaction, $details, $configs);
        return "https://wa.me/{$phone}?text=" . rawurlencode($text);
    }

    /**
     * Membangun teks notifikasi WhatsApp saat cucian SIAP DIAMBIL.
     */
    public function buildOrderReadyWhatsAppText(object $transaction, array $configs): string
    {
        $companyName = strtoupper($configs['company_name'] ?? 'SMART LAUNDRY');
        $tagline = $configs['company_tagline'] ?? 'Bersih, Cepat, Rapi';
        $address = $configs['company_address'] ?? '';
        $phone = $configs['company_phone'] ?? '';

        $lines = [];
        $lines[] = "*=== NOTIFIKASI LAUNDRY SIAP DIAMBIL ===*";
        $lines[] = "*{$companyName}*";
        if ($tagline) $lines[] = "_{$tagline}_";
        $lines[] = "----------------------------------------";
        $lines[] = "Halo Kak *" . ($transaction->customer_name ?? 'Pelanggan') . "*,";
        $lines[] = "Cucian Anda dengan No. Nota *{$transaction->invoice_code}* sudah *SELESAI* dan siap diambil! ✨";
        if (!empty($transaction->rack_location)) {
            $lines[] = "Lokasi Rak: *{$transaction->rack_location}*";
        }
        $lines[] = "";
        
        $grandTotal = number_format((float) $transaction->grand_total, 0, ',', '.');
        $lines[] = "Total Tagihan: *Rp {$grandTotal}*";
        
        $statusBayar = strtoupper((string) ($transaction->payment_status ?? 'BELUM LUNAS'));
        $remBal = (float) ($transaction->remaining_balance ?? 0);

        if ($statusBayar === 'LUNAS') {
            $lines[] = "Status Pembayaran: *LUNAS* [V]";
        } elseif ($statusBayar === 'DP' || ($remBal > 0 && $remBal < (float) $transaction->grand_total)) {
            $remFormatted = number_format($remBal, 0, ',', '.');
            $lines[] = "Status: *DP SUDAH DIBAYAR*";
            $lines[] = "*Sisa yang Harus Dibayar: Rp {$remFormatted}*";
            $lines[] = "_(Mohon siapkan pelunasan saat pengambilan)_";
        } else {
            $lines[] = "Status Pembayaran: *BELUM LUNAS* [!]";
            $lines[] = "_(Mohon siapkan pembayaran saat pengambilan)_";
        }

        $lines[] = "----------------------------------------";
        $lines[] = "📍 *Lokasi Pengambilan:*";
        if ($address) $lines[] = $address;
        if ($phone) $lines[] = "Telp/WA: {$phone}";
        $lines[] = "----------------------------------------";
        $lines[] = "Silakan tunjukkan pesan / nota ini saat pengambilan cucian. Terima kasih!";

        return implode("\n", $lines);
    }

    /**
     * Membangun direct link wa.me untuk notifikasi cucian siap diambil.
     */
    public function buildOrderReadyWhatsAppUrl(object $transaction, array $configs): ?string
    {
        $phone = $this->formatWhatsAppPhone($transaction->customer_phone ?? null);
        if (!$phone) {
            return null;
        }

        $text = $this->buildOrderReadyWhatsAppText($transaction, $configs);
        return "https://wa.me/{$phone}?text=" . rawurlencode($text);
    }

    /**
     * Menghasilkan binary raw buffer ESC/POS untuk thermal printer (58mm / 80mm).
     */
    public function buildEscPosBinary(object $transaction, array $details, array $configs, int $paperWidth = 58): string
    {
        $maxChars = ($paperWidth === 80) ? 42 : 32;
        $divLine = str_repeat('-', $maxChars) . "\n";

        $ESC = "\x1b";
        $GS = "\x1d";

        $out = "";
        // Initialize printer
        $out .= $ESC . "@";

        // Header: Center align
        $out .= $ESC . "a\x01";
        // Double height & bold for Brand Name
        $out .= $ESC . "!\x30";
        $out .= ($configs['company_name'] ?? 'SMART LAUNDRY') . "\n";
        // Normal text
        $out .= $ESC . "!\x00";

        if (!empty($configs['company_tagline'])) {
            $out .= $configs['company_tagline'] . "\n";
        }
        if (!empty($configs['company_address'])) {
            $out .= $configs['company_address'] . "\n";
        }
        if (!empty($configs['company_phone'])) {
            $out .= "Telp: " . $configs['company_phone'] . "\n";
        }

        // Left align
        $out .= $ESC . "a\x00";
        $out .= $divLine;
        $out .= "Nota    : " . $transaction->invoice_code . "\n";
        $out .= "Cust    : " . ($transaction->customer_name ?? 'Umum') . "\n";
        $out .= "Tgl     : " . date('d/m/Y H:i', strtotime((string) $transaction->entry_date)) . "\n";
        if (!empty($transaction->deadline)) {
            $out .= "Selesai : " . date('d/m/Y H:i', strtotime((string) $transaction->deadline)) . "\n";
        }
        if (!empty($transaction->perfume_name)) {
            $out .= "Parfum  : " . $transaction->perfume_name . "\n";
        }
        if (!empty($transaction->total_pieces) && (int) $transaction->total_pieces > 0) {
            $out .= "Jumlah  : " . $transaction->total_pieces . " Pcs\n";
        }
        if (!empty($transaction->rack_location)) {
            $out .= "Rak     : " . $transaction->rack_location . "\n";
        }
        $out .= $divLine;

        // Items
        foreach ($details as $d) {
            $qty = rtrim(rtrim(number_format((float) ($d->qty ?? $d['qty'] ?? 0), 2, '.', ''), '0'), '.');
            $unit = $d->unit_name ?? $d['unit_name'] ?? '';
            $pkgName = $d->package_name ?? $d['package_name'] ?? 'Layanan';
            $pcs = (int) ($d->piece_count ?? $d['piece_count'] ?? 0);
            $pcsText = $pcs > 0 ? " ({$pcs}pcs)" : "";
            $out .= $pkgName . $pcsText . "\n";
            
            $priceStr = number_format((float) ($d->price ?? $d['price'] ?? 0), 0, ',', '.');
            $subtotalStr = number_format((float) ($d->subtotal ?? $d['subtotal'] ?? 0), 0, ',', '.');
            $leftCol = "  {$qty} {$unit} x {$priceStr}";
            $spaces = max(1, $maxChars - strlen($leftCol) - strlen($subtotalStr));
            $out .= $leftCol . str_repeat(' ', $spaces) . $subtotalStr . "\n";
        }

        $out .= $divLine;

        // Subtotal
        $subtotalVal = number_format((float) $transaction->subtotal_normal, 0, ',', '.');
        $left = "Subtotal";
        $spaces = max(1, $maxChars - strlen($left) - strlen($subtotalVal));
        $out .= $left . str_repeat(' ', $spaces) . $subtotalVal . "\n";

        // Discount
        if ((float) $transaction->discount_total > 0) {
            $discVal = "-" . number_format((float) $transaction->discount_total, 0, ',', '.');
            $left = "Diskon";
            $spaces = max(1, $maxChars - strlen($left) - strlen($discVal));
            $out .= $left . str_repeat(' ', $spaces) . $discVal . "\n";
        }

        // Grand Total (Bold)
        $out .= $ESC . "E\x01"; // Bold on
        $totalVal = "Rp " . number_format((float) $transaction->grand_total, 0, ',', '.');
        $left = "TOTAL";
        $spaces = max(1, $maxChars - strlen($left) - strlen($totalVal));
        $out .= $left . str_repeat(' ', $spaces) . $totalVal . "\n";
        $out .= $ESC . "E\x00"; // Bold off

        // Status Bayar & DP
        $statusStr = strtoupper((string) ($transaction->payment_status ?? 'BELUM LUNAS'));
        $remBal = (float) ($transaction->remaining_balance ?? 0);

        if ($statusStr === 'LUNAS') {
            $left = "Status";
            $spaces = max(1, $maxChars - strlen($left) - strlen("LUNAS"));
            $out .= $left . str_repeat(' ', $spaces) . "LUNAS\n";
        } elseif ($statusStr === 'DP' || ($remBal > 0 && $remBal < (float) $transaction->grand_total)) {
            $dpPaidVal = number_format((float) $transaction->grand_total - $remBal, 0, ',', '.');
            $remVal = number_format($remBal, 0, ',', '.');
            
            $left = "Bayar DP";
            $spaces = max(1, $maxChars - strlen($left) - strlen($dpPaidVal));
            $out .= $left . str_repeat(' ', $spaces) . $dpPaidVal . "\n";

            $out .= $ESC . "E\x01";
            $left = "SISA TAGIHAN";
            $spaces = max(1, $maxChars - strlen($left) - strlen($remVal));
            $out .= $left . str_repeat(' ', $spaces) . $remVal . "\n";
            $out .= $ESC . "E\x00";
        } else {
            $left = "Status";
            $statusText = "BAYAR SAAT AMBIL";
            $spaces = max(1, $maxChars - strlen($left) - strlen($statusText));
            $out .= $left . str_repeat(' ', $spaces) . $statusText . "\n";
        }

        $out .= $divLine;

        // Footer: Center align
        $out .= $ESC . "a\x01";
        $out .= "Terima Kasih Atas\nKepercayaan Anda!\n\n\n";

        // Cut paper command
        $out .= $GS . "V\x41\x10";

        return $out;
    }
}