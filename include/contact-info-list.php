<?php
// Phone / email / address / hours list used on Home, Contact and Consulting Form.
// Values come from admin → Site Settings.
?>
<ul class="contact-info__list">
  <?php if ($ci_phones = site_phones()): ?>
    <li class="contact-info__item">
      <span class="contact-info__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path
            d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
        </svg></span>
      <div>
        <p class="contact-info__label">Phone</p>
        <p class="contact-info__value">
          <?php foreach ($ci_phones as $phone): ?>
            <a href="<?php echo e(tel_href($phone['number'])); ?>"><?php echo e($phone['number']); ?><?php if ($phone['label'] !== ''): ?> <small><?php echo e($phone['label']); ?></small><?php endif; ?></a>
          <?php endforeach; ?>
        </p>
      </div>
    </li>
  <?php endif; ?>
  <?php if (site('email') !== ''): ?>
    <li class="contact-info__item">
      <span class="contact-info__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="2.5" y="4.5" width="19" height="15" rx="1.5" />
          <path d="m3 6 9 7 9-7" />
        </svg></span>
      <div>
        <p class="contact-info__label">Email</p>
        <p class="contact-info__value">
          <a href="mailto:<?php echo e(site('email')); ?>"><?php echo e(site('email')); ?></a>
        </p>
      </div>
    </li>
  <?php endif; ?>
  <?php if (site('address') !== ''): ?>
    <li class="contact-info__item">
      <span class="contact-info__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 10.5c0 6-8 12-8 12s-8-6-8-12a8 8 0 1 1 16 0Z" />
          <circle cx="12" cy="10.5" r="3" />
        </svg></span>
      <div>
        <p class="contact-info__label">Office Address</p>
        <p class="contact-info__value">
          <small><?php echo e(site('address')); ?></small>
        </p>
      </div>
    </li>
  <?php endif; ?>
  <?php if (site('working_hours') !== ''): ?>
    <li class="contact-info__item">
      <span class="contact-info__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9.2" />
          <path d="M12 6.5V12l3.8 2.2" />
        </svg></span>
      <div>
        <p class="contact-info__label">Working Hours</p>
        <p class="contact-info__value">
          <small><?php echo e(site('working_hours')); ?></small>
        </p>
      </div>
    </li>
  <?php endif; ?>
</ul>
