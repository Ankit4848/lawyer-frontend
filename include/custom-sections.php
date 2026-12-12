<?php
// ==================== sections added from admin → Page Content → "+ Add Section"
// Page templates call render_custom_sections('home', 3) after their 3rd section;
// position 0 is the top of the page. Where each position sits is listed in
// include/section-anchors.php.
require_once __DIR__ . '/site.php';

function custom_section_layouts()
{
    return [
        'text' => ['Text', 'A heading with paragraphs, lists and links'],
        'text_image' => ['Text + Image', 'A photo on one side and text on the other'],
        'points' => ['Points / Cards', 'Short points in a row, each with a title and a line of text'],
        'cta' => ['Call to Action', 'A banner with a heading, a sentence and a button'],
        'quote' => ['Quote', 'A large quote or message, with an optional name'],
    ];
}

function custom_section_backgrounds()
{
    return ['white' => 'White', 'light' => 'Light (cream)', 'dark' => 'Dark (navy)'];
}

// Named positions of a page: [0 => 'Top of the page', 1 => 'After “Hero”', ...]
function section_anchors($page_key)
{
    static $anchors = null;
    if ($anchors === null) {
        $file = __DIR__ . '/section-anchors.php';
        $anchors = is_file($file) ? require $file : [];
    }
    return isset($anchors[$page_key]) ? $anchors[$page_key] : [];
}

// All sections of a page (active only unless $all), grouped by position
function get_custom_sections($page_key, $all = false)
{
    static $cache = [];
    $cache_key = $page_key . ($all ? ':all' : '');
    if (!isset($cache[$cache_key])) {
        $cache[$cache_key] = [];
        try {
            $stmt = db()->prepare('SELECT * FROM page_sections WHERE page_key = ?' . ($all ? '' : ' AND is_active = 1') . ' ORDER BY position, sort_order, id');
            $stmt->execute([$page_key]);
            foreach ($stmt->fetchAll() as $row) {
                $cache[$cache_key][(int) $row['position']][] = $row;
            }
        } catch (PDOException $ex) {
            error_log('Custom sections query failed: ' . $ex->getMessage());
        }
    }
    return $cache[$cache_key];
}

// "Title | Description" lines -> [['title' => ..., 'text' => ...], ...]
function custom_section_items($items)
{
    $out = [];
    foreach (preg_split('/\R/', (string) $items) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line, 2));
        $out[] = ['title' => $parts[0], 'text' => isset($parts[1]) ? $parts[1] : ''];
    }
    return $out;
}

function render_custom_sections($page_key, $position)
{
    $sections = get_custom_sections($page_key);
    if (empty($sections[$position])) {
        return;
    }
    foreach ($sections[$position] as $section) {
        render_custom_section($section);
    }
}

function render_custom_section($s)
{
    $bg = ['white' => 'surface-white', 'light' => 'surface-light', 'dark' => 'surface-dark has-grain'];
    $surface = isset($bg[$s['background']]) ? $bg[$s['background']] : 'surface-white';
    $dark = $s['background'] === 'dark';
    $id = 'cs-' . (int) $s['id'];
    $has_head = $s['eyebrow'] !== '' || $s['heading'] !== '';
    $head = function ($center) use ($s, $id) {
        ?>
        <div class="sec-head<?php echo $center ? ' sec-head--center' : ''; ?>" data-reveal>
          <?php if ($s['eyebrow'] !== ''): ?>
            <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo e($s['eyebrow']); ?></p>
          <?php endif; ?>
          <?php if ($s['heading'] !== '' || $s['heading_highlight'] !== ''): ?>
            <h2 class="t-h2" id="<?php echo $id; ?>-title"><?php echo e($s['heading']); ?><?php if ($s['heading_highlight'] !== ''): ?> <em><?php echo e($s['heading_highlight']); ?></em><?php endif; ?></h2>
          <?php endif; ?>
          <span class="justice-line<?php echo $center ? ' justice-line--center' : ''; ?>" aria-hidden="true"></span>
        </div>
        <?php
    };
    $button = function ($style) use ($s) {
        if ($s['button_label'] === '' || $s['button_url'] === '') {
            return;
        }
        $external = preg_match('~^https?://~i', $s['button_url']);
        ?>
        <a class="btn-adv <?php echo $style; ?>" href="<?php echo e($s['button_url']); ?>"<?php echo $external ? ' target="_blank" rel="noopener"' : ''; ?>>
          <?php echo e($s['button_label']); ?>
          <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg>
        </a>
        <?php
    };
    ?>
  <section class="section <?php echo $surface; ?> cs cs--<?php echo e($s['layout']); ?>" id="<?php echo $id; ?>"<?php echo $has_head ? ' aria-labelledby="' . $id . '-title"' : ''; ?>>
    <?php if ($s['layout'] === 'text_image'): ?>
      <div class="shell">
        <div class="cs-split<?php echo $s['image_side'] === 'left' ? ' cs-split--image-left' : ''; ?>">
          <div class="cs-split__text" data-reveal>
            <?php if ($has_head) $head(false); ?>
            <?php if (trim(strip_tags($s['body'])) !== ''): ?>
              <div class="prose<?php echo $dark ? ' prose--light' : ''; ?>"><?php echo sanitize_rich_html($s['body']); ?></div>
            <?php endif; ?>
            <?php if ($s['button_label'] !== ''): ?><div class="cs-actions"><?php $button($dark ? 'btn-adv--ghost' : 'btn-adv--outline-dark'); ?></div><?php endif; ?>
          </div>
          <?php if ($s['image'] !== ''): ?>
            <div class="cs-split__media" data-reveal>
              <img src="<?php echo e($s['image']); ?>" alt="<?php echo e($s['heading']); ?>" loading="lazy">
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php elseif ($s['layout'] === 'points'): ?>
      <div class="shell">
        <?php if ($has_head) $head(true); ?>
        <?php if (trim(strip_tags($s['body'])) !== ''): ?>
          <div class="prose cs-intro<?php echo $dark ? ' prose--light' : ''; ?>" data-reveal><?php echo sanitize_rich_html($s['body']); ?></div>
        <?php endif; ?>
        <?php $items = custom_section_items($s['items']); ?>
        <?php if ($items): ?>
          <div class="trust-grid<?php echo $dark ? '' : ' trust-grid--light'; ?> cs-points cs-points--<?php echo min(count($items), 4); ?>" data-reveal-group>
            <?php foreach ($items as $item): ?>
              <div class="trust-grid__item">
                <span class="trust-grid__icon" aria-hidden="true"><?php echo practice_icon_svg($s['icon']); ?></span>
                <h3 class="trust-grid__label"><?php echo e($item['title']); ?></h3>
                <?php if ($item['text'] !== ''): ?><p class="trust-grid__desc"><?php echo e($item['text']); ?></p><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($s['button_label'] !== ''): ?><div class="cs-actions cs-actions--center" data-reveal><?php $button($dark ? 'btn-adv--ghost' : 'btn-adv--outline-dark'); ?></div><?php endif; ?>
      </div>
    <?php elseif ($s['layout'] === 'cta'): ?>
      <div class="shell shell--narrow cs-cta" data-reveal>
        <?php if ($has_head) $head(true); ?>
        <?php if (trim(strip_tags($s['body'])) !== ''): ?>
          <div class="prose cs-cta__text<?php echo $dark ? ' prose--light' : ''; ?>"><?php echo sanitize_rich_html($s['body']); ?></div>
        <?php endif; ?>
        <?php if ($s['button_label'] !== ''): ?><div class="cs-actions cs-actions--center"><?php $button(''); ?></div><?php endif; ?>
      </div>
    <?php elseif ($s['layout'] === 'quote'): ?>
      <div class="shell shell--narrow" data-reveal>
        <?php if ($s['eyebrow'] !== ''): ?>
          <p class="t-eyebrow t-eyebrow--center"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo e($s['eyebrow']); ?></p>
        <?php endif; ?>
        <figure class="cs-quote">
          <blockquote id="<?php echo $id; ?>-title"><?php echo nl2br(e(trim(strip_tags(str_replace(['</p>', '<br>'], "\n", $s['body']))))); ?></blockquote>
          <?php if ($s['heading'] !== ''): ?>
            <figcaption>— <?php echo e($s['heading']); ?><?php if ($s['heading_highlight'] !== ''): ?>, <span><?php echo e($s['heading_highlight']); ?></span><?php endif; ?></figcaption>
          <?php endif; ?>
        </figure>
      </div>
    <?php else: /* text */ ?>
      <div class="shell shell--narrow">
        <?php if ($has_head) $head(false); ?>
        <?php if (trim(strip_tags($s['body'])) !== ''): ?>
          <div class="prose<?php echo $dark ? ' prose--light' : ''; ?>" data-reveal><?php echo sanitize_rich_html($s['body']); ?></div>
        <?php endif; ?>
        <?php if ($s['button_label'] !== ''): ?><div class="cs-actions" data-reveal><?php $button($dark ? 'btn-adv--ghost' : 'btn-adv--outline-dark'); ?></div><?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
    <?php
}
