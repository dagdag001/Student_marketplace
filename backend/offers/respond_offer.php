<?php
/**
 * Campus Market - Respond to Offer
 * 
 * Handles seller responses to offers: accept, reject, or counter.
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

if ($offer_id <= 0 || !in_array($action, ['accept', 'reject', 'counter'])) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: /market/backend/offers/my_offers.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT o.*, p.quantity as product_quantity
    FROM offers o
    JOIN products p ON o.product_id = p.id
    WHERE o.id = ? AND o.seller_id = ? AND o.status = 'pending'
");
mysqli_stmt_bind_param($stmt, "ii", $offer_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$offer = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$offer) {
    $_SESSION['error'] = "Offer not found or you don't have permission to respond.";
    header("Location: /market/backend/offers/my_offers.php");
    exit();
}

if ($offer['quantity'] > $offer['product_quantity']) {
    $_SESSION['error'] = "Not enough quantity available for this offer.";
    header("Location: /market/backend/offers/my_offers.php");
    exit();
}

mysqli_begin_transaction($conn);

try {
    if ($action === 'accept') {
        $update_stmt = mysqli_prepare($conn, "UPDATE offers SET status = 'accepted' WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "i", $offer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);

        $order_stmt = mysqli_prepare($conn, "
            INSERT INTO orders (buyer_id, seller_id, product_id, quantity, status)
            VALUES (?, ?, ?, ?, 'Accepted')
        ");
        mysqli_stmt_bind_param($order_stmt, "iiii", $offer['buyer_id'], $user_id, $offer['product_id'], $offer['quantity']);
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
        $_SESSION['success'] = "Offer accepted! Order created successfully.";

    } elseif ($action === 'reject') {
        $update_stmt = mysqli_prepare($conn, "UPDATE offers SET status = 'rejected' WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "i", $offer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);

        mysqli_commit($conn);
        $_SESSION['success'] = "Offer rejected.";

    } elseif ($action === 'counter') {
        $counter_price = isset($_POST['counter_price']) ? floatval($_POST['counter_price']) : 0;
        $counter_message = sanitize_input($_POST['counter_message'] ?? '');

        if ($counter_price <= 0) {
            throw new Exception("Invalid counter price.");
        }

        $update_stmt = mysqli_prepare($conn, "
            UPDATE offers
            SET status = 'countered', counter_price = ?, counter_message = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($update_stmt, "dsi", $counter_price, $counter_message, $offer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);

        mysqli_commit($conn);
        $_SESSION['success'] = "Counter offer sent!";
    }

} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log("Offer response error: " . $e->getMessage());
    $_SESSION['error'] = "Failed to process offer response. Please try again.";
}

header("Location: /market/backend/offers/my_offers.php");
exit();
?>
