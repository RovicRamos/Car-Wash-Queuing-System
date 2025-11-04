<?php
// Handles data for the dashboard and reports tab.
include '../db_config.php';
require_admin(); // Only admins can access reports

$type = $_GET['type'] ?? 'dashboard';

if ($type === 'dashboard') {
    handle_dashboard();
} else {
    handle_full_report();
}

function handle_dashboard() {
    global $conn;
    
    $sql_pending = "SELECT COUNT(id) as count FROM bookings WHERE status = 'pending'";
    $sql_in_progress = "SELECT COUNT(id) as count FROM bookings WHERE status = 'in_progress'";
    $sql_completed_today = "SELECT COUNT(id) as count FROM bookings WHERE status = 'completed' AND completed_at >= CURDATE()";
    
    try {
        $pending = $conn->query($sql_pending)->fetch_assoc()['count'] ?? 0;
        $in_progress = $conn->query($sql_in_progress)->fetch_assoc()['count'] ?? 0;
        $completed_today = $conn->query($sql_completed_today)->fetch_assoc()['count'] ?? 0;
        
        send_success([
            'pending' => $pending,
            'in_progress' => $in_progress,
            'completed_today' => $completed_today
        ]);
    } catch (Exception $e) {
        send_error(500, 'Failed to fetch dashboard data: ' . $e->getMessage());
    }
    $conn->close();
}

function handle_full_report() {
    global $conn;
    
    $today_filter = "WHERE completed_at >= CURDATE() AND status = 'completed'";
    
    $sql_revenue = "SELECT SUM(service_price) as total_revenue FROM bookings $today_filter";
    $sql_washes = "SELECT COUNT(id) as total_washes FROM bookings $today_filter";
    
    $sql_staff = "SELECT staff_assigned, COUNT(id) as washes_completed 
                  FROM bookings 
                  $today_filter 
                  GROUP BY staff_assigned 
                  ORDER BY washes_completed DESC";
                  
    $sql_completed_bookings = "SELECT service_name, service_price, staff_assigned, completed_at 
                               FROM bookings 
                               $today_filter 
                               ORDER BY completed_at DESC";
                               
    try {
        $total_revenue = $conn->query($sql_revenue)->fetch_assoc()['total_revenue'] ?? 0;
        $total_washes = $conn->query($sql_washes)->fetch_assoc()['total_washes'] ?? 0;
        
        $staff_result = $conn->query($sql_staff);
        $staff_performance = $staff_result ? $staff_result->fetch_all(MYSQLI_ASSOC) : [];
        
        $bookings_result = $conn->query($sql_completed_bookings);
        $completed_bookings_today = $bookings_result ? $bookings_result->fetch_all(MYSQLI_ASSOC) : [];
        
        send_success([
            'total_revenue_today' => $total_revenue,
            'total_washes_today' => $total_washes,
            'staff_performance' => $staff_performance,
            'completed_bookings_today' => $completed_bookings_today
        ]);
        
    } catch (Exception $e) {
        send_error(500, 'Failed to fetch full report: ' . $e->getMessage());
    }
    $conn->close();
}
?>
