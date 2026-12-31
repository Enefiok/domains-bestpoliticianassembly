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

// A POST bigger than the server's post_max_size arrives EMPTY. Say so clearly.
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    compFail('Your files are too large for the server. Please use a video of 50MB or less and up to 5 photos of 5MB each, then try again.');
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

$bizCat     = compField('Business_Category', 80);
$bizCatOther = compField('Business_Category_Other', 80);
$bizStage   = compField('Business_Stage', 40);
$bizName    = compField('Business_Name', 150);
$fbUrl      = compField('Facebook_URL', 300);
$igUrl      = compField('Instagram_URL', 300);
$ttUrl      = compField('TikTok_URL', 300);
$disAnswer  = compField('Disability', 20);
$disType    = compField('Disability_Type', 60);
$disOther   = compField('Disability_Other', 80);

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

// Age 16 to 50, checked on the server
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

const COMP_BUSINESS_CATEGORIES = ['Agriculture', 'Self employed', 'Food and Beverages', 'Technology', 'Fashion and Beauty', 'Health and Wellness', 'Education and Training', 'Retail', 'Manufacturing and production', 'Real Estate and construction', 'Creative and media', 'Other'];
const COMP_BUSINESS_STAGES = ['Idea only (No sales yet)', 'Just started (Less than 6 months)', 'Growing (6 months-2 years, making sales)', 'Established (2+ years)'];
const COMP_DISABILITY_TYPES = ['Physical/mobility impairments', 'Albinism'];

if (!in_array($bizCat, COMP_BUSINESS_CATEGORIES, true)) {
    compFail('Please go back and choose your business category.');
}
if ($bizCat === 'Other') {
    if ($bizCatOther === '') {
        compFail('Please go back and type your business category.');
    }
    $bizCat = 'Other: ' . $bizCatOther;
}
if (!in_array($bizStage, COMP_BUSINESS_STAGES, true)) {
    compFail('Please go back and choose the stage of your business.');
}

if ($bizName === '') {
    compFail('Please go back and enter your business name.');
}
// Social media links are optional. Each must be a link on its own site.
function compSocialUrl(string $v, array $hosts, string $label): ?string
{
    if ($v === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $v)) {
        $v = 'https://' . $v;
    }
    $host = strtolower((string)parse_url($v, PHP_URL_HOST));
    $ok = false;
    foreach ($hosts as $h) {
        if ($host === $h || substr($host, -strlen('.' . $h)) === '.' . $h) {
            $ok = true;
        }
    }
    if (!filter_var($v, FILTER_VALIDATE_URL) || !$ok) {
        compFail("Please go back and check your $label link.");
    }
    return $v;
}
$fbUrl = compSocialUrl($fbUrl, ['facebook.com', 'fb.com', 'fb.me'], 'Facebook');
$igUrl = compSocialUrl($igUrl, ['instagram.com'], 'Instagram');
$ttUrl = compSocialUrl($ttUrl, ['tiktok.com'], 'TikTok');
if ($fbUrl === null && $igUrl === null && $ttUrl === null) {
    compFail('Please go back and add at least one social media link (Facebook, Instagram or TikTok).');
}

// Disability access (free application)
if (!in_array($disAnswer, ['Yes', 'No', 'Prefer not to say'], true)) {
    compFail('Please go back and answer the disability question.');
}
$isDisability = ($disAnswer === 'Yes');
$disabilityType = null;
if ($isDisability) {
    if (!in_array($disType, COMP_DISABILITY_TYPES, true)) {
        compFail('Please go back and choose the type of disability.');
    }
    if ($disType === 'Other') {
        if ($disOther === '') {
            compFail('Please go back and describe the type of disability.');
        }
        $disabilityType = 'Other: ' . $disOther;
    } else {
        $disabilityType = $disType;
    }
}

/* ---------- check the uploaded files (nothing is saved until they all pass) ---------- */

$videoChk = $regChk = $profileChk = null;
$photoChk = [];
try {
    if (empty($_FILES['Video']) || (int)($_FILES['Video']['error'] ?? 4) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Please go back and upload your video.');
    }
    $videoChk = compCheckUpload($_FILES['Video'], COMP_VIDEO_MAX,
        ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'], 'Your video (MP4, MOV or WebM)');
    if (empty($_FILES['Profile_Photo']) || (int)($_FILES['Profile_Photo']['error'] ?? 4) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Please go back and upload your profile picture.');
    }
    $profileChk = compCheckUpload($_FILES['Profile_Photo'], COMP_PHOTO_MAX,
        ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'Your profile picture (JPG, PNG or WebP)');

    $photos = compFilesList('Photos'); $photos = array_values(array_filter($photos, function ($p) { return (int)($p['error'] ?? 4) !== UPLOAD_ERR_NO_FILE; }));
    if (false) { // pictures are optional (boss request)
        throw new RuntimeException('Please go back and upload at least one picture of your work and business.');
    }
    if (count($photos) > COMP_PHOTO_COUNT) {
        throw new RuntimeException('Please upload at most ' . COMP_PHOTO_COUNT . ' pictures.');
    }
    foreach ($photos as $i => $p) {
        $photoChk[] = compCheckUpload($p, COMP_PHOTO_MAX,
            ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'Picture ' . ($i + 1) . ' (JPG, PNG or WebP)');
    }

    if (!empty($_FILES['Reg_Doc']) && (int)($_FILES['Reg_Doc']['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
        $regChk = compCheckUpload($_FILES['Reg_Doc'], COMP_DOC_MAX,
            ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'], 'Your registration document (PDF, JPG or PNG)');
    }
} catch (RuntimeException $e) {
    compFail($e->getMessage());
}

/* ---------- save the application (status = pending_payment) ---------- */

$code  = '';
$txRef = '';
$fee   = $isDisability ? 0.0 : (float)$cfg['fee'];
$stored = [];   // files moved into the upload folder (removed again if the database save fails)
$lockTaken = false;
try {
    $pdo = getDb($env);

    // Disability slots are counted on the server. A named lock stops two people taking the last slot together.
    if ($isDisability) {
        $lk = $pdo->query("SELECT GET_LOCK('bpa_disability_slots', 10)");
        $lockTaken = ((int)$lk->fetchColumn() === 1);
        if (!$lockTaken) {
            throw new RuntimeException('busy');
        }
    }

    $pdo->beginTransaction();

    $st = $pdo->prepare('SELECT id, status, app_code FROM competition_applications WHERE email = ? FOR UPDATE');
    $st->execute([$email]);
    $existing = $st->fetch();

    // Already submitted: refuse. Not paid yet: reuse the same row with a fresh payment reference.
    if ($existing && $existing['status'] !== 'pending_payment') {
        $pdo->rollBack();
        compFail('An application with this email address has already been submitted. If you need help, contact ' . $cfg['contact'] . '.');
    }

    if ($isDisability) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM competition_applications WHERE disability_access = 1 AND email <> ?');
        $st->execute([$email]);
        if ((int)$st->fetchColumn() >= (int)$cfg['disability_slots']) {
            $pdo->rollBack();
            compFail('Sorry, all ' . (int)$cfg['disability_slots'] . ' Disability Access slots are taken. You can still apply with the normal application fee.');
        }
    }

    // Save the files only now that every check has passed
    $videoFile = compStoreUpload($env, $videoChk);
    $stored[]  = $videoFile;
    $profileFile = compStoreUpload($env, $profileChk);
    $stored[]    = $profileFile;
    $photoFiles = [];
    foreach ($photoChk as $c) {
        $n = compStoreUpload($env, $c);
        $stored[] = $n;
        $photoFiles[] = $n;
    }
    $regFile = null;
    if ($regChk !== null) {
        $regFile  = compStoreUpload($env, $regChk);
        $stored[] = $regFile;
    }
    $photosJson = json_encode($photoFiles);

    if ($existing) {
        $id    = (int)$existing['id'];
        $code  = (string)$existing['app_code'];
        $txRef = compTxRef('APP', $id);
        $up = $pdo->prepare(
            'UPDATE competition_applications SET first_name = ?, last_name = ?, phone = ?, country = ?, dob = ?,
                institution = ?, course = ?, level_year = ?, supervisor_name = ?, supervisor_email = ?, pitch = ?,
                business_category = ?, business_stage = ?, facebook_url = ?, instagram_url = ?, tiktok_url = ?,
                video_file = ?, photo_files = ?, reg_doc_file = ?, business_name = ?, profile_photo = ?, disability_access = ?, disability_type = ?,
                fee_tx_ref = ?, fee_amount = ?, terms_accepted_at = NOW()
             WHERE id = ?'
        );
        $up->execute([$first, $last, $phone, $country, $dobRaw, $institution, $course, $level, $supName, $supEmail,
                      $pitch !== '' ? $pitch : null,
                      $bizCat, $bizStage, $fbUrl, $igUrl, $ttUrl, $videoFile, $photosJson, $regFile, $bizName, $profileFile,
                      $isDisability ? 1 : 0, $disabilityType,
                      $txRef, $fee, $id]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO competition_applications
                (first_name, last_name, email, phone, country, dob, institution, course, level_year,
                 supervisor_name, supervisor_email, pitch, supervisor_token, fee_tx_ref, fee_amount, terms_accepted_at,
                 business_category, business_stage, facebook_url, instagram_url, tiktok_url,
                 video_file, photo_files, reg_doc_file, business_name, profile_photo, disability_access, disability_type)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        // The real references need the new row id, so a temporary tx_ref is used for the insert
        $ins->execute([$first, $last, $email, $phone, $country, $dobRaw, $institution, $course, $level, $supName, $supEmail,
                       $pitch !== '' ? $pitch : null, bin2hex(random_bytes(16)), 'TMP-' . bin2hex(random_bytes(8)), $fee,
                       $bizCat, $bizStage, $fbUrl, $igUrl, $ttUrl, $videoFile, $photosJson, $regFile, $bizName, $profileFile,
                       $isDisability ? 1 : 0, $disabilityType]);
        $id    = (int)$pdo->lastInsertId();
        $code  = compAppCode($id);
        $txRef = compTxRef('APP', $id);
        $fix = $pdo->prepare('UPDATE competition_applications SET app_code = ?, fee_tx_ref = ? WHERE id = ?');
        $fix->execute([$code, $txRef, $id]);
    }

    $pdo->commit();
    if ($lockTaken) {
        $pdo->query("SELECT RELEASE_LOCK('bpa_disability_slots')");
        $lockTaken = false;
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($pdo) && $lockTaken) {
        $pdo->query("SELECT RELEASE_LOCK('bpa_disability_slots')");
    }
    foreach ($stored as $f) {
        @unlink(compUploadDir($env) . '/' . $f);
    }
    error_log('competition-submit.php (database): ' . $e->getMessage());
    // 23000 = duplicate key (two submissions with the same email at the same moment)
    if ($e instanceof PDOException && (string)$e->getCode() === '23000') {
        compFail('An application with this email address already exists. Please wait a moment and try again.');
    }
    compFail('We could not save your application right now. Please try again in a few minutes.', 'competition.html', 500);
}

/* ---------- Disability Access: no payment. Mark it submitted and send the same emails. ---------- */

if ($isDisability) {
    try {
        compFinalizeApplication($pdo, $env, $txRef, []);
    } catch (Throwable $e) {
        error_log('competition-submit.php (disability finalize): ' . $e->getMessage());
        compFail('Your application was saved but we could not finish it. Please contact ' . $cfg['contact'] . '.', 'competition.html', 500);
    }
    header('Location: competition.html?submitted=disability');
    exit;
}

/* ---------- start the payment and send the browser to the checkout ---------- */

try {
    $link = flwCreatePayment(
        $env,
        $txRef,
        $fee,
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
