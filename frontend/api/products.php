<?php
/**
 * Campus Market - Products API Endpoint
 * 
 * Returns product data as JSON for the frontend to consume
 * Supports sorting via query parameter
 * 
 * Usage: /frontend/api/products.php?sort=date_desc
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once '../../backend/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
$allowed_sorts = ['date_desc', 'date_asc', 'price_asc', 'price_desc', 'name_asc', 'name_desc'];

if (!in_array($sort, $allowed_sorts)) {
    $sort = 'date_desc';
}

$order_by = match($sort) {
    'date_asc' => 'p.created_at ASC',
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc' => 'p.name ASC',
    'name_desc' => 'p.name DESC',
    default => 'p.created_at DESC'
};

$query = "
    SELECT p.*, u.username,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN reviews r ON u.id = r.reviewed_user_id
    WHERE p.status = 'active' AND p.quantity > 0
    GROUP BY p.id
    ORDER BY $order_by
";

$result = mysqli_query($conn, $query);
$products = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'description' => $row['description'],
            'price' => (float)$row['price'],
            'quantity' => (int)$row['quantity'],
            'category' => $row['category'],
            'image' => $row['image'],
            'username' => $row['username'],
            'avg_rating' => (float)$row['avg_rating'],
            'review_count' => (int)$row['review_count'],
            'created_at' => $row['created_at']
        ];
    }
    mysqli_free_result($result);
}

echo json_encode([
    'success' => true,
    'count' => count($products),
    'products' => $products
]);

mysqli_close($conn);
?>
