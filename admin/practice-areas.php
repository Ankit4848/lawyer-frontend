<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// ==================== actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);

    $stmt = db()->prepare('SELECT * FROM practice_areas WHERE id = ?');
    $stmt->execute([$id]);
    $area = $stmt->fetch();

    if (!$area) {
        flash('error', 'That practice area no longer exists.');
        redirect('practice-areas.php');
    }

    if ($action === 'delete') {
        db()->prepare('DELETE FROM practice_areas WHERE id = ?')->execute([$id]);
        flash('success', '“' . $area['title'] . '” was deleted.');
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE practice_areas SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', '“' . $area['title'] . '” is now ' . ($area['is_active'] ? 'hidden from' : 'shown on') . ' the website.');
    } elseif ($action === 'up' || $action === 'down') {
        // Renumber the area's category 1..n with this area swapped one place up or down
        $stmt = db()->prepare('SELECT id FROM practice_areas WHERE category_id = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([$area['category_id']]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $pos = array_search($id, $ids, true);
        $swap = $action === 'up' ? $pos - 1 : $pos + 1;

        if ($pos !== false && isset($ids[$swap])) {
            list($ids[$pos], $ids[$swap]) = [$ids[$swap], $ids[$pos]];
            $update = db()->prepare('UPDATE practice_areas SET sort_order = ? WHERE id = ?');
            db()->beginTransaction();
            foreach ($ids as $i => $area_id) {
                $update->execute([$i + 1, $area_id]);
            }
            db()->commit();
        }
    }
    redirect('practice-areas.php');
}

// ==================== list, grouped by category
$categories = get_practice_categories(false);
$groups = [];
foreach ($categories as $category) {
    $groups[$category['id']] = $category + ['rows' => []];
}
$areas = get_practice_areas(false);
foreach ($areas as $area) {
    $groups[$area['category_id']]['rows'][] = $area;
}
$total = count($areas);
$active = count(array_filter($areas, function ($a) { return (int) $a['is_active'] === 1; }));

$admin_title = 'Practice Areas';
$admin_nav = 'practice';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Practice Areas</h1>
    <p><?php echo $total; ?> total · <?php echo $active; ?> shown on the website · <?php echo $total - $active; ?> hidden</p>
  </div>
  <a class="btn btn--primary" href="practice-area-form.php">+ Add Practice Area</a>
</div>

<?php $number = 0; ?>
<?php foreach ($groups as $group): ?>
  <section class="card card--flush" id="category-<?php echo (int) $group['id']; ?>">
    <div class="card__head">
      <div>
        <h2 class="card__title"><?php echo e($group['name']); ?> <span class="count"><?php echo count($group['rows']); ?></span></h2>
        <p class="card__hint">Category · shown as the “<?php echo e($group['name']); ?>” filter on the Practice Areas page<?php echo $group['is_active'] ? '' : ' (category hidden — its areas are not shown on the website)'; ?></p>
      </div>
      <div class="actions">
        <a class="btn btn--sm btn--ghost" href="category-form.php?id=<?php echo (int) $group['id']; ?>">Edit category</a>
        <a class="btn btn--sm" href="practice-area-form.php?category=<?php echo (int) $group['id']; ?>">+ Add area here</a>
      </div>
    </div>

    <?php if (!$group['rows']): ?>
      <p class="empty">No practice areas in this category. <a href="practice-area-form.php?category=<?php echo (int) $group['id']; ?>">Add one</a>.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th class="col-order">Order</th>
              <th>Heading</th>
              <th>Sub-headings</th>
              <th class="col-status">Status</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php $last = count($group['rows']) - 1; ?>
            <?php foreach ($group['rows'] as $i => $area): ?>
              <?php if ($area['is_active'] && $group['is_active']) { $number++; } ?>
              <tr class="<?php echo $area['is_active'] ? '' : 'is-hidden'; ?>">
                <td class="col-order" data-label="Order">
                  <div class="order">
                    <form method="post">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $area['id']; ?>">
                      <button class="icon-btn" name="action" value="up" title="Move up" aria-label="Move <?php echo e($area['title']); ?> up" <?php echo $i === 0 ? 'disabled' : ''; ?>>&#9650;</button>
                      <button class="icon-btn" name="action" value="down" title="Move down" aria-label="Move <?php echo e($area['title']); ?> down" <?php echo $i === $last ? 'disabled' : ''; ?>>&#9660;</button>
                    </form>
                    <span class="order__num" title="Position on the website"><?php echo $area['is_active'] && $group['is_active'] ? str_pad($number, 2, '0', STR_PAD_LEFT) : '–'; ?></span>
                  </div>
                </td>
                <td data-label="Heading">
                  <div class="heading-cell">
                    <span class="area-icon"><?php echo practice_icon_svg($area['icon']); ?></span>
                    <div>
                      <strong><?php echo e($area['title']); ?></strong>
                      <?php if (trim((string) $area['description']) !== ''): ?>
                        <small><?php echo e(mb_strimwidth($area['description'], 0, 90, '…')); ?></small>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td data-label="Sub-headings">
                  <?php if ($area['items']): ?>
                    <ul class="chips">
                      <?php foreach ($area['items'] as $item): ?>
                        <li><?php echo e($item); ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <span class="muted">None</span>
                  <?php endif; ?>
                </td>
                <td class="col-status" data-label="Status">
                  <span class="badge <?php echo $area['is_active'] ? 'badge--on' : 'badge--off'; ?>">
                    <?php echo $area['is_active'] ? 'Visible' : 'Hidden'; ?>
                  </span>
                </td>
                <td class="col-actions" data-label="Actions">
                  <div class="actions">
                    <a class="btn btn--sm" href="practice-area-form.php?id=<?php echo (int) $area['id']; ?>">Edit</a>
                    <a class="btn btn--sm btn--ghost" href="../<?php echo e($area['url']); ?>" target="_blank" rel="noopener">View page</a>
                    <form method="post">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $area['id']; ?>">
                      <button class="btn btn--sm btn--ghost" name="action" value="toggle"><?php echo $area['is_active'] ? 'Hide' : 'Show'; ?></button>
                    </form>
                    <form method="post" data-confirm="Delete “<?php echo e($area['title']); ?>” and its sub-headings? This cannot be undone.">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $area['id']; ?>">
                      <button class="btn btn--sm btn--danger" name="action" value="delete">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
