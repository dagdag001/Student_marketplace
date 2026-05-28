<?php

require_once 'config/db.php';

require_once 'includes/functions.php';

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
        $products[] = $row;
    }
    mysqli_free_result($result);
}

$page_title = 'Home';

require_once 'includes/header.php';
?>

<div class="home-container">

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Your product has been listed successfully!</div>
    <?php endif; ?>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'product_not_found'): ?>
        <div class="alert alert-error">Product not found.</div>
    <?php endif; ?>

    <div class="search-filter-bar">
        <input
            type="text"
            id="searchInput"
            class="search-input"
            placeholder="Search products..."
            aria-label="Search products"
        >
        <select id="categoryFilter" class="category-select" aria-label="Filter by category">
            <option value="">All Categories</option>
            <option value="Books">Books</option>
            <option value="Electronics">Electronics</option>
            <option value="Notes">Notes</option>
            <option value="Accessories">Accessories</option>
        </select>
        <select id="sortSelect" class="sort-select" aria-label="Sort products" onchange="window.location.href='?sort='+this.value">
            <option value="date_desc" <?php echo $sort === 'date_desc' ? 'selected' : ''; ?>>Newest First</option>
            <option value="date_asc" <?php echo $sort === 'date_asc' ? 'selected' : ''; ?>>Oldest First</option>
            <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
            <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
            <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
        </select>
    </div>

    <?php if (empty($products)): ?>
        <div class="no-products" id="noProductsMessage">
            <p>No products listed yet. Be the first to <a href="/market/backend/products/add.php">sell something</a>!</p>
        </div>
    <?php else: ?>
        <div class="product-grid" id="productGrid">
            <?php foreach ($products as $product): ?>
                <a
                    href="/market/backend/products/details.php?id=<?php echo intval($product['id']); ?>"
                    class="product-card"
                    data-name="<?php echo htmlspecialchars(strtolower($product['name']), ENT_QUOTES, 'UTF-8'); ?>"
                    data-category="<?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?>"
                    aria-label="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                >
                    <div class="product-card-image">
                        <?php if (!empty($product['image'])): ?>
                            <img
                                src="/market/uploads/products/<?php echo htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="product-card-placeholder">
                                <span>No Image</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="product-card-body">
                        <h3 class="product-card-name"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h3>

                        <div class="product-card-meta">
                            <span class="product-card-price"><?php echo number_format($product['price'], 2); ?> Birr</span>
                            <span class="product-card-category"><?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>

                        <div class="product-card-quantity">
                            <span class="quantity-badge"><?php echo intval($product['quantity']); ?> available</span>
                        </div>

                        <div class="product-card-seller">
                            <span class="seller-name">@<?php echo htmlspecialchars($product['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="seller-rating">
                                ⭐ <?php echo number_format($product['avg_rating'], 1); ?>
                                <span class="review-count">(<?php echo intval($product['review_count']); ?>)</span>
                            </span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="no-products hidden" id="noResultsMessage">
            <p>No products found matching your search.</p>
        </div>
    <?php endif; ?>

</div>

<style>
.home-container {
    padding-top: 1rem;
}

.search-filter-bar {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
    flex-wrap: wrap;
}

.search-input {
    flex: 1;
    min-width: 200px;
    padding: 0.75rem 1rem;
    border: 1px solid
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

.search-input:focus {
    outline: none;
    border-color:
    box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
}

.category-select {
    padding: 0.75rem 1rem;
    border: 1px solid
    border-radius: 6px;
    font-size: 1rem;
    background:
    cursor: pointer;
    min-width: 180px;
    transition: border-color 0.3s ease;
}

.category-select:focus {
    outline: none;
    border-color:
    box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
}

.sort-select {
    padding: 0.75rem 1rem;
    border: 1px solid
    border-radius: 6px;
    font-size: 1rem;
    background:
    cursor: pointer;
    min-width: 180px;
    transition: border-color 0.3s ease;
}

.sort-select:focus {
    outline: none;
    border-color:
    box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 1.5rem;
}

.product-card {
    background:
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

.product-card-image {
    width: 100%;
    height: 180px;
    overflow: hidden;
    background:
}

.product-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.product-card-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background:
    color:
    font-size: 0.9rem;
}

.product-card-body {
    padding: 1rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.product-card-name {
    font-size: 1rem;
    font-weight: 600;
    color:
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.product-card-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.product-card-price {
    font-size: 1.1rem;
    font-weight: 700;
    color:
}

.product-card-category {
    font-size: 0.78rem;
    background:
    color:
    padding: 2px 10px;
    border-radius: 20px;
    font-weight: 500;
    white-space: nowrap;
}

.product-card-quantity {
    margin: 0.25rem 0;
}

.quantity-badge {
    font-size: 0.8rem;
    background:
    color:
    padding: 3px 10px;
    border-radius: 12px;
    font-weight: 500;
    display: inline-block;
}

.product-card-seller {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.85rem;
    color:
    margin-top: auto;
    padding-top: 0.5rem;
    border-top: 1px solid
}

.seller-name {
    font-weight: 500;
    color:
}

.seller-rating {
    color:
}

.review-count {
    color:
    font-size: 0.8rem;
}

.no-products {
    text-align: center;
    padding: 4rem 2rem;
    color:
}

.no-products p {
    font-size: 1.1rem;
}

.no-products a {
    color:
    font-weight: 600;
    text-decoration: none;
}

.no-products a:hover {
    text-decoration: underline;
}

.hidden {
    display: none;
}

@media (max-width: 768px) {
    .search-filter-bar {
        flex-direction: column;
    }

    .search-input,
    .category-select,
    .sort-select {
        width: 100%;
        min-width: unset;
    }

    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 1rem;
    }

    .product-card-image {
        height: 140px;
    }
}

@media (max-width: 480px) {
    .product-grid {
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
    }
}
</style>

<script>
(function () {
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const productGrid = document.getElementById('productGrid');
    const noResultsMessage = document.getElementById('noResultsMessage');

    if (!searchInput || !categoryFilter || !productGrid) return;

    function filterProducts() {
        const query = searchInput.value.toLowerCase().trim();
        const selectedCategory = categoryFilter.value;

        const cards = productGrid.querySelectorAll('.product-card');
        let visibleCount = 0;

        cards.forEach(function (card) {
            const name = card.getAttribute('data-name') || '';
            const category = card.getAttribute('data-category') || '';

            const matchesSearch = query === '' || name.includes(query);
            const matchesCategory = selectedCategory === '' || category === selectedCategory;

            if (matchesSearch && matchesCategory) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (noResultsMessage) {
            if (visibleCount === 0) {
                noResultsMessage.classList.remove('hidden');
            } else {
                noResultsMessage.classList.add('hidden');
            }
        }
    }

    searchInput.addEventListener('input', filterProducts);
    categoryFilter.addEventListener('change', filterProducts);
})();
</script>

<?php
require_once 'includes/footer.php';
?>
