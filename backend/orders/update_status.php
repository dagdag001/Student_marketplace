<?php
/**
 * Campus Market - Order Status Update Handler
 *
 * Handles POST requests to change an order's status.
 * Only the seller of the order may accept, reject, or complete it.
 *
 * Valid transitions:
 *   accept   : Pending   → Accepted
 *   reject   : Pending   → Rejected
 *   complete : Accepted  → Completed
 *
 * The updated_at column is updated automatically via ON UPDATE CURRENT_TIMESTAMP.
 *
 * Requirements: 12.2, 12.3, 12.5, 20.1, 20.2, 20.3, 20.4
 */

require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /market/backend/orders/index.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$order_id = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
$action   = isset($_POST['action'])   ? trim($_POST['action'])   : '';

if ($order_id <= 0) {
    $_SESSION['error'] = "Invalid order ID. Please try again.";
    header("Location: /market/backend/orders/index.php");
    exit();
}

$allowed_actions = ['accept', 'reject', 'complete'];
if (!in_array($action, $allowed_actions, true)) {
    $_SESSION['error'] = "Invalid action specified. Please use the provided buttons.";
    header("Location: /market/backend/orders/index.php");
    exit();
}

try {
    $fetch_stmt = mysqli_prepare($conn, "
        SELECT id, seller_id, buyer_id, status
        FROM orders
        WHERE id = ?
    ");

    if (!$fetch_stmt) {
        error_log("Order fetch prepare failed: " . mysqli_error($conn));
        $_SESSION['error'] = "Unable to process order update due to a system error. Please try again later.";
        header("Location: /market/backend/orders/index.php");
        exit();
    }

    mysqli_stmt_bind_param($fetch_stmt, "i", $order_id);
    mysqli_stmt_execute($fetch_stmt);
    $fetch_result = mysqli_stmt_get_result($fetch_stmt);
    $order = mysqli_fetch_assoc($fetch_result);
    mysqli_stmt_close($fetch_stmt);

    if (!$order) {
        $_SESSION['error'] = "Order not found. It may have been deleted.";
        header("Location: /market/backend/orders/index.php");
        exit();
    }

    if ((int) $order['seller_id'] !== $user_id) {
        $_SESSION['error'] = "You are not authorized to update this order. Only the seller can change order status.";
        header("Location: /market/backend/orders/index.php");
        exit();
    }

    $current_status = $order['status'];

    $transitions = [
        'accept'   => ['from' => 'Pending',   'to' => 'Accepted'],
        'reject'   => ['from' => 'Pending',   'to' => 'Rejected'],
        'complete' => ['from' => 'Accepted',  'to' => 'Completed'],
    ];

    $transition = $transitions[$action];

    if ($current_status !== $transition['from']) {
        $_SESSION['error'] = "Cannot " . $action . " this order. Current status is " . $current_status . ".";
        header("Location: /market/backend/orders/index.php");
        exit();
    }

    $new_status = $transition['to'];

    $update_stmt = mysqli_prepare($conn, "
        UPDATE orders SET status = ? WHERE id = ?
    ");

    if (!$update_stmt) {
        error_log("Order update prepare failed: " . mysqli_error($conn));
        $_SESSION['error'] = "Unable to update order due to a system error. Please try again later.";
        header("Location: /market/backend/orders/index.php");
        exit();
    }

    mysqli_stmt_bind_param($update_stmt, "si", $new_status, $order_id);
    $success = mysqli_stmt_execute($update_stmt);
    mysqli_stmt_close($update_stmt);

    if ($success && $new_status === 'Accepted') {
        $product_stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($product_stmt, "i", $order_id);
        mysqli_stmt_execute($product_stmt);
        $product_result = mysqli_stmt_get_result($product_stmt);
        $order_data = mysqli_fetch_assoc($product_result);
        mysqli_stmt_close($product_stmt);

        if ($order_data) {
            $product_id = $order_data['product_id'];
            $order_quantity = $order_data['quantity'];

            $reduce_stmt = mysqli_prepare($conn, "
                UPDATE products
                SET quantity = GREATEST(0, quantity - ?),
                    status = IF(quantity - ? <= 0, 'sold_out', 'active')
                WHERE id = ?
            ");
            mysqli_stmt_bind_param($reduce_stmt, "iii", $order_quantity, $order_quantity, $product_id);
            mysqli_stmt_execute($reduce_stmt);
            mysqli_stmt_close($reduce_stmt);
        }
    }

    if ($success) {
        $labels = [
            'Accepted'  => 'accepted',
            'Rejected'  => 'rejected',
            'Completed' => 'marked as completed',
        ];
        $label = $labels[$new_status] ?? strtolower($new_status);
        $_SESSION['success'] = "Order has been " . $label . " successfully.";
    } else {
        error_log("Order update execution failed: " . mysqli_error($conn));
        $_SESSION['error'] = "Failed to update order status due to a database error. Please try again.";
    }
} catch (Exception $e) {
    error_log("Order update exception: " . $e->getMessage());
    $_SESSION['error'] = "An unexpected error occurred. Please try again later.";
}

header("Location: /market/backend/orders/index.php");
exit();
