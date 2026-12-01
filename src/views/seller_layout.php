<?php
require_once __DIR__ . '/../db.php';

if (!$currentUser) {
    header('Location: /login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/seller/index.php'));
    exit;
}

if ($currentUser['role'] !== 'seller' && (int) $currentUser['is_seller'] !== 1 && $currentUser['role'] !== 'admin') {
    http_response_code(403);
    $pageTitle = 'Akses Mitra Penjual Ditolak';
    require_once __DIR__ . '/header.php';
    echo '<div class="max-w-lg mx-auto px-4 py-16 text-center space-y-3">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto"><i data-lucide="shield-alert" class="w-7 h-7"></i></div>
        <h1 class="text-xl font-extrabold text-gray-900">Halaman Khusus Mitra Penjual</h1>
        <p class="text-xs text-gray-500">Akun Anda saat ini terdaftar sebagai pembeli reguler (customer).</p>
        <a href="/index.php" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Kembali ke Beranda</a>
    </div>';
    require_once __DIR__ . '/footer.php';
    exit;
}

$activeStore = get_user_store($pdo, (int) $currentUser['id']);
if (!$activeStore) {
    // Jika admin atau user baru naik role menjadi seller belum memiliki baris toko, ambil toko #1 untuk admin atau buat toko baru
    if ($currentUser['role'] === 'admin') {
        $activeStore = $pdo->query("SELECT * FROM stores ORDER BY id ASC LIMIT 1")->fetch();
    } else {
        $slug = 'toko-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $currentUser['name'])) . '-' . $currentUser['id'];
        $pdo->prepare("INSERT INTO stores (user_id, store_name, slug, city, badge, description, balance) VALUES (?, ?, ?, ?, 'Power Merchant', 'Mitra Resmi TokoNusantara', 0)")
            ->execute([$currentUser['id'], 'Toko ' . $currentUser['name'], $slug, $currentUser['city'] ?: 'Jakarta Selatan']);
        $activeStore = get_user_store($pdo, (int) $currentUser['id']);
    }
}

$sellerNav = $sellerNav ?? 'dashboard';
$sellerTitle = $sellerTitle ?? 'Seller Center';

function render_seller_footer(): void
{
    echo '</div></main></div><script>lucide.createIcons();</script></body></html>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($sellerTitle) ?> — TokoNusantara Seller Center</title>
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
    <!-- Fixed Left Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 shrink-0 hidden md:flex md:flex-col fixed inset-y-0 left-0 z-30">
        <div class="h-16 px-5 border-b border-gray-200 flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center">
                <i data-lucide="store" class="w-5 h-5"></i>
            </div>
            <div class="leading-tight">
                <span class="font-extrabold text-emerald-600 text-base">Seller Center</span>
                <span class="block text-[10px] text-gray-400 font-semibold">TokoNusantara Mitra</span>
            </div>
        </div>

        <!-- Store Mini Profile -->
        <div class="p-4 border-b border-gray-100 bg-emerald-50/40">
            <p class="text-xs font-extrabold text-gray-900 truncate"><?= e($activeStore['store_name']) ?></p>
            <div class="flex items-center gap-1.5 mt-1">
                <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold"><?= e($activeStore['badge']) ?></span>
                <span class="text-[11px] text-gray-500 truncate"><?= e($activeStore['city']) ?></span>
            </div>
        </div>

        <nav class="flex-1 p-3 space-y-1 text-xs font-bold overflow-y-auto">
            <p class="px-3 pt-2 pb-1 text-[10px] uppercase tracking-wider text-gray-400">Operasional Toko</p>
            <a href="/seller/index.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $sellerNav === 'dashboard' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' ?>">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                <span>Dashboard Ringkasan</span>
            </a>
            <a href="/seller/products.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $sellerNav === 'products' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' ?>">
                <i data-lucide="package" class="w-4 h-4"></i>
                <span>Daftar Produk</span>
            </a>
            <a href="/seller/product-add.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $sellerNav === 'product-add' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' ?>">
                <i data-lucide="plus-square" class="w-4 h-4"></i>
                <span>Tambah Produk Baru</span>
            </a>
            <a href="/seller/product-import.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $sellerNav === 'product-import' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' ?>">
                <i data-lucide="cloud-download" class="w-4 h-4"></i>
                <span>Import Katalog URL</span>
            </a>
            <a href="/seller/orders.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $sellerNav === 'orders' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' ?>">
                <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                <span>Pesanan Masuk</span>
            </a>
            <a href="/seller/finance.php"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $sellerNav === 'finance' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' ?>">
                <i data-lucide="wallet" class="w-4 h-4"></i>
                <span>Keuangan &amp; Withdraw</span>
            </a>
        </nav>

        <div class="p-3 border-t border-gray-200 space-y-1 text-xs font-bold">
            <a href="/index.php" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-gray-600 hover:bg-gray-100">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span>Lihat Halaman Pembeli</span>
            </a>
            <a href="/logout.php" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-rose-600 hover:bg-rose-50">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Keluar Akun</span>
            </a>
        </div>
    </aside>

    <!-- Main Right Content Area -->
    <main class="flex-1 md:ml-64 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="h-16 bg-white border-b border-gray-200 px-6 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <h1 class="text-base md:text-lg font-extrabold text-gray-900"><?= e($sellerTitle) ?></h1>
            </div>
            <div class="flex items-center gap-4 text-xs">
                <div class="hidden sm:block text-right">
                    <p class="font-extrabold text-gray-800"><?= e($activeStore['store_name']) ?></p>
                    <p class="text-[11px] text-emerald-600 font-semibold">Saldo Aktif: <?= format_rupiah($activeStore['balance']) ?></p>
                </div>
                <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 font-extrabold flex items-center justify-center uppercase">
                    <?= e(substr($activeStore['store_name'], 0, 1)) ?>
                </div>
            </div>
        </header>

        <div class="p-6 space-y-6">
