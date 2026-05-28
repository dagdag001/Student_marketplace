<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if (!$user_id) {
    header('Location: ../index.php');
    exit();
}

$stmt = $conn->prepare("SELECT id, username, email, phone, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: ../index.php');
    exit();
}

$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews WHERE reviewed_user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$rating_data = $result->fetch_assoc();
$stmt->close();

$avg_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : 'N/A';
$review_count = $rating_data['review_count'];

$stmt = $conn->prepare("SELECT r.rating, r.review_text, r.created_at, u.username as reviewer_name
                        FROM reviews r
                        JOIN users u ON r.reviewer_id = u.id
                        WHERE r.reviewed_user_id = ?
                        ORDER BY r.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reviews_result = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("SELECT p.id, p.name, p.price, p.category, p.image, p.created_at
                        FROM products p
                        WHERE p.user_id = ?
                        ORDER BY p.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$products_result = $stmt->get_result();
$stmt->close();

include '../includes/header.php';
?>

<div class="container">
    <div class="user-profile">
        <h1><?php echo htmlspecialchars($user['username']); ?>'s Profile</h1>

        <div class="profile-stats">
            <div class="stat-item">
                <span class="stat-label">Average Rating:</span>
                <span class="stat-value"><?php echo $avg_rating; ?> ⭐</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total Reviews:</span>
                <span class="stat-value"><?php echo $review_count; ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Member Since:</span>
                <span class="stat-value"><?php echo date('M Y', strtotime($user['created_at'])); ?></span>
            </div>
        </div>

        <div class="contact-info">
            <h3>Contact Information</h3>
            <?php if (!empty($user['phone'])): ?>
                <p class="contact-item">
                    <strong>📞 Phone:</strong> 
                    <a href="tel:<?php echo htmlspecialchars($user['phone']); ?>"><?php echo htmlspecialchars($user['phone']); ?></a>
                </p>
            <?php else: ?>
                <p class="contact-item">
                    <strong>📞 Phone:</strong> Not provided
                </p>
            <?php endif; ?>
            <p class="contact-item">
                <strong>📧 Email:</strong> 
                <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>"><?php echo htmlspecialchars($user['email']); ?></a>
            </p>
        </div>

        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $user_id): ?>
            <a href="/market/backend/messages/chat.php?user_id=<?php echo $user_id; ?>" class="btn btn-primary">Chat with <?php echo htmlspecialchars($user['username']); ?></a>
        <?php endif; ?>
    </div>

    <div class="reviews-section">
        <h2>Reviews (<?php echo $review_count; ?>)</h2>

        <?php if ($review_count == 0): ?>
            <p class="no-reviews">No reviews yet.</p>
        <?php else: ?>
            <div class="reviews-list">
                <?php while ($review = $reviews_result->fetch_assoc()): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <span class="reviewer-name"><?php echo htmlspecialchars($review['reviewer_name']); ?></span>
                            <span class="review-rating">
                                <?php 
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $review['rating'] ? '⭐' : '☆';
                                }
                                ?>
                                (<?php echo $review['rating']; ?>/5)
                            </span>
                        </div>
                        <p class="review-text"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                        <span class="review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="products-section">
        <h2><?php echo htmlspecialchars($user['username']); ?>'s Products</h2>

        <?php if ($products_result->num_rows == 0): ?>
            <p class="no-products">No products listed yet.</p>
        <?php else: ?>
            <div class="products-grid">
                <?php while ($product = $products_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <a href="../products/details.php?id=<?php echo $product['id']; ?>">
                            <?php if ($product['image']): ?>
                                <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <img src="../assets/images/placeholder.png" alt="No image">
                            <?php endif; ?>
                        </a>
                        <div class="product-info">
                            <h3><a href="../products/details.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                            <p class="product-price"><?php echo number_format($product['price'], 2); ?> Birr</p>
                            <p class="product-category"><?php echo htmlspecialchars($product['category']); ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
