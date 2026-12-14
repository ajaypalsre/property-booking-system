<?php

header('Content-Type: application/json');

date_default_timezone_set('Asia/Kolkata');

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../classes/Booking.php';

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);
$booking = new Booking($conn);

$propertyId = (int) ($_GET['property_id'] ?? 0);

if (!$property->getActivePropertyById($propertyId)) {

    echo json_encode([
        'success' => false,
        'message' => 'Property not found.'
    ]);

    exit;
}

$result = $booking->getConfirmedBookings($propertyId);

$disabledDates = [];

while ($row = $result->fetch_assoc()) {

    // Exclude checkout day from occupied dates
    $lastOccupiedDate = date(
        'Y-m-d',
        strtotime($row['check_out'] . ' -1 day')
    );

    $disabledDates[] = [
        'from' => $row['check_in'],
        'to' => $lastOccupiedDate
    ];
}

echo json_encode([
    'success' => true,
    'disabled_dates' => $disabledDates,
    'today' => date('Y-m-d')
]);