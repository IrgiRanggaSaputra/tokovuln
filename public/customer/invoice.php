<?php
require_once __DIR__ . '/../../src/db.php';

$orderCode = trim($_GET['order_id'] ?? '');

if ($orderCode === '') {
    header('Location: /profile.php?tab=orders');
    exit;
}

// VULN-ID: 1 - IDOR pada Invoice & Detail Pesanan (tidak memvalidasi apakah $order['user_id'] sama dengan $_SESSION['user_id'])
$stmt = $pdo->prepare("
    SELECT o.*, u.email AS buyer_email, u.name AS buyer_account_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.order_code = ? OR o.id = ?
    LIMIT 1
");
$stmt->execute([$orderCode, ctype_digit($orderCode) ? (int) $orderCode : 0]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Invoice Tidak Ditemukan';
    require_once __DIR__ . '/../../src/views/header.php';
    echo '<div class="max-w-xl mx-auto px-4 py-16 text-center"><h1 class="text-xl font-extrabold text-gray-800">Invoice tidak ditemukan</h1><p class="text-xs text-gray-500 mt-1">Pastikan nomor invoice benar (contoh: INV-2026-1001).</p></div>';
    require_once __DIR__ . '/../../src/views/footer.php';
    exit;
}

$itemStmt = $pdo->prepare("
    SELECT oi.*, s.store_name, s.city AS store_city
    FROM order_items oi
    JOIN stores s ON oi.store_id = s.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$order['id']]);
$items = $itemStmt->fetchAll();

$isPaid = in_array($order['status'], ['PAID', 'PROCESSING', 'SHIPPED', 'COMPLETED'], true);

$pageTitle = 'Invoice ' . $order['order_code'];
require_once __DIR__ . '/../../src/views/header.php';
?>

<style>
    @media print {
        header, footer, .no-print { display: none !important; }
        body { background: #ffffff !important; }
    }
</style>

<div class="max-w-4xl mx-auto px-4 py-8 space-y-5">

    <!-- Top Action Bar -->
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <a href="/profile.php?tab=orders" class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 hover:text-emerald-600">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Daftar Transaksi</span>
        </a>
        <div class="flex items-center gap-2.5">
            <?php if ($order['status'] === 'UNPAID'): ?>
                <a href="/mock-pg/pay.php?invoice=<?= urlencode($order['order_code']) ?>"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
                    Bayar via NusaPay Sekarang
                </a>
            <?php endif; ?>
            <button onclick="window.print()" type="button"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-gray-300 text-gray-700 hover:border-emerald-600 text-xs font-bold transition">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak Invoice</span>
            </button>
        </div>
    </div>

    <?php if (isset($_GET['paid']) && $_GET['paid'] == '1'): ?>
        <div class="no-print bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-3.5 rounded-2xl text-xs font-semibold flex items-center gap-2.5">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <span>Pembayaran berhasil dikonfirmasi oleh NusaPay! Pesanan Anda telah diteruskan ke penjual.</span>
        </div>
    <?php endif; ?>

    <!-- Official Invoice Card -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-7 md:p-10 relative overflow-hidden">

        <!-- Watermark Stamp -->
        <div class="hidden sm:block absolute top-8 right-10 pointer-events-none select-none opacity-15 rotate-[-12deg]">
            <span class="px-5 py-1.5 border-4 rounded-xl text-3xl font-black tracking-widest <?= $isPaid ? 'border-emerald-600 text-emerald-600' : 'border-amber-500 text-amber-600' ?>">
                <?= $isPaid ? 'LUNAS' : 'BELUM DIBAYAR' ?>
            </span>
        </div>

        <!-- Invoice Header -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-gray-200 pb-6">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-600 flex items-center justify-center text-white">
                        <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                    </div>
                    <span class="text-xl font-extrabold text-emerald-600">TokoNusantara</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Bukti Pembelian &amp; Faktur Elektronik Resmi</p>
            </div>

            <div class="sm:text-right space-y-1">
                <p class="text-xs font-extrabold uppercase tracking-wider text-gray-400">INVOICE</p>
                <p class="text-base font-mono font-extrabold text-emerald-700"><?= e($order['order_code']) ?></p>
                <p class="text-xs text-gray-500">Tanggal Pesanan: <?= date('d M Y, H:i', strtotime($order['created_at'])) ?> WIB</p>
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $isPaid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                    Status: <?= e($order['status']) ?>
                </span>
            </div>
        </div>

        <!-- Informasi Penerima & Pembayaran -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 py-6 border-b border-gray-200 text-xs">
            <div class="space-y-1.5">
                <p class="font-extrabold text-gray-400 uppercase tracking-wider text-[11px]">Diterbitkan Untuk / Tujuan Pengiriman</p>
                <p class="text-sm font-extrabold text-gray-900"><?= e($order['recipient_name']) ?></p>
                <p class="text-gray-600">Akun: <?= e($order['buyer_email']) ?></p>
                <p class="text-gray-700 font-semibold">Telp: <?= e($order['recipient_phone']) ?></p>
                <p class="text-gray-600 leading-relaxed"><?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?></p>
                <?php if (!empty($order['notes'])): ?>
                    <p class="text-gray-500 italic pt-1">Catatan Pembeli: "<?= e($order['notes']) ?>"</p>
                <?php endif; ?>
            </div>

            <div class="space-y-1.5 md:text-right">
                <p class="font-extrabold text-gray-400 uppercase tracking-wider text-[11px]">Rincian Pembayaran &amp; Logistik</p>
                <p class="text-gray-700">Metode Bayar: <strong class="text-gray-900"><?= e($order['payment_method']) ?></strong></p>
                <p class="text-gray-700">Nomor Referensi / VA: <span class="font-mono font-bold text-gray-900"><?= e($order['va_number']) ?></span></p>
                <?php if (!empty($order['paid_at'])): ?>
                    <p class="text-emerald-700 font-semibold">Waktu Lunas: <?= date('d M Y, H:i:s', strtotime($order['paid_at'])) ?> WIB</p>
                <?php endif; ?>
                <p class="text-gray-700 pt-1">Kurir Pengiriman: <strong class="text-gray-900"><?= e($order['courier']) ?></strong></p>
                <?php if (!empty($order['tracking_number'])): ?>
                    <p class="text-gray-700">Nomor Resi: <span class="font-mono font-bold text-indigo-700"><?= e($order['tracking_number']) ?></span></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabel Produk -->
        <div class="py-6 overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b-2 border-gray-200 text-left text-gray-500 uppercase text-[11px]">
                        <th class="pb-3 font-extrabold">Info Produk &amp; Penjual</th>
                        <th class="pb-3 font-extrabold text-center">Jumlah</th>
                        <th class="pb-3 font-extrabold text-right">Harga Satuan</th>
                        <th class="pb-3 font-extrabold text-right">Total Harga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="py-3.5 pr-4">
                                <p class="font-extrabold text-emerald-700 text-[11px]"><?= e($it['store_name']) ?> (<?= e($it['store_city']) ?>)</p>
                                <p class="font-bold text-gray-900 text-xs mt-0.5"><?= e($it['product_name']) ?></p>
                                <p class="text-gray-400 text-[11px]">Varian: <?= e($it['variant']) ?></p>
                            </td>
                            <td class="py-3.5 text-center font-bold text-gray-800"><?= (int) $it['qty'] ?></td>
                            <td class="py-3.5 text-right text-gray-700"><?= format_rupiah($it['price']) ?></td>
                            <td class="py-3.5 text-right font-extrabold text-gray-900"><?= format_rupiah($it['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Ringkasan Akhir -->
        <div class="border-t border-gray-200 pt-5 flex justify-end">
            <div class="w-full sm:w-80 space-y-2 text-xs">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal Harga Barang</span>
                    <span class="font-bold text-gray-800"><?= format_rupiah($order['subtotal']) ?></span>
                </div>
                <div class="flex justify-between text-gray-600">
                    <span>Total Ongkos Kirim</span>
                    <span class="font-bold text-gray-800"><?= format_rupiah($order['shipping_cost']) ?></span>
                </div>
                <div class="flex justify-between text-gray-600">
                    <span>Biaya Layanan Aplikasi</span>
                    <span class="font-bold text-gray-800"><?= format_rupiah($order['service_fee']) ?></span>
                </div>
                <?php if ((float) $order['discount_amount'] > 0): ?>
                    <div class="flex justify-between text-emerald-600 font-bold">
                        <span>Diskon Voucher <?= $order['voucher_code'] ? '(' . e($order['voucher_code']) . ')' : '' ?></span>
                        <span>-<?= format_rupiah($order['discount_amount']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between items-center pt-3 border-t border-gray-200 text-sm">
                    <span class="font-extrabold text-gray-900">TOTAL TAGIHAN</span>
                    <span class="text-lg font-extrabold text-emerald-600"><?= format_rupiah($order['total_amount']) ?></span>
                </div>
            </div>
        </div>

        <div class="mt-8 pt-4 border-t border-gray-100 text-[11px] text-gray-400 flex flex-wrap justify-between gap-2">
            <span>Invoice ini sah dan diproses secara komputerisasi oleh PT TokoNusantara Digital Indonesia.</span>
            <span>Terintegrasi NusaPay Clearing System</span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../src/views/footer.php'; ?>
