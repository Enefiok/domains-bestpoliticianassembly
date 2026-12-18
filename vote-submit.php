<?php
declare(strict_types=1);

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.html');
    exit;
}
if (!compSameOrigin()) {
    compFail('Your request could not be verified. Please reload the page and try again.', 'index.html', 400, 'Go to the home page');
}
if (compField('website') !== '') {
    header('Location: index.html');
    exit;
}

$code     = strtoupper(compField('c', 20));
$backUrl  = 'vote.php?c=' . rawurlencode($code);
if (!preg_match('/^BPA-\d{4,}$/', $code)) {
    compFail('Candidate not found.', 'index.html', 400, 'Go to the home page');
}
if (!compCsrfOk($_POST['csrf'] ?? null)) {
    compFail('Your session expired. Please open the voting page again.', $backUrl, 400, 'Back to voting page');
}

$env = loadEnv(envPath());
foreach (['SMTP_HOST', 'SMTP_USER', 'SMTP_PASS', 'ADMIN_EMAIL', 'SITE_URL', 'FLW_SECRET_KEY'] as $required) {
    if (empty($env[$required])) {
        error_log("vote-submit.php: missing $required in .env");
        compFail('The voting system is not configured yet. Please contact the organizers.', $backUrl, 500);
    }
}
$cfg = compCfg($env);

if (!compVotingOpen($cfg)) {
    compFail('Voting for this competition has ended.', $backUrl);
}

$name       = compField('Voter_Name', 150);
$email      = strtolower(compField('Voter_Email', 190));
$emailAgain = strtolower(compField('Voter_Email_Confirm', 190));
$termsOk    = compField('Terms', 5) === '1';

if ($name === '') {
    compFail('Please go back and enter your name.', $backUrl);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    compFail('Please go back and check your email address.', $backUrl);
}
if ($email !== $emailAgain) {
    compFail('The two email addresses do not match.', $backUrl);
}
if (!$termsOk) {
    compFail('You must accept the Terms and Conditions to vote.', $backUrl);
}

$txRef = '';
try {
    $pdo = getDb($env);
    $pdo->beginTransaction();

    $st = $pdo->prepare('SELECT * FROM competition_applications WHERE app_code = ? FOR UPDATE');
    $st->execute([$code]);
    $app = $st->fetch();

    if (!$app || $app['status'] !== 'verified') {
        $pdo->rollBack();
        compFail('This candidate is not open for voting.', $backUrl);
    }
    if (strcasecmp((string)$app['email'], $email) === 0) {
        $pdo->rollBack();
        compFail('Candidates cannot vote for themselves.', $backUrl);
    }
    if (compCountedVotes($pdo, (int)$app['id']) >= $cfg['max_votes']) {
        $pdo->rollBack();
        compFail('This candidate has reached the maximum number of votes.', $backUrl);
    }

    // One vote per email per candidate (the database also enforces this)
    $st = $pdo->prepare('SELECT id, status FROM competition_votes WHERE application_id = ? AND voter_email = ? FOR UPDATE');
    $st->execute([(int)$app['id'], $email]);
    $existing = $st->fetch();

    if ($existing && $existing['status'] !== 'pending') {
        $pdo->rollBack();
        compFail('You have already voted for this candidate.', $backUrl);
    }

    if ($existing) {
        // Not confirmed yet: send a fresh confirmation link (the old one stops working)
        $voteId = (int)$existing['id'];
        $txRef  = compTxRef('VOTE', $voteId);
        $up = $pdo->prepare('UPDATE competition_votes SET voter_name = ?, tx_ref = ?, amount = 0 WHERE id = ?');
        $up->execute([$name, $txRef, $voteId]);
    } else {
        $ins = $pdo->prepare('INSERT INTO competition_votes (application_id, voter_name, voter_email, tx_ref, amount) VALUES (?, ?, ?, ?, 0)');
        $ins->execute([(int)$app['id'], $name, $email, 'TMP-' . bin2hex(random_bytes(8))]);
        $voteId = (int)$pdo->lastInsertId();
        $txRef  = compTxRef('VOTE', $voteId);
        $fix = $pdo->prepare('UPDATE competition_votes SET tx_ref = ? WHERE id = ?');
        $fix->execute([$txRef, $voteId]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('vote-submit.php (database): ' . $e->getMessage());
    compFail('We could not save your vote right now. Please try again in a few minutes.', $backUrl, 500);
}

// Email the confirmation link. The vote counts only when the voter clicks it.
try {
    $vote = ['voter_name' => $name, 'voter_email' => $email];
    compSendMail($env, $email, $name, buildVoteConfirmEmail(compEmailData($env), $vote, $app, compVoteConfirmUrl($env, $txRef)));
} catch (Throwable $e) {
    error_log('vote-submit.php (email): ' . $e->getMessage());
    compFail('We could not send your confirmation email. Please check the address and try again.', $backUrl, 502);
}

compPageStart('Check your email');
compCardStart();
echo '<h1 class="text-2xl font-black text-gray-900">Check your email</h1>'
   . '<p class="mt-4 text-sm text-gray-700">We sent a confirmation link to <strong>' . h($email) . '</strong>. Your free vote counts once you click it. If you do not see it, check your spam folder.</p>';
compCardEnd();
compPageEnd();
exit;
