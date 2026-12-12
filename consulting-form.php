<?php
$page_title = "Adv. Jay A. Tamakuwala";
$page_description = "Schedule a legal consultation with Adv. Nilesh C. Vaghasia. Submit details of your matter, preferred date, time and mode of consultation.";
include 'include/header.php';
?>
<main id="main">

  <?php render_custom_sections('consulting', 0); ?>

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.4" stroke-linecap="round"
        stroke-linejoin="round">
        <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
        <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
        <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
      </svg>
    </div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li aria-current="page">Consultation Form</li>
        </ol>
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('consulting.001'); ?><br><em><?php echo cms('consulting.002'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo cms('consulting.003'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('consulting', 1); ?>

  <section class="section surface-white" id="consultation" aria-labelledby="consultationTitle">
    <div class="shell">
      <div class="contact__grid">

        <!-- Left Column: Advocate Profile & Info -->
        <div data-reveal="left">
          <div class="contact-info is-revealed" data-reveal="left">
            <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('consulting.004'); ?></p>


            <img src="<?php echo cms_img('consulting.005'); ?>" alt="Adv. Jay A. Tamakuwala and Adv. Sonal C. Hadiya" loading="lazy" decoding="async" style="    margin: 30px 0px;
    border-radius: 10px;">

            <h2 class="consulting-profile__name" id="consultationTitle"><?php echo cms('consulting.006'); ?>
            </h2>

            <?php include 'include/contact-info-list.php'; ?>



          </div>


        </div>

        <!-- Right Column: Consulting Form -->
        <div data-reveal="right">
          <form class="form-card" data-enquiry-form data-whatsapp="<?php echo e(site_whatsapp_number()); ?>" novalidate>
            <?php echo function_exists('spam_fields_html') ? spam_fields_html() : ''; ?>
            <h3 class="form-card__title">Request a Consultation</h3>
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
                <label class="field__label" for="f-status">કેસ ની સ્થિતિ (Case Status) <span
                    class="req">*</span></label>
                <select class="field__select" id="f-status" name="case_status" required>
                  <option value="">કેસ ની સ્થિતિ પસંદ કરો (Select status)</option>
                  <option value="old_case">જૂનો કેસ (Old Case)</option>
                  <option value="new_case">નવો કેસ (New Case)</option>
                </select>
                <span class="field__error"></span>
              </div>
              <div class="field">
                <label class="field__label" for="f-name">નામ (Full Name) <span class="req">*</span></label>
                <input class="field__input" type="text" id="f-name" name="name" autocomplete="name"
                  placeholder="Full name" required>
                <span class="field__error"></span>
              </div>
            </div>

            <div class="form-row">
              <div class="field">
                <label class="field__label" for="f-phone">મોબાઇલ નંબર (Mobile No.) <span class="req">*</span></label>
                <input class="field__input" type="tel" id="f-phone" name="phone" autocomplete="tel" inputmode="tel"
                  placeholder="Mobile No" required>
                <span class="field__error"></span>
              </div>
              <div class="field">
                <label class="field__label" for="f-email">ઈ-મેલ એડ્રેસ (Email)</label>
                <input class="field__input" type="email" id="f-email" name="email" autocomplete="email"
                  placeholder="Email">
                <span class="field__error"></span>
              </div>
            </div>

            <div class="field">
              <label class="field__label">જિલ્લો (District) <span class="req">*</span></label>
              <div class="radio-group">
                <label class="radio-option">
                  <input type="radio" name="district" value="surat" required checked>
                  <span class="radio-check"></span>
                  <span class="radio-label">સુરત (Surat)</span>
                </label>
                <label class="radio-option">
                  <input type="radio" name="district" value="other" required>
                  <span class="radio-check"></span>
                  <span class="radio-label">Other (અન્ય)</span>
                </label>
              </div>
              <span class="field__error"></span>
            </div>

            <div class="field">
              <label class="field__label" for="f-address">સરનામું (Address) <span class="req">*</span></label>
              <textarea class="field__textarea" id="f-address" name="address"
                placeholder="Please Enter Proper Address ( કૃપા કરીને યોગ્ય સરનામું દાખલ કરો )" required></textarea>
              <span class="field__error"></span>
            </div>

            <div class="field">
              <label class="field__label" for="f-topic">વિષય ( Case Discussion topic) <span class="req">*</span></label>
              <select class="field__select" id="f-topic" name="topic" required>
                <option value="">Choose</option>
                <option value="civil">દીવાની કેસ (Civil Matter)</option>
                <option value="criminal">ફોજદારી કેસ (Criminal Matter)</option>
                <option value="documentation">કાનૂની દસ્તાવેજીકરણ (Legal Documentation)</option>
                <option value="dispute">વિવાદ નિવારણ (Dispute Resolution)</option>
                <option value="consultation">કાનૂની સલાહ (Legal Consultation)</option>
                <option value="other">અન્ય (Other)</option>
              </select>
              <span class="field__error"></span>
            </div>

            <div class="field">
              <label class="field__label" for="f-reference">કોના હસ્તક આવ્યા છો ? (Reference Name)</label>
              <input class="field__input" type="text" id="f-reference" name="reference" placeholder="Reference Name">
              <span class="field__error"></span>
            </div>

            <div class="field field--captcha">
              <label class="field__label" for="f-captcha">સુરક્ષા કોડ (Security Code) <span class="req">*</span></label>
              <div class="captcha">
                <img class="captcha__img" src="captcha/image.php?form=consulting" width="170" height="54"
                  alt="Security code — type the characters shown" data-captcha-img>
                <button class="captcha__refresh" type="button" data-captcha-refresh aria-label="Show a new code"
                  title="Show a new code"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7" />
                  </svg></button>
                <input class="field__input captcha__input" type="text" id="f-captcha" name="captcha"
                  data-captcha-form="consulting" autocomplete="off" autocapitalize="characters" spellcheck="false"
                  maxlength="5" placeholder="Enter code" required>
              </div>
              <span class="field__error"></span>
            </div>

            <button class="btn-adv btn-adv--block" type="submit">મુલાકાત માટે વિનંતી (Request Session) <svg
                class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg></button>

            <p class="form-note">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <rect x="4.5" y="10.5" width="15" height="10" rx="1.5" />
                <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5" />
              </svg>
              Submitting this request does not create a formal advocate-client relationship. All consultation details
              are strictly confidential.
            </p>
          </form>
        </div>

      </div>
    </div>
  </section>

  <?php render_custom_sections('consulting', 2); ?>

</main>
<?php include 'include/footer.php'; ?>