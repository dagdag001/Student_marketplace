<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth_check.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Access denied. Admin privileges required.';
    header('Location: ../index.php');
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);

    $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    if ($product) {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);

        if ($stmt->execute()) {
            if (!empty($product['image'])) {
                $image_path = '../uploads/products/' . $product['image'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            $success = 'Product deleted successfully.';
        } else {
            $error = 'Failed to delete product. Please try again.';
        }
        $stmt->close();
    } else {
        $error = 'Product not found.';
    }
}

$stmt = $conn->prepare("SELECT p.id, p.name, p.price, p.category, p.image, p.created_at, u.username as seller_name
                        FROM products p
                        JOIN users u ON p.user_id = u.id
                        ORDER BY p.created_at DESC");
$stmt->execute();
$products_result = $stmt->get_result();
$stmt->close();

include '../includes/header.php';
?>

<div class="admin-products">
    <div class="page-header">
        <h1>Product Management</h1>
        <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if ($products_result->num_rows == 0): ?>
        <div class="no-products">
            <p>No products found in the marketplace.</p>
        </div>
    <?php else: ?>
        <div class="products-table-container">
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Seller</th>
                        <th>Price</th>
                        <th>Category</th>
                        <th>Listed</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?php if (!empty($product['image'])): ?>
                                    <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="product-thumbnail">
                                <?php else: ?>
                                    <div class="product-thumbnail-placeholder">No Image</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="../products/details.php?id=<?php echo $product['id']; ?>" class="product-link">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </a>
                            <td>@<?php echo htmlspecialchars($product['seller_name']); ?></td>
                            <td class="product-price"><?php echo number_format($product['price'], 2); ?> Birr</td>
                            <td>
                                <span class="category-badge">
                                    <?php echo htmlspecialchars($product['category']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($product['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product? This action cannot be undone.');">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn-action btn-delete">Delete</button>
                                </form>
                                <a href="../products/details.php?id=<?php echo $product['id']; ?>" class="btn-action btn-view">View</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
.admin-products {
    max-width: 1400px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 2rem;
    color:
    margin: 0;
}

.no-products {
    background:
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    padding: 3rem;
    text-align: center;
    color:
}

.products-table-container {
    background:
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    overflow-x: auto;
}

.products-table {
    width: 100%;
    border-collapse: collapse;
}

.products-table thead {
    background:
}

.products-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color:
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
    border-bottom: 2px solid
}

.products-table td {
    padding: 1rem;
    border-bottom: 1px solid
    color:
    vertical-align: middle;
}

.products-table tbody tr:hover {
    background:
}

.product-thumbnail {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
}

.product-thumbnail-placeholder {
    width: 60px;
    height: 60px;
    background:
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    color:
}

.product-link {
    color:
    text-decoration: none;
    font-weight: 600;
}

.product-link:hover {
    color:
    text-decoration: underline;
}

.product-price {
    font-weight: 600;
    color:
}

.category-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
    background:
    color:
}

.btn-action {
    padding: 0.4rem 1rem;
    border: none;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin-right: 0.5rem;
    transition: all 0.2s ease;
}

.btn-delete {
    background:
    color:
}

.btn-delete:hover {
    background:
}

.btn-view {
    background:
    color:
}

.btn-view:hover {
    background:
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }

    .products-table {
        font-size: 0.85rem;
    }

    .products-table th,
    .products-table td {
        padding: 0.75rem 0.5rem;
    }

    .product-thumbnail,
    .product-thumbnail-placeholder {
        width: 40px;
        height: 40px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
