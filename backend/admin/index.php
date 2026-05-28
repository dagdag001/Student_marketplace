<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_check.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ../index.php');
    exit();
}

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
$stmt->execute();
$total_users = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products");
$stmt->execute();
$total_products = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders");
$stmt->execute();
$total_orders = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE status = 'Pending'");
$stmt->execute();
$pending_orders = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE status = 'Active'");
$stmt->execute();
$active_users = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE status = 'Banned'");
$stmt->execute();
$banned_users = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

include '../includes/header.php';
?>

<div class="admin-dashboard">
    <h1>Admin Dashboard</h1>

    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3>Total Users</h3>
                <p class="stat-number"><?php echo $total_users; ?></p>
                <p class="stat-detail">
                    <span class="stat-active"><?php echo $active_users; ?> Active</span> |
                    <span class="stat-banned"><?php echo $banned_users; ?> Banned</span>
                </p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-content">
                <h3>Total Products</h3>
                <p class="stat-number"><?php echo $total_products; ?></p>
                <p class="stat-detail">Listed on marketplace</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🛒</div>
            <div class="stat-content">
                <h3>Total Orders</h3>
                <p class="stat-number"><?php echo $total_orders; ?></p>
                <p class="stat-detail">
                    <span class="stat-pending"><?php echo $pending_orders; ?> Pending</span>
                </p>
            </div>
        </div>
    </div>

    <div class="admin-actions">
        <h2>Management</h2>
        <div class="action-cards">
            <a href="users.php" class="action-card">
                <div class="action-icon">👤</div>
                <h3>Manage Users</h3>
                <p>View, ban, or unban users</p>
            </a>

            <a href="products.php" class="action-card">
                <div class="action-icon">📦</div>
                <h3>Manage Products</h3>
                <p>View and delete products</p>
            </a>
        </div>
    </div>
</div>

<style>
.admin-dashboard {
    max-width: 1200px;
    margin: 0 auto;
}

.admin-dashboard h1 {
    font-size: 2rem;
    color:
    margin-bottom: 2rem;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.stat-card {
    background:
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

.stat-icon {
    font-size: 3rem;
}

.stat-content h3 {
    font-size: 0.9rem;
    color:
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    color:
    margin: 0;
}

.stat-detail {
    font-size: 0.85rem;
    color:
    margin-top: 0.5rem;
}

.stat-active {
    color:
    font-weight: 600;
}

.stat-banned {
    color:
    font-weight: 600;
}

.stat-pending {
    color:
    font-weight: 600;
}

.admin-actions h2 {
    font-size: 1.5rem;
    color:
    margin-bottom: 1.5rem;
}

.action-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.action-card {
    background:
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    padding: 2rem;
    text-align: center;
    text-decoration: none;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.action-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

.action-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.action-card h3 {
    font-size: 1.2rem;
    color:
    margin-bottom: 0.5rem;
}

.action-card p {
    color:
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .dashboard-stats {
        grid-template-columns: 1fr;
    }

    .action-cards {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
