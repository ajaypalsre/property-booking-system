<?php

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../config/auth.php';

requireAjaxAdmin();

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);

$id = (int) ($_GET['id'] ?? 0);

$data = $property->getById($id);

if ($data) {

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);

} else {

    echo json_encode([
        'success' => false,
        'message' => 'Property not found.'
    ]);
}