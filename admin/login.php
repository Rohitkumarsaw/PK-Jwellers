<?php
session_start();
require_once '../config/db.php';

if (isset($_SESSION['pk_admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$toastTrigger = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$user]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($pass, $admin['password_hash'])) {
        $_SESSION['pk_admin_id'] = $admin['id'];
        $_SESSION['pk_admin_user'] = $admin['username'];
        header('Location: dashboard.php?welcome=1');
        exit;
    } else {
        $toastTrigger = ['type' => 'error', 'msg' => 'Invalid username or password. Please try again.'];
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | PK JWELLERS</title>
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
<body class="min-h-screen flex items-center justify-center p-4 font-['Plus_Jakarta_Sans']">
    <div class="glass rounded-3xl max-w-md w-full p-8 shadow-2xl relative">
        <button type="button" onclick="togglePkTheme()" class="absolute top-5 right-5 flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-white/5 border border-[#E5BE53]/35 text-xs text-gold-bright">
            <span class="theme-toggle-icon">☀️</span>
        </button>

        <div class="text-center mb-7">
            <img src="../logo.svg?v=2" alt="PK JWELLERS" class="pk-brand-logo w-11 h-11 rounded-full object-cover shrink-0 shadow">
            <h1 class="font-['Cinzel'] text-2xl font-bold text-gold-bright tracking-wider">PK JWELLERS</h1>
            <p class="text-xs uppercase tracking-[0.22em] text-stone-400 mt-1">Showroom Owner Control</p>
        </div>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs text-stone-300 mb-1.5">Username</label>
                <input type="text" name="username" required value="admin"
                       class="w-full rounded-xl border px-4 py-3 text-sm focus:border-[#E5BE53] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs text-stone-300 mb-1.5">Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full rounded-xl border px-4 py-3 text-sm focus:border-[#E5BE53] focus:outline-none">
            </div>
            <button type="submit" class="w-full gold-btn font-bold py-3.5 rounded-xl text-xs uppercase tracking-wider shadow-lg">
                Sign In to Dashboard
            </button>
        </form>
        <div class="mt-6 text-center">
            <a href="../index.php" class="text-xs text-stone-400 hover:text-gold-bright">← Back to Showroom Website</a>
        </div>
    </div>

    <?php include '../assets_toast.php'; ?>
    <?php if ($toastTrigger): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            showToast(<?= json_encode($toastTrigger['msg']) ?>, <?= json_encode($toastTrigger['type']) ?>);
        });
    </script>
    <?php endif; ?>
</body>
</html>
