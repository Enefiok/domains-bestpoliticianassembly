<?php
declare(strict_types=1);

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

$txRef = (isset($_GET['t']) && is_string($_GET['t'])) ? $_GET['t'] : '';
$app   = null;

if (compValidTxRef($txRef) && strpos($txRef, 'APP-') === 0) {
    try {
        $env = loadEnv(envPath());
        $pdo = getDb($env);
        $st  = $pdo->prepare('SELECT first_name, last_name, app_code, status FROM competition_applications WHERE fee_tx_ref = ?');
        $st->execute([$txRef]);
        $app = $st->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('competition-thank-you.php: ' . $e->getMessage());
    }
}

$site    = rtrim((string)($env['SITE_URL'] ?? ''), '/');
$paid    = $app !== null && $app['status'] !== 'pending_payment';
$voteUrl = $app !== null ? $site . '/vote.php?c=' . rawurlencode((string)$app['app_code']) : '';

compPageStart($paid ? 'Application received' : 'Payment status');
compCardStart();
?>
<?php if ($app === null): ?>
    <h1 class="text-2xl font-black text-gray-900">We could not find this application</h1>
    <p class="mt-4 text-sm text-gray-700">The link may be wrong or has expired. If you paid and did not receive an email, please contact us.</p>
    <p class="mt-6"><a href="competition.html" class="font-bold text-[#1a3a6b] underline">Back to the competition page</a></p>

<?php elseif (!$paid): ?>
    <h1 class="text-2xl font-black text-gray-900">We are confirming your payment</h1>
    <p class="mt-4 text-sm text-gray-700">We have not received confirmation of your $15 application fee yet. This can take a few minutes. When it is confirmed you will receive an email with your Application ID.</p>
    <p class="mt-3 text-sm text-gray-700">If you were not charged, you can <a href="competition.html" class="font-bold text-[#1a3a6b] underline">submit the application again</a>.</p>
    <p class="mt-6"><a href="" class="rounded bg-[#1a3a6b] px-6 py-3 text-sm font-bold text-white hover:bg-[#0d2647]">Check again</a></p>

<?php else: ?>
    <h1 class="text-2xl font-black text-gray-900">Thank you, <?= h($app['first_name']) ?>. Your application has been received.</h1>
    <p class="mt-4 text-sm text-gray-700">Your Application ID is <strong class="text-[#1a3a6b]"><?= h($app['app_code']) ?></strong>. Please keep it: you will need it for all future correspondence. A confirmation email with the Terms and Conditions has been sent to you.</p>

    <h2 class="mt-8 text-base font-bold uppercase text-gray-900 border-l-4 border-[#1a3a6b] pl-3">What happens next</h2>
    <ol class="mt-3 list-decimal pl-6 space-y-2 text-sm text-gray-700">
        <li>We email your supervisor / mentor to verify your identity. This may take 1-2 working days. Please follow up with them.</li>
        <li>Once they confirm, your personal voting page goes live.</li>
        <li>Share your voting link. Each endorsement costs $2 and is paid by card on the official website only.</li>
    </ol>

    <h2 class="mt-8 text-base font-bold uppercase text-gray-900 border-l-4 border-[#1a3a6b] pl-3">Your personal voting link</h2>
    <div class="mt-3 flex flex-col gap-3 sm:flex-row">
        <input id="vote-link" type="text" readonly value="<?= h($voteUrl) ?>" class="w-full p-3 border border-slate-300 rounded-lg text-sm bg-slate-50">
        <button type="button" id="copy-btn" class="rounded-lg bg-[#1a3a6b] px-6 py-3 text-sm font-bold text-white hover:bg-[#0d2647] cursor-pointer">Copy</button>
    </div>
    <p class="mt-2 text-xs text-gray-500">This link shows "voting not open yet" until your supervisor has confirmed.</p>
    <script>
        document.getElementById('copy-btn').addEventListener('click', function () {
            var input = document.getElementById('vote-link');
            input.select();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(input.value);
            } else {
                document.execCommand('copy');
            }
            this.textContent = 'Copied';
        });
    </script>
<?php endif; ?>
<?php
compCardEnd();
compPageEnd();