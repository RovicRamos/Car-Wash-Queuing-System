<?php
// This file is for ADMINS to create new users (customers OR other admins)
include 'config.php'; // Your database connection file
session_start();

// Step 1: Check if the logged-in user is an admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Access denied. Admins only.']);
    exit;
}

// Step 2: Handle the POST request
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $role = $data['role'] ?? 'customer'; // Default to customer if not specified

    // Step 3: Validate input
    if (empty($name) || empty($email) || empty($password)) {
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters long.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
        exit;
    }
    
    // Check for valid role
    if ($role !== 'customer' && $role !== 'admin') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid user role.']);
        exit;
    }

    // Step 4: Check if email already exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            http_response_code(409); // Conflict
            echo json_encode(['status' => 'error', 'message' => 'Email address is already registered.']);
            exit;
        }

        // Step 5: Hash password and insert new user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hashed_password, $role]);

        $new_user_id = $pdo->lastInsertId();

        // Step 6: Return success response
        http_response_code(201); // Created
        echo json_encode([
            'status' => 'success',
            'message' => 'User created successfully.',
            'data' => [
                'id' => $new_user_id,
                'name' => $name,
                'email' => $email,
                'role' => $role
            ]
        ]);

    } catch (PDOException $e) {
        http_response_code(500); // Internal Server Error
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }

} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['status' => 'error', 'message' => 'Only POST method is allowed.']);
}
?>