<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = isset($_POST['current']) ? $_POST['current'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    $stmt = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $errors[] = 'Your current password is incorrect.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two new passwords do not match.';
    }

    if (!$errors) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        flash('success', 'Password updated.');
        redirect('account.php');
    }
}

$admin_title = 'My Account';
$admin_nav = 'account';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>My Account</h1>
    <p>Signed in as <strong><?php echo e($_SESSION['admin_username']); ?></strong>.</p>
  </div>
</div>

<section class="card card--narrow">
  <h2 class="card__title">Change Password</h2>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert--error" role="alert"><?php echo e($error); ?></div>
  <?php endforeach; ?>

  <form method="post" class="form">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="field__label">Current password</span>
      <input class="input" type="password" name="current" autocomplete="current-password" required>
    </label>
    <label class="field">
      <span class="field__label">New password <small>(min. 8 characters)</small></span>
      <input class="input" type="password" name="password" autocomplete="new-password" minlength="8" required>
    </label>
    <label class="field">
      <span class="field__label">Confirm new password</span>
      <input class="input" type="password" name="confirm" autocomplete="new-password" minlength="8" required>
    </label>
    <button type="submit" class="btn btn--primary">Update password</button>
  </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
