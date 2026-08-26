<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect(current_role() . '/dashboard.php');
} else {
    redirect('login.php');
}
