<?php
declare(strict_types=1);

// Voting page: vote.php?c=BPA-0001
define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function votePage(string $title, string $html): void
{
    compPageStart($title);
    compCardStart();
    echo $html;
    compCardEnd();
    compPageEnd();
    exit;
}

$code = (isset($_GET['c']) && is_string($_GET['c'])) ? strtoupper(trim($_GET['c'])) : '';
if (!preg_match('/^BPA-\d{4,}$/', $code)) {
    votePage('Vote', '<h1 class="text-2xl font-black text-gray-900">Candidate not found</h1><p class="mt-4 text-sm text-gray-700">Please use the voting link shared by the candidate.</p>');
}

$env = loadEnv(envPath());
$cfg = compCfg($env);
try {
    $pdo = getDb($env);
    $st  = $pdo->prepare('SELECT id, app_code, first_name, last_name, institution, course, status, profile_photo FROM competition_applications WHERE app_code = ?');
    $st->execute([$code]);
    $app = $st->fetch();
    $counted = $app ? compCountedVotes($pdo, (int)$app['id']) : 0;
} catch (Throwable $e) {
    error_log('vote.php: ' . $e->getMessage());
    votePage('Vote', '<h1 class="text-2xl font-black text-gray-900">Please try again later</h1><p class="mt-4 text-sm text-gray-700">We could not load this page right now.</p>');
}

if (!$app) {
    votePage('Vote', '<h1 class="text-2xl font-black text-gray-900">Candidate not found</h1><p class="mt-4 text-sm text-gray-700">Please check the link and try again.</p>');
}
if ($app['status'] !== 'verified') {
    votePage('Vote', '<h1 class="text-2xl font-black text-gray-900">Voting not open yet</h1><p class="mt-4 text-sm text-gray-700">This candidate has not been verified yet. Please check again later.</p>');
}
if (!compVotingOpen($cfg)) {
    votePage('Vote', '<h1 class="text-2xl font-black text-gray-900">Voting closed</h1><p class="mt-4 text-sm text-gray-700">Voting for this competition has ended.</p>');
}
if ($counted >= $cfg['max_votes']) {
    votePage('Vote', '<h1 class="text-2xl font-black text-gray-900">Maximum reached</h1><p class="mt-4 text-sm text-gray-700">This candidate has reached the maximum number of counted votes.</p>');
}

$csrf = compCsrfToken(); // before any output
$full = trim($app['first_name'] . ' ' . $app['last_name']);

compPageStart('Vote for ' . $full);
compCardStart();
?>
    <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:text-left">
        <?php if (!empty($app['profile_photo'])): ?>
            <img src="candidate-photo.php?c=<?= h(rawurlencode((string)$app['app_code'])) ?>" alt="<?= h($full) ?>" width="120" height="120" class="h-28 w-28 shrink-0 rounded-full border-4 border-slate-200 object-cover shadow">
        <?php else: ?>
            <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-full bg-[#1a3a6b] text-3xl font-black text-white"><?= h(mb_strtoupper(mb_substr((string)$app['first_name'], 0, 1) . mb_substr((string)$app['last_name'], 0, 1))) ?></div>
        <?php endif; ?>
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-[#1a3a6b]">Vote for</p>
            <h1 class="text-2xl font-black text-gray-900"><?= h($full) ?></h1>
            <p class="mt-1 text-sm text-gray-600">Candidate ID: <strong><?= h($app['app_code']) ?></strong></p>
        </div>
    </div>
    <table class="mt-4 w-full text-left text-sm border border-slate-200">
        <tbody class="divide-y divide-slate-200">
            
            <tr><th class="px-4 py-2 bg-slate-50 w-1/3">Institution</th><td class="px-4 py-2"><?= h($app['institution']) ?></td></tr>
            <tr><th class="px-4 py-2 bg-slate-50">Course</th><td class="px-4 py-2"><?= h($app['course']) ?></td></tr>
        </tbody>
    </table>
    <p class="mt-4 text-sm text-gray-700">Voting is <strong>FREE</strong>. After you submit, we email you a link to confirm your vote, and your vote counts only once you click it. One vote per person per candidate. Never pay anyone for a vote.</p>

    <form method="post" action="vote-submit.php" class="mt-6 space-y-4">
        <input type="hidden" name="c" value="<?= h($app['app_code']) ?>">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1" for="vn">Your name *</label>
            <input id="vn" name="Voter_Name" required maxlength="150" class="w-full p-3 border border-slate-300 rounded-lg text-sm">
        </div>
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1" for="ve">Your email *</label>
            <input id="ve" type="email" name="Voter_Email" required maxlength="190" class="w-full p-3 border border-slate-300 rounded-lg text-sm">
        </div>
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1" for="vc">Confirm email *</label>
            <input id="vc" type="email" name="Voter_Email_Confirm" required maxlength="190" class="w-full p-3 border border-slate-300 rounded-lg text-sm">
        </div>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="Terms" value="1" required class="mt-1">
            <span>I have read the <a class="font-bold text-[#1a3a6b] underline" href="competition-terms.php" target="_blank" rel="noopener">Terms and Conditions</a>.</span>
        </label>
        <button type="submit" class="rounded-lg bg-[#1a3a6b] px-6 py-3 text-sm font-bold text-white hover:bg-[#0d2647] cursor-pointer">Vote for free</button>
    </form>
<?php
compCardEnd();
compPageEnd();