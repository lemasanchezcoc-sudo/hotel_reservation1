<?php
// We removed safe_output() from here because it is already in helpers.php

// Function to log user actions to the database
function log_action($pdo, $userId, $action) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$userId, $action]);
    } catch (PDOException $e) {
        // Log the error to a file if the database insert fails
        error_log("Failed to log action: " . $e->getMessage());
    }
}