<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/blog.php';
require_login();

$icons = practice_icons();
$cats = blog_categories(true);
$counts = [];
foreach (blog_posts(true) as $p) {
    $counts[$p['category']] = ($counts[$p['category']] ?? 0) + 1;
    $counts[$p['category'] . '/' . $p['subcategory']] = ($counts[$p['category'] . '/' . $p['subcategory']] ?? 0) + 1;
}
$slugify = function ($t) { return trim(preg_replace('~[^a-z0-9]+~', '-', strtolower(str_replace('&', ' and ', $t))), '-'); };
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = isset($_POST['cat']) && is_array($_POST['cat']) ? $_POST['cat'] : [];
    $out = [];
    foreach ($cats as $key => $c) {
        $r = isset($in[$key]) && is_array($in[$key]) ? $in[$key] : [];
        $t = function ($k, $max) use ($r) { return mb_substr(trim(isset($r[$k]) && is_string($r[$k]) ? $r[$k] : ''), 0, $max); };
        $entry = [
            'name' => $t('name', 80) ?: $c['name'],
            'short' => $t('short', 40) ?: $c['short'],
            'description' => $t('description', 300),
            'colour' => preg_match('/^#[0-9a-f]{6}$/i', $t('colour', 7)) ? $t('colour', 7) : $c['colour'],
            'icon' => isset($icons[$t('icon', 30)]) ? $t('icon', 30) : $c['icon'],
            'hidden' => !empty($r['hidden']),
            'subcategories' => [],
        ];
        foreach ($c['subcategories'] as $sk => $sn) {
            $name = trim(isset($r['sub'][$sk]) && is_string($r['sub'][$sk]) ? $r['sub'][$sk] : '');
            $entry['subcategories'][$sk] = $name !== '' ? mb_substr($name, 0, 80) : $sn;
        }
        foreach (preg_split('~\R~', $t('new_subs', 2000)) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $sk = $slugify($line);
            if ($sk !== '' && !isset($entry['subcategories'][$sk])) {
                $entry['subcategories'][$sk] = mb_substr($line, 0, 80);
            }
        }
        $out[$key] = $entry;
    }
    // a new category
    $new_name = trim(isset($_POST['new_name']) && is_string($_POST['new_name']) ? $_POST['new_name'] : '');
    if ($new_name !== '') {
        $nk = $slugify($new_name);
        $topics = array_filter(array_map('trim', preg_split('~\R~', (string) ($_POST['new_topics'] ?? ''))));
        if ($nk === '' || isset($out[$nk])) {
            $errors[] = 'A category with that name already exists.';
        } elseif (!$topics) {
            $errors[] = 'Add at least one topic for the new category.';
        } else {
            $subs = [];
            foreach ($topics as $tp) {
                $subs[$slugify($tp)] = mb_substr($tp, 0, 80);
            }
            $out[$nk] = ['name' => mb_substr($new_name, 0, 80), 'short' => mb_substr($new_name, 0, 40), 'description' => '',
                'colour' => '#3d4f66', 'icon' => 'book', 'hidden' => false, 'subcategories' => $subs];
        }
    }
    if (!$errors) {
        set_setting('blog_taxonomy', json_encode($out, JSON_UNESCAPED_UNICODE));
        flash('success', 'Categories saved.');
        redirect('blog-categories.php');
    }
}

$admin_title = 'Legal Awareness Categories';
$admin_nav = 'blog';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="blog.php">&larr; All articles</a>
    <h1>Categories &amp; Topics</h1>
    <p>Names, descriptions, colours and icons of the Legal Awareness categories, and the topics inside each. Addresses
      of existing categories and topics stay the same, so links keep working.</p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="form" novalidate>
  <?php echo csrf_field(); ?>
  <?php foreach ($cats as $key => $c): ?>
    <section class="card">
      <div class="card__row">
        <h2 class="card__title"><span class="cat-dot" style="background: <?php echo e($c['colour']); ?>"></span> <?php echo e($c['name']); ?>
          <span class="count"><?php echo (int) ($counts[$key] ?? 0); ?></span></h2>
        <a href="../legal-awareness.php?cat=<?php echo e($key); ?>" target="_blank" rel="noopener">View ↗</a>
      </div>
      <div class="form-row">
        <label class="field"><span class="field__label">Name</span>
          <input class="input" type="text" name="cat[<?php echo e($key); ?>][name]" maxlength="80" value="<?php echo e($c['name']); ?>"></label>
        <label class="field"><span class="field__label">Short name <small>(on cards)</small></span>
          <input class="input" type="text" name="cat[<?php echo e($key); ?>][short]" maxlength="40" value="<?php echo e($c['short']); ?>"></label>
      </div>
      <label class="field"><span class="field__label">Description</span>
        <textarea class="input" name="cat[<?php echo e($key); ?>][description]" rows="2" maxlength="300"><?php echo e($c['description']); ?></textarea></label>
      <div class="form-row">
        <label class="field"><span class="field__label">Colour</span>
          <input class="input input--colour" type="color" name="cat[<?php echo e($key); ?>][colour]" value="<?php echo e($c['colour']); ?>"></label>
        <label class="field"><span class="field__label">Icon</span>
          <select class="input" name="cat[<?php echo e($key); ?>][icon]">
            <?php foreach ($icons as $ik => $icon): ?>
              <option value="<?php echo e($ik); ?>" <?php echo $c['icon'] === $ik ? 'selected' : ''; ?>><?php echo e($icon['label']); ?></option>
            <?php endforeach; ?>
          </select></label>
      </div>
      <details class="topics">
        <summary>Topics (<?php echo count($c['subcategories']); ?>)</summary>
        <div class="topics__list">
          <?php foreach ($c['subcategories'] as $sk => $sn): ?>
            <label class="field topics__item"><span class="field__label"><?php echo (int) ($counts[$key . '/' . $sk] ?? 0); ?> articles</span>
              <input class="input" type="text" name="cat[<?php echo e($key); ?>][sub][<?php echo e($sk); ?>]" maxlength="80" value="<?php echo e($sn); ?>"></label>
          <?php endforeach; ?>
        </div>
        <label class="field"><span class="field__label">Add topics <small>(one per line)</small></span>
          <textarea class="input" name="cat[<?php echo e($key); ?>][new_subs]" rows="2"></textarea></label>
      </details>
      <label class="choice"><input type="checkbox" name="cat[<?php echo e($key); ?>][hidden]" value="1" <?php echo !empty($c['hidden']) ? 'checked' : ''; ?>>
        <span>Hide this category and its articles from the website</span></label>
    </section>
  <?php endforeach; ?>

  <section class="card">
    <h2 class="card__title">Add a category</h2>
    <div class="form-row">
      <label class="field"><span class="field__label">Category name</span>
        <input class="input" type="text" name="new_name" maxlength="80" placeholder="e.g. Consumer Protection"></label>
      <label class="field"><span class="field__label">Topics <small>(one per line)</small></span>
        <textarea class="input" name="new_topics" rows="3"></textarea></label>
    </div>
  </section>

  <div class="settings-grid__actions"><button type="submit" class="btn btn--primary">Save categories</button></div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
