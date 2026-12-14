<?php

function rateLimit(
    $conn,
    $action,
    $maxAttempts,
    $windowSeconds
) {

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $identifier = hash('sha256', $ip);

    try {

        $conn->begin_transaction();

        $stmt = $conn->prepare(
            "INSERT IGNORE INTO rate_limits
             (identifier, action, attempts, window_start)
             VALUES (?, ?, 0, NOW())"
        );

        $stmt->bind_param(
            "ss",
            $identifier,
            $action
        );

        $stmt->execute();

        $stmt = $conn->prepare(
            "SELECT attempts,
                    TIMESTAMPDIFF(
                        SECOND,
                        window_start,
                        NOW()
                    ) AS elapsed
             FROM rate_limits
             WHERE identifier = ?
             AND action = ?
             FOR UPDATE"
        );

        $stmt->bind_param(
            "ss",
            $identifier,
            $action
        );

        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();

        if ($data['elapsed'] >= $windowSeconds) {

            $stmt = $conn->prepare(
                "UPDATE rate_limits
                 SET attempts = 1,
                     window_start = NOW()
                 WHERE identifier = ?
                 AND action = ?"
            );

        } elseif ($data['attempts'] >= $maxAttempts) {

            $conn->rollback();

            return false;

        } else {

            $stmt = $conn->prepare(
                "UPDATE rate_limits
                 SET attempts = attempts + 1
                 WHERE identifier = ?
                 AND action = ?"
            );
        }

        $stmt->bind_param(
            "ss",
            $identifier,
            $action
        );

        $stmt->execute();

        $conn->commit();

        return true;

    } catch (Throwable $e) {

        $conn->rollback();

        error_log($e->getMessage());

        return false;
    }
}