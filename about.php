<?php
$page_title = "Adv. Jay A. Tamakuwala";
$page_description = "Profile, legal philosophy and client-focused approach of Adv. Jay A. Tamakuwala — advocate and legal consultant practising in civil law, criminal law, legal documentation and dispute resolution.";
include 'include/header.php';
?>
<main id="main">

  <?php render_custom_sections('about', 0); ?>

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
        <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
        <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
      </svg></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li aria-current="page">About</li>
        </ol>
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('about.001'); ?><br><?php echo cms('about.002'); ?> <em><?php echo cms('about.003'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo cms('about.004'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('about', 1); ?>


  <!-- PROFILE -->
  <section class="section about surface-white" aria-labelledby="profileTitle">
    <div class="shell">
      <div class="about__grid">

        <div class="about__media" data-reveal="left">
          <span class="about__outline" aria-hidden="true"></span>
          <div class="about__frame">
            <img src="<?php echo cms_img('about.005'); ?>" alt="Adv. Jay A. Tamakuwala at the office chambers" data-ph>
          </div>
          <span class="about__tag"><?php echo cms('about.006'); ?></span>
          <div class="about__stat">
            <span class="about__stat-num"><span data-count="<?php echo cms_num('about.007'); ?>">0</span><sup>+</sup></span>
            <span class="about__stat-label"><?php echo cms('about.008'); ?></span>
          </div>
        </div>

        <div class="about__body" data-reveal="right">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('about.009'); ?></p>
          <h2 class="t-h2" id="profileTitle"><?php echo cms('about.010'); ?><br><?php echo cms('about.011'); ?> <em><?php echo cms('about.012'); ?></em></h2>
          <span class="justice-line" aria-hidden="true"></span>

          <p class="about__intro">
            <?php echo cms('about.013'); ?>

          </p>

          <p class="t-body u-muted">
            <?php echo cms('about.014'); ?>

          </p>

          <p class="t-body u-muted">
            <?php echo cms('about.015'); ?>

          </p>

          <blockquote class="about__quote">
            <p><?php echo cms('about.016'); ?></p>
            <cite><?php echo cms('about.017'); ?></cite>
          </blockquote>

        </div>

      </div>
      <div class="about__pillars">
        <div class="about__pillar">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="m5 12.5 5 5 9-11" />
            </svg> <?php echo cms('about.018'); ?></h4>
          <p><?php echo cms('about.019'); ?></p>
        </div>
        <div class="about__pillar">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="m5 12.5 5 5 9-11" />
            </svg> <?php echo cms('about.020'); ?></h4>
          <p><?php echo cms('about.021'); ?></p>
        </div>
        <div class="about__pillar">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="m5 12.5 5 5 9-11" />
            </svg> <?php echo cms('about.022'); ?></h4>
          <p><?php echo cms('about.023'); ?></p>
        </div>
        <div class="about__pillar">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="m5 12.5 5 5 9-11" />
            </svg> <?php echo cms('about.024'); ?></h4>
          <p><?php echo cms('about.025'); ?></p>
        </div>
      </div>
    </div>
  </section>

  <?php render_custom_sections('about', 2); ?>

  <!-- ==================================================================
       PURPOSE & PRINCIPLES — vision · objective · mission · core values
       ================================================================== -->
  <section class="section purpose surface-light" aria-labelledby="purposeTitle">
    <span class="purpose__topline" aria-hidden="true"></span>

    <div class="shell shell--purpose">

      <!-- 1 · Section header -->
      <div class="sec-head sec-head--center purpose__head" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('about.026'); ?></p>
        <h2 class="t-h2" id="purposeTitle"><?php echo cms('about.027'); ?> <em><?php echo cms('about.028'); ?></em></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
        <p class="t-lead"><?php echo cms('about.029'); ?></p>
      </div>

      <!-- 2 · Vision + Objective -->
      <div class="purpose__duo">

        <article class="purpose-blk purpose-blk--lead" data-reveal>
          <div class="purpose-blk__mark">
            <span class="purpose-blk__num" aria-hidden="true">01</span>
            <span class="purpose-blk__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M2.6 16.8h18.8" />
                <path d="M6.2 16.8a5.8 5.8 0 0 1 11.6 0" />
                <path d="M12 4.1v2.3M4.9 7.2l1.6 1.6M19.1 7.2l-1.6 1.6" />
              </svg>
            </span>
          </div>
          <h3 class="purpose-blk__title"><?php echo cms('about.030'); ?> <em><?php echo cms('about.031'); ?></em></h3>
          <span class="purpose-blk__rule" aria-hidden="true"></span>
          <p class="purpose-blk__lead">
            <?php echo cms('about.032'); ?>
          </p>
          <p class="purpose-blk__text">
            <?php echo cms('about.033'); ?>
          </p>
        </article>

        <span class="purpose__divider" aria-hidden="true"></span>

        <article class="purpose-blk" data-reveal data-reveal-delay="0.12">
          <div class="purpose-blk__mark">
            <span class="purpose-blk__num" aria-hidden="true">02</span>
            <span class="purpose-blk__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <circle cx="12" cy="12" r="8.4" />
                <circle cx="12" cy="12" r="4.3" />
                <circle cx="12" cy="12" r="0.9" fill="currentColor" />
              </svg>
            </span>
          </div>
          <h3 class="purpose-blk__title"><?php echo cms('about.034'); ?> <em><?php echo cms('about.035'); ?></em></h3>
          <span class="purpose-blk__rule" aria-hidden="true"></span>
          <p class="purpose-blk__lead">
            <?php echo cms('about.036'); ?>
          </p>
          <p class="purpose-blk__text">
            <?php echo cms('about.037'); ?>
          </p>
        </article>

      </div>

      <!-- 3 · Mission -->
      <article class="mission" data-reveal>
        <span class="mission__ghost" aria-hidden="true">03</span>
        <div class="mission__grid">
          <div class="mission__aside">
            <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('about.038'); ?></p>
            <h3 class="mission__title"><?php echo cms('about.039'); ?> <em><?php echo cms('about.040'); ?></em></h3>
            <span class="justice-line" aria-hidden="true"></span>
          </div>
          <div class="mission__body">
            <p class="mission__text">
              <?php echo cms('about.041'); ?>
            </p>
            <p class="mission__note">
              <?php echo cms('about.042'); ?>
            </p>
            <ul class="mission__marks">
              <li><?php echo cms('about.043'); ?></li>
              <li><?php echo cms('about.044'); ?></li>
              <li><?php echo cms('about.045'); ?></li>
            </ul>
          </div>
        </div>
      </article>

      <!-- 4 · Core values -->
      <div class="values">
        <div class="values__head" data-reveal>
          <div>
            <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('about.046'); ?></p>
            <h3 class="values__title"><?php echo cms('about.047'); ?><br><em><?php echo cms('about.048'); ?></em></h3>
          </div>
          <p class="values__note"><?php echo cms('about.049'); ?></p>
        </div>

        <div class="values__grid" data-reveal-group>

          <article class="value-card">
            <span class="value-card__edge" aria-hidden="true"></span>
            <span class="value-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M12 5.4v14.2M7.4 19.6h9.2M3.8 8.2h16.4" />
                <path d="M12 5.4a1.1 1.1 0 1 0 0-2.2 1.1 1.1 0 0 0 0 2.2" />
                <path d="M6.2 8.2 3 14.4h6.4L6.2 8.2Z" />
                <path d="M17.8 8.2 14.6 14.4H21L17.8 8.2Z" />
              </svg>
            </span>
            <h4 class="value-card__title"><?php echo cms('about.050'); ?></h4>
            <p class="value-card__text"><?php echo cms('about.051'); ?></p>
          </article>

          <article class="value-card">
            <span class="value-card__edge" aria-hidden="true"></span>
            <span class="value-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M12 3 4.9 5.7v5.6c0 4.3 2.9 7.6 7.1 9.7 4.2-2.1 7.1-5.4 7.1-9.7V5.7L12 3Z" />
                <path d="m8.9 11.9 2.2 2.2 4-4.5" />
              </svg>
            </span>
            <h4 class="value-card__title"><?php echo cms('about.052'); ?></h4>
            <p class="value-card__text"><?php echo cms('about.053'); ?></p>
          </article>

          <article class="value-card">
            <span class="value-card__edge" aria-hidden="true"></span>
            <span class="value-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M12 3.4 14.1 9l5.6 2.1-5.6 2.1L12 18.8l-2.1-5.6L4.3 11.1 9.9 9 12 3.4Z" />
                <path d="M19 17.4v3.2M17.4 19h3.2" />
              </svg>
            </span>
            <h4 class="value-card__title"><?php echo cms('about.054'); ?></h4>
            <p class="value-card__text"><?php echo cms('about.055'); ?></p>
          </article>

          <article class="value-card">
            <span class="value-card__edge" aria-hidden="true"></span>
            <span class="value-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M2 12s3.6-6.1 10-6.1S22 12 22 12s-3.6 6.1-10 6.1S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </span>
            <h4 class="value-card__title"><?php echo cms('about.056'); ?></h4>
            <p class="value-card__text"><?php echo cms('about.057'); ?></p>
          </article>

          <article class="value-card">
            <span class="value-card__edge" aria-hidden="true"></span>
            <span class="value-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M14.8 20.6v-1.7a3.5 3.5 0 0 0-3.5-3.5H6.4a3.5 3.5 0 0 0-3.5 3.5v1.7" />
                <circle cx="8.85" cy="7.7" r="3.5" />
                <path d="m16.2 11.4 1.9 1.9 3.5-3.8" />
              </svg>
            </span>
            <h4 class="value-card__title"><?php echo cms('about.058'); ?></h4>
            <p class="value-card__text"><?php echo cms('about.059'); ?></p>
          </article>

          <article class="value-card">
            <span class="value-card__edge" aria-hidden="true"></span>
            <span class="value-card__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
                stroke-linejoin="round">
                <rect x="2.9" y="7.4" width="18.2" height="12.4" rx="1.6" />
                <path d="M8.7 7.4V5.9a1.8 1.8 0 0 1 1.8-1.8h3a1.8 1.8 0 0 1 1.8 1.8v1.5" />
                <path d="M2.9 12.6h18.2" />
              </svg>
            </span>
            <h4 class="value-card__title"><?php echo cms('about.060'); ?></h4>
            <p class="value-card__text"><?php echo cms('about.061'); ?></p>
          </article>

        </div>
      </div>

    </div>
  </section>

  <?php render_custom_sections('about', 3); ?>

  <!-- PHILOSOPHY -->
  <section class="section surface-dark has-grain" aria-labelledby="philTitle">
    <div class="motif motif--tr" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H19v15H5.5A1.5 1.5 0 0 0 4 19.5V4.5Z" />
        <path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H19v-3" />
        <path d="M8 7.5h7M8 10.5h5" />
      </svg></div>
    <div class="shell">
      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('about.062'); ?></p>
        <h2 class="t-h2" id="philTitle"><?php echo cms('about.063'); ?><br><?php echo cms('about.064'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
      </div>

      <div class="why__grid" data-reveal-group>
        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">01</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('about.065'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('about.066'); ?>
            </p>
          </div>
        </article>
        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">02</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('about.067'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('about.068'); ?>
            </p>
          </div>
        </article>
        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">03</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('about.069'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('about.070'); ?>
            </p>
          </div>
        </article>
        <article class="why-block">
          <span class="why-block__num" aria-hidden="true">04</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('about.071'); ?></h3>
            <span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc">
              <?php echo cms('about.072'); ?>
            </p>
          </div>
        </article>
      </div>
    </div>
  </section>

  <?php render_custom_sections('about', 4); ?>

  <?php render_custom_sections('about', 5); ?>

  <!-- PROCESS -->
  <section class="section process surface-white" aria-labelledby="processTitle">
    <div class="shell">
      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('about.096'); ?></p>
        <h2 class="t-h2" id="processTitle"><?php echo cms('about.097'); ?><br><?php echo cms('about.098'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
      </div>

      <ol class="process__track">
        <li class="process-step"><span class="process-step__dot" aria-hidden="true"></span><span
            class="process-step__num" aria-hidden="true">01</span>
          <h3 class="process-step__title"><?php echo cms('about.099'); ?></h3>
          <p class="process-step__desc"><?php echo cms('about.100'); ?></p>
        </li>
        <li class="process-step"><span class="process-step__dot" aria-hidden="true"></span><span
            class="process-step__num" aria-hidden="true">02</span>
          <h3 class="process-step__title"><?php echo cms('about.101'); ?></h3>
          <p class="process-step__desc"><?php echo cms('about.102'); ?></p>
        </li>
        <li class="process-step"><span class="process-step__dot" aria-hidden="true"></span><span
            class="process-step__num" aria-hidden="true">03</span>
          <h3 class="process-step__title"><?php echo cms('about.103'); ?></h3>
          <p class="process-step__desc"><?php echo cms('about.104'); ?>
          </p>
        </li>
        <li class="process-step"><span class="process-step__dot" aria-hidden="true"></span><span
            class="process-step__num" aria-hidden="true">04</span>
          <h3 class="process-step__title"><?php echo cms('about.105'); ?></h3>
          <p class="process-step__desc"><?php echo cms('about.106'); ?></p>
        </li>
        <li class="process-step"><span class="process-step__dot" aria-hidden="true"></span><span
            class="process-step__num" aria-hidden="true">05</span>
          <h3 class="process-step__title"><?php echo cms('about.107'); ?></h3>
          <p class="process-step__desc"><?php echo cms('about.108'); ?></p>
        </li>
      </ol>
    </div>
  </section>

  <?php render_custom_sections('about', 6); ?>


  <?php include 'include/cta-band.php'; ?>

  <?php render_custom_sections('about', 7); ?>

</main>
<?php include 'include/footer.php'; ?>