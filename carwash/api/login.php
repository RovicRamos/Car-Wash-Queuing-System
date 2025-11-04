<?php
include '../db_config.php';
// Get request body
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    send_error(400, 'Invalid request body.');
}

// Validate input
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    send_error(400, 'Email and password are required.');
}

// Find user by email
$stmt = $conn->prepare("SELECT id, email, password_hash, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Verify password
    if (password_verify($password, $user['password_hash'])) {
        // Password is correct, start session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];

        $stmt->close();
        $conn->close();
        
        send_success([
            'message' => 'Login successful.',
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ]);
    } else {
        // Invalid password
        $stmt->close();
        $conn->close();
        send_error(401, 'Invalid email or password.');
    }
} else {
    // User not found
    $stmt->close();
    $conn->close();
    send_error(401, 'Invalid email or password.');
}
?>
