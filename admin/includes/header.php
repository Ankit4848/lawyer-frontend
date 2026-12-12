<?php
require_once __DIR__ . '/nav.php';
// Expects: $admin_title (string), optional $admin_nav (active nav key), optional $auth_layout (bool)
$auth_layout = !empty($auth_layout);
$admin_nav = isset($admin_nav) ? $admin_nav : '';
$css_ver = filemtime(__DIR__ . '/../assets/admin.css');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo e($admin_title); ?> · Admin · Tamakuwala</title>
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/logo/favicon-32.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css?v=<?php echo $css_ver; ?>">
  <?php echo isset($admin_head) ? $admin_head : ''; ?>
</head>

<body class="<?php echo $auth_layout ? 'auth-body' : 'admin-body'; ?>">
<?php if (!$auth_layout): ?>
  <aside class="sidebar" id="sidebar">
    <a class="sidebar__brand" href="website.php">
      <span class="sidebar__mark"><?php echo practice_icon_svg('scales'); ?></span>
      <span>
        <strong>Tamakuwala</strong>
        <small>Admin Panel</small>
      </span>
    </a>
    <nav class="sidebar__nav" aria-label="Admin">
      <?php foreach (admin_nav_groups() as $group => $items): ?>
        <?php if ($group !== ""): ?><span class="sidebar__group"><?php echo e($group); ?></span><?php endif; ?>
        <?php foreach ($items as $it): ?>
          <a class="<?php echo $admin_nav === $it["key"] ? "is-active" : ""; ?>" href="<?php echo e($it["href"]); ?>"<?php
            echo !empty($it["blank"]) ? " target=\"_blank\" rel=\"noopener\"" : ""; ?>>
            <?php echo $it["icon"] === "whatsapp" ? whatsapp_icon_svg() : practice_icon_svg($it["icon"]); ?>
            <span class="sidebar__label"><?php echo e($it["label"]); ?></span>
            <?php if (!empty($it["badge"])): ?>
              <span class="count-badge count-badge--<?php echo e($it["badge"][1]); ?>"><?php echo (int) $it["badge"][0]; ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <form class="sidebar__logout" method="post" action="logout.php">
      <?php echo csrf_field(); ?>
      <span>Signed in as <strong><?php echo e($_SESSION['admin_username']); ?></strong></span>
      <button type="submit" class="btn btn--ghost btn--sm">Log out</button>
    </form>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="topbar__toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Open menu">
        <span></span><span></span><span></span>
      </button>
      <strong class="topbar__title">Tamakuwala Admin</strong>
      <a class="online-pill" href="visitors-live.php" data-online-pill title="Visitors on the website in the last 5 minutes">
        <span class="online-pill__dot" aria-hidden="true"></span><strong data-online-count><?php echo (int) admin_online_now(); ?></strong> on the site now
      </a>
    </header>

    <main class="content">
      <?php foreach (take_flashes() as $flash): ?>
        <div class="alert alert--<?php echo e($flash[0]); ?>" role="status"><?php echo e($flash[1]); ?></div>
      <?php endforeach; ?>
<?php else: ?>
  <main class="auth">
<?php endif; ?>
