<?php
/**
 * Campus Market - Product Details Page
 * 
 * Displays full product information including seller details and average rating.
 * Shows action buttons based on user authentication state and ownership.
 * 
 * Requirements: 6.4, 9.1, 9.2, 11.1, 11.5, 20.1, 20.2, 20.3, 20.4
 */

require_once '../config/db.php';

require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header("Location: /market/frontend/index.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT p.*, u.username, u.id as seller_id, u.phone as seller_phone, u.email as seller_email,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN reviews r ON u.id = r.reviewed_user_id
    WHERE p.id = ?
    GROUP BY p.id
");

if (!$stmt) {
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

$is_logged_in = isset($_SESSION['user_id']);
$current_user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$is_owner = $is_logged_in && ($current_user_id == $product['seller_id']);
$is_admin = $is_logged_in && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$can_manage = $is_owner || $is_admin;
$can_interact = $is_logged_in && !$is_owner;

$page_title = htmlspecialchars($product['name']);

require_once '../includes/header.php';
?>

<div class="product-details-container">

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="product-details-card">
        <!-- Product Image -->
        <div class="product-details-image">
            <?php if (!empty($product['image'])): ?>
                <img
                    src="/market/uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                    alt="<?php echo htmlspecialchars($product['name']); ?>"
                    class="product-main-image"
                >
            <?php else: ?>
                <div class="product-image-placeholder">
                    <span>No Image Available</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div class="product-details-info">
            <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>

            <div class="product-meta">
                <span class="product-category badge"><?php echo htmlspecialchars($product['category']); ?></span>
                <span class="product-price"><?php echo number_format($product['price'], 2); ?> Birr</span>
            </div>

            <!-- Quantity Available -->
            <div class="product-quantity">
                <?php if ($product['quantity'] > 0): ?>
                    <span class="quantity-badge available"><?php echo intval($product['quantity']); ?> available</span>
                <?php else: ?>
                    <span class="quantity-badge sold-out">Sold Out</span>
                <?php endif; ?>
            </div>

            <!-- Seller Info with Rating -->
            <div class="seller-info">
                <span class="seller-label">Seller:</span>
                <a href="/market/backend/reviews/view.php?user_id=<?php echo intval($product['seller_id']); ?>" class="seller-username">
                    @<?php echo htmlspecialchars($product['username']); ?>
                </a>
                <span class="seller-rating">
                    ⭐ <?php echo number_format($product['avg_rating'], 1); ?>
                    <span class="review-count">
                        (<?php echo intval($product['review_count']); ?>
                        <?php echo intval($product['review_count']) === 1 ? 'review' : 'reviews'; ?>)
                    </span>
                </span>
            </div>

            <!-- Seller Contact Info -->
            <?php if (!$is_owner): ?>
            <div class="seller-contact">
                <h3>Contact Seller</h3>
                <?php if (!empty($product['seller_phone'])): ?>
                    <p class="contact-item">
                        <strong>📞 Phone:</strong> 
                        <a href="tel:<?php echo htmlspecialchars($product['seller_phone']); ?>"><?php echo htmlspecialchars($product['seller_phone']); ?></a>
                    </p>
                <?php endif; ?>
                <?php if (!empty($product['seller_email'])): ?>
                    <p class="contact-item">
                        <strong>📧 Email:</strong> 
                        <a href="mailto:<?php echo htmlspecialchars($product['seller_email']); ?>"><?php echo htmlspecialchars($product['seller_email']); ?></a>
                    </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Product Description -->
            <div class="product-description">
                <h3>Description</h3>
                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>

            <!-- Listed Date -->
            <div class="product-date">
                <small>Listed on: <?php echo date('F j, Y', strtotime($product['created_at'])); ?></small>
            </div>

            <!-- Action Buttons -->
            <div class="product-actions">

                <?php if ($can_interact && $product['quantity'] > 0): ?>
                    <!-- Send Purchase Request button (logged in, not owner) - Requirement 11.1, 11.5 -->
                    <a
                        href="/market/backend/orders/create_order.php?product_id=<?php echo $product_id; ?>"
                        class="btn btn-primary"
                    >
                        Send Purchase Request
                    </a>

                    <!-- Make Offer button -->
                    <a
                        href="/market/backend/offers/make_offer.php?product_id=<?php echo $product_id; ?>"
                        class="btn btn-success"
                    >
                        Make an Offer
                    </a>

                    <!-- Chat with Seller button (logged in, not owner) - Requirement 9.1, 9.2 -->
                    <a
                        href="/market/backend/messages/chat.php?user_id=<?php echo intval($product['seller_id']); ?>"
                        class="btn btn-secondary"
                    >
                        Chat with Seller
                    </a>
                <?php elseif ($can_interact && $product['quantity'] <= 0): ?>
                    <p class="sold-out-message">This item is currently sold out.</p>
                <?php endif; ?>

                <?php if ($can_manage): ?>
                    <!-- Edit button (owner or admin) - Requirement 5.1, 5.4 -->
                    <a
                        href="/market/backend/products/edit.php?id=<?php echo $product_id; ?>"
                        class="btn btn-warning"
                    >
                        Edit
                    </a>

                    <!-- Delete button (owner or admin) - Requirement 5.1, 5.3, 5.4 -->
                    <form
                        action="/market/backend/products/delete.php"
                        method="POST"
                        class="delete-form"
                        onsubmit="return confirm('Are you sure you want to delete this product? This action cannot be undone.');"
                    >
                        <input type="hidden" name="id" value="<?php echo $product_id; ?>">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                <?php endif; ?>

                <?php if (!$is_logged_in): ?>
                    <!-- Prompt guests to log in -->
                    <p class="login-prompt">
                        <a href="/market/backend/auth/login.php">Log in</a> to purchase or chat with the seller.
                    </p>
                <?php endif; ?>

            </div><!-- /.product-actions -->
        </div><!-- /.product-details-info -->
    </div><!-- /.product-details-card -->

    <!-- Back to listings link -->
    <div class="back-link">
        <a href="/market/frontend/index.php" class="btn btn-secondary">&larr; Back to Listings</a>
    </div>

</div><!-- /.product-details-container -->

<style>
.product-details-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
}

.product-details-card {
    display: flex;
    gap: 30px;
    background:
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    padding: 30px;
    margin-bottom: 20px;
}

.product-details-image {
    flex: 0 0 320px;
}

.product-main-image {
    width: 100%;
    max-height: 320px;
    object-fit: cover;
    border-radius: 8px;
}

.product-image-placeholder {
    width: 100%;
    height: 280px;
    background:
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color:
    font-size: 14px;
}

.product-details-info {
    flex: 1;
}

.product-title {
    font-size: 1.8rem;
    margin: 0 0 12px 0;
    color:
}

.product-meta {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 16px;
}

.product-price {
    font-size: 1.5rem;
    font-weight: bold;
    color:
}

.badge {
    background:
    color:
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
}

.product-quantity {
    margin-bottom: 16px;
}

.quantity-badge {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    display: inline-block;
}

.quantity-badge.available {
    background:
    color:
}

.quantity-badge.sold-out {
    background:
    color:
}

.sold-out-message {
    color:
    font-weight: 600;
    margin: 0;
}

.seller-info {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding: 12px;
    background:
    border-radius: 8px;
}

.seller-contact {
    margin-bottom: 20px;
    padding: 16px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}

.seller-contact h3 {
    font-size: 1rem;
    margin: 0 0 12px 0;
    color: #333;
}

.contact-item {
    margin: 8px 0;
    font-size: 0.95rem;
}

.contact-item strong {
    display: inline-block;
    min-width: 80px;
}

.contact-item a {
    color: #007bff;
    text-decoration: none;
}

.contact-item a:hover {
    text-decoration: underline;
}

.seller-label {
    color:
    font-size: 0.9rem;
}

.seller-username {
    font-weight: 600;
    color:
    text-decoration: none;
}

.seller-username:hover {
    text-decoration: underline;
}

.seller-rating {
    color:
    font-size: 0.9rem;
}

.review-count {
    color:
    font-size: 0.85rem;
}

.product-description {
    margin-bottom: 16px;
}

.product-description h3 {
    font-size: 1rem;
    color:
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.product-description p {
    color:
    line-height: 1.6;
}

.product-date {
    color:
    margin-bottom: 20px;
}

.product-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}

.delete-form {
    display: inline;
}

.login-prompt {
    color:
    font-size: 0.9rem;
    margin: 0;
}

.back-link {
    margin-top: 10px;
}

@media (max-width: 768px) {
    .product-details-card {
        flex-direction: column;
    }

    .product-details-image {
        flex: none;
    }

    .product-main-image {
        max-height: 240px;
    }
}
</style>

<?php
require_once '../includes/footer.php';
?>
