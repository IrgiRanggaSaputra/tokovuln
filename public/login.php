<?php
require_once __DIR__ . '/../src/db.php';

if ($currentUser) {
    $redir = $_GET['redirect'] ?? '/index.php';
    header('Location: ' . $redir);
    exit;
}

$error = null;
$info = null;
$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginMode = $_POST['login_mode'] ?? 'password';

    if ($loginMode === 'seller_otp') {
        // Login cepat penjual dengan 4-digit OTP (mendukung pengujian VULN #13 saat login penjual)
        $email = trim($_POST['email'] ?? '');
        $otpInput = trim($_POST['otp_code'] ?? '');
        $clientIp = get_client_ip_vulnerable();

        $uStmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $uStmt->execute([$email]);
        $targetUser = $uStmt->fetch();

        if (!$targetUser) {
            $error = 'Email penjual tidak ditemukan.';
        } else {
            // VULN-ID: 13 - Rate limit percobaan OTP 4-digit hanya mengandalkan IP dari X-Forwarded-For
            $logStmt = $pdo->prepare("SELECT * FROM otp_logs WHERE user_id = ? AND ip_address = ? AND action_type = 'seller_login' LIMIT 1");
            $logStmt->execute([$targetUser['id'], $clientIp]);
            $otpLog = $logStmt->fetch();

            if ($otpLog && $otpLog['attempts'] >= 3 && $otpLog['locked_until'] && strtotime($otpLog['locked_until']) > time()) {
                $error = "Terlalu banyak percobaan OTP gagal dari IP {$clientIp}. Coba lagi dalam 15 menit.";
            } elseif ($otpInput !== (string) $targetUser['otp_code']) {
                $attempts = ($otpLog['attempts'] ?? 0) + 1;
                $lockedUntil = $attempts >= 3 ? date('Y-m-d H:i:s', time() + 900) : null;
                $upStmt = $pdo->prepare("
                    INSERT INTO otp_logs (user_id, ip_address, action_type, attempts, locked_until)
                    VALUES (?, ?, 'seller_login', 1, NULL)
                    ON DUPLICATE KEY UPDATE attempts = ?, locked_until = ?
                ");
                $upStmt->execute([$targetUser['id'], $clientIp, $attempts, $lockedUntil]);
                $sisa = max(0, 3 - $attempts);
                $error = "Kode OTP tidak valid. Sisa percobaan untuk IP {$clientIp}: {$sisa}x.";
            } else {
                $pdo->prepare("DELETE FROM otp_logs WHERE user_id = ? AND ip_address = ? AND action_type = 'seller_login'")
                    ->execute([$targetUser['id'], $clientIp]);
                $_SESSION['user_id'] = (int) $targetUser['id'];
                $_SESSION['role'] = $targetUser['role'];
                header('Location: /seller/index.php');
                exit;
            }
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember_me']);

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['role'];

            if ($remember) {
                // VULN-ID: 8 - Cookie remember_me menyimpan JSON {user_id, email, role} hanya di-encode Base64 tanpa HMAC signature
                $cookiePayload = base64_encode(json_encode([
                    'user_id'   => (int) $user['id'],
                    'email'     => $user['email'],
                    'role'      => $user['role'],
                    'issued_at' => time(),
                ]));
                setcookie('remember_me', $cookiePayload, time() + (86400 * 30), '/', '', false, false);
            }

            if ($redirect !== '' && strpos($redirect, '/') === 0) {
                header('Location: ' . $redirect);
            } elseif ($user['role'] === 'admin') {
                header('Location: /admin/index.php');
            } elseif ($user['role'] === 'seller') {
                header('Location: /seller/index.php');
            } else {
                header('Location: /index.php');
            }
            exit;
        } else {
            $error = 'Email atau kata sandi yang Anda masukkan salah.';
        }
    }
}

$pageTitle = 'Masuk ke Akun';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-5xl mx-auto px-4 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
         x-data="{
            tab: 'password',
            email: '',
            password: '',
            fillDemo(e, p) {
                this.tab = 'password';
                this.email = e;
                this.password = p;
            }
         }">

        <!-- Left: Login Card (7 cols) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200 shadow-sm p-7 md:p-9">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900">Masuk ke TokoNusantara</h1>
                    <p class="text-xs text-gray-500 mt-1">Nikmati kemudahan belanja aman dari ribuan toko pilihan.</p>
                </div>
                <a href="/register.php" class="text-xs font-bold text-emerald-600 hover:underline">Daftar Baru</a>
            </div>

            <!-- Mode Switcher -->
            <div class="grid grid-cols-2 bg-gray-100 p-1 rounded-xl text-xs font-bold mb-6">
                <button type="button" @click="tab = 'password'"
                        :class="tab === 'password' ? 'bg-white text-emerald-700 shadow-sm' : 'text-gray-500'"
                        class="py-2 rounded-lg transition">
                    Email &amp; Kata Sandi
                </button>
                <button type="button" @click="tab = 'otp'"
                        :class="tab === 'otp' ? 'bg-white text-emerald-700 shadow-sm' : 'text-gray-500'"
                        class="py-2 rounded-lg transition">
                    Login Penjual via OTP 4-Digit
                </button>
            </div>

            <?php if ($error): ?>
                <div class="mb-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Standard Email/Password Form -->
            <form x-show="tab === 'password'" method="POST" action="/login.php" class="space-y-4">
                <input type="hidden" name="login_mode" value="password">
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Alamat Email</label>
                    <input type="email" name="email" x-model="email" required
                           placeholder="nama@email.com"
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-gray-700">Kata Sandi</label>
                        <a href="/forgot-password.php" class="text-xs font-semibold text-emerald-600 hover:underline">Lupa Kata Sandi?</a>
                    </div>
                    <input type="password" name="password" x-model="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2 text-xs text-gray-600 cursor-pointer select-none">
                        <input type="checkbox" name="remember_me" value="1" checked class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span>Ingat Saya di perangkat ini (30 hari)</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm">
                    Masuk Sekarang
                </button>
            </form>

            <!-- Seller 4-Digit OTP Form -->
            <form x-show="tab === 'otp'" x-cloak method="POST" action="/login.php" class="space-y-4">
                <input type="hidden" name="login_mode" value="seller_otp">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Email Terdaftar Mitra Penjual</label>
                    <input type="email" name="email" value="toko.elektronik@email.com" required
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Kode PIN / OTP 4-Digit Penjual</label>
                    <input type="text" name="otp_code" maxlength="4" pattern="[0-9]{4}" required
                           placeholder="Contoh: 0000"
                           class="w-full px-4 py-2.5 text-center tracking-[0.5em] font-extrabold text-lg bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                    <p class="text-[11px] text-gray-400 mt-1">Sistem keamanan membatasi maksimal 3x percobaan per alamat IP.</p>
                </div>
                <button type="submit"
                        class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm">
                    Verifikasi OTP &amp; Masuk Seller Center
                </button>
            </form>
        </div>

        <!-- Right: Akun Demo Pengujian (Hanya tampil di /login.php sesuai UI_UX_SPEC.md) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-emerald-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="key-round" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-gray-900">Akun Demo Pengujian</h2>
                    <p class="text-[11px] text-gray-500">Klik kartu akun di bawah untuk mengisi form otomatis</p>
                </div>
            </div>

            <div class="space-y-2.5 text-xs">
                <button type="button" @click="fillDemo('budi.santoso@email.com', 'Password123!')"
                        class="w-full text-left p-3 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-gray-800 group-hover:text-emerald-700">Pembeli 1 (Budi Santoso)</span>
                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-bold">customer</span>
                    </div>
                    <p class="font-mono text-gray-600 mt-1">budi.santoso@email.com</p>
                    <p class="font-mono text-gray-400">Password123!</p>
                </button>

                <button type="button" @click="fillDemo('siti.aisyah@email.com', 'Password123!')"
                        class="w-full text-left p-3 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-gray-800 group-hover:text-emerald-700">Pembeli 2 (Siti Aisyah Putri)</span>
                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-bold">customer</span>
                    </div>
                    <p class="font-mono text-gray-600 mt-1">siti.aisyah@email.com</p>
                    <p class="font-mono text-gray-400">Password123!</p>
                </button>

                <button type="button" @click="fillDemo('toko.elektronik@email.com', 'Seller123!')"
                        class="w-full text-left p-3 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-gray-800 group-hover:text-emerald-700">Penjual 1 (Nusantara Gadget Official)</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">seller</span>
                    </div>
                    <p class="font-mono text-gray-600 mt-1">toko.elektronik@email.com</p>
                    <p class="font-mono text-gray-400">Seller123!</p>
                </button>

                <button type="button" @click="fillDemo('fashion.bandung@email.com', 'Seller123!')"
                        class="w-full text-left p-3 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-gray-800 group-hover:text-emerald-700">Penjual 2 (Karya Mode Bandung)</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">seller</span>
                    </div>
                    <p class="font-mono text-gray-600 mt-1">fashion.bandung@email.com</p>
                    <p class="font-mono text-gray-400">Seller123!</p>
                </button>

                <button type="button" @click="fillDemo('admin@tokonusantara.local', 'AdminSuper2026!')"
                        class="w-full text-left p-3 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-gray-800 group-hover:text-emerald-700">Admin 1 (Administrator Utama)</span>
                        <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-bold">admin</span>
                    </div>
                    <p class="font-mono text-gray-600 mt-1">admin@tokonusantara.local</p>
                    <p class="font-mono text-gray-400">AdminSuper2026!</p>
                </button>

                <button type="button" @click="fillDemo('moderator@tokonusantara.local', 'AdminSuper2026!')"
                        class="w-full text-left p-3 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-gray-800 group-hover:text-emerald-700">Admin 2 (Moderator Konten)</span>
                        <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-bold">admin</span>
                    </div>
                    <p class="font-mono text-gray-600 mt-1">moderator@tokonusantara.local</p>
                    <p class="font-mono text-gray-400">AdminSuper2026!</p>
                </button>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
