<?php

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../config/auth.php';

requireAjaxAdmin();

requireCsrf();

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);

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

$id = (int) ($_POST['id'] ?? 0);

$data = $property->getById($id);

if (!$data) {
    response(false, 'Property not found.');
}

// Check whether property has bookings
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE property_id = ?"
);

$stmt->bind_param("i", $id);

$stmt->execute();

$result = $stmt->get_result()->fetch_assoc();

if ($result['total'] > 0) {

    response(
        false,
        'Property has booking records. Deactivate it instead.'
    );
}

try {

    if (!$property->delete($id)) {
        response(false, 'Unable to delete property.');
    }

} catch (mysqli_sql_exception $e) {

    response(false, 'Unable to delete property. It may have bookings.');
}

// Delete image after successful database deletion
if (!empty($data['image'])) {

    $imagePath = __DIR__ . '/../uploads/'
        . basename($data['image']);

    if (is_file($imagePath)) {
        unlink($imagePath);
    }
}

response(true, 'Property deleted successfully.');