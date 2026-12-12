<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/consent.php';
require_login();

$keys = ['popup_enabled', 'popup_heading', 'popup_box_heading', 'popup_box_text', 'popup_body', 'popup_button'];
$form = [];
foreach ($keys as $k) {
    $form[$k] = get_setting($k);
}
// Hindi tab of the popup: shows the built-in translation until it is edited here
$hi_keys = array_keys(popup_hindi_defaults());
foreach ($hi_keys as $k) {
    $form[$k] = site($k);
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };
    $form = [
        'popup_enabled' => !empty($_POST['popup_enabled']) ? '1' : '0',
        'popup_heading' => $post('popup_heading'),
        'popup_box_heading' => $post('popup_box_heading'),
        'popup_box_text' => $post('popup_box_text'),
        'popup_body' => sanitize_rich_html($post('popup_body')),
        'popup_button' => $post('popup_button'),
        'popup_heading_hi' => $post('popup_heading_hi'),
        'popup_box_heading_hi' => $post('popup_box_heading_hi'),
        'popup_box_text_hi' => $post('popup_box_text_hi'),
        'popup_body_hi' => sanitize_rich_html($post('popup_body_hi')),
        'popup_button_hi' => $post('popup_button_hi'),
    ];
    if ($form['popup_heading'] === '') {
        $errors[] = 'Enter the popup heading.';
    }
    if ($form['popup_button'] === '') {
        $errors[] = 'Enter the button text (e.g. I Agree).';
    }
    if (trim(strip_tags($form['popup_body'])) === '' && $form['popup_box_text'] === '') {
        $errors[] = 'Add the popup text.';
    }
    foreach (['popup_heading' => [150, 'heading'], 'popup_box_heading' => [150, 'box heading'], 'popup_box_text' => [1500, 'box text'], 'popup_button' => [40, 'button text'],
        'popup_heading_hi' => [150, 'Hindi heading'], 'popup_box_heading_hi' => [150, 'Hindi box heading'], 'popup_box_text_hi' => [1500, 'Hindi box text'], 'popup_button_hi' => [40, 'Hindi button text']] as $k => [$max, $name]) {
        if (str_len($form[$k]) > $max) {
            $errors[] = "The $name must be $max characters or fewer.";
        }
    }
    if (!$errors) {
        foreach ($form as $k => $v) {
            set_setting($k, $v);
        }
        flash('success', $form['popup_enabled'] === '1'
            ? 'Disclaimer popup saved. Visitors who agreed to the previous text will be asked again.'
            : 'Saved. The disclaimer popup is switched off.');
        redirect('popup.php');
    }
}

$admin_title = 'Disclaimer Popup';
$admin_nav = 'popup';
$admin_head = '<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Disclaimer Popup</h1>
    <p>The “Disclaimer &amp; Acknowledgment” box every visitor must accept before using the website.
      <a href="consent-logs.php">View consent logs</a> ·
      <a href="../index.php" target="_blank" rel="noopener">View home page ↗</a></p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert">
    <strong>Please fix the following:</strong>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?php echo e($error); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" class="form form-grid" novalidate>
  <?php echo csrf_field(); ?>

  <div class="form-grid__main">
    <section class="card">
      <label class="field">
        <span class="field__label">Popup heading <span class="req">*</span></span>
        <input class="input" type="text" name="popup_heading" maxlength="150" value="<?php echo e($form['popup_heading']); ?>" placeholder="Disclaimer & Acknowledgment">
      </label>
    </section>

    <section class="card">
      <h2 class="card__title">Gold box</h2>
      <p class="card__hint">The highlighted box at the top of the popup. Leave both empty to hide it.</p>
      <label class="field">
        <span class="field__label">Box heading</span>
        <input class="input" type="text" name="popup_box_heading" maxlength="150" value="<?php echo e($form['popup_box_heading']); ?>" placeholder="Informational purposes only">
      </label>
      <label class="field">
        <span class="field__label">Box text</span>
        <textarea class="input" name="popup_box_text" rows="3" maxlength="1500"><?php echo e($form['popup_box_text']); ?></textarea>
      </label>
    </section>

    <section class="card">
      <h2 class="card__title">Main text</h2>
      <p class="card__hint">Paragraphs, <strong>bold</strong> words, bullet points and links — use the toolbar. A closing
        paragraph after the bullet points gets a thin line above it.</p>
      <div class="editor" data-editor><?php echo sanitize_rich_html($form['popup_body']); ?></div>
      <input type="hidden" name="popup_body" value="<?php echo e($form['popup_body']); ?>" data-editor-input>
    </section>

    <section class="card">
      <h2 class="card__title">Hindi tab (हिन्दी)</h2>
      <p class="card__hint">The popup has <strong>English</strong> and <strong>हिन्दी</strong> tabs; English is always
        selected when it opens. These fields are the Hindi tab — when you change the English text above, update the
        Hindi translation here too. A field left empty goes back to the built-in translation.</p>
      <label class="field">
        <span class="field__label">Popup heading (Hindi)</span>
        <input class="input" type="text" name="popup_heading_hi" maxlength="150" lang="hi" value="<?php echo e($form['popup_heading_hi']); ?>">
      </label>
      <label class="field">
        <span class="field__label">Box heading (Hindi)</span>
        <input class="input" type="text" name="popup_box_heading_hi" maxlength="150" lang="hi" value="<?php echo e($form['popup_box_heading_hi']); ?>">
      </label>
      <label class="field">
        <span class="field__label">Box text (Hindi)</span>
        <textarea class="input" name="popup_box_text_hi" rows="3" maxlength="1500" lang="hi"><?php echo e($form['popup_box_text_hi']); ?></textarea>
      </label>
      <div class="field">
        <span class="field__label">Main text (Hindi)</span>
        <div class="editor" data-editor lang="hi"><?php echo sanitize_rich_html($form['popup_body_hi']); ?></div>
        <input type="hidden" name="popup_body_hi" value="<?php echo e($form['popup_body_hi']); ?>" data-editor-input>
      </div>
      <label class="field">
        <span class="field__label">Button text (Hindi)</span>
        <input class="input" type="text" name="popup_button_hi" maxlength="40" lang="hi" value="<?php echo e($form['popup_button_hi']); ?>">
      </label>
    </section>
  </div>

  <aside class="form-grid__side">
    <section class="card">
      <h2 class="card__title">Settings</h2>
      <label class="choice choice--switch">
        <input type="checkbox" name="popup_enabled" value="1" <?php echo $form['popup_enabled'] === '1' ? 'checked' : ''; ?>>
        <span>Ask every visitor to agree before using the website</span>
      </label>
      <p class="card__hint">Shown on every page (except the full Legal Disclaimer page) until the visitor clicks
        the button. Consent is saved on the server for <strong><?php echo CONSENT_HOURS; ?> hours</strong> per visitor and IP address, then
        asked again, even on a page that was left open. Changing the popup text asks everyone again.</p>
      <label class="field">
        <span class="field__label">Button text <span class="req">*</span></span>
        <input class="input" type="text" name="popup_button" maxlength="40" value="<?php echo e($form['popup_button']); ?>" placeholder="I Agree">
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn--primary btn--block">Save popup</button>
      </div>
    </section>
  </aside>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
