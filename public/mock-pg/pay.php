<?php
require_once __DIR__ . '/../../src/db.php';

$invoiceCode = trim($_GET['invoice'] ?? '');
if ($invoiceCode === '') {
    header('Location: /index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? LIMIT 1");
$stmt->execute([$invoiceCode]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    die('Tagihan NusaPay tidak ditemukan.');
}

$itemsStmt = $pdo->prepare("SELECT product_name, qty, subtotal FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$orderItems = $itemsStmt->fetchAll();

$buyerStmt = $pdo->prepare("SELECT id, name, wallet_balance FROM users WHERE id = ? LIMIT 1");
$buyerStmt->execute([$order['user_id']]);
$buyerUser = $buyerStmt->fetch() ?: ['id' => $order['user_id'], 'name' => $order['recipient_name'], 'wallet_balance' => 0];
$buyerWallet = (float) $buyerUser['wallet_balance'];
$billAmount = (float) $order['total_amount'];
$hasEnoughBalance = ($buyerWallet >= $billAmount);
$balanceErr = ($_GET['err'] ?? '') === 'insufficient_balance';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NusaPay Checkout — <?= e($order['order_code']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-between">

    <!-- NusaPay Top Bar -->
    <header class="bg-slate-900 text-white border-b border-slate-800">
        <div class="max-w-3xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500 text-slate-950 font-black flex items-center justify-center text-lg">N</div>
                <div>
                    <span class="font-extrabold tracking-tight text-base">NusaPay</span>
                    <span class="block text-[10px] text-emerald-400 -mt-0.5">Secure Payment Gateway • PCI-DSS Level 1</span>
                </div>
            </div>
            <a href="/customer/invoice.php?order_id=<?= urlencode($order['order_code']) ?>"
               class="text-xs text-slate-300 hover:text-white flex items-center gap-1">
                <span>Kembali ke TokoNusantara</span>
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </header>

    <!-- Main Cashier Card -->
    <main class="max-w-3xl w-full mx-auto px-4 py-8"
          x-data="{
            channel: '<?= strpos($order['payment_method'], 'QRIS') !== false ? 'QRIS' : (strpos($order['payment_method'], 'Mandiri') !== false ? 'MANDIRI' : (strpos($order['payment_method'], 'BNI') !== false ? 'BNI' : 'BCA')) ?>',
            copied: false,
            remainingSec: 86390,
            timeText: '23:59:50',
            vaMap: {
                'BCA': '88010<?= substr(preg_replace('/\D/', '', $order['va_number']) . '88291044', 0, 11) ?>',
                'MANDIRI': '89022<?= substr(preg_replace('/\D/', '', $order['va_number']) . '77129900', 0, 11) ?>',
                'BNI': '82770<?= substr(preg_replace('/\D/', '', $order['va_number']) . '55392011', 0, 11) ?>'
            },
            init() {
                setInterval(() => {
                    if (this.remainingSec > 0) this.remainingSec--;
                    const h = String(Math.floor(this.remainingSec / 3600)).padStart(2, '0');
                    const m = String(Math.floor((this.remainingSec % 3600) / 60)).padStart(2, '0');
                    const s = String(this.remainingSec % 60).padStart(2, '0');
                    this.timeText = `${h}:${m}:${s}`;
                }, 1000);
            },
            copyVa() {
                navigator.clipboard.writeText(this.vaMap[this.channel] || '');
                this.copied = true;
                setTimeout(() => this.copied = false, 1800);
            }
          }">

        <?php if ($order['status'] !== 'UNPAID'): ?>
            <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-8 text-center space-y-4">
                <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
                    <i data-lucide="check-check" class="w-8 h-8"></i>
                </div>
                <h1 class="text-xl font-extrabold text-gray-900">Tagihan Ini Sudah Dibayar</h1>
                <p class="text-xs text-gray-500">Nomor Invoice <strong class="font-mono"><?= e($order['order_code']) ?></strong> berstatus <strong><?= e($order['status']) ?></strong>.</p>
                <a href="/customer/invoice.php?order_id=<?= urlencode($order['order_code']) ?>"
                   class="inline-block px-6 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Lihat Invoice Resmi</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">

                <!-- Left: Payment Method & Virtual Account / QRIS (7 cols) -->
                <div class="md:col-span-7 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-r from-slate-900 to-slate-800 px-6 py-4 text-white flex items-center justify-between">
                        <div>
                            <p class="text-[11px] text-slate-400">Merchant Resmi</p>
                            <p class="text-sm font-extrabold">PT TokoNusantara Digital</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] text-slate-400">Batas Waktu Bayar</p>
                            <p class="text-xs font-mono font-extrabold text-amber-400" x-text="timeText">23:59:50</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Pilihan Kanal Bayar -->
                        <div>
                            <p class="text-xs font-extrabold text-gray-700 mb-2">Pilih Kanal Pembayaran NusaPay</p>
                            <div class="grid grid-cols-4 gap-2 text-xs font-extrabold">
                                <button type="button" @click="channel = 'BCA'"
                                        :class="channel === 'BCA' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 text-gray-600'"
                                        class="py-2.5 rounded-xl border transition">BCA VA</button>
                                <button type="button" @click="channel = 'MANDIRI'"
                                        :class="channel === 'MANDIRI' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 text-gray-600'"
                                        class="py-2.5 rounded-xl border transition">Mandiri</button>
                                <button type="button" @click="channel = 'BNI'"
                                        :class="channel === 'BNI' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 text-gray-600'"
                                        class="py-2.5 rounded-xl border transition">BNI VA</button>
                                <button type="button" @click="channel = 'QRIS'"
                                        :class="channel === 'QRIS' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 text-gray-600'"
                                        class="py-2.5 rounded-xl border transition">QRIS</button>
                            </div>
                        </div>

                        <!-- Tampilan Nomor VA -->
                        <div x-show="channel !== 'QRIS'" class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-600">Nomor Virtual Account <span x-text="channel"></span></span>
                                <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold">Verifikasi Otomatis</span>
                            </div>
                            <div class="flex items-center justify-between bg-white border border-slate-200 rounded-xl px-4 py-3">
                                <span class="font-mono text-lg font-black tracking-wider text-slate-900" x-text="vaMap[channel]"></span>
                                <button type="button" @click="copyVa()" class="text-xs font-bold text-emerald-600 hover:underline">
                                    <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                </button>
                            </div>
                            <ul class="text-[11px] text-slate-500 space-y-1 list-disc pl-4">
                                <li>Buka aplikasi Mobile Banking atau ATM sesuai bank yang dipilih.</li>
                                <li>Masukkan nomor Virtual Account di atas dan pastikan nominal sesuai tagihan.</li>
                            </ul>
                        </div>

                        <!-- Tampilan QRIS Dinamis -->
                        <div x-show="channel === 'QRIS'" x-cloak class="bg-slate-50 border border-slate-200 rounded-2xl p-5 text-center space-y-3">
                            <div class="flex items-center justify-between text-xs font-extrabold text-slate-700">
                                <span>QRIS Dinamis Nasional</span>
                                <span class="text-rose-600">NMID: ID1026008829104</span>
                            </div>
                            <div class="w-44 h-44 mx-auto bg-white p-3 rounded-xl border border-slate-200 flex items-center justify-center">
                                <!-- Simulated Dynamic QR Matrix SVG -->
                                <svg viewBox="0 0 100 100" class="w-full h-full text-slate-900" fill="currentColor">
                                    <rect x="5" y="5" width="26" height="26" fill="none" stroke="currentColor" stroke-width="6"/>
                                    <rect x="13" y="13" width="10" height="10"/>
                                    <rect x="69" y="5" width="26" height="26" fill="none" stroke="currentColor" stroke-width="6"/>
                                    <rect x="77" y="13" width="10" height="10"/>
                                    <rect x="5" y="69" width="26" height="26" fill="none" stroke="currentColor" stroke-width="6"/>
                                    <rect x="13" y="77" width="10" height="10"/>
                                    <rect x="40" y="8" width="8" height="8"/><rect x="52" y="14" width="8" height="8"/>
                                    <rect x="38" y="28" width="10" height="10"/><rect x="54" y="34" width="8" height="14"/>
                                    <rect x="10" y="42" width="14" height="8"/><rect x="28" y="48" width="12" height="8"/>
                                    <rect x="46" y="52" width="12" height="12"/><rect x="66" y="44" width="10" height="10"/>
                                    <rect x="82" y="48" width="12" height="16"/><rect x="40" y="72" width="10" height="18"/>
                                    <rect x="58" y="70" width="16" height="8"/><rect x="78" y="76" width="16" height="16"/>
                                </svg>
                            </div>
                            <p class="text-[11px] text-slate-500">Scan menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.</p>
                        </div>

                        <!-- Informasi Saldo Dompet Nusantara Pembeli -->
                        <div class="rounded-2xl p-4 border <?= $hasEnoughBalance ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50 border-rose-200' ?> space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-700">Saldo Dompet Nusantara (<?= e($buyerUser['name']) ?>)</span>
                                <span class="font-extrabold <?= $hasEnoughBalance ? 'text-emerald-700' : 'text-rose-700' ?>"><?= format_rupiah($buyerWallet) ?></span>
                            </div>
                            <?php if ($hasEnoughBalance): ?>
                                <div class="flex items-center justify-between text-[11px] text-emerald-700">
                                    <span>Estimasi Sisa Saldo Setelah Bayar</span>
                                    <span class="font-bold"><?= format_rupiah($buyerWallet - $billAmount) ?></span>
                                </div>
                            <?php else: ?>
                                <p class="text-[11px] text-rose-700 font-semibold">
                                    <?= $balanceErr ? 'Pembayaran ditolak: ' : '' ?>Saldo Anda kurang <?= format_rupiah($billAmount - $buyerWallet) ?> untuk melunasi tagihan ini.
                                </p>
                                <a href="/profile.php?tab=topup&redirect=<?= urlencode('/mock-pg/pay.php?invoice=' . $order['order_code']) ?>"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] transition">
                                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                                    <span>Top Up Saldo Sekarang</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Tombol Simulasi Pembayaran Berhasil (Trigger Webhook) -->
                        <form method="POST" action="/mock-pg/process.php" class="pt-2">
                            <input type="hidden" name="invoice_id" value="<?= e($order['order_code']) ?>">
                            <input type="hidden" name="amount" value="<?= e((string) $order['total_amount']) ?>">
                            <input type="hidden" name="payment_channel" :value="channel === 'QRIS' ? 'QRIS NusaPay' : (channel + ' Virtual Account')">

                            <button type="submit" <?= !$hasEnoughBalance ? 'disabled' : '' ?>
                                    class="w-full py-3.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white font-extrabold text-sm transition shadow-md flex items-center justify-center gap-2">
                                <i data-lucide="zap" class="w-4 h-4"></i>
                                <span><?= $hasEnoughBalance ? 'Simulasi Bayar Berhasil (Potong Saldo)' : 'Saldo Tidak Mencukupi — Top Up Dahulu' ?></span>
                            </button>
                            <p class="text-[11px] text-center text-gray-400 mt-2">
                                Mengirim callback POST JSON otomatis ke <code>/api/payment/webhook.php</code>
                            </p>
                        </form>
                    </div>
                </div>

                <!-- Right: Rincian Tagihan (5 cols) -->
                <div class="md:col-span-5 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
                    <div class="border-b border-gray-100 pb-3">
                        <p class="text-[11px] font-bold text-gray-400 uppercase">Nomor Invoice</p>
                        <p class="text-sm font-mono font-extrabold text-gray-900 mt-0.5"><?= e($order['order_code']) ?></p>
                    </div>

                    <div class="space-y-2.5 text-xs border-b border-gray-100 pb-3">
                        <?php foreach ($orderItems as $oi): ?>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-600 line-clamp-1"><?= (int) $oi['qty'] ?>x <?= e($oi['product_name']) ?></span>
                                <span class="font-semibold text-gray-800 shrink-0"><?= format_rupiah($oi['subtotal']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="space-y-1.5 text-xs text-gray-500">
                        <div class="flex justify-between">
                            <span>Ongkos Kirim</span>
                            <span><?= format_rupiah($order['shipping_cost']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Biaya Layanan</span>
                            <span><?= format_rupiah($order['service_fee']) ?></span>
                        </div>
                        <?php if ((float) $order['discount_amount'] > 0): ?>
                            <div class="flex justify-between text-emerald-600 font-bold">
                                <span>Potongan Promo</span>
                                <span>-<?= format_rupiah($order['discount_amount']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
                        <span class="text-xs font-extrabold text-gray-800">Total Dibayar</span>
                        <span class="text-lg font-extrabold text-emerald-600"><?= format_rupiah($order['total_amount']) ?></span>
                    </div>
                </div>

            </div>
        <?php endif; ?>
    </main>

    <footer class="py-5 text-center text-xs text-slate-400">
        &copy; 2026 PT NusaPay Gerbang Pembayaran Nasional (Sandbox Gateway)
    </footer>

    <script>lucide.createIcons();</script>
</body>
</html>
