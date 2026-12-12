<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (admin_count() === 0) {
    redirect('setup.php');
}
if (is_logged_in()) {
    redirect('website.php');
}

$error = '';
$username = '';
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // 5 failed attempts from one IP within 15 minutes locks that IP out
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
    $stmt->execute([$ip]);

    if ((int) $stmt->fetchColumn() >= 5) {
        $error = 'Too many failed attempts. Try again in 15 minutes.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            staff_mark($admin['id']);
            $_SESSION['staff_marked'] = time();
            redirect('website.php');
        }

        db()->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, NOW())')->execute([$ip]);
        $error = 'Incorrect username or password.';
    }
}

$admin_title = 'Log in';
$auth_layout = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth__card">
  <div class="auth__brand">
    <span class="sidebar__mark"><?php echo practice_icon_svg('scales'); ?></span>
    <h1>Admin Login</h1>
    <p>Adv. Jay A. Tamakuwala</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert--error" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="form">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="field__label">Username</span>
      <input class="input" type="text" name="username" value="<?php echo e($username); ?>" autocomplete="username" required autofocus>
    </label>
    <label class="field">
      <span class="field__label">Password</span>
      <input class="input" type="password" name="password" autocomplete="current-password" required>
    </label>
    <button type="submit" class="btn btn--primary btn--block">Log in</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
