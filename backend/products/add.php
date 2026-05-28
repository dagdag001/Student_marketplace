<?php
/**
 * Campus Market - Add Product Page
 * 
 * This page allows logged-in students to add new products to the marketplace.
 * Includes form display and server-side processing with validation.
 * 
 * Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 4.8, 20.1, 20.2, 20.3, 20.4, 22.1, 22.2, 22.3, 22.4, 22.5, 22.6
 */

require_once '../includes/auth_check.php';

require_once '../config/db.php';

require_once '../includes/functions.php';

$page_title = 'Add Product';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $category = isset($_POST['category']) ? $_POST['category'] : '';
    $user_id = $_SESSION['user_id'];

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

    if ($quantity <= 0) {
        $validation_errors[] = "Quantity must be at least 1.";
    }

    $allowed_categories = ['Books', 'Electronics', 'Notes', 'Accessories'];
    if (!in_array($category, $allowed_categories)) {
        $validation_errors[] = "Invalid category selected.";
    }

    if (empty($validation_errors)) {
        $image_name = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $validation = validate_image($_FILES['image']);

            if ($validation === true) {
                $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $image_name = uniqid() . '_' . time() . '.' . $extension;

                $upload_path = '../uploads/products/' . $image_name;

                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $validation_errors[] = "Failed to save the uploaded image. Please check file permissions and try again.";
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
                $stmt = mysqli_prepare($conn, "INSERT INTO products (user_id, name, description, price, quantity, category, image) VALUES (?, ?, ?, ?, ?, ?, ?)");

                if (!$stmt) {
                    error_log("Product insert prepare failed: " . mysqli_error($conn));
                    $error = "Unable to add product due to a system error. Please try again later.";
                } else {
                    mysqli_stmt_bind_param($stmt, "issdiss", $user_id, $name, $description, $price, $quantity, $category, $image_name);

                    if (mysqli_stmt_execute($stmt)) {
                        $success = "Product added successfully! Redirecting...";

                        $name = '';
                        $description = '';
                        $price = 0;
                        $quantity = 1;
                        $category = '';

                        header("refresh:2;url=/market/frontend/");
                    } else {
                        error_log("Product insert failed: " . mysqli_stmt_error($stmt));
                        $error = "Failed to add product due to a database error. Please try again.";

                        if ($image_name && file_exists($upload_path)) {
                            unlink($upload_path);
                        }
                    }

                    mysqli_stmt_close($stmt);
                }
            } catch (Exception $e) {
                error_log("Product add exception: " . $e->getMessage());
                $error = "An unexpected error occurred. Please try again later.";

                if ($image_name && file_exists($upload_path)) {
                    unlink($upload_path);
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
    <h1>Add New Product</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">
            <?php echo $success; ?>
            <p>Redirecting to home page...</p>
        </div>
    <?php endif; ?>

    <form action="add.php" method="POST" enctype="multipart/form-data" class="product-form">
        <div class="form-group">
            <label for="name">Product Name: <span class="required">*</span></label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>"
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
            ><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
        </div>

        <div class="form-group">
            <label for="price">Price (Birr): <span class="required">*</span></label>
            <input
                type="number"
                id="price"
                name="price"
                step="0.01"
                min="0.01"
                value="<?php echo isset($price) && $price > 0 ? htmlspecialchars($price) : ''; ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="quantity">Quantity Available: <span class="required">*</span></label>
            <input
                type="number"
                id="quantity"
                name="quantity"
                min="1"
                value="<?php echo isset($quantity) && $quantity > 0 ? htmlspecialchars($quantity) : '1'; ?>"
                required
            >
            <small class="form-help">How many units are available for sale</small>
        </div>

        <div class="form-group">
            <label for="category">Category: <span class="required">*</span></label>
            <select id="category" name="category" required>
                <option value="">-- Select Category --</option>
                <option value="Books" <?php echo (isset($category) && $category === 'Books') ? 'selected' : ''; ?>>Books</option>
                <option value="Electronics" <?php echo (isset($category) && $category === 'Electronics') ? 'selected' : ''; ?>>Electronics</option>
                <option value="Notes" <?php echo (isset($category) && $category === 'Notes') ? 'selected' : ''; ?>>Notes</option>
                <option value="Accessories" <?php echo (isset($category) && $category === 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
            </select>
        </div>

        <div class="form-group">
            <label for="image">Product Image:</label>
            <input
                type="file"
                id="image"
                name="image"
                accept="image/jpeg,image/jpg,image/png,image/gif"
            >
            <small class="form-help">Allowed formats: JPG, JPEG, PNG, GIF. Maximum size: 5MB</small>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Add Product</button>
            <a href="/market/frontend/index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php
require_once '../includes/footer.php';
?>
