<?php
/**
 * Campus Market - Respond to Counter Offer
 * 
 * Handles buyer responses to counter offers: accept or decline.
 */

require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /market/backend/offers/my_offers.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$offer_id = isset($_POST['offer_id']) ? intval($_POST['offer_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($offer_id <= 0 || !in_array($action, ['accept_counter', 'decline_counter'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: /market/backend/offers/my_offers.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT o.*, p.quantity as product_quantity
    FROM offers o
    JOIN products p ON o.product_id = p.id
    WHERE o.id = ? AND o.buyer_id = ? AND o.status = 'countered'
");
mysqli_stmt_bind_param($stmt, "ii", $offer_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$offer = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$offer) {
    $_SESSION['error'] = "Counter offer not found or you don't have permission to respond.";
    header("Location: /market/backend/offers/my_offers.php");
    exit();
}

mysqli_begin_transaction($conn);

try {
    if ($action === 'accept_counter') {
        if ($offer['quantity'] > $offer['product_quantity']) {
            throw new Exception("Not enough quantity available.");
        }

        $update_stmt = mysqli_prepare($conn, "UPDATE offers SET status = 'accepted' WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "i", $offer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);

        $order_stmt = mysqli_prepare($conn, "
            INSERT INTO orders (buyer_id, seller_id, product_id, quantity, status)
            VALUES (?, ?, ?, ?, 'Accepted')
        ");
        mysqli_stmt_bind_param($order_stmt, "iiii", $user_id, $offer['seller_id'], $offer['product_id'], $offer['quantity']);
        mysqli_stmt_execute($order_stmt);
        mysqli_stmt_close($order_stmt);

        $reduce_stmt = mysqli_prepare($conn, "
            UPDATE products
            SET quantity = GREATEST(0, quantity - ?),
                status = IF(quantity - ? <= 0, 'sold_out', 'active')
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($reduce_stmt, "iii", $offer['quantity'], $offer['quantity'], $offer['product_id']);
        mysqli_stmt_execute($reduce_stmt);
        mysqli_stmt_close($reduce_stmt);

        mysqli_commit($conn);
        $_SESSION['success'] = "Counter offer accepted! Order created successfully.";

    } elseif ($action === 'decline_counter') {
        $update_stmt = mysqli_prepare($conn, "UPDATE offers SET status = 'rejected' WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "i", $offer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);

        mysqli_commit($conn);
        $_SESSION['success'] = "Counter offer declined.";
    }

} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log("Counter offer response error: " . $e->getMessage());
    $_SESSION['error'] = "Failed to process counter offer. " . $e->getMessage();
}

header("Location: /market/backend/offers/my_offers.php");
exit();
?>
