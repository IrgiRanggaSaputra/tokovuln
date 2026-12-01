<?php
$adminNav = 'users';
$adminTitle = 'Manajemen Pengguna, Verifikasi Toko & Voucher Global';
require_once __DIR__ . '/../../src/views/admin_layout.php';

$notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'update_store_badge') {
        $storeId = (int) ($_POST['store_id'] ?? 0);
        $badge = $_POST['badge'] ?? 'Regular';
        if (in_array($badge, ['Regular', 'Power Merchant', 'Official Store'], true)) {
            $pdo->prepare("UPDATE stores SET badge = ?, is_verified = 1 WHERE id = ?")->execute([$badge, $storeId]);
            $notice = 'Status lencana toko berhasil diperbarui.';
        }
    } elseif ($act === 'add_voucher') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $title = trim($_POST['title'] ?? '');
        $dtype = $_POST['discount_type'] === 'percent' ? 'percent' : 'fixed';
        $dval = (float) ($_POST['discount_value'] ?? 0);
        $minP = (float) ($_POST['min_purchase'] ?? 0);
        $quota = (int) ($_POST['quota'] ?? 10);

        if ($code !== '' && $dval > 0) {
            $ins = $pdo->prepare("
                INSERT INTO vouchers (code, title, discount_type, discount_value, max_discount, min_purchase, quota, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE quota = VALUES(quota), discount_value = VALUES(discount_value), is_active = 1
            ");
            $ins->execute([$code, $title ?: "Promo {$code}", $dtype, $dval, $dval, $minP, $quota]);
            $notice = "Kode voucher {$code} berhasil disimpan dengan kuota {$quota}.";
        }
    }
}

$users = $pdo->query("SELECT id, name, email, phone, city, role, is_seller, wallet_balance, created_at FROM users ORDER BY id ASC")->fetchAll();
$stores = $pdo->query("SELECT s.*, u.email AS owner_email FROM stores s JOIN users u ON s.user_id = u.id ORDER BY s.id ASC")->fetchAll();
$vouchers = $pdo->query("SELECT * FROM vouchers ORDER BY id ASC")->fetchAll();
?>

<?php if ($notice): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-bold">
        <?= e($notice) ?>
    </div>
<?php endif; ?>

<!-- Verifikasi Toko -->
<section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100">
        <h2 class="text-sm font-extrabold text-gray-800">Verifikasi Mitra Toko (Official Store / Power Merchant)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                <tr>
                    <th class="px-5 py-3 text-left font-extrabold">Nama Toko</th>
                    <th class="px-5 py-3 text-left font-extrabold">Pemilik</th>
                    <th class="px-5 py-3 text-left font-extrabold">Kota</th>
                    <th class="px-5 py-3 text-right font-extrabold">Saldo Toko</th>
                    <th class="px-5 py-3 text-right font-extrabold">Status Tier</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($stores as $st): ?>
                    <tr>
                        <td class="px-5 py-3.5 font-extrabold text-gray-900"><?= e($st['store_name']) ?></td>
                        <td class="px-5 py-3.5 text-gray-600"><?= e($st['owner_email']) ?></td>
                        <td class="px-5 py-3.5 text-gray-600"><?= e($st['city']) ?></td>
                        <td class="px-5 py-3.5 text-right font-bold text-emerald-700"><?= format_rupiah($st['balance']) ?></td>
                        <td class="px-5 py-3.5 text-right">
                            <form method="POST" action="/admin/users.php" class="inline-flex items-center gap-2">
                                <input type="hidden" name="action" value="update_store_badge">
                                <input type="hidden" name="store_id" value="<?= (int) $st['id'] ?>">
                                <select name="badge" class="px-2.5 py-1.5 rounded-lg border border-gray-300 bg-gray-50 font-bold text-xs">
                                    <?php foreach (['Regular', 'Power Merchant', 'Official Store'] as $bOpt): ?>
                                        <option value="<?= $bOpt ?>" <?= $st['badge'] === $bOpt ? 'selected' : '' ?>><?= $bOpt ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold">Ubah</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Manajemen Voucher Global -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
        <h2 class="text-sm font-extrabold text-gray-800">Tambah / Isi Ulang Voucher Global</h2>
        <form method="POST" action="/admin/users.php" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="add_voucher">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Kode Voucher</label>
                    <input type="text" name="code" required placeholder="SERBU100K"
                           class="w-full px-3 py-2 uppercase font-mono bg-gray-50 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Kuota Klaim</label>
                    <input type="number" name="quota" required value="5"
                           class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-gray-700 mb-1">Judul Promo</label>
                <input type="text" name="title" placeholder="Diskon Belanja Nasional"
                       class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Tipe</label>
                    <select name="discount_type" class="w-full px-2.5 py-2 bg-gray-50 border border-gray-300 rounded-xl">
                        <option value="fixed">Nominal (Rp)</option>
                        <option value="percent">Persen (%)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Nilai Diskon</label>
                    <input type="number" name="discount_value" required value="100000"
                           class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Min. Belanja</label>
                    <input type="number" name="min_purchase" value="150000"
                           class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white font-bold">Simpan Voucher</button>
        </form>
    </div>

    <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h2 class="text-sm font-extrabold text-gray-800">Daftar Voucher Promo Global</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-3 text-left font-extrabold">Kode</th>
                        <th class="px-4 py-3 text-left font-extrabold">Potongan</th>
                        <th class="px-4 py-3 text-right font-extrabold">Min. Belanja</th>
                        <th class="px-4 py-3 text-center font-extrabold">Sisa Kuota</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($vouchers as $vc): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-extrabold text-emerald-700"><?= e($vc['code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-gray-800">
                                <?= $vc['discount_type'] === 'percent' ? ((float) $vc['discount_value'] . '%') : format_rupiah($vc['discount_value']) ?>
                            </td>
                            <td class="px-4 py-3 text-right text-gray-600"><?= format_rupiah($vc['min_purchase']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full font-extrabold <?= (int) $vc['quota'] <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                    <?= (int) $vc['quota'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Daftar Pengguna -->
<section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100">
        <h2 class="text-sm font-extrabold text-gray-800">Direktori Pengguna Platform (<?= count($users) ?>)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase text-[11px]">
                <tr>
                    <th class="px-5 py-3 text-left font-extrabold">ID</th>
                    <th class="px-5 py-3 text-left font-extrabold">Nama &amp; Email</th>
                    <th class="px-5 py-3 text-left font-extrabold">Kota</th>
                    <th class="px-5 py-3 text-center font-extrabold">Role</th>
                    <th class="px-5 py-3 text-right font-extrabold">Saldo Dompet</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="px-5 py-3 font-mono text-gray-500">#<?= (int) $u['id'] ?></td>
                        <td class="px-5 py-3">
                            <p class="font-bold text-gray-900"><?= e($u['name']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= e($u['email']) ?></p>
                        </td>
                        <td class="px-5 py-3 text-gray-600"><?= e($u['city']) ?></td>
                        <td class="px-5 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-slate-100 text-slate-700">
                                <?= e($u['role']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right font-bold text-gray-800"><?= format_rupiah($u['wallet_balance']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_admin_footer(); ?>
