<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['pk_admin_id'])) {
    header('Location: login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found.");
}

$stmtItems = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();

$shop = $pdo->query("SELECT * FROM shop_settings WHERE id = 1")->fetch();
$cgst = round((float)$invoice['gst_amount'] / 2, 2);
$sgst = round((float)$invoice['gst_amount'] - $cgst, 2);

// Format Indian WhatsApp number (auto-prefix 91 if 10 digits)
$rawPhone = preg_replace('/\D/', '', $invoice['customer_phone']);
if (strlen($rawPhone) === 10) {
    $waCustomerPhone = '91' . $rawPhone;
} else {
    $waCustomerPhone = $rawPhone;
}

// Build itemized WhatsApp Digital Invoice Summary
$itemLines = [];
foreach ($items as $idx => $it) {
    $huidTxt = !empty($it['huid_code']) ? " | HUID: {$it['huid_code']}" : "";
    $itemLines[] = ($idx + 1) . ". *{$it['item_name']}* ({$it['purity']} • " . number_format((float)$it['net_weight'], 3) . "g{$huidTxt}) — ₹" . number_format((float)$it['line_total'], 2);
}

$waMsg  = "✨ *{$shop['shop_name']}* ✨\n";
$waMsg .= "_{$shop['bis_info']}_\n";
$waMsg .= "--------------------------------\n";
$waMsg .= "🧾 *TAX INVOICE:* {$invoice['invoice_no']}\n";
$waMsg .= "📅 *Date:* " . date('d M Y, h:i A', strtotime($invoice['created_at'])) . "\n";
$waMsg .= "👤 *Customer:* {$invoice['customer_name']}\n";
$waMsg .= "--------------------------------\n";
$waMsg .= "*Jewellery Details:*\n" . implode("\n", $itemLines) . "\n";
$waMsg .= "--------------------------------\n";
$waMsg .= "Subtotal: ₹" . number_format((float)$invoice['subtotal'], 2) . "\n";
if ((float)$invoice['old_gold_deduction'] > 0) {
    $waMsg .= "Old Gold Exchange: -₹" . number_format((float)$invoice['old_gold_deduction'], 2) . "\n";
}
$waMsg .= "GST (3%): ₹" . number_format((float)$invoice['gst_amount'], 2) . "\n";
$waMsg .= "💰 *GRAND TOTAL: ₹" . number_format((float)$invoice['grand_total'], 2) . "*\n";
$waMsg .= "💳 Payment Mode: {$invoice['payment_mode']}\n";
$waMsg .= "--------------------------------\n";
$waMsg .= "Thank you for shopping with *{$shop['shop_name']}*! 🙏\n";
$waMsg .= "📍 {$shop['address']}\n";
$waMsg .= "📞 {$shop['phone']}";

$waDirectUrl = "https://wa.me/{$waCustomerPhone}?text=" . rawurlencode($waMsg);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice <?= htmlspecialchars($invoice['invoice_no']) ?> | <?= htmlspecialchars($shop['shop_name']) ?></title>
    <link rel="icon" type="image/svg+xml" href="../logo.svg?v=4">
    <script src="https://cdn.tailwindcss.com">    document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            if (params.get('wa') === '1') {
                setTimeout(() => sendPdfToWhatsApp(), 500);
            }
        });
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js">    document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            if (params.get('wa') === '1') {
                setTimeout(() => sendPdfToWhatsApp(), 500);
            }
        });
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            #invoiceSheet { box-shadow: none !important; border: none !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-[#16070B] text-stone-900 font-['Plus_Jakarta_Sans'] py-6 px-3 sm:px-6">

    <!-- Action Bar (Hidden in Print/PDF) -->
    <div class="no-print max-w-4xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-white/10 backdrop-blur-md border border-[#E5BE53]/40 rounded-2xl px-5 py-3.5 text-white">
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="billing.php" class="text-xs bg-white/10 hover:bg-white/20 px-3.5 py-2 rounded-xl">← Back to POS Billing</a>
            <a href="billing.php?edit=<?= $invoice['id'] ?>" class="text-xs bg-[#3D0A14] hover:bg-[#5E1120] border border-[#E5BE53]/50 text-[#FBE18D] font-semibold px-3.5 py-2 rounded-xl">✎ Edit Bill</a>
            <span class="text-xs text-[#FBE18D] font-semibold hidden md:inline">• <?= htmlspecialchars($invoice['invoice_no']) ?></span>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button id="waShareBtn" onclick="sendPdfToWhatsApp()" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-lg flex items-center gap-1.5 transition">
                <span>💬 Send PDF on WhatsApp</span>
            </button>
            <button onclick="downloadPdf()" class="bg-gradient-to-r from-[#FBE18D] to-[#D4AF37] text-[#1A0509] font-bold text-xs px-4 py-2.5 rounded-xl shadow-lg hover:brightness-105">
                ⬇ Download PDF
            </button>
            <button onclick="window.print()" class="bg-white/15 hover:bg-white/25 border border-white/20 text-white font-semibold text-xs px-3.5 py-2.5 rounded-xl">
                🖨 Print
            </button>
        </div>
    </div>

    <!-- WhatsApp Status Banner -->
    <div id="waToastBanner" class="no-print hidden max-w-4xl mx-auto mb-4 bg-emerald-950/90 border border-emerald-400/50 text-emerald-100 rounded-2xl px-5 py-3 text-xs flex flex-wrap items-center justify-between gap-2">
        <span id="waToastText">Generating PDF & opening WhatsApp...</span>
        <a href="<?= htmlspecialchars($waDirectUrl) ?>" target="_blank" class="underline font-bold text-emerald-300">Open WhatsApp Chat Directly ↗</a>
    </div>

    <!-- A4 Luxury Tax Invoice Sheet -->
    <div id="invoiceSheet" class="max-w-4xl mx-auto bg-[#FFFDF9] border-2 border-[#D4AF37] rounded-2xl shadow-2xl overflow-hidden">
        <!-- Royal Maroon & Gold Header -->
        <div class="bg-gradient-to-r from-[#3D0A14] via-[#4A0E17] to-[#2B060C] text-white p-7 sm:p-9 border-b-4 border-[#D4AF37]">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div class="flex items-center gap-4">
                    <img src="../<?= htmlspecialchars(!empty($shop['logo_url']) ? ltrim($shop['logo_url'], '/') : 'logo.svg') ?>" alt="Logo" class="w-16 h-16 rounded-full object-cover border-2 border-[#D4AF37] shadow-md bg-[#2B060C]">
                    <div>
                        <h1 class="font-['Cinzel'] text-2xl sm:text-3xl font-extrabold tracking-wider text-[#FBE18D]"><?= htmlspecialchars($shop['shop_name']) ?></h1>
                        <p class="text-[11px] uppercase tracking-[0.2em] text-[#F7E7CE]/90 mt-0.5"><?= htmlspecialchars($shop['bis_info']) ?></p>
                        <p class="text-xs text-stone-300 mt-1"><?= htmlspecialchars($shop['address']) ?></p>
                        <p class="text-xs text-[#FBE18D] mt-0.5">📞 <?= htmlspecialchars($shop['phone']) ?> • ✉️ <?= htmlspecialchars($shop['email']) ?></p>
                    </div>
                </div>
                <div class="sm:text-right bg-black/30 border border-[#D4AF37]/40 rounded-xl px-4 py-3">
                    <p class="text-[10px] uppercase tracking-widest text-[#D4AF37] font-bold">GST Tax Invoice</p>
                    <p class="font-['Cinzel'] text-lg font-bold text-white mt-0.5"><?= htmlspecialchars($invoice['invoice_no']) ?></p>
                    <p class="text-xs text-stone-300 mt-0.5">Date: <?= date('d M Y, h:i A', strtotime($invoice['created_at'])) ?></p>
                </div>
            </div>
        </div>

        <!-- Customer & Payment Metadata -->
        <div class="p-7 sm:p-9 space-y-7">
            <div class="grid sm:grid-cols-2 gap-6 bg-[#FAF6F0] border border-[#D4AF37]/35 rounded-xl p-5 text-xs sm:text-sm">
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-[#7A172A] font-bold">Billed To (Customer)</p>
                    <p class="font-bold text-base text-[#2B060C] mt-1"><?= htmlspecialchars($invoice['customer_name']) ?></p>
                    <p class="text-stone-700 mt-0.5">Mobile: <strong><?= htmlspecialchars($invoice['customer_phone']) ?></strong></p>
                    <?php if (!empty($invoice['customer_address'])): ?>
                        <p class="text-stone-600 mt-0.5"><?= htmlspecialchars($invoice['customer_address']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($invoice['customer_pan_gst'])): ?>
                        <p class="text-stone-700 mt-0.5">PAN / GSTIN: <strong><?= htmlspecialchars($invoice['customer_pan_gst']) ?></strong></p>
                    <?php endif; ?>
                </div>
                <div class="sm:text-right flex flex-col justify-between">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-[#7A172A] font-bold">Showroom & Billing Info</p>
                        <p class="text-stone-700 mt-1">Owners: <strong><?= htmlspecialchars($shop['owner_names']) ?></strong></p>
                        <p class="text-stone-700 mt-0.5">HSN Code: <strong>7113</strong> (Precious Metal Jewellery)</p>
                        <p class="text-stone-700 mt-0.5">Payment Mode: <strong class="text-[#4A0E17]"><?= htmlspecialchars($invoice['payment_mode']) ?></strong></p>
                    </div>
                </div>
            </div>

            <!-- Itemized Metal Breakdown Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#4A0E17] text-[#FBE18D] uppercase text-[10px] tracking-wider">
                            <th class="py-3 px-3 rounded-tl-lg">#</th>
                            <th class="py-3 px-3">Description & SKU</th>
                            <th class="py-3 px-3">Purity / HUID</th>
                            <th class="py-3 px-3 text-right">Net Wt (g)</th>
                            <th class="py-3 px-3 text-right">Rate (₹/g)</th>
                            <th class="py-3 px-3 text-right">Making</th>
                            <th class="py-3 px-3 text-right">Stone (₹)</th>
                            <th class="py-3 px-3 text-right rounded-tr-lg">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D4AF37]/25">
                        <?php foreach ($items as $idx => $it): ?>
                        <tr class="hover:bg-[#FAF6F0]">
                            <td class="py-3 px-3 font-semibold text-stone-600"><?= $idx + 1 ?></td>
                            <td class="py-3 px-3">
                                <p class="font-bold text-[#2B060C]"><?= htmlspecialchars($it['item_name']) ?></p>
                                <?php if (!empty($it['sku'])): ?>
                                    <p class="text-[10px] text-stone-500">SKU: <?= htmlspecialchars($it['sku']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-semibold text-[#4A0E17]"><?= htmlspecialchars($it['purity']) ?></span>
                                <?php if (!empty($it['huid_code'])): ?>
                                    <span class="block text-[10px] text-stone-500">HUID: <?= htmlspecialchars($it['huid_code']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3 text-right font-medium"><?= number_format((float)$it['net_weight'], 3) ?>g</td>
                            <td class="py-3 px-3 text-right">₹<?= number_format((float)$it['rate_per_gram'], 2) ?></td>
                            <td class="py-3 px-3 text-right"><?= number_format((float)$it['making_pct'], 1) ?>%</td>
                            <td class="py-3 px-3 text-right">₹<?= number_format((float)$it['stone_charge'], 2) ?></td>
                            <td class="py-3 px-3 text-right font-bold text-[#2B060C]">₹<?= number_format((float)$it['line_total'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tax & Totals Summary -->
            <div class="grid sm:grid-cols-12 gap-6 items-end pt-2">
                <div class="sm:col-span-6 text-xs text-stone-600 space-y-2">
                    <p class="font-bold text-[#4A0E17] uppercase tracking-wider text-[10px]">Terms & Certification</p>
                    <p><?= htmlspecialchars($invoice['notes']) ?></p>
                    <p class="text-[11px] text-stone-500 pt-2">100% Old Gold Exchange Value Guaranteed at <?= htmlspecialchars($shop['shop_name']) ?>.</p>
                </div>

                <div class="sm:col-span-6 bg-[#FAF6F0] border border-[#D4AF37]/40 rounded-xl p-4 space-y-2 text-xs sm:text-sm">
                    <div class="flex justify-between"><span>Items Subtotal:</span><strong>₹<?= number_format((float)$invoice['subtotal'], 2) ?></strong></div>
                    <?php if ((float)$invoice['old_gold_deduction'] > 0): ?>
                        <div class="flex justify-between text-emerald-700"><span>Less Old Gold Exchange:</span><strong>- ₹<?= number_format((float)$invoice['old_gold_deduction'], 2) ?></strong></div>
                    <?php endif; ?>
                    <div class="flex justify-between"><span>Taxable Value:</span><span>₹<?= number_format((float)$invoice['taxable_amount'], 2) ?></span></div>
                    <div class="flex justify-between text-stone-600"><span>CGST (1.5%):</span><span>₹<?= number_format($cgst, 2) ?></span></div>
                    <div class="flex justify-between text-stone-600"><span>SGST (1.5%):</span><span>₹<?= number_format($sgst, 2) ?></span></div>
                    <div class="flex justify-between border-t-2 border-[#D4AF37] pt-2.5 text-base sm:text-lg font-extrabold text-[#4A0E17]">
                        <span>GRAND TOTAL:</span>
                        <span>₹<?= number_format((float)$invoice['grand_total'], 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- Signatory Footer -->
            <div class="pt-8 mt-6 border-t border-stone-200 flex justify-between items-end text-xs text-stone-600">
                <div>
                    <p class="font-semibold text-stone-800">Customer Signature</p>
                    <p class="text-[10px] text-stone-400 mt-6">Verified weight & purity at counter</p>
                </div>
                <div class="text-right">
                    <p class="font-['Cinzel'] font-bold text-[#4A0E17]">For <?= htmlspecialchars($shop['shop_name']) ?></p>
                    <p class="text-[10px] text-stone-400 mt-6">Authorized Signatory</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        const pdfFilename = <?= json_encode($invoice['invoice_no'] . '_PK_JWELLERS.pdf') ?>;
        const waDirectUrl = <?= json_encode($waDirectUrl) ?>;
        const waSummaryText = <?= json_encode($waMsg) ?>;

        function getPdfOptions() {
            return {
                margin: 0.25,
                filename: pdfFilename,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
            };
        }

        function downloadPdf() {
            const element = document.getElementById('invoiceSheet');
            html2pdf().set(getPdfOptions()).from(element).save();
        }

        async function sendPdfToWhatsApp() {
            const btn = document.getElementById('waShareBtn');
            const banner = document.getElementById('waToastBanner');
            const bannerTxt = document.getElementById('waToastText');
            const element = document.getElementById('invoiceSheet');

            btn.disabled = true;
            btn.innerHTML = '<span>⏳ Preparing PDF...</span>';
            banner.classList.remove('hidden');

            try {
                // Generate PDF Blob in browser
                const pdfBlob = await html2pdf().set(getPdfOptions()).from(element).outputPdf('blob');
                const pdfFile = new File([pdfBlob], pdfFilename, { type: 'application/pdf' });

                // 1. Mobile / Supported OS Native File Share (Attaches actual PDF file directly to WhatsApp)
                if (navigator.canShare && navigator.canShare({ files: [pdfFile] })) {
                    bannerTxt.innerText = 'Select WhatsApp to send the attached PDF directly to <?= htmlspecialchars($invoice['customer_name']) ?>.';
                    await navigator.share({
                        files: [pdfFile],
                        title: pdfFilename,
                        text: waSummaryText
                    });
                } else {
                    // 2. Desktop Fallback: Download PDF + Open Customer WhatsApp Chat with Bill Summary
                    const url = URL.createObjectURL(pdfBlob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = pdfFilename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);

                    bannerTxt.innerText = 'PDF downloaded (' + pdfFilename + ')! Opening WhatsApp chat for <?= htmlspecialchars($invoice['customer_phone']) ?> — just attach the downloaded PDF & send.';
                    window.open(waDirectUrl, '_blank');
                }
            } catch (err) {
                bannerTxt.innerText = 'Opening WhatsApp chat with digital bill summary...';
                window.open(waDirectUrl, '_blank');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>💬 Send PDF on WhatsApp</span>';
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            if (params.get('wa') === '1') {
                setTimeout(() => sendPdfToWhatsApp(), 500);
            }
        });
    </script>
</body>
</html>
