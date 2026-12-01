<?php
require_once __DIR__ . '/../src/db.php';

$q = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int) $_GET['category'] : null;
$cityFilter = $_GET['city'] ?? '';
$sortParam = $_GET['sort'] ?? 'popular';

// Flash Sale Products (fixed safe query for Flash Sale showcase)
$flashProducts = $pdo->query("
    SELECT p.*, s.store_name, s.city, s.badge
    FROM products p
    JOIN stores s ON p.store_id = s.id
    WHERE p.is_flash_sale = 1
    ORDER BY p.sold_count DESC
    LIMIT 6
")->fetchAll();

// Map preset sort keys, but pass custom expressions straight through!
$sortMap = [
    'popular'    => 'p.sold_count DESC',
    'newest'     => 'p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'     => 'p.rating_avg DESC',
];
$orderBySql = $sortMap[$sortParam] ?? $sortParam;

$whereParts = ["1=1"];
if ($q !== '') {
    $safeLike = str_replace(["'", "%"], ["''", ""], $q);
    $whereParts[] = "(p.name LIKE '%{$safeLike}%' OR p.description LIKE '%{$safeLike}%')";
}
if ($categoryId !== null && $categoryId > 0) {
    $whereParts[] = "p.category_id = {$categoryId}";
}
if ($cityFilter !== '') {
    // VULN-ID: 9 - Error-Based / Blind SQL Injection pada filter lokasi toko (WHERE) & parameter sort (ORDER BY)
    $whereParts[] = "s.city = '{$cityFilter}'";
}

$whereSql = implode(' AND ', $whereParts);
// VULN-ID: 9 - Penggabungan langsung $whereSql dan $orderBySql ke kueri katalog tanpa prepared statement
$catalogSql = "
    SELECT p.*, s.store_name, s.city, s.badge, c.name AS category_name
    FROM products p
    JOIN stores s ON p.store_id = s.id
    JOIN categories c ON p.category_id = c.id
    WHERE {$whereSql}
    ORDER BY {$orderBySql}
";

$products = [];
$catalogDbError = null;
try {
    $products = $pdo->query($catalogSql)->fetchAll();
} catch (PDOException $e) {
    $catalogDbError = $e->getMessage();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$cities = ['Jakarta Selatan', 'Bandung', 'Surabaya'];

$pageTitle = $q !== '' ? "Hasil Pencarian: {$q}" : 'Belanja Online Produk Lokal & Gadget Resmi';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-6 space-y-8">

    <?php if ($q === '' && !$categoryId && $cityFilter === ''): ?>
        <!-- Promo Banner Carousel -->
        <section x-data="{
            activeSlide: 0,
            slides: [
                {
                    badge: 'MEGA HARBOLNAS 12.12',
                    title: 'Diskon Gadget & Elektronik Resmi Hingga Rp 1,2 Juta!',
                    desc: 'Pakai kode voucher NUSANTARA50 atau SERBU100K saat checkout dengan pembayaran NusaPay.',
                    bg: 'from-emerald-700 via-emerald-600 to-teal-600',
                    cta: 'Belanja Sekarang',
                    link: '#katalog'
                },
                {
                    badge: 'BANGGA BUATAN INDONESIA',
                    title: 'Koleksi Fashion & Sneakers Bandung Kualitas Ekspor',
                    desc: 'Gratis ongkir ke seluruh Pulau Jawa & subsidi ongkir luar pulau hingga Rp 20.000.',
                    bg: 'from-slate-800 via-slate-700 to-emerald-800',
                    cta: 'Lihat Koleksi Fashion',
                    link: '/index.php?category=3'
                },
                {
                    badge: 'RUMAH TANGGA PINTAR',
                    title: 'Upgrade Meja Kerja & Dapur Impian Lebih Hemat',
                    desc: 'Jaminan produk 100% original dari Official Store bergaransi resmi.',
                    bg: 'from-teal-700 via-emerald-700 to-cyan-700',
                    cta: 'Cek Promo Rumah',
                    link: '/index.php?category=4'
                }
            ],
            init() {
                setInterval(() => { this.activeSlide = (this.activeSlide + 1) % this.slides.length; }, 5500);
            }
        }" class="relative rounded-2xl overflow-hidden shadow-sm border border-gray-200">
            <template x-for="(slide, idx) in slides" :key="idx">
                <div x-show="activeSlide === idx"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     :class="'bg-gradient-to-r ' + slide.bg"
                     class="p-7 md:p-11 text-white min-h-[220px] md:min-h-[250px] flex flex-col justify-center relative">
                    <div class="max-w-2xl space-y-3 z-10">
                        <span class="inline-block px-3 py-1 rounded-full bg-white/20 backdrop-blur text-xs font-extrabold tracking-wider" x-text="slide.badge"></span>
                        <h1 class="text-2xl md:text-4xl font-extrabold leading-tight" x-text="slide.title"></h1>
                        <p class="text-sm md:text-base text-emerald-50" x-text="slide.desc"></p>
                        <div class="pt-2">
                            <a :href="slide.link" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white text-emerald-700 font-bold text-sm hover:bg-emerald-50 transition shadow">
                                <span x-text="slide.cta"></span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                    <div class="hidden lg:flex items-center justify-center absolute right-12 top-1/2 -translate-y-1/2 w-44 h-44 rounded-full bg-white/10 border border-white/20">
                        <div class="text-center">
                            <p class="text-xs uppercase tracking-widest text-emerald-100">Kode Promo</p>
                            <p class="text-xl font-black mt-1">NUSANTARA50</p>
                            <p class="text-[11px] text-emerald-100 mt-1">Potongan Langsung</p>
                        </div>
                    </div>
                </div>
            </template>

            <div class="absolute bottom-3.5 right-5 flex items-center gap-2">
                <template x-for="(s, idx) in slides" :key="idx">
                    <button @click="activeSlide = idx"
                            :class="activeSlide === idx ? 'w-7 bg-white' : 'w-2 bg-white/50'"
                            class="h-2 rounded-full transition-all"></button>
                </template>
            </div>
        </section>

        <!-- Kategori Pilihan -->
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base md:text-lg font-extrabold text-gray-800">Kategori Pilihan</h2>
                <a href="#katalog" class="text-xs font-bold text-emerald-600 hover:underline">Lihat Semua</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <a href="/index.php#katalog"
                   class="flex items-center gap-3 p-3.5 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i data-lucide="layout-grid" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Semua Produk</p>
                        <p class="text-[11px] text-gray-400">14+ Katalog Aktif</p>
                    </div>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="/index.php?category=<?= (int) $cat['id'] ?>#katalog"
                       class="flex items-center gap-3 p-3.5 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="<?= e($cat['icon']) ?>" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-800 line-clamp-1"><?= e($cat['name']) ?></p>
                            <p class="text-[11px] text-gray-400">Garansi Ori</p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Flash Sale Section with Live Countdown -->
        <section x-data="{
            hours: '02', minutes: '44', seconds: '59',
            totalSec: 9899,
            init() {
                setInterval(() => {
                    if (this.totalSec > 0) this.totalSec--;
                    this.hours = String(Math.floor(this.totalSec / 3600)).padStart(2, '0');
                    this.minutes = String(Math.floor((this.totalSec % 3600) / 60)).padStart(2, '0');
                    this.seconds = String(this.totalSec % 60).padStart(2, '0');
                }, 1000);
            }
        }" class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-2xl p-5 shadow-sm text-white">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="zap" class="w-5 h-5 fill-yellow-300 text-yellow-300"></i>
                        <h2 class="text-lg md:text-xl font-extrabold tracking-tight">Kejar Diskon Spesial</h2>
                    </div>
                    <div class="flex items-center gap-1 text-xs font-extrabold">
                        <span class="text-emerald-100 mr-1 hidden sm:inline">Berakhir dalam</span>
                        <span class="px-2 py-1 rounded-lg bg-rose-600 text-white" x-text="hours">02</span>
                        <span>:</span>
                        <span class="px-2 py-1 rounded-lg bg-rose-600 text-white" x-text="minutes">44</span>
                        <span>:</span>
                        <span class="px-2 py-1 rounded-lg bg-rose-600 text-white" x-text="seconds">59</span>
                    </div>
                </div>
                <span class="text-xs font-semibold text-emerald-50">Stok terbatas • Harga sudah dipotong</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <?php foreach ($flashProducts as $fp):
                    $discPct = ($fp['original_price'] && $fp['original_price'] > $fp['price'])
                        ? round((($fp['original_price'] - $fp['price']) / $fp['original_price']) * 100)
                        : 15;
                ?>
                    <a href="/product.php?id=<?= (int) $fp['id'] ?>"
                       class="bg-white text-gray-800 rounded-xl overflow-hidden shadow-sm hover:-translate-y-0.5 transition flex flex-col">
                        <div class="relative aspect-square bg-gray-100 overflow-hidden">
                            <img src="<?= e($fp['image_url']) ?>" alt="<?= e($fp['name']) ?>" class="w-full h-full object-cover">
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded bg-rose-600 text-white text-[11px] font-extrabold">
                                -<?= $discPct ?>%
                            </span>
                        </div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <p class="text-xs font-semibold text-gray-700 line-clamp-2 leading-snug"><?= e($fp['name']) ?></p>
                                <p class="text-sm font-extrabold text-emerald-600 mt-1.5"><?= format_rupiah($fp['price']) ?></p>
                                <?php if ($fp['original_price']): ?>
                                    <p class="text-[11px] text-gray-400 line-through"><?= format_rupiah($fp['original_price']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="mt-2.5">
                                <div class="w-full bg-rose-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-rose-500 h-full rounded-full" style="width: 78%"></div>
                                </div>
                                <p class="text-[10px] font-bold text-rose-600 mt-1">Segera Habis</p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Filter & Katalog Utama -->
    <section id="katalog" class="space-y-4">
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-gray-800">
                    <?php if ($q !== ''): ?>
                        Menampilkan hasil untuk "<?= e($q) ?>"
                    <?php elseif ($categoryId): ?>
                        Filter Kategori Produk
                    <?php else: ?>
                        Rekomendasi Untukmu
                    <?php endif; ?>
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Menemukan <?= count($products) ?> produk siap kirim dari mitra penjual terverifikasi</p>
            </div>

            <form action="/index.php#katalog" method="GET" class="flex flex-wrap items-center gap-2.5">
                <?php if ($q !== ''): ?>
                    <input type="hidden" name="q" value="<?= e($q) ?>">
                <?php endif; ?>
                <?php if ($categoryId): ?>
                    <input type="hidden" name="category" value="<?= (int) $categoryId ?>">
                <?php endif; ?>

                <!-- Filter Lokasi Toko -->
                <div class="flex items-center gap-1.5 text-xs">
                    <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600"></i>
                    <select name="city" onchange="this.form.submit()"
                            class="bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-700 focus:outline-none focus:border-emerald-600">
                        <option value="">Semua Lokasi Toko</option>
                        <?php foreach ($cities as $cName): ?>
                            <option value="<?= e($cName) ?>" <?= $cityFilter === $cName ? 'selected' : '' ?>><?= e($cName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Urutkan -->
                <div class="flex items-center gap-1.5 text-xs">
                    <span class="text-gray-500 font-medium">Urutkan:</span>
                    <select name="sort" onchange="this.form.submit()"
                            class="bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold text-gray-700 focus:outline-none focus:border-emerald-600">
                        <option value="popular" <?= $sortParam === 'popular' ? 'selected' : '' ?>>Paling Laris</option>
                        <option value="newest" <?= $sortParam === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="price_asc" <?= $sortParam === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
                        <option value="price_desc" <?= $sortParam === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
                        <option value="rating" <?= $sortParam === 'rating' ? 'selected' : '' ?>>Ulasan Terbaik</option>
                    </select>
                </div>

                <?php if ($q !== '' || $categoryId || $cityFilter !== '' || $sortParam !== 'popular'): ?>
                    <a href="/index.php" class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition">
                        Reset Filter
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($catalogDbError): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-xs font-mono">
                <p class="font-bold font-sans text-sm mb-1">Kesalahan Kueri Katalog Database:</p>
                <?= e($catalogDbError) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($products) && !$catalogDbError): ?>
            <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center">
                <i data-lucide="package-search" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                <h3 class="font-bold text-gray-800">Produk tidak ditemukan</h3>
                <p class="text-xs text-gray-500 mt-1">Coba gunakan kata kunci lain atau hapus filter lokasi toko.</p>
                <a href="/index.php" class="inline-block mt-4 px-5 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl">Kembali ke Semua Produk</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <?php foreach ($products as $prod):
                    $hasDisc = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
                    $discPercent = $hasDisc ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
                ?>
                    <a href="/product.php?id=<?= (int) $prod['id'] ?>"
                       class="group bg-white rounded-2xl border border-gray-200 shadow-sm hover:shadow-md hover:border-emerald-400 transition overflow-hidden flex flex-col">
                        <div class="relative aspect-square bg-gray-100 overflow-hidden">
                            <img src="<?= e($prod['image_url']) ?>" alt="<?= e($prod['name']) ?>"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <?php if ($prod['is_flash_sale']): ?>
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-emerald-600 text-white text-[10px] font-bold shadow">
                                     Promo Spesial
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="p-3.5 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="text-xs md:text-sm font-medium text-gray-800 line-clamp-2 leading-snug group-hover:text-emerald-700">
                                    <?= e($prod['name']) ?>
                                </h3>
                                <p class="text-sm md:text-base font-extrabold text-gray-900 mt-2">
                                    <?= format_rupiah($prod['price']) ?>
                                </p>
                                <?php if ($hasDisc): ?>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-600 text-[10px] font-extrabold"><?= $discPercent ?>%</span>
                                        <span class="text-[11px] text-gray-400 line-through"><?= format_rupiah($prod['original_price']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mt-3 pt-2.5 border-t border-gray-100 space-y-1">
                                <div class="flex items-center gap-1 text-[11px] text-gray-500">
                                    <?php if ($prod['badge'] === 'Official Store'): ?>
                                        <span class="w-4 h-4 rounded-full bg-purple-600 text-white inline-flex items-center justify-center text-[9px] font-black" title="Official Store">✓</span>
                                    <?php else: ?>
                                        <span class="w-4 h-4 rounded-full bg-emerald-600 text-white inline-flex items-center justify-center text-[9px] font-black" title="Power Merchant">★</span>
                                    <?php endif; ?>
                                    <span class="truncate font-medium text-gray-600"><?= e($prod['city']) ?></span>
                                </div>
                                <div class="flex items-center gap-1.5 text-[11px] text-gray-500">
                                    <span class="text-amber-400">★</span>
                                    <span class="font-semibold text-gray-700"><?= number_format((float) $prod['rating_avg'], 1) ?></span>
                                    <span>•</span>
                                    <span>Terjual <?= number_format((int) $prod['sold_count'], 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
