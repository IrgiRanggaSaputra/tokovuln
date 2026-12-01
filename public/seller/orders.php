<?php
$sellerNav = 'orders';
$sellerTitle = 'Manajemen Pesanan Masuk';
require_once __DIR__ . '/../../src/views/seller_layout.php';

$storeId = (int) $activeStore['id'];
$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $act = $_POST['action'] ?? '';

    if ($act === 'process_order') {
        $pdo->prepare("UPDATE orders SET status = 'PROCESSING' WHERE id = ?")->execute([$orderId]);
        $feedback = 'Pesanan berhasil diterima dan sedang dikemas.';
    } elseif ($act === 'ship_order') {
        $resi = strtoupper(trim($_POST['tracking_number'] ?? ''));
        if ($resi === '') {
            $resi = 'JNE' . random_int(100000000, 999999999) . 'ID';
        }
        $pdo->prepare("UPDATE orders SET status = 'SHIPPED', tracking_number = ? WHERE id = ?")->execute([$resi, $orderId]);
        $feedback = "Nomor resi {$resi} berhasil disimpan. Status pesanan menjadi DIKIRIM.";
    } elseif ($act === 'complete_order') {
        $pdo->prepare("UPDATE orders SET status = 'COMPLETED' WHERE id = ?")->execute([$orderId]);
        $feedback = 'Pesanan ditandai telah selesai.';
    }
}

$stmt = $pdo->prepare("
    SELECT o.*,
           GROUP_CONCAT(CONCAT(oi.qty, 'x ', oi.product_name, ' (', oi.variant, ')') SEPARATOR ' | ') AS item_summary,
           SUM(oi.subtotal) AS store_portion
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    WHERE oi.store_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute([$storeId]);
$orders = $stmt->fetchAll();
?>

<?php if ($feedback): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-bold">
        <?= e($feedback) ?>
    </div>
<?php endif; ?>

<div class="space-y-4">
    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-xs text-gray-400">
            Belum ada pesanan masuk untuk toko Anda.
        </div>
    <?php else: ?>
        <?php foreach ($orders as $ord): ?>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="font-mono font-extrabold text-emerald-700"><?= e($ord['order_code']) ?></span>
                        <span class="text-gray-400">•</span>
                        <span class="text-gray-600"><?= date('d M Y, H:i', strtotime($ord['created_at'])) ?> WIB</span>
                    </div>
                    <span class="px-3 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <?= e($ord['status']) ?>
                    </span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs items-center">
                    <div class="lg:col-span-5 space-y-1">
                        <p class="font-extrabold text-gray-900"><?= e($ord['item_summary']) ?></p>
                        <p class="text-gray-500">Nilai Produk Toko: <strong class="text-emerald-700"><?= format_rupiah($ord['store_portion']) ?></strong></p>
                    </div>

                    <div class="lg:col-span-4 space-y-1 text-gray-600">
                        <p><strong>Penerima:</strong> <?= e($ord['recipient_name']) ?> (<?= e($ord['recipient_phone']) ?>)</p>
                        <p class="line-clamp-2"><?= e($ord['shipping_address']) ?>, <?= e($ord['shipping_city']) ?></p>
                        <p><strong>Kurir:</strong> <?= e($ord['courier']) ?></p>
                    </div>

                    <div class="lg:col-span-3 flex flex-col items-end gap-2">
                        <?php if ($ord['status'] === 'PAID'): ?>
                            <form method="POST" action="/seller/orders.php" class="w-full">
                                <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
                                <input type="hidden" name="action" value="process_order">
                                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                                    Terima &amp; Proses Pesanan
                                </button>
                            </form>
                        <?php elseif ($ord['status'] === 'PROCESSING' || $ord['status'] === 'SHIPPED'): ?>
                            <form method="POST" action="/seller/orders.php" class="w-full space-y-2">
                                <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
                                <input type="hidden" name="action" value="ship_order">
                                <input type="text" name="tracking_number" value="<?= e($ord['tracking_number'] ?? '') ?>"
                                       placeholder="Input No. Resi Kurir..."
                                       class="w-full px-3 py-1.5 bg-gray-50 border border-gray-300 rounded-xl font-mono text-xs">
                                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                                    <?= $ord['status'] === 'SHIPPED' ? 'Perbarui Resi' : 'Kirim & Simpan Resi' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="/customer/invoice.php?order_id=<?= urlencode($ord['order_code']) ?>" target="_blank"
                               class="text-emerald-600 font-bold hover:underline">Lihat Invoice &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php render_seller_footer(); ?>
