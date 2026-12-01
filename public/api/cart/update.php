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

$action = $input['action'] ?? 'update';
$cartId = (int) ($input['cart_id'] ?? 0);

if ($action === 'remove') {
    $del = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $del->execute([$cartId, $currentUser['id']]);
    echo json_encode(['success' => true, 'message' => 'Barang dihapus dari keranjang.']);
    exit;
}

if (!isset($input['qty'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parameter qty wajib diisi.']);
    exit;
}

$qty = (int) $input['qty'];

if ($qty === 0) {
    $del = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $del->execute([$cartId, $currentUser['id']]);
    echo json_encode(['success' => true, 'message' => 'Barang dihapus dari keranjang.']);
    exit;
}

// VULN-ID: 12 - Negative Quantity Manipulation (server tidak memvalidasi $qty > 0 sehingga nilai negatif diterima)
$upd = $pdo->prepare("UPDATE cart_items SET qty = ? WHERE id = ? AND user_id = ?");
$upd->execute([$qty, $cartId, $currentUser['id']]);

// Hitung ulang ringkasan keranjang
$sumStmt = $pdo->prepare("
    SELECT COALESCE(SUM(ci.qty * p.price), 0) AS subtotal
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = ?
");
$sumStmt->execute([$currentUser['id']]);
$newSubtotal = (float) $sumStmt->fetchColumn();

echo json_encode([
    'success'            => true,
    'message'            => 'Kuantitas keranjang diperbarui.',
    'cart_id'            => $cartId,
    'qty'                => $qty,
    'subtotal'           => $newSubtotal,
    'subtotal_formatted' => format_rupiah($newSubtotal),
]);
