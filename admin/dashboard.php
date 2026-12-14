<?php

require_once '../config/auth.php';

requireAdmin();

require_once '../config/database.php';

$db = new Database();
$conn = $db->connect();

// Property statistics
$propertyStats = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COUNT(
            CASE WHEN status = 'active'
            THEN 1 END
        ) AS active
     FROM properties"
)->fetch_assoc();

// Booking statistics
$bookingStats = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COUNT(
            CASE WHEN status = 'pending'
            THEN 1 END
        ) AS pending,
        COUNT(
            CASE WHEN status = 'confirmed'
            THEN 1 END
        ) AS confirmed,
        COUNT(
            CASE WHEN status = 'cancelled'
            THEN 1 END
        ) AS cancelled
     FROM bookings"
)->fetch_assoc();

// Fetch latest 10 bookings
$recentBookings = $conn->query(
    "SELECT
        bookings.*,
        properties.name AS property_name
     FROM bookings
     INNER JOIN properties
        ON bookings.property_id = properties.id
     ORDER BY bookings.id DESC
     LIMIT 10"
);

$pageTitle = 'Admin Dashboard';

require_once 'includes/header.php';

?>

<h2 class="mb-1">Dashboard</h2>

<p class="text-muted mb-4">

    Overview of property and booking activities.

</p>

<?php

$cards = [

    [
        'title' => 'Total Properties',
        'value' => $propertyStats['total'],
        'color' => 'primary'
    ],

    [
        'title' => 'Active Properties',
        'value' => $propertyStats['active'],
        'color' => 'success'
    ],

    [
        'title' => 'Total Bookings',
        'value' => $bookingStats['total'],
        'color' => 'info'
    ],

    [
        'title' => 'Pending Bookings',
        'value' => $bookingStats['pending'],
        'color' => 'warning'
    ],

    [
        'title' => 'Confirmed Bookings',
        'value' => $bookingStats['confirmed'],
        'color' => 'success'
    ],

    [
        'title' => 'Cancelled Bookings',
        'value' => $bookingStats['cancelled'],
        'color' => 'danger'
    ]

];

?>

<div class="row g-3 mb-4">

    <?php foreach ($cards as $card): ?>

        <div class="col-sm-6 col-lg-4">

            <div class="card shadow-sm border-0
                        border-start border-4
                        border-<?= $card['color'] ?>">

                <div class="card-body">

                    <h6 class="text-muted">

                        <?= $card['title'] ?>

                    </h6>

                    <h2 class="text-<?= $card['color'] ?>">

                        <?= (int) $card['value'] ?>

                    </h2>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>

<div class="card shadow-sm border-0">

    <div class="card-body">

        <h4 class="mb-3">Recent Bookings</h4>

        <div class="table-responsive">

            <table class="table table-bordered align-middle">

                <thead class="table-dark">

                    <tr>

                        <th>ID</th>
                        <th>Customer</th>
                        <th>Property</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if ($recentBookings->num_rows > 0): ?>

                        <?php while ($row = $recentBookings->fetch_assoc()): ?>

                            <?php

                            $badge = match ($row['status']) {

                                'pending' => 'warning text-dark',

                                'confirmed' => 'success',

                                'cancelled' => 'danger',

                                default => 'secondary'

                            };

                            ?>

                            <tr>

                                <td><?= (int) $row['id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($row['name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['property_name']) ?>
                                </td>

                                <td>
                                    <?= date(
                                        'd M Y',
                                        strtotime($row['check_in'])
                                    ) ?>
                                </td>

                                <td>
                                    <?= date(
                                        'd M Y',
                                        strtotime($row['check_out'])
                                    ) ?>
                                </td>

                                <td>

                                    <span class="badge bg-<?= $badge ?>">

                                        <?= ucfirst($row['status']) ?>

                                    </span>

                                </td>

                                <td>

                                    <a href="bookings.php?property_id=<?= (int) $row['property_id'] ?>"
                                       class="btn btn-primary btn-sm">

                                        Manage

                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="text-center">

                                No bookings found.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php require_once 'includes/footer.php'; ?>