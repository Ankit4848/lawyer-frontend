<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (admin_count() === 0) {
    redirect('setup.php');
}
redirect(is_logged_in() ? 'website.php' : 'login.php');
