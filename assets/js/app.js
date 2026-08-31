/* © 2026 Panxcz & Freebuff — Main JS */
(function() {
    'use strict';

    /* ── Toast auto-dismiss ── */
    var toasts = document.querySelectorAll('.toast');
    toasts.forEach(function(t) {
        setTimeout(function() { t.style.opacity = '0'; setTimeout(function() { t.remove(); }, 300); }, 5000);
    });

    /* ── Confirm delete ── */
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    /* ── Copy to clipboard ── */
    document.querySelectorAll('[data-copy]').forEach(function(el) {
        el.addEventListener('click', function() {
            var text = el.getAttribute('data-copy');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            } else {
                var ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            el.classList.add('copied');
            var orig = el.textContent;
            el.textContent = 'Copied!';
            setTimeout(function() { el.textContent = orig; el.classList.remove('copied'); }, 1500);
        });
    });

    /* ── Search filter for tables ── */
    document.querySelectorAll('.table-search').forEach(function(input) {
        input.addEventListener('input', function() {
            var q = this.value.toLowerCase();
            var tableId = this.getAttribute('data-table');
            var table = document.getElementById(tableId);
            if (!table) return;
            var rows = table.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
    });

    /* ── Toggle password visibility ── */
    document.querySelectorAll('.toggle-pass').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var input = btn.parentElement.querySelector('input');
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = '🙈';
            } else {
                input.type = 'password';
                btn.textContent = '👁';
            }
        });
    });

    /* ── Select all checkboxes ── */
    document.querySelectorAll('.select-all').forEach(function(el) {
        el.addEventListener('change', function() {
            var name = this.getAttribute('data-name');
            document.querySelectorAll('input[name="' + name + '[]"]').forEach(function(cb) {
                cb.checked = el.checked;
            });
        });
    });
})();
