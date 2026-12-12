<?php
$page_title = "Adv. Jay A. Tamakuwala";
$page_description = "Contact the office for a confidential legal consultation. Phone, email and enquiry form for civil, criminal, documentation and dispute resolution matters.";
include 'include/header.php';
require_once 'include/practice-data.php';
require_once 'include/office-map.php';

// Practice areas are managed from admin/practice-areas.php
$all_practice_areas = get_practice_areas();
?>
<main id="main">

  <?php render_custom_sections('contact', 0); ?>

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="m14.5 3.2 6.3 6.3M17.6 2 22 6.4M11.4 6.3l4.3 4.3M13.1 8 5.5 15.6M3 21h9M4.2 18.4h6.6" />
      </svg></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li aria-current="page">Contact</li>
        </ol>
        <!-- <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> Get in Touch</p> -->
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('contact.001'); ?><br><em><?php echo cms('contact.002'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo cms('contact.003'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('contact', 1); ?>


  <section class="section surface-white" id="contact" aria-labelledby="contactTitle">
    <div class="shell">
      <div class="contact__grid">

        <div class="contact-info" data-reveal="left">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('contact.004'); ?></p>
          <h2 class="t-h2" id="contactTitle"><?php echo cms('contact.005'); ?><br><?php echo cms('contact.006'); ?></h2>
          <span class="justice-line" aria-hidden="true"></span>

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
                <span class="field__error"></span>
              </div>
              <div class="field">
                <label class="field__label" for="f-phone">Phone Number <span class="req">*</span></label>
                <input class="field__input" type="tel" id="f-phone" name="phone" autocomplete="tel" inputmode="tel"
                  placeholder="10-digit mobile number" required>
                <span class="field__error"></span>
              </div>
            </div>

            <div class="field">
              <label class="field__label" for="f-email">Email Address</label>
              <input class="field__input" type="email" id="f-email" name="email" autocomplete="email"
                placeholder="you@example.com">
              <span class="field__error"></span>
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
              <span class="field__error"></span>
            </div>

            <div class="field">
              <label class="field__label" for="f-message">Your Message <span class="req">*</span></label>
              <textarea class="field__textarea" id="f-message" name="message"
                placeholder="Briefly describe your matter. Please do not include confidential details in this form."
                required></textarea>
              <span class="field__error"></span>
            </div>

            <div class="field field--captcha">
              <label class="field__label" for="f-captcha">Security Code <span class="req">*</span></label>
              <div class="captcha">
                <img class="captcha__img" src="captcha/image.php?form=contact" width="170" height="54"
                  alt="Security code — type the characters shown" data-captcha-img>
                <button class="captcha__refresh" type="button" data-captcha-refresh aria-label="Show a new code"
                  title="Show a new code"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7" />
                  </svg></button>
                <input class="field__input captcha__input" type="text" id="f-captcha" name="captcha"
                  data-captcha-form="contact" autocomplete="off" autocapitalize="characters" spellcheck="false"
                  maxlength="5" placeholder="Enter code" required>
              </div>
              <span class="field__error"></span>
            </div>

            <button class="btn-adv btn-adv--block" type="submit">Submit Enquiry <svg class="btn-arrow"
                viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg></button>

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
      <?php
      // Office location: pin + four road approaches (include/office-map.php, admin → Site Settings)
      $office = office_map_location();
      $office_routes = office_map_routes();
      $office_address = site('address');
      ?>
      <div class="office-locator" id="find-us" data-reveal>
        <div class="office-locator__head">
          <div>
            <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> Find the Office</p>
            <h3 class="office-locator__title">How to Reach Us</h3>
            <?php if ($office_address !== ''): ?>
              <p class="office-locator__addr">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                  stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21Z" />
                  <circle cx="12" cy="9.5" r="2.5" />
                </svg>
                <span><?php echo e($office_address); ?></span>
              </p>
            <?php endif; ?>
          </div>
          <div class="office-locator__actions">
            <a class="btn-adv" href="<?php echo e(office_map_directions_url($office)); ?>" target="_blank" rel="noopener">
              Get Directions
              <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg>
            </a>
            <a class="office-locator__link" href="<?php echo e(office_map_place_url($office)); ?>" target="_blank" rel="noopener">Open in Google Maps &#8599;</a>
          </div>
        </div>

        <div class="office-locator__body<?php echo $office_routes ? '' : ' office-locator__body--pin-only'; ?>">
          <div class="office-map office-map--live">
            <div class="office-map__canvas" id="officeMap" role="region" aria-label="Interactive map of the office location and approach roads"
              data-lat="<?php echo e($office['lat']); ?>" data-lng="<?php echo e($office['lng']); ?>"
              data-address="<?php echo e($office_address); ?>"
              data-directions="<?php echo e(office_map_directions_url($office)); ?>"
              data-places="<?php echo e(json_encode(office_map_labels($office), JSON_UNESCAPED_UNICODE)); ?>"
              data-routes="<?php echo e(json_encode($office_routes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>"></div>
            <p class="office-map__hint" data-map-hint>Click the map to zoom with your mouse wheel</p>
            <noscript>
              <p class="office-map__noscript"><a href="<?php echo e(office_map_place_url($office)); ?>" target="_blank" rel="noopener">View the office location on Google Maps</a></p>
            </noscript>
          </div>

          <?php if ($office_routes): ?>
            <div class="route-panel">
              <p class="route-panel__title">Approach roads</p>
              <ol class="route-list">
                <?php foreach ($office_routes as $route): ?>
                  <li class="route-card" style="--route: <?php echo e($route['colour']); ?>" data-route-card="<?php echo e($route['key']); ?>">
                    <button class="route-card__main" type="button" data-route="<?php echo e($route['key']); ?>" aria-pressed="false">
                      <span class="route-card__badge" aria-hidden="true"><?php echo e($route['key']); ?></span>
                      <span class="route-card__body">
                        <strong class="route-card__name"><?php echo e($route['label']); ?></strong>
                        <?php if (!empty($route['via'])): ?>
                          <span class="route-card__via">via <?php echo e(implode(' → ', $route['via'])); ?></span>
                        <?php endif; ?>
                        <span class="route-card__meta"><?php echo e(number_format($route['distance_km'], 1)); ?> km · about <?php echo (int) $route['minutes']; ?> min by road</span>
                      </span>
                    </button>
                    <a class="route-card__dir" href="<?php echo e(office_map_directions_url($office, $route['start'])); ?>" target="_blank" rel="noopener">Directions from this side &#8599;</a>
                  </li>
                <?php endforeach; ?>
              </ol>
              <button class="route-panel__all" type="button" data-route-all>Show all routes</button>
              <p class="route-panel__note">Routes follow the main roads from about 2 km away and are a guide only. Use
                <strong>Get Directions</strong> for live, turn-by-turn navigation.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <?php render_custom_sections('contact', 2); ?>

  <!-- QUICK CONTACT -->
  <section class="section section--tight surface-dark has-grain" aria-labelledby="quickTitle">
    <div class="shell">
      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('contact.007'); ?></p>
        <h2 class="t-h2" id="quickTitle"><?php echo cms('contact.008'); ?><br><?php echo cms('contact.009'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
      </div>

      <?php
      // One card per way to reach the office; each whole card is the link. The grid centres
      // itself for 2, 3 or 4 cards (the email card appears once a real email is set).
      $call_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" /></svg>';
      $cards = [];
      foreach (site_phones() as $phone) {
          $cards[] = ['href' => tel_href($phone['number']), 'icon' => $call_icon, 'label' => e($phone['label'] !== '' ? $phone['label'] : 'Phone'),
              'value' => e($phone['number']), 'action' => cms('contact.013'), 'blank' => false, 'mod' => 'phone'];
      }
      if ($contact_whatsapp = site_whatsapp_url()) {
          $cards[] = ['href' => $contact_whatsapp, 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.5-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.6c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.4Z" /><path d="M12 2.2A9.8 9.8 0 0 0 3.6 17l-1.4 5.1 5.2-1.4A9.8 9.8 0 1 0 12 2.2Zm0 17.8a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3A8 8 0 1 1 12 20Z" /></svg>',
              'label' => cms('contact.010'), 'value' => e(whatsapp_number_display()), 'action' => cms('contact.014'), 'blank' => true, 'mod' => 'whatsapp'];
      }
      if (site('email') !== '') {
          $cards[] = ['href' => 'mailto:' . site('email'), 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="4.5" width="19" height="15" rx="1.5" /><path d="m3 6 9 7 9-7" /></svg>',
              'label' => cms('contact.012'), 'value' => e(site('email')), 'action' => cms('contact.015'), 'blank' => false, 'mod' => 'email'];
      }
      ?>
      <ul class="call-cards call-cards--<?php echo count($cards); ?>" data-reveal-group>
        <?php foreach ($cards as $c): ?>
          <li>
            <a class="call-card call-card--<?php echo $c['mod']; ?>" href="<?php echo e($c['href']); ?>"<?php echo $c['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>>
              <span class="call-card__icon" aria-hidden="true"><?php echo $c['icon']; ?></span>
              <span class="call-card__label"><?php echo $c['label']; ?></span>
              <span class="call-card__value"><?php echo $c['value']; ?></span>
              <span class="call-card__action"><?php echo $c['action']; ?> <svg viewBox="0 0 15 9" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M0 4.5h13.5M10 1l3.5 3.5L10 8" /></svg></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <?php render_custom_sections('contact', 3); ?>

</main>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
  integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
  integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
<script src="assets/js/office-map.js?v=<?php echo filemtime(__DIR__ . '/assets/js/office-map.js'); ?>" defer></script>
<?php include 'include/footer.php'; ?>