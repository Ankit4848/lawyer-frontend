<?php
// One enquiry: the message, ways to reply, and the pages the visitor read before writing
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/enquiries.php';
require_once __DIR__ . '/includes/ui.php';
require_login();
enquiries_ready();

$id = (int) q('id');
$s = db()->prepare('SELECT * FROM enquiries WHERE id = ?');
$s->execute([$id]);
$r = $s->fetch();
if (!$r) {
    flash('error', 'That enquiry was not found (enquiries are deleted after ' . ANALYTICS_RETENTION_DAYS . ' days).');
    redirect('enquiries.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'delete') {
        db()->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
        flash('success', 'Enquiry deleted.');
        redirect('enquiries.php');
    }
    $answered = $do === 'answered';
    db()->prepare('UPDATE enquiries SET status = ?, answered_at = ? WHERE id = ?')
        ->execute([$answered ? 'answered' : 'new', $answered ? site_dt(site_now()) : null, $id]);
    flash('success', $answered ? 'Marked as answered.' : 'Marked as to answer.');
    redirect($answered ? 'enquiries.php' : 'enquiry.php?id=' . $id);
}

$pages = [];
if ($r['visitor_id'] !== '' && analytics_db_ready()) {
    $p = db()->prepare('SELECT path, title, created_at FROM page_views WHERE visitor_id = ? AND created_at <= ? ORDER BY id DESC LIMIT 30');
    $p->execute([$r['visitor_id'], $r['created_at']]);
    $pages = array_reverse($p->fetchAll());
}
$wa = enquiry_wa_number($r['phone']);
$greet = 'Hello ' . $r['name'] . ', this is the office of ' . site('brand_name') . ' replying to your enquiry from the website.';

$admin_title = 'Enquiry from ' . ($r['name'] ?: 'visitor');
$admin_nav = 'enquiries';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <p class="crumb"><a href="enquiries.php">&larr; Enquiries</a></p>
    <h1><?php echo e($r['name'] ?: 'Enquiry'); ?></h1>
    <p><?php echo e(ENQUIRY_KINDS[$r['kind']] ?? $r['kind']); ?> · received <?php echo e(when_label($r['created_at'])); ?>
      · <span class="badge <?php echo $r['status'] === 'new' ? 'badge--danger' : 'badge--off'; ?>"><?php echo $r['status'] === 'new' ? 'To answer' : 'Answered ' . e(ago_label((string) $r['answered_at'])); ?></span></p>
  </div>
  <form method="post" action="enquiry.php?id=<?php echo $id; ?>"><?php echo csrf_field(); ?>
    <?php if ($r['status'] === 'new'): ?>
      <button class="btn btn--primary" type="submit" name="do" value="answered">Mark answered</button>
    <?php else: ?>
      <button class="btn" type="submit" name="do" value="new">Mark to answer</button>
    <?php endif; ?>
  </form>
</div>
<?php echo personal_data_notice(); ?>

<div class="chat-layout">
  <div class="stack">
    <section class="card">
      <h2 class="card__title"><?php echo e($r['subject'] ?: 'Message'); ?></h2>
      <div class="enquiry-text"><?php echo nl2br(e($r['message'])); ?></div>
    </section>
    <section class="card">
      <h2 class="card__title">Reply</h2>
      <div class="actions">
        <?php if ($wa !== ''): ?>
          <a class="btn btn--primary" href="https://api.whatsapp.com/send?phone=<?php echo e($wa); ?>&amp;text=<?php echo e(rawurlencode($greet)); ?>" target="_blank" rel="noopener">WhatsApp <?php echo e($r['phone']); ?></a>
          <a class="btn" href="tel:<?php echo e(preg_replace('~[^\d+]~', '', $r['phone'])); ?>">Call</a>
        <?php endif; ?>
        <?php if ($r['email'] !== '' && $r['email'] !== 'N/A'): ?>
          <a class="btn" href="mailto:<?php echo e($r['email']); ?>?subject=<?php echo e(rawurlencode('Re: ' . ($r['subject'] ?: 'Your enquiry'))); ?>&amp;body=<?php echo e(rawurlencode($greet . "\n\n")); ?>">Email <?php echo e($r['email']); ?></a>
        <?php endif; ?>
        <?php if ($wa === '' && ($r['email'] === '' || $r['email'] === 'N/A')): ?><p class="muted">No phone number or email was given.</p><?php endif; ?>
      </div>
    </section>
  </div>
  <aside class="stack">
    <section class="card">
      <h2 class="card__title">Details</h2>
      <dl class="kv kv--grid">
        <dt>Phone</dt><dd><?php echo e($r['phone'] ?: '—'); ?></dd>
        <dt>Email</dt><dd class="break"><?php echo e($r['email'] ?: '—'); ?></dd>
        <dt>Place</dt><dd><?php echo e($r['place'] ?: 'Unknown'); ?></dd>
        <dt>Sent from</dt><dd class="mono break"><?php echo e($r['page'] ?: '—'); ?></dd>
        <dt>IP address</dt><dd class="mono"><?php echo e($r['ip']); ?></dd>
        <?php if ($r['visitor_id'] !== '' && analytics_db_ready()): ?><dt>Browsing</dt><dd><a href="visitor.php?id=<?php echo e($r['visitor_id']); ?>">All their visits</a></dd><?php endif; ?>
      </dl>
    </section>
    <section class="card card--flush">
      <div class="card__head"><h2 class="card__title">Pages read before writing</h2></div>
      <?php if (!$pages): ?><p class="empty empty--sm">No page views recorded for this visitor.</p><?php else: ?>
        <ol class="timeline timeline--compact">
          <?php foreach ($pages as $p): ?>
            <li><span class="timeline__time"><?php echo e(when_label($p['created_at'], 'h:i A')); ?></span>
              <span class="timeline__page"><?php echo e($p['title'] !== '' ? preg_replace('~\s*\|.*$~', '', $p['title']) : $p['path']); ?><small class="mono muted"><?php echo e($p['path']); ?></small></span></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
    <form method="post" action="enquiry.php?id=<?php echo $id; ?>" data-confirm="Delete this enquiry?"><?php echo csrf_field(); ?>
      <button class="btn btn--danger btn--sm" type="submit" name="do" value="delete">Delete enquiry</button></form>
  </aside>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
