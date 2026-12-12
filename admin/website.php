<?php
// Website dashboard: traffic at a glance, the live map and things to act on
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/enquiries.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

// ---- visitor-address setting (which header holds the real IP behind a proxy / CDN)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['client_ip_header'])) {
    verify_csrf();
    $h = (string) $_POST['client_ip_header'];
    if (array_key_exists($h, client_ip_header_options())) {
        set_setting('client_ip_header', $h);
        flash('success', 'Visitor address setting saved.');
    }
    redirect('website.php');
}

$db_ok = analytics_db_ready();
$days = period_days();
[$from, $to, $prev_from] = analytics_period($days);
$link = function ($d) { return 'website.php?days=' . $d; };

$t = $p = ['visitors' => 0, 'new_visitors' => 0, 'views' => 0, 'visits' => 0];
$daily = $sources = $devices = $referrers = $pages = $dead = [];
$online = 0;
$today_visitors = 0;
$live = ['pins' => [], 'rows' => [], 'count' => 0];
$extra = ['enquiries' => [0, 0], 'consents' => [0, 0], 'chats' => [0, 0]];
if ($db_ok) {
    $t = analytics_totals($from, $to);
    $p = analytics_totals($prev_from, $from);
    $daily = analytics_daily($from, $to);
    $src = analytics_breakdown('source', $from, $to, 'visits', 8);
    foreach ($src as &$s) {
        $s['label'] = source_label($s['label']);
    }
    unset($s);
    $sources = $src;
    $devices = analytics_breakdown('device', $from, $to, 'visitors', 5);
    $referrers = analytics_breakdown('referrer_host', $from, $to, 'visits', 8);
    $pages = analytics_breakdown('path', $from, $to, 'views', 10);
    foreach ($pages as &$pg) {
        $pg['sub'] = $pg['label'];
        $pg['label'] = $pg['title'] !== '' ? preg_replace('~\s*\|.*$~', '', $pg['title']) : $pg['label'];
        $pg['href'] = site_page_href($pg['sub']);
    }
    unset($pg);
    $dead = db()->query('SELECT * FROM site_not_found WHERE dismissed = 0 ORDER BY human_hits DESC, hits DESC, last_seen DESC LIMIT 6')->fetchAll();
    $online = analytics_online_count();
    $today_visitors = analytics_totals(site_now()->setTime(0, 0), $to)['visitors'];
    $live = live_payload();

    // figures from other areas (each counts only once that area exists)
    $count_between = function ($sql, $a, $b) {
        try {
            $stmt = db()->prepare($sql);
            $stmt->execute([site_dt($a), site_dt($b)]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $ex) {
            return 0;
        }
    };
    $pairs = [
        'consents' => 'SELECT COUNT(*) FROM consent_logs WHERE consented_at >= ? AND consented_at < ?',
        'enquiries' => 'SELECT COUNT(*) FROM enquiries WHERE created_at >= ? AND created_at < ?',
        'chats' => 'SELECT COUNT(*) FROM chat_conversations WHERE created_at >= ? AND created_at < ?',
    ];
    foreach ($pairs as $k => $sql) {
        $extra[$k] = [$count_between($sql, $from, $to), $count_between($sql, $prev_from, $from)];
    }
}
$to_answer = function_exists('enquiries_open_count') ? enquiries_open_count() : 0;
$unread_chats = function_exists('chat_unread_count') ? chat_unread_count() : 0;
$latest_enquiries = function_exists('enquiries_latest') ? enquiries_latest(5) : [];

$admin_title = 'Website';
$admin_nav = 'website';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Website</h1>
    <p>Visitors to the public website over the last <?php echo $days; ?> days, compared with the <?php echo $days; ?> days before.
      Admins, search-engine robots and the server itself are not counted.</p>
  </div>
  <?php echo period_switch_html($days, $link); ?>
</div>

<?php if (!$db_ok): ?>
  <div class="alert alert--error" role="alert">The visitor tables could not be reached. Check the database connection.</div>
<?php endif; ?>

<?php if (client_ip_uncertain()): ?>
  <div class="alert alert--warn" role="status">
    <strong>One setting to confirm:</strong> this website runs behind a proxy or CDN, so the visitor's address must be confirmed once.
    Until then the firewall only logs and does not block. <a href="#visitor-address">Confirm it below</a>.
  </div>
<?php endif; ?>

<div class="quick-links">
  <a class="quick-link<?php echo $to_answer ? ' is-alert' : ''; ?>" href="enquiries.php"><strong><?php echo (int) $to_answer; ?></strong> enquiries to answer</a>
  <a class="quick-link<?php echo $unread_chats ? ' is-alert' : ''; ?>" href="chats.php"><strong><?php echo (int) $unread_chats; ?></strong> unread chats</a>
  <a class="quick-link" href="visitors.php?seen=today"><strong><?php echo (int) $today_visitors; ?></strong> visitors today</a>
  <a class="quick-link is-live" href="visitors-live.php"><strong data-live-count><?php echo (int) $online; ?></strong> on the site now</a>
</div>

<div class="stat-grid stat-grid--6">
  <?php
  echo stat_html('Visitors', $t['visitors'], change_html($t['visitors'], $p['visitors']), 'visitors.php');
  echo stat_html('New visitors', $t['new_visitors'], change_html($t['new_visitors'], $p['new_visitors']), 'visitors.php?type=new');
  echo stat_html('Page views', $t['views'], change_html($t['views'], $p['views']), 'visitor-report.php?days=' . $days);
  echo stat_html('Enquiries', $extra['enquiries'][0], change_html($extra['enquiries'][0], $extra['enquiries'][1]), 'enquiries.php');
  echo stat_html('Disclaimer agreements', $extra['consents'][0], change_html($extra['consents'][0], $extra['consents'][1]), 'consent-logs.php');
  echo stat_html('Chats', $extra['chats'][0], change_html($extra['chats'][0], $extra['chats'][1]), 'chats.php');
  ?>
</div>

<div class="grid-2 grid-2--wide">
  <section class="card card--flush">
    <div class="card__head card__row">
      <h2 class="card__title">On the site now</h2>
      <a class="btn btn--ghost btn--sm" href="visitors-live.php">Live visitors</a>
    </div>
    <div class="card__body"><?php echo live_map_html($live['pins'], 'analytics-api.php?a=live', true); ?></div>
  </section>
  <section class="card card--flush">
    <div class="card__head card__row">
      <h2 class="card__title">Visitors per day</h2>
      <a class="btn btn--ghost btn--sm" href="visitor-report.php?days=<?php echo $days; ?>">Full report</a>
    </div>
    <div class="card__body">
      <?php echo column_chart_html(daily_points($daily), 'Visitors per day, last ' . $days . ' days', $days > 30 ? 7 : ($days > 7 ? 3 : 1)); ?>
    </div>
  </section>
</div>

<div class="grid-4">
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Where visits came from</h2></div>
    <?php echo bar_list_html($sources, 'No visits in this period.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Devices</h2></div>
    <?php echo bar_list_html($devices, 'No visitors in this period.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Referring sites</h2></div>
    <?php echo bar_list_html($referrers, 'No visits from other websites yet.'); ?>
  </section>
  <section class="card card--flush">
    <div class="card__head"><h2 class="card__title">Top pages</h2></div>
    <?php echo bar_list_html($pages, 'No page views in this period.', false); ?>
  </section>
</div>

<div class="grid-2">
  <section class="card card--flush">
    <div class="card__head card__row">
      <h2 class="card__title">Dead links</h2>
      <a class="btn btn--ghost btn--sm" href="visitor-report.php?days=<?php echo $days; ?>#dead-links">All dead links</a>
    </div>
    <?php if (!$dead): ?>
      <p class="empty empty--sm">No missing pages have been requested. Addresses that do not exist will be listed here.</p>
    <?php else: ?>
      <ul class="row-list">
        <?php foreach ($dead as $d): ?>
          <li>
            <span class="row-list__main">
              <span class="mono"><?php echo e($d['path']); ?></span>
              <small class="muted"><?php echo (int) $d['human_hits']; ?> people · <?php echo (int) ($d['hits'] - $d['human_hits']); ?> robots<?php
                echo $d['referrer_host'] !== '' ? ' · from ' . e($d['referrer_host']) : ''; ?> · <?php echo e(ago_label($d['last_seen'])); ?></small>
            </span>
            <a class="btn btn--sm" href="redirects.php?from=<?php echo e(rawurlencode($d['path'])); ?>">Fix</a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="card card--flush">
    <div class="card__head card__row">
      <h2 class="card__title">Latest enquiries</h2>
      <a class="btn btn--ghost btn--sm" href="enquiries.php">Inbox</a>
    </div>
    <?php if (!$latest_enquiries): ?>
      <p class="empty empty--sm">No enquiries yet. Messages sent from the contact and consultation forms will appear here.</p>
    <?php else: ?>
      <ul class="row-list">
        <?php foreach ($latest_enquiries as $q): ?>
          <li>
            <span class="row-list__main">
              <a href="enquiry.php?id=<?php echo (int) $q['id']; ?>"><strong><?php echo e($q['name']); ?></strong></a>
              <small class="muted"><?php echo e(mb_strimwidth($q['subject'] ?: $q['message'], 0, 70, '…')); ?> · <?php echo e(ago_label($q['created_at'])); ?></small>
            </span>
            <span class="badge <?php echo $q['status'] === 'answered' ? 'badge--off' : 'badge--on'; ?>"><?php echo $q['status'] === 'answered' ? 'Answered' : 'To answer'; ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="card card--flush">
  <div class="card__head card__row">
    <h2 class="card__title">Live visitors</h2>
    <span class="muted"><span data-live-count><?php echo (int) $online; ?></span> on the site in the last <?php echo ANALYTICS_ONLINE_MINUTES; ?> minutes</span>
  </div>
  <?php include __DIR__ . '/includes/live-table.php'; ?>
</section>

<section class="card" id="visitor-address">
  <h2 class="card__title">Visitor address</h2>
  <p class="card__hint">If the website runs behind a proxy or CDN, every visitor can appear with the proxy's address.
    Compare the values below with your real address (search “what is my IP”) and pick the one that matches.</p>
  <dl class="kv">
    <dt>Connecting address (REMOTE_ADDR)</dt><dd class="mono"><?php echo e($_SERVER['REMOTE_ADDR'] ?? '—'); ?></dd>
    <?php foreach (['HTTP_X_FORWARDED_FOR' => 'X-Forwarded-For', 'HTTP_X_REAL_IP' => 'X-Real-IP', 'HTTP_CF_CONNECTING_IP' => 'CF-Connecting-IP'] as $k => $label): ?>
      <dt><?php echo e($label); ?></dt><dd class="mono"><?php echo e(isset($_SERVER[$k]) ? mb_substr($_SERVER[$k], 0, 120) : '—'); ?></dd>
    <?php endforeach; ?>
    <dt>Used now</dt><dd class="mono"><strong><?php echo e(client_ip()); ?></strong></dd>
  </dl>
  <form method="post" class="inline-form">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="field__label">Read the visitor's address from</span>
      <select class="input" name="client_ip_header">
        <?php foreach (client_ip_header_options() as $k => $label): ?>
          <option value="<?php echo e($k); ?>" <?php echo get_setting('client_ip_header') === $k ? 'selected' : ''; ?>><?php echo e($label); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn btn--primary" type="submit">Save</button>
  </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
