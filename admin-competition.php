<?php
declare(strict_types=1);

// Organizer page: admin-competition.php?key=ADMIN_KEY   (ADMIN_KEY in .env, 24+ characters)
define('APP_MAIL', true);

require __DIR__ . '/competition-lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$env   = loadEnv(envPath());
$key   = (string)($env['ADMIN_KEY'] ?? '');
$given = (isset($_REQUEST['key']) && is_string($_REQUEST['key'])) ? $_REQUEST['key'] : '';

if (strlen($key) < 24 || $given === '' || !hash_equals($key, $given)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Forbidden');
}

$cfg = compCfg($env);
try {
    $pdo = getDb($env);
} catch (Throwable $e) {
    error_log('admin-competition.php: ' . $e->getMessage());
    http_response_code(500);
    exit('Database error');
}

$notice = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!compCsrfOk($_POST['csrf'] ?? null)) {
        http_response_code(400);
        exit('Session expired. Reload the page.');
    }
    $map = ['verify' => 'verified', 'reject' => 'rejected', 'disqualify' => 'disqualified'];
    $act = (string)($_POST['action'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);
    if (isset($map[$act]) && $id > 0) {
        // Never touch an application whose fee has not been paid
        $st = $pdo->prepare("UPDATE competition_applications SET status = ? WHERE id = ? AND status <> 'pending_payment'");
        $pv = $pdo->prepare('SELECT status FROM competition_applications WHERE id = ?');
        $pv->execute([$id]);
        $prevStatus = (string)$pv->fetchColumn();
        $st->execute([$map[$act], $id]);
        $notice = $st->rowCount() ? 'Updated.' : 'No change (unpaid or not found).';
        if ($act === 'verify' && $st->rowCount() === 1 && $prevStatus !== 'verified') {
            try {
                $ap = $pdo->prepare('SELECT * FROM competition_applications WHERE id = ?');
                $ap->execute([$id]);
                $row = $ap->fetch();
                if ($row) {
                    compSendMail($env, (string)$row['email'], trim($row['first_name'] . ' ' . $row['last_name']), buildIdentityConfirmedEmail(compEmailData($env), $row));
                }
            } catch (Throwable $e) {
                error_log('admin-competition.php (identity email): ' . $e->getMessage());
            }
        }
    }
}

$rows = $pdo->query(
    "SELECT a.*,
        (SELECT COUNT(*) FROM competition_votes v WHERE v.application_id = a.id AND v.status = 'counted') AS counted,
        (SELECT COUNT(*) FROM competition_votes v WHERE v.application_id = a.id AND v.status = 'not_counted') AS not_counted
     FROM competition_applications a ORDER BY a.id"
)->fetchAll();

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="competition-results.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Code', 'Name', 'Email', 'Institution', 'Supervisor response', 'Status', 'Counted votes', 'Not counted', 'Below minimum']);
    foreach ($rows as $r) {
        // Spreadsheet formula protection
        $safe = static function ($v): string {
            $v = (string)$v;
            return ($v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v;
        };
        fputcsv($o, [$r['app_code'], $safe($r['first_name'] . ' ' . $r['last_name']), $safe($r['email']), $safe($r['institution']),
            $r['supervisor_response'], $r['status'], $r['counted'], $r['not_counted'], ((int)$r['counted'] < $cfg['min_votes']) ? 'yes' : 'no']);
    }
    fclose($o);
    exit;
}

$csrf = compCsrfToken();
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Competition admin</title>
<style>body{font-family:Arial,sans-serif;margin:20px;font-size:13px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:6px;text-align:left}th{background:#1a3a6b;color:#fff}.low{background:#fff3cd}form{display:inline}</style></head>
<body>
<h2>Pitch Competition applications</h2><p>Disability Access slots used: <?= (int)array_sum(array_column($rows, 'disability_access')) ?> of <?= (int)$cfg['disability_slots'] ?></p>
<?php if ($notice): ?><p><strong><?= h($notice) ?></strong></p><?php endif; ?>
<p><a href="?key=<?= h(rawurlencode($given)) ?>&amp;export=1">Download CSV</a> &nbsp; Minimum votes: <?= (int)$cfg['min_votes'] ?>, maximum counted: <?= (int)$cfg['max_votes'] ?></p>
<div style="overflow-x:auto"><table>
<tr><th>Code</th><th>Name</th><th>Institution</th><th>Supervisor</th><th>Status</th><th>Counted</th><th>Not counted</th><th>Business</th><th>Disability</th><th>Files</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?>
<tr class="<?= ((int)$r['counted'] < $cfg['min_votes'] && $r['status'] === 'verified') ? 'low' : '' ?>">
  <td><?= h($r['app_code']) ?></td>
  <td><?= h($r['first_name'] . ' ' . $r['last_name']) ?><br><?= h($r['email']) ?></td>
  <td><?= h($r['institution']) ?></td>
  <td><?= h($r['supervisor_response']) ?></td>
  <td><?= h($r['status']) ?></td>
  <td><?= (int)$r['counted'] ?><?= !empty($r['milestone88_sent_at']) ? ' &#9733;' : '' ?></td>
  <td><?= (int)$r['not_counted'] ?></td><td><?= h(($r['business_name'] ?? '') . ' - ' . ($r['business_category'] ?? '') . ' / ' . ($r['business_stage'] ?? '')) ?></td><td><?= !empty($r['disability_access']) ? 'YES' : '' ?></td><td><a href="admin-competition-view.php?key=<?= h(rawurlencode($given)) ?>&amp;c=<?= h(rawurlencode((string)$r['app_code'])) ?>" target="_blank">View</a></td>
  <td>
  <?php foreach (['verify' => 'Mark verified', 'reject' => 'Reject', 'disqualify' => 'Disqualify'] as $a => $label): ?>
    <form method="post" action="admin-competition.php?key=<?= h(rawurlencode($given)) ?>">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <button name="action" value="<?= h($a) ?>" type="submit"><?= h($label) ?></button>
    </form>
  <?php endforeach; ?>
  </td>
</tr>
<?php endforeach; ?>
</table></div>
</body></html>