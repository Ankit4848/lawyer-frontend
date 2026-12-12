<?php
// Any address that is not a real file or page ends here (.htaccess). The miss is logged
// for admin → Website → Dead links, then a small "not found" page is shown.
require_once __DIR__ . '/include/site.php';
require_once __DIR__ . '/include/analytics.php';

http_response_code(404);
header('X-Robots-Tag: noindex');
analytics_begin('Page not found');

$base = site_base_path();
$path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
// files such as images, scripts or fonts get a plain answer
if (preg_match('~\.(?!php$|html?$)[a-z0-9]{1,5}$~i', $path)) {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}
$brand = site('brand_name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Page not found | <?php echo e($brand); ?></title>
  <link rel="icon" type="image/png" sizes="32x32" href="<?php echo e($base); ?>assets/images/logo/favicon-32.png">
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
      font-family: "Segoe UI", system-ui, sans-serif; background: #f4f2ec; color: #142235; }
    main { max-width: 520px; text-align: center; }
    h1 { font-family: Georgia, serif; font-size: 2.2rem; margin: 0 0 12px; color: #031525; }
    p { line-height: 1.6; color: #5d6878; }
    a.btn { display: inline-block; margin: 8px 6px 0; padding: 12px 22px; border-radius: 8px;
      background: #031525; color: #fff; text-decoration: none; font-weight: 600; }
    a.btn--ghost { background: transparent; color: #031525; border: 1px solid #d99a22; }
  </style>
</head>
<body>
  <main>
    <h1>Page not found</h1>
    <p>This page may have been moved or is no longer available.</p>
    <a class="btn" href="<?php echo e($base); ?>">Go to the home page</a>
    <a class="btn btn--ghost" href="<?php echo e($base); ?>contact.php">Contact the office</a>
  </main>
</body>
</html>
