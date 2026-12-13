<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['pk_admin_id'])) {
    header('Location: login.php');
    exit;
}

$toastTrigger = null;

// Fetch Live Rates & Dynamic Purities
$rates = $pdo->query("SELECT * FROM metal_rates WHERE id = 1")->fetch();
$puritiesList = $pdo->query("SELECT * FROM purities ORDER BY id ASC")->fetchAll();
$productsList = $pdo->query("SELECT * FROM products ORDER BY name ASC")->fetchAll();

function getPurityRate($purityName, $rates, $puritiesList) {
    foreach ($puritiesList as $pu) {
        if ($pu['name'] === $purityName) {
            return match($pu['rate_source']) {
                'gold_24k' => (float)$rates['gold_24k'],
                'gold_22k' => (float)$rates['gold_22k'],
                'gold_18k' => (float)$rates['gold_18k'],
                'silver_1g' => (float)$rates['silver_1g'],
                'custom_pct' => round((float)$rates['gold_24k'] * ((float)$pu['pct_of_24k'] / 100), 2),
                default => (float)$rates['gold_22k']
            };
        }
    }
    return match($purityName) {
        '24K' => (float)$rates['gold_24k'],
        '22K' => (float)$rates['gold_22k'],
        '18K' => (float)$rates['gold_18k'],
        '14K' => round((float)$rates['gold_24k'] * 0.585, 2),
        '925 Silver' => (float)$rates['silver_1g'],
        default => (float)$rates['gold_22k']
    };
}

// Create OR Update Sale Invoice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_invoice'])) {
    $editInvoiceId = (int)($_POST['edit_invoice_id'] ?? 0);
    $custName = trim($_POST['customer_name']);
    $custPhone = trim($_POST['customer_phone']);
    $custAddress = trim($_POST['customer_address']);
    $custPanGst = strtoupper(trim($_POST['customer_pan_gst']));
    $payMode = $_POST['payment_mode'];
    $oldGoldDed = max(0, (float)($_POST['old_gold_deduction'] ?? 0));
    $notes = trim($_POST['notes']);

    $itemNames = $_POST['item_name'] ?? [];
    $skus = $_POST['sku'] ?? [];
    $huids = $_POST['huid_code'] ?? [];
    $purities = $_POST['purity'] ?? [];
    $weights = $_POST['net_weight'] ?? [];
    $itemRates = $_POST['rate_per_gram'] ?? [];
    $stones = $_POST['stone_charge'] ?? [];
    $makings = $_POST['making_pct'] ?? [];

    $validItems = [];
    $subtotal = 0;

    for ($i = 0; $i < count($itemNames); $i++) {
        $name = trim($itemNames[$i]);
        $wt = (float)($weights[$i] ?? 0);
        if ($name === '' || $wt <= 0) continue;

        $rate = (float)($itemRates[$i] ?? 0);
        $stone = (float)($stones[$i] ?? 0);
        $mkPct = (float)($makings[$i] ?? 0);

        $metalVal = $wt * $rate;
        $makingVal = $metalVal * ($mkPct / 100);
        $lineTotal = round($metalVal + $makingVal + $stone, 2);
        $subtotal += $lineTotal;

        $validItems[] = [
            'sku' => strtoupper(trim($skus[$i] ?? '')),
            'name' => $name,
            'huid' => strtoupper(trim($huids[$i] ?? '')),
            'purity' => $purities[$i] ?? '22K',
            'weight' => $wt,
            'rate' => $rate,
            'stone' => $stone,
            'making_pct' => $mkPct,
            'line_total' => $lineTotal
        ];
    }

    if (empty($validItems)) {
        $toastTrigger = ['type' => 'error', 'msg' => 'Please add at least one jewellery item with valid weight.'];
    } else {
        $taxable = max(0, round($subtotal - $oldGoldDed, 2));
        $gst = round($taxable * 0.03, 2);
        $grandTotal = round($taxable + $gst, 2);

        $pdo->beginTransaction();
        try {
            if ($editInvoiceId > 0) {
                $stmtUpd = $pdo->prepare("UPDATE invoices SET customer_name=?, customer_phone=?, customer_address=?, customer_pan_gst=?, payment_mode=?, subtotal=?, old_gold_deduction=?, taxable_amount=?, gst_amount=?, grand_total=?, notes=? WHERE id=?");
                $stmtUpd->execute([
                    $custName,
                    $custPhone,
                    $custAddress,
                    $custPanGst,
                    $payMode,
                    $subtotal,
                    $oldGoldDed,
                    $taxable,
                    $gst,
                    $grandTotal,
                    $notes,
                    $editInvoiceId
                ]);

                $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$editInvoiceId]);
                $invoiceId = $editInvoiceId;
            } else {
                $nextId = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) + 1 FROM invoices")->fetchColumn();
                $invoiceNo = 'PKJ-' . date('Y') . '-' . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);

                $stmtInv = $pdo->prepare("INSERT INTO invoices (invoice_no, customer_name, customer_phone, customer_address, customer_pan_gst, payment_mode, subtotal, old_gold_deduction, taxable_amount, gst_amount, grand_total, notes, sold_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtInv->execute([
                    $invoiceNo,
                    $custName,
                    $custPhone,
                    $custAddress,
                    $custPanGst,
                    $payMode,
                    $subtotal,
                    $oldGoldDed,
                    $taxable,
                    $gst,
                    $grandTotal,
                    $notes,
                    $_SESSION['pk_admin_user'] ?? 'Admin'
                ]);
                $invoiceId = (int)$pdo->lastInsertId();
            }

            $stmtItem = $pdo->prepare("INSERT INTO invoice_items (invoice_id, sku, item_name, huid_code, purity, net_weight, rate_per_gram, stone_charge, making_pct, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($validItems as $vi) {
                $stmtItem->execute([
                    $invoiceId,
                    $vi['sku'],
                    $vi['name'],
                    $vi['huid'],
                    $vi['purity'],
                    $vi['weight'],
                    $vi['rate'],
                    $vi['stone'],
                    $vi['making_pct'],
                    $vi['line_total']
                ]);
            }

            $pdo->commit();
            header("Location: invoice_pdf.php?id=" . $invoiceId . ($editInvoiceId > 0 ? "&updated=1" : "&created=1"));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $toastTrigger = ['type' => 'error', 'msg' => 'Error saving invoice: ' . $e->getMessage()];
        }
    }
}

// Delete Invoice
if (isset($_GET['delete_invoice'])) {
    $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt->execute([(int)$_GET['delete_invoice']]);
    header('Location: billing.php?deleted=1');
    exit;
}

if (isset($_GET['deleted'])) {
    $toastTrigger = ['type' => 'info', 'msg' => 'Invoice record deleted.'];
}

// Load Existing Invoice if ?edit=ID is passed
$editInvoice = null;
$editItemsJson = [];
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtE = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmtE->execute([$editId]);
    $editInvoice = $stmtE->fetch();

    if ($editInvoice) {
        $stmtEI = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC");
        $stmtEI->execute([$editId]);
        foreach ($stmtEI->fetchAll() as $row) {
            $editItemsJson[] = [
                'sku' => $row['sku'],
                'name' => $row['item_name'],
                'huid' => $row['huid_code'],
                'purity' => $row['purity'],
                'weight' => (float)$row['net_weight'],
                'rate' => (float)$row['rate_per_gram'],
                'making' => (float)$row['making_pct'],
                'stone' => (float)$row['stone_charge']
            ];
        }
        $toastTrigger = ['type' => 'info', 'msg' => 'Editing Invoice ' . $editInvoice['invoice_no']];
    }
}

$purityRatesMap = [];
foreach ($puritiesList as $pu) {
    $purityRatesMap[$pu['name']] = getPurityRate($pu['name'], $rates, $puritiesList);
}

$invoices = $pdo->query("SELECT i.*, (SELECT COUNT(*) FROM invoice_items WHERE invoice_id = i.id) AS item_count FROM invoices i ORDER BY i.id DESC")->fetchAll();
$totalSalesRevenue = $pdo->query("SELECT IFNULL(SUM(grand_total), 0) FROM invoices")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Showroom POS & Billing | PK JWELLERS</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .gold-btn {
            background: linear-gradient(135deg, #FBE18D 0%, #D4AF37 55%, #B8922E 100%);
            color: #1A0509 !important;
        }
    </style>
    <?php include '../theme_assets.php'; ?>
</head>
<body class="font-['Plus_Jakarta_Sans'] pb-16">

    <!-- Top Admin Bar -->
    <header class="glass sticky top-0 z-30 border-b border-[#E5BE53]/25 px-4 sm:px-8 py-4">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="dashboard.php"><img src="../logo.svg?v=2" alt="PK JWELLERS" class="pk-brand-logo w-11 h-11 rounded-full object-cover shrink-0 shadow"></a>
                <div>
                    <h1 class="font-['Cinzel'] text-lg sm:text-xl font-bold text-gold-bright">SHOWROOM POS & BILLING</h1>
                    <p class="text-[11px] text-stone-400">Live Metal Tax Invoice & Customer Sales Ledger</p>
                </div>
            </div>
            <div class="flex items-center gap-2.5 sm:gap-3">
                <button type="button" onclick="togglePkTheme()" class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-[#E5BE53]/35 text-xs font-semibold text-gold-bright transition">
                    <span class="theme-toggle-icon">☀️</span>
                    <span class="theme-toggle-label hidden sm:inline">Light</span>
                </button>
                <a href="dashboard.php" class="text-xs bg-white/10 hover:bg-white/15 border border-white/15 px-4 py-2 rounded-xl text-stone-200">
                    ← Dashboard
                </a>
                <a href="logout.php" class="text-xs bg-red-950/80 hover:bg-red-900 border border-red-500/30 px-4 py-2 rounded-xl text-red-200">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-8 mt-8 space-y-8">
        <!-- Sales Summary KPIs -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">Total Bills Generated</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-gold-bright mt-1"><?= count($invoices) ?></p>
            </div>
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">Total Showroom Sales</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-emerald-400 mt-1">₹<?= number_format((float)$totalSalesRevenue, 2) ?></p>
            </div>
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">Live 22K Rate</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-white mt-1">₹<?= number_format((float)$rates['gold_22k'], 2) ?>/g</p>
            </div>
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">GST Standard</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-gold-bright mt-1">3.0% <span class="text-xs font-sans text-stone-400">(1.5+1.5)</span></p>
            </div>
        </div>

        <!-- Create OR Edit Tax Invoice Form -->
        <section id="billingFormSection" class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-wrap justify-between items-center gap-3 pb-5 border-b border-white/10">
                <div>
                    <?php if ($editInvoice): ?>
                        <div class="flex items-center gap-2.5">
                            <span class="bg-amber-500/20 border border-amber-400/50 text-amber-300 text-[10px] font-bold uppercase tracking-widest px-2.5 py-0.5 rounded-full">
                                Edit Mode • <?= htmlspecialchars($editInvoice['invoice_no']) ?>
                            </span>
                            <a href="orders.php" class="text-xs bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg">Custom Orders</a>
                <a href="billing.php" class="text-xs text-stone-400 hover:text-white underline">Cancel Edit (New Bill)</a>
                        </div>
                        <h2 class="font-['Cinzel'] text-xl sm:text-2xl font-bold text-gold-bright mt-1">Edit BIS Tax Invoice</h2>
                    <?php else: ?>
                        <span class="text-[10px] uppercase tracking-widest text-gold font-bold">New Customer Sale</span>
                        <h2 class="font-['Cinzel'] text-xl sm:text-2xl font-bold text-gold-bright mt-0.5">Create BIS Tax Invoice</h2>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-2">
                    <select id="catalogueQuickPick" class="pk-select rounded-xl px-3.5 py-2 text-xs max-w-[230px]">
                        <option value="">-- Quick Pick from Catalogue --</option>
                        <?php foreach ($productsList as $pr): ?>
                            <option value='<?= htmlspecialchars(json_encode([
                                "sku" => $pr["sku"],
                                "name" => $pr["name"],
                                "purity" => $pr["purity"],
                                "weight" => $pr["net_weight"],
                                "making" => $pr["making_charge_pct"]
                            ]), ENT_QUOTES) ?>'>
                                <?= htmlspecialchars($pr['sku']) ?> — <?= htmlspecialchars($pr['name']) ?> (<?= $pr['net_weight'] ?>g)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" onclick="addFromCatalogue()" class="text-xs bg-white/10 hover:bg-white/20 border border-[#E5BE53]/40 px-3.5 py-2 rounded-xl text-gold-bright font-semibold">
                        + Insert Item
                    </button>
                </div>
            </div>

            <form method="POST" class="mt-6 space-y-6 text-sm">
                <input type="hidden" name="edit_invoice_id" value="<?= $editInvoice ? (int)$editInvoice['id'] : 0 ?>">

                <!-- Customer Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Customer Full Name *</label>
                        <input type="text" name="customer_name" required value="<?= htmlspecialchars($editInvoice['customer_name'] ?? '') ?>" placeholder="e.g., Anjali Sharma"
                               class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Mobile / WhatsApp *</label>
                        <input type="tel" name="customer_phone" required value="<?= htmlspecialchars($editInvoice['customer_phone'] ?? '') ?>" placeholder="e.g., 9876543210"
                               class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">PAN / GSTIN (Optional)</label>
                        <input type="text" name="customer_pan_gst" value="<?= htmlspecialchars($editInvoice['customer_pan_gst'] ?? '') ?>" placeholder="PAN for >₹2L billing"
                               class="w-full rounded-xl border px-3.5 py-2.5 uppercase focus:border-[#E5BE53] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Payment Mode</label>
                        <?php $selPay = $editInvoice['payment_mode'] ?? 'UPI'; ?>
                        <select name="payment_mode" class="pk-select w-full rounded-xl px-3.5 py-2.5">
                            <?php foreach (['UPI' => 'UPI / QR Scan', 'Cash' => 'Cash', 'Card' => 'Debit / Credit Card', 'Bank Transfer' => 'NEFT / RTGS', 'Mixed' => 'Mixed (Old Gold + Cash/UPI)'] as $val => $lbl): ?>
                                <option value="<?= $val ?>" <?= $selPay === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <label class="block text-xs text-stone-300 mb-1">Customer Address</label>
                        <input type="text" name="customer_address" value="<?= htmlspecialchars($editInvoice['customer_address'] ?? '') ?>" placeholder="House/Street, City, State, PIN"
                               class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                    </div>
                </div>

                <!-- Dynamic Jewellery Items Table -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-widest text-gold">Jewellery Items & Live Metal Calculation</h3>
                        <button type="button" onclick="addBlankRow()" class="text-xs bg-[#3D0A14] hover:bg-[#5E1120] border border-[#E5BE53]/40 px-3.5 py-1.5 rounded-xl text-[#FBE18D] font-semibold">
                            + Add Custom Row
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs min-w-[920px]" id="invoiceItemsTable">
                            <thead class="text-stone-400 border-b border-white/10 uppercase text-[10px]">
                                <tr>
                                    <th class="py-2.5 pr-2">SKU</th>
                                    <th class="py-2.5 pr-2">Jewellery Description *</th>
                                    <th class="py-2.5 pr-2">6-Digit HUID</th>
                                    <th class="py-2.5 pr-2">Purity</th>
                                    <th class="py-2.5 pr-2">Net Wt (g) *</th>
                                    <th class="py-2.5 pr-2">Rate (₹/g)</th>
                                    <th class="py-2.5 pr-2">Making (%)</th>
                                    <th class="py-2.5 pr-2">Stone (₹)</th>
                                    <th class="py-2.5 pr-2 text-right">Line Total (₹)</th>
                                    <th class="py-2.5 text-center">×</th>
                                </tr>
                            </thead>
                            <tbody id="invoiceRowsBody" class="divide-y divide-white/10"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Totals & Old Gold Adjustment -->
                <div class="grid lg:grid-cols-12 gap-6 pt-4 border-t border-white/10 items-start">
                    <div class="lg:col-span-6 space-y-3">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Old Gold Exchange Deduction (₹) — Optional</label>
                            <input type="number" step="0.01" min="0" name="old_gold_deduction" id="oldGoldInput" value="<?= $editInvoice ? (float)$editInvoice['old_gold_deduction'] : 0 ?>" oninput="recalcTotals()"
                                   class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Invoice Remarks / Hallmark Note</label>
                            <input type="text" name="notes" value="<?= htmlspecialchars($editInvoice['notes'] ?? '100% BIS 916 HUID Hallmarked Jewellery. Goods once sold can be exchanged as per showroom policy.') ?>"
                                   class="w-full rounded-xl border px-4 py-2.5 text-xs focus:border-[#E5BE53] focus:outline-none">
                        </div>
                    </div>

                    <div class="lg:col-span-6 bg-white/5 rounded-2xl p-5 border border-[#E5BE53]/30 space-y-2.5 text-sm">
                        <div class="flex justify-between text-stone-300">
                            <span>Items Subtotal (Metal + Making + Stone)</span>
                            <strong id="dispSubtotal" class="text-white">₹0.00</strong>
                        </div>
                        <div class="flex justify-between text-stone-300">
                            <span>Less: Old Gold Exchange Credit</span>
                            <span id="dispOldGold" class="text-emerald-400">- ₹0.00</span>
                        </div>
                        <div class="flex justify-between text-stone-300">
                            <span>Taxable Value</span>
                            <span id="dispTaxable">₹0.00</span>
                        </div>
                        <div class="flex justify-between text-stone-300">
                            <span>GST @ 3% (CGST 1.5% + SGST 1.5%)</span>
                            <span id="dispGst">₹0.00</span>
                        </div>
                        <div class="flex justify-between border-t border-white/15 pt-3 text-lg font-bold">
                            <span class="text-white">Grand Payable Total</span>
                            <span id="dispGrandTotal" class="font-['Cinzel'] text-gold-bright text-xl">₹0.00</span>
                        </div>

                        <div class="pt-3 flex flex-wrap gap-2.5">
                            <button type="submit" name="generate_invoice" class="flex-1 gold-btn font-bold py-3.5 rounded-xl text-xs uppercase tracking-wider shadow-lg">
                                <?= $editInvoice ? 'Update Invoice & View PDF →' : 'Save Sale & Generate PDF Tax Invoice →' ?>
                            </button>
                            <?php if ($editInvoice): ?>
                                <a href="orders.php" class="text-xs bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg">Custom Orders</a>
                <a href="billing.php" class="px-5 py-3.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 border border-white/15 text-stone-200">
                                    Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <!-- Customer Sales & Invoice Ledger -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-4">Customer Sales & Invoice History (<?= count($invoices) ?>)</h2>
            <?php if (empty($invoices)): ?>
                <p class="text-sm text-stone-400">No invoices generated yet. Create your first customer sale above!</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="text-stone-400 border-b border-white/10 uppercase text-[11px]">
                            <tr>
                                <th class="py-3">Invoice #</th>
                                <th class="py-3">Customer Details</th>
                                <th class="py-3">Items / Mode</th>
                                <th class="py-3">Grand Total</th>
                                <th class="py-3 text-right">PDF & Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($invoices as $inv): ?>
                            <tr class="<?= ($editInvoice && (int)$editInvoice['id'] === (int)$inv['id']) ? 'bg-amber-500/10' : '' ?>">
                                <td class="py-3.5 pr-3">
                                    <p class="font-bold text-gold-bright"><?= htmlspecialchars($inv['invoice_no']) ?></p>
                                    <p class="text-[11px] text-stone-400"><?= date('d M Y, h:i A', strtotime($inv['created_at'])) ?></p>
                                </td>
                                <td class="py-3.5 pr-3">
                                    <p class="font-semibold text-white"><?= htmlspecialchars($inv['customer_name']) ?></p>
                                    <p class="text-xs text-stone-400">📞 <?= htmlspecialchars($inv['customer_phone']) ?> <?= $inv['customer_address'] ? '• ' . htmlspecialchars($inv['customer_address']) : '' ?></p>
                                </td>
                                <td class="py-3.5 pr-3">
                                    <span class="bg-white/10 border border-white/15 px-2.5 py-1 rounded-lg text-xs text-stone-200">
                                        <?= $inv['item_count'] ?> item(s) • <?= htmlspecialchars($inv['payment_mode']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 pr-3 font-bold text-emerald-400">
                                    ₹<?= number_format((float)$inv['grand_total'], 2) ?>
                                </td>
                                <td class="py-3.5 text-right whitespace-nowrap space-x-1.5">
                                    <a href="invoice_pdf.php?id=<?= $inv['id'] ?>" target="_blank"
                                       class="inline-block gold-btn font-bold text-xs px-3 py-1.5 rounded-lg">
                                        PDF ↗
                                    </a>
                                    <a href="invoice_pdf.php?id=<?= $inv['id'] ?>&wa=1" target="_blank"
                                       class="inline-block bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs px-3 py-1.5 rounded-lg">
                                        WhatsApp
                                    </a>
                                    <a href="?edit=<?= $inv['id'] ?>#billingFormSection"
                                       class="inline-block bg-white/10 hover:bg-white/20 border border-[#E5BE53]/40 text-gold-bright font-semibold text-xs px-3 py-1.5 rounded-lg">
                                        Edit
                                    </a>
                                    <button type="button" onclick="openGlassConfirm('Delete invoice <?= htmlspecialchars($inv['invoice_no']) ?>?', '?delete_invoice=<?= $inv['id'] ?>')"
                                            class="text-xs bg-red-900/80 hover:bg-red-800 border border-red-500/30 px-2.5 py-1.5 rounded-lg text-red-200">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include '../assets_toast.php'; ?>

    <script>
        const purityRates = <?= json_encode($purityRatesMap) ?>;
        const purityNames = Object.keys(purityRates);
        const existingEditItems = <?= json_encode($editItemsJson) ?>;

        function buildPurityOptions(selectedPurity) {
            let list = [...purityNames];
            if (selectedPurity && !list.includes(selectedPurity)) {
                list.unshift(selectedPurity);
            }
            return list.map(p => `<option value="${p}" ${p === selectedPurity ? 'selected' : ''}>${p}</option>`).join('');
        }

        function escAttr(val) {
            return String(val ?? '').replace(/"/g, '&quot;');
        }

        function addBlankRow(prefill = null) {
            const tbody = document.getElementById('invoiceRowsBody');
            const tr = document.createElement('tr');
            const purity = prefill?.purity || (purityNames.includes('22K') ? '22K' : purityNames[0]);
            const rate = (prefill && prefill.rate !== undefined) ? prefill.rate : (purityRates[purity] || 0);
            const stone = (prefill && prefill.stone !== undefined) ? prefill.stone : 0;

            tr.innerHTML = `
                <td class="py-2 pr-2"><input type="text" name="sku[]" value="${escAttr(prefill?.sku || '')}" placeholder="PK-01" class="w-20 rounded-lg border px-2.5 py-2 text-xs uppercase"></td>
                <td class="py-2 pr-2"><input type="text" name="item_name[]" required value="${escAttr(prefill?.name || '')}" placeholder="Gold Necklace / Ring" class="w-44 rounded-lg border px-2.5 py-2 text-xs"></td>
                <td class="py-2 pr-2"><input type="text" name="huid_code[]" value="${escAttr(prefill?.huid || '')}" placeholder="HUID916" class="w-24 rounded-lg border px-2.5 py-2 text-xs uppercase"></td>
                <td class="py-2 pr-2">
                    <select name="purity[]" onchange="onRowPurityChange(this)" class="pk-select rounded-lg px-2.5 py-2 text-xs w-28">
                        ${buildPurityOptions(purity)}
                    </select>
                </td>
                <td class="py-2 pr-2"><input type="number" step="0.001" min="0.001" name="net_weight[]" required value="${escAttr(prefill?.weight || '')}" placeholder="10.000" oninput="recalcTotals()" class="row-wt w-24 rounded-lg border px-2.5 py-2 text-xs"></td>
                <td class="py-2 pr-2"><input type="number" step="0.01" name="rate_per_gram[]" value="${rate}" oninput="recalcTotals()" class="row-rate w-24 rounded-lg border px-2.5 py-2 text-xs"></td>
                <td class="py-2 pr-2"><input type="number" step="0.1" name="making_pct[]" value="${prefill?.making ?? 12}" oninput="recalcTotals()" class="row-mk w-20 rounded-lg border px-2.5 py-2 text-xs"></td>
                <td class="py-2 pr-2"><input type="number" step="0.01" name="stone_charge[]" value="${stone}" oninput="recalcTotals()" class="row-stone w-24 rounded-lg border px-2.5 py-2 text-xs"></td>
                <td class="py-2 pr-2 text-right font-bold text-gold-bright row-total">₹0.00</td>
                <td class="py-2 text-center"><button type="button" onclick="removeRow(this)" class="text-red-400 hover:text-red-300 font-bold px-2">✕</button></td>
            `;
            tbody.appendChild(tr);
            recalcTotals();
        }

        function addFromCatalogue() {
            const sel = document.getElementById('catalogueQuickPick');
            if (!sel.value) {
                showToast('Select an item from the catalogue dropdown first', 'info');
                return;
            }
            const data = JSON.parse(sel.value);
            addBlankRow(data);
            showToast('Added ' + data.name + ' to invoice', 'success');
        }

        function onRowPurityChange(sel) {
            const tr = sel.closest('tr');
            const rateInput = tr.querySelector('.row-rate');
            rateInput.value = purityRates[sel.value] || 0;
            recalcTotals();
        }

        function removeRow(btn) {
            const tbody = document.getElementById('invoiceRowsBody');
            if (tbody.children.length > 1) {
                btn.closest('tr').remove();
                recalcTotals();
            } else {
                showToast('At least one item row is required', 'error');
            }
        }

        function recalcTotals() {
            let subtotal = 0;
            document.querySelectorAll('#invoiceRowsBody tr').forEach(tr => {
                const wt = parseFloat(tr.querySelector('.row-wt').value) || 0;
                const rate = parseFloat(tr.querySelector('.row-rate').value) || 0;
                const mk = parseFloat(tr.querySelector('.row-mk').value) || 0;
                const stone = parseFloat(tr.querySelector('.row-stone').value) || 0;

                const metal = wt * rate;
                const makingVal = metal * (mk / 100);
                const lineTotal = metal + makingVal + stone;
                subtotal += lineTotal;

                tr.querySelector('.row-total').innerText = '₹' + lineTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            });

            const oldGold = parseFloat(document.getElementById('oldGoldInput').value) || 0;
            const taxable = Math.max(0, subtotal - oldGold);
            const gst = taxable * 0.03;
            const grand = taxable + gst;

            document.getElementById('dispSubtotal').innerText = '₹' + subtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('dispOldGold').innerText = '- ₹' + oldGold.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('dispTaxable').innerText = '₹' + taxable.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('dispGst').innerText = '₹' + gst.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('dispGrandTotal').innerText = '₹' + grand.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (existingEditItems && existingEditItems.length > 0) {
                existingEditItems.forEach(item => addBlankRow(item));
            } else {
                addBlankRow();
            }
        });

        <?php if ($toastTrigger): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast(<?= json_encode($toastTrigger['msg']) ?>, <?= json_encode($toastTrigger['type']) ?>);
        });
        <?php endif; ?>
    </script>
</body>
</html>
