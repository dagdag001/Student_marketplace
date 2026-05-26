<?php
/**
 * Campus Market - Header Component
 * 
 * Provides consistent navigation across all pages with conditional links
 * based on user authentication state and role.
 * 
 * Requirements: 23.1, 23.2, 23.3, 23.4, 23.5, 26.2
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - Campus Market' : 'Campus Market'; ?></title>
    <link rel="stylesheet" href="/market/assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="/market/index.php">Campus Market</a>
        </div>
        <ul class="nav-links">
            <li><a href="/market/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">Home</a></li>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Links for logged-in users -->
                <li><a href="/market/products/add.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'add.php' ? 'active' : ''; ?>">Sell Product</a></li>
                <li><a href="/market/messages/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], 'messages') !== false ? 'active' : ''; ?>">Messages</a></li>
                <li><a href="/market/orders/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], 'orders') !== false ? 'active' : ''; ?>">Orders</a></li>
                
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <!-- Admin link for admin users -->
                    <li><a href="/market/admin/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'admin') !== false ? 'active' : ''; ?>">Admin</a></li>
                <?php endif; ?>
                
                <li class="user-info">
                    <span class="username">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </li>
                <li><a href="/market/auth/logout.php" class="logout-link">Logout</a></li>
            <?php else: ?>
                <!-- Links for non-logged-in users -->
                <li><a href="/market/auth/login.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'login.php' ? 'active' : ''; ?>">Login</a></li>
                <li><a href="/market/auth/register.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'register.php' ? 'active' : ''; ?>">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <main class="container">
