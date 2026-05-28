<?php
/**
 * Migration Script: Add phone number field to users table
 * This script adds a phone column to the users table if it doesn't exist
 */

require_once '../config/db.php';

echo "Starting migration: Add phone number to users table...\n";

try {
    // Check if phone column already exists
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
    
    if ($result->num_rows > 0) {
        echo "✓ Phone column already exists. No migration needed.\n";
    } else {
        // Add phone column after password
        $sql = "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER password";
        
        if ($conn->query($sql)) {
            echo "✓ Successfully added phone column to users table.\n";
        } else {
            throw new Exception("Error adding phone column: " . $conn->error);
        }
    }
    
    // Verify the column was added
    $result = $conn->query("DESCRIBE users");
    echo "\nCurrent users table structure:\n";
    echo str_repeat("-", 80) . "\n";
    printf("%-20s %-20s %-10s %-10s\n", "Field", "Type", "Null", "Key");
    echo str_repeat("-", 80) . "\n";
    
    while ($row = $result->fetch_assoc()) {
        printf("%-20s %-20s %-10s %-10s\n", 
            $row['Field'], 
            $row['Type'], 
            $row['Null'], 
            $row['Key']
        );
    }
    
    echo "\n✓ Migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

$conn->close();
?>
