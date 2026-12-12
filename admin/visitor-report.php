<?php
// Visitor report: everything about traffic in one period
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = analytics_db_ready();
$days = period_days();

// ---- dead links: hide / show again / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    $ids = post_ids();
    $act = (string) ($_POST['act'] ?? '');
    if (isset($_POST['hide_one'])) {
        $ids = [(int) $_POST['hide_one']];
        $act = 'hide';
    }
    if ($ids && in_array($act, ['hide', 'show', 'delete'], true)) {
        $in = implode(',', $ids);
        if ($act === 'delete') {
            db()->exec("DELETE FROM site_not_found WHERE id IN ($in)");
        } else {
            db()->exec('UPDATE site_not_found SET dismissed = ' . ($act === 'hide' ? 1 : 0) . " WHERE id IN ($in)");
        }
        flash('success', count($ids) . ' dead link' . (count($ids) === 1 ? '' : 's') . ' ' . ['hide' => 'hidden', 'show' => 'shown again', 'delete' => 'deleted'][$act] . '.');
    } else {
        flash('error', 'Tick at least one dead link and choose an action.');
    }
    redirect('visitor-report.php?days=' . $days . (q('dead') === 'hidden' ? '&dead=hidden' : '') . '#dead-links');
}

[$from, $to, $prev_from] = analytics_period($days);
$link = function ($d) { return 'visitor-report.php?days=' . $d; };
$empty = ['visitors' => 0, 'new_visitors' => 0, 'views' => 0, 'visits' => 0];
$t = $p = $empty;
$data = array_fill_keys(['daily', 'pages', 'entries', 'sources', 'devices', 'referrers', 'campaigns', 'countries',
    'regions', 'cities', 'browsers', 'os'], []);
$hourly = array_fill(0, 24, 0);
$dead = [];
$show_hidden = q('dead') === 'hidden';
if ($db_ok) {
    $t = analytics_totals($from, $to);
    $p = analytics_totals($prev_from, $from);
    $data['daily'] = analytics_daily($from, $to);
    $hourly = analytics_hourly($from, $to);
    $page_rows = function ($rows) {
        foreach ($rows as &$r) {
            $r['sub'] = $r['label'];
            $r['label'] = ($r['title'] ?? '') !== '' ? preg_replace('~\s*\|.*$~', '', $r['title']) : $r['label'];
            $r['href'] = site_page_href($r['sub']);
        }
        return $rows;
    };
    $data['pages'] = $page_rows(analytics_breakdown('path', $from, $to, 'views', 50));
    $data['entries'] = $page_rows(analytics_breakdown('path', $from, $to, 'visits', 15));
    $data['sources'] = array_map(function ($r) { $r['label'] = source_label($r['label']); return $r; }, analytics_breakdown('source', $from, $to, 'visits', 8));
    $data['devices'] = analytics_breakdown('device', $from, $to, 'visitors', 5);
    $data['referrers'] = analytics_breakdown('referrer_host', $from, $to, 'visits', 15);
    $data['campaigns'] = analytics_breakdown('utm_campaign', $from, $to, 'visits', 15);
    $data['countries'] = analytics_breakdown('country', $from, $to, 'visitors', 15);
    $data['regions'] = analytics_breakdown('region', $from, $to, 'visitors', 15);
    $data['cities'] = analytics_breakdown('city', $from, $to, 'visitors', 15);
    $data['browsers'] = analytics_breakdown('browser', $from, $to, 'visitors', 10);
    $data['os'] = analytics_breakdown('os', $from, $to, 'visitors', 10);
    $stmt = db()->prepare('SELECT * FROM site_not_found WHERE dismissed = ? ORDER BY human_hits DESC, hits DESC, last_seen DESC LIMIT 200');
    $stmt->execute([$show_hidden ? 1 : 0]);
    $dead = $stmt->fetchAll();
}
$hour_points = [];
foreach ($hourly as $h => $n) {
    $label = date('g A', mktime($h, 0, 0));
    $hour_points[] = ['label' => $label, 'axis' => $h % 3 === 0 ? date('ga', mktime($h, 0, 0)) : '', 'value' => $n,
        'tip' => $label . '–' . date('g A', mktime(($h + 1) % 24, 0, 0)) . ': ' . $n . ' page view' . ($n === 1 ? '' : 's')];
}

$admin_title = 'Visitor report';
$admin_nav = 'report';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Visitor report</h1>
    <p><?php echo e($from->format('d M Y')); ?> – <?php echo e($to->modify('-1 day')->format('d M Y')); ?>, compared with the <?php echo $days; ?> days before. Times are Indian Standard Time.</p>
  </div>
  <?php echo period_switch_html($days, $link); ?>
</div>

<div class="stat-grid">
  <?php
  echo stat_html('Visitors', $t['visitors'], change_html($t['visitors'], $p['visitors']));
  echo stat_html('New visitors', $t['new_visitors'], change_html($t['new_visitors'], $p['new_visitors']));
  echo stat_html('Visits', $t['visits'], change_html($t['visits'], $p['visits']));
  echo stat_html('Page views', $t['views'], change_html($t['views'], $p['views']));
  ?>
</div>

<section class="card card--flush">
  <div class="card__head"><h2 class="card__title">Daily traffic</h2><p class="card__hint">Visitors per day; point at a bar for visitors and pages.</p></div>
  <div class="card__body"><?php echo column_chart_html(daily_points($data['daily']), 'Visitors per day', $days > 30 ? 7 : ($days > 7 ? 3 : 1)); ?></div>
</section>

<div class="grid-2">
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Every page</h2><p class="card__hint">Page views</p></div>
    <?php echo bar_list_html($data['pages'], 'No page views in this period.', false); ?>
  </section>
  <div class="stack">
    <section class="card card--flush">
      <div class="card__head"><h2 class="card__title">Entry pages</h2><p class="card__hint">Where visits started</p></div>
      <?php echo bar_list_html($data['entries'], 'No visits in this period.'); ?>
    </section>
    <section class="card card--flush">
      <div class="card__head"><h2 class="card__title">Sources</h2></div>
      <?php echo bar_list_html($data['sources'], 'No visits in this period.'); ?>
    </section>
  </div>
</div>

<div class="grid-3">
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Devices</h2></div>
    <?php echo bar_list_html($data['devices'], 'No visitors yet.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Referring sites</h2></div>
    <?php echo bar_list_html($data['referrers'], 'No visits from other websites.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Campaigns (UTM)</h2></div>
    <?php echo bar_list_html($data['campaigns'], 'No links with utm_campaign were used.'); ?>
  </section>
</div>

<section class="card card--flush" id="dead-links">
  <form id="dead-bulk" method="post" action="visitor-report.php?days=<?php echo $days; ?><?php echo $show_hidden ? '&amp;dead=hidden' : ''; ?>">
    <?php echo csrf_field(); ?>
  </form>
  <div class="card__head card__row">
    <div>
      <h2 class="card__title">Dead links</h2>
      <p class="card__hint">Addresses that do not exist, with the site that linked to them. Use Redirect to send people to the right page.</p>
    </div>
    <div class="bulk-bar" data-bulk-bar="dead-bulk">
      <a class="btn btn--ghost btn--sm" href="visitor-report.php?days=<?php echo $days; ?><?php echo $show_hidden ? '' : '&amp;dead=hidden'; ?>#dead-links"><?php echo $show_hidden ? 'Show active' : 'Show hidden'; ?></a>
      <span class="muted" data-bulk-count>0 ticked</span>
      <select class="input input--sm" name="act" form="dead-bulk" aria-label="Action for ticked dead links">
        <option value="<?php echo $show_hidden ? 'show' : 'hide'; ?>"><?php echo $show_hidden ? 'Show again' : 'Hide'; ?></option>
        <option value="delete">Delete</option>
      </select>
      <button class="btn btn--sm" type="submit" form="dead-bulk" data-bulk-needs>Apply</button>
    </div>
  </div>
  <?php if (!$dead): ?>
    <p class="empty"><?php echo $show_hidden ? 'No hidden dead links.' : 'No missing pages have been requested.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead>
          <tr>
            <th class="col-check"><input type="checkbox" form="dead-bulk" data-check-all aria-label="Tick all dead links"></th>
            <th>Address</th><th>People</th><th>Robots</th><th>Linked from</th><th>Last seen</th><th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dead as $d): ?>
            <tr>
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $d['id']; ?>" form="dead-bulk" aria-label="Tick this dead link"></td>
              <td data-label="Address"><span class="mono break"><?php echo e($d['path']); ?></span></td>
              <td data-label="People"><?php echo (int) $d['human_hits']; ?></td>
              <td data-label="Robots"><?php echo (int) ($d['hits'] - $d['human_hits']); ?></td>
              <td data-label="Linked from"><?php if ($d['referrer'] !== ''): ?><span class="break"><?php echo e($d['referrer_host']); ?></span>
                <small class="muted break"><?php echo e(mb_strimwidth($d['referrer'], 0, 80, '…')); ?></small><?php else: ?>—<?php endif; ?></td>
              <td data-label="Last seen"><?php echo e(ago_label($d['last_seen'])); ?></td>
              <td class="col-actions" data-label="Actions">
                <div class="actions">
                  <a class="btn btn--sm" href="redirects.php?from=<?php echo e(rawurlencode($d['path'])); ?>">Redirect</a>
                  <?php if (!$show_hidden): ?>
                    <button class="btn btn--ghost btn--sm" type="submit" form="dead-bulk" name="hide_one" value="<?php echo (int) $d['id']; ?>">Hide</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<div class="grid-3">
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Countries</h2></div>
    <?php echo bar_list_html($data['countries'], 'No locations yet.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Regions</h2></div>
    <?php echo bar_list_html($data['regions'], 'No locations yet.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Cities</h2></div>
    <?php echo bar_list_html($data['cities'], 'No locations yet.'); ?>
  </section>
</div>

<div class="grid-3">
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Browsers</h2></div>
    <?php echo bar_list_html($data['browsers'], 'No visitors yet.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Operating systems</h2></div>
    <?php echo bar_list_html($data['os'], 'No visitors yet.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Busiest hours</h2><p class="card__hint">Page views by hour of day</p></div>
    <div class="card__body"><?php echo column_chart_html($hour_points, 'Page views by hour of day'); ?></div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
