<?php
/**
 * Database Setup Script
 * This script creates the campus_market database and all required tables
 */

// Database connection parameters
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');

// Connect to MySQL server (without selecting a database)
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "Connected to MySQL server successfully.\n\n";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS campus_market";
if (mysqli_query($conn, $sql)) {
    echo "✓ Database 'campus_market' created successfully or already exists.\n";
} else {
    die("Error creating database: " . mysqli_error($conn) . "\n");
}

// Select the database
mysqli_select_db($conn, 'campus_market');
mysqli_set_charset($conn, "utf8mb4");

echo "✓ Selected database 'campus_market'.\n\n";

// Drop existing tables (for clean setup)
echo "Dropping existing tables if they exist...\n";
$drop_tables = [
    "DROP TABLE IF EXISTS reviews",
    "DROP TABLE IF EXISTS orders",
    "DROP TABLE IF EXISTS messages",
    "DROP TABLE IF EXISTS products",
    "DROP TABLE IF EXISTS users"
];

foreach ($drop_tables as $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "✓ " . substr($sql, 0, 50) . "...\n";
    } else {
        echo "✗ Error: " . mysqli_error($conn) . "\n";
    }
}

echo "\nCreating tables...\n\n";

// 1. Create Users Table
$sql = "CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') DEFAULT 'student',
    status ENUM('active', 'banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'users' created successfully.\n";
    echo "  - Columns: id, username, email, password, role, status, created_at\n";
    echo "  - Indexes: idx_email, idx_username\n";
    echo "  - Constraints: UNIQUE(username), UNIQUE(email)\n\n";
} else {
    die("Error creating users table: " . mysqli_error($conn) . "\n");
}

// 2. Create Products Table
$sql = "CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    category ENUM('Books', 'Electronics', 'Notes', 'Accessories') NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_category (category),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'products' created successfully.\n";
    echo "  - Columns: id, user_id, name, description, price, category, image, created_at\n";
    echo "  - Indexes: idx_user_id, idx_category, idx_created_at\n";
    echo "  - Foreign Keys: user_id -> users(id) ON DELETE CASCADE\n\n";
} else {
    die("Error creating products table: " . mysqli_error($conn) . "\n");
}

// 3. Create Messages Table
$sql = "CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender_receiver (sender_id, receiver_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'messages' created successfully.\n";
    echo "  - Columns: id, sender_id, receiver_id, message, created_at\n";
    echo "  - Indexes: idx_sender_receiver, idx_created_at\n";
    echo "  - Foreign Keys: sender_id -> users(id), receiver_id -> users(id) ON DELETE CASCADE\n\n";
} else {
    die("Error creating messages table: " . mysqli_error($conn) . "\n");
}

// 4. Create Orders Table
$sql = "CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    product_id INT NOT NULL,
    status ENUM('Pending', 'Accepted', 'Rejected', 'Completed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_buyer_product (buyer_id, product_id),
    INDEX idx_buyer_id (buyer_id),
    INDEX idx_seller_id (seller_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'orders' created successfully.\n";
    echo "  - Columns: id, buyer_id, seller_id, product_id, status, created_at, updated_at\n";
    echo "  - Indexes: idx_buyer_id, idx_seller_id, idx_status\n";
    echo "  - Foreign Keys: buyer_id -> users(id), seller_id -> users(id), product_id -> products(id) ON DELETE CASCADE\n";
    echo "  - Constraints: UNIQUE(buyer_id, product_id)\n\n";
} else {
    die("Error creating orders table: " . mysqli_error($conn) . "\n");
}

// 5. Create Reviews Table
$sql = "CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reviewer_id INT NOT NULL,
    reviewed_user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_reviewer_reviewed (reviewer_id, reviewed_user_id),
    INDEX idx_reviewed_user (reviewed_user_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'reviews' created successfully.\n";
    echo "  - Columns: id, reviewer_id, reviewed_user_id, rating, review_text, created_at\n";
    echo "  - Indexes: idx_reviewed_user, idx_rating\n";
    echo "  - Foreign Keys: reviewer_id -> users(id), reviewed_user_id -> users(id) ON DELETE CASCADE\n";
    echo "  - Constraints: UNIQUE(reviewer_id, reviewed_user_id), CHECK(rating >= 1 AND rating <= 5)\n\n";
} else {
    die("Error creating reviews table: " . mysqli_error($conn) . "\n");
}

// Insert default admin user (password: admin123)
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$sql = "INSERT INTO users (username, email, password, role) VALUES ('admin', 'admin@campus.edu', ?, 'admin')";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $admin_password);

if (mysqli_stmt_execute($stmt)) {
    echo "✓ Default admin user created successfully.\n";
    echo "  - Username: admin\n";
    echo "  - Email: admin@campus.edu\n";
    echo "  - Password: admin123\n\n";
} else {
    echo "Note: Admin user may already exist or error occurred: " . mysqli_error($conn) . "\n\n";
}

// Verify tables were created
echo "Verifying database schema...\n";
$result = mysqli_query($conn, "SHOW TABLES");
$tables = [];
while ($row = mysqli_fetch_array($result)) {
    $tables[] = $row[0];
}

echo "✓ Tables in database: " . implode(", ", $tables) . "\n\n";

// Display table structures
echo "=== DATABASE SCHEMA SUMMARY ===\n\n";
foreach ($tables as $table) {
    $result = mysqli_query($conn, "DESCRIBE $table");
    echo "Table: $table\n";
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
}

echo "=== SETUP COMPLETE ===\n";
echo "Database 'campus_market' is ready to use!\n";

mysqli_close($conn);
?>
