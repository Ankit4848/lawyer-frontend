<?php
// "Have a Legal Concern?" band shown near the bottom of most pages.
// Optional: set $cta_text before including to change the sentence for one page.
// Numbers and email come from admin → Site Settings.
$cta_text = isset($cta_text) && $cta_text !== '' ? $cta_text : cms_raw('shared.007');
$cta_call = tel_href(site('call_number'));
?>
  <section class="section cta-band has-grain" aria-labelledby="ctaTitle">
    <div class="shell shell--narrow">
      <div data-reveal>
        <p class="t-eyebrow t-eyebrow--center"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('shared.001'); ?></p>
        <h2 class="cta-band__title" id="ctaTitle"><?php echo cms('shared.002'); ?> <em><?php echo cms('shared.003'); ?></em></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
        <p class="cta-band__text"><?php echo e($cta_text); ?></p>
        <div class="cta-band__actions">
          <?php if ($cta_call): ?>
            <a class="btn-adv" href="<?php echo e($cta_call); ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path
                  d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
              </svg> <?php echo cms('shared.004'); ?></a>
          <?php endif; ?>
          <a class="btn-adv btn-adv--ghost" href="contact.php"><?php echo cms('shared.005'); ?> <svg class="btn-arrow" viewBox="0 0 15 9"
              fill="none" aria-hidden="true">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg></a>
        </div>
      </div>

      <div class="cta-band__nums" data-reveal data-reveal-delay="0.15">
        <?php foreach (site_phones() as $phone): ?>
          <div class="cta-num">
            <span class="cta-num__label"><?php echo e($phone['label']); ?></span>
            <a class="cta-num__value" href="<?php echo e(tel_href($phone['number'])); ?>"><?php echo e($phone['number']); ?></a>
          </div>
        <?php endforeach; ?>
        <?php if (site('email') !== ''): ?>
          <div class="cta-num">
            <span class="cta-num__label"><?php echo cms('shared.006'); ?></span>
            <a class="cta-num__value cta-num__value--sm" href="mailto:<?php echo e(site('email')); ?>"><?php echo e(site('email')); ?></a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
<?php $cta_text = ''; ?>
