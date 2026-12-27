<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    die('Access denied');
}

$type = $_GET['type'] ?? 'contact';
$format = $_GET['format'] ?? 'excel';

if ($type == 'contact') {
    exportContactMessages($format);
} elseif ($type == 'feedback') {
    exportFeedback($format);
} else {
    die('Invalid export type');
}

function exportContactMessages($format) {
    global $pdo;
    
    // Get all contact messages
    $stmt = $pdo->query("
        SELECT 
            id,
            name,
            email,
            subject,
            message,
            status,
            created_at
        FROM contact_messages 
        ORDER BY created_at DESC
    ");
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $total_messages = count($messages);
    $unread_count = count(array_filter($messages, function($m) { return $m['status'] == 'unread'; }));
    $read_count = count(array_filter($messages, function($m) { return $m['status'] == 'read'; }));
    $replied_count = count(array_filter($messages, function($m) { return $m['status'] == 'replied'; }));
    
    if ($format == 'csv') {
        exportContactCSV($messages, $total_messages, $unread_count, $read_count, $replied_count);
    } else {
        exportContactExcel($messages, $total_messages, $unread_count, $read_count, $replied_count);
    }
}

function exportFeedback($format) {
    global $pdo;
    
    // Get all feedback
    $stmt = $pdo->query("
        SELECT 
            id,
            customer_name,
            customer_email,
            rating,
            message,
            service_type,
            status,
            created_at
        FROM feedback 
        ORDER BY created_at DESC
    ");
    $feedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $total_feedback = count($feedback);
    $avg_rating = $total_feedback > 0 ? array_sum(array_column($feedback, 'rating')) / $total_feedback : 0;
    $rating_distribution = [];
    for ($i = 1; $i <= 5; $i++) {
        $rating_distribution[$i] = count(array_filter($feedback, function($f) use ($i) { return $f['rating'] == $i; }));
    }
    
    if ($format == 'csv') {
        exportFeedbackCSV($feedback, $total_feedback, $avg_rating, $rating_distribution);
    } else {
        exportFeedbackExcel($feedback, $total_feedback, $avg_rating, $rating_distribution);
    }
}

function exportContactCSV($messages, $total_messages, $unread_count, $read_count, $replied_count) {
    $filename = 'Contact_Messages_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Report header
    fputcsv($output, ['BrewMaster Coffee - Contact Messages Report']);
    fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Messages', 'Unread', 'Read', 'Replied']);
    fputcsv($output, [$total_messages, $unread_count, $read_count, $replied_count]);
    fputcsv($output, []);
    
    // Headers for detailed data
    fputcsv($output, ['DETAILED MESSAGES DATA']);
    fputcsv($output, [
        'Message ID', 'Name', 'Email', 'Subject', 'Message', 'Status', 'Received Date'
    ]);
    
    // Data rows
    foreach ($messages as $message) {
        fputcsv($output, array_map('csvSafe', [
            '#' . $message['id'],
            $message['name'],
            $message['email'],
            $message['subject'],
            $message['message'],
            ucfirst((string)$message['status']),
            !empty($message['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$message['created_at'])) : 'N/A'
        ]));
    }
    
    fclose($output);
    exit;
}

function exportContactExcel($messages, $total_messages, $unread_count, $read_count, $replied_count) {
    $filename = 'Contact_Messages_' . date('Y-m-d_H-i-s') . '.xls';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Start Excel content
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head><meta charset="UTF-8"><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>';
    echo '<body>';

    // Report Header
    echo '<h1>BrewMaster Coffee - Contact Messages Report</h1>';
    echo '<p>Generated on: ' . date('Y-m-d H:i:s') . '</p>';
    echo '<br>';

    // Summary Table
    echo '<h3>Summary</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #D2691E; color: white; font-weight: bold;">';
    echo '<th>Total Messages</th><th>Unread</th><th>Read</th><th>Replied</th>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>' . $total_messages . '</td>';
    echo '<td>' . $unread_count . '</td>';
    echo '<td>' . $read_count . '</td>';
    echo '<td>' . $replied_count . '</td>';
    echo '</tr>';
    echo '</table>';
    echo '<br><br>';

    // Detailed Messages Table
    echo '<h3>Detailed Messages Data</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #6B4423; color: white; font-weight: bold;">';
    echo '<th>Message ID</th>';
    echo '<th>Name</th>';
    echo '<th>Email</th>';
    echo '<th>Subject</th>';
    echo '<th>Message</th>';
    echo '<th>Status</th>';
    echo '<th>Received Date</th>';
    echo '</tr>';

    foreach ($messages as $message) {
        echo '<tr>';
        echo '<td>#' . e($message['id']) . '</td>';
        echo '<td>' . e($message['name']) . '</td>';
        echo '<td>' . e($message['email']) . '</td>';
        echo '<td>' . e($message['subject']) . '</td>';
        echo '<td>' . e($message['message']) . '</td>';
        echo '<td>' . ucfirst(e($message['status'])) . '</td>';
        echo '<td>' . (!empty($message['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$message['created_at'])) : 'N/A') . '</td>';
        echo '</tr>';
    }

    echo '</table>';

    // Footer
    echo '<br><br>';
    echo '<p><em>Report generated by BrewMaster Coffee Admin System</em></p>';
    echo '</body></html>';
    exit;
}

function exportFeedbackCSV($feedback, $total_feedback, $avg_rating, $rating_distribution) {
    $filename = 'Customer_Feedback_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Report header
    fputcsv($output, ['BrewMaster Coffee - Customer Feedback Report']);
    fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Feedback', 'Average Rating']);
    fputcsv($output, [$total_feedback, number_format($avg_rating, 2)]);
    fputcsv($output, []);
    
    // Rating distribution
    fputcsv($output, ['RATING DISTRIBUTION']);
    fputcsv($output, ['5 Stars', '4 Stars', '3 Stars', '2 Stars', '1 Star']);
    fputcsv($output, [
        $rating_distribution[5], $rating_distribution[4], $rating_distribution[3], 
        $rating_distribution[2], $rating_distribution[1]
    ]);
    fputcsv($output, []);
    
    // Headers for detailed data
    fputcsv($output, ['DETAILED FEEDBACK DATA']);
    fputcsv($output, [
        'Feedback ID', 'Customer Name', 'Email', 'Rating', 'Service Type', 'Feedback Message', 'Status', 'Submitted Date'
    ]);
    
    // Data rows
    foreach ($feedback as $fb) {
        fputcsv($output, array_map('csvSafe', [
            '#' . $fb['id'],
            $fb['customer_name'],
            $fb['customer_email'],
            $fb['rating'] . '/5',
            $fb['service_type'],
            $fb['message'],
            ucfirst((string)$fb['status']),
            !empty($fb['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$fb['created_at'])) : 'N/A'
        ]));
    }
    
    fclose($output);
    exit;
}

function exportFeedbackExcel($feedback, $total_feedback, $avg_rating, $rating_distribution) {
    $filename = 'Customer_Feedback_' . date('Y-m-d_H-i-s') . '.xls';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Start Excel content
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head><meta charset="UTF-8"><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>';
    echo '<body>';

    // Report Header
    echo '<h1>BrewMaster Coffee - Customer Feedback Report</h1>';
    echo '<p>Generated on: ' . date('Y-m-d H:i:s') . '</p>';
    echo '<br>';

    // Summary Table
    echo '<h3>Summary</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #D2691E; color: white; font-weight: bold;">';
    echo '<th>Total Feedback</th><th>Average Rating</th>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>' . $total_feedback . '</td>';
    echo '<td>' . number_format($avg_rating, 2) . '/5</td>';
    echo '</tr>';
    echo '</table>';
    echo '<br>';

    // Rating Distribution
    echo '<h3>Rating Distribution</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #D2691E; color: white; font-weight: bold;">';
    echo '<th>5 Stars</th><th>4 Stars</th><th>3 Stars</th><th>2 Stars</th><th>1 Star</th>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>' . $rating_distribution[5] . '</td>';
    echo '<td>' . $rating_distribution[4] . '</td>';
    echo '<td>' . $rating_distribution[3] . '</td>';
    echo '<td>' . $rating_distribution[2] . '</td>';
    echo '<td>' . $rating_distribution[1] . '</td>';
    echo '</tr>';
    echo '</table>';
    echo '<br><br>';

    // Detailed Feedback Table
    echo '<h3>Detailed Feedback Data</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #6B4423; color: white; font-weight: bold;">';
    echo '<th>Feedback ID</th>';
    echo '<th>Customer Name</th>';
    echo '<th>Email</th>';
    echo '<th>Rating</th>';
    echo '<th>Service Type</th>';
    echo '<th>Feedback Message</th>';
    echo '<th>Status</th>';
    echo '<th>Submitted Date</th>';
    echo '</tr>';

    foreach ($feedback as $fb) {
        echo '<tr>';
        echo '<td>#' . e($fb['id']) . '</td>';
        echo '<td>' . e($fb['customer_name']) . '</td>';
        echo '<td>' . e($fb['customer_email']) . '</td>';
        echo '<td>' . (int)$fb['rating'] . '/5</td>';
        echo '<td>' . e($fb['service_type']) . '</td>';
        echo '<td>' . e($fb['message']) . '</td>';
        echo '<td>' . ucfirst(e($fb['status'])) . '</td>';
        echo '<td>' . (!empty($fb['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$fb['created_at'])) : 'N/A') . '</td>';
        echo '</tr>';
    }

    echo '</table>';

    // Footer
    echo '<br><br>';
    echo '<p><em>Report generated by BrewMaster Coffee Admin System</em></p>';
    echo '</body></html>';
    exit;
}
?>