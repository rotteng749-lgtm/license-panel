/* © 2026 Panxcz & Freebuff — Games JS */
(function() {
    'use strict';

    /* ── Feature toggle checkboxes ── */
    document.querySelectorAll('.feature-category-toggle').forEach(function(catToggle) {
        catToggle.addEventListener('change', function() {
            var category = this.getAttribute('data-category');
            var checkboxes = document.querySelectorAll('.feature-check[data-category="' + category + '"]');
            checkboxes.forEach(function(cb) { cb.checked = catToggle.checked; });
        });
    });

    /* ── Select All Features ── */
    var selectAll = document.getElementById('selectAllFeatures');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('.feature-check').forEach(function(cb) {
                cb.checked = selectAll.checked;
            });
        });
    }
})();
