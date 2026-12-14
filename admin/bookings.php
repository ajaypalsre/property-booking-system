<?php

require_once '../config/database.php';
require_once '../classes/Property.php';
require_once '../config/auth.php';

requireAdmin();

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);

$propertyId = (int) ($_GET['property_id'] ?? 0);

$data = $property->getById($propertyId);

if (!$data) {

    http_response_code(404);

    exit('Property not found.');
}

?>

<!DOCTYPE html>
<html lang="en">

<?php

$pageTitle = 'Manage Bookings';

require_once 'includes/header.php';

?>

<body class="bg-light">



<div class="container py-4">

    <a href="properties.php"
       class="btn btn-outline-secondary mb-4">

        Back to Properties

    </a>

    <input type="hidden"
           id="property_id"
           value="<?= $propertyId ?>">

    <!-- Property Details -->

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <div class="row align-items-center">

                <div class="col-md-3">

                    <img
                        src="../uploads/<?= htmlspecialchars(basename($data['image'])) ?>"
                        class="img-fluid rounded"
                        style="height:160px;width:100%;object-fit:cover;"
                        alt="Property Image">

                </div>

                <div class="col-md-9">

                    <h3>
                        <?= htmlspecialchars($data['name']) ?>
                    </h3>

                    <p class="text-muted">

                        <?= htmlspecialchars($data['description']) ?>

                    </p>

                    <span class="badge bg-secondary">

                        <?= htmlspecialchars(ucfirst($data['status'])) ?>

                    </span>

                </div>

            </div>

        </div>

    </div>

    <!-- Booking Statistics -->

    <div class="row g-3 mb-4">

        <div class="col-6 col-md-3">

            <div class="card bg-primary text-white shadow-sm">

                <div class="card-body">

                    <h6>Total Bookings</h6>

                    <h2 id="totalBookings">0</h2>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="card bg-warning shadow-sm">

                <div class="card-body">

                    <h6>Pending</h6>

                    <h2 id="pendingBookings">0</h2>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="card bg-success text-white shadow-sm">

                <div class="card-body">

                    <h6>Confirmed</h6>

                    <h2 id="confirmedBookings">0</h2>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="card bg-danger text-white shadow-sm">

                <div class="card-body">

                    <h6>Cancelled</h6>

                    <h2 id="cancelledBookings">0</h2>

                </div>

            </div>

        </div>

    </div>

    <div id="message"></div>

    <!-- Booking Table -->

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="d-flex justify-content-between
                        align-items-center mb-3">

                <h4>Booking Details</h4>

                <select id="statusFilter"
                        class="form-select w-auto">

                    <option value="all">
                        All Bookings
                    </option>

                    <option value="pending">
                        Pending
                    </option>

                    <option value="confirmed">
                        Confirmed
                    </option>

                    <option value="cancelled">
                        Cancelled
                    </option>

                </select>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Nights</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody id="bookingTable"></tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>

// Display alert message
function showMessage(message, type = 'success') {

    const alert = $('<div>')
        .addClass('alert alert-' + type)
        .text(message);

    $('#message').empty().append(alert);
}

// Fetch property bookings
function fetchBookings() {

    $.ajax({

        url: '../ajax/fetch-bookings.php',

        type: 'GET',

        data: {

            property_id: $('#property_id').val(),

            status: $('#statusFilter').val()

        },

        dataType: 'json',

        success: function(response) {

            if (response.success) {

                $('#bookingTable').html(response.html);

                $('#totalBookings').text(
                    response.stats.total
                );

                $('#pendingBookings').text(
                    response.stats.pending
                );

                $('#confirmedBookings').text(
                    response.stats.confirmed
                );

                $('#cancelledBookings').text(
                    response.stats.cancelled
                );

            } else {

                showMessage(response.message, 'danger');

            }

        },

        error: function() {

            showMessage(
                'Unable to fetch bookings.',
                'danger'
            );

        }

    });

}

// Confirm or cancel booking
function updateBookingStatus(id, status) {

    let message = status === 'confirmed'
        ? 'Are you sure you want to confirm this booking?'
        : 'Are you sure you want to cancel this booking?';

    if (!confirm(message)) {
        return;
    }

    $('.booking-action').prop('disabled', true);

    $.ajax({

        url: '../ajax/update-booking-status.php',

        type: 'POST',

        data: {

            id: id,

            status: status,

            csrf_token: $('meta[name="csrf-token"]').attr('content')

        },

        dataType: 'json',

        success: function(response) {

            if (response.success) {

                showMessage(response.message);

            } else {

                showMessage(
                    response.message,
                    'danger'
                );

            }

            fetchBookings();

        },

        error: function() {

            showMessage(
                'Unable to update booking status.',
                'danger'
            );

        },

        complete: function() {

            $('.booking-action').prop('disabled', false);

        }

    });

}

// Filter bookings
$('#statusFilter').on('change', function() {

    fetchBookings();

});

// Load bookings when page opens
$(document).ready(function() {

    fetchBookings();

});

</script>

<?php require_once 'includes/footer.php'; ?>