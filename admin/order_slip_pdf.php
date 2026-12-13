<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['pk_admin_id'])) {
    header('Location: login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    die("Order record not found.");
}

$shop = $pdo->query("SELECT * FROM shop_settings WHERE id = 1")->fetch();
$totalAdv = (float)$order['advance_paid'] + (float)$order['old_gold_advance'];

$rawPhone = preg_replace('/\D/', '', $order['customer_phone']);
$waCustomerPhone = (strlen($rawPhone) === 10) ? '91' . $rawPhone : $rawPhone;

$waMsg  = "✨ *{$shop['shop_name']} — ORDER BOOKING RECEIPT* ✨\n";
$waMsg .= "🧾 *Order No:* {$order['order_no']}\n";
$waMsg .= "👤 *Customer:* {$order['customer_name']}\n";
$waMsg .= "💍 *Jewellery Order:* {$order['item_title']} ({$order['metal_purity']} • " . number_format((float)$order['approx_weight'], 3) . "g)\n";
if (!empty($order['delivery_date'])) {
    $waMsg .= "📅 *Expected Delivery:* " . date('d M Y', strtotime($order['delivery_date'])) . "\n";
}
$waMsg .= "💰 *Estimated Total:* ₹" . number_format((float)$order['estimated_total'], 2) . "\n";
$waMsg .= "✅ *Advance Paid:* ₹" . number_format($totalAdv, 2) . "\n";
$waMsg .= "⏳ *Balance Due:* ₹" . number_format((float)$order['balance_due'], 2) . "\n";
$waMsg .= "📌 *Status:* {$order['status']}\n";
$waMsg .= "--------------------------------\n";
$waMsg .= "Thank you for ordering with *{$shop['shop_name']}*! 🙏\n📞 {$shop['phone']}";

$waDirectUrl = "https://wa.me/{$waCustomerPhone}?text=" . rawurlencode($waMsg);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Slip <?= htmlspecialchars($order['order_no']) ?> | <?= htmlspecialchars($shop['shop_name']) ?></title>
    <link rel="icon" type="image/svg+xml" href="../logo.svg?v=4">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            #dualSlipSheet { box-shadow: none !important; border: none !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-[#16070B] text-stone-900 font-['Plus_Jakarta_Sans'] py-5 px-3 sm:px-6">

    <!-- Action Bar -->
    <div class="no-print max-w-4xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white/10 backdrop-blur-md border border-[#E5BE53]/40 rounded-2xl px-5 py-3 text-white">
        <div class="flex flex-wrap items-center gap-2">
            <a href="orders.php" class="text-xs bg-white/10 hover:bg-white/20 px-3.5 py-2 rounded-xl">← Back to Order Book</a>
            <a href="orders.php?edit=<?= (int)$order['id'] ?>" class="text-xs bg-[#3D0A14] hover:bg-[#5E1120] border border-[#E5BE53]/50 text-[#FBE18D] font-semibold px-3.5 py-2 rounded-xl">✎ Edit Order</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button id="waOrderBtn" onclick="sendOrderPdfWhatsApp()" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs px-4 py-2 rounded-xl shadow-lg">
                💬 Send Customer Copy on WhatsApp
            </button>
            <button onclick="downloadDualPdf()" class="bg-gradient-to-r from-[#FBE18D] to-[#D4AF37] text-[#1A0509] font-bold text-xs px-4 py-2 rounded-xl shadow-lg">
                ⬇ Download Dual PDF
            </button>
            <button onclick="window.print()" class="bg-white/15 hover:bg-white/25 border border-white/20 text-white font-semibold text-xs px-3.5 py-2 rounded-xl">
                🖨 Print Both Copies
            </button>
        </div>
    </div>

    <!-- A4 Dual Copy Sheet (Customer Copy + Owner / Office Copy) -->
    <div id="dualSlipSheet" class="max-w-4xl mx-auto bg-[#FFFDF9] border-2 border-[#D4AF37] rounded-2xl shadow-2xl overflow-hidden p-5 sm:p-7 space-y-5">

        <?php
        $copies = [
            ['badge' => 'CUSTOMER COPY — ORDER BOOKING RECEIPT', 'sub' => 'Please present this slip at the time of jewellery delivery'],
            ['badge' => 'OFFICE / WORKSHOP RECORD COPY — SHOWROOM ENTRY', 'sub' => 'Retained by ' . $shop['shop_name'] . ' for Karigar & Ledger Tracking']
        ];
        foreach ($copies as $cIdx => $cp):
        ?>
        <div class="border-2 border-[#4A0E17]/40 rounded-xl overflow-hidden bg-white">
            <!-- Header -->
            <div class="bg-gradient-to-r from-[#3D0A14] to-[#24060B] text-white px-5 py-3.5 flex flex-wrap justify-between items-center gap-3 border-b-2 border-[#D4AF37]">
                <div class="flex items-center gap-3">
                    <img src="../<?= htmlspecialchars(!empty($shop['logo_url']) ? ltrim($shop['logo_url'], '/') : 'logo.svg') ?>" alt="Logo" class="w-11 h-11 rounded-full object-cover border border-[#D4AF37]">
                    <div>
                        <h2 class="font-['Cinzel'] text-lg font-extrabold text-[#FBE18D] leading-tight"><?= htmlspecialchars($shop['shop_name']) ?></h2>
                        <p class="text-[10px] text-stone-300"><?= htmlspecialchars($shop['address']) ?> • 📞 <?= htmlspecialchars($shop['phone']) ?></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="inline-block bg-[#D4AF37] text-[#1A0509] font-extrabold text-[10px] px-2.5 py-0.5 rounded uppercase tracking-wider"><?= htmlspecialchars($cp['badge']) ?></span>
                    <p class="font-['Cinzel'] text-sm font-bold text-white mt-1"><?= htmlspecialchars($order['order_no']) ?></p>
                </div>
            </div>

            <!-- Body -->
            <div class="p-4 sm:p-5 text-xs space-y-3">
                <div class="grid sm:grid-cols-3 gap-3 bg-[#FAF6F0] border border-[#D4AF37]/30 rounded-lg p-3">
                    <div>
                        <p class="text-[10px] uppercase font-bold text-[#7A172A]">Customer Details</p>
                        <p class="font-bold text-sm text-[#2B060C]"><?= htmlspecialchars($order['customer_name']) ?></p>
                        <p class="text-stone-700">📞 <?= htmlspecialchars($order['customer_phone']) ?></p>
                        <?php if (!empty($order['customer_address'])): ?>
                            <p class="text-stone-600 text-[11px]"><?= htmlspecialchars($order['customer_address']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-bold text-[#7A172A]">Jewellery Order Specs</p>
                        <p class="font-bold text-sm text-[#2B060C]"><?= htmlspecialchars($order['item_title']) ?></p>
                        <p class="text-stone-700">Purity: <strong><?= htmlspecialchars($order['metal_purity']) ?></strong> • Wt: <strong><?= number_format((float)$order['approx_weight'], 3) ?>g</strong></p>
                        <p class="text-stone-700">Rate: ₹<?= number_format((float)$order['rate_per_gram'], 2) ?>/g • Making: <?= number_format((float)$order['making_pct'], 1) ?>%</p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[10px] uppercase font-bold text-[#7A172A]">Dates & Status</p>
                        <p class="text-stone-700">Order Date: <strong><?= date('d M Y', strtotime($order['created_at'])) ?></strong></p>
                        <p class="text-stone-700">Delivery Date: <strong class="text-[#4A0E17]"><?= $order['delivery_date'] ? date('d M Y', strtotime($order['delivery_date'])) : 'As Confirmed' ?></strong></p>
                        <p class="text-stone-700">Status: <strong><?= htmlspecialchars($order['status']) ?></strong></p>
                    </div>
                </div>

                <?php if (!empty($order['design_notes'])): ?>
                <div class="bg-amber-50/70 border border-amber-300/60 rounded-lg px-3 py-2 text-[11px] text-stone-800">
                    <strong>Design / Size / Workshop Notes:</strong> <?= htmlspecialchars($order['design_notes']) ?>
                </div>
                <?php endif; ?>

                <!-- Financials Bar -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                    <div class="border border-stone-200 rounded-lg p-2">
                        <p class="text-[10px] text-stone-500 uppercase">Est. Total (incl. GST)</p>
                        <p class="font-bold text-sm text-stone-900">₹<?= number_format((float)$order['estimated_total'], 2) ?></p>
                    </div>
                    <div class="border border-emerald-200 bg-emerald-50/60 rounded-lg p-2">
                        <p class="text-[10px] text-emerald-800 uppercase">Cash/UPI Advance</p>
                        <p class="font-bold text-sm text-emerald-700">₹<?= number_format((float)$order['advance_paid'], 2) ?></p>
                    </div>
                    <div class="border border-amber-200 bg-amber-50/60 rounded-lg p-2">
                        <p class="text-[10px] text-amber-800 uppercase">Old Gold Adjusted</p>
                        <p class="font-bold text-sm text-amber-800">₹<?= number_format((float)$order['old_gold_advance'], 2) ?></p>
                    </div>
                    <div class="border-2 border-[#4A0E17] bg-[#3D0A14] text-white rounded-lg p-2">
                        <p class="text-[10px] text-[#FBE18D] uppercase">Balance Due</p>
                        <p class="font-extrabold text-sm text-[#FBE18D]">₹<?= number_format((float)$order['balance_due'], 2) ?></p>
                    </div>
                </div>

                <div class="flex justify-between items-end pt-3 text-[11px] text-stone-600">
                    <span><?= htmlspecialchars($cp['sub']) ?></span>
                    <div class="flex gap-8">
                        <span>Customer Sign: _____________</span>
                        <span class="font-bold text-[#4A0E17]">For <?= htmlspecialchars($shop['shop_name']) ?>: _____________</span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($cIdx === 0): ?>
        <!-- Scissors / Tear Line Between Customer Copy & Owner Copy -->
        <div class="flex items-center gap-3 text-[10px] uppercase tracking-widest text-stone-400 font-bold">
            <div class="flex-1 border-t-2 border-dashed border-stone-400"></div>
            <span>✂ CUT HERE — UPPER COPY FOR CUSTOMER • LOWER COPY FOR SHOWROOM RECORD ✂</span>
            <div class="flex-1 border-t-2 border-dashed border-stone-400"></div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <script>
        const orderPdfName = <?= json_encode($order['order_no'] . '_Order_Slip.pdf') ?>;
        const waOrderUrl = <?= json_encode($waDirectUrl) ?>;
        const waOrderText = <?= json_encode($waMsg) ?>;

        function getOrderPdfOpts() {
            return {
                margin: 0.2,
                filename: orderPdfName,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
            };
        }

        function downloadDualPdf() {
            html2pdf().set(getOrderPdfOpts()).from(document.getElementById('dualSlipSheet')).save();
        }

        async function sendOrderPdfWhatsApp() {
            const btn = document.getElementById('waOrderBtn');
            btn.disabled = true;
            btn.innerText = '⏳ Generating Order PDF...';
            try {
                const blob = await html2pdf().set(getOrderPdfOpts()).from(document.getElementById('dualSlipSheet')).outputPdf('blob');
                const file = new File([blob], orderPdfName, { type: 'application/pdf' });
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({ files: [file], title: orderPdfName, text: waOrderText });
                } else {
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = orderPdfName;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                    window.open(waOrderUrl, '_blank');
                }
            } catch (e) {
                window.open(waOrderUrl, '_blank');
            } finally {
                btn.disabled = false;
                btn.innerText = '💬 Send Customer Copy on WhatsApp';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (new URLSearchParams(window.location.search).get('wa') === '1') {
                setTimeout(() => sendOrderPdfWhatsApp(), 500);
            }
        });
    </script>
</body>
</html>
