<?php
/**
 * Campus Market - Authentication Check Helper
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: /market/backend/auth/login.php");
    exit();
}
?>
