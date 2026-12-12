<?php
// One visitor: every page they opened, in order, with the time spent on each
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$vid = q('id', 40);
if (!preg_match('/^[a-f0-9]{32}$|^test[a-z0-9-]{1,28}$/', $vid) || !analytics_db_ready()) {
    flash('error', 'That visitor was not found.');
    redirect('visitors.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forget'])) {
    verify_csrf();
    $n = analytics_forget_visitor($vid);
    flash('success', 'Visitor deleted with everything recorded about them (' . $n . ' records).');
    redirect('visitors.php');
}

$stmt = db()->prepare('SELECT v.*, l.isp, l.is_proxy FROM site_visitors v LEFT JOIN ip_locations l ON l.ip = v.ip WHERE v.visitor_id = ?');
$stmt->execute([$vid]);
$v = $stmt->fetch();
$timeline = analytics_timeline($vid);
if (!$v && !$timeline) {
    flash('error', 'That visitor was not found (they may have been deleted after ' . ANALYTICS_RETENTION_DAYS . ' days).');
    redirect('visitors.php');
}
// group pages into visits
$visits = [];
foreach ($timeline as $r) {
    $visits[$r['session_id']][] = $r;
}
$visits = array_reverse($visits, true);   // newest visit first
$related = [];
foreach (['consent_logs' => 'Disclaimer agreements', 'enquiries' => 'Enquiries', 'chat_conversations' => 'Chats'] as $table => $label) {
    try {
        $s = db()->prepare("SELECT COUNT(*) FROM `$table` WHERE visitor_id = ?");
        $s->execute([$vid]);
        $related[$label] = (int) $s->fetchColumn();
    } catch (PDOException $ex) {
        // not set up yet
    }
}

$admin_title = 'Visitor';
$admin_nav = 'visitors';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <p class="crumb"><a href="visitors.php">&larr; Who visited</a></p>
    <h1>Visitor <span class="mono">#<?php echo e(substr($vid, 0, 8)); ?></span></h1>
    <?php if ($v): ?>
      <p>First seen <?php echo e(when_label($v['first_seen'])); ?> · last seen <?php echo e(when_label($v['last_seen'])); ?></p>
    <?php endif; ?>
  </div>
  <form method="post" data-confirm="Delete this visitor and everything recorded about them? This cannot be undone.">
    <?php echo csrf_field(); ?>
    <button class="btn btn--danger" type="submit" name="forget" value="1">Delete this visitor</button>
  </form>
</div>
<?php echo personal_data_notice(); ?>

<?php if ($v): ?>
  <section class="card">
    <dl class="kv kv--grid">
      <dt>IP address</dt><dd class="mono"><?php echo e($v['ip']); ?>
        <?php if (!empty($v['is_proxy'])): ?><span class="badge badge--warn">VPN / hosting</span><?php endif; ?></dd>
      <dt>Place</dt><dd><?php echo e(place_label($v) ?: 'Unknown'); ?></dd>
      <dt>Internet provider</dt><dd><?php echo e($v['isp'] ?: '—'); ?></dd>
      <dt>Device</dt><dd><?php echo e($v['browser'] . ' · ' . $v['os'] . ' · ' . $v['device']); ?></dd>
      <dt>Visits</dt><dd><?php echo (int) $v['visits']; ?> visits · <?php echo (int) $v['views']; ?> pages</dd>
      <dt>First came from</dt><dd><?php echo e(source_label($v['first_source'], $v['first_referrer'])); ?> → <span class="mono"><?php echo e($v['first_path']); ?></span></dd>
      <?php foreach ($related as $label => $n): ?>
        <dt><?php echo e($label); ?></dt><dd><?php echo (int) $n; ?></dd>
      <?php endforeach; ?>
    </dl>
  </section>
<?php endif; ?>

<?php foreach ($visits as $sid => $views): $first = $views[0]; ?>
  <section class="card card--flush">
    <div class="card__head card__row">
      <h2 class="card__title"><?php echo e(when_label($first['created_at'], 'D d M Y, h:i A')); ?></h2>
      <span class="muted"><?php echo count($views); ?> page<?php echo count($views) === 1 ? '' : 's'; ?> ·
        <?php echo e(source_label($first['source'], $first['referrer_host'])); ?> · <?php echo e(place_label($first) ?: $first['ip']); ?></span>
    </div>
    <ol class="timeline">
      <?php foreach ($views as $r): ?>
        <li>
          <span class="timeline__time"><?php echo e(when_label($r['created_at'], 'h:i:s A')); ?></span>
          <span class="timeline__page">
            <strong><?php echo e($r['title'] !== '' ? preg_replace('~\s*\|.*$~', '', $r['title']) : $r['path']); ?></strong>
            <a class="mono muted" href="<?php echo e(site_page_href($r['path'])); ?>" target="_blank" rel="noopener"><?php echo e($r['path']); ?></a>
          </span>
          <span class="timeline__dur" title="Time until the next page<?php echo $r['seconds'] === null ? ' (last page of the visit: unknown)' : ''; ?>"><?php echo e(duration_label($r['seconds'])); ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
