<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$areas = footer_link_areas();
$builtin = builtin_pages();
$custom_pages = db()->query('SELECT slug, title FROM pages WHERE is_active = 1 ORDER BY title')->fetchAll();

$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$existing = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM footer_links WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'That link no longer exists.');
        redirect('footer-links.php');
    }
}
$area = $existing ? $existing['area'] : (isset($_GET['area']) ? (string) $_GET['area'] : 'col3');
if (!isset($areas[$area])) {
    $area = 'col3';
}

$form = $existing
    ? ['label' => $existing['label'], 'url' => $existing['url'], 'new_tab' => (int) $existing['new_tab'], 'is_active' => (int) $existing['is_active']]
    : ['label' => '', 'url' => '', 'new_tab' => 0, 'is_active' => 1];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    $form = [
        'label' => $post('label'),
        'url' => $post('url'),
        'new_tab' => !empty($_POST['new_tab']) ? 1 : 0,
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
    ];
    $new_area = $post('area');
    if (isset($areas[$new_area])) {
        $area = $new_area;
    }
    if ($form['label'] === '') {
        $errors[] = 'Enter the link text.';
    } elseif (str_len($form['label']) > 80) {
        $errors[] = 'The link text must be 80 characters or fewer.';
    }
    if ($form['url'] === '' || str_len($form['url']) > 255 || !is_valid_site_link($form['url'])) {
        $errors[] = 'Choose a page, or enter a full link starting with https:// (or mailto: / tel:).';
    }
    if (!$errors) {
        $sort = $existing && $existing['area'] === $area ? (int) $existing['sort_order'] : null;
        if ($sort === null) {
            $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM footer_links WHERE area = ?');
            $stmt->execute([$area]);
            $sort = (int) $stmt->fetchColumn();
        }
        $values = [$area, $form['label'], $form['url'], $form['new_tab'], $sort, $form['is_active']];
        if ($existing) {
            $values[] = $id;
            db()->prepare('UPDATE footer_links SET area = ?, label = ?, url = ?, new_tab = ?, sort_order = ?, is_active = ? WHERE id = ?')->execute($values);
        } else {
            db()->prepare('INSERT INTO footer_links (area, label, url, new_tab, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)')->execute($values);
        }
        flash('success', '“' . $form['label'] . '” was ' . ($existing ? 'updated.' : 'added to the footer.'));
        redirect('footer-links.php#area-' . $area);
    }
}

$admin_title = $existing ? 'Edit Footer Link' : 'Add Footer Link';
$admin_nav = 'footer';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="footer-links.php">&larr; Footer</a>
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
  <form method="post" class="form" novalidate>
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="field__label">Where in the footer</span>
      <select class="input" name="area">
        <?php foreach ($areas as $key => $label): ?>
          <option value="<?php echo e($key); ?>" <?php echo $area === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span class="field__label">Link text <span class="req">*</span></span>
      <input class="input" type="text" name="label" maxlength="80" value="<?php echo e($form['label']); ?>" placeholder="e.g. Property Documents" required>
    </label>
    <label class="field">
      <span class="field__label">Opens <span class="req">*</span></span>
      <input class="input" type="text" name="url" maxlength="255" value="<?php echo e($form['url']); ?>" placeholder="about.php or https://…" list="footer-link-pages" required>
      <datalist id="footer-link-pages">
        <?php foreach ($builtin as $file => $title): ?>
          <option value="<?php echo e($file); ?>"><?php echo e($title); ?></option>
        <?php endforeach; ?>
        <?php foreach ($custom_pages as $p): ?>
          <option value="<?php echo e(page_url($p['slug'])); ?>"><?php echo e($p['title']); ?></option>
        <?php endforeach; ?>
      </datalist>
      <span class="card__hint">Start typing to pick a page of the website, or paste a full link (https://…).</span>
    </label>
    <label class="choice"><input type="checkbox" name="new_tab" value="1" <?php echo $form['new_tab'] ? 'checked' : ''; ?>> <span>Open in a new tab</span></label>
    <label class="choice choice--switch"><input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>> <span>Show in footer</span></label>
    <div class="form-actions form-actions--row">
      <button type="submit" class="btn btn--primary"><?php echo $existing ? 'Save changes' : 'Add link'; ?></button>
      <a class="btn btn--ghost" href="footer-links.php">Cancel</a>
    </div>
  </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
