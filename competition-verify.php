<?php
declare(strict_types=1);

// Supervisor / mentor page: competition-verify.php?t=<32 hex token>
// Opening the link only SHOWS the page. The answer is recorded by a POST with a CSRF token,
// so email scanners that open links cannot confirm anyone by accident.

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

// Status pages for this screen
function verifyPage(string $title, string $html): void
{
    compPageStart($title);
    compCardStart();
    echo $html;
    compCardEnd();
    compPageEnd();
    exit;
}

$token = '';
foreach ([$_POST['t'] ?? null, $_GET['t'] ?? null] as $candidate) {
    if (is_string($candidate) && $candidate !== '') {
        $token = $candidate;
        break;
    }
}

$notValid = '<h1 class="text-2xl font-black text-gray-900">This link is not valid</h1>'
          . '<p class="mt-4 text-sm text-gray-700">Please use the link from the verification email, or reply to that email with "Confirmed".</p>';

if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
    verifyPage('Verification', $notValid);
}

$env = loadEnv(envPath());
try {
    $pdo = getDb($env);
    $st  = $pdo->prepare('SELECT * FROM competition_applications WHERE supervisor_token = ?');
    $st->execute([$token]);
    $app = $st->fetch();
} catch (Throwable $e) {
    error_log('competition-verify.php (database): ' . $e->getMessage());
    verifyPage('Verification', '<h1 class="text-2xl font-black text-gray-900">Please try again later</h1><p class="mt-4 text-sm text-gray-700">We could not load this page right now.</p>');
}

if (!$app || !in_array($app['status'], ['paid', 'verified'], true)) {
    verifyPage('Verification', $notValid);
}

$full = trim($app['first_name'] . ' ' . $app['last_name']);

/* ---------- answer submitted ---------- */

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!compCsrfOk($_POST['csrf'] ?? null)) {
        verifyPage('Verification', '<h1 class="text-2xl font-black text-gray-900">Your session expired</h1>'
            . '<p class="mt-4 text-sm text-gray-700">Please <a class="font-bold text-[#1a3a6b] underline" href="competition-verify.php?t=' . h($token) . '">open the page again</a> and answer once more.</p>');
    }
    $action = $_POST['action'] ?? '';
    if (!in_array($action, ['confirm', 'deny'], true)) {
        verifyPage('Verification', $notValid);
    }
    $response = $action === 'confirm' ? 'confirmed' : 'denied';

    // Only the first answer counts. "Confirmed" on a paid application makes it verified.
    $up = $pdo->prepare(
        "UPDATE competition_applications
            SET supervisor_response = ?, supervisor_responded_at = NOW(),
                status = IF(? = 'confirmed' AND status = 'paid', 'verified', status)
          WHERE supervisor_token = ? AND supervisor_response = 'pending' AND status IN ('paid', 'verified')"
    );
    $up->execute([$response, $response, $token]);

    if ($up->rowCount() === 1) {
        // Tell the organizers (best effort)
        try {
            $m = makeMailer($env);
            $m->addAddress((string)$env['ADMIN_EMAIL']);
            $m->Subject = 'Supervisor ' . $response . ': ' . $app['app_code'] . ' - ' . $full;
            $m->Body    = '<p style="font-family:Arial,sans-serif;">Supervisor <strong>' . h($app['supervisor_name']) . '</strong> ('
                        . h($app['supervisor_email']) . ') has <strong>' . h($response) . '</strong> application '
                        . h($app['app_code']) . ' for ' . h($full) . '.</p>';
            $m->AltBody = 'Supervisor ' . $app['supervisor_name'] . ' has ' . $response . ' application ' . $app['app_code'] . ' for ' . $full . '.';
            $m->send();
        } catch (Throwable $e) {
            error_log('competition-verify.php (admin notice): ' . $e->getMessage());
        }

        if ($response === 'confirmed') {
            try {
                compSendMail($env, (string)$app['email'], $full, buildIdentityConfirmedEmail(compEmailData($env), $app));
            } catch (Throwable $e) {
                error_log('competition-verify.php (identity email): ' . $e->getMessage());
            }
        }
        $msg = $response === 'confirmed'
            ? 'Thank you. Your confirmation has been recorded and the applicant can now be endorsed.'
            : 'Thank you. Your answer has been recorded. The Organisation will review this application.';
        verifyPage('Thank you', '<h1 class="text-2xl font-black text-gray-900">Thank you</h1><p class="mt-4 text-sm text-gray-700">' . h($msg) . '</p>');
    }

    verifyPage('Verification', '<h1 class="text-2xl font-black text-gray-900">Already recorded</h1>'
        . '<p class="mt-4 text-sm text-gray-700">An answer has already been recorded for this application. If it needs to change, please contact the Organisation.</p>');
}

/* ---------- show the page (nothing is changed by opening it) ---------- */

if ($app['supervisor_response'] !== 'pending') {
    verifyPage('Verification', '<h1 class="text-2xl font-black text-gray-900">Already recorded</h1>'
        . '<p class="mt-4 text-sm text-gray-700">An answer has already been recorded for this application. Thank you.</p>');
}

$csrf = compCsrfToken(); // starts the session: must come before any output

compPageStart('Verification request');
compCardStart();
?>
    <h1 class="text-2xl font-black text-gray-900">Identity and enrolment confirmation</h1>
    <p class="mt-3 text-sm text-gray-700">Dear <?= h($app['supervisor_name']) ?>, one of your students / mentees has applied to the Best Politicians Assembly Pitch Competition. Please confirm the details below.</p>

    <table class="mt-6 w-full text-left text-sm border border-slate-200">
        <tbody class="divide-y divide-slate-200">
            <tr><th class="px-4 py-2 bg-slate-50 w-1/3">Full name</th><td class="px-4 py-2"><?= h($full) ?></td></tr>
            <tr><th class="px-4 py-2 bg-slate-50">University / Institution</th><td class="px-4 py-2"><?= h($app['institution']) ?></td></tr>
            <tr><th class="px-4 py-2 bg-slate-50">Course / Department</th><td class="px-4 py-2"><?= h($app['course']) ?></td></tr>
            <tr><th class="px-4 py-2 bg-slate-50">Level / Year</th><td class="px-4 py-2"><?= h($app['level_year']) ?></td></tr>
            <tr><th class="px-4 py-2 bg-slate-50">Application ID</th><td class="px-4 py-2"><?= h($app['app_code']) ?></td></tr>
        </tbody>
    </table>

    <p class="mt-6 text-sm font-bold text-gray-900">Please confirm:</p>
    <ol class="mt-2 list-decimal pl-6 space-y-1 text-sm text-gray-700">
        <li>Is this person a current student / member under your supervision / mentorship?</li>
        <li>Is the name and institution provided above correct?</li>
        <li>To your knowledge, is the applicant of good character and suitable to represent your institution internationally?</li>
    </ol>

    <form method="post" action="competition-verify.php" class="mt-8 flex flex-col gap-3 sm:flex-row">
        <input type="hidden" name="t" value="<?= h($token) ?>">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <button type="submit" name="action" value="confirm" class="rounded-lg bg-green-600 px-6 py-3 text-sm font-bold text-white hover:bg-green-700 cursor-pointer">Confirmed</button>
        <button type="submit" name="action" value="deny" class="rounded-lg bg-gray-200 px-6 py-3 text-sm font-bold text-gray-800 hover:bg-gray-300 cursor-pointer">I cannot confirm</button>
    </form>
    <p class="mt-4 text-xs text-gray-500">All information is kept confidential and used only for verification purposes.</p>
<?php
compCardEnd();
compPageEnd();