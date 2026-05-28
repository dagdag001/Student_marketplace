<?php

require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$page_title = 'My Offers';
$user_id = $_SESSION['user_id'];

$sent_stmt = mysqli_prepare($conn, "
    SELECT o.*, p.name as product_name, p.image, p.price as listed_price,
           u.username as seller_username
    FROM offers o
    JOIN products p ON o.product_id = p.id
    JOIN users u ON o.seller_id = u.id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
");
mysqli_stmt_bind_param($sent_stmt, "i", $user_id);
mysqli_stmt_execute($sent_stmt);
$sent_result = mysqli_stmt_get_result($sent_stmt);
$sent_offers = mysqli_fetch_all($sent_result, MYSQLI_ASSOC);
mysqli_stmt_close($sent_stmt);

$received_stmt = mysqli_prepare($conn, "
    SELECT o.*, p.name as product_name, p.image, p.price as listed_price,
           u.username as buyer_username
    FROM offers o
    JOIN products p ON o.product_id = p.id
    JOIN users u ON o.buyer_id = u.id
    WHERE o.seller_id = ?
    ORDER BY o.created_at DESC
");
mysqli_stmt_bind_param($received_stmt, "i", $user_id);
mysqli_stmt_execute($received_stmt);
$received_result = mysqli_stmt_get_result($received_stmt);
$received_offers = mysqli_fetch_all($received_result, MYSQLI_ASSOC);
mysqli_stmt_close($received_stmt);

require_once '../includes/header.php';
?>

<div class="offers-container">
    <h1>My Offers</h1>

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

    <section class="offers-section">
        <h2>Offers I've Made</h2>

        <?php if (empty($sent_offers)): ?>
            <p class="no-offers">You haven't made any offers yet.</p>
        <?php else: ?>
            <div class="offers-grid">
                <?php foreach ($sent_offers as $offer): ?>
                    <div class="offer-card">
                        <div class="offer-header">
                            <span class="offer-status status-<?php echo $offer['status']; ?>">
                                <?php echo ucfirst($offer['status']); ?>
                            </span>
                            <span class="offer-date"><?php echo date('M j, Y', strtotime($offer['created_at'])); ?></span>
                        </div>

                        <h3><?php echo htmlspecialchars($offer['product_name']); ?></h3>
                        <p><strong>Seller:</strong> @<?php echo htmlspecialchars($offer['seller_username']); ?></p>
                        <p><strong>Listed Price:</strong> <?php echo number_format($offer['listed_price'], 2); ?> Birr</p>
                        <p><strong>Your Offer:</strong> <?php echo number_format($offer['offered_price'], 2); ?> Birr × <?php echo $offer['quantity']; ?></p>

                        <?php if ($offer['message']): ?>
                            <p class="offer-message"><em>"<?php echo htmlspecialchars($offer['message']); ?>"</em></p>
                        <?php endif; ?>

                        <?php if ($offer['status'] === 'countered' && $offer['counter_price']): ?>
                            <div class="counter-offer">
                                <p><strong>Counter Offer:</strong> <?php echo number_format($offer['counter_price'], 2); ?> Birr</p>
                                <?php if ($offer['counter_message']): ?>
                                    <p><em>"<?php echo htmlspecialchars($offer['counter_message']); ?>"</em></p>
                                <?php endif; ?>
                                <form method="POST" action="/market/backend/offers/respond_counter.php" style="display: inline;">
                                    <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                                    <button type="submit" name="action" value="accept_counter" class="btn btn-sm btn-primary">Accept Counter</button>
                                    <button type="submit" name="action" value="decline_counter" class="btn btn-sm btn-secondary">Decline</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="offers-section">
        <h2>Offers on My Products</h2>

        <?php if (empty($received_offers)): ?>
            <p class="no-offers">You haven't received any offers yet.</p>
        <?php else: ?>
            <div class="offers-grid">
                <?php foreach ($received_offers as $offer): ?>
                    <div class="offer-card">
                        <div class="offer-header">
                            <span class="offer-status status-<?php echo $offer['status']; ?>">
                                <?php echo ucfirst($offer['status']); ?>
                            </span>
                            <span class="offer-date"><?php echo date('M j, Y', strtotime($offer['created_at'])); ?></span>
                        </div>

                        <h3><?php echo htmlspecialchars($offer['product_name']); ?></h3>
                        <p><strong>Buyer:</strong> @<?php echo htmlspecialchars($offer['buyer_username']); ?></p>
                        <p><strong>Listed Price:</strong> <?php echo number_format($offer['listed_price'], 2); ?> Birr</p>
                        <p><strong>Offer:</strong> <?php echo number_format($offer['offered_price'], 2); ?> Birr × <?php echo $offer['quantity']; ?></p>

                        <?php if ($offer['message']): ?>
                            <p class="offer-message"><em>"<?php echo htmlspecialchars($offer['message']); ?>"</em></p>
                        <?php endif; ?>

                        <?php if ($offer['status'] === 'pending'): ?>
                            <div class="offer-actions">
                                <form method="POST" action="/market/backend/offers/respond_offer.php" style="display: inline;">
                                    <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                                    <button type="submit" name="action" value="accept" class="btn btn-sm btn-primary">Accept</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                                    <button type="button" onclick="showCounterForm(<?php echo $offer['id']; ?>)" class="btn btn-sm btn-secondary">Counter</button>
                                </form>

                                <div id="counter-form-<?php echo $offer['id']; ?>" class="counter-form" style="display: none; margin-top: 1rem;">
                                    <form method="POST" action="/market/backend/offers/respond_offer.php">
                                        <input type="hidden" name="offer_id" value="<?php echo $offer['id']; ?>">
                                        <input type="hidden" name="action" value="counter">
                                        <div class="form-group">
                                            <label>Counter Price:</label>
                                            <input type="number" name="counter_price" step="0.01" min="0.01" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Message:</label>
                                            <textarea name="counter_message" rows="2"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary">Send Counter</button>
                                        <button type="button" onclick="hideCounterForm(<?php echo $offer['id']; ?>)" class="btn btn-sm btn-secondary">Cancel</button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<style>
.offers-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
}

.offers-section {
    margin-bottom: 3rem;
}

.offers-section h2 {
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    color:
}

.offers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
}

.offer-card {
    background:
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.offer-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.offer-status {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-pending {
    background:
    color:
}

.status-accepted {
    background:
    color:
}

.status-rejected {
    background:
    color:
}

.status-countered {
    background:
    color:
}

.offer-date {
    font-size: 0.85rem;
    color:
}

.offer-card h3 {
    font-size: 1.1rem;
    margin: 0 0 0.5rem 0;
    color:
}

.offer-card p {
    margin: 0.25rem 0;
    font-size: 0.9rem;
    color:
}

.offer-message {
    background:
    padding: 0.75rem;
    border-radius: 6px;
    margin-top: 0.75rem;
    font-style: italic;
}

.counter-offer {
    background:
    padding: 1rem;
    border-radius: 6px;
    margin-top: 1rem;
}

.offer-actions {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid
}

.no-offers {
    text-align: center;
    padding: 2rem;
    color:
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.85rem;
}

.btn-danger {
    background:
    color: white;
}

.btn-danger:hover {
    background:
}
</style>

<script>
function showCounterForm(offerId) {
    document.getElementById('counter-form-' + offerId).style.display = 'block';
}

function hideCounterForm(offerId) {
    document.getElementById('counter-form-' + offerId).style.display = 'none';
}
</script>

<?php require_once '../includes/footer.php'; ?>
