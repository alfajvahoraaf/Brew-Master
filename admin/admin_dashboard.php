<?php
require_once __DIR__ . '/config.php';
requireAdmin('login.php');

$activeTab = $_GET['tab'] ?? 'products';
$allowedTabs = ['products', 'users', 'sales', 'reports', 'bookings', 'messages'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'products';
}

$success = $_SESSION['admin_flash_success'] ?? '';
$error = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash_success'], $_SESSION['admin_flash_error']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $_SESSION['admin_flash_error'] = 'Invalid security token. Please try again.';
        redirect('admin_dashboard.php?tab=' . urlencode($activeTab));
    }

    switch ($_POST['action']) {
        // Product Management
        case 'add_product':
            try {
                $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, image_path, stock) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    trim((string)($_POST['name'] ?? '')),
                    trim((string)($_POST['description'] ?? '')),
                    (float)($_POST['price'] ?? 0),
                    trim((string)($_POST['category'] ?? '')),
                    trim((string)($_POST['image_path'] ?? '')),
                    (int)($_POST['stock'] ?? 0)
                ]);
                $_SESSION['admin_flash_success'] = "Product added successfully!";
            } catch (PDOException $e) {
                error_log('Add product failed: ' . $e->getMessage());
                $_SESSION['admin_flash_error'] = "Error adding product.";
            }
            redirect('admin_dashboard.php?tab=products');

        case 'edit_product':
            try {
                $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, category=?, image_path=?, stock=? WHERE id=?");
                $stmt->execute([
                    trim((string)($_POST['name'] ?? '')),
                    trim((string)($_POST['description'] ?? '')),
                    (float)($_POST['price'] ?? 0),
                    trim((string)($_POST['category'] ?? '')),
                    trim((string)($_POST['image_path'] ?? '')),
                    (int)($_POST['stock'] ?? 0),
                    (int)($_POST['id'] ?? 0)
                ]);
                $_SESSION['admin_flash_success'] = "Product updated successfully!";
            } catch (PDOException $e) {
                error_log('Update product failed: ' . $e->getMessage());
                $_SESSION['admin_flash_error'] = "Error updating product.";
            }
            redirect('admin_dashboard.php?tab=products');

        case 'delete_product':
            try {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
                $stmt->execute([(int)($_POST['id'] ?? 0)]);
                $_SESSION['admin_flash_success'] = "Product deleted successfully!";
            } catch (PDOException $e) {
                error_log('Delete product failed: ' . $e->getMessage());
                $_SESSION['admin_flash_error'] = "Error deleting product.";
            }
            redirect('admin_dashboard.php?tab=products');

        case 'toggle_product':
            try {
                $stmt = $pdo->prepare("UPDATE products SET visible = CASE WHEN visible = 1 THEN 0 ELSE 1 END WHERE id=?");
                $stmt->execute([(int)($_POST['id'] ?? 0)]);
                $_SESSION['admin_flash_success'] = "Product visibility updated!";
            } catch (PDOException $e) {
                error_log('Toggle product failed: ' . $e->getMessage());
                $_SESSION['admin_flash_error'] = "Error updating visibility.";
            }
            redirect('admin_dashboard.php?tab=products');

        // User Management
        case 'toggle_user':
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id === (int)$_SESSION['user_id']) {
                $_SESSION['admin_flash_error'] = "You cannot deactivate your own account!";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?");
                if ($stmt->execute([$user_id])) {
                    $_SESSION['admin_flash_success'] = "User status updated successfully!";
                } else {
                    $_SESSION['admin_flash_error'] = "Failed to update user status.";
                }
            }
            redirect('admin_dashboard.php?tab=users');

        case 'delete_user':
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id !== (int)$_SESSION['user_id']) {
                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$user_id]);

                    $stmt = $pdo->prepare("DELETE oi FROM order_items oi INNER JOIN orders o ON oi.order_id = o.id WHERE o.user_id = ?");
                    $stmt->execute([$user_id]);

                    $stmt = $pdo->prepare("DELETE FROM orders WHERE user_id = ?");
                    $stmt->execute([$user_id]);

                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);

                    $pdo->commit();
                    $_SESSION['admin_flash_success'] = "User deleted successfully!";
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Delete user failed: ' . $e->getMessage());
                    $_SESSION['admin_flash_error'] = "Failed to delete user.";
                }
            } else {
                $_SESSION['admin_flash_error'] = "You cannot delete your own account!";
            }
            redirect('admin_dashboard.php?tab=users');

        // Booking Management
        case 'update_booking_status':
            $booking_id = (int)($_POST['booking_id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            if (in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
                $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
                if ($stmt->execute([$status, $booking_id])) {
                    $_SESSION['admin_flash_success'] = "Booking status updated successfully!";
                } else {
                    $_SESSION['admin_flash_error'] = "Failed to update booking status.";
                }
            } else {
                $_SESSION['admin_flash_error'] = "Invalid booking status.";
            }
            redirect('admin_dashboard.php?tab=bookings');

        case 'delete_booking':
            $booking_id = (int)($_POST['booking_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
            if ($stmt->execute([$booking_id])) {
                $_SESSION['admin_flash_success'] = "Booking deleted successfully!";
            } else {
                $_SESSION['admin_flash_error'] = "Failed to delete booking.";
            }
            redirect('admin_dashboard.php?tab=bookings');

        // Contact Messages Management
        case 'update_message_status':
            $message_id = (int)($_POST['message_id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            if (in_array($status, ['unread', 'read', 'replied'], true)) {
                $stmt = $pdo->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
                if ($stmt->execute([$status, $message_id])) {
                    $_SESSION['admin_flash_success'] = "Message status updated successfully!";
                } else {
                    $_SESSION['admin_flash_error'] = "Failed to update message status.";
                }
            } else {
                $_SESSION['admin_flash_error'] = "Invalid message status.";
            }
            redirect('admin_dashboard.php?tab=messages');

        case 'delete_message':
            $message_id = (int)($_POST['message_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            if ($stmt->execute([$message_id])) {
                $_SESSION['admin_flash_success'] = "Message deleted successfully!";
            } else {
                $_SESSION['admin_flash_error'] = "Failed to delete message.";
            }
            redirect('admin_dashboard.php?tab=messages');

        // Feedback Management
        case 'update_feedback_status':
            $feedback_id = (int)($_POST['feedback_id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            if (in_array($status, ['new', 'reviewed', 'addressed'], true)) {
                $stmt = $pdo->prepare("UPDATE feedback SET status = ? WHERE id = ?");
                if ($stmt->execute([$status, $feedback_id])) {
                    $_SESSION['admin_flash_success'] = "Feedback status updated successfully!";
                } else {
                    $_SESSION['admin_flash_error'] = "Failed to update feedback status.";
                }
            } else {
                $_SESSION['admin_flash_error'] = "Invalid feedback status.";
            }
            redirect('admin_dashboard.php?tab=messages');

        case 'delete_feedback':
            $feedback_id = (int)($_POST['feedback_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM feedback WHERE id = ?");
            if ($stmt->execute([$feedback_id])) {
                $_SESSION['admin_flash_success'] = "Feedback deleted successfully!";
            } else {
                $_SESSION['admin_flash_error'] = "Failed to delete feedback.";
            }
            redirect('admin_dashboard.php?tab=messages');
    }
}

// Get products
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get product for editing
$editProduct = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get sales data
$sales = $pdo->query("
    SELECT 
        o.id,
        MAX(o.order_date) as order_date,
        MAX(o.total_amount) as total_amount,
        MAX(o.status) as status,
        TRIM(CONCAT(COALESCE(MAX(u.first_name), ''), ' ', COALESCE(MAX(u.last_name), ''))) as customer_name,
        MAX(u.email) as customer_email,
        COUNT(oi.id) as item_count
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    GROUP BY o.id 
    ORDER BY MAX(o.order_date) DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get filter parameters for reports
$report_filter = $_GET['report_filter'] ?? 'monthly';
$report_year = (int)($_GET['report_year'] ?? date('Y'));
$report_month_int = max(1, min(12, (int)($_GET['report_month'] ?? date('m'))));
$report_month = str_pad((string)$report_month_int, 2, '0', STR_PAD_LEFT);

// Build sales report query based on filters
$report_where = "WHERE o.status = 'completed'";
$report_params = [];

if ($report_filter == 'monthly') {
    $report_where .= " AND YEAR(o.order_date) = ? AND MONTH(o.order_date) = ?";
    $report_params = [$report_year, $report_month_int];
} elseif ($report_filter == 'yearly') {
    $report_where .= " AND YEAR(o.order_date) = ?";
    $report_params = [$report_year];
}

// Get detailed sales report
$stmt = $pdo->prepare("
    SELECT 
        o.id as order_id,
        MAX(o.order_date) as order_date,
        MAX(o.total_amount) as total_amount,
        MAX(o.status) as status,
        TRIM(CONCAT(COALESCE(MAX(u.first_name), ''), ' ', COALESCE(MAX(u.last_name), ''))) as customer_name,
        MAX(u.email) as customer_email,
        MAX(u.phone) as customer_phone,
        MAX(u.address) as customer_address,
        MAX(u.city) as customer_city,
        GROUP_CONCAT(CONCAT(p.name, ' (Qty: ', oi.quantity, ', Price: $', oi.price, ')') SEPARATOR '; ') as order_items,
        COUNT(oi.id) as item_count,
        COALESCE(SUM(oi.quantity), 0) as total_quantity
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    LEFT JOIN products p ON oi.product_id = p.id
    $report_where 
    GROUP BY o.id 
    ORDER BY MAX(o.order_date) DESC
");
$stmt->execute($report_params);
$sales_report = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly sales summary
$monthly_summary = $pdo->prepare("
    SELECT 
        YEAR(order_date) as year,
        MONTH(order_date) as month,
        MAX(MONTHNAME(order_date)) as month_name,
        COUNT(*) as total_orders,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_order_value
    FROM orders 
    WHERE status = 'completed' AND YEAR(order_date) = ?
    GROUP BY YEAR(order_date), MONTH(order_date)
    ORDER BY YEAR(order_date) DESC, MONTH(order_date) DESC
");

$monthly_summary->execute([$report_year]);
$monthly_data = $monthly_summary->fetchAll(PDO::FETCH_ASSOC);

// Calculate report totals
$report_total_revenue = array_sum(array_column($sales_report, 'total_amount'));
$report_total_orders = count($sales_report);
$report_avg_order = $report_total_orders > 0 ? $report_total_revenue / $report_total_orders : 0;

// Get bookings data
$bookings = $pdo->query("SELECT * FROM bookings ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get booking statistics
$booking_stats = [
    'total_bookings' => count($bookings),
    'pending_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn(),
    'confirmed_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn(),
    'cancelled_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'")->fetchColumn()
];

// Get contact messages data
$contact_messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get feedback data
$feedback_data = $pdo->query("SELECT * FROM feedback ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get message and feedback statistics
$message_stats = [
    'total_messages' => count($contact_messages),
    'unread_messages' => $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn(),
    'read_messages' => $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'")->fetchColumn(),
    'total_feedback' => count($feedback_data),
    'new_feedback' => $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'new'")->fetchColumn(),
    'avg_rating' => $pdo->query("SELECT AVG(rating) FROM feedback")->fetchColumn() ?: 0
];

// Get statistics
$stats = [
    'total_products' => count($products),
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn(),
    'total_orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'total_revenue' => $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn()
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BrewMaster Coffee</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
        }

        .admin-header {
            background: linear-gradient(135deg, #6B4423, #8B4513);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .tabs {
            display: flex;
            background: white;
            border-radius: 10px 10px 0 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 0;
        }

        .tab {
            flex: 1;
            padding: 1rem 2rem;
            text-align: center;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            text-decoration: none;
            color: #6B4423;
            font-weight: bold;
        }

        .tab:hover,
        .tab.active {
            background: #f8f9fa;
            border-bottom-color: #D2691E;
            color: #D2691E;
        }

        .tab-content {
            background: white;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            min-height: 600px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #D2691E, #FF8C00);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .form-section {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }

        .form-section h3 {
            color: #6B4423;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #6B4423;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #D2691E;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(45deg, #D2691E, #FF8C00);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            margin: 0.25rem;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(210, 105, 30, 0.3);
        }

        .btn-danger {
            background: linear-gradient(45deg, #dc3545, #e74c3c);
        }

        .btn-success {
            background: linear-gradient(45deg, #28a745, #20c997);
        }

        .btn-warning {
            background: linear-gradient(45deg, #ffc107, #fd7e14);
        }

        .btn-small {
            padding: 5px 10px;
            font-size: 0.875rem;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background: #f8f9fa;
            color: #6B4423;
            font-weight: bold;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .product-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            transition: all 0.3s;
        }

        .product-card:hover {
            border-color: #D2691E;
            transform: translateY(-2px);
        }

        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .product-info h4 {
            color: #6B4423;
            margin-bottom: 0.5rem;
        }

        .product-price {
            font-size: 1.2rem;
            font-weight: bold;
            color: #D2691E;
        }

        .product-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .status {
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.875rem;
            font-weight: bold;
        }

        .status.active {
            background: #d4edda;
            color: #155724;
        }

        .status.inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .status.visible {
            background: #d4edda;
            color: #155724;
        }

        .status.hidden {
            background: #f8d7da;
            color: #721c24;
        }

        .status.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status.confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status.cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status.unread {
            background: #fff3cd;
            color: #856404;
        }

        .status.read {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status.replied {
            background: #d4edda;
            color: #155724;
        }

        .status.new {
            background: #fff3cd;
            color: #856404;
        }

        .status.reviewed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status.addressed {
            background: #d4edda;
            color: #155724;
        }

        .booking-details {
            max-width: 250px;
        }

        .booking-message {
            max-width: 200px;
            word-wrap: break-word;
        }

        .message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-weight: bold;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .search-box {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-size: 1rem;
        }

        .report-summary {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #D2691E;
        }

        .report-summary h4 {
            color: #6B4423;
            margin-bottom: 1rem;
        }

        .table-responsive {
            overflow-x: auto;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }

        .table thead th {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .export-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .filter-form {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-form .form-group {
            margin-bottom: 0;
            min-width: 120px;
        }

        @media (max-width: 768px) {
            .tabs {
                flex-direction: column;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .product-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .product-actions {
                width: 100%;
                justify-content: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="header-container">
            <div class="logo">
                <i class="fas fa-coffee"></i> BrewMaster Admin
            </div>
            <div class="admin-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="../index.php" class="logout-btn">
                    <i class="fas fa-home"></i> Main Site
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($success): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo e($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Dashboard -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_products']; ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $booking_stats['total_bookings']; ?></div>
                <div class="stat-label">Table Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?php echo number_format($stats['total_revenue'], 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="tabs">
            <a href="?tab=products" class="tab <?php echo $activeTab == 'products' ? 'active' : ''; ?>">
                <i class="fas fa-coffee"></i> Products
            </a>
            <a href="?tab=users" class="tab <?php echo $activeTab == 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="?tab=sales" class="tab <?php echo $activeTab == 'sales' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Sales
            </a>
            <a href="?tab=reports" class="tab <?php echo $activeTab == 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-file-excel"></i> Reports
            </a>
            <a href="?tab=bookings" class="tab <?php echo $activeTab == 'bookings' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Bookings
            </a>
            <a href="?tab=messages" class="tab <?php echo $activeTab == 'messages' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> Messages
            </a>
        </div>

        <div class="tab-content">
            <?php if ($activeTab == 'products'): ?>
                <!-- Products Management -->
                <div class="form-section">
                    <h3><?php echo $editProduct ? 'Edit Product' : 'Add New Product'; ?></h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo $editProduct ? 'edit_product' : 'add_product'; ?>">
                        <?php if ($editProduct): ?>
                            <input type="hidden" name="id" value="<?php echo $editProduct['id']; ?>">
                        <?php endif; ?>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="name">Product Name *</label>
                                <input type="text" id="name" name="name" value="<?php echo $editProduct ? htmlspecialchars($editProduct['name']) : ''; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="price">Price ($) *</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $editProduct ? $editProduct['price'] : ''; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="Dark Roast" <?php echo ($editProduct && $editProduct['category'] == 'Dark Roast') ? 'selected' : ''; ?>>Dark Roast</option>
                                    <option value="Medium Roast" <?php echo ($editProduct && $editProduct['category'] == 'Medium Roast') ? 'selected' : ''; ?>>Medium Roast</option>
                                    <option value="Light Roast" <?php echo ($editProduct && $editProduct['category'] == 'Light Roast') ? 'selected' : ''; ?>>Light Roast</option>
                                    <option value="Espresso" <?php echo ($editProduct && $editProduct['category'] == 'Espresso') ? 'selected' : ''; ?>>Espresso</option>
                                    <option value="Decaf" <?php echo ($editProduct && $editProduct['category'] == 'Decaf') ? 'selected' : ''; ?>>Decaf</option>
                                    <option value="Cold Brew" <?php echo ($editProduct && $editProduct['category'] == 'Cold Brew') ? 'selected' : ''; ?>>Cold Brew</option>
                                    <option value="Accessories" <?php echo ($editProduct && $editProduct['category'] == 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="stock">Stock Quantity *</label>
                                <input type="number" id="stock" name="stock" min="0" value="<?php echo $editProduct ? $editProduct['stock'] : '0'; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="image_path">Image URL or Filename *</label>
                                <input type="text" id="image_path" name="image_path" value="<?php echo $editProduct ? e($editProduct['image_path']) : ''; ?>" required>
                                <small>Example: Espresso.png (in images/) or full https:// URL</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3"><?php echo $editProduct ? e($editProduct['description']) : ''; ?></textarea>
                        </div>

                        <button type="submit" class="btn">
                            <?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
                        </button>

                        <?php if ($editProduct): ?>
                            <a href="?tab=products" class="btn" style="background: #6c757d;">Cancel Edit</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Products List -->
                <h3>All Products (<?php echo count($products); ?>)</h3>
                <input type="text" class="search-box" id="productSearch" placeholder="Search products..." onkeyup="searchProducts()">
                
                <div id="productsList">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card" data-name="<?php echo strtolower($product['name']); ?>" data-category="<?php echo strtolower($product['category']); ?>">
                            <div class="product-header">
                                <div class="product-info">
                                    <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                    <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                                    <span class="status <?php echo ($product['visible'] ?? 1) ? 'visible' : 'hidden'; ?>">
                                        <?php echo ($product['visible'] ?? 1) ? 'Visible' : 'Hidden'; ?>
                                    </span>
                                </div>
                                <div class="product-actions">
                                    <a href="?tab=products&edit=<?php echo $product['id']; ?>" class="btn btn-small">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="toggle_product">
                                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" class="btn btn-small <?php echo ($product['visible'] ?? 1) ? 'btn-warning' : 'btn-success'; ?>">
                                            <?php echo ($product['visible'] ?? 1) ? 'Hide' : 'Show'; ?>
                                        </button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
                                        <button type="submit" class="btn btn-small btn-danger">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                    <a href="view_product.php?id=<?php echo (int)$product['id']; ?>" class="btn btn-small" style="background:#007bff; color:white;">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </div>
                            </div>
                            <p><strong>Category:</strong> <?php echo e($product['category']); ?></p>
                            <p><strong>Stock:</strong> <?php echo (int)$product['stock']; ?> units</p>
                            <p><strong>Description:</strong> <?php echo e($product['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($activeTab == 'users'): ?>
                <!-- Users Management -->
                <h3>User Management (<?php echo count($users); ?> users)</h3>
                <input type="text" class="search-box" id="userSearch" placeholder="Search users..." onkeyup="searchUsers()">
                
                <div class="table-responsive">
                    <table class="table" id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr data-name="<?php echo strtolower($user['first_name'] . ' ' . $user['last_name']); ?>" data-email="<?php echo strtolower($user['email']); ?>">
                                <td>#<?php echo $user['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                    <?php if ($user['is_admin']): ?>
                                        <span class="status" style="background: #d1ecf1; color: #0c5460;">Admin</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?: 'N/A'); ?></td>
                                <td>
                                    <span class="status <?php echo ($user['is_active'] ?? 1) ? 'active' : 'inactive'; ?>">
                                        <?php echo ($user['is_active'] ?? 1) ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-small <?php echo ($user['is_active'] ?? 1) ? 'btn-warning' : 'btn-success'; ?>">
                                                <?php echo ($user['is_active'] ?? 1) ? 'Deactivate' : 'Activate'; ?>
                                            </button>
                                        </form>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to permanently delete this user?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-small btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="status" style="background: #d1ecf1; color: #0c5460;">You</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($activeTab == 'sales'): ?>
                <!-- Sales Management -->
                <h3>Sales Overview (<?php echo count($sales); ?> orders)</h3>
                <input type="text" class="search-box" id="salesSearch" placeholder="Search orders..." onkeyup="searchSales()">
                
                <div class="table-responsive">
                    <table class="table" id="salesTable">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sales as $sale): ?>
                            <tr data-customer="<?php echo e(strtolower((string)$sale['customer_name'])); ?>" data-email="<?php echo e(strtolower((string)$sale['customer_email'])); ?>">
                                <td>#<?php echo (int)$sale['id']; ?></td>
                                <td><?php echo !empty($sale['order_date']) ? date('M d, Y H:i', strtotime((string)$sale['order_date'])) : 'N/A'; ?></td>
                                <td>
                                    <?php echo e(($sale['customer_name'] ?? '') ?: 'Guest'); ?><br>
                                    <small><?php echo e($sale['customer_email'] ?: 'N/A'); ?></small>
                                </td>
                                <td><?php echo (int)$sale['item_count']; ?> items</td>
                                <td>$<?php echo number_format((float)($sale['total_amount'] ?? 0), 2); ?></td>
                                <td>
                                    <span class="status <?php echo e(strtolower((string)$sale['status'])); ?>">
                                        <?php echo e(ucfirst((string)$sale['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($activeTab == 'reports'): ?>
                <!-- Sales Reports -->
                <h3>Sales Reports & Analytics</h3>
                
                <!-- Report Filters -->
                <div class="form-section">
                    <h4>Generate Report</h4>
                    <form method="GET" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
                        <input type="hidden" name="tab" value="reports">
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="report_filter">Report Type:</label>
                            <select id="report_filter" name="report_filter" onchange="toggleDateFilters()">
                                <option value="monthly" <?php echo $report_filter == 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                                <option value="yearly" <?php echo $report_filter == 'yearly' ? 'selected' : ''; ?>>Yearly Report</option>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="report_year">Year:</label>
                            <select id="report_year" name="report_year">
                                <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $report_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" id="monthFilter" style="margin-bottom: 0; <?php echo $report_filter == 'yearly' ? 'display: none;' : ''; ?>">
                            <label for="report_month">Month:</label>
                            <select id="report_month" name="report_month">
                                <?php 
                                $months = [
                                    '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
                                    '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
                                    '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
                                ];
                                foreach ($months as $num => $name): ?>
                                    <option value="<?php echo $num; ?>" <?php echo $report_month == $num ? 'selected' : ''; ?>><?php echo $name; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn">Generate Report</button>
                        
                        <a href="export_report.php?type=<?php echo $report_filter; ?>&year=<?php echo $report_year; ?>&month=<?php echo $report_month; ?>&format=excel" 
                           class="btn btn-success" target="_blank">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        
                        <a href="export_report.php?type=<?php echo $report_filter; ?>&year=<?php echo $report_year; ?>&month=<?php echo $report_month; ?>&format=csv" 
                           class="btn" target="_blank">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </a>
                    </form>
                </div>

                <!-- Report Summary -->
                <div class="stats-grid" style="margin-bottom: 2rem;">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $report_total_orders; ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">$<?php echo number_format($report_total_revenue, 2); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">$<?php echo number_format($report_avg_order, 2); ?></div>
                        <div class="stat-label">Average Order</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php 
                            if ($report_filter == 'monthly') {
                                echo $months[$report_month] . ' ' . $report_year;
                            } else {
                                echo $report_year;
                            }
                            ?>
                        </div>
                        <div class="stat-label">Report Period</div>
                    </div>
                </div>

                <?php if ($report_filter == 'yearly'): ?>
                    <!-- Monthly Breakdown for Yearly Report -->
                    <h4>Monthly Breakdown for <?php echo $report_year; ?></h4>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Orders</th>
                                    <th>Revenue</th>
                                    <th>Avg Order Value</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthly_data as $month): ?>
                                <tr>
                                    <td><?php echo $month['month_name'] . ' ' . $month['year']; ?></td>
                                    <td><?php echo $month['total_orders']; ?></td>
                                    <td>$<?php echo number_format($month['total_revenue'], 2); ?></td>
                                    <td>$<?php echo number_format($month['avg_order_value'], 2); ?></td>
                                    <td>
                                        <a href="?tab=reports&report_filter=monthly&report_year=<?php echo $month['year']; ?>&report_month=<?php echo sprintf('%02d', $month['month']); ?>" 
                                           class="btn btn-small">View Details</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <!-- Detailed Sales Report -->
                <h4>
                    Detailed Sales Report 
                    <?php if ($report_filter == 'monthly'): ?>
                        - <?php echo $months[$report_month] . ' ' . $report_year; ?>
                    <?php else: ?>
                        - <?php echo $report_year; ?>
                    <?php endif; ?>
                </h4>
                
                <input type="text" class="search-box" id="reportSearch" placeholder="Search orders..." onkeyup="searchReport()">
                
                <div class="table-responsive">
                    <table class="table" id="reportTable">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Items</th>
                                <th>Quantity</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sales_report as $order): ?>
                            <tr data-customer="<?php echo e(strtolower((string)$order['customer_name'])); ?>" data-email="<?php echo e(strtolower((string)$order['customer_email'])); ?>">
                                <td>#<?php echo (int)$order['order_id']; ?></td>
                                <td><?php echo !empty($order['order_date']) ? date('M d, Y H:i', strtotime((string)$order['order_date'])) : 'N/A'; ?></td>
                                <td>
                                    <strong><?php echo e(($order['customer_name'] ?? '') ?: 'Guest'); ?></strong><br>
                                    <small><?php echo e($order['customer_email'] ?: 'N/A'); ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($order['customer_phone'])): ?>
                                        <strong>Phone:</strong> <?php echo e($order['customer_phone']); ?><br>
                                    <?php endif; ?>
                                    <?php if (!empty($order['customer_address'])): ?>
                                        <strong>Address:</strong> <?php echo e($order['customer_address']); ?>
                                        <?php if (!empty($order['customer_city'])): ?>
                                            , <?php echo e($order['customer_city']); ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo e($order['order_items'] ?: 'N/A'); ?></small>
                                </td>
                                <td><?php echo (int)$order['total_quantity']; ?> items</td>
                                <td><strong>$<?php echo number_format((float)($order['total_amount'] ?? 0), 2); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (empty($sales_report)): ?>
                    <div style="text-align: center; padding: 2rem; color: #666;">
                        <i class="fas fa-chart-line" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h3>No Sales Data Found</h3>
                        <p>No completed orders found for the selected period.</p>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab == 'bookings'): ?>
                <!-- Bookings Management -->
                <h3>Table Bookings Management</h3>
                
                <!-- Booking Statistics -->
                <div class="stats-grid" style="margin-bottom: 2rem;">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $booking_stats['total_bookings']; ?></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $booking_stats['pending_bookings']; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $booking_stats['confirmed_bookings']; ?></div>
                        <div class="stat-label">Confirmed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $booking_stats['cancelled_bookings']; ?></div>
                        <div class="stat-label">Cancelled</div>
                    </div>
                </div>

                <!-- Booking Filters -->
                <div class="form-section">
                    <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; justify-content: space-between;">
                        <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="statusFilter">Filter by Status:</label>
                                <select id="statusFilter" onchange="filterBookings()">
                                    <option value="all">All Bookings</option>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <input type="text" class="search-box" id="bookingSearch" placeholder="Search bookings..." onkeyup="searchBookings()" style="width: 300px; margin-bottom: 0;">
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="export_bookings.php?format=excel" class="btn btn-success" target="_blank">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                            <a href="export_bookings.php?format=csv" class="btn" target="_blank">
                                <i class="fas fa-file-csv"></i> Export CSV
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Bookings List -->
                <div class="table-responsive">
                    <table class="table" id="bookingsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer Details</th>
                                <th>Booking Date</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                            <tr data-status="<?php echo $booking['status']; ?>" 
                                data-name="<?php echo strtolower($booking['name']); ?>" 
                                data-email="<?php echo strtolower($booking['email']); ?>">
                                <td>#<?php echo $booking['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($booking['name']); ?></strong><br>
                                    <small><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($booking['email']); ?></small><br>
                                    <?php if ($booking['phone']): ?>
                                        <small><i class="fas fa-phone"></i> <?php echo htmlspecialchars($booking['phone']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($booking['booking_date']): ?>
                                        <strong><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></strong><br>
                                        <small><?php echo date('l', strtotime($booking['booking_date'])); ?></small>
                                    <?php else: ?>
                                        <em>Not specified</em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($booking['message']): ?>
                                        <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                            <?php echo htmlspecialchars(substr($booking['message'], 0, 100)); ?>
                                            <?php if (strlen($booking['message']) > 100): ?>...<?php endif; ?>
                                        </div>
                                        <?php if (strlen($booking['message']) > 100): ?>
                                            <small><a href="#" data-message="<?php echo e($booking['message']); ?>" onclick="showFullMessage(this.dataset.message); return false;">Read more</a></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <em>No message</em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status <?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M d, Y H:i', strtotime($booking['created_at'])); ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.25rem; flex-wrap: wrap;">
                                        <!-- Status Update Form -->
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="update_booking_status">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="btn btn-small" style="padding: 3px 8px; font-size: 0.8rem;">
                                                <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                        </form>
                                        
                                        <!-- Delete Button -->
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this booking?');">
                                            <input type="hidden" name="action" value="delete_booking">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                            <button type="submit" class="btn btn-small btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (empty($bookings)): ?>
                    <div style="text-align: center; padding: 2rem; color: #666;">
                        <i class="fas fa-calendar-alt" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h3>No Bookings Found</h3>
                        <p>No table booking requests have been submitted yet.</p>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab == 'messages'): ?>
                <!-- Messages & Feedback Management -->
                <h3>Messages & Feedback Management</h3>
                
                <!-- Message Statistics -->
                <div class="stats-grid" style="margin-bottom: 2rem;">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $message_stats['total_messages']; ?></div>
                        <div class="stat-label">Total Messages</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $message_stats['unread_messages']; ?></div>
                        <div class="stat-label">Unread Messages</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $message_stats['total_feedback']; ?></div>
                        <div class="stat-label">Total Feedback</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($message_stats['avg_rating'], 1); ?>/5</div>
                        <div class="stat-label">Average Rating</div>
                    </div>
                </div>

                <!-- Contact Messages Section -->
                <div style="margin-bottom: 3rem;">
                    <h4 style="color: #6B4423; margin-bottom: 1rem; font-size: 1.5rem;">
                        <i class="fas fa-envelope"></i> Contact Messages (<?php echo count($contact_messages); ?>)
                    </h4>
                    
                    <div style="display: flex; gap: 1rem; margin-bottom: 1rem; align-items: center; flex-wrap: wrap;">
                        <input type="text" class="search-box" id="messageSearch" placeholder="Search messages..." onkeyup="searchMessages()" style="flex: 1; margin-bottom: 0;">
                        <a href="export_messages.php?type=contact&format=excel" class="btn btn-success" target="_blank" style="width: auto; padding: 8px 16px;">
                            <i class="fas fa-file-excel"></i> Export
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table" id="messagesTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Contact Details</th>
                                    <th>Subject</th>
                                    <th>Message</th>
                                    <th>Status</th>
                                    <th>Received</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($contact_messages as $message): ?>
                                <tr data-name="<?php echo strtolower($message['name']); ?>" 
                                    data-email="<?php echo strtolower($message['email']); ?>"
                                    data-subject="<?php echo strtolower($message['subject']); ?>">
                                    <td>#<?php echo $message['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($message['name']); ?></strong><br>
                                        <small><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($message['email']); ?></small>
                                    </td>
                                    <td>
                                        <span class="status" style="background: #e9ecef; color: #495057;">
                                            <?php echo htmlspecialchars($message['subject']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="max-width: 250px; overflow: hidden; text-overflow: ellipsis;">
                                            <?php echo htmlspecialchars(substr($message['message'], 0, 100)); ?>
                                            <?php if (strlen($message['message']) > 100): ?>...<?php endif; ?>
                                        </div>
                                        <?php if (strlen($message['message']) > 100): ?>
                                            <small><a href="#" data-message="<?php echo e($message['message']); ?>" onclick="showFullMessage(this.dataset.message); return false;">Read more</a></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status <?php echo $message['status']; ?>">
                                            <?php echo ucfirst($message['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($message['created_at'])); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 0.25rem; flex-wrap: wrap;">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_message_status">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="btn btn-small" style="padding: 3px 8px; font-size: 0.8rem;">
                                                    <option value="unread" <?php echo $message['status'] == 'unread' ? 'selected' : ''; ?>>Unread</option>
                                                    <option value="read" <?php echo $message['status'] == 'read' ? 'selected' : ''; ?>>Read</option>
                                                    <option value="replied" <?php echo $message['status'] == 'replied' ? 'selected' : ''; ?>>Replied</option>
                                                </select>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this message?');">
                                                <input type="hidden" name="action" value="delete_message">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <button type="submit" class="btn btn-small btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Feedback Section -->
                <div>
                    <h4 style="color: #6B4423; margin-bottom: 1rem; font-size: 1.5rem;">
                        <i class="fas fa-star"></i> Customer Feedback (<?php echo count($feedback_data); ?>)
                    </h4>
                    
                    <div style="display: flex; gap: 1rem; margin-bottom: 1rem; align-items: center; flex-wrap: wrap;">
                        <input type="text" class="search-box" id="feedbackSearch" placeholder="Search feedback..." onkeyup="searchFeedback()" style="flex: 1; margin-bottom: 0;">
                        <a href="export_messages.php?type=feedback&format=excel" class="btn btn-success" target="_blank" style="width: auto; padding: 8px 16px;">
                            <i class="fas fa-file-excel"></i> Export
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table" id="feedbackTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Rating</th>
                                    <th>Service Type</th>
                                    <th>Feedback</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($feedback_data as $feedback): ?>
                                <tr data-name="<?php echo strtolower($feedback['customer_name']); ?>" 
                                    data-email="<?php echo strtolower($feedback['customer_email']); ?>">
                                    <td>#<?php echo $feedback['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($feedback['customer_name']); ?></strong><br>
                                        <small><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($feedback['customer_email']); ?></small>
                                    </td>
                                    <td>
                                        <div style="color: #FFD700; font-size: 1.2rem;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $feedback['rating']): ?>
                                                    ★
                                                <?php else: ?>
                                                    ☆
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                        <small><?php echo $feedback['rating']; ?>/5</small>
                                    </td>
                                    <td>
                                        <span class="status" style="background: #e9ecef; color: #495057;">
                                            <?php echo htmlspecialchars($feedback['service_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="max-width: 250px; overflow: hidden; text-overflow: ellipsis;">
                                            <?php echo htmlspecialchars(substr($feedback['message'], 0, 100)); ?>
                                            <?php if (strlen($feedback['message']) > 100): ?>...<?php endif; ?>
                                        </div>
                                        <?php if (strlen($feedback['message']) > 100): ?>
                                            <small><a href="#" data-message="<?php echo e($feedback['message']); ?>" onclick="showFullMessage(this.dataset.message); return false;">Read more</a></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status <?php echo $feedback['status']; ?>">
                                            <?php echo ucfirst($feedback['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($feedback['created_at'])); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 0.25rem; flex-wrap: wrap;">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_feedback_status">
                                                <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="btn btn-small" style="padding: 3px 8px; font-size: 0.8rem;">
                                                    <option value="new" <?php echo $feedback['status'] == 'new' ? 'selected' : ''; ?>>New</option>
                                                    <option value="reviewed" <?php echo $feedback['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                                    <option value="addressed" <?php echo $feedback['status'] == 'addressed' ? 'selected' : ''; ?>>Addressed</option>
                                                </select>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this feedback?');">
                                                <input type="hidden" name="action" value="delete_feedback">
                                                <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                <button type="submit" class="btn btn-small btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if (empty($contact_messages) && empty($feedback_data)): ?>
                    <div style="text-align: center; padding: 2rem; color: #666;">
                        <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h3>No Messages or Feedback</h3>
                        <p>No contact messages or feedback have been submitted yet.</p>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>

    <script>
        function searchProducts() {
            const searchTerm = document.getElementById('productSearch').value.toLowerCase();
            const products = document.querySelectorAll('.product-card');
            
            products.forEach(product => {
                const name = product.getAttribute('data-name');
                const category = product.getAttribute('data-category');
                
                if (name.includes(searchTerm) || category.includes(searchTerm)) {
                    product.style.display = 'block';
                } else {
                    product.style.display = 'none';
                }
            });
        }

        function searchUsers() {
            const searchTerm = document.getElementById('userSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#usersTable tbody tr');
            
            rows.forEach(row => {
                const name = row.getAttribute('data-name');
                const email = row.getAttribute('data-email');
                
                if (name.includes(searchTerm) || email.includes(searchTerm)) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function searchSales() {
            const searchTerm = document.getElementById('salesSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#salesTable tbody tr');
            
            rows.forEach(row => {
                const customer = row.getAttribute('data-customer');
                const email = row.getAttribute('data-email');
                
                if (customer.includes(searchTerm) || email.includes(searchTerm)) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function searchReport() {
            const searchTerm = document.getElementById('reportSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#reportTable tbody tr');
            
            rows.forEach(row => {
                const customer = row.getAttribute('data-customer');
                const email = row.getAttribute('data-email');
                
                if (customer.includes(searchTerm) || email.includes(searchTerm)) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function toggleDateFilters() {
            const filterType = document.getElementById('report_filter').value;
            const monthFilter = document.getElementById('monthFilter');
            
            if (filterType === 'yearly') {
                monthFilter.style.display = 'none';
            } else {
                monthFilter.style.display = 'block';
            }
        }

        function applyBookingFilters() {
            const searchTerm = (document.getElementById('bookingSearch')?.value || '').toLowerCase();
            const statusFilter = document.getElementById('statusFilter')?.value || 'all';
            const rows = document.querySelectorAll('#bookingsTable tbody tr');

            rows.forEach(row => {
                const name = (row.getAttribute('data-name') || '').toLowerCase();
                const email = (row.getAttribute('data-email') || '').toLowerCase();
                const status = row.getAttribute('data-status') || '';

                const matchesSearch = !searchTerm || name.includes(searchTerm) || email.includes(searchTerm);
                const matchesStatus = statusFilter === 'all' || status === statusFilter;

                row.style.display = (matchesSearch && matchesStatus) ? 'table-row' : 'none';
            });
        }

        function searchBookings() {
            applyBookingFilters();
        }

        function filterBookings() {
            applyBookingFilters();
        }

        function showFullMessage(message) {
            alert(message);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const csrfToken = <?php echo json_encode(csrfToken()); ?>;
            document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(form => {
                if (!form.querySelector('input[name="csrf_token"]')) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'csrf_token';
                    input.value = csrfToken;
                    form.appendChild(input);
                }
            });
        });

        function searchMessages() {
            const searchTerm = document.getElementById('messageSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#messagesTable tbody tr');
            
            rows.forEach(row => {
                const name = row.getAttribute('data-name');
                const email = row.getAttribute('data-email');
                const subject = row.getAttribute('data-subject');
                
                if (name.includes(searchTerm) || email.includes(searchTerm) || subject.includes(searchTerm)) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function searchFeedback() {
            const searchTerm = document.getElementById('feedbackSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#feedbackTable tbody tr');
            
            rows.forEach(row => {
                const name = row.getAttribute('data-name');
                const email = row.getAttribute('data-email');
                
                if (name.includes(searchTerm) || email.includes(searchTerm)) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Auto-hide success messages
        setTimeout(function() {
            const successMsg = document.querySelector('.message.success');
            if (successMsg) {
                successMsg.style.opacity = '0';
                successMsg.style.transition = 'opacity 0.5s ease';
                setTimeout(() => successMsg.remove(), 500);
            }
        }, 3000);
    </script>
</body>
</html>