<?php
declare(strict_types=1);
define('APP_MAIL', true);
require __DIR__ . '/competition-lib.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function cityOut(array $d, int $c = 200): void { http_response_code($c); echo json_encode($d); exit; }

// Server-side price list: only these amounts and cities are accepted
const CITY_PLANS  = [125, 250, 299, 300, 399, 599, 699];
const CITY_NAMES  = ['bangkok' => 'Bangkok', 'warsaw' => 'Warsaw', 'belgrade' => 'Belgrade', 'bucharest' => 'Bucharest', 'brussels' => 'Brussels'];

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') cityOut(['error' => 'Invalid request.'], 405);
if (!compSameOrigin()) cityOut(['error' => 'Invalid request.'], 403);

$city   = strtolower(trim((string)($_POST['city'] ?? '')));
$plan   = (int)($_POST['plan'] ?? 0);
$name   = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 120));
$email  = trim(mb_substr((string)($_POST['email'] ?? ''), 0, 160));
$phone  = trim(mb_substr((string)($_POST['phone'] ?? ''), 0, 40));
$country = trim(mb_substr((string)($_POST['country'] ?? ''), 0, 80));

if (!isset(CITY_NAMES[$city]) || !in_array($plan, CITY_PLANS, true)) cityOut(['error' => 'Invalid selection.'], 400);
if ($name === '' || $phone === '' || $country === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    cityOut(['error' => 'Please fill in all fields with a valid email.'], 400);
}

try {
    $env = loadEnv(envPath());
    foreach (['SITE_URL', 'FLW_SECRET_KEY'] as $k) { if (empty($env[$k])) throw new RuntimeException("Missing $k"); }
    $pdo = getDb($env);
    $pdo->exec("CREATE TABLE IF NOT EXISTS city_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tx_ref VARCHAR(40) NOT NULL UNIQUE,
        city VARCHAR(20) NOT NULL,
        plan_price DECIMAL(10,2) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(160) NOT NULL,
        phone VARCHAR(40) NOT NULL,
        country VARCHAR(80) NOT NULL,
        status VARCHAR(12) NOT NULL DEFAULT 'pending',
        flw_id VARCHAR(40) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        paid_at DATETIME NULL
    )");

    // Optional test switch: CITY_TEST_AMOUNT=1 in .env charges $1 instead. Remove it after testing.
    $charge = $plan;
    if (!empty($env['CITY_TEST_AMOUNT']) && (float)$env['CITY_TEST_AMOUNT'] > 0) $charge = (float)$env['CITY_TEST_AMOUNT'];

    $txRef = 'CITY-' . bin2hex(random_bytes(8));
    $ins = $pdo->prepare('INSERT INTO city_payments (tx_ref, city, plan_price, amount, name, email, phone, country) VALUES (?,?,?,?,?,?,?,?)');
    $ins->execute([$txRef, $city, $plan, $charge, $name, $email, $phone, $country]);

    $title = CITY_NAMES[$city] . ' Assembly 2027 - $' . $plan;
    $link  = flwCreatePayment($env, $txRef, (float)$charge, $email, $name, $title, ['city' => $city, 'plan' => $plan, 'phone' => $phone]);
    cityOut(['link' => $link]);
} catch (Throwable $e) {
    error_log('city-pay.php: ' . $e->getMessage());
    cityOut(['error' => 'We could not start the payment. Please try again or contact us.'], 500);
}