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

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'];

    if ($user_id == $_SESSION['user_id']) {
        $error = 'You cannot modify your own account!';
    } else {
        if ($action === 'ban') {
            $stmt = $conn->prepare("UPDATE users SET status = 'banned' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $success = 'User has been banned successfully.';
            } else {
                $error = 'Failed to ban user. Please try again.';
            }
            $stmt->close();
        } elseif ($action === 'unban') {
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $success = 'User has been unbanned successfully.';
            } else {
                $error = 'Failed to unban user. Please try again.';
            }
            $stmt->close();
        } elseif ($action === 'delete') {
            $check_stmt = $conn->prepare("SELECT 
                (SELECT COUNT(*) FROM products WHERE user_id = ?) as product_count,
                (SELECT COUNT(*) FROM orders WHERE buyer_id = ? OR seller_id = ?) as order_count
            ");
            $check_stmt->bind_param("iii", $user_id, $user_id, $user_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result()->fetch_assoc();
            $check_stmt->close();

            if ($check_result['product_count'] > 0 || $check_result['order_count'] > 0) {
                $error = 'Cannot delete user with existing products or orders. Ban them instead.';
            } else {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    $success = 'User has been deleted successfully.';
                } else {
                    $error = 'Failed to delete user. Please try again.';
                }
                $stmt->close();
            }
        }
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';

$query = "SELECT id, username, email, role, status, created_at FROM users WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (username LIKE ? OR email LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($status_filter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($role_filter !== 'all') {
    $query .= " AND role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users_result = $stmt->get_result();
$stmt->close();

$stats_query = "SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN status = 'banned' THEN 1 ELSE 0 END) as banned_users,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
    SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as student_users
FROM users";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

include '../includes/header.php';
?>

<div class="admin-users">
    <div class="page-header">
        <div>
            <h1>User Management</h1>
            <p class="page-subtitle">Manage all registered users on the platform</p>
        </div>
        <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['active_users']; ?></div>
                <div class="stat-label">Active Users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['banned_users']; ?></div>
                <div class="stat-label">Banned Users</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <div class="stat-value"><?php echo $stats['student_users']; ?></div>
                <div class="stat-label">Students</div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="filters-section">
        <form method="GET" class="filters-form">
            <div class="search-box">
                <input 
                    type="text" 
                    name="search" 
                    placeholder="Search by username or email..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="search-input"
                >
                <button type="submit" class="search-btn">Search</button>
            </div>
            
            <div class="filter-group">
                <select name="status" class="filter-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="banned" <?php echo $status_filter === 'banned' ? 'selected' : ''; ?>>Banned</option>
                </select>

                <select name="role" class="filter-select">
                    <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                    <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>

                <button type="submit" class="btn btn-filter">Apply Filters</button>
                
                <?php if (!empty($search) || $status_filter !== 'all' || $role_filter !== 'all'): ?>
                    <a href="users.php" class="btn btn-clear">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="users-table-container">
        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users_result->num_rows === 0): ?>
                    <tr>
                        <td colspan="7" class="no-results">
                            <div class="no-results-content">
                                <p>No users found matching your criteria</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $user['id']; ?></strong></td>
                            <td>
                                <div class="user-info">
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge-you">You</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo strtolower($user['role']); ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="status-badge status-active">Active</span>
                                <?php else: ?>
                                    <span class="status-badge status-banned">Banned</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                    <span class="text-muted">—</span>
                                <?php else: ?>
                                    <div class="action-buttons">
                                        <?php if ($user['status'] === 'active'): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to ban @<?php echo htmlspecialchars($user['username']); ?>?');">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="ban">
                                                <button type="submit" class="btn-action btn-ban" title="Ban User">Ban</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="unban">
                                                <button type="submit" class="btn-action btn-unban" title="Unban User">Unban</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('WARNING: This will permanently delete @<?php echo htmlspecialchars($user['username']); ?> and all their data. This action cannot be undone!\n\nAre you absolutely sure?');">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn-action btn-delete" title="Delete User">Delete</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.admin-users {
    max-width: 1400px;
    margin: 0 auto;
    padding: 1rem;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e0e0e0;
}

.page-header h1 {
    font-size: 1.75rem;
    color: #2c3e50;
    margin: 0 0 0.25rem 0;
    font-weight: 600;
}

.page-subtitle {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin: 0;
}

.btn-secondary {
    padding: 0.6rem 1.25rem;
    background: #fff;
    color: #2c3e50;
    border: 1px solid #ddd;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.9rem;
    transition: all 0.2s ease;
}

.btn-secondary:hover {
    background: #f8f9fa;
    border-color: #bbb;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1.5rem;
    transition: border-color 0.2s ease;
}

.stat-card:hover {
    border-color: #3498db;
}

.stat-info {
    text-align: center;
}

.stat-value {
    font-size: 2rem;
    font-weight: 600;
    color: #2c3e50;
    line-height: 1;
}

.stat-label {
    font-size: 0.85rem;
    color: #7f8c8d;
    margin-top: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filters-section {
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.filters-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.search-box {
    display: flex;
    gap: 0.75rem;
}

.search-input {
    flex: 1;
    padding: 0.65rem 1rem;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 0.9rem;
    transition: border-color 0.2s ease;
}

.search-input:focus {
    outline: none;
    border-color: #3498db;
}

.search-btn {
    padding: 0.65rem 1.5rem;
    background: #2c3e50;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-weight: 500;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.2s ease;
}

.search-btn:hover {
    background: #1a252f;
}

.filter-group {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.filter-select {
    padding: 0.65rem 1rem;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 0.9rem;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.2s ease;
}

.filter-select:focus {
    outline: none;
    border-color: #3498db;
}

.btn-filter {
    padding: 0.65rem 1.5rem;
    background: #3498db;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-weight: 500;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.2s ease;
}

.btn-filter:hover {
    background: #2980b9;
}

.btn-clear {
    padding: 0.65rem 1.5rem;
    background: #fff;
    color: #7f8c8d;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-weight: 500;
    font-size: 0.9rem;
    text-decoration: none;
    display: inline-block;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-clear:hover {
    background: #f8f9fa;
    color: #2c3e50;
}

.users-table-container {
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    overflow: hidden;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
}

.users-table thead {
    background: #f8f9fa;
    border-bottom: 2px solid #e0e0e0;
}

.users-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #2c3e50;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
}

.users-table td {
    padding: 1rem;
    border-bottom: 1px solid #f0f0f0;
    color: #2c3e50;
    font-size: 0.9rem;
}

.users-table tbody tr:hover {
    background: #f8f9fa;
}

.users-table tbody tr:last-child td {
    border-bottom: none;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.badge-you {
    background: #e3f2fd;
    color: #1976d2;
    font-size: 0.7rem;
    padding: 2px 8px;
    border-radius: 4px;
    font-weight: 600;
}

.role-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.role-admin {
    background: #fff3e0;
    color: #e65100;
    border: 1px solid #ffcc80;
}

.role-student {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #a5d6a7;
}

.status-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.status-active {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #a5d6a7;
}

.status-banned {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ef9a9a;
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-action {
    padding: 0.45rem 0.9rem;
    border: 1px solid;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn-ban {
    background: #fff;
    color: #e74c3c;
    border-color: #e74c3c;
}

.btn-ban:hover {
    background: #e74c3c;
    color: #fff;
}

.btn-unban {
    background: #fff;
    color: #27ae60;
    border-color: #27ae60;
}

.btn-unban:hover {
    background: #27ae60;
    color: #fff;
}

.btn-delete {
    background: #fff;
    color: #95a5a6;
    border-color: #95a5a6;
}

.btn-delete:hover {
    background: #e74c3c;
    color: #fff;
    border-color: #e74c3c;
}

.text-muted {
    color: #95a5a6;
    font-style: italic;
}

.no-results {
    text-align: center;
    padding: 3rem 1rem;
}

.no-results-content p {
    color: #7f8c8d;
    font-size: 0.95rem;
    margin: 0;
}

.alert {
    padding: 1rem 1.25rem;
    border-radius: 6px;
    margin-bottom: 1.5rem;
    font-weight: 500;
    font-size: 0.9rem;
    border: 1px solid;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border-color: #a5d6a7;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-color: #ef9a9a;
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .search-box {
        flex-direction: column;
    }

    .filter-group {
        flex-direction: column;
    }

    .filter-select,
    .btn-filter,
    .btn-clear {
        width: 100%;
    }

    .users-table {
        font-size: 0.85rem;
    }

    .users-table th,
    .users-table td {
        padding: 0.75rem 0.5rem;
    }

    .action-buttons {
        flex-direction: column;
    }

    .btn-action {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
