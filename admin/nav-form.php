<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$builtin = builtin_pages();
$custom_pages = db()->query('SELECT slug, title, is_active FROM pages ORDER BY title')->fetchAll();
$custom_slugs = array_column($custom_pages, 'slug');

$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$existing = null;
$has_children = false;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM nav_items WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'That menu item no longer exists.');
        redirect('navigation.php');
    }
    $stmt = db()->prepare('SELECT COUNT(*) FROM nav_items WHERE parent_id = ?');
    $stmt->execute([$id]);
    $has_children = (int) $stmt->fetchColumn() > 0;
}

// possible parents: top-level items other than this one
$parents = db()->prepare('SELECT id, label FROM nav_items WHERE parent_id IS NULL AND id <> ? ORDER BY sort_order, id');
$parents->execute([$id]);
$parents = $parents->fetchAll();
$parent_ids = array_map('intval', array_column($parents, 'id'));

$form = $existing ? [
    'label' => $existing['label'],
    'parent_id' => (int) $existing['parent_id'],
    'link_type' => $existing['link_type'],
    'page' => $existing['link_type'] === 'page' ? $existing['link_value'] : '',
    'custom' => $existing['link_type'] === 'custom' ? $existing['link_value'] : '',
    'url' => $existing['link_type'] === 'url' ? $existing['link_value'] : '',
    'new_tab' => (int) $existing['new_tab'],
    'is_active' => (int) $existing['is_active'],
] : [
    'label' => '', 'parent_id' => (int) (isset($_GET['parent']) ? $_GET['parent'] : 0), 'link_type' => 'page',
    'page' => '', 'custom' => isset($_GET['custom']) ? (string) $_GET['custom'] : '', 'url' => '', 'new_tab' => 0, 'is_active' => 1,
];
if (!$existing && $form['custom'] !== '') {
    $form['link_type'] = 'custom';
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    $form = [
        'label' => $post('label'),
        'parent_id' => (int) $post('parent_id'),
        'link_type' => $post('link_type'),
        'page' => $post('page'),
        'custom' => $post('custom'),
        'url' => $post('url'),
        'new_tab' => !empty($_POST['new_tab']) ? 1 : 0,
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
    ];

    if ($form['label'] === '') {
        $errors[] = 'Enter the menu label.';
    } elseif (str_len($form['label']) > 60) {
        $errors[] = 'The menu label must be 60 characters or fewer.';
    }

    // parent + limits
    if ($form['parent_id']) {
        if (!in_array($form['parent_id'], $parent_ids, true)) {
            $errors[] = 'Choose a valid dropdown.';
        } elseif ($has_children) {
            $errors[] = 'This item has its own dropdown items, so it cannot be placed inside another dropdown.';
        } else {
            $stmt = db()->prepare('SELECT COUNT(*) FROM nav_items WHERE parent_id = ? AND id <> ?');
            $stmt->execute([$form['parent_id'], $id]);
            if ((int) $stmt->fetchColumn() >= NAV_MAX_TOP_ITEMS) {
                $errors[] = 'That dropdown already has the maximum of ' . NAV_MAX_TOP_ITEMS . ' items.';
            }
        }
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM nav_items WHERE parent_id IS NULL AND id <> ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() >= NAV_MAX_TOP_ITEMS) {
            $errors[] = 'The menu already has the maximum of ' . NAV_MAX_TOP_ITEMS . ' top-level items. Put this item inside a dropdown, or remove a top-level item first.';
        }
    }

    // link
    $link_value = '';
    switch ($form['link_type']) {
        case 'page':
            if (!isset($builtin[$form['page']])) {
                $errors[] = 'Choose the page this item opens.';
            }
            $link_value = $form['page'];
            break;
        case 'custom':
            if (!in_array($form['custom'], $custom_slugs, true)) {
                $errors[] = 'Choose the custom page this item opens.';
            }
            $link_value = $form['custom'];
            break;
        case 'url':
            if (!preg_match('~^(https?://|mailto:|tel:)~i', $form['url']) || str_len($form['url']) > 255) {
                $errors[] = 'Enter a full link starting with https:// (or mailto: / tel:).';
            }
            $link_value = $form['url'];
            break;
        case 'none':
            if ($form['parent_id']) {
                $errors[] = 'An item inside a dropdown must open a page or link.';
            }
            break;
        default:
            $errors[] = 'Choose what this menu item opens.';
    }

    if (!$errors) {
        $parent = $form['parent_id'] ?: null;
        if ($existing) {
            $sort = (int) $existing['sort_order'];
            if ((int) $existing['parent_id'] !== (int) $form['parent_id']) {
                $sort = null; // moved: goes to the end of its new level
            }
        } else {
            $sort = null;
        }
        if ($sort === null) {
            $stmt = $parent === null
                ? db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM nav_items WHERE parent_id IS NULL')
                : db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM nav_items WHERE parent_id = ?');
            $stmt->execute($parent === null ? [] : [$parent]);
            $sort = (int) $stmt->fetchColumn();
        }
        $values = [$parent, $form['label'], $form['link_type'], $link_value, $form['new_tab'], $sort, $form['is_active']];
        if ($existing) {
            $values[] = $id;
            db()->prepare('UPDATE nav_items SET parent_id = ?, label = ?, link_type = ?, link_value = ?, new_tab = ?, sort_order = ?, is_active = ? WHERE id = ?')->execute($values);
        } else {
            db()->prepare('INSERT INTO nav_items (parent_id, label, link_type, link_value, new_tab, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute($values);
        }
        flash('success', '“' . $form['label'] . '” was ' . ($existing ? 'updated.' : 'added to the menu.'));
        redirect('navigation.php');
    }
}

$admin_title = $existing ? 'Edit Menu Item' : 'Add Menu Item';
$admin_nav = 'navigation';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="navigation.php">&larr; Navigation</a>
    <h1><?php echo e($admin_title); ?></h1>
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

<section class="card card--narrow">
  <form method="post" class="form" novalidate data-nav-form>
    <?php echo csrf_field(); ?>

    <label class="field">
      <span class="field__label">Menu label <span class="req">*</span></span>
      <input class="input" type="text" name="label" maxlength="60" value="<?php echo e($form['label']); ?>" placeholder="e.g. Testimonials" required>
    </label>

    <label class="field">
      <span class="field__label">Position</span>
      <select class="input" name="parent_id" <?php echo $has_children ? 'disabled' : ''; ?>>
        <option value="0">Top-level menu item</option>
        <?php foreach ($parents as $parent): ?>
          <option value="<?php echo (int) $parent['id']; ?>" <?php echo $form['parent_id'] === (int) $parent['id'] ? 'selected' : ''; ?>>Inside the “<?php echo e($parent['label']); ?>” dropdown</option>
        <?php endforeach; ?>
      </select>
      <?php if ($has_children): ?>
        <input type="hidden" name="parent_id" value="0">
      <?php endif; ?>
    </label>
    <p class="card__hint">Maximum <?php echo NAV_MAX_TOP_ITEMS; ?> top-level items. A top-level item with items inside it shows as a dropdown.</p>

    <fieldset class="field">
      <legend class="field__label">Opens <span class="req">*</span></legend>
      <label class="choice"><input type="radio" name="link_type" value="page" <?php echo $form['link_type'] === 'page' ? 'checked' : ''; ?>> <span>A page on this website</span></label>
      <label class="choice"><input type="radio" name="link_type" value="custom" <?php echo $form['link_type'] === 'custom' ? 'checked' : ''; ?>> <span>A custom page (from Pages)</span></label>
      <label class="choice"><input type="radio" name="link_type" value="url" <?php echo $form['link_type'] === 'url' ? 'checked' : ''; ?>> <span>An external link</span></label>
      <label class="choice"><input type="radio" name="link_type" value="none" <?php echo $form['link_type'] === 'none' ? 'checked' : ''; ?>> <span>Nothing — dropdown heading only</span></label>
    </fieldset>

    <label class="field" data-link="page">
      <span class="field__label">Page</span>
      <select class="input" name="page">
        <option value="">Choose a page</option>
        <?php foreach ($builtin as $file => $title): ?>
          <option value="<?php echo e($file); ?>" <?php echo $form['page'] === $file ? 'selected' : ''; ?>><?php echo e($title); ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="field" data-link="custom">
      <span class="field__label">Custom page</span>
      <select class="input" name="custom">
        <option value="">Choose a custom page</option>
        <?php foreach ($custom_pages as $p): ?>
          <option value="<?php echo e($p['slug']); ?>" <?php echo $form['custom'] === $p['slug'] ? 'selected' : ''; ?>><?php echo e($p['title']); ?><?php echo $p['is_active'] ? '' : ' (hidden)'; ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$custom_pages): ?>
        <span class="card__hint">No custom pages yet. <a href="page-form.php">Create one under Pages</a>.</span>
      <?php endif; ?>
    </label>

    <label class="field" data-link="url">
      <span class="field__label">Link</span>
      <input class="input" type="url" name="url" maxlength="255" value="<?php echo e($form['url']); ?>" placeholder="https://…">
    </label>

    <label class="choice" data-link="page custom url">
      <input type="checkbox" name="new_tab" value="1" <?php echo $form['new_tab'] ? 'checked' : ''; ?>>
      <span>Open in a new tab</span>
    </label>

    <label class="choice choice--switch">
      <input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
      <span>Show in menu</span>
    </label>

    <div class="form-actions form-actions--row">
      <button type="submit" class="btn btn--primary"><?php echo $existing ? 'Save changes' : 'Add menu item'; ?></button>
      <a class="btn btn--ghost" href="navigation.php">Cancel</a>
    </div>
  </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
