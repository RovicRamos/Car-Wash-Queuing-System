<?php
include '../db_config.php';

// Get request body
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    send_error(400, 'Invalid request body.');
}

// Validate input
$name = $data['name'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (empty($name) || empty($email) || empty($password)) {
    send_error(400, 'All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    send_error(400, 'Invalid email format.');
}

if (strlen($password) < 6) {
    send_error(400, 'Password must be at least 6 characters long.');
}

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    send_error(409, 'Email already in use.');
}
$stmt->close();

// Hash the password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
$stmt->bind_param("sss", $name, $email, $password_hash);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    $stmt->close();

    // Automatically log the user in by creating a session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['role'] = 'customer';
    $_SESSION['email'] = $email;

    send_success([
        'message' => 'User registered successfully.',
        'user' => [
            'id' => $user_id,
            'email' => $email,
            'role' => 'customer'
        ]
    ]);
} else {
    $stmt->close();
    send_error(500, 'Failed to register user.');
}

$conn->close();
?>
