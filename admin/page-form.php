<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$existing = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'That page no longer exists.');
        redirect('pages.php');
    }
}

$form = $existing ? [
    'title' => $existing['title'],
    'slug' => $existing['slug'],
    'heading' => (string) $existing['heading'],
    'intro' => (string) $existing['intro'],
    'content' => $existing['content'],
    'meta_description' => (string) $existing['meta_description'],
    'is_active' => (int) $existing['is_active'],
] : ['title' => '', 'slug' => '', 'heading' => '', 'intro' => '', 'content' => '', 'meta_description' => '', 'is_active' => 1];
$errors = [];

// Page address from the title when none is typed: unique and never the name of a real page
function unique_page_slug($title, $exclude_id = 0)
{
    $base = substr(practice_slug($title), 0, 150);
    $stmt = db()->prepare('SELECT COUNT(*) FROM pages WHERE slug = ? AND id <> ?');
    $slug = $base;
    for ($n = 2; ; $n++) {
        $stmt->execute([$slug, $exclude_id]);
        if (!(int) $stmt->fetchColumn() && !page_slug_is_reserved($slug)) {
            return $slug;
        }
        $slug = $base . '-' . $n;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    $form = [
        'title' => $post('title'),
        // "Test Nav.php" / "test nav" -> "test-nav"
        'slug' => practice_slug(preg_replace('~\.php$~i', '', $post('slug'))),
        'heading' => $post('heading'),
        'intro' => $post('intro'),
        'content' => sanitize_rich_html($post('content')),
        'meta_description' => $post('meta_description'),
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
    ];
    if ($post('slug') === '') {
        $form['slug'] = '';
    }

    if ($form['title'] === '') {
        $errors[] = 'Enter the page title.';
    } elseif (str_len($form['title']) > 150) {
        $errors[] = 'The page title must be 150 characters or fewer.';
    }
    if ($form['slug'] !== '') {
        if (strlen($form['slug']) > 150) {
            $errors[] = 'The page address must be 150 characters or fewer.';
        } elseif (page_slug_is_reserved($form['slug'])) {
            $errors[] = '“' . $form['slug'] . '.php” is already a page of the website. Choose a different address.';
        } else {
            $stmt = db()->prepare('SELECT COUNT(*) FROM pages WHERE slug = ? AND id <> ?');
            $stmt->execute([$form['slug'], $id]);
            if ((int) $stmt->fetchColumn()) {
                $errors[] = 'Another page already uses the address “' . $form['slug'] . '.php”.';
            }
        }
    }
    if (str_len($form['heading']) > 200) {
        $errors[] = 'The page heading must be 200 characters or fewer.';
    }
    if (str_len($form['intro']) > 600) {
        $errors[] = 'The introduction must be 600 characters or fewer.';
    }
    if (trim(strip_tags($form['content'])) === '') {
        $errors[] = 'Add some content to the page.';
    }
    if (str_len($form['meta_description']) > 300) {
        $errors[] = 'The search description must be 300 characters or fewer.';
    }

    if (!$errors) {
        $slug = $form['slug'] !== '' ? $form['slug'] : unique_page_slug($form['title'], $id);
        $values = [$form['title'], $slug, $form['heading'] ?: null, $form['intro'] ?: null, $form['content'], $form['meta_description'] ?: null, $form['is_active']];
        $pdo = db();
        if ($existing) {
            $values[] = $id;
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE pages SET title = ?, slug = ?, heading = ?, intro = ?, content = ?, meta_description = ?, is_active = ? WHERE id = ?')->execute($values);
            if ($slug !== $existing['slug']) {
                // menu items pointing at this page follow it to the new address
                $pdo->prepare("UPDATE nav_items SET link_value = ? WHERE link_type = 'custom' AND link_value = ?")->execute([$slug, $existing['slug']]);
            }
            $pdo->commit();
            flash('success', '“' . $form['title'] . '” was updated. Address: ' . page_url($slug));
            redirect('pages.php');
        }
        $pdo->prepare('INSERT INTO pages (title, slug, heading, intro, content, meta_description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute($values);
        flash('success', '“' . $form['title'] . '” was created at ' . page_url($slug) . '. Add it to the menu with “+ Add to menu” below.');
        redirect('pages.php');
    }
}

$admin_title = $existing ? 'Edit Page' : 'Add Page';
$admin_nav = 'pages';
$admin_head = '<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="pages.php">&larr; All pages</a>
    <h1><?php echo e($admin_title); ?></h1>
    <?php if ($existing): ?>
      <p>Address: <a href="../<?php echo e(page_url($existing['slug'])); ?>" target="_blank" rel="noopener"><?php echo e(page_url($existing['slug'])); ?></a></p>
    <?php endif; ?>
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

<form method="post" class="form form-grid" novalidate data-page-form>
  <?php echo csrf_field(); ?>

  <div class="form-grid__main">
    <section class="card">
      <label class="field">
        <span class="field__label">Page title <span class="req">*</span> <small>(menu and browser tab)</small></span>
        <input class="input" type="text" name="title" maxlength="150" value="<?php echo e($form['title']); ?>" placeholder="e.g. Fees & Appointments" required>
      </label>
      <label class="field">
        <span class="field__label">Page address <small>(optional — leave empty to make it from the title)</small></span>
        <span class="input-affix">
          <span class="input-affix__text">localhost/lawyer/</span>
          <input class="input" type="text" name="slug" maxlength="150" value="<?php echo e($form['slug']); ?>" placeholder="fees-and-appointments">
          <span class="input-affix__text">.php</span>
        </span>
        <span class="card__hint">Small letters, numbers and dashes. The menu link updates automatically if you change it.</span>
      </label>
      <label class="field">
        <span class="field__label">Page heading <small>(optional — large heading at the top; defaults to the title)</small></span>
        <input class="input" type="text" name="heading" maxlength="200" value="<?php echo e($form['heading']); ?>">
      </label>
      <label class="field">
        <span class="field__label">Introduction <small>(optional — short text under the heading)</small></span>
        <textarea class="input" name="intro" rows="2" maxlength="600"><?php echo e($form['intro']); ?></textarea>
      </label>
    </section>

    <section class="card">
      <h2 class="card__title">Content <span class="req">*</span></h2>
      <div class="editor" data-editor><?php echo sanitize_rich_html($form['content']); ?></div>
      <input type="hidden" name="content" value="<?php echo e($form['content']); ?>" data-editor-input>
      <noscript><p class="card__hint">The editor needs JavaScript.</p></noscript>
    </section>
  </div>

  <aside class="form-grid__side">
    <section class="card">
      <h2 class="card__title">Settings</h2>
      <label class="field">
        <span class="field__label">Search description <small>(optional, for Google)</small></span>
        <textarea class="input" name="meta_description" rows="3" maxlength="300"><?php echo e($form['meta_description']); ?></textarea>
      </label>
      <label class="choice choice--switch">
        <input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
        <span>Visible on website</span>
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn--primary btn--block"><?php echo $existing ? 'Save changes' : 'Create page'; ?></button>
        <a class="btn btn--ghost btn--block" href="pages.php">Cancel</a>
      </div>
    </section>
  </aside>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
