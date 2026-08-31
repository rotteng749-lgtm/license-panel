/* © 2026 Panxcz & Freebuff — Licenses JS */
(function() {
    'use strict';

    /* ── Key Preview ── */
    var prefixInput = document.querySelector('input[name="key_prefix"]');
    var preview = document.getElementById('keyPreview');
    if (prefixInput && preview) {
        var charset = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        function updatePreview() {
            var pfx = prefixInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            var body = '';
            for (var i = 0; i < 6; i++) { body += charset[Math.floor(Math.random() * charset.length)]; }
            preview.textContent = pfx ? pfx + '-' + body : body;
        }
        prefixInput.addEventListener('input', updatePreview);
        updatePreview();
    }

    /* ── Copy License Key ── */
    document.querySelectorAll('.copy-key').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var key = this.getAttribute('data-key');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(key);
            } else {
                var ta = document.createElement('textarea');
                ta.value = key;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            var orig = this.innerHTML;
            this.innerHTML = '✓ Copied';
            var self = this;
            setTimeout(function() { self.innerHTML = orig; }, 1500);
        });
    });

    /* ── Export CSV ── */
    var exportBtn = document.getElementById('exportCsv');
    if (exportBtn) {
        exportBtn.addEventListener('click', function() {
            var table = document.getElementById('licensesTable');
            if (!table) return;
            var csv = [];
            var rows = table.querySelectorAll('tr');
            rows.forEach(function(row) {
                var cols = row.querySelectorAll('th, td');
                var rowData = [];
                cols.forEach(function(col) { rowData.push('"' + col.textContent.replace(/"/g, '""').trim() + '"'); });
                csv.push(rowData.join(','));
            });
            var blob = new Blob([csv.join('\n')], { type: 'text/csv' });
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'licenses_' + Date.now() + '.csv';
            a.click();
        });
    }

    /* ── Filter toggles ── */
    document.querySelectorAll('.filter-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var filter = this.getAttribute('data-filter');
            var val = this.getAttribute('data-value');
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = filter;
            input.value = val;
            this.closest('form').appendChild(input);
            this.closest('form').submit();
        });
    });
})();
