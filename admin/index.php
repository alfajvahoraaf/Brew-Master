<?php
require_once __DIR__ . '/config.php';

if (isLoggedIn() && isAdmin()) {
    redirect('admin_dashboard.php');
}
redirect('login.php');
