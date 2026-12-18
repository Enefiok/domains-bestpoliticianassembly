<?php
declare(strict_types=1);

// Free vote confirmation: vote-confirm.php?r=<reference>&s=<signature> (link comes from the email)
define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function confirmPage(string $title, string $text): void
{
    compPageStart($title);
    compCardStart();
    echo '<h1 class="text-2xl font-black text-gray-900">' . h($title) . '</h1><p class="mt-4 text-sm text-gray-700">' . h($text) . '</p>';
    compCardEnd();
    compPageEnd();
    exit;
}

$ref = (isset($_GET['r']) && is_string($_GET['r'])) ? $_GET['r'] : '';
$sig = (isset($_GET['s']) && is_string($_GET['s'])) ? $_GET['s'] : '';
$env = loadEnv(envPath());

if (!compValidTxRef($ref) || strpos($ref, 'VOTE-') !== 0 || empty($env['FLW_SECRET_KEY'])
    || !hash_equals(compVoteSig($env, $ref), $sig)) {
    confirmPage('Link not valid', 'This confirmation link is not valid. Please vote again to get a new link.');
}

try {
    $pdo    = getDb($env);
    $result = compFinalizeVote($pdo, $env, $ref, []);
    $found  = compFindByTxRef($pdo, $ref);
} catch (Throwable $e) {
    error_log('vote-confirm.php: ' . $e->getMessage());
    confirmPage('Please try again later', 'We could not confirm your vote right now. Please click the link again in a few minutes.');
}

$status = $found ? (string)$found['row']['status'] : '';
if ($result === 'counted') {
    confirmPage('Vote confirmed', 'Thank you. Your vote has been recorded and a receipt is on its way to your email.');
}
if ($result === 'not_counted') {
    confirmPage('Vote not counted', 'Your vote came in after voting closed, or this candidate already has the maximum number of votes, so it could not be counted.');
}
if ($status === 'counted') {
    confirmPage('Already confirmed', 'This vote was already confirmed. Thank you.');
}
confirmPage('Link not valid', 'This confirmation link is no longer valid. Please vote again to get a new link.');
