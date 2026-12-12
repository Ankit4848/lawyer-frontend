<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$registry = content_registry();
$overrides = content_overrides();

$admin_title = 'Page Content';
$admin_nav = 'content';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Page Content</h1>
    <p>Change the headings, text, photos and numbers on each page of the website.</p>
  </div>
</div>

<section class="card card--flush">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Page</th>
          <th>Sections</th>
          <th>Fields</th>
          <th class="col-actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($registry as $page_key => $page): ?>
          <?php
          $total = 0;
          $edited = 0;
          foreach ($page['sections'] as $section) {
              foreach ($section['fields'] as $key => $field) {
                  $total++;
                  if (array_key_exists($key, $overrides)) {
                      $edited++;
                  }
              }
          }
          $view = in_array($page_key, ['footer', 'popup'], true) ? 'index.php' : (strpos($page['file'], 'include/') === 0 ? 'about.php#ctaTitle' : $page['file']);
          ?>
          <tr>
            <td data-label="Page">
              <strong><?php echo e($page['title']); ?></strong>
              <small class="muted" style="display:block"><?php echo e(implode(' · ', array_column($page['sections'], 'name'))); ?></small>
            </td>
            <td data-label="Sections"><?php echo count($page['sections']); ?></td>
            <td data-label="Fields">
              <?php echo $total; ?>
              <?php if ($edited): ?><span class="badge badge--on"><?php echo $edited; ?> edited</span><?php endif; ?>
            </td>
            <td class="col-actions" data-label="Actions">
              <div class="actions">
                <a class="btn btn--sm btn--primary" href="content-edit.php?page=<?php echo e($page_key); ?>">Edit content</a>
                <a class="btn btn--sm btn--ghost" href="../<?php echo e($view); ?>" target="_blank" rel="noopener">View</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<p class="card__hint">Practice areas, the menu, phone numbers and contact details have their own sections in the sidebar.</p>
<?php include __DIR__ . '/includes/footer.php'; ?>
