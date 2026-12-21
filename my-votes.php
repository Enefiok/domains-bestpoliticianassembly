<?php
declare(strict_types=1);

// Candidate page: my-votes.php?c=BPA-0001&s=<signature> (the link comes from the "someone voted for you" email)
define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function myPage(string $title, string $html): void
{
    compPageStart($title);
    compCardStart();
    echo $html;
    compCardEnd();
    compPageEnd();
    exit;
}

$code = (isset($_GET['c']) && is_string($_GET['c'])) ? strtoupper(trim($_GET['c'])) : '';
$sig  = (isset($_GET['s']) && is_string($_GET['s'])) ? $_GET['s'] : '';
$env  = loadEnv(envPath());

if (!preg_match('/^BPA-\d{4,}$/', $code) || empty($env['FLW_SECRET_KEY']) || !hash_equals(compMyVotesSig($env, $code), $sig)) {
    myPage('Link not valid', '<h1 class="text-2xl font-black text-gray-900">Link not valid</h1><p class="mt-4 text-sm text-gray-700">Please use the link from your vote notification email.</p>');
}

$cfg = compCfg($env);
try {
    $pdo = getDb($env);
    $st  = $pdo->prepare('SELECT id, app_code, first_name, last_name FROM competition_applications WHERE app_code = ?');
    $st->execute([$code]);
    $app = $st->fetch();
    if (!$app) {
        myPage('Not found', '<h1 class="text-2xl font-black text-gray-900">Candidate not found</h1>');
    }
    $counted = compCountedVotes($pdo, (int)$app['id']);
    $vs = $pdo->prepare("SELECT voter_name, paid_at FROM competition_votes WHERE application_id = ? AND status = 'counted' ORDER BY paid_at DESC, id DESC LIMIT 250");
    $vs->execute([(int)$app['id']]);
    $voters = $vs->fetchAll();
} catch (Throwable $e) {
    error_log('my-votes.php: ' . $e->getMessage());
    myPage('Please try again later', '<h1 class="text-2xl font-black text-gray-900">Please try again later</h1><p class="mt-4 text-sm text-gray-700">We could not load this page right now.</p>');
}

$min  = (int)$cfg['min_votes'];
$max  = (int)$cfg['max_votes'];
$pct  = (int)min(100, round($counted / max(1, $min) * 100));
$full = trim($app['first_name'] . ' ' . $app['last_name']);
$voteUrl = rtrim((string)$env['SITE_URL'], '/') . '/vote.php?c=' . rawurlencode($code);

compPageStart('My votes');
compCardStart();
?>
    <p class="text-xs font-bold uppercase tracking-widest text-[#1a3a6b]">Vote monitor</p>
    <h1 class="mt-1 text-2xl font-black text-gray-900"><?= h($full) ?> <span class="text-base font-semibold text-gray-500">(<?= h($code) ?>)</span></h1>

    <div class="mt-6 rounded-2xl bg-slate-50 border border-slate-200 p-6 text-center">
        <p class="text-5xl font-black text-[#1a3a6b]"><?= (int)$counted ?></p>
        <p class="mt-1 text-sm text-gray-600"><?= $counted === 1 ? 'confirmed vote' : 'confirmed votes' ?></p>
        <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-slate-200">
            <div class="h-3 rounded-full bg-[#1a3a6b]" style="width:<?= $pct ?>%"></div>
        </div>
        <p class="mt-2 text-xs text-gray-600">
            <?php if ($counted >= $min): ?>
                You have reached the minimum of <?= $min ?> votes. Keep going: up to <?= $max ?> votes are counted.
            <?php else: ?>
                <?= $min - $counted ?> more <?= ($min - $counted) === 1 ? 'vote' : 'votes' ?> needed to reach the minimum of <?= $min ?>. Up to <?= $max ?> votes are counted.
            <?php endif; ?>
        </p>
    </div>

    <p class="mt-6 text-sm font-bold text-gray-900">Your voting link</p>
    <p class="mt-1 break-all rounded-lg border border-slate-200 bg-white p-3 text-sm"><a class="text-[#1a3a6b] underline" href="<?= h($voteUrl) ?>"><?= h($voteUrl) ?></a></p>

    <p class="mt-6 text-sm font-bold text-gray-900">Who voted</p>
    <?php if (!$voters): ?>
        <p class="mt-2 text-sm text-gray-600">No confirmed votes yet. Share your voting link with your supporters.</p>
    <?php else: ?>
        <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50"><tr><th class="px-4 py-2">Name</th><th class="px-4 py-2">Date</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                <?php foreach ($voters as $v): ?>
                    <tr><td class="px-4 py-2"><?= h((string)$v['voter_name']) ?></td><td class="px-4 py-2"><?= h($v['paid_at'] ? date('j M Y', strtotime((string)$v['paid_at'])) : '') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php
compCardEnd();
compPageEnd();