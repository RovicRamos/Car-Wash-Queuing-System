<?php
// This file handles booking creation (POST), updates (PUT), and history (GET).
include '../db_config.php';

$method = $_SERVER['REQUEST_METHOD'];
require_auth(); // All booking actions require a logged-in user

switch ($method) {
    case 'GET':
        handle_get(); // Get booking history
        break;
    case 'POST':
        handle_post(); // Create a new booking
        break;
    case 'PUT':
        require_admin(); // Only admins can update booking status
        handle_put();
        break;
    default:
        send_error(405, 'Method Not Allowed.');
}

function handle_get() {
    global $conn;
    // Get booking history for the currently logged-in user
    // The query param `?user=me` is just a client-side marker,
    // we use the session ID for security.
    
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $bookings = $result->fetch_all(MYSQLI_ASSOC);
        send_success($bookings);
    } else {
        send_error(500, 'Failed to fetch booking history: ' . $stmt->error);
    }
    $stmt->close();
    $conn->close();
}

function handle_post() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $user_id = $_SESSION['user_id'];
    $service_id = $data['service_id'] ?? 0;
    $notes = $data['notes'] ?? '';

    if (empty($service_id)) {
        send_error(400, 'Invalid service ID.');
    }
    
    // Check for existing pending/in_progress booking for this user
    $stmt_check = $conn->prepare("SELECT id FROM bookings WHERE user_id = ? AND status IN ('pending', 'in_progress')");
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $stmt_check->store_result();
    
    if ($stmt_check->num_rows > 0) {
        $stmt_check->close();
        send_error(409, 'You already have an active booking in the queue.');
    }
    $stmt_check->close();
    
    // Get service details
    $stmt_service = $conn->prepare("SELECT name, price FROM services WHERE id = ?");
    $stmt_service->bind_param("i", $service_id);
    $stmt_service->execute();
    $result_service = $stmt_service->get_result();
    
    if ($result_service->num_rows === 0) {
        $stmt_service->close();
        send_error(404, 'Service not found.');
    }
    
    $service = $result_service->fetch_assoc();
    $service_name = $service['name'];
    $service_price = $service['price'];
    $stmt_service->close();

    // Create the booking
    $stmt_create = $conn->prepare("INSERT INTO bookings (user_id, service_id, service_name, service_price, notes, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt_create->bind_param("iisds", $user_id, $service_id, $service_name, $service_price, $notes);
    
    if ($stmt_create->execute()) {
        send_success(['id' => $stmt_create->insert_id, 'message' => 'Booking created.']);
    } else {
        send_error(500, 'Failed to create booking: ' . $stmt_create->error);
    }
    $stmt_create->close();
    $conn->close();
}

function handle_put() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $booking_id = $data['booking_id'] ?? 0;
    $status = $data['status'] ?? '';
    
    if (empty($booking_id) || empty($status)) {
        send_error(400, 'Booking ID and status are required.');
    }
    
    $allowed_statuses = ['in_progress', 'completed', 'cancelled'];
    if (!in_array($status, $allowed_statuses)) {
        send_error(400, 'Invalid status.');
    }
    
    $sql = "UPDATE bookings SET status = ?";
    $params = [$status];
    $types = "s";

    if ($status === 'in_progress') {
        $staff_assigned = $data['staff_assigned'] ?? 'Unknown';
        $sql .= ", staff_assigned = ?, started_at = CURRENT_TIMESTAMP";
        $params[] = $staff_assigned;
        $types .= "s";
    } elseif ($status === 'completed') {
        $sql .= ", completed_at = CURRENT_TIMESTAMP";
    } elseif ($status === 'cancelled') {
        $sql .= ", cancelled_at = CURRENT_TIMESTAMP";
    }
    
    $sql .= " WHERE id = ?";
    $params[] = $booking_id;
    $types .= "i";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            send_success(['id' => $booking_id, 'status' => $status]);
        } else {
            send_error(404, 'Booking not found or no changes made.');
        }
    } else {
        send_error(500, 'Failed to update booking: ' . $stmt->error);
    }
    $stmt->close();
    $conn->close();
}
?>
