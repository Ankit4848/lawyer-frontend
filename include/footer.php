<footer class="site-footer has-grain">

  <div class="footer__top">
    <div class="shell">
      <div class="footer__grid">

        <div class="footer__brand">
          <a class="brand" href="index.php">
            <span class="brand__emblem">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
                <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
                <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
              </svg>
            </span>
            <span class="brand__text">
              <span class="brand__name"><?php echo e(site('brand_name')); ?></span>
              <span class="brand__sub"><?php echo e(site('brand_tagline')); ?></span>
            </span>
          </a>

          <?php if (site('footer_tagline') !== ''): ?>
            <p class="footer__tagline"><?php echo e(site('footer_tagline')); ?></p>
          <?php endif; ?>
          <?php if (site('footer_about') !== ''): ?>
            <p class="footer__about"><?php echo e(site('footer_about')); ?></p>
          <?php endif; ?>

          <?php
          $social_icons = [
              'whatsapp' => '<path d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.5-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.6c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.4Z" /> <path d="M12 2.2A9.8 9.8 0 0 0 3.6 17l-1.4 5.1 5.2-1.4A9.8 9.8 0 1 0 12 2.2Zm0 17.8a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3A8 8 0 1 1 12 20Z" />',
              'facebook_url' => '<path d="M14 8.5V6.8c0-.8.2-1.3 1.4-1.3H17V2.6c-.3 0-1.2-.1-2.3-.1-2.4 0-4 1.4-4 4.1v1.9H8V12h2.7v9.4H14V12h2.6l.4-3.5H14Z" />',
              'instagram_url' => '<path d="M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4Zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm6-7.9a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0ZM12 3.8c2.7 0 3 0 4 .1 2.7.1 4 1.4 4.1 4.1.1 1 .1 1.3.1 4s0 3-.1 4c-.1 2.7-1.4 4-4.1 4.1-1 .1-1.3.1-4 .1s-3 0-4-.1c-2.7-.1-4-1.4-4.1-4.1-.1-1-.1-1.3-.1-4s0-3 .1-4C4 5.3 5.3 4 8 3.9c1-.1 1.3-.1 4-.1ZM12 2c-2.7 0-3.1 0-4.1.1C4.2 2.2 2.2 4.2 2.1 7.9 2 8.9 2 9.3 2 12s0 3.1.1 4.1c.1 3.7 2.1 5.7 5.8 5.8 1 .1 1.4.1 4.1.1s3.1 0 4.1-.1c3.7-.1 5.7-2.1 5.8-5.8.1-1 .1-1.4.1-4.1s0-3.1-.1-4.1c-.1-3.7-2.1-5.7-5.8-5.8C15.1 2 14.7 2 12 2Z" />',
              'linkedin_url' => '<path d="M6.9 21H3.5V9.3h3.4V21ZM5.2 7.8a2 2 0 1 1 0-4 2 2 0 0 1 0 4ZM21 21h-3.4v-5.7c0-1.4 0-3.2-1.9-3.2s-2.3 1.5-2.3 3.1V21H10V9.3h3.3V11h.1a3.6 3.6 0 0 1 3.2-1.8c3.5 0 4.1 2.3 4.1 5.2V21Z" />',
              'youtube_url' => '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4a2.5 2.5 0 0 0-1.8 1.8C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8c1.6.4 7.8.4 7.8.4s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8ZM10 15V9l5.2 3L10 15Z" />',
              'twitter_url' => '<path d="M17.8 3h3.1l-6.7 7.7L22 21h-6.2l-4.8-6.3L5.5 21H2.4l7.2-8.2L2 3h6.3l4.4 5.8L17.8 3Zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5Z" />',
          ];
          // WhatsApp, Facebook and Instagram are always shown (linking to "#" until a URL is set
          // in Admin > Settings); the other profiles appear only once their link is filled in.
          $footer_socials = [
              'whatsapp' => ['label' => 'WhatsApp', 'url' => site_whatsapp_url()],
              'facebook_url' => ['label' => 'Facebook', 'url' => trim(site('facebook_url'))],
              'instagram_url' => ['label' => 'Instagram', 'url' => trim(site('instagram_url'))],
          ] + site_socials();
          ?>
          <div class="footer__social">
            <?php foreach ($footer_socials as $key => $social): ?>
              <?php if ($social['url'] !== ''): ?>
                <a href="<?php echo e($social['url']); ?>" target="_blank" rel="noopener" aria-label="<?php echo e($social['label']); ?>">
              <?php else: ?>
                <a href="#" aria-label="<?php echo e($social['label']); ?>">
              <?php endif; ?>
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><?php echo $social_icons[$key]; ?></svg>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php $footer_col2 = footer_first_column_links($nav_flat); /* admin → Footer */ ?>
        <?php if ($footer_col2): ?>
          <div>
            <h2 class="footer__title"><?php echo cms('footer.001'); ?></h2>
            <ul class="footer__list">
              <?php foreach ($footer_col2 as $link): ?>
                <li><a href="<?php echo e($link['href']); ?>"<?php echo $link['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo e($link['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($footer_col3 = footer_links('col3')): ?>
          <div>
            <h2 class="footer__title"><?php echo cms('footer.002'); ?></h2>
            <ul class="footer__list">
              <?php foreach ($footer_col3 as $link): ?>
                <li><a href="<?php echo e($link['url']); ?>"<?php echo $link['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo e($link['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div>
          <h2 class="footer__title"><?php echo cms('footer.003'); ?></h2>
          <ul class="footer__contact">
            <li>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path
                  d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
              </svg>
              <span>
                <strong><?php echo cms('footer.004'); ?></strong>
                <?php foreach (site_phones() as $i => $phone): ?>
                  <?php echo $i ? '<br>' : ''; ?><a href="<?php echo e(tel_href($phone['number'])); ?>"><?php echo e($phone['number']); ?></a>
                <?php endforeach; ?>
              </span>
            </li>
            <?php if (site('email') !== ''): ?>
            <li>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <rect x="2.5" y="4.5" width="19" height="15" rx="1.5" />
                <path d="m3 6 9 7 9-7" />
              </svg>
              <span>
                <strong><?php echo cms('footer.005'); ?></strong>
                <a href="mailto:<?php echo e(site('email')); ?>"><?php echo e(site('email')); ?></a>
              </span>
            </li>
            <?php endif; ?>
            <li>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M20 10.5c0 6-8 12-8 12s-8-6-8-12a8 8 0 1 1 16 0Z" />
                <circle cx="12" cy="10.5" r="3" />
              </svg>
              <span>
                <strong><?php echo cms('footer.006'); ?></strong>
                <?php echo $office_address; ?>
              </span>
            </li>
          </ul>
        </div>

      </div>
    </div>
  </div>

  <div class="footer__disclaimer">
    <div class="shell">
      <p>
        <strong><?php echo cms('footer.007'); ?></strong>
        <?php echo cms('footer.008'); ?>
        <a href="disclaimer.php"><?php echo cms('footer.009'); ?></a>.
      </p>
    </div>
  </div>

  <div class="footer__bottom">
    <div class="shell">
      <div class="footer__bottom-inner">
        <p class="footer__copy">&copy; <span data-year><?php echo date('Y'); ?></span> <?php echo e(site('copyright_name')); ?><?php echo cms('footer.010'); ?></p>
        <?php if ($footer_bottom = footer_links('bottom')): ?>
          <nav class="footer__legal" aria-label="Legal">
            <?php foreach ($footer_bottom as $link): ?>
              <a href="<?php echo e($link['url']); ?>"<?php echo $link['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo e($link['label']); ?></a>
            <?php endforeach; ?>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>

</footer>

<!-- Floating WhatsApp chat button (bottom-right, every page) -->
<a class="wa-float" href="<?php echo e(site_whatsapp_url()); ?>" target="_blank" rel="noopener"
  aria-label="Chat on WhatsApp with <?php echo e(whatsapp_number_display()); ?>" title="Chat on WhatsApp">
  <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
    <path
      d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.5-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.6c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.4Z" />
    <path
      d="M12 2.2A9.8 9.8 0 0 0 3.6 17l-1.4 5.1 5.2-1.4A9.8 9.8 0 1 0 12 2.2Zm0 17.8a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3A8 8 0 1 1 12 20Z" />
  </svg>
</a>

<button class="to-top" type="button" aria-label="Back to top">
  <svg viewBox="0 0 15 9" fill="none" aria-hidden="true">
    <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.5" />
  </svg>
</button>

<!-- ==================================================================
     MOBILE ACTION BAR
     ================================================================== -->
<div class="mobile-bar" role="navigation" aria-label="Quick contact">
  <div class="mobile-bar__inner">
    <a class="mobile-bar__btn" href="<?php echo e(tel_href(site('call_number'))); ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
        stroke-linejoin="round" aria-hidden="true">
        <path
          d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
      </svg>
      <?php echo cms('footer.011'); ?>
    </a>
    <a class="mobile-bar__btn" href="<?php echo e(site_whatsapp_url() ?: 'contact.php'); ?>" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path
          d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.5-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.6c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.4Z" />
        <path
          d="M12 2.2A9.8 9.8 0 0 0 3.6 17l-1.4 5.1 5.2-1.4A9.8 9.8 0 1 0 12 2.2Zm0 17.8a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3A8 8 0 1 1 12 20Z" />
      </svg>
      <?php echo cms('footer.012'); ?>
    </a>
    <a class="mobile-bar__btn" href="contact.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
        stroke-linejoin="round" aria-hidden="true">
        <path
          d="M20.5 12.5c0 4-3.8 7.2-8.5 7.2-1.1 0-2.2-.2-3.2-.5L3.5 21l1.7-4.1c-1-1.2-1.7-2.7-1.7-4.4 0-4 3.8-7.2 8.5-7.2s8.5 3.2 8.5 7.2Z" />
      </svg>
      <?php echo cms('footer.013'); ?>
    </a>
  </div>
</div>

<!-- Disclaimer ("I Agree") popup — managed in admin → Disclaimer Popup. Shown on every page until the
     visitor agrees; consent is checked on the server (include/consent.php) and lasts CONSENT_HOURS (8 hours).
     English / हिन्दी tabs; English is selected each time it opens. -->
<?php if (!empty($consent_state['show'])): ?>
  <?php
  // One language of the popup: suffix '' = English, '_hi' = Hindi
  $popup_lang = function ($sfx) {
      return [
          'heading' => site('popup_heading' . $sfx),
          'box_heading' => site('popup_box_heading' . $sfx),
          'box_text' => site('popup_box_text' . $sfx),
          'body' => site('popup_body' . $sfx),
          'button' => site('popup_button' . $sfx) ?: ($sfx === '_hi' ? 'मैं सहमत हूँ' : 'I Agree'),
      ];
  };
  $popup_langs = ['en' => $popup_lang(''), 'hi' => $popup_lang('_hi')];
  ?>
  <div class="modal fade" id="disclaimerModal" tabindex="-1" aria-labelledby="disclaimerModalLabel" aria-hidden="true"
    data-bs-backdrop="static" data-bs-keyboard="false"
    data-consent-required="<?php echo $consent_state['required'] ? '1' : '0'; ?>"
    data-consent-remaining="<?php echo (int) $consent_state['remaining']; ?>"
    data-consent-fallback="<?php echo $consent_state['fallback'] ? '1' : '0'; ?>"
    data-consent-version="<?php echo e(consent_version()); ?>">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content disclaimer-modal">
        <div class="modal-header disclaimer-modal__header">
          <div class="disclaimer-modal__tabs" role="tablist" aria-label="Language / भाषा">
            <button type="button" class="disclaimer-modal__tab is-active" role="tab" id="disclaimerTab-en"
              aria-controls="disclaimerPane-en" aria-selected="true" data-popup-tab="en">English</button>
            <button type="button" class="disclaimer-modal__tab" role="tab" id="disclaimerTab-hi"
              aria-controls="disclaimerPane-hi" aria-selected="false" tabindex="-1" data-popup-tab="hi" lang="hi">हिन्दी</button>
          </div>
          <h2 class="modal-title disclaimer-modal__title" id="disclaimerModalLabel">
            <?php foreach ($popup_langs as $code => $pl): ?>
              <span data-popup-lang="<?php echo $code; ?>" lang="<?php echo $code; ?>" <?php echo $code === 'en' ? '' : 'hidden'; ?>><?php echo e($pl['heading']); ?></span>
            <?php endforeach; ?>
          </h2>
        </div>
        <div class="modal-body disclaimer-modal__body">
          <?php foreach ($popup_langs as $code => $pl): ?>
            <div class="disclaimer-modal__pane" role="tabpanel" id="disclaimerPane-<?php echo $code; ?>"
              aria-labelledby="disclaimerTab-<?php echo $code; ?>" data-popup-lang="<?php echo $code; ?>"
              lang="<?php echo $code; ?>" <?php echo $code === 'en' ? '' : 'hidden'; ?>>
              <?php if ($pl['box_heading'] !== '' || $pl['box_text'] !== ''): ?>
                <div class="disclaimer-modal__warning">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true" class="disclaimer-modal__warning-icon">
                    <circle cx="12" cy="12" r="9.2" />
                    <path d="M12 8.2v4.6M12 16h.01" />
                  </svg>
                  <div>
                    <?php if ($pl['box_heading'] !== ''): ?>
                      <h4 class="disclaimer-modal__warning-title"><?php echo e($pl['box_heading']); ?></h4>
                    <?php endif; ?>
                    <?php if ($pl['box_text'] !== ''): ?>
                      <p class="disclaimer-modal__warning-text"><?php echo nl2br(e($pl['box_text'])); ?></p>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="disclaimer-modal__text disclaimer-modal__rich">
                <?php echo sanitize_rich_html($pl['body']); ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="modal-footer disclaimer-modal__footer">
          <p class="disclaimer-modal__error" role="alert" hidden data-consent-error></p>
          <button type="button" class="btn-adv" id="disclaimerAgreeBtn">
            <?php foreach ($popup_langs as $code => $pl): ?>
              <span data-popup-lang="<?php echo $code; ?>" lang="<?php echo $code; ?>" <?php echo $code === 'en' ? '' : 'hidden'; ?>><?php echo e($pl['button']); ?></span>
            <?php endforeach; ?>
            <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3"></path>
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (get_setting('chat_enabled') === '1'): ?>
  <!-- live chat (admin → Chat setup → Hours & messages) -->
  <link rel="stylesheet" href="assets/css/chat.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/chat.css'); ?>">
  <div class="lc" data-live-chat hidden></div>
  <script src="assets/js/chat.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/chat.js'); ?>" defer></script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script
  src="assets/js/main.js?v=<?php echo file_exists(__DIR__ . '/../assets/js/main.js') ? filemtime(__DIR__ . '/../assets/js/main.js') : '1.0.3'; ?>"></script>

</body>

</html>