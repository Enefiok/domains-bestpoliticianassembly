<?php
declare(strict_types=1);

// Used by flw-webhook.php: finishes a city payment if the customer never returned to the site.
if (!defined('APP_MAIL')) { http_response_code(403); exit; }
require_once __DIR__ . '/lib.php';

function cityFinalize(PDO $pdo, array $env, string $txRef): string
{
    $st = $pdo->prepare('SELECT * FROM city_payments WHERE tx_ref = ?');
    $st->execute([$txRef]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return 'unknown';
    if ($row['status'] === 'paid') return 'already paid';

    $flw = flwVerify($env, $txRef, (float)$row['amount']);
    if (!$flw) return 'not confirmed';

    // Only the first request that changes pending to paid sends the emails
    $up = $pdo->prepare("UPDATE city_payments SET status='paid', flw_id=?, paid_at=NOW() WHERE id=? AND status<>'paid'");
    $up->execute([(string)($flw['id'] ?? ''), $row['id']]);
    if ($up->rowCount() !== 1) return 'already paid';

    $h    = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $city = ucfirst((string)$row['city']);
    $amt  = number_format((float)$row['amount'], 2);

    try {
        $m = makeMailer($env);
        $m->addAddress($row['email'], $row['name']);
        $m->isHTML(true);
        $m->Subject = "Payment received - $city Assembly 2027";
        $m->Body    = '<p>Dear ' . $h($row['name']) . ',</p><p>Thank you. We have received your payment of <strong>$' . $amt . '</strong> for the ' . $h($city) . ' Assembly 2027 package ($' . $h($row['plan_price']) . '). Our team will contact you shortly with the next steps.</p><p>Reference: ' . $h($txRef) . '</p><p>Best Politicians Assembly</p>';
        $m->AltBody = "Payment of \$$amt received for the $city Assembly 2027. Reference: $txRef";
        $m->send();
    } catch (Throwable $e) { error_log('city-finalize customer mail: ' . $e->getMessage()); }

    try {
        $m = makeMailer($env);
        $m->addAddress('info@bestpoliticianassembly.org');
        $m->isHTML(true);
        $m->Subject = "NEW PAYMENT: $city \$" . $row['plan_price'] . ' - ' . $row['name'];
        $m->Body    = '<p>' . $h($row['name']) . ' paid $' . $amt . ' (package $' . $h($row['plan_price']) . ') for ' . $h($city) . '.</p><p>Email: ' . $h($row['email']) . '<br>Phone: ' . $h($row['phone']) . '<br>Country: ' . $h($row['country']) . '<br>Reference: ' . $h($txRef) . '</p>';
        $m->AltBody = "{$row['name']} paid \$$amt for $city (package \${$row['plan_price']}). {$row['email']} {$row['phone']} {$row['country']} $txRef";
        $m->send();
    } catch (Throwable $e) { error_log('city-finalize team mail: ' . $e->getMessage()); }

    return 'paid';
}