<?php
/**
 * Campus Market - Purchase Request Handler
 *
 * Creates a new order (purchase request) from a buyer to a seller for a product.
 * Handles both GET (confirmation page) and POST (form submission) requests.
 *
 * Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 20.1, 20.2, 20.3, 20.4
 */

require_once '../config/db.php';

require_once '../includes/functions.php';

require_once '../includes/auth_check.php';

$buyer_id = (int) $_SESSION['user_id'];

$product_id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
} else {
    $product_id = isset($_GET['product_id']) ? (int) $_GET['product_id'] : 0;
}

if ($product_id <= 0) {
    header("Location: /market/frontend/index.php?error=invalid_product");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT p.id, p.name, p.price, p.category, p.image, p.user_id AS seller_id,
           u.username AS seller_username
    FROM products p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");

if (!$stmt) {
    $_SESSION['error'] = "A database error occurred. Please try again.";
    header("Location: /market/frontend/index.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: /market/frontend/index.php?error=product_not_found");
    exit();
}

$seller_id = (int) $product['seller_id'];

if ($buyer_id === $seller_id) {
    $_SESSION['error'] = "You cannot send a purchase request for your own product.";
    header("Location: /market/backend/products/details.php?id=" . $product_id);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: /market/backend/products/details.php?id=" . $product_id);
        exit();
    }

    $check_stmt = mysqli_prepare($conn, "
        SELECT id FROM orders WHERE buyer_id = ? AND product_id = ?
    ");

    if (!$check_stmt) {
        $_SESSION['error'] = "A database error occurred. Please try again.";
        header("Location: /market/backend/products/details.php?id=" . $product_id);
        exit();
    }

    mysqli_stmt_bind_param($check_stmt, "ii", $buyer_id, $product_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $existing_order = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);

    if ($existing_order) {
        $_SESSION['error'] = "You have already sent a purchase request for this product.";
        header("Location: /market/backend/products/details.php?id=" . $product_id);
        exit();
    }

    $insert_stmt = mysqli_prepare($conn, "
        INSERT INTO orders (buyer_id, seller_id, product_id, status)
        VALUES (?, ?, ?, 'Pending')
    ");

    if (!$insert_stmt) {
        $_SESSION['error'] = "A database error occurred. Please try again.";
        header("Location: /market/backend/products/details.php?id=" . $product_id);
        exit();
    }

    mysqli_stmt_bind_param($insert_stmt, "iii", $buyer_id, $seller_id, $product_id);
    $success = mysqli_stmt_execute($insert_stmt);
    mysqli_stmt_close($insert_stmt);

    if ($success) {
        $_SESSION['success'] = "Your purchase request for \"" . htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') . "\" has been sent successfully! The seller will review your request.";
        header("Location: /market/backend/orders/index.php");
        exit();
    } else {
        if (mysqli_errno($conn) === 1062) {
            $_SESSION['error'] = "You have already sent a purchase request for this product.";
        } else {
            $_SESSION['error'] = "Failed to send purchase request. Please try again.";
        }
        header("Location: /market/backend/products/details.php?id=" . $product_id);
        exit();
    }
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = "Send Purchase Request";
require_once '../includes/header.php';
?>

<div class="create-order-container">

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="create-order-card">
        <h1 class="page-title">Send Purchase Request</h1>

        <p class="order-intro">
            You are about to send a purchase request to
            <strong>@<?php echo htmlspecialchars($product['seller_username'], ENT_QUOTES, 'UTF-8'); ?></strong>
            for the following product:
        </p>

        <!-- Product Summary -->
        <div class="order-product-summary">
            <?php if (!empty($product['image'])): ?>
                <img
                    src="/market/uploads/products/<?php echo htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="order-product-image"
                >
            <?php else: ?>
                <div class="order-product-image-placeholder">
                    <span>No Image</span>
                </div>
            <?php endif; ?>

            <div class="order-product-info">
                <h2 class="order-product-name">
                    <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>
                </h2>
                <p class="order-product-category">
                    <span class="badge"><?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
                <p class="order-product-price">
                    <?php echo number_format((float) $product['price'], 2); ?> Birr
                </p>
                <p class="order-seller">
                    Seller: <strong>@<?php echo htmlspecialchars($product['seller_username'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </p>
            </div>
        </div>

        <p class="order-note">
            <strong>Note:</strong> Sending a purchase request notifies the seller.
            The seller can accept or reject your request. You can track the status
            in your <a href="/market/backend/orders/index.php">Orders</a> page.
        </p>

        <!-- Confirmation Form -->
        <form action="/market/backend/orders/create_order.php" method="POST" class="order-form">
            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="order-actions">
                <button type="submit" class="btn btn-primary">
                    Confirm Purchase Request
                </button>
                <a href="/market/backend/products/details.php?id=<?php echo $product_id; ?>" class="btn btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>

</div>

<style>
.create-order-container {
    max-width: 680px;
    margin: 0 auto;
    padding: 20px;
}

.create-order-card {
    background:
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    padding: 32px;
}

.page-title {
    font-size: 1.6rem;
    color:
    margin: 0 0 12px 0;
}

.order-intro {
    color:
    margin-bottom: 24px;
    font-size: 1rem;
    line-height: 1.5;
}

.order-product-summary {
    display: flex;
    gap: 20px;
    align-items: flex-start;
    background:
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 24px;
}

.order-product-image {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 8px;
    flex-shrink: 0;
}

.order-product-image-placeholder {
    width: 120px;
    height: 120px;
    background:
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color:
    font-size: 13px;
    flex-shrink: 0;
}

.order-product-info {
    flex: 1;
}

.order-product-name {
    font-size: 1.2rem;
    color:
    margin: 0 0 8px 0;
}

.order-product-category {
    margin: 0 0 6px 0;
}

.order-product-price {
    font-size: 1.3rem;
    font-weight: bold;
    color:
    margin: 0 0 6px 0;
}

.order-seller {
    color:
    font-size: 0.9rem;
    margin: 0;
}

.order-note {
    background:
    border-left: 4px solid
    padding: 12px 16px;
    border-radius: 4px;
    color:
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 24px;
}

.order-note a {
    color:
    text-decoration: underline;
}

.order-form {
    margin: 0;
}

.order-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

@media (max-width: 480px) {
    .order-product-summary {
        flex-direction: column;
    }

    .order-product-image,
    .order-product-image-placeholder {
        width: 100%;
        height: 180px;
    }

    .order-actions {
        flex-direction: column;
    }

    .order-actions .btn {
        width: 100%;
        text-align: center;
    }
}
</style>

<?php
require_once '../includes/footer.php';
?>
