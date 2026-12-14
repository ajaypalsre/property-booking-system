<?php

class Property
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Fetch all properties
    public function getAll()
    {
        $sql = "SELECT * FROM properties ORDER BY id DESC";

        return $this->conn->query($sql);
    }

    // Fetch single property
    public function getById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM properties WHERE id = ?"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Add property
    public function create($name, $image, $description, $status)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO properties 
            (name, image, description, status)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssss",
            $name,
            $image,
            $description,
            $status
        );

        return $stmt->execute();
    }

    // Update property
    public function update($id, $name, $image, $description, $status)
    {
        $stmt = $this->conn->prepare(
            "UPDATE properties 
            SET name = ?, image = ?, description = ?, status = ?
            WHERE id = ?"
        );

        $stmt->bind_param(
            "ssssi",
            $name,
            $image,
            $description,
            $status,
            $id
        );

        return $stmt->execute();
    }

    // Delete property
    public function delete($id)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM properties WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

        return $stmt->execute();
    }

    // Fetch only active properties
public function getActiveProperties()
{
    $sql = "SELECT * FROM properties
            WHERE status = 'active'
            ORDER BY id DESC";

    return $this->conn->query($sql);
}

// Fetch single active property
public function getActivePropertyById($id)
{
    $stmt = $this->conn->prepare(
        "SELECT * FROM properties
         WHERE id = ? AND status = 'active'"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc();
}

}