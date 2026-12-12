<?php
// Blocked addresses: unblock, or block one by hand
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/firewall.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = fw_db_ready();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    if (isset($_POST['block_ip'])) {
        $ip = trim((string) $_POST['block_ip']);
        $hours = max(1, min(24 * 365, (int) ($_POST['hours'] ?? 24)));
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            flash('error', 'Enter a valid IP address.');
        } elseif (ip_is_local($ip)) {
            flash('error', 'Private and local addresses cannot be blocked.');
        } elseif ($ip === client_ip()) {
            flash('error', 'That is your own address; blocking it would lock you out.');
        } else {
            fw_block($ip, trim((string) ($_POST['reason'] ?? '')) ?: 'Blocked by an admin', $hours, true);
            flash('success', $ip . ' is blocked for ' . $hours . ' hour' . ($hours === 1 ? '' : 's') . '.');
        }
    } else {
        $ips = isset($_POST['ips']) && is_array($_POST['ips']) ? array_values(array_filter($_POST['ips'], function ($v) {
            return is_string($v) && filter_var($v, FILTER_VALIDATE_IP);
        })) : [];
        if (isset($_POST['unblock_one']) && filter_var($_POST['unblock_one'], FILTER_VALIDATE_IP)) {
            $ips = [(string) $_POST['unblock_one']];
        }
        if ($ips) {
            $in = implode(',', array_fill(0, count($ips), '?'));
            db()->prepare("DELETE FROM firewall_blocks WHERE ip IN ($in)")->execute($ips);
            flash('success', count($ips) . ' address' . (count($ips) === 1 ? '' : 'es') . ' unblocked.');
        } else {
            flash('error', 'Tick at least one address first.');
        }
    }
    redirect('security-blocked.php' . (q('show') === 'all' ? '?show=all' : ''));
}

$show_all = q('show') === 'all';
$q = q('q', 45);
$rows = [];
$total = 0;
$per = 30;
$pg = max(1, (int) q('p'));
if ($db_ok) {
    $where = $show_all ? '1' : 'b.until > ?';
    $params = $show_all ? [] : [site_dt(site_now())];
    if ($q !== '') {
        $where .= ' AND (b.ip LIKE ? OR b.reason LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($params, $like, $like);
    }
    $stmt = db()->prepare("SELECT COUNT(*) FROM firewall_blocks b WHERE $where");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $pg = min($pg, $pages);
    $stmt = db()->prepare("SELECT b.*, l.city, l.region, l.country, l.isp FROM firewall_blocks b LEFT JOIN ip_locations l ON l.ip = b.ip
        WHERE $where ORDER BY b.created_at DESC LIMIT $per OFFSET " . (($pg - 1) * $per));
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} else {
    $pages = 1;
}
$keep = array_filter(['show' => $show_all ? 'all' : '', 'q' => $q], 'strlen');
$plink = function ($n) use ($keep) { return 'security-blocked.php?' . http_build_query(array_merge($keep, ['p' => $n])); };
$nowdt = site_dt(site_now());

$admin_title = 'Blocked addresses';
$admin_nav = 'blocked';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Blocked addresses</h1>
    <p>These addresses get a short “access paused” page instead of the website until the block ends.</p>
  </div>
  <a class="btn btn--ghost" href="security.php">Security log</a>
</div>
<?php echo personal_data_notice(); ?>

<section class="card">
  <h2 class="card__title">Block an address</h2>
  <form method="post" class="inline-form" action="security-blocked.php">
    <?php echo csrf_field(); ?>
    <label class="field"><span class="field__label">IP address</span>
      <input class="input mono" type="text" name="block_ip" required placeholder="e.g. 203.0.113.5" inputmode="decimal"></label>
    <label class="field field--narrow"><span class="field__label">For</span>
      <select class="input" name="hours">
        <option value="24">24 hours</option><option value="168">7 days</option><option value="720">30 days</option><option value="8760">1 year</option>
      </select></label>
    <label class="field"><span class="field__label">Reason (optional)</span>
      <input class="input" type="text" name="reason" maxlength="120"></label>
    <button class="btn btn--primary" type="submit">Block</button>
  </form>
</section>

<section class="card card--flush">
  <form id="blk-bulk" method="post" action="security-blocked.php<?php echo $show_all ? '?show=all' : ''; ?>" data-confirm="Unblock the ticked addresses?">
    <?php echo csrf_field(); ?>
  </form>
  <div class="card__head card__row">
    <form class="inline-search" method="get" action="security-blocked.php">
      <?php if ($show_all): ?><input type="hidden" name="show" value="all"><?php endif; ?>
      <input class="input input--sm" type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search address or reason" aria-label="Search blocked addresses">
      <button class="btn btn--sm" type="submit">Search</button>
    </form>
    <div class="bulk-bar" data-bulk-bar="blk-bulk">
      <a class="btn btn--ghost btn--sm" href="security-blocked.php<?php echo $show_all ? '' : '?show=all'; ?>"><?php echo $show_all ? 'Active only' : 'Include ended blocks'; ?></a>
      <span class="muted" data-bulk-count>0 ticked</span>
      <button class="btn btn--sm" type="submit" form="blk-bulk" data-bulk-needs>Unblock ticked</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $q !== '' ? 'No blocked addresses match.' : 'No address is blocked right now.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead><tr>
          <th class="col-check"><input type="checkbox" form="blk-bulk" data-check-all aria-label="Tick all"></th>
          <th>Address</th><th>Reason</th><th>Blocked</th><th>Until</th><th>Turned away</th><th class="col-actions">Actions</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $active = $r['until'] > $nowdt; ?>
            <tr>
              <td class="col-check"><input type="checkbox" name="ips[]" value="<?php echo e($r['ip']); ?>" form="blk-bulk" aria-label="Tick <?php echo e($r['ip']); ?>"></td>
              <td data-label="Address"><a class="mono" href="security.php?q=<?php echo e(rawurlencode($r['ip'])); ?>"><?php echo e($r['ip']); ?></a>
                <small class="muted"><?php echo e(implode(' · ', array_filter([place_label($r), $r['isp']], 'strlen')) ?: ''); ?></small></td>
              <td data-label="Reason"><?php echo e($r['reason']); ?><?php if ($r['manual']): ?> <span class="badge badge--off">by admin</span><?php endif; ?></td>
              <td data-label="Blocked"><?php echo e(when_label($r['created_at'], 'd M, h:i A')); ?></td>
              <td data-label="Until"><?php echo e(when_label($r['until'], 'd M Y, h:i A')); ?>
                <?php if (!$active): ?><span class="badge badge--off">ended</span><?php endif; ?></td>
              <td data-label="Turned away"><?php echo (int) $r['hits']; ?></td>
              <td class="col-actions" data-label="Actions">
                <button class="btn btn--sm" type="submit" form="blk-bulk" name="unblock_one" value="<?php echo e($r['ip']); ?>">Unblock</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'address' : 'addresses'); ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
