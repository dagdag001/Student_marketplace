(function () {
    'use strict';

    function init() {
        var categoryFilter = document.getElementById('categoryFilter');
        var noResultsMessage = document.getElementById('noResultsMessage');

        if (!categoryFilter) return;

        function filterByCategory() {
            var selected = categoryFilter.value;

            var cards = document.querySelectorAll('.product-card');
            var visibleCount = 0;

            cards.forEach(function (card) {
                var category = card.getAttribute('data-category') || '';

                var matches = selected === '' || category === selected;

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

        categoryFilter.addEventListener('change', filterByCategory);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
