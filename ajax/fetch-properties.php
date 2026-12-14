<?php

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../config/auth.php';

requireAjaxAdmin();

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);

$result = $property->getAll();

if ($result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        $id = (int) $row['id'];

        $name = htmlspecialchars($row['name']);

        $description = htmlspecialchars($row['description']);

        $image = htmlspecialchars(
            basename($row['image'] ?? '')
        );

        $status = htmlspecialchars($row['status']);

        $badge = $status === 'active'
            ? 'success'
            : 'secondary';

        ?>

        <tr>

            <td><?= $id ?></td>

            <td>
                <img src="../uploads/<?= $image ?>"
                     width="100"
                     height="70"
                     class="rounded"
                     style="object-fit:cover;">
            </td>

            <td><?= $name ?></td>

            <td><?= $description ?></td>

            <td>
                <span class="badge bg-<?= $badge ?>">
                    <?= ucfirst($status) ?>
                </span>
            </td>

            <td>

                <button class="btn btn-warning btn-sm"
                        onclick="editProperty(<?= $id ?>)">
                    Edit
                </button>

                <button class="btn btn-danger btn-sm"
                        onclick="deleteProperty(<?= $id ?>)">
                    Delete
                </button>

                <a href="bookings.php?property_id=<?= $id ?>"
                   class="btn btn-primary btn-sm">
                    Manage
                </a>

            </td>

        </tr>

        <?php
    }

} else {

    echo '<tr>
            <td colspan="6" class="text-center">
                No properties found.
            </td>
          </tr>';
}