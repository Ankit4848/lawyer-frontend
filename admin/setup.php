<?php
// First-run only: creates the first admin account, then locks itself.
require_once __DIR__ . '/includes/bootstrap.php';

if (admin_count() > 0) {
    redirect('login.php');
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
        $errors[] = 'Username must be 3–60 characters: letters, numbers, dot, dash or underscore.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) db()->lastInsertId();
        $_SESSION['admin_username'] = $username;
        flash('success', 'Admin account created. You are now logged in.');
        redirect('practice-areas.php');
    }
}

$admin_title = 'Set up';
$auth_layout = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth__card">
  <div class="auth__brand">
    <span class="sidebar__mark"><?php echo practice_icon_svg('scales'); ?></span>
    <h1>Create Admin Account</h1>
    <p>First-time setup. This page closes once an account exists.</p>
  </div>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert--error" role="alert"><?php echo e($error); ?></div>
  <?php endforeach; ?>

  <form method="post" class="form">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="field__label">Username</span>
      <input class="input" type="text" name="username" value="<?php echo e($username); ?>" autocomplete="username" required autofocus>
    </label>
    <label class="field">
      <span class="field__label">Password <small>(min. 8 characters)</small></span>
      <input class="input" type="password" name="password" autocomplete="new-password" minlength="8" required>
    </label>
    <label class="field">
      <span class="field__label">Confirm password</span>
      <input class="input" type="password" name="confirm" autocomplete="new-password" minlength="8" required>
    </label>
    <button type="submit" class="btn btn--primary btn--block">Create account</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
