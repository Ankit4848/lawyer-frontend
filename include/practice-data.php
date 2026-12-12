<?php
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/settings.php';

// ==================== icon library (24x24 stroke paths, chosen per area in the admin)
function practice_icons()
{
    return [
        'scales'    => ['label' => 'Scales of Justice', 'paths' => ['M12 4v16M7.5 20h9M3.5 7.5h17', 'M6.5 7.5 3 14.5h7L6.5 7.5Z', 'M17.5 7.5 14 14.5h7l-3.5-7Z']],
        'gavel'     => ['label' => 'Gavel', 'paths' => ['m14.5 3.2 6.3 6.3M17.6 2 22 6.4M11.4 6.3l4.3 4.3M13.1 8 5.5 15.6M3 21h9M4.2 18.4h6.6']],
        'pin'       => ['label' => 'Location Pin', 'paths' => ['M20 10.5c0 6-8 12-8 12s-8-6-8-12a8 8 0 1 1 16 0Z', 'M12 13.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z']],
        'shield'    => ['label' => 'Shield', 'paths' => ['M12 2.5 4.5 5.5v6c0 4.5 3.2 8.4 7.5 10 4.3-1.6 7.5-5.5 7.5-10v-6L12 2.5Z', 'M12 8.5v4M12 15.5h.01']],
        'columns'   => ['label' => 'Court Columns', 'paths' => ['M3 9.5 12 4l9 5.5', 'M5 9.5V19M9.5 9.5V19M14.5 9.5V19M19 9.5V19', 'M3 19h18']],
        'family'    => ['label' => 'Family', 'paths' => ['M8.5 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', 'M2.5 20a6 6 0 0 1 12 0', 'M16.5 11.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z', 'M15.8 14.6a5 5 0 0 1 5.7 5.4']],
        'briefcase' => ['label' => 'Briefcase', 'paths' => ['M3.5 8.5A1.5 1.5 0 0 1 5 7h14a1.5 1.5 0 0 1 1.5 1.5v10A1.5 1.5 0 0 1 19 20H5a1.5 1.5 0 0 1-1.5-1.5v-10Z', 'M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7', 'M3.5 13h17']],
        'percent'   => ['label' => 'Percent / Tax', 'paths' => ['M19 5 5 19', 'M7 9.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z', 'M17 19.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z']],
        'receipt'   => ['label' => 'Receipt', 'paths' => ['M6 2.5h12v19l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5v-19Z', 'M9 7.5h6M9 11h6M9 14.5h3.5']],
        'house'     => ['label' => 'Property / House', 'paths' => ['M3.5 11 12 4l8.5 7', 'M5.5 9.5V20h13V9.5', 'M10 20v-5.5h4V20']],
        'globe'     => ['label' => 'Globe', 'paths' => ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'M3 12h18', 'M12 3c2.5 2.5 3.5 5.5 3.5 9s-1 6.5-3.5 9c-2.5-2.5-3.5-5.5-3.5-9s1-6.5 3.5-9Z']],
        'package'   => ['label' => 'Package', 'paths' => ['M21 7.5 12 3 3 7.5v9L12 21l9-4.5v-9Z', 'M3 7.5l9 4.5 9-4.5', 'M12 12v9']],
        'cart'      => ['label' => 'Shopping Cart', 'paths' => ['M3 3.5h2.5l2.2 11h10.8l2-8H6.6', 'M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2ZM17.5 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z']],
        'coins'     => ['label' => 'Coins / Banking', 'paths' => ['M12 8c4.1 0 7.5-1.1 7.5-2.5S16.1 3 12 3 4.5 4.1 4.5 5.5 7.9 8 12 8Z', 'M4.5 5.5V12c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5V5.5', 'M4.5 12v6.5C4.5 19.9 7.9 21 12 21s7.5-1.1 7.5-2.5V12']],
        'landmark'  => ['label' => 'Government Building', 'paths' => ['M3.5 10.5h17L12 4 3.5 10.5Z', 'M6 10.5v7M10 10.5v7M14 10.5v7M18 10.5v7', 'M4.5 17.5h15M3 20.5h18']],
        'office'    => ['label' => 'Corporate Office', 'paths' => ['M4.5 21V4.5A1.5 1.5 0 0 1 6 3h8a1.5 1.5 0 0 1 1.5 1.5V21', 'M15.5 9H18a1.5 1.5 0 0 1 1.5 1.5V21', 'M3 21h18', 'M8 7h4M8 10.5h4M8 14h4']],
        'idcard'    => ['label' => 'ID Card / Service', 'paths' => ['M3 6.5A1.5 1.5 0 0 1 4.5 5h15A1.5 1.5 0 0 1 21 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5v-11Z', 'M9 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z', 'M5.5 16a3.5 3.5 0 0 1 7 0', 'M15 9.5h3.5M15 13h3.5']],
        'arrows'    => ['label' => 'Resolution Arrows', 'paths' => ['M3 8h11M10.5 4.5 14 8l-3.5 3.5', 'M21 16H10M13.5 12.5 10 16l3.5 3.5']],
        'map'       => ['label' => 'Land / Map', 'paths' => ['M9 4.5 3.5 6.5v13l5.5-2 6 2 5.5-2v-13l-5.5 2-6-2Z', 'M9 4.5v13M15 6.5v13']],
        'book'      => ['label' => 'Law Book', 'paths' => ['M4 4.5A1.5 1.5 0 0 1 5.5 3H19v15H5.5A1.5 1.5 0 0 0 4 19.5V4.5Z', 'M4 19.5A1.5 1.5 0 0 0 5.5 21H19v-3', 'M8 7.5h7M8 10.5h5']],
        'document'  => ['label' => 'Document', 'paths' => ['M14 2.5H6.5A1.5 1.5 0 0 0 5 4v16a1.5 1.5 0 0 0 1.5 1.5h11A1.5 1.5 0 0 0 19 20V7.5L14 2.5Z', 'M14 2.5V7a.5.5 0 0 0 .5.5H19', 'M8.5 12.5h7M8.5 16h4.5']],
        'chat'      => ['label' => 'Consultation', 'paths' => ['M20.5 12.5c0 4-3.8 7.2-8.5 7.2-1.1 0-2.2-.2-3.2-.5L3.5 21l1.7-4.1c-1-1.2-1.7-2.7-1.7-4.4 0-4 3.8-7.2 8.5-7.2s8.5 3.2 8.5 7.2Z', 'M9 11.5h6M9 14.5h3.5']],
        'person'    => ['label' => 'Person', 'paths' => ['M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z', 'M4.5 20.5a7.5 7.5 0 0 1 15 0']],
    ];
}

// Older icon names stored in the database, mapped to the library above
function practice_icon_key($key)
{
    $aliases = [
        'consultation' => 'chat',
        'advocacy' => 'person',
        'civil' => 'columns',
        'criminal' => 'shield',
        'documentation' => 'document',
        'resolution' => 'arrows',
    ];
    if (isset($aliases[$key])) {
        $key = $aliases[$key];
    }
    $icons = practice_icons();
    return isset($icons[$key]) ? $key : 'scales';
}

// Inline SVG markup for an icon key (falls back to the scales)
function practice_icon_svg($key)
{
    $icons = practice_icons();
    $icon = $icons[practice_icon_key($key)];
    $svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    foreach ($icon['paths'] as $d) {
        $svg .= '<path d="' . $d . '" />';
    }
    return $svg . '</svg>';
}

// URL-safe version of a title (used for form option values)
function practice_slug($text)
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'item';
}

// Sub-headings are stored one per line in practice_areas.points
function practice_points($points)
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $points)), 'strlen'));
}

// ==================== queries

// Practice areas with their category and sub-headings, in display order
// (category order, then area order). Returns [] if the database is unavailable
// so public pages still render.
function get_practice_areas($only_active = true)
{
    practice_schema_ready();
    try {
        $sql = 'SELECT a.*, c.name AS category_name, c.slug AS category_slug,
                       c.separate_section AS category_separate, c.section_title AS category_section_title
                FROM practice_areas a
                JOIN practice_categories c ON c.id = a.category_id'
            . ($only_active ? ' WHERE a.is_active = 1 AND c.is_active = 1' : '')
            . ' ORDER BY c.sort_order ASC, c.id ASC, a.sort_order ASC, a.id ASC';
        $areas = db()->query($sql)->fetchAll();
        foreach ($areas as &$area) {
            $area['items'] = practice_points($area['points']);
            $area['slug'] = practice_area_slug($area);
            $area['url'] = practice_area_url($area);
        }
        unset($area);
        return $areas;
    } catch (PDOException $ex) {
        error_log('Practice areas query failed: ' . $ex->getMessage());
        return [];
    }
}

// Categories in display order
function get_practice_categories($only_active = true)
{
    try {
        return db()->query('SELECT * FROM practice_categories'
            . ($only_active ? ' WHERE is_active = 1' : '')
            . ' ORDER BY sort_order ASC, id ASC')->fetchAll();
    } catch (PDOException $ex) {
        error_log('Practice categories query failed: ' . $ex->getMessage());
        return [];
    }
}

// Sub-headings shown on a card before "Show More"
define('PRACTICE_CARD_POINTS', 3);

function whatsapp_icon_svg()
{
    return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
        . '<path d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.5-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.6c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.4Z" />'
        . '<path d="M12 2.2A9.8 9.8 0 0 0 3.6 17l-1.4 5.1 5.2-1.4A9.8 9.8 0 1 0 12 2.2Zm0 17.8a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3A8 8 0 1 1 12 20Z" /></svg>';
}

function practice_whatsapp_url($area)
{
    return whatsapp_enquiry_url('Hello, I would like to enquire about ' . $area['title'] . '.');
}

// One practice-panel card, matching the site's existing markup.
// $show_items = false hides the sub-headings when the card has a description (home page style).
// The full list is in the "Show More" modal printed by render_practice_modals().
function render_practice_panel($area, $show_items = true)
{
    $has_desc = trim((string) $area['description']) !== '';
    $show_items = $show_items || !$has_desc;
    $wa_url = practice_whatsapp_url($area);
    ?>
    <article class="practice-panel" data-category="<?php echo e($area['category_slug']); ?>">
      <div class="practice-panel__top">
        <span class="practice-panel__icon" aria-hidden="true"><?php echo practice_icon_svg($area['icon']); ?></span>
      </div>
      <h3 class="practice-panel__title"><a href="<?php echo e($area['url']); ?>"><?php echo e($area['title']); ?></a></h3>
      <?php if ($has_desc): ?>
        <p class="practice-panel__desc"><?php echo nl2br(e($area['description'])); ?></p>
      <?php endif; ?>
      <?php if ($show_items && $area['items']): ?>
        <ul class="panel-points">
          <?php foreach (array_slice($area['items'], 0, PRACTICE_CARD_POINTS) as $item): ?>
            <li><?php echo e($item); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div class="practice-panel__actions">
        <?php if ($wa_url): ?>
          <a class="practice-panel__wa" href="<?php echo e($wa_url); ?>" target="_blank" rel="noopener"
            data-enquiry-area="<?php echo e($area['title']); ?>">
            <?php echo whatsapp_icon_svg(); ?> Enquire on WhatsApp
          </a>
        <?php endif; ?>
        <a class="practice-panel__more" href="<?php echo e($area['url']); ?>">
          View Details
          <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg>
        </a>
      </div>
    </article>
    <?php
}

// "Show More" modals for a list of areas. Print once per page, outside the grid
// (the cards use transforms, which would trap a fixed-position modal).
// The cards now link to each area's own page, so the per-area "Show More" popups are no
// longer printed (set PRACTICE_DETAIL_MODALS to true to bring them back).
define('PRACTICE_DETAIL_MODALS', false);

function render_practice_modals($areas)
{
    if (!PRACTICE_DETAIL_MODALS) {
        render_practice_enquiry_modal($areas);
        return;
    }
    foreach ($areas as $area) {
        $id = 'practiceModal' . (int) $area['id'];
        $wa_url = practice_whatsapp_url($area);
        ?>
        <div class="modal fade" id="<?php echo $id; ?>" tabindex="-1" aria-labelledby="<?php echo $id; ?>Label" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content practice-modal">
              <div class="modal-header practice-modal__header">
                <span class="practice-modal__icon" aria-hidden="true"><?php echo practice_icon_svg($area['icon']); ?></span>
                <div>
                  <p class="practice-modal__eyebrow"><?php echo e($area['category_name']); ?></p>
                  <h2 class="modal-title practice-modal__title" id="<?php echo $id; ?>Label"><?php echo e($area['title']); ?></h2>
                </div>
                <button type="button" class="practice-modal__close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
              </div>
              <div class="modal-body practice-modal__body">
                <?php if (trim((string) $area['description']) !== ''): ?>
                  <p class="practice-modal__desc"><?php echo nl2br(e($area['description'])); ?></p>
                <?php endif; ?>
                <?php if ($area['items']): ?>
                  <h3 class="practice-modal__subtitle">What this covers</h3>
                  <ul class="practice-modal__list">
                    <?php foreach ($area['items'] as $item): ?>
                      <li><?php echo e($item); ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
              <?php if ($wa_url): ?>
                <div class="modal-footer practice-modal__footer">
                  <a class="practice-modal__page" href="<?php echo e($area['url']); ?>">Read more about <?php echo e($area['title']); ?> →</a>
                  <a class="btn-adv btn-adv--sm" href="<?php echo e($wa_url); ?>" target="_blank" rel="noopener"
                    data-enquiry-area="<?php echo e($area['title']); ?>">
                    <?php echo whatsapp_icon_svg(); ?> Enquire on WhatsApp
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php
    }
    render_practice_enquiry_modal($areas);
}

// "Enquire on WhatsApp" form: name, mobile and a read-only area of interest (filled in
// from the card that was clicked). assets/js/main.js turns it into a WhatsApp message
// to the number in Site Settings.
function render_practice_enquiry_modal($areas)
{
    $number = whatsapp_number();
    if (!$areas) {
        return;
    }
    ?>
    <div class="modal fade" id="practiceEnquiryModal" tabindex="-1" aria-labelledby="practiceEnquiryTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content practice-modal">
          <div class="modal-header practice-modal__header">
            <span class="practice-modal__icon practice-modal__icon--wa" aria-hidden="true"><?php echo whatsapp_icon_svg(); ?></span>
            <div>
              <p class="practice-modal__eyebrow">Enquire on WhatsApp</p>
              <h2 class="modal-title practice-modal__title" id="practiceEnquiryTitle" data-enquiry-heading>Send an Enquiry</h2>
            </div>
            <button type="button" class="practice-modal__close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
          </div>
          <form class="practice-enquiry" data-practice-enquiry data-whatsapp="<?php echo e($number); ?>" novalidate>
            <?php echo function_exists('spam_fields_html') ? spam_fields_html() : ''; ?>
            <div class="modal-body practice-modal__body">
              <p class="practice-modal__desc">Share your details and your message will open in WhatsApp, ready to send.</p>

              <div class="field">
                <label class="field__label" for="pe-name">Full Name <span class="req">*</span></label>
                <input class="field__input" type="text" id="pe-name" name="name" autocomplete="name"
                  placeholder="Your full name" maxlength="80" required>
                <span class="field__error"></span>
              </div>

              <div class="field">
                <label class="field__label" for="pe-phone">Mobile Number <span class="req">*</span></label>
                <input class="field__input" type="tel" id="pe-phone" name="phone" autocomplete="tel" inputmode="tel"
                  placeholder="10-digit mobile number" maxlength="16" required>
                <span class="field__error"></span>
              </div>

              <div class="field">
                <label class="field__label" for="pe-area">Area of Interest</label>
                <input class="field__input field__input--locked" type="text" id="pe-area" name="area" readonly
                  aria-readonly="true" tabindex="-1">
                <span class="field__error"></span>
              </div>

              <div class="field field--captcha">
                <label class="field__label" for="pe-captcha">Security Code <span class="req">*</span></label>
                <div class="captcha">
                  <img class="captcha__img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" width="170" height="54"
                    alt="Security code — type the characters shown" data-captcha-img>
                  <button class="captcha__refresh" type="button" data-captcha-refresh aria-label="Show a new code"
                    title="Show a new code"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                      stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7" />
                    </svg></button>
                  <input class="field__input captcha__input" type="text" id="pe-captcha" name="captcha"
                    data-captcha-form="practice" autocomplete="off" autocapitalize="characters" spellcheck="false"
                    maxlength="5" placeholder="Enter code" required>
                </div>
                <span class="field__error"></span>
              </div>
            </div>
            <div class="modal-footer practice-modal__footer">
              <button class="btn-adv btn-adv--sm btn-adv--block" type="submit">
                <?php echo whatsapp_icon_svg(); ?> Continue to WhatsApp
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php
}

// ==================== practice area pages (e.g. criminal-law.php)
// Default page content lives in content/practice-areas/<slug>.html (format in its README.md);
// anything entered in admin → Practice Areas → Page content / SEO / FAQs replaces it.
define('PRACTICE_CONTENT_DIR', __DIR__ . '/../content/practice-areas');

// Adds the page columns to practice_areas once (older databases), then fills in slugs
function practice_schema_ready()
{
    static $done = false;
    if ($done || get_setting('practice_schema') === '2') {
        return $done = true;
    }
    $done = true;
    try {
        $cols = array_column(db()->query('SHOW COLUMNS FROM practice_areas')->fetchAll(), 'Field');
        $add = [
            'slug' => "ADD COLUMN `slug` varchar(120) NOT NULL DEFAULT '' AFTER `title`",
            'page_content' => 'ADD COLUMN `page_content` mediumtext NULL',
            'meta_title' => "ADD COLUMN `meta_title` varchar(120) NOT NULL DEFAULT ''",
            'meta_description' => "ADD COLUMN `meta_description` varchar(300) NOT NULL DEFAULT ''",
            'meta_keywords' => "ADD COLUMN `meta_keywords` varchar(300) NOT NULL DEFAULT ''",
            'faqs' => 'ADD COLUMN `faqs` text NULL',
            'related' => "ADD COLUMN `related` varchar(255) NOT NULL DEFAULT ''",
        ];
        $missing = array_diff_key($add, array_flip($cols));
        if ($missing) {
            db()->exec('ALTER TABLE practice_areas ' . implode(', ', $missing));
        }
        // slugs from titles, kept unique
        $used = [];
        foreach (db()->query('SELECT id, title, slug FROM practice_areas ORDER BY id')->fetchAll() as $row) {
            $slug = $row['slug'] !== '' ? $row['slug'] : practice_slugify($row['title']);
            $base = $slug;
            $n = 2;
            while (isset($used[$slug])) {
                $slug = $base . '-' . $n++;
            }
            $used[$slug] = true;
            if ($slug !== $row['slug']) {
                db()->prepare('UPDATE practice_areas SET slug = ? WHERE id = ?')->execute([$slug, $row['id']]);
            }
        }
        set_setting('practice_schema', '2');
    } catch (PDOException $ex) {
        // without the columns the pages still work from the default content files
        error_log('Practice area page columns could not be added: ' . $ex->getMessage());
    }
    return true;
}

function practice_slugify($title)
{
    $slug = strtolower(trim(preg_replace('~[^a-z0-9]+~i', '-', str_replace('&', ' ', (string) $title)), '-'));
    return $slug !== '' ? $slug : 'practice-area';
}

function practice_area_slug($area)
{
    return !empty($area['slug']) ? $area['slug'] : practice_slugify($area['title']);
}

// criminal-law.php (clean addresses) or practice-area-detail.php?area=criminal-law
function practice_area_url($area)
{
    $slug = practice_area_slug($area);
    return clean_urls_enabled() ? rawurlencode($slug) . '.php' : 'practice-area-detail.php?area=' . rawurlencode($slug);
}

function get_practice_area_by_slug($slug)
{
    foreach (get_practice_areas(true) as $area) {
        if ($area['slug'] === $slug) {
            return $area;
        }
    }
    return null;
}

function practice_area_slugs()
{
    return array_column(get_practice_areas(false), 'slug');
}

// Default content for a slug from content/practice-areas/<slug>.html: [meta array, body html]
function practice_area_defaults($slug)
{
    $file = PRACTICE_CONTENT_DIR . '/' . $slug . '.php';
    if (preg_match('/^[a-z0-9-]+$/', $slug) && is_file($file)
        && preg_match('~^\s*(?:<\?php[^?]*\?>\s*)?<!--meta\s*(\{.*?\})\s*-->\s*(.*)$~s', (string) file_get_contents($file), $m)) {
        return [json_decode($m[1], true) ?: [], $m[2]];
    }
    return [[], ''];
}

// FAQs as editable text ("Q: …" / "A: …" blocks) and back
function practice_faqs_to_text($faqs)
{
    return implode("\n\n", array_map(function ($f) { return 'Q: ' . $f['q'] . "\nA: " . $f['a']; }, (array) $faqs));
}

function practice_text_to_faqs($text)
{
    $faqs = [];
    foreach (preg_split('~\R~', (string) $text) as $line) {
        $line = trim($line);
        if (preg_match('~^Q\s*[:.\-]\s*(.+)$~i', $line, $m)) {
            $faqs[] = ['q' => $m[1], 'a' => ''];
        } elseif ($faqs && preg_match('~^A\s*[:.\-]\s*(.*)$~i', $line, $m)) {
            $faqs[count($faqs) - 1]['a'] = trim($faqs[count($faqs) - 1]['a'] . ' ' . $m[1]);
        } elseif ($faqs && $line !== '') {
            $faqs[count($faqs) - 1]['a'] = trim($faqs[count($faqs) - 1]['a'] . ' ' . $line);
        }
    }
    return array_values(array_filter($faqs, function ($f) { return $f['q'] !== '' && $f['a'] !== ''; }));
}

// Page content for an area: admin edits first, then the default file
function practice_area_page($area)
{
    [$meta, $body] = practice_area_defaults(practice_area_slug($area));
    $db_faqs = json_decode((string) ($area['faqs'] ?? ''), true);
    $faqs = is_array($db_faqs) && $db_faqs ? $db_faqs : (array) ($meta['faqs'] ?? []);
    $faqs = array_values(array_filter($faqs, function ($f) { return is_array($f) && !empty($f['q']) && !empty($f['a']); }));
    $keywords = trim((string) ($area['meta_keywords'] ?? '')) !== ''
        ? array_map('trim', explode(',', $area['meta_keywords']))
        : (array) ($meta['keywords'] ?? []);
    $related = trim((string) ($area['related'] ?? '')) !== ''
        ? array_filter(array_map('trim', explode(',', $area['related'])))
        : (array) ($meta['related'] ?? []);
    $custom = trim(strip_tags((string) ($area['page_content'] ?? ''))) !== '';
    return [
        'body' => $custom ? sanitize_rich_html($area['page_content']) : (function_exists('blog_clean_html') ? blog_clean_html($body) : $body),
        'custom' => $custom,
        'meta_title' => trim((string) ($area['meta_title'] ?? '')) ?: (string) ($meta['meta_title'] ?? ($area['title'] . ' – Legal Advice & Representation')),
        'meta_description' => trim((string) ($area['meta_description'] ?? '')) ?: (string) ($meta['meta_description'] ?? $area['description']),
        'keywords' => array_values(array_filter($keywords, 'is_string')),
        'faqs' => $faqs,
        'related' => array_values($related),
    ];
}
