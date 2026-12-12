<?php
// Who visited: one row per browser (visitor ID), newest first
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = analytics_db_ready();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    $vids = isset($_POST['vids']) && is_array($_POST['vids']) ? array_values(array_filter($_POST['vids'], function ($s) {
        return is_string($s) && preg_match('/^[a-f0-9]{32}$|^test[a-z0-9-]{1,28}$/', $s);
    })) : [];
    $n = 0;
    foreach ($vids as $vid) {
        $n += analytics_forget_visitor($vid);
    }
    flash($vids ? 'success' : 'error', $vids
        ? count($vids) . ' visitor' . (count($vids) === 1 ? '' : 's') . ' deleted with everything recorded about them (' . $n . ' records).'
        : 'Tick at least one visitor first.');
    redirect('visitors.php?' . http_build_query($_GET));
}

$f = ['q' => q('q', 80), 'country' => q('country', 80), 'device' => q('device'), 'browser' => q('browser', 60),
    'type' => q('type'), 'seen' => q('seen')];
$where = ['1'];
$params = [];
if ($f['q'] !== '') {
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    $where[] = '(v.ip LIKE ? OR v.city LIKE ? OR v.region LIKE ? OR l.isp LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
foreach (['country', 'device', 'browser'] as $k) {
    if ($f[$k] !== '') {
        $where[] = "v.$k = ?";
        $params[] = $f[$k];
    }
}
if ($f['type'] === 'new') {
    $where[] = 'v.visits = 1';
} elseif ($f['type'] === 'returning') {
    $where[] = 'v.visits > 1';
}
if ($f['seen'] === 'today') {
    $where[] = 'v.last_seen >= ?';
    $params[] = site_dt(site_now()->setTime(0, 0));
}
$wsql = implode(' AND ', $where);
$per = 25;
$pg = max(1, (int) q('p'));
$total = 0;
$rows = [];
$opts = ['country' => [], 'device' => [], 'browser' => []];
if ($db_ok) {
    $stmt = db()->prepare("SELECT COUNT(*) FROM site_visitors v LEFT JOIN ip_locations l ON l.ip = v.ip WHERE $wsql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $pg = min($pg, $pages);
    $stmt = db()->prepare("SELECT v.*, l.isp, l.is_proxy FROM site_visitors v LEFT JOIN ip_locations l ON l.ip = v.ip
        WHERE $wsql ORDER BY v.last_seen DESC LIMIT $per OFFSET " . (($pg - 1) * $per));
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach (array_keys($opts) as $k) {
        $opts[$k] = db()->query("SELECT DISTINCT `$k` FROM site_visitors WHERE `$k` <> '' ORDER BY `$k`")->fetchAll(PDO::FETCH_COLUMN);
    }
} else {
    $pages = 1;
}
$keep = array_filter($f, 'strlen');
$plink = function ($n) use ($keep) { return 'visitors.php?' . http_build_query(array_merge($keep, ['p' => $n])); };

$admin_title = 'Who visited';
$admin_nav = 'visitors';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Who visited</h1>
    <p>One row per browser. A person using two devices, or who clears cookies, appears more than once.</p>
  </div>
</div>
<?php echo personal_data_notice(); ?>

<section class="card">
  <form class="filters filters--visitors" method="get" action="visitors.php">
    <label class="filters__search">
      <span class="field__label">Search</span>
      <input class="input" type="search" name="q" value="<?php echo e($f['q']); ?>" placeholder="IP address, city or internet provider">
    </label>
    <?php foreach (['country' => 'Country', 'device' => 'Device', 'browser' => 'Browser'] as $k => $label): ?>
      <label>
        <span class="field__label"><?php echo $label; ?></span>
        <select class="input" name="<?php echo $k; ?>">
          <option value="">All</option>
          <?php foreach ($opts[$k] as $o): ?>
            <option <?php echo $f[$k] === $o ? 'selected' : ''; ?>><?php echo e($o); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endforeach; ?>
    <label>
      <span class="field__label">Visitors</span>
      <select class="input" name="type">
        <option value="">All</option>
        <option value="new" <?php echo $f['type'] === 'new' ? 'selected' : ''; ?>>New (one visit)</option>
        <option value="returning" <?php echo $f['type'] === 'returning' ? 'selected' : ''; ?>>Returning</option>
      </select>
    </label>
    <?php if ($f['seen'] !== ''): ?><input type="hidden" name="seen" value="<?php echo e($f['seen']); ?>"><?php endif; ?>
    <div class="filters__actions">
      <button class="btn btn--primary" type="submit">Apply</button>
      <a class="btn btn--ghost" href="visitors.php">Reset</a>
    </div>
  </form>
  <?php if ($f['seen'] === 'today'): ?><p class="card__hint">Showing visitors seen today. <a href="visitors.php">Show everyone</a></p><?php endif; ?>
</section>

<section class="card card--flush">
  <form id="visitors-bulk" method="post" action="visitors.php?<?php echo e(http_build_query($keep)); ?>" data-bulk
    data-confirm="Delete the ticked visitors and everything recorded about them (visits, consent records, chats, enquiries)?">
    <?php echo csrf_field(); ?>
  </form>
  <div class="card__head card__row">
    <h2 class="card__title">Visitors</h2>
    <div class="bulk-bar" data-bulk-bar="visitors-bulk">
      <span class="muted" data-bulk-count>0 ticked</span>
      <button class="btn btn--danger btn--sm" type="submit" form="visitors-bulk" data-bulk-needs>Delete ticked</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $total === 0 && !array_filter($f, 'strlen') ? 'No visitors recorded yet. They appear here after their first page view.' : 'No visitors match these filters.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead>
          <tr>
            <th class="col-check"><input type="checkbox" form="visitors-bulk" data-check-all aria-label="Tick all visitors on this page"></th>
            <th>Last seen</th>
            <th>IP address</th>
            <th>Place</th>
            <th>Internet provider</th>
            <th>Device</th>
            <th>Visits</th>
            <th>Pages</th>
            <th>Landing page</th>
            <th>Source</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="col-check"><input type="checkbox" name="vids[]" value="<?php echo e($r['visitor_id']); ?>" form="visitors-bulk" aria-label="Tick this visitor"></td>
              <td data-label="Last seen"><a href="visitor.php?id=<?php echo e($r['visitor_id']); ?>"><?php echo e(ago_label($r['last_seen'])); ?></a></td>
              <td data-label="IP address">
                <a class="mono" href="visitor.php?id=<?php echo e($r['visitor_id']); ?>"><?php echo e($r['ip']); ?></a>
                <?php if (!empty($r['is_proxy'])): ?><span class="badge badge--warn" title="Hosting, proxy or VPN network">VPN</span><?php endif; ?>
              </td>
              <td data-label="Place"><?php echo e(implode(', ', array_filter([$r['city'], $r['region']], 'strlen')) ?: 'Unknown'); ?>
                <small class="muted"><?php echo e($r['country']); ?></small></td>
              <td data-label="Internet provider"><?php echo e($r['isp'] ?: '—'); ?></td>
              <td data-label="Device"><?php echo e($r['browser']); ?> <small class="muted"><?php echo e($r['os'] . ' · ' . $r['device']); ?></small></td>
              <td data-label="Visits"><?php echo (int) $r['visits']; ?><?php if ($r['visits'] > 1): ?> <span class="badge badge--on">back</span><?php endif; ?></td>
              <td data-label="Pages"><?php echo (int) $r['views']; ?></td>
              <td data-label="Landing page"><span class="mono"><?php echo e($r['first_path']); ?></span></td>
              <td data-label="Source"><?php echo e(source_label($r['first_source'], $r['first_referrer'])); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'visitor' : 'visitors'); ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
