<?php

header('Content-Type: application/json');

date_default_timezone_set('Asia/Kolkata');

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../classes/Booking.php';
require_once '../config/auth.php';
require_once '../config/rate-limit.php';

requireCsrf();

function response($success, $message)
{
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    response(false, 'Invalid request method.');
}

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);
$booking = new Booking($conn);

// Receive form data
$propertyId = (int) ($_POST['property_id'] ?? 0);

$checkIn = trim($_POST['check_in'] ?? '');

$checkOut = trim($_POST['check_out'] ?? '');

$name = trim($_POST['name'] ?? '');

$email = trim($_POST['email'] ?? '');

$phone = trim($_POST['phone'] ?? '');

$description = trim($_POST['description'] ?? '');

// Required field validation
if (
    !$propertyId ||
    empty($checkIn) ||
    empty($checkOut) ||
    empty($name) ||
    empty($email) ||
    empty($phone)
) {

    response(false, 'All required fields must be filled.');
}

// Name and description validation
if (strlen($name) > 255) {

    response(false, 'Name is too long.');
}

if (strlen($description) > 2000) {

    response(false, 'Description is too long.');
}

// Email validation
if (
    strlen($email) > 255 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {

    response(false, 'Please enter a valid email address.');
}

// Indian mobile number validation
if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {

    response(false, 'Please enter a valid mobile number.');
}

// Validate date format
function isValidDate($date)
{
    $dateObject = DateTime::createFromFormat(
        '!Y-m-d',
        $date
    );

    return $dateObject &&
           $dateObject->format('Y-m-d') === $date;
}

if (
    !isValidDate($checkIn) ||
    !isValidDate($checkOut)
) {

    response(false, 'Invalid date format.');
}

// Check-in cannot be in the past
if ($checkIn < date('Y-m-d')) {

    response(false, 'Check-in cannot be in the past.');
}

// Checkout must be after check-in
if ($checkOut <= $checkIn) {

    response(
        false,
        'Check-out must be after check-in.'
    );
}

if (!rateLimit($conn, 'booking_enquiry', 5, 600)) {

    http_response_code(429);

    response(
        false,
        'Too many booking requests. Please try again later.'
    );
}

try {

    $conn->begin_transaction();

    // Lock property row
    $stmt = $conn->prepare(
        "SELECT id FROM properties
         WHERE id = ?
         AND status = 'active'
         FOR UPDATE"
    );

    $stmt->bind_param("i", $propertyId);

    $stmt->execute();

    $activeProperty = $stmt
        ->get_result()
        ->fetch_assoc();

    if (!$activeProperty) {

        $conn->rollback();

        response(false, 'Property is not available.');
    }

    // Check availability again on backend
    if (!$booking->isAvailable(
        $propertyId,
        $checkIn,
        $checkOut
    )) {

        $conn->rollback();

        response(
            false,
            'Selected dates are no longer available.'
        );
    }

    // Save booking with pending status
    $result = $booking->create(
        $propertyId,
        $checkIn,
        $checkOut,
        $name,
        $email,
        $phone,
        $description
    );

    if (!$result) {

        throw new Exception('Unable to save booking.');
    }

    $conn->commit();

    response(
        true,
        'Booking enquiry submitted successfully. Waiting for admin confirmation.'
    );

} catch (Throwable $e) {

    $conn->rollback();

    error_log($e->getMessage());

    response(
        false,
        'Unable to submit booking. Please try again.'
    );
}