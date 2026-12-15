<?php
declare(strict_types=1);

// Shown after the vote payment. vote-thank-you.php?t=<tx_ref>
define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function thanksPage(string $title, string $html): void
{
    compPageStart($title);
    compCardStart();
    echo $html;
    compCardEnd();
    compPageEnd();
    exit;
}

$txRef = (isset($_GET['t']) && is_string($_GET['t'])) ? $_GET['t'] : '';
if (!compValidTxRef($txRef) || strpos($txRef, 'VOTE-') !== 0) {
    thanksPage('Vote', '<h1 class="text-2xl font-black text-gray-900">Unknown payment reference</h1><p class="mt-4 text-sm text-gray-700"><a class="font-bold text-[#1a3a6b] underline" href="index.html">Go to the home page</a></p>');
}

$env = loadEnv(envPath());
try {
    $pdo   = getDb($env);
    $found = compFindByTxRef($pdo, $txRef);
} catch (Throwable $e) {
    error_log('vote-thank-you.php: ' . $e->getMessage());
    thanksPage('Vote', '<h1 class="text-2xl font-black text-gray-900">Please try again later</h1>');
}
if (!$found) {
    thanksPage('Vote', '<h1 class="text-2xl font-black text-gray-900">Unknown payment reference</h1>');
}

$row  = $found['row'];
$back = '<p class="mt-6"><a class="font-bold text-[#1a3a6b] underline" href="index.html">Back to the home page</a></p>';

if ($row['status'] === 'counted') {
    thanksPage('Vote recorded', '<h1 class="text-2xl font-black text-gray-900">Your vote has been recorded</h1>'
        . '<p class="mt-4 text-sm text-gray-700">Voting reference: <strong>' . h($row['vote_ref']) . '</strong>. A receipt has been sent to your email.</p>' . $back);
}
if ($row['status'] === 'not_counted') {
    thanksPage('Vote received', '<h1 class="text-2xl font-black text-gray-900">Payment received</h1>'
        . '<p class="mt-4 text-sm text-gray-700">Your payment arrived after this candidate reached the maximum number of votes or after voting closed, so it could not be counted. Please contact ' . h(compCfg($env)['contact']) . ' with reference <strong>' . h($row['vote_ref']) . '</strong>.</p>' . $back);
}
thanksPage('Payment pending', '<h1 class="text-2xl font-black text-gray-900">We are confirming your payment</h1>'
    . '<p class="mt-4 text-sm text-gray-700">This can take a few minutes. You will receive an email receipt once your vote is recorded. If you were not charged, you can vote again from the candidate\'s link.</p>' . $back);