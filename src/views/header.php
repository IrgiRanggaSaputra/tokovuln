<?php
require_once __DIR__ . '/../db.php';

// VULN-ID: 4 - File backup konfigurasi (.env.bak & config.php.save) tersimpan di public root tanpa proteksi web server
$pageTitle = isset($pageTitle) ? $pageTitle . ' | TokoNusantara' : 'TokoNusantara — Jual Beli Online Aman & Terpercaya';
$cartCount = get_cart_badge_count($pdo, $currentUser['id'] ?? null);

$navCategories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$searchQuery = $_GET['q'] ?? '';
$selectedCat = $_GET['category'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#00AA5B',
                            700: '#047857',
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <?php
    // VULN-ID: 6 - Outdated Frontend Library (jQuery 2.1.4 & Handlebars 3.0.0 memiliki celah XSS pada pengolahan input URL)
    ?>
    <script src="https://code.jquery.com/jquery-2.1.4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/handlebars.js/3.0.0/handlebars.min.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F3F4F6; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen flex flex-col">

    <!-- Top Utility Bar -->
    <div class="bg-gray-100 border-b border-gray-200 text-xs text-gray-500 hidden md:block">
        <div class="max-w-7xl mx-auto px-4 h-8 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="smartphone" class="w-3.5 h-3.5 text-emerald-600"></i>
                <a href="/?promo=Diskon+Pengguna+Aplikasi+Baru+Rp+25.000" class="hover:text-emerald-600 transition font-medium">Download Aplikasi TokoNusantara</a>
            </div>
            <div class="flex items-center gap-5">
                <a href="/?promo=Belanja+Aman+Garansi+100%25+Uang+Kembali" class="hover:text-emerald-600 transition">Tentang TokoNusantara</a>
                <a href="/seller/index.php" class="hover:text-emerald-600 transition">Mitra Penjual</a>
                <a href="/?promo=Gratis+Ongkir+Se-Indonesia+Setiap+Hari" class="hover:text-emerald-600 transition">Promo Hari Ini</a>
                <a href="/forgot-password.php" class="hover:text-emerald-600 transition">Pusat Bantuan</a>
            </div>
        </div>
    </div>

    <!-- Dynamic Promo Ticker Slot (populated when ?promo= query param exists) -->
    <div id="promo-banner-wrapper" class="hidden bg-emerald-50 border-b border-emerald-200 text-emerald-800 text-xs py-2">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 bg-emerald-600 text-white rounded font-semibold text-[11px]">INFO PROMO</span>
                <span id="promo-banner-dynamic" class="font-medium"></span>
            </div>
            <button onclick="document.getElementById('promo-banner-wrapper').classList.add('hidden')" class="text-emerald-700 hover:text-emerald-900">&times;</button>
        </div>
    </div>

    <!-- Main Sticky Navbar -->
    <header class="sticky top-0 z-40 bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 h-16 md:h-20 flex items-center gap-3 md:gap-6">
            <!-- Brand Logo -->
            <a href="/index.php" class="flex items-center gap-2.5 shrink-0 group">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 flex items-center justify-center text-white shadow-sm group-hover:bg-emerald-700 transition">
                    <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                </div>
                <div class="leading-tight">
                    <span class="text-lg md:text-xl font-extrabold tracking-tight text-emerald-600">TokoNusantara</span>
                    <span class="block text-[10px] font-medium text-gray-400 -mt-0.5 hidden sm:block">Belanja Lokal Terpercaya</span>
                </div>
            </a>

            <!-- Category Dropdown -->
            <div x-data="{ openCat: false }" class="relative hidden lg:block">
                <button @click="openCat = !openCat" @click.outside="openCat = false" type="button"
                        class="flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-emerald-600 px-2.5 py-2 rounded-lg hover:bg-gray-50 transition">
                    <span>Kategori</span>
                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </button>
                <div x-show="openCat" x-cloak x-transition
                     class="absolute left-0 mt-2 w-60 bg-white rounded-xl shadow-lg border border-gray-200 py-2 z-50">
                    <a href="/index.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700">
                        <i data-lucide="grid" class="w-4 h-4 text-emerald-600"></i>
                        <span>Semua Kategori</span>
                    </a>
                    <?php foreach ($navCategories as $cat): ?>
                        <a href="/index.php?category=<?= (int) $cat['id'] ?>" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700">
                            <i data-lucide="<?= e($cat['icon']) ?>" class="w-4 h-4 text-emerald-600"></i>
                            <span><?= e($cat['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Wide Search Input -->
            <form action="/index.php" method="GET" class="flex-1">
                <?php if ($selectedCat !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($selectedCat) ?>">
                <?php endif; ?>
                <div class="relative flex items-center">
                    <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3.5 pointer-events-none"></i>
                    <input type="text" name="q" value="<?= e($searchQuery) ?>"
                           placeholder="Cari di TokoNusantara (cth: Sony WH-1000XM5, Keychron, Kemeja Linen...)"
                           class="w-full pl-10 pr-24 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 transition">
                    <button type="submit"
                            class="absolute right-1.5 px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition">
                        Cari
                    </button>
                </div>
            </form>

            <!-- Cart & Notification Icons -->
            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                <a href="/cart.php" class="relative p-2.5 rounded-xl text-gray-600 hover:text-emerald-600 hover:bg-gray-100 transition" title="Keranjang Belanja">
                    <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="absolute -top-0.5 -right-0.5 min-w-[20px] h-5 px-1 rounded-full bg-red-500 text-white text-[11px] font-bold flex items-center justify-center">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <div x-data="{ openNotif: false }" class="relative">
                    <button @click="openNotif = !openNotif" @click.outside="openNotif = false" type="button"
                            class="relative p-2.5 rounded-xl text-gray-600 hover:text-emerald-600 hover:bg-gray-100 transition" title="Notifikasi">
                        <i data-lucide="bell" class="w-5 h-5"></i>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 absolute top-2 right-2"></span>
                    </button>
                    <div x-show="openNotif" x-cloak x-transition
                         class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden z-50">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <span class="font-bold text-sm text-gray-800">Notifikasi</span>
                            <span class="text-xs text-emerald-600 font-medium">Terbaru</span>
                        </div>
                        <div class="divide-y divide-gray-100 text-xs">
                            <a href="/cart.php" class="block px-4 py-3 hover:bg-gray-50">
                                <p class="font-semibold text-gray-800">Voucher SERBU100K Tersedia!</p>
                                <p class="text-gray-500 mt-0.5">Klaim potongan Rp 100.000 di halaman keranjang sebelum kuota habis.</p>
                            </a>
                            <a href="/profile.php?tab=orders" class="block px-4 py-3 hover:bg-gray-50">
                                <p class="font-semibold text-gray-800">Pantau Status Pesanan Anda</p>
                                <p class="text-gray-500 mt-0.5">Cek invoice resmi dan nomor resi pengiriman di Pusat Akun.</p>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thin Vertical Divider -->
            <div class="h-7 w-px bg-gray-200 hidden sm:block"></div>

            <!-- Auth Buttons or User Menu -->
            <?php if (!$currentUser): ?>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="/login.php" class="px-4 py-2 text-sm font-bold text-emerald-600 border border-emerald-600 rounded-xl hover:bg-emerald-50 transition">
                        Masuk
                    </a>
                    <a href="/register.php" class="px-4 py-2 text-sm font-bold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 transition hidden sm:inline-block">
                        Daftar
                    </a>
                </div>
            <?php else: ?>
                <div class="flex items-center gap-2.5 shrink-0">
                    <?php if ($currentUser['role'] === 'seller' || (int) $currentUser['is_seller'] === 1): ?>
                        <a href="/seller/index.php"
                           class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold hover:bg-emerald-100 transition">
                            <i data-lucide="store" class="w-3.5 h-3.5"></i>
                            <span>Toko Saya</span>
                        </a>
                    <?php endif; ?>

                    <?php if ($currentUser['role'] === 'admin'): ?>
                        <a href="/admin/index.php"
                           class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900 transition">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            <span>Admin Panel</span>
                        </a>
                    <?php endif; ?>

                    <div x-data="{ openUser: false }" class="relative">
                        <button @click="openUser = !openUser" @click.outside="openUser = false" type="button"
                                class="flex items-center gap-2 pl-1.5 pr-2.5 py-1.5 rounded-xl hover:bg-gray-100 transition border border-transparent hover:border-gray-200">
                            <div class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center uppercase">
                                <?= e(substr($currentUser['name'], 0, 1)) ?>
                            </div>
                            <div class="text-left hidden sm:block max-w-[120px]">
                                <p class="text-xs font-bold text-gray-800 truncate"><?= e($currentUser['name']) ?></p>
                                <p class="text-[10px] text-emerald-600 font-semibold uppercase"><?= e($currentUser['role']) ?></p>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                        </button>

                        <div x-show="openUser" x-cloak x-transition
                             class="absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-lg border border-gray-200 py-2 z-50 text-sm">
                            <div class="px-4 py-2.5 border-b border-gray-100">
                                <p class="font-bold text-gray-800 truncate"><?= e($currentUser['name']) ?></p>
                                <p class="text-xs text-gray-500 truncate"><?= e($currentUser['email']) ?></p>
                                <div class="flex items-center justify-between mt-1.5">
                                    <p class="text-xs font-semibold text-emerald-600">Saldo: <?= format_rupiah($currentUser['wallet_balance']) ?></p>
                                    <a href="/profile.php?tab=topup" class="text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100">+ Top Up</a>
                                </div>
                            </div>
                            <a href="/profile.php" class="flex items-center gap-2.5 px-4 py-2 text-gray-700 hover:bg-gray-50">
                                <i data-lucide="user" class="w-4 h-4 text-gray-400"></i>
                                <span>Profil & Alamat</span>
                            </a>
                            <a href="/profile.php?tab=orders" class="flex items-center gap-2.5 px-4 py-2 text-gray-700 hover:bg-gray-50">
                                <i data-lucide="receipt" class="w-4 h-4 text-gray-400"></i>
                                <span>Daftar Transaksi</span>
                            </a>
                            <?php if ($currentUser['role'] === 'seller' || (int) $currentUser['is_seller'] === 1): ?>
                                <a href="/seller/index.php" class="flex items-center gap-2.5 px-4 py-2 text-emerald-700 font-semibold hover:bg-emerald-50">
                                    <i data-lucide="store" class="w-4 h-4 text-emerald-600"></i>
                                    <span>Seller Center (Toko Saya)</span>
                                </a>
                            <?php endif; ?>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <a href="/admin/index.php" class="flex items-center gap-2.5 px-4 py-2 text-indigo-700 font-semibold hover:bg-indigo-50">
                                    <i data-lucide="shield" class="w-4 h-4 text-indigo-600"></i>
                                    <span>Admin Control Panel</span>
                                </a>
                            <?php endif; ?>
                            <div class="border-t border-gray-100 my-1"></div>
                            <a href="/logout.php" class="flex items-center gap-2.5 px-4 py-2 text-red-600 hover:bg-red-50 font-medium">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                <span>Keluar</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="flex-1">
