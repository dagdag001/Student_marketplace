(function () {
    'use strict';

    const navLinks = document.getElementById('navLinks');

    function initNavigation() {
        loadSessionData();
    }

    function loadSessionData() {
        fetch('api/session.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderNavigation(data);
                }
            })
            .catch(error => {
                console.error('Error loading session:', error);
                renderGuestNavigation();
            });
    }

    function renderNavigation(sessionData) {
        if (sessionData.isLoggedIn && sessionData.user) {
            renderUserNavigation(sessionData.user);
        } else {
            renderGuestNavigation();
        }
    }

    function renderUserNavigation(user) {
        let navHtml = `
            <li><a href="index.html" class="active">Home</a></li>
            <li><a href="../backend/products/add.php">Sell Product</a></li>
            <li>
                <a href="../backend/messages/index.php">
                    Messages
                    ${user.unreadMessages > 0 ? `<span class="badge">${user.unreadMessages}</span>` : ''}
                </a>
            </li>
            <li>
                <a href="../backend/orders/index.php">
                    Orders
                    ${user.newOrders > 0 ? `<span class="badge">${user.newOrders}</span>` : ''}
                </a>
            </li>
            <li>
                <a href="../backend/offers/my_offers.php">
                    Offers
                    ${user.pendingOffers > 0 ? `<span class="badge">${user.pendingOffers}</span>` : ''}
                </a>
            </li>
            <li class="nav-action">
                <button
                    type="button"
                    class="theme-toggle"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Toggle dark mode"
                    title="Toggle dark mode"
                >☾</button>
            </li>
        `;

        if (user.role === 'admin') {
            navHtml += `
                <li><a href="../backend/admin/index.php">Admin</a></li>
            `;
        }

        navHtml += `
            <li class="user-info">
                <span class="username">Welcome, ${escapeHtml(user.username)}</span>
            </li>
            <li><a href="../backend/auth/logout.php" class="logout-link">Logout</a></li>
        `;

        navLinks.innerHTML = navHtml;

        if (window.syncThemeToggleButtons) {
            window.syncThemeToggleButtons();
        }
    }

    function renderGuestNavigation() {
        navLinks.innerHTML = `
            <li><a href="index.html" class="active">Home</a></li>
            <li><a href="../backend/auth/login.php">Login</a></li>
            <li><a href="../backend/auth/register.php">Register</a></li>
            <li class="nav-action">
                <button
                    type="button"
                    class="theme-toggle"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Toggle dark mode"
                    title="Toggle dark mode"
                >☾</button>
            </li>
        `;

        if (window.syncThemeToggleButtons) {
            window.syncThemeToggleButtons();
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNavigation);
    } else {
        initNavigation();
    }
})();
