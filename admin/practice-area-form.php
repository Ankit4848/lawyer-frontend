<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/blog-data.php';
require_login();
practice_schema_ready();
$page_columns = get_setting('practice_schema') === '2';
$blog_cats = blog_categories();

$icons = practice_icons();
$categories = get_practice_categories(false);
$category_ids = array_map('intval', array_column($categories, 'id'));
$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
$existing = null;

if ($id) {
    $stmt = db()->prepare('SELECT * FROM practice_areas WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'That practice area no longer exists.');
        redirect('practice-areas.php');
    }
}

// Form values: from the saved record, or blank for a new one
if ($existing) {
    $form = [
        'title' => $existing['title'],
        'description' => $existing['description'],
        'icon' => practice_icon_key($existing['icon']),
        'category_id' => (int) $existing['category_id'],
        'is_active' => (int) $existing['is_active'],
        'items' => practice_points($existing['points']),
    ];
} else {
    $preset = (int) (isset($_GET['category']) ? $_GET['category'] : 0);
    $form = [
        'title' => '',
        'description' => '',
        'icon' => 'scales',
        'category_id' => in_array($preset, $category_ids, true) ? $preset : 0,
        'is_active' => 1,
        'items' => ['', '', ''],
    ];
}
// page fields (content, SEO, FAQs, related reading) — defaults come from content/practice-areas/<slug>.html
$cur_slug = $existing ? practice_area_slug($existing) : '';
[$def_meta, $def_body] = practice_area_defaults($cur_slug);
$def_faqs = (array) ($def_meta['faqs'] ?? []);
$def_related = (array) ($def_meta['related'] ?? []);
$saved_faqs = $existing ? json_decode((string) ($existing['faqs'] ?? ''), true) : null;
$page = [
    'slug' => $cur_slug,
    'meta_title' => $existing['meta_title'] ?? '',
    'meta_description' => $existing['meta_description'] ?? '',
    'meta_keywords' => $existing['meta_keywords'] ?? '',
    'faqs_text' => practice_faqs_to_text(is_array($saved_faqs) && $saved_faqs ? $saved_faqs : $def_faqs),
    'related' => trim((string) ($existing['related'] ?? '')) !== '' ? array_map('trim', explode(',', $existing['related'])) : $def_related,
    'content' => trim(strip_tags((string) ($existing['page_content'] ?? ''))) !== '' ? $existing['page_content'] : $def_body,
    'custom' => trim(strip_tags((string) ($existing['page_content'] ?? ''))) !== '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
    $form = [
        'title' => trim(isset($_POST['title']) ? $_POST['title'] : ''),
        'description' => trim(isset($_POST['description']) ? $_POST['description'] : ''),
        'icon' => isset($_POST['icon']) ? $_POST['icon'] : '',
        'category_id' => (int) (isset($_POST['category_id']) ? $_POST['category_id'] : 0),
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
        'items' => array_values(array_filter(array_map('trim', array_filter($items, 'is_string')), 'strlen')),
    ];

    if ($form['title'] === '') {
        $errors[] = 'Enter a heading.';
    } elseif (str_len($form['title']) > 150) {
        $errors[] = 'The heading must be 150 characters or fewer.';
    }
    if (!in_array($form['category_id'], $category_ids, true)) {
        $errors[] = 'Choose a category.';
    }
    if (str_len($form['description']) > 1000) {
        $errors[] = 'The description must be 1000 characters or fewer.';
    }
    if (!isset($icons[$form['icon']])) {
        $errors[] = 'Choose an icon.';
    }
    if (!$form['items']) {
        $errors[] = 'Add at least one sub-heading.';
    }

    $pv = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    $page['slug'] = strtolower($pv('slug')) ?: practice_slugify($form['title']);
    $page['meta_title'] = $pv('meta_title');
    $page['meta_description'] = $pv('meta_description');
    $page['meta_keywords'] = $pv('meta_keywords');
    $page['faqs_text'] = $pv('faqs_text');
    $page['related'] = array_values(array_intersect(isset($_POST['related']) && is_array($_POST['related']) ? $_POST['related'] : [], array_keys($blog_cats)));
    if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $page['slug']) || strlen($page['slug']) > 120) {
        $errors[] = 'Page address: use lowercase letters, numbers and hyphens only (e.g. criminal-law).';
    } else {
        $taken = array_diff(practice_area_slugs(), [$cur_slug]);
        if (in_array($page['slug'], $taken, true) || ($page['slug'] !== $cur_slug && page_slug_is_reserved($page['slug']) && !in_array($page['slug'], practice_area_slugs(), true))) {
            $errors[] = 'Page address “' . $page['slug'] . '” is already used by another page.';
        }
        try {
            $st = db()->prepare('SELECT COUNT(*) FROM pages WHERE slug = ?');
            $st->execute([$page['slug']]);
            if ((int) $st->fetchColumn()) {
                $errors[] = 'Page address “' . $page['slug'] . '” is already used by a custom page.';
            }
        } catch (PDOException $ex) {
            // pages table unavailable: nothing to compare
        }
    }
    foreach (['meta_title' => [120, 'SEO title'], 'meta_description' => [300, 'Meta description'], 'meta_keywords' => [300, 'Keywords']] as $k => [$max, $name]) {
        if (str_len($page[$k]) > $max) {
            $errors[] = "$name must be $max characters or fewer.";
        }
    }
    $faqs = practice_text_to_faqs($page['faqs_text']);
    if ($page['faqs_text'] !== '' && !$faqs) {
        $errors[] = 'FAQs: write each question on a line starting with “Q:” and its answer on the next line starting with “A:”.';
    }
    $content_edited = !empty($_POST['content_edited']);
    $content_reset = !empty($_POST['content_reset']);
    if ($content_edited) {
        $page['content'] = sanitize_rich_html($pv('page_content'));
    }
    foreach ($form['items'] as $item) {
        if (str_len($item) > 200) {
            $errors[] = 'Each sub-heading must be 200 characters or fewer.';
            break;
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // New area, or one moved to another category, goes to the end of its category
            $sort_order = $existing ? (int) $existing['sort_order'] : 0;
            if (!$existing || (int) $existing['category_id'] !== $form['category_id']) {
                $stmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM practice_areas WHERE category_id = ?');
                $stmt->execute([$form['category_id']]);
                $sort_order = (int) $stmt->fetchColumn();
            }

            $values = [
                $form['category_id'],
                $form['title'],
                $form['description'],
                implode("\n", $form['items']),
                $form['icon'],
                $sort_order,
                $form['is_active'],
            ];

            if ($existing) {
                $values[] = $id;
                $pdo->prepare('UPDATE practice_areas SET category_id = ?, title = ?, description = ?, points = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?')
                    ->execute($values);
                $area_id = $id;
            } else {
                $pdo->prepare('INSERT INTO practice_areas (category_id, title, description, points, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute($values);
                $area_id = (int) $pdo->lastInsertId();
            }

            if ($page_columns) {
                // store only what differs from the default content file, so file updates still apply
                [$new_def_meta] = practice_area_defaults($page['slug']);
                $faqs_store = $faqs && $faqs !== array_values((array) ($new_def_meta['faqs'] ?? [])) ? json_encode($faqs, JSON_UNESCAPED_UNICODE) : '';
                $def_rel = array_values((array) ($new_def_meta['related'] ?? []));
                $cur_rel = $page['related'];
                sort($def_rel);
                sort($cur_rel);
                $related_store = $cur_rel !== $def_rel ? implode(',', $page['related']) : '';
                $sets = ['slug = ?', 'meta_title = ?', 'meta_description = ?', 'meta_keywords = ?', 'faqs = ?', 'related = ?'];
                $vals = [$page['slug'], $page['meta_title'], $page['meta_description'], $page['meta_keywords'], $faqs_store, $related_store];
                if ($content_reset) {
                    $sets[] = 'page_content = NULL';
                } elseif ($content_edited) {
                    $sets[] = 'page_content = ?';
                    $vals[] = $page['content'];
                }
                $vals[] = $area_id;
                $pdo->prepare('UPDATE practice_areas SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
            }

            $pdo->commit();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        flash('success', '“' . $form['title'] . '” was ' . ($existing ? 'updated.' : 'added.'));
        redirect('practice-areas.php');
    }

    if (!$form['items']) {
        $form['items'] = [''];
    }
}

$admin_title = $existing ? 'Edit Practice Area' : 'Add Practice Area';
$admin_nav = 'practice';
$admin_head = '<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="practice-areas.php">&larr; All practice areas</a>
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

<form method="post" class="form form-grid" novalidate>
  <?php echo csrf_field(); ?>

  <div class="form-grid__main">
    <section class="card">
      <h2 class="card__title">Heading</h2>
      <label class="field">
        <span class="field__label">Practice area heading <span class="req">*</span></span>
        <input class="input" type="text" name="title" maxlength="150" value="<?php echo e($form['title']); ?>" placeholder="e.g. Criminal Law Defence" required>
      </label>
      <label class="field">
        <span class="field__label">Short description <small>(optional — shown above the sub-headings)</small></span>
        <textarea class="input" name="description" rows="3" maxlength="1000" placeholder="One or two sentences about this area"><?php echo e($form['description']); ?></textarea>
      </label>
    </section>

    <section class="card">
      <div class="card__row">
        <h2 class="card__title">Sub-headings <span class="req">*</span></h2>
        <button type="button" class="btn btn--sm" data-add-item>+ Add sub-heading</button>
      </div>
      <p class="card__hint">Shown as the bullet points on the card. Use the arrows to change their order.</p>

      <ol class="items" data-items>
        <?php foreach ($form['items'] as $item): ?>
          <li class="items__row">
            <span class="items__num"></span>
            <input class="input" type="text" name="items[]" maxlength="200" value="<?php echo e($item); ?>" placeholder="e.g. Bail applications" aria-label="Sub-heading">
            <button type="button" class="icon-btn" data-move="up" title="Move up" aria-label="Move up">&#9650;</button>
            <button type="button" class="icon-btn" data-move="down" title="Move down" aria-label="Move down">&#9660;</button>
            <button type="button" class="icon-btn icon-btn--danger" data-remove title="Remove" aria-label="Remove sub-heading">&times;</button>
          </li>
        <?php endforeach; ?>
      </ol>

      <template id="itemTemplate">
        <li class="items__row">
          <span class="items__num"></span>
          <input class="input" type="text" name="items[]" maxlength="200" placeholder="e.g. Bail applications" aria-label="Sub-heading">
          <button type="button" class="icon-btn" data-move="up" title="Move up" aria-label="Move up">&#9650;</button>
          <button type="button" class="icon-btn" data-move="down" title="Move down" aria-label="Move down">&#9660;</button>
          <button type="button" class="icon-btn icon-btn--danger" data-remove title="Remove" aria-label="Remove sub-heading">&times;</button>
        </li>
      </template>
    </section>

    <section class="card">
      <h2 class="card__title">Icon</h2>
      <div class="icon-picker" role="radiogroup" aria-label="Icon">
        <?php foreach ($icons as $key => $icon): ?>
          <label class="icon-picker__opt" title="<?php echo e($icon['label']); ?>">
            <input type="radio" name="icon" value="<?php echo e($key); ?>" <?php echo $form['icon'] === $key ? 'checked' : ''; ?>>
            <span class="icon-picker__box"><?php echo practice_icon_svg($key); ?></span>
            <span class="icon-picker__label"><?php echo e($icon['label']); ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if ($page_columns): ?>
      <section class="card">
        <div class="card__row">
          <h2 class="card__title">Page</h2>
          <?php if ($existing): ?><a href="../<?php echo e(practice_area_url($existing)); ?>" target="_blank" rel="noopener">View page ↗</a><?php endif; ?>
        </div>
        <label class="field">
          <span class="field__label">Page address <small>(lowercase words with hyphens — changing it breaks links to the old address)</small></span>
          <div class="input-affix">
            <input class="input" type="text" name="slug" maxlength="120" value="<?php echo e($page['slug']); ?>" placeholder="e.g. criminal-law">
            <span class="input-affix__text">.php</span>
          </div>
        </label>
        <div class="field">
          <span class="field__label">Page text
            <small><?php echo $page['custom'] ? '(edited here — replaces the default text)' : '(currently the default text — edit below to replace it)'; ?></small></span>
          <div class="editor" data-editor data-editor-dirty="content_edited"><?php echo sanitize_rich_html($page['content']); ?></div>
          <input type="hidden" name="page_content" value="" data-editor-input>
          <input type="hidden" name="content_edited" id="content_edited" value="0">
          <p class="card__hint">Use “Heading 2” for each section. Saved only if you change the text. Tables and
            highlighted boxes in the default text are simplified once it is edited here.</p>
          <?php if ($page['custom']): ?>
            <label class="choice"><input type="checkbox" name="content_reset" value="1"> <span>Go back to the default page text</span></label>
          <?php endif; ?>
        </div>
      </section>

      <section class="card">
        <h2 class="card__title">FAQs</h2>
        <p class="card__hint">Shown at the end of the page. One question per “Q:” line, its answer on the “A:” line below, and a blank line between questions.</p>
        <textarea class="input input--mono" name="faqs_text" rows="10" placeholder="Q: How long does it take?&#10;A: It depends on …"><?php echo e($page['faqs_text']); ?></textarea>
      </section>

      <section class="card">
        <h2 class="card__title">SEO</h2>
        <p class="card__hint">How this page appears in Google. Leave empty to use the default shown in grey.</p>
        <label class="field">
          <span class="field__label">SEO title <small>(ideal 50–60 characters; the site name is added)</small></span>
          <input class="input" type="text" name="meta_title" maxlength="120" value="<?php echo e($page['meta_title']); ?>"
            placeholder="<?php echo e($def_meta['meta_title'] ?? ($form['title'] . ' – Legal Advice & Representation')); ?>">
        </label>
        <label class="field">
          <span class="field__label">Meta description <small>(ideal 140–160 characters)</small></span>
          <textarea class="input" name="meta_description" rows="2" maxlength="300"
            placeholder="<?php echo e($def_meta['meta_description'] ?? $form['description']); ?>"><?php echo e($page['meta_description']); ?></textarea>
        </label>
        <label class="field">
          <span class="field__label">Keywords <small>(comma separated)</small></span>
          <input class="input" type="text" name="meta_keywords" maxlength="300" value="<?php echo e($page['meta_keywords']); ?>"
            placeholder="<?php echo e(implode(', ', (array) ($def_meta['keywords'] ?? []))); ?>">
        </label>
      </section>

      <section class="card">
        <h2 class="card__title">Related reading</h2>
        <p class="card__hint">Legal Awareness articles from these categories are suggested at the end of the page.</p>
        <?php foreach ($blog_cats as $key => $c): ?>
          <label class="choice"><input type="checkbox" name="related[]" value="<?php echo e($key); ?>" <?php echo in_array($key, $page['related'], true) ? 'checked' : ''; ?>>
            <span><?php echo e($c['name']); ?></span></label>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </div>

  <aside class="form-grid__side">
    <section class="card">
      <h2 class="card__title">Settings</h2>

      <label class="field">
        <span class="field__label">Category <span class="req">*</span> <small>(filter button on the website)</small></span>
        <select class="input" name="category_id">
          <option value="0">Choose a category</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?php echo (int) $category['id']; ?>" <?php echo $form['category_id'] === (int) $category['id'] ? 'selected' : ''; ?>>
              <?php echo e($category['name']); ?><?php echo $category['is_active'] ? '' : ' (hidden)'; ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <p class="card__hint">Need a new category? <a href="category-form.php">Add it under Categories</a> first.</p>

      <label class="choice choice--switch">
        <input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
        <span>Show on website</span>
      </label>

      <div class="form-actions">
        <button type="submit" class="btn btn--primary btn--block"><?php echo $existing ? 'Save changes' : 'Add practice area'; ?></button>
        <a class="btn btn--ghost btn--block" href="practice-areas.php">Cancel</a>
      </div>
    </section>
  </aside>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
