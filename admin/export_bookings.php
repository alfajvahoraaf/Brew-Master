<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    die('Access denied');
}

$format = $_GET['format'] ?? 'excel';

// Get all bookings data
$stmt = $pdo->query("
    SELECT 
        id,
        name,
        email,
        phone,
        message,
        booking_date,
        status,
        created_at
    FROM bookings 
    ORDER BY created_at DESC
");
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_bookings = count($bookings);
$pending_count = count(array_filter($bookings, function($b) { return $b['status'] == 'pending'; }));
$confirmed_count = count(array_filter($bookings, function($b) { return $b['status'] == 'confirmed'; }));
$cancelled_count = count(array_filter($bookings, function($b) { return $b['status'] == 'cancelled'; }));

if ($format == 'csv') {
    exportCSV($bookings, $total_bookings, $pending_count, $confirmed_count, $cancelled_count);
} else {
    exportExcel($bookings, $total_bookings, $pending_count, $confirmed_count, $cancelled_count);
}

function exportCSV($bookings, $total_bookings, $pending_count, $confirmed_count, $cancelled_count) {
    $filename = 'Table_Bookings_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Report header
    fputcsv($output, ['BrewMaster Coffee - Table Bookings Report']);
    fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Bookings', 'Pending', 'Confirmed', 'Cancelled']);
    fputcsv($output, [$total_bookings, $pending_count, $confirmed_count, $cancelled_count]);
    fputcsv($output, []);
    
    // Headers for detailed data
    fputcsv($output, ['DETAILED BOOKINGS DATA']);
    fputcsv($output, [
        'Booking ID', 'Customer Name', 'Email', 'Phone', 'Booking Date', 
        'Message', 'Status', 'Submitted Date'
    ]);
    
    // Data rows
    foreach ($bookings as $booking) {
        fputcsv($output, array_map('csvSafe', [
            '#' . $booking['id'],
            $booking['name'],
            $booking['email'],
            $booking['phone'] ?: 'N/A',
            $booking['booking_date'] ? date('Y-m-d', strtotime((string)$booking['booking_date'])) : 'Not specified',
            $booking['message'] ?: 'No message',
            ucfirst((string)$booking['status']),
            !empty($booking['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$booking['created_at'])) : 'N/A'
        ]));
    }
    
    fclose($output);
    exit;
}

function exportExcel($bookings, $total_bookings, $pending_count, $confirmed_count, $cancelled_count) {
    $filename = 'Table_Bookings_' . date('Y-m-d_H-i-s') . '.xls';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Start Excel content
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head><meta charset="UTF-8"><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>';
    echo '<body>';

    // Report Header
    echo '<h1>BrewMaster Coffee - Table Bookings Report</h1>';
    echo '<p>Generated on: ' . date('Y-m-d H:i:s') . '</p>';
    echo '<br>';

    // Summary Table
    echo '<h3>Summary</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #D2691E; color: white; font-weight: bold;">';
    echo '<th>Total Bookings</th><th>Pending</th><th>Confirmed</th><th>Cancelled</th>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>' . $total_bookings . '</td>';
    echo '<td>' . $pending_count . '</td>';
    echo '<td>' . $confirmed_count . '</td>';
    echo '<td>' . $cancelled_count . '</td>';
    echo '</tr>';
    echo '</table>';
    echo '<br><br>';

    // Detailed Bookings Table
    echo '<h3>Detailed Bookings Data</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #6B4423; color: white; font-weight: bold;">';
    echo '<th>Booking ID</th>';
    echo '<th>Customer Name</th>';
    echo '<th>Email</th>';
    echo '<th>Phone</th>';
    echo '<th>Booking Date</th>';
    echo '<th>Message</th>';
    echo '<th>Status</th>';
    echo '<th>Submitted Date</th>';
    echo '</tr>';

    foreach ($bookings as $booking) {
        echo '<tr>';
        echo '<td>#' . e($booking['id']) . '</td>';
        echo '<td>' . e($booking['name']) . '</td>';
        echo '<td>' . e($booking['email']) . '</td>';
        echo '<td>' . e($booking['phone'] ?: 'N/A') . '</td>';
        echo '<td>' . ($booking['booking_date'] ? date('Y-m-d', strtotime((string)$booking['booking_date'])) : 'Not specified') . '</td>';
        echo '<td>' . e($booking['message'] ?: 'No message') . '</td>';
        echo '<td>' . ucfirst(e($booking['status'])) . '</td>';
        echo '<td>' . (!empty($booking['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$booking['created_at'])) : 'N/A') . '</td>';
        echo '</tr>';
    }

    echo '</table>';

    // Status breakdown
    echo '<br><br>';
    echo '<h3>Status Breakdown</h3>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background-color: #D2691E; color: white; font-weight: bold;">';
    echo '<th>Status</th><th>Count</th><th>Percentage</th>';
    echo '</tr>';
    
    $statuses = [
        'Pending' => $pending_count,
        'Confirmed' => $confirmed_count,
        'Cancelled' => $cancelled_count
    ];
    
    foreach ($statuses as $status => $count) {
        $percentage = $total_bookings > 0 ? round(($count / $total_bookings) * 100, 1) : 0;
        echo '<tr>';
        echo '<td>' . $status . '</td>';
        echo '<td>' . $count . '</td>';
        echo '<td>' . $percentage . '%</td>';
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