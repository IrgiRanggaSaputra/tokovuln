<?php
$adminNav = 'settings';
$adminTitle = 'Log Keamanan & Konfigurasi Sistem';
require_once __DIR__ . '/../../src/views/admin_layout.php';

$savedMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fee = max(0, (int) ($_POST['service_fee'] ?? 2000));
    $comm = (float) ($_POST['seller_commission_percent'] ?? 2.5);
    $whUrl = trim($_POST['pg_webhook_url'] ?? 'http://web/api/payment/webhook.php');

    $up = $pdo->prepare("INSERT INTO platform_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $up->execute(['service_fee', (string) $fee]);
    $up->execute(['seller_commission_percent', (string) $comm]);
    $up->execute(['pg_webhook_url', $whUrl]);
    $savedMsg = 'Konfigurasi sistem platform berhasil diperbarui.';
}

$rawSettings = $pdo->query("SELECT setting_key, setting_value FROM platform_settings")->fetchAll();
$cfg = [];
foreach ($rawSettings as $rs) {
    $cfg[$rs['setting_key']] = $rs['setting_value'];
}

$otpLogs = $pdo->query("
    SELECT ol.*, u.email
    FROM otp_logs ol
    JOIN users u ON ol.user_id = u.id
    ORDER BY ol.updated_at DESC
    LIMIT 15
")->fetchAll();
?>

<?php if ($savedMsg): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-bold">
        <?= e($savedMsg) ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Form Konfigurasi Biaya & Payment Gateway -->
    <div class="lg:col-span-6 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4">
            <div>
                <h2 class="text-sm font-extrabold text-gray-900">Biaya Layanan &amp; Integrasi Payment Gateway</h2>
                <p class="text-xs text-gray-500">Pengaturan parameter global transaksi NusaPay</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                <?= e($cfg['pg_status'] ?? 'CONNECTED') ?>
            </span>
        </div>

        <form method="POST" action="/admin/settings.php" class="space-y-4 text-xs">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Biaya Layanan Pembeli (Rp)</label>
                    <input type="number" name="service_fee" value="<?= e($cfg['service_fee'] ?? '2000') ?>"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-300 rounded-xl font-bold">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Komisi Platform Seller (%)</label>
                    <input type="text" name="seller_commission_percent" value="<?= e($cfg['seller_commission_percent'] ?? '2.5') ?>"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-300 rounded-xl font-bold">
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">Provider Payment Gateway</label>
                <input type="text" value="<?= e($cfg['pg_provider'] ?? 'NusaPay Payment Gateway v2.4') ?>" disabled
                       class="w-full px-3.5 py-2 bg-gray-100 border border-gray-200 rounded-xl text-gray-500">
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">Endpoint Callback Webhook Aktif</label>
                <input type="text" name="pg_webhook_url" value="<?= e($cfg['pg_webhook_url'] ?? 'http://web/api/payment/webhook.php') ?>"
                       class="w-full px-3.5 py-2 font-mono bg-gray-50 border border-gray-300 rounded-xl">
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                Simpan Pengaturan
            </button>
        </form>
    </div>

    <!-- Log Percobaan OTP & Rate Limit IP -->
    <div class="lg:col-span-6 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-sm font-extrabold text-gray-900">Log Keamanan Verifikasi OTP (Berdasarkan IP)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-3 text-left font-extrabold">Akun</th>
                        <th class="px-4 py-3 text-left font-extrabold">IP Klien</th>
                        <th class="px-4 py-3 text-center font-extrabold">Gagal</th>
                        <th class="px-4 py-3 text-left font-extrabold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($otpLogs)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Belum ada log kegagalan OTP tercatat.</td></tr>
                    <?php else: ?>
                        <?php foreach ($otpLogs as $ol): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-gray-800"><?= e($ol['email']) ?></td>
                                <td class="px-4 py-3 font-mono text-gray-600"><?= e($ol['ip_address']) ?></td>
                                <td class="px-4 py-3 text-center font-extrabold text-rose-600"><?= (int) $ol['attempts'] ?>x</td>
                                <td class="px-4 py-3 text-gray-500"><?= e($ol['action_type']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php render_admin_footer(); ?>
