<?php
// Shared page for the three chat rule lists (opening messages, automatic answers, before-chat questions).
// Expects $cfg = ['table', 'title', 'nav', 'intro', 'search' => [cols], 'fields' => [...], 'summary' => fn($row): html]
// Field: ['name', 'label', 'type' => text|textarea|select|number|check|lines, 'options' => [value => label], 'help', 'required', 'default']
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../include/analytics.php';
require_once __DIR__ . '/../../include/chat.php';
require_once __DIR__ . '/ui.php';
require_login();
chat_db_ready();

$T = $cfg['table'];
$self = basename($_SERVER['SCRIPT_NAME']);

$read_row = function ($src) use ($cfg) {
    $out = [];
    foreach ($cfg['fields'] as $f) {
        $v = $src[$f['name']] ?? ($f['type'] === 'check' ? '0' : '');
        if (is_array($v)) {
            $v = '';
        }
        $v = trim((string) $v);
        if ($f['type'] === 'number') {
            $v = (string) max(0, min(100000, (int) $v));
        } elseif ($f['type'] === 'check') {
            $v = $v === '1' ? '1' : '0';
        } elseif ($f['type'] === 'select' && !array_key_exists($v, $f['options'])) {
            $v = (string) array_key_first($f['options']);
        } else {
            $v = mb_substr(str_replace("\r\n", "\n", $v), 0, $f['type'] === 'text' ? 500 : 3000);
        }
        if (!empty($f['required']) && $v === '') {
            return [null, '“' . $f['label'] . '” is required.'];
        }
        $out[$f['name']] = $v;
    }
    if (isset($cfg['validate'])) {
        $err = ($cfg['validate'])($out);
        if ($err !== '') {
            return [null, $err];
        }
    }
    return [$out, ''];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'add' || $do === 'save') {
        [$row, $err] = $read_row($_POST);
        $id = (int) ($_POST['id'] ?? 0);
        if (!$row) {
            flash('error', $err);
        } else {
            $dup = db()->prepare("SELECT id FROM `$T` WHERE name = ? AND id <> ?");
            $dup->execute([$row['name'], $id]);
            if ($dup->fetchColumn()) {
                flash('error', 'Another entry is already called “' . $row['name'] . '”.');
            } elseif ($do === 'add') {
                $row['sort'] = (int) db()->query("SELECT COALESCE(MAX(sort), 0) + 10 FROM `$T`")->fetchColumn();
                $row['is_active'] = 1;
                $cols = array_keys($row);
                db()->prepare("INSERT INTO `$T` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute(array_values($row));
                flash('success', 'Added “' . $row['name'] . '”.');
            } else {
                $row['is_active'] = ($_POST['is_active'] ?? '0') === '1' ? 1 : 0;
                $sets = implode(', ', array_map(function ($c) { return "`$c` = ?"; }, array_keys($row)));
                db()->prepare("UPDATE `$T` SET $sets WHERE id = ?")->execute(array_merge(array_values($row), [$id]));
                flash('success', 'Saved “' . $row['name'] . '”.');
            }
        }
    } elseif ($do === 'reorder') {
        $ids = post_ids();
        foreach ($ids as $i => $id) {
            db()->prepare("UPDATE `$T` SET sort = ? WHERE id = ?")->execute([($i + 1) * 10, $id]);
        }
        flash('success', 'New order saved. The first matching entry is used.');
    } else {
        $ids = post_ids();
        $act = (string) ($_POST['act'] ?? '');
        if ($ids && in_array($act, ['on', 'off', 'delete'], true)) {
            $in = implode(',', $ids);
            if ($act === 'delete') {
                db()->exec("DELETE FROM `$T` WHERE id IN ($in)");
            } else {
                db()->exec("UPDATE `$T` SET is_active = " . ($act === 'on' ? 1 : 0) . " WHERE id IN ($in)");
            }
            flash('success', count($ids) . ' entr' . (count($ids) === 1 ? 'y' : 'ies') . ' ' . ['on' => 'switched on', 'off' => 'switched off', 'delete' => 'deleted'][$act] . '.');
        } else {
            flash('error', 'Tick at least one entry and choose an action.');
        }
    }
    redirect($self . (q('q') !== '' ? '?q=' . rawurlencode(q('q')) : ''));
}

$qs = q('q', 80);
$where = '1';
$params = [];
if ($qs !== '') {
    $like = '%' . addcslashes($qs, '%_\\') . '%';
    $where = '(' . implode(' OR ', array_map(function ($c) { return "`$c` LIKE ?"; }, $cfg['search'])) . ')';
    $params = array_fill(0, count($cfg['search']), $like);
}
$s = db()->prepare("SELECT * FROM `$T` WHERE $where ORDER BY sort, id");
$s->execute($params);
$rows = $s->fetchAll();

$input = function ($f, $value, $form = '') {
    $fa = $form !== '' ? ' form="' . e($form) . '"' : '';
    $name = ' name="' . e($f['name']) . '"';
    $req = !empty($f['required']) ? ' required' : '';
    $html = '<label class="field rule-field rule-field--' . e($f['type']) . '"><span class="field__label">' . e($f['label'])
        . (!empty($f['help']) ? ' <small class="muted">' . e($f['help']) . '</small>' : '') . '</span>';
    switch ($f['type']) {
        case 'textarea':
        case 'lines':
            $html .= '<textarea class="input' . ($f['type'] === 'lines' ? ' input--mono' : '') . '" rows="' . ($f['type'] === 'lines' ? 3 : 3) . '"' . $name . $fa . $req . '>' . e($value) . '</textarea>';
            break;
        case 'select':
            $html .= '<select class="input"' . $name . $fa . '>';
            foreach ($f['options'] as $k => $l) {
                $html .= '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($l) . '</option>';
            }
            $html .= '</select>';
            break;
        case 'number':
            $html .= '<input class="input" type="number" min="0" step="1" value="' . e($value) . '"' . $name . $fa . '>';
            break;
        case 'check':
            $html = '<label class="choice choice--inline rule-field"><input type="hidden" value="0"' . $name . $fa . '>'
                . '<input type="checkbox" value="1"' . $name . $fa . ($value === '1' ? ' checked' : '') . '> ' . e($f['label']) . '</label>';
            return $html;
        default:
            $html .= '<input class="input" type="text" value="' . e($value) . '"' . $name . $fa . $req . '>';
    }
    return $html . '</label>';
};

$admin_title = $cfg['title'];
$admin_nav = $cfg['nav'];
include __DIR__ . '/header.php';
?>
<div class="page-head">
  <div>
    <h1><?php echo e($cfg['title']); ?></h1>
    <p><?php echo $cfg['intro']; ?></p>
  </div>
  <a class="btn btn--ghost" href="chat-settings.php">Hours &amp; messages</a>
</div>
<?php if (get_setting('chat_enabled') !== '1'): ?>
  <div class="alert alert--warn" role="status">The chat is switched off on the website. Turn it on in <a href="chat-settings.php">Hours &amp; messages</a> once you are happy with these texts.</div>
<?php endif; ?>

<section class="card">
  <details class="topics"<?php echo !$rows ? ' open' : ''; ?>>
    <summary>Add a new entry</summary>
    <form method="post" class="rule-grid" action="<?php echo e($self); ?>">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="do" value="add">
      <?php foreach ($cfg['fields'] as $f) {
          echo $input($f, (string) ($f['default'] ?? ''));
      } ?>
      <div class="rule-grid__actions"><button class="btn btn--primary" type="submit">Add</button></div>
    </form>
  </details>
</section>

<section class="card card--flush">
  <form id="rules-bulk" method="post" action="<?php echo e($self . ($qs !== '' ? '?q=' . rawurlencode($qs) : '')); ?>"><?php echo csrf_field(); ?></form>
  <form id="rules-order" method="post" action="<?php echo e($self); ?>" data-order-form><?php echo csrf_field(); ?><input type="hidden" name="do" value="reorder"></form>
  <div class="card__head card__row">
    <form class="inline-search" method="get" action="<?php echo e($self); ?>">
      <input class="input input--sm" type="search" name="q" value="<?php echo e($qs); ?>" placeholder="Search" aria-label="Search <?php echo e(mb_strtolower($cfg['title'])); ?>">
      <button class="btn btn--sm" type="submit">Search</button>
    </form>
    <div class="bulk-bar" data-bulk-bar="rules-bulk">
      <button class="btn btn--sm" type="submit" form="rules-order" data-order-save hidden>Save new order</button>
      <span class="muted" data-bulk-count>0 ticked</span>
      <select class="input input--sm" name="act" form="rules-bulk" aria-label="Action for ticked entries">
        <option value="on">Switch on</option><option value="off">Switch off</option><option value="delete">Delete</option>
      </select>
      <button class="btn btn--sm" type="submit" form="rules-bulk" data-bulk-needs>Apply</button>
    </div>
  </div>
  <?php if (!$rows): ?>
    <p class="empty"><?php echo $qs !== '' ? 'Nothing matches “' . e($qs) . '”.' : 'Nothing here yet. Add the first entry above.'; ?></p>
  <?php else: ?>
    <?php if ($qs === ''): ?><p class="card__hint rules-hint">Drag the ⋮⋮ handle (or use the arrows) to change the order. The first matching entry is used.</p><?php endif; ?>
    <div class="table-wrap">
      <table class="table table--stack table--rules">
        <thead><tr>
          <th class="col-check"><input type="checkbox" form="rules-bulk" data-check-all aria-label="Tick all"></th>
          <th class="col-order"><span class="sr-only">Order</span></th>
          <th>Entry</th><th>On</th><th>Used</th>
        </tr></thead>
        <tbody data-sortable="<?php echo $qs === '' ? '1' : '0'; ?>">
          <?php foreach ($rows as $r): $fid = 'rule-' . (int) $r['id']; ?>
            <tr class="<?php echo $r['is_active'] ? '' : 'is-off'; ?>" data-id="<?php echo (int) $r['id']; ?>">
              <td class="col-check"><input type="checkbox" name="ids[]" value="<?php echo (int) $r['id']; ?>" form="rules-bulk" aria-label="Tick <?php echo e($r['name']); ?>"></td>
              <td class="col-order" data-label="Order">
                <?php if ($qs === ''): ?>
                  <span class="drag-handle" draggable="true" title="Drag to reorder" aria-hidden="true">⋮⋮</span>
                  <button class="icon-move" type="button" data-move="up" aria-label="Move <?php echo e($r['name']); ?> up">↑</button>
                  <button class="icon-move" type="button" data-move="down" aria-label="Move <?php echo e($r['name']); ?> down">↓</button>
                <?php endif; ?>
              </td>
              <td data-label="Entry">
                <strong><?php echo e($r['name']); ?></strong>
                <div class="rule-summary"><?php echo ($cfg['summary'])($r); ?></div>
                <details class="rule-edit">
                  <summary>Edit</summary>
                  <div class="rule-grid">
                    <?php foreach ($cfg['fields'] as $f) {
                        echo $input($f, (string) $r[$f['name']], $fid);
                    } ?>
                    <div class="rule-grid__actions"><button class="btn btn--primary btn--sm" type="submit" form="<?php echo $fid; ?>">Save</button></div>
                  </div>
                </details>
              </td>
              <td data-label="On">
                <input type="hidden" name="is_active" value="0" form="<?php echo $fid; ?>">
                <label class="switch"><input type="checkbox" name="is_active" value="1" form="<?php echo $fid; ?>" <?php echo $r['is_active'] ? 'checked' : ''; ?> data-autosave aria-label="<?php echo e($r['name']); ?> is on"></label>
              </td>
              <td data-label="Used"><?php echo (int) $r['fired']; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php foreach ($rows as $r): ?>
      <form id="rule-<?php echo (int) $r['id']; ?>" method="post" action="<?php echo e($self . ($qs !== '' ? '?q=' . rawurlencode($qs) : '')); ?>" hidden>
        <?php echo csrf_field(); ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
      </form>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/footer.php'; ?>
