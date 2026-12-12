<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/uploads.php';
require_login();

$registry = content_registry();
$page_key = isset($_GET['page']) ? (string) $_GET['page'] : '';
$anchors = section_anchors($page_key);
if (!isset($registry[$page_key]) || !$anchors) {
    flash('error', 'Sections cannot be added to that page.');
    redirect('content.php');
}
$layouts = custom_section_layouts();
$backgrounds = custom_section_backgrounds();
$icons = practice_icons();

$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$existing = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM page_sections WHERE id = ? AND page_key = ?');
    $stmt->execute([$id, $page_key]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'That section no longer exists.');
        redirect('content-edit.php?page=' . urlencode($page_key));
    }
}

$fields = ['layout', 'position', 'background', 'eyebrow', 'heading', 'heading_highlight', 'body', 'image_side', 'items', 'icon', 'button_label', 'button_url'];
$form = [];
foreach ($fields as $f) {
    $form[$f] = $existing ? $existing[$f] : '';
}
if (!$existing) {
    $form = ['layout' => 'text', 'position' => (int) (isset($_GET['position']) ? $_GET['position'] : 1), 'background' => 'white', 'image_side' => 'right', 'icon' => 'scales'] + $form;
}
$form['position'] = (int) $form['position'];
$form['is_active'] = $existing ? (int) $existing['is_active'] : 1;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    foreach ($fields as $f) {
        $form[$f] = $post($f);
    }
    $form['position'] = (int) $form['position'];
    $form['body'] = sanitize_rich_html($form['body']);
    $form['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
    $has_body = trim(strip_tags($form['body'])) !== '';
    $items = custom_section_items($form['items']);

    if (!isset($layouts[$form['layout']])) $errors[] = 'Choose a section type.';
    if (!isset($anchors[$form['position']])) $errors[] = 'Choose where the section goes.';
    if (!isset($backgrounds[$form['background']])) $errors[] = 'Choose a background.';
    if (!isset($icons[$form['icon']])) $form['icon'] = 'scales';
    if (!in_array($form['image_side'], ['left', 'right'], true)) $form['image_side'] = 'right';
    foreach (['eyebrow' => [80, 'small label'], 'heading' => [200, 'heading'], 'heading_highlight' => [120, 'gold italic part'], 'button_label' => [60, 'button text'], 'button_url' => [255, 'button link']] as $k => [$max, $name]) {
        if (str_len($form[$k]) > $max) $errors[] = "The $name must be $max characters or fewer.";
    }

    switch ($form['layout']) {
        case 'text':
            if ($form['heading'] === '' && !$has_body) $errors[] = 'Add a heading or some text.';
            break;
        case 'points':
            if (!$items) $errors[] = 'Add at least one point (one per line: Title | Description).';
            if (count($items) > 12) $errors[] = 'A section can have up to 12 points.';
            break;
        case 'cta':
            if ($form['heading'] === '') $errors[] = 'Add a heading for the call to action.';
            if ($form['button_label'] === '') $errors[] = 'Add the button text for the call to action.';
            break;
        case 'quote':
            if (!$has_body) $errors[] = 'Add the quote text.';
            break;
    }
    if ($form['button_label'] !== '' && !preg_match('~^(https?://|mailto:|tel:|#|[a-z0-9._-]+\.php([?#].*)?$)~i', $form['button_url'])) {
        $errors[] = 'Enter where the button goes: a page such as contact.php, or a full link starting with https://';
    }

    // image
    $image = $existing ? $existing['image'] : '';
    $new_image = null;
    if (!$errors) {
        try {
            $new_image = save_uploaded_image(isset($_FILES['image']) ? $_FILES['image'] : null, 'sections');
        } catch (RuntimeException $ex) {
            $errors[] = 'Image: ' . $ex->getMessage();
        }
    }
    $old_image = null;
    if ($new_image) {
        $old_image = $image;
        $image = $new_image;
    } elseif (!empty($_POST['remove_image'])) {
        $old_image = $image;
        $image = '';
    }
    if (!$errors && $form['layout'] === 'text_image' && $image === '' && !$has_body) {
        $errors[] = 'Add an image or some text.';
    }

    if ($errors) {
        if ($new_image) delete_uploaded_image($new_image);
    } else {
        $values = [$form['position'], $form['layout'], $form['background'], $form['eyebrow'], $form['heading'], $form['heading_highlight'],
            $form['body'], $image, $form['image_side'], $form['items'], $form['icon'], $form['button_label'], $form['button_url'], $form['is_active']];
        if ($existing) {
            $sort = (int) $existing['sort_order'];
            if ((int) $existing['position'] !== $form['position']) {
                $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM page_sections WHERE page_key = ? AND position = ?');
                $stmt->execute([$page_key, $form['position']]);
                $sort = (int) $stmt->fetchColumn();
            }
            $values[] = $sort;
            $values[] = $id;
            db()->prepare('UPDATE page_sections SET position = ?, layout = ?, background = ?, eyebrow = ?, heading = ?, heading_highlight = ?, body = ?, image = ?, image_side = ?, items = ?, icon = ?, button_label = ?, button_url = ?, is_active = ?, sort_order = ? WHERE id = ?')->execute($values);
        } else {
            $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM page_sections WHERE page_key = ? AND position = ?');
            $stmt->execute([$page_key, $form['position']]);
            array_unshift($values, $page_key);
            $values[] = (int) $stmt->fetchColumn();
            db()->prepare('INSERT INTO page_sections (page_key, position, layout, background, eyebrow, heading, heading_highlight, body, image, image_side, items, icon, button_label, button_url, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($values);
        }
        if ($old_image) delete_uploaded_image($old_image);
        flash('success', 'Section ' . ($existing ? 'updated' : 'added') . ' on “' . $registry[$page_key]['title'] . '” — ' . $anchors[$form['position']] . '.');
        redirect('content-edit.php?page=' . urlencode($page_key) . '#added-sections');
    }
    // on an error the form is shown again with the image that is still saved
}

$current_image = $existing ? $existing['image'] : '';
$admin_title = ($existing ? 'Edit Section' : 'Add Section') . ' — ' . $registry[$page_key]['title'];
$admin_nav = 'content';
$admin_head = '<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="content-edit.php?page=<?php echo e($page_key); ?>#added-sections">&larr; <?php echo e($registry[$page_key]['title']); ?> content</a>
    <h1><?php echo $existing ? 'Edit Section' : 'Add Section'; ?></h1>
    <p>On the <strong><?php echo e($registry[$page_key]['title']); ?></strong> page.</p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert">
    <strong>Please fix the following:</strong>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?php echo e($error); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" class="form form-grid" enctype="multipart/form-data" novalidate data-section-form>
  <?php echo csrf_field(); ?>

  <div class="form-grid__main">
    <section class="card">
      <h2 class="card__title">Section type</h2>
      <div class="layout-picker">
        <?php foreach ($layouts as $key => [$name, $desc]): ?>
          <label class="layout-picker__opt">
            <input type="radio" name="layout" value="<?php echo e($key); ?>" <?php echo $form['layout'] === $key ? 'checked' : ''; ?>>
            <span class="layout-picker__box layout-picker__box--<?php echo e($key); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
            <strong><?php echo e($name); ?></strong>
            <small><?php echo e($desc); ?></small>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <h2 class="card__title">Content</h2>
      <label class="field" data-show="text text_image points cta quote">
        <span class="field__label">Small label above the heading <small>(optional)</small></span>
        <input class="input" type="text" name="eyebrow" maxlength="80" value="<?php echo e($form['eyebrow']); ?>" placeholder="e.g. Our Approach">
      </label>
      <div class="form-row">
        <label class="field" data-show="text text_image points cta quote">
          <span class="field__label" data-label-default="Heading" data-label-quote="Name (shown under the quote)">Heading</span>
          <input class="input" type="text" name="heading" maxlength="200" value="<?php echo e($form['heading']); ?>" placeholder="e.g. Why Clients Choose">
        </label>
        <label class="field" data-show="text text_image points cta quote">
          <span class="field__label" data-label-default="Gold italic part (optional)" data-label-quote="Role or place (optional)">Gold italic part (optional)</span>
          <input class="input" type="text" name="heading_highlight" maxlength="120" value="<?php echo e($form['heading_highlight']); ?>" placeholder="e.g. Our Office">
        </label>
      </div>

      <div class="field" data-show="text text_image points cta quote">
        <span class="field__label" data-label-default="Text" data-label-points="Intro text (optional)" data-label-quote="Quote text">Text</span>
        <div class="editor editor--small" data-editor><?php echo sanitize_rich_html($form['body']); ?></div>
        <input type="hidden" name="body" value="<?php echo e($form['body']); ?>" data-editor-input>
      </div>

      <div data-show="points">
        <label class="field">
          <span class="field__label">Points <small>(one per line — Title | Description)</small></span>
          <textarea class="input" name="items" rows="6" placeholder="Confidential | Everything you share stays within the professional relationship.&#10;Clear Advice | You are told where your position is weak as clearly as where it is strong."><?php echo e($form['items']); ?></textarea>
        </label>
        <div class="field">
          <span class="field__label">Icon for the points</span>
          <div class="icon-picker icon-picker--small">
            <?php foreach ($icons as $key => $icon): ?>
              <label class="icon-picker__opt" title="<?php echo e($icon['label']); ?>">
                <input type="radio" name="icon" value="<?php echo e($key); ?>" <?php echo $form['icon'] === $key ? 'checked' : ''; ?>>
                <span class="icon-picker__box"><?php echo practice_icon_svg($key); ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div data-show="text_image">
        <div class="field">
          <span class="field__label">Image</span>
          <div class="content-image">
            <?php if ($current_image !== ''): ?>
              <img src="../<?php echo e($current_image); ?>" alt="">
            <?php endif; ?>
            <div>
              <input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp">
              <p class="card__hint">JPG, PNG or WebP, up to 4 MB.<?php echo $current_image !== '' ? ' Leave empty to keep the current image.' : ''; ?></p>
              <?php if ($current_image !== ''): ?>
                <label class="choice choice--inline"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <fieldset class="field">
          <legend class="field__label">Image side</legend>
          <label class="choice"><input type="radio" name="image_side" value="right" <?php echo $form['image_side'] !== 'left' ? 'checked' : ''; ?>> <span>Image on the right</span></label>
          <label class="choice"><input type="radio" name="image_side" value="left" <?php echo $form['image_side'] === 'left' ? 'checked' : ''; ?>> <span>Image on the left</span></label>
        </fieldset>
      </div>

      <div class="form-row" data-show="text text_image points cta">
        <label class="field">
          <span class="field__label">Button text <small>(optional)</small></span>
          <input class="input" type="text" name="button_label" maxlength="60" value="<?php echo e($form['button_label']); ?>" placeholder="e.g. Book a Consultation">
        </label>
        <label class="field">
          <span class="field__label">Button link</span>
          <input class="input" type="text" name="button_url" maxlength="255" value="<?php echo e($form['button_url']); ?>" placeholder="contact.php or https://…">
        </label>
      </div>
    </section>
  </div>

  <aside class="form-grid__side">
    <section class="card">
      <h2 class="card__title">Placement</h2>
      <label class="field">
        <span class="field__label">Where on the page</span>
        <select class="input" name="position">
          <?php foreach ($anchors as $num => $name): ?>
            <option value="<?php echo (int) $num; ?>" <?php echo $form['position'] === (int) $num ? 'selected' : ''; ?>><?php echo e($name); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Background</span>
        <select class="input" name="background">
          <?php foreach ($backgrounds as $key => $name): ?>
            <option value="<?php echo e($key); ?>" <?php echo $form['background'] === $key ? 'selected' : ''; ?>><?php echo e($name); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="choice choice--switch">
        <input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
        <span>Show on website</span>
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn--primary btn--block"><?php echo $existing ? 'Save section' : 'Add section'; ?></button>
        <a class="btn btn--ghost btn--block" href="content-edit.php?page=<?php echo e($page_key); ?>#added-sections">Cancel</a>
      </div>
    </section>
  </aside>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
