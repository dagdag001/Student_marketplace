<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Market - Diagnostic</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 20px auto;
            padding: 20px;
            background:
        }
        .section {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success { color:
        .error { color:
        .warning { color:
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid
        }
        th {
            background:
            font-weight: bold;
        }
        code {
            background:
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background:
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 5px;
        }
        .btn:hover {
            background:
        }
    </style>
</head>
<body>
    <h1>🔍 Campus Market Diagnostic Tool</h1>

    <?php
    require_once 'config/db.php';

    echo '<div class="section">';
    echo '<h2>1. Database Connection</h2>';
    if ($conn) {
        echo '<p class="success">✓ Database connected successfully</p>';
        echo '<p>Database: <code>campus_market</code></p>';
    } else {
        echo '<p class="error">✗ Database connection failed</p>';
        echo '<p>' . mysqli_connect_error() . '</p>';
    }
    echo '</div>';

    echo '<div class="section">';
    echo '<h2>2. Products Table Structure</h2>';
    $result = mysqli_query($conn, "DESCRIBE products");
    if ($result) {
        echo '<p class="success">✓ Products table exists</p>';
        echo '<table>';
        echo '<tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>';

        $has_quantity = false;
        $has_status = false;

        while ($row = mysqli_fetch_assoc($result)) {
            echo '<tr>';
            echo '<td><strong>' . $row['Field'] . '</strong></td>';
            echo '<td>' . $row['Type'] . '</td>';
            echo '<td>' . $row['Null'] . '</td>';
            echo '<td>' . ($row['Default'] ?? 'NULL') . '</td>';
            echo '</tr>';

            if ($row['Field'] === 'quantity') $has_quantity = true;
            if ($row['Field'] === 'status') $has_status = true;
        }
        echo '</table>';

        echo '<h3>Required Columns Check:</h3>';
        echo '<p>' . ($has_quantity ? '<span class="success">✓</span>' : '<span class="error">✗</span>') . ' <code>quantity</code> column</p>';
        echo '<p>' . ($has_status ? '<span class="success">✓</span>' : '<span class="error">✗</span>') . ' <code>status</code> column</p>';

        if (!$has_quantity || !$has_status) {
            echo '<p class="warning">⚠️ Missing columns! You need to run the database setup.</p>';
            echo '<a href="/database/setup.php" class="btn">Run Database Setup</a>';
        }
    } else {
        echo '<p class="error">✗ Products table does not exist</p>';
        echo '<a href="/market/backend/database/setup.php" class="btn">Run Database Setup</a>';
    }
    echo '</div>';

    echo '<div class="section">';
    echo '<h2>3. Orders Table Structure</h2>';
    $result = mysqli_query($conn, "DESCRIBE orders");
    if ($result) {
        echo '<p class="success">✓ Orders table exists</p>';
        $has_order_quantity = false;
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['Field'] === 'quantity') {
                $has_order_quantity = true;
                break;
            }
        }
        echo '<p>' . ($has_order_quantity ? '<span class="success">✓</span>' : '<span class="error">✗</span>') . ' <code>quantity</code> column in orders</p>';
    } else {
        echo '<p class="error">✗ Orders table does not exist</p>';
    }
    echo '</div>';

    echo '<div class="section">';
    echo '<h2>4. Offers Table</h2>';
    $result = mysqli_query($conn, "SHOW TABLES LIKE 'offers'");
    if (mysqli_num_rows($result) > 0) {
        echo '<p class="success">✓ Offers table exists</p>';
        $count_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM offers");
        $count = mysqli_fetch_assoc($count_result)['count'];
        echo '<p>Total offers: <strong>' . $count . '</strong></p>';
    } else {
        echo '<p class="error">✗ Offers table does not exist</p>';
        echo '<p class="warning">⚠️ Price offer system will not work without this table.</p>';
        echo '<a href="/market/backend/database/setup.php" class="btn">Run Database Setup</a>';
    }
    echo '</div>';

    echo '<div class="section">';
    echo '<h2>5. Required Files</h2>';
    $files = [
        'products/add.php' => 'Add Product Page',
        'products/edit.php' => 'Edit Product Page',
        'offers/make_offer.php' => 'Make Offer Page',
        'offers/my_offers.php' => 'My Offers Page',
        'offers/respond_offer.php' => 'Respond to Offer',
        'offers/respond_counter.php' => 'Respond to Counter Offer'
    ];

    foreach ($files as $file => $description) {
        $exists = file_exists($file);
        echo '<p>' . ($exists ? '<span class="success">✓</span>' : '<span class="error">✗</span>') . ' ' . $description . ' <code>' . $file . '</code></p>';
    }
    echo '</div>';

    echo '<div class="section">';
    echo '<h2>6. Sample Product Data</h2>';
    $result = mysqli_query($conn, "SELECT id, name, price, quantity, status FROM products LIMIT 5");
    if ($result && mysqli_num_rows($result) > 0) {
        echo '<table>';
        echo '<tr><th>ID</th><th>Name</th><th>Price</th><th>Quantity</th><th>Status</th></tr>';
        while ($row = mysqli_fetch_assoc($result)) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['name']) . '</td>';
            echo '<td>' . number_format($row['price'], 2) . ' Birr</td>';
            echo '<td>' . (isset($row['quantity']) ? $row['quantity'] : '<span class="error">N/A</span>') . '</td>';
            echo '<td>' . (isset($row['status']) ? $row['status'] : '<span class="error">N/A</span>') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p class="warning">⚠️ No products found in database</p>';
    }
    echo '</div>';

    echo '<div class="section">';
    echo '<h2>7. Recommendations</h2>';

    $issues = [];
    if (!$has_quantity || !$has_status) {
        $issues[] = 'Run database setup to add missing columns';
    }
    if (mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'offers'")) == 0) {
        $issues[] = 'Run database setup to create offers table';
    }

    if (empty($issues)) {
        echo '<p class="success">✓ Everything looks good! All required tables and columns exist.</p>';
        echo '<h3>Next Steps:</h3>';
        echo '<ol>';
        echo '<li>Clear your browser cache (Ctrl+Shift+Delete)</li>';
        echo '<li>Hard refresh the add product page (Ctrl+F5)</li>';
        echo '<li>Try adding a new product</li>';
        echo '</ol>';
    } else {
        echo '<p class="error">Issues found:</p>';
        echo '<ul>';
        foreach ($issues as $issue) {
            echo '<li>' . $issue . '</li>';
        }
        echo '</ul>';
        echo '<a href="/market/backend/database/setup.php" class="btn">Run Database Setup Now</a>';
    }
    echo '</div>';

    mysqli_close($conn);
    ?>

    <div class="section">
        <h2>8. Quick Links</h2>
        <a href="/market/backend/database/setup.php" class="btn">Run Database Setup</a>
        <a href="/market/backend/products/add.php" class="btn">Add Product Page</a>
        <a href="/market/backend/test_quantity_field.html" class="btn">Test Quantity Field</a>
        <a href="/market/frontend/index.php" class="btn">Home Page</a>
    </div>
</body>
</html>
