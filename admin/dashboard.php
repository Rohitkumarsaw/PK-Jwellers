<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['pk_admin_id'])) {
    header('Location: login.php');
    exit;
}

$toastTrigger = null;

// 1. Update Daily Metal Rates

// Update Existing Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product_id'])) {
    try {
        $pid     = (int)$_POST['update_product_id'];
        $pName   = trim($_POST['name'] ?? '');
        $pSku    = trim($_POST['sku'] ?? '');
        $pCat    = trim($_POST['category'] ?? '');
        $metalMap = ['yellow gold' => 'Yellow Gold', 'rose gold' => 'Rose Gold', 'white gold' => 'White Gold', 'silver' => 'Silver'];
        $rawMetal = strtolower(trim($_POST['metal'] ?? 'Yellow Gold'));
        $pMetal   = $metalMap[$rawMetal] ?? ($currProd['metal'] ?? 'Yellow Gold');
        $pPur    = trim($_POST['purity'] ?? '22K');
        $pWt     = max(0, (float)($_POST['net_weight'] ?? 0));
        $pMk     = max(0, (float)($_POST['making_charge_pct'] ?? 0));
        $pTag    = trim($_POST['tag'] ?? 'BIS 916 Hallmarked');
        $pImgUrl = trim($_POST['image_url'] ?? '');

        $currStmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $currStmt->execute([$pid]);
        $currProd = $currStmt->fetch(PDO::FETCH_ASSOC);

        if ($currProd && $pName !== '') {
            $finalImg = ($pImgUrl !== '') ? $pImgUrl : ($currProd['image_url'] ?? '');

            if (!empty($_FILES['product_image']['name']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../uploads/products';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $fname = 'prod_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                    if (@move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadDir . '/' . $fname)) {
                        $finalImg = 'uploads/products/' . $fname;
                    }
                }
            }

            $upd = $pdo->prepare("UPDATE products SET sku = ?, name = ?, category = ?, metal = ?, purity = ?, net_weight = ?, making_charge_pct = ?, image_url = ?, tag = ? WHERE id = ?");
            $upd->execute([
                $pSku !== '' ? $pSku : ($currProd['sku'] ?? 'PK-' . $pid),
                $pName,
                $pCat !== '' ? $pCat : ($currProd['category'] ?? 'Necklace'),
                $pMetal !== '' ? $pMetal : ($currProd['metal'] ?? 'Gold'),
                $pPur !== '' ? $pPur : ($currProd['purity'] ?? '22K'),
                $pWt,
                $pMk,
                $finalImg,
                $pTag !== '' ? $pTag : 'BIS 916 Hallmarked',
                $pid
            ]);
        }
        header('Location: dashboard.php?edited=1');
        exit;
    } catch (Throwable $e) {
        $toastTrigger = ['type' => 'error', 'msg' => 'Update Error: ' . $e->getMessage()];
    }
}

// Delete Product
if (isset($_GET['delete_product'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['delete_product']]);
    header('Location: dashboard.php?deleted=1');
    exit;
}

// Update Inquiry Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_inquiry'])) {
    $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], (int)$_POST['inquiry_id']]);
    $toastTrigger = ['type' => 'success', 'msg' => 'Customer inquiry status saved.'];
}

if (isset($_GET['deleted'])) $toastTrigger = ['type' => 'info', 'msg' => 'Jewellery item removed from catalogue.'];
if (isset($_GET['cat_deleted'])) $toastTrigger = ['type' => 'info', 'msg' => 'Category removed.'];
if (isset($_GET['purity_deleted'])) $toastTrigger = ['type' => 'info', 'msg' => 'Purity removed.'];
if (isset($_GET['welcome'])) $toastTrigger = ['type' => 'success', 'msg' => 'Welcome back to PK JWELLERS Admin Control!'];

$rates = $pdo->query("SELECT * FROM metal_rates WHERE id = 1")->fetch();
$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$purities = $pdo->query("SELECT * FROM purities ORDER BY id ASC")->fetchAll();
$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
$inquiries = $pdo->query("SELECT * FROM inquiries ORDER BY id DESC")->fetchAll();
$invoiceCount = (int)$pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard | PK JWELLERS</title>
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
                <img src="../logo.svg?v=2" alt="PK JWELLERS" class="pk-brand-logo w-11 h-11 rounded-full object-cover shrink-0 shadow">
                <div>
                    <h1 class="font-['Cinzel'] text-lg sm:text-xl font-bold text-gold-bright">PK JWELLERS — ADMIN</h1>
                    <p class="text-[11px] text-stone-400">Logged in as <?= htmlspecialchars($_SESSION['pk_admin_user']) ?></p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                <button type="button" onclick="togglePkTheme()" class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-[#E5BE53]/35 text-xs font-semibold text-gold-bright transition">
                    <span class="theme-toggle-icon">☀️</span>
                    <span class="theme-toggle-label hidden sm:inline">Light</span>
                </button>
                <a href="orders.php" class="text-xs bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg">Custom Orders</a>
                <a href="billing.php" class="gold-btn font-bold text-xs px-4 py-2 rounded-xl shadow">
                    🧾 POS Billing & PDF (<?= $invoiceCount ?>)
                </a>
                <a href="profile.php" class="text-xs bg-[#3D0A14] hover:bg-[#5E1120] border border-[#E5BE53]/45 px-3.5 py-2 rounded-xl text-[#FBE18D] font-semibold">
                    Profile & Map
                </a>
                <a href="../index.php" target="_blank" class="text-xs bg-white/10 hover:bg-white/15 border border-white/15 px-3.5 py-2 rounded-xl text-stone-200">
                    Live Site ↗
                </a>
                <a href="logout.php" class="text-xs bg-red-950/80 hover:bg-red-900 border border-red-500/30 px-3.5 py-2 rounded-xl text-red-200">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-8 mt-8 space-y-8">
        <!-- Quick Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">22K Gold (916)</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-gold-bright mt-1">₹<?= number_format($rates['gold_22k'], 2) ?></p>
            </div>
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">Catalogue Designs</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-white mt-1"><?= count($products) ?></p>
            </div>
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">Generated Invoices</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-gold-bright mt-1"><?= $invoiceCount ?></p>
            </div>
            <div class="glass rounded-2xl p-5">
                <p class="text-xs text-stone-400">Customer Leads</p>
                <p class="font-['Cinzel'] text-2xl font-bold text-emerald-500 mt-1"><?= count($inquiries) ?></p>
            </div>
        </div>

        <!-- 1. Daily Bullion Rate Updater -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-wrap justify-between items-center gap-2 mb-5">
                <div>
                    <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright">1. Today's Live Bullion Rates (Per Gram)</h2>
                    <p class="text-xs text-stone-400 mt-0.5">Updating here automatically recalculates every jewellery price and POS billing rate.</p>
                </div>
                <span class="text-xs text-stone-400">Last updated: <?= date('d M Y, h:i A', strtotime($rates['updated_at'])) ?></span>
            </div>

<form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="block text-xs text-stone-300 mb-1">24K Gold (₹/g)</label>
                    <input type="number" step="0.01" name="gold_24k" required value="<?= $rates['gold_24k'] ?>" class="w-full rounded-xl border px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">22K Gold 916 (₹/g)</label>
                    <input type="number" step="0.01" name="gold_22k" required value="<?= $rates['gold_22k'] ?>" class="w-full rounded-xl border px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">18K Gold (₹/g)</label>
                    <input type="number" step="0.01" name="gold_18k" required value="<?= $rates['gold_18k'] ?>" class="w-full rounded-xl border px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Silver (₹/g)</label>
                    <input type="number" step="0.01" name="silver_1g" required value="<?= $rates['silver_1g'] ?>" class="w-full rounded-xl border px-4 py-2.5 text-sm">
                </div>
                <button type="submit" name="update_rates" class="gold-btn font-bold py-2.5 px-5 rounded-xl text-xs uppercase tracking-wider h-[42px]">
                    Update Live Rates
                </button>
            </form>
        </section>

        <!-- 2. Old Gold Exchange Estimator Settings -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-wrap justify-between items-center gap-2 mb-5">
                <div>
                    <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright">2. Old Gold Exchange Estimator Settings</h2>
                    <p class="text-xs text-stone-400 mt-0.5">Set the buying rate mode, purity percentages, and melting deduction shown to customers.</p>
                </div>
                <a href="../index.php#exchange-calc" target="_blank" class="text-xs bg-white/10 hover:bg-white/15 border border-[#E5BE53]/30 px-3.5 py-2 rounded-xl text-gold-bright">
                    Test Estimator ↗
                </a>
            </div>

            <form method="POST" class="space-y-4 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Exchange Base Rate Mode</label>
                        <select name="ex_rate_mode" id="exRateModeSelect" onchange="toggleCustomExRate()" class="pk-select w-full rounded-xl px-4 py-2.5">
                            <option value="live_22k" <?= $rates['ex_rate_mode'] === 'live_22k' ? 'selected' : '' ?>>Use Live 22K Rate (₹<?= number_format($rates['gold_22k'], 2) ?>/g)</option>
                            <option value="custom" <?= $rates['ex_rate_mode'] === 'custom' ? 'selected' : '' ?>>Use Custom Old Gold Rate (₹/g)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Custom Old Gold Buying Rate (₹/g)</label>
                        <input type="number" step="0.01" name="ex_custom_rate" id="exCustomRateInput" value="<?= $rates['ex_custom_rate'] ?>" class="w-full rounded-xl border px-4 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Melting / Extra Deduction (%)</label>
                        <input type="number" step="0.1" min="0" max="50" name="ex_deduction_pct" value="<?= $rates['ex_deduction_pct'] ?>" class="w-full rounded-xl border px-4 py-2.5">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    <div class="bg-white/5 p-4 rounded-2xl border border-white/10 space-y-2">
                        <p class="text-[11px] font-bold uppercase text-gold">Tier 1 Option</p>
                        <input type="text" name="ex_label_1" required value="<?= htmlspecialchars($rates['ex_label_1']) ?>" class="w-full rounded-xl border px-3 py-2 text-xs">
                        <input type="number" step="0.1" name="ex_pct_1" required value="<?= $rates['ex_pct_1'] ?>" class="w-full rounded-xl border px-3 py-2 text-xs">
                    </div>
                    <div class="bg-white/5 p-4 rounded-2xl border border-white/10 space-y-2">
                        <p class="text-[11px] font-bold uppercase text-gold">Tier 2 Option</p>
                        <input type="text" name="ex_label_2" required value="<?= htmlspecialchars($rates['ex_label_2']) ?>" class="w-full rounded-xl border px-3 py-2 text-xs">
                        <input type="number" step="0.1" name="ex_pct_2" required value="<?= $rates['ex_pct_2'] ?>" class="w-full rounded-xl border px-3 py-2 text-xs">
                    </div>
                    <div class="bg-white/5 p-4 rounded-2xl border border-white/10 space-y-2">
                        <p class="text-[11px] font-bold uppercase text-gold">Tier 3 Option</p>
                        <input type="text" name="ex_label_3" required value="<?= htmlspecialchars($rates['ex_label_3']) ?>" class="w-full rounded-xl border px-3 py-2 text-xs">
                        <input type="number" step="0.1" name="ex_pct_3" required value="<?= $rates['ex_pct_3'] ?>" class="w-full rounded-xl border px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 items-end pt-1">
                    <div class="flex-1 w-full">
                        <label class="block text-xs text-stone-300 mb-1">Customer Exchange Policy Note</label>
                        <input type="text" name="ex_note" value="<?= htmlspecialchars($rates['ex_note']) ?>" class="w-full rounded-xl border px-4 py-2.5 text-xs">
                    </div>
                    <button type="submit" name="update_exchange_rules" class="w-full sm:w-auto gold-btn font-bold px-6 py-2.5 rounded-xl text-xs uppercase tracking-wider h-[42px]">
                        Save Exchange Rules
                    </button>
                </div>
            </form>
        </section>

        <!-- 3. Manage Product Categories & Purities (Add / Edit / Delete) -->
        <section class="grid lg:grid-cols-2 gap-8">
            <!-- Category Manager -->
            <div class="glass rounded-3xl p-6 sm:p-8">
                <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-1">3A. Manage Product Categories</h2>
                <p class="text-xs text-stone-400 mb-4">Add or rename jewellery categories shown on homepage & catalogue.</p>
                <form method="POST" class="flex gap-2 mb-5">
                    <input type="text" name="cat_name" required placeholder="New Category (e.g., Mangalsutra)" class="flex-1 rounded-xl border px-3.5 py-2.5 text-sm">
                    <button type="submit" name="add_category" class="gold-btn font-bold px-5 py-2.5 rounded-xl text-xs uppercase tracking-wider">+ Add</button>
                </form>
                <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                    <?php foreach ($categories as $cat): ?>
                    <div class="flex items-center justify-between gap-2 bg-white/5 border border-white/10 rounded-xl px-3.5 py-2">
                        <form method="POST" class="flex items-center gap-2 flex-1">
                            <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                            <input type="hidden" name="old_cat_name" value="<?= htmlspecialchars($cat['name']) ?>">
                            <input type="text" name="new_cat_name" value="<?= htmlspecialchars($cat['name']) ?>" class="w-full rounded-lg border px-2.5 py-1.5 text-xs">
                            <button type="submit" name="edit_category" class="text-xs bg-white/10 hover:bg-white/20 border border-[#E5BE53]/30 px-2.5 py-1.5 rounded-lg text-gold-bright font-semibold">Update</button>
                        </form>
                        <button type="button" onclick="openGlassConfirm('Delete category <?= htmlspecialchars(addslashes($cat['name'])) ?>?', '?delete_cat=<?= $cat['id'] ?>')" class="text-xs text-red-300 hover:text-white px-2 py-1.5">✕</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Purity & Rate Mapping Manager -->
            <div class="glass rounded-3xl p-6 sm:p-8">
                <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-1">3B. Manage Purities & Rate Mapping</h2>
                <p class="text-xs text-stone-400 mb-4">Add or edit metal purities (22K, 18K, 999 Silver, etc.) & link to live bullion rates.</p>
                <form method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 mb-5">
                    <input type="text" name="purity_name" required placeholder="e.g., 999 Silver" class="sm:col-span-4 rounded-xl border px-3 py-2 text-xs">
                    <select name="rate_source" class="pk-select sm:col-span-4 rounded-xl px-3 py-2 text-xs">
                        <option value="gold_22k">Live 22K Gold</option>
                        <option value="gold_24k">Live 24K Gold</option>
                        <option value="gold_18k">Live 18K Gold</option>
                        <option value="silver_1g">Live Silver</option>
                        <option value="custom_pct">% of 24K Gold</option>
                    </select>
                    <input type="number" step="0.1" name="pct_of_24k" value="91.6" title="% of 24K if selected" class="sm:col-span-2 rounded-xl border px-2.5 py-2 text-xs">
                    <button type="submit" name="add_purity" class="sm:col-span-2 gold-btn font-bold py-2 rounded-xl text-xs uppercase">+ Add</button>
                </form>
                <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                    <?php foreach ($purities as $pu): ?>
                    <div class="flex items-center justify-between gap-2 bg-white/5 border border-white/10 rounded-xl px-3 py-2">
                        <form method="POST" class="grid grid-cols-12 gap-1.5 items-center flex-1">
                            <input type="hidden" name="purity_id" value="<?= $pu['id'] ?>">
                            <input type="hidden" name="old_purity_name" value="<?= htmlspecialchars($pu['name']) ?>">
                            <input type="text" name="new_purity_name" value="<?= htmlspecialchars($pu['name']) ?>" class="col-span-4 rounded-lg border px-2 py-1.5 text-xs">
                            <select name="new_rate_source" class="pk-select col-span-4 rounded-lg px-2 py-1.5 text-xs">
                                <option value="gold_24k" <?= $pu['rate_source']==='gold_24k'?'selected':'' ?>>24K Rate</option>
                                <option value="gold_22k" <?= $pu['rate_source']==='gold_22k'?'selected':'' ?>>22K Rate</option>
                                <option value="gold_18k" <?= $pu['rate_source']==='gold_18k'?'selected':'' ?>>18K Rate</option>
                                <option value="silver_1g" <?= $pu['rate_source']==='silver_1g'?'selected':'' ?>>Silver Rate</option>
                                <option value="custom_pct" <?= $pu['rate_source']==='custom_pct'?'selected':'' ?>>% of 24K</option>
                            </select>
                            <input type="number" step="0.1" name="new_pct_of_24k" value="<?= $pu['pct_of_24k'] ?>" class="col-span-2 rounded-lg border px-2 py-1.5 text-xs">
                            <button type="submit" name="edit_purity" class="col-span-2 text-xs bg-white/10 hover:bg-white/20 border border-[#E5BE53]/30 py-1.5 rounded-lg text-gold-bright font-semibold">Save</button>
                        </form>
                        <button type="button" onclick="openGlassConfirm('Delete purity <?= htmlspecialchars(addslashes($pu['name'])) ?>?', '?delete_purity=<?= $pu['id'] ?>')" class="text-xs text-red-300 hover:text-white px-1.5 py-1.5">✕</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 4. Add Jewellery Design & Catalogue Table -->
        <section class="grid lg:grid-cols-12 gap-8">
            <div class="lg:col-span-5 glass rounded-3xl p-6 sm:p-8 h-fit">
                <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-4">4. Add New Jewellery</h2>
                <form method="POST" enctype="multipart/form-data" class="space-y-3.5 text-sm">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">SKU Code *</label>
                            <input type="text" name="sku" required placeholder="PK-NK105" class="w-full rounded-xl border px-3.5 py-2.5">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Category *</label>
                            <select name="category" class="pk-select w-full rounded-xl px-3.5 py-2.5">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat['name']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Jewellery Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Maharani Kundan Haar" class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Metal</label>
                            <select name="metal" class="pk-select w-full rounded-xl px-3.5 py-2.5">
                                <option>Yellow Gold</option>
                                <option>Rose Gold</option>
                                <option>White Gold</option>
                                <option>Silver</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Purity *</label>
                            <select name="purity" class="pk-select w-full rounded-xl px-3.5 py-2.5">
                                <?php foreach ($purities as $pu): ?>
                                    <option value="<?= htmlspecialchars($pu['name']) ?>"><?= htmlspecialchars($pu['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Net Weight (g) *</label>
                            <input type="number" step="0.001" name="net_weight" required placeholder="15.450" class="w-full rounded-xl border px-3.5 py-2.5">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Making Charges (%)</label>
                            <input type="number" step="0.1" name="making_charge_pct" value="12.0" required class="w-full rounded-xl border px-3.5 py-2.5">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Badge Tag</label>
                        <input type="text" name="tag" value="BIS 916 Hallmarked" class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Upload Photo (JPG/PNG/WEBP)</label>
                        <input type="file" name="product_image" accept="image/*" class="w-full text-xs text-stone-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#3D0A14] file:text-[#FBE18D]">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Or Image URL (Optional)</label>
                        <input type="url" name="image_url" placeholder="https://..." class="w-full rounded-xl border px-3.5 py-2 text-xs">
                    </div>
                    <button type="submit" name="add_product" class="w-full gold-btn font-bold py-3 rounded-xl text-xs uppercase tracking-wider mt-2">
                        + Add to Showroom Catalogue
                    </button>
                </form>
            </div>

            <!-- Current Catalogue List -->
            <div class="lg:col-span-7 glass rounded-3xl p-6 sm:p-8">
                <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-4">Active Catalogue (<?= count($products) ?>)</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="text-stone-400 border-b border-white/10 uppercase text-[11px]">
                            <tr>
                                <th class="py-3">Item</th>
                                <th class="py-3">Purity / Wt</th>
                                <th class="py-3">Making</th>
                                <th class="py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($products as $p): ?>
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="flex items-center gap-3">
                                        <img src="../<?= htmlspecialchars(ltrim($p['image_url'], '/')) ?>" onerror="this.src='<?= htmlspecialchars($p['image_url']) ?>'" class="w-11 h-11 rounded-lg object-cover border border-[#E5BE53]/30">
                                        <div>
                                            <p class="font-semibold text-white"><?= htmlspecialchars($p['name']) ?></p>
                                            <p class="text-[11px] text-gold"><?= htmlspecialchars($p['sku']) ?> • <?= htmlspecialchars($p['category']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 text-stone-300"><?= htmlspecialchars($p['purity']) ?> • <?= $p['net_weight'] ?>g</td>
                                <td class="py-3 text-stone-300"><?= $p['making_charge_pct'] ?>%</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <button type="button" onclick='openEditProductModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                       class="text-xs font-semibold text-[#FBE18D] hover:text-white bg-[#3D0A14] hover:bg-[#5E1120] border border-[#E5BE53]/50 px-3 py-1.5 rounded-lg mr-1.5">
                                        ✎ Edit
                                    </button>
                                    <button type="button" onclick="openGlassConfirm('Remove <?= htmlspecialchars(addslashes($p['name'])) ?> from catalogue?', '?delete_product=<?= $p['id'] ?>')"
                                       class="text-xs text-red-200 hover:text-white bg-red-900/80 border border-red-500/30 px-3 py-1.5 rounded-lg">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 5. Customer Appointments & Inquiries -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-4">5. Showroom Visits, Video Calls & Scheme Leads</h2>
            <?php if (empty($inquiries)): ?>
                <p class="text-sm text-stone-400">No customer inquiries yet.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="text-stone-400 border-b border-white/10 uppercase text-[11px]">
                            <tr>
                                <th class="py-3">Customer</th>
                                <th class="py-3">Request Type</th>
                                <th class="py-3">Date & Notes</th>
                                <th class="py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($inquiries as $iq): ?>
                            <tr>
                                <td class="py-3 pr-3">
                                    <p class="font-semibold text-white"><?= htmlspecialchars($iq['customer_name']) ?></p>
                                    <a href="https://wa.me/91<?= preg_replace('/\D/', '', $iq['phone']) ?>" target="_blank" class="text-xs text-emerald-500 font-medium hover:underline">
                                        📞 <?= htmlspecialchars($iq['phone']) ?> (WhatsApp)
                                    </a>
                                </td>
                                <td class="py-3">
                                    <span class="bg-white/10 border border-[#E5BE53]/30 text-gold-bright text-xs px-2.5 py-1 rounded-lg">
                                        <?= htmlspecialchars($iq['inquiry_type']) ?>
                                    </span>
                                </td>
                                <td class="py-3 pr-3 text-stone-300 max-w-xs">
                                    <p class="text-xs text-stone-400"><?= $iq['preferred_date'] ?: 'Any Date' ?></p>
                                    <p class="text-xs mt-0.5"><?= htmlspecialchars($iq['notes']) ?></p>
                                </td>
                                <td class="py-3">
                                    <form method="POST" class="flex items-center gap-2">
                                        <input type="hidden" name="inquiry_id" value="<?= $iq['id'] ?>">
                                        <select name="status" class="pk-select rounded-lg px-2.5 py-1.5 text-xs">
                                            <?php foreach (['New', 'Contacted', 'Closed'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $iq['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_inquiry" class="text-xs bg-white/10 hover:bg-white/20 border border-[#E5BE53]/30 px-3 py-1.5 rounded-lg text-gold-bright font-semibold">
                                            Save
                                        </button>
                                    <button type="submit" name="delete_lead_id" value="<?= (int)$iq['id'] ?>" onclick="return confirm(\'Delete this lead request?\')" class="bg-rose-950/80 hover:bg-rose-800 border border-rose-500/40 text-rose-200 px-2.5 py-1.5 rounded-lg text-xs ml-1.5" title="Delete Lead">✕</button>
                                    </form>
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
        function toggleCustomExRate() {
            const mode = document.getElementById('exRateModeSelect').value;
            const inp = document.getElementById('exCustomRateInput');
            inp.style.opacity = (mode === 'custom') ? '1' : '0.6';
        }
        document.addEventListener('DOMContentLoaded', toggleCustomExRate);

        <?php if ($toastTrigger): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast(<?= json_encode($toastTrigger['msg']) ?>, <?= json_encode($toastTrigger['type']) ?>);
        });
        <?php endif; ?>
    </script>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
        <div class="glass rounded-3xl max-w-2xl w-full p-6 sm:p-8 border border-[#E5BE53]/50 shadow-2xl my-8">
            <div class="flex items-center justify-between border-b border-white/15 pb-4 mb-5">
                <div>
                    <p class="text-[11px] uppercase tracking-widest text-gold font-bold">Showroom Catalogue</p>
                    <h3 class="font-['Cinzel'] text-xl font-bold text-white">Edit Jewellery Product</h3>
                </div>
                <button type="button" onclick="closeEditProductModal()" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold">✕</button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <input type="hidden" name="update_product_id" id="editProdId">

                <div class="sm:col-span-2">
                    <label class="block text-xs text-stone-300 mb-1">Jewellery Name *</label>
                    <input type="text" name="name" id="editProdName" required class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">SKU Code</label>
                    <input type="text" name="sku" id="editProdSku" class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Category</label>
                    <select name="category" id="editProdCat" class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Metal</label>
                    <select name="metal" id="editProdMetal" class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        <option value="Yellow Gold">Yellow gold</option>
                        <option value="Rose Gold">Rose gold</option>
                        <option value="White Gold">White gold</option>
                        <option value="Silver">Silver</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Purity</label>
                    <select name="purity" id="editProdPurity" class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                        <?php foreach ($purities as $pu): ?>
                        <option value="<?= htmlspecialchars($pu['name']) ?>"><?= htmlspecialchars($pu['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Net Weight (Grams)</label>
                    <input type="number" step="0.001" name="net_weight" id="editProdWt" required class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Making Charges (%)</label>
                    <input type="number" step="0.1" name="making_charge_pct" id="editProdMk" required class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Hallmark / Highlight Tag</label>
                    <input type="text" name="tag" id="editProdTag" placeholder="BIS 916 Hallmarked" class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs text-stone-300 mb-1">Image URL (Or upload new below)</label>
                    <input type="text" name="image_url" id="editProdImgUrl" class="w-full border rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div class="sm:col-span-2 flex items-center gap-4 bg-white/5 border border-white/10 rounded-2xl p-3.5">
                    <img id="editProdPreview" src="../logo.svg" alt="Preview" class="w-16 h-16 rounded-xl object-cover border border-[#D4AF37]/40 shrink-0">
                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-gold-bright mb-1">Upload New Product Photo (Optional)</label>
                        <input type="file" name="product_image" accept="image/*" class="w-full text-xs text-stone-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#3D0A14] file:text-[#FBE18D]">
                    </div>
                </div>

                <div class="sm:col-span-2 flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeEditProductModal()" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="gold-btn font-bold px-6 py-2.5 rounded-xl shadow-lg text-xs">Save Product Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditProductModal(prod) {
            document.getElementById('editProdId').value = prod.id || '';
            document.getElementById('editProdName').value = prod.name || '';
            document.getElementById('editProdSku').value = prod.sku || '';
            const catSel = document.getElementById('editProdCat');
            if (prod.category && !Array.from(catSel.options).some(o => o.value === prod.category)) {
                catSel.add(new Option(prod.category, prod.category));
            }
            catSel.value = prod.category || (catSel.options[0]?.value || '');
            const mSel = document.getElementById('editProdMetal');
            const mVal = (prod.metal || 'Yellow Gold').toLowerCase();
            for (let opt of mSel.options) {
                if (opt.value.toLowerCase() === mVal) { mSel.value = opt.value; break; }
            }
            const purSel = document.getElementById('editProdPurity');
            if (prod.purity && !Array.from(purSel.options).some(o => o.value === prod.purity)) {
                purSel.add(new Option(prod.purity, prod.purity));
            }
            purSel.value = prod.purity || (purSel.options[0]?.value || '');
            document.getElementById('editProdWt').value = prod.net_weight || '0';
            document.getElementById('editProdMk').value = prod.making_charge_pct || '10';
            document.getElementById('editProdTag').value = prod.tag || 'BIS 916 Hallmarked';
            document.getElementById('editProdImgUrl').value = prod.image_url || '';

            const imgEl = document.getElementById('editProdPreview');
            if (prod.image_url) {
                imgEl.src = prod.image_url.startsWith('http') ? prod.image_url : '../' + prod.image_url.replace(/^\/+/, '');
            } else {
                imgEl.src = '../logo.svg';
            }
            document.getElementById('editProductModal').classList.remove('hidden');
        }

        function closeEditProductModal() {
            document.getElementById('editProductModal').classList.add('hidden');
        }
    </script>
</body>
</html>
