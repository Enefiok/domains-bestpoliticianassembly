<?php
declare(strict_types=1);

// Flutterwave sends the browser back here after checkout.
// Nothing in the URL is trusted: the payment is verified with Flutterwave's API by tx_ref.
// flw-webhook.php does the same check as a backup, and both are safe to run together
// (compProcessPayment is idempotent).

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$txRef  = (isset($_GET['tx_ref']) && is_string($_GET['tx_ref'])) ? $_GET['tx_ref'] : '';
$status = (isset($_GET['status']) && is_string($_GET['status'])) ? $_GET['status'] : '';

if (strpos($txRef, 'CITY-') === 0) {
    header('Location: city-callback.php?' . http_build_query(['tx_ref' => $txRef, 'status' => $status]));
    exit;
}

if (!compValidTxRef($txRef)) {
    compFail('Unknown payment reference.', 'index.html', 400, 'Go to the home page');
}

$env = loadEnv(envPath());
foreach (['SMTP_HOST', 'SMTP_USER', 'SMTP_PASS', 'SITE_URL', 'FLW_SECRET_KEY'] as $required) {
    if (empty($env[$required])) {
        error_log("flw-callback.php: missing $required in .env");
        compFail('The payment system is not configured yet. Please contact the organizers.', 'index.html', 500, 'Go to the home page');
    }
}

try {
    $pdo   = getDb($env);
    $found = compFindByTxRef($pdo, $txRef);
} catch (Throwable $e) {
    error_log('flw-callback.php (database): ' . $e->getMessage());
    compFail('We could not check your payment right now. If you were charged, you will receive an email shortly.', 'index.html', 500, 'Go to the home page');
}

if (!$found) {
    compFail('Unknown payment reference.', 'index.html', 400, 'Go to the home page');
}

$isApplication = $found['type'] === 'app';
$thankYou      = $isApplication ? 'competition-thank-you.php' : 'vote-thank-you.php';
$retryUrl      = $isApplication ? 'competition.html' : 'vote.php?c=' . rawurlencode($found['code']);

if ($status === 'cancelled') {
    compFail('The payment was cancelled and you have not been charged.', $retryUrl, 200, 'Try again');
}

// Verify and finalize. If it cannot be confirmed yet (for example the bank is slow),
// the thank-you page says so and the webhook will finish the job.
try {
    compProcessPayment($pdo, $env, $txRef);
} catch (Throwable $e) {
    error_log('flw-callback.php (process): ' . $e->getMessage());
}

header('Location: ' . $thankYou . '?t=' . rawurlencode($txRef));
exit;