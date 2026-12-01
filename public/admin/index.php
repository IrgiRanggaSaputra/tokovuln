<?php
$adminNav = 'dashboard';
$adminTitle = 'Ringkasan Eksekutif Platform';
require_once __DIR__ . '/../../src/views/admin_layout.php';

$totalGmv = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status IN ('PAID','PROCESSING','SHIPPED','COMPLETED')")->fetchColumn();
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalStores = (int) $pdo->query("SELECT COUNT(*) FROM stores WHERE is_verified = 1")->fetchColumn();
$flaggedReviews = (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_reported = 1 OR status = 'flagged'")->fetchColumn();

$latestOrders = $pdo->query("
    SELECT o.*, u.name AS buyer_name, u.email AS buyer_email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 8
")->fetchAll();
?>

<!-- Executive Metric Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500">Total GMV Transaksi Lunas</span>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="banknote" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= format_rupiah($totalGmv) ?></p>
        <p class="text-[11px] text-emerald-600 font-semibold mt-1">Akumulasi pembayaran terkonfirmasi</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500">Pengguna Terdaftar</span>
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="users" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= $totalUsers ?> Akun</p>
        <a href="/admin/users.php" class="text-[11px] text-emerald-600 font-bold hover:underline mt-1 inline-block">Kelola Pengguna &rarr;</a>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-gray-500">Mitra Toko Aktif</span>
            <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <i data-lucide="store" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= $totalStores ?> Toko</p>
        <p class="text-[11px] text-gray-400 mt-1">Official Store &amp; Power Merchant</p>
    </div>

    <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-rose-600">Laporan Moderasi Ulasan</span>
            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900 mt-3"><?= $flaggedReviews ?> Ulasan</p>
        <a href="/admin/moderation.php" class="text-[11px] text-rose-600 font-bold hover:underline mt-1 inline-block">Tinjau Moderasi &rarr;</a>
    </div>
</div>

<!-- Latest Platform Transactions -->
<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-sm font-extrabold text-gray-800">Aktivitas Transaksi Seluruh Platform</h2>
        <a href="/admin/settings.php" class="text-xs font-bold text-emerald-600 hover:underline">Status NusaPay</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                <tr>
                    <th class="px-5 py-3 text-left font-extrabold">Invoice</th>
                    <th class="px-5 py-3 text-left font-extrabold">Pembeli</th>
                    <th class="px-5 py-3 text-left font-extrabold">Metode Bayar</th>
                    <th class="px-5 py-3 text-right font-extrabold">Total Tagihan</th>
                    <th class="px-5 py-3 text-center font-extrabold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($latestOrders as $lo): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3.5 font-mono font-bold text-emerald-700">
                            <a href="/customer/invoice.php?order_id=<?= urlencode($lo['order_code']) ?>" target="_blank" class="hover:underline">
                                <?= e($lo['order_code']) ?>
                            </a>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-gray-800"><?= e($lo['buyer_name']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= e($lo['buyer_email']) ?></p>
                        </td>
                        <td class="px-5 py-3.5 text-gray-600"><?= e($lo['payment_method']) ?></td>
                        <td class="px-5 py-3.5 text-right font-extrabold text-gray-900"><?= format_rupiah($lo['total_amount']) ?></td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold <?= $lo['status'] === 'UNPAID' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                <?= e($lo['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
