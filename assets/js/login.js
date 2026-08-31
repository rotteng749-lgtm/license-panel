/* © 2026 Panxcz & Freebuff — Login JS */
(function() {
    'use strict';
    var form = document.getElementById('loginForm');
    var errorDiv = document.getElementById('loginError');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        var username = form.querySelector('input[name="username"]').value.trim();
        var password = form.querySelector('input[name="password"]').value;
        var honeypot = form.querySelector('input[name="website"]');

        if (honeypot && honeypot.value !== '') {
            e.preventDefault();
            return;
        }

        if (!username || !password) {
            e.preventDefault();
            showError('Please fill in all fields');
            return;
        }
    });

    function showError(msg) {
        if (errorDiv) {
            errorDiv.textContent = msg;
            errorDiv.style.display = 'block';
        }
    }
})();
