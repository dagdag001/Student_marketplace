<?php
/**
 * Campus Market - Send Message Handler
 *
 * Accepts a POST request, validates and sanitizes the message content,
 * inserts it into the messages table using a prepared statement, then
 * redirects back to the chat page.
 *
 * Requirements: 10.1, 10.2, 10.6, 20.1–20.4, 21.1, 21.2
 */

require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /market/backend/messages/index.php');
    exit;
}

$current_user_id = (int) $_SESSION['user_id'];

$receiver_id = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : 0;

if ($receiver_id <= 0) {
    header('Location: /market/backend/messages/index.php');
    exit;
}

if ($receiver_id === $current_user_id) {
    header('Location: /market/backend/messages/index.php');
    exit;
}

$raw_message = isset($_POST['message']) ? $_POST['message'] : '';

$message = trim($raw_message);

if ($message === '') {
    header('Location: /market/backend/messages/chat.php?user_id=' . $receiver_id);
    exit;
}

$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

if (mb_strlen($message) > 2000) {
    $message = mb_substr($message, 0, 2000);
}

$stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE id = ? LIMIT 1');
if (!$stmt) {
    header('Location: /market/backend/messages/index.php');
    exit;
}
mysqli_stmt_bind_param($stmt, 'i', $receiver_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$receiver_exists = (mysqli_stmt_num_rows($stmt) === 1);
mysqli_stmt_close($stmt);

if (!$receiver_exists) {
    header('Location: /market/backend/messages/index.php');
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)'
);

if (!$stmt) {
    header('Location: /market/backend/messages/chat.php?user_id=' . $receiver_id);
    exit;
}

mysqli_stmt_bind_param($stmt, 'iis', $current_user_id, $receiver_id, $message);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: /market/backend/messages/chat.php?user_id=' . $receiver_id);
exit;
