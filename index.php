<?php

require_once 'config/database.php';
require_once 'classes/Property.php';

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);

$properties = $property->getActiveProperties();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Property Booking System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>

        .property-image {
            height: 230px;
            object-fit: cover;
        }

        .property-card {
            transition: 0.3s;
        }

        .property-card:hover {
            transform: translateY(-5px);
        }

    </style>

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a class="navbar-brand" href="index.php">
            Property Booking System
        </a>

    </div>

</nav>

<div class="container py-5">

    <div class="text-center mb-5">

        <h1>Find Your Perfect Stay</h1>

        <p class="text-muted">
            Explore our available properties.
        </p>

    </div>

    <div class="row g-4">

        <?php if ($properties->num_rows > 0): ?>

            <?php while ($row = $properties->fetch_assoc()): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="card property-card shadow-sm h-100">

                        <img
                            src="uploads/<?= htmlspecialchars(basename($row['image'])) ?>"
                            class="card-img-top property-image"
                            alt="<?= htmlspecialchars($row['name']) ?>"
                        >

                        <div class="card-body">

                            <h5 class="card-title">

                                <?= htmlspecialchars($row['name']) ?>

                            </h5>

                            <p class="card-text text-muted">

                                <?= htmlspecialchars(
                                    substr($row['description'], 0, 120)
                                ) ?>

                            </p>

                        </div>

                        <div class="card-footer bg-white border-0">

                            <a href="property-details.php?id=<?= (int) $row['id'] ?>"
                               class="btn btn-primary w-100">

                                View Details

                            </a>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="alert alert-info text-center">

                No properties available.

            </div>

        <?php endif; ?>

    </div>

</div>

</body>

</html>