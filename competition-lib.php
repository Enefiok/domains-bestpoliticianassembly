<?php
// Shared helpers for the Pitch Competition (applications and voting):
// config from .env, Flutterwave calls, idempotent "finalize" functions, mail senders, CSRF.
// Blocks anyone from opening this file directly in a browser.
if (!defined('APP_MAIL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/email-template.php';              // h(), bpButtonHtml(), BP_NAVY
require_once __DIR__ . '/competition-email-templates.php'; // the three email builders

// A vote whose payment is confirmed up to this long after the deadline still counts,
// because the deadline is checked when the payment STARTS.
const COMP_PAYMENT_GRACE_MINUTES = 30;

const COMP_COUNTRIES = ['United Kingdom', 'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Antigua and Barbuda', 'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Cambodia', 'Cameroon', 'Canada', 'Cape Verde', 'Central African Republic', 'Chad', 'Chile', 'China', 'Colombia', 'Comoros', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus', 'Czech Republic', 'Democratic Republic of the Congo', 'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic', 'Ecuador', 'Egypt', 'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Eswatini', 'Ethiopia', 'Fiji', 'Finland', 'France', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala', 'Guinea', 'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Israel', 'Italy', 'Ivory Coast', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kiribati', 'Kosovo', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Liechtenstein', 'Lithuania', 'Luxembourg', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali', 'Malta', 'Marshall Islands', 'Mauritania', 'Mauritius', 'Mexico', 'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco', 'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands', 'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia', 'Norway', 'Oman', 'Pakistan', 'Palau', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland', 'Portugal', 'Qatar', 'Republic of the Congo', 'Romania', 'Russia', 'Rwanda', 'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Vincent and the Grenadines', 'Samoa', 'San Marino', 'Sao Tome and Principe', 'Saudi Arabia', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone', 'Singapore', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia', 'South Africa', 'South Korea', 'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Timor-Leste', 'Togo', 'Tonga', 'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Tuvalu', 'Uganda', 'Ukraine', 'United Arab Emirates', 'United States', 'Uruguay', 'Uzbekistan', 'Vanuatu', 'Vatican City', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe'];

/* =====================================================================
   Config (amounts ALWAYS come from .env on the server, never from the browser)
   ===================================================================== */
function compCfg(array $env): array
{
    return [
        'fee'        => (float)($env['COMPETITION_FEE'] ?? 30),
        'vote_price' => 0.0, // votes are free
        'disability_slots' => (int)($env['DISABILITY_SLOTS'] ?? 10),
        'min_votes'  => (int)($env['MIN_VOTES'] ?? 88),
        'max_votes'  => (int)($env['MAX_VOTES'] ?? 200),
        'deadline'   => (string)($env['VOTING_DEADLINE'] ?? '2027-03-10T23:59:59-05:00'),
        // TODO(client): real chairperson name (Decision 8). Set CHAIRPERSON_NAME in .env.
        'chair'      => (string)($env['CHAIRPERSON_NAME'] ?? 'The Chairperson'),
        // TODO(client): confirm the venue shown in the supervisor email.
        'venue'      => (string)($env['COMPETITION_VENUE'] ?? 'Valia Hotel, Bangkok'),
        'site'       => rtrim((string)($env['SITE_URL'] ?? ''), '/'),
        'contact'    => (string)($env['CONTACT_EMAIL'] ?? 'info@bestpoliticianassembly.org'),
    ];
}

// Data both the page and the emails need
function compEmailData(array $env): array
{
    $cfg = compCfg($env);
    $d   = emailData($env, '', '', '', '');
    $d['contact_email'] = $cfg['contact'];
    $d['chair']         = $cfg['chair'];
    $d['venue']         = $cfg['venue'];
    $d['fee']           = $cfg['fee'];
    $d['vote_price']    = $cfg['vote_price'];
    $dl = compDeadline($cfg);
    $d['deadline_text']      = $dl ? $dl->setTimezone(new DateTimeZone('America/New_York'))->format('jS F, Y, g:i A') . ' Washington DC time' : '10th March, 2027';
    $d['visa_deadline_text'] = (string)($env['VISA_DEADLINE_TEXT'] ?? '28th February, 2027');
    $wa = (string)($env['WHATSAPP_GROUP_URL'] ?? ''); $d['whatsapp_url'] = preg_match('~^https://~i', $wa) ? $wa : '';
    $d['min_votes']          = $cfg['min_votes'];
    $d['max_votes']          = $cfg['max_votes'];
    $d['head_name']          = (string)($env['HEAD_NAME'] ?? "Jos\u{E9} David L\u{F3}pez");
    return $d;
}

function compDeadline(array $cfg): ?DateTimeImmutable
{
    try {
        return new DateTimeImmutable($cfg['deadline']);
    } catch (Throwable $e) {
        error_log('competition: bad VOTING_DEADLINE: ' . $e->getMessage());
        return null;
    }
}

// True while applications and votes may still be started
function compVotingOpen(array $cfg): bool
{
    $deadline = compDeadline($cfg);
    return $deadline !== null && new DateTimeImmutable('now') <= $deadline;
}

/* =====================================================================
   Request helpers
   ===================================================================== */

// Reads a POST field: trimmed, length-capped. Control characters are removed
// (except line breaks when $multiline is true) so they cannot reach email headers.
function compField(string $key, int $max = 300, bool $multiline = false): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $pattern = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u' : '/[\x00-\x1F\x7F]+/u';
    $v = preg_replace($pattern, ' ', $v) ?? '';
    return mb_substr(trim($v), 0, $max);
}

// Friendly error page (same idea as fail() in send-email.php)
function compFail(string $message, string $backUrl = 'competition.html', int $code = 400, string $backLabel = 'Go back'): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Something went wrong</title></head>'
       . '<body style="font-family:Arial,sans-serif;text-align:center;padding:60px 20px;">'
       . '<h2>Sorry, something went wrong</h2><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
       . '<p><a href="' . htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') . '</a></p></body></html>';
    exit;
}

// A form post must come from our own site. If the browser sends no Origin/Referer, allow it.
function compSameOrigin(): bool
{
    $host = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $k) {
        if (!empty($_SERVER[$k])) {
            $from = parse_url((string)$_SERVER[$k], PHP_URL_HOST);
            return is_string($from) && strcasecmp($from, (string)$host) === 0;
        }
    }
    return true;
}

function compSessionStart(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

// Call BEFORE any output (it may start the session)
function compCsrfToken(): string
{
    compSessionStart();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return (string)$_SESSION['csrf'];
}

function compCsrfOk($token): bool
{
    compSessionStart();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], $token);
}

/* =====================================================================
   IDs and references
   ===================================================================== */
function compAppCode(int $id): string
{
    return 'BPA-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

function compVoteRef(int $id): string
{
    return 'BPV-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

// $prefix is APP or VOTE. The random tail makes the reference impossible to guess.
function compTxRef(string $prefix, int $id): string
{
    return $prefix . '-' . $id . '-' . time() . '-' . bin2hex(random_bytes(4));
}

function compValidTxRef(string $s): bool
{
    return (bool)preg_match('/^(APP|VOTE)-\d+-\d+-[a-f0-9]{8}$/', $s);
}

function compCountedVotes(PDO $pdo, int $applicationId): int
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM competition_votes WHERE application_id = ? AND status = 'counted'");
    $st->execute([$applicationId]);
    return (int)$st->fetchColumn();
}

/* =====================================================================
   Free votes: signed confirmation link (no extra database column needed)
   ===================================================================== */
function compVoteSig(array $env, string $txRef): string
{
    return substr(hash_hmac('sha256', 'vote-confirm|' . $txRef, (string)($env['FLW_SECRET_KEY'] ?? '')), 0, 32);
}

function compVoteConfirmUrl(array $env, string $txRef): string
{
    $site = rtrim((string)$env['SITE_URL'], '/');
    return $site . '/vote-confirm.php?r=' . rawurlencode($txRef) . '&s=' . compVoteSig($env, $txRef);
}

/* =====================================================================
   Uploads (stored OUTSIDE the public web folder, random names, type checked)
   ===================================================================== */
const COMP_VIDEO_MAX  = 50 * 1024 * 1024;
const COMP_PHOTO_MAX  = 5 * 1024 * 1024;
const COMP_PHOTO_COUNT = 5;
const COMP_DOC_MAX    = 5 * 1024 * 1024;

function compUploadDir(array $env): string
{
    $dir = !empty($env['UPLOAD_DIR']) ? (string)$env['UPLOAD_DIR'] : dirname(envPath()) . '/competition-uploads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    return rtrim($dir, '/\\');
}

// Checks ONE uploaded file. Returns ['tmp' =>, 'ext' =>] or throws RuntimeException with a user message.
function compCheckUpload(array $f, int $maxBytes, array $mimeToExt, string $label): array
{
    $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException("$label is too large.");
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException("$label could not be uploaded. Please try again.");
    }
    if (!is_uploaded_file((string)$f['tmp_name'])) {
        throw new RuntimeException("$label could not be uploaded.");
    }
    if ((int)$f['size'] > $maxBytes) {
        throw new RuntimeException("$label is larger than " . (int)($maxBytes / 1048576) . 'MB.');
    }
    $fi   = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$fi->file((string)$f['tmp_name']);
    if (!isset($mimeToExt[$mime])) {
        throw new RuntimeException("$label is not an allowed file type.");
    }
    return ['tmp' => (string)$f['tmp_name'], 'ext' => $mimeToExt[$mime]];
}

// Moves a checked file into the upload folder under a random name. Returns the stored file name.
function compStoreUpload(array $env, array $checked): string
{
    $name = bin2hex(random_bytes(16)) . '.' . $checked['ext'];
    if (!move_uploaded_file($checked['tmp'], compUploadDir($env) . '/' . $name)) {
        throw new RuntimeException('A file could not be saved. Please try again.');
    }
    return $name;
}

// Turns the PHP $_FILES shape for name="Photos[]" into a list of single-file arrays
function compFilesList(string $key): array
{
    $out = [];
    $f = $_FILES[$key] ?? null;
    if (!is_array($f) || !is_array($f['name'] ?? null)) {
        return $out;
    }
    foreach ($f['name'] as $i => $n) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/* =====================================================================
   Flutterwave (v3 hosted checkout: card data never touches our server).
   Verify the field names against the current Flutterwave docs while building.
   ===================================================================== */
function flwRequest(array $env, string $method, string $path, ?array $body = null): array
{
    if (empty($env['FLW_SECRET_KEY'])) {
        throw new RuntimeException('Missing FLW_SECRET_KEY in .env');
    }
    $ch = curl_init('https://api.flutterwave.com/v3' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $env['FLW_SECRET_KEY'], 'Content-Type: application/json'],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $res = curl_exec($ch);
    if ($res === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Payment service unreachable: ' . $err);
    }
    curl_close($ch);
    $data = json_decode((string)$res, true);
    if (!is_array($data)) {
        throw new RuntimeException('Bad payment response');
    }
    return $data;
}

// Creates a hosted checkout and returns the URL to send the browser to.
function flwCreatePayment(array $env, string $txRef, float $amount, string $email, string $name, string $title, array $meta = []): string
{
    $site = rtrim((string)$env['SITE_URL'], '/');
    $res  = flwRequest($env, 'POST', '/payments', [
        'tx_ref'          => $txRef,
        'amount'          => $amount,
        'currency'        => 'USD',
        'redirect_url'    => $site . '/flw-callback.php',
        'payment_options' => 'card, applepay, googlepay', // card and card-based wallets
        'customer'        => ['email' => $email, 'name' => $name],
        'customizations'  => ['title' => $title, 'logo' => $site . '/assets/images/logo-main.png'],
        'meta'            => $meta,
    ]);
    $link = (string)($res['data']['link'] ?? '');
    if (($res['status'] ?? '') !== 'success' || strpos($link, 'https://') !== 0) {
        throw new RuntimeException('Could not start payment: ' . (string)($res['message'] ?? 'unknown error'));
    }
    return $link;
}

// Asks Flutterwave about the payment. Returns its data ONLY when ALL of these are true:
// status successful, tx_ref equals ours, currency USD, amount at least what we expect.
function flwVerify(array $env, string $txRef, float $expectedAmount): ?array
{
    $res = flwRequest($env, 'GET', '/transactions/verify_by_reference?tx_ref=' . rawurlencode($txRef));
    $d   = $res['data'] ?? null;
    if (($res['status'] ?? '') !== 'success' || !is_array($d)) {
        return null;
    }
    if (($d['status'] ?? '') !== 'successful') {
        return null;
    }
    if (($d['tx_ref'] ?? '') !== $txRef) {
        return null;
    }
    if (strtoupper((string)($d['currency'] ?? '')) !== 'USD') {
        return null;
    }
    if ((float)($d['amount'] ?? 0) + 0.0001 < $expectedAmount) {
        return null;
    }
    return $d;
}

/* =====================================================================
   Mail
   ===================================================================== */

// $mail = ['subject' =>, 'html' =>, 'alt' =>] from one of the builders
function compSendMail(array $env, string $toEmail, string $toName, array $mail, string $bcc = ''): void
{
    $cfg = compCfg($env);
    $m   = makeMailer($env);
    $m->addAddress($toEmail, $toName);
    $m->addReplyTo($cfg['contact']);
    if ($bcc !== '' && strcasecmp($bcc, $toEmail) !== 0) {
        $m->addBCC($bcc);
    }
    if (!empty($mail['flyer'])) { $m->addStringAttachment($mail['flyer'], 'Best-Politicians-Assembly-Flyer.jpg', 'base64', 'image/jpeg'); }
    $m->Subject = $mail['subject'];
    $m->Body    = $mail['html'];
    $m->AltBody = $mail['alt'];
    $m->send();
}

// After the fee is verified: supervisor email + applicant confirmation (admin gets a BCC copy of both).
// Each one is independent: a failure is logged and does not stop the other.
function compSendApplicationEmails(array $env, array $app): void
{
    $d   = compEmailData($env);
    $bcc = (string)($env['ADMIN_EMAIL'] ?? '');

    try {
        compSendMail($env, (string)$app['supervisor_email'], (string)$app['supervisor_name'], buildSupervisorEmail($d, $app), $bcc);
    } catch (Throwable $e) {
        error_log('competition: supervisor email failed for ' . $app['app_code'] . ': ' . $e->getMessage());
    }
    try {
        $mail = buildApplicantConfirmEmail($d, $app);
        if (!empty($app['profile_photo'])) {
            require_once __DIR__ . '/flyer.php';
            $mail['flyer'] = bpMakeFlyer([
                'photo'    => compUploadDir($env) . '/' . $app['profile_photo'],
                'name'     => trim($app['first_name'] . ' ' . $app['last_name']),
                'location' => 'BANGKOK, THAILAND',
                'date'     => '26TH-28TH MARCH, 2027',
                'logo'     => __DIR__ . '/assets/images/logo-dark.png',
            ]);
        }
        compSendMail($env, (string)$app['email'], trim($app['first_name'] . ' ' . $app['last_name']), $mail, $bcc);
    } catch (Throwable $e) {
        error_log('competition: applicant email failed for ' . $app['app_code'] . ': ' . $e->getMessage());
    }
}

/* =====================================================================
   Finalize (idempotent: the callback AND the webhook both call these, and only
   the call that flips the status sends the emails)
   ===================================================================== */

// pending_payment -> paid. Returns true only for the call that did the flip.
function compFinalizeApplication(PDO $pdo, array $env, string $txRef, array $flw): bool
{
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM competition_applications WHERE fee_tx_ref = ? FOR UPDATE');
        $st->execute([$txRef]);
        $app = $st->fetch();
        if (!$app || $app['status'] !== 'pending_payment') {
            $pdo->rollBack();
            return false;
        }
        $up = $pdo->prepare("UPDATE competition_applications SET status = 'paid', fee_flw_id = ?, fee_paid_at = NOW() WHERE id = ?");
        $up->execute([substr((string)($flw['id'] ?? ''), 0, 32), $app['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    compSendApplicationEmails($env, $app);
    return true;
}

// pending -> counted (or not_counted when the candidate already has the maximum, or the
// deadline plus grace has passed). Returns 'counted', 'not_counted' or 'already'.
function compFinalizeVote(PDO $pdo, array $env, string $txRef, array $flw): string
{
    $cfg = compCfg($env);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM competition_votes WHERE tx_ref = ? FOR UPDATE');
        $st->execute([$txRef]);
        $vote = $st->fetch();
        if (!$vote || $vote['status'] !== 'pending') {
            $pdo->rollBack();
            return 'already';
        }

        // Lock the candidate row so two simultaneous votes cannot both take the last slot
        $st = $pdo->prepare('SELECT * FROM competition_applications WHERE id = ? FOR UPDATE');
        $st->execute([$vote['application_id']]);
        $app = $st->fetch();
        if (!$app) {
            $pdo->rollBack();
            return 'already';
        }

        $status   = 'counted';
        $deadline = compDeadline($cfg);
        if ($deadline !== null && new DateTimeImmutable('now') > $deadline->modify('+' . COMP_PAYMENT_GRACE_MINUTES . ' minutes')) {
            $status = 'not_counted';
        } elseif (compCountedVotes($pdo, (int)$app['id']) >= $cfg['max_votes']) {
            $status = 'not_counted';
        }

        $ref = compVoteRef((int)$vote['id']);
        $up  = $pdo->prepare('UPDATE competition_votes SET status = ?, flw_id = ?, vote_ref = ?, paid_at = NOW() WHERE id = ?');
        $up->execute([$status, substr((string)($flw['id'] ?? ''), 0, 32), $ref, $vote['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    if ($status === 'counted') {
        $vote['vote_ref'] = $ref;
        $vote['paid_at']  = date('Y-m-d H:i:s');
        compNotifyAfterVote($pdo, $env, $vote, $app);
        try {
            compSendMail($env, (string)$vote['voter_email'], (string)$vote['voter_name'], buildVoterReceiptEmail(compEmailData($env), $vote, $app));
        } catch (Throwable $e) {
            error_log('competition: voter receipt failed for ' . $ref . ': ' . $e->getMessage());
        }
    }
    // not_counted: no receipt. The admin page lists these for the client's decision.
    return $status;
}

// Finds the record behind a tx_ref: ['type' => 'app'|'vote', 'row' => ..., 'code' => candidate app code]
function compFindByTxRef(PDO $pdo, string $txRef): ?array
{
    if (strpos($txRef, 'APP-') === 0) {
        $st = $pdo->prepare('SELECT * FROM competition_applications WHERE fee_tx_ref = ?');
        $st->execute([$txRef]);
        $row = $st->fetch();
        return $row ? ['type' => 'app', 'row' => $row, 'code' => (string)$row['app_code']] : null;
    }
    if (strpos($txRef, 'VOTE-') === 0) {
        $st = $pdo->prepare(
            'SELECT v.*, a.app_code FROM competition_votes v
             JOIN competition_applications a ON a.id = v.application_id
             WHERE v.tx_ref = ?'
        );
        $st->execute([$txRef]);
        $row = $st->fetch();
        return $row ? ['type' => 'vote', 'row' => $row, 'code' => (string)$row['app_code']] : null;
    }
    return null;
}

// Used by BOTH flw-callback.php and flw-webhook.php.
// Returns 'unknown', 'already', 'unverified' or 'finalized'.
function compProcessPayment(PDO $pdo, array $env, string $txRef): string
{
    $found = compFindByTxRef($pdo, $txRef);
    if (!$found) {
        return 'unknown';
    }
    $row = $found['row'];

    if ($found['type'] === 'app') {
        if ($row['status'] !== 'pending_payment') {
            return 'already';
        }
        $flw = flwVerify($env, $txRef, (float)$row['fee_amount']);
        if ($flw === null) {
            return 'unverified';
        }
        return compFinalizeApplication($pdo, $env, $txRef, $flw) ? 'finalized' : 'already';
    }

    if ($row['status'] !== 'pending') {
        return 'already';
    }
    $flw = flwVerify($env, $txRef, (float)$row['amount']);
    if ($flw === null) {
        return 'unverified';
    }
    return compFinalizeVote($pdo, $env, $txRef, $flw) === 'already' ? 'already' : 'finalized';
}

/* =====================================================================
   Vote notifications and the candidate's "my votes" page
   ===================================================================== */
function compMyVotesSig(array $env, string $code): string
{
    return substr(hash_hmac('sha256', 'my-votes|' . $code, (string)($env['FLW_SECRET_KEY'] ?? '')), 0, 32);
}

function compMyVotesUrl(array $env, string $code): string
{
    $site = rtrim((string)$env['SITE_URL'], '/');
    return $site . '/my-votes.php?c=' . rawurlencode($code) . '&s=' . compMyVotesSig($env, $code);
}

// After a vote is counted: tell the candidate, and send the gold email once at the minimum.
// Never throws: a failed email must not undo a vote.
function compNotifyAfterVote(PDO $pdo, array $env, array $vote, array $app): void
{
    try {
        $cfg   = compCfg($env);
        $d     = compEmailData($env);
        $total = compCountedVotes($pdo, (int)$app['id']);
        $to    = (string)$app['email'];
        $name  = trim($app['first_name'] . ' ' . $app['last_name']);
    } catch (Throwable $e) {
        error_log('competition: notify setup failed: ' . $e->getMessage());
        return;
    }

    try {
        compSendMail($env, $to, $name, buildNewVoteEmail($d, $vote, $app, $total, compMyVotesUrl($env, (string)$app['app_code'])));
    } catch (Throwable $e) {
        error_log('competition: new-vote email failed for ' . $app['app_code'] . ': ' . $e->getMessage());
    }

    if ($total < $cfg['min_votes']) {
        return;
    }
    if ($d['whatsapp_url'] === '') {
        error_log('competition: WHATSAPP_GROUP_URL is missing in .env, milestone email skipped for ' . $app['app_code']);
        return;
    }
    try {
        $up = $pdo->prepare('UPDATE competition_applications SET milestone88_sent_at = NOW() WHERE id = ? AND milestone88_sent_at IS NULL');
        $up->execute([(int)$app['id']]);
        if ($up->rowCount() !== 1) {
            return; // already sent
        }
        try {
            compSendMail($env, $to, $name, buildMilestoneEmail($d, $app), (string)($env['ADMIN_EMAIL'] ?? ''));
        } catch (Throwable $e) {
            $pdo->prepare('UPDATE competition_applications SET milestone88_sent_at = NULL WHERE id = ?')->execute([(int)$app['id']]);
            error_log('competition: milestone email failed for ' . $app['app_code'] . ': ' . $e->getMessage());
        }
    } catch (Throwable $e) {
        error_log('competition: milestone step failed for ' . $app['app_code'] . ': ' . $e->getMessage());
    }
}
