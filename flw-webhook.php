<?php
declare(strict_types=1);

// Flutterwave calls this URL by itself (server to server) when a payment completes.
// It is the backup for people who close the browser before flw-callback.php runs.
// Set the same secret hash in the Flutterwave dashboard and as FLW_SECRET_HASH in .env.
// Webhook URL to enter in the dashboard: https://YOURSITE/flw-webhook.php

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=UTF-8');

$env  = loadEnv(envPath());
$hash = (string)($env['FLW_SECRET_HASH'] ?? '');
$sent = (string)($_SERVER['HTTP_VERIF_HASH'] ?? '');

// Wrong or missing hash: not from Flutterwave
if ($hash === '' || $sent === '' || !hash_equals($hash, $sent)) {
    http_response_code(401);
    exit('Unauthorized');
}

$payload = json_decode((string)file_get_contents('php://input'), true);
$txRef   = is_array($payload) ? (string)($payload['data']['tx_ref'] ?? '') : '';

// City page payments (CITY- references)
if (preg_match('/^CITY-[a-f0-9]{16}$/', $txRef)) {
    try {
        require_once __DIR__ . '/city-finalize.php';
        http_response_code(200);
        echo cityFinalize(getDb($env), $env, $txRef);
    } catch (Throwable $e) {
        error_log('flw-webhook.php (city): ' . $e->getMessage());
        http_response_code(500);
        echo 'Error';
    }
    exit;
}

// Not a payment we know how to handle: answer 200 so Flutterwave stops retrying
if (!compValidTxRef($txRef)) {
    http_response_code(200);
    exit('Ignored');
}

try {
    $pdo = getDb($env);
    // Even with a valid hash, the payment is re-verified through the API before anything changes
    $result = compProcessPayment($pdo, $env, $txRef);
    http_response_code(200);
    echo $result;
} catch (Throwable $e) {
    error_log('flw-webhook.php: ' . $e->getMessage());
    // 500 makes Flutterwave retry later
    http_response_code(500);
    echo 'Error';
}