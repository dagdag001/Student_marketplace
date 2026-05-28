<?php
/**
 * Campus Market - Session API Endpoint
 * 
 * Returns current session information (user login status, username, role, etc.)
 * Used by frontend to display appropriate navigation links
 * 
 * Usage: /frontend/api/session.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);

$response = [
    'success' => true,
    'isLoggedIn' => $isLoggedIn
];

if ($isLoggedIn) {
    require_once '../../backend/config/db.php';

    $user_id = $_SESSION['user_id'];

    $unread_count = 0;
    $unread_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = FALSE");
    if ($unread_stmt) {
        mysqli_stmt_bind_param($unread_stmt, "i", $user_id);
        mysqli_stmt_execute($unread_stmt);
        $unread_result = mysqli_stmt_get_result($unread_stmt);
        $unread_data = mysqli_fetch_assoc($unread_result);
        $unread_count = (int)$unread_data['unread_count'];
        mysqli_stmt_close($unread_stmt);
    }

    $new_orders_count = 0;
    $new_orders_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as new_count FROM orders WHERE seller_id = ? AND seller_viewed = FALSE");
    if ($new_orders_stmt) {
        mysqli_stmt_bind_param($new_orders_stmt, "i", $user_id);
        mysqli_stmt_execute($new_orders_stmt);
        $new_orders_result = mysqli_stmt_get_result($new_orders_stmt);
        $new_orders_data = mysqli_fetch_assoc($new_orders_result);
        $new_orders_count = (int)$new_orders_data['new_count'];
        mysqli_stmt_close($new_orders_stmt);
    }

    $pending_offers_count = 0;
    $pending_offers_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as pending_count FROM offers WHERE seller_id = ? AND status = 'pending'");
    if ($pending_offers_stmt) {
        mysqli_stmt_bind_param($pending_offers_stmt, "i", $user_id);
        mysqli_stmt_execute($pending_offers_stmt);
        $pending_offers_result = mysqli_stmt_get_result($pending_offers_stmt);
        $pending_offers_data = mysqli_fetch_assoc($pending_offers_result);
        $pending_offers_count = (int)$pending_offers_data['pending_count'];
        mysqli_stmt_close($pending_offers_stmt);
    }

    $response['user'] = [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? 'user',
        'unreadMessages' => $unread_count,
        'newOrders' => $new_orders_count,
        'pendingOffers' => $pending_offers_count
    ];

    mysqli_close($conn);
}

echo json_encode($response);
?>
