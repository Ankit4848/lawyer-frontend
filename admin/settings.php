<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/office-map.php';
require_login();

// Fields on this page: key => [label, max length]
$text_fields = [
    'brand_name' => ['Brand name', 60],
    'brand_tagline' => ['Brand tagline', 80],
    'phone_1_label' => ['First number — name', 80],
    'phone_1' => ['First number', 25],
    'phone_2_label' => ['Second number — name', 80],
    'phone_2' => ['Second number', 25],
    'call_number' => ['“Call Now” number', 25],
    'email' => ['Email address', 120],
    'address' => ['Office address', 300],
    'working_hours' => ['Working hours', 120],
    'facebook_url' => ['Facebook', 255],
    'instagram_url' => ['Instagram', 255],
    'linkedin_url' => ['LinkedIn', 255],
    'youtube_url' => ['YouTube', 255],
    'twitter_url' => ['X (Twitter)', 255],
    'footer_tagline' => ['Footer tagline', 150],
    'footer_about' => ['Footer about text', 400],
    'copyright_name' => ['Copyright name', 80],
];
$phone_keys = ['phone_1', 'phone_2', 'call_number'];
$url_keys = ['facebook_url', 'instagram_url', 'linkedin_url', 'youtube_url', 'twitter_url'];

$errors = [];
$values = [];
foreach ($text_fields as $key => $meta) {
    $values[$key] = get_setting($key);
}
$values['whatsapp_number'] = whatsapp_number_display();
$values['show_home_testimonials'] = get_setting('show_home_testimonials');   // the number every WhatsApp button uses
$saved_pin = office_map_location();
$values['map_pin'] = $saved_pin['lat'] . ', ' . $saved_pin['lng'];
$map_notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($values) as $key) {
        $values[$key] = trim(isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '');
    }

    // Office map pin: "21.181028, 72.829412" or a Google Maps link containing the coordinates
    $pin = null;
    $pin_text = urldecode($values['map_pin']);
    foreach (['~!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)~', '~@(-?\d+\.\d+),\s*(-?\d+\.\d+)~',
        '~(?:q|query|destination|ll)=(-?\d+\.\d+),\s*(-?\d+\.\d+)~', '~^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$~'] as $re) {
        if (preg_match($re, $pin_text, $m) && office_map_valid((float) $m[1], (float) $m[2])) {
            $pin = [round((float) $m[1], 6), round((float) $m[2], 6)];
            break;
        }
    }
    if (!$pin) {
        $errors[] = 'Office map pin: enter the latitude and longitude (e.g. 21.181028, 72.829412) or paste a Google Maps link to the exact spot.';
    }

    foreach ($text_fields as $key => [$label, $max]) {
        if (str_len($values[$key]) > $max) {
            $errors[] = "$label must be $max characters or fewer.";
        }
    }
    foreach ($phone_keys as $key) {
        if ($values[$key] !== '' && !preg_match('/^[\d\s()+-]{6,25}$/', $values[$key])) {
            $errors[] = $text_fields[$key][0] . ' can only contain digits, spaces, +, - and brackets.';
        }
    }
    foreach ([1, 2] as $n) {
        if ($values["phone_$n"] !== '' && $values["phone_{$n}_label"] === '') {
            $errors[] = "Enter a name for the " . ($n === 1 ? 'first' : 'second') . " number (e.g. the advocate's name).";
        }
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    foreach ($url_keys as $key) {
        if ($values[$key] !== '' && !preg_match('~^https?://~i', $values[$key])) {
            $errors[] = $text_fields[$key][0] . ' link must start with https://';
        }
    }
    if ($values['brand_name'] === '') {
        $errors[] = 'Enter the brand name.';
    }

    // WhatsApp: digits only, 10-digit numbers get the 91 country code
    $whatsapp_raw = $values['whatsapp_number'];
    $digits = preg_replace('/\D+/', '', $whatsapp_raw);
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    if ($whatsapp_raw !== '' && preg_match('/[^\d\s()+-]/', $whatsapp_raw)) {
        $errors[] = 'The WhatsApp number can only contain digits, spaces, +, - and brackets.';
    } elseif ($digits !== '' && (strlen($digits) < 11 || strlen($digits) > 15)) {
        $errors[] = 'Enter the WhatsApp number with country code, e.g. 91 84601 23124.';
    }

    if (!$errors) {
        foreach ($text_fields as $key => $meta) {
            set_setting($key, $values[$key]);
        }
        set_setting('whatsapp_number', $digits);
        set_setting('show_home_testimonials', !empty($_POST['show_home_testimonials']) ? '1' : '0');
        set_setting(WHATSAPP_NUMBER_RESET_FLAG, '1');   // keep this choice from now on

        // New pin (or routes missing): work out the four approach routes again
        $pin_changed = abs($pin[0] - $saved_pin['lat']) > 0.0000001 || abs($pin[1] - $saved_pin['lng']) > 0.0000001;
        set_setting('map_lat', (string) $pin[0]);
        set_setting('map_lng', (string) $pin[1]);
        if ($pin_changed || !office_map_routes()) {
            $routes = office_map_compute_routes($pin[0], $pin[1]);
            if ($routes['ok']) {
                set_setting('map_routes', $routes['json']);
                $map_notice = ' The Contact page map and its four routes were updated for the new pin.';
            } else {
                flash('error', 'Map pin saved, but the routes could not be worked out right now (' . $routes['error']
                    . ') The Contact page shows the pin only. Click Save again later to retry.');
            }
        }
        flash('success', 'Settings saved. The website now shows the updated details.' . $map_notice);
        redirect('settings.php');
    }
}

$saved_whatsapp = whatsapp_number();

function settings_input($key, $label, $values, $opts = [])
{
    $type = isset($opts['type']) ? $opts['type'] : 'text';
    $hint = isset($opts['hint']) ? ' <small>(' . e($opts['hint']) . ')</small>' : '';
    $placeholder = isset($opts['placeholder']) ? $opts['placeholder'] : '';
    echo '<label class="field"><span class="field__label">' . e($label) . $hint . '</span>';
    if ($type === 'textarea') {
        echo '<textarea class="input" name="' . e($key) . '" rows="' . (isset($opts['rows']) ? (int) $opts['rows'] : 3) . '" placeholder="' . e($placeholder) . '">' . e($values[$key]) . '</textarea>';
    } else {
        echo '<input class="input" type="' . e($type) . '" name="' . e($key) . '" value="' . e($values[$key]) . '" placeholder="' . e($placeholder) . '">';
    }
    echo '</label>';
}

$admin_title = 'Site Settings';
$admin_nav = 'settings';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Site Settings</h1>
    <p>Contact details and links used across the whole website — header, footer, contact page and “Call” sections.</p>
  </div>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error" role="alert">
    <strong>Please fix the following:</strong>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?php echo e($error); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" class="form settings-grid">
  <?php echo csrf_field(); ?>

  <section class="card">
    <h2 class="card__title">Phone Numbers</h2>
    <p class="card__hint">Shown with the name on the Contact page, footer, mobile menu and every “Call” section.</p>
    <div class="form-row">
      <?php settings_input('phone_1_label', 'First number — name', $values, ['placeholder' => 'Adv. Jay A. Tamakuwala']); ?>
      <?php settings_input('phone_1', 'First number', $values, ['type' => 'tel', 'placeholder' => '84601 23124']); ?>
    </div>
    <div class="form-row">
      <?php settings_input('phone_2_label', 'Second number — name', $values, ['placeholder' => 'Adv. Sonal C. Hadiya']); ?>
      <?php settings_input('phone_2', 'Second number', $values, ['type' => 'tel', 'placeholder' => '84601 23124']); ?>
    </div>
    <?php settings_input('call_number', '“Call Now” number', $values, ['type' => 'tel', 'hint' => 'used by the Call Now and mobile Call buttons', 'placeholder' => '84601 23124']); ?>
  </section>

  <section class="card">
    <h2 class="card__title">WhatsApp</h2>
    <p class="card__hint">The one number used by every WhatsApp button, icon and link on the website — the floating
      button, header and footer icons, the mobile bar, and the Home, Contact, Consulting and practice-area enquiry
      forms. Left empty, +91 84601 23124 is used.</p>
    <?php settings_input('whatsapp_number', 'WhatsApp number', $values, ['type' => 'tel', 'hint' => 'with country code', 'placeholder' => '91 84601 23124']); ?>
    <p class="card__hint">
      Currently: <strong><?php echo e(whatsapp_number_display()); ?></strong> ·
      <a href="<?php echo e(whatsapp_chat_url()); ?>" target="_blank" rel="noopener">Test this number</a>
    </p>
  </section>

  <section class="card">
    <h2 class="card__title">Office</h2>
    <?php settings_input('email', 'Email address', $values, ['type' => 'email', 'placeholder' => 'office@example.com']); ?>
    <?php settings_input('address', 'Office address', $values, ['type' => 'textarea', 'rows' => 3]); ?>
    <?php settings_input('working_hours', 'Working hours', $values, ['placeholder' => 'Consultations by prior appointment.']); ?>
    <?php settings_input('map_pin', 'Office map pin', $values, ['hint' => 'latitude, longitude — or paste a Google Maps link', 'placeholder' => '21.181028, 72.829412']); ?>
    <p class="card__hint">Used for the Contact page map, its four approach routes (North, East, South, West) and the
      “Get Directions” button. To find it: in Google Maps, right-click the exact building and click the numbers
      at the top of the menu to copy them.
      <a href="<?php echo e(office_map_place_url($saved_pin)); ?>" target="_blank" rel="noopener">Check the current pin ↗</a></p>
  </section>

  <section class="card">
    <h2 class="card__title">Client Testimonials</h2>
    <label class="choice">
      <input type="checkbox" name="show_home_testimonials" value="1" <?php echo $values['show_home_testimonials'] === '1' ? 'checked' : ''; ?>>
      <span>Show the testimonials section on the home page</span>
    </label>
    <p class="card__hint">Keep this off until the sample entries (Page Content → Home → Client Experiences) are
      replaced with genuine feedback that clients have agreed in writing to publish. Invented or sample reviews must
      not be shown; the Bar Council of India rules restrict advocates' publicity.</p>
  </section>

  <section class="card">
    <h2 class="card__title">Social Links</h2>
    <p class="card__hint">Facebook and Instagram are always shown in the footer (next to WhatsApp); the others appear once you fill them in.</p>
    <?php settings_input('facebook_url', 'Facebook', $values, ['type' => 'url', 'placeholder' => 'https://facebook.com/…']); ?>
    <?php settings_input('instagram_url', 'Instagram', $values, ['type' => 'url', 'placeholder' => 'https://instagram.com/…']); ?>
    <?php settings_input('linkedin_url', 'LinkedIn', $values, ['type' => 'url', 'placeholder' => 'https://linkedin.com/in/…']); ?>
    <?php settings_input('youtube_url', 'YouTube', $values, ['type' => 'url', 'placeholder' => 'https://youtube.com/@…']); ?>
    <?php settings_input('twitter_url', 'X (Twitter)', $values, ['type' => 'url', 'placeholder' => 'https://x.com/…']); ?>
  </section>

  <section class="card">
    <h2 class="card__title">Brand &amp; Footer</h2>
    <div class="form-row">
      <?php settings_input('brand_name', 'Brand name', $values, ['placeholder' => 'Jay & Sonal']); ?>
      <?php settings_input('brand_tagline', 'Brand tagline', $values, ['placeholder' => 'Advocate & Legal Consultant']); ?>
    </div>
    <?php settings_input('footer_tagline', 'Footer tagline', $values); ?>
    <?php settings_input('footer_about', 'Footer about text', $values, ['type' => 'textarea', 'rows' => 3]); ?>
    <?php settings_input('copyright_name', 'Copyright name', $values, ['hint' => '© year [name]. All Rights Reserved.', 'placeholder' => 'Adv. Tamakuwala']); ?>
  </section>

  <div class="settings-grid__actions">
    <button type="submit" class="btn btn--primary">Save settings</button>
  </div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
