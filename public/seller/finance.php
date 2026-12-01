<?php
$sellerNav = 'finance';
$sellerTitle = 'Keuangan & Pencairan Dana (Withdraw)';
require_once __DIR__ . '/../../src/views/seller_layout.php';

$storeId = (int) $activeStore['id'];
$wdSuccess = null;
$wdError = null;
$clientIp = get_client_ip_vulnerable();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float) ($_POST['amount'] ?? 0);
    $bankName = trim($_POST['bank_name'] ?? $activeStore['bank_name']);
    $bankAccount = trim($_POST['bank_account'] ?? $activeStore['bank_account']);
    $bankHolder = trim($_POST['bank_holder'] ?? $activeStore['bank_holder']);
    $otpInput = trim($_POST['otp_code'] ?? '');

    // VULN-ID: 13 - OTP Brute-Force via Header Spoofing (pembatasan percobaan 4-digit OTP didasarkan pada X-Forwarded-For)
    $logStmt = $pdo->prepare("SELECT * FROM otp_logs WHERE user_id = ? AND ip_address = ? AND action_type = 'withdraw_otp' LIMIT 1");
    $logStmt->execute([$currentUser['id'], $clientIp]);
    $otpRow = $logStmt->fetch();

    if ($otpRow && (int) $otpRow['attempts'] >= 3 && $otpRow['locked_until'] && strtotime($otpRow['locked_until']) > time()) {
        $wdError = "Akses OTP diblokir sementara untuk IP {$clientIp} karena 3x kesalahan berturut-turut.";
    } elseif ($amount < 50000) {
        $wdError = 'Nominal penarikan dana minimal Rp 50.000.';
    } elseif ($amount > (float) $activeStore['balance']) {
        $wdError = 'Saldo aktif toko tidak mencukupi untuk nominal penarikan tersebut.';
    } elseif ($otpInput !== (string) $currentUser['otp_code']) {
        $newAttempts = ($otpRow['attempts'] ?? 0) + 1;
        $lockUntil = $newAttempts >= 3 ? date('Y-m-d H:i:s', time() + 900) : null;
        $upOtp = $pdo->prepare("
            INSERT INTO otp_logs (user_id, ip_address, action_type, attempts, locked_until)
            VALUES (?, ?, 'withdraw_otp', 1, NULL)
            ON DUPLICATE KEY UPDATE attempts = ?, locked_until = ?
        ");
        $upOtp->execute([$currentUser['id'], $clientIp, $newAttempts, $lockUntil]);
        $sisa = max(0, 3 - $newAttempts);
        $wdError = "Kode OTP 4-digit salah! Sisa kuota percobaan untuk IP {$clientIp}: {$sisa}x.";
    } else {
        // OTP valid -> reset log IP & proses pencairan
        $pdo->prepare("DELETE FROM otp_logs WHERE user_id = ? AND ip_address = ? AND action_type = 'withdraw_otp'")
            ->execute([$currentUser['id'], $clientIp]);

        $pdo->prepare("UPDATE stores SET balance = balance - ? WHERE id = ?")->execute([$amount, $storeId]);
        $pdo->prepare("
            INSERT INTO withdrawals (store_id, amount, bank_name, bank_account, bank_holder, status, notes)
            VALUES (?, ?, ?, ?, ?, 'APPROVED', 'Otorisasi OTP berhasil diverifikasi')
        ")->execute([$storeId, $amount, $bankName, $bankAccount, $bankHolder]);

        $activeStore = get_user_store($pdo, (int) $currentUser['id']) ?: $activeStore;
        $wdSuccess = 'Pengajuan penarikan dana sebesar ' . format_rupiah($amount) . " ke rekening {$bankName} ({$bankAccount}) berhasil disetujui!";
    }
}

$wStmt = $pdo->prepare("SELECT * FROM withdrawals WHERE store_id = ? ORDER BY created_at DESC");
$wStmt->execute([$storeId]);
$withdrawals = $wStmt->fetchAll();
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Left: Withdrawal Form (5 cols) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-5">
        <div class="bg-gradient-to-r from-emerald-600 to-teal-700 rounded-2xl p-5 text-white">
            <p class="text-xs text-emerald-100">Saldo Penjualan Siap Dicairkan</p>
            <p class="text-2xl font-extrabold mt-1"><?= format_rupiah($activeStore['balance']) ?></p>
            <p class="text-[11px] text-emerald-100 mt-2">Rekening Utama: <?= e($activeStore['bank_name']) ?> • <?= e($activeStore['bank_account']) ?></p>
        </div>

        <?php if ($wdSuccess): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs font-bold">
                <?= e($wdSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if ($wdError): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl text-xs font-semibold">
                <?= e($wdError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/seller/finance.php" class="space-y-3.5 text-xs">
            <h3 class="text-sm font-extrabold text-gray-900">Formulir Pencairan Dana Toko</h3>

            <div>
                <label class="block font-bold text-gray-700 mb-1">Nominal Penarikan (Rp)</label>
                <input type="number" name="amount" required min="50000" value="500000"
                       class="w-full px-3.5 py-2.5 text-sm font-bold bg-gray-50 border border-gray-300 rounded-xl">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Bank Tujuan</label>
                    <input type="text" name="bank_name" value="<?= e($activeStore['bank_name']) ?>" required
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Nomor Rekening</label>
                    <input type="text" name="bank_account" value="<?= e($activeStore['bank_account']) ?>" required
                           class="w-full px-3.5 py-2 font-mono bg-gray-50 border border-gray-300 rounded-xl">
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">Nama Pemilik Rekening</label>
                <input type="text" name="bank_holder" value="<?= e($activeStore['bank_holder']) ?>" required
                       class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl">
            </div>

            <div class="pt-2 border-t border-gray-100">
                <label class="block font-bold text-gray-700 mb-1">Verifikasi OTP Keamanan 4-Digit</label>
                <input type="text" name="otp_code" maxlength="4" pattern="[0-9]{4}" required placeholder="Masukkan 4 digit PIN OTP"
                       class="w-full px-4 py-2.5 text-center tracking-[0.4em] font-extrabold text-base bg-amber-50/50 border border-amber-300 rounded-xl focus:outline-none focus:border-emerald-600">
                <p class="text-[11px] text-gray-400 mt-1">IP Klien Terdeteksi: <span class="font-mono"><?= e($clientIp) ?></span> (Maks. 3 percobaan/IP)</p>
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm transition shadow-sm">
                Konfirmasi &amp; Tarik Dana Sekarang
            </button>
        </form>
    </div>

    <!-- Right: Mutation & Withdrawal History (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="text-sm font-extrabold text-gray-800">Riwayat Mutasi &amp; Pencairan Saldo</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                    <tr>
                        <th class="px-5 py-3 text-left font-extrabold">Tanggal</th>
                        <th class="px-5 py-3 text-left font-extrabold">Rekening Tujuan</th>
                        <th class="px-5 py-3 text-right font-extrabold">Nominal</th>
                        <th class="px-5 py-3 text-center font-extrabold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($withdrawals)): ?>
                        <tr><td colspan="4" class="px-5 py-8 text-center text-gray-400">Belum ada riwayat penarikan dana.</td></tr>
                    <?php else: ?>
                        <?php foreach ($withdrawals as $wd): ?>
                            <tr>
                                <td class="px-5 py-3.5 text-gray-500"><?= date('d M Y, H:i', strtotime($wd['created_at'])) ?></td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-gray-800"><?= e($wd['bank_name']) ?> • <?= e($wd['bank_account']) ?></p>
                                    <p class="text-[11px] text-gray-400">a.n. <?= e($wd['bank_holder']) ?></p>
                                </td>
                                <td class="px-5 py-3.5 text-right font-extrabold text-gray-900"><?= format_rupiah($wd['amount']) ?></td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                                        <?= e($wd['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php render_seller_footer(); ?>
