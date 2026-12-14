<?php

class Admin
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Fetch admin by email
    public function getByEmail($email)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM admins
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);

        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    // Verify admin credentials
    public function login($email, $password)
    {
        $admin = $this->getByEmail($email);

        if (
            $admin &&
            password_verify(
                $password,
                $admin['password']
            )
        ) {

            unset($admin['password']);

            return $admin;
        }

        return false;
    }
}