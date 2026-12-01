<?php
require_once __DIR__ . '/../../../src/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!$currentUser) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$jsonData = json_decode($rawBody, true);
$input = is_array($jsonData) ? $jsonData : $_POST;

if (empty($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tidak ada data profil yang dikirim.']);
    exit;
}

// VULN-ID: 2 - Privilege Escalation via Mass Assignment (tidak ada allowlist field, menerima role / is_seller / wallet_balance)
$blockedInternalCols = ['id', 'created_at'];
$setClauses = [];
$values = [];

foreach ($input as $field => $val) {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', (string) $field)) {
        continue;
    }
    if (in_array($field, $blockedInternalCols, true)) {
        continue;
    }
    if ($field === 'password' && $val !== '') {
        $val = password_hash((string) $val, PASSWORD_BCRYPT);
    }
    $setClauses[] = "`{$field}` = ?";
    $values[] = $val;
}

if (empty($setClauses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Field pembaruan tidak valid.']);
    exit;
}

$values[] = (int) $currentUser['id'];
$sql = "UPDATE users SET " . implode(', ', $setClauses) . " WHERE id = ?";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);

    // Muat ulang data terbaru
    $uStmt = $pdo->prepare("SELECT id, name, email, phone, address, city, role, is_seller, wallet_balance FROM users WHERE id = ?");
    $uStmt->execute([$currentUser['id']]);
    $updatedUser = $uStmt->fetch();

    $_SESSION['role'] = $updatedUser['role'];

    // Jika role menjadi seller atau is_seller = 1 dan belum punya toko, buatkan toko default agar Seller Center langsung aktif
    if (($updatedUser['role'] === 'seller' || (int) $updatedUser['is_seller'] === 1) && !get_user_store($pdo, (int) $updatedUser['id'])) {
        $slug = 'toko-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $updatedUser['name'])) . '-' . $updatedUser['id'];
        $insStore = $pdo->prepare("
            INSERT INTO stores (user_id, store_name, slug, city, badge, description, balance)
            VALUES (?, ?, ?, ?, 'Regular', 'Mitra penjual resmi di TokoNusantara.', 0.00)
        ");
        $insStore->execute([
            $updatedUser['id'],
            'Toko ' . $updatedUser['name'],
            $slug,
            $updatedUser['city'] ?: 'Jakarta Selatan'
        ]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Profil & alamat berhasil diperbarui.',
        'user'    => $updatedUser,
    ]);
} catch (PDOException $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal memperbarui profil: ' . $e->getMessage(),
    ]);
}
