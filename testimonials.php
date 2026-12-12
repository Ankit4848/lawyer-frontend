<?php
$page_title = "Adv. Jay A. Tamakuwala";
$page_description = "Client experiences and feedback for the practice. Testimonials are published only with the client's written consent and in a form consistent with professional conduct rules.";
include 'include/header.php';
?>
<main id="main">

  <?php render_custom_sections('testimonials', 0); ?>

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
          <li aria-current="page">Client Experiences</li>
        </ol>
        <!-- <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> Client Experiences</p> -->
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('testimonials.001'); ?> <em><?php echo cms('testimonials.002'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo cms('testimonials.003'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('testimonials', 1); ?>


  <section class="section surface-white" aria-labelledby="tstTitle">
    <div class="shell">

      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('testimonials.004'); ?></p>
        <h2 class="t-h2" id="tstTitle"><?php echo cms('testimonials.005'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
        <?php
        // a card is shown only once its text has been replaced with genuine, consented feedback
        $tst_cards = [];
        foreach ([[7, 8, 9, 10], [11, 12, 13, 14], [15, 16, 17, 18], [19, 20, 21, 22]] as [$tk, $qk, $nk, $mk]) {
            $k = function ($n) { return 'testimonials.' . str_pad($n, 3, '0', STR_PAD_LEFT); };
            $text = trim(cms_raw($k($tk)) . ' ' . cms_raw($k($qk)));
            if ($text !== '' && stripos($text, 'placeholder') === false && stripos($text, 'replace this') === false
                && stripos(cms_raw($k($nk)), 'client name') === false) {
                $tst_cards[] = [$k($tk), $k($qk), $k($nk), $k($mk)];
            }
        }
        ?>
        <?php if ($tst_cards): ?>
          <p class="t-lead"><?php echo cms('testimonials.006'); ?></p>
        <?php endif; ?>
      </div>

      <?php if ($tst_cards): ?>
        <div class="tst__grid" data-reveal-group>
          <?php foreach ($tst_cards as [$tk, $qk, $nk, $mk]): ?>
            <div class="tst-card">
              <blockquote class="tst-card__quote"><?php echo cms($tk); ?> <?php echo cms($qk); ?></blockquote>
              <div class="tst-card__by">
                <span class="tst-card__avatar">&mdash;</span>
                <div>
                  <p class="tst-card__name"><?php echo cms($nk); ?></p>
                  <p class="tst-card__meta"><?php echo cms($mk); ?></p>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="tst-empty" data-reveal>
          <p>Client feedback will be published here only where a client has chosen to share it, with their written
            consent, and in a form consistent with the Bar Council of India rules on professional conduct. No
            feedback has been published yet.</p>
          <a class="btn-adv" href="contact.php">Contact the Office</a>
        </div>
      <?php endif; ?>

      <p class="ph-legend ph-legend--wide ph-legend--center u-mt-56">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
          stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9.2" />
          <path d="M12 8.2v4.6M12 16h.01" />
        </svg>
        <?php echo cms('testimonials.023'); ?>
      </p>

    </div>
  </section>

  <?php render_custom_sections('testimonials', 2); ?>

  <!-- WHY CLIENTS RETURN -->
  <section class="section why surface-dark has-grain" aria-labelledby="whyTitle">
    <div class="motif motif--bl" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H19v15H5.5A1.5 1.5 0 0 0 4 19.5V4.5Z" />
        <path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H19v-3" />
        <path d="M8 7.5h7M8 10.5h5" />
      </svg></div>
    <div class="shell">
      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('testimonials.024'); ?></p>
        <h2 class="t-h2" id="whyTitle"><?php echo cms('testimonials.025'); ?><br><?php echo cms('testimonials.026'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
      </div>

      <div class="why__grid" data-reveal-group>
        <article class="why-block"><span class="why-block__num" aria-hidden="true">01</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('testimonials.027'); ?></h3><span class="why-block__rule" aria-hidden="true"></span>
            <p class="why-block__desc"><?php echo cms('testimonials.028'); ?></p>
          </div>
        </article>
        <article class="why-block"><span class="why-block__num" aria-hidden="true">02</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('testimonials.029'); ?></h3><span class="why-block__rule"
              aria-hidden="true"></span>
            <p class="why-block__desc"><?php echo cms('testimonials.030'); ?></p>
          </div>
        </article>
        <article class="why-block"><span class="why-block__num" aria-hidden="true">03</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('testimonials.031'); ?></h3><span class="why-block__rule"
              aria-hidden="true"></span>
            <p class="why-block__desc"><?php echo cms('testimonials.032'); ?></p>
          </div>
        </article>
        <article class="why-block"><span class="why-block__num" aria-hidden="true">04</span>
          <div>
            <h3 class="why-block__title"><?php echo cms('testimonials.033'); ?></h3><span class="why-block__rule"
              aria-hidden="true"></span>
            <p class="why-block__desc"><?php echo cms('testimonials.034'); ?></p>
          </div>
        </article>
      </div>
    </div>
  </section>

  <?php render_custom_sections('testimonials', 3); ?>


  <?php include 'include/cta-band.php'; ?>

  <?php render_custom_sections('testimonials', 4); ?>

</main>
<?php include 'include/footer.php'; ?>