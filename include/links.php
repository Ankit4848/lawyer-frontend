<?php
require_once __DIR__ . '/site.php';

// ==================== pages
$home_url = "index.php";
$about_url = "about.php";
$services_url = "practice-areas.php";
$practice_areas_url = "practice-areas.php";
$team_url = "team.php";
$legal_awareness_url = "legal-awareness.php";
$testimonials_url = "testimonials.php";
$disclaimer_url = "disclaimer.php";
$contact_url = "contact.php";
$all_links_url = "links.php";

// ==================== information (managed in admin → Site Settings)
$site_phones = site_phones();
$phone_number = isset($site_phones[0]) ? $site_phones[0]['number'] : '';
$phone_number_alt = isset($site_phones[1]) ? $site_phones[1]['number'] : '';
$phone_url = tel_href($phone_number);
$phone_url_alt = tel_href($phone_number_alt);
$email_address = site('email');
$email_url = $email_address !== '' ? 'mailto:' . $email_address : '';
$office_address = e(site('address'));
$google_maps_url = "#";
$topbar_location = $office_address;

// ==================== social media
$whatsapp_url = site_whatsapp_url();
$facebook_url = site('facebook_url') ?: '#';
$instagram_url = site('instagram_url') ?: '#';
$linkedin_url = site('linkedin_url') ?: '#';
$twitter_url = site('twitter_url') ?: '#';
$youtube_url = site('youtube_url') ?: '#';

// Helper function to get active class
function active_class($page, $current_page)
{
    if ($page == 'index.php' && ($current_page == 'index.php' || $current_page == 'index.html' || $current_page == '')) {
        return 'on';
    }
    return ($page == $current_page) ? 'on' : '';
}
?>