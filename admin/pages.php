<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// ==================== actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);

    $stmt = db()->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([$id]);
    $page = $stmt->fetch();
    if (!$page) {
        flash('error', 'That page no longer exists.');
        redirect('pages.php');
    }

    $stmt = db()->prepare("SELECT COUNT(*) FROM nav_items WHERE link_type = 'custom' AND link_value = ?");
    $stmt->execute([$page['slug']]);
    $in_menu = (int) $stmt->fetchColumn();

    if ($action === 'delete') {
        if ($in_menu) {
            flash('error', '“' . $page['title'] . '” is linked from the menu. Remove it from Navigation first.');
        } else {
            db()->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
            flash('success', '“' . $page['title'] . '” was deleted.');
        }
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE pages SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', '“' . $page['title'] . '” is now ' . ($page['is_active'] ? 'hidden from' : 'visible on') . ' the website.');
    }
    redirect('pages.php');
}

$pages = db()->query(
    "SELECT p.*, (SELECT COUNT(*) FROM nav_items n WHERE n.link_type = 'custom' AND n.link_value = p.slug) AS in_menu
     FROM pages p ORDER BY p.title"
)->fetchAll();

$admin_title = 'Pages';
$admin_nav = 'pages';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Pages</h1>
    <p>Create new pages for the website, then add them to the menu from Navigation.</p>
  </div>
  <a class="btn btn--primary" href="page-form.php">+ Add Page</a>
</div>

<section class="card card--flush">
  <?php if (!$pages): ?>
    <p class="empty">No custom pages yet. <a href="page-form.php">Create the first page</a>.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Page</th>
            <th>In menu</th>
            <th class="col-status">Status</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pages as $page): ?>
            <tr class="<?php echo $page['is_active'] ? '' : 'is-hidden'; ?>">
              <td data-label="Page">
                <strong><?php echo e($page['title']); ?></strong>
                <small class="muted" style="display:block"><?php echo e(page_url($page['slug'])); ?> · updated <?php echo e(date('d M Y', strtotime($page['updated_at']))); ?></small>
              </td>
              <td data-label="In menu">
                <?php if ($page['in_menu']): ?>
                  <span class="badge badge--on">In menu</span>
                <?php else: ?>
                  <a href="nav-form.php?custom=<?php echo e(rawurlencode($page['slug'])); ?>">+ Add to menu</a>
                <?php endif; ?>
              </td>
              <td class="col-status" data-label="Status">
                <span class="badge <?php echo $page['is_active'] ? 'badge--on' : 'badge--off'; ?>"><?php echo $page['is_active'] ? 'Visible' : 'Hidden'; ?></span>
              </td>
              <td class="col-actions" data-label="Actions">
                <div class="actions">
                  <a class="btn btn--sm" href="page-form.php?id=<?php echo (int) $page['id']; ?>">Edit</a>
                  <a class="btn btn--sm btn--ghost" href="../<?php echo e(page_url($page['slug'])); ?>" target="_blank" rel="noopener">View</a>
                  <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $page['id']; ?>">
                    <button class="btn btn--sm btn--ghost" name="action" value="toggle"><?php echo $page['is_active'] ? 'Hide' : 'Show'; ?></button>
                  </form>
                  <form method="post" data-confirm="Delete the page “<?php echo e($page['title']); ?>”? This cannot be undone.">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $page['id']; ?>">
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
<?php include __DIR__ . '/includes/footer.php'; ?>
