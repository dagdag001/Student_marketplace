<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Get all users with their review stats
$sql = "SELECT 
            u.id,
            u.username,
            u.email,
            u.created_at,
            COUNT(DISTINCT p.id) as product_count,
            AVG(r.rating) as avg_rating,
            COUNT(r.id) as review_count
        FROM users u
        LEFT JOIN products p ON u.id = p.user_id
        LEFT JOIN reviews r ON u.id = r.reviewed_user_id
        WHERE u.role = 'student'
        GROUP BY u.id
        ORDER BY avg_rating DESC, review_count DESC";

$result = $conn->query($sql);
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

include '../includes/header.php';
?>

<style>
.browse-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
}

.page-header {
    text-align: center;
    margin-bottom: 40px;
}

.page-header h1 {
    color: #333;
    font-size: 2rem;
    margin-bottom: 10px;
}

.page-header p {
    color: #666;
    font-size: 1.1rem;
}

.users-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.user-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

.user-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.user-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 15px;
}

.user-avatar {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: bold;
}

.user-info {
    flex: 1;
    margin-left: 15px;
}

.user-name {
    font-size: 1.2rem;
    font-weight: bold;
    color: #333;
    margin: 0;
}

.user-email {
    font-size: 0.85rem;
    color: #666;
    margin: 5px 0 0 0;
}

.rating-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin: 15px 0;
    text-align: center;
}

.rating-stars {
    font-size: 1.5rem;
    color: #ffc107;
    margin-bottom: 5px;
}

.rating-text {
    font-size: 1.1rem;
    font-weight: bold;
    color: #333;
    margin: 5px 0;
}

.rating-count {
    font-size: 0.9rem;
    color: #666;
}

.no-rating {
    color: #999;
    font-style: italic;
}

.user-stats {
    display: flex;
    justify-content: space-around;
    margin: 15px 0;
    padding: 10px 0;
    border-top: 1px solid #eee;
    border-bottom: 1px solid #eee;
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.3rem;
    font-weight: bold;
    color: #667eea;
}

.stat-label {
    display: block;
    font-size: 0.8rem;
    color: #666;
    margin-top: 5px;
}

.user-actions {
    display: flex;
    gap: 10px;
}

.btn {
    flex: 1;
    padding: 10px;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    cursor: pointer;
    text-decoration: none;
    text-align: center;
    transition: opacity 0.2s;
}

.btn:hover {
    opacity: 0.8;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.member-since {
    font-size: 0.8rem;
    color: #999;
    text-align: center;
    margin-top: 10px;
}

.no-users {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.no-users h2 {
    color: #666;
    margin-bottom: 10px;
}
</style>

<div class="browse-container">
    <div class="page-header">
        <h1>⭐ Browse User Reviews & Ratings</h1>
        <p>See what buyers are saying about sellers in our marketplace</p>
    </div>

    <?php if (empty($users)): ?>
        <div class="no-users">
            <h2>No users found</h2>
            <p>Be the first to join and start selling!</p>
        </div>
    <?php else: ?>
        <div class="users-grid">
            <?php foreach ($users as $user): ?>
                <div class="user-card">
                    <div class="user-header">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <h3 class="user-name">@<?php echo htmlspecialchars($user['username']); ?></h3>
                            <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                    </div>

                    <div class="rating-section">
                        <?php if ($user['review_count'] > 0): ?>
                            <div class="rating-stars">
                                <?php 
                                $avg = round($user['avg_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $avg ? '⭐' : '☆';
                                }
                                ?>
                            </div>
                            <div class="rating-text">
                                <?php echo number_format($user['avg_rating'], 1); ?> / 5.0
                            </div>
                            <div class="rating-count">
                                <?php echo $user['review_count']; ?> review<?php echo $user['review_count'] != 1 ? 's' : ''; ?>
                            </div>
                        <?php else: ?>
                            <div class="no-rating">
                                No reviews yet
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="user-stats">
                        <div class="stat-item">
                            <span class="stat-value"><?php echo $user['product_count']; ?></span>
                            <span class="stat-label">Products</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?php echo $user['review_count']; ?></span>
                            <span class="stat-label">Reviews</span>
                        </div>
                    </div>

                    <div class="user-actions">
                        <a href="view.php?user_id=<?php echo $user['id']; ?>" class="btn btn-primary">
                            View Profile
                        </a>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $user['id']): ?>
                            <a href="/market/backend/messages/chat.php?user_id=<?php echo $user['id']; ?>" class="btn btn-secondary">
                                Chat
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="member-since">
                        Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
