<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// ==================== actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);

    $stmt = db()->prepare('SELECT * FROM practice_categories WHERE id = ?');
    $stmt->execute([$id]);
    $category = $stmt->fetch();

    if (!$category) {
        flash('error', 'That category no longer exists.');
        redirect('categories.php');
    }

    if ($action === 'delete') {
        // Deleting a category would also delete its practice areas (foreign key cascade),
        // so only empty categories can be deleted.
        $stmt = db()->prepare('SELECT COUNT(*) FROM practice_areas WHERE category_id = ?');
        $stmt->execute([$id]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) {
            flash('error', '“' . $category['name'] . '” still has ' . $count . ' practice area' . ($count === 1 ? '' : 's')
                . '. Move them to another category or delete them first.');
        } else {
            db()->prepare('DELETE FROM practice_categories WHERE id = ?')->execute([$id]);
            flash('success', '“' . $category['name'] . '” was deleted.');
        }
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE practice_categories SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', '“' . $category['name'] . '” is now ' . ($category['is_active']
            ? 'hidden. Its practice areas no longer show on the website.'
            : 'shown on the website.'));
    } elseif ($action === 'up' || $action === 'down') {
        $ids = array_map('intval', db()->query('SELECT id FROM practice_categories ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN));
        $pos = array_search($id, $ids, true);
        $swap = $action === 'up' ? $pos - 1 : $pos + 1;

        if ($pos !== false && isset($ids[$swap])) {
            list($ids[$pos], $ids[$swap]) = [$ids[$swap], $ids[$pos]];
            $update = db()->prepare('UPDATE practice_categories SET sort_order = ? WHERE id = ?');
            db()->beginTransaction();
            foreach ($ids as $i => $category_id) {
                $update->execute([$i + 1, $category_id]);
            }
            db()->commit();
        }
    }
    redirect('categories.php');
}

// ==================== list
$categories = db()->query(
    'SELECT c.*,
        (SELECT COUNT(*) FROM practice_areas a WHERE a.category_id = c.id) AS areas,
        (SELECT COUNT(*) FROM practice_areas a WHERE a.category_id = c.id AND a.is_active = 1) AS visible_areas
     FROM practice_categories c
     ORDER BY c.sort_order ASC, c.id ASC'
)->fetchAll();
$active = count(array_filter($categories, function ($c) { return (int) $c['is_active'] === 1; }));

$admin_title = 'Categories';
$admin_nav = 'categories';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Categories</h1>
    <p><?php echo count($categories); ?> total · <?php echo $active; ?> shown · Each category is a main heading and a filter button on the Practice Areas page.</p>
  </div>
  <a class="btn btn--primary" href="category-form.php">+ Add Category</a>
</div>

<section class="card card--flush">
  <?php if (!$categories): ?>
    <p class="empty">No categories yet. <a href="category-form.php">Add the first one</a>.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th class="col-order">Order</th>
            <th>Category</th>
            <th>Practice areas</th>
            <th class="col-status">Status</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $last = count($categories) - 1; ?>
          <?php foreach ($categories as $i => $category): ?>
            <tr class="<?php echo $category['is_active'] ? '' : 'is-hidden'; ?>">
              <td class="col-order" data-label="Order">
                <div class="order">
                  <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $category['id']; ?>">
                    <button class="icon-btn" name="action" value="up" title="Move up" aria-label="Move <?php echo e($category['name']); ?> up" <?php echo $i === 0 ? 'disabled' : ''; ?>>&#9650;</button>
                    <button class="icon-btn" name="action" value="down" title="Move down" aria-label="Move <?php echo e($category['name']); ?> down" <?php echo $i === $last ? 'disabled' : ''; ?>>&#9660;</button>
                  </form>
                  <span class="order__num"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span>
                </div>
              </td>
              <td data-label="Category">
                <div class="heading-cell">
                  <div>
                    <strong><?php echo e($category['name']); ?></strong>
                    <small>Slug: <?php echo e($category['slug']); ?>
                      <?php if ((int) $category['separate_section'] === 1): ?> · <span class="badge badge--on">Separate section: <?php echo e($category['section_title'] !== '' ? $category['section_title'] : $category['name']); ?></span><?php endif; ?></small>
                  </div>
                </div>
              </td>
              <td data-label="Practice areas">
                <?php if ((int) $category['areas'] === 0): ?>
                  <span class="muted">None</span>
                <?php else: ?>
                  <a href="practice-areas.php#category-<?php echo (int) $category['id']; ?>">
                    <?php echo (int) $category['areas']; ?> area<?php echo (int) $category['areas'] === 1 ? '' : 's'; ?>
                  </a>
                  <?php if ((int) $category['visible_areas'] !== (int) $category['areas']): ?>
                    <small class="muted">(<?php echo (int) $category['visible_areas']; ?> visible)</small>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
              <td class="col-status" data-label="Status">
                <span class="badge <?php echo $category['is_active'] ? 'badge--on' : 'badge--off'; ?>">
                  <?php echo $category['is_active'] ? 'Visible' : 'Hidden'; ?>
                </span>
              </td>
              <td class="col-actions" data-label="Actions">
                <div class="actions">
                  <a class="btn btn--sm" href="category-form.php?id=<?php echo (int) $category['id']; ?>">Edit</a>
                  <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $category['id']; ?>">
                    <button class="btn btn--sm btn--ghost" name="action" value="toggle"><?php echo $category['is_active'] ? 'Hide' : 'Show'; ?></button>
                  </form>
                  <?php if ((int) $category['areas'] === 0): ?>
                    <form method="post" data-confirm="Delete the category “<?php echo e($category['name']); ?>”? This cannot be undone.">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $category['id']; ?>">
                      <button class="btn btn--sm btn--danger" name="action" value="delete">Delete</button>
                    </form>
                  <?php else: ?>
                    <button class="btn btn--sm btn--danger" type="button" disabled
                      title="Move or delete its practice areas first">Delete</button>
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
