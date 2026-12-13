<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_visit_lead'])) {
    $cName  = trim($_POST['customer_name'] ?? '');
    $cPhone = trim($_POST['customer_phone'] ?? '');
    $rType  = trim($_POST['request_type'] ?? 'Showroom Visit');
    $vDate  = trim($_POST['preferred_date'] ?? date('Y-m-d'));
    $notes  = trim($_POST['notes'] ?? '');

    if ($cName !== '' && $cPhone !== '') {
        $chk = $pdo->prepare("SELECT id FROM inquiries WHERE customer_name = ? AND phone = ? AND inquiry_type = ? AND preferred_date = ? AND notes = ? LIMIT 1");
        $chk->execute([$cName, $cPhone, $rType, $vDate, $notes]);
        if (!$chk->fetch()) {
            $ins = $pdo->prepare("INSERT INTO inquiries (customer_name, phone, inquiry_type, preferred_date, notes, status) VALUES (?, ?, ?, ?, ?, 'New')");
            $ins->execute([$cName, $cPhone, $rType, $vDate, $notes]);
        }
    }
    header("Location: index.php?booked=1#showroom");
    exit;
}


$shop = $pdo->query("SELECT * FROM shop_settings WHERE id = 1")->fetch();
$rates = $pdo->query("SELECT * FROM metal_rates ORDER BY id ASC")->fetchAll();
$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
$owners = [];
try {
    $owners = $pdo->query("SELECT * FROM showroom_owners ORDER BY id ASC")->fetchAll();
} catch (Throwable $e) {
    $owners = [];
}

$categories = [];
$purities = [];
foreach ($products as $p) {
    if (!empty($p['category']) && !in_array($p['category'], $categories)) $categories[] = $p['category'];
    if (!empty($p['purity']) && !in_array($p['purity'], $purities)) $purities[] = $p['purity'];
}

$rateRow = $rates[0] ?? [];
$gold24kRate = (float)($rateRow['gold_24k'] ?? 7850);
$gold22kRate = (float)($rateRow['gold_22k'] ?? 7200);
$gold18kRate = (float)($rateRow['gold_18k'] ?? 5890);
$silver1gRate = (float)($rateRow['silver_1g'] ?? 94);

$purityRateMap = [
    '24K' => $gold24kRate,
    '22K' => $gold22kRate,
    '18K' => $gold18kRate,
    'Silver' => $silver1gRate,
];
try {
    foreach ($pdo->query("SELECT * FROM purities")->fetchAll(PDO::FETCH_ASSOC) as $pu) {
        $src = $pu['rate_source'] ?? 'gold_22k';
        if ($src === 'custom_pct') {
            $purityRateMap[$pu['name']] = $gold24kRate * ((float)($pu['pct_of_24k'] ?? 91.6) / 100);
        } else {
            $purityRateMap[$pu['name']] = (float)($rateRow[$src] ?? $gold22kRate);
        }
    }
} catch (Throwable $e) {}

$logoSrc = (!empty($shop['logo_url']) && file_exists($shop['logo_url'])) ? $shop['logo_url'] : 'logo.svg';
$waNumber = preg_replace('/\D/', '', $shop['whatsapp'] ?? $shop['phone'] ?? '');
if (strlen($waNumber) === 10) $waNumber = '91' . $waNumber;
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($shop['shop_name']) ?> | <?= htmlspecialchars($shop['bis_info']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($logoSrc) ?>?v=6">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        obsidian: '#0D0305',
                        'maroon-rich': '#3D0A14',
                        gold: '#D4AF37',
                        'gold-bright': '#FBE18D'
                    }
                }
            }
        }
    </script>
    <?php include 'theme_assets.php'; ?>
    <style>
        body {
            background: radial-gradient(circle at 18% 12%, #3B0913 0%, #140407 48%, #090203 100%);
            color: #F8F4EE;
        }
        .luxury-card {
            background: rgba(24, 6, 10, 0.88);
            border: 1px solid rgba(212, 175, 55, 0.28);
            backdrop-filter: blur(14px);
        }
        .luxury-card:hover {
            border-color: rgba(251, 225, 141, 0.65);
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.55);
        }
        .gold-cta {
            background: linear-gradient(135deg, #FBE18D 0%, #D4AF37 52%, #A67C1E 100%);
            color: #1A0509 !important;
        }
        html.light-theme body {
            background: linear-gradient(180deg, #FDF9F1 0%, #F6EDE0 100%) !important;
            color: #24070D !important;
        }
        html.light-theme .luxury-card {
            background: #FFFFFF !important;
            border: 1px solid rgba(158, 114, 24, 0.32) !important;
            box-shadow: 0 10px 28px rgba(61, 10, 20, 0.08) !important;
        }
        html.light-theme footer {
            background: linear-gradient(180deg, #F5E8D3 0%, #EAD6B7 100%) !important;
            color: #2B060C !important;
        }
        html.light-theme footer h3,
        html.light-theme footer h4,
        html.light-theme footer h5,
        html.light-theme footer strong {
            color: #4A0E17 !important;
        }
        html.light-theme footer p,
        html.light-theme footer li,
        html.light-theme footer a {
            color: #3D1219 !important;
        }
    </style>
</head>
<body class="font-['Plus_Jakarta_Sans'] min-h-screen antialiased selection:bg-[#D4AF37] selection:text-[#1A0509]">

    <!-- Live Bullion Rate Ticker -->
    <div class="bg-[#1D0409] border-b border-[#D4AF37]/30 text-xs py-2 px-4">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-[#FBE18D] font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>TODAY'S LIVE BULLION RATES:</span>
            </div>
            <div class="flex flex-wrap items-center gap-4 sm:gap-6">
                <?php
                $liveTickerList = [
                    ['name' => '24K Gold (999)', 'rate' => $gold24kRate],
                    ['name' => '22K Gold (916)', 'rate' => $gold22kRate],
                    ['name' => '18K Gold (750)', 'rate' => $gold18kRate],
                    ['name' => 'Pure Silver',    'rate' => $silver1gRate],
                ];
                foreach ($liveTickerList as $lt): ?>
                    <span class="text-stone-200">
                        <strong class="text-[#FBE18D]"><?= $lt['name'] ?>:</strong>
                        ₹<?= number_format($lt['rate'], 2) ?>/g
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <style>
        html, body { max-width: 100%; overflow-x: hidden; }
        #showroom .luxury-card { backdrop-filter: none !important; -webkit-backdrop-filter: none !important; transform: none !important; }
        
        /* Liquid Glass Navigation Pill Bar & Buttons */
        .pk-liquid-nav {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.10) 0%, rgba(255, 255, 255, 0.03) 50%, rgba(229, 190, 83, 0.08) 100%);
            backdrop-filter: blur(22px) saturate(165%);
            -webkit-backdrop-filter: blur(22px) saturate(165%);
            border: 1px solid rgba(251, 225, 141, 0.28);
            box-shadow:
                0 10px 30px rgba(0, 0, 0, 0.35),
                inset 0 1px 1px rgba(255, 255, 255, 0.25),
                inset 0 -1px 1px rgba(229, 190, 83, 0.14);
        }
        .pk-liquid-btn {
            position: relative;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.01) 100%);
            border: 1px solid rgba(255, 255, 255, 0.10);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.18);
            transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .pk-liquid-btn:hover {
            background: linear-gradient(135deg, rgba(251, 225, 141, 0.26) 0%, rgba(212, 175, 55, 0.12) 100%);
            border-color: rgba(251, 225, 141, 0.55);
            color: #FBE18D !important;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(212, 175, 55, 0.22), inset 0 1px 1px rgba(255, 255, 255, 0.35);
        }
        html.light-theme .pk-liquid-nav {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.78) 0%, rgba(250, 240, 222, 0.58) 100%);
            border-color: rgba(110, 18, 35, 0.20);
            box-shadow: 0 10px 26px rgba(61, 10, 20, 0.10), inset 0 1px 1px rgba(255, 255, 255, 0.95);
        }
        html.light-theme .pk-liquid-btn {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.85) 0%, rgba(248, 236, 214, 0.55) 100%);
            border-color: rgba(110, 18, 35, 0.14);
            color: #3D0A14 !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        html.light-theme .pk-liquid-btn:hover {
            background: linear-gradient(135deg, #4A0E17 0%, #2B070E 100%);
            border-color: #C89624;
            color: #FBE18D !important;
        }
    </style>

    <!-- Sticky Luxury Navbar (Mobile + Desktop Responsive) -->
    <header class="sticky top-2 sm:top-3 z-50 px-2.5 sm:px-6 mt-2 sm:mt-3">
        <div class="max-w-7xl mx-auto luxury-card rounded-2xl px-3 sm:px-6 py-2.5 sm:py-3 shadow-2xl">
            <div class="flex items-center justify-between gap-2 sm:gap-4">
                <a href="index.php" class="flex items-center gap-2.5 sm:gap-3.5 group min-w-0 flex-1 lg:flex-initial">
                    <img src="<?= htmlspecialchars($logoSrc) ?>?v=6" alt="<?= htmlspecialchars($shop['shop_name']) ?>" class="pk-brand-logo w-10 h-10 sm:w-12 sm:h-12 rounded-full object-cover shrink-0 shadow-lg group-hover:scale-105 transition">
                    <div class="min-w-0">
                        <span class="font-['Cinzel'] font-extrabold text-sm sm:text-xl tracking-wide sm:tracking-wider text-[#FBE18D] block leading-tight truncate">
                            <?= htmlspecialchars($shop['shop_name']) ?>
                        </span>
                        <span class="text-[9px] sm:text-[10px] uppercase tracking-[0.12em] sm:tracking-[0.2em] text-stone-300 block truncate">
                            <?= htmlspecialchars($shop['bis_info']) ?>
                        </span>
                    </div>
                </a>

                <div class="hidden lg:flex flex-1 justify-center px-2">
                    <nav class="pk-liquid-nav inline-flex items-center justify-center gap-1.5 p-1.5 rounded-full text-[11px] font-bold tracking-wider uppercase text-stone-100">
                        <a href="#collections" class="pk-liquid-btn px-4 py-2 rounded-full">Collections</a>
                        <a href="#gold-exchange" class="pk-liquid-btn px-4 py-2 rounded-full">Gold Exchange</a>
                        <?php if (!empty($owners)): ?>
                            <a href="#owners" class="pk-liquid-btn px-4 py-2 rounded-full">Owners</a>
                        <?php endif; ?>
                        <a href="#showroom" class="pk-liquid-btn px-4 py-2 rounded-full">Showroom & Map</a>
                    </nav>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    <button onclick="togglePkTheme()" type="button" aria-label="Toggle Theme" class="p-2 sm:px-3 sm:py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-[#D4AF37]/30 text-xs font-semibold flex items-center gap-1.5">
                        <span class="theme-toggle-icon">☀️</span>
                        <span class="theme-toggle-label hidden sm:inline">Light</span>
                    </button>
                    <a href="https://wa.me/<?= htmlspecialchars($waNumber) ?>?text=<?= rawurlencode('Hello ' . $shop['shop_name'] . ', I would like to enquire about your jewellery collection.') ?>" target="_blank"
                       class="gold-cta font-bold text-[11px] sm:text-xs px-2.5 sm:px-4 py-2 sm:py-2.5 rounded-xl shadow-md hover:brightness-105 transition whitespace-nowrap">
                        WhatsApp
                    </a>
                    <a href="admin/login.php" title="Showroom Admin" class="hidden md:inline-flex px-3 py-2 rounded-xl bg-white/5 hover:bg-white/15 border border-white/15 text-xs text-stone-300">
                        Admin
                    </a>
                    <button type="button" onclick="document.getElementById('pkMobileNav').classList.toggle('hidden')" aria-label="Menu"
                            class="lg:hidden p-2 rounded-xl bg-white/10 hover:bg-white/15 border border-[#D4AF37]/30 text-[#FBE18D] text-sm font-bold leading-none">
                        ☰
                    </button>
                </div>
            </div>

            <!-- Mobile Collapsible Liquid Glass Navigation Drawer -->
            <div id="pkMobileNav" class="hidden lg:hidden mt-3 pt-3 border-t border-white/10">
                <div class="pk-liquid-nav p-2 rounded-2xl flex flex-wrap items-center justify-center gap-2 text-[11px] font-bold uppercase tracking-wider text-stone-100">
                    <a href="#collections" onclick="document.getElementById('pkMobileNav').classList.add('hidden')" class="pk-liquid-btn px-3.5 py-2 rounded-full text-center">Collections</a>
                    <a href="#gold-exchange" onclick="document.getElementById('pkMobileNav').classList.add('hidden')" class="pk-liquid-btn px-3.5 py-2 rounded-full text-center">Gold Exchange</a>
                    <?php if (!empty($owners)): ?>
                        <a href="#owners" onclick="document.getElementById('pkMobileNav').classList.add('hidden')" class="pk-liquid-btn px-3.5 py-2 rounded-full text-center">Owners</a>
                    <?php endif; ?>
                    <a href="#showroom" onclick="document.getElementById('pkMobileNav').classList.add('hidden')" class="pk-liquid-btn px-3.5 py-2 rounded-full text-center">Showroom & Map</a>
                    <a href="admin/login.php" class="pk-liquid-btn px-4 py-2 rounded-full text-center border-[#D4AF37]/40">Admin Panel ↗</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Banner Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-12">
        <div class="luxury-card rounded-3xl p-7 sm:p-12 grid lg:grid-cols-12 gap-8 items-center relative overflow-hidden">
            <div class="lg:col-span-7 space-y-5">
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#3D0A14] border border-[#D4AF37]/40 text-[11px] uppercase tracking-widest text-[#FBE18D] font-semibold">
                    ✦ <?= htmlspecialchars($shop['tagline'] ?: 'Heritage Craftsmanship • Pure BIS Hallmarked') ?>
                </span>
                <h1 class="font-['Cinzel'] text-3xl sm:text-5xl font-extrabold leading-tight text-white">
                    Timeless <span class="text-[#FBE18D]">Gold & Bridal</span> Masterpieces
                </h1>
                <p class="text-sm sm:text-base text-stone-300 max-w-2xl leading-relaxed">
                    Discover certified 22K & 18K BIS 916 HUID hallmarked jewellery crafted with transparent live bullion pricing, exact net weight breakup, and instant old gold exchange valuation.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="#collections" class="gold-cta font-bold text-xs sm:text-sm px-6 py-3.5 rounded-xl shadow-lg hover:brightness-105 transition">
                        Explore Collection ↓
                    </a>
                    <a href="#gold-exchange" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/15 border border-[#D4AF37]/35 text-xs sm:text-sm font-semibold text-[#FBE18D] transition">
                        Calculate Old Gold Value
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="bg-[#23060C]/90 border border-[#D4AF37]/40 rounded-2xl p-6 space-y-4">
                    <div class="flex items-center justify-between border-b border-[#D4AF37]/25 pb-3">
                        <span class="text-xs uppercase tracking-widest text-[#FBE18D] font-bold">Live Showroom Board</span>
                        <span class="text-[11px] text-emerald-400 font-semibold">● Updated Live</span>
                    </div>
                    <div class="space-y-2.5">
                        <?php foreach ($liveTickerList as $lt): ?>
                        <div class="flex items-center justify-between bg-black/30 border border-white/10 rounded-xl px-4 py-2.5">
                            <span class="text-xs sm:text-sm font-semibold text-stone-200"><?= $lt['name'] ?></span>
                            <span class="font-['Cinzel'] font-bold text-sm sm:text-base text-[#FBE18D]">₹<?= number_format($lt['rate'], 2) ?> / g</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-[11px] text-stone-400">📍 <?= htmlspecialchars($shop['address']) ?> • 🕒 <?= htmlspecialchars($shop['timings']) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Signature Masterpieces Collection -->
    <section id="collections" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-7">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.25em] text-[#D4AF37] font-bold">Digital Vault</p>
                <h2 class="font-['Cinzel'] text-2xl sm:text-4xl font-extrabold text-white mt-1">Signature Masterpieces</h2>
            </div>

            <!-- Search & Filters -->
            <div class="flex flex-wrap items-center gap-2.5">
                <input type="text" id="searchProduct" onkeyup="filterCatalog()" placeholder="Search jewellery, SKU..."
                       class="border border-[#D4AF37]/30 bg-black/40 rounded-xl px-3.5 py-2 text-xs text-white placeholder-stone-400 w-48 sm:w-56">
                <select id="filterCategory" onchange="filterCatalog()" class="pk-select border border-[#D4AF37]/30 bg-black/40 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars(strtolower($cat)) ?>"><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="filterPurity" onchange="filterCatalog()" class="pk-select border border-[#D4AF37]/30 bg-black/40 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="">All Purities</option>
                    <?php foreach ($purities as $pur): ?>
                        <option value="<?= htmlspecialchars(strtolower($pur)) ?>"><?= htmlspecialchars($pur) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- 3-Column Product Cards Grid -->
        <div id="catalogGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($products as $prod):
                $pPurKey = trim($prod['purity'] ?? '22K');
                $rateToUse = $purityRateMap[$pPurKey] ?? (stripos($pPurKey, '24') !== false ? $gold24kRate : (stripos($pPurKey, '18') !== false ? $gold18kRate : (stripos($prod['metal'] ?? '', 'Silver') !== false ? $silver1gRate : $gold22kRate)));
                $wt = (float)$prod['net_weight'];
                $mkPct = (float)($prod['making_charge_pct'] ?? $prod['making_pct'] ?? 10);
                $stChg = (float)($prod['stone_charge'] ?? 0);
                $metalAmt = $wt * $rateToUse;
                $makingAmt = $metalAmt * ($mkPct / 100);
                $subTotal = $metalAmt + $makingAmt + $stChg;
                $gstAmt = $subTotal * 0.03;
                $finalPrice = round($subTotal + $gstAmt);
                $imgSrc = !empty($prod['image_url']) ? $prod['image_url'] : 'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&w=800&q=80';
                $waItemMsg = "Hello {$shop['shop_name']}, I am interested in:\n*{$prod['name']}* (SKU: {$prod['sku']})\nPurity: {$prod['purity']} | Net Wt: " . number_format($wt, 3) . "g\nApprox Price: ₹" . number_format($finalPrice);
            ?>
            <article class="catalog-item luxury-card rounded-3xl overflow-hidden flex flex-col justify-between transition duration-300"
                     data-name="<?= htmlspecialchars(strtolower($prod['name'] . ' ' . $prod['sku'])) ?>"
                     data-category="<?= htmlspecialchars(strtolower($prod['category'])) ?>"
                     data-purity="<?= htmlspecialchars(strtolower($prod['purity'])) ?>">
                <div>
                    <!-- Product Image -->
                    <div class="relative h-64 bg-black/50 overflow-hidden">
                        <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                        <?php if (!empty(($prod['tag'] ?? $prod['badge'] ?? 'BIS 916 Hallmarked'))): ?>
                            <span class="absolute top-3 left-3 bg-[#2B060C]/90 border border-[#D4AF37]/60 text-[#FBE18D] text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                                <?= htmlspecialchars(($prod['tag'] ?? $prod['badge'] ?? 'BIS 916 Hallmarked')) ?>
                            </span>
                        <?php endif; ?>
                        <span class="pk-weight-pill absolute bottom-3 left-3 bg-black/85 border border-[#D4AF37]/40 text-white text-[11px] font-semibold px-3 py-1 rounded-lg shadow-md">
                            <?= htmlspecialchars($prod['purity']) ?> • <?= number_format($wt, 3) ?>g
                        </span>
                    </div>

                    <!-- Product Info -->
                    <div class="p-5 space-y-3">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-[#D4AF37] font-semibold">
                                <?= htmlspecialchars($prod['category']) ?> • <?= htmlspecialchars($prod['sku']) ?>
                            </p>
                            <h3 class="font-['Cinzel'] text-lg font-bold text-white mt-0.5 leading-snug">
                                <?= htmlspecialchars($prod['name']) ?>
                            </h3>
                        </div>

                        <div class="flex items-end justify-between pt-1">
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-stone-400">Live Est. Price (incl. 3% GST)</p>
                                <p class="font-['Cinzel'] text-2xl font-extrabold text-[#FBE18D]">₹<?= number_format($finalPrice) ?></p>
                            </div>
                            <button type="button" onclick="toggleBreakup(this)" class="text-xs px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/15 border border-[#D4AF37]/30 text-[#FBE18D] font-semibold">
                                Breakup ▾
                            </button>
                        </div>

                        <!-- Collapsible Price Breakup -->
                        <div class="breakup-box hidden bg-black/40 border border-white/10 rounded-xl p-3 text-xs space-y-1.5 text-stone-300">
                            <div class="flex justify-between"><span>Gold/Metal Value (<?= number_format($wt, 3) ?>g × ₹<?= number_format($rateToUse) ?>):</span><span>₹<?= number_format($metalAmt) ?></span></div>
                            <div class="flex justify-between"><span>Making Charges (<?= number_format($mkPct, 1) ?>%):</span><span>₹<?= number_format($makingAmt) ?></span></div>
                            <?php if ($stChg > 0): ?>
                                <div class="flex justify-between"><span>Stone / Kundan Charges:</span><span>₹<?= number_format($stChg) ?></span></div>
                            <?php endif; ?>
                            <div class="flex justify-between"><span>GST (3%):</span><span>₹<?= number_format($gstAmt) ?></span></div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="px-5 pb-5 pt-1 grid grid-cols-2 gap-2.5">
                    <a href="https://wa.me/<?= htmlspecialchars($waNumber) ?>?text=<?= rawurlencode($waItemMsg) ?>" target="_blank"
                       class="gold-cta font-bold text-xs py-2.5 px-3 rounded-xl text-center shadow hover:brightness-105 transition">
                        WhatsApp Enquire
                    </a>
                    <a href="#showroom"
                       class="bg-white/10 hover:bg-white/15 border border-white/15 text-white font-semibold text-xs py-2.5 px-3 rounded-xl text-center transition">
                        Try at Store
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Old Gold Exchange Calculator -->
    <section id="gold-exchange" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <div class="luxury-card rounded-3xl p-6 sm:p-10 grid lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-3">
                <p class="text-xs uppercase tracking-[0.25em] text-[#D4AF37] font-bold">Instant Valuation</p>
                <h2 class="font-['Cinzel'] text-2xl sm:text-3xl font-extrabold text-white">Old Gold Exchange Estimator</h2>
                <p class="text-sm text-stone-300 leading-relaxed">
                    Check the approximate exchange value of your existing gold jewellery based on today's live 22K showroom rate (₹<?= number_format($gold22kRate, 2) ?>/g).
                </p>
            </div>
            <div class="lg:col-span-6 bg-black/35 border border-[#D4AF37]/30 rounded-2xl p-5 space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Gold Weight (Grams)</label>
                        <input type="number" step="0.01" id="exWeight" value="10" oninput="calcOldGold()" class="w-full border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3.5 py-2.5 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Purity Karat</label>
                        <select id="exPurity" onchange="calcOldGold()" class="pk-select w-full border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3.5 py-2.5 text-sm text-white">
                            <option value="1.00">22K BIS Hallmarked (100%)</option>
                            <option value="0.91">20K Gold (~91%)</option>
                            <option value="0.82">18K Gold (~82%)</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-between bg-[#3D0A14] border border-[#D4AF37]/40 rounded-xl px-4 py-3">
                    <span class="text-xs uppercase tracking-wider text-stone-200">Estimated Exchange Value:</span>
                    <strong id="exResult" class="font-['Cinzel'] text-xl sm:text-2xl text-[#FBE18D]">₹<?= number_format($gold22kRate * 10) ?></strong>
                </div>
            </div>
        </div>
    </section>

    <!-- Showroom Owners / Founders -->
    <?php if (!empty($owners)): ?>
    <section id="owners" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div>
            <p class="text-xs uppercase tracking-[0.25em] text-[#D4AF37] font-bold">Leadership & Trust</p>
            <h2 class="font-['Cinzel'] text-2xl sm:text-3xl font-extrabold text-white mt-1">Showroom Founders & Partners</h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($owners as $ow): ?>
            <div class="luxury-card rounded-3xl p-6 flex items-center gap-4">
                <img src="<?= htmlspecialchars(!empty($ow['photo_url']) ? $ow['photo_url'] : (!empty($ow['avatar_url']) ? $ow['avatar_url'] : $logoSrc)) ?>" alt="<?= htmlspecialchars($ow['full_name'] ?? $ow['name'] ?? 'Partner') ?>" class="w-16 h-16 rounded-full object-cover border-2 border-[#D4AF37]">
                <div>
                    <h3 class="font-['Cinzel'] font-bold text-base text-[#FBE18D]"><?= htmlspecialchars($ow['full_name'] ?? $ow['name'] ?? 'Partner') ?></h3>
                    <p class="text-xs text-stone-300"><?= htmlspecialchars($ow['designation'] ?? $ow['role'] ?? 'Proprietor') ?></p>
                    <?php if (!empty($ow['phone'])): ?>
                        <p class="text-xs text-stone-400 mt-1">📞 <?= htmlspecialchars($ow['phone']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Showroom Contact & Live Google Map -->
    <section id="showroom" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <div class="luxury-card rounded-3xl p-6 sm:p-10 grid lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5 space-y-4">
                <p class="text-xs uppercase tracking-[0.25em] text-[#D4AF37] font-bold">Visit Our Showroom</p>
                <h2 class="font-['Cinzel'] text-2xl sm:text-3xl font-extrabold text-white"><?= htmlspecialchars($shop['shop_name']) ?></h2>
                <p class="text-xs text-[#FBE18D] font-semibold">Proprietors: <?= htmlspecialchars($shop['owner_names']) ?></p>
                <div class="space-y-2 text-sm text-stone-300">
                    <p>📍 <?= htmlspecialchars($shop['address']) ?></p>
                    <p>📞 <?= htmlspecialchars($shop['phone']) ?></p>
                    <p>✉️ <?= htmlspecialchars($shop['email']) ?></p>
                    <p>🕒 <?= htmlspecialchars($shop['timings']) ?></p>
                </div>
                                <?php if (isset($_GET['booked'])): ?>
                    <div class="bg-emerald-950/80 border border-emerald-400/40 text-emerald-200 rounded-xl px-4 py-2.5 text-xs">
                        ✓ Your Showroom Visit / Video Call request has been received! Our team will contact you shortly.
                    </div>
                <?php endif; ?>
                <form method="POST" class="bg-black/30 border border-[#D4AF37]/30 rounded-2xl p-4 space-y-3 text-xs">
                    <input type="hidden" name="submit_visit_lead" value="1">
                    <p class="font-bold uppercase tracking-wider text-[#FBE18D]">Book Showroom Visit or Video Call</p>
                    <div class="grid sm:grid-cols-2 gap-2.5">
                        <input type="text" name="customer_name" required placeholder="Your Full Name *" class="border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3 py-2 text-white">
                        <input type="tel" name="customer_phone" required placeholder="Mobile / WhatsApp *" class="border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3 py-2 text-white">
                        <select name="request_type" class="pk-select border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3 py-2 text-white">
                            <option value="Showroom Visit">Showroom Visit</option>
                            <option value="Video Call">Live Video Call</option>
                            <option value="Gold Saving Scheme">Gold Saving Scheme</option>
                        </select>
                        <input type="date" name="preferred_date" value="<?= date('Y-m-d') ?>" class="border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3 py-2 text-white">
                    </div>
                    <input type="text" name="notes" placeholder="Jewellery interest / preferred time..." class="w-full border border-[#D4AF37]/30 bg-black/50 rounded-xl px-3 py-2 text-white">
                    <button type="submit" class="gold-cta font-bold px-4 py-2.5 rounded-xl w-full shadow">Submit Request</button>
                </form>
                <?php if (!empty($shop['gmap_link'])): ?>
                    <a href="<?= htmlspecialchars($shop['gmap_link']) ?>" target="_blank" class="inline-block gold-cta font-bold text-xs px-5 py-3 rounded-xl shadow">
                        Open in Google Maps ↗
                    </a>
                <?php endif; ?>
            </div>
            <div class="hidden lg:block lg:col-span-7 w-full min-w-0">
                <div id="pkMapWrap" data-map-src="<?= htmlspecialchars(str_replace('https://maps.google.com/maps?', 'https://www.google.com/maps?', $shop['gmap_embed'] ?? '')) ?>"
                     class="w-full rounded-2xl overflow-hidden border border-[#D4AF37]/40 shadow-xl"
                     style="position:relative; width:100%; height:340px; background:#140407;">
                    <?php if (empty($shop['gmap_embed'])): ?>
                        <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; font-size:12px; color:#a8a29e;">
                            Map location configured in Admin Profile
                        </div>
                    <?php endif; ?>
                </div>
                <script>
                    (function() {
                        function mountDesktopMap() {
                            if (window.innerWidth < 1024) return;
                            var wrap = document.getElementById('pkMapWrap');
                            if (!wrap || wrap.querySelector('iframe')) return;
                            var src = wrap.getAttribute('data-map-src');
                            if (!src) return;
                            var frm = document.createElement('iframe');
                            frm.src = src;
                            frm.style.cssText = 'position:absolute; top:0; left:0; width:100%; height:100%; border:0; display:block;';
                            frm.setAttribute('loading', 'lazy');
                            frm.setAttribute('allowfullscreen', '');
                            frm.setAttribute('referrerpolicy', 'no-referrer-when-downgrade');
                            wrap.appendChild(frm);
                        }
                        if (document.readyState === 'complete') {
                            mountDesktopMap();
                        } else {
                            window.addEventListener('load', mountDesktopMap);
                        }
                        window.addEventListener('resize', mountDesktopMap);
                    })();
                </script>
            </div>
        </div>
    </section>

    <!-- Premium Luxury Showroom Footer -->
    <footer class="relative mt-16 border-t-2 border-[#D4AF37]/50 bg-gradient-to-b from-[#1C0409] via-[#120205] to-[#080102] text-stone-300">
        <!-- Top Gold Accent Glow Line -->
        <div class="h-1 w-full bg-gradient-to-r from-transparent via-[#FBE18D] to-transparent opacity-75"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-12 pb-8 space-y-10">
            <!-- Top Showroom Consultation Banner -->
            <div class="luxury-card rounded-3xl p-6 sm:p-8 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 border border-[#D4AF37]/40">
                <div class="space-y-1.5">
                    <p class="text-[11px] uppercase tracking-[0.25em] text-[#FBE18D] font-bold">✦ Bespoke Bridal & Custom Craftsmanship</p>
                    <h3 class="font-['Cinzel'] text-xl sm:text-2xl font-extrabold text-white">Looking for a Custom Jewellery Design?</h3>
                    <p class="text-xs sm:text-sm text-stone-300">Visit our showroom or share your design reference on WhatsApp for live weight & rate estimation.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="https://wa.me/<?= htmlspecialchars($waNumber) ?>?text=<?= rawurlencode("Hello " . $shop["shop_name"] . ", I would like to enquire about a custom jewellery order.") ?>" target="_blank"
                       class="gold-cta font-bold text-xs sm:text-sm px-5 py-3 rounded-xl shadow-lg hover:brightness-105 transition">
                        💬 Book Custom Order on WhatsApp
                    </a>
                    <?php if (!empty($shop["gmap_link"])): ?>
                    <a href="<?= htmlspecialchars($shop["gmap_link"]) ?>" target="_blank"
                       class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/15 border border-[#D4AF37]/35 text-xs sm:text-sm font-semibold text-[#FBE18D] transition">
                        📍 Get Directions
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Main 4-Column Footer Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pt-2">
                <!-- Col 1: Brand Identity -->
                <div class="lg:col-span-4 space-y-4">
                    <div class="flex items-center gap-3.5">
                        <img src="<?= htmlspecialchars($logoSrc) ?>?v=6" alt="<?= htmlspecialchars($shop["shop_name"]) ?>" class="pk-brand-logo w-14 h-14 rounded-full object-cover shrink-0 shadow-lg">
                        <div>
                            <h4 class="font-['Cinzel'] text-xl font-extrabold tracking-wider text-[#FBE18D]"><?= htmlspecialchars($shop["shop_name"]) ?></h4>
                            <p class="text-[10px] uppercase tracking-[0.2em] text-stone-400"><?= htmlspecialchars($shop["bis_info"]) ?></p>
                        </div>
                    </div>
                    <p class="text-xs text-stone-300 leading-relaxed">
                        <?= htmlspecialchars($shop["tagline"] ?: "Crafting certified 22K & 18K BIS 916 HUID hallmarked gold, bridal, and heritage jewellery with complete purity transparency.") ?>
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <span class="px-3 py-1 rounded-full bg-[#3D0A14] border border-[#D4AF37]/40 text-[10px] font-semibold text-[#FBE18D]">✓ BIS 916 HUID</span>
                        <span class="px-3 py-1 rounded-full bg-[#3D0A14] border border-[#D4AF37]/40 text-[10px] font-semibold text-[#FBE18D]">✓ 100% Gold Exchange</span>
                    </div>
                </div>

                <!-- Col 2: Quick Links -->
                <div class="lg:col-span-2 space-y-3">
                    <h5 class="font-['Cinzel'] text-xs uppercase tracking-widest font-bold text-[#FBE18D]">Explore</h5>
                    <ul class="space-y-2 text-xs text-stone-300">
                        <li><a href="#collections" class="hover:text-[#FBE18D] transition">Signature Collections</a></li>
                        <li><a href="#gold-exchange" class="hover:text-[#FBE18D] transition">Old Gold Calculator</a></li>
                        <?php if (!empty($owners)): ?>
                        <li><a href="#owners" class="hover:text-[#FBE18D] transition">Showroom Founders</a></li>
                        <?php endif; ?>
                        <li><a href="#showroom" class="hover:text-[#FBE18D] transition">Showroom & Live Map</a></li>
                        <li><a href="admin/login.php" class="hover:text-[#FBE18D] transition">Staff & Admin Portal</a></li>
                    </ul>
                </div>

                <!-- Col 3: Buyer Assurances -->
                <div class="lg:col-span-3 space-y-3">
                    <h5 class="font-['Cinzel'] text-xs uppercase tracking-widest font-bold text-[#FBE18D]">PK Purity Promise</h5>
                    <ul class="space-y-2 text-xs text-stone-300">
                        <li class="flex items-start gap-2"><span class="text-[#D4AF37]">✦</span><span>Certified 916 Hallmarked & HUID Verified Jewellery</span></li>
                        <li class="flex items-start gap-2"><span class="text-[#D4AF37]">✦</span><span>Transparent Net Weight, Making & GST Breakup</span></li>
                        <li class="flex items-start gap-2"><span class="text-[#D4AF37]">✦</span><span>Instant Digital Tax Invoice & Order Receipt</span></li>
                        <li class="flex items-start gap-2"><span class="text-[#D4AF37]">✦</span><span>Custom Bridal & Engraving Orders Available</span></li>
                    </ul>
                </div>

                <!-- Col 4: Contact & Timings -->
                <div class="lg:col-span-3 space-y-3">
                    <h5 class="font-['Cinzel'] text-xs uppercase tracking-widest font-bold text-[#FBE18D]">Showroom Desk</h5>
                    <div class="space-y-2 text-xs text-stone-300">
                        <p class="leading-relaxed">📍 <?= htmlspecialchars($shop["address"]) ?></p>
                        <p>📞 <a href="tel:<?= htmlspecialchars($shop["phone"]) ?>" class="hover:text-[#FBE18D] font-semibold"><?= htmlspecialchars($shop["phone"]) ?></a></p>
                        <p>✉️ <a href="mailto:<?= htmlspecialchars($shop["email"]) ?>" class="hover:text-[#FBE18D]"><?= htmlspecialchars($shop["email"]) ?></a></p>
                        <p>🕒 <?= htmlspecialchars($shop["timings"]) ?></p>
                        <?php if (!empty($shop["owner_names"])): ?>
                        <p class="text-[11px] text-[#FBE18D]/90 pt-1">Proprietors: <strong><?= htmlspecialchars($shop["owner_names"]) ?></strong></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Bottom Copyright Bar -->
            <div class="border-t border-[#D4AF37]/20 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-stone-400">
                <p>© <?= date("Y") ?> <strong class="text-[#FBE18D]"><?= htmlspecialchars($shop["shop_name"]) ?></strong>. All Rights Reserved.</p>
                <p>Crafted with Purity & Heritage • <a href="admin/login.php" class="text-stone-300 hover:text-[#FBE18D] underline">Showroom Login</a></p>
            </div>
        </div>
    </footer>

    <script>
        const baseGold22k = <?= json_encode($gold22kRate) ?>;

        function toggleBreakup(btn) {
            const box = btn.closest('.space-y-3').querySelector('.breakup-box');
            box.classList.toggle('hidden');
        }

        function calcOldGold() {
            const w = parseFloat(document.getElementById('exWeight').value) || 0;
            const p = parseFloat(document.getElementById('exPurity').value) || 1;
            const val = Math.round(w * baseGold22k * p);
            document.getElementById('exResult').innerText = '₹' + val.toLocaleString('en-IN');
        }

        function filterCatalog() {
            const q = document.getElementById('searchProduct').value.toLowerCase();
            const cat = document.getElementById('filterCategory').value;
            const pur = document.getElementById('filterPurity').value;
            document.querySelectorAll('.catalog-item').forEach(card => {
                const matchQ = card.dataset.name.includes(q);
                const matchC = !cat || card.dataset.category === cat;
                const matchP = !pur || card.dataset.purity === pur;
                card.style.display = (matchQ && matchC && matchP) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
