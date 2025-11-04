<?php
// --- IMPORTANT ---
// Start a session on every page that includes this file.
// This is crucial for authentication.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- DATABASE CREDENTIALS ---
// Update these with your MySQL settings from XAMPP
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', ''); // Default XAMPP password is empty
define('DB_NAME', 'rovics_car_wash'); // The database you created

// --- ESTABLISH CONNECTION ---
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Stop execution and report error
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]);
    exit;
}

// Set charset to utf8mb4 for full emoji/character support
$conn->set_charset("utf8mb4");

// --- HELPER FUNCTIONS ---

/**
 * Sends a JSON error response and exits.
 *
 * @param int $code The HTTP status code.
 * @param string $message The error message.
 * @param array $details Optional additional details.
 */
function send_error($code, $message, $details = []) {
    http_response_code($code);
    echo json_encode([
        'status' => 'error',
        'message' => $message,
        'details' => $details
    ]);
    exit;
}

/**
 * Sends a JSON success response and exits.
 *
 * @param mixed $data The data to send.
 */
function send_success($data) {
    echo json_encode([
        'status' => 'success',
        'data' => $data
    ]);
    exit;
}

/**
 * Checks if a user is authenticated.
 * If not, sends a 401 Unauthorized error.
 */
function require_auth() {
    if (!isset($_SESSION['user_id'])) {
        send_error(401, 'Unauthorized. Please log in.');
    }
}

/**
 * Checks if a user is an admin.
 * If not, sends a 403 Forbidden error.
 */
function require_admin() {
    require_auth(); // First, check if they are logged in at all
    if ($_SESSION['role'] !== 'admin') {
        send_error(403, 'Forbidden. Admin access required.');
    }
}

// Set global JSON content type for all API files that include this
header('Content-Type: application/json');

?>
