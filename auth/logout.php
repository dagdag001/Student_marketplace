<?php
/**
 * Campus Market - Logout Handler
 * 
 * This file handles user logout by destroying the session
 * and redirecting to the login page.
 * 
 * Requirements: 2.4
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: /auth/login.php");
exit();
?>
