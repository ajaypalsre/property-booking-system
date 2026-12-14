<?php

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Check whether admin is logged in
function isAdminLoggedIn()
{
    return !empty($_SESSION['admin_id']);
}

// Protect admin pages
function requireAdmin()
{
    if (!isAdminLoggedIn()) {

        header('Location: login.php');

        exit;
    }
}

// Protect admin AJAX endpoints
function requireAjaxAdmin()
{
    if (!isAdminLoggedIn()) {

        http_response_code(401);

        header('Content-Type: application/json');

        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized access.'
        ]);

        exit;
    }
}

// Generate CSRF token
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCsrfToken($token)
{
    return is_string($token) &&
           !empty($_SESSION['csrf_token']) &&
           hash_equals(
               $_SESSION['csrf_token'],
               $token
           );
}

// Protect POST requests
function requireCsrf()
{
    $token = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    if (!verifyCsrfToken($token)) {

        http_response_code(403);

        header('Content-Type: application/json');

        echo json_encode([
            'success' => false,
            'message' => 'Invalid CSRF token.'
        ]);

        exit;
    }
}