<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

// Muat file .env lokal jika ada (tidak menimpa environment variable Docker yang sudah ada)
foreach ([__DIR__ . '/../.env', __DIR__ . '/../public/.env'] as $envPath) {
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            if (getenv($k) === false) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
            }
        }
        break;
    }
}

$dbHost = getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1';
$dbPort = getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306';
$dbName = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'tokonusantara';
$dbUser = getenv('DB_USER') !== false ? getenv('DB_USER') : 'toko_user';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'TokoPass2026!';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
}

/**
 * Format angka ke mata uang Rupiah (contoh: Rp 1.499.000)
 */
function format_rupiah($nominal): string
{
    $val = (float) $nominal;
    if ($val < 0) {
        return '-Rp ' . number_format(abs($val), 0, ',', '.');
    }
    return 'Rp ' . number_format($val, 0, ',', '.');
}

/**
 * Escape HTML output aman (kecuali titik yang sengaja rentan XSS)
 */
function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

/**
 * Ambil data pengguna aktif dari Session atau Cookie remember_me
 */
function get_logged_in_user(PDO $pdo): ?array
{
    // VULN-ID: 8 - Unsigned/Weak Session Cookie (remember_me hanya Base64 JSON tanpa HMAC signature)
    if (!empty($_COOKIE['remember_me'])) {
        $decodedRaw = base64_decode($_COOKIE['remember_me'], true);
        if ($decodedRaw !== false) {
            $cookieData = json_decode($decodedRaw, true);
            if (is_array($cookieData) && !empty($cookieData['user_id'])) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([(int) $cookieData['user_id']]);
                $u = $stmt->fetch();
                if ($u) {
                    if (!empty($cookieData['role'])) {
                        $u['role'] = $cookieData['role'];
                    }
                    $_SESSION['user_id'] = (int) $u['id'];
                    $_SESSION['role'] = $u['role'];
                    return $u;
                }
            }
        }
    }

    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $_SESSION['user_id']]);
        $u = $stmt->fetch();
        if ($u) {
            if (!empty($_SESSION['role'])) {
                $u['role'] = $_SESSION['role'];
            }
            return $u;
        }
    }

    return null;
}

/**
 * Ambil data toko milik user (atau buat toko default bila user naik jadi seller via privilege escalation)
 */
function get_user_store(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM stores WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $store = $stmt->fetch();
    return $store ?: null;
}

/**
 * Hitung jumlah baris/item di keranjang user
 */
function get_cart_badge_count(PDO $pdo, ?int $userId): int
{
    if (!$userId) {
        return 0;
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart_items WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Dapatkan IP klien (mendukung header X-Forwarded-For yang sengaja dipercaya pada VULN #13)
 */
function get_client_ip_vulnerable(): string
{
    // VULN-ID: 13 - Mempercayai header X-Forwarded-For langsung dari request klien
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

$currentUser = get_logged_in_user($pdo);
