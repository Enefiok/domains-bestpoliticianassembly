<?php
declare(strict_types=1);

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

/* ---------- only accept form submissions from our own site ---------- */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: competition.html');
    exit;
}
if (!compSameOrigin()) {
    compFail('Your request could not be verified. Please reload the page and try again.');
}

// Honeypot: real people never fill this hidden field, bots do
if (compField('website') !== '') {
    header('Location: competition.html');
    exit;
}

/* ---------- load secrets from .env (kept OUTSIDE public_html) ---------- */

$env = loadEnv(envPath());
foreach (['SMTP_HOST', 'SMTP_USER', 'SMTP_PASS', 'ADMIN_EMAIL', 'SITE_URL', 'FLW_SECRET_KEY'] as $required) {
    if (empty($env[$required])) {
        error_log("competition-submit.php: missing $required in .env");
        compFail('The application system is not configured yet. Please contact the organizers.', 'competition.html', 500);
    }
}
$cfg = compCfg($env);

if (!compVotingOpen($cfg)) {
    compFail('Applications for this competition are now closed.');
}

/* ---------- read and check the form ---------- */

$first      = compField('First_Name', 100);
$last       = compField('Last_Name', 100);
$email      = strtolower(compField('Email', 190));
$emailAgain = strtolower(compField('Email_Confirm', 190));
$phone      = compField('Phone', 40);
$country    = compField('Country', 80);
$dobRaw     = compField('DOB', 10);
$institution = compField('Institution', 190);
$course     = compField('Course', 190);
$level      = compField('Level_Year', 60);
$supName    = compField('Supervisor_Name', 150);
$supEmail   = strtolower(compField('Supervisor_Email', 190));
$pitch      = compField('Pitch', 1500, true);
$termsOk    = compField('Terms', 5) === '1';

if ($first === '' || $last === '') {
    compFail('Please go back and enter your first and last name.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    compFail('Please go back and check your email address.');
}
if ($email !== $emailAgain) {
    compFail('The two email addresses do not match.');
}
if (!preg_match('/^\+?[0-9 ()\-]{7,40}$/', $phone)) {
    compFail('Please go back and check your phone number.');
}
if (!in_array($country, COMP_COUNTRIES, true)) {
    compFail('Please go back and choose your country.');
}

// Age 16 or older, checked on the server
$dob = DateTimeImmutable::createFromFormat('!Y-m-d', $dobRaw);
if (!$dob || $dob->format('Y-m-d') !== $dobRaw) {
    compFail('Please go back and enter a valid date of birth.');
}
$age = $dob->diff(new DateTimeImmutable('today'))->y;
if ($dob > new DateTimeImmutable('today') || $age < 16) {
    compFail('Applicants must be between 16 and 50 years old.');
}
if ($age > 50) {
    compFail('Applicants must be between 16 and 50 years old.');
}

if ($institution === '' || $course === '' || $level === '') {
    compFail('Please go back and fill in your institution, course and level.');
}
if ($supName === '' || !filter_var($supEmail, FILTER_VALIDATE_EMAIL)) {
    compFail("Please go back and check your supervisor's name and email address.");
}
if ($supEmail === $email) {
    compFail('Your supervisor / mentor must use a different email address from yours.');
}
$words = preg_split('/\s+/u', $pitch, -1, PREG_SPLIT_NO_EMPTY);
if ($words !== false && count($words) > 150) {
    compFail('Your pitch is longer than 150 words. Please shorten it.');
}
if (!$termsOk) {
    compFail('You must accept the Terms and Conditions to apply.');
}

/* ---------- save the application (status = pending_payment) ---------- */

$code  = '';
$txRef = '';
try {
    $pdo = getDb($env);
    $pdo->beginTransaction();

    $st = $pdo->prepare('SELECT id, status, app_code FROM competition_applications WHERE email = ? FOR UPDATE');
    $st->execute([$email]);
    $existing = $st->fetch();

    // Already paid: refuse. Not paid yet: reuse the same row with a fresh payment reference.
    if ($existing && $existing['status'] !== 'pending_payment') {
        $pdo->rollBack();
        compFail('An application with this email address has already been submitted. If you need help, contact ' . $cfg['contact'] . '.');
    }

    if ($existing) {
        $id    = (int)$existing['id'];
        $code  = (string)$existing['app_code'];
        $txRef = compTxRef('APP', $id);
        $up = $pdo->prepare(
            'UPDATE competition_applications SET first_name = ?, last_name = ?, phone = ?, country = ?, dob = ?,
                institution = ?, course = ?, level_year = ?, supervisor_name = ?, supervisor_email = ?, pitch = ?,
                fee_tx_ref = ?, fee_amount = ?, terms_accepted_at = NOW()
             WHERE id = ?'
        );
        $up->execute([$first, $last, $phone, $country, $dobRaw, $institution, $course, $level, $supName, $supEmail,
                      $pitch !== '' ? $pitch : null, $txRef, $cfg['fee'], $id]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO competition_applications
                (first_name, last_name, email, phone, country, dob, institution, course, level_year,
                 supervisor_name, supervisor_email, pitch, supervisor_token, fee_tx_ref, fee_amount, terms_accepted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        // The real references need the new row id, so a temporary tx_ref is used for the insert
        $ins->execute([$first, $last, $email, $phone, $country, $dobRaw, $institution, $course, $level, $supName, $supEmail,
                       $pitch !== '' ? $pitch : null, bin2hex(random_bytes(16)), 'TMP-' . bin2hex(random_bytes(8)), $cfg['fee']]);
        $id    = (int)$pdo->lastInsertId();
        $code  = compAppCode($id);
        $txRef = compTxRef('APP', $id);
        $fix = $pdo->prepare('UPDATE competition_applications SET app_code = ?, fee_tx_ref = ? WHERE id = ?');
        $fix->execute([$code, $txRef, $id]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('competition-submit.php (database): ' . $e->getMessage());
    // 23000 = duplicate key (two submissions with the same email at the same moment)
    if ($e instanceof PDOException && (string)$e->getCode() === '23000') {
        compFail('An application with this email address already exists. Please wait a moment and try again.');
    }
    compFail('We could not save your application right now. Please try again in a few minutes.', 'competition.html', 500);
}

/* ---------- start the $15 payment and send the browser to the checkout ---------- */

try {
    $link = flwCreatePayment(
        $env,
        $txRef,
        $cfg['fee'],
        $email,
        "$first $last",
        'Pitch Competition application fee',
        ['type' => 'application', 'app_code' => $code]
    );
} catch (Throwable $e) {
    error_log('competition-submit.php (payment): ' . $e->getMessage());
    compFail('We could not start the payment right now. Your details are saved: please try again in a few minutes.', 'competition.html', 502);
}

header('Location: ' . $link);
exit;