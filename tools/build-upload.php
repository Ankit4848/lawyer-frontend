<?php
// Builds upload/lawyer-upload.zip: everything the live site needs, nothing that must stay on this computer.
//   php tools/build-upload.php
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = str_replace('\\', '/', dirname(__DIR__)) . '/';
$out = $root . 'upload/';
is_dir($out) || mkdir($out, 0755, true);
file_put_contents($out . '.htaccess', "Require all denied\n");

// never uploaded: local settings and keys, tests and build tools, the old database file, git, scratch files
$never = '~^(\.git/|\.gitignore$|\.claude/|\.vscode/|\.idea/|upload/|uploads/|database/|zz-|include/config\.local\.php$|include/app-key\.php$'
    . '|tools/(?!\.htaccess$|cron-daily\.php$)|content/.*(README\.md|validate\.php)$)~';
// large original photos: already on the live site and unchanged (the site shows their small WebP versions)
$on_live = '~^assets/images/(main-img/(fav-icon\.png|img-[1-4]\.(JPG|png)|la-[1-6]\.png)|articles/legal-notice\.jpg|advocates/(adv-jay-tamakuwala|adv-sonal-hadiya|chambers-team)\.jpg)$~i';

$zip_file = $out . 'lawyer-upload.zip';
@unlink($zip_file);
$zip = new ZipArchive();
$zip->open($zip_file, ZipArchive::CREATE) === true || exit("Could not create the zip.\n");
$n = 0;
$bytes = 0;
$skipped = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $f) {
    $rel = substr(str_replace('\\', '/', $f->getPathname()), strlen($root));
    if (preg_match($never, $rel)) {
        continue;
    }
    if (preg_match($on_live, $rel)) {
        $skipped[] = $rel;
        continue;
    }
    $zip->addFile($f->getPathname(), $rel);
    $zip->setExternalAttributesName($rel, ZipArchive::OPSYS_UNIX, (0100644 << 16));   // normal file permissions on the server
    $n++;
    $bytes += $f->getSize();
}
$zip->close();
printf("%d files, %.1f MB unpacked, %.1f MB zip\nAlready on live, left out: %d photos\n", $n, $bytes / 1e6, filesize($zip_file) / 1e6, count($skipped));
foreach (glob($root . '*', GLOB_ONLYDIR) as $d) {
    $c = 0;
    $z = new ZipArchive();
    $z->open($zip_file);
    for ($i = 0; $i < $z->numFiles; $i++) {
        $c += strpos($z->getNameIndex($i), basename($d) . '/') === 0 ? 1 : 0;
    }
    printf("  %-12s %d files\n", basename($d) . '/', $c);
}
