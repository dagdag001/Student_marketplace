<?php

require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_check.php';

$user_id = (int) $_SESSION['user_id'];

$mark_viewed_stmt = mysqli_prepare($conn, "UPDATE orders SET seller_viewed = TRUE WHERE seller_id = ? AND seller_viewed = FALSE");
if ($mark_viewed_stmt) {
    mysqli_stmt_bind_param($mark_viewed_stmt, "i", $user_id);
    mysqli_stmt_execute($mark_viewed_stmt);
    mysqli_stmt_close($mark_viewed_stmt);
}

$incoming_stmt = mysqli_prepare($conn, "
    SELECT
        o.id,
        o.status,
        o.created_at,
        o.updated_at,
        p.id   AS product_id,
        p.name AS product_name,
        p.price,
        p.image,
        b.id       AS buyer_id,
        b.username AS buyer_username
    FROM orders o
    JOIN products p ON o.product_id = p.id
    JOIN users    b ON o.buyer_id   = b.id
    WHERE o.seller_id = ?
    ORDER BY o.created_at DESC
");

if (!$incoming_stmt) {
    $incoming_orders = [];
} else {
    mysqli_stmt_bind_param($incoming_stmt, "i", $user_id);
    mysqli_stmt_execute($incoming_stmt);
    $incoming_result = mysqli_stmt_get_result($incoming_stmt);
    $incoming_orders = [];
    while ($row = mysqli_fetch_assoc($incoming_result)) {
        $incoming_orders[] = $row;
    }
    mysqli_stmt_close($incoming_stmt);
}

$outgoing_stmt = mysqli_prepare($conn, "
    SELECT
        o.id,
        o.status,
        o.created_at,
        o.updated_at,
        p.id   AS product_id,
        p.name AS product_name,
        p.price,
        p.image,
        s.id       AS seller_id,
        s.username AS seller_username
    FROM orders o
    JOIN products p ON o.product_id = p.id
    JOIN users    s ON o.seller_id  = s.id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
");

if (!$outgoing_stmt) {
    $outgoing_orders = [];
} else {
    mysqli_stmt_bind_param($outgoing_stmt, "i", $user_id);
    mysqli_stmt_execute($outgoing_stmt);
    $outgoing_result = mysqli_stmt_get_result($outgoing_stmt);
    $outgoing_orders = [];
    while ($row = mysqli_fetch_assoc($outgoing_result)) {
        $outgoing_orders[] = $row;
    }
    mysqli_stmt_close($outgoing_stmt);
}

$page_title = "My Orders";
require_once '../includes/header.php';
?>

<div class="orders-page">

    <h1 class="orders-page-title">My Orders</h1>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <section class="orders-section">
        <h2 class="orders-section-title">
            Incoming Requests
            <span class="orders-count"><?php echo count($incoming_orders); ?></span>
        </h2>

        <?php if (empty($incoming_orders)): ?>
            <div class="orders-empty">
                <p>No incoming purchase requests yet.</p>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($incoming_orders as $order): ?>
                    <div class="order-card">

                        <div class="order-card-image">
                            <?php if (!empty($order['image'])): ?>
                                <img
                                    src="/market/uploads/products/<?php echo htmlspecialchars($order['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($order['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                >
                            <?php else: ?>
                                <div class="order-card-image-placeholder">No Image</div>
                            <?php endif; ?>
                        </div>

                        <div class="order-card-body">
                            <div class="order-card-header">
                                <a
                                    href="/market/backend/products/details.php?id=<?php echo (int) $order['product_id']; ?>"
                                    class="order-product-link"
                                >
                                    <?php echo htmlspecialchars($order['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                                <?php echo render_status_badge($order['status']); ?>
                            </div>

                            <p class="order-meta">
                                <span class="order-meta-label">Price:</span>
                                <?php echo number_format((float) $order['price'], 2); ?> Birr
                            </p>
                            <p class="order-meta">
                                <span class="order-meta-label">Buyer:</span>
                                @<?php echo htmlspecialchars($order['buyer_username'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <p class="order-meta">
                                <span class="order-meta-label">Requested:</span>
                                <?php echo htmlspecialchars(date('M j, Y', strtotime($order['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>

                        <div class="order-card-actions">
                            <?php if ($order['status'] === 'Pending'): ?>
                                <form action="/market/backend/orders/update_status.php" method="POST" class="order-action-form">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-action btn-accept">Accept</button>
                                </form>
                                <form action="/market/backend/orders/update_status.php" method="POST" class="order-action-form">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button
                                        type="submit"
                                        class="btn btn-action btn-reject"
                                        onclick="return confirm('Are you sure you want to reject this request?');"
                                    >Reject</button>
                                </form>

                            <?php elseif ($order['status'] === 'Accepted'): ?>
                                <form action="/market/backend/orders/update_status.php" method="POST" class="order-action-form">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button
                                        type="submit"
                                        class="btn btn-action btn-complete"
                                        onclick="return confirm('Mark this order as completed?');"
                                    >Complete</button>
                                </form>
                            <?php endif; ?>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="orders-section">
        <h2 class="orders-section-title">
            Outgoing Requests
            <span class="orders-count"><?php echo count($outgoing_orders); ?></span>
        </h2>

        <?php if (empty($outgoing_orders)): ?>
            <div class="orders-empty">
                <p>You haven't sent any purchase requests yet.
                    <a href="/market/frontend/index.php">Browse products</a> to get started.
                </p>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($outgoing_orders as $order): ?>
                    <div class="order-card">

                        <div class="order-card-image">
                            <?php if (!empty($order['image'])): ?>
                                <img
                                    src="/market/uploads/products/<?php echo htmlspecialchars($order['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($order['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                >
                            <?php else: ?>
                                <div class="order-card-image-placeholder">No Image</div>
                            <?php endif; ?>
                        </div>

                        <div class="order-card-body">
                            <div class="order-card-header">
                                <a
                                    href="/market/backend/products/details.php?id=<?php echo (int) $order['product_id']; ?>"
                                    class="order-product-link"
                                >
                                    <?php echo htmlspecialchars($order['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                                <?php echo render_status_badge($order['status']); ?>
                            </div>

                            <p class="order-meta">
                                <span class="order-meta-label">Price:</span>
                                <?php echo number_format((float) $order['price'], 2); ?> Birr
                            </p>
                            <p class="order-meta">
                                <span class="order-meta-label">Seller:</span>
                                @<?php echo htmlspecialchars($order['seller_username'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <p class="order-meta">
                                <span class="order-meta-label">Requested:</span>
                                <?php echo htmlspecialchars(date('M j, Y', strtotime($order['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>

                        <div class="order-card-actions">
                            <?php if ($order['status'] === 'Completed'): ?>
                                <a
                                    href="/market/backend/reviews/add.php?seller_id=<?php echo (int) $order['seller_id']; ?>&order_id=<?php echo (int) $order['id']; ?>"
                                    class="btn btn-action btn-review"
                                >Leave Review</a>
                            <?php endif; ?>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php
function render_status_badge(string $status): string {
    $colors = [
        'Pending'   => ['bg' => '#FFA500', 'text' => '#FFFFFF'],
        'Accepted'  => ['bg' => '#4CAF50', 'text' => '#FFFFFF'],
        'Rejected'  => ['bg' => '#F44336', 'text' => '#FFFFFF'],
        'Completed' => ['bg' => '#2196F3', 'text' => '#FFFFFF']
    ];

    $safe_status = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
    $bg   = isset($colors[$status]) ? $colors[$status]['bg']   : '#999999';
    $text = isset($colors[$status]) ? $colors[$status]['text'] : '#FFFFFF';

    return '<span class="status-badge" style="background:' . $bg . ';color:' . $text . ';">'
         . $safe_status
         . '</span>';
}
?>

<style>
.orders-page {
    max-width: 900px;
    margin: 0 auto;
}

.orders-page-title {
    font-size: 1.8rem;
    color:
    margin-bottom: 1.5rem;
}

.orders-section {
    margin-bottom: 2.5rem;
}

.orders-section-title {
    font-size: 1.2rem;
    color:
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.orders-count {
    background:
    color:
    font-size: 0.8rem;
    font-weight: 700;
    border-radius: 12px;
    padding: 2px 8px;
    min-width: 24px;
    text-align: center;
}

.orders-empty {
    background:
    border-radius: 8px;
    padding: 2rem;
    text-align: center;
    color:
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
}

.orders-empty a {
    color:
    text-decoration: underline;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.order-card {
    background:
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.25rem;
    transition: box-shadow 0.2s ease;
}

.order-card:hover {
    box-shadow: 0 4px 14px rgba(0,0,0,0.11);
}

.order-card-image {
    flex-shrink: 0;
    width: 80px;
    height: 80px;
}

.order-card-image img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
}

.order-card-image-placeholder {
    width: 80px;
    height: 80px;
    background:
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    color:
}

.order-card-body {
    flex: 1;
    min-width: 0;
}

.order-card-header {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
    margin-bottom: 0.4rem;
}

.order-product-link {
    font-size: 1rem;
    font-weight: 600;
    color:
    text-decoration: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 260px;
}

.order-product-link:hover {
    color:
    text-decoration: underline;
}

.order-meta {
    font-size: 0.85rem;
    color:
    margin: 0;
    line-height: 1.6;
}

.order-meta-label {
    font-weight: 600;
    color:
}

.status-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    white-space: nowrap;
}

.order-card-actions {
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    align-items: flex-end;
}

.order-action-form {
    margin: 0;
}

.btn-action {
    padding: 0.45rem 1rem;
    font-size: 0.85rem;
    font-weight: 600;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    transition: opacity 0.2s ease, transform 0.1s ease;
    min-width: 90px;
}

.btn-action:hover {
    opacity: 0.88;
    transform: translateY(-1px);
}

.btn-accept {
    background-color:
    color:
}

.btn-reject {
    background-color:
    color:
}

.btn-complete {
    background-color:
    color:
}

.btn-review {
    background-color:
    color:
}

@media (max-width: 600px) {
    .order-card {
        flex-wrap: wrap;
    }

    .order-card-image {
        width: 60px;
        height: 60px;
    }

    .order-card-image img,
    .order-card-image-placeholder {
        width: 60px;
        height: 60px;
    }

    .order-card-actions {
        width: 100%;
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: flex-start;
    }

    .btn-action {
        min-width: 80px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
