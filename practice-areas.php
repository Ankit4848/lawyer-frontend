<?php
$page_title = "Adv. Jay A. Tamakuwala";
$page_description = "Practice areas — legal consultation, client advocacy, civil law matters, criminal law defence, legal documentation and notices, and dispute resolution.";
include 'include/header.php';
require_once 'include/practice-data.php';

// Practice areas and categories are managed from admin/practice-areas.php
$areas = get_practice_areas();

// Categories marked "separate section" get their own block under the main grid
// (e.g. "Additional Practice Areas"); the rest share the main grid and its filter.
$main_areas = [];
$separate_groups = [];
$filter_categories = [];
foreach ($areas as $area) {
    if ((int) $area['category_separate'] === 1) {
        if (!isset($separate_groups[$area['category_id']])) {
            $title = trim($area['category_section_title']) !== '' ? $area['category_section_title'] : $area['category_name'];
            $separate_groups[$area['category_id']] = ['title' => $title, 'areas' => []];
        }
        $separate_groups[$area['category_id']]['areas'][] = $area;
    } else {
        $main_areas[] = $area;
        $filter_categories[$area['category_slug']] = $area['category_name'];
    }
}

$count_words = ['Zero', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen', 'Twenty'];
$area_count = isset($count_words[count($areas)]) ? $count_words[count($areas)] : count($areas);
?>
<main id="main">

  <?php render_custom_sections('practice', 0); ?>

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="m14.5 3.2 6.3 6.3M17.6 2 22 6.4M11.4 6.3l4.3 4.3M13.1 8 5.5 15.6M3 21h9M4.2 18.4h6.6" />
      </svg></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li aria-current="page">Practice Areas</li>
        </ol>
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('practice.001'); ?><br><em><?php echo cms('practice.002'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo $area_count; ?> <?php echo cms('practice.003'); ?><?php echo count($areas) === 1 ? '' : 's'; ?> <?php echo cms('practice.004'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('practice', 1); ?>


  <section class="section practice surface-dark has-grain" aria-labelledby="areasTitle">
    <div class="motif motif--bl" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
        <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
        <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
      </svg></div>
    <div class="shell">

      <h2 class="sr-only" id="areasTitle">All practice areas</h2>

      <?php if ($filter_categories): ?>
        <div class="filter-bar" role="group" aria-label="Filter practice areas" data-reveal>
          <button class="filter-btn is-active" type="button" data-filter="all" aria-pressed="true">All Areas</button>
          <?php foreach ($filter_categories as $slug => $name): ?>
            <button class="filter-btn" type="button" data-filter="<?php echo e($slug); ?>" aria-pressed="false"><?php echo e($name); ?></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($areas): ?>
        <?php if ($main_areas): ?>
          <div class="practice__grid" data-reveal-group data-filter-group>
            <?php foreach ($main_areas as $area) {
              render_practice_panel($area);
            } ?>
          </div>
        <?php endif; ?>

        <?php foreach ($separate_groups as $group): /* categories set to "separate section" in admin */ ?>
          <div class="practice__extra" data-filter-group>
            <p class="t-eyebrow practice__extra-title" data-reveal><span class="eyebrow-mark" aria-hidden="true"></span>
              <?php echo e($group['title']); ?></p>
            <div class="practice__grid" data-reveal-group>
              <?php foreach ($group['areas'] as $area) {
                render_practice_panel($area);
              } ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="t-lead" data-reveal><?php echo cms('practice.005'); ?>
          <a href="contact.php"><?php echo cms('practice.006'); ?></a> <?php echo cms('practice.007'); ?></p>
      <?php endif; ?>

    </div>
  </section>

  <?php render_custom_sections('practice', 2); ?>

  <!-- FEATURED -->
  <section class="section featured surface-light" aria-labelledby="featTitle">
    <div class="shell">
      <div class="featured__grid">
        <div class="featured__copy" data-reveal="left">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('practice.008'); ?></p>
          <h2 class="t-h2" id="featTitle"><?php echo cms('practice.009'); ?><br><em><?php echo cms('practice.010'); ?></em></h2>
          <span class="justice-line" aria-hidden="true"></span>
          <p class="t-lead">
            <?php echo cms('practice.011'); ?>
          </p>
          <ol class="featured__points">
            <li class="featured__point"><span class="featured__point-num" aria-hidden="true">01</span>
              <div>
                <h4><?php echo cms('practice.012'); ?></h4>
                <p><?php echo cms('practice.013'); ?></p>
              </div>
            </li>
            <li class="featured__point"><span class="featured__point-num" aria-hidden="true">02</span>
              <div>
                <h4><?php echo cms('practice.014'); ?></h4>
                <p><?php echo cms('practice.015'); ?></p>
              </div>
            </li>
            <li class="featured__point"><span class="featured__point-num" aria-hidden="true">03</span>
              <div>
                <h4><?php echo cms('practice.016'); ?></h4>
                <p><?php echo cms('practice.017'); ?></p>
              </div>
            </li>
          </ol>
          <a class="btn-adv btn-adv--outline-dark" href="contact.php"><?php echo cms('practice.018'); ?> <svg class="btn-arrow"
              viewBox="0 0 15 9" fill="none" aria-hidden="true">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg></a>
        </div>

        <div class="featured__media-container" data-reveal="right">
          <div class="featured__media">
            <img loading="lazy" decoding="async" src="<?php echo cms_img('practice.019'); ?>"
              alt="Gavel, scales of justice and law books on an advocate's desk" data-ph>
            <div class="img-ph" aria-hidden="true">
              <span class="img-ph__mark"><svg viewBox="0 0 24 24" width="64" height="64" fill="none"
                  stroke="currentColor" stroke-width="0.9" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 4v16M7.5 20h9M3.5 7.5h17" />
                  <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
                  <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
                </svg></span>
              <span class="img-ph__cap">main-img / img-3.webp</span>
            </div>
            <span class="featured__media-frame" aria-hidden="true"></span>
          </div>
          <div class="featured__badge">
            <strong><?php echo cms('practice.020'); ?></strong>
            <span><?php echo cms('practice.021'); ?></span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php render_custom_sections('practice', 3); ?>


  <?php include 'include/cta-band.php'; ?>

  <?php render_custom_sections('practice', 4); ?>

  <?php render_practice_modals($areas); ?>

</main>
<?php include 'include/footer.php'; ?>
