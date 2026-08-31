/* © 2026 Panxcz & Freebuff — Endpoints JS */
(function() {
    'use strict';

    /* ── Test Endpoint ── */
    document.querySelectorAll('.test-endpoint').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var path = this.getAttribute('data-path');
            var method = this.getAttribute('data-method');
            var resultDiv = document.getElementById('testResult');

            if (resultDiv) {
                resultDiv.textContent = 'Testing...';
                resultDiv.style.display = 'block';
            }

            fetch(path, { method: method, headers: { 'Content-Type': 'application/json' } })
                .then(function(r) { return r.text().then(function(t) { return { status: r.status, body: t }; }); })
                .then(function(data) {
                    if (resultDiv) {
                        resultDiv.innerHTML = '<strong>Status:</strong> ' + data.status + '<br><pre>' + escapeHtml(data.body) + '</pre>';
                    }
                })
                .catch(function(err) {
                    if (resultDiv) {
                        resultDiv.innerHTML = '<span class="text-danger">Error: ' + escapeHtml(String(err)) + '</span>';
                    }
                });
        });
    });

    /* ── Import/Export Endpoints ── */
    var exportEndpointsBtn = document.getElementById('exportEndpoints');
    if (exportEndpointsBtn) {
        exportEndpointsBtn.addEventListener('click', function() {
            fetch('endpoints.php?action=export')
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                    var a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'endpoints_' + Date.now() + '.json';
                    a.click();
                });
        });
    }

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }
})();
