<?php
// Live chat inbox
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/chat.php';
require_once __DIR__ . '/includes/ui.php';
require_login();
chat_db_ready();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ids = post_ids();
    $act = (string) ($_POST['act'] ?? '');
    if ($ids && in_array($act, ['close', 'open', 'read', 'delete'], true)) {
        $in = implode(',', $ids);
        if ($act === 'delete') {
            db()->exec("DELETE FROM chat_messages WHERE conversation_id IN ($in)");
            db()->exec("DELETE FROM chat_conversations WHERE id IN ($in)");
        } elseif ($act === 'read') {
            db()->exec("UPDATE chat_conversations SET unread_staff = 0 WHERE id IN ($in)");
        } else {
            db()->exec("UPDATE chat_conversations SET status = '" . ($act === 'close' ? 'closed' : 'open') . "' WHERE id IN ($in)");
        }
        flash('success', count($ids) . ' chat' . (count($ids) === 1 ? '' : 's') . ' ' . ['close' => 'closed', 'open' => 'reopened', 'read' => 'marked read', 'delete' => 'deleted'][$act] . '.');
    } else {
        flash('error', 'Tick at least one chat and choose an action.');
    }
    redirect('chats.php?' . http_build_query($_GET));
}

$me = (int) $_SESSION['admin_id'];
$admins = db()->query('SELECT id, username FROM admins ORDER BY username')->fetchAll(PDO::FETCH_KEY_PAIR);
$f = ['status' => q('status') ?: 'open', 'who' => q('who'), 'waiting' => q('waiting'), 'q' => q('q', 80)];
$where = ['1'];
$params = [];
if (in_array($f['status'], ['open', 'closed'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $f['status'];
}
if ($f['who'] === 'me') {
    $where[] = 'c.assigned_to = ?';
    $params[] = $me;
} elseif ($f['who'] === 'nobody') {
    $where[] = 'c.assigned_to IS NULL';
} elseif (ctype_digit($f['who']) && isset($admins[(int) $f['who']])) {
    $where[] = 'c.assigned_to = ?';
    $params[] = (int) $f['who'];
}
if ($f['waiting'] === '1') {
    $where[] = "c.last_author = 'visitor'";
}
if ($f['q'] !== '') {
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    $where[] = '(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.ip LIKE ? OR c.place LIKE ? OR c.note LIKE ?
        OR EXISTS (SELECT 1 FROM chat_messages m WHERE m.conversation_id = c.id AND m.body LIKE ?))';
    array_push($params, $like, $like, $like, $like, $like, $like, $like);
}
$wsql = implode(' AND ', $where);
$per = 25;
$pg = max(1, (int) q('p'));
$s = db()->prepare("SELECT COUNT(*) FROM chat_conversations c WHERE $wsql");
$s->execute($params);
$total = (int) $s->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$pg = min($pg, $pages);
$s = db()->prepare("SELECT c.*, (SELECT body FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS preview,
        (SELECT author FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS preview_author
    FROM chat_conversations c WHERE $wsql ORDER BY c.unread_staff > 0 DESC, c.last_message_at DESC LIMIT $per OFFSET " . (($pg - 1) * $per));
$s->execute($params);
$rows = $s->fetchAll();
$keep = array_filter($f, 'strlen');
$plink = function ($n) use ($keep) { return 'chats.php?' . http_build_query(array_merge($keep, ['p' => $n])); };
$live = chat_is_live();

$admin_title = 'Live chat';
$admin_nav = 'chats';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Live chat</h1>
    <p>Chats from the website. <?php echo $live ? 'You are shown as <strong>online</strong> to visitors.' : 'Visitors see that nobody is online right now (outside staffed hours, or no admin active).'; ?>
      <?php if (get_setting('chat_enabled') !== '1'): ?><strong>The chat is switched off on the website.</strong> <a href="chat-settings.php">Turn it on</a><?php endif; ?></p>
  </div>
  <a class="btn btn--ghost" href="chat-settings.php">Hours &amp; messages</a>
</div>
<?php echo personal_data_notice(); ?>

<section class="card">
  <form class="filters filters--chats" method="get" action="chats.php">
    <label class="filters__search"><span class="field__label">Search</span>
      <input class="input" type="search" name="q" value="<?php echo e($f['q']); ?>" placeholder="Name, phone, place or words in the chat"></label>
    <label><span class="field__label">Status</span>
      <select class="input" name="status">
        <option value="open" <?php echo $f['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
        <option value="closed" <?php echo $f['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
        <option value="all" <?php echo $f['status'] === 'all' ? 'selected' : ''; ?>>All</option>
      </select></label>
    <label><span class="field__label">Assigned to</span>
      <select class="input" name="who">
        <option value="">Anyone</option>
        <option value="me" <?php echo $f['who'] === 'me' ? 'selected' : ''; ?>>Me</option>
        <option value="nobody" <?php echo $f['who'] === 'nobody' ? 'selected' : ''; ?>>Nobody</option>
        <?php foreach ($admins as $id => $u): ?><option value="<?php echo (int) $id; ?>" <?php echo $f['who'] === (string) $id ? 'selected' : ''; ?>><?php echo e($u); ?></option><?php endforeach; ?>
      </select></label>
    <label class="choice choice--inline filters__check"><input type="checkbox" name="waiting" value="1" <?php echo $f['waiting'] === '1' ? 'checked' : ''; ?>> Waiting on us</label>
    <div class="filters__actions">
      <button class="btn btn--primary" type="submit">Apply</button>
      <a class="btn btn--ghost" href="chats.php">Reset</a>
    </div>
  </form>
</section>

<section class="card card--flush">
  <form id="chats-bulk" method="post" action="chats.php?<?php echo e(http_build_query($keep)); ?>" data-confirm-delete="Delete the ticked chats and all their messages?"><?php echo csrf_field(); ?></form>
  <div class="card__head card__row">
    <h2 class="card__title">Chats</h2>
    <div class="bulk-bar" data-bulk-bar="chats-bulk">
      <span class="muted" data-bulk-count>0 ticked</span>
      <select class="input input--sm" name="act" form="chats-bulk" aria-label="Action for ticked chats">
        <option value="close">Close</option><option value="open">Reopen</option><option value="read">Mark read</option><option value="delete">Delete</option>
      </select>
      <button class="btn btn--sm" type="submit" form="chats-bulk" data-bulk-needs>Apply</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $keep !== ['status' => 'open'] && $keep ? 'No chats match these filters.' : 'No open chats. New chats from the website appear here.'; ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--stack">
        <thead><tr>
          <th class="col-check"><input type="checkbox" form="chats-bulk" data-check-all aria-label="Tick all chats"></th>
          <th>Visitor</th><th>Last message</th><th>When</th><th>Assigned</th><th>Status</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $c): $d = json_decode((string) $c['details'], true) ?: []; ?>
            <tr class="<?php echo $c['unread_staff'] ? 'is-unread' : ''; ?>">
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $c['id']; ?>" form="chats-bulk" aria-label="Tick chat with <?php echo e($c['name'] ?: 'visitor'); ?>"></td>
              <td data-label="Visitor"><a href="chat.php?id=<?php echo (int) $c['id']; ?>"><strong><?php echo e($c['name'] ?: 'Visitor'); ?></strong></a>
                <?php if ($c['unread_staff']): ?><span class="count-badge count-badge--alert"><?php echo (int) $c['unread_staff']; ?></span><?php endif; ?>
                <small class="muted"><?php echo e(implode(' · ', array_filter([$c['phone'], $d['topic'] ?? '', $c['place']], 'strlen'))); ?></small></td>
              <td data-label="Last message"><span class="preview"><?php echo e(($c['preview_author'] === 'visitor' ? '' : ($c['preview_author'] === 'bot' ? 'Auto: ' : 'You: ')) . mb_strimwidth((string) $c['preview'], 0, 110, '…')); ?></span>
                <?php if ($c['last_author'] === 'visitor' && $c['status'] === 'open'): ?><small class="badge badge--warn">waiting on us</small><?php endif; ?></td>
              <td data-label="When"><?php echo e(ago_label($c['last_message_at'])); ?><small class="muted">started <?php echo $c['started_when'] === 'live' ? 'while online' : 'while away'; ?></small></td>
              <td data-label="Assigned"><?php echo e($c['assigned_to'] ? ($admins[(int) $c['assigned_to']] ?? '—') : 'Nobody'); ?></td>
              <td data-label="Status"><span class="badge <?php echo $c['status'] === 'open' ? 'badge--on' : 'badge--off'; ?>"><?php echo $c['status'] === 'open' ? 'Open' : 'Closed'; ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php echo pager_html($pg, $pages, $plink, $total, $total === 1 ? 'chat' : 'chats'); ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
