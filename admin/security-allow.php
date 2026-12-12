<?php
// Never blocked: the allow list (single addresses or CIDR ranges)
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/firewall.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = fw_db_ready();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    if (isset($_POST['add_ip'])) {
        $ip = fw_normalise_cidr($_POST['add_ip']);
        if ($ip === '') {
            flash('error', 'Enter an IP address such as 203.0.113.5, or a range such as 203.0.113.0/24.');
        } else {
            db()->prepare('INSERT INTO firewall_allow (ip, note, created_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note)')
                ->execute([$ip, mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 120), site_dt(site_now())]);
            // an allowed address is unblocked at once
            foreach (db()->query('SELECT ip FROM firewall_blocks')->fetchAll(PDO::FETCH_COLUMN) as $b) {
                if (ip_in_cidr($b, $ip)) {
                    db()->prepare('DELETE FROM firewall_blocks WHERE ip = ?')->execute([$b]);
                }
            }
            flash('success', $ip . ' will never be blocked.');
        }
    } else {
        $ids = post_ids();
        if (isset($_POST['remove_one'])) {
            $ids = [(int) $_POST['remove_one']];
        }
        if ($ids) {
            db()->exec('DELETE FROM firewall_allow WHERE id IN (' . implode(',', $ids) . ')');
            flash('success', count($ids) . ' entr' . (count($ids) === 1 ? 'y' : 'ies') . ' removed from the list.');
        } else {
            flash('error', 'Tick at least one entry first.');
        }
    }
    redirect('security-allow.php');
}

$q = q('q', 64);
$rows = [];
$staff = [];
if ($db_ok) {
    $where = '1';
    $params = [];
    if ($q !== '') {
        $where = '(ip LIKE ? OR note LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $params = [$like, $like];
    }
    $stmt = db()->prepare("SELECT * FROM firewall_allow WHERE $where ORDER BY created_at DESC LIMIT 500");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if (staff_ips_ready()) {
        $s = db()->prepare('SELECT * FROM staff_ips WHERE last_seen > ? ORDER BY last_seen DESC');
        $s->execute([site_dt(site_now()->modify('-30 days'))]);
        $staff = $s->fetchAll();
    }
}

$admin_title = 'Never blocked';
$admin_nav = 'allow';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Never blocked</h1>
    <p>Addresses on this list are still logged, but the firewall never blocks them. Private and local addresses, and addresses that signed in to admin in the last 30 days, are always allowed.</p>
  </div>
  <a class="btn btn--ghost" href="security.php">Security log</a>
</div>

<section class="card">
  <h2 class="card__title">Add an address or range</h2>
  <p class="card__hint">Your address right now: <strong class="mono"><?php echo e(client_ip()); ?></strong></p>
  <form method="post" class="inline-form" action="security-allow.php">
    <?php echo csrf_field(); ?>
    <label class="field"><span class="field__label">IP address or CIDR range</span>
      <input class="input mono" type="text" name="add_ip" required placeholder="203.0.113.5 or 203.0.113.0/24"></label>
    <label class="field"><span class="field__label">Note</span>
      <input class="input" type="text" name="note" maxlength="120" placeholder="e.g. Office broadband"></label>
    <button class="btn btn--primary" type="submit">Add</button>
  </form>
</section>

<section class="card card--flush">
  <form id="allow-bulk" method="post" action="security-allow.php" data-confirm="Remove the ticked entries from the list?">
    <?php echo csrf_field(); ?>
  </form>
  <div class="card__head card__row">
    <form class="inline-search" method="get" action="security-allow.php">
      <input class="input input--sm" type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search address or note" aria-label="Search the list">
      <button class="btn btn--sm" type="submit">Search</button>
    </form>
    <div class="bulk-bar" data-bulk-bar="allow-bulk">
      <span class="muted" data-bulk-count>0 ticked</span>
      <button class="btn btn--danger btn--sm" type="submit" form="allow-bulk" data-bulk-needs>Remove ticked</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $q !== '' ? 'Nothing on the list matches.' : 'The list is empty. Add the office broadband address so it is never blocked.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead><tr>
          <th class="col-check"><input type="checkbox" form="allow-bulk" data-check-all aria-label="Tick all"></th>
          <th>Address or range</th><th>Note</th><th>Added</th><th class="col-actions">Actions</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $r['id']; ?>" form="allow-bulk" aria-label="Tick <?php echo e($r['ip']); ?>"></td>
              <td data-label="Address or range"><span class="mono"><?php echo e($r['ip']); ?></span></td>
              <td data-label="Note"><?php echo e($r['note'] ?: '—'); ?></td>
              <td data-label="Added"><?php echo e(when_label($r['created_at'], 'd M Y')); ?></td>
              <td class="col-actions" data-label="Actions"><button class="btn btn--sm" type="submit" form="allow-bulk" name="remove_one" value="<?php echo (int) $r['id']; ?>">Remove</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="card card--flush">
  <div class="card__head"><h2 class="card__title">Admin addresses (automatic)</h2>
    <p class="card__hint">Addresses used to sign in to admin in the last 30 days.</p></div>
  <?php if (!$staff): ?>
    <p class="empty empty--sm">None yet.</p>
  <?php else: ?>
    <ul class="row-list">
      <?php foreach ($staff as $s): ?>
        <li><span class="row-list__main mono"><?php echo e($s['ip']); ?></span><small class="muted"><?php echo e(ago_label($s['last_seen'])); ?></small></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
