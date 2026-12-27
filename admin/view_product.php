<?php
require_once __DIR__ . '/config.php';
requireAdmin('login.php');

$product_id = (int)($_GET['id'] ?? 0);
if ($product_id <= 0) {
    die('Invalid product ID.');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    die('Product not found.');
}

$imgUrl = resolveImageUrl($product['image_path'] ?? '', '../');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Product - <?php echo e($product['name']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f9;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #6F4E37;
            margin-bottom: 15px;
        }
        .product-details {
            display: flex;
            gap: 30px;
            align-items: flex-start;
        }
        .product-details img {
            max-width: 350px;
            height: auto;
            border-radius: 12px;
            border: 2px solid #ddd;
        }
        .info {
            flex: 1;
        }
        .info p {
            margin: 10px 0;
            font-size: 1.1em;
            color: #333;
        }
        .price {
            font-size: 1.4em;
            font-weight: bold;
            color: #D2691E;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin-top: 20px;
            background: #6F4E37;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #D2691E;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo e($product['name']); ?></h1>
        <div class="product-details">
            <?php if ($imgUrl !== ''): ?>
                <img src="<?php echo e($imgUrl); ?>" alt="<?php echo e($product['name']); ?>">
            <?php endif; ?>
            <div class="info">
                <p class="price">$<?php echo number_format((float)$product['price'], 2); ?></p>
                <p><strong>Category:</strong> <?php echo e($product['category']); ?></p>
                <p><strong>Stock:</strong> <?php echo (int)$product['stock']; ?> units</p>
                <p><strong>Description:</strong> <?php echo nl2br(e($product['description'])); ?></p>
                <a href="admin_dashboard.php?tab=products" class="btn">⬅ Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
