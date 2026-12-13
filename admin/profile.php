<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['pk_admin_id'])) {
    header('Location: login.php');
    exit;
}

$currentAdminId = (int)$_SESSION['pk_admin_id'];
$toastTrigger = null;

function handleAvatarUpload($fileKey, $fallback = '') {
    if (!empty($_FILES[$fileKey]['name']) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $newName = 'member_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], '../uploads/' . $newName)) {
                return 'uploads/' . $newName;
            }
        }
    }
    return $fallback;
}

// 0. Update Showroom & Google Map Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_shop_settings'])) {
    $rawEmbed = trim($_POST['gmap_embed']);
    // If user pasted full <iframe> tag, extract src URL automatically
    if (preg_match('/src=["\']([^"\']+)["\']/', $rawEmbed, $matches)) {
        $rawEmbed = $matches[1];
    }
    // If empty, build automatic embed URL from address
    $addr = trim($_POST['address']);
    if (empty($rawEmbed)) {
        $rawEmbed = 'https://maps.google.com/maps?q=' . urlencode($addr) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
    }
    $gmapLink = trim($_POST['gmap_link']);
    if (empty($gmapLink)) {
        $gmapLink = 'https://maps.google.com/?q=' . urlencode($addr);
    }

    $currShop = $pdo->query("SELECT logo_url FROM shop_settings WHERE id = 1")->fetch();
    $newLogo = handleAvatarUpload("shop_logo", $currShop["logo_url"] ?? "logo.svg");
    $stmt = $pdo->prepare("UPDATE shop_settings SET shop_name=?, tagline=?, owner_names=?, address=?, phone=?, whatsapp=?, email=?, timings=?, bis_info=?, gmap_embed=?, gmap_link=?, logo_url=? WHERE id=1");
    $stmt->execute([
        trim($_POST['shop_name']),
        trim($_POST['tagline']),
        trim($_POST['owner_names']),
        $addr,
        trim($_POST['shop_phone']),
        preg_replace('/\D/', '', $_POST['shop_whatsapp']),
        trim($_POST['shop_email']),
        trim($_POST['timings']),
        trim($_POST['bis_info']),
        $rawEmbed,
        $gmapLink,
        $newLogo
    ]);
    $toastTrigger = ['type' => 'success', 'msg' => 'Showroom details, contact info & Google Map updated on live website!'];
}

// 1. Update Logged-in Admin's Own Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_my_profile'])) {
    $fullName = trim($_POST['full_name']);
    $roleTitle = trim($_POST['role_title']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $bio = trim($_POST['bio']);
    $showOnSite = isset($_POST['show_on_site']) ? 1 : 0;

    $stmtCurr = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmtCurr->execute([$currentAdminId]);
    $curr = $stmtCurr->fetch();

    $avatar = handleAvatarUpload('my_avatar', $curr['avatar_url']);

    $check = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
    $check->execute([$username, $currentAdminId]);
    if ($check->fetch()) {
        $toastTrigger = ['type' => 'error', 'msg' => 'Username already taken by another member.'];
    } else {
        if (!empty($_POST['new_password'])) {
            $hash = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE admins SET full_name=?, role_title=?, phone=?, email=?, username=?, bio=?, avatar_url=?, show_on_site=?, password_hash=? WHERE id=?");
            $stmt->execute([$fullName, $roleTitle, $phone, $email, $username, $bio, $avatar, $showOnSite, $hash, $currentAdminId]);
        } else {
            $stmt = $pdo->prepare("UPDATE admins SET full_name=?, role_title=?, phone=?, email=?, username=?, bio=?, avatar_url=?, show_on_site=? WHERE id=?");
            $stmt->execute([$fullName, $roleTitle, $phone, $email, $username, $bio, $avatar, $showOnSite, $currentAdminId]);
        }
        $_SESSION['pk_admin_user'] = $username;
        $toastTrigger = ['type' => 'success', 'msg' => 'Your personal profile & credentials have been updated!'];
    }
}

// 2. Add New Co-Owner / Brother / Partner Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    $mName = trim($_POST['m_full_name']);
    $mRole = trim($_POST['m_role_title']) ?: 'Co-Owner & Partner';
    $mPhone = trim($_POST['m_phone']);
    $mEmail = trim($_POST['m_email']);
    $mUser = trim($_POST['m_username']);
    $mPass = $_POST['m_password'];
    $mBio = trim($_POST['m_bio']);
    $mShow = isset($_POST['m_show_on_site']) ? 1 : 0;
    $mAvatar = handleAvatarUpload('m_avatar', '');

    $check = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
    $check->execute([$mUser]);
    if ($check->fetch()) {
        $toastTrigger = ['type' => 'error', 'msg' => 'Username "' . htmlspecialchars($mUser) . '" already exists!'];
    } else {
        $hash = password_hash($mPass, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO admins (full_name, role_title, phone, email, username, password_hash, bio, avatar_url, show_on_site) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$mName, $mRole, $mPhone, $mEmail, $mUser, $hash, $mBio, $mAvatar, $mShow]);
        $toastTrigger = ['type' => 'success', 'msg' => $mName . ' added as a showroom partner/member!'];
    }
}

// 3. Edit Existing Partner / Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_member'])) {
    $editId = (int)$_POST['edit_id'];
    $mName = trim($_POST['e_full_name']);
    $mRole = trim($_POST['e_role_title']);
    $mPhone = trim($_POST['e_phone']);
    $mEmail = trim($_POST['e_email']);
    $mUser = trim($_POST['e_username']);
    $mBio = trim($_POST['e_bio']);
    $mShow = isset($_POST['e_show_on_site']) ? 1 : 0;

    $stmtOld = $pdo->prepare("SELECT avatar_url FROM admins WHERE id = ?");
    $stmtOld->execute([$editId]);
    $old = $stmtOld->fetch();
    $mAvatar = handleAvatarUpload('e_avatar', $old['avatar_url'] ?? '');

    $check = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
    $check->execute([$mUser, $editId]);
    if ($check->fetch()) {
        $toastTrigger = ['type' => 'error', 'msg' => 'Username already assigned to another account.'];
    } else {
        if (!empty($_POST['e_password'])) {
            $hash = password_hash($_POST['e_password'], PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE admins SET full_name=?, role_title=?, phone=?, email=?, username=?, bio=?, avatar_url=?, show_on_site=?, password_hash=? WHERE id=?");
            $stmt->execute([$mName, $mRole, $mPhone, $mEmail, $mUser, $mBio, $mAvatar, $mShow, $hash, $editId]);
        } else {
            $stmt = $pdo->prepare("UPDATE admins SET full_name=?, role_title=?, phone=?, email=?, username=?, bio=?, avatar_url=?, show_on_site=? WHERE id=?");
            $stmt->execute([$mName, $mRole, $mPhone, $mEmail, $mUser, $mBio, $mAvatar, $mShow, $editId]);
        }
        $toastTrigger = ['type' => 'success', 'msg' => 'Member details updated successfully!'];
    }
}

// 4. Delete Member
if (isset($_GET['delete_member'])) {
    $delId = (int)$_GET['delete_member'];
    if ($delId === $currentAdminId) {
        header('Location: profile.php?err=self');
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->execute([$delId]);
    header('Location: profile.php?deleted=1');
    exit;
}

if (isset($_GET['deleted'])) {
    $toastTrigger = ['type' => 'info', 'msg' => 'Member account removed.'];
} elseif (isset($_GET['err']) && $_GET['err'] === 'self') {
    $toastTrigger = ['type' => 'error', 'msg' => 'You cannot delete your own active account.'];
}

$shop = $pdo->query("SELECT * FROM shop_settings WHERE id = 1")->fetch();
$stmtMe = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmtMe->execute([$currentAdminId]);
$me = $stmtMe->fetch();

$allMembers = $pdo->query("SELECT * FROM admins ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Showroom & Partner Profile | PK JWELLERS</title>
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
                    <h1 class="font-['Cinzel'] text-lg sm:text-xl font-bold text-gold-bright">SHOWROOM & PROFILE SETTINGS</h1>
                    <p class="text-[11px] text-stone-400">Edit Showroom Contact, Google Map & Partner Accounts</p>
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

        <!-- Section 0: Showroom Public Details & Google Maps Integration -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-wrap justify-between items-center gap-2 pb-5 border-b border-white/10">
                <div>
                    <span class="text-[10px] uppercase tracking-widest text-gold font-bold">Public Storefront Info</span>
                    <h2 class="font-['Cinzel'] text-xl sm:text-2xl font-bold text-gold-bright mt-0.5">Showroom Details, Contact & Google Map</h2>
                    <p class="text-xs text-stone-400 mt-0.5">Everything updated here is displayed directly to customers on the main website.</p>
                </div>
                <a href="../index.php#book-visit" target="_blank" class="text-xs bg-white/10 hover:bg-white/15 border border-[#E5BE53]/30 px-3.5 py-2 rounded-xl text-gold-bright">
                    Preview on Site ↗
                </a>
            </div>

            <form method="POST" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Showroom / Brand Name *</label>
                    <input type="text" name="shop_name" required value="<?= htmlspecialchars($shop['shop_name']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Owners / Brothers Display Names *</label>
                    <input type="text" name="owner_names" required value="<?= htmlspecialchars($shop['owner_names']) ?>" placeholder="e.g., Prashant Kumar & Rohit Kumar"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Tagline</label>
                    <input type="text" name="tagline" value="<?= htmlspecialchars($shop['tagline']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Showroom Calling Number *</label>
                    <input type="text" name="shop_phone" required value="<?= htmlspecialchars($shop['phone']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">WhatsApp Number (with 91, no +) *</label>
                    <input type="text" name="shop_whatsapp" required value="<?= htmlspecialchars($shop['whatsapp']) ?>" placeholder="919876543210"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Official Email *</label>
                    <input type="email" name="shop_email" required value="<?= htmlspecialchars($shop['email']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Opening Hours & Weekly Off</label>
                    <input type="text" name="timings" value="<?= htmlspecialchars($shop['timings']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">BIS Hallmark / GST Badge Info</label>
                    <input type="text" name="bis_info" value="<?= htmlspecialchars($shop['bis_info']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Google Maps Direct Link ("Get Directions")</label>
                    <input type="url" name="gmap_link" value="<?= htmlspecialchars($shop['gmap_link']) ?>" placeholder="https://maps.google.com/?q=..."
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs text-stone-300 mb-1">Full Showroom Address (Landmark, City, State, PIN) *</label>
                    <textarea name="address" rows="2" required class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none"><?= htmlspecialchars($shop['address']) ?></textarea>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs text-stone-300 mb-1">Google Maps Embed URL or Full &lt;iframe&gt; Code (Leave blank to auto-generate from address above)</label>
                    <input type="text" name="gmap_embed" value="<?= htmlspecialchars($shop['gmap_embed']) ?>" placeholder="Paste Google Maps Share -> Embed a map iframe or URL"
                           class="w-full rounded-xl border px-4 py-2.5 text-xs focus:border-[#E5BE53] focus:outline-none">
                </div>
                
                <div class="md:col-span-3 flex flex-wrap items-center gap-4 bg-white/5 border border-white/10 rounded-2xl p-4">
                    <img src="../<?= htmlspecialchars(!empty($shop["logo_url"]) ? $shop["logo_url"] : "logo.svg") ?>" alt="Showroom Logo" class="pk-brand-logo w-16 h-16 rounded-full object-cover shadow-md">
                    <div class="flex-1 min-w-[220px]">
                        <label class="block text-xs font-semibold text-gold-bright mb-1">Showroom Brand Logo (PNG / JPG / WEBP / SVG)</label>
                        <input type="file" name="shop_logo" accept="image/*,.svg" class="w-full text-xs text-stone-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:bg-[#3D0A14] file:text-[#FBE18D]">
                        <p class="text-[11px] text-stone-400 mt-1">Updates logo across Homepage Navbar, Favicon & PDF Tax Invoices.</p>
                    </div>
                </div>
                <div class="md:col-span-3 flex justify-end pt-2">
                    <button type="submit" name="update_shop_settings" class="gold-btn font-bold px-7 py-3 rounded-xl text-xs uppercase tracking-wider shadow-lg">
                        Save Showroom & Map Details
                    </button>
                </div>
            </form>
        </section>

        <!-- Section 1: My Personal Profile -->
        <section class="glass rounded-3xl p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-white/10">
                <div class="flex items-center gap-4">
                    <?php if (!empty($me['avatar_url'])): ?>
                        <img src="../<?= htmlspecialchars($me['avatar_url']) ?>" class="w-16 h-16 rounded-2xl object-cover border-2 border-[#E5BE53]">
                    <?php else: ?>
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#5E1120] to-[#1A0509] border-2 border-[#E5BE53] flex items-center justify-center font-['Cinzel'] text-2xl font-bold text-[#FBE18D]">
                            <?= strtoupper(substr($me['full_name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <span class="text-[10px] uppercase tracking-widest text-gold font-bold">Active Logged-In Profile</span>
                        <h2 class="font-['Cinzel'] text-xl sm:text-2xl font-bold text-white"><?= htmlspecialchars($me['full_name']) ?></h2>
                        <p class="text-xs text-stone-400"><?= htmlspecialchars($me['role_title']) ?> • @<?= htmlspecialchars($me['username']) ?></p>
                    </div>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Full Name *</label>
                    <input type="text" name="full_name" required value="<?= htmlspecialchars($me['full_name']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Designation / Role *</label>
                    <input type="text" name="role_title" required value="<?= htmlspecialchars($me['role_title']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Mobile / WhatsApp</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($me['phone']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($me['email']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Login Username *</label>
                    <input type="text" name="username" required value="<?= htmlspecialchars($me['username']) ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">New Password (Optional)</label>
                    <input type="password" name="new_password" placeholder="Leave blank to keep current"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs text-stone-300 mb-1">Short Bio / Showroom Specialty</label>
                    <input type="text" name="bio" value="<?= htmlspecialchars($me['bio'] ?? '') ?>"
                           class="w-full rounded-xl border px-4 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Update Profile Photo</label>
                    <input type="file" name="my_avatar" accept="image/*"
                           class="w-full text-xs text-stone-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#3D0A14] file:text-[#FBE18D]">
                </div>
                <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-4 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs text-stone-300 cursor-pointer">
                        <input type="checkbox" name="show_on_site" <?= $me['show_on_site'] ? 'checked' : '' ?> class="accent-[#D4AF37] w-4 h-4">
                        <span>Display my profile in "Showroom Leadership / Owners" section on Homepage</span>
                    </label>
                    <button type="submit" name="update_my_profile" class="gold-btn font-bold px-7 py-3 rounded-xl text-xs uppercase tracking-wider shadow-lg">
                        Save My Profile
                    </button>
                </div>
            </form>
        </section>

        <!-- Section 2: Add Partner / Brother & Manage All Members -->
        <section class="grid lg:grid-cols-12 gap-8">
            <div class="lg:col-span-5 glass rounded-3xl p-6 sm:p-8 h-fit">
                <span class="text-[10px] uppercase tracking-widest text-gold font-bold">Co-Owners & Family Partners</span>
                <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mt-1 mb-4">+ Add Partner / Brother</h2>
                <form method="POST" enctype="multipart/form-data" class="space-y-3.5 text-sm">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Full Name *</label>
                        <input type="text" name="m_full_name" required placeholder="e.g., Prashant Kumar"
                               class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Role / Title *</label>
                            <input type="text" name="m_role_title" required value="Co-Owner & Partner"
                                   class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Mobile / WhatsApp</label>
                            <input type="text" name="m_phone" placeholder="+91 98765..."
                                   class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Email Address</label>
                        <input type="email" name="m_email" placeholder="partner@pkjwellers.com"
                               class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Login Username *</label>
                            <input type="text" name="m_username" required placeholder="e.g., brother2"
                                   class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-stone-300 mb-1">Login Password *</label>
                            <input type="password" name="m_password" required placeholder="Min 6 chars"
                                   class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Bio / Responsibility</label>
                        <input type="text" name="m_bio" placeholder="e.g., Head of Diamond & Bridal Collections"
                               class="w-full rounded-xl border px-3.5 py-2.5 focus:border-[#E5BE53] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Profile Photo</label>
                        <input type="file" name="m_avatar" accept="image/*"
                               class="w-full text-xs text-stone-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#3D0A14] file:text-[#FBE18D]">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-stone-300 cursor-pointer pt-1">
                        <input type="checkbox" name="m_show_on_site" checked class="accent-[#D4AF37] w-4 h-4">
                        <span>Show on Homepage Owners Section</span>
                    </label>
                    <button type="submit" name="add_member" class="w-full gold-btn font-bold py-3 rounded-xl text-xs uppercase tracking-wider mt-2">
                        + Create Member Account
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 glass rounded-3xl p-6 sm:p-8">
                <h2 class="font-['Cinzel'] text-xl font-bold text-gold-bright mb-4">Showroom Partners & Admins (<?= count($allMembers) ?>)</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <?php foreach ($allMembers as $mem): ?>
                    <div class="glass-card rounded-2xl p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-3.5">
                                <?php if (!empty($mem['avatar_url'])): ?>
                                    <img src="../<?= htmlspecialchars($mem['avatar_url']) ?>" class="w-14 h-14 rounded-xl object-cover border border-[#E5BE53]/50">
                                <?php else: ?>
                                    <div class="w-14 h-14 rounded-xl bg-[#3D0A14] border border-[#E5BE53]/50 flex items-center justify-center font-['Cinzel'] text-xl font-bold text-[#FBE18D]">
                                        <?= strtoupper(substr($mem['full_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-bold text-white truncate"><?= htmlspecialchars($mem['full_name']) ?></h3>
                                        <?php if ((int)$mem['id'] === $currentAdminId): ?>
                                            <span class="text-[10px] bg-emerald-500/20 text-emerald-400 border border-emerald-400/30 px-2 py-0.5 rounded-full">You</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-gold font-medium"><?= htmlspecialchars($mem['role_title']) ?></p>
                                    <p class="text-[11px] text-stone-400 mt-0.5">@<?= htmlspecialchars($mem['username']) ?> • <?= htmlspecialchars($mem['phone']) ?></p>
                                </div>
                            </div>
                            <?php if (!empty($mem['bio'])): ?>
                                <p class="text-xs text-stone-300 mt-3 leading-relaxed"><?= htmlspecialchars($mem['bio']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="mt-4 pt-3 border-t border-white/10 flex items-center justify-between gap-2">
                            <span class="text-[10px] <?= $mem['show_on_site'] ? 'text-emerald-400' : 'text-stone-400' ?>">
                                <?= $mem['show_on_site'] ? '● Visible on Site' : '○ Hidden on Site' ?>
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick='openEditMember(<?= json_encode($mem) ?>)'
                                        class="text-xs bg-white/10 hover:bg-white/20 border border-[#E5BE53]/30 px-3 py-1.5 rounded-lg text-gold-bright font-semibold">
                                    Edit
                                </button>
                                <?php if ((int)$mem['id'] !== $currentAdminId): ?>
                                <button type="button" onclick="openGlassConfirm('Remove partner <?= htmlspecialchars(addslashes($mem['full_name'])) ?>?', '?delete_member=<?= $mem['id'] ?>')"
                                        class="text-xs bg-red-900/80 hover:bg-red-800 border border-red-500/30 px-3 py-1.5 rounded-lg text-red-200">
                                    Remove
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <!-- Edit Member Glass Modal -->
    <div id="editMemberModal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-md flex items-center justify-center p-4">
        <div class="modal-surface rounded-3xl max-w-lg w-full p-6 sm:p-7 border border-[#E5BE53]/50 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-white/10 pb-3 mb-4">
                <h4 class="font-['Cinzel'] font-bold text-lg text-gold-bright">Edit Partner / Member</h4>
                <button type="button" onclick="document.getElementById('editMemberModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-white/10 text-stone-300 flex items-center justify-center">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="space-y-3 text-sm">
                <input type="hidden" name="edit_id" id="editId">
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Full Name *</label>
                        <input type="text" name="e_full_name" id="editName" required class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Role / Title *</label>
                        <input type="text" name="e_role_title" id="editRole" required class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Phone</label>
                        <input type="text" name="e_phone" id="editPhone" class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Email</label>
                        <input type="email" name="e_email" id="editEmail" class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Username *</label>
                        <input type="text" name="e_username" id="editUser" required class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-300 mb-1">Reset Password (Optional)</label>
                        <input type="password" name="e_password" placeholder="Leave blank to keep" class="w-full rounded-xl border px-3.5 py-2.5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Bio</label>
                    <input type="text" name="e_bio" id="editBio" class="w-full rounded-xl border px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block text-xs text-stone-300 mb-1">Change Photo (Optional)</label>
                    <input type="file" name="e_avatar" accept="image/*" class="w-full text-xs text-stone-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#3D0A14] file:text-[#FBE18D]">
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-stone-300 cursor-pointer pt-1">
                    <input type="checkbox" name="e_show_on_site" id="editShow" class="accent-[#D4AF37] w-4 h-4">
                    <span>Show on Homepage Owners Section</span>
                </label>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('editMemberModal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl text-xs bg-white/10 text-stone-300">Cancel</button>
                    <button type="submit" name="edit_member" class="gold-btn font-bold px-6 py-2.5 rounded-xl text-xs uppercase tracking-wider">Update Member</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../assets_toast.php'; ?>
    <script>
        function openEditMember(m) {
            document.getElementById('editId').value = m.id;
            document.getElementById('editName').value = m.full_name || '';
            document.getElementById('editRole').value = m.role_title || '';
            document.getElementById('editPhone').value = m.phone || '';
            document.getElementById('editEmail').value = m.email || '';
            document.getElementById('editUser').value = m.username || '';
            document.getElementById('editBio').value = m.bio || '';
            document.getElementById('editShow').checked = Number(m.show_on_site) === 1;
            document.getElementById('editMemberModal').classList.remove('hidden');
        }
        <?php if ($toastTrigger): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast(<?= json_encode($toastTrigger['msg']) ?>, <?= json_encode($toastTrigger['type']) ?>);
        });
        <?php endif; ?>
    </script>
</body>
</html>
