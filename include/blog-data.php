<?php
// ==================== Legal Awareness (blog) — categories, subcategories and the original articles
// New articles live in content/blog/posts/<slug>.html (see content/blog/README.md).
// The seven original article pages (article-*.php) keep their own addresses and are listed here.

// Categories as used by the site: the built-in list below, with changes made in
// admin → Legal Awareness → Categories applied on top. $all = true also returns hidden ones.
function blog_categories($all = false)
{
    static $cache = [];
    if (isset($cache[$all])) {
        return $cache[$all];
    }
    $cats = blog_default_categories();
    $saved = function_exists('get_setting') ? json_decode((string) get_setting('blog_taxonomy'), true) : null;
    if (is_array($saved)) {
        foreach ($saved as $key => $c) {
            if (!is_array($c) || !preg_match('/^[a-z0-9-]+$/', (string) $key)) {
                continue;
            }
            $base = $cats[$key] ?? ['name' => $key, 'short' => $key, 'icon' => 'book', 'colour' => '#3d4f66', 'description' => '', 'subcategories' => []];
            foreach (['name', 'short', 'icon', 'colour', 'description'] as $f) {
                if (isset($c[$f]) && is_string($c[$f]) && trim($c[$f]) !== '') {
                    $base[$f] = trim($c[$f]);
                }
            }
            if (isset($c['subcategories']) && is_array($c['subcategories'])) {
                foreach ($c['subcategories'] as $sk => $sn) {
                    if (preg_match('/^[a-z0-9-]+$/', (string) $sk) && is_string($sn) && trim($sn) !== '') {
                        $base['subcategories'][$sk] = trim($sn);
                    }
                }
            }
            $base['hidden'] = !empty($c['hidden']);
            $cats[$key] = $base;
        }
    }
    if (!$all) {
        $cats = array_filter($cats, function ($c) { return empty($c['hidden']); });
    }
    return $cache[$all] = $cats;
}

function blog_default_categories()
{
    return [
        'matrimonial-law' => [
            'name' => 'Marriage / Matrimonial Law',
            'short' => 'Matrimonial Law',
            'icon' => 'family',
            'colour' => '#9d3c5b',
            'description' => 'Divorce, maintenance, custody, domestic violence, dowry and marriage registration — rights and procedure in family courts.',
            'subcategories' => [
                'divorce' => 'Divorce',
                'mutual-consent-divorce' => 'Mutual Consent Divorce',
                'contested-divorce' => 'Contested Divorce',
                'maintenance' => 'Maintenance',
                'alimony' => 'Alimony',
                'domestic-violence' => 'Domestic Violence',
                'child-custody' => 'Child Custody',
                'dowry-harassment' => 'Dowry Harassment',
                'judicial-separation' => 'Judicial Separation',
                'restitution-of-conjugal-rights' => 'Restitution of Conjugal Rights',
                'marriage-registration' => 'Marriage Registration',
            ],
        ],
        'property-law' => [
            'name' => 'Property Law',
            'short' => 'Property Law',
            'icon' => 'house',
            'colour' => '#2f6f4f',
            'description' => 'Buying, owning, inheriting and protecting property — title, registration, partition, possession, builders and tenancies.',
            'subcategories' => [
                'property-disputes' => 'Property Disputes',
                'land-disputes' => 'Land Disputes',
                'property-partition' => 'Property Partition',
                'title-verification' => 'Property Title Verification',
                'illegal-possession' => 'Illegal Possession',
                'inheritance' => 'Inheritance',
                'will-succession' => 'Will & Succession',
                'property-registration' => 'Property Registration',
                'builder-disputes' => 'Builder Disputes',
                'tenant-landlord' => 'Tenant & Landlord Disputes',
            ],
        ],
        'cyber-crime-law' => [
            'name' => 'Cyber Crime Law',
            'short' => 'Cyber Crime',
            'icon' => 'shield',
            'colour' => '#2b5aa8',
            'description' => 'Online and banking fraud, identity theft, harassment, stalking, blackmail, hacking and scams — what to do and which laws apply.',
            'subcategories' => [
                'online-fraud' => 'Online Fraud',
                'upi-fraud' => 'UPI Fraud',
                'card-fraud' => 'Credit / Debit Card Fraud',
                'identity-theft' => 'Identity Theft',
                'social-media-harassment' => 'Social Media Harassment',
                'cyberstalking' => 'Cyberstalking',
                'online-blackmail' => 'Online Blackmail',
                'hacking' => 'Hacking',
                'phishing' => 'Phishing',
                'digital-arrest-scams' => 'Digital Arrest Scams',
            ],
        ],
        'loans-banking-law' => [
            'name' => 'Loans & Banking Law',
            'short' => 'Loans & Banking',
            'icon' => 'coins',
            'colour' => '#8a5a12',
            'description' => 'Loan recovery, defaults, settlements, SARFAESI, DRT, banking complaints, recovery agents and credit reports.',
            'subcategories' => [
                'loan-recovery' => 'Loan Recovery',
                'personal-loan-disputes' => 'Personal Loan Disputes',
                'home-loan-disputes' => 'Home Loan Disputes',
                'loan-defaults' => 'Loan Defaults',
                'debt-recovery' => 'Debt Recovery (DRT)',
                'loan-settlement' => 'Loan Settlement',
                'sarfaesi-act' => 'SARFAESI Act',
                'banking-complaints' => 'Banking Complaints',
                'recovery-agent-harassment' => 'Recovery Agent Harassment',
                'credit-score-disputes' => 'Credit Score Disputes',
            ],
        ],
        'pocso-act' => [
            'name' => 'POCSO Act',
            'short' => 'POCSO Act',
            'icon' => 'person',
            'colour' => '#6b4aa0',
            'description' => 'The Protection of Children from Sexual Offences Act, 2012 — offences, reporting, investigation, trial, bail and the rights of the child.',
            'subcategories' => [
                'pocso-act-explained' => 'POCSO Act Explained',
                'child-protection' => 'Child Protection',
                'rights-of-children' => 'Legal Rights of Children',
                'investigation-process' => 'Investigation Process',
                'bail-provisions' => 'Bail Provisions',
                'trial-procedure' => 'Trial Procedures',
                'false-allegations' => 'False Allegations',
                'reporting-procedure' => 'Reporting Procedures',
                'legal-consequences' => 'Legal Consequences',
            ],
        ],
        'cheque-bounce' => [
            'name' => 'Section 138 – Cheque Bounce',
            'short' => 'Cheque Bounce',
            'icon' => 'receipt',
            'colour' => '#b4532a',
            'description' => 'Dishonoured cheques under Section 138 of the Negotiable Instruments Act — notice, complaint, deadlines, trial, defence and settlement.',
            'subcategories' => [
                'cheque-dishonour' => 'Cheque Dishonour',
                'legal-notice' => 'Legal Notice',
                'filing-complaint' => 'Filing a Complaint',
                'limitation-period' => 'Limitation Period',
                'court-proceedings' => 'Court Proceedings',
                'defence' => 'Defence in Cheque Bounce Cases',
                'settlement' => 'Settlement',
                'compounding' => 'Compounding of Offences',
            ],
        ],
        'general-legal-guidance' => [
            'name' => 'General Legal Guidance',
            'short' => 'General Guidance',
            'icon' => 'book',
            'colour' => '#3d4f66',
            'description' => 'Practical notes that apply to many kinds of matters — documents, legal notices and preparing for legal action.',
            'subcategories' => [
                'documentation' => 'Documentation',
                'legal-notices' => 'Legal Notices',
                'before-litigation' => 'Before Taking Legal Action',
            ],
        ],
    ];
}

// The original article pages, kept at their own addresses (article-detail.php is a copy of
// the divorce article and is still served, but listed once). 'published' is when the site's
// content was first set up (28 Sep 2026); change it if the actual dates are known.
define('BLOG_LEGACY_PUBLISHED', '2026-09-28');

function blog_legacy_posts()
{
    return [
        [
            'slug' => 'check-after-property-registration',
            'url' => 'article-check-after-registration.php',
            'title' => 'What Should You Check After Property Registration?',
            'excerpt' => 'Registration of a deed is not the final step. Check the Sub-Registrar endorsement, the Index-II entry, names, identity details and boundaries, obtain a certified copy and start mutation in revenue and city survey records.',
            'category' => 'property-law',
            'subcategory' => 'property-registration',
            'image' => 'assets/images/main-img/la-1.webp',
            'file' => 'article-check-after-registration.php',
        ],
        [
            'slug' => 'divorce-mistakes',
            'url' => 'article-divorce-mistakes.php',
            'title' => 'Planning Divorce? These 5 Mistakes Can Hurt Your Case',
            'excerpt' => 'Leaving home without proof, not documenting abuse, trusting verbal promises, posting online and ignoring the child\'s welfare — five common mistakes that weaken a matrimonial case, and what to do instead.',
            'category' => 'matrimonial-law',
            'subcategory' => 'divorce',
            'image' => 'assets/images/main-img/la-2.webp',
            'file' => 'article-divorce-mistakes.php',
        ],
        [
            'slug' => 'certified-copies',
            'url' => 'article-certified-copies.php',
            'title' => 'Why Keeping Certified Copies Matters in Law',
            'excerpt' => 'Original deeds can be lost or withheld. Certified copies of deeds, decrees and revenue records are admissible as evidence, help with loans and title clearance, and can be obtained from registries and courts in Gujarat.',
            'category' => 'general-legal-guidance',
            'subcategory' => 'documentation',
            'image' => 'assets/images/main-img/la-3.webp',
            'file' => 'article-certified-copies.php',
        ],
        [
            'slug' => 'property-documents',
            'url' => 'article-property-documents.php',
            'title' => 'Documents Every Property Owner Should Maintain',
            'excerpt' => 'The 30-year chain of title, revenue and mutation records, NA permission, approved plans and BU permission, and encumbrance certificates — the documents that protect your ownership.',
            'category' => 'property-law',
            'subcategory' => 'title-verification',
            'image' => 'assets/images/main-img/la-4.webp',
            'file' => 'article-property-documents.php',
        ],
        [
            'slug' => 'before-legal-action',
            'url' => 'article-before-legal-action.php',
            'title' => 'What Should You Know Before Taking Legal Action?',
            'excerpt' => 'Civil or criminal, limitation and jurisdiction, preserving evidence, the realistic litigation cycle and alternatives such as mediation — what to understand before you start a legal case.',
            'category' => 'general-legal-guidance',
            'subcategory' => 'before-litigation',
            'image' => 'assets/images/main-img/la-5.webp',
            'file' => 'article-before-legal-action.php',
        ],
        [
            'slug' => 'legal-notice-received',
            'url' => 'article-legal-notice-received.php',
            'title' => 'You Have Received a Legal Notice. What Should You Do?',
            'excerpt' => 'What a legal notice is, why to keep the envelope and tracking slip, why not to contact the other side impulsively, which documents to gather and how a measured legal reply is prepared.',
            'category' => 'general-legal-guidance',
            'subcategory' => 'legal-notices',
            'image' => 'assets/images/main-img/la-6.webp',
            'file' => 'article-legal-notice-received.php',
        ],
    ];
}
