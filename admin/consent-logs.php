<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/consent.php';
require_login();

// ==================== filters (all from the query string)
$now = consent_now();
$today = $now->format('Y-m-d');
$get = function ($k) { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : ''; };
$valid_date = function ($v) {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v, consent_tz());
    return $d && $d->format('Y-m-d') === $v ? $d : null;
};

$from = $valid_date($get('from')) ?: $now->modify('-29 days')->setTime(0, 0);
$to = $valid_date($get('to')) ?: $now->setTime(0, 0);
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$q = mb_substr($get('q'), 0, 80);
$device = in_array($get('device'), ['Desktop', 'Mobile', 'Tablet', 'Other'], true) ? $get('device') : '';
$status = in_array($get('status'), ['active', 'expired'], true) ? $get('status') : '';
$lang = in_array($get('lang'), ['en', 'hi'], true) ? $get('lang') : '';
$per_page = 50;
$page = max(1, (int) $get('page'));

$where = ['consented_at >= ?', 'consented_at < ?'];
$params = [consent_fmt($from), consent_fmt($to->modify('+1 day'))];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(ip LIKE ? OR device_name LIKE ? OR device_type LIKE ? OR os LIKE ? OR browser LIKE ? OR landing_page LIKE ? OR last_page LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like, $like, $like);
}
if ($device === 'Other') {
    $where[] = "device_type NOT IN ('Desktop', 'Mobile', 'Tablet')";
} elseif ($device !== '') {
    $where[] = 'device_type = ?';
    $params[] = $device;
}
if ($status === 'active') {
    $where[] = 'expires_at > ?';
    $params[] = consent_fmt($now);
} elseif ($status === 'expired') {
    $where[] = 'expires_at <= ?';
    $params[] = consent_fmt($now);
}
if ($lang !== '') {
    $where[] = 'language = ?';
    $params[] = $lang;
}
$where_sql = 'WHERE ' . implode(' AND ', $where);

$db_ok = consent_db_ready();
$query = function ($sql, $p = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($p);
    return $stmt;
};

// ==================== CSV export of the filtered records
if ($db_ok && $get('export') === 'csv') {
    $rows = $query("SELECT * FROM consent_logs $where_sql ORDER BY consented_at DESC, id DESC LIMIT 50000", $params);
    $cell = function ($v) {   // stop spreadsheet formulas in visitor-supplied text
        $v = (string) $v;
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="consent-logs-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['IP address', 'Device type', 'Device', 'Operating system', 'Browser', 'Browser version',
        'Consent date', 'Consent time', 'Last visit', 'Consent expires', 'Status', 'Landing page', 'Last page', 'Language', 'Visitor ID']);
    foreach ($rows as $r) {
        $c = new DateTimeImmutable($r['consented_at'], consent_tz());
        fputcsv($out, array_map($cell, [
            $r['ip'], $r['device_type'], $r['device_name'], $r['os'], $r['browser'], $r['browser_version'],
            $c->format('Y-m-d'), $c->format('H:i:s'), $r['last_visit_at'], $r['expires_at'],
            $r['expires_at'] > consent_fmt($now) ? 'Active' : 'Expired',
            $r['landing_page'], $r['last_page'], $r['language'] === 'hi' ? 'Hindi' : 'English', $r['visitor_id'],
        ]));
    }
    fclose($out);
    exit;
}

// ==================== figures
$stats = ['today' => 0, 'week' => 0, 'active' => 0, 'total' => 0];
$summary = ['records' => 0, 'visitors' => 0, 'ips' => 0];
$report = [];
$records = [];
if ($db_ok) {
    $stats = $query('SELECT
            SUM(consented_at >= ?) AS today,
            SUM(consented_at >= ?) AS week,
            SUM(expires_at > ?) AS active,
            COUNT(*) AS total
        FROM consent_logs', [
        consent_fmt($now->setTime(0, 0)), consent_fmt($now->modify('-6 days')->setTime(0, 0)), consent_fmt($now),
    ])->fetch();
    $summary = $query("SELECT COUNT(*) AS records, COUNT(DISTINCT visitor_id) AS visitors, COUNT(DISTINCT ip) AS ips
        FROM consent_logs $where_sql", $params)->fetch();
    $report = $query("SELECT DATE(consented_at) AS day, COUNT(*) AS consents,
            COUNT(DISTINCT visitor_id) AS visitors, COUNT(DISTINCT ip) AS ips,
            SUM(device_type = 'Desktop') AS desktop, SUM(device_type = 'Mobile') AS mobile,
            SUM(device_type = 'Tablet') AS tablet, SUM(language = 'hi') AS hindi
        FROM consent_logs $where_sql GROUP BY DATE(consented_at) ORDER BY day DESC", $params)->fetchAll();
    $pages = max(1, (int) ceil($summary['records'] / $per_page));
    $page = min($page, $pages);
    $records = $query("SELECT * FROM consent_logs $where_sql ORDER BY consented_at DESC, id DESC LIMIT "
        . $per_page . ' OFFSET ' . (($page - 1) * $per_page), $params)->fetchAll();
} else {
    $pages = 1;
}

// links that keep the current filters
$filters = array_filter([
    'q' => $q, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'),
    'device' => $device, 'status' => $status, 'lang' => $lang,
], 'strlen');
$link = function ($extra = []) use ($filters) {
    return 'consent-logs.php?' . http_build_query(array_merge($filters, $extra));
};
$when = function ($value, $format = 'd M Y, h:i A') {
    return (new DateTimeImmutable($value, consent_tz()))->format($format);
};
$ranges = [
    'Today' => [$today, $today],
    'Last 7 days' => [$now->modify('-6 days')->format('Y-m-d'), $today],
    'Last 30 days' => [$now->modify('-29 days')->format('Y-m-d'), $today],
    'This month' => [$now->format('Y-m-01'), $today],
];

$admin_title = 'Consent Logs';
$admin_nav = 'consent';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Consent Logs</h1>
    <p>Every “I Agree” on the disclaimer popup. Consent lasts <?php echo CONSENT_HOURS; ?> hours per visitor and IP address; times are
      Indian Standard Time. <a href="popup.php">Edit the popup</a></p>
  </div>
  <a class="btn btn--ghost" href="<?php echo e($link(['export' => 'csv'])); ?>">Export CSV</a>
</div>

<?php if (!$db_ok): ?>
  <div class="alert alert--error" role="alert">The consent log table could not be reached. Check the database connection.</div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat"><span class="stat__num"><?php echo (int) $stats['today']; ?></span><span class="stat__label">Consents today</span></div>
  <div class="stat"><span class="stat__num"><?php echo (int) $stats['week']; ?></span><span class="stat__label">Last 7 days</span></div>
  <div class="stat"><span class="stat__num"><?php echo (int) $stats['active']; ?></span><span class="stat__label">Active now (within <?php echo CONSENT_HOURS; ?> h)</span></div>
  <div class="stat"><span class="stat__num"><?php echo (int) $stats['total']; ?></span><span class="stat__label">All records</span></div>
</div>

<section class="card">
  <form class="filters" method="get" action="consent-logs.php">
    <label class="filters__search">
      <span class="field__label">Search</span>
      <input class="input" type="search" name="q" value="<?php echo e($q); ?>" placeholder="IP, device, OS, browser or page">
    </label>
    <label>
      <span class="field__label">From</span>
      <input class="input" type="date" name="from" value="<?php echo e($from->format('Y-m-d')); ?>" max="<?php echo e($today); ?>">
    </label>
    <label>
      <span class="field__label">To</span>
      <input class="input" type="date" name="to" value="<?php echo e($to->format('Y-m-d')); ?>" max="<?php echo e($today); ?>">
    </label>
    <label>
      <span class="field__label">Device</span>
      <select class="input" name="device">
        <option value="">All devices</option>
        <?php foreach (['Desktop', 'Mobile', 'Tablet', 'Other'] as $d): ?>
          <option value="<?php echo $d; ?>" <?php echo $device === $d ? 'selected' : ''; ?>><?php echo $d; ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span class="field__label">Status</span>
      <select class="input" name="status">
        <option value="">All</option>
        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="expired" <?php echo $status === 'expired' ? 'selected' : ''; ?>>Expired</option>
      </select>
    </label>
    <label>
      <span class="field__label">Language</span>
      <select class="input" name="lang">
        <option value="">All</option>
        <option value="en" <?php echo $lang === 'en' ? 'selected' : ''; ?>>English</option>
        <option value="hi" <?php echo $lang === 'hi' ? 'selected' : ''; ?>>Hindi</option>
      </select>
    </label>
    <div class="filters__actions">
      <button class="btn btn--primary" type="submit">Apply</button>
      <a class="btn btn--ghost" href="consent-logs.php">Reset</a>
    </div>
  </form>
  <p class="filters__quick">
    Quick range:
    <?php foreach ($ranges as $label => [$rf, $rt]): ?>
      <a href="<?php echo e('consent-logs.php?' . http_build_query(array_merge($filters, ['from' => $rf, 'to' => $rt]))); ?>"
        class="<?php echo $from->format('Y-m-d') === $rf && $to->format('Y-m-d') === $rt ? 'is-active' : ''; ?>"><?php echo e($label); ?></a>
    <?php endforeach; ?>
  </p>
  <p class="card__hint">
    <strong><?php echo (int) $summary['records']; ?></strong> consent<?php echo (int) $summary['records'] === 1 ? '' : 's'; ?>
    from <strong><?php echo (int) $summary['visitors']; ?></strong> visitor<?php echo (int) $summary['visitors'] === 1 ? '' : 's'; ?>
    and <strong><?php echo (int) $summary['ips']; ?></strong> IP address<?php echo (int) $summary['ips'] === 1 ? '' : 'es'; ?>,
    <?php echo e($from->format('d M Y')); ?> – <?php echo e($to->format('d M Y')); ?>.
  </p>
</section>

<section class="card card--flush">
  <div class="card__head">
    <h2 class="card__title">Date-wise report</h2>
    <p class="card__hint">Visitors are counted by visitor ID: several people can share one IP address.</p>
  </div>
  <?php if (!$report): ?>
    <p class="empty">No consents in this period.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--report">
        <thead>
          <tr>
            <th>Date</th><th>Consents</th><th>Visitors</th><th>IP addresses</th>
            <th>Desktop</th><th>Mobile</th><th>Tablet</th><th>Hindi tab</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report as $r): ?>
            <tr>
              <td data-label="Date"><a href="<?php echo e($link(['from' => $r['day'], 'to' => $r['day'], 'page' => null])); ?>"><?php echo e($when($r['day'], 'D, d M Y')); ?></a></td>
              <td data-label="Consents"><strong><?php echo (int) $r['consents']; ?></strong></td>
              <td data-label="Visitors"><?php echo (int) $r['visitors']; ?></td>
              <td data-label="IP addresses"><?php echo (int) $r['ips']; ?></td>
              <td data-label="Desktop"><?php echo (int) $r['desktop']; ?></td>
              <td data-label="Mobile"><?php echo (int) $r['mobile']; ?></td>
              <td data-label="Tablet"><?php echo (int) $r['tablet']; ?></td>
              <td data-label="Hindi tab"><?php echo (int) $r['hindi']; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="card card--flush">
  <div class="card__head card__row">
    <h2 class="card__title">Visitor consent records</h2>
    <?php if ($pages > 1): ?><span class="muted">Page <?php echo $page; ?> of <?php echo $pages; ?></span><?php endif; ?>
  </div>
  <?php if (!$records): ?>
    <p class="empty">No records match these filters.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--logs">
        <thead>
          <tr>
            <th>IP address</th>
            <th>Device</th>
            <th>Operating system</th>
            <th>Browser</th>
            <th>Consent date</th>
            <th>Consent time</th>
            <th>Last visit</th>
            <th>Consent expires</th>
            <th>Landing page</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $r): ?>
            <?php $active = $r['expires_at'] > consent_fmt($now); ?>
            <tr>
              <td data-label="IP address">
                <a class="mono" href="<?php echo e($link(['q' => $r['ip'], 'page' => null])); ?>" title="Show all records for this IP"><?php echo e($r['ip']); ?></a>
                <small class="muted mono" title="Visitor ID">#<?php echo e(substr($r['visitor_id'], 0, 8)); ?></small>
              </td>
              <td data-label="Device">
                <strong><?php echo e($r['device_name'] ?: '—'); ?></strong>
                <small class="muted"><?php echo e($r['device_type']); ?></small>
              </td>
              <td data-label="Operating system"><?php echo e($r['os']); ?></td>
              <td data-label="Browser"><?php echo e($r['browser']); ?> <small class="muted"><?php echo e($r['browser_version']); ?></small></td>
              <td data-label="Consent date"><?php echo e($when($r['consented_at'], 'd M Y')); ?></td>
              <td data-label="Consent time"><?php echo e($when($r['consented_at'], 'h:i:s A')); ?></td>
              <td data-label="Last visit">
                <?php echo e($when($r['last_visit_at'])); ?>
                <?php if ($r['last_page'] !== '' && $r['last_page'] !== $r['landing_page']): ?>
                  <small class="muted">on <?php echo e($r['last_page']); ?></small>
                <?php endif; ?>
              </td>
              <td data-label="Consent expires">
                <?php echo e($when($r['expires_at'])); ?>
                <span class="badge <?php echo $active ? 'badge--on' : 'badge--off'; ?>"><?php echo $active ? 'Active' : 'Expired'; ?></span>
              </td>
              <td data-label="Landing page">
                <?php echo e($r['landing_page'] ?: '—'); ?>
                <?php if ($r['language'] === 'hi'): ?><small class="muted">Agreed on Hindi tab</small><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pages">
        <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="<?php echo e($link(['page' => $page - 1])); ?>">&larr; Newer</a><?php endif; ?>
        <span class="muted">Page <?php echo $page; ?> of <?php echo $pages; ?></span>
        <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="<?php echo e($link(['page' => $page + 1])); ?>">Older &rarr;</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
