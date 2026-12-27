<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    $_SESSION['login_error'] = 'Invalid security token. Please try again.';
    redirect('login.php');
}

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Please enter both username/email and password.';
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    if (isset($user['is_active']) && (int)$user['is_active'] !== 1) {
        $_SESSION['login_error'] = 'Your account has been deactivated.';
        redirect('login.php');
    }

    if ((int)$user['is_admin'] !== 1) {
        $_SESSION['login_error'] = 'Access denied. Admin privileges required.';
        redirect('login.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['is_admin'] = 1;

    redirect('admin_dashboard.php');
}

$_SESSION['login_error'] = 'Invalid username or password.';
redirect('login.php');
