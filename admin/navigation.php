<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// ==================== actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);

    $stmt = db()->prepare('SELECT * FROM nav_items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();

    if (!$item) {
        flash('error', 'That menu item no longer exists.');
        redirect('navigation.php');
    }

    if ($action === 'delete') {
        $stmt = db()->prepare('SELECT COUNT(*) FROM nav_items WHERE parent_id = ?');
        $stmt->execute([$id]);
        $children = (int) $stmt->fetchColumn();
        if ($children > 0) {
            flash('error', '“' . $item['label'] . '” has ' . $children . ' item' . ($children === 1 ? '' : 's')
                . ' in its dropdown. Move or delete them first.');
        } else {
            db()->prepare('DELETE FROM nav_items WHERE id = ?')->execute([$id]);
            flash('success', '“' . $item['label'] . '” was removed from the menu.');
        }
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE nav_items SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', '“' . $item['label'] . '” is now ' . ($item['is_active'] ? 'hidden from' : 'shown in') . ' the menu.');
    } elseif ($action === 'up' || $action === 'down') {
        // reorder among items with the same parent
        $stmt = $item['parent_id'] === null
            ? db()->prepare('SELECT id FROM nav_items WHERE parent_id IS NULL ORDER BY sort_order, id')
            : db()->prepare('SELECT id FROM nav_items WHERE parent_id = ? ORDER BY sort_order, id');
        $stmt->execute($item['parent_id'] === null ? [] : [$item['parent_id']]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $pos = array_search($id, $ids, true);
        $swap = $action === 'up' ? $pos - 1 : $pos + 1;
        if ($pos !== false && isset($ids[$swap])) {
            list($ids[$pos], $ids[$swap]) = [$ids[$swap], $ids[$pos]];
            $update = db()->prepare('UPDATE nav_items SET sort_order = ? WHERE id = ?');
            db()->beginTransaction();
            foreach ($ids as $i => $nav_id) {
                $update->execute([$i + 1, $nav_id]);
            }
            db()->commit();
        }
    }
    redirect('navigation.php');
}

// ==================== list
$tree = nav_tree(false);
$top_count = count($tree);
$pages = builtin_pages();
$custom = [];
foreach (db()->query('SELECT slug, title, is_active FROM pages') as $p) {
    $custom[$p['slug']] = $p;
}

function nav_link_label($item, $pages, $custom)
{
    switch ($item['link_type']) {
        case 'page':
            return 'Page: ' . (isset($pages[$item['link_value']]) ? $pages[$item['link_value']] : $item['link_value']);
        case 'custom':
            if (!isset($custom[$item['link_value']])) {
                return 'Custom page (missing!)';
            }
            return 'Custom page: ' . $custom[$item['link_value']]['title'] . ($custom[$item['link_value']]['is_active'] ? '' : ' (hidden)');
        case 'url':
            return 'Link: ' . $item['link_value'];
        default:
            return 'Dropdown heading';
    }
}

function nav_row($item, $i, $last, $pages, $custom, $is_child = false)
{
    ?>
    <tr class="<?php echo $item['is_active'] ? '' : 'is-hidden'; ?><?php echo $is_child ? ' nav-child' : ''; ?>">
      <td class="col-order" data-label="Order">
        <div class="order">
          <form method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
            <button class="icon-btn" name="action" value="up" title="Move up" aria-label="Move <?php echo e($item['label']); ?> up" <?php echo $i === 0 ? 'disabled' : ''; ?>>&#9650;</button>
            <button class="icon-btn" name="action" value="down" title="Move down" aria-label="Move <?php echo e($item['label']); ?> down" <?php echo $i === $last ? 'disabled' : ''; ?>>&#9660;</button>
          </form>
          <span class="order__num"><?php echo $is_child ? '↳' : str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span>
        </div>
      </td>
      <td data-label="Menu item">
        <strong><?php echo e($item['label']); ?></strong>
        <?php if (!$is_child && $item['children']): ?>
          <small class="muted"> · dropdown with <?php echo count($item['children']); ?> item<?php echo count($item['children']) === 1 ? '' : 's'; ?></small>
        <?php endif; ?>
      </td>
      <td data-label="Opens">
        <span class="muted"><?php echo e(nav_link_label($item, $pages, $custom)); ?></span>
        <?php if ($item['new_tab']): ?><small class="muted"> · new tab</small><?php endif; ?>
      </td>
      <td class="col-status" data-label="Status">
        <span class="badge <?php echo $item['is_active'] ? 'badge--on' : 'badge--off'; ?>"><?php echo $item['is_active'] ? 'Visible' : 'Hidden'; ?></span>
      </td>
      <td class="col-actions" data-label="Actions">
        <div class="actions">
          <a class="btn btn--sm" href="nav-form.php?id=<?php echo (int) $item['id']; ?>">Edit</a>
          <form method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
            <button class="btn btn--sm btn--ghost" name="action" value="toggle"><?php echo $item['is_active'] ? 'Hide' : 'Show'; ?></button>
          </form>
          <form method="post" data-confirm="Remove “<?php echo e($item['label']); ?>” from the menu?">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
            <button class="btn btn--sm btn--danger" name="action" value="delete">Delete</button>
          </form>
        </div>
      </td>
    </tr>
    <?php
}

$admin_title = 'Navigation';
$admin_nav = 'navigation';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Navigation</h1>
    <p><?php echo $top_count; ?> of <?php echo NAV_MAX_TOP_ITEMS; ?> top-level menu items used. The same menu is used in the header, the mobile menu and the footer.</p>
  </div>
  <?php if ($top_count < NAV_MAX_TOP_ITEMS || $tree): ?>
    <a class="btn btn--primary" href="nav-form.php">+ Add Menu Item</a>
  <?php endif; ?>
</div>

<?php if ($top_count >= NAV_MAX_TOP_ITEMS): ?>
  <div class="alert alert--error" role="status">The menu has the maximum of <?php echo NAV_MAX_TOP_ITEMS; ?> top-level items.
    You can still add items inside a dropdown, or remove a top-level item first.</div>
<?php endif; ?>

<section class="card card--flush">
  <?php if (!$tree): ?>
    <p class="empty">The menu is empty. <a href="nav-form.php">Add the first item</a>.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th class="col-order">Order</th>
            <th>Menu item</th>
            <th>Opens</th>
            <th class="col-status">Status</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tree as $i => $item): ?>
            <?php nav_row($item, $i, count($tree) - 1, $pages, $custom); ?>
            <?php foreach ($item['children'] as $j => $child): ?>
              <?php nav_row($child, $j, count($item['children']) - 1, $pages, $custom, true); ?>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
