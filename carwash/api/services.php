<?php
// This file handles services.
include '../db_config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handle_get();
        break;
    case 'POST':
        require_admin(); // Only admins can create
        handle_post();
        break;
    case 'PUT':
        require_admin(); // Only admins can update
        handle_put();
        break;
    case 'DELETE':
        require_admin(); // Only admins can delete
        handle_delete();
        break;
    default:
        send_error(405, 'Method Not Allowed.');
}

function handle_get() {
    global $conn;
    
    $sql = "SELECT id, name, description, price FROM services";
    $result = $conn->query($sql);
    
    if ($result) {
        $services = $result->fetch_all(MYSQLI_ASSOC);
        send_success($services);
    } else {
        send_error(500, 'Failed to fetch services: ' . $conn->error);
    }
    $conn->close();
}

function handle_post() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $name = $data['name'] ?? '';
    $price = $data['price'] ?? 0;
    $description = $data['description'] ?? '';

    if (empty($name) || !is_numeric($price) || $price < 0) {
        send_error(400, 'Invalid service name or price.');
    }
    
    $stmt = $conn->prepare("INSERT INTO services (name, description, price) VALUES (?, ?, ?)");
    $stmt->bind_param("ssd", $name, $description, $price);
    
    if ($stmt->execute()) {
        send_success(['id' => $stmt->insert_id, 'name' => $name, 'price' => $price, 'description' => $description]);
    } else {
        send_error(500, 'Failed to create service: ' . $stmt->error);
    }
    $stmt->close();
    $conn->close();
}

function handle_put() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);

    $id = $data['id'] ?? 0;
    $name = $data['name'] ?? '';
    $price = $data['price'] ?? 0;
    $description = $data['description'] ?? '';

    if (empty($id) || empty($name) || !is_numeric($price) || $price < 0) {
        send_error(400, 'Invalid service ID, name, or price.');
    }
    
    $stmt = $conn->prepare("UPDATE services SET name = ?, description = ?, price = ? WHERE id = ?");
    $stmt->bind_param("ssdi", $name, $description, $price, $id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            send_success(['id' => $id, 'name' => $name, 'price' => $price, 'description' => $description]);
        } else {
            send_error(404, 'Service not found or no changes made.');
        }
    } else {
        send_error(500, 'Failed to update service: ' . $stmt->error);
    }
    $stmt->close();
    $conn->close();
}

function handle_delete() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? 0;
    
    if (empty($id)) {
        send_error(400, 'Invalid service ID.');
    }
    
    // Check for related bookings before deleting
    $stmt_check = $conn->prepare("SELECT id FROM bookings WHERE service_id = ? AND status IN ('pending', 'in_progress')");
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $stmt_check->store_result();
    
    if ($stmt_check->num_rows > 0) {
        $stmt_check->close();
        send_error(409, 'Cannot delete service. It has active bookings in the queue.');
    }
    $stmt_check->close();

    // Proceed with deletion
    $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            send_success(['id' => $id, 'message' => 'Service deleted.']);
        } else {
            send_error(404, 'Service not found.');
        }
    } else {
        send_error(500, 'Failed to delete service: ' . $stmt->error);
    }
    $stmt->close();
    $conn->close();
}
?>
