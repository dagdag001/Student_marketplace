<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_check.php';

$error = '';
$success = '';

$seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$seller_id || !$order_id) {
    header('Location: ../orders/index.php');
    exit();
}

$stmt = $conn->prepare("SELECT o.id, o.buyer_id, o.seller_id, o.status, p.name as product_name, u.username as seller_name
                        FROM orders o
                        JOIN products p ON o.product_id = p.id
                        JOIN users u ON o.seller_id = u.id
                        WHERE o.id = ? AND o.buyer_id = ? AND o.seller_id = ? AND o.status = 'Completed'");
$stmt->bind_param("iii", $order_id, $_SESSION['user_id'], $seller_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    header('Location: ../orders/index.php');
    exit();
}

$stmt = $conn->prepare("SELECT id FROM reviews WHERE reviewer_id = ? AND reviewed_user_id = ? AND order_id = ?");
$stmt->bind_param("iii", $_SESSION['user_id'], $seller_id, $order_id);
$stmt->execute();
$existing_review = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing_review) {
    $error = 'You have already reviewed this seller for this order.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing_review) {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $review_text = isset($_POST['review_text']) ? sanitize_input($_POST['review_text']) : '';

    if ($rating < 1 || $rating > 5) {
        $error = 'Rating must be between 1 and 5 stars.';
    } elseif (empty($review_text)) {
        $error = 'Please provide a review comment.';
    } else {
        $stmt = $conn->prepare("INSERT INTO reviews (reviewer_id, reviewed_user_id, order_id, rating, review_text) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $_SESSION['user_id'], $seller_id, $order_id, $rating, $review_text);

        if ($stmt->execute()) {
            $success = 'Review submitted successfully!';
            header("refresh:2;url=../orders/index.php");
        } else {
            $error = 'Failed to submit review. Please try again.';
        }
        $stmt->close();
    }
}

include '../includes/header.php';
?>

<div class="container">
    <h1>Leave a Review</h1>

    <div class="review-info">
        <p><strong>Order:</strong> <?php echo htmlspecialchars($order['product_name']); ?></p>
        <p><strong>Seller:</strong> <?php echo htmlspecialchars($order['seller_name']); ?></p>
    </div>

    <?php if ($error): ?>
        <div class="error-message"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success-message"><?php echo $success; ?></div>
    <?php else: ?>
        <form method="POST" class="review-form">
            <div class="form-group">
                <label for="rating">Rating *</label>
                <div class="rating-input">
                    <input type="radio" name="rating" id="rating5" value="5" required>
                    <label for="rating5">⭐⭐⭐⭐⭐ (5 stars)</label>

                    <input type="radio" name="rating" id="rating4" value="4">
                    <label for="rating4">⭐⭐⭐⭐ (4 stars)</label>

                    <input type="radio" name="rating" id="rating3" value="3">
                    <label for="rating3">⭐⭐⭐ (3 stars)</label>

                    <input type="radio" name="rating" id="rating2" value="2">
                    <label for="rating2">⭐⭐ (2 stars)</label>

                    <input type="radio" name="rating" id="rating1" value="1">
                    <label for="rating1">⭐ (1 star)</label>
                </div>
            </div>

            <div class="form-group">
                <label for="review_text">Your Review *</label>
                <textarea name="review_text" id="review_text" rows="5" required placeholder="Share your experience with this seller..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Submit Review</button>
            <a href="../orders/index.php" class="btn btn-secondary">Cancel</a>
        </form>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
