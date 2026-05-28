<?php
/**
 * Campus Market - Make Price Offer
 * 
 * Allows buyers to make price offers on products instead of purchasing at full price.
 * Sellers can accept, reject, or counter the offer.
 */

require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$page_title = 'Make an Offer';
$error = '';
$success = '';

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id <= 0) {
    header("Location: /market/frontend/index.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT p.*, u.username
    FROM products p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ? AND p.status = 'active' AND p.quantity > 0
");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: /market/frontend/index.php?error=product_not_found");
    exit();
}

if ($product['user_id'] == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot make an offer on your own product.";
    header("Location: /market/backend/products/details.php?id=" . $product_id);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $offered_price = isset($_POST['offered_price']) ? floatval($_POST['offered_price']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $message = sanitize_input($_POST['message'] ?? '');

    $validation_errors = [];

    if ($offered_price <= 0) {
        $validation_errors[] = "Offer price must be greater than 0 Birr.";
    }

    if ($quantity <= 0) {
        $validation_errors[] = "Quantity must be at least 1.";
    }

    if ($quantity > $product['quantity']) {
        $validation_errors[] = "Only " . $product['quantity'] . " units available.";
    }

    if (empty($validation_errors)) {
        $insert_stmt = mysqli_prepare($conn, "
            INSERT INTO offers (product_id, buyer_id, seller_id, offered_price, quantity, message, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");

        $buyer_id = $_SESSION['user_id'];
        $seller_id = $product['user_id'];

        mysqli_stmt_bind_param($insert_stmt, "iiidis", $product_id, $buyer_id, $seller_id, $offered_price, $quantity, $message);

        if (mysqli_stmt_execute($insert_stmt)) {
            $_SESSION['success'] = "Your offer has been sent to the seller!";
            header("Location: /market/backend/offers/my_offers.php");
            exit();
        } else {
            $error = "Failed to submit offer. Please try again.";
        }

        mysqli_stmt_close($insert_stmt);
    } else {
        $error = implode('<br>', $validation_errors);
    }
}

require_once '../includes/header.php';
?>

<div class="form-container">
    <h1>Make an Offer</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="product-summary">
        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
        <p><strong>Seller:</strong> @<?php echo htmlspecialchars($product['username']); ?></p>
        <p><strong>Listed Price:</strong> <?php echo number_format($product['price'], 2); ?> Birr</p>
        <p><strong>Available:</strong> <?php echo $product['quantity']; ?> units</p>
    </div>

    <form method="POST" class="offer-form">
        <div class="form-group">
            <label for="offered_price">Your Offer Price (Birr): <span class="required">*</span></label>
            <input
                type="number"
                id="offered_price"
                name="offered_price"
                step="0.01"
                min="0.01"
                placeholder="Enter your offer"
                required
            >
            <small class="form-help">Listed price: <?php echo number_format($product['price'], 2); ?> Birr</small>
        </div>

        <div class="form-group">
            <label for="quantity">Quantity: <span class="required">*</span></label>
            <input
                type="number"
                id="quantity"
                name="quantity"
                min="1"
                max="<?php echo $product['quantity']; ?>"
                value="1"
                required
            >
        </div>

        <div class="form-group">
            <label for="message">Message to Seller (Optional):</label>
            <textarea
                id="message"
                name="message"
                rows="4"
                placeholder="Explain why you're offering this price..."
            ></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit Offer</button>
            <a href="/market/backend/products/details.php?id=<?php echo $product_id; ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<style>
.product-summary {
    background:
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.product-summary h3 {
    margin: 0 0 1rem 0;
    color:
}

.product-summary p {
    margin: 0.5rem 0;
    color:
}

.offer-form {
    max-width: 600px;
}
</style>

<?php require_once '../includes/footer.php'; ?>
