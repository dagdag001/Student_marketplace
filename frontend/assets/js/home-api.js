(function () {
    'use strict';

    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const sortSelect = document.getElementById('sortSelect');
    const productGrid = document.getElementById('productGrid');
    const loadingIndicator = document.getElementById('loadingIndicator');
    const noProductsMessage = document.getElementById('noProductsMessage');
    const noResultsMessage = document.getElementById('noResultsMessage');
    const alertContainer = document.getElementById('alertContainer');

    let allProducts = [];

    function init() {
        checkUrlParameters();

        loadProducts();

        if (searchInput) {
            searchInput.addEventListener('input', filterProducts);
        }
        if (categoryFilter) {
            categoryFilter.addEventListener('change', filterProducts);
        }
        if (sortSelect) {
            sortSelect.addEventListener('change', handleSortChange);
        }
    }

    function checkUrlParameters() {
        const urlParams = new URLSearchParams(window.location.search);

        if (urlParams.has('added')) {
            showAlert('Your product has been listed successfully!', 'success');
        }

        if (urlParams.get('error') === 'product_not_found') {
            showAlert('Product not found.', 'error');
        }
    }

    function showAlert(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
        alertContainer.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;

        setTimeout(() => {
            alertContainer.innerHTML = '';
        }, 5000);
    }

    function loadProducts(sort = 'date_desc') {
        showLoading();

        fetch(`api/products.php?sort=${sort}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                hideLoading();

                if (data.success) {
                    allProducts = data.products;
                    renderProducts(allProducts);
                } else {
                    showError('Failed to load products');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error loading products:', error);
                showError('Failed to load products. Please try again later.');
            });
    }

    function renderProducts(products) {
        productGrid.innerHTML = '';

        if (products.length === 0) {
            noProductsMessage.classList.remove('hidden');
            noResultsMessage.classList.add('hidden');
            return;
        }

        noProductsMessage.classList.add('hidden');
        noResultsMessage.classList.add('hidden');

        products.forEach(product => {
            const productCard = createProductCard(product);
            productGrid.appendChild(productCard);
        });
    }

    function createProductCard(product) {
        const card = document.createElement('a');
        card.href = `../backend/products/details.php?id=${product.id}`;
        card.className = 'product-card';
        card.setAttribute('data-name', product.name.toLowerCase());
        card.setAttribute('data-category', product.category);
        card.setAttribute('aria-label', product.name);

        let imageHtml;
        if (product.image) {
            imageHtml = `
                <img
                    src="../backend/uploads/products/${escapeHtml(product.image)}"
                    alt="${escapeHtml(product.name)}"
                    loading="lazy"
                >
            `;
        } else {
            imageHtml = `
                <div class="product-card-placeholder">
                    <span>No Image</span>
                </div>
            `;
        }

        card.innerHTML = `
            <div class="product-card-image">
                ${imageHtml}
            </div>
            <div class="product-card-body">
                <h3 class="product-card-name">${escapeHtml(product.name)}</h3>
                <div class="product-card-meta">
                    <span class="product-card-price">${formatPrice(product.price)} Birr</span>
                    <span class="product-card-category">${escapeHtml(product.category)}</span>
                </div>
                <div class="product-card-quantity">
                    <span class="quantity-badge">${product.quantity} available</span>
                </div>
                <div class="product-card-seller">
                    <span class="seller-name">@${escapeHtml(product.username)}</span>
                    <span class="seller-rating">
                        ⭐ ${formatRating(product.avg_rating)}
                        <span class="review-count">(${product.review_count})</span>
                    </span>
                </div>
            </div>
        `;

        return card;
    }

    function filterProducts() {
        const query = searchInput.value.toLowerCase().trim();
        const selectedCategory = categoryFilter.value;

        const cards = productGrid.querySelectorAll('.product-card');
        let visibleCount = 0;

        cards.forEach(card => {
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

        if (visibleCount === 0 && cards.length > 0) {
            noResultsMessage.classList.remove('hidden');
        } else {
            noResultsMessage.classList.add('hidden');
        }
    }

    function handleSortChange() {
        const sortValue = sortSelect.value;
        loadProducts(sortValue);
    }

    function showLoading() {
        if (loadingIndicator) {
            loadingIndicator.classList.remove('hidden');
        }
        if (productGrid) {
            productGrid.style.opacity = '0.5';
        }
    }

    function hideLoading() {
        if (loadingIndicator) {
            loadingIndicator.classList.add('hidden');
        }
        if (productGrid) {
            productGrid.style.opacity = '1';
        }
    }

    function showError(message) {
        productGrid.innerHTML = `
            <div class="no-products">
                <p>${escapeHtml(message)}</p>
            </div>
        `;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatPrice(price) {
        return parseFloat(price).toFixed(2);
    }

    function formatRating(rating) {
        return parseFloat(rating).toFixed(1);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
