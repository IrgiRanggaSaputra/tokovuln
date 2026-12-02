<?php
require_once __DIR__ . '/../../src/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

$invoiceId = trim($_POST['invoice_id'] ?? '');
$amount = $_POST['amount'] ?? 0;
$paymentChannel = trim($_POST['payment_channel'] ?? 'BCA Virtual Account');

if ($invoiceId === '') {
    header('Location: /index.php');
    exit;
}

// Pastikan saldo Dompet Nusantara pembeli mencukupi sebelum konfirmasi pembayaran
$ordChk = $pdo->prepare("
    SELECT o.total_amount, u.wallet_balance
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.order_code = ? AND o.status = 'UNPAID'
    LIMIT 1
");
$ordChk->execute([$invoiceId]);
$ordRow = $ordChk->fetch();
if ($ordRow && (float) $ordRow['wallet_balance'] < (float) $ordRow['total_amount']) {
    header('Location: /mock-pg/pay.php?invoice=' . urlencode($invoiceId) . '&err=insufficient_balance');
    exit;
}

$payloadArray = [
    'invoice_id'     => $invoiceId,
    'status'         => 'PAID',
    'amount'         => $amount,
    'payment_method' => $paymentChannel,
    'paid_at'        => date('Y-m-d H:i:s'),
    'pg_reference'   => 'NP-TX-' . strtoupper(bin2hex(random_bytes(4))),
];

$jsonBody = json_encode($payloadArray);
$secret = getenv('NUSAPAY_WEBHOOK_SECRET') ?: 'nusapay_hmac_prod_9f8e7d6c5b4a';
$signature = hash_hmac('sha256', $jsonBody, $secret);

$internalBase = getenv('INTERNAL_WEB_URL') ?: '';
$responseBody = false;
$httpCode = 200;

if (PHP_SAPI === 'cli-server' && $internalBase === '') {
    // Mode php -S single-thread lokal: jalankan handler webhook langsung agar tidak self-deadlock
    $NUSAPAY_INPROCESS_DATA = $payloadArray;
    ob_start();
    include __DIR__ . '/../api/payment/webhook.php';
    $responseBody = ob_get_clean();
    $httpCode = http_response_code() ?: 200;
} else {
    $baseTarget = $internalBase !== '' ? $internalBase : 'http://127.0.0.1';
    $webhookUrl = rtrim($baseTarget, '/') . '/api/payment/webhook.php';

    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $jsonBody,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-NusaPay-Signature: ' . $signature,
        ],
    ]);
    $responseBody = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
}

if ($httpCode >= 500) {
    // Tampilkan respons verbose error apa adanya jika terjadi kegagalan tipe data konfirmasi pembayaran (VULN #15)
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $responseBody;
    exit;
}

header('Location: /customer/invoice.php?order_id=' . urlencode($invoiceId) . '&paid=1');
exit;
