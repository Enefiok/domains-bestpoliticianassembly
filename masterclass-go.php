<?php
declare(strict_types=1);
// Masterclass page: records the certificate choice, then sends the visitor to the WhatsApp group.
if (!defined('APP_MAIL')) { define('APP_MAIL', true); }
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/competition-lib.php';

$env = loadEnv(envPath());
$wa  = (string)($env['WHATSAPP_GROUP_URL'] ?? '');
if (!preg_match('~^https://~i', $wa)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'The WhatsApp group link is not available yet. Please try again later.';
    exit;
}

$cert = (string)($_GET['cert'] ?? '');
$code = trim((string)($_GET['c'] ?? ''));

if ($cert === 'yes' || $cert === 'no') {
    try {
        $pdo = getDb($env);
        $pdo->exec('CREATE TABLE IF NOT EXISTS masterclass_choices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            app_code VARCHAR(60) NULL,
            full_name VARCHAR(200) NULL,
            email VARCHAR(190) NULL,
            certificate VARCHAR(3) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_app_code (app_code)
        ) DEFAULT CHARSET=utf8mb4');

        $name = null;
        $email = null;
        if ($code !== '' && preg_match('/^[A-Za-z0-9_-]{3,60}$/', $code)) {
            $st = $pdo->prepare('SELECT first_name, last_name, email FROM competition_applications WHERE app_code = ? LIMIT 1');
            $st->execute([$code]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $name  = trim($r['first_name'] . ' ' . $r['last_name']);
                $email = $r['email'];
            } else {
                $code = '';
            }
        } else {
            $code = '';
        }

        $ins = $pdo->prepare('INSERT INTO masterclass_choices (app_code, full_name, email, certificate) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE certificate = VALUES(certificate), updated_at = NOW()');
        $ins->execute([$code !== '' ? $code : null, $name, $email, $cert]);
    } catch (Throwable $e) {
        error_log('masterclass: could not record choice: ' . $e->getMessage());
    }
}

header('Location: ' . $wa, true, 302);
exit;