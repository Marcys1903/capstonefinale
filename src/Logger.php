<?php
// src/Logger.php

class Logger {
    private $conn;

    public function __construct($db_connection) {
        if (!$db_connection) {
            throw new Exception("Database connection is required for Logger.");
        }
        $this->conn = $db_connection;
    }

    /**
     * Logs an activity to the database.
     * @param int|null $userId The ID of the user. Use null for system events.
     * @param string $role The role of the user.
     * @param string $event A short, descriptive event name.
     * @param array $details An associative array of additional details.
     */
    public function log($userId, $role, $event, $details = []) {
        $detailsJson = json_encode($details);
        
        // Ensure the details field is not too long to prevent SQL errors.
        if (strlen($detailsJson) > 65535) {
            $detailsJson = json_encode(['error' => 'Details too long to log.']);
        }

        $stmt = $this->conn->prepare("INSERT INTO activity_logs (user_id, role, event, details, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("isss", $userId, $role, $event, $detailsJson);
        $stmt->execute();
        $stmt->close();
    }
}
?>