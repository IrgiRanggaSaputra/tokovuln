<?php
require_once __DIR__ . '/../src/db.php';

if ($currentUser) {
    header('Location: /index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? 'Jakarta Selatan');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'Mohon lengkapi nama, email valid, dan kata sandi minimal 6 karakter.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'Alamat email sudah terdaftar. Silakan masuk.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $otp = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $ins = $pdo->prepare("
                INSERT INTO users (name, email, password, phone, address, city, role, is_seller, wallet_balance, otp_code)
                VALUES (?, ?, ?, ?, ?, ?, 'customer', 0, 0.00, ?)
            ");
            $ins->execute([$name, $email, $hash, $phone, $address, $city, $otp]);
            $newId = (int) $pdo->lastInsertId();

            $_SESSION['user_id'] = $newId;
            $_SESSION['role'] = 'customer';
            header('Location: /index.php');
            exit;
        }
    }
}

$pageTitle = 'Daftar Akun Baru';
require_once __DIR__ . '/../src/views/header.php';
?>

<div class="max-w-xl mx-auto px-4 py-10">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-7 md:p-9">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-extrabold text-gray-900">Daftar Akun TokoNusantara</h1>
            <p class="text-xs text-gray-500 mt-1">Sudah punya akun? <a href="/login.php" class="text-emerald-600 font-bold hover:underline">Masuk di sini</a></p>
        </div>

        <?php if ($error): ?>
            <div class="mb-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs font-medium">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/register.php" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" required placeholder="Contoh: Rina Maharani"
                       class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Email</label>
                    <input type="email" name="email" required placeholder="rina@email.com"
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nomor Handphone</label>
                    <input type="text" name="phone" required placeholder="0812xxxxxxxx"
                           class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Kota Domisili</label>
                <select name="city" class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
                    <option value="Jakarta Selatan">Jakarta Selatan</option>
                    <option value="Bandung">Bandung</option>
                    <option value="Surabaya">Surabaya</option>
                    <option value="Yogyakarta">Yogyakarta</option>
                    <option value="Depok">Depok</option>
                    <option value="Semarang">Semarang</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Lengkap Pengiriman</label>
                <textarea name="address" rows="2" required placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan..."
                          class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm">
                Buat Akun Sekarang
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../src/views/footer.php'; ?>
