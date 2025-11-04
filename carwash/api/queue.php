<?php
include '../db_config.php';

// This endpoint can be public or auth-required.
// Let's make it auth-required so only logged-in users can see the queue.
require_auth();

$sql = "SELECT b.id, b.user_id, b.service_name, b.status, b.created_at, b.staff_assigned, u.email as user_email
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.status IN ('pending', 'in_progress')
        ORDER BY b.created_at ASC";
        
$result = $conn->query($sql);

if ($result) {
    $queue = $result->fetch_all(MYSQLI_ASSOC);
    send_success($queue);
} else {
    send_error(500, 'Failed to fetch queue: ' . $conn->error);
}
$conn->close();
?>
