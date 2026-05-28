(function () {
    'use strict';

    function init() {
        var searchInput = document.getElementById('searchInput');
        var noResultsMessage = document.getElementById('noResultsMessage');

        if (!searchInput) return;

        function filterProducts() {
            var query = searchInput.value.toLowerCase().trim();

            var cards = document.querySelectorAll('.product-card');
            var visibleCount = 0;

            cards.forEach(function (card) {
                var name = (card.getAttribute('data-name') || '').toLowerCase();
                var matches = query === '' || name.indexOf(query) !== -1;

                if (matches) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (noResultsMessage) {
                if (visibleCount === 0 && cards.length > 0) {
                    noResultsMessage.classList.remove('hidden');
                } else {
                    noResultsMessage.classList.add('hidden');
                }
            }
        }

        searchInput.addEventListener('input', filterProducts);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
