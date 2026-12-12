<?php
// Hours & messages: switch the chat on, staffed hours, time zone, title and greetings
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/chat.php';
require_once __DIR__ . '/includes/ui.php';
require_login();
chat_db_ready();

$days = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $hours = [];
    $bad = '';
    foreach ($days as $n => $label) {
        $from = (string) ($_POST['from'][$n] ?? '');
        $to = (string) ($_POST['to'][$n] ?? '');
        $open = !empty($_POST['open'][$n]);
        if ($open && (!preg_match('~^\d{2}:\d{2}$~', $from) || !preg_match('~^\d{2}:\d{2}$~', $to) || $from >= $to)) {
            $bad = 'Check the hours for ' . $label . ': the closing time must be after the opening time.';
        }
        $hours[$n] = ['open' => $open, 'from' => preg_match('~^\d{2}:\d{2}$~', $from) ? $from : '10:00', 'to' => preg_match('~^\d{2}:\d{2}$~', $to) ? $to : '18:00'];
    }
    $tz = (string) ($_POST['timezone'] ?? 'Asia/Kolkata');
    if ($bad !== '') {
        flash('error', $bad);
    } elseif (!in_array($tz, DateTimeZone::listIdentifiers(), true)) {
        flash('error', 'Choose a time zone from the list.');
    } else {
        set_setting('chat_enabled', !empty($_POST['enabled']) ? '1' : '0');
        set_setting('chat_hours', json_encode($hours));
        set_setting('chat_timezone', $tz);
        foreach (['chat_title' => 80, 'chat_greeting_live' => 400, 'chat_greeting_away' => 400, 'chat_thanks_away' => 400] as $k => $max) {
            set_setting($k, mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max));
        }
        flash('success', 'Chat settings saved.' . (!empty($_POST['enabled']) ? ' The chat is now on the website.' : ' The chat is switched off on the website.'));
    }
    redirect('chat-settings.php');
}

$s = chat_settings();
$live = chat_is_live($s);
$admin_title = 'Hours & messages';
$admin_nav = 'chat-hours';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Hours &amp; messages</h1>
    <p>The chat shows “someone is online” only inside these hours <em>and</em> while an admin has the admin panel open (active in the last <?php echo CHAT_PRESENCE_MINUTES; ?> minutes).
      Otherwise visitors can leave a message and are told when the office is back.</p>
  </div>
  <span class="badge <?php echo $live ? 'badge--on' : 'badge--off'; ?> badge--lg"><?php echo $live ? 'Live now' : 'Away now'; ?></span>
</div>

<form method="post" class="form" action="chat-settings.php">
  <?php echo csrf_field(); ?>
  <section class="card">
    <label class="choice"><input type="checkbox" name="enabled" value="1" <?php echo $s['enabled'] ? 'checked' : ''; ?>>
      <span><strong>Show the chat on the website</strong><br><small class="muted">Review the <a href="chat-triggers.php">opening messages</a> and
      <a href="chat-replies.php">automatic answers</a> first; they must stay within the Bar Council of India rules (no soliciting, no advice on a case).</small></span></label>
  </section>

  <section class="card">
    <h2 class="card__title">Staffed hours</h2>
    <p class="card__hint">These start as an example (Monday–Saturday, 10 AM–6 PM). Change them to the hours someone actually answers.</p>
    <div class="hours-grid">
      <?php foreach ($days as $n => $label): $d = $s['hours'][$n]; ?>
        <div class="hours-row">
          <label class="choice choice--inline"><input type="checkbox" name="open[<?php echo $n; ?>]" value="1" <?php echo !empty($d['open']) ? 'checked' : ''; ?>> <?php echo $label; ?></label>
          <input class="input input--sm" type="time" name="from[<?php echo $n; ?>]" value="<?php echo e($d['from']); ?>" aria-label="<?php echo $label; ?> from">
          <span class="muted">to</span>
          <input class="input input--sm" type="time" name="to[<?php echo $n; ?>]" value="<?php echo e($d['to']); ?>" aria-label="<?php echo $label; ?> to">
        </div>
      <?php endforeach; ?>
    </div>
    <label class="field field--narrow-select"><span class="field__label">Time zone</span>
      <select class="input" name="timezone">
        <?php foreach (DateTimeZone::listIdentifiers() as $tz): ?>
          <option <?php echo $tz === $s['timezone'] ? 'selected' : ''; ?>><?php echo e($tz); ?></option>
        <?php endforeach; ?>
      </select></label>
    <p class="card__hint">Visitors see: “Answered <?php echo e(chat_hours_label($s)); ?>”. Right now the office would be back <?php echo e(chat_back_label($s)); ?>.</p>
  </section>

  <section class="card">
    <h2 class="card__title">Messages</h2>
    <label class="field"><span class="field__label">Chat title</span>
      <input class="input" type="text" name="chat_title" maxlength="80" value="<?php echo e($s['title']); ?>"></label>
    <label class="field"><span class="field__label">Greeting when someone is online</span>
      <textarea class="input" name="chat_greeting_live" rows="2" maxlength="400"><?php echo e($s['greeting_live']); ?></textarea></label>
    <label class="field"><span class="field__label">Greeting when nobody is online</span>
      <textarea class="input" name="chat_greeting_away" rows="2" maxlength="400"><?php echo e($s['greeting_away']); ?></textarea></label>
    <label class="field"><span class="field__label">Thank-you after a message is left <small class="muted">{back} = when the office is back</small></span>
      <textarea class="input" name="chat_thanks_away" rows="2" maxlength="400"><?php echo e($s['thanks_away']); ?></textarea></label>
  </section>
  <button class="btn btn--primary" type="submit">Save</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
