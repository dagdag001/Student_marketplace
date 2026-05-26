<?php
/**
 * Campus Market - Authentication Check Helper
 * 
 * This file validates user session data and redirects to login page
 * if the session is invalid or missing. Include this file at the top
 * of any protected page that requires user authentication.
 * 
 * Requirements: 3.2, 3.3, 26.2
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user_id exists in session
if (!isset($_SESSION['user_id'])) {
    // Session is invalid or missing - redirect to login page
    header("Location: /auth/login.php");
    exit();
}
?>
