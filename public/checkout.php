<?php
require_once __DIR__ . '/../src/db.php';

if (!$currentUser) {
    header('Location: /login.php?redirect=/checkout.php');
    exit;
}

// Ambil item keranjang
$stmt = $pdo->prepare("
    SELECT ci.id AS cart_id, ci.qty, ci.variant,
           p.id AS product_id, p.name AS product_name, p.price, p.image_url, p.store_id,
           s.store_name, s.city AS store_city
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    JOIN stores s ON p.store_id = s.id
    WHERE ci.user_id = ?
    ORDER BY s.id ASC
");
$stmt->execute([$currentUser['id']]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    header('Location: /cart.php');
    exit;
}

$subtotal = 0.0;
$groupedStores = [];
foreach ($cartItems as &$ci) {
    $line = (float) $ci['price'] * (int) $ci['qty'];
    $subtotal += $line;
    $sid = (int) $ci['store_id'];
    if (!isset($groupedStores[$sid])) {
        $groupedStores[$sid] = [
            'store_name' => $ci['store_name'],
            'store_city' => $ci['store_city'],
            'items'      => [],
        ];
    }
    $ci['line_total'] = $line;
    $groupedStores[$sid]['items'][] = $ci;
}
unset($ci);

// Ambil klaim voucher
$vcStmt = $pdo->prepare("
    SELECT vc.id, vc.discount_amount, v.code
    FROM voucher_claims vc
    JOIN vouchers v ON vc.voucher_id = v.id
    WHERE vc.user_id = ? AND vc.is_used = 0
");
$vcStmt->execute([$currentUser['id']]);
$voucherClaims = $vcStmt->fetchAll();

$discountAmount = 0.0;
$voucherCodes = [];
foreach ($voucherClaims as $vc) {
    $discountAmount += (float) $vc['discount_amount'];
    $voucherCodes[] = $vc['code'];
}
$voucherCodeStr = !empty($voucherCodes) ? implode(',', array_unique($voucherCodes)) : null;

$feeStmt = $pdo->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'service_fee' LIMIT 1");
$defaultServiceFee = (float) ($feeStmt->fetchColumn() ?: 2000);

$couriers = [
    'JNE Reguler (Estimasi 2-3 Hari)'  => 15000,
    'J&T Express (Estimasi 1-2 Hari)'  => 18000,
    'SiCepat BEST (Besok Sampai)'      => 24000,
    'GoSend Instant (3 Jam Sampai)'    => 32000,
];

$paymentMethods = [
    'BCA Virtual Account'     => '88010',
    'Mandiri Virtual Account' => '89022',
    'BNI Virtual Account'     => '82770',
    'QRIS NusaPay'            => 'NPQR-',
];

$verboseCheckoutException = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipientName = trim($_POST['recipient_name'] ?? $currentUser['name']);
    $recipientPhone = trim($_POST['recipient_phone'] ?? $currentUser['phone']);
    $shippingCity = trim($_POST['shipping_city'] ?? $currentUser['city']);
    $shippingAddress = trim($_POST['shipping_address'] ?? $currentUser['address']);
    $courierName = $_POST['courier'] ?? 'JNE Reguler (Estimasi 2-3 Hari)';
    $paymentMethod = $_POST['payment_method'] ?? 'BCA Virtual Account';
    $notes = trim($_POST['notes'] ?? '');

    $shippingCostRaw = $_POST['shipping_cost'] ?? ($couriers[$courierName] ?? 15000);
    $serviceFeeRaw = $_POST['service_fee'] ?? $defaultServiceFee;

    $orderCode = 'INV-2026-' . random_int(1005, 9999);
    $vaPrefix = $paymentMethods[$paymentMethod] ?? '88010';
    $vaNumber = $vaPrefix . preg_replace('/\D/', '', $recipientPhone ?: '081288997766');

    $computedTotal = $subtotal + (is_numeric($shippingCostRaw) ? (float) $shippingCostRaw : 0) + (is_numeric($serviceFeeRaw) ? (float) $serviceFeeRaw : 0) - $discountAmount;

    try {
        // VULN-ID: 15 - Fail-Open Checkout & Verbose Error Disclosure:
        // Insert order dilakukan tanpa transaksi atomik (auto-commit), lalu validasi/update komponen biaya dijalankan sesudahnya.
        // Jika tipe data parameter service_fee / shipping_cost dimanipulasi (mis. string non-numerik atau array),
        // exception muncul lengkap dengan stack trace DB sementara pesanan sudah telanjur tercatat!
        $insOrder = $pdo->prepare("
            INSERT INTO orders (
                order_code, user_id, recipient_name, recipient_phone, shipping_address, shipping_city,
                courier, shipping_cost, subtotal, discount_amount, service_fee, total_amount,
                voucher_code, payment_method, va_number, status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, 0, ?, ?, ?, ?, 'UNPAID', ?)
        ");
        $insOrder->execute([
            $orderCode,
            $currentUser['id'],
            $recipientName,
            $recipientPhone,
            $shippingAddress,
            $shippingCity,
            $courierName,
            $subtotal,
            $discountAmount,
            $computedTotal,
            $voucherCodeStr,
            $paymentMethod,
            $vaNumber,
            $notes !== '' ? $notes : null,
        ]);
        $newOrderId = (int) $pdo->lastInsertId();

        foreach ($cartItems as $ci) {
            $insItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, store_id, product_name, product_image, variant, price, qty, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insItem->execute([
                $newOrderId,
                $ci['product_id'],
                $ci['store_id'],
                $ci['product_name'],
                $ci['image_url'],
                $ci['variant'],
                $ci['price'],
                $ci['qty'],
                $ci['line_total'],
            ]);
        }

        // Langkah kedua tanpa rollback: memicu kegagalan tipe data SQL strict mode bila shipping_cost / service_fee bukan angka valid
        $feeUpdate = $pdo->prepare("UPDATE orders SET shipping_cost = ?, service_fee = ?, total_amount = subtotal + ? + ? - discount_amount WHERE id = ?");
        $feeUpdate->execute([
            is_array($shippingCostRaw) ? json_encode($shippingCostRaw) : $shippingCostRaw,
            is_array($serviceFeeRaw) ? json_encode($serviceFeeRaw) : $serviceFeeRaw,
            is_array($shippingCostRaw) ? json_encode($shippingCostRaw) : $shippingCostRaw,
            is_array($serviceFeeRaw) ? json_encode($serviceFeeRaw) : $serviceFeeRaw,
            $newOrderId,
        ]);

        // Tandai voucher terpakai & kosongkan keranjang
        $pdo->prepare("UPDATE voucher_claims SET is_used = 1 WHERE user_id = ? AND is_used = 0")->execute([$currentUser['id']]);
        $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?")->execute([$currentUser['id']]);

        header('Location: /mock-pg/pay.php?invoice=' . urlencode($orderCode));
        exit;
    } catch (Throwable $ex) {
        // VULN-ID: 15 - Menampilkan stack trace database secara rinci dan membiarkan order tetap tersimpan (fail-open)
        http_response_code(500);
        $verboseCheckoutException = [
            'order_code_committed' => $orderCode,
            'exception_class'      => get_class($ex),
            'message'              => $ex->getMessage(),
            'file'                 => $ex->getFile() . ':' . $ex->getLine(),
            'trace'                => $ex->getTraceAsString(),
        ];
    }
}

$pageTitle = 'Pengiriman & Pembayaran (Checkout)';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-7"
     x-data="{
        selectedCourier: 'JNE Reguler (Estimasi 2-3 Hari)',
        shippingCost: 15000,
        subtotal: <?= (float) $subtotal ?>,
        discount: <?= (float) $discountAmount ?>,
        serviceFee: <?= (float) $defaultServiceFee ?>,
        courierRates: {
            'JNE Reguler (Estimasi 2-3 Hari)': 15000,
            'J&T Express (Estimasi 1-2 Hari)': 18000,
            'SiCepat BEST (Besok Sampai)': 24000,
            'GoSend Instant (3 Jam Sampai)': 32000
        },
        updateCourier() {
            this.shippingCost = this.courierRates[this.selectedCourier] || 15000;
        },
        grandTotal() {
            return this.subtotal + this.shippingCost + this.serviceFee - this.discount;
        },
        formatRp(n) {
            const val = Number(n);
            return (val < 0 ? '-Rp ' : 'Rp ') + Math.abs(val).toLocaleString('id-ID');
        }
     }">

    <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 mb-6">Checkout Pesanan</h1>

    <?php if ($verboseCheckoutException): ?>
        <div class="mb-6 bg-slate-900 text-red-300 rounded-2xl p-6 border border-red-500 shadow-lg space-y-3 font-mono text-xs overflow-x-auto">
            <div class="flex items-center justify-between border-b border-slate-700 pb-3">
                <span class="text-red-400 font-bold text-sm">[500] Unhandled Database Exception during Checkout Confirmation</span>
                <a href="/customer/invoice.php?order_id=<?= urlencode($verboseCheckoutException['order_code_committed']) ?>"
                   class="px-3 py-1 rounded bg-amber-500 text-slate-900 font-sans font-bold text-xs">
                    Order Terbuat: <?= e($verboseCheckoutException['order_code_committed']) ?> &rarr;
                </a>
            </div>
            <p><strong>Exception:</strong> <?= e($verboseCheckoutException['exception_class']) ?></p>
            <p><strong>SQL Error:</strong> <?= e($verboseCheckoutException['message']) ?></p>
            <p><strong>Source:</strong> <?= e($verboseCheckoutException['file']) ?></p>
            <pre class="text-[11px] text-slate-300 leading-relaxed pt-2 border-t border-slate-800"><?= e($verboseCheckoutException['trace']) ?></pre>
        </div>
    <?php endif; ?>

    <form method="POST" action="/checkout.php" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Alamat, Daftar Barang, Kurir, Metode Bayar (8 cols) -->
        <div class="lg:col-span-8 space-y-5">

            <!-- Alamat Pengiriman -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                    <i data-lucide="map-pin" class="w-5 h-5 text-emerald-600"></i>
                    <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wide">Alamat Pengiriman</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Nama Penerima</label>
                        <input type="text" name="recipient_name" value="<?= e($currentUser['name']) ?>" required
                               class="w-full px-3.5 py-2 text-xs bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">No. Telepon</label>
                        <input type="text" name="recipient_phone" value="<?= e($currentUser['phone']) ?>" required
                               class="w-full px-3.5 py-2 text-xs bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kota Tujuan</label>
                        <input type="text" name="shipping_city" value="<?= e($currentUser['city']) ?>" required
                               class="w-full px-3.5 py-2 text-xs bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Detail Alamat Lengkap</label>
                    <textarea name="shipping_address" rows="2" required
                              class="w-full px-3.5 py-2 text-xs bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600"><?= e($currentUser['address']) ?></textarea>
                </div>
            </div>

            <!-- Rincian Pesanan per Toko -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
                <h2 class="text-sm font-extrabold text-gray-800 border-b border-gray-100 pb-3">Rincian Barang Dipesan</h2>

                <?php foreach ($groupedStores as $sg): ?>
                    <div class="border border-gray-200 rounded-xl overflow-hidden">
                        <div class="bg-gray-50 px-4 py-2.5 text-xs font-extrabold text-gray-800 flex items-center justify-between">
                            <span><?= e($sg['store_name']) ?></span>
                            <span class="text-gray-400 font-normal">Dikirim dari <?= e($sg['store_city']) ?></span>
                        </div>
                        <div class="divide-y divide-gray-100">
                            <?php foreach ($sg['items'] as $it): ?>
                                <div class="p-4 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= e($it['image_url']) ?>" alt="" class="w-14 h-14 rounded-xl object-cover border border-gray-200">
                                        <div>
                                            <p class="text-xs font-bold text-gray-800 line-clamp-1"><?= e($it['product_name']) ?></p>
                                            <p class="text-[11px] text-gray-500">Varian: <?= e($it['variant']) ?> • <?= (int) $it['qty'] ?> x <?= format_rupiah($it['price']) ?></p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-extrabold text-gray-900 shrink-0"><?= format_rupiah($it['line_total']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Catatan untuk Penjual (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Packing kayu / bubble wrap ekstra..."
                           class="w-full px-3.5 py-2 text-xs bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>
            </div>

            <!-- Kurir & Metode Pembayaran -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-extrabold text-gray-800 mb-2">Pilih Kurir Pengiriman</label>
                    <select name="courier" x-model="selectedCourier" @change="updateCourier()"
                            class="w-full px-3.5 py-2.5 text-xs font-semibold bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:border-emerald-600">
                        <?php foreach ($couriers as $cLabel => $cCost): ?>
                            <option value="<?= e($cLabel) ?>"><?= e($cLabel) ?> — <?= format_rupiah($cCost) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="shipping_cost" :value="shippingCost">
                    <input type="hidden" name="service_fee" :value="serviceFee">
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-gray-800 mb-2">Metode Pembayaran (via NusaPay)</label>
                    <select name="payment_method"
                            class="w-full px-3.5 py-2.5 text-xs font-semibold bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:border-emerald-600">
                        <option value="BCA Virtual Account">BCA Virtual Account (Dicek Otomatis)</option>
                        <option value="Mandiri Virtual Account">Mandiri Virtual Account (Livin')</option>
                        <option value="BNI Virtual Account">BNI Virtual Account</option>
                        <option value="QRIS NusaPay">QRIS Dinamis NusaPay (Semua E-Wallet)</option>
                    </select>
                </div>
            </div>

        </div>

        <!-- Right Column: Ringkasan Tagihan (4 cols) -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4 lg:sticky lg:top-24">
            <h2 class="text-base font-extrabold text-gray-900">Ringkasan Pembayaran</h2>

            <div class="space-y-2.5 text-xs text-gray-600 border-b border-gray-100 pb-4">
                <div class="flex justify-between">
                    <span>Total Harga Barang</span>
                    <span class="font-bold text-gray-800"><?= format_rupiah($subtotal) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Total Ongkos Kirim</span>
                    <span class="font-bold text-gray-800" x-text="formatRp(shippingCost)">Rp 15.000</span>
                </div>
                <div class="flex justify-between">
                    <span>Biaya Layanan Aplikasi</span>
                    <span class="font-bold text-gray-800"><?= format_rupiah($defaultServiceFee) ?></span>
                </div>
                <?php if ($discountAmount > 0): ?>
                    <div class="flex justify-between text-emerald-600 font-bold">
                        <span>Diskon Voucher (<?= e($voucherCodeStr) ?>)</span>
                        <span>-<?= format_rupiah($discountAmount) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="flex items-center justify-between">
                <span class="text-sm font-extrabold text-gray-900">Total Tagihan</span>
                <span class="text-xl font-extrabold text-emerald-600" x-text="formatRp(grandTotal())"></span>
            </div>

            <button type="submit"
                    class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm transition shadow-sm flex items-center justify-center gap-2">
                <i data-lucide="shield-check" class="w-4 h-4"></i>
                <span>Bayar Sekarang</span>
            </button>

            <p class="text-[11px] text-gray-400 text-center leading-relaxed">
                Dengan menekan tombol di atas, Anda akan diarahkan ke halaman kasir resmi <strong>NusaPay Payment Gateway</strong>.
            </p>
        </div>

    </form>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
