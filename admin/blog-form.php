<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/blog.php';
require_once __DIR__ . '/../include/uploads.php';
require_login();
if (!blog_db_ready()) {
    flash('error', 'The articles table could not be created. Check the database connection.');
    redirect('blog.php');
}

$cats = blog_categories(true);
$all = blog_posts(true);
$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$existing = $slug !== '' ? ($all[$slug] ?? null) : null;
if ($slug !== '' && (!$existing || $existing['legacy'])) {
    flash('error', 'That article could not be found.');
    redirect('blog.php');
}
$row = $existing ? (blog_db_rows()[$slug] ?? null) : null;

$form = $existing ? [
    'title' => $existing['title'],
    'slug' => $existing['slug'],
    'category' => $existing['category'] . '|' . $existing['subcategory'],
    'published' => $existing['published'],
    'status' => $existing['status'],
    'featured' => $existing['featured'] ? 1 : 0,
    'excerpt' => $existing['excerpt'],
    'laws' => implode("\n", $existing['laws']),
    'faqs' => practice_faqs_to_text($existing['faqs']),
    'meta_title' => $existing['meta_title'],
    'meta_description' => $existing['meta_description'],
    'keywords' => implode(', ', $existing['keywords']),
    'image' => $existing['image'],
    'image_alt' => $existing['image_alt'] ?? '',
    'body' => $existing['body'],
] : [
    'title' => '', 'slug' => '', 'category' => '', 'published' => date('Y-m-d'), 'status' => 'draft', 'featured' => 0,
    'excerpt' => '', 'laws' => '', 'faqs' => '', 'meta_title' => '', 'meta_description' => '', 'keywords' => '',
    'image' => '', 'image_alt' => '', 'body' => '',
];
$html_mode = $existing && preg_match('~<table|class="note"~', $form['body']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $v = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    foreach (['title', 'category', 'published', 'status', 'excerpt', 'laws', 'faqs', 'meta_title', 'meta_description', 'keywords', 'image_alt'] as $k) {
        $form[$k] = $v($k);
    }
    $form['featured'] = !empty($_POST['featured']) ? 1 : 0;
    if (!$existing) {
        $form['slug'] = strtolower($v('slug')) ?: trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($form['title'])), '-');
    }
    $body_edited = !$existing || !empty($_POST['body_edited']);
    $html_mode = $v('body_mode') === 'html';
    if ($body_edited) {
        $form['body'] = $html_mode ? $v('body_html') : $v('body');
    }

    // checks
    [$cat, $sub] = array_pad(explode('|', $form['category'], 2), 2, '');
    if ($form['title'] === '' || str_len($form['title']) > 200) {
        $errors[] = 'Enter a title (up to 200 characters).';
    }
    if (!isset($cats[$cat]['subcategories'][$sub])) {
        $errors[] = 'Choose a category and topic.';
    }
    if (!$existing) {
        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $form['slug']) || strlen($form['slug']) > 120) {
            $errors[] = 'Address: lowercase letters, numbers and hyphens only.';
        } elseif (isset($all[$form['slug']]) || is_file(BLOG_POSTS_DIR . '/' . $form['slug'] . '.html')) {
            $errors[] = 'An article with the address “' . $form['slug'] . '” already exists.';
        }
    }
    if (!DateTime::createFromFormat('!Y-m-d', $form['published'])) {
        $errors[] = 'Enter a valid publication date.';
    }
    if (!in_array($form['status'], ['published', 'draft', 'hidden'], true)) {
        $form['status'] = 'draft';
    }
    if ($form['excerpt'] === '' || str_len($form['excerpt']) > 400) {
        $errors[] = 'Enter a short summary (up to 400 characters) — it appears on the article cards.';
    }
    $clean_body = blog_clean_html($form['body']);
    if ($body_edited && str_word_count(strip_tags($clean_body)) < 50) {
        $errors[] = 'The article text is too short (at least 50 words).';
    }
    $faqs = practice_text_to_faqs($form['faqs']);
    if ($form['faqs'] !== '' && !$faqs) {
        $errors[] = 'FAQs: write each question on a line starting with “Q:” and its answer on the next line starting with “A:”.';
    }
    foreach (['meta_title' => [120, 'SEO title'], 'meta_description' => [300, 'Meta description'], 'keywords' => [400, 'Keywords'], 'image_alt' => [200, 'Image description']] as $k => [$max, $name]) {
        if (str_len($form[$k]) > $max) {
            $errors[] = "$name must be $max characters or fewer.";
        }
    }
    $new_image = null;
    if (!$errors) {
        try {
            $new_image = save_uploaded_image(isset($_FILES['image']) ? $_FILES['image'] : null, 'articles');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        // first paragraph styled as the introduction
        if ($body_edited && strpos($clean_body, 'class="lead"') === false) {
            $clean_body = preg_replace('~<p>~', '<p class="lead">', $clean_body, 1);
        }
        $image = $form['image'];
        if ($new_image) {
            $image = $new_image;
        } elseif (!empty($_POST['remove_image'])) {
            $image = '';
        }
        $old_image = $row['image'] ?? '';
        $data = [
            'title' => $form['title'], 'meta_title' => $form['meta_title'], 'meta_description' => $form['meta_description'],
            'keywords' => $form['keywords'], 'category' => $cat, 'subcategory' => $sub, 'published' => $form['published'],
            'featured' => $form['featured'], 'status' => $form['status'], 'excerpt' => $form['excerpt'],
            'laws' => $form['laws'], 'faqs' => $faqs ? json_encode($faqs, JSON_UNESCAPED_UNICODE) : '',
            'image' => (strpos($image, 'uploads/') === 0 ? $image : ''), 'image_alt' => $form['image_alt'],
        ];
        if ($body_edited) {
            $data['body'] = $clean_body;
        }
        $target = $existing ? $existing['slug'] : $form['slug'];
        if ($row || ($existing && isset(blog_db_rows()[$target]))) {
            $sets = implode(', ', array_map(function ($k) { return "`$k` = ?"; }, array_keys($data)));
            db()->prepare("UPDATE blog_posts SET $sets WHERE slug = ?")->execute(array_merge(array_values($data), [$target]));
        } else {
            $data['slug'] = $target;
            $cols = '`' . implode('`, `', array_keys($data)) . '`';
            db()->prepare("INSERT INTO blog_posts ($cols) VALUES (" . rtrim(str_repeat('?, ', count($data)), ', ') . ')')->execute(array_values($data));
        }
        if ($old_image !== '' && $old_image !== $data['image']) {
            delete_uploaded_image($old_image);
        }
        flash('success', '“' . $form['title'] . '” was saved' . ($form['status'] === 'published' ? ' and is live on the website.' : ' as ' . $form['status'] . '.'));
        redirect('blog-form.php?slug=' . rawurlencode($target));
    }
}

$admin_title = $existing ? 'Edit Article' : 'Add Article';
$admin_nav = 'blog';
$admin_head = '<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(function () {
  var radios = document.querySelectorAll("input[name=body_mode]");
  var visual = document.getElementById("body-visual"), html = document.getElementById("body-html");
  function sync() {
    var mode = document.querySelector("input[name=body_mode]:checked").value;
    visual.hidden = mode !== "visual"; html.hidden = mode !== "html";
  }
  radios.forEach(function (r) { r.addEventListener("change", function () { document.getElementById("body_edited").value = "1"; sync(); }); });
  var ta = html.querySelector("textarea"); ta.addEventListener("input", function () { document.getElementById("body_edited").value = "1"; });
  sync();
})();
</script>';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <a class="back-link" href="blog.php">&larr; All articles</a>
    <h1><?php echo $existing ? e($existing['title']) : 'Add Article'; ?></h1>
    <?php if ($existing): ?>
      <p><?php echo $existing['source'] === 'file' ? 'Original article — your changes are saved over it, and “Reset” in the list brings the original back.' : ($existing['source'] === 'edited' ? 'Original article, edited here.' : 'Added here.'); ?>
        <a href="../<?php echo e($existing['url']); ?><?php echo $existing['status'] !== 'published' ? '&amp;preview=1' : ''; ?>" target="_blank" rel="noopener"><?php echo $existing['status'] !== 'published' ? 'Preview' : 'View on website'; ?> ↗</a></p>
    <?php endif; ?>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert"><strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="form form-grid" enctype="multipart/form-data" novalidate>
  <?php echo csrf_field(); ?>
  <div class="form-grid__main">
    <section class="card">
      <label class="field">
        <span class="field__label">Title <span class="req">*</span></span>
        <input class="input" type="text" name="title" maxlength="200" value="<?php echo e($form['title']); ?>" required>
      </label>
      <label class="field">
        <span class="field__label">Address <small><?php echo $existing ? '(fixed once created, so links keep working)' : '(lowercase words with hyphens; leave empty to make one from the title)'; ?></small></span>
        <div class="input-affix">
          <span class="input-affix__text">legal-article.php?slug=</span>
          <input class="input" type="text" name="slug" maxlength="120" value="<?php echo e($form['slug']); ?>" <?php echo $existing ? 'readonly' : ''; ?>>
        </div>
      </label>
      <label class="field">
        <span class="field__label">Summary <span class="req">*</span> <small>(2–3 sentences, shown on article cards)</small></span>
        <textarea class="input" name="excerpt" rows="3" maxlength="400"><?php echo e($form['excerpt']); ?></textarea>
      </label>
    </section>

    <section class="card">
      <h2 class="card__title">Article text <span class="req">*</span></h2>
      <p class="card__hint">Use “Heading 2” for the main sections (they form the table of contents). The FAQs, consultation box and
        disclaimer are added to the page automatically.</p>
      <div class="choice-row">
        <label class="choice choice--inline"><input type="radio" name="body_mode" value="visual" <?php echo !$html_mode ? 'checked' : ''; ?>> <span>Visual editor</span></label>
        <label class="choice choice--inline"><input type="radio" name="body_mode" value="html" <?php echo $html_mode ? 'checked' : ''; ?>> <span>HTML</span></label>
      </div>
      <input type="hidden" name="body_edited" id="body_edited" value="0">
      <div id="body-visual">
        <div class="editor" data-editor data-editor-dirty="body_edited"><?php echo blog_clean_html($form['body']); ?></div>
        <input type="hidden" name="body" value="" data-editor-input>
        <?php if ($html_mode): ?><p class="card__hint">This article contains tables or highlighted boxes, which the visual editor simplifies — editing in HTML keeps them.</p><?php endif; ?>
      </div>
      <div id="body-html" hidden>
        <textarea class="input input--mono" name="body_html" rows="24"><?php echo e($form['body']); ?></textarea>
        <p class="card__hint">Allowed: p, h2, h3, ul, ol, li, strong, em, blockquote, table, a (links to other articles), and &lt;div class="note"&gt; for a highlighted box.</p>
      </div>
    </section>

    <section class="card">
      <h2 class="card__title">Key laws &amp; FAQs</h2>
      <label class="field">
        <span class="field__label">Key laws <small>(one per line, e.g. “Hindu Marriage Act, 1955 — Section 13B”)</small></span>
        <textarea class="input" name="laws" rows="4"><?php echo e($form['laws']); ?></textarea>
      </label>
      <label class="field">
        <span class="field__label">FAQs <small>(“Q:” line, then “A:” line, blank line between questions)</small></span>
        <textarea class="input input--mono" name="faqs" rows="10"><?php echo e($form['faqs']); ?></textarea>
      </label>
    </section>

    <section class="card">
      <h2 class="card__title">SEO</h2>
      <label class="field"><span class="field__label">SEO title <small>(50–60 characters; the site name is added)</small></span>
        <input class="input" type="text" name="meta_title" maxlength="120" value="<?php echo e($form['meta_title']); ?>" placeholder="Defaults to the title"></label>
      <label class="field"><span class="field__label">Meta description <small>(140–160 characters)</small></span>
        <textarea class="input" name="meta_description" rows="2" maxlength="300" placeholder="Defaults to the summary"><?php echo e($form['meta_description']); ?></textarea></label>
      <label class="field"><span class="field__label">Keywords <small>(comma separated)</small></span>
        <input class="input" type="text" name="keywords" maxlength="400" value="<?php echo e($form['keywords']); ?>"></label>
    </section>
  </div>

  <aside class="form-grid__side">
    <section class="card">
      <h2 class="card__title">Publishing</h2>
      <label class="field"><span class="field__label">Category › Topic <span class="req">*</span></span>
        <select class="input" name="category">
          <option value="">Choose…</option>
          <?php foreach ($cats as $key => $c): ?>
            <optgroup label="<?php echo e($c['name']); ?>">
              <?php foreach ($c['subcategories'] as $sk => $sn): ?>
                <option value="<?php echo e($key . '|' . $sk); ?>" <?php echo $form['category'] === $key . '|' . $sk ? 'selected' : ''; ?>><?php echo e($sn); ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span class="field__label">Status</span>
        <select class="input" name="status">
          <?php foreach (['published' => 'Published — on the website', 'draft' => 'Draft — not on the website', 'hidden' => 'Hidden — taken off the website'] as $k => $l): ?>
            <option value="<?php echo $k; ?>" <?php echo $form['status'] === $k ? 'selected' : ''; ?>><?php echo $l; ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span class="field__label">Publication date</span>
        <input class="input" type="date" name="published" value="<?php echo e($form['published']); ?>"></label>
      <label class="choice"><input type="checkbox" name="featured" value="1" <?php echo $form['featured'] ? 'checked' : ''; ?>> <span>Featured (shown in “Featured Guides” and on the home page)</span></label>
      <div class="form-actions"><button type="submit" class="btn btn--primary btn--block">Save article</button></div>
    </section>

    <section class="card">
      <h2 class="card__title">Featured image</h2>
      <p class="card__hint">Optional. Without one, a card in the category’s colour is shown.</p>
      <?php if ($form['image'] !== ''): ?>
        <img class="content-image" src="../<?php echo e($form['image']); ?>" alt="">
        <label class="choice"><input type="checkbox" name="remove_image" value="1"> <span>Remove this image</span></label>
      <?php endif; ?>
      <label class="field"><span class="field__label">Upload JPG, PNG or WebP (max 4 MB)</span>
        <input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
      <label class="field"><span class="field__label">Image description (alt text)</span>
        <input class="input" type="text" name="image_alt" maxlength="200" value="<?php echo e($form['image_alt']); ?>" placeholder="What the image shows"></label>
    </section>
  </aside>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
