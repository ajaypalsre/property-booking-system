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

$id = (int) ($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$status = $_POST['status'] ?? 'active';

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

// Validate input
if (empty($name) || empty($description)) {
    response(false, 'All required fields must be filled.');
}

if (strlen($name) > 255) {
    response(false, 'Property name is too long.');
}

if (!in_array($status, ['active', 'inactive'], true)) {
    response(false, 'Invalid status.');
}

$imageName = '';
$oldImage = '';
$newImage = '';

$uploadDir = __DIR__ . '/../uploads/';

// Fetch existing property during update
if ($id > 0) {

    $existingProperty = $property->getById($id);

    if (!$existingProperty) {
        response(false, 'Property not found.');
    }

    $oldImage = $existingProperty['image'];
    $imageName = $oldImage;
}

// Image upload
if (
    isset($_FILES['image']) &&
    $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
) {

    $file = $_FILES['image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        response(false, 'Image upload failed.');
    }

    // Maximum 2 MB
    if ($file['size'] > 2 * 1024 * 1024) {
        response(false, 'Image size must not exceed 2 MB.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/jfif' => 'jfif'
    ];

    $mimeType = mime_content_type($file['tmp_name']);

    if (!isset($allowedTypes[$mimeType])) {
        response(false, 'Only JPG, PNG and WEBP images are allowed.');
    }

    $extension = $allowedTypes[$mimeType];

    $newImage = bin2hex(random_bytes(16)) . '.' . $extension;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!move_uploaded_file(
        $file['tmp_name'],
        $uploadDir . $newImage
    )) {
        response(false, 'Unable to save image.');
    }

    $imageName = $newImage;
}

// Image required when adding property
if ($id === 0 && empty($imageName)) {
    response(false, 'Property image is required.');
}

try {

    if ($id > 0) {

        $result = $property->update(
            $id,
            $name,
            $imageName,
            $description,
            $status
        );

        $message = 'Property updated successfully.';

    } else {

        $result = $property->create(
            $name,
            $imageName,
            $description,
            $status
        );

        $message = 'Property added successfully.';
    }

    if (!$result) {
        throw new Exception('Unable to save property.');
    }

} catch (Throwable $e) {

    // Remove newly uploaded image if database operation fails
    if ($newImage && is_file($uploadDir . $newImage)) {
        unlink($uploadDir . $newImage);
    }

    response(false, 'Unable to save property.');
}

// Delete previous image after successful update
if ($newImage && $oldImage) {

    $oldPath = $uploadDir . basename($oldImage);

    if (is_file($oldPath)) {
        unlink($oldPath);
    }
}

response(true, $message);