<?php
// Receives the virtual-meeting booking request from visa-packages.html
header('Content-Type: application/json; charset=utf-8');

const TEAM_EMAIL = 'info@bestpoliticianassembly.org';
const FROM_EMAIL = 'info@bestpoliticianassembly.org';

function out($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}
function clean($v, $max) {
    $v = trim((string)$v);
    $v = preg_replace('/[\r\n\t]+/', ' ', $v);
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(false, 'Invalid request.', 405);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $oh = parse_url($origin, PHP_URL_HOST);
    $hh = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    if (!$oh || strcasecmp($oh, $hh) !== 0) out(false, 'Invalid request.', 403);
}

// Honeypot and minimum fill time
if (!empty($_POST['website'])) out(true, 'Thank you.');
$ts = (int)($_POST['ts'] ?? 0);
if ($ts > 0 && (microtime(true) * 1000 - $ts) < 3000) out(false, 'Please try again.', 429);

// Simple rate limit: 5 requests per hour per IP
$ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
$rl = sys_get_temp_dir() . '/bpa_visa_' . md5($ip) . '.json';
$hits = [];
if (is_file($rl)) { $hits = json_decode((string)@file_get_contents($rl), true) ?: []; }
$hits = array_values(array_filter($hits, function ($t) { return $t > time() - 3600; }));
if (count($hits) >= 5) out(false, 'Too many requests. Please try again later.', 429);

$packages = [
    'Premium Package'  => '$1,999',
    'VIP Package'      => '$5,999',
    'Presidential Gold' => '$9,999',
];

$name  = clean($_POST['name'] ?? '', 120);
$email = clean($_POST['email'] ?? '', 150);
$phone = clean($_POST['phone'] ?? '', 25);
$pkg   = clean($_POST['package'] ?? '', 40);
$date  = clean($_POST['date'] ?? '', 10);
$time  = clean($_POST['time'] ?? '', 5);
$tz    = clean($_POST['tz'] ?? '', 60);
$notes = clean($_POST['notes'] ?? '', 500);
$portfolio = clean($_POST['portfolio'] ?? '', 200);
$official  = clean($_POST['official'] ?? '', 3);
$position  = clean($_POST['position'] ?? '', 120);
$security  = clean($_POST['security'] ?? '', 3);

if (mb_strlen($name) < 2) out(false, 'Please enter your full name.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) out(false, 'Please enter a valid email address.', 422);
if (!preg_match('/^[0-9+\-\s().]{6,25}$/', $phone)) out(false, 'Please enter a valid phone number.', 422);
if (!isset($packages[$pkg])) out(false, 'Please choose a package.', 422);
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date || $d <= new DateTime('today')) out(false, 'Please choose a future date.', 422);
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) out(false, 'Please choose a time.', 422);

$fee = $packages[$pkg];
$when = $date . ' at ' . $time . ($tz !== '' ? ' (' . $tz . ')' : '');

$headers = "From: Best Politicians Assembly <" . FROM_EMAIL . ">\r\n"
         . "Reply-To: $email\r\n"
         . "MIME-Version: 1.0\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n";
$envelope = '-f' . FROM_EMAIL;

$teamBody = "New virtual meeting request (Head of Diplomacy)\n\n"
          . "Package: $pkg ($fee)\n"
          . "Name: $name\n"
          . "Email: $email\n"
          . "Phone: $phone\n"
          . "Preferred time: $when\n"
                    . "Portfolio: $portfolio\n"
          . "Government official: $official" . ($official === 'Yes' ? " ($position)" : '') . "\n"
          . "Security and airport pickup: $security\n"
. "Notes: " . ($notes !== '' ? $notes : '-') . "\n";
$subjectTeam = mb_encode_mimeheader('New virtual meeting request - ' . $pkg, 'UTF-8');
$sent = bpSend(TEAM_EMAIL, 'New virtual meeting request - ' . $pkg, $teamBody, $email);
if (!$sent) out(false, 'We could not send your request right now. Please email ' . TEAM_EMAIL . '.', 500);

$hits[] = time();
@file_put_contents($rl, json_encode($hits));

$clientBody = "Hello $name,\n\n"
            . "We have received your request for a virtual meeting with our Head of Diplomacy about the $pkg ($fee).\n\n"
            . "Preferred time: $when\n\n"
            . "Our team will confirm your slot by email. Please only attend the meeting if you are ready to proceed with the package, as we have numerous calls and schedules.\n\n"
            . "Best Politicians Assembly\n" . FROM_EMAIL . "\n";
$subjectClient = mb_encode_mimeheader('Your virtual meeting request - Best Politicians Assembly', 'UTF-8');
$clientHeaders = "From: Best Politicians Assembly <" . FROM_EMAIL . ">\r\n"
               . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
bpSend($email, 'Your virtual meeting request - Best Politicians Assembly', $clientBody);

out(true, 'Request received. Check your email for confirmation; our team will confirm your slot shortly.');

function bpSend(string $to, string $subject, string $text, string $replyTo = ''): bool {
    try {
        if (!defined('APP_MAIL')) define('APP_MAIL', true);
        require_once __DIR__ . '/lib.php';
        $m = makeMailer(loadEnv(envPath()));
        $m->addAddress($to);
        if ($replyTo !== '') $m->addReplyTo($replyTo);
        $m->Subject = $subject;
        $m->Body = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;">' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</div>';
        $m->AltBody = $text;
        $m->send();
        return true;
    } catch (Throwable $e) {
        error_log('visa-book mail: ' . $e->getMessage());
        return false;
    }
}