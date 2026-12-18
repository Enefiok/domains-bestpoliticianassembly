<?php
declare(strict_types=1);
define('APP_MAIL', true);
require __DIR__ . '/competition-lib.php';
require_once __DIR__ . '/lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$txRef  = (isset($_GET['tx_ref']) && is_string($_GET['tx_ref'])) ? $_GET['tx_ref'] : '';
$status = (isset($_GET['status']) && is_string($_GET['status'])) ? $_GET['status'] : '';
if (!preg_match('/^CITY-[a-f0-9]{16}$/', $txRef)) compFail('Unknown payment reference.', 'index.html', 400, 'Go to the home page');
if ($status === 'cancelled') compFail('The payment was cancelled and you have not been charged.', 'index.html', 200, 'Go to the home page');

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$paid = false; $row = null;

try {
    $env = loadEnv(envPath());
    $pdo = getDb($env);
    $st = $pdo->prepare('SELECT * FROM city_payments WHERE tx_ref = ?');
    $st->execute([$txRef]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) compFail('Unknown payment reference.', 'index.html', 400, 'Go to the home page');

    if ($row['status'] === 'paid') {
        $paid = true;
    } else {
        $flw = flwVerify($env, $txRef, (float)$row['amount']);
        if ($flw) {
            // Only the first request that flips pending -> paid sends the emails
            $up = $pdo->prepare("UPDATE city_payments SET status='paid', flw_id=?, paid_at=NOW() WHERE id=? AND status<>'paid'");
            $up->execute([(string)($flw['id'] ?? ''), $row['id']]);
            $paid = true;
            if ($up->rowCount() === 1) {
                $city = ucfirst((string)$row['city']);
                $amt  = number_format((float)$row['amount'], 2);
                try {
                    $m = makeMailer($env);
                    $m->addAddress($row['email'], $row['name']);
                    $m->isHTML(true);
                    $m->Subject = "Payment received - $city Assembly 2027";
                    $m->Body = '<p>Dear ' . $h($row['name']) . ',</p><p>Thank you. We have received your payment of <strong>$' . $amt . '</strong> for the ' . $h($city) . ' Assembly 2027 package ($' . $h($row['plan_price']) . '). Our team will contact you shortly with the next steps.</p><p>Reference: ' . $h($txRef) . '</p><p>Best Politicians Assembly</p>';
                    $m->AltBody = "Payment of \$$amt received for the $city Assembly 2027. Reference: $txRef";
                    $m->send();
                } catch (Throwable $e) { error_log('city-callback customer mail: ' . $e->getMessage()); }
                try {
                    $m = makeMailer($env);
                    $m->addAddress('info@bestpoliticianassembly.org');
                    $m->isHTML(true);
                    $m->Subject = "NEW PAYMENT: $city \$" . $row['plan_price'] . ' - ' . $row['name'];
                    $m->Body = '<p>' . $h($row['name']) . ' paid $' . $amt . ' (package $' . $h($row['plan_price']) . ') for ' . $h($city) . '.</p><p>Email: ' . $h($row['email']) . '<br>Phone: ' . $h($row['phone']) . '<br>Country: ' . $h($row['country']) . '<br>Reference: ' . $h($txRef) . '</p>';
                    $m->AltBody = "{$row['name']} paid \$$amt for $city (package \${$row['plan_price']}). {$row['email']} {$row['phone']} {$row['country']} $txRef";
                    $m->send();
                } catch (Throwable $e) { error_log('city-callback team mail: ' . $e->getMessage()); }
            }
        }
    }
} catch (Throwable $e) {
    error_log('city-callback.php: ' . $e->getMessage());
    compFail('We could not check your payment right now. If you were charged, please contact us with your reference ' . $txRef . '.', 'index.html', 500, 'Go to the home page');
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment - Best Politicians Assembly</title>
<style>body{font-family:Arial,sans-serif;background:#f3f4f6;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center}
.c{background:#fff;max-width:480px;margin:16px;padding:32px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.1);text-align:center}
h1{color:#1a3a6b;font-size:22px}a{display:inline-block;margin-top:16px;background:#1a3a6b;color:#fff;padding:10px 22px;border-radius:8px;text-decoration:none}</style></head>
<body><div class="c">
<?php if ($paid): ?>
<h1>Payment received</h1>
<p>Thank you, <?= $h($row['name']) ?>. We have emailed your confirmation and our team will contact you shortly.</p>
<p style="font-size:13px;color:#666">Reference: <?= $h($txRef) ?></p>
<?php else: ?>
<h1>Payment not confirmed yet</h1>
<p>We could not confirm your payment yet. If you were charged, please contact us with reference <?= $h($txRef) ?>.</p>
<?php endif; ?>
<a href="index.html">Back to home</a>
</div></body></html>