<?php
/**
 * Campus Market - Edit Product Page
 * 
 * This page allows product owners and admins to edit existing products.
 * Includes form display with pre-filled data and server-side processing with validation.
 * 
 * Requirements: 5.1, 5.2, 5.4, 5.6, 20.1, 20.2, 20.3, 20.4
 */

require_once '../includes/auth_check.php';

require_once '../config/db.php';

require_once '../includes/functions.php';

$page_title = 'Edit Product';

$error = '';
$success = '';
$product = null;

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header("Location: /market/frontend/index.php");
    exit();
}

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: /market/frontend/index.php");
    exit();
}

if ($product['user_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
    header("Location: /market/frontend/index.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $category = isset($_POST['category']) ? $_POST['category'] : '';

    $validation_errors = [];

    if (empty($name)) {
        $validation_errors[] = "Product name is required.";
    }

    if (empty($description)) {
        $validation_errors[] = "Product description is required.";
    }

    if (empty($category)) {
        $validation_errors[] = "Product category is required.";
    }

    if ($price <= 0) {
        $validation_errors[] = "Price must be a positive number.";
    }

    if ($quantity < 0) {
        $validation_errors[] = "Quantity cannot be negative.";
    }

    $allowed_categories = ['Books', 'Electronics', 'Notes', 'Accessories'];
    if (!in_array($category, $allowed_categories)) {
        $validation_errors[] = "Invalid category selected.";
    }

    if (empty($validation_errors)) {
        $image_name = $product['image'];
        $old_image = $product['image'];

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $validation = validate_image($_FILES['image']);

            if ($validation === true) {
                $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $image_name = uniqid() . '_' . time() . '.' . $extension;

                $upload_path = '../uploads/products/' . $image_name;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    if ($old_image && file_exists('../uploads/products/' . $old_image)) {
                        unlink('../uploads/products/' . $old_image);
                    }
                } else {
                    $validation_errors[] = "Failed to save the uploaded image. Please check file permissions and try again.";
                    $image_name = $old_image;
                }
            } else {
                $validation_errors[] = $validation;
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            switch ($_FILES['image']['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $validation_errors[] = "The uploaded file is too large. Maximum size is 5MB.";
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $validation_errors[] = "The file upload was interrupted. Please try again.";
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                case UPLOAD_ERR_CANT_WRITE:
                    error_log("File upload error: " . $_FILES['image']['error']);
                    $validation_errors[] = "Server configuration error. Please contact support.";
                    break;
                default:
                    $validation_errors[] = "An error occurred during file upload. Please try again.";
            }
        }

        if (empty($validation_errors)) {
            try {
                $stmt = mysqli_prepare($conn, "UPDATE products SET name = ?, description = ?, price = ?, quantity = ?, category = ?, image = ?, status = IF(? = 0, 'sold_out', 'active') WHERE id = ?");

                if (!$stmt) {
                    error_log("Product update prepare failed: " . mysqli_error($conn));
                    $error = "Unable to update product due to a system error. Please try again later.";
                } else {
                    mysqli_stmt_bind_param($stmt, "ssdissii", $name, $description, $price, $quantity, $category, $image_name, $quantity, $product_id);

                    if (mysqli_stmt_execute($stmt)) {
                        $success = "Product updated successfully! Redirecting...";

                        $product['name'] = $name;
                        $product['description'] = $description;
                        $product['price'] = $price;
                        $product['quantity'] = $quantity;
                        $product['category'] = $category;
                        $product['image'] = $image_name;

                        header("refresh:2;url=/market/products/details.php?id=" . $product_id);
                    } else {
                        error_log("Product update failed: " . mysqli_stmt_error($stmt));
                        $error = "Failed to update product due to a database error. Please try again.";

                        if ($image_name !== $old_image && $image_name && file_exists('../uploads/products/' . $image_name)) {
                            unlink('../uploads/products/' . $image_name);
                            $image_name = $old_image;
                        }
                    }

                    mysqli_stmt_close($stmt);
                }
            } catch (Exception $e) {
                error_log("Product edit exception: " . $e->getMessage());
                $error = "An unexpected error occurred. Please try again later.";

                if ($image_name !== $old_image && $image_name && file_exists('../uploads/products/' . $image_name)) {
                    unlink('../uploads/products/' . $image_name);
                }
            }
        }
    }

    if (!empty($validation_errors)) {
        $error = implode('<br>', $validation_errors);
    }
}

require_once '../includes/header.php';
?>

<div class="form-container">
    <h1>Edit Product</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">
            <?php echo $success; ?>
            <p>Redirecting to product details...</p>
        </div>
    <?php endif; ?>

    <form action="edit.php?id=<?php echo $product_id; ?>" method="POST" enctype="multipart/form-data" class="product-form">
        <div class="form-group">
            <label for="name">Product Name: <span class="required">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                value="<?php echo htmlspecialchars($product['name']); ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Description: <span class="required">*</span></label>
            <textarea
                id="description"
                name="description"
                rows="5"
                required
            ><?php echo htmlspecialchars($product['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label for="price">Price (Birr): <span class="required">*</span></label>
            <input
                type="number"
                id="price"
                name="price"
                step="0.01"
                min="0.01"
                value="<?php echo htmlspecialchars($product['price']); ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="quantity">Quantity Available: <span class="required">*</span></label>
            <input
                type="number"
                id="quantity"
                name="quantity"
                min="0"
                value="<?php echo htmlspecialchars($product['quantity'] ?? 1); ?>"
                required
            >
            <small class="form-help">Set to 0 to mark as sold out</small>
        </div>

        <div class="form-group">
            <label for="category">Category: <span class="required">*</span></label>
            <select id="category" name="category" required>
                <option value="">-- Select Category --</option>
                <option value="Books" <?php echo ($product['category'] === 'Books') ? 'selected' : ''; ?>>Books</option>
                <option value="Electronics" <?php echo ($product['category'] === 'Electronics') ? 'selected' : ''; ?>>Electronics</option>
                <option value="Notes" <?php echo ($product['category'] === 'Notes') ? 'selected' : ''; ?>>Notes</option>
                <option value="Accessories" <?php echo ($product['category'] === 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
            </select>
        </div>

        <div class="form-group">
            <label for="image">Product Image:</label>
            <?php if ($product['image']): ?>
                <div class="current-image">
                    <p>Current image:</p>
                    <img src="/market/uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="Current product image" style="max-width: 200px; max-height: 200px; border-radius: 8px; margin-bottom: 10px;">
                </div>
            <?php endif; ?>
            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/jpg,image/png,image/gif"
            >
            <small class="form-help">Leave empty to keep current image. Allowed formats: JPG, JPEG, PNG, GIF. Maximum size: 5MB</small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Product</button>
            <a href="/market/backend/products/details.php?id=<?php echo $product_id; ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php
require_once '../includes/footer.php';
?>
