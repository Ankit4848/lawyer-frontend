<?php
// Google keywords: what people searched on Google before visiting the site (Search Console API)
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/search-console.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'connect') {
        $type = ($_POST['prop_type'] ?? '') === 'domain' ? 'domain' : 'url';
        $property = gsc_normalise_property($_POST['property'] ?? '', $type);
        $json = (string) ($_POST['key_json'] ?? '');
        if (!empty($_FILES['key_file']['tmp_name']) && is_uploaded_file($_FILES['key_file']['tmp_name']) && $_FILES['key_file']['size'] < 20000) {
            $json = (string) file_get_contents($_FILES['key_file']['tmp_name']);
        }
        if ($json === '' && gsc_key()) {
            $key = gsc_key();   // only the property is being changed
            $err = '';
        } else {
            [$key, $err] = gsc_parse_key($json);
        }
        if ($property === '') {
            flash('error', $type === 'domain' ? 'Enter the domain, e.g. example.com.' : 'Enter the full address, e.g. https://example.com/.');
        } elseif (!$key) {
            flash('error', $err);
        } elseif (($problem = gsc_test($property, $key)) !== '') {
            flash('error', 'Not connected: ' . $problem);
        } else {
            set_setting('gsc_key', secret_encrypt(json_encode($key)));
            set_setting('gsc_property', $property);
            cache_clear('gsc:');
            flash('success', 'Connected to Search Console for ' . $property . '.');
        }
    } elseif ($do === 'test') {
        $problem = gsc_connected() ? gsc_test(gsc_property(), gsc_key()) : 'Search Console is not connected yet.';
        flash($problem === '' ? 'success' : 'error', $problem === '' ? 'The connection works.' : $problem);
    } elseif ($do === 'disconnect') {
        set_setting('gsc_key', '');
        set_setting('gsc_property', '');
        cache_clear('gsc:');
        flash('success', 'Disconnected. The stored key was deleted from this website.');
    } elseif ($do === 'refresh') {
        cache_clear('gsc:report:');
        flash('success', 'Fresh figures were requested from Google.');
    }
    redirect('search-console.php?' . http_build_query(array_intersect_key($_GET, ['days' => 1])));
}

$days = in_array((int) q('days'), [7, 28, 90], true) ? (int) q('days') : 28;
$connected = gsc_connected();
$key = gsc_key();
$report = null;
$error = '';
if ($connected) {
    try {
        $report = gsc_report($days);
    } catch (GscError $ex) {
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        error_log('Search Console report failed: ' . $ex->getMessage());
        $error = 'The figures could not be loaded. Try again later.';
    }
}
$qs = q('q', 80);
$queries = $report ? array_values(array_filter($report['queries'], function ($r) use ($qs) {
    return $qs === '' || mb_stripos($r['key'], $qs) !== false;
})) : [];
$plink = function ($d) { return 'search-console.php?days=' . $d; };
$pos_change = function ($now, $before) {
    if ($before <= 0 || $now <= 0) {
        return '<span class="delta delta--same">—</span>';
    }
    $diff = round($before - $now, 1);   // a smaller position number is better
    $dir = $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'same');
    return '<span class="delta delta--' . $dir . '" title="Average position compared with the previous period (lower is better)">'
        . ($dir === 'up' ? '▲ ' : ($dir === 'down' ? '▼ ' : '')) . abs($diff) . '</span>';
};

$admin_title = 'Google keywords';
$admin_nav = 'gsc';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Google keywords</h1>
    <p>What people searched on Google when this website appeared, from Google Search Console. Figures are 2–3 days behind and saved for a few hours.</p>
  </div>
  <?php if ($connected): ?><?php echo period_switch_html($days, $plink, [7, 28, 90]); ?><?php endif; ?>
</div>

<?php if ($connected && $error !== ''): ?>
  <div class="alert alert--error" role="alert"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if ($report): $n = $report['now']; $b = $report['before']; ?>
  <p class="muted small-note"><?php echo e(date('d M Y', strtotime($report['from']))); ?> – <?php echo e(date('d M Y', strtotime($report['to']))); ?>,
    compared with the <?php echo $days; ?> days before · fetched <?php echo e($report['fetched']); ?><?php echo !empty($report['cached']) ? ' (saved copy)' : ''; ?></p>
  <div class="stat-grid">
    <?php
    echo stat_html('Clicks', $n['clicks'], change_html($n['clicks'], $b['clicks']));
    echo stat_html('Impressions', $n['impressions'], change_html($n['impressions'], $b['impressions']));
    ?>
    <div class="stat"><span class="stat__num"><?php echo e(number_format($n['ctr'] * 100, 1)); ?>%</span>
      <span class="stat__label">Click rate <?php echo change_html((int) round($n['ctr'] * 1000), (int) round($b['ctr'] * 1000)); ?></span></div>
    <div class="stat"><span class="stat__num"><?php echo $n['position'] > 0 ? e(number_format($n['position'], 1)) : '—'; ?></span>
      <span class="stat__label">Average position <?php echo $pos_change($n['position'], $b['position']); ?></span></div>
  </div>

  <div class="grid-2">
    <section class="card card--flush">
      <div class="card__head card__row">
        <h2 class="card__title">Top searches</h2>
        <form class="inline-search" method="get" action="search-console.php">
          <input type="hidden" name="days" value="<?php echo $days; ?>">
          <input class="input input--sm" type="search" name="q" value="<?php echo e($qs); ?>" placeholder="Search words" aria-label="Search the top searches">
          <button class="btn btn--sm" type="submit">Search</button>
        </form>
      </div>
      <?php if (!$queries): ?>
        <p class="empty"><?php echo $qs !== '' ? 'No searches contain “' . e($qs) . '”.' : 'No searches recorded in this period yet.'; ?></p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table table--stack table--num">
            <thead><tr><th>Search</th><th>Clicks</th><th>Impressions</th><th>Click rate</th><th>Position</th></tr></thead>
            <tbody>
              <?php foreach ($queries as $r): ?>
                <tr>
                  <td data-label="Search"><strong><?php echo e($r['key']); ?></strong></td>
                  <td data-label="Clicks"><?php echo number_format($r['clicks']); ?></td>
                  <td data-label="Impressions"><?php echo number_format($r['impressions']); ?></td>
                  <td data-label="Click rate"><?php echo number_format($r['ctr'] * 100, 1); ?>%</td>
                  <td data-label="Position"><?php echo number_format($r['position'], 1); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="pager pager--info muted"><?php echo count($queries); ?> of the top <?php echo count($report['queries']); ?> searches</p>
      <?php endif; ?>
    </section>
    <section class="card card--flush">
      <div class="card__head"><h2 class="card__title">Top pages</h2></div>
      <?php if (!$report['pages']): ?>
        <p class="empty">No pages appeared in Google in this period yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table table--stack table--num">
            <thead><tr><th>Page</th><th>Clicks</th><th>Impressions</th><th>Position</th></tr></thead>
            <tbody>
              <?php foreach ($report['pages'] as $r): ?>
                <tr>
                  <td data-label="Page"><a class="mono break" href="<?php echo e($r['key']); ?>" target="_blank" rel="noopener"><?php echo e(preg_replace('~^https?://[^/]+~', '', $r['key'])); ?></a></td>
                  <td data-label="Clicks"><?php echo number_format($r['clicks']); ?></td>
                  <td data-label="Impressions"><?php echo number_format($r['impressions']); ?></td>
                  <td data-label="Position"><?php echo number_format($r['position'], 1); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
<?php endif; ?>

<section class="card">
  <h2 class="card__title"><?php echo $connected ? 'Connection' : 'Connect Google Search Console'; ?></h2>
  <?php if ($connected): ?>
    <dl class="kv">
      <dt>Property</dt><dd class="mono"><?php echo e(gsc_property()); ?></dd>
      <dt>Service account</dt><dd class="mono"><?php echo e($key['client_email']); ?></dd>
    </dl>
    <div class="actions">
      <form method="post" action="search-console.php?days=<?php echo $days; ?>"><?php echo csrf_field(); ?><button class="btn" type="submit" name="do" value="test">Test connection</button></form>
      <form method="post" action="search-console.php?days=<?php echo $days; ?>"><?php echo csrf_field(); ?><button class="btn" type="submit" name="do" value="refresh">Fetch fresh figures</button></form>
      <form method="post" action="search-console.php" data-confirm="Disconnect Search Console and delete the stored key?"><?php echo csrf_field(); ?><button class="btn btn--danger" type="submit" name="do" value="disconnect">Disconnect</button></form>
    </div>
    <details class="topics">
      <summary>Change the property or key</summary>
  <?php else: ?>
    <ol class="steps">
      <li>In <strong>Google Cloud Console</strong>, create (or pick) a project and turn on the <strong>Google Search Console API</strong> (APIs &amp; Services → Library).</li>
      <li>Create a <strong>service account</strong> (IAM &amp; Admin → Service accounts) and add a key of type <strong>JSON</strong>. A file downloads.</li>
      <li>In <strong>Search Console</strong>, open the property → Settings → Users and permissions → Add user: paste the service account’s email (…@….iam.gserviceaccount.com), permission <em>Restricted</em>.</li>
      <li>Fill in the form below. The key is checked with Google first, then stored encrypted on this website.</li>
    </ol>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form gsc-form" action="search-console.php?days=<?php echo $days; ?>">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="do" value="connect">
    <?php $prop = gsc_property(); $is_domain = strpos($prop, 'sc-domain:') === 0; ?>
    <fieldset class="choice-row">
      <legend class="field__label">Property type</legend>
      <label class="choice choice--inline"><input type="radio" name="prop_type" value="domain" <?php echo $is_domain || $prop === '' ? 'checked' : ''; ?>> Domain (example.com)</label>
      <label class="choice choice--inline"><input type="radio" name="prop_type" value="url" <?php echo !$is_domain && $prop !== '' ? 'checked' : ''; ?>> URL prefix (https://example.com/…)</label>
    </fieldset>
    <label class="field"><span class="field__label">Property, exactly as in Search Console</span>
      <input class="input mono" type="text" name="property" required value="<?php echo e($is_domain ? substr($prop, 10) : $prop); ?>" placeholder="example.com or <?php echo e(site_base_url()); ?>"></label>
    <label class="field"><span class="field__label">Service-account key file (.json)<?php echo $connected ? ' — leave empty to keep the current key' : ''; ?></span>
      <input class="input" type="file" name="key_file" accept=".json,application/json"></label>
    <label class="field"><span class="field__label">…or paste the key’s contents</span>
      <textarea class="input input--mono" name="key_json" rows="4" spellcheck="false" autocomplete="off" placeholder="{ &quot;type&quot;: &quot;service_account&quot;, … }"></textarea></label>
    <button class="btn btn--primary" type="submit"><?php echo $connected ? 'Save and test' : 'Connect and test'; ?></button>
  </form>
  <?php if ($connected): ?></details><?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
