<?php
ob_start(); include __DIR__ . '/practice-areas.php'; $h = ob_get_clean();
$h = str_replace('</head>', '<style>.site-header,.page-head,.filter-bar,.practice__grid[data-filter-group],.featured,.cta-band,footer,.mobile-bar{display:none!important}</style></head>', $h);
echo str_replace('</body>', '<script>document.querySelectorAll("[data-reveal],[data-reveal-group]>*").forEach(function(e){e.style.opacity=1;e.style.transform="none";e.style.clipPath="none";});</script></body>', $h);
