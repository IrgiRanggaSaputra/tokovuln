<?php
require_once __DIR__ . '/../src/db.php';

if (!$currentUser) {
    header('Location: /login.php?redirect=/cart.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT ci.id AS cart_id, ci.qty, ci.variant,
           p.id AS product_id, p.name AS product_name, p.price, p.original_price, p.image_url, p.stock,
           s.id AS store_id, s.store_name, s.city AS store_city, s.badge AS store_badge
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    JOIN stores s ON p.store_id = s.id
    WHERE ci.user_id = ?
    ORDER BY s.id ASC, ci.id ASC
");
$stmt->execute([$currentUser['id']]);
$rawItems = $stmt->fetchAll();

$groupedStores = [];
$subtotal = 0.0;
$totalQtyCount = 0;

foreach ($rawItems as $row) {
    $sid = (int) $row['store_id'];
    if (!isset($groupedStores[$sid])) {
        $groupedStores[$sid] = [
            'store_id'    => $sid,
            'store_name'  => $row['store_name'],
            'store_city'  => $row['store_city'],
            'store_badge' => $row['store_badge'],
            'items'       => [],
        ];
    }
    $lineTotal = (float) $row['price'] * (int) $row['qty'];
    $row['line_total'] = $lineTotal;
    $groupedStores[$sid]['items'][] = $row;
    $subtotal += $lineTotal;
    $totalQtyCount += (int) $row['qty'];
}

// Ambil klaim voucher aktif user
$vcStmt = $pdo->prepare("
    SELECT vc.id, vc.discount_amount, v.code, v.title
    FROM voucher_claims vc
    JOIN vouchers v ON vc.voucher_id = v.id
    WHERE vc.user_id = ? AND vc.is_used = 0
    ORDER BY vc.id ASC
");
$vcStmt->execute([$currentUser['id']]);
$activeVouchers = $vcStmt->fetchAll();

$totalDiscount = 0.0;
foreach ($activeVouchers as $av) {
    $totalDiscount += (float) $av['discount_amount'];
}

$availableVouchers = $pdo->query("SELECT * FROM vouchers WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
$grandPreview = $subtotal - $totalDiscount;

$pageTitle = 'Keranjang Belanja';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-7"
     x-data="{
        voucherCode: '',
        voucherMsg: '',
        voucherOk: true,
        busy: false,
        async updateQty(cartId, newQty) {
            this.busy = true;
            await fetch('/api/cart/update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart_id: cartId, qty: newQty })
            });
            window.location.reload();
        },
        async removeItem(cartId) {
            this.busy = true;
            await fetch('/api/cart/update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'remove', cart_id: cartId })
            });
            window.location.reload();
        },
        async applyVoucher() {
            if (!this.voucherCode.trim()) return;
            this.busy = true;
            this.voucherMsg = '';
            const res = await fetch('/api/cart/apply-voucher.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code: this.voucherCode })
            });
            const data = await res.json();
            this.voucherOk = !!data.success;
            this.voucherMsg = data.message || '';
            this.busy = false;
            if (data.success) {
                setTimeout(() => window.location.reload(), 600);
            }
        },
        async resetVouchers() {
            await fetch('/api/cart/apply-voucher.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reset' })
            });
            window.location.reload();
        }
     }">

    <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 mb-6">Keranjang Belanja</h1>

    <?php if (empty($groupedStores)): ?>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-14 text-center">
            <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-4">
                <i data-lucide="shopping-cart" class="w-8 h-8"></i>
            </div>
            <h2 class="text-lg font-extrabold text-gray-800">Wah, keranjang belanjamu masih kosong!</h2>
            <p class="text-xs text-gray-500 mt-1">Yuk, isi dengan produk impianmu dari Official Store pilihan.</p>
            <a href="/index.php" class="inline-block mt-5 px-6 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 transition">
                Mulai Belanja Sekarang
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left: Store-Grouped Cart Items (8 cols) -->
            <div class="lg:col-span-8 space-y-4">
                <?php foreach ($groupedStores as $storeGroup): ?>
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <?php if ($storeGroup['store_badge'] === 'Official Store'): ?>
                                    <span class="px-2 py-0.5 rounded bg-purple-600 text-white text-[10px] font-bold">Official</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold">PM</span>
                                <?php endif; ?>
                                <span class="text-sm font-extrabold text-gray-800"><?= e($storeGroup['store_name']) ?></span>
                                <span class="text-xs text-gray-400">• <?= e($storeGroup['store_city']) ?></span>
                            </div>
                        </div>

                        <div class="divide-y divide-gray-100">
                            <?php foreach ($storeGroup['items'] as $item): ?>
                                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-start gap-3.5">
                                        <a href="/product.php?id=<?= (int) $item['product_id'] ?>" class="shrink-0">
                                            <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['product_name']) ?>"
                                                 class="w-20 h-20 rounded-xl object-cover border border-gray-200">
                                        </a>
                                        <div class="space-y-1">
                                            <a href="/product.php?id=<?= (int) $item['product_id'] ?>"
                                               class="text-sm font-bold text-gray-800 hover:text-emerald-600 line-clamp-2">
                                                <?= e($item['product_name']) ?>
                                            </a>
                                            <p class="text-xs text-gray-500">Varian: <span class="font-semibold text-gray-700"><?= e($item['variant']) ?></span></p>
                                            <div class="flex items-baseline gap-2 pt-1">
                                                <span class="text-sm font-extrabold text-gray-900"><?= format_rupiah($item['price']) ?></span>
                                                <?php if (!empty($item['original_price']) && $item['original_price'] > $item['price']): ?>
                                                    <span class="text-xs text-gray-400 line-through"><?= format_rupiah($item['original_price']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                                        <div class="text-right mr-2">
                                            <p class="text-[11px] text-gray-400">Subtotal Item</p>
                                            <p class="text-sm font-extrabold <?= $item['line_total'] < 0 ? 'text-rose-600' : 'text-emerald-700' ?>">
                                                <?= format_rupiah($item['line_total']) ?>
                                            </p>
                                        </div>

                                        <button type="button" @click="removeItem(<?= (int) $item['cart_id'] ?>)"
                                                class="p-2 text-gray-400 hover:text-rose-600 transition" title="Hapus Barang">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>

                                        <div class="inline-flex items-center border border-gray-300 rounded-xl overflow-hidden">
                                            <button type="button" :disabled="busy"
                                                    @click="updateQty(<?= (int) $item['cart_id'] ?>, <?= (int) $item['qty'] - 1 ?>)"
                                                    class="px-3 py-1.5 text-gray-600 hover:bg-gray-100 font-bold">-</button>
                                            <span class="px-3.5 py-1.5 text-xs font-extrabold text-gray-800"><?= (int) $item['qty'] ?></span>
                                            <button type="button" :disabled="busy"
                                                    @click="updateQty(<?= (int) $item['cart_id'] ?>, <?= (int) $item['qty'] + 1 ?>)"
                                                    class="px-3 py-1.5 text-emerald-600 hover:bg-gray-100 font-bold">+</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Right: Promo Voucher & Order Summary (4 cols) -->
            <div class="lg:col-span-4 space-y-4 lg:sticky lg:top-24">

                <!-- Voucher Card -->
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="ticket-percent" class="w-5 h-5 text-emerald-600"></i>
                        <h2 class="text-sm font-extrabold text-gray-800">Makin Hemat Pakai Promo</h2>
                    </div>

                    <div class="flex gap-2">
                        <input type="text" x-model="voucherCode" placeholder="Masukkan kode voucher..."
                               class="flex-1 px-3.5 py-2 text-xs font-bold uppercase bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                        <button type="button" @click="applyVoucher()" :disabled="busy"
                                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                            Pakai
                        </button>
                    </div>

                    <template x-if="voucherMsg">
                        <p :class="voucherOk ? 'text-emerald-600' : 'text-rose-600'" class="text-xs font-semibold" x-text="voucherMsg"></p>
                    </template>

                    <?php if (!empty($activeVouchers)): ?>
                        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-emerald-800">Voucher Terpasang (<?= count($activeVouchers) ?>)</span>
                                <button type="button" @click="resetVouchers()" class="text-[11px] text-rose-600 font-bold hover:underline">Reset</button>
                            </div>
                            <?php foreach ($activeVouchers as $av): ?>
                                <div class="flex items-center justify-between text-xs text-emerald-700">
                                    <span class="font-mono font-bold"><?= e($av['code']) ?></span>
                                    <span>-<?= format_rupiah($av['discount_amount']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Daftar Voucher Tersedia -->
                    <div class="pt-2 border-t border-gray-100 space-y-2">
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Kode Promo Aktif</p>
                        <?php foreach ($availableVouchers as $v): ?>
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-gray-50 border border-gray-200 text-xs">
                                <div>
                                    <p class="font-mono font-extrabold text-emerald-700"><?= e($v['code']) ?></p>
                                    <p class="text-[11px] text-gray-500 line-clamp-1"><?= e($v['title']) ?></p>
                                    <p class="text-[10px] text-gray-400">Sisa kuota: <?= (int) $v['quota'] ?></p>
                                </div>
                                <button type="button" @click="voucherCode = '<?= e($v['code']) ?>'; applyVoucher()"
                                        class="px-2.5 py-1 rounded-lg border border-emerald-600 text-emerald-600 text-[11px] font-bold hover:bg-emerald-50">
                                    Klaim
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Ringkasan Belanja -->
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-gray-800">Ringkasan Belanja</h2>
                    <div class="space-y-2 text-xs text-gray-600 border-b border-gray-100 pb-3">
                        <div class="flex justify-between">
                            <span>Total Harga (<?= count($rawItems) ?> produk)</span>
                            <span class="font-bold text-gray-800"><?= format_rupiah($subtotal) ?></span>
                        </div>
                        <?php if ($totalDiscount > 0): ?>
                            <div class="flex justify-between text-emerald-600 font-semibold">
                                <span>Total Diskon Promo</span>
                                <span>-<?= format_rupiah($totalDiscount) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-sm font-extrabold text-gray-800">Total Tagihan Sementara</span>
                        <span class="text-lg font-extrabold text-emerald-600"><?= format_rupiah($grandPreview) ?></span>
                    </div>

                    <a href="/checkout.php"
                       class="block w-full text-center py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm">
                        Beli (<?= count($rawItems) ?>) &rarr;
                    </a>
                </div>

            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
