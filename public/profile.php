<?php
require_once __DIR__ . '/../src/db.php';

if (!$currentUser) {
    header('Location: /login.php?redirect=/profile.php');
    exit;
}

$activeTab = $_GET['tab'] ?? 'biodata';
$topupSuccess = null;
$topupError = null;
$redirectAfterTopup = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'topup') {
    $activeTab = 'topup';
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = trim($_POST['topup_method'] ?? 'Transfer Bank BCA');

    if ($amount < 10000) {
        $topupError = 'Minimal nominal Top Up adalah Rp 10.000.';
    } elseif ($amount > 100000000) {
        $topupError = 'Maksimal sekali Top Up adalah Rp 100.000.000.';
    } else {
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")
            ->execute([$amount, $currentUser['id']]);
        $currentUser['wallet_balance'] = (float) $currentUser['wallet_balance'] + $amount;
        $topupSuccess = 'Top Up sebesar ' . format_rupiah($amount) . " melalui {$method} berhasil masuk ke Dompet Nusantara!";
    }
}

// Ambil daftar pesanan milik user
$ordStmt = $pdo->prepare("
    SELECT o.*,
           (SELECT oi.product_name FROM order_items oi WHERE oi.order_id = o.id LIMIT 1) AS first_product_name,
           (SELECT oi.product_image FROM order_items oi WHERE oi.order_id = o.id LIMIT 1) AS first_product_image,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$ordStmt->execute([$currentUser['id']]);
$myOrders = $ordStmt->fetchAll();

$statusMeta = [
    'UNPAID'     => ['label' => 'Menunggu Pembayaran', 'cls' => 'bg-amber-100 text-amber-800 border-amber-200'],
    'PAID'       => ['label' => 'Dibayar • Menunggu Proses', 'cls' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    'PROCESSING' => ['label' => 'Diproses Penjual', 'cls' => 'bg-blue-100 text-blue-800 border-blue-200'],
    'SHIPPED'    => ['label' => 'Sedang Dikirim', 'cls' => 'bg-indigo-100 text-indigo-800 border-indigo-200'],
    'COMPLETED'  => ['label' => 'Pesanan Selesai', 'cls' => 'bg-emerald-100 text-emerald-700 border-emerald-200'],
    'CANCELLED'  => ['label' => 'Dibatalkan', 'cls' => 'bg-rose-100 text-rose-700 border-rose-200'],
];

$pageTitle = 'Pusat Akun Pembeli';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-7"
     x-data="{
        tab: '<?= e($activeTab) ?>',
        form: {
            name: '<?= e($currentUser['name']) ?>',
            phone: '<?= e($currentUser['phone']) ?>',
            city: '<?= e($currentUser['city']) ?>',
            address: `<?= str_replace('`', '', e($currentUser['address'])) ?>`
        },
        saving: false,
        feedbackMsg: '',
        feedbackOk: true,
        async saveProfile() {
            this.saving = true;
            this.feedbackMsg = '';
            try {
                const res = await fetch('/api/customer/update-profile.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                const data = await res.json();
                this.feedbackOk = !!data.success;
                this.feedbackMsg = data.message || 'Selesai';
                if (data.success) {
                    setTimeout(() => window.location.reload(), 800);
                }
            } catch (err) {
                this.feedbackOk = false;
                this.feedbackMsg = 'Terjadi kesalahan jaringan.';
            } finally {
                this.saving = false;
            }
        }
     }">

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Account Card (3 cols) -->
        <aside class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-5">
            <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                <div class="w-12 h-12 rounded-full bg-emerald-600 text-white font-extrabold text-lg flex items-center justify-center uppercase">
                    <?= e(substr($currentUser['name'], 0, 1)) ?>
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-extrabold text-gray-900 truncate"><?= e($currentUser['name']) ?></h2>
                    <p class="text-xs text-gray-500 truncate"><?= e($currentUser['email']) ?></p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold uppercase">
                        Role: <?= e($currentUser['role']) ?>
                    </span>
                </div>
            </div>

            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-xl p-3.5 text-white space-y-2.5">
                <div>
                    <p class="text-[11px] text-emerald-100">Saldo Dompet Nusantara</p>
                    <p class="text-lg font-extrabold mt-0.5"><?= format_rupiah($currentUser['wallet_balance']) ?></p>
                </div>
                <button type="button" @click="tab = 'topup'"
                        class="w-full py-1.5 px-3 rounded-lg bg-white/20 hover:bg-white/30 text-white text-xs font-bold transition flex items-center justify-center gap-1.5">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                    <span>Top Up Saldo</span>
                </button>
            </div>

            <nav class="space-y-1 text-xs font-bold">
                <button type="button" @click="tab = 'biodata'"
                        :class="tab === 'biodata' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-50'"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl transition">
                    <i data-lucide="user-cog" class="w-4 h-4"></i>
                    <span>Biodata &amp; Alamat</span>
                </button>
                <button type="button" @click="tab = 'topup'"
                        :class="tab === 'topup' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-50'"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl transition">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                    <span>Top Up Dompet Nusantara</span>
                </button>
                <button type="button" @click="tab = 'orders'"
                        :class="tab === 'orders' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-50'"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl transition">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span>Daftar Transaksi (<?= count($myOrders) ?>)</span>
                </button>
                <?php if ($currentUser['role'] === 'seller' || (int) $currentUser['is_seller'] === 1): ?>
                    <a href="/seller/index.php" class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-emerald-700 hover:bg-emerald-50 transition">
                        <i data-lucide="store" class="w-4 h-4"></i>
                        <span>Buka Seller Center</span>
                    </a>
                <?php endif; ?>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="/admin/index.php" class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-indigo-700 hover:bg-indigo-50 transition">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Buka Admin Panel</span>
                    </a>
                <?php endif; ?>
            </nav>
        </aside>

        <!-- Main Content (9 cols) -->
        <div class="lg:col-span-9 space-y-6">

            <!-- Tab: Biodata & Alamat -->
            <section x-show="tab === 'biodata'" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 md:p-8">
                <div class="border-b border-gray-100 pb-4 mb-6">
                    <h1 class="text-lg font-extrabold text-gray-900">Pengaturan Profil &amp; Alamat Pengiriman</h1>
                    <p class="text-xs text-gray-500 mt-0.5">Data ini digunakan sebagai alamat utama pengiriman kurir dan pencetakan invoice.</p>
                </div>

                <template x-if="feedbackMsg">
                    <div :class="feedbackOk ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-700'"
                         class="mb-5 border px-4 py-3 rounded-xl text-xs font-semibold" x-text="feedbackMsg"></div>
                </template>

                <form @submit.prevent="saveProfile" class="space-y-4 max-w-2xl">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap Penerima</label>
                            <input type="text" x-model="form.name" required
                                   class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Email Akun (Terverifikasi)</label>
                            <input type="email" value="<?= e($currentUser['email']) ?>" disabled
                                   class="w-full px-4 py-2.5 text-sm bg-gray-100 border border-gray-200 rounded-xl text-gray-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nomor Telepon / WhatsApp</label>
                            <input type="text" x-model="form.phone" required
                                   class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Kota / Kabupaten</label>
                            <input type="text" x-model="form.city" required
                                   class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Lengkap Pengiriman</label>
                        <textarea x-model="form.address" rows="3" required
                                  class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600"></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="submit" :disabled="saving"
                                class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm disabled:opacity-50">
                            <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Tab: Daftar Transaksi -->
            <section x-show="tab === 'orders'" x-cloak class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-gray-900">Daftar Transaksi Belanja</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Pantau status pengiriman atau cetak invoice resmi pesanan Anda.</p>
                    </div>
                </div>

                <?php if (empty($myOrders)): ?>
                    <div class="py-12 text-center">
                        <i data-lucide="receipt" class="w-12 h-12 text-gray-300 mx-auto mb-2"></i>
                        <p class="text-sm font-bold text-gray-700">Belum ada transaksi</p>
                        <a href="/index.php" class="inline-block mt-3 px-4 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl">Mulai Belanja</a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($myOrders as $ord):
                            $st = $statusMeta[$ord['status']] ?? ['label' => $ord['status'], 'cls' => 'bg-gray-100 text-gray-700 border-gray-200'];
                        ?>
                            <div class="rounded-2xl border border-gray-200 p-4 hover:border-emerald-300 transition space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs border-b border-gray-100 pb-2.5">
                                    <div class="flex items-center gap-2.5">
                                        <i data-lucide="shopping-bag" class="w-4 h-4 text-emerald-600"></i>
                                        <span class="font-bold text-gray-800">Belanja</span>
                                        <span class="text-gray-400"><?= date('d M Y H:i', strtotime($ord['created_at'])) ?></span>
                                        <span class="font-mono font-semibold text-gray-600"><?= e($ord['order_code']) ?></span>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold <?= $st['cls'] ?>">
                                        <?= e($st['label']) ?>
                                    </span>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= e($ord['first_product_image'] ?: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=200&q=80') ?>"
                                             alt="Item" class="w-14 h-14 rounded-xl object-cover border border-gray-200">
                                        <div>
                                            <h3 class="text-sm font-bold text-gray-800 line-clamp-1"><?= e($ord['first_product_name'] ?: 'Pesanan Produk TokoNusantara') ?></h3>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                <?= (int) $ord['items_count'] ?> barang • Kurir: <?= e($ord['courier']) ?>
                                                <?php if (!empty($ord['tracking_number'])): ?>
                                                    • Resi: <span class="font-mono font-semibold text-gray-700"><?= e($ord['tracking_number']) ?></span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="sm:text-right border-t sm:border-t-0 sm:border-l border-gray-100 pt-2 sm:pt-0 sm:pl-5 shrink-0">
                                        <p class="text-[11px] text-gray-400">Total Belanja</p>
                                        <p class="text-sm font-extrabold text-gray-900"><?= format_rupiah($ord['total_amount']) ?></p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-gray-100">
                                    <a href="/customer/invoice.php?order_id=<?= urlencode($ord['order_code']) ?>"
                                       class="px-3.5 py-1.5 rounded-xl border border-gray-300 text-gray-700 hover:border-emerald-600 hover:text-emerald-700 text-xs font-bold transition">
                                        Lihat Invoice Resmi
                                    </a>
                                    <?php if ($ord['status'] === 'UNPAID'): ?>
                                        <a href="/mock-pg/pay.php?invoice=<?= urlencode($ord['order_code']) ?>"
                                           class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                            Bayar Sekarang (NusaPay)
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Tab: Top Up Saldo Dompet Nusantara -->
            <section x-show="tab === 'topup'" x-cloak class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 md:p-8 space-y-6"
                     x-data="{ topupAmount: 500000 }">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-gray-900">Top Up Saldo Dompet Nusantara</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Isi saldo untuk melakukan pembayaran cepat di kasir NusaPay.</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] text-gray-400">Saldo Saat Ini</p>
                        <p class="text-base font-extrabold text-emerald-600"><?= format_rupiah($currentUser['wallet_balance']) ?></p>
                    </div>
                </div>

                <?php if ($topupSuccess): ?>
                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs font-semibold flex flex-wrap items-center justify-between gap-3">
                        <span><?= e($topupSuccess) ?></span>
                        <?php if ($redirectAfterTopup !== '' && strpos($redirectAfterTopup, '/') === 0): ?>
                            <a href="<?= e($redirectAfterTopup) ?>"
                               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition">
                                Lanjut Bayar Tagihan &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($topupError): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl text-xs font-semibold">
                        <?= e($topupError) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/profile.php?tab=topup" class="space-y-5 max-w-xl">
                    <input type="hidden" name="action" value="topup">
                    <input type="hidden" name="redirect" value="<?= e($redirectAfterTopup) ?>">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-2">Pilih Nominal Cepat</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs font-bold">
                            <?php foreach ([100000 => 'Rp 100.000', 250000 => 'Rp 250.000', 500000 => 'Rp 500.000', 1000000 => 'Rp 1.000.000', 2500000 => 'Rp 2.500.000', 5000000 => 'Rp 5.000.000'] as $val => $lbl): ?>
                                <button type="button" @click="topupAmount = <?= $val ?>"
                                        :class="Number(topupAmount) === <?= $val ?> ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 text-gray-700 hover:border-gray-400'"
                                        class="py-2.5 px-3 rounded-xl border transition">
                                    <?= $lbl ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Atau Masukkan Nominal Manual (Rp)</label>
                        <input type="number" name="amount" x-model="topupAmount" min="10000" max="100000000" step="1000" required
                               class="w-full px-4 py-2.5 text-sm font-extrabold bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Metode Top Up</label>
                        <select name="topup_method"
                                class="w-full px-4 py-2.5 text-xs font-semibold bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:border-emerald-600">
                            <option value="Transfer Bank BCA (Instan)">Transfer Bank BCA (Instan)</option>
                            <option value="Mandiri Virtual Account">Mandiri Virtual Account</option>
                            <option value="BNI Virtual Account">BNI Virtual Account</option>
                            <option value="QRIS NusaPay">QRIS NusaPay</option>
                            <option value="Gerai Alfamart / Indomaret">Gerai Alfamart / Indomaret</option>
                        </select>
                    </div>

                    <button type="submit"
                            class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm flex items-center gap-2">
                        <i data-lucide="zap" class="w-4 h-4"></i>
                        <span>Top Up Sekarang</span>
                    </button>
                </form>
            </section>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
