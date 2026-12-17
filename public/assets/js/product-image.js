'use strict';

/**
 * SecureCart Product Image Confirmation
 *
 * Requests administrator confirmation before deleting
 * a product image.
 */
document.addEventListener('DOMContentLoaded', function () {
    const deleteForms = document.querySelectorAll(
        'form[data-confirm]'
    );

    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm');

            if (!message) {
                event.preventDefault();
                return;
            }

            const confirmed = window.confirm(message);

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
});
