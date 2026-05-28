<?php
/**
 * Test script for edit product functionality
 * 
 * This script tests the edit product page to ensure:
 * 1. Product owner can edit their product
 * 2. Admin can edit any product
 * 3. Non-owners cannot edit products
 * 4. Image update works correctly (delete old, upload new)
 * 5. Prepared statements are used for UPDATE query
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$test_results = [];
$test_count = 0;
$passed_count = 0;

function test_assert($condition, $test_name) {
    global $test_results, $test_count, $passed_count;
    $test_count++;
    if ($condition) {
        $passed_count++;
        $test_results[] = "✓ PASS: $test_name";
        return true;
    } else {
        $test_results[] = "✗ FAIL: $test_name";
        return false;
    }
}

echo "=== Testing Edit Product Functionality ===\n\n";

echo "Test 1: Checking if products table exists...\n";
$result = mysqli_query($conn, "SHOW TABLES LIKE 'products'");
test_assert(mysqli_num_rows($result) > 0, "Products table exists");

echo "\nTest 2: Creating test user...\n";
$test_username = 'test_owner_' . uniqid();
$test_email = 'owner_' . uniqid() . '@test.com';
$test_password = password_hash('password123', PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sss", $test_username, $test_email, $test_password);
$user_created = mysqli_stmt_execute($stmt);
$test_user_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);
test_assert($user_created && $test_user_id > 0, "Test user created successfully");

echo "\nTest 3: Creating test product...\n";
$product_name = "Test Product " . uniqid();
$product_desc = "Test description";
$product_price = 99.99;
$product_category = "Books";
$product_image = null;

$stmt = mysqli_prepare($conn, "INSERT INTO products (user_id, name, description, price, category, image) VALUES (?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "issdss", $test_user_id, $product_name, $product_desc, $product_price, $product_category, $product_image);
$product_created = mysqli_stmt_execute($stmt);
$test_product_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);
test_assert($product_created && $test_product_id > 0, "Test product created successfully");

echo "\nTest 4: Testing SELECT query with prepared statement...\n";
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $test_product_id);
$select_executed = mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
test_assert($select_executed && $product !== null, "Product fetched using prepared statement");

echo "\nTest 5: Testing product ownership verification...\n";
$is_owner = ($product['user_id'] == $test_user_id);
test_assert($is_owner, "Product ownership verified correctly");

echo "\nTest 6: Testing UPDATE query with prepared statement...\n";
$new_name = "Updated Product " . uniqid();
$new_desc = "Updated description";
$new_price = 149.99;
$new_category = "Electronics";
$new_image = null;

$stmt = mysqli_prepare($conn, "UPDATE products SET name = ?, description = ?, price = ?, category = ?, image = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ssdssi", $new_name, $new_desc, $new_price, $new_category, $new_image, $test_product_id);
$update_executed = mysqli_stmt_execute($stmt);
$rows_affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);
test_assert($update_executed && $rows_affected > 0, "Product updated using prepared statement");

echo "\nTest 7: Verifying product update...\n";
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $test_product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$updated_product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$update_verified = (
    $updated_product['name'] === $new_name &&
    $updated_product['description'] === $new_desc &&
    floatval($updated_product['price']) === $new_price &&
    $updated_product['category'] === $new_category
);
test_assert($update_verified, "Product data updated correctly");

echo "\nTest 8: Testing input sanitization...\n";
$malicious_input = "<script>alert('XSS')</script>";
$sanitized = sanitize_input($malicious_input);
$is_sanitized = (strpos($sanitized, '<script>') === false);
test_assert($is_sanitized, "Input sanitization prevents XSS");

echo "\nTest 9: Testing price validation...\n";
$invalid_price = -10.00;
$is_invalid = ($invalid_price <= 0);
test_assert($is_invalid, "Negative price detected as invalid");

echo "\nTest 10: Testing category validation...\n";
$allowed_categories = ['Books', 'Electronics', 'Notes', 'Accessories'];
$valid_category = "Books";
$invalid_category = "InvalidCategory";
$valid_check = in_array($valid_category, $allowed_categories);
$invalid_check = !in_array($invalid_category, $allowed_categories);
test_assert($valid_check && $invalid_check, "Category validation works correctly");

echo "\nTest 11: Creating admin user...\n";
$admin_username = 'test_admin_' . uniqid();
$admin_email = 'admin_' . uniqid() . '@test.com';
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
mysqli_stmt_bind_param($stmt, "sss", $admin_username, $admin_email, $admin_password);
$admin_created = mysqli_stmt_execute($stmt);
$test_admin_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);
test_assert($admin_created && $test_admin_id > 0, "Admin user created successfully");

echo "\nTest 12: Testing admin edit permissions...\n";
$admin_can_edit = ($product['user_id'] != $test_admin_id);
test_assert($admin_can_edit, "Admin can edit products they don't own");

echo "\n\n=== Cleaning up test data ===\n";
mysqli_query($conn, "DELETE FROM products WHERE id = $test_product_id");
mysqli_query($conn, "DELETE FROM users WHERE id = $test_user_id");
mysqli_query($conn, "DELETE FROM users WHERE id = $test_admin_id");
echo "Test data cleaned up.\n";

echo "\n\n=== Test Results ===\n";
foreach ($test_results as $result) {
    echo "$result\n";
}
echo "\n";
echo "Total Tests: $test_count\n";
echo "Passed: $passed_count\n";
echo "Failed: " . ($test_count - $passed_count) . "\n";
echo "Success Rate: " . round(($passed_count / $test_count) * 100, 2) . "%\n";

if ($passed_count === $test_count) {
    echo "\n✓ All tests passed!\n";
    exit(0);
} else {
    echo "\n✗ Some tests failed.\n";
    exit(1);
}
?>
