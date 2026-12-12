<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$areas = footer_link_areas();

// ==================== actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'source') {
        $source = isset($_POST['source']) && $_POST['source'] === 'custom' ? 'custom' : 'menu';
        set_setting('footer_col2_source', $source);
        flash('success', $source === 'menu'
            ? 'The first footer column now shows the main menu.'
            : 'The first footer column now shows its own links.');
        redirect('footer-links.php');
    }

    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    $stmt = db()->prepare('SELECT * FROM footer_links WHERE id = ?');
    $stmt->execute([$id]);
    $link = $stmt->fetch();
    if (!$link) {
        flash('error', 'That link no longer exists.');
        redirect('footer-links.php');
    }
    if ($action === 'delete') {
        db()->prepare('DELETE FROM footer_links WHERE id = ?')->execute([$id]);
        flash('success', '“' . $link['label'] . '” was removed from the footer.');
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE footer_links SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', '“' . $link['label'] . '” is now ' . ($link['is_active'] ? 'hidden.' : 'shown.'));
    } elseif ($action === 'up' || $action === 'down') {
        $stmt = db()->prepare('SELECT id FROM footer_links WHERE area = ? ORDER BY sort_order, id');
        $stmt->execute([$link['area']]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $pos = array_search($id, $ids, true);
        $swap = $action === 'up' ? $pos - 1 : $pos + 1;
        if ($pos !== false && isset($ids[$swap])) {
            list($ids[$pos], $ids[$swap]) = [$ids[$swap], $ids[$pos]];
            $update = db()->prepare('UPDATE footer_links SET sort_order = ? WHERE id = ?');
            foreach ($ids as $i => $lid) {
                $update->execute([$i + 1, $lid]);
            }
        }
    }
    redirect('footer-links.php#area-' . $link['area']);
}

$source = site('footer_col2_source') === 'custom' ? 'custom' : 'menu';
$titles = [
    'col2' => cms_raw('footer.001'),
    'col3' => cms_raw('footer.002'),
    'bottom' => 'Bottom bar',
];

$admin_title = 'Footer';
$admin_nav = 'footer';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Footer</h1>
    <p>The links at the bottom of every page. Footer headings and text are under
      <a href="content-edit.php?page=footer">Page Content → Footer</a>; phone, email, address and social links are in
      <a href="settings.php">Site Settings</a>.</p>
  </div>
</div>

<section class="card">
  <h2 class="card__title">First links column — “<?php echo e($titles['col2']); ?>”</h2>
  <form method="post" class="form">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="source">
    <label class="choice"><input type="radio" name="source" value="menu" <?php echo $source === 'menu' ? 'checked' : ''; ?>>
      <span>Show the main menu <small class="muted">(same links as the header — managed in Navigation)</small></span></label>
    <label class="choice"><input type="radio" name="source" value="custom" <?php echo $source === 'custom' ? 'checked' : ''; ?>>
      <span>Show its own links <small class="muted">(the list below)</small></span></label>
    <button type="submit" class="btn btn--sm">Save choice</button>
  </form>
</section>

<?php foreach ($areas as $area => $area_label): ?>
  <?php if ($area === 'col2' && $source === 'menu') continue; ?>
  <?php $links = footer_links($area, true); ?>
  <section class="card card--flush" id="area-<?php echo e($area); ?>">
    <div class="card__head">
      <div>
        <h2 class="card__title"><?php echo e($area === 'bottom' ? 'Bottom bar links' : '“' . $titles[$area] . '” column'); ?> <span class="count"><?php echo count($links); ?></span></h2>
        <p class="card__hint"><?php echo e($area_label); ?><?php echo $area !== 'bottom' ? ' — the column is hidden when it has no visible links.' : ''; ?></p>
      </div>
      <a class="btn btn--sm btn--primary" href="footer-link-form.php?area=<?php echo e($area); ?>">+ Add Link</a>
    </div>
    <?php if (!$links): ?>
      <p class="empty">No links yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th class="col-order">Order</th>
              <th>Link text</th>
              <th>Opens</th>
              <th class="col-status">Status</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($links as $i => $link): ?>
              <tr class="<?php echo $link['is_active'] ? '' : 'is-hidden'; ?>">
                <td class="col-order" data-label="Order">
                  <form method="post" class="order">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $link['id']; ?>">
                    <button class="icon-btn" name="action" value="up" aria-label="Move up" <?php echo $i === 0 ? 'disabled' : ''; ?>>&#9650;</button>
                    <button class="icon-btn" name="action" value="down" aria-label="Move down" <?php echo $i === count($links) - 1 ? 'disabled' : ''; ?>>&#9660;</button>
                  </form>
                </td>
                <td data-label="Link text"><strong><?php echo e($link['label']); ?></strong></td>
                <td data-label="Opens"><span class="muted"><?php echo e($link['url']); ?><?php echo $link['new_tab'] ? ' · new tab' : ''; ?></span></td>
                <td class="col-status" data-label="Status">
                  <span class="badge <?php echo $link['is_active'] ? 'badge--on' : 'badge--off'; ?>"><?php echo $link['is_active'] ? 'Visible' : 'Hidden'; ?></span>
                </td>
                <td class="col-actions" data-label="Actions">
                  <div class="actions">
                    <a class="btn btn--sm" href="footer-link-form.php?id=<?php echo (int) $link['id']; ?>">Edit</a>
                    <form method="post">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $link['id']; ?>">
                      <button class="btn btn--sm btn--ghost" name="action" value="toggle"><?php echo $link['is_active'] ? 'Hide' : 'Show'; ?></button>
                    </form>
                    <form method="post" data-confirm="Remove “<?php echo e($link['label']); ?>” from the footer?">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int) $link['id']; ?>">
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
