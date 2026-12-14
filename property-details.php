<?php

require_once 'config/database.php';
require_once 'classes/Property.php';
require_once 'config/auth.php';

$db = new Database();
$conn = $db->connect();

$property = new Property($conn);

$id = (int) ($_GET['id'] ?? 0);

$data = $property->getActivePropertyById($id);

if (!$data) {

    http_response_code(404);

    exit('Property not found.');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($data['name']) ?></title>

    <!-- Bootstrap CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Flatpickr CSS -->

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">

    <style>
        .property-image {
            width: 100%;
            max-height: 450px;
            object-fit: cover;
        }

        .flatpickr-day.flatpickr-disabled {
            background: #f8d7da;
            color: #842029;
            cursor: not-allowed;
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

        <a href="index.php"
            class="btn btn-outline-secondary mb-4">

            Back to Properties

        </a>

        <div class="row g-4">

            <!-- Property Details -->

            <div class="col-lg-7">

                <img
                    src="uploads/<?= htmlspecialchars(basename($data['image'])) ?>"
                    class="property-image rounded shadow-sm"
                    alt="<?= htmlspecialchars($data['name']) ?>">

                <h2 class="mt-4">

                    <?= htmlspecialchars($data['name']) ?>

                </h2>

                <p class="text-muted">

                    <?= nl2br(htmlspecialchars($data['description'])) ?>

                </p>

            </div>

            <!-- Booking Enquiry Form -->

            <div class="col-lg-5">

                <div class="card shadow-sm">

                    <div class="card-body p-4">

                        <h4 class="mb-4">
                            Booking Enquiry
                        </h4>

                        <div id="message"></div>

                        <form id="bookingForm">

                            <input type="hidden"
                                name="property_id"
                                id="property_id"
                                value="<?= (int) $data['id'] ?>">

                            <input type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(csrfToken()) ?>">

                            <div class="mb-3">

                                <label class="form-label">
                                    Check-in
                                </label>

                                <input type="text"
                                    name="check_in"
                                    id="check_in"
                                    class="form-control"
                                    placeholder="Select check-in date"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Check-out
                                </label>

                                <input type="text"
                                    name="check_out"
                                    id="check_out"
                                    class="form-control"
                                    placeholder="Select check-out date"
                                    required>

                            </div>

                            <div id="totalNights"
                                class="text-primary mb-3">
                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Full Name
                                </label>

                                <input type="text"
                                    name="name"
                                    class="form-control"
                                    maxlength="255"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Email Address
                                </label>

                                <input type="email"
                                    name="email"
                                    class="form-control"
                                    maxlength="255"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Phone Number
                                </label>

                                <input type="tel"
                                    name="phone"
                                    class="form-control"
                                    pattern="[6-9][0-9]{9}"
                                    maxlength="10"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Description
                                </label>

                                <textarea name="description"
                                    class="form-control"
                                    rows="4"
                                    maxlength="2000"
                                    placeholder="Additional requirements"></textarea>

                            </div>

                            <button type="submit"
                                id="submitBtn"
                                class="btn btn-primary w-100"
                                disabled>

                                Submit Enquiry

                            </button>

                        </form>

                        <small class="text-muted d-block mt-3">

                            Your booking will remain pending
                            until confirmed by the admin.

                        </small>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- jQuery -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Flatpickr -->

    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13"></script>

    <script>
        let checkInPicker;
        let checkOutPicker;

        let disabledDates = [];
        let availabilityLoading = false;

        // Display response message
        function showMessage(message, type = 'success') {

            const alert = $('<div>')
                .addClass('alert alert-' + type)
                .text(message);

            $('#message').empty().append(alert);
        }

        // Convert local date into YYYY-MM-DD
        function formatDate(date) {

            return flatpickr.formatDate(date, 'Y-m-d');
        }

        // Add days without modifying original date
        function addDays(date, days) {

            let newDate = new Date(date);

            newDate.setDate(newDate.getDate() + days);

            return newDate;
        }

        // Check if date is occupied
        function isDisabledDate(date) {

            let selectedDate = formatDate(date);

            return disabledDates.some(function(range) {

                return selectedDate >= range.from &&
                    selectedDate <= range.to;

            });
        }

        // Find next occupied date after check-in
        function getNextBlockedDate(checkIn) {

            let selectedDate = formatDate(checkIn);

            let futureBookings = disabledDates.filter(
                function(range) {

                    return range.from > selectedDate;

                }
            );

            futureBookings.sort(function(a, b) {

                return a.from.localeCompare(b.from);

            });

            return futureBookings.length > 0 ?
                futureBookings[0].from :
                null;
        }

        // Fetch confirmed bookings using AJAX
        function loadAvailability(force = false) {

            if (availabilityLoading) {
                return;
            }

            availabilityLoading = true;

            if (!checkInPicker || force) {
                $('#submitBtn').prop('disabled', true);
            }

            $.ajax({

                url: 'ajax/check-availability.php',

                type: 'GET',

                cache: false,

                data: {
                    property_id: $('#property_id').val()
                },

                dataType: 'json',

                success: function(response) {

                    if (!response.success) {

                        showMessage(response.message, 'danger');

                        $('#submitBtn').prop('disabled', true);

                        return;
                    }

                    let datesChanged =
                        JSON.stringify(disabledDates) !==
                        JSON.stringify(response.disabled_dates);

                    let previousCheckIn = $('#check_in').val();

                    let previousCheckOut = $('#check_out').val();

                    disabledDates = response.disabled_dates;

                    if (!checkInPicker || datesChanged || force) {

                        initializeCalendars(response.today);

                        // Restore previously selected dates
                        // only if they are still available

                        if (previousCheckIn && previousCheckOut) {

                            let conflict = disabledDates.some(
                                function(range) {

                                    return previousCheckIn <= range.to &&
                                        previousCheckOut > range.from;

                                }
                            );

                            if (
                                !conflict &&
                                previousCheckIn >= response.today
                            ) {

                                checkInPicker.setDate(
                                    previousCheckIn,
                                    true
                                );

                                checkOutPicker.setDate(
                                    previousCheckOut,
                                    true
                                );

                                checkOutPicker.close();

                            } else {

                                showMessage(
                                    'Availability has changed. Please select new dates.',
                                    'warning'
                                );

                            }
                        }
                    }

                    $('#submitBtn').prop('disabled', false);

                },

                error: function() {

                    $('#submitBtn').prop('disabled', true);

                    showMessage(
                        'Unable to refresh availability.',
                        'danger'
                    );

                },

                complete: function() {

                    availabilityLoading = false;

                }

            });

        }

        // Initialize both date pickers
        function initializeCalendars(today) {

            if (checkInPicker) {
                checkInPicker.destroy();
            }

            if (checkOutPicker) {
                checkOutPicker.destroy();
            }

            $('#check_in, #check_out').val('');

            $('#totalNights').text('');

            // Checkout picker
            checkOutPicker = flatpickr('#check_out', {

                dateFormat: 'Y-m-d',

                minDate: today,

                disableMobile: true,

                clickOpens: false,

                onChange: function() {

                    calculateNights();

                }

            });

            // Check-in picker
            checkInPicker = flatpickr('#check_in', {

                dateFormat: 'Y-m-d',

                minDate: today,

                disableMobile: true,

                disable: disabledDates,

                onChange: function(selectedDates) {

                    checkOutPicker.clear();

                    $('#totalNights').text('');

                    if (selectedDates.length === 0) {

                        checkOutPicker.set('clickOpens', false);

                        return;
                    }

                    let checkIn = selectedDates[0];

                    let nextBlockedDate =
                        getNextBlockedDate(checkIn);

                    checkOutPicker.set(
                        'minDate',
                        addDays(checkIn, 1)
                    );

                    // Customer cannot stay across
                    // another confirmed booking
                    checkOutPicker.set(
                        'maxDate',
                        nextBlockedDate || null
                    );

                    checkOutPicker.set(
                        'disable',
                        [
                            function(date) {

                                // Allow checkout on the day
                                // another booking starts
                                if (
                                    nextBlockedDate &&
                                    formatDate(date) === nextBlockedDate
                                ) {
                                    return false;
                                }

                                return isDisabledDate(date);

                            }
                        ]
                    );

                    checkOutPicker.set('clickOpens', true);

                    checkOutPicker.open();

                }

            });

        }

        // Calculate number of nights
        function calculateNights() {

            let checkIn = $('#check_in').val();

            let checkOut = $('#check_out').val();

            if (checkIn && checkOut) {

                let difference =
                    new Date(checkOut) - new Date(checkIn);

                let nights = difference / (1000 * 60 * 60 * 24);

                $('#totalNights').text(
                    'Total Nights: ' + nights
                );

            }

        }

        // Submit booking enquiry
        $('#bookingForm').on('submit', function(e) {

            e.preventDefault();

            if (!$('#check_in').val() || !$('#check_out').val()) {

                showMessage(
                    'Please select check-in and check-out dates.',
                    'danger'
                );

                return;
            }

            $('#submitBtn')
                .prop('disabled', true)
                .text('Submitting...');

            $.ajax({

                url: 'ajax/submit-booking.php',

                type: 'POST',

                data: $(this).serialize(),

                dataType: 'json',

                success: function(response) {

                    if (response.success) {

                        showMessage(response.message);

                        $('#bookingForm')[0].reset();

                        loadAvailability();

                    } else {

                        showMessage(
                            response.message,
                            'danger'
                        );

                        loadAvailability();

                    }

                },

                error: function(xhr) {

                    showMessage(
                        xhr.responseJSON?.message ||
                        'Something went wrong. Please try again.',
                        'danger'
                    );

                    $('#submitBtn').prop('disabled', false);
                },

                complete: function() {

                    $('#submitBtn').text('Submit Enquiry');

                }

            });

        });

        // Load calendar on page load
        $(document).ready(function() {

            loadAvailability();

            setInterval(function() {

                if (
                    !document.hidden &&
                    !checkInPicker?.isOpen &&
                    !checkOutPicker?.isOpen &&
                    $('#submitBtn').text() !== 'Submitting...'
                ) {

                    loadAvailability(true);

                }

            }, 30000);

        });
    </script>

</body>

</html>