<?php
$page_title = "Advocate Jay A. Tamakuwala";
$page_description = "Legal expertise, trusted advocacy and justice with integrity. Advocate and legal consultant offering civil law, criminal defence, legal documentation, notices and dispute resolution for individuals and businesses.";
include 'include/header.php';
require_once 'include/practice-data.php';
require_once 'include/blog.php';

// Practice areas are managed from admin/practice-areas.php
$all_practice_areas = get_practice_areas();
?>
<main id="main">

  <?php render_custom_sections('home', 0); ?>

  <!-- ==================================================================
     01 · HERO
     ================================================================== -->
  <section class="hero" aria-labelledby="heroTitle">

    <div class="hero__mobile-portrait">
      <div class="hero__mobile-frame">
        <img fetchpriority="high" decoding="async" src="<?php echo cms_img('home.001'); ?>" alt="Adv. Jay A. Tamakuwala, Advocate and Legal Consultant" data-ph>
        <div class="about__img-ph">
          <span class="img-ph__mark">JT</span>
          <span class="img-ph__cap">main-img / img-1.webp</span>
        </div>
        <span class="hero__mobile-outline"></span>
        <div class="hero__mobile-plate">
          <p class="hero__plate-name"><?php echo cms('home.002'); ?></p>
          <p class="hero__plate-name"><?php echo cms('home.019'); ?></p>
          <p class="hero__plate-role"><?php echo cms('home.003'); ?></p>
        </div>
      </div>
    </div>

    <div class="hero__grid">

      <!-- LEFT · content -->
      <div class="hero__content">

        <p class="hero__eyebrow">
          <?php echo cms('home.004'); ?> <span class="dot"></span> <?php echo cms('home.005'); ?>
        </p>

        <h1 class="hero__title" id="heroTitle">
          <span class="ln-1"><?php echo cms('home.006'); ?></span>
          <span class="ln-2"><?php echo cms('home.007'); ?></span>
          <span class="ln-3"><?php echo cms('home.008'); ?></span>
        </h1>

        <span class="hero__rule"></span>

        <p class="hero__text">
          <?php echo cms('home.009'); ?>
        </p>

        <div class="hero__actions">
          <a class="btn-adv" href="contact.php">
            <?php echo cms('home.010'); ?>
            <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg>
          </a>
          <a class="btn-adv btn-adv--ghost" href="practice-areas.php">
            <?php echo cms('home.011'); ?>
            <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg>
          </a>
        </div>

        <ul class="hero__trust" aria-label="Areas of legal focus">
          <li class="hero__trust-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path
                d="M20.5 12.5c0 4-3.8 7.2-8.5 7.2-1.1 0-2.2-.2-3.2-.5L3.5 21l1.7-4.1c-1-1.2-1.7-2.7-1.7-4.4 0-4 3.8-7.2 8.5-7.2s8.5 3.2 8.5 7.2Z" />
              <path d="M9 11.5h6M9 14.5h3.5" />
            </svg>
            <?php echo cms('home.012'); ?>
          </li>
          <li class="hero__trust-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
              <path d="M4.5 20.5a7.5 7.5 0 0 1 15 0" />
            </svg>
            <?php echo cms('home.013'); ?>
          </li>
          <li class="hero__trust-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M3 9.5 12 4l9 5.5" />
              <path d="M5 9.5V19M9.5 9.5V19M14.5 9.5V19M19 9.5V19" />
              <path d="M3 19h18" />
            </svg>
            <?php echo cms('home.014'); ?>
          </li>
          <li class="hero__trust-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M3 8h11M10.5 4.5 14 8l-3.5 3.5" />
              <path d="M21 16H10M13.5 12.5 10 16l3.5 3.5" />
            </svg>
            <?php echo cms('home.015'); ?>
          </li>
        </ul>

      </div>

      <div class="hero__visual">
        <div class="hero__visual-motif">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.5" stroke-linecap="round"
            stroke-linejoin="round">
            <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
            <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
            <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
          </svg>
        </div>

        <div class="hero__portrait">
          <img loading="lazy" decoding="async" src="<?php echo cms_img('home.016'); ?>" alt="Adv. Jay A. Tamakuwala, Advocate and Legal Consultant"
            data-ph>
          <div class="img-ph">
            <span class="img-ph__mark">JT</span>
            <span class="img-ph__cap">main-img / img-1.webp</span>
          </div>
        </div>

        <!-- Signature curved gold frame — drawn entirely in CSS -->
        <span class="hero__frame"></span>

        <span class="hero__stamp"><?php echo cms('home.017'); ?></span>

        <div class="hero__plate">
          <p class="hero__plate-name"><?php echo cms('home.018'); ?></p>
          <p class="hero__plate-name"><?php echo cms('home.019'); ?></p>
          <p class="hero__plate-role"><?php echo cms('home.020'); ?></p>
        </div>
      </div>

    </div>

    <a class="hero__cue" href="#trust" aria-label="Scroll to next section">
      <?php echo cms('home.021'); ?>
      <span class="hero__cue-track"></span>
    </a>

  </section>

  <?php render_custom_sections('home', 1); ?>

  <!-- ==================================================================
     02 · TRUST STRIP
     ================================================================== -->
  <section class="trust-strip has-grain" id="trust" aria-labelledby="trustTitle">
    <div class="shell">

      <div class="trust-strip__head" data-reveal="fade">
        <h2 class="trust-strip__title" id="trustTitle">
          <?php echo cms('home.022'); ?> <em><?php echo cms('home.023'); ?></em>
        </h2>
        <span class="justice-line justice-line--center"></span>
      </div>

      <div class="trust-grid" data-reveal-group>
        <div class="trust-grid__item">
          <span class="trust-grid__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M12 4v16M7.5 20h9M3.5 7.5h17" />
              <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
              <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
            </svg>
          </span>
          <h3 class="trust-grid__label"><?php echo cms('home.024'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('home.025'); ?></p>
        </div>

        <div class="trust-grid__item">
          <span class="trust-grid__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
              <path d="M4.5 20.5a7.5 7.5 0 0 1 15 0" />
            </svg>
          </span>
          <h3 class="trust-grid__label"><?php echo cms('home.026'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('home.027'); ?></p>
        </div>

        <div class="trust-grid__item">
          <span class="trust-grid__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M12 2.5 4.5 5.5v6c0 4.5 3.2 8.4 7.5 10 4.3-1.6 7.5-5.5 7.5-10v-6L12 2.5Z" />
              <path d="m8.8 11.8 2.2 2.2 4.2-4.2" />
            </svg>
          </span>
          <h3 class="trust-grid__label"><?php echo cms('home.028'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('home.029'); ?></p>
        </div>

        <div class="trust-grid__item">
          <span class="trust-grid__icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"
              stroke-linejoin="round">
              <rect x="4.5" y="10.5" width="15" height="10" rx="1.5" />
              <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5" />
            </svg>
          </span>
          <h3 class="trust-grid__label"><?php echo cms('home.030'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('home.031'); ?></p>
        </div>
      </div>

    </div>
  </section>

  <?php render_custom_sections('home', 2); ?>

  <!-- ==================================================================
     03 · ABOUT THE ADVOCATE
     ================================================================== -->
  <section class="section about surface-white" id="about" aria-labelledby="aboutTitle">
    <div class="shell">
      <div class="about__grid">

        <!-- portrait -->
        <div class="about__media" data-reveal="left">
          <span class="about__outline"></span>
          <div class="about__frame">
            <img loading="lazy" decoding="async" src="<?php echo cms_img('home.032'); ?>" alt="Adv. Jay A. Tamakuwala at the office chambers" data-ph>
            <div class="about__img-ph">
              <span class="img-ph__mark">JT</span>
              <span class="img-ph__cap">main-img / img-2.JPG</span>
            </div>
          </div>
          <span class="about__tag"><?php echo cms('home.033'); ?></span>

          <div class="about__stat">
            <span class="about__stat-num"><span data-count="<?php echo cms_num('home.034'); ?>">0</span><sup>+</sup></span>
            <span class="about__stat-label"><?php echo cms('home.035'); ?></span>
          </div>
        </div>

        <!-- copy -->
        <div class="about__body" data-reveal="right">

          <h2 class="t-h2" id="aboutTitle">
            <?php echo cms('home.036'); ?><br>
            <?php echo cms('home.037'); ?> <em><?php echo cms('home.038'); ?></em>
          </h2>

          <span class="justice-line"></span>

          <p class="about__intro">
            <?php echo cms('home.039'); ?>

          </p>

          <p class="t-body u-muted">
            <?php echo cms('home.040'); ?>
          </p>

          <p class="t-body u-muted">
            <?php echo cms('home.041'); ?>
          </p>

          <blockquote class="about__quote">
            <p><?php echo cms('home.042'); ?></p>
            <cite><?php echo cms('home.043'); ?></cite>
          </blockquote>


        </div>
      </div>


      <div class="about__pillars">
        <div class="about__pillar">
          <h4>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="m5 12.5 5 5 9-11" />
            </svg>
            <?php echo cms('home.044'); ?>
          </h4>
          <p><?php echo cms('home.045'); ?></p>
        </div>
        <div class="about__pillar">
          <h4>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="m5 12.5 5 5 9-11" />
            </svg>
            <?php echo cms('home.046'); ?>
          </h4>
          <p><?php echo cms('home.047'); ?></p>
        </div>
        <div class="about__pillar">
          <h4>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="m5 12.5 5 5 9-11" />
            </svg>
            <?php echo cms('home.048'); ?>
          </h4>
          <p><?php echo cms('home.049'); ?></p>
        </div>
        <div class="about__pillar">
          <h4>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="m5 12.5 5 5 9-11" />
            </svg>
            <?php echo cms('home.050'); ?>
          </h4>
          <p><?php echo cms('home.051'); ?></p>
        </div>
      </div>

      <a class="btn-adv btn-adv--outline-dark" href="about.php">
        <?php echo cms('home.052'); ?>
        <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
          <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
        </svg>
      </a>

    </div>
  </section>

  <?php render_custom_sections('home', 3); ?>

  <!-- ==================================================================
     04 · PRACTICE AREAS
     ================================================================== -->
  <section class="section practice surface-dark has-grain" id="practice-areas" aria-labelledby="practiceTitle">
    <div class="motif motif--tr">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.4" stroke-linecap="round"
        stroke-linejoin="round">
        <path d="m14.5 3.2 6.3 6.3M17.6 2 22 6.4M11.4 6.3l4.3 4.3M13.1 8 5.5 15.6M3 21h9M4.2 18.4h6.6" />
      </svg>
    </div>

    <div class="shell">

      <div class="sec-head-split">
        <div class="sec-head" data-reveal>
          <h2 class="t-h2" id="practiceTitle"><?php echo cms('home.053'); ?><br><?php echo cms('home.054'); ?></h2>
          <span class="justice-line"></span>
        </div>
        <div class="sec-head-split__aside" data-reveal data-reveal-delay="0.12">
          <p class="t-lead">
            <?php echo cms('home.055'); ?>
          </p>
        </div>
      </div>

      <div class="practice__grid" data-reveal-group>
        <?php
        // home page: one area from each category (up to 6); the full list is on practice-areas.php
        $home_areas = [];
        foreach ($all_practice_areas as $area) {
            if (!isset($home_areas[$area['category_id']]) && count($home_areas) < 6) {
                $home_areas[$area['category_id']] = $area;
            }
        }
        foreach ($all_practice_areas as $area) {
            if (count($home_areas) >= 6) break;
            if (!in_array($area, $home_areas, true)) $home_areas[] = $area;
        }
        foreach ($home_areas as $area) {
            render_practice_panel($area, false);
        } ?>
      </div>

      <div class="u-mt-56" data-reveal>
        <a class="btn-adv btn-adv--ghost" href="practice-areas.php">
          <?php echo cms('home.056'); ?><?php if (count($all_practice_areas) > count($home_areas)): ?> (<?php echo count($all_practice_areas); ?>)<?php endif; ?>
          <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg>
        </a>
      </div>

    </div>
  </section>

  <?php render_custom_sections('home', 4); ?>

  <!-- ==================================================================
     05 · FEATURED PRACTICE AREA
     ================================================================== -->
  <section class="section featured surface-light" aria-labelledby="featuredTitle">
    <div class="shell">
      <div class="featured__grid">

        <div class="featured__copy" data-reveal="left">
          <p class="t-eyebrow"><span class="eyebrow-mark"></span> <?php echo cms('home.057'); ?></p>
          <h2 class="t-h2" id="featuredTitle">
            <?php echo cms('home.058'); ?><br>
            <em><?php echo cms('home.059'); ?></em>
          </h2>
          <span class="justice-line"></span>

          <p class="t-lead">
            <?php echo cms('home.060'); ?>
          </p>

          <ol class="featured__points">
            <li class="featured__point">
              <span class="featured__point-num">01</span>
              <div>
                <h4><?php echo cms('home.061'); ?></h4>
                <p><?php echo cms('home.062'); ?></p>
              </div>
            </li>
            <li class="featured__point">
              <span class="featured__point-num">02</span>
              <div>
                <h4><?php echo cms('home.063'); ?></h4>
                <p><?php echo cms('home.064'); ?></p>
              </div>
            </li>
            <li class="featured__point">
              <span class="featured__point-num">03</span>
              <div>
                <h4><?php echo cms('home.065'); ?></h4>
                <p><?php echo cms('home.066'); ?></p>
              </div>
            </li>
          </ol>

          <a class="btn-adv btn-adv--outline-dark" href="practice-areas.php">
            <?php echo cms('home.067'); ?>
            <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg>
          </a>
        </div>

        <div class="featured__media-container" data-reveal="right">
          <div class="featured__media">
            <img loading="lazy" decoding="async" src="<?php echo cms_img('home.068'); ?>"
              alt="Gavel, scales of justice and law books on an advocate's desk" data-ph>
            <div class="img-ph">
              <span class="img-ph__mark">
                <svg viewBox="0 0 24 24" width="64" height="64" fill="none" stroke="currentColor" stroke-width="0.9"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 4v16M7.5 20h9M3.5 7.5h17" />
                  <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
                  <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
                </svg>
              </span>
              <span class="img-ph__cap">main-img / img-3.webp</span>
            </div>
            <span class="featured__media-frame"></span>
          </div>
          <div class="featured__badge">
            <strong><?php echo cms('home.069'); ?></strong>
            <span><?php echo cms('home.070'); ?></span>
          </div>
        </div>

      </div>
    </div>
  </section>

  <?php render_custom_sections('home', 5); ?>

  <!-- ==================================================================
     06 · LEGAL AWARENESS
     ================================================================== -->
  <section class="section awareness surface-white" id="legal-awareness" aria-labelledby="awarenessTitle">
    <div class="shell">

      <div class="sec-head-split">
        <div class="sec-head" data-reveal>
          <p class="t-eyebrow"><span class="eyebrow-mark"></span> <?php echo cms('home.071'); ?></p>
          <h2 class="t-h2" id="awarenessTitle"><?php echo cms('home.072'); ?><br><?php echo cms('home.073'); ?></h2>
          <span class="justice-line"></span>
        </div>
        <div class="sec-head-split__aside" data-reveal data-reveal-delay="0.12">
          <p class="t-lead">
            <span class="gu" lang="gu"><?php echo cms('home.074'); ?></span> <?php echo cms('home.075'); ?>
          </p>
        </div>
      </div>

      <?php
      // featured guides from the Legal Awareness library (one per area of law)
      $home_guides = array_slice(array_values(array_filter(blog_posts(), function ($p) { return $p['featured']; })), 0, 6);
      ?>
      <div class="blog-grid home-guides" data-reveal-group>
        <?php foreach ($home_guides as $p) {
            echo blog_card_html($p);
        } ?>
      </div>

      <div class="u-mt-56" data-reveal>
        <a class="btn-adv btn-adv--outline-dark" href="legal-awareness.php">
          <?php echo cms('home.076'); ?>
          <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg>
        </a>
      </div>

    </div>
  </section>

  <?php render_custom_sections('home', 6); ?>

  <!-- ==================================================================
     07 · FEATURED AWARENESS BANNER
     ================================================================== -->
  <section class="section aw-banner has-grain" aria-labelledby="awBannerTitle">
    <div class="shell">

      <div class="aw-banner__top">

        <div data-reveal="left">
          <p class="t-eyebrow"><span class="eyebrow-mark"></span> <?php echo cms('home.077'); ?></p>
          <h2 class="aw-banner__title" id="awBannerTitle">
            <?php echo cms('home.078'); ?><br>
            <?php echo cms('home.079'); ?><br>
            <em><?php echo cms('home.080'); ?></em>
          </h2>
          <span class="justice-line"></span>
          <p class="aw-banner__text">
            <?php echo cms('home.081'); ?>
          </p>
          <a class="btn-adv" href="article-divorce-mistakes.php">
            <?php echo cms('home.082'); ?>
            <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg>
          </a>
        </div>

        <div class="aw-banner__visual" data-reveal="scale">
          <span class="aw-banner__visual-ring"></span>
          <span class="aw-banner__visual-ring"></span>
          <span class="aw-banner__visual-ring"></span>
          <div class="aw-banner__visual-core">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.7" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
              <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
              <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
            </svg>
          </div>
        </div>

      </div>

      <ol class="aw-points" data-reveal-group>
        <li class="aw-point">
          <span class="aw-point__num">01</span>
          <h3 class="aw-point__title"><?php echo cms('home.083'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('home.084'); ?></p>
        </li>
        <li class="aw-point">
          <span class="aw-point__num">02</span>
          <h3 class="aw-point__title"><?php echo cms('home.085'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('home.086'); ?></p>
        </li>
        <li class="aw-point">
          <span class="aw-point__num">03</span>
          <h3 class="aw-point__title"><?php echo cms('home.087'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('home.088'); ?>
          </p>
        </li>
        <li class="aw-point">
          <span class="aw-point__num">04</span>
          <h3 class="aw-point__title"> <?php echo cms('home.089'); ?>
          </h3>
          <p class="aw-point__desc"><?php echo cms('home.090'); ?></p>
        </li>
        <li class="aw-point">
          <span class="aw-point__num">05</span>
          <h3 class="aw-point__title"><?php echo cms('home.091'); ?>
          </h3>
          <p class="aw-point__desc"><?php echo cms('home.092'); ?>
          </p>
        </li>
      </ol>

      <div class="aw-banner__foot" data-reveal>
        <p class="aw-banner__disclaimer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
            stroke-linejoin="round">
            <circle cx="12" cy="12" r="9.2" />
            <path d="M12 8.2v4.6M12 16h.01" />
          </svg>
          <?php echo cms('home.093'); ?>
        </p>
        <a class="btn-adv btn-adv--ghost" href="contact.php">
          <?php echo cms('home.094'); ?>
          <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg>
        </a>
      </div>

    </div>
  </section>

  <?php render_custom_sections('home', 7); ?>

  <!-- ==================================================================
     08 · WHY CHOOSE US
     ================================================================== -->
  <section class="section why surface-dark has-grain" aria-labelledby="whyTitle">
    <div class="motif motif--bl">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.4" stroke-linecap="round"
        stroke-linejoin="round">
        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H19v15H5.5A1.5 1.5 0 0 0 4 19.5V4.5Z" />
        <path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H19v-3" />
        <path d="M8 7.5h7M8 10.5h5" />
      </svg>
    </div>

    <div class="shell">

      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark"></span> <?php echo cms('home.095'); ?></p>
        <h2 class="t-h2" id="whyTitle"><?php echo cms('home.096'); ?><br><?php echo cms('home.097'); ?></h2>
        <span class="justice-line justice-line--center"></span>
      </div>

      <div class="why__grid" data-reveal-group>

        <article class="why-block">
          <span class="why-block__num">01</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('home.098'); ?></h3>
            <span class="why-block__rule"></span>
            <p class="why-block__desc">
              <?php echo cms('home.099'); ?>
            </p>
          </div>
        </article>

        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">02</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('home.100'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('home.101'); ?>
            </p>
          </div>
        </article>

        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">03</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('home.102'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('home.103'); ?>
            </p>
          </div>
        </article>

        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">04</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('home.104'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('home.105'); ?>
            </p>
          </div>
        </article>

      </div>

      <!-- confidentiality commitment: five numbered points -->
      <div class="pledge" data-reveal aria-labelledby="pledgeTitle">
        <div class="pledge__intro">
          <div class="pledge__badge">
            <span class="pledge__badge-num"><span data-count="<?php echo cms_num('home.153'); ?>">0</span><small>%</small></span>
            <span class="pledge__badge-label"><?php echo cms('home.154'); ?></span>
          </div>
          <p class="t-eyebrow pledge__eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('home.155'); ?></p>
          <h3 class="pledge__title" id="pledgeTitle"><?php echo cms('home.156'); ?></h3>
          <p class="pledge__lead"><?php echo cms('home.157'); ?></p>
        </div>
        <ol class="pledge__list">
          <li class="pledge-item">
            <span class="pledge-item__num" aria-hidden="true">1</span>
            <div class="pledge-item__body">
              <h4 class="pledge-item__title"><?php echo cms('home.158'); ?></h4>
              <p class="pledge-item__desc"><?php echo cms('home.159'); ?></p>
            </div>
          </li>
          <li class="pledge-item">
            <span class="pledge-item__num" aria-hidden="true">2</span>
            <div class="pledge-item__body">
              <h4 class="pledge-item__title"><?php echo cms('home.160'); ?></h4>
              <p class="pledge-item__desc"><?php echo cms('home.161'); ?></p>
            </div>
          </li>
          <li class="pledge-item">
            <span class="pledge-item__num" aria-hidden="true">3</span>
            <div class="pledge-item__body">
              <h4 class="pledge-item__title"><?php echo cms('home.162'); ?></h4>
              <p class="pledge-item__desc"><?php echo cms('home.163'); ?></p>
            </div>
          </li>
          <li class="pledge-item">
            <span class="pledge-item__num" aria-hidden="true">4</span>
            <div class="pledge-item__body">
              <h4 class="pledge-item__title"><?php echo cms('home.164'); ?></h4>
              <p class="pledge-item__desc"><?php echo cms('home.165'); ?></p>
            </div>
          </li>
          <li class="pledge-item">
            <span class="pledge-item__num" aria-hidden="true">5</span>
            <div class="pledge-item__body">
              <h4 class="pledge-item__title"><?php echo cms('home.166'); ?></h4>
              <p class="pledge-item__desc"><?php echo cms('home.167'); ?></p>
            </div>
          </li>
        </ol>
      </div>
      </div>

    </div>
  </section>

  <?php render_custom_sections('home', 8); ?>

  <!-- ==================================================================
     09 · LEGAL PROCESS
     ================================================================== -->
  <section class="section process surface-light" aria-labelledby="processTitle">
    <div class="shell">

      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('home.114'); ?></p>
        <h2 class="t-h2" id="processTitle"><?php echo cms('home.115'); ?><br><?php echo cms('home.116'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
        <p class="t-lead"><?php echo cms('home.117'); ?></p>
      </div>

      <ol class="process__track">
        <li class="process-step">
          <span class="process-step__dot" aria-hidden="true"></span>
          <span class="process-step__num" aria-hidden="true">01</span>
          <h3 class="process-step__title"><?php echo cms('home.118'); ?></h3>
          <p class="process-step__desc"><?php echo cms('home.119'); ?></p>
        </li>
        <li class="process-step">
          <span class="process-step__dot" aria-hidden="true"></span>
          <span class="process-step__num" aria-hidden="true">02</span>
          <h3 class="process-step__title"><?php echo cms('home.120'); ?></h3>
          <p class="process-step__desc"><?php echo cms('home.121'); ?>
          </p>
        </li>
        <li class="process-step">
          <span class="process-step__dot" aria-hidden="true"></span>
          <span class="process-step__num" aria-hidden="true">03</span>
          <h3 class="process-step__title"><?php echo cms('home.122'); ?></h3>
          <p class="process-step__desc"><?php echo cms('home.123'); ?></p>
        </li>
        <li class="process-step">
          <span class="process-step__dot" aria-hidden="true"></span>
          <span class="process-step__num" aria-hidden="true">04</span>
          <h3 class="process-step__title"><?php echo cms('home.124'); ?></h3>
          <p class="process-step__desc"><?php echo cms('home.125'); ?></p>
        </li>
        <li class="process-step">
          <span class="process-step__dot" aria-hidden="true"></span>
          <span class="process-step__num" aria-hidden="true">05</span>
          <h3 class="process-step__title"><?php echo cms('home.126'); ?></h3>
          <p class="process-step__desc"><?php echo cms('home.127'); ?></p>
        </li>
      </ol>

    </div>
  </section>

  <?php render_custom_sections('home', 9); ?>

  <!-- ==================================================================
     10 · TEAM
     ================================================================== -->
  <section class="section team surface-dark has-grain" id="team" aria-labelledby="teamTitle">
    <div class="shell">

      <div class="sec-head-split">
        <div class="sec-head" data-reveal>
          <h2 class="t-h2" id="teamTitle"><?php echo cms('home.128'); ?><br><?php echo cms('home.129'); ?></h2>
          <span class="justice-line" aria-hidden="true"></span>
        </div>
        <div class="sec-head-split__aside" data-reveal data-reveal-delay="0.12">
          <p class="t-lead">
            <?php echo cms('home.130'); ?>
          </p>
        </div>
      </div>

      <div class="team__grid" data-reveal-group>

        <article class="adv-card">
          <div class="adv-card__media">
            <img loading="lazy" decoding="async" src="assets/images/advocates/adv-jay-tamakuwala.webp" alt="Adv. Jay A. Tamakuwala" data-ph>
            <div class="img-ph" aria-hidden="true">
              <span class="img-ph__mark">JT</span>
              <span class="img-ph__cap">advocates / adv-jay-tamakuwala.jpg</span>
            </div>
            <span class="adv-card__media-arc" aria-hidden="true"></span>
            <span class="adv-card__idx" aria-hidden="true">01</span>
          </div>
          <div class="adv-card__body">
            <h3 class="adv-card__name">Adv. Jay A. Tamakuwala</h3>
            <div class="adv-card__meta">
              <p class="adv-card__role">Advocate &amp; Legal Consultant</p>
              <p class="adv-card__cred">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 3 4.5 6.2v5.1c0 4.4 3.2 8.5 7.5 9.5 4.3-1 7.5-5.1 7.5-9.5V6.2L12 3Z" />
                  <path d="m9 12 2.2 2.2L15.4 10" />
                </svg>
                Advocate, Gujarat High Court
              </p>
            </div>
            <div class="adv-card__focus">
              <span class="adv-card__chip">Civil Law</span>
              <span class="adv-card__chip">Criminal Law</span>
              <span class="adv-card__chip">Legal Documentation</span>
            </div>
            <p class="adv-card__bio">
              Advises and represents clients in civil and criminal matters, legal
              documentation and statutory notices, with an emphasis on early, accurate
              assessment of the record.
            </p>
            <div class="adv-card__foot">
              <a class="adv-card__tel" href="tel:+918460123124">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <path
                    d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
                </svg>
                84601 23124
              </a>

            </div>
          </div>
        </article>

        <article class="adv-card">
          <div class="adv-card__media">
            <img loading="lazy" decoding="async" src="assets/images/advocates/adv-sonal-hadiya.webp?v=2" alt="Adv. Sonal C. Hadiya" data-ph>
            <div class="img-ph" aria-hidden="true">
              <span class="img-ph__mark">SH</span>
              <span class="img-ph__cap">advocates / adv-sonal-hadiya.jpg</span>
            </div>
            <span class="adv-card__media-arc" aria-hidden="true"></span>
            <span class="adv-card__idx" aria-hidden="true">02</span>
          </div>
          <div class="adv-card__body">
            <h3 class="adv-card__name">Adv. Sonal C. Hadiya</h3>
            <div class="adv-card__meta">
              <p class="adv-card__role">Advocate &amp; Legal Consultant</p>
              <p class="adv-card__cred">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 3 4.5 6.2v5.1c0 4.4 3.2 8.5 7.5 9.5 4.3-1 7.5-5.1 7.5-9.5V6.2L12 3Z" />
                  <path d="m9 12 2.2 2.2L15.4 10" />
                </svg>
                Advocate, Gujarat High Court
              </p>
            </div>
            <div class="adv-card__focus">
              <span class="adv-card__chip">Legal Consultation</span>
              <span class="adv-card__chip">Client Advocacy</span>
              <span class="adv-card__chip">Dispute Resolution</span>
            </div>
            <p class="adv-card__bio">
              Works with clients on consultation, advocacy and negotiated resolution,
              focusing on clear explanation of legal position and options.

            </p>
            <div class="adv-card__foot">
              <a class="adv-card__tel" href="tel:+919574874946">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <path
                    d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
                </svg>
                95748 74946
              </a>

            </div>
          </div>
        </article>

      </div>

      <!-- closing band: the wider chambers behind the two advocates -->
      <div class="team__chambers" data-reveal>
        <div class="team__chambers-media">
          <img loading="lazy" decoding="async" src="assets/images/advocates/chambers-team.webp"
            alt="The advocates with colleagues at the office in Surat" data-ph>
          <div class="img-ph" aria-hidden="true">
            <span class="img-ph__mark">JT</span>
            <span class="img-ph__cap">advocates / chambers-team.jpg</span>
          </div>
          <span class="team__chambers-arc" aria-hidden="true"></span>
        </div>

        <div class="team__chambers-body">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> The Office</p>
          <h3 class="team__chambers-title">Where Your Matter<br>Is Prepared</h3>
          <p class="team__chambers-text">
            Matters are prepared at the office in Surat — papers organised, dates and filings
            tracked, and you kept informed of each development rather than left to ask.
          </p>
          <div class="team__chambers-foot">
            <a class="btn-adv" href="team.php">
              Meet the Advocates
              <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg>
            </a>
            <a class="link-adv" href="contact.php">
              Book a Consultation
              <svg class="btn-arrow" viewBox="0 0 15 9" fill="none">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg>
            </a>
          </div>
        </div>
      </div>

    </div>
  </section>

  <?php render_custom_sections('home', 10); ?>

  <?php if (site('show_home_testimonials') === '1'): /* admin → Site Settings; off until genuine, consented testimonials are added */ ?>
  <!-- ==================================================================
     11 · TESTIMONIALS
     ================================================================== -->
  <section class="section surface-white" aria-labelledby="tstTitle">
    <div class="shell">

      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('home.131'); ?></p>
        <h2 class="t-h2" id="tstTitle"><?php echo cms('home.132'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
        <p class="t-lead">
          <?php echo cms('home.133'); ?>
        </p>
      </div>

      <!-- Swiper Slider Container -->
      <div class="swiper testimonials-slider" data-reveal>
        <div class="swiper-wrapper">

          <div class="swiper-slide">
            <div class="tst-card">
              <blockquote class="tst-card__quote">
                <?php echo cms('home.134'); ?>
              </blockquote>
              <div class="tst-card__by">
                <!-- <span class="tst-card__avatar">—</span> -->
                <div>
                  <p class="tst-card__name"><?php echo cms('home.135'); ?></p>
                  <p class="tst-card__meta"><?php echo cms('home.136'); ?></p>
                </div>
              </div>
            </div>
          </div>

          <div class="swiper-slide">
            <div class="tst-card">
              <blockquote class="tst-card__quote">
                <?php echo cms('home.137'); ?>
              </blockquote>
              <div class="tst-card__by">
                <!-- <span class="tst-card__avatar">—</span> -->
                <div>
                  <p class="tst-card__name"><?php echo cms('home.138'); ?></p>
                  <p class="tst-card__meta"><?php echo cms('home.139'); ?></p>
                </div>
              </div>
            </div>
          </div>

          <div class="swiper-slide">
            <div class="tst-card">
              <blockquote class="tst-card__quote">
                <?php echo cms('home.140'); ?>
              </blockquote>
              <div class="tst-card__by">
                <!-- <span class="tst-card__avatar">—</span> -->
                <div>
                  <p class="tst-card__name"><?php echo cms('home.141'); ?></p>
                  <p class="tst-card__meta"><?php echo cms('home.142'); ?></p>
                </div>
              </div>
            </div>
          </div>

          <div class="swiper-slide">
            <div class="tst-card">
              <blockquote class="tst-card__quote">
                <?php echo cms('home.143'); ?>
              </blockquote>
              <div class="tst-card__by">
                <!-- <span class="tst-card__avatar">—</span> -->
                <div>
                  <p class="tst-card__name"><?php echo cms('home.144'); ?></p>
                  <p class="tst-card__meta"><?php echo cms('home.145'); ?></p>
                </div>
              </div>
            </div>
          </div>

          <div class="swiper-slide">
            <div class="tst-card">
              <blockquote class="tst-card__quote">
                <?php echo cms('home.146'); ?>
              </blockquote>
              <div class="tst-card__by">
                <!-- <span class="tst-card__avatar">—</span> -->
                <div>
                  <p class="tst-card__name"><?php echo cms('home.147'); ?></p>
                  <p class="tst-card__meta"><?php echo cms('home.148'); ?></p>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- Pagination & Navigation Controls -->
        <div class="testimonials-slider__footer">
          <div class="swiper-button-prev testimonial-prev">
            <svg viewBox="0 0 15 9" fill="none" aria-hidden="true" style="transform: rotate(180deg);">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg>
          </div>
          <div class="swiper-pagination testimonial-pagination"></div>
          <div class="swiper-button-next testimonial-next">
            <svg viewBox="0 0 15 9" fill="none" aria-hidden="true">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg>
          </div>
        </div>

      </div>



    </div>
  </section>
  <?php endif; ?>

  <?php render_custom_sections('home', 11); ?>

  <!-- ==================================================================
     12 · CONTACT CTA
     ================================================================== -->
  <?php include 'include/cta-band.php'; ?>

  <?php render_custom_sections('home', 12); ?>

  <!-- ==================================================================
     13 · CONTACT
     ================================================================== -->
  <section class="section surface-white" id="contact" aria-labelledby="contactTitle">
    <div class="shell">
      <div class="contact__grid">

        <div class="contact-info" data-reveal="left">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('home.149'); ?></p>
          <h2 class="t-h2" id="contactTitle"><?php echo cms('home.150'); ?><br><?php echo cms('home.151'); ?></h2>
          <span class="justice-line" aria-hidden="true"></span>
          <p class="t-lead">
            <?php echo cms('home.152'); ?>
          </p>

          <?php include 'include/contact-info-list.php'; ?>


        </div>

        <div data-reveal="right">
          <form class="form-card" data-enquiry-form data-whatsapp="<?php echo e(site_whatsapp_number()); ?>" novalidate>
            <?php echo function_exists('spam_fields_html') ? spam_fields_html() : ''; ?>
            <h3 class="form-card__title">Send an Enquiry</h3>
            <p class="form-card__sub">All fields marked with a gold asterisk are required.</p>

            <div class="form-status" aria-live="polite">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9.2" />
                <path d="M12 8.2v4.6M12 16h.01" />
              </svg>
              <span class="form-status__text"></span>
            </div>

            <div class="form-row">
              <div class="field">
                <label class="field__label" for="f-name">Full Name <span class="req">*</span></label>
                <input class="field__input" type="text" id="f-name" name="name" autocomplete="name"
                  placeholder="Your full name" required>
                <span class="field__error" id="e-name"></span>
              </div>
              <div class="field">
                <label class="field__label" for="f-phone">Phone Number <span class="req">*</span></label>
                <input class="field__input" type="tel" id="f-phone" name="phone" autocomplete="tel" inputmode="tel"
                  placeholder="10-digit mobile number" required>
                <span class="field__error" id="e-phone"></span>
              </div>
            </div>

            <div class="field">
              <label class="field__label" for="f-email">Email Address</label>
              <input class="field__input" type="email" id="f-email" name="email" autocomplete="email"
                placeholder="you@example.com">
              <span class="field__error" id="e-email"></span>
            </div>

            <div class="field">
              <label class="field__label" for="f-practice">Practice Area <span class="req">*</span></label>
              <select class="field__select" id="f-practice" name="practice" required>
                <option value="">Select the relevant area</option>
                <?php foreach ($all_practice_areas as $area): ?>
                  <option value="<?php echo e(practice_slug($area['title'])); ?>"><?php echo e($area['title']); ?></option>
                <?php endforeach; ?>
                <option value="other">Other / Not Sure</option>
              </select>
              <span class="field__error" id="e-practice"></span>
            </div>

            <div class="field">
              <label class="field__label" for="f-message">Your Message <span class="req">*</span></label>
              <textarea class="field__textarea" id="f-message" name="message"
                placeholder="Briefly describe your matter. Please do not include confidential details in this form."
                required></textarea>
              <span class="field__error" id="e-message"></span>
            </div>

            <div class="field field--captcha">
              <label class="field__label" for="f-captcha">Security Code <span class="req">*</span></label>
              <div class="captcha">
                <img class="captcha__img" src="captcha/image.php?form=home" width="170" height="54"
                  alt="Security code — type the characters shown" data-captcha-img>
                <button class="captcha__refresh" type="button" data-captcha-refresh aria-label="Show a new code"
                  title="Show a new code"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7" />
                  </svg></button>
                <input class="field__input captcha__input" type="text" id="f-captcha" name="captcha"
                  data-captcha-form="home" autocomplete="off" autocapitalize="characters" spellcheck="false"
                  maxlength="5" placeholder="Enter code" required>
              </div>
              <span class="field__error"></span>
            </div>

            <button class="btn-adv btn-adv--block" type="submit">
              Submit Enquiry
              <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg>
            </button>

            <p class="form-note">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <rect x="4.5" y="10.5" width="15" height="10" rx="1.5" />
                <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5" />
              </svg>
              This form is for general enquiries only and does not create an
              advocate-client relationship.
            </p>
          </form>
        </div>

      </div>
    </div>
  </section>

  <?php render_custom_sections('home', 13); ?>

  <?php render_practice_modals($all_practice_areas); ?>

</main>
<?php include 'include/footer.php'; ?>