<?php
/**
 * Database Migration: Add Unread Message Tracking
 * 
 * This script adds a read_status column to the messages table
 * to track which messages have been read.
 */

require_once __DIR__ . '/../config/db.php';

echo "=== Adding Unread Message Tracking ===\n\n";

$sql = "ALTER TABLE messages
        ADD COLUMN is_read BOOLEAN DEFAULT FALSE AFTER message,
        ADD INDEX idx_receiver_read (receiver_id, is_read)";

if (mysqli_query($conn, $sql)) {
    echo "✓ Added 'is_read' column to messages table\n";
    echo "✓ Added index for efficient unread message queries\n\n";
} else {
    if (mysqli_errno($conn) == 1060) {
        echo "✓ Column 'is_read' already exists\n\n";
    } else {
        die("✗ Error: " . mysqli_error($conn) . "\n");
    }
}

$result = mysqli_query($conn, "DESCRIBE messages");
echo "Messages table structure:\n";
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
    SELECT receiver_id, COUNT(*) as unread_count
    FROM messages
    WHERE is_read = FALSE
    GROUP BY receiver_id
");

echo "Current unread message counts:\n";
echo str_repeat("-", 40) . "\n";
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo "User ID {$row['receiver_id']}: {$row['unread_count']} unread messages\n";
    }
} else {
    echo "No unread messages (all existing messages marked as read by default)\n";
}
echo "\n";

echo "=== Migration Complete ===\n";
echo "Unread message tracking is now enabled!\n";

mysqli_close($conn);
?>
