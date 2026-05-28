<?php
/**
 * Database Migration: Add Order Notification Tracking
 * 
 * This script adds a seller_viewed column to the orders table
 * to track which orders have been viewed by the seller.
 */

require_once __DIR__ . '/../config/db.php';

echo "=== Adding Order Notification Tracking ===\n\n";

$sql = "ALTER TABLE orders
        ADD COLUMN seller_viewed BOOLEAN DEFAULT FALSE AFTER status,
        ADD INDEX idx_seller_viewed (seller_id, seller_viewed)";

if (mysqli_query($conn, $sql)) {
    echo "✓ Added 'seller_viewed' column to orders table\n";
    echo "✓ Added index for efficient new order queries\n\n";
} else {
    if (mysqli_errno($conn) == 1060) {
        echo "✓ Column 'seller_viewed' already exists\n\n";
    } else {
        die("✗ Error: " . mysqli_error($conn) . "\n");
    }
}

$result = mysqli_query($conn, "DESCRIBE orders");
echo "Orders table structure:\n";
echo str_repeat("-", 80) . "\n";
printf("%-20s %-20s %-10s %-10s\n", "Field", "Type", "Null", "Key");
echo str_repeat("-", 80) . "\n";
while ($row = mysqli_fetch_assoc($result)) {
    printf("%-20s %-20s %-10s %-10s\n",
        $row['Field'],
        $row['Type'],
        $row['Null'],
        $row['Key']
    );
}
echo "\n";

$result = mysqli_query($conn, "
    SELECT seller_id, COUNT(*) as new_count
    FROM orders
    WHERE seller_viewed = FALSE
    GROUP BY seller_id
");

echo "Current new order counts:\n";
echo str_repeat("-", 40) . "\n";
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "Seller ID {$row['seller_id']}: {$row['new_count']} new orders\n";
    }
} else {
    echo "No new orders (all existing orders marked as viewed by default)\n";
}
echo "\n";

echo "=== Migration Complete ===\n";
echo "Order notification tracking is now enabled!\n";

mysqli_close($conn);
?>
