<?php
/**
 * Campus Market - Setup Verification Script
 * 
 * This script checks if your PHP environment is properly configured
 * to run the Campus Market application and automated tests.
 */

echo "=== Campus Market Setup Verification ===\n\n";

$all_good = true;

echo "1. PHP Version Check\n";
$php_version = phpversion();
echo "   Current version: $php_version\n";
if (version_compare($php_version, '7.0.0', '>=')) {
    echo "   ✓ PHP version is compatible\n\n";
} else {
    echo "   ✗ PHP version should be 7.0 or higher\n\n";
    $all_good = false;
}

echo "2. MySQLi Extension Check\n";
if (extension_loaded('mysqli')) {
    echo "   ✓ mysqli extension is loaded\n\n";
} else {
    echo "   ✗ mysqli extension is NOT loaded\n";
    echo "   → Enable it in php.ini: extension=mysqli\n\n";
    $all_good = false;
}

echo "3. Other Extensions Check\n";
$extensions = ['gd', 'fileinfo', 'mbstring'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "   ✓ $ext extension is loaded\n";
    } else {
        echo "   ⚠ $ext extension is not loaded (recommended but not required)\n";
    }
}
echo "\n";

echo "4. Database Connection Check\n";
if (extension_loaded('mysqli')) {
    if (file_exists(__DIR__ . '/config/db.php')) {
        try {
            require_once __DIR__ . '/config/db.php';
            if ($conn && !mysqli_connect_errno()) {
                echo "   ✓ Database connection successful\n";
                echo "   Database: " . DB_NAME . "\n\n";

                echo "5. Database Tables Check\n";
                $tables = ['users', 'products', 'messages', 'orders', 'reviews'];
                foreach ($tables as $table) {
                    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
                    if ($result && mysqli_num_rows($result) > 0) {
                        echo "   ✓ Table '$table' exists\n";
                    } else {
                        echo "   ✗ Table '$table' is missing\n";
                        echo "   → Run: php database/setup.php\n";
                        $all_good = false;
                    }
                }
                echo "\n";

                mysqli_close($conn);
            } else {
                echo "   ✗ Database connection failed\n";
                echo "   Error: " . mysqli_connect_error() . "\n";
                echo "   → Check credentials in config/db.php\n\n";
                $all_good = false;
            }
        } catch (Exception $e) {
            echo "   ✗ Error loading database config\n";
            echo "   Error: " . $e->getMessage() . "\n\n";
            $all_good = false;
        }
    } else {
        echo "   ✗ config/db.php not found\n\n";
        $all_good = false;
    }
} else {
    echo "   ⊘ Skipped (mysqli not loaded)\n\n";
}

echo "6. Directory Structure Check\n";
$directories = [
    'auth',
    'products',
    'messages',
    'orders',
    'reviews',
    'admin',
    'assets/css',
    'assets/js',
    'includes',
    'config',
    'uploads/products'
];

foreach ($directories as $dir) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        echo "   ✓ Directory '$dir' exists\n";
    } else {
        echo "   ✗ Directory '$dir' is missing\n";
        $all_good = false;
    }
}
echo "\n";

echo "7. Uploads Directory Permissions Check\n";
$uploads_dir = __DIR__ . '/uploads/products';
if (is_dir($uploads_dir)) {
    if (is_writable($uploads_dir)) {
        echo "   ✓ uploads/products is writable\n\n";
    } else {
        echo "   ✗ uploads/products is NOT writable\n";
        echo "   → Set write permissions on this directory\n\n";
        $all_good = false;
    }
} else {
    echo "   ✗ uploads/products directory does not exist\n\n";
    $all_good = false;
}

echo "8. Key Files Check\n";
$files = [
    'index.php',
    'config/db.php',
    'includes/functions.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/auth_check.php',
    'auth/login.php',
    'auth/register.php',
    'products/add.php',
    'products/edit.php',
    'products/delete.php',
    'products/details.php'
];

foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "   ✓ File '$file' exists\n";
    } else {
        echo "   ✗ File '$file' is missing\n";
        $all_good = false;
    }
}
echo "\n";

echo "=== Summary ===\n";
if ($all_good) {
    echo "✓ All checks passed! Your environment is ready.\n";
    echo "\nYou can now:\n";
    echo "1. Run automated tests: php tests/test_edit_product.php\n";
    echo "2. Start web server: php -S localhost:8000\n";
    echo "3. Open browser: http:
    echo "4. Follow the testing guide: CHECKPOINT_11_TESTING_GUIDE.md\n";
} else {
    echo "✗ Some checks failed. Please fix the issues above.\n";
    echo "\nCommon fixes:\n";
    echo "1. Enable mysqli: Edit php.ini, uncomment 'extension=mysqli', restart server\n";
    echo "2. Setup database: php database/setup.php\n";
    echo "3. Check credentials: Verify config/db.php has correct database info\n";
    echo "4. Set permissions: Make uploads/products writable\n";
}
echo "\n";
?>
