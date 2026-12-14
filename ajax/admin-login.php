<?php

header('Content-Type: application/json');

require_once '../config/auth.php';
require_once '../config/database.php';
require_once '../classes/Admin.php';
require_once '../config/rate-limit.php';

function response($success, $message)
{
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    response(false, 'Invalid request method.');
}

requireCsrf();

$email = trim($_POST['email'] ?? '');

$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {

    response(false, 'All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    response(false, 'Invalid email address.');
}

$db = new Database();
$conn = $db->connect();

$admin = new Admin($conn);

$data = $admin->login($email, $password);

if (!$data) {

    response(false, 'Invalid email or password.');
}

if (!rateLimit($conn, 'admin_login', 5, 900)) {

    http_response_code(429);

    response(
        false,
        'Too many login attempts. Please try again later.'
    );
}

// Prevent session fixation attacks
session_regenerate_id(true);

// Store admin details in session
$_SESSION['admin_id'] = $data['id'];

$_SESSION['admin_name'] = $data['name'];

$_SESSION['admin_email'] = $data['email'];

// Generate a fresh CSRF token after login
$_SESSION['csrf_token'] =
    bin2hex(random_bytes(32));

response(true, 'Login successful.');