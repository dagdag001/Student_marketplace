<?php
/**
 * Final Setup Verification Script
 * Verifies all components are in place for Tasks 13 & 14
 */

define('GREEN', "\033[32m");
define('RED', "\033[31m");
define('YELLOW', "\033[33m");
define('BLUE', "\033[34m");
define('RESET', "\033[0m");

$results = [];
$passed = 0;
$failed = 0;

echo BLUE . "=================================================\n" . RESET;
echo BLUE . "Campus Market - Final Setup Verification\n" . RESET;
echo BLUE . "=================================================\n\n" . RESET;

echo "1. Checking Database Connection...\n";
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
    if (isset($conn) && $conn->ping()) {
        echo GREEN . "   ✓ Database connection successful\n" . RESET;
        $results[] = ['test' => 'Database Connection', 'status' => 'PASS'];
        $passed++;
    } else {
        echo RED . "   ✗ Database connection failed\n" . RESET;
        $results[] = ['test' => 'Database Connection', 'status' => 'FAIL'];
        $failed++;
    }
} else {
    echo RED . "   ✗ config/db.php not found\n" . RESET;
    $results[] = ['test' => 'Database Connection', 'status' => 'FAIL'];
    $failed++;
}

echo "\n2. Checking Database Tables...\n";
$required_tables = ['users', 'products', 'messages', 'orders', 'reviews'];
$tables_exist = true;

if (isset($conn)) {
    foreach ($required_tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo GREEN . "   ✓ Table '$table' exists\n" . RESET;
        } else {
            echo RED . "   ✗ Table '$table' missing\n" . RESET;
            $tables_exist = false;
        }
    }

    if ($tables_exist) {
        $results[] = ['test' => 'Database Tables', 'status' => 'PASS'];
        $passed++;
    } else {
        $results[] = ['test' => 'Database Tables', 'status' => 'FAIL'];
        $failed++;
    }
} else {
    echo RED . "   ✗ Cannot check tables (no database connection)\n" . RESET;
    $results[] = ['test' => 'Database Tables', 'status' => 'FAIL'];
    $failed++;
}

echo "\n3. Checking Required Files...\n";
$required_files = [
    'includes/functions.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/auth_check.php',
    'auth/register.php',
    'auth/login.php',
    'auth/logout.php',
    'products/add.php',
    'products/edit.php',
    'products/delete.php',
    'products/details.php',
    'messages/index.php',
    'messages/chat.php',
    'messages/send_message.php',
    'orders/create_order.php',
    'orders/index.php',
    'orders/update_status.php',
    'reviews/add.php',
    'reviews/view.php',
    'admin/index.php',
    'admin/users.php',
    'admin/products.php',
    'assets/css/style.css',
    'assets/js/search.js',
    'assets/js/filter.js',
    'assets/js/validation.js',
    'index.php'
];

$files_exist = true;
foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo GREEN . "   ✓ $file\n" . RESET;
    } else {
        echo RED . "   ✗ $file missing\n" . RESET;
        $files_exist = false;
    }
}

if ($files_exist) {
    $results[] = ['test' => 'Required Files', 'status' => 'PASS'];
    $passed++;
} else {
    $results[] = ['test' => 'Required Files', 'status' => 'FAIL'];
    $failed++;
}

echo "\n4. Checking Uploads Directory...\n";
if (is_dir('uploads/products')) {
    if (is_writable('uploads/products')) {
        echo GREEN . "   ✓ uploads/products directory exists and is writable\n" . RESET;
        $results[] = ['test' => 'Uploads Directory', 'status' => 'PASS'];
        $passed++;
    } else {
        echo YELLOW . "   ⚠ uploads/products exists but is not writable\n" . RESET;
        $results[] = ['test' => 'Uploads Directory', 'status' => 'WARN'];
        $failed++;
    }
} else {
    echo RED . "   ✗ uploads/products directory missing\n" . RESET;
    $results[] = ['test' => 'Uploads Directory', 'status' => 'FAIL'];
    $failed++;
}

echo "\n5. Checking Security Functions...\n";
if (file_exists('includes/functions.php')) {
    $functions_content = file_get_contents('includes/functions.php');
    $security_functions = ['sanitize_input', 'validate_email', 'validate_image'];
    $functions_found = true;

    foreach ($security_functions as $func) {
        if (strpos($functions_content, "function $func") !== false) {
            echo GREEN . "   ✓ Function '$func' found\n" . RESET;
        } else {
            echo RED . "   ✗ Function '$func' missing\n" . RESET;
            $functions_found = false;
        }
    }

    if ($functions_found) {
        $results[] = ['test' => 'Security Functions', 'status' => 'PASS'];
        $passed++;
    } else {
        $results[] = ['test' => 'Security Functions', 'status' => 'FAIL'];
        $failed++;
    }
} else {
    echo RED . "   ✗ includes/functions.php not found\n" . RESET;
    $results[] = ['test' => 'Security Functions', 'status' => 'FAIL'];
    $failed++;
}

echo "\n6. Checking Admin User...\n";
if (isset($conn)) {
    $admin_check = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    if ($admin_check) {
        $admin_row = $admin_check->fetch_assoc();
        if ($admin_row['count'] > 0) {
            echo GREEN . "   ✓ Admin user exists\n" . RESET;
            $results[] = ['test' => 'Admin User', 'status' => 'PASS'];
            $passed++;
        } else {
            echo YELLOW . "   ⚠ No admin user found (create one for testing)\n" . RESET;
            $results[] = ['test' => 'Admin User', 'status' => 'WARN'];
        }
    }
} else {
    echo RED . "   ✗ Cannot check admin user (no database connection)\n" . RESET;
    $results[] = ['test' => 'Admin User', 'status' => 'FAIL'];
    $failed++;
}

echo "\n7. Checking Test Data...\n";
if (isset($conn)) {
    $user_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    $product_count = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];

    echo "   Users: $user_count\n";
    echo "   Products: $product_count\n";

    if ($user_count > 0 && $product_count > 0) {
        echo GREEN . "   ✓ Test data exists\n" . RESET;
        $results[] = ['test' => 'Test Data', 'status' => 'PASS'];
        $passed++;
    } else {
        echo YELLOW . "   ⚠ Limited test data (add more for comprehensive testing)\n" . RESET;
        $results[] = ['test' => 'Test Data', 'status' => 'WARN'];
    }
}

echo "\n8. Checking Responsive Design Setup...\n";
if (file_exists('includes/header.php')) {
    $header_content = file_get_contents('includes/header.php');
    if (strpos($header_content, 'viewport') !== false) {
        echo GREEN . "   ✓ Viewport meta tag found in header\n" . RESET;
        $results[] = ['test' => 'Responsive Design', 'status' => 'PASS'];
        $passed++;
    } else {
        echo RED . "   ✗ Viewport meta tag missing\n" . RESET;
        $results[] = ['test' => 'Responsive Design', 'status' => 'FAIL'];
        $failed++;
    }
} else {
    echo RED . "   ✗ includes/header.php not found\n" . RESET;
    $results[] = ['test' => 'Responsive Design', 'status' => 'FAIL'];
    $failed++;
}

echo "\n9. Checking CSS Media Queries...\n";
if (file_exists('assets/css/style.css')) {
    $css_content = file_get_contents('assets/css/style.css');
    if (strpos($css_content, '@media') !== false) {
        echo GREEN . "   ✓ Media queries found in CSS\n" . RESET;
        $results[] = ['test' => 'CSS Media Queries', 'status' => 'PASS'];
        $passed++;
    } else {
        echo RED . "   ✗ No media queries found in CSS\n" . RESET;
        $results[] = ['test' => 'CSS Media Queries', 'status' => 'FAIL'];
        $failed++;
    }
} else {
    echo RED . "   ✗ assets/css/style.css not found\n" . RESET;
    $results[] = ['test' => 'CSS Media Queries', 'status' => 'FAIL'];
    $failed++;
}

echo "\n10. Checking JavaScript Functionality...\n";
$js_files = ['assets/js/search.js', 'assets/js/filter.js', 'assets/js/validation.js'];
$js_exist = true;

foreach ($js_files as $js_file) {
    if (file_exists($js_file)) {
        echo GREEN . "   ✓ $js_file exists\n" . RESET;
    } else {
        echo RED . "   ✗ $js_file missing\n" . RESET;
        $js_exist = false;
    }
}

if ($js_exist) {
    $results[] = ['test' => 'JavaScript Files', 'status' => 'PASS'];
    $passed++;
} else {
    $results[] = ['test' => 'JavaScript Files', 'status' => 'FAIL'];
    $failed++;
}

echo "\n" . BLUE . "=================================================\n" . RESET;
echo BLUE . "Verification Summary\n" . RESET;
echo BLUE . "=================================================\n" . RESET;

$total = $passed + $failed;
$percentage = $total > 0 ? round(($passed / $total) * 100, 2) : 0;

echo "\nTotal Tests: $total\n";
echo GREEN . "Passed: $passed\n" . RESET;
echo RED . "Failed: $failed\n" . RESET;
echo "Success Rate: $percentage%\n\n";

if ($failed == 0) {
    echo GREEN . "✓ All checks passed! Ready for final testing.\n" . RESET;
    echo "\nNext Steps:\n";
    echo "1. Review FINAL_TESTING_GUIDE.md\n";
    echo "2. Execute all workflow tests manually\n";
    echo "3. Test responsive design on multiple devices\n";
    echo "4. Complete the final checkpoint checklist\n";
} else {
    echo RED . "✗ Some checks failed. Please resolve issues before testing.\n" . RESET;
    echo "\nFailed Tests:\n";
    foreach ($results as $result) {
        if ($result['status'] == 'FAIL') {
            echo RED . "  - " . $result['test'] . "\n" . RESET;
        }
    }
}

echo "\n" . BLUE . "=================================================\n" . RESET;

if (isset($conn)) {
    $conn->close();
}
?>
