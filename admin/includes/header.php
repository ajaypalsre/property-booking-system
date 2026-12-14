<?php

require_once __DIR__ . '/../../config/auth.php';

requireAdmin();

$pageTitle = $pageTitle ?? 'Admin Panel';

$currentPage = basename($_SERVER['PHP_SELF']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="csrf-token"
          content="<?= htmlspecialchars(csrfToken()) ?>">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    </script>

    <style>

        body {
            background: #f5f6fa;
        }

        .sidebar {
            min-height: calc(100vh - 56px);
            background: #212529;
        }

        .sidebar a {
            display: block;
            color: #adb5bd;
            padding: 12px 16px;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 5px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #0d6efd;
            color: white;
        }

        @media(max-width: 767px) {
            .sidebar {
                min-height: auto;
            }
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container-fluid">

        <a href="dashboard.php"
           class="navbar-brand">

            Property Booking Admin

        </a>

        <span class="text-white">

            Welcome,
            <?= htmlspecialchars($_SESSION['admin_name']) ?>

        </span>

    </div>

</nav>

<div class="container-fluid">

    <div class="row">

        <aside class="col-md-2 sidebar p-3">

            <a href="dashboard.php"
               class="<?= $currentPage === 'dashboard.php'
                   ? 'active' : '' ?>">

                Dashboard

            </a>

            <a href="properties.php"
               class="<?= in_array(
                   $currentPage,
                   ['properties.php', 'bookings.php']
               ) ? 'active' : '' ?>">

                Manage Properties

            </a>

            <a href="../index.php"
               target="_blank"
               rel="noopener">

                View Website

            </a>

            <hr class="text-white">

            <form action="logout.php" method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(csrfToken()) ?>">

                <button class="btn btn-outline-danger w-100">

                    Logout

                </button>

            </form>

        </aside>

        <main class="col-md-10 p-4">