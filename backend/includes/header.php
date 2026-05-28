<?php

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
    <link rel="stylesheet" href="/market/backend/assets/css/style.css">
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('campus-market-theme');
                var theme = stored === 'dark' || stored === 'light'
                    ? stored
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="/market/frontend/index.php">Campus Market</a>
        </div>
        <ul class="nav-links">
            <li><a href="/market/frontend/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">Home</a></li>

            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="/market/backend/products/add.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'add.php' ? 'active' : ''; ?>">Sell Product</a></li>
                <li>
                    <a href="/market/backend/messages/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], 'messages') !== false ? 'active' : ''; ?>">
                        Messages
                        <?php
                        require_once __DIR__ . '/../config/db.php';
                        $user_id = $_SESSION['user_id'];
                        $unread_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = FALSE");
                        if ($unread_stmt) {
                            mysqli_stmt_bind_param($unread_stmt, "i", $user_id);
                            mysqli_stmt_execute($unread_stmt);
                            $unread_result = mysqli_stmt_get_result($unread_stmt);
                            $unread_data = mysqli_fetch_assoc($unread_result);
                            $unread_count = $unread_data['unread_count'];
                            mysqli_stmt_close($unread_stmt);

                            if ($unread_count > 0) {
                                echo '<span class="badge">' . $unread_count . '</span>';
                            }
                        }
                        ?>
                    </a>
                </li>
                <li>
                    <a href="/market/backend/orders/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], 'orders') !== false ? 'active' : ''; ?>">
                        Orders
                        <?php
                        $new_orders_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as new_count FROM orders WHERE seller_id = ? AND seller_viewed = FALSE");
                        if ($new_orders_stmt) {
                            mysqli_stmt_bind_param($new_orders_stmt, "i", $user_id);
                            mysqli_stmt_execute($new_orders_stmt);
                            $new_orders_result = mysqli_stmt_get_result($new_orders_stmt);
                            $new_orders_data = mysqli_fetch_assoc($new_orders_result);
                            $new_orders_count = $new_orders_data['new_count'];
                            mysqli_stmt_close($new_orders_stmt);

                            if ($new_orders_count > 0) {
                                echo '<span class="badge">' . $new_orders_count . '</span>';
                            }
                        }
                        ?>
                    </a>
                </li>
                <li>
                    <a href="/market/backend/offers/my_offers.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'offers') !== false ? 'active' : ''; ?>">
                        Offers
                        <?php
                        $pending_offers_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as pending_count FROM offers WHERE seller_id = ? AND status = 'pending'");
                        if ($pending_offers_stmt) {
                            mysqli_stmt_bind_param($pending_offers_stmt, "i", $user_id);
                            mysqli_stmt_execute($pending_offers_stmt);
                            $pending_offers_result = mysqli_stmt_get_result($pending_offers_stmt);
                            $pending_offers_data = mysqli_fetch_assoc($pending_offers_result);
                            $pending_offers_count = $pending_offers_data['pending_count'];
                            mysqli_stmt_close($pending_offers_stmt);

                            if ($pending_offers_count > 0) {
                                echo '<span class="badge">' . $pending_offers_count . '</span>';
                            }
                        }
                        ?>
                    </a>
                </li>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li><a href="/market/backend/admin/index.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'admin') !== false ? 'active' : ''; ?>">Admin</a></li>
                <?php endif; ?>

                <li class="nav-action">
                    <button
                        type="button"
                        class="theme-toggle"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Toggle dark mode"
                        title="Toggle dark mode"
                    >☾</button>
                </li>

                <li class="user-info">
                    <span class="username">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </li>
                <li><a href="/market/backend/auth/logout.php" class="logout-link">Logout</a></li>
            <?php else: ?>
                <li><a href="/market/backend/auth/login.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'login.php' ? 'active' : ''; ?>">Login</a></li>
                <li><a href="/market/backend/auth/register.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'register.php' ? 'active' : ''; ?>">Register</a></li>
                <li class="nav-action">
                    <button
                        type="button"
                        class="theme-toggle"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Toggle dark mode"
                        title="Toggle dark mode"
                    >☾</button>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

    <main class="container">
