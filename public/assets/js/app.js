/* JavaScript natif : petites aides d'interface. Aucune donnée sensible n'est traitée ici
   (la sécurité est entièrement assurée côté serveur). */
(function () {
    'use strict';

    // Menu latéral sur mobile
    document.querySelectorAll('[data-toggle-sidebar]').forEach(function (el) {
        el.addEventListener('click', function () {
            var app = document.getElementById('app');
            if (app) { app.classList.toggle('sidebar-open'); }
        });
    });

    // Afficher / masquer un mot de passe
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Masquer' : 'Afficher';
        });
    });

    // Copier un texte (mot de passe temporaire)
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var source = document.getElementById(btn.getAttribute('data-copy'));
            if (!source || !navigator.clipboard) { return; }
            navigator.clipboard.writeText(source.textContent.trim()).then(function () {
                var old = btn.textContent;
                btn.textContent = 'Copié';
                setTimeout(function () { btn.textContent = old; }, 1800);
            });
        });
    });

    // Demande de confirmation avant une action sensible : <form data-confirm="Message">
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) { event.preventDefault(); }
        });
    });
})();
