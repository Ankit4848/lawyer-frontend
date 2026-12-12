<?php
$page_title = "Adv. Jay A. Tamakuwala";
$page_description = "Meet the advocates — Adv. Jay A. Tamakuwala and Adv. Sonal C. Hadiya. Legal consultation, client advocacy, civil and criminal law, documentation and dispute resolution.";
include 'include/header.php';
?>
<main id="main">

  <?php render_custom_sections('team', 0); ?>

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
          <li aria-current="page">Our Team</li>
        </ol>
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('team.001'); ?><br><em><?php echo cms('team.002'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo cms('team.003'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('team', 1); ?>


  <section class="section team surface-dark has-grain" aria-labelledby="teamTitle">
    <div class="shell">
      <h2 class="sr-only" id="teamTitle">Advocates</h2>

      <div class="team__grid" data-reveal-group>

        <article class="adv-card">
          <div class="adv-card__media">
            <img loading="lazy" decoding="async" src="assets/images/advocates/adv-jay-tamakuwala.webp" alt="Adv. Jay A. Tamakuwala" data-ph>
            <div class="img-ph" aria-hidden="true">
              <span class="img-ph__mark">JT</span>
              <span class="img-ph__cap">advocates / adv-jay-tamakuwala.jpg</span>
            </div>
            <span class="adv-card__media-arc" aria-hidden="true"></span>
          </div>
          <div class="adv-card__body">
            <h3 class="adv-card__name">Adv. Jay A. Tamakuwala</h3>
            <p class="adv-card__role">Advocate &amp; Legal Consultant</p>
            <div class="adv-card__focus">
              <span class="adv-card__chip">Civil Law</span>
              <span class="adv-card__chip">Criminal Law</span>
              <span class="adv-card__chip">Legal Documentation</span>
            </div>
            <p class="adv-card__bio">
              Advises and represents clients in civil and criminal matters, legal
              documentation and statutory notices, with an emphasis on early and accurate
              assessment of the record before any step is taken.
            </p>

            <div class="adv-card__foot">
              <a class="adv-card__tel" href="tel:+918460123124"><svg viewBox="0 0 24 24" fill="none"
                  stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"
                  aria-hidden="true">
                  <path
                    d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
                </svg> 84601 23124</a>
              <a class="link-adv" href="contact.php">Book Consultation <svg class="btn-arrow" viewBox="0 0 15 9"
                  fill="none" aria-hidden="true">
                  <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
                </svg></a>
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
          </div>
          <div class="adv-card__body">
            <h3 class="adv-card__name">Adv. Sonal C. Hadiya</h3>
            <p class="adv-card__role">Advocate &amp; Legal Consultant</p>
            <div class="adv-card__focus">
              <span class="adv-card__chip">Legal Consultation</span>
              <span class="adv-card__chip">Client Advocacy</span>
              <span class="adv-card__chip">Dispute Resolution</span>
            </div>
            <p class="adv-card__bio">
              Works with clients on consultation, advocacy and negotiated resolution, with
              a focus on explaining the legal position and the available options clearly
              before a course of action is chosen.
            </p>

            <div class="adv-card__foot">
              <a class="adv-card__tel" href="tel:+919574874946"><svg viewBox="0 0 24 24" fill="none"
                  stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"
                  aria-hidden="true">
                  <path
                    d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
                </svg> 95748 74946</a>
              <a class="link-adv" href="contact.php">Book Consultation <svg class="btn-arrow" viewBox="0 0 15 9"
                  fill="none" aria-hidden="true">
                  <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
                </svg></a>
            </div>
          </div>
        </article>

      </div>


      <div class="team__chambers is-revealed" data-reveal="">
        <div class="team__chambers-media">
          <img loading="lazy" decoding="async" src="assets/images/advocates/chambers-team.webp"
            alt="The advocates with colleagues at the office in Surat" data-ph="">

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
            <a class="btn-adv" href="contact.php">
              Contact the Office
              <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3"></path>
              </svg>
            </a>
            <a class="link-adv" href="contact.php">
              Book a Consultation
              <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3"></path>
              </svg>
            </a>
          </div>
        </div>
      </div>

    </div>
  </section>

  <?php render_custom_sections('team', 2); ?>

  <!-- APPROACH -->
  <section class="section surface-light" aria-labelledby="approachTitle">
    <div class="shell">
      <div class="sec-head sec-head--center" data-reveal>
        <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('team.004'); ?></p>
        <h2 class="t-h2" id="approachTitle"><?php echo cms('team.005'); ?><br><?php echo cms('team.006'); ?></h2>
        <span class="justice-line justice-line--center" aria-hidden="true"></span>
      </div>

      <div class="trust-grid trust-grid--light" data-reveal-group>
        <div class="trust-grid__item">
          <span class="trust-grid__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
              <path d="M4.5 20.5a7.5 7.5 0 0 1 15 0" />
            </svg></span>
          <h3 class="trust-grid__label"><?php echo cms('team.007'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('team.008'); ?></p>
        </div>
        <div class="trust-grid__item">
          <span class="trust-grid__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2.5H6.5A1.5 1.5 0 0 0 5 4v16a1.5 1.5 0 0 0 1.5 1.5h11A1.5 1.5 0 0 0 19 20V7.5L14 2.5Z" />
              <path d="M14 2.5V7a.5.5 0 0 0 .5.5H19" />
              <path d="M8.5 12.5h7M8.5 16h4.5" />
            </svg></span>
          <h3 class="trust-grid__label"><?php echo cms('team.009'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('team.010'); ?></p>
        </div>
        <div class="trust-grid__item">
          <span class="trust-grid__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="4.5" y="10.5" width="15" height="10" rx="1.5" />
              <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5" />
            </svg></span>
          <h3 class="trust-grid__label"><?php echo cms('team.011'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('team.012'); ?></p>
        </div>
        <div class="trust-grid__item">
          <span class="trust-grid__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 2.5 4.5 5.5v6c0 4.5 3.2 8.4 7.5 10 4.3-1.6 7.5-5.5 7.5-10v-6L12 2.5Z" />
              <path d="m8.8 11.8 2.2 2.2 4.2-4.2" />
            </svg></span>
          <h3 class="trust-grid__label"><?php echo cms('team.013'); ?></h3>
          <p class="trust-grid__desc"><?php echo cms('team.014'); ?></p>
        </div>
      </div>
    </div>
  </section>

  <?php render_custom_sections('team', 3); ?>


  <?php include 'include/cta-band.php'; ?>

  <?php render_custom_sections('team', 4); ?>

</main>
<?php include 'include/footer.php'; ?>