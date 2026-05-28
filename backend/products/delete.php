<?php
/**
 * Campus Market - Delete Product Handler
 * 
 * This handler allows product owners and admins to delete products.
 * Verifies ownership/admin status, deletes associated image file,
 * and removes product record from database.
 * 
 * Requirements: 5.1, 5.3, 5.4, 5.5, 20.1, 20.2, 20.3, 20.4
 */

require_once '../includes/auth_check.php';

require_once '../config/db.php';

$error = '';

$product_id = null;
if (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
} elseif (isset($_POST['id'])) {
    $product_id = intval($_POST['id']);
}

if (!$product_id || $product_id <= 0) {
    $_SESSION['error'] = "Invalid product ID.";
    header("Location: /market/frontend/index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$stmt = mysqli_prepare($conn, "SELECT user_id, image FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Product not found.";
    header("Location: /market/frontend/index.php");
    exit();
}

$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($product['user_id'] !== $user_id && $user_role !== 'admin') {
    $_SESSION['error'] = "You do not have permission to delete this product.";
    header("Location: /market/frontend/index.php");
    exit();
}

if (!empty($product['image'])) {
    $image_path = '../uploads/products/' . $product['image'];

    if (file_exists($image_path)) {
        if (!unlink($image_path)) {
            error_log("Warning: Failed to delete image file: " . $image_path);
        }
    }
}

$stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $product_id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    $_SESSION['success'] = "Product deleted successfully.";

    header("Location: /market/frontend/index.php");
    exit();
} else {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Failed to delete product. Please try again.";

    header("Location: /market/frontend/index.php");
    exit();
}
?>
