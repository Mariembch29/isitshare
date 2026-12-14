/* =====================================================================
   ISITShare — interactions côté client
   (aucune fonctionnalité vitale : le site reste utilisable sans JS)
   ===================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    /* 1. Fermeture automatique des alertes après 7 secondes */
    document.querySelectorAll('.isit-alert').forEach(function (alert) {
        window.setTimeout(function () {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, 7000);
    });

    /* 2. Confirmation avant les suppressions (form[data-confirm]) */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    /* 3. Filtres de la bibliothèque : envoi automatique au changement */
    document.querySelectorAll('form[data-autosubmit] select').forEach(function (select) {
        select.addEventListener('change', function () {
            select.form.submit();
        });
    });

    /* 4. Champ fichier : afficher le nom et vérifier la taille (limite 10 Mo) */
    const maxSize = 10 * 1024 * 1024;
    document.querySelectorAll('input[type="file"][data-max-size]').forEach(function (input) {
        input.addEventListener('change', function () {
            const info = document.getElementById(input.getAttribute('data-file-info') || 'fileInfo');
            const file = input.files && input.files[0];

            if (!file) {
                if (info) {
                    info.textContent = '';
                    info.classList.remove('text-danger', 'text-success');
                }
                return;
            }

            const ko = Math.round(file.size / 1024);
            const sizeText = ko > 1024
                ? (file.size / 1048576).toFixed(1).replace('.', ',') + ' Mo'
                : ko + ' Ko';

            if (file.size > maxSize) {
                input.value = '';
                if (info) {
                    info.textContent = 'Fichier trop volumineux (' + sizeText + ') : la limite est de 10 Mo.';
                    info.classList.add('text-danger');
                    info.classList.remove('text-success');
                }
                return;
            }

            if (info) {
                info.textContent = file.name + ' — ' + sizeText;
                info.classList.add('text-success');
                info.classList.remove('text-danger');
            }
        });
    });

    /* 5. Compteur de caractères de la description (max 1000) */
    document.querySelectorAll('textarea[data-counter]').forEach(function (textarea) {
        const target = document.getElementById(textarea.getAttribute('data-counter'));
        if (!target) {
            return;
        }
        const update = function () {
            target.textContent = textarea.value.length + ' / 1000 caractères';
        };
        textarea.addEventListener('input', update);
        update();
    });
});
