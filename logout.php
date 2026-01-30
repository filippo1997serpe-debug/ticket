<?php
/**
 * Help Desk Aziendale - Logout
 */

require_once __DIR__ . '/config/config.php';

// Log attività
if (isset($_SESSION['user_id'])) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (?, 'logout', ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
    } catch (Exception $e) {}
}

// Distruggi sessione
session_destroy();

// Redirect al login
header("Location: " . BASE_URL . "login.php");
exit;
