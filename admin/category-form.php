<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$existing = null;

if ($id) {
    $stmt = db()->prepare('SELECT * FROM practice_categories WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'That category no longer exists.');
        redirect('categories.php');
    }
}

$form = $existing
    ? ['name' => $existing['name'], 'is_active' => (int) $existing['is_active'], 'separate_section' => (int) $existing['separate_section'], 'section_title' => $existing['section_title']]
    : ['name' => '', 'is_active' => 1, 'separate_section' => 0, 'section_title' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = [
        'name' => trim(isset($_POST['name']) ? $_POST['name'] : ''),
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
        'separate_section' => !empty($_POST['separate_section']) ? 1 : 0,
        'section_title' => trim(isset($_POST['section_title']) && is_string($_POST['section_title']) ? $_POST['section_title'] : ''),
    ];
    if (str_len($form['section_title']) > 120) {
        $errors[] = 'The section heading must be 120 characters or fewer.';
    }

    if ($form['name'] === '') {
        $errors[] = 'Enter a category name.';
    } elseif (str_len($form['name']) > 80) {
        $errors[] = 'The category name must be 80 characters or fewer.';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM practice_categories WHERE LOWER(name) = LOWER(?) AND id <> ?');
        $stmt->execute([$form['name'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'A category with this name already exists.';
        }
    }

    if (!$errors) {
        $slug = unique_category_slug($form['name'], $id);
        if ($existing) {
            db()->prepare('UPDATE practice_categories SET name = ?, slug = ?, is_active = ?, separate_section = ?, section_title = ? WHERE id = ?')
                ->execute([$form['name'], $slug, $form['is_active'], $form['separate_section'], $form['section_title'], $id]);
        } else {
            $order = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM practice_categories')->fetchColumn();
            db()->prepare('INSERT INTO practice_categories (name, slug, sort_order, is_active, separate_section, section_title) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$form['name'], $slug, $order, $form['is_active'], $form['separate_section'], $form['section_title']]);
        }
        flash('success', '“' . $form['name'] . '” was ' . ($existing ? 'updated.' : 'added.'));
        redirect('categories.php');
    }
}

$area_count = 0;
if ($existing) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM practice_areas WHERE category_id = ?');
    $stmt->execute([$id]);
    $area_count = (int) $stmt->fetchColumn();
}

$admin_title = $existing ? 'Edit Category' : 'Add Category';
$admin_nav = 'categories';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="categories.php">&larr; All categories</a>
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
      <span class="field__label">Category name <span class="req">*</span></span>
      <input class="input" type="text" name="name" maxlength="80" value="<?php echo e($form['name']); ?>"
        placeholder="e.g. Criminal Law" required autofocus>
    </label>
    <p class="card__hint">This is the main heading. It appears as a filter button on the Practice Areas page, and
      practice areas are grouped under it in the admin.</p>

    <label class="choice choice--switch">
      <input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
      <span>Show on website</span>
    </label>
    <p class="card__hint">When hidden, the category's practice areas are also hidden from the website.</p>

    <label class="choice">
      <input type="checkbox" name="separate_section" value="1" <?php echo $form['separate_section'] ? 'checked' : ''; ?>>
      <span>Show as a separate section below the other practice areas</span>
    </label>
    <p class="card__hint">On the Practice Areas page, this category's cards appear in their own block at the bottom
      with the heading below (for example “Additional Practice Areas”), instead of as a filter button.</p>
    <label class="field">
      <span class="field__label">Section heading <small>(optional — defaults to the category name)</small></span>
      <input class="input" type="text" name="section_title" maxlength="120" value="<?php echo e($form['section_title']); ?>" placeholder="e.g. Additional Practice Areas">
    </label>

    <?php if ($existing): ?>
      <p class="card__hint">
        <?php echo $area_count; ?> practice area<?php echo $area_count === 1 ? '' : 's'; ?> in this category ·
        <a href="practice-area-form.php?category=<?php echo (int) $id; ?>">Add a practice area to it</a>
      </p>
    <?php endif; ?>

    <div class="form-actions form-actions--row">
      <button type="submit" class="btn btn--primary"><?php echo $existing ? 'Save changes' : 'Add category'; ?></button>
      <a class="btn btn--ghost" href="categories.php">Cancel</a>
    </div>
  </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
