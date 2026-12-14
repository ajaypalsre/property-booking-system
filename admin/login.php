<?php

require_once '../config/auth.php';

if (isAdminLoggedIn()) {

    header('Location: dashboard.php');

    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Admin Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<div class="container">

    <div class="row justify-content-center
                align-items-center min-vh-100">

        <div class="col-md-5 col-lg-4">

            <div class="card shadow border-0">

                <div class="card-body p-4">

                    <h3 class="text-center mb-2">

                        Admin Login

                    </h3>

                    <p class="text-muted text-center mb-4">

                        Property Booking System

                    </p>

                    <div id="message"></div>

                    <form id="loginForm">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(csrfToken()) ?>">

                        <div class="mb-3">

                            <label class="form-label">
                                Email Address
                            </label>

                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   autocomplete="username"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Password
                            </label>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   autocomplete="current-password"
                                   required>

                        </div>

                        <button type="submit"
                                id="loginBtn"
                                class="btn btn-primary w-100">

                            Login

                        </button>

                    </form>

                    <div class="text-center mt-3">

                        <a href="../index.php"
                           class="text-decoration-none">

                            Back to Website

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>

function showMessage(message) {

    $('#message').empty().append(

        $('<div>')
            .addClass('alert alert-danger')
            .text(message)

    );
}

$('#loginForm').on('submit', function(e) {

    e.preventDefault();

    $('#loginBtn')
        .prop('disabled', true)
        .text('Logging in...');

    $.ajax({

        url: '../ajax/admin-login.php',

        type: 'POST',

        data: $(this).serialize(),

        dataType: 'json',

        success: function(response) {

            if (response.success) {

                window.location.href = 'dashboard.php';

            } else {

                showMessage(response.message);

            }

        },

        error: function(xhr) {

            showMessage(
                xhr.responseJSON?.message
                || 'Something went wrong.'
            );

        },

        complete: function() {

            $('#loginBtn')
                .prop('disabled', false)
                .text('Login');

        }

    });

});

</script>

</body>
</html>