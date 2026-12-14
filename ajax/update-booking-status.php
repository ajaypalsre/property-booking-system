<?php

header('Content-Type: application/json');

date_default_timezone_set('Asia/Kolkata');

require_once '../config/database.php';
require_once '../classes/Booking.php';
require_once '../config/auth.php';

requireAjaxAdmin();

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

$booking = new Booking($conn);

$id = (int) ($_POST['id'] ?? 0);

$status = $_POST['status'] ?? '';

// Validate booking ID
if ($id <= 0) {

    response(false, 'Invalid booking ID.');
}

// Validate requested status
if (!in_array(
    $status,
    ['confirmed', 'cancelled'],
    true
)) {

    response(false, 'Invalid booking status.');
}

// Fetch booking
$data = $booking->getById($id);

if (!$data) {

    response(false, 'Booking not found.');
}

$propertyId = (int) $data['property_id'];

try {

    // Start transaction
    $conn->begin_transaction();

    // Lock the property row first
    $stmt = $conn->prepare(
        "SELECT id, status
         FROM properties
         WHERE id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $propertyId);

    $stmt->execute();

    $propertyData = $stmt
        ->get_result()
        ->fetch_assoc();

    if (!$propertyData) {

        throw new DomainException(
            'Property not found.'
        );
    }

    // Lock and fetch latest booking details
    $stmt = $conn->prepare(
        "SELECT * FROM bookings
         WHERE id = ?
         AND property_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("ii", $id, $propertyId);

    $stmt->execute();

    $data = $stmt->get_result()->fetch_assoc();

    if (!$data) {

        throw new DomainException(
            'Booking not found.'
        );
    }

    // Cancelled bookings cannot be modified
    if ($data['status'] === 'cancelled') {

        throw new DomainException(
            'This booking is already cancelled.'
        );
    }

    // Confirm booking
    if ($status === 'confirmed') {

        // Only pending bookings can be confirmed
        if ($data['status'] !== 'pending') {

            throw new DomainException(
                'Only pending bookings can be confirmed.'
            );
        }

        // Property must be active
        if ($propertyData['status'] !== 'active') {

            throw new DomainException(
                'Cannot confirm booking for an inactive property.'
            );
        }

        // Prevent confirming expired booking requests
        if ($data['check_in'] < date('Y-m-d')) {

            throw new DomainException(
                'Cannot confirm a booking with a past check-in date.'
            );
        }

        // Check overlapping confirmed bookings
        $stmt = $conn->prepare(
            "SELECT id FROM bookings
             WHERE property_id = ?
             AND status = 'confirmed'
             AND id != ?
             AND check_in < ?
             AND check_out > ?
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->bind_param(
            "iiss",
            $propertyId,
            $id,
            $data['check_out'],
            $data['check_in']
        );

        $stmt->execute();

        $conflict = $stmt
            ->get_result()
            ->fetch_assoc();

        if ($conflict) {

            throw new DomainException(
                'Cannot confirm booking. Selected dates are already booked.'
            );
        }
    }

    // Update booking status
    if (!$booking->updateStatus($id, $status)) {

        throw new Exception(
            'Unable to update booking status.'
        );
    }

    // Save database changes
    $conn->commit();

    response(
        true,
        'Booking ' . $status . ' successfully.'
    );

} catch (DomainException $e) {

    $conn->rollback();

    response(false, $e->getMessage());

} catch (Throwable $e) {

    $conn->rollback();

    error_log($e->getMessage());

    response(
        false,
        'Unable to update booking. Please try again.'
    );
}