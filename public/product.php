<?php
require_once __DIR__ . '/../src/db.php';

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$starFilter = isset($_GET['star']) && $_GET['star'] !== '' ? (int) $_GET['star'] : null;

$stmt = $pdo->prepare("
    SELECT p.*, s.store_name, s.city AS store_city, s.badge AS store_badge, s.logo_url AS store_logo,
           s.rating AS store_rating, s.description AS store_desc, c.name AS category_name
    FROM products p
    JOIN stores s ON p.store_id = s.id
    JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /index.php');
    exit;
}

$flashSuccess = null;
$flashError = null;

// Handle Add to Cart / Buy Now
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!$currentUser) {
        header('Location: /login.php?redirect=' . urlencode('/product.php?id=' . $productId));
        exit;
    }

    if ($_POST['action'] === 'add_to_cart' || $_POST['action'] === 'buy_now') {
        $variant = trim($_POST['variant'] ?? 'Standar');
        $qty = max(1, (int) ($_POST['qty'] ?? 1));

        $chk = $pdo->prepare("SELECT id, qty FROM cart_items WHERE user_id = ? AND product_id = ? AND variant = ? LIMIT 1");
        $chk->execute([$currentUser['id'], $productId, $variant]);
        $existing = $chk->fetch();

        if ($existing) {
            $upd = $pdo->prepare("UPDATE cart_items SET qty = qty + ? WHERE id = ?");
            $upd->execute([$qty, $existing['id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, variant, qty) VALUES (?, ?, ?, ?)");
            $ins->execute([$currentUser['id'], $productId, $variant, $qty]);
        }

        if ($_POST['action'] === 'buy_now') {
            header('Location: /checkout.php');
            exit;
        }
        $flashSuccess = 'Produk berhasil ditambahkan ke keranjang belanja!';
    }

    // Handle Submit Review
    if ($_POST['action'] === 'submit_review') {
        $rating = min(5, max(1, (int) ($_POST['rating'] ?? 5)));
        $variantInfo = trim($_POST['variant_info'] ?? 'Varian Standar');
        $rawComment = $_POST['comment'] ?? '';

        // VULN-ID: 10 - Stored XSS pada Ulasan Produk (hanya menghapus '<script>' secara case-sensitive)
        $sanitizedComment = str_replace('<script>', '', $rawComment);

        if (trim($sanitizedComment) === '') {
            $flashError = 'Komentar ulasan tidak boleh kosong.';
        } else {
            $isReported = isset($_POST['flag_for_admin']) ? 1 : 0;
            $status = $isReported ? 'flagged' : 'approved';
            $insRev = $pdo->prepare("
                INSERT INTO reviews (product_id, user_id, rating, variant_info, comment, is_reported, report_reason, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insRev->execute([
                $productId,
                $currentUser['id'],
                $rating,
                $variantInfo,
                $sanitizedComment,
                $isReported,
                $isReported ? 'Dilaporkan memerlukan peninjauan moderator' : null,
                $status
            ]);
            $flashSuccess = 'Terima kasih! Ulasan Anda berhasil diterbitkan.';
        }
    }

    // Handle Report Review (agar masuk antrean moderasi Admin)
    if ($_POST['action'] === 'report_review') {
        $revId = (int) ($_POST['review_id'] ?? 0);
        $repStmt = $pdo->prepare("UPDATE reviews SET is_reported = 1, status = 'flagged', report_reason = 'Dilaporkan oleh pengguna untuk peninjauan Admin' WHERE id = ? AND product_id = ?");
        $repStmt->execute([$revId, $productId]);
        $flashSuccess = 'Ulasan telah dilaporkan ke tim Moderasi Admin.';
    }
}

// Increment views counter
$pdo->prepare("UPDATE products SET views_count = views_count + 1 WHERE id = ?")->execute([$productId]);

$gallery = json_decode($product['gallery_json'] ?: '[]', true);
if (empty($gallery)) {
    $gallery = [$product['image_url']];
}
$variants = json_decode($product['variants_json'] ?: '["Standar"]', true);
if (empty($variants)) {
    $variants = ['Standar'];
}
$specs = json_decode($product['specs_json'] ?: '{}', true);

// Reviews Query
$revSql = "
    SELECT r.*, u.name AS reviewer_name, u.city AS reviewer_city
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ? AND r.status != 'hidden'
";
$revParams = [$productId];
if ($starFilter && $starFilter >= 1 && $starFilter <= 5) {
    $revSql .= " AND r.rating = ?";
    $revParams[] = $starFilter;
}
$revSql .= " ORDER BY r.created_at DESC";
$revStmt = $pdo->prepare($revSql);
$revStmt->execute($revParams);
$reviews = $revStmt->fetchAll();

$pageTitle = $product['name'];
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-6 space-y-6"
     x-data="{
        activeImg: '<?= e($gallery[0]) ?>',
        selectedVariant: '<?= e($variants[0]) ?>',
        qty: 1,
        unitPrice: <?= (float) $product['price'] ?>,
        activeTab: 'desc',
        formatRp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
     }">

    <!-- Breadcrumb -->
    <nav class="text-xs text-gray-500 flex items-center gap-2 overflow-x-auto whitespace-nowrap">
        <a href="/index.php" class="hover:text-emerald-600 font-medium">Beranda</a>
        <span>/</span>
        <a href="/index.php?category=<?= (int) $product['category_id'] ?>" class="hover:text-emerald-600 font-medium"><?= e($product['category_name']) ?></a>
        <span>/</span>
        <span class="text-gray-700 font-semibold truncate"><?= e($product['name']) ?></span>
    </nav>

    <?php if ($flashSuccess): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-center justify-between">
            <div class="flex items-center gap-2 font-medium">
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                <span><?= e($flashSuccess) ?></span>
            </div>
            <a href="/cart.php" class="text-xs font-bold text-emerald-700 underline">Lihat Keranjang &rarr;</a>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
            <?= e($flashError) ?>
        </div>
    <?php endif; ?>

    <!-- Main Product Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left: Gallery (4 cols) -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 shadow-sm p-4 space-y-3">
            <div class="aspect-square rounded-xl overflow-hidden bg-gray-100 border border-gray-100">
                <img :src="activeImg" alt="<?= e($product['name']) ?>" class="w-full h-full object-cover">
            </div>
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <?php foreach ($gallery as $imgUrl): ?>
                    <button type="button" @click="activeImg = '<?= e($imgUrl) ?>'"
                            :class="activeImg === '<?= e($imgUrl) ?>' ? 'ring-2 ring-emerald-600 border-emerald-600' : 'border-gray-200 opacity-75 hover:opacity-100'"
                            class="w-16 h-16 rounded-lg overflow-hidden border shrink-0 transition">
                        <img src="<?= e($imgUrl) ?>" alt="Thumb" class="w-full h-full object-cover">
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Center: Product Info & Tabs (5 cols) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-5">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <?php if ($product['store_badge'] === 'Official Store'): ?>
                        <span class="px-2.5 py-0.5 rounded-md bg-purple-100 text-purple-700 text-[11px] font-extrabold">✓ Official Store</span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-700 text-[11px] font-extrabold">★ Power Merchant</span>
                    <?php endif; ?>
                    <span class="text-xs text-gray-400">Terjual <?= number_format((int) $product['sold_count'], 0, ',', '.') ?></span>
                    <span class="text-gray-300">•</span>
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-1">
                        <span class="text-amber-400">★</span> <?= number_format((float) $product['rating_avg'], 2) ?> (<?= count($reviews) ?> ulasan)
                    </span>
                </div>

                <h1 class="text-lg md:text-xl font-extrabold text-gray-900 leading-snug"><?= e($product['name']) ?></h1>

                <div class="mt-3 flex items-baseline gap-3">
                    <span class="text-2xl md:text-3xl font-extrabold text-gray-900"><?= format_rupiah($product['price']) ?></span>
                    <?php if (!empty($product['original_price']) && $product['original_price'] > $product['price']):
                        $pct = round((($product['original_price'] - $product['price']) / $product['original_price']) * 100);
                    ?>
                        <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-600 text-xs font-extrabold"><?= $pct ?>%</span>
                        <span class="text-sm text-gray-400 line-through"><?= format_rupiah($product['original_price']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Variant Selection -->
            <div class="border-t border-gray-100 pt-4">
                <p class="text-xs font-bold text-gray-700 mb-2">Pilih Varian: <span class="text-emerald-600" x-text="selectedVariant"></span></p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($variants as $v): ?>
                        <button type="button" @click="selectedVariant = '<?= e($v) ?>'"
                                :class="selectedVariant === '<?= e($v) ?>' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 font-bold' : 'border-gray-200 text-gray-600 hover:border-gray-400'"
                                class="px-3.5 py-1.5 rounded-xl border text-xs transition">
                            <?= e($v) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tabs Deskripsi & Spesifikasi -->
            <div class="border-t border-gray-100 pt-4">
                <div class="flex border-b border-gray-200 gap-6 text-sm font-bold">
                    <button type="button" @click="activeTab = 'desc'"
                            :class="activeTab === 'desc' ? 'border-b-2 border-emerald-600 text-emerald-600 pb-2.5' : 'text-gray-500 pb-2.5'">
                        Detail Deskripsi
                    </button>
                    <button type="button" @click="activeTab = 'specs'"
                            :class="activeTab === 'specs' ? 'border-b-2 border-emerald-600 text-emerald-600 pb-2.5' : 'text-gray-500 pb-2.5'">
                        Spesifikasi Teknis
                    </button>
                </div>

                <div x-show="activeTab === 'desc'" class="pt-4 text-sm text-gray-600 leading-relaxed space-y-2">
                    <p><?= nl2br(e($product['description'])) ?></p>
                    <p class="text-xs text-gray-400 pt-2">Berat Pengiriman: <?= (int) $product['weight_gram'] ?> gram • Dikirim dari <?= e($product['store_city']) ?></p>
                </div>

                <div x-show="activeTab === 'specs'" x-cloak class="pt-4">
                    <table class="w-full text-xs">
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($specs as $specKey => $specVal): ?>
                                <tr>
                                    <td class="py-2 text-gray-500 w-2/5 font-medium"><?= e($specKey) ?></td>
                                    <td class="py-2 text-gray-800 font-semibold"><?= e($specVal) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Store Profile Card -->
            <div class="border-t border-gray-100 pt-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <img src="<?= e($product['store_logo'] ?: 'https://images.unsplash.com/photo-1531297484001-80022131f5a1?auto=format&fit=crop&w=120&q=80') ?>"
                         alt="<?= e($product['store_name']) ?>" class="w-12 h-12 rounded-full object-cover border border-gray-200">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <h3 class="text-sm font-extrabold text-gray-800"><?= e($product['store_name']) ?></h3>
                            <span class="w-4 h-4 rounded-full bg-emerald-600 text-white text-[9px] inline-flex items-center justify-center font-bold">✓</span>
                        </div>
                        <p class="text-xs text-gray-500 flex items-center gap-1.5 mt-0.5">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-gray-400"></i>
                            <span><?= e($product['store_city']) ?></span>
                            <span>•</span>
                            <span>★ <?= number_format((float) $product['store_rating'], 2) ?> Rating Toko</span>
                        </p>
                    </div>
                </div>
                <a href="/index.php?city=<?= urlencode($product['store_city']) ?>#katalog"
                   class="px-3.5 py-1.5 rounded-xl border border-emerald-600 text-emerald-600 text-xs font-bold hover:bg-emerald-50 transition">
                    Cek Toko
                </a>
            </div>
        </div>

        <!-- Right: Sticky Action Box (3 cols) -->
        <div class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-4 lg:sticky lg:top-24">
            <h3 class="font-extrabold text-sm text-gray-800">Atur Jumlah dan Catatan</h3>

            <div class="text-xs text-gray-500 bg-gray-50 rounded-xl p-2.5 border border-gray-100">
                Varian dipilih: <span class="font-bold text-gray-800" x-text="selectedVariant"></span>
            </div>

            <div class="flex items-center justify-between">
                <div class="inline-flex items-center border border-gray-300 rounded-xl overflow-hidden">
                    <button type="button" @click="if(qty > 1) qty--" class="px-3 py-1.5 text-gray-600 hover:bg-gray-100 font-bold">-</button>
                    <span class="px-4 py-1.5 text-sm font-bold text-gray-800" x-text="qty">1</span>
                    <button type="button" @click="if(qty < <?= (int) $product['stock'] ?>) qty++" class="px-3 py-1.5 text-emerald-600 hover:bg-gray-100 font-bold">+</button>
                </div>
                <span class="text-xs text-gray-500">Stok Total: <strong class="text-gray-800"><?= (int) $product['stock'] ?></strong></span>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                <span class="text-xs text-gray-500">Subtotal</span>
                <span class="text-lg font-extrabold text-gray-900" x-text="formatRp(qty * unitPrice)"><?= format_rupiah($product['price']) ?></span>
            </div>

            <form method="POST" action="/product.php?id=<?= $productId ?>" class="space-y-2.5">
                <input type="hidden" name="variant" :value="selectedVariant">
                <input type="hidden" name="qty" :value="qty">
                <button type="submit" name="action" value="add_to_cart"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition flex items-center justify-center gap-2 shadow-sm">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Keranjang</span>
                </button>
                <button type="submit" name="action" value="buy_now"
                        class="w-full py-2.5 px-4 rounded-xl border border-emerald-600 text-emerald-600 hover:bg-emerald-50 font-bold text-sm transition">
                    Beli Langsung
                </button>
            </form>

            <div class="pt-2 border-t border-gray-100 text-[11px] text-gray-500 space-y-1.5">
                <div class="flex items-center gap-2">
                    <i data-lucide="truck" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Tersedia JNE, J&amp;T Express &amp; SiCepat</span>
                </div>
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Proteksi Barang Rusak &amp; Garansi Ori</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Ulasan Pembeli Section -->
    <section id="ulasan" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 pb-4">
            <div>
                <h2 class="text-lg font-extrabold text-gray-800">Ulasan Pembeli</h2>
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-2xl font-black text-gray-900">★ <?= number_format((float) $product['rating_avg'], 1) ?></span>
                    <span class="text-xs text-gray-500">/ 5.0 • Berdasarkan ulasan terverifikasi</span>
                </div>
            </div>

            <!-- Filter Bintang -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-gray-500 font-semibold mr-1">Filter:</span>
                <a href="/product.php?id=<?= $productId ?>#ulasan"
                   class="px-3 py-1.5 rounded-xl border <?= !$starFilter ? 'border-emerald-600 bg-emerald-50 text-emerald-700 font-bold' : 'border-gray-200 text-gray-600' ?>">
                    Semua
                </a>
                <?php for ($st = 5; $st >= 1; $st--): ?>
                    <a href="/product.php?id=<?= $productId ?>&star=<?= $st ?>#ulasan"
                       class="px-3 py-1.5 rounded-xl border <?= $starFilter === $st ? 'border-emerald-600 bg-emerald-50 text-emerald-700 font-bold' : 'border-gray-200 text-gray-600' ?>">
                        ★ <?= $st ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Form Tulis Ulasan -->
            <div class="lg:col-span-4 bg-gray-50 rounded-2xl p-5 border border-gray-200 h-fit">
                <h3 class="text-sm font-extrabold text-gray-800 mb-1">Tulis Ulasan Produk</h3>
                <p class="text-xs text-gray-500 mb-4">Bagikan pengalaman belanja Anda untuk membantu pembeli lain.</p>

                <?php if (!$currentUser): ?>
                    <div class="text-center py-4">
                        <p class="text-xs text-gray-500 mb-3">Silakan masuk ke akun Anda untuk menulis ulasan produk.</p>
                        <a href="/login.php?redirect=<?= urlencode('/product.php?id=' . $productId) ?>"
                           class="inline-block px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Masuk Akun</a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="/product.php?id=<?= $productId ?>#ulasan" class="space-y-3">
                        <input type="hidden" name="action" value="submit_review">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Rating Bintang</label>
                            <select name="rating" class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold">
                                <option value="5">★★★★★ (5 - Sangat Puas)</option>
                                <option value="4">★★★★☆ (4 - Puas)</option>
                                <option value="3">★★★☆☆ (3 - Cukup)</option>
                                <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                <option value="1">★☆☆☆☆ (1 - Kecewa)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Varian yang Dibeli</label>
                            <input type="text" name="variant_info" :value="selectedVariant"
                                   class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Komentar Ulasan</label>
                            <textarea name="comment" rows="3" required
                                      placeholder="Ceritakan kualitas produk, pengemasan, dan kecepatan pengiriman..."
                                      class="w-full bg-white border border-gray-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-emerald-600"></textarea>
                        </div>
                        <label class="flex items-center gap-2 text-[11px] text-gray-600 cursor-pointer">
                            <input type="checkbox" name="flag_for_admin" value="1" class="rounded text-emerald-600">
                            <span>Sertakan komplain / minta tinjauan Moderator Admin</span>
                        </label>
                        <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition">
                            Kirim Ulasan
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Daftar Ulasan -->
            <div class="lg:col-span-8 divide-y divide-gray-100">
                <?php if (empty($reviews)): ?>
                    <p class="text-sm text-gray-500 py-8 text-center">Belum ada ulasan untuk filter bintang ini.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="py-4 first:pt-0 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs flex items-center justify-center uppercase">
                                        <?= e(substr($rev['reviewer_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-gray-800"><?= e($rev['reviewer_name']) ?></p>
                                        <p class="text-[11px] text-gray-400">Varian: <?= e($rev['variant_info']) ?> • <?= date('d M Y H:i', strtotime($rev['created_at'])) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-amber-400 text-xs font-bold">
                                        <?= str_repeat('★', (int) $rev['rating']) ?><?= str_repeat('☆', 5 - (int) $rev['rating']) ?>
                                    </span>
                                    <form method="POST" action="/product.php?id=<?= $productId ?>#ulasan">
                                        <input type="hidden" name="action" value="report_review">
                                        <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                        <button type="submit" title="Laporkan Ulasan ke Admin" class="text-[11px] text-gray-400 hover:text-rose-600">
                                            Laporkan
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="text-sm text-gray-700 pl-10 leading-relaxed">
                                <?php
                                // VULN-ID: 10 - Output komentar ulasan ditampilkan tanpa htmlspecialchars sehingga payload XSS tereksekusi
                                echo $rev['comment'];
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
