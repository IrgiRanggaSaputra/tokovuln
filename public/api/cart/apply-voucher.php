<?php
require_once __DIR__ . '/../../../src/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!$currentUser) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$raw = file_get_contents('php://input');
$json = json_decode($raw, true);
$input = is_array($json) ? $json : $_POST;

$action = $input['action'] ?? 'apply';

if ($action === 'reset') {
    $pdo->prepare("DELETE FROM voucher_claims WHERE user_id = ? AND is_used = 0")->execute([$currentUser['id']]);
    echo json_encode(['success' => true, 'message' => 'Voucher pada keranjang dibatalkan.']);
    exit;
}

$code = strtoupper(trim($input['code'] ?? ''));
if ($code === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Masukkan kode voucher promo.']);
    exit;
}

// Hitung subtotal keranjang saat ini
$subStmt = $pdo->prepare("
    SELECT COALESCE(SUM(ci.qty * p.price), 0)
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = ?
");
$subStmt->execute([$currentUser['id']]);
$subtotal = (float) $subStmt->fetchColumn();

// VULN-ID: 11 - Race Condition pada Klaim Voucher (tanpa transaksi database dan tanpa SELECT ... FOR UPDATE)
$vStmt = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? AND is_active = 1 AND expires_at > NOW() LIMIT 1");
$vStmt->execute([$code]);
$voucher = $vStmt->fetch();

if (!$voucher) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Kode voucher tidak ditemukan atau sudah berakhir.']);
    exit;
}

if ((int) $voucher['quota'] <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Maaf, kuota voucher ' . $code . ' sudah habis!']);
    exit;
}

if ($subtotal < (float) $voucher['min_purchase']) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Minimal belanja untuk voucher ini adalah ' . format_rupiah($voucher['min_purchase']),
    ]);
    exit;
}

// Jeda verifikasi kelayakan promo (memperlebar race window saat request paralel masuk bersamaan)
usleep(150000);

$discount = 0.0;
if ($voucher['discount_type'] === 'percent') {
    $discount = $subtotal * ((float) $voucher['discount_value'] / 100.0);
    if (!empty($voucher['max_discount']) && $discount > (float) $voucher['max_discount']) {
        $discount = (float) $voucher['max_discount'];
    }
} else {
    $discount = (float) $voucher['discount_value'];
}

// Simpan klaim & kurangi kuota tanpa row-level locking
$insClaim = $pdo->prepare("INSERT INTO voucher_claims (voucher_id, user_id, discount_amount, is_used) VALUES (?, ?, ?, 0)");
$insClaim->execute([$voucher['id'], $currentUser['id'], $discount]);

$updQuota = $pdo->prepare("UPDATE vouchers SET quota = quota - 1 WHERE id = ?");
$updQuota->execute([$voucher['id']]);

$totDiscountStmt = $pdo->prepare("SELECT COALESCE(SUM(discount_amount), 0) FROM voucher_claims WHERE user_id = ? AND is_used = 0");
$totDiscountStmt->execute([$currentUser['id']]);
$totalDiscount = (float) $totDiscountStmt->fetchColumn();

echo json_encode([
    'success'                  => true,
    'message'                  => "Voucher {$code} berhasil diterapkan! Potongan " . format_rupiah($discount),
    'voucher_code'             => $code,
    'discount_added'           => $discount,
    'total_discount'           => $totalDiscount,
    'total_discount_formatted' => format_rupiah($totalDiscount),
    'remaining_quota'          => (int) $voucher['quota'] - 1,
]);
