# Property Booking Management System

A web-based property booking management system developed using Core PHP, MySQLi, AJAX, Bootstrap 5 and Flatpickr.

## Features

### Customer Module

- Browse active properties.
- View property images and descriptions.
- Check property availability using a dynamic calendar.
- Submit booking enquiries without page reload.
- Automatically disable confirmed booking dates.
- Calculate total booking nights.

### Admin Module

- Secure administrator login and logout.
- Dashboard with property and booking statistics.
- Add, edit, delete and deactivate properties.
- Upload and replace property images.
- Manage customer booking enquiries.
- Confirm or cancel bookings.
- Filter bookings by status.
- Prevent overlapping confirmed bookings.

## Technologies Used

- Core PHP
- MySQL
- MySQLi
- Object-Oriented Programming
- HTML5
- CSS3
- Bootstrap 5
- JavaScript
- jQuery AJAX
- Flatpickr

## Security Features

- MySQLi prepared statements
- Password hashing
- Session-based authentication
- CSRF protection
- Server-side validation
- Image upload validation
- Database transactions
- Booking conflict prevention
- Basic request rate limiting

## Installation

1. Clone the repository.
2. Move the project into the XAMPP htdocs directory.
3. Create a MySQL database named property_booking.
4. Import database.sql using phpMyAdmin.
5. Copy config/database.example.php to config/database.php.
6. Configure your database credentials.
7. Create an administrator account using PHP password_hash().
8. Start Apache and MySQL.
9. Open http://localhost/property-booking/.

## Admin Panel

http://localhost/property-booking/admin/login.php

## Booking Workflow

Customer submits an enquiry → Pending → Admin confirms or cancels the booking.

Only confirmed bookings block calendar dates. Cancelled bookings release the occupied dates.

## Author

Ajay Kumar

PHP Laravel Developer