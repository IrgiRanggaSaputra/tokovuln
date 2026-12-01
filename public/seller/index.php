<?php
$sellerNav = 'dashboard';
$sellerTitle = 'Seller Center Dashboard';
require_once __DIR__ . '/../../src/views/seller_layout.php';

$storeId = (int) $activeStore['id'];

// Statistik ringkas toko
$revStmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.subtotal), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE oi.store_id = ? AND o.status IN ('PAID', 'PROCESSING', 'SHIPPED', 'COMPLETED')
");
$revStmt->execute([$storeId]);
$totalRevenue = (float) $revStmt->fetchColumn();

$newOrdStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT o.id)
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    WHERE oi.store_id = ? AND o.status IN ('PAID', 'PROCESSING')
");
$newOrdStmt->execute([$storeId]);
$newOrdersCount = (int) $newOrdStmt->fetchColumn();

$viewsStmt = $pdo->prepare("SELECT COALESCE(SUM(views_count), 0) FROM products WHERE store_id = ?");
$viewsStmt->execute([$storeId]);
$totalViews = (int) $viewsStmt->fetchColumn();

$prodCountStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE store_id = ?");
$prodCountStmt->execute([$storeId]);
$totalProducts = (int) $prodCountStmt->fetchColumn();

$recentOrdersStmt = $pdo->prepare("
    SELECT o.order_code, o.recipient_name, o.courier, o.status, o.created_at,
           SUM(oi.subtotal) AS store_subtotal, SUM(oi.qty) AS store_qty
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    WHERE oi.store_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 6
");
$recentOrdersStmt->execute([$storeId]);
$recentOrders = $recentOrdersStmt->fetchAll();
?>

<!-- Metric Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500">Total Pendapatan Kotor</span>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="trending-up" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= format_rupiah($totalRevenue) ?></p>
        <p class="text-[11px] text-emerald-600 font-semibold mt-1">+14,2% dari bulan lalu</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500">Pesanan Perlu Diproses</span>
            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= $newOrdersCount ?> Pesanan</p>
        <a href="/seller/orders.php" class="text-[11px] text-emerald-600 font-bold hover:underline mt-1 inline-block">Proses Sekarang &rarr;</a>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500">Total Produk Dilihat</span>
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="eye" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= number_format($totalViews, 0, ',', '.') ?>x</p>
        <p class="text-[11px] text-gray-400 mt-1">Dari <?= $totalProducts ?> etalase produk aktif</p>
    </div>

    <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl shadow-sm p-5 text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-emerald-100">Saldo Aktif Siap Tarik</span>
            <i data-lucide="wallet" class="w-5 h-5 text-emerald-200"></i>
        </div>
        <p class="text-xl font-extrabold mt-3"><?= format_rupiah($activeStore['balance']) ?></p>
        <a href="/seller/finance.php" class="inline-block mt-1.5 text-[11px] font-bold underline text-emerald-50">Tarik Dana ke Rekening &rarr;</a>
    </div>
</div>

<!-- Quick Shortcuts & Recent Orders -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-gray-800">Pesanan Masuk Terbaru</h2>
            <a href="/seller/orders.php" class="text-xs font-bold text-emerald-600 hover:underline">Semua Pesanan</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                    <tr>
                        <th class="px-5 py-3 text-left font-extrabold">Invoice</th>
                        <th class="px-5 py-3 text-left font-extrabold">Pembeli</th>
                        <th class="px-5 py-3 text-left font-extrabold">Kurir</th>
                        <th class="px-5 py-3 text-right font-extrabold">Nilai Toko</th>
                        <th class="px-5 py-3 text-center font-extrabold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada pesanan masuk.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3.5 font-mono font-bold text-emerald-700"><?= e($ro['order_code']) ?></td>
                                <td class="px-5 py-3.5 font-semibold text-gray-800"><?= e($ro['recipient_name']) ?></td>
                                <td class="px-5 py-3.5 text-gray-500"><?= e($ro['courier']) ?></td>
                                <td class="px-5 py-3.5 text-right font-bold text-gray-900"><?= format_rupiah($ro['store_subtotal']) ?></td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <?= e($ro['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
        <h2 class="text-sm font-extrabold text-gray-800">Pintasan Katalog &amp;Sinkronisasi</h2>
        <p class="text-xs text-gray-500 leading-relaxed">
            Tambahkan produk secara manual atau migrasikan foto &amp; katalog dari toko eksternal Anda menggunakan fitur Import URL.
        </p>
        <div class="space-y-2.5 pt-1">
            <a href="/seller/product-add.php"
               class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition">
                <div class="flex items-center gap-3">
                    <i data-lucide="image-plus" class="w-5 h-5 text-emerald-600"></i>
                    <div>
                        <p class="text-xs font-extrabold text-gray-800">Unggah Produk Baru</p>
                        <p class="text-[11px] text-gray-400">Upload foto lokal dari komputer</p>
                    </div>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </a>

            <a href="/seller/product-import.php"
               class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition">
                <div class="flex items-center gap-3">
                    <i data-lucide="globe" class="w-5 h-5 text-emerald-600"></i>
                    <div>
                        <p class="text-xs font-extrabold text-gray-800">Import Katalog dari URL Eksternal</p>
                        <p class="text-[11px] text-gray-400">Tarik gambar/metadata via HTTP URL</p>
                    </div>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
            </a>
        </div>
    </div>
</div>

<?php render_seller_footer(); ?>
