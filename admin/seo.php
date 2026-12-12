<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo.php';
require_login();

$pages = seo_pages();
unset($pages['article-detail.php']);   // a copy of the divorce article; uses that page's settings
$errors = [];

$site = [
    'site_url' => get_setting('site_url'),
    'gbp_url' => get_setting('gbp_url'),
    'google_site_verification' => get_setting('google_site_verification'),
];
$form = [];
foreach ($pages as $key => $p) {
    $form[$key] = array_merge(['title' => '', 'description' => '', 'keywords' => '', 'noindex' => $p['noindex'] ?? '0'], seo_overrides($key));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $post = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; };

    $site['site_url'] = $post('site_url');
    $site['gbp_url'] = $post('gbp_url');
    $site['google_site_verification'] = $post('google_site_verification');
    // accept the whole <meta name="google-site-verification" content="…"> tag
    if (preg_match('~content="([^"]+)"~', $site['google_site_verification'], $m)) {
        $site['google_site_verification'] = $m[1];
    }
    if ($site['site_url'] !== '' && !preg_match('~^https?://[a-z0-9.-]+(:\d+)?(/[^\s]*)?$~i', $site['site_url'])) {
        $errors[] = 'Website address must be a full address, e.g. https://www.example.com/';
    }
    if ($site['gbp_url'] !== '' && !preg_match('~^https://~i', $site['gbp_url'])) {
        $errors[] = 'Google Business Profile link must start with https://';
    }
    if ($site['google_site_verification'] !== '' && !preg_match('~^[A-Za-z0-9_-]{10,100}$~', $site['google_site_verification'])) {
        $errors[] = 'The Google verification code should be the code only (letters, numbers, - and _).';
    }

    $in = isset($_POST['seo']) && is_array($_POST['seo']) ? $_POST['seo'] : [];
    foreach ($pages as $key => $p) {
        $row = isset($in[$key]) && is_array($in[$key]) ? $in[$key] : [];
        $clean = function ($k) use ($row) { return isset($row[$k]) && is_string($row[$k]) ? trim(preg_replace('~\s+~', ' ', $row[$k])) : ''; };
        $form[$key] = [
            'title' => $clean('title'),
            'description' => $clean('description'),
            'keywords' => $clean('keywords'),
            'noindex' => !empty($row['noindex']) ? '1' : '0',
        ];
        if (str_len($form[$key]['title']) > 90) {
            $errors[] = $p['label'] . ': the title must be 90 characters or fewer.';
        }
        if (str_len($form[$key]['description']) > 300) {
            $errors[] = $p['label'] . ': the description must be 300 characters or fewer.';
        }
        if (str_len($form[$key]['keywords']) > 300) {
            $errors[] = $p['label'] . ': keywords must be 300 characters or fewer.';
        }
    }

    if (!$errors) {
        foreach ($site as $k => $v) {
            set_setting($k, $v);
        }
        foreach ($form as $key => $values) {
            $def_noindex = $pages[$key]['noindex'] ?? '0';
            $store = array_filter($values, function ($v, $k) use ($def_noindex) { return $k === 'noindex' ? $v !== $def_noindex : $v !== ''; }, ARRAY_FILTER_USE_BOTH);
            set_setting('seo:' . $key, $store ? json_encode($store, JSON_UNESCAPED_UNICODE) : '');
        }
        flash('success', 'SEO settings saved.');
        redirect('seo.php');
    }
}

// effective values (for previews and the duplicate check)
$brand = site('brand_name');
$effective = [];
foreach ($pages as $key => $p) {
    $t = $form[$key]['title'] !== '' ? $form[$key]['title'] : $p['title'];
    $d = $form[$key]['description'] !== '' ? $form[$key]['description'] : $p['description'];
    $effective[$key] = ['title' => str_replace('{brand}', $brand, $t), 'description' => str_replace('{brand}', $brand, $d)];
}
$dupes = [];
foreach (['title', 'description'] as $f) {
    $seen = [];
    foreach ($effective as $key => $v) {
        $seen[mb_strtolower($v[$f])][] = $pages[$key]['label'];
    }
    foreach ($seen as $labels) {
        if (count($labels) > 1) {
            $dupes[] = 'Same ' . $f . ' on: ' . implode(', ', $labels);
        }
    }
}

$admin_title = 'SEO';
$admin_nav = 'seo';
$admin_scripts = '<script>
document.querySelectorAll("[data-count]").forEach(function (el) {
  var out = document.getElementById(el.getAttribute("data-count"));
  var ideal = el.getAttribute("data-ideal").split("-").map(Number);
  function upd() {
    var n = (el.value || el.placeholder).length;
    out.textContent = n + " characters" + (el.value ? "" : " (default)");
    out.className = "seo-count " + (n < ideal[0] || n > ideal[1] ? "is-warn" : "is-ok");
    var card = el.closest(".seo-page");
    if (card) {
      var prev = card.querySelector(el.name.indexOf("[title]") > -1 ? ".seo-preview__title" : ".seo-preview__desc");
      if (prev && el.name.indexOf("[keywords]") === -1) prev.textContent = (el.value || el.placeholder);
    }
  }
  el.addEventListener("input", upd);
  upd();
});
</script>';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>SEO</h1>
    <p>How each page appears in Google and when shared on WhatsApp or social media. Leave a field empty to use the
      default shown in grey. Legal Awareness articles keep their own SEO inside each article.</p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert">
    <strong>Please fix the following:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>
<?php if ($dupes): ?>
  <div class="alert alert--error" role="status">
    <strong>Duplicate metadata</strong> — each page should have its own title and description.
    <ul><?php foreach ($dupes as $d): ?><li><?php echo e($d); ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="post" class="form" novalidate>
  <?php echo csrf_field(); ?>

  <section class="card">
    <h2 class="card__title">Website &amp; Google</h2>
    <label class="field">
      <span class="field__label">Website address <small>(used for canonical links, the sitemap and sharing previews)</small></span>
      <input class="input" type="url" name="site_url" value="<?php echo e($site['site_url']); ?>" placeholder="<?php echo e(SITE_URL_DEFAULT); ?>">
    </label>
    <label class="field">
      <span class="field__label">Google Business Profile link <small>(optional — added to the office’s structured data and the Contact page)</small></span>
      <input class="input" type="url" name="gbp_url" value="<?php echo e($site['gbp_url']); ?>" placeholder="https://maps.app.goo.gl/… or https://g.page/…">
    </label>
    <label class="field">
      <span class="field__label">Google Search Console verification <small>(the code from the “HTML tag” method)</small></span>
      <input class="input" type="text" name="google_site_verification" value="<?php echo e($site['google_site_verification']); ?>" placeholder="e.g. AbCdEf123…">
    </label>
    <p class="card__hint">Sitemap: <a href="../<?php echo generated_file_url('sitemap.xml'); ?>" target="_blank" rel="noopener"><?php echo e(site_base_url() . generated_file_url('sitemap.xml')); ?></a>
      · Robots file: <a href="../<?php echo generated_file_url('robots.txt'); ?>" target="_blank" rel="noopener">robots.txt</a> — submit the sitemap in Google Search Console.</p>
  </section>

  <?php foreach ($pages as $key => $p): $v = $form[$key]; $id = preg_replace('~[^a-z0-9]~', '-', $key); ?>
    <section class="card seo-page" id="seo-<?php echo e($id); ?>">
      <div class="card__row">
        <h2 class="card__title"><?php echo e($p['label']); ?> <small class="muted"><?php echo e($key); ?></small></h2>
        <a href="../<?php echo e($key); ?>" target="_blank" rel="noopener">View page ↗</a>
      </div>
      <div class="seo-preview" aria-hidden="true">
        <span class="seo-preview__url"><?php echo e(abs_url($key)); ?></span>
        <span class="seo-preview__title"><?php echo e($effective[$key]['title']); ?></span>
        <span class="seo-preview__desc"><?php echo e($effective[$key]['description']); ?></span>
      </div>
      <label class="field">
        <span class="field__label">SEO title <small>(ideal 50–60 characters; {brand} = brand name)</small> <span class="seo-count" id="c-t-<?php echo e($id); ?>"></span></span>
        <input class="input" type="text" name="seo[<?php echo e($key); ?>][title]" maxlength="90" value="<?php echo e($v['title']); ?>"
          placeholder="<?php echo e($p['title']); ?>" data-count="c-t-<?php echo e($id); ?>" data-ideal="40-62">
      </label>
      <label class="field">
        <span class="field__label">Meta description <small>(ideal 140–160 characters)</small> <span class="seo-count" id="c-d-<?php echo e($id); ?>"></span></span>
        <textarea class="input" name="seo[<?php echo e($key); ?>][description]" rows="2" maxlength="300"
          placeholder="<?php echo e($p['description']); ?>" data-count="c-d-<?php echo e($id); ?>" data-ideal="120-160"><?php echo e($v['description']); ?></textarea>
      </label>
      <label class="field">
        <span class="field__label">Keywords <small>(comma separated)</small></span>
        <input class="input" type="text" name="seo[<?php echo e($key); ?>][keywords]" maxlength="300" value="<?php echo e($v['keywords']); ?>"
          placeholder="<?php echo e($p['keywords']); ?>">
      </label>
      <label class="choice">
        <input type="checkbox" name="seo[<?php echo e($key); ?>][noindex]" value="1" <?php echo $v['noindex'] === '1' ? 'checked' : ''; ?>>
        <span>Hide this page from search engines (noindex) and leave it out of the sitemap</span>
      </label>
    </section>
  <?php endforeach; ?>

  <div class="settings-grid__actions">
    <button type="submit" class="btn btn--primary">Save SEO settings</button>
  </div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
