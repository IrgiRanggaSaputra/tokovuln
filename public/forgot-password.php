<?php
require_once __DIR__ . '/../src/db.php';

$tokenParam = trim($_GET['token'] ?? $_POST['token'] ?? '');
$message = null;
$error = null;
$resetMeta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'request_reset';

    if ($action === 'request_reset') {
        $email = trim($_POST['email'] ?? '');
        $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $target = $stmt->fetch();

        if (!$target) {
            $error = 'Alamat email tidak ditemukan dalam sistem kami.';
        } else {
            $nowTs = time();
            // VULN-ID: 7 - Predictable Password Reset Token menggunakan md5($user_id . time())
            $resetToken = md5($target['id'] . $nowTs);
            $expiresAt = date('Y-m-d H:i:s', $nowTs + 3600);

            $ins = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at, used) VALUES (?, ?, ?, 0)");
            $ins->execute([$target['id'], $resetToken, $expiresAt]);

            header("X-Reset-Issued-Timestamp: {$nowTs}");
            header("X-Reset-Account-ID: {$target['id']}");

            $message = "Tautan pemulihan kata sandi telah dikirim ke antrean email {$target['email']}. Silakan periksa kotak masuk Anda.";
            $resetMeta = [
                'account_id' => (int) $target['id'],
                'issued_unix' => $nowTs,
                'issued_wib'  => date('Y-m-d H:i:s', $nowTs) . ' WIB',
            ];
        }
    }

    if ($action === 'confirm_reset' && $tokenParam !== '') {
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 6) {
            $error = 'Kata sandi baru minimal harus 6 karakter.';
        } else {
            $tStmt = $pdo->prepare("
                SELECT pr.*, u.email
                FROM password_resets pr
                JOIN users u ON pr.user_id = u.id
                WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()
                ORDER BY pr.id DESC
                LIMIT 1
            ");
            $tStmt->execute([$tokenParam]);
            $validRow = $tStmt->fetch();

            if (!$validRow) {
                $error = 'Token pemulihan tidak valid atau sudah kedaluwarsa.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $validRow['user_id']]);
                $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")->execute([$validRow['id']]);
                $message = "Kata sandi untuk akun {$validRow['email']} berhasil diperbarui! Silakan masuk.";
                $tokenParam = '';
            }
        }
    }
}

$pageTitle = 'Pemulihan Kata Sandi';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-lg mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-7 md:p-9">
        <div class="flex items-center gap-3 mb-5">
            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                <i data-lucide="lock-keyhole" class="w-5 h-5"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-gray-900">
                    <?= $tokenParam !== '' ? 'Atur Ulang Kata Sandi' : 'Lupa Kata Sandi?' ?>
                </h1>
                <p class="text-xs text-gray-500">Pusat Keamanan Akun TokoNusantara</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs space-y-2">
                <p class="font-semibold"><?= e($message) ?></p>
                <?php if ($resetMeta): ?>
                    <div class="pt-2 border-t border-emerald-200 text-[11px] text-emerald-700 font-mono space-y-0.5">
                        <p>Ref User ID : #<?= $resetMeta['account_id'] ?></p>
                        <p>Waktu Server: <?= e($resetMeta['issued_wib']) ?> (Unix: <?= $resetMeta['issued_unix'] ?>)</p>
                        <p>Format Link : /forgot-password.php?token=&lt;reset_token&gt;</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-5 bg-red-50 border border-red-200 text-red-700 p-3.5 rounded-xl text-xs font-medium">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($tokenParam !== ''): ?>
            <form method="POST" action="/forgot-password.php" class="space-y-4">
                <input type="hidden" name="action" value="confirm_reset">
                <input type="hidden" name="token" value="<?= e($tokenParam) ?>">

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Token Pemulihan</label>
                    <input type="text" value="<?= e($tokenParam) ?>" readonly
                           class="w-full px-4 py-2 text-xs font-mono bg-gray-100 border border-gray-200 rounded-xl text-gray-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi Baru</label>
                    <input type="password" name="new_password" required minlength="6" placeholder="Masukkan kata sandi baru"
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        <?php else: ?>
            <form method="POST" action="/forgot-password.php" class="space-y-4">
                <input type="hidden" name="action" value="request_reset">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Email Akun Terdaftar</label>
                    <input type="email" name="email" required placeholder="Masukkan alamat email Anda"
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition">
                    Kirim Tautan Pemulihan
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-between text-xs">
            <a href="/login.php" class="text-emerald-600 font-bold hover:underline">&larr; Kembali ke Halaman Masuk</a>
            <a href="/forgot-password.php?token=" class="text-gray-400 hover:text-gray-600">Punya Token?</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
