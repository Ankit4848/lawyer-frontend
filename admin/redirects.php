<?php
// Redirects: send old or wrong addresses to the right page, or mark them as gone
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/redirects.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

$db_ok = redirects_ready();
analytics_db_ready();
$codes = [301 => 'Moved (301)', 302 => 'Temporary (302)', 410 => 'Gone (410)'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db_ok) {
    verify_csrf();
    $back = 'redirects.php?' . http_build_query(array_diff_key($_GET, ['from' => 1]));
    if (isset($_POST['save_rule'])) {
        $id = (int) ($_POST['id'] ?? 0);
        [$ok, $msg] = redirect_save_rule($id, $_POST);
        flash($ok ? 'success' : 'error', $msg);
        if (!$ok && !$id) {
            $back = 'redirects.php?' . http_build_query(['from' => (string) ($_POST['from_path'] ?? ''), 'to' => (string) ($_POST['to_path'] ?? '')]);
        }
    } else {
        $ids = post_ids();
        $act = (string) ($_POST['act'] ?? '');
        if ($ids && in_array($act, ['on', 'off', 'delete'], true)) {
            $in = implode(',', $ids);
            if ($act === 'delete') {
                db()->exec("DELETE FROM redirects WHERE id IN ($in)");
            } else {
                db()->exec('UPDATE redirects SET active = ' . ($act === 'on' ? 1 : 0) . " WHERE id IN ($in)");
            }
            flash('success', count($ids) . ' rule' . (count($ids) === 1 ? '' : 's') . ' ' . ['on' => 'switched on', 'off' => 'switched off', 'delete' => 'deleted'][$act] . '.');
        } else {
            flash('error', 'Tick at least one rule and choose an action.');
        }
    }
    redirect($back);
}

// ---- list
$f = ['q' => q('q', 100), 'show' => q('show'), 'sort' => q('sort')];
$where = ['1'];
$params = [];
if ($f['q'] !== '') {
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    $where[] = '(from_path LIKE ? OR to_path LIKE ? OR note LIKE ?)';
    array_push($params, $like, $like, $like);
}
$shows = ['moved' => 'code = 301 AND active = 1', 'temporary' => 'code = 302 AND active = 1', 'gone' => 'code = 410 AND active = 1',
    'off' => 'active = 0', 'unused' => 'hits = 0'];
if (isset($shows[$f['show']])) {
    $where[] = $shows[$f['show']];
}
$sorts = ['newest' => 'id DESC', 'used' => 'hits DESC, id DESC', 'address' => 'from_path ASC'];
$order = $sorts[$f['sort']] ?? $sorts['newest'];
$wsql = implode(' AND ', $where);
$per = 30;
$pg = max(1, (int) q('p'));
$rows = [];
$total = 0;
$problems = [];
$counts = [];
if ($db_ok) {
    $s = db()->prepare("SELECT COUNT(*) FROM redirects WHERE $wsql");
    $s->execute($params);
    $total = (int) $s->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $pg = min($pg, $pages);
    $s = db()->prepare("SELECT * FROM redirects WHERE $wsql ORDER BY $order LIMIT $per OFFSET " . (($pg - 1) * $per));
    $s->execute($params);
    $rows = $s->fetchAll();
    $problems = redirect_problems();
    foreach ($shows as $k => $cond) {
        $counts[$k] = (int) db()->query("SELECT COUNT(*) FROM redirects WHERE $cond")->fetchColumn();
    }
} else {
    $pages = 1;
}
$keep = array_filter($f, 'strlen');
$plink = function ($n) use ($keep) { return 'redirects.php?' . http_build_query(array_merge($keep, ['p' => $n])); };
$prefill_from = q('from', 255);
$prefill_to = q('to', 500);

$admin_title = 'Redirects';
$admin_nav = 'redirects';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Redirects</h1>
    <p>Send old or mistyped addresses to the right page. Addresses are written without the site address, e.g. <code>old-fees.php</code>.
      Use “Gone (410)” for pages removed for good.</p>
  </div>
  <a class="btn btn--ghost" href="seo-health.php">SEO health</a>
</div>

<section class="card<?php echo $prefill_from !== '' ? ' card--highlight' : ''; ?>" id="add-rule">
  <h2 class="card__title"><?php echo $prefill_from !== '' ? 'Fix a dead link' : 'Add a rule'; ?></h2>
  <form method="post" class="redirect-add" action="redirects.php?<?php echo e(http_build_query($keep)); ?>">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="save_rule" value="1">
    <label class="field"><span class="field__label">Old address</span>
      <input class="input mono" type="text" name="from_path" value="<?php echo e($prefill_from); ?>" required placeholder="old-page.php"></label>
    <label class="field"><span class="field__label">Send to</span>
      <input class="input mono" type="text" name="to_path" value="<?php echo e($prefill_to); ?>" placeholder="new-page.php or https://…" <?php echo $prefill_from !== '' ? 'autofocus' : ''; ?>></label>
    <label class="field field--narrow"><span class="field__label">Type</span>
      <select class="input" name="code">
        <?php foreach ($codes as $c => $l): ?><option value="<?php echo $c; ?>"><?php echo e($l); ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span class="field__label">Note (optional)</span>
      <input class="input" type="text" name="note" maxlength="120"></label>
    <label class="choice choice--inline"><input type="checkbox" name="is_regex" value="1"> Pattern (regular expression)</label>
    <button class="btn btn--primary" type="submit">Save rule</button>
  </form>
</section>

<section class="card">
  <form class="filters filters--redirects" method="get" action="redirects.php">
    <label class="filters__search">
      <span class="field__label">Search</span>
      <input class="input" type="search" name="q" value="<?php echo e($f['q']); ?>" placeholder="Old or new address, or note">
    </label>
    <label>
      <span class="field__label">Show</span>
      <select class="input" name="show">
        <option value="">All rules</option>
        <?php foreach (['moved' => 'Moved', 'temporary' => 'Temporary', 'gone' => 'Gone', 'off' => 'Switched off', 'unused' => 'Never used'] as $k => $l): ?>
          <option value="<?php echo $k; ?>" <?php echo $f['show'] === $k ? 'selected' : ''; ?>><?php echo e($l); ?> (<?php echo (int) ($counts[$k] ?? 0); ?>)</option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span class="field__label">Sort</span>
      <select class="input" name="sort">
        <option value="newest">Newest first</option>
        <option value="used" <?php echo $f['sort'] === 'used' ? 'selected' : ''; ?>>Most used</option>
        <option value="address" <?php echo $f['sort'] === 'address' ? 'selected' : ''; ?>>By address</option>
      </select>
    </label>
    <div class="filters__actions">
      <button class="btn btn--primary" type="submit">Apply</button>
      <a class="btn btn--ghost" href="redirects.php">Reset</a>
    </div>
  </form>
</section>

<?php if ($problems): ?>
  <div class="alert alert--warn" role="status">
    <?php $loops = count(array_filter($problems, function ($p) { return $p[0] === 'loop'; })); ?>
    <?php echo $loops ? $loops . ' rule' . ($loops === 1 ? ' is' : 's are') . ' part of a loop and ' . ($loops === 1 ? 'is' : 'are') . ' ignored. ' : ''; ?>
    <?php $chains = count($problems) - $loops; echo $chains ? $chains . ' rule' . ($chains === 1 ? ' points' : 's point') . ' at another redirect (a chain). Point ' . ($chains === 1 ? 'it' : 'them') . ' straight at the final page.' : ''; ?>
  </div>
<?php endif; ?>

<section class="card card--flush">
  <form id="rd-bulk" method="post" action="redirects.php?<?php echo e(http_build_query($keep)); ?>"><?php echo csrf_field(); ?></form>
  <div class="card__head card__row">
    <h2 class="card__title">Rules</h2>
    <div class="bulk-bar" data-bulk-bar="rd-bulk">
      <span class="muted" data-bulk-count>0 ticked</span>
      <select class="input input--sm" name="act" form="rd-bulk" aria-label="Action for ticked rules">
        <option value="on">Switch on</option><option value="off">Switch off</option><option value="delete">Delete</option>
      </select>
      <button class="btn btn--sm" type="submit" form="rd-bulk" data-bulk-needs>Apply</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $keep ? 'No rules match these filters.' : 'No redirects yet. Use the Fix button next to a dead link, or add a rule above.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack table--edit">
        <thead><tr>
          <th class="col-check"><input type="checkbox" form="rd-bulk" data-check-all aria-label="Tick all rules on this page"></th>
          <th>Old address</th><th>Send to</th><th>Type</th><th>On</th><th>Used</th><th class="col-actions">Save</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $fid = 'rd-row-' . (int) $r['id']; $pb = $problems[(int) $r['id']] ?? null; ?>
            <tr class="<?php echo $r['active'] ? '' : 'is-off'; ?>">
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $r['id']; ?>" form="rd-bulk" aria-label="Tick rule for <?php echo e($r['from_path']); ?>"></td>
              <td data-label="Old address">
                <input class="input input--sm mono" type="text" name="from_path" value="<?php echo e($r['from_path']); ?>" form="<?php echo $fid; ?>" aria-label="Old address" required>
                <label class="choice choice--tiny"><input type="checkbox" name="is_regex" value="1" form="<?php echo $fid; ?>" <?php echo $r['is_regex'] ? 'checked' : ''; ?>> pattern</label>
                <?php if ($pb): ?><span class="badge <?php echo $pb[0] === 'loop' ? 'badge--danger' : 'badge--warn'; ?>" title="<?php echo e($pb[0] === 'loop' ? 'Part of a loop: ignored' : 'Ends at ' . $pb[1]['to'] . ' after ' . $pb[1]['hops'] . ' rules'); ?>"><?php echo $pb[0]; ?></span><?php endif; ?>
              </td>
              <td data-label="Send to">
                <input class="input input--sm mono" type="text" name="to_path" value="<?php echo e($r['to_path']); ?>" form="<?php echo $fid; ?>" aria-label="Send to" placeholder="—">
                <?php if ($r['note'] !== ''): ?><small class="muted"><?php echo e($r['note']); ?></small><?php endif; ?>
                <input type="hidden" name="note" value="<?php echo e($r['note']); ?>" form="<?php echo $fid; ?>">
              </td>
              <td data-label="Type">
                <select class="input input--sm" name="code" form="<?php echo $fid; ?>" aria-label="Type">
                  <?php foreach ($codes as $c => $l): ?><option value="<?php echo $c; ?>" <?php echo (int) $r['code'] === $c ? 'selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?>
                </select>
              </td>
              <td data-label="On"><input type="hidden" name="active" value="0" form="<?php echo $fid; ?>">
                <input type="checkbox" name="active" value="1" form="<?php echo $fid; ?>" <?php echo $r['active'] ? 'checked' : ''; ?> aria-label="Rule is on"></td>
              <td data-label="Used"><?php echo (int) $r['hits']; ?>
                <small class="muted"><?php echo $r['last_hit'] ? e(ago_label($r['last_hit'])) : 'never'; ?></small></td>
              <td class="col-actions" data-label="Save">
                <button class="btn btn--sm" type="submit" form="<?php echo $fid; ?>">Save</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php foreach ($rows as $r): ?>
      <form id="rd-row-<?php echo (int) $r['id']; ?>" method="post" action="redirects.php?<?php echo e(http_build_query($keep)); ?>" hidden>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="save_rule" value="1">
        <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
      </form>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'rule' : 'rules'); ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
