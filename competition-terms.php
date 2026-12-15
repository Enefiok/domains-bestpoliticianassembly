<?php
declare(strict_types=1);

define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';
require __DIR__ . '/competition-layout.php';

// The same text that is sent under the applicant confirmation email
$t = require __DIR__ . '/competition-terms-content.php';

compPageStart('Competition Terms and Conditions', false);
compCardStart('860px');
?>
    <h1 class="text-xl md:text-2xl font-black text-gray-900"><?= h($t['heading']) ?></h1>
    <p class="mt-4 text-sm text-gray-700"><?= h($t['intro']) ?></p>

    <?php foreach ($t['sections'] as $section): ?>
        <h2 class="mt-6 text-base font-bold text-[#1a3a6b]"><?= h($section['title']) ?></h2>
        <?php foreach ($section['clauses'] as $clause): ?>
            <p class="mt-2 text-sm text-gray-700"><span class="font-bold"><?= h($clause[0]) ?></span> <?= h($clause[1]) ?></p>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <p class="mt-8 text-sm text-gray-700"><?= h($t['closing']) ?></p>
    <p class="mt-4 text-sm font-bold text-gray-900"><?= h($t['signoff'][0]) ?><br><?= h($t['signoff'][1]) ?></p>
    <p class="mt-8"><a href="competition.html" class="font-bold text-[#1a3a6b] underline">Back to the application form</a></p>
<?php
compCardEnd();
compPageEnd();