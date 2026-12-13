<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['pk_admin_id'])) {
    header('Location: login.php');
    exit;
}

$shop = $pdo->query("SELECT * FROM shop_settings WHERE id = 1")->fetch();
$rates = $pdo->query("SELECT * FROM metal_rates ORDER BY id ASC")->fetchAll();
$purities = []; try { foreach ($pdo->query("SELECT * FROM purities ORDER BY id ASC")->fetchAll() as $pu) { $purities[] = ["purity_name" => $pu["name"]]; } } catch (Throwable $e) { $purities = [["purity_name" => "22K"], ["purity_name" => "18K"], ["purity_name" => "24K"]]; }

$msg = '';
$err = '';

// Quick Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_id'])) {
    $oid = (int)$_POST['update_status_id'];
    $st = trim($_POST['status'] ?? 'In Workshop');
    $pdo->prepare("UPDATE custom_orders SET status = ? WHERE id = ?")->execute([$st, $oid]);
    $msg = "Order status updated to '{$st}'.";
}

// Delete Order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order_id'])) {
    $oid = (int)$_POST['delete_order_id'];
    $pdo->prepare("DELETE FROM custom_orders WHERE id = ?")->execute([$oid]);
    $msg = "Custom order record deleted.";
}

// Save New or Edited Custom Order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_custom_order'])) {
    $editId         = (int)($_POST['edit_id'] ?? 0);
    $customerName   = trim($_POST['customer_name'] ?? '');
    $customerPhone  = trim($_POST['customer_phone'] ?? '');
    $customerAddr   = trim($_POST['customer_address'] ?? '');
    $itemTitle      = trim($_POST['item_title'] ?? '');
    $metalPurity    = trim($_POST['metal_purity'] ?? '22K Gold');
    $approxWeight   = max(0, (float)($_POST['approx_weight'] ?? 0));
    $ratePerGram    = max(0, (float)($_POST['rate_per_gram'] ?? 0));
    $makingPct      = max(0, (float)($_POST['making_pct'] ?? 0));
    $stoneCharge    = max(0, (float)($_POST['stone_charge'] ?? 0));
    $advancePaid    = max(0, (float)($_POST['advance_paid'] ?? 0));
    $oldGoldAdv     = max(0, (float)($_POST['old_gold_advance'] ?? 0));
    $paymentMode    = trim($_POST['payment_mode'] ?? 'Cash');
    $deliveryDate   = !empty($_POST['delivery_date']) ? $_POST['delivery_date'] : null;
    $designNotes    = trim($_POST['design_notes'] ?? '');
    $status         = trim($_POST['status'] ?? 'In Workshop');

    if ($customerName === '' || $customerPhone === '' || $itemTitle === '') {
        $err = "Customer Name, Mobile Number, and Jewellery Order Item are required.";
    } else {
        $metalVal = $approxWeight * $ratePerGram;
        $makingVal = $metalVal * ($makingPct / 100);
        $sub = $metalVal + $makingVal + $stoneCharge;
        $estTotal = round($sub * 1.03, 2); // Incl. 3% GST estimate
        $balanceDue = round(max(0, $estTotal - $advancePaid - $oldGoldAdv), 2);

        if ($editId > 0) {
            $stmt = $pdo->prepare("UPDATE custom_orders SET customer_name=?, customer_phone=?, customer_address=?, item_title=?, metal_purity=?, approx_weight=?, rate_per_gram=?, making_pct=?, stone_charge=?, estimated_total=?, advance_paid=?, old_gold_advance=?, balance_due=?, payment_mode=?, delivery_date=?, design_notes=?, status=? WHERE id=?");
            $stmt->execute([
                $customerName, $customerPhone, $customerAddr, $itemTitle, $metalPurity,
                $approxWeight, $ratePerGram, $makingPct, $stoneCharge, $estTotal,
                $advancePaid, $oldGoldAdv, $balanceDue, $paymentMode, $deliveryDate,
                $designNotes, $status, $editId
            ]);
            header("Location: order_slip_pdf.php?id=" . $editId);
            exit;
        } else {
            $orderNo = 'PK-ORD-' . date('Ymd') . '-' . rand(100, 999);
            $stmt = $pdo->prepare("INSERT INTO custom_orders (order_no, customer_name, customer_phone, customer_address, item_title, metal_purity, approx_weight, rate_per_gram, making_pct, stone_charge, estimated_total, advance_paid, old_gold_advance, balance_due, payment_mode, delivery_date, design_notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $orderNo, $customerName, $customerPhone, $customerAddr, $itemTitle, $metalPurity,
                $approxWeight, $ratePerGram, $makingPct, $stoneCharge, $estTotal,
                $advancePaid, $oldGoldAdv, $balanceDue, $paymentMode, $deliveryDate,
                $designNotes, $status
            ]);
            $newId = $pdo->lastInsertId();
            header("Location: order_slip_pdf.php?id=" . $newId);
            exit;
        }
    }
}

$editOrder = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editOrder = $stmt->fetch();
}

$orders = $pdo->query("SELECT * FROM custom_orders ORDER BY id DESC")->fetchAll();
$defaultGoldRate = (float)($rates[0]['gold_22k'] ?? 7200);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Jewellery Orders | <?= htmlspecialchars($shop['shop_name']) ?></title>
    <link rel="icon" type="image/svg+xml" href="../logo.svg?v=4">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php include '../theme_assets.php'; ?>
    <style>
        .gold-btn { background: linear-gradient(135deg, #FBE18D 0%, #D4AF37 50%, #9E7B1C 100%); color: #1A0509; }
    </style>
</head>
<body class="font-['Plus_Jakarta_Sans'] min-h-screen pb-14">

    <!-- Top Admin Nav -->
    <header class="glass sticky top-0 z-40 border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="dashboard.php"><img src="../logo.svg?v=4" alt="PK Logo" class="pk-brand-logo w-11 h-11 rounded-full object-cover shrink-0 shadow"></a>
                <div>
                    <h1 class="font-['Cinzel'] font-bold text-sm sm:text-base text-gold-bright"><?= htmlspecialchars($shop['shop_name']) ?> — Custom Orders</h1>
                    <p class="text-[11px] text-stone-400">Customer Order Book • Dual-Copy Receipt & Workshop Record</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button onclick="togglePkTheme()" type="button" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-semibold flex items-center gap-1.5">
                    <span class="theme-toggle-icon">☀️</span>
                    <span class="theme-toggle-label hidden sm:inline">Light</span>
                </button>
                <a href="dashboard.php" class="text-xs bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg">Dashboard</a>
                <a href="billing.php" class="text-xs bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg">POS Billing</a>
                <a href="profile.php" class="text-xs bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg">Profile & Map</a>
                <a href="logout.php" class="text-xs bg-rose-950/80 border border-rose-500/30 text-rose-200 px-3 py-1.5 rounded-lg">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 pt-8 space-y-8">
        <?php if ($msg): ?>
            <div class="glass rounded-2xl p-4 border-emerald-500/40 text-emerald-300 text-sm">✓ <?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="glass rounded-2xl p-4 border-rose-500/40 text-rose-300 text-sm">⚠ <?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <!-- New / Edit Order Form -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <div>
                    <p class="text-xs uppercase tracking-widest text-gold font-bold"><?= $editOrder ? 'Edit Order #' . htmlspecialchars($editOrder['order_no']) : 'New Customer Order Booking' ?></p>
                    <h2 class="font-['Cinzel'] text-xl sm:text-2xl font-bold text-white mt-0.5">
                        <?= $editOrder ? 'Update Jewellery Order Details' : 'Book Custom Jewellery Order' ?>
                    </h2>
                </div>
                <?php if ($editOrder): ?>
                    <a href="orders.php" class="text-xs bg-white/10 hover:bg-white/20 px-3.5 py-2 rounded-xl">+ New Order</a>
                <?php endif; ?>
            </div>

            <form method="POST" class="space-y-6 text-sm">
                <input type="hidden" name="save_custom_order" value="1">
                <input type="hidden" name="edit_id" value="<?= $editOrder ? (int)$editOrder['id'] : 0 ?>">

                <!-- Customer Details -->
                <div class="bg-white/5 border border-white/10 rounded-2xl p-4 sm:p-5">
                    <h3 class="text-xs uppercase tracking-wider text-gold-bright font-bold mb-3">1. Customer Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Customer Full Name *</label>
                            <input type="text" name="customer_name" required placeholder="e.g. Rajesh Verma"
                                   value="<?= htmlspecialchars($editOrder['customer_name'] ?? '') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Mobile / WhatsApp Number *</label>
                            <input type="tel" name="customer_phone" required placeholder="e.g. 9876543210"
                                   value="<?= htmlspecialchars($editOrder['customer_phone'] ?? '') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Customer Address</label>
                            <input type="text" name="customer_address" placeholder="Area, City / Landmark"
                                   value="<?= htmlspecialchars($editOrder['customer_address'] ?? '') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <!-- Jewellery Order Specs -->
                <div class="bg-white/5 border border-white/10 rounded-2xl p-4 sm:p-5">
                    <h3 class="text-xs uppercase tracking-wider text-gold-bright font-bold mb-3">2. Jewellery & Workshop Specifications</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs text-stone-300 mb-1">Order Jewellery / Design Name *</label>
                            <input type="text" name="item_title" required placeholder="e.g. Bridal Dulhan Choker Set / Custom Name Ring"
                                   value="<?= htmlspecialchars($editOrder['item_title'] ?? '') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Metal & Purity</label>
                            <select name="metal_purity" class="pk-select w-full border rounded-xl px-3.5 py-2.5 text-sm">
                                <?php
                                $selPurity = $editOrder['metal_purity'] ?? '22K Gold (916)';
                                $purityOptions = ['22K Gold (916)', '18K Gold (750)', '24K Gold (999)', '925 Sterling Silver', 'Platinum'];
                                foreach ($purities as $p) {
                                    if (!in_array($p['purity_name'], $purityOptions)) $purityOptions[] = $p['purity_name'];
                                }
                                foreach ($purityOptions as $po):
                                ?>
                                    <option value="<?= htmlspecialchars($po) ?>" <?= $selPurity === $po ? 'selected' : '' ?>><?= htmlspecialchars($po) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Delivery Due Date</label>
                            <input type="date" name="delivery_date"
                                   value="<?= htmlspecialchars($editOrder['delivery_date'] ?? date('Y-m-d', strtotime('+7 days'))) ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Approx Weight (Grams)</label>
                            <input type="number" step="0.001" id="ordWeight" name="approx_weight" oninput="calcOrderEstimate()"
                                   value="<?= htmlspecialchars($editOrder['approx_weight'] ?? '10.000') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Booked Rate (₹ / Gram)</label>
                            <input type="number" step="0.01" id="ordRate" name="rate_per_gram" oninput="calcOrderEstimate()"
                                   value="<?= htmlspecialchars($editOrder['rate_per_gram'] ?? $defaultGoldRate) ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Making Charges (%)</label>
                            <input type="number" step="0.1" id="ordMaking" name="making_pct" oninput="calcOrderEstimate()"
                                   value="<?= htmlspecialchars($editOrder['making_pct'] ?? '10.0') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Stone / Polish Charge (₹)</label>
                            <input type="number" step="0.01" id="ordStone" name="stone_charge" oninput="calcOrderEstimate()"
                                   value="<?= htmlspecialchars($editOrder['stone_charge'] ?? '0') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div class="md:col-span-4">
                            <label class="block text-xs text-stone-300 mb-1">Size, Engraving, Hallmark & Karigar Instructions</label>
                            <textarea name="design_notes" rows="2" placeholder="Ring size 16, Bangle 2.4, HUID Hallmark compulsory, custom polish..."
                                      class="w-full border rounded-xl px-3.5 py-2.5 text-sm"><?= htmlspecialchars($editOrder['design_notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Advance Payment & Live Estimate -->
                <div class="bg-white/5 border border-white/10 rounded-2xl p-4 sm:p-5">
                    <h3 class="text-xs uppercase tracking-wider text-gold-bright font-bold mb-3">3. Advance Payment & Balance Summary</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Cash / UPI Advance Paid (₹)</label>
                            <input type="number" step="0.01" id="ordAdv" name="advance_paid" oninput="calcOrderEstimate()"
                                   value="<?= htmlspecialchars($editOrder['advance_paid'] ?? '0') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Old Gold Given Value (₹)</label>
                            <input type="number" step="0.01" id="ordOldGold" name="old_gold_advance" oninput="calcOrderEstimate()"
                                   value="<?= htmlspecialchars($editOrder['old_gold_advance'] ?? '0') ?>"
                                   class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Advance Mode</label>
                            <select name="payment_mode" class="pk-select w-full border rounded-xl px-3.5 py-2.5 text-sm">
                                <?php
                                $pm = $editOrder['payment_mode'] ?? 'Cash';
                                foreach (['Cash', 'UPI / QR', 'Card', 'Bank Transfer', 'Old Gold Only'] as $m):
                                ?>
                                    <option value="<?= $m ?>" <?= $pm === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Order Status</label>
                            <select name="status" class="pk-select w-full border rounded-xl px-3.5 py-2.5 text-sm">
                                <?php
                                $stCur = $editOrder['status'] ?? 'In Workshop';
                                foreach (['In Workshop', 'Ready for Delivery', 'Delivered', 'Cancelled'] as $stOpt):
                                ?>
                                    <option value="<?= $stOpt ?>" <?= $stCur === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="bg-[#3D0A14] border border-[#E5BE53]/50 rounded-xl px-4 py-2.5 text-right">
                            <p class="text-[10px] uppercase text-[#FBE18D]">Est. Total (incl. 3% GST): <strong id="estTotalLbl">₹0</strong></p>
                            <p class="text-xs text-stone-300 mt-0.5">Balance Due: <strong id="balDueLbl" class="text-base text-[#FBE18D]">₹0</strong></p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3">
                    <button type="submit" class="gold-btn font-bold px-6 py-3 rounded-xl shadow-lg hover:brightness-105 text-sm">
                        <?= $editOrder ? 'Update Order & Open Dual-Copy PDF ↗' : 'Save Order & Generate Dual-Copy PDF ↗' ?>
                    </button>
                </div>
            </form>
        </section>

        <!-- Showroom Order Register (Owner's Saved Record) -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <p class="text-xs uppercase tracking-widest text-gold font-bold">Showroom Order Register</p>
                    <h2 class="font-['Cinzel'] text-xl font-bold text-white">All Customer Custom Orders (<?= count($orders) ?>)</h2>
                </div>
                <input type="text" id="orderSearchInput" onkeyup="filterOrdersTable()" placeholder="Search Order No, Customer, Mobile, Item..."
                       class="border rounded-xl px-3.5 py-2 text-xs w-full sm:w-72">
            </div>

            <div class="overflow-x-auto">
                <table id="ordersTable" class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-white/15 text-gold-bright uppercase text-[11px]">
                            <th class="py-3 px-3">Order No & Date</th>
                            <th class="py-3 px-3">Customer</th>
                            <th class="py-3 px-3">Jewellery & Weight</th>
                            <th class="py-3 px-3">Delivery Date</th>
                            <th class="py-3 px-3 text-right">Est. Total</th>
                            <th class="py-3 px-3 text-right">Advance</th>
                            <th class="py-3 px-3 text-right">Balance Due</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Dual PDF & Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="9" class="py-6 text-center text-stone-400">No custom jewellery orders recorded yet. Book your first order above!</td></tr>
                        <?php endif; ?>
                        <?php foreach ($orders as $o): ?>
                        <tr class="hover:bg-white/5">
                            <td class="py-3 px-3">
                                <span class="font-bold text-gold-bright block"><?= htmlspecialchars($o['order_no']) ?></span>
                                <span class="text-[11px] text-stone-400"><?= date('d M Y', strtotime($o['created_at'])) ?></span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-semibold text-white block"><?= htmlspecialchars($o['customer_name']) ?></span>
                                <span class="text-[11px] text-stone-400"><?= htmlspecialchars($o['customer_phone']) ?></span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-semibold text-white block"><?= htmlspecialchars($o['item_title']) ?></span>
                                <span class="text-[11px] text-stone-400"><?= htmlspecialchars($o['metal_purity']) ?> • <?= number_format((float)$o['approx_weight'], 3) ?>g</span>
                            </td>
                            <td class="py-3 px-3 font-medium">
                                <?= $o['delivery_date'] ? date('d M Y', strtotime($o['delivery_date'])) : '—' ?>
                            </td>
                            <td class="py-3 px-3 text-right font-semibold">₹<?= number_format((float)$o['estimated_total'], 2) ?></td>
                            <td class="py-3 px-3 text-right text-emerald-400 font-semibold">₹<?= number_format((float)$o['advance_paid'] + (float)$o['old_gold_advance'], 2) ?></td>
                            <td class="py-3 px-3 text-right font-bold text-gold-bright">₹<?= number_format((float)$o['balance_due'], 2) ?></td>
                            <td class="py-3 px-3">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="update_status_id" value="<?= (int)$o['id'] ?>">
                                    <select name="status" onchange="this.form.submit()" class="pk-select border rounded-lg px-2 py-1 text-[11px]">
                                        <?php foreach (['In Workshop', 'Ready for Delivery', 'Delivered', 'Cancelled'] as $stOpt): ?>
                                            <option value="<?= $stOpt ?>" <?= $o['status'] === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td class="py-3 px-3 text-right space-x-1 whitespace-nowrap">
                                <a href="order_slip_pdf.php?id=<?= (int)$o['id'] ?>" target="_blank" class="inline-block gold-btn font-bold text-[11px] px-2.5 py-1.5 rounded-lg">Dual PDF ↗</a>
                                <a href="order_slip_pdf.php?id=<?= (int)$o['id'] ?>&wa=1" target="_blank" class="inline-block bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] px-2.5 py-1.5 rounded-lg">WhatsApp</a>
                                <a href="orders.php?edit=<?= (int)$o['id'] ?>" class="inline-block bg-white/10 hover:bg-white/20 px-2.5 py-1.5 rounded-lg text-[11px]">Edit</a>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this order record?')">
                                    <input type="hidden" name="delete_order_id" value="<?= (int)$o['id'] ?>">
                                    <button type="submit" class="bg-rose-950/80 border border-rose-500/30 text-rose-200 px-2 py-1.5 rounded-lg text-[11px]">✕</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        function calcOrderEstimate() {
            const wt = parseFloat(document.getElementById('ordWeight').value) || 0;
            const rt = parseFloat(document.getElementById('ordRate').value) || 0;
            const mk = parseFloat(document.getElementById('ordMaking').value) || 0;
            const st = parseFloat(document.getElementById('ordStone').value) || 0;
            const adv = parseFloat(document.getElementById('ordAdv').value) || 0;
            const oldG = parseFloat(document.getElementById('ordOldGold').value) || 0;

            const metal = wt * rt;
            const making = metal * (mk / 100);
            const estTotal = (metal + making + st) * 1.03;
            const balDue = Math.max(0, estTotal - adv - oldG);

            document.getElementById('estTotalLbl').innerText = '₹' + estTotal.toLocaleString('en-IN', { maximumFractionDigits: 0 });
            document.getElementById('balDueLbl').innerText = '₹' + balDue.toLocaleString('en-IN', { maximumFractionDigits: 0 });
        }

        function filterOrdersTable() {
            const q = document.getElementById('orderSearchInput').value.toLowerCase();
            document.querySelectorAll('#ordersTable tbody tr').forEach(tr => {
                tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
            });
        }

        document.addEventListener('DOMContentLoaded', calcOrderEstimate);
    </script>
</body>
</html>
