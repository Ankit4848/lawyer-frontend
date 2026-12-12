<?php
// Live visitors: who is on the site now (map + table, refreshed every 15 s) and every visit
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = analytics_db_ready();
$tab = q('tab') === 'visits' ? 'visits' : 'now';

// ---- delete visits / clear the whole log
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    if (isset($_POST['clear_all'])) {
        if (trim((string) ($_POST['confirm_word'] ?? '')) === 'CLEAR') {
            $n = (int) db()->query('SELECT COUNT(*) FROM page_views')->fetchColumn();
            db()->exec('DELETE FROM page_views');
            db()->exec('DELETE FROM site_visitors');
            flash('success', 'The visit log was cleared (' . $n . ' page views deleted).');
        } else {
            flash('error', 'Type CLEAR in capitals to clear the whole log.');
        }
    } else {
        $sids = isset($_POST['sids']) && is_array($_POST['sids']) ? array_values(array_filter($_POST['sids'], function ($s) {
            return is_string($s) && preg_match('/^[a-f0-9]{32}$|^test[a-z0-9-]{1,28}$/', $s);
        })) : [];
        if ($sids) {
            $in = implode(',', array_fill(0, count($sids), '?'));
            $stmt = db()->prepare("DELETE FROM page_views WHERE session_id IN ($in)");
            $stmt->execute($sids);
            flash('success', count($sids) . ' visit' . (count($sids) === 1 ? '' : 's') . ' deleted (' . $stmt->rowCount() . ' page views).');
        } else {
            flash('error', 'Tick at least one visit first.');
        }
    }
    redirect('visitors-live.php?' . http_build_query(array_merge($_GET, ['tab' => 'visits'])));
}

$live = $db_ok ? live_payload() : ['pins' => [], 'rows' => [], 'count' => 0];

// ---- every visit
$f = ['page' => q('page_q'), 'ip' => q('ip', 45), 'device' => q('device'), 'source' => q('source'), 'country' => q('country', 80),
    'from' => q('from'), 'to' => q('to')];
$from = valid_day($f['from']) ?: site_now()->modify('-29 days')->setTime(0, 0);
$to = valid_day($f['to']) ?: site_now()->setTime(0, 0);
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$where = ['created_at >= ?', 'created_at < ?'];
$params = [site_dt($from), site_dt($to->modify('+1 day'))];
if ($f['ip'] !== '') {
    $where[] = 'ip LIKE ?';
    $params[] = addcslashes($f['ip'], '%_\\') . '%';
}
if (in_array($f['device'], ['Desktop', 'Mobile', 'Tablet'], true)) {
    $where[] = 'device = ?';
    $params[] = $f['device'];
}
if (array_key_exists($f['source'], analytics_source_labels())) {
    $where[] = 'source = ?';
    $params[] = $f['source'];
}
if ($f['country'] !== '') {
    $where[] = 'country = ?';
    $params[] = $f['country'];
}
if ($f['page'] !== '') {
    $where[] = 'session_id IN (SELECT session_id FROM page_views WHERE path LIKE ? OR title LIKE ?)';
    $like = '%' . addcslashes($f['page'], '%_\\') . '%';
    array_push($params, $like, $like);
}
$wsql = implode(' AND ', $where);
$per = 25;
$pg = max(1, (int) q('p'));
$total = 0;
$visits = [];
$countries = [];
if ($db_ok) {
    $stmt = db()->prepare("SELECT COUNT(DISTINCT session_id) FROM page_views WHERE $wsql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $pg = min($pg, $pages);
    $stmt = db()->prepare("SELECT session_id, MIN(id) AS first_id, MAX(id) AS last_id, COUNT(*) AS pages,
            MIN(created_at) AS started, MAX(created_at) AS ended
        FROM page_views WHERE $wsql GROUP BY session_id ORDER BY started DESC LIMIT $per OFFSET " . (($pg - 1) * $per));
    $stmt->execute($params);
    $visits = $stmt->fetchAll();
    $ids = [];
    foreach ($visits as $v) {
        $ids[] = (int) $v['first_id'];
        $ids[] = (int) $v['last_id'];
    }
    $views = [];
    if ($ids) {
        foreach (db()->query('SELECT pv.*, l.is_proxy, l.isp FROM page_views pv LEFT JOIN ip_locations l ON l.ip = pv.ip WHERE pv.id IN (' . implode(',', $ids) . ')') as $r) {
            $views[$r['id']] = $r;
        }
    }
    foreach ($visits as &$v) {
        $v['first'] = $views[$v['first_id']] ?? null;
        $v['last'] = $views[$v['last_id']] ?? null;
    }
    unset($v);
    $countries = db()->query("SELECT DISTINCT country FROM page_views WHERE country <> '' ORDER BY country")->fetchAll(PDO::FETCH_COLUMN);
} else {
    $pages = 1;
}
$keep = array_filter(['tab' => 'visits', 'page_q' => $f['page'], 'ip' => $f['ip'], 'device' => $f['device'], 'source' => $f['source'],
    'country' => $f['country'], 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')], 'strlen');
$plink = function ($n) use ($keep) { return 'visitors-live.php?' . http_build_query(array_merge($keep, ['p' => $n])); };

$admin_title = 'Live visitors';
$admin_nav = 'live';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Live visitors</h1>
    <p>People on the website in the last <?php echo ANALYTICS_ONLINE_MINUTES; ?> minutes, refreshed every 15 seconds, and every visit before that.</p>
  </div>
</div>
<?php echo personal_data_notice(); ?>

<nav class="tabs" aria-label="Live visitors">
  <a class="tabs__tab<?php echo $tab === 'now' ? ' is-active' : ''; ?>" href="visitors-live.php">Here now <span class="count-badge count-badge--info" data-live-count><?php echo (int) $live['count']; ?></span></a>
  <a class="tabs__tab<?php echo $tab === 'visits' ? ' is-active' : ''; ?>" href="visitors-live.php?tab=visits">Every visit</a>
</nav>

<?php if ($tab === 'now'): ?>
  <section class="card card--flush">
    <div class="card__head card__row">
      <h2 class="card__title">Map</h2>
      <span class="muted">Updated <span data-live-time><?php echo e($live['time'] ?? ''); ?></span></span>
    </div>
    <div class="card__body"><?php echo live_map_html($live['pins'], 'analytics-api.php?a=live'); ?></div>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Here now</h2></div>
    <?php include __DIR__ . '/includes/live-table.php'; ?>
  </section>
<?php else: ?>
  <section class="card">
    <form class="filters filters--visits" method="get" action="visitors-live.php">
      <input type="hidden" name="tab" value="visits">
      <label class="filters__search">
        <span class="field__label">Page</span>
        <input class="input" type="search" name="page_q" value="<?php echo e($f['page']); ?>" placeholder="Address or title">
      </label>
      <label>
        <span class="field__label">IP address</span>
        <input class="input" type="search" name="ip" value="<?php echo e($f['ip']); ?>" placeholder="Starts with…">
      </label>
      <label>
        <span class="field__label">Device</span>
        <select class="input" name="device">
          <option value="">All</option>
          <?php foreach (['Desktop', 'Mobile', 'Tablet'] as $d): ?>
            <option <?php echo $f['device'] === $d ? 'selected' : ''; ?>><?php echo $d; ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        <span class="field__label">Source</span>
        <select class="input" name="source">
          <option value="">All</option>
          <?php foreach (analytics_source_labels() as $k => $l): ?>
            <option value="<?php echo e($k); ?>" <?php echo $f['source'] === $k ? 'selected' : ''; ?>><?php echo e($l); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        <span class="field__label">Country</span>
        <select class="input" name="country">
          <option value="">All</option>
          <?php foreach ($countries as $c): ?>
            <option <?php echo $f['country'] === $c ? 'selected' : ''; ?>><?php echo e($c); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        <span class="field__label">From</span>
        <input class="input" type="date" name="from" value="<?php echo e($from->format('Y-m-d')); ?>">
      </label>
      <label>
        <span class="field__label">To</span>
        <input class="input" type="date" name="to" value="<?php echo e($to->format('Y-m-d')); ?>">
      </label>
      <div class="filters__actions">
        <button class="btn btn--primary" type="submit">Apply</button>
        <a class="btn btn--ghost" href="visitors-live.php?tab=visits">Reset</a>
      </div>
    </form>
  </section>

  <section class="card card--flush">
    <form id="visits-bulk" method="post" action="visitors-live.php?<?php echo e(http_build_query($keep)); ?>" data-bulk
      data-confirm="Delete the ticked visits and all their page views?">
      <?php echo csrf_field(); ?>
    </form>
    <div class="card__head card__row">
      <h2 class="card__title">Every visit</h2>
      <div class="bulk-bar" data-bulk-bar="visits-bulk">
        <span class="muted" data-bulk-count>0 ticked</span>
        <button class="btn btn--danger btn--sm" type="submit" form="visits-bulk" data-bulk-needs>Delete ticked</button>
      </div>
    </div>
    <?php if (!$visits): ?>
      <p class="empty">No visits match these filters.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table table--stack">
          <thead>
            <tr>
              <th class="col-check"><input type="checkbox" form="visits-bulk" data-check-all aria-label="Tick all visits on this page"></th>
              <th>Started</th>
              <th>Address</th>
              <th>Place</th>
              <th>Device</th>
              <th>Came from</th>
              <th>Landing page</th>
              <th>Pages</th>
              <th>Last page</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($visits as $v): $a = $v['first']; $z = $v['last']; if (!$a) continue; ?>
              <tr>
                <td class="col-check"><input type="checkbox" name="sids[]" value="<?php echo e($v['session_id']); ?>" form="visits-bulk" aria-label="Tick this visit"></td>
                <td data-label="Started"><?php echo e(when_label($v['started'], 'd M, h:i A')); ?>
                  <small class="muted"><?php echo e(duration_label(strtotime($v['ended']) - strtotime($v['started']))); ?> visit</small></td>
                <td data-label="Address">
                  <a class="mono" href="visitor.php?id=<?php echo e($a['visitor_id']); ?>"><?php echo e($a['ip']); ?></a>
                  <?php if (!empty($a['is_proxy'])): ?><span class="badge badge--warn" title="<?php echo e($a['isp']); ?>">VPN</span><?php endif; ?>
                  <?php if ($a['is_new']): ?><small class="muted">first visit</small><?php endif; ?>
                </td>
                <td data-label="Place"><?php echo e(place_label($a) ?: 'Unknown'); ?></td>
                <td data-label="Device"><?php echo e($a['device']); ?> <small class="muted"><?php echo e($a['browser'] . ' · ' . $a['os']); ?></small></td>
                <td data-label="Came from"><?php echo e(source_label($a['source'], $a['referrer_host'])); ?>
                  <?php if ($a['utm_campaign'] !== ''): ?><small class="muted">Campaign: <?php echo e($a['utm_campaign']); ?></small><?php endif; ?></td>
                <td data-label="Landing page"><a class="mono" href="<?php echo e(site_page_href($a['path'])); ?>" target="_blank" rel="noopener"><?php echo e($a['path']); ?></a></td>
                <td data-label="Pages"><?php echo (int) $v['pages']; ?></td>
                <td data-label="Last page"><span class="mono"><?php echo e($z ? $z['path'] : '—'); ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'visit' : 'visits'); ?>
  </section>

  <section class="card card--danger-zone">
    <h2 class="card__title">Clear the whole log</h2>
    <p class="card__hint">Deletes every recorded page view and visitor. Dead links, locations and consent records are kept. This cannot be undone.</p>
    <form method="post" class="inline-form" action="visitors-live.php?tab=visits">
      <?php echo csrf_field(); ?>
      <label class="field">
        <span class="field__label">Type CLEAR to confirm</span>
        <input class="input" type="text" name="confirm_word" autocomplete="off" pattern="CLEAR" required>
      </label>
      <button class="btn btn--danger" type="submit" name="clear_all" value="1">Clear the whole log</button>
    </form>
  </section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
