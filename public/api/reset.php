<?php
require_once __DIR__ . '/../../src/db.php';

header('Content-Type: application/json; charset=utf-8');

$expectedKey = getenv('LAB_RESET_KEY') ?: 'RESET-TOKO-2026';
$rawBody = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true);

$providedKey = $_GET['key']
    ?? $_POST['key']
    ?? ($jsonBody['key'] ?? null)
    ?? ($_SERVER['HTTP_X_RESET_KEY'] ?? '');

$isAdminSession = ($currentUser && ($currentUser['role'] ?? '') === 'admin');

if (!$isAdminSession && !hash_equals($expectedKey, (string) $providedKey)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Akses ditolak. Sertakan parameter key yang valid (?key=...) atau login sebagai Admin.',
    ], JSON_PRETTY_PRINT);
    exit;
}

$initSqlPath = __DIR__ . '/../../database/init.sql';
if (!is_file($initSqlPath)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'File database/init.sql tidak ditemukan.',
    ], JSON_PRETTY_PRINT);
    exit;
}

try {
    // 1. Parse dan eksekusi ulang seluruh statement di database/init.sql
    $sqlRaw = file_get_contents($initSqlPath);
    $lines = preg_split('/\R/', $sqlRaw);
    $cleanLines = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $cleanLines[] = $line;
    }
    $cleanSql = implode("\n", $cleanLines);
    $statements = preg_split('/;\s*(?=\r?\n|$)/', $cleanSql);

    $executedCount = 0;
    foreach ($statements as $stmtSql) {
        $stmtSql = trim($stmtSql);
        if ($stmtSql === '') {
            continue;
        }
        $pdo->exec($stmtSql);
        $executedCount++;
    }

    // 2. Bersihkan seluruh file unggahan/import di public/uploads/products/ (kecuali .gitkeep)
    $uploadDir = __DIR__ . '/../uploads/products';
    $deletedFiles = 0;
    if (is_dir($uploadDir)) {
        $files = scandir($uploadDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === '.gitkeep') {
                continue;
            }
            $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $file;
            if (is_file($fullPath) && @unlink($fullPath)) {
                $deletedFiles++;
            }
        }
    }

    echo json_encode([
        'success'             => true,
        'message'             => 'Seluruh database dan file unggahan lab TokoNusantara berhasil di-reset ke kondisi awal.',
        'sql_statements_run'  => $executedCount,
        'uploaded_files_wiped'=> $deletedFiles,
        'reset_at'            => date('Y-m-d H:i:s') . ' WIB',
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal melakukan reset lab: ' . $e->getMessage(),
    ], JSON_PRETTY_PRINT);
}
