<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/blog.php';
require_login();
blog_db_ready();

// ---- actions: hide / show / reset to the original file / delete an article added here
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $slug = isset($_POST['slug']) && is_string($_POST['slug']) ? $_POST['slug'] : '';
    $action = isset($_POST['action']) ? (string) $_POST['action'] : '';
    $all = blog_posts(true);
    $post = $all[$slug] ?? null;
    if (!$post || $post['legacy']) {
        flash('error', 'That article could not be found.');
        redirect('blog.php');
    }
    $row = blog_db_rows()[$slug] ?? null;
    if ($action === 'hide' || $action === 'show') {
        $status = $action === 'hide' ? 'hidden' : 'published';
        if ($row) {
            db()->prepare('UPDATE blog_posts SET status = ? WHERE slug = ?')->execute([$status, $slug]);
        } else {
            db()->prepare('INSERT INTO blog_posts (slug, status) VALUES (?, ?)')->execute([$slug, $status]);
        }
        flash('success', '“' . $post['title'] . '” is now ' . ($status === 'hidden' ? 'hidden from the website.' : 'published.'));
    } elseif ($action === 'reset' && $row && $post['source'] === 'edited') {
        db()->prepare('DELETE FROM blog_posts WHERE slug = ?')->execute([$slug]);
        delete_uploaded_image($row['image']);
        flash('success', '“' . $post['title'] . '” is back to its original text.');
    } elseif ($action === 'delete' && $row && $post['source'] === 'admin') {
        db()->prepare('DELETE FROM blog_posts WHERE slug = ?')->execute([$slug]);
        delete_uploaded_image($row['image']);
        flash('success', '“' . $post['title'] . '” was deleted.');
    }
    redirect('blog.php' . (!empty($_POST['back']) && is_string($_POST['back']) ? '?' . preg_replace('~[^a-z0-9=&_%+-]~i', '', $_POST['back']) : ''));
}

// ---- list
$cats = blog_categories(true);
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$cat = isset($_GET['cat']) && isset($cats[$_GET['cat']]) ? $_GET['cat'] : '';
$status = isset($_GET['status']) && in_array($_GET['status'], ['published', 'draft', 'hidden', 'edited', 'admin'], true) ? $_GET['status'] : '';
$all = blog_posts(true);
$list = array_filter($all, function ($p) use ($q, $cat, $status) {
    if ($cat !== '' && $p['category'] !== $cat) return false;
    if ($status !== '' && !in_array($status, [$p['status'], $p['source']], true)) return false;
    if ($q !== '' && mb_stripos($p['title'] . ' ' . $p['slug'] . ' ' . $p['excerpt'] . ' ' . implode(' ', $p['keywords']), $q) === false) return false;
    return true;
});
$counts = ['published' => 0, 'draft' => 0, 'hidden' => 0];
foreach ($all as $p) {
    $counts[$p['status']] = ($counts[$p['status']] ?? 0) + 1;
}
$back = http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'status' => $status]));
$source_label = ['file' => 'Original', 'edited' => 'Edited', 'admin' => 'Added here', 'page' => 'Original page'];

$admin_title = 'Legal Awareness';
$admin_nav = 'blog';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Legal Awareness</h1>
    <p><?php echo count($all); ?> articles · <?php echo $counts['published']; ?> published · <?php echo $counts['draft']; ?> drafts ·
      <?php echo $counts['hidden']; ?> hidden · <a href="blog-categories.php">Categories &amp; topics</a> ·
      <a href="../legal-awareness.php" target="_blank" rel="noopener">View on website ↗</a></p>
  </div>
  <a class="btn btn--primary" href="blog-form.php">+ Add Article</a>
</div>

<section class="card">
  <form class="filters filters--blog" method="get" action="blog.php">
    <label class="filters__search">
      <span class="field__label">Search</span>
      <input class="input" type="search" name="q" value="<?php echo e($q); ?>" placeholder="Title, keyword or address">
    </label>
    <label>
      <span class="field__label">Category</span>
      <select class="input" name="cat">
        <option value="">All categories</option>
        <?php foreach ($cats as $key => $c): ?>
          <option value="<?php echo e($key); ?>" <?php echo $cat === $key ? 'selected' : ''; ?>><?php echo e($c['name']); ?><?php echo !empty($c['hidden']) ? ' (hidden)' : ''; ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span class="field__label">Show</span>
      <select class="input" name="status">
        <option value="">All</option>
        <?php foreach (['published' => 'Published', 'draft' => 'Drafts', 'hidden' => 'Hidden', 'edited' => 'Edited here', 'admin' => 'Added here'] as $k => $l): ?>
          <option value="<?php echo $k; ?>" <?php echo $status === $k ? 'selected' : ''; ?>><?php echo $l; ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="filters__actions">
      <button class="btn btn--primary" type="submit">Apply</button>
      <a class="btn btn--ghost" href="blog.php">Reset</a>
    </div>
  </form>
</section>

<section class="card card--flush">
  <?php if (!$list): ?>
    <p class="empty">No articles match. <a href="blog.php">Show all</a></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table table--logs">
        <thead>
          <tr><th>Article</th><th>Category › Topic</th><th>Date</th><th class="col-status">Status</th><th class="col-actions">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($list as $p): $c = $cats[$p['category']] ?? null; ?>
            <tr class="<?php echo $p['status'] !== 'published' ? 'is-hidden' : ''; ?>">
              <td data-label="Article">
                <div class="heading-cell"><div>
                  <strong><?php echo e($p['title']); ?></strong>
                  <small><?php echo e($p['url']); ?><?php echo $p['featured'] ? ' · <span class="badge badge--on">Featured</span>' : ''; ?></small>
                </div></div>
              </td>
              <td data-label="Category › Topic"><?php echo e(($c['short'] ?? $p['category']) . ' › ' . ($c['subcategories'][$p['subcategory']] ?? $p['subcategory'])); ?></td>
              <td data-label="Date"><?php echo e(blog_date($p['published'])); ?><small class="muted" style="display:block"><?php echo e($source_label[$p['source']] ?? ''); ?></small></td>
              <td class="col-status" data-label="Status">
                <span class="badge <?php echo $p['status'] === 'published' ? 'badge--on' : 'badge--off'; ?>"><?php echo e(ucfirst($p['status'])); ?></span>
              </td>
              <td class="col-actions" data-label="Actions">
                <div class="actions">
                  <?php if ($p['legacy']): ?>
                    <a class="btn btn--sm btn--ghost" href="../<?php echo e($p['url']); ?>" target="_blank" rel="noopener">View</a>
                    <span class="muted" title="This original page is a file of the website">Page file</span>
                  <?php else: ?>
                    <a class="btn btn--sm" href="blog-form.php?slug=<?php echo e(rawurlencode($p['slug'])); ?>">Edit</a>
                    <a class="btn btn--sm btn--ghost" href="../<?php echo e($p['url']); ?><?php echo $p['status'] !== 'published' ? '&amp;preview=1' : ''; ?>" target="_blank" rel="noopener"><?php echo $p['status'] !== 'published' ? 'Preview' : 'View'; ?></a>
                    <form method="post">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="slug" value="<?php echo e($p['slug']); ?>">
                      <input type="hidden" name="back" value="<?php echo e($back); ?>">
                      <?php if ($p['status'] === 'published'): ?>
                        <button class="btn btn--sm btn--ghost" name="action" value="hide">Hide</button>
                      <?php else: ?>
                        <button class="btn btn--sm btn--ghost" name="action" value="show">Publish</button>
                      <?php endif; ?>
                    </form>
                    <?php if ($p['source'] === 'edited'): ?>
                      <form method="post" data-confirm="Undo all changes made here and go back to the original text of this article?">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="slug" value="<?php echo e($p['slug']); ?>">
                        <button class="btn btn--sm btn--ghost" name="action" value="reset">Reset</button>
                      </form>
                    <?php elseif ($p['source'] === 'admin'): ?>
                      <form method="post" data-confirm="Delete this article permanently? This cannot be undone.">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="slug" value="<?php echo e($p['slug']); ?>">
                        <button class="btn btn--sm btn--danger" name="action" value="delete">Delete</button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
