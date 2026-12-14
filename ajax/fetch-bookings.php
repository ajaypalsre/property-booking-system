<?php

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../classes/Booking.php';
require_once '../config/auth.php';

requireAjaxAdmin();

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);
$booking = new Booking($conn);

$propertyId = (int) ($_GET['property_id'] ?? 0);

$status = $_GET['status'] ?? 'all';

// Validate property
if (!$property->getById($propertyId)) {

    echo json_encode([
        'success' => false,
        'message' => 'Property not found.'
    ]);

    exit;
}

// Validate status
$allowedStatuses = [
    'all',
    'pending',
    'confirmed',
    'cancelled'
];

if (!in_array($status, $allowedStatuses, true)) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid booking status.'
    ]);

    exit;
}

$result = $booking->getBookingsByProperty(
    $propertyId,
    $status
);

$stats = $booking->getStats($propertyId);

// Start output buffering
ob_start();

if ($result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        $id = (int) $row['id'];

        $checkIn = new DateTime($row['check_in']);

        $checkOut = new DateTime($row['check_out']);

        $nights = $checkIn->diff($checkOut)->days;

        $badge = match ($row['status']) {

            'pending' => 'warning text-dark',

            'confirmed' => 'success',

            'cancelled' => 'danger',

            default => 'secondary'

        };

        ?>

        <tr>

            <td><?= $id ?></td>

            <td>
                <?= htmlspecialchars($row['name']) ?>
            </td>

            <td>
                <?= htmlspecialchars($row['email']) ?>
            </td>

            <td>
                <?= htmlspecialchars($row['phone']) ?>
            </td>

            <td>
                <?= $checkIn->format('d M Y') ?>
            </td>

            <td>
                <?= $checkOut->format('d M Y') ?>
            </td>

            <td><?= $nights ?></td>

            <td>
                <?= nl2br(htmlspecialchars($row['description'] ?? '')) ?>
            </td>

            <td>

                <span class="badge bg-<?= $badge ?>">

                    <?= ucfirst($row['status']) ?>

                </span>

            </td>

            <td>

                <?php if ($row['status'] === 'pending'): ?>

                    <button
                        class="btn btn-success btn-sm booking-action mb-1"
                        onclick="updateBookingStatus(<?= $id ?>, 'confirmed')">

                        Confirm

                    </button>

                    <button
                        class="btn btn-danger btn-sm booking-action"
                        onclick="updateBookingStatus(<?= $id ?>, 'cancelled')">

                        Cancel

                    </button>

                <?php elseif ($row['status'] === 'confirmed'): ?>

                    <button
                        class="btn btn-danger btn-sm booking-action"
                        onclick="updateBookingStatus(<?= $id ?>, 'cancelled')">

                        Cancel

                    </button>

                <?php else: ?>

                    <span class="text-muted">
                        No Action
                    </span>

                <?php endif; ?>

            </td>

        </tr>

        <?php
    }

} else {

    echo '<tr>
            <td colspan="10" class="text-center">
                No bookings found.
            </td>
          </tr>';
}

// Get generated HTML
$html = ob_get_clean();

echo json_encode([

    'success' => true,

    'html' => $html,

    'stats' => $stats

]);