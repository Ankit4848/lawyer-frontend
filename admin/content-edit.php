<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/uploads.php';
require_login();

$registry = content_registry();
$page_key = isset($_GET['page']) ? (string) $_GET['page'] : '';
if (!isset($registry[$page_key])) {
    flash('error', 'That page could not be found.');
    redirect('content.php');
}
$page = $registry[$page_key];
$overrides = content_overrides();
$errors = [];

// key => current value, for re-showing the form after an error
$values = [];
foreach ($page['sections'] as $section) {
    foreach ($section['fields'] as $key => $field) {
        $values[$key] = array_key_exists($key, $overrides) ? $overrides[$key] : $field['default'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $posted = isset($_POST['f']) && is_array($_POST['f']) ? $_POST['f'] : [];
    $reset = isset($_POST['reset']) && is_array($_POST['reset']) ? $_POST['reset'] : [];
    $files = isset($_FILES['img']) ? $_FILES['img'] : null;

    $save = [];     // key => value to store
    $clear = [];    // keys going back to the original
    $new_uploads = [];
    foreach ($page['sections'] as $section) {
        foreach ($section['fields'] as $key => $field) {
            if (!empty($reset[$key])) {
                $clear[] = $key;
                $values[$key] = $field['default'];
                continue;
            }
            if ($field['type'] === 'image') {
                $file = null;
                if ($files && isset($files['name'][$key])) {
                    $file = ['name' => $files['name'][$key], 'tmp_name' => $files['tmp_name'][$key], 'error' => $files['error'][$key], 'size' => $files['size'][$key]];
                }
                try {
                    $path = save_uploaded_image($file, 'content');
                    if ($path !== null) {
                        $save[$key] = $path;
                        $new_uploads[] = $path;
                        $values[$key] = $path;
                    }
                } catch (RuntimeException $ex) {
                    $errors[] = $field['label'] . ': ' . $ex->getMessage();
                }
                continue;
            }
            if (!array_key_exists($key, $posted) || !is_string($posted[$key])) {
                continue;
            }
            $value = trim(preg_replace('~\s+~u', ' ', $posted[$key]));
            if ($field['type'] === 'number') {
                if ($value === '' || !ctype_digit($value) || (int) $value > 1000000) {
                    $errors[] = $field['label'] . ' in “' . $section['name'] . '” must be a whole number.';
                    continue;
                }
                $value = (string) (int) $value;
            } elseif (str_len($value) > 2000) {
                $errors[] = $field['label'] . ' in “' . $section['name'] . '” is too long (2000 characters maximum).';
                continue;
            }
            $values[$key] = $value;
            if ($value === $field['default']) {
                $clear[] = $key;
            } elseif (!array_key_exists($key, $overrides) || $overrides[$key] !== $value) {
                $save[$key] = $value;
            }
        }
    }

    if ($errors) {
        foreach ($new_uploads as $path) {
            delete_uploaded_image($path);
        }
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $upsert = $pdo->prepare('INSERT INTO content_blocks (content_key, content_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)');
        $delete = $pdo->prepare('DELETE FROM content_blocks WHERE content_key = ?');
        $fields = content_fields();
        $replaced_images = [];   // previously uploaded photos that are no longer used
        foreach ($save as $key => $value) {
            if ($fields[$key]['type'] === 'image' && isset($overrides[$key])) {
                $replaced_images[] = $overrides[$key];
            }
            $upsert->execute([$key, $value]);
        }
        foreach ($clear as $key) {
            if (isset($overrides[$key])) {
                if ($fields[$key]['type'] === 'image') {
                    $replaced_images[] = $overrides[$key];
                }
                $delete->execute([$key]);
            }
        }
        $pdo->commit();
        foreach ($replaced_images as $old) {
            delete_uploaded_image($old);   // only ever removes files in /uploads
        }
        $changed = count($save) + count(array_filter($clear, function ($k) use ($overrides) { return isset($overrides[$k]); }));
        flash('success', $changed ? '“' . $page['title'] . '” updated (' . $changed . ' change' . ($changed === 1 ? '' : 's') . ').' : 'No changes to save.');
        redirect('content-edit.php?page=' . urlencode($page_key));
    }
}

$view = in_array($page_key, ['footer', 'popup'], true) ? 'index.php' : (strpos($page['file'], 'include/') === 0 ? 'about.php#ctaTitle' : $page['file']);
$admin_title = $page['title'] . ' — Content';
$admin_nav = 'content';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="content.php">&larr; Page Content</a>
    <h1><?php echo e($page['title']); ?></h1>
    <p>Edit the text and photos, then press <strong>Save changes</strong>. <a href="../<?php echo e($view); ?>" target="_blank" rel="noopener">View page ↗</a></p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert">
    <strong>Nothing was saved. Please fix the following:</strong>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?php echo e($error); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php
$anchors = section_anchors($page_key);
$added = [];
foreach (get_custom_sections($page_key, true) as $position => $list) {
    foreach ($list as $i => $s) {
        $s['_first'] = $i === 0;
        $s['_last'] = $i === count($list) - 1;
        $added[] = $s;
    }
}
$layouts = custom_section_layouts();
?>
<?php if ($anchors): ?>
  <section class="card card--flush" id="added-sections">
    <div class="card__head">
      <div>
        <h2 class="card__title">Sections you added <span class="count"><?php echo count($added); ?></span></h2>
        <p class="card__hint">New sections you place anywhere on this page — text, text with an image, points, a call-to-action banner or a quote.</p>
      </div>
      <a class="btn btn--primary btn--sm" href="section-form.php?page=<?php echo e($page_key); ?>">+ Add Section</a>
    </div>
    <?php if (!$added): ?>
      <p class="empty">No sections added yet. Use <strong>+ Add Section</strong> to put a new section anywhere on this page.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th class="col-order">Order</th>
              <th>Section</th>
              <th>Where</th>
              <th class="col-status">Status</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($added as $s): ?>
              <tr class="<?php echo $s['is_active'] ? '' : 'is-hidden'; ?>">
                <td class="col-order" data-label="Order">
                  <form method="post" action="section-action.php" class="order">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                    <button class="icon-btn" name="action" value="up" title="Move up" aria-label="Move up" <?php echo $s['_first'] ? 'disabled' : ''; ?>>&#9650;</button>
                    <button class="icon-btn" name="action" value="down" title="Move down" aria-label="Move down" <?php echo $s['_last'] ? 'disabled' : ''; ?>>&#9660;</button>
                  </form>
                </td>
                <td data-label="Section">
                  <strong><?php echo e($s['heading'] !== '' ? $s['heading'] . ($s['heading_highlight'] !== '' ? ' ' . $s['heading_highlight'] : '') : mb_strimwidth(trim(strip_tags($s['body'])), 0, 60, '…')); ?></strong>
                  <small class="muted" style="display:block"><?php echo e($layouts[$s['layout']][0] ?? $s['layout']); ?> · <?php echo e(custom_section_backgrounds()[$s['background']] ?? ''); ?> background</small>
                </td>
                <td data-label="Where"><span class="muted"><?php echo e($anchors[(int) $s['position']] ?? 'Not placed'); ?></span></td>
                <td class="col-status" data-label="Status">
                  <span class="badge <?php echo $s['is_active'] ? 'badge--on' : 'badge--off'; ?>"><?php echo $s['is_active'] ? 'Visible' : 'Hidden'; ?></span>
                </td>
                <td class="col-actions" data-label="Actions">
                  <div class="actions">
                    <a class="btn btn--sm" href="section-form.php?page=<?php echo e($page_key); ?>&amp;id=<?php echo (int) $s['id']; ?>">Edit</a>
                    <a class="btn btn--sm btn--ghost" href="../<?php echo e($view); ?>#cs-<?php echo (int) $s['id']; ?>" target="_blank" rel="noopener">View</a>
                    <form method="post" action="section-action.php">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                      <button class="btn btn--sm btn--ghost" name="action" value="toggle"><?php echo $s['is_active'] ? 'Hide' : 'Show'; ?></button>
                    </form>
                    <form method="post" action="section-action.php" data-confirm="Delete this section? This cannot be undone.">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                      <button class="btn btn--sm btn--danger" name="action" value="delete">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <h2 class="content-subtitle">Existing content on this page</h2>
<?php endif; ?>

<?php if (count($page['sections']) > 1): ?>
  <nav class="section-jump" aria-label="Sections">
    <?php foreach ($page['sections'] as $i => $section): ?>
      <a href="#sec-<?php echo $i; ?>"><?php echo e($section['name']); ?></a>
    <?php endforeach; ?>
  </nav>
<?php endif; ?>

<form method="post" class="form" enctype="multipart/form-data">
  <?php echo csrf_field(); ?>

  <?php foreach ($page['sections'] as $i => $section): ?>
    <section class="card content-section" id="sec-<?php echo $i; ?>">
      <h2 class="card__title"><?php echo e($section['name']); ?></h2>

      <?php foreach ($section['fields'] as $key => $field): ?>
        <?php $is_edited = array_key_exists($key, $overrides); ?>
        <div class="content-field<?php echo $is_edited ? ' is-edited' : ''; ?>">
          <label class="field__label" for="f-<?php echo e($key); ?>">
            <?php echo e($field['label']); ?>
            <?php if ($is_edited): ?><span class="badge badge--on">Edited</span><?php endif; ?>
          </label>

          <?php if ($field['type'] === 'image'): ?>
            <div class="content-image">
              <img src="../<?php echo e($values[$key]); ?>" alt="" loading="lazy">
              <div>
                <input class="input" type="file" id="f-<?php echo e($key); ?>" name="img[<?php echo e($key); ?>]" accept="image/jpeg,image/png,image/webp">
                <p class="card__hint">JPG, PNG or WebP, up to 4 MB. Leave empty to keep the current photo.</p>
              </div>
            </div>
          <?php elseif ($field['type'] === 'number'): ?>
            <input class="input input--short" type="number" min="0" max="1000000" step="1" id="f-<?php echo e($key); ?>"
              name="f[<?php echo e($key); ?>]" value="<?php echo e($values[$key]); ?>">
          <?php elseif ($field['type'] === 'textarea'): ?>
            <textarea class="input" id="f-<?php echo e($key); ?>" name="f[<?php echo e($key); ?>]" rows="3"><?php echo e($values[$key]); ?></textarea>
          <?php else: ?>
            <input class="input" type="text" id="f-<?php echo e($key); ?>" name="f[<?php echo e($key); ?>]" value="<?php echo e($values[$key]); ?>">
          <?php endif; ?>

          <?php if ($is_edited): ?>
            <p class="content-field__original">
              Original: <span><?php echo e(mb_strimwidth($field['default'], 0, 160, '…')); ?></span>
              <label class="choice choice--inline"><input type="checkbox" name="reset[<?php echo e($key); ?>]" value="1"> Reset to original</label>
            </p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>

  <div class="settings-grid__actions">
    <button type="submit" class="btn btn--primary">Save changes</button>
    <a class="btn btn--ghost" href="content.php">Cancel</a>
  </div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
