<?php
// Enquiries: copies of the contact, consultation and practice-area forms (they also went to WhatsApp)
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/enquiries.php';
require_once __DIR__ . '/includes/ui.php';
require_login();
enquiries_ready();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ids = post_ids();
    $act = (string) ($_POST['act'] ?? '');
    if ($ids && in_array($act, ['answered', 'new', 'delete'], true)) {
        $in = implode(',', $ids);
        if ($act === 'delete') {
            db()->exec("DELETE FROM enquiries WHERE id IN ($in)");
        } else {
            db()->prepare("UPDATE enquiries SET status = ?, answered_at = " . ($act === 'answered' ? '?' : 'NULL') . " WHERE id IN ($in)")
                ->execute($act === 'answered' ? ['answered', site_dt(site_now())] : ['new']);
        }
        flash('success', count($ids) . ' enquir' . (count($ids) === 1 ? 'y' : 'ies') . ' ' . ['answered' => 'marked answered', 'new' => 'marked to answer', 'delete' => 'deleted'][$act] . '.');
    } else {
        flash('error', 'Tick at least one enquiry and choose an action.');
    }
    redirect('enquiries.php?' . http_build_query($_GET));
}

$show = in_array(q('show'), ['new', 'answered', 'all'], true) ? q('show') : 'new';
$qs = q('q', 80);
$where = ['1'];
$params = [];
if ($show !== 'all') {
    $where[] = 'status = ?';
    $params[] = $show;
}
if ($qs !== '') {
    $like = '%' . addcslashes($qs, '%_\\') . '%';
    $where[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ? OR place LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
$wsql = implode(' AND ', $where);
$per = 25;
$pg = max(1, (int) q('p'));
$s = db()->prepare("SELECT COUNT(*) FROM enquiries WHERE $wsql");
$s->execute($params);
$total = (int) $s->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$pg = min($pg, $pages);
$s = db()->prepare("SELECT * FROM enquiries WHERE $wsql ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per));
$s->execute($params);
$rows = $s->fetchAll();
$counts = db()->query("SELECT SUM(status = 'new') AS n, SUM(status = 'answered') AS a, COUNT(*) AS t FROM enquiries")->fetch();
$keep = array_filter(['show' => $show, 'q' => $qs], 'strlen');
$plink = function ($n) use ($keep) { return 'enquiries.php?' . http_build_query(array_merge($keep, ['p' => $n])); };

$admin_title = 'Enquiries';
$admin_nav = 'enquiries';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Enquiries</h1>
    <p>A copy of every enquiry sent from the website forms. The visitor also sent it to the office on WhatsApp. Kept for <?php echo ANALYTICS_RETENTION_DAYS; ?> days.</p>
  </div>
</div>
<?php echo personal_data_notice(); ?>

<nav class="tabs" aria-label="Enquiries">
  <a class="tabs__tab<?php echo $show === 'new' ? ' is-active' : ''; ?>" href="enquiries.php">To answer <span class="count-badge count-badge--<?php echo (int) $counts['n'] ? 'alert' : 'info'; ?>"><?php echo (int) $counts['n']; ?></span></a>
  <a class="tabs__tab<?php echo $show === 'answered' ? ' is-active' : ''; ?>" href="enquiries.php?show=answered">Answered <span class="count-badge count-badge--info"><?php echo (int) $counts['a']; ?></span></a>
  <a class="tabs__tab<?php echo $show === 'all' ? ' is-active' : ''; ?>" href="enquiries.php?show=all">All <span class="count-badge count-badge--info"><?php echo (int) $counts['t']; ?></span></a>
</nav>

<section class="card card--flush">
  <form id="enq-bulk" method="post" action="enquiries.php?<?php echo e(http_build_query($keep)); ?>" data-confirm-delete="Delete the ticked enquiries?"><?php echo csrf_field(); ?></form>
  <div class="card__head card__row">
    <form class="inline-search" method="get" action="enquiries.php">
      <input type="hidden" name="show" value="<?php echo e($show); ?>">
      <input class="input input--sm" type="search" name="q" value="<?php echo e($qs); ?>" placeholder="Name, phone, email or words" aria-label="Search enquiries">
      <button class="btn btn--sm" type="submit">Search</button>
    </form>
    <div class="bulk-bar" data-bulk-bar="enq-bulk">
      <span class="muted" data-bulk-count>0 ticked</span>
      <select class="input input--sm" name="act" form="enq-bulk" aria-label="Action for ticked enquiries">
        <option value="answered">Mark answered</option><option value="new">Mark to answer</option><option value="delete">Delete</option>
      </select>
      <button class="btn btn--sm" type="submit" form="enq-bulk" data-bulk-needs>Apply</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $qs !== '' ? 'No enquiries match “' . e($qs) . '”.' : ($show === 'new' ? 'Nothing to answer. New enquiries from the website forms appear here.' : 'No enquiries yet.'); ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead><tr>
          <th class="col-check"><input type="checkbox" form="enq-bulk" data-check-all aria-label="Tick all enquiries"></th>
          <th>From</th><th>About</th><th>Received</th><th>Status</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr class="<?php echo $r['status'] === 'new' ? 'is-unread' : ''; ?>">
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $r['id']; ?>" form="enq-bulk" aria-label="Tick enquiry from <?php echo e($r['name']); ?>"></td>
              <td data-label="From"><a href="enquiry.php?id=<?php echo (int) $r['id']; ?>"><strong><?php echo e($r['name'] ?: '—'); ?></strong></a>
                <small class="muted"><?php echo e(implode(' · ', array_filter([$r['phone'], $r['email'], $r['place']], 'strlen'))); ?></small></td>
              <td data-label="About"><?php echo e($r['subject'] ?: (ENQUIRY_KINDS[$r['kind']] ?? $r['kind'])); ?>
                <small class="muted"><?php echo e(ENQUIRY_KINDS[$r['kind']] ?? $r['kind']); ?></small></td>
              <td data-label="Received"><?php echo e(ago_label($r['created_at'])); ?></td>
              <td data-label="Status"><span class="badge <?php echo $r['status'] === 'new' ? 'badge--danger' : 'badge--off'; ?>"><?php echo $r['status'] === 'new' ? 'To answer' : 'Answered'; ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'enquiry' : 'enquiries'); ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
