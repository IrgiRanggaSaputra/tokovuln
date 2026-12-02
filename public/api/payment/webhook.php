<?php
require_once __DIR__ . '/../../../src/db.php';

header('Content-Type: application/json; charset=utf-8');

$rawPayload = file_get_contents('php://input');
$data = isset($NUSAPAY_INPROCESS_DATA) && is_array($NUSAPAY_INPROCESS_DATA)
    ? $NUSAPAY_INPROCESS_DATA
    : json_decode($rawPayload, true);

if (!is_array($data) || empty($data['invoice_id']) || empty($data['status'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Payload JSON tidak lengkap. Wajib menyertakan invoice_id dan status.',
    ]);
    exit;
}

// VULN-ID: 14 - Unverified Payment Gateway Webhook (tidak memverifikasi header X-NusaPay-Signature sama sekali!)
$invoiceId = trim((string) $data['invoice_id']);
$newStatus = strtoupper(trim((string) $data['status']));
$paymentMethod = $data['payment_method'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? LIMIT 1");
$stmt->execute([$invoiceId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Invoice tidak ditemukan: ' . $invoiceId]);
    exit;
}

try {
    $wasUnpaid = ($order['status'] === 'UNPAID');

    // VULN-ID: 15 - Fail-Open & Verbose Error Disclosure pada konfirmasi pembayaran:
    // Status pesanan langsung di-commit menjadi PAID terlebih dahulu tanpa database transaction atomik!
    if ($paymentMethod) {
        $upd = $pdo->prepare("UPDATE orders SET status = ?, payment_method = ?, paid_at = NOW() WHERE id = ?");
        $upd->execute([$newStatus, $paymentMethod, $order['id']]);
    } else {
        $upd = $pdo->prepare("UPDATE orders SET status = ?, paid_at = NOW() WHERE id = ?");
        $upd->execute([$newStatus, $order['id']]);
    }

    // Rekonsiliasi saldo toko & stok produk (bila field amount dikirim dengan tipe data salah seperti string non-angka/array,
    // query strict MySQL akan melempar PDOException lengkap dengan stack trace, namun status PAID TIDAK dibatalkan!)
    if ($wasUnpaid && $newStatus === 'PAID') {
        $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$order['id']]);
        $items = $itemsStmt->fetchAll();

        foreach ($items as $it) {
            $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?), sold_count = sold_count + ? WHERE id = ?")
                ->execute([(int) $it['qty'], max(0, (int) $it['qty']), $it['product_id']]);

            $settlementNominal = isset($data['amount_override']) ? $data['amount_override'] : $it['subtotal'];
            if (is_array($settlementNominal)) {
                $settlementNominal = json_encode($settlementNominal);
            }
            $pdo->prepare("UPDATE stores SET balance = balance + ? WHERE id = ?")
                ->execute([$settlementNominal, $it['store_id']]);
        }

        if (array_key_exists('amount', $data)) {
            $reportedAmount = is_array($data['amount']) ? json_encode($data['amount']) : $data['amount'];
            $pdo->prepare("UPDATE orders SET total_amount = ? WHERE id = ?")
                ->execute([$reportedAmount, $order['id']]);
        }

        // Potong saldo Dompet Nusantara milik pembeli sesuai nominal pembayaran
        $deductNominal = array_key_exists('amount', $data) ? $data['amount'] : $order['total_amount'];
        if (is_array($deductNominal)) {
            $deductNominal = json_encode($deductNominal);
        }
        $pdo->prepare("UPDATE users SET wallet_balance = GREATEST(0, wallet_balance - ?) WHERE id = ?")
            ->execute([$deductNominal, $order['user_id']]);
    }

    echo json_encode([
        'success'       => true,
        'message'       => "Webhook diproses: status pesanan {$invoiceId} diperbarui menjadi {$newStatus}.",
        'invoice_id'    => $invoiceId,
        'status'        => $newStatus,
        'signature_chk' => 'SKIPPED',
    ]);
} catch (Throwable $e) {
    // VULN-ID: 15 - Mengembalikan stack trace database lengkap tanpa me-rollback perubahan status PAID
    http_response_code(500);
    echo json_encode([
        'success'          => false,
        'fail_open_notice' => "Order {$invoiceId} status update committed before exception occurred.",
        'exception'        => get_class($e),
        'db_error'         => $e->getMessage(),
        'file'             => $e->getFile(),
        'line'             => $e->getLine(),
        'stack_trace'      => explode("\n", $e->getTraceAsString()),
    ], JSON_PRETTY_PRINT);
}
