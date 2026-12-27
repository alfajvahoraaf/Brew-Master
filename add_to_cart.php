<?php
require_once __DIR__ . '/config.php';
requireLogin();

if (!isset($_GET['id'])) {
    redirect('products.php');
}

$product_id = (int)$_GET['id'];
if ($product_id <= 0) {
    redirect('products.php');
}

// Check if product exists, is visible, and has stock
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND (visible = 1 OR visible IS NULL)");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product || (int)$product['stock'] <= 0) {
    redirect('products.php');
}

// Check if item already in cart
$stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->execute([$_SESSION['user_id'], $product_id]);
$existing_item = $stmt->fetch();

if ($existing_item) {
    $new_quantity = min((int)$existing_item['quantity'] + 1, (int)$product['stock']);
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $stmt->execute([$new_quantity, $existing_item['id']]);
} else {
    $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
}

$allowed_redirects = ['cart.php', 'products.php', 'index.php'];
$redirect_to = $_GET['redirect'] ?? 'cart.php';
if (!in_array($redirect_to, $allowed_redirects, true)) {
    $redirect_to = 'cart.php';
}
redirect($redirect_to);
