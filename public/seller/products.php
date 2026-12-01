<?php
$sellerNav = 'products';
$sellerTitle = 'Manajemen Produk Toko';
require_once __DIR__ . '/../../src/views/seller_layout.php';

$storeId = (int) $activeStore['id'];
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $pid = (int) ($_POST['product_id'] ?? 0);

    if ($act === 'quick_update') {
        $price = max(100, (float) ($_POST['price'] ?? 0));
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $pdo->prepare("UPDATE products SET price = ?, stock = ? WHERE id = ? AND store_id = ?")
            ->execute([$price, $stock, $pid, $storeId]);
        $msg = 'Harga dan stok produk berhasil diperbarui.';
    }
}

$pStmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.store_id = ?
    ORDER BY p.id DESC
");
$pStmt->execute([$storeId]);
$myProducts = $pStmt->fetchAll();
?>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-base font-extrabold text-gray-900">Etalase Katalog (<?= count($myProducts) ?> Produk)</h2>
        <p class="text-xs text-gray-500">Atur ketersediaan stok dan harga jual secara langsung.</p>
    </div>
    <div class="flex items-center gap-2.5">
        <a href="/seller/product-import.php"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-emerald-600 text-emerald-700 text-xs font-bold hover:bg-emerald-50 transition">
            <i data-lucide="cloud-download" class="w-4 h-4"></i>
            <span>Import Katalog dari URL</span>
        </a>
        <a href="/seller/product-add.php"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Produk Baru</span>
        </a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-semibold">
        <?= e($msg) ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                <tr>
                    <th class="px-5 py-3.5 text-left font-extrabold">Info Produk</th>
                    <th class="px-5 py-3.5 text-left font-extrabold">Kategori</th>
                    <th class="px-5 py-3.5 text-left font-extrabold">Harga (Rp)</th>
                    <th class="px-5 py-3.5 text-left font-extrabold">Stok</th>
                    <th class="px-5 py-3.5 text-center font-extrabold">Terjual</th>
                    <th class="px-5 py-3.5 text-right font-extrabold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($myProducts as $mp): ?>
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <img src="<?= e($mp['image_url']) ?>" alt="" class="w-12 h-12 rounded-xl object-cover border border-gray-200 shrink-0">
                                <div class="max-w-xs">
                                    <a href="/product.php?id=<?= (int) $mp['id'] ?>" target="_blank"
                                       class="font-bold text-gray-900 hover:text-emerald-600 line-clamp-2"><?= e($mp['name']) ?></a>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-gray-600 font-medium"><?= e($mp['category_name']) ?></td>
                        <td class="px-5 py-3.5" colspan="2">
                            <form method="POST" action="/seller/products.php" class="flex items-center gap-2">
                                <input type="hidden" name="action" value="quick_update">
                                <input type="hidden" name="product_id" value="<?= (int) $mp['id'] ?>">
                                <input type="number" name="price" value="<?= (int) $mp['price'] ?>"
                                       class="w-32 px-2.5 py-1.5 bg-gray-50 border border-gray-300 rounded-lg font-bold text-gray-800">
                                <input type="number" name="stock" value="<?= (int) $mp['stock'] ?>"
                                       class="w-20 px-2.5 py-1.5 bg-gray-50 border border-gray-300 rounded-lg font-bold text-gray-800">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">
                                    Simpan
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3.5 text-center font-bold text-gray-700"><?= (int) $mp['sold_count'] ?></td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="/product.php?id=<?= (int) $mp['id'] ?>" target="_blank"
                               class="text-emerald-600 font-bold hover:underline">Lihat &rarr;</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_seller_footer(); ?>
