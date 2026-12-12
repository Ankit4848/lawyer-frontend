<?php
// Security log: what the firewall saw and what it did
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/firewall.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = fw_db_ready();
$labels = fw_category_labels();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    if (isset($_POST['tidy'])) {
        $stmt = db()->prepare('DELETE FROM firewall_events WHERE blocked = 0 AND created_at < ?');
        $stmt->execute([site_dt(site_now()->modify('-30 days'))]);
        flash('success', 'Tidied up: ' . $stmt->rowCount() . ' harmless entries older than 30 days were deleted.');
    } else {
        $ids = post_ids();
        if ($ids) {
            db()->exec('DELETE FROM firewall_events WHERE id IN (' . implode(',', $ids) . ')');
            flash('success', count($ids) . ' entr' . (count($ids) === 1 ? 'y' : 'ies') . ' deleted.');
        } else {
            flash('error', 'Tick at least one entry first.');
        }
    }
    redirect('security.php?' . http_build_query($_GET));
}

$f = ['type' => q('type'), 'result' => q('result'), 'q' => q('q', 80)];
$where = ['1'];
$params = [];
if (isset($labels[$f['type']])) {
    $where[] = 'category = ?';
    $params[] = $f['type'];
}
if ($f['result'] === 'blocked') {
    $where[] = 'blocked = 1';
} elseif ($f['result'] === 'logged') {
    $where[] = 'blocked = 0 AND trusted = 0';
} elseif ($f['result'] === 'trusted') {
    $where[] = 'trusted = 1';
}
if ($f['q'] !== '') {
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    $where[] = '(ip LIKE ? OR path LIKE ? OR field LIKE ? OR excerpt LIKE ? OR rule LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like);
}
$wsql = implode(' AND ', $where);
$per = 30;
$pg = max(1, (int) q('p'));
$total = 0;
$rows = [];
$fig = ['today' => 0, 'today_ips' => 0, 'week' => 0, 'blocked' => 0, 'turned' => 0];
$chips = [];
$top_rules = [];
if ($db_ok) {
    $now = site_now();
    $today = site_dt($now->setTime(0, 0));
    $fig = db()->query("SELECT
        SUM(created_at >= '$today') AS today,
        COUNT(DISTINCT IF(created_at >= '$today', ip, NULL)) AS today_ips,
        SUM(created_at >= '" . site_dt($now->modify('-7 days')) . "') AS week
        FROM firewall_events WHERE trusted = 0")->fetch();
    $active = db()->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(hits), 0) AS turned FROM firewall_blocks WHERE until > ?');
    $active->execute([site_dt($now)]);
    $a = $active->fetch();
    $fig['blocked'] = (int) $a['n'];
    $turned = db()->query('SELECT COALESCE(SUM(hits), 0) FROM firewall_blocks')->fetchColumn();
    $fig['turned'] = (int) $turned;
    $c = db()->prepare('SELECT category, COUNT(*) AS n FROM firewall_events WHERE created_at >= ? AND trusted = 0 GROUP BY category');
    $c->execute([site_dt($now->modify('-30 days'))]);
    foreach ($c as $r) {
        $chips[$r['category']] = (int) $r['n'];
    }
    $t = db()->prepare('SELECT category, rule, COUNT(*) AS n, COUNT(DISTINCT ip) AS ips FROM firewall_events
        WHERE created_at >= ? AND trusted = 0 GROUP BY category, rule ORDER BY n DESC LIMIT 8');
    $t->execute([site_dt($now->modify('-30 days'))]);
    $top_rules = $t->fetchAll();

    $stmt = db()->prepare("SELECT COUNT(*) FROM firewall_events WHERE $wsql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $pg = min($pg, $pages);
    $stmt = db()->prepare("SELECT * FROM firewall_events WHERE $wsql ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per));
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} else {
    $pages = 1;
}
$keep = array_filter($f, 'strlen');
$plink = function ($n) use ($keep) { return 'security.php?' . http_build_query(array_merge($keep, ['p' => $n])); };

$admin_title = 'Security log';
$admin_nav = 'security';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Security log</h1>
    <p>Requests the firewall noticed. Scanners are blocked for <?php echo FW_BLOCK_HOURS; ?> hours after <?php echo FW_SCANNER_STRIKES; ?> tries in an hour;
      attack text in forms is only logged, and blocks after <?php echo FW_ATTACK_STRIKES; ?> in an hour. Your own and allowed addresses are never blocked.</p>
  </div>
  <div class="actions">
    <a class="btn btn--ghost" href="security-blocked.php">Blocked addresses</a>
    <a class="btn btn--ghost" href="security-allow.php">Never blocked</a>
  </div>
</div>
<?php echo personal_data_notice(); ?>

<div class="stat-grid">
  <?php
  echo stat_html('Today, from ' . (int) $fig['today_ips'] . ' address' . ((int) $fig['today_ips'] === 1 ? '' : 'es'), (int) $fig['today'], '', '', (int) $fig['today'] > 0);
  echo stat_html('Last 7 days', (int) $fig['week']);
  echo stat_html('Addresses blocked now', $fig['blocked'], '', 'security-blocked.php');
  echo stat_html('Requests turned away', $fig['turned'], '', 'security-blocked.php');
  ?>
</div>

<div class="grid-2">
  <section class="card">
    <h2 class="card__title">Last 30 days by type</h2>
    <ul class="chip-row">
      <?php foreach ($labels as $k => $l): ?>
        <li><a class="chip-link<?php echo $f['type'] === $k ? ' is-active' : ''; ?>" href="security.php?type=<?php echo e($k); ?>"><?php echo e($l); ?> <strong><?php echo (int) ($chips[$k] ?? 0); ?></strong></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Top rules, 30 days</h2></div>
    <?php
    $tr = [];
    foreach ($top_rules as $r) {
        $tr[] = ['label' => ($labels[$r['category']] ?? $r['category']) . ' · ' . $r['rule'], 'n' => (int) $r['n'],
            'sub' => $r['ips'] . ' address' . ($r['ips'] == 1 ? '' : 'es'), 'href' => 'security.php?q=' . rawurlencode($r['rule'])];
    }
    echo bar_list_html($tr, 'Nothing suspicious in the last 30 days.', false);
    ?>
  </section>
</div>

<section class="card">
  <form class="filters filters--security" method="get" action="security.php">
    <label class="filters__search">
      <span class="field__label">Search</span>
      <input class="input" type="search" name="q" value="<?php echo e($f['q']); ?>" placeholder="IP address, page, field or text">
    </label>
    <label>
      <span class="field__label">Type</span>
      <select class="input" name="type">
        <option value="">All types</option>
        <?php foreach ($labels as $k => $l): ?>
          <option value="<?php echo e($k); ?>" <?php echo $f['type'] === $k ? 'selected' : ''; ?>><?php echo e($l); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span class="field__label">Result</span>
      <select class="input" name="result">
        <option value="">All</option>
        <option value="blocked" <?php echo $f['result'] === 'blocked' ? 'selected' : ''; ?>>Led to a block</option>
        <option value="logged" <?php echo $f['result'] === 'logged' ? 'selected' : ''; ?>>Logged only</option>
        <option value="trusted" <?php echo $f['result'] === 'trusted' ? 'selected' : ''; ?>>Trusted address</option>
      </select>
    </label>
    <div class="filters__actions">
      <button class="btn btn--primary" type="submit">Apply</button>
      <a class="btn btn--ghost" href="security.php">Reset</a>
    </div>
  </form>
</section>

<section class="card card--flush">
  <form id="sec-bulk" method="post" action="security.php?<?php echo e(http_build_query($keep)); ?>" data-confirm="Delete the ticked entries?">
    <?php echo csrf_field(); ?>
  </form>
  <div class="card__head card__row">
    <h2 class="card__title">Entries</h2>
    <div class="bulk-bar" data-bulk-bar="sec-bulk">
      <span class="muted" data-bulk-count>0 ticked</span>
      <button class="btn btn--danger btn--sm" type="submit" form="sec-bulk" data-bulk-needs>Delete ticked</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $keep ? 'No entries match these filters.' : 'Nothing suspicious has been seen yet.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead>
          <tr>
            <th class="col-check"><input type="checkbox" form="sec-bulk" data-check-all aria-label="Tick all entries on this page"></th>
            <th>When</th><th>Address</th><th>Type</th><th>Where</th><th>Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $r['id']; ?>" form="sec-bulk" aria-label="Tick this entry"></td>
              <td data-label="When"><?php echo e(ago_label($r['created_at'])); ?></td>
              <td data-label="Address">
                <a class="mono" href="security.php?q=<?php echo e(rawurlencode($r['ip'])); ?>"><?php echo e($r['ip']); ?></a>
                <?php if ($r['blocked']): ?><span class="badge badge--danger">blocked</span><?php endif; ?>
                <?php if ($r['trusted']): ?><span class="badge badge--off">trusted</span><?php endif; ?>
              </td>
              <td data-label="Type"><?php echo e($labels[$r['category']] ?? $r['category']); ?> <small class="muted"><?php echo e($r['rule']); ?></small></td>
              <td data-label="Where"><span class="mono break"><?php echo e(mb_strimwidth($r['path'], 0, 70, '…')); ?></span>
                <small class="muted"><?php echo e($r['method'] . ' · ' . ($r['found_in'] === 'path' ? 'address' : ($r['found_in'] === 'query' ? 'link value' : 'form field')) . ($r['field'] !== '' ? ' “' . $r['field'] . '”' : '')); ?></small></td>
              <td data-label="Details">
                <details class="sec-details">
                  <summary>What was sent</summary>
                  <?php if ($r['excerpt'] !== ''): ?><pre class="sec-excerpt"><?php echo e($r['excerpt']); ?></pre><?php endif; ?>
                  <p class="muted break"><strong>Browser:</strong> <?php echo e($r['user_agent'] ?: '—'); ?></p>
                  <p class="muted"><?php echo e(when_label($r['created_at'], 'd M Y, h:i:s A')); ?></p>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'entry' : 'entries'); ?>
</section>

<section class="card">
  <h2 class="card__title">Tidy up</h2>
  <p class="card__hint">Deletes entries older than 30 days that did not lead to a block. Everything is deleted automatically after <?php echo FW_RETENTION_DAYS; ?> days.</p>
  <form method="post" action="security.php" data-confirm="Delete harmless entries older than 30 days?">
    <?php echo csrf_field(); ?>
    <button class="btn" type="submit" name="tidy" value="1">Tidy up</button>
  </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
