<?php
// ==================== SEO: titles, descriptions, canonical URLs, social tags, structured data
// Defaults for every built-in page live in seo_pages(); admin → SEO can override any of them
// (stored in the settings table as "seo:<page>"). Pages with changing content (articles,
// search results, custom pages) set their own values and $seo_dynamic = true.
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/office-map.php';

define('SITE_URL_DEFAULT', 'https://softieons.me/lawyer/');

// Public address of the website, always ending in "/" (admin → SEO → Website address)
function site_base_url()
{
    $url = trim(site('site_url'));
    if (!preg_match('~^https?://[^\s]+$~i', $url)) {
        $url = SITE_URL_DEFAULT;
    }
    return rtrim($url, '/') . '/';
}

function abs_url($path = '')
{
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    $path = ltrim((string) $path, '/');
    return site_base_url() . ($path === 'index.php' ? '' : $path);
}

// Built-in pages: default SEO, breadcrumb label and parent page. {brand} = brand name setting.
function seo_pages()
{
    $pages = [
        'index.php' => [
            'label' => 'Home',
            'title' => 'Advocates & Legal Consultants in Surat | {brand}',
            'description' => 'Legal consultation and representation in Surat for civil, criminal, family, property, banking (SARFAESI and DRT), revenue and consumer matters. Consultations by appointment.',
            'keywords' => 'advocate in Surat, lawyer in Surat, legal consultant Surat, civil lawyer Surat, criminal lawyer Surat, family lawyer Surat, property lawyer Surat, SARFAESI and DRT lawyer',
        ],
        'about.php' => [
            'label' => 'About',
            'title' => 'About the Advocates | {brand}, Surat',
            'description' => 'The practice of Adv. Jay A. Tamakuwala and Adv. Sonal C. Hadiya in Surat — our approach, values and how each matter is assessed, advised and handled.',
            'keywords' => 'about advocate Surat, Adv. Jay A. Tamakuwala, Adv. Sonal C. Hadiya, legal consultant Surat, law office Surat',
        ],
        'practice-areas.php' => [
            'label' => 'Practice Areas',
            'title' => 'Practice Areas – Civil, Criminal, Family & More | {brand}',
            'description' => 'Civil, criminal, family, consumer, revenue and land, SARFAESI and DRT, GST and customs, labour, service, NCLT, arbitration and land acquisition matters in Surat.',
            'keywords' => 'practice areas, civil law Surat, criminal lawyer Surat, family court lawyer Surat, SARFAESI lawyer, DRT lawyer, revenue matters Gujarat, consumer complaint lawyer',
        ],
        'team.php' => [
            'label' => 'Our Team',
            'title' => 'Our Advocates – Adv. Jay Tamakuwala & Adv. Sonal Hadiya',
            'description' => 'Meet Adv. Jay A. Tamakuwala and Adv. Sonal C. Hadiya, advocates and legal consultants in Surat, and see how your matter is handled from the first consultation.',
            'keywords' => 'advocates in Surat, Adv. Jay A. Tamakuwala, Adv. Sonal C. Hadiya, lawyers Surat',
        ],
        'contact.php' => [
            'label' => 'Contact Us',
            'title' => 'Contact the Advocates in Surat | {brand}',
            'description' => 'Call, WhatsApp or send an enquiry to the office in Surat. Find the office on the map with approach routes from every direction. Consultations by appointment.',
            'keywords' => 'contact advocate Surat, lawyer near Udhana Darwaja, legal consultation Surat, advocate office Surat',
        ],
        'consulting-form.php' => [
            'label' => 'Consultation',
            'parent' => 'contact.php',
            'title' => 'Book a Legal Consultation | {brand}',
            'description' => 'Request a consultation with the advocates: share your case status, district and topic, and your request reaches the office on WhatsApp to fix an appointment.',
            'keywords' => 'book legal consultation, advocate appointment Surat, legal advice Surat',
        ],
        'legal-awareness.php' => [
            'label' => 'Legal Awareness',
            'title' => 'Legal Awareness Articles & Guides | {brand}',
            'description' => 'Plain-language guides to matrimonial law, property, cyber crime, loans and banking, the POCSO Act and cheque bounce cases under Section 138 — by practising advocates.',
            'keywords' => 'legal awareness, legal articles India, matrimonial law, property law, cyber crime law, loan recovery, POCSO Act, cheque bounce section 138',
        ],
        'testimonials.php' => [
            'label' => 'Client Experiences',
            'title' => 'Client Experiences | {brand}',
            'description' => 'Feedback shared by clients about consultations and representation, published only with consent and within the limits of the Bar Council of India rules.',
            'keywords' => 'client experiences, advocate reviews Surat, client feedback',
            'noindex' => '1',   // until genuine, consented client feedback is published
        ],
        'disclaimer.php' => [
            'label' => 'Legal Disclaimer',
            'title' => 'Legal Disclaimer, Privacy & Terms of Use | {brand}',
            'description' => 'Website disclaimer under the Bar Council of India rules, terms of use, and the privacy policy explaining how information submitted through this website is handled.',
            'keywords' => 'legal disclaimer, privacy policy, terms of use, Bar Council of India rules',
        ],
    ];
    // the original article pages
    if (function_exists('blog_legacy_posts') || is_file(__DIR__ . '/blog-data.php')) {
        require_once __DIR__ . '/blog-data.php';
        foreach (blog_legacy_posts() as $p) {
            $pages[$p['file']] = [
                'label' => $p['title'],
                'parent' => 'legal-awareness.php',
                'title' => mb_strimwidth($p['title'], 0, 62, '…') . ' | {brand}',
                'description' => mb_strimwidth($p['excerpt'], 0, 158, '…'),
                'keywords' => '',
                'image' => $p['image'],
                'type' => 'article',
            ];
        }
        $pages['article-detail.php'] = $pages['article-divorce-mistakes.php'] + ['canonical' => 'article-divorce-mistakes.php'];
    }
    return $pages;
}

// Admin overrides for a page: ['title' => …, 'description' => …, 'keywords' => …, 'image' => …, 'noindex' => '0|1']
function seo_overrides($page)
{
    $data = json_decode((string) get_setting('seo:' . $page), true);
    return is_array($data) ? $data : [];
}

// Final SEO values for a built-in page (defaults + admin overrides), or null for other pages
function seo_for_page($page)
{
    $pages = seo_pages();
    if (!isset($pages[$page])) {
        return null;
    }
    $meta = $pages[$page];
    foreach (seo_overrides($page) as $k => $v) {
        if (is_string($v) && trim($v) !== '') {
            $meta[$k] = trim($v);
        }
    }
    $brand = site('brand_name');
    $meta['title'] = str_replace('{brand}', $brand, $meta['title']);
    $meta['description'] = str_replace('{brand}', $brand, $meta['description']);
    return $meta;
}

// Breadcrumb trail [[label, page], …] for a built-in page
function seo_trail($page)
{
    $pages = seo_pages();
    $trail = [];
    $guard = 0;
    while ($page && isset($pages[$page]) && $guard++ < 5) {
        array_unshift($trail, [$pages[$page]['label'], $page]);
        $page = $pages[$page]['parent'] ?? ($page === 'index.php' ? null : 'index.php');
    }
    return $trail;
}

// Structured data for every page: the law office, its advocates, the website, this page and its breadcrumb
function seo_schema_graph($page_url, $title, $description, $trail, $extra = [])
{
    $base = site_base_url();
    $org_id = $base . '#legalservice';
    $site_id = $base . '#website';
    $address = trim(site('address'));
    $phones = array_map(function ($p) { return substr(tel_href($p['number']), 4); }, site_phones());
    $same_as = array_values(array_filter(array_map(function ($s) { return $s['url']; }, site_socials())));
    if (preg_match('~^https?://~', site('gbp_url'))) {
        $same_as[] = site('gbp_url');
    }
    $office = function_exists('office_map_location') ? office_map_location() : null;

    $legal = [
        '@type' => 'LegalService',
        '@id' => $org_id,
        'name' => site('brand_name') . ' – ' . site('brand_tagline'),
        'alternateName' => 'Adv. Jay A. Tamakuwala & Adv. Sonal C. Hadiya',
        'url' => $base,
        'logo' => abs_url('assets/images/logo/favicon-192.png'),
        'image' => abs_url('assets/images/logo/og-cover.jpg'),
        'description' => 'Advocates and legal consultants in Surat for civil, criminal, family, property, banking, revenue, consumer and related matters.',
        'areaServed' => ['@type' => 'City', 'name' => 'Surat'],
        'knowsAbout' => ['Civil Law', 'Criminal Law', 'Family Law', 'Consumer Law', 'Property Law', 'SARFAESI Act', 'Debt Recovery Tribunal', 'Revenue and Land Matters', 'GST and Taxation', 'Labour and Employment Law', 'Arbitration'],
        'employee' => [
            ['@type' => 'Person', 'name' => 'Adv. Jay A. Tamakuwala', 'jobTitle' => 'Advocate & Legal Consultant', 'worksFor' => ['@id' => $org_id]],
            ['@type' => 'Person', 'name' => 'Adv. Sonal C. Hadiya', 'jobTitle' => 'Advocate & Legal Consultant', 'worksFor' => ['@id' => $org_id]],
        ],
    ];
    if ($phones) {
        $legal['telephone'] = $phones[0];
    }
    $email = site('email');
    if ($email !== '' && stripos($email, 'example.com') === false) {
        $legal['email'] = $email;
    }
    if ($address !== '') {
        $legal['address'] = [
            '@type' => 'PostalAddress',
            'streetAddress' => trim(preg_replace('~,?\s*Surat.*$~i', '', $address), ' ,'),
            'addressLocality' => 'Surat',
            'addressRegion' => 'Gujarat',
            'addressCountry' => 'IN',
        ];
    }
    if ($office) {
        $legal['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $office['lat'], 'longitude' => $office['lng']];
        $legal['hasMap'] = office_map_place_url($office);
    }
    if ($same_as) {
        $legal['sameAs'] = $same_as;
    }

    $graph = [
        $legal,
        [
            '@type' => 'WebSite',
            '@id' => $site_id,
            'url' => $base,
            'name' => site('brand_name'),
            'inLanguage' => 'en-IN',
            'publisher' => ['@id' => $org_id],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $base . 'legal-awareness.php?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ],
        [
            '@type' => 'WebPage',
            '@id' => $page_url . '#webpage',
            'url' => $page_url,
            'name' => $title,
            'description' => $description,
            'inLanguage' => 'en-IN',
            'isPartOf' => ['@id' => $site_id],
            'about' => ['@id' => $org_id],
        ] + (count($trail) > 1 ? ['breadcrumb' => ['@id' => $page_url . '#breadcrumb']] : []),
    ];
    if (count($trail) > 1) {
        $items = [];
        foreach (array_values($trail) as $i => [$label, $url]) {
            $item = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label];
            if ($url !== null && $i < count($trail) - 1) {
                $item['item'] = abs_url($url);
            }
            $items[] = $item;
        }
        $graph[] = ['@type' => 'BreadcrumbList', '@id' => $page_url . '#breadcrumb', 'itemListElement' => $items];
    }
    foreach ($extra as $node) {
        $graph[] = $node;
    }
    return '<script type="application/ld+json">'
        . json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)
        . '</script>';
}
