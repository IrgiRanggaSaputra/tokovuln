<?php
// Internal Microservice (Metadata & Settlement Vault) - Not exposed outside Docker network
header('Content-Type: application/json; charset=utf-8');

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($uri === '/health') {
    echo json_encode(['status' => 'healthy', 'service' => 'tokonusantara-internal-vault']);
    exit;
}

if ($uri === '/credentials' || $uri === '/api/v1/secrets') {
    echo json_encode([
        'service' => 'TokoNusantara Internal Config & Settlement API',
        'environment' => 'production-internal',
        'nusapay_merchant_key' => 'NP-LIVE-MERCHANT-88291044-SECRET',
        'nusapay_webhook_hmac' => 'nusapay_hmac_prod_9f8e7d6c5b4a',
        'redis_internal_dsn' => 'redis://:InternalRedis2026@172.28.0.15:6379/0',
        'admin_emergency_token' => 'ADM-BYPASS-TOKEN-7741902',
        'flag_hint' => 'SSRF_INTERNAL_SERVICE_REACHED_SUCCESSFULLY'
    ], JSON_PRETTY_PRINT);
    exit;
}

echo json_encode([
    'service' => 'tokonusantara-internal-service',
    'version' => '2.4.1-internal',
    'notice' => 'RESTRICTED INTERNAL NETWORK ONLY (172.x.x.x / internal-service)',
    'endpoints' => [
        '/health',
        '/credentials',
        '/api/v1/secrets'
    ],
    'node_metadata' => [
        'region' => 'id-jkt-1',
        'cluster' => 'tn-prod-core',
        'internal_ip' => $_SERVER['SERVER_ADDR'] ?? '172.18.0.3'
    ]
], JSON_PRETTY_PRINT);
