<?php
declare(strict_types=1);

// Organizer page for ONE application and its uploaded files:
//   admin-competition-view.php?key=ADMIN_KEY&c=BPA-0001
// Files: &f=video | &f=doc | &f=photo&n=1 (served from the private upload folder)
define('APP_MAIL', true);
require __DIR__ . '/competition-lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$env = loadEnv(envPath());
$adminKey = (string)($env['ADMIN_KEY'] ?? '');
$key = (isset($_GET['key']) && is_string($_GET['key'])) ? $_GET['key'] : '';
if (strlen($adminKey) < 24 || !hash_equals($adminKey, $key)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$code = (isset($_GET['c']) && is_string($_GET['c'])) ? strtoupper(trim($_GET['c'])) : '';
if (!preg_match('/^BPA-\d{4,}$/', $code)) {
    http_response_code(400);
    echo 'Use ?c=BPA-0001';
    exit;
}

try {
    $pdo = getDb($env);
    $st  = $pdo->prepare('SELECT * FROM competition_applications WHERE app_code = ?');
    $st->execute([$code]);
    $a = $st->fetch();
} catch (Throwable $e) {
    error_log('admin-competition-view.php: ' . $e->getMessage());
    http_response_code(500);
    echo 'Database error';
    exit;
}
if (!$a) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$photos = json_decode((string)($a['photo_files'] ?? '[]'), true);
$photos = is_array($photos) ? $photos : [];

// ---- file download ----
if (isset($_GET['f'])) {
    $f = (string)$_GET['f'];
    $name = null;
    if ($f === 'video') {
        $name = (string)($a['video_file'] ?? '');
    } elseif ($f === 'profile') {
        $name = (string)($a['profile_photo'] ?? '');
    } elseif ($f === 'doc') {
        $name = (string)($a['reg_doc_file'] ?? '');
    } elseif ($f === 'photo') {
        $n = (int)($_GET['n'] ?? 0);
        $name = (string)($photos[$n - 1] ?? '');
    }
    if (!$name || !preg_match('/^[a-f0-9]{32}\.(mp4|mov|webm|jpg|png|webp|pdf)$/', $name)) {
        http_response_code(404);
        echo 'No such file';
        exit;
    }
    $path = compUploadDir($env) . '/' . $name;
    if (!is_file($path)) {
        http_response_code(404);
        echo 'File missing';
        exit;
    }
    $types = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'webm' => 'video/webm', 'jpg' => 'image/jpeg',
              'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
    header('Content-Type: ' . $types[pathinfo($name, PATHINFO_EXTENSION)]);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . $name . '"');
    readfile($path);
    exit;
}

// ---- details page ----
$q = 'key=' . rawurlencode($key) . '&c=' . rawurlencode($code);
$rows = [
    'Application ID' => $a['app_code'], 'Status' => $a['status'],
    'Name' => $a['first_name'] . ' ' . $a['last_name'], 'Email' => $a['email'], 'Phone' => $a['phone'],
    'Country' => $a['country'], 'Date of birth' => $a['dob'],
    'Institution' => $a['institution'], 'Course' => $a['course'], 'Level / Year' => $a['level_year'],
    'Supervisor' => $a['supervisor_name'] . ' <' . $a['supervisor_email'] . '>',
    'Business name' => $a['business_name'] ?? '', 'Business category' => $a['business_category'] ?? '', 'Business stage' => $a['business_stage'] ?? '',
    'Facebook' => $a['facebook_url'] ?? '', 'Instagram' => $a['instagram_url'] ?? '', 'TikTok' => $a['tiktok_url'] ?? '',
    'Disability Access' => !empty($a['disability_access']) ? 'YES - ' . ($a['disability_type'] ?? '') : 'No',
    'Counted votes' => (string)compCountedVotes($pdo, (int)$a['id']), 'Reached minimum votes (gold email sent)' => !empty($a['milestone88_sent_at']) ? 'Yes - ' . $a['milestone88_sent_at'] : 'No',
    'Fee' => '$' . ($a['fee_amount'] ?? ''), 'Pitch' => $a['pitch'] ?? '',
];
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($code) ?></title></head>
<body style="font-family:Arial,sans-serif;max-width:760px;margin:30px auto;padding:0 16px;">
<h1><?= h($code) ?></h1>
<?php if (!empty($a['profile_photo'])): ?><p><img src="?<?= $q ?>&f=profile" alt="Profile picture" style="width:140px;height:140px;object-fit:cover;border-radius:50%;border:3px solid #ddd;"></p><?php endif; ?>
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:14px;">
<?php foreach ($rows as $k => $v): ?>
<tr><th align="left" style="background:#f3f6fa;width:30%;"><?= h((string)$k) ?></th><td><?= nl2br(h((string)$v)) ?></td></tr>
<?php endforeach; ?>
</table>
<h2>Files</h2>
<ul>
<?php if (!empty($a['profile_photo'])): ?><li><a href="?<?= $q ?>&f=profile" target="_blank">Profile picture</a></li><?php endif; ?>
<?php if (!empty($a['video_file'])): ?><li><a href="?<?= $q ?>&f=video" target="_blank">Video</a></li><?php endif; ?>
<?php foreach ($photos as $i => $p): ?><li><a href="?<?= $q ?>&f=photo&n=<?= $i + 1 ?>" target="_blank">Picture <?= $i + 1 ?></a></li><?php endforeach; ?>
<?php if (!empty($a['reg_doc_file'])): ?><li><a href="?<?= $q ?>&f=doc" target="_blank">Business registration document</a></li><?php endif; ?>
</ul>
</body></html>
