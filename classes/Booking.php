<?php

class Booking
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Fetch confirmed bookings
    public function getConfirmedBookings($propertyId)
    {
        $stmt = $this->conn->prepare(
            "SELECT check_in, check_out
             FROM bookings
             WHERE property_id = ?
             AND status = 'confirmed'
             AND check_out > CURDATE()
             ORDER BY check_in ASC"
        );

        $stmt->bind_param("i", $propertyId);

        $stmt->execute();

        return $stmt->get_result();
    }

    // Check whether selected dates are available
    public function isAvailable(
        $propertyId,
        $checkIn,
        $checkOut
    ) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS total
             FROM bookings
             WHERE property_id = ?
             AND status = 'confirmed'
             AND check_in < ?
             AND check_out > ?"
        );

        $stmt->bind_param(
            "iss",
            $propertyId,
            $checkOut,
            $checkIn
        );

        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();

        return (int) $result['total'] === 0;
    }

    // Create booking enquiry
    public function create(
        $propertyId,
        $checkIn,
        $checkOut,
        $name,
        $email,
        $phone,
        $description
    ) {
        $stmt = $this->conn->prepare(
            "INSERT INTO bookings
            (
                property_id,
                check_in,
                check_out,
                name,
                email,
                phone,
                description,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
        );

        $stmt->bind_param(
            "issssss",
            $propertyId,
            $checkIn,
            $checkOut,
            $name,
            $email,
            $phone,
            $description
        );

        return $stmt->execute();
    }

    public function getBookingsByProperty($propertyId, $status = 'all')
{
    if ($status === 'all') {

        $stmt = $this->conn->prepare(
            "SELECT * FROM bookings
             WHERE property_id = ?
             ORDER BY id DESC"
        );

        $stmt->bind_param("i", $propertyId);

    } else {

        $stmt = $this->conn->prepare(
            "SELECT * FROM bookings
             WHERE property_id = ?
             AND status = ?
             ORDER BY id DESC"
        );

        $stmt->bind_param("is", $propertyId, $status);
    }

    $stmt->execute();

    return $stmt->get_result();
}

public function getById($id)
{
    $stmt = $this->conn->prepare(
        "SELECT * FROM bookings WHERE id = ?"
    );

    $stmt->bind_param("i", $id);

    $stmt->execute();

    return $stmt->get_result()->fetch_assoc();
}

public function updateStatus($id, $status)
{
    $stmt = $this->conn->prepare(
        "UPDATE bookings
         SET status = ?
         WHERE id = ?"
    );

    $stmt->bind_param("si", $status, $id);

    return $stmt->execute();
}

public function getStats($propertyId)
{
    $stmt = $this->conn->prepare(
        "SELECT
            COUNT(*) AS total,
            COUNT(CASE WHEN status = 'pending'
                       THEN 1 END) AS pending,
            COUNT(CASE WHEN status = 'confirmed'
                       THEN 1 END) AS confirmed,
            COUNT(CASE WHEN status = 'cancelled'
                       THEN 1 END) AS cancelled
         FROM bookings
         WHERE property_id = ?"
    );

    $stmt->bind_param("i", $propertyId);

    $stmt->execute();

    return $stmt->get_result()->fetch_assoc();
}
}