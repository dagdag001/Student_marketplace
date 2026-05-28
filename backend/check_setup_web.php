<?php
/**
 * Campus Market - Web-Based Setup Verification Script
 * 
 * This script checks if your WAMP environment is properly configured
 * to run the Campus Market application.
 * 
 * Access via: http://localhost/market/check_setup_web.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Market - Setup Verification</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color:
        }
        h1 {
            color:
            border-bottom: 3px solid
            padding-bottom: 10px;
        }
        h2 {
            color:
            margin-top: 30px;
        }
        .check {
            background: white;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            border-left: 5px solid
        }
        .check.pass {
            border-left-color:
            background-color:
        }
        .check.fail {
            border-left-color:
            background-color:
        }
        .check.warn {
            border-left-color:
            background-color:
        }
        .check.info {
            border-left-color:
            background-color:
        }
        .icon {
            font-size: 20px;
            font-weight: bold;
            margin-right: 10px;
        }
        .pass .icon { color:
        .fail .icon { color:
        .warn .icon { color:
        .info .icon { color:
        .summary {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
            border: 2px solid
        }
        .summary.fail {
            border-color:
        }
        code {
            background:
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background:
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .button:hover {
            background:
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        table td {
            padding: 8px;
            border-bottom: 1px solid
        }
        table td:first-child {
            font-weight: bold;
            width: 200px;
        }
    </style>
</head>
<body>
    <h1>🔍 Campus Market - Setup Verification</h1>
    <p><strong>Running on WAMP Server</strong></p>

<?php
$all_good = true;
$issues = [];

echo "<h2>1. PHP Version Check</h2>";
$php_version = phpversion();
echo "<div class='check pass'>";
echo "<span class='icon'>✓</span>";
echo "<strong>PHP Version:</strong> $php_version";
if (version_compare($php_version, '7.0.0', '>=')) {
    echo " (Compatible)";
} else {
    echo " (Requires 7.0+)";
    $all_good = false;
}
echo "</div>";

echo "<h2>2. MySQLi Extension Check</h2>";
if (extension_loaded('mysqli')) {
    echo "<div class='check pass'>";
    echo "<span class='icon'>✓</span>";
    echo "<strong>MySQLi Extension:</strong> Loaded and ready!";
    echo "</div>";
} else {
    echo "<div class='check fail'>";
    echo "<span class='icon'>✗</span>";
    echo "<strong>MySQLi Extension:</strong> NOT loaded<br>";
    echo "<strong>Fix:</strong> In WAMP, left-click the WAMP icon → PHP → PHP Extensions → Check 'mysqli'";
    echo "</div>";
    $all_good = false;
    $issues[] = "Enable mysqli extension in WAMP";
}

echo "<h2>3. Recommended Extensions</h2>";
$extensions = [
    'gd' => 'Image processing (for product images)',
    'fileinfo' => 'File type detection (for upload security)',
    'mbstring' => 'Multi-byte string handling'
];

foreach ($extensions as $ext => $description) {
    if (extension_loaded($ext)) {
        echo "<div class='check pass'>";
        echo "<span class='icon'>✓</span>";
        echo "<strong>$ext:</strong> Loaded - $description";
        echo "</div>";
    } else {
        echo "<div class='check warn'>";
        echo "<span class='icon'>⚠</span>";
        echo "<strong>$ext:</strong> Not loaded - $description (recommended but not required)";
        echo "</div>";
    }
}

echo "<h2>4. Database Connection Check</h2>";
if (extension_loaded('mysqli')) {
    if (file_exists(__DIR__ . '/config/db.php')) {
        require_once __DIR__ . '/config/db.php';

        if ($conn && !mysqli_connect_errno()) {
            echo "<div class='check pass'>";
            echo "<span class='icon'>✓</span>";
            echo "<strong>Database Connection:</strong> Successful<br>";
            echo "<table>";
            echo "<tr><td>Host:</td><td>" . DB_HOST . "</td></tr>";
            echo "<tr><td>Database:</td><td>" . DB_NAME . "</td></tr>";
            echo "<tr><td>User:</td><td>" . DB_USER . "</td></tr>";
            echo "</table>";
            echo "</div>";

            echo "<h2>5. Database Tables Check</h2>";
            $tables = ['users', 'products', 'messages', 'orders', 'reviews'];
            $missing_tables = [];

            foreach ($tables as $table) {
                $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
                if ($result && mysqli_num_rows($result) > 0) {
                    $count_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM $table");
                    $count = mysqli_fetch_assoc($count_result)['count'];

                    echo "<div class='check pass'>";
                    echo "<span class='icon'>✓</span>";
                    echo "<strong>Table '$table':</strong> Exists ($count records)";
                    echo "</div>";
                } else {
                    echo "<div class='check fail'>";
                    echo "<span class='icon'>✗</span>";
                    echo "<strong>Table '$table':</strong> Missing";
                    echo "</div>";
                    $missing_tables[] = $table;
                    $all_good = false;
                }
            }

            if (!empty($missing_tables)) {
                $issues[] = "Run database setup: <a href='database/setup.php'>Click here to setup database</a>";
            }

            mysqli_close($conn);
        } else {
            echo "<div class='check fail'>";
            echo "<span class='icon'>✗</span>";
            echo "<strong>Database Connection:</strong> Failed<br>";
            echo "<strong>Error:</strong> " . mysqli_connect_error() . "<br>";
            echo "<strong>Fix:</strong> Check credentials in config/db.php and ensure MySQL service is running in WAMP";
            echo "</div>";
            $all_good = false;
            $issues[] = "Fix database connection (check config/db.php and start MySQL in WAMP)";
        }
    } else {
        echo "<div class='check fail'>";
        echo "<span class='icon'>✗</span>";
        echo "<strong>Database Config:</strong> config/db.php not found";
        echo "</div>";
        $all_good = false;
        $issues[] = "Create config/db.php file";
    }
} else {
    echo "<div class='check warn'>";
    echo "<span class='icon'>⊘</span>";
    echo "<strong>Database Check:</strong> Skipped (mysqli not loaded)";
    echo "</div>";
}

echo "<h2>6. Directory Structure Check</h2>";
$directories = [
    'auth' => 'Authentication pages',
    'products' => 'Product management',
    'messages' => 'Messaging system',
    'orders' => 'Order management',
    'reviews' => 'Review system',
    'admin' => 'Admin panel',
    'assets/css' => 'Stylesheets',
    'assets/js' => 'JavaScript files',
    'includes' => 'Shared components',
    'config' => 'Configuration files',
    'uploads/products' => 'Product images'
];

$missing_dirs = [];
foreach ($directories as $dir => $description) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        echo "<div class='check pass'>";
        echo "<span class='icon'>✓</span>";
        echo "<strong>$dir/:</strong> $description";
        echo "</div>";
    } else {
        echo "<div class='check fail'>";
        echo "<span class='icon'>✗</span>";
        echo "<strong>$dir/:</strong> Missing";
        echo "</div>";
        $missing_dirs[] = $dir;
        $all_good = false;
    }
}

if (!empty($missing_dirs)) {
    $issues[] = "Create missing directories: " . implode(', ', $missing_dirs);
}

echo "<h2>7. Uploads Directory Permissions</h2>";
$uploads_dir = __DIR__ . '/uploads/products';
if (is_dir($uploads_dir)) {
    if (is_writable($uploads_dir)) {
        echo "<div class='check pass'>";
        echo "<span class='icon'>✓</span>";
        echo "<strong>uploads/products:</strong> Writable";
        echo "</div>";
    } else {
        echo "<div class='check fail'>";
        echo "<span class='icon'>✗</span>";
        echo "<strong>uploads/products:</strong> NOT writable<br>";
        echo "<strong>Fix:</strong> Right-click folder → Properties → Security → Edit → Add write permissions";
        echo "</div>";
        $all_good = false;
        $issues[] = "Set write permissions on uploads/products directory";
    }
} else {
    echo "<div class='check fail'>";
    echo "<span class='icon'>✗</span>";
    echo "<strong>uploads/products:</strong> Directory does not exist";
    echo "</div>";
    $all_good = false;
}

echo "<h2>8. Key Files Check</h2>";
$files = [
    'index.php' => 'Home page',
    'config/db.php' => 'Database configuration',
    'includes/functions.php' => 'Helper functions',
    'includes/header.php' => 'Header component',
    'includes/footer.php' => 'Footer component',
    'includes/auth_check.php' => 'Authentication check',
    'auth/login.php' => 'Login page',
    'auth/register.php' => 'Registration page',
    'products/add.php' => 'Add product',
    'products/edit.php' => 'Edit product',
    'products/delete.php' => 'Delete product',
    'products/details.php' => 'Product details'
];

$missing_files = [];
foreach ($files as $file => $description) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<div class='check pass'>";
        echo "<span class='icon'>✓</span>";
        echo "<strong>$file:</strong> $description";
        echo "</div>";
    } else {
        echo "<div class='check fail'>";
        echo "<span class='icon'>✗</span>";
        echo "<strong>$file:</strong> Missing";
        echo "</div>";
        $missing_files[] = $file;
        $all_good = false;
    }
}

if (!empty($missing_files)) {
    $issues[] = "Create missing files: " . implode(', ', $missing_files);
}

echo "<h2>📊 Summary</h2>";
if ($all_good) {
    echo "<div class='summary pass'>";
    echo "<h3 style='color:
    echo "<p>Your WAMP environment is properly configured and ready to run Campus Market.</p>";
    echo "<h4>Next Steps:</h4>";
    echo "<ol>";
    echo "<li><a href='index.php' class='button'>Open Campus Market</a></li>";
    echo "<li><a href='auth/register.php' class='button'>Register New User</a></li>";
    echo "<li><a href='tests/test_edit_product.php' class='button'>Run Automated Tests</a></li>";
    echo "</ol>";
    echo "<p><strong>Testing Guide:</strong> See <code>CHECKPOINT_11_TESTING_GUIDE.md</code> for comprehensive testing procedures.</p>";
    echo "</div>";
} else {
    echo "<div class='summary fail'>";
    echo "<h3 style='color:
    echo "<p>Please fix the following issues:</p>";
    echo "<ol>";
    foreach ($issues as $issue) {
        echo "<li>$issue</li>";
    }
    echo "</ol>";

    echo "<h4>Quick Fixes for WAMP:</h4>";
    echo "<ul>";
    echo "<li><strong>Enable mysqli:</strong> Left-click WAMP icon → PHP → PHP Extensions → Check 'mysqli'</li>";
    echo "<li><strong>Start MySQL:</strong> Left-click WAMP icon → Ensure MySQL service is green</li>";
    echo "<li><strong>Check database:</strong> Open phpMyAdmin and verify 'campus_market' database exists</li>";
    echo "<li><strong>Restart WAMP:</strong> After making changes, restart all services</li>";
    echo "</ul>";

    echo "<p><a href='check_setup_web.php' class='button'>Refresh This Page</a></p>";
    echo "</div>";
}

echo "<h2>9. PHP Configuration Details</h2>";
echo "<div class='check info'>";
echo "<span class='icon'>ℹ</span>";
echo "<strong>PHP Configuration File:</strong> " . (php_ini_loaded_file() ?: 'None loaded') . "<br>";
echo "<strong>Server Software:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "<strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "<strong>Current Script:</strong> " . __FILE__ . "<br>";
echo "<p><a href='?phpinfo=1'>View Full PHP Info</a></p>";
echo "</div>";

if (isset($_GET['phpinfo'])) {
    echo "<div style='background: white; padding: 20px; margin: 20px 0; border-radius: 5px;'>";
    phpinfo();
    echo "</div>";
}
?>

</body>
</html>
