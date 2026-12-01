<?php
require_once __DIR__ . '/../db.php';

if (!$currentUser) {
    header('Location: /login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/admin/index.php'));
    exit;
}

if ($currentUser['role'] !== 'admin') {
    http_response_code(403);
    $pageTitle = 'Akses Administrator Ditolak';
    require_once __DIR__ . '/header.php';
    echo '<div class="max-w-lg mx-auto px-4 py-16 text-center space-y-3">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto"><i data-lucide="lock" class="w-7 h-7"></i></div>
        <h1 class="text-xl font-extrabold text-gray-900">Akses Terbatas Admin Platform</h1>
        <p class="text-xs text-gray-500">Halaman ini hanya dapat diakses oleh Administrator TokoNusantara.</p>
        <a href="/index.php" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Kembali ke Beranda</a>
    </div>';
    require_once __DIR__ . '/footer.php';
    exit;
}

setcookie('tn_admin_panel_active', 'ADM-ACTIVE-' . $currentUser['id'], time() + 3600, '/', '', false, false);

$adminNav = $adminNav ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Admin Control Panel';

function render_admin_footer(): void
{
    echo '</div></main></div><script>lucide.createIcons();</script></body></html>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle) ?> — TokoNusantara Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F3F4F6; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen">

<div class="min-h-screen flex">
    <!-- Fixed Dark Left Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-200 shrink-0 hidden md:flex md:flex-col fixed inset-y-0 left-0 z-30">
        <div class="h-16 px-5 border-b border-slate-800 flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-500 text-slate-950 flex items-center justify-center">
                <i data-lucide="shield-check" class="w-5 h-5"></i>
            </div>
            <div class="leading-tight">
                <span class="font-extrabold text-white text-base">Admin Panel</span>
                <span class="block text-[10px] text-emerald-400 font-semibold">TokoNusantara Core</span>
            </div>
        </div>

        <nav class="flex-1 p-3 space-y-1 text-xs font-bold overflow-y-auto">
            <p class="px-3 pt-2 pb-1 text-[10px] uppercase tracking-wider text-slate-500">Manajemen Platform</p>
            <a href="/admin/index.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $adminNav === 'dashboard' ? 'bg-emerald-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800' ?>">
                <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                <span>Dashboard &amp; GMV</span>
            </a>
            <a href="/admin/moderation.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $adminNav === 'moderation' ? 'bg-emerald-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800' ?>">
                <i data-lucide="message-square-warning" class="w-4 h-4"></i>
                <span>Moderasi Konten &amp; Ulasan</span>
            </a>
            <a href="/admin/users.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $adminNav === 'users' ? 'bg-emerald-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800' ?>">
                <i data-lucide="users" class="w-4 h-4"></i>
                <span>Pengguna, Toko &amp; Voucher</span>
            </a>
            <a href="/admin/settings.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $adminNav === 'settings' ? 'bg-emerald-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800' ?>">
                <i data-lucide="settings" class="w-4 h-4"></i>
                <span>Log &amp; Konfigurasi Sistem</span>
            </a>
        </nav>

        <div class="p-3 border-t border-slate-800 space-y-1 text-xs font-bold">
            <a href="/index.php" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-slate-300 hover:bg-slate-800">
                <i data-lucide="globe" class="w-4 h-4"></i>
                <span>Ke Marketplace Publik</span>
            </a>
            <a href="/logout.php" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-rose-400 hover:bg-slate-800">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Keluar Admin</span>
            </a>
        </div>
    </aside>

    <!-- Main Right Content Area -->
    <main class="flex-1 md:ml-64 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-gray-200 px-6 flex items-center justify-between sticky top-0 z-20">
            <h1 class="text-base md:text-lg font-extrabold text-gray-900"><?= e($adminTitle) ?></h1>
            <div class="flex items-center gap-3 text-xs">
                <div class="text-right hidden sm:block">
                    <p class="font-extrabold text-gray-800"><?= e($currentUser['name']) ?></p>
                    <p class="text-[11px] text-emerald-600 font-semibold"><?= e($currentUser['email']) ?></p>
                </div>
                <div class="w-9 h-9 rounded-full bg-slate-900 text-emerald-400 font-extrabold flex items-center justify-center uppercase">
                    A
                </div>
            </div>
        </header>

        <div class="p-6 space-y-6">
