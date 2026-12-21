<?php
declare(strict_types=1);

// Serves ONE thing: the profile picture of a verified candidate, for the voting page.
// Files live outside the web folder; nothing else can be requested through this file.
define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';

function noPhoto(): void
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Not found');
}

$code = (isset($_GET['c']) && is_string($_GET['c'])) ? strtoupper(trim($_GET['c'])) : '';
if (!preg_match('/^BPA-\d{4,}$/', $code)) {
    noPhoto();
}

$env = loadEnv(envPath());
try {
    $pdo = getDb($env);
    $st  = $pdo->prepare('SELECT profile_photo, status FROM competition_applications WHERE app_code = ?');
    $st->execute([$code]);
    $row = $st->fetch();
} catch (Throwable $e) {
    error_log('candidate-photo.php: ' . $e->getMessage());
    noPhoto();
}

$file = $row ? (string)($row['profile_photo'] ?? '') : '';
if (!$row || $row['status'] !== 'verified' || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file)) {
    noPhoto();
}
$path = compUploadDir($env) . '/' . $file;
if (!is_file($path)) {
    noPhoto();
}

$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $types[pathinfo($file, PATHINFO_EXTENSION)]);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
header('Cache-Control: public, max-age=86400');
readfile($path);
exit;