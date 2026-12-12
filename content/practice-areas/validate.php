<?php
// Checks practice-area content files against content/practice-areas/README.md.
// Usage (command line only):  php content/practice-areas/validate.php [file-or-slug ...]
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../../include/blog-data.php';
$blogPosts = array_map(function ($f) { return basename($f, '.php'); }, glob(__DIR__ . '/../blog/posts/*.php'));

$dir = __DIR__;
$files = array_slice($argv, 1);
if (!$files) {
    $files = preg_grep('~validate\.php$~', glob($dir . '/*.php'), PREG_GREP_INVERT);
}
$slugs = [];
$cats = blog_categories();
$allowed = ['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'em', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'div', 'br'];
$slugs = array_map(function ($f) { return basename($f, '.php'); }, preg_grep('~validate\.php$~', glob($dir . '/*.php'), PREG_GREP_INVERT));
$legacy = ['article-divorce-mistakes.php', 'article-property-documents.php', 'article-check-after-registration.php',
    'article-certified-copies.php', 'article-before-legal-action.php', 'article-legal-notice-received.php'];
$titles = [];
$failed = 0;

foreach ($files as $file) {
    if (!is_file($file)) {
        $file = $dir . '/' . basename($file, '.php') . '.php';
    }
    $errors = [];
    $warn = [];
    $raw = @file_get_contents($file);
    if ($raw === false) {
        echo "✗ $file: cannot read\n";
        $failed++;
        continue;
    }
    if (!preg_match('~^\s*(?:<\?php[^?]*\?>\s*)?<!--meta\s*(\{.*?\})\s*-->\s*(.*)$~s', $raw, $m)) {
        $errors[] = 'missing <!--meta {…} --> block at the top';
        $meta = [];
        $body = $raw;
    } else {
        $meta = json_decode($m[1], true);
        $body = $m[2];
        if (!is_array($meta)) {
            $errors[] = 'metadata is not valid JSON: ' . json_last_error_msg();
            $meta = [];
        }
    }
    $slug = basename($file, '.php');
    foreach (['slug', 'meta_title', 'meta_description', 'keywords', 'faqs'] as $k) {
        if (!isset($meta[$k]) || $meta[$k] === '' || $meta[$k] === []) {
            $errors[] = "metadata: '$k' is missing";
        }
    }
    if (isset($meta['slug']) && $meta['slug'] !== $slug) {
        $errors[] = "slug '{$meta['slug']}' does not match file name '$slug'";
    }
    if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
        $errors[] = 'file name must be lowercase-words-with-hyphens';
    }
    foreach ((array) ($meta['related'] ?? []) as $r) {
        if (!isset($cats[$r])) {
            $errors[] = "related: unknown category '$r'";
        }
    }
    $len = function ($s) { return mb_strlen((string) $s); };
    if (isset($meta['meta_title']) && ($len($meta['meta_title']) < 30 || $len($meta['meta_title']) > 65)) {
        $warn[] = 'meta_title should be 50–60 characters (is ' . $len($meta['meta_title']) . ')';
    }
    if (isset($meta['meta_description']) && ($len($meta['meta_description']) < 120 || $len($meta['meta_description']) > 170)) {
        $warn[] = 'meta_description should be 140–160 characters (is ' . $len($meta['meta_description']) . ')';
    }
    if (isset($meta['faqs']) && (!is_array($meta['faqs']) || count($meta['faqs']) < 4 || count($meta['faqs']) > 6)) {
        $errors[] = 'faqs: need 4–6 questions';
    } elseif (isset($meta['faqs'])) {
        foreach ($meta['faqs'] as $i => $f) {
            if (empty($f['q']) || empty($f['a'])) {
                $errors[] = 'faqs[' . $i . '] needs "q" and "a"';
            } elseif ($f['a'] !== strip_tags($f['a'])) {
                $errors[] = 'faqs[' . $i . '] answer must be plain text';
            }
        }
    }
    if (isset($meta['keywords']) && (!is_array($meta['keywords']) || count($meta['keywords']) < 4)) {
        $errors[] = 'keywords: need 5–8 phrases';
    }

    // body
    if (!preg_match('~^\s*<p class="lead">~', $body)) {
        $errors[] = 'body must start with <p class="lead">';
    }
    preg_match_all('~<\s*([a-zA-Z0-9]+)([^>]*)>~', $body, $tags, PREG_SET_ORDER);
    foreach ($tags as $t) {
        $tag = strtolower($t[1]);
        if (!in_array($tag, $allowed, true)) {
            $errors[] = "tag <$tag> is not allowed";
        }
        if (preg_match('~\b(style|id|on\w+)\s*=~i', $t[2])) {
            $errors[] = "attribute not allowed in <$tag{$t[2]}>";
        }
        if ($tag === 'div' && !preg_match('~class="note"~', $t[2])) {
            $errors[] = 'only <div class="note"> is allowed';
        }
        if ($tag === 'a') {
            if (!preg_match('~href="([^"]+)"~', $t[2], $h)) {
                $errors[] = 'link without href';
            } elseif (preg_match('~^legal-article\.php\?slug=([a-z0-9-]+)$~', $h[1], $s)) {
                if (!in_array($s[1], $blogPosts, true)) {
                    $errors[] = "link to an article that does not exist: {$s[1]}";
                }
            } elseif (preg_match('~^legal-awareness\.php\?cat=([a-z-]+)$~', $h[1], $s)) {
                if (!isset($cats[$s[1]])) {
                    $errors[] = "link to an unknown category: {$s[1]}";
                }
            } elseif (!in_array($h[1], array_merge($legacy, ['contact.php', 'consulting-form.php']), true)) {
                $errors[] = "link not allowed: {$h[1]}";
            }
        }
    }
    $h2 = preg_match_all('~<h2>~', $body);
    if ($h2 < 7) {
        $errors[] = "needs at least 7 <h2> sections (has $h2)";
    }
    if (preg_match_all('~\bSurat\b~', strip_tags($body)) > 3) {
        $warn[] = 'Surat is mentioned ' . preg_match_all('~\bSurat\b~', strip_tags($body)) . ' times in the body — avoid repeating the location';
    }
    if (preg_match('~\b(best|expert|specialist|guarantee[sd]?|100%|top-rated|no\.? ?1)\b~i', strip_tags($body), $bad)) {
        $warn[] = "check wording: \"{$bad[0]}\" (Bar Council rules — no claims or superlatives)";
    }
    if (!preg_match('~<ol>~', $body)) {
        $errors[] = 'needs a step-by-step <ol> list';
    }

    $words = str_word_count(strip_tags(html_entity_decode($body)));
    if ($words < 750) {
        $errors[] = "body is $words words (need 800–1,300)";
    } elseif ($words > 1600) {
        $warn[] = "body is $words words (aim for 800–1,300)";
    }
    // unbalanced tags (rough check)
    foreach (['p', 'ul', 'ol', 'li', 'h2', 'h3', 'table', 'blockquote', 'div', 'strong', 'em', 'a'] as $tg) {
        $open = preg_match_all('~<' . $tg . '(\s[^>]*)?>~', $body);
        $close = preg_match_all('~</' . $tg . '>~', $body);
        if ($open !== $close) {
            $errors[] = "<$tg> opened $open times but closed $close times";
        }
    }
    if (isset($meta['title'])) {
        $titles[$slug] = $meta['title'];
    }

    if ($errors) {
        $failed++;
        echo "✗ $slug ($words words)\n   - " . implode("\n   - ", array_unique($errors)) . "\n";
    } else {
        echo "✓ $slug ($words words, " . count($meta['faqs']) . " FAQs)\n";
    }
    foreach (array_unique($warn) as $w) {
        echo "   ! $w\n";
    }
}
echo $failed ? "\n$failed file(s) need fixing.\n" : "\nAll files passed.\n";
exit($failed ? 1 : 0);
