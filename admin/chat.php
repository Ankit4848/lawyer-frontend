<?php
// One chat: messages, reply, assign, close, note, the visitor's pages before chatting and earlier chats
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/chat.php';
require_once __DIR__ . '/includes/ui.php';
require_login();
chat_db_ready();

$id = (int) q('id');
$s = db()->prepare('SELECT * FROM chat_conversations WHERE id = ?');
$s->execute([$id]);
$c = $s->fetch();
if (!$c) {
    flash('error', 'That chat was not found.');
    redirect('chats.php');
}
$me = (int) $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'reply') {
        $text = trim((string) ($_POST['message'] ?? ''));
        if ($text !== '') {
            chat_add_message($id, 'staff', $text, '', null, $me);
            db()->prepare("UPDATE chat_conversations SET unread_staff = 0, status = 'open', assigned_to = COALESCE(assigned_to, ?) WHERE id = ?")->execute([$me, $id]);
        }
        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true]);
            exit;
        }
    } elseif ($do === 'assign') {
        $to = (int) ($_POST['assigned_to'] ?? 0);
        db()->prepare('UPDATE chat_conversations SET assigned_to = ? WHERE id = ?')->execute([$to > 0 ? $to : null, $id]);
        flash('success', 'Assignment saved.');
    } elseif ($do === 'status') {
        $st = ($_POST['status'] ?? '') === 'closed' ? 'closed' : 'open';
        db()->prepare('UPDATE chat_conversations SET status = ? WHERE id = ?')->execute([$st, $id]);
        flash('success', $st === 'closed' ? 'Chat closed.' : 'Chat reopened.');
    } elseif ($do === 'note') {
        db()->prepare('UPDATE chat_conversations SET note = ? WHERE id = ?')->execute([mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 4000), $id]);
        flash('success', 'Note saved.');
    } elseif ($do === 'delete') {
        db()->prepare('DELETE FROM chat_messages WHERE conversation_id = ?')->execute([$id]);
        db()->prepare('DELETE FROM chat_conversations WHERE id = ?')->execute([$id]);
        flash('success', 'Chat deleted.');
        redirect('chats.php');
    }
    redirect('chat.php?id=' . $id);
}

db()->prepare('UPDATE chat_conversations SET unread_staff = 0 WHERE id = ?')->execute([$id]);
$messages = chat_messages_after($id, 0);
$admins = db()->query('SELECT id, username FROM admins ORDER BY username')->fetchAll(PDO::FETCH_KEY_PAIR);
$details = json_decode((string) $c['details'], true) ?: [];
$fields = [];
foreach (db()->query('SELECT name, label FROM chat_fields') as $fr) {
    $fields[$fr['name']] = $fr['label'];
}
$before = [];
$earlier = [];
if ($c['visitor_id'] !== '') {
    if (analytics_db_ready()) {
        $p = db()->prepare('SELECT path, title, created_at FROM page_views WHERE visitor_id = ? AND created_at <= ? ORDER BY id DESC LIMIT 25');
        $p->execute([$c['visitor_id'], $c['created_at']]);
        $before = array_reverse($p->fetchAll());
    }
    $e = db()->prepare('SELECT id, created_at, status, (SELECT body FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id LIMIT 1) AS first
        FROM chat_conversations c WHERE visitor_id = ? AND id <> ? ORDER BY id DESC LIMIT 10');
    $e->execute([$c['visitor_id'], $id]);
    $earlier = $e->fetchAll();
}
$wa = preg_replace('~\D~', '', (string) $c['phone']);
if (strlen($wa) === 10) {
    $wa = '91' . $wa;
}

$admin_title = 'Chat with ' . ($c['name'] ?: 'visitor');
$admin_nav = 'chats';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <p class="crumb"><a href="chats.php">&larr; Live chat</a></p>
    <h1><?php echo e($c['name'] ?: 'Visitor'); ?></h1>
    <p>Started <?php echo e(when_label($c['created_at'])); ?> <?php echo $c['started_when'] === 'live' ? 'while online' : 'while nobody was online'; ?>
      · <span class="badge <?php echo $c['status'] === 'open' ? 'badge--on' : 'badge--off'; ?>"><?php echo $c['status'] === 'open' ? 'Open' : 'Closed'; ?></span></p>
  </div>
  <div class="actions">
    <?php if ($c['phone'] !== ''): ?>
      <a class="btn" href="tel:<?php echo e(preg_replace('~[^\d+]~', '', $c['phone'])); ?>">Call</a>
      <a class="btn" href="https://api.whatsapp.com/send?phone=<?php echo e($wa); ?>" target="_blank" rel="noopener">WhatsApp</a>
    <?php endif; ?>
    <?php if ($c['email'] !== ''): ?><a class="btn" href="mailto:<?php echo e($c['email']); ?>">Email</a><?php endif; ?>
    <form method="post" action="chat.php?id=<?php echo $id; ?>"><?php echo csrf_field(); ?><input type="hidden" name="do" value="status">
      <button class="btn" type="submit" name="status" value="<?php echo $c['status'] === 'open' ? 'closed' : 'open'; ?>"><?php echo $c['status'] === 'open' ? 'Close chat' : 'Reopen'; ?></button></form>
  </div>
</div>

<div class="chat-layout">
  <section class="card card--flush chat-thread">
    <div class="chat-thread__msgs" data-chat-thread data-feed="chat-api.php?id=<?php echo $id; ?>" aria-live="polite">
      <?php foreach ($messages as $m): ?>
        <div class="cmsg cmsg--<?php echo e($m['author']); ?>" data-id="<?php echo (int) $m['id']; ?>">
          <p><?php echo nl2br(e($m['text'])); ?></p>
          <small><?php echo e(['visitor' => $c['name'] ?: 'Visitor', 'bot' => 'Automatic reply', 'staff' => 'Office'][$m['author']] ?? $m['author']); ?> · <?php echo e($m['time']); ?></small>
        </div>
      <?php endforeach; ?>
    </div>
    <form method="post" class="chat-reply" action="chat.php?id=<?php echo $id; ?>" data-chat-reply>
      <?php echo csrf_field(); ?><input type="hidden" name="do" value="reply">
      <label class="sr-only" for="reply">Reply</label>
      <textarea class="input" id="reply" name="message" rows="2" required placeholder="Write a reply… (Enter to send, Shift+Enter for a new line)" maxlength="2000"></textarea>
      <button class="btn btn--primary" type="submit">Send</button>
    </form>
  </section>

  <aside class="stack">
    <section class="card">
      <h2 class="card__title">Visitor</h2>
      <dl class="kv kv--grid">
        <?php foreach ($details as $k => $v): ?><dt><?php echo e($fields[$k] ?? ucfirst($k)); ?></dt><dd><?php echo e($v); ?></dd><?php endforeach; ?>
        <dt>Place</dt><dd><?php echo e($c['place'] ?: 'Unknown'); ?></dd>
        <dt>IP address</dt><dd class="mono"><?php echo e($c['ip']); ?></dd>
        <dt>Started on</dt><dd class="mono break"><?php echo e($c['path'] ?: '—'); ?></dd>
        <?php if ($c['visitor_id'] !== '' && analytics_db_ready()): ?><dt>Browsing</dt><dd><a href="visitor.php?id=<?php echo e($c['visitor_id']); ?>">All their visits</a></dd><?php endif; ?>
      </dl>
    </section>
    <section class="card">
      <form method="post" class="form" action="chat.php?id=<?php echo $id; ?>"><?php echo csrf_field(); ?><input type="hidden" name="do" value="assign">
        <label class="field"><span class="field__label">Assigned to</span>
          <select class="input" name="assigned_to">
            <option value="0">Nobody</option>
            <?php foreach ($admins as $aid => $u): ?><option value="<?php echo (int) $aid; ?>" <?php echo (int) $c['assigned_to'] === (int) $aid ? 'selected' : ''; ?>><?php echo e($u); ?></option><?php endforeach; ?>
          </select></label>
        <button class="btn btn--sm" type="submit">Save</button>
      </form>
      <form method="post" class="form" action="chat.php?id=<?php echo $id; ?>"><?php echo csrf_field(); ?><input type="hidden" name="do" value="note">
        <label class="field"><span class="field__label">Private note (only admins see it)</span>
          <textarea class="input" name="note" rows="3"><?php echo e((string) $c['note']); ?></textarea></label>
        <button class="btn btn--sm" type="submit">Save note</button>
      </form>
    </section>
    <section class="card card--flush">
      <div class="card__head"><h2 class="card__title">Pages before chatting</h2></div>
      <?php if (!$before): ?><p class="empty empty--sm">No page views recorded for this visitor.</p><?php else: ?>
        <ol class="timeline timeline--compact">
          <?php foreach ($before as $p): ?>
            <li><span class="timeline__time"><?php echo e(when_label($p['created_at'], 'h:i A')); ?></span>
              <span class="timeline__page"><?php echo e($p['title'] !== '' ? preg_replace('~\s*\|.*$~', '', $p['title']) : $p['path']); ?><small class="mono muted"><?php echo e($p['path']); ?></small></span></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
    <section class="card card--flush">
      <div class="card__head"><h2 class="card__title">Earlier chats</h2></div>
      <?php if (!$earlier): ?><p class="empty empty--sm">None.</p><?php else: ?>
        <ul class="row-list">
          <?php foreach ($earlier as $x): ?>
            <li><span class="row-list__main"><a href="chat.php?id=<?php echo (int) $x['id']; ?>"><?php echo e(when_label($x['created_at'], 'd M Y')); ?></a>
              <small class="muted"><?php echo e(mb_strimwidth((string) $x['first'], 0, 80, '…')); ?></small></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
    <form method="post" action="chat.php?id=<?php echo $id; ?>" data-confirm="Delete this chat and all its messages?"><?php echo csrf_field(); ?>
      <button class="btn btn--danger btn--sm" type="submit" name="do" value="delete">Delete chat</button></form>
  </aside>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
